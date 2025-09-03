import pandas as pd
from statsmodels.tsa.holtwinters import ExponentialSmoothing
from sklearn.metrics import mean_squared_error
import mysql.connector
import json
import sys
import warnings

warnings.filterwarnings("ignore")

def calculate_mape(y_true, y_pred):
    y_true, y_pred = pd.Series(y_true), pd.Series(y_pred)
    non_zero_actuals = y_true[y_true != 0]
    if non_zero_actuals.empty: return 0.0
    non_zero_preds = y_pred[y_true != 0]
    return ((non_zero_actuals - non_zero_preds).abs() / non_zero_actuals).mean()

def process_fit_results(fit_model, ts_data_original, forecast_length, model_name, manual_inits, constant=0):
    forecast_values = fit_model.forecast(forecast_length) - constant
    forecast_values[forecast_values < 0] = 0
    in_sample_forecast = fit_model.fittedvalues - constant
    
    if pd.Series(in_sample_forecast).isnull().any():
        raise ValueError(f"Model {model_name} menghasilkan nilai NaN. Kemungkinan karena data terlalu sporadis atau banyak nol.")

    mse = mean_squared_error(ts_data_original, in_sample_forecast)
    mape = calculate_mape(ts_data_original, in_sample_forecast)
    
    details = []
    for i in range(len(ts_data_original)):
        detail_row = {
            "periode": ts_data_original.index[i].strftime('%b \'%y'),
            "data_yt": int(ts_data_original[i]),
        }
        
        if i >= 12:
            error = ts_data_original[i] - in_sample_forecast[i]
            
            if i == 12:
                prev_level_val = manual_inits['level']
                prev_trend_val = manual_inits['trend']
            else:
                prev_level_val = float(fit_model.level[i-1])
                prev_trend_val = float(fit_model.trend[i-1])

            detail_row.update({
                "level_lt": float(fit_model.level[i]),
                "trend_tt": float(fit_model.trend[i]),
                "musiman_st": float(fit_model.season[i]),
                "ramalan_ft": float(in_sample_forecast[i]),
                "error": float(error),
                "error_sq": float(error**2),
                "abs_percent_error": abs(error / ts_data_original[i]) if ts_data_original[i] != 0 else 0,
                "prev_level": prev_level_val,
                "prev_trend": prev_trend_val,
                "prev_seasonal": float(fit_model.season[i-12])
            })
        details.append(detail_row)

    return {
        "model_name": model_name,
        "historical_labels": ts_data_original.index.strftime('%b \'%y').tolist(),
        "historical_data": ts_data_original.values.tolist(),
        "forecast_labels": forecast_values.index.strftime('%b \'%y').tolist(),
        "forecast_data": forecast_values.values.tolist(),
        "in_sample_forecast": [float(v) for v in in_sample_forecast.values],
        "params": { "alpha": float(fit_model.params.get('smoothing_level',0)), "beta": float(fit_model.params.get('smoothing_trend',0)), "gamma": float(fit_model.params.get('smoothing_seasonal',0)) },
        "errors": { "mse": float(mse), "mape": float(mape) },
        "final_components": { "last_level": float(fit_model.level[-1]), "last_trend": float(fit_model.trend[-1]), "seasonal_factors": fit_model.season[-12:].tolist() },
        "calculation_details": details
    }

def get_forecast(product_id, forecast_length):
    db_config = { 'host': 'localhost', 'user': 'root', 'password': '', 'database': 'akuadin' }
    try:
        conn = mysql.connector.connect(**db_config)
        query = f"SELECT tanggal_penjualan, jumlah_terjual FROM penjualan WHERE id_produk = {product_id} ORDER BY tanggal_penjualan ASC"
        df = pd.read_sql(query, conn, index_col='tanggal_penjualan', parse_dates=True)
        conn.close()

        today = pd.to_datetime('today').normalize()
        first_day_of_current_month = today.to_period('M').to_timestamp()
        df_filtered = df[df.index < first_day_of_current_month]
        
        if df_filtered.empty:
            raise ValueError("Tidak ada data historis sama sekali untuk produk ini.")
        
        ts_data = df_filtered['jumlah_terjual'].resample('MS').sum().fillna(0)

        s = 12
        if len(ts_data) < 2 * s:
            raise ValueError(f"Data historis kurang dari 24 bulan ({len(ts_data)} bulan), tidak cukup untuk analisis.")
        
        if ts_data[:s].sum() == 0:
            raise ValueError("Tidak ada penjualan sama sekali di 12 bulan pertama, model tidak dapat diinisialisasi.")

        first_season_data = ts_data[:s]
        second_season_data = ts_data[s:2*s] 
        
        level_init = first_season_data.mean()
        
        sum_of_trends = 0
        for i in range(s):
            trend_component = (ts_data.iloc[s + i] - ts_data.iloc[i]) / s
            sum_of_trends += trend_component
        trend_init = sum_of_trends / s
        
        if level_init == 0:
            raise ValueError("Rata-rata penjualan 12 bulan pertama nol, inisialisasi multiplikatif gagal.")

        seasonal_init_add = (first_season_data - level_init).tolist()
        seasonal_init_mul_raw = (first_season_data / level_init).tolist()
        seasonal_init_mul = [val if val > 0 else 0.01 for val in seasonal_init_mul_raw]
        
        manual_inits_add = {"level": level_init, "trend": trend_init}
        fit_add = ExponentialSmoothing(
            ts_data, seasonal_periods=s, trend='add', seasonal='add', initialization_method="known",
            initial_level=level_init, initial_trend=trend_init, initial_seasonal=seasonal_init_add
        ).fit()
        additive_results = process_fit_results(fit_add, ts_data, forecast_length, 'additive', manual_inits=manual_inits_add)

        constant_to_add = 1
        ts_data_modified = ts_data + constant_to_add
        first_12_data_mod = ts_data_modified[:s]
        level_init_mul = first_12_data_mod.mean()
        manual_inits_mul = {"level": level_init_mul, "trend": trend_init}
        
        fit_mul = ExponentialSmoothing(
            ts_data_modified, seasonal_periods=s, trend='add', seasonal='mul', initialization_method="known",
            initial_level=level_init_mul, initial_trend=trend_init, initial_seasonal=seasonal_init_mul
        ).fit()
        multiplicative_results = process_fit_results(fit_mul, ts_data, forecast_length, 'multiplicative', manual_inits=manual_inits_mul, constant=constant_to_add)
        
        initialization_details = {
            "first_12_data": [int(val) for val in first_season_data.values],
            "second_12_data": [int(val) for val in second_season_data.values],
            "first_12_labels": first_season_data.index.strftime('%b \'%y').tolist(),
            "sum_12_data": int(first_season_data.sum()),
            "level": float(level_init),
            "trend": float(trend_init),
            "seasonal_factors_additive": seasonal_init_add,
            "seasonal_factors_multiplicative": seasonal_init_mul
        }

        best_model_name = 'additive'
        if multiplicative_results['errors']['mape'] < additive_results['errors']['mape']:
            best_model_name = 'multiplicative'

        return json.dumps({
            "additive": additive_results,
            "multiplicative": multiplicative_results,
            "best_model_name": best_model_name,
            "initialization_details": initialization_details
        })

    except Exception as e:
        return json.dumps({"error": str(e)})

if __name__ == '__main__':
    product_id = int(sys.argv[1]) if len(sys.argv) > 1 else 1
    forecast_length = int(sys.argv[2]) if len(sys.argv) > 2 else 3
    result_json = get_forecast(product_id, forecast_length)
    print(result_json)