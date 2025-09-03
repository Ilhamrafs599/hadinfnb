import pandas as pd
import numpy as np
import matplotlib
matplotlib.use('Agg') # Backend untuk membuat file gambar statis
import matplotlib.pyplot as plt
from mpl_toolkits.mplot3d import Axes3D
from matplotlib import cm
import plotly.graph_objects as go # Untuk membuat file HTML interaktif
from statsmodels.tsa.holtwinters import ExponentialSmoothing
import warnings

# Abaikan peringatan konvergensi
warnings.filterwarnings("ignore")

# 1. Data Setup
data = [
    877, 1726, 963, 1011, 1794, 893, 882, 1517, 1858, 1621, 1463, 1319, # 2023
    1215, 2045, 1256, 1296, 2084, 1171, 1167, 1802, 2146, 1903, 1743, 1609, # 2024
    922, 1626, 270, 1104, 1509, 741, 584 # 2025
]
dates = pd.date_range(start='2023-01-01', periods=len(data), freq='MS')
ts_data = pd.Series(data, index=dates)
alphas = np.arange(0.05, 1.01, 0.1)
betas = np.arange(0.05, 1.01, 0.1)

# 2. Fungsi untuk menghitung permukaan MSE dan Gamma Optimal
def calculate_mse_and_gamma_surface(series_data, seasonal_type):
    mse_results = np.zeros((len(alphas), len(betas)))
    gamma_results = np.zeros((len(alphas), len(betas)))
    for i, alpha in enumerate(alphas):
        for j, beta in enumerate(betas):
            try:
                model = ExponentialSmoothing(
                    series_data, seasonal_periods=12, trend='add', seasonal=seasonal_type
                ).fit(smoothing_level=alpha, smoothing_trend=beta, optimized=True)
                mse_results[i, j] = ((model.fittedvalues - series_data)**2).mean()
                gamma_results[i, j] = model.params['smoothing_seasonal']
            except:
                mse_results[i, j] = np.inf
                gamma_results[i, j] = np.nan
        print(f"Model {seasonal_type.upper()}: Selesai membuat grid untuk Alpha = {alpha:.2f}")
    return mse_results, gamma_results

# 3. Fungsi untuk membuat GAMBAR STATIS 3D (.png) dengan Matplotlib
def create_static_3d_image(mse_matrix, gamma_matrix, model_name, optimal_point):
    X, Y = np.meshgrid(alphas, betas)
    Z_mse = mse_matrix.T
    Z_gamma = gamma_matrix.T
    opt_alpha, opt_beta, _, min_mse = optimal_point
    norm = plt.Normalize(np.nanmin(Z_gamma), np.nanmax(Z_gamma))
    colors = cm.plasma(norm(Z_gamma))

    fig = plt.figure(figsize=(14, 9))
    ax = fig.add_subplot(111, projection='3d')
    surf = ax.plot_surface(X, Y, Z_mse, facecolors=colors, linewidth=0, antialiased=False, alpha=0.8)
    ax.scatter(opt_alpha, opt_beta, min_mse, color='red', s=250, marker='*', edgecolor='black', label=f'Titik Optimal Anda\nMSE: {min_mse:,.2f}')
    ax.set_xlabel('Alpha (α)'), ax.set_ylabel('Beta (β)'), ax.set_zlabel('MSE')
    ax.set_title(f'Model 3D Statis - {model_name}\n(Warna Permukaan = Nilai Gamma Optimal)')
    ax.legend(loc='upper left')
    cbar = fig.colorbar(cm.ScalarMappable(norm=norm, cmap=cm.plasma), ax=ax, shrink=0.5, aspect=10)
    cbar.set_label('Gamma (γ) Optimal')
    filename = f'gambar_3d_{model_name.lower().replace(" ", "_")}.png'
    plt.savefig(filename)
    print(f"Gambar 3D statis telah disimpan sebagai '{filename}'")
    plt.close()

# 4. Fungsi untuk membuat GAMBAR STATIS 2D Heatmap (.png) dengan Matplotlib
def create_static_2d_heatmaps(mse_matrix, gamma_matrix, model_name, optimal_point):
    fig, axes = plt.subplots(1, 2, figsize=(16, 6))
    fig.suptitle(f'Heatmap 2D Parameter - {model_name}', fontsize=16)
    opt_alpha, opt_beta, _, _ = optimal_point
    
    im1 = axes[0].imshow(mse_matrix.T, cmap="viridis", origin="lower", aspect="auto", extent=[alphas[0], alphas[-1], betas[0], betas[-1]])
    axes[0].set_title('MSE (Area Tergelap = Terbaik)')
    axes[0].set_xlabel('Alpha (α)'), axes[0].set_ylabel('Beta (β)')
    axes[0].scatter(opt_alpha, opt_beta, marker='*', s=250, color='red', edgecolor='black', label='Titik Optimal Anda')
    axes[0].legend()
    fig.colorbar(im1, ax=axes[0], label='Mean Squared Error')

    im2 = axes[1].imshow(gamma_matrix.T, cmap="plasma", origin="lower", aspect="auto", extent=[alphas[0], alphas[-1], betas[0], betas[-1]])
    axes[1].set_title('Nilai Gamma (γ) Optimal yang Dipilih')
    axes[1].set_xlabel('Alpha (α)'), axes[1].set_ylabel('Beta (β)')
    axes[1].scatter(opt_alpha, opt_beta, marker='*', s=250, color='red', edgecolor='black', label='Titik Optimal Anda')
    axes[1].legend()
    fig.colorbar(im2, ax=axes[1], label='Gamma Optimal')
    
    filename = f'gambar_heatmap_{model_name.lower().replace(" ", "_")}.png'
    plt.savefig(filename)
    print(f"Gambar heatmap telah disimpan sebagai '{filename}'")
    plt.close()

# 5. Fungsi untuk membuat MODEL INTERAKTIF 3D (.html) dengan Plotly
def create_interactive_3d_plot(mse_matrix, gamma_matrix, model_name, optimal_point):
    opt_alpha, opt_beta, opt_gamma, min_mse = optimal_point
    
    surface_trace = go.Surface(x=alphas, y=betas, z=mse_matrix.T, surfacecolor=gamma_matrix.T, colorscale='Plasma', cmin=np.nanmin(gamma_matrix), cmax=np.nanmax(gamma_matrix), colorbar=dict(title='Gamma (γ) Optimal'), hovertemplate='Alpha: %{x:.4f}<br>Beta: %{y:.4f}<br>MSE: %{z:,.2f}<extra></extra>')
    marker_trace = go.Scatter3d(x=[opt_alpha], y=[opt_beta], z=[min_mse], mode='markers', marker=dict(symbol='diamond', color='red', size=10, line=dict(color='black', width=2)), name=f'Titik Optimal Anda (MSE: {min_mse:,.2f})', hovertemplate=f'<b>Titik Optimal</b><br>Alpha: {opt_alpha:.4f}<br>Beta: {opt_beta:.4f}<br>Gamma: {opt_gamma:.4f}<br>MSE: {min_mse:,.2f}<extra></extra>')
    layout = go.Layout(title=f'Model 3D Interaktif - {model_name}', scene=dict(xaxis_title='Alpha (α)', yaxis_title='Beta (β)', zaxis_title='Mean Squared Error (MSE)'), margin=dict(l=0, r=0, b=0, t=40))
    fig = go.Figure(data=[surface_trace, marker_trace], layout=layout)
    
    filename = f'model_3d_interaktif_{model_name.lower().replace(" ", "_")}.html'
    fig.write_html(filename)
    print(f"Model interaktif telah disimpan sebagai '{filename}'")

# --- Proses Utama Eksekusi Kode ---

# Gunakan nilai dari gambar Anda secara langsung
optimal_add = (0.5014, 0.0991, 0.0000, 34263.01)
optimal_mul = (0.4642, 0.0666, 0.1113, 38778.02)

# --- Model Aditif ---
print("--- Memulai Proses untuk Model Aditif ---")
mse_add, gamma_add = calculate_mse_and_gamma_surface(ts_data, 'add')
create_static_3d_image(mse_add, gamma_add, "Model Aditif", optimal_add)
create_static_2d_heatmaps(mse_add, gamma_add, "Model Aditif", optimal_add)
create_interactive_3d_plot(mse_add, gamma_add, "Model Aditif", optimal_add)

# --- Model Multiplikatif ---
print("\n--- Memulai Proses untuk Model Multiplikatif ---")
ts_data_mul = ts_data + 1
mse_mul, gamma_mul = calculate_mse_and_gamma_surface(ts_data_mul, 'mul')
create_static_3d_image(mse_mul, gamma_mul, "Model Multiplikatif", optimal_mul)
create_static_2d_heatmaps(mse_mul, gamma_mul, "Model Multiplikatif", optimal_mul)
create_interactive_3d_plot(mse_mul, gamma_mul, "Model Multiplikatif", optimal_mul)

print("\n--- Semua proses selesai. ---")