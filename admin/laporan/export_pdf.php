<?php
session_start();

// 1. SETUP & AUTOLOADING
// =============================================================================
require_once '../partials/koneksi.php';
// Sertakan autoloader dari Composer
require_once '../../vendor/autoload.php';

// Gunakan namespace Dompdf
use Dompdf\Dompdf;
use Dompdf\Options;

// 2. LOGIKA PENGAMBILAN DATA
// =============================================================================
date_default_timezone_set('Asia/Makassar');

// Buat array untuk memetakan nomor bulan ke nama bulan dalam Bahasa Indonesia
$bulan_indonesia = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April", 5 => "Mei", 6 => "Juni",
    7 => "Juli", 8 => "Agustus", 9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
];
$bulan_singkat_indonesia = [
    1 => "Jan", 2 => "Feb", 3 => "Mar", 4 => "Apr", 5 => "Mei", 6 => "Jun",
    7 => "Jul", 8 => "Agu", 9 => "Sep", 10 => "Okt", 11 => "Nov", 12 => "Des"
];

$products_query = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY id ASC");
$products = [];
while ($row = $products_query->fetch_assoc()) {
    $products[$row['id']] = $row['nama_produk'];
}

$selected_option = isset($_GET['tahun']) ? $_GET['tahun'] : 'semua';
$is_specific_year = is_numeric($selected_option);
$report_title = 'Laporan Rekap Penjualan ' . ($is_specific_year ? "Tahun $selected_option" : "Keseluruhan");

$sales_data = [];
$chart_data_source = [];

$base_sql = "SELECT YEAR(p.tanggal_penjualan) AS tahun, MONTH(p.tanggal_penjualan) AS nomor_bulan, ";
$case_statements = [];
foreach ($products as $id => $nama) {
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.jumlah_terjual ELSE 0 END) AS 'qty_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_harga ELSE 0 END) AS 'revenue_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_biaya ELSE 0 END) AS 'cost_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.laba ELSE 0 END) AS 'profit_produk_$id'";
}
$base_sql .= implode(",\n", $case_statements) . " FROM penjualan p ";

if ($is_specific_year) {
    $sql = $base_sql . " WHERE YEAR(p.tanggal_penjualan) = ? GROUP BY tahun, nomor_bulan ORDER BY tahun, nomor_bulan ASC;";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $selected_option);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $total_qty_check = 0;
        foreach ($products as $id => $name) { $total_qty_check += (int)$row["qty_produk_$id"]; }
        if ($total_qty_check > 0) {
            $sales_data[$row['nomor_bulan']] = $row;
            $chart_data_source[] = $row;
        }
    }
    $stmt->close();
} else {
    $sql_monthly = $base_sql . " GROUP BY tahun, nomor_bulan ORDER BY tahun, nomor_bulan ASC;";
    $result_monthly = $koneksi->query($sql_monthly);
    if ($result_monthly) {
        while ($row = $result_monthly->fetch_assoc()) {
            $total_qty_check = 0;
            foreach ($products as $id => $name) { $total_qty_check += (int)$row["qty_produk_$id"]; }
            if ($total_qty_check > 0) {
                $sales_data[$row['tahun']][$row['nomor_bulan']] = $row;
            }
        }
    }
    $sql_yearly = "SELECT YEAR(p.tanggal_penjualan) AS tahun, " . implode(",\n", $case_statements) . " FROM penjualan p GROUP BY tahun ORDER BY tahun ASC;";
    $result_yearly = $koneksi->query($sql_yearly);
    if ($result_yearly) {
        while ($row = $result_yearly->fetch_assoc()) {
            $chart_data_source[] = $row;
        }
    }
}

// 3. FUNGSI HELPER (Termasuk untuk Grafik)
// =============================================================================
function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

/**
 * Membuat URL grafik menggunakan QuickChart.io
 * @param array $chartConfig Konfigurasi grafik dalam format Chart.js
 * @return string URL untuk di-embed
 */
function generateQuickChartUrl($chartConfig) {
    $base_url = 'https://quickchart.io/chart';
    $params = [
        'c' => json_encode($chartConfig),
        'width' => 500, // Ukuran diperkecil
        'height' => 280, // Ukuran diperkecil
        'backgroundColor' => '#ffffff',
        'f' => 'png'
    ];
    return $base_url . '?' . http_build_query($params);
}


/**
 * Mengambil data gambar dari URL menggunakan cURL (lebih andal untuk SSL lokal)
 */
function get_image_data_from_url($url) {
    if (empty($url)) return null;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15); // Timeout lebih lama
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    // Melewati verifikasi SSL (hanya untuk lingkungan pengembangan)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $data = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($httpcode >= 200 && $httpcode < 300) ? $data : null;
}


// 4. MEMBANGUN KONTEN HTML UNTUK PDF
// =============================================================================
ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($report_title); ?></title>
    <style>
        @page { margin: 35px 40px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 9px; color: #333; }
        h1, h2, h3 { font-weight: bold; color: #0d47a1; margin: 0; padding: 0; }
        h1 { font-size: 22px; text-align: center; margin-bottom: 5px; }
        h2 { font-size: 18px; text-align: center; margin-bottom: 20px; color: #555; font-weight: normal; }
        h3 { font-size: 16px; border-bottom: 2px solid #1565c0; padding-bottom: 5px; margin-bottom: 15px; margin-top: 25px; color: #1565c0;}
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #bbdefb; padding: 5px; text-align: left; vertical-align: middle; }
        th { background-color: #e3f2fd; font-weight: bold; text-align: center; }
        .header-dark { background-color: #0d47a1; color: #fff; }
        .header-year { background-color: #1976d2; color: #fff; font-size: 11px; }
        .header-month { background-color: #90caf9; font-weight: bold; }
        .total-row, .grand-total-row { font-weight: bold; background-color: #e3f2fd; }
        .grand-total-row { background-color: #0d47a1; color: #fff; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .text-success { color: #1b5e20 !important; }
        .text-danger { color: #b71c1c !important; }
        .page-break { page-break-before: always; }
        #header, #footer { position: fixed; left: 0; right: 0; color: #888; font-size: 9px; }
        #header { top: -25px; }
        #footer { bottom: -25px; }
        .page-number:before { content: "Halaman " counter(page); }
        .chart-container { text-align: center; }
        .chart-error { color: #c62828; font-size: 12px; border: 1px dashed #c62828; padding: 20px; }
    </style>
</head>
<body>
    <div id="header">
        <span><?php echo htmlspecialchars($report_title); ?></span>
        <span style="float: right;">Dicetak: <?php echo date('d-m-Y H:i'); ?></span>
    </div>
    <div id="footer"><div class="page-number" style="text-align: center;"></div></div>

    <h1>Laporan Rekap Penjualan</h1>
    <h2><?php echo htmlspecialchars(($is_specific_year ? "Tahun $selected_option" : "Keseluruhan")); ?></h2>

    <?php if (empty($sales_data)): ?>
        <p style="text-align:center; font-size: 14px; color: red;">Tidak ada data penjualan yang ditemukan untuk periode ini.</p>
    <?php else: ?>
        
        <?php
            // PERSIAPAN DATA GRAFIK DILAKUKAN DI SINI
            $labels = [];
            $datasets_qty = [];
            $datasets_financials = [];
            
            $unit_keuangan = '(dalam Ribuan)';
            $divisor = 1000;
            
            $product_colors = ['#2196f3', '#4caf50', '#ff9800', '#e91e63', '#673ab7'];
            $i = 0;
            foreach ($products as $id => $nama_produk) {
                $datasets_qty[] = ['label' => $nama_produk, 'data' => [], 'backgroundColor' => $product_colors[$i % count($product_colors)]];
                $i++;
            }
            $datasets_financials = [
                ['label' => 'Pendapatan', 'data' => [], 'borderColor' => '#2196f3', 'fill' => false, 'lineTension' => 0.1],
                ['label' => 'Biaya', 'data' => [], 'borderColor' => '#f44336', 'fill' => false, 'lineTension' => 0.1],
                ['label' => 'Laba', 'data' => [], 'borderColor' => '#4caf50', 'fill' => false, 'lineTension' => 0.1],
            ];

            if ($is_specific_year) {
                foreach ($chart_data_source as $d) {
                    $labels[] = $bulan_singkat_indonesia[$d['nomor_bulan']];
                    foreach ($products as $id => $name) {
                        for ($j = 0; $j < count($datasets_qty); $j++) {
                            if ($datasets_qty[$j]['label'] === $name) {
                                $datasets_qty[$j]['data'][] = (int)$d["qty_produk_$id"];
                                break;
                            }
                        }
                    }
                    $rev = 0; $cost = 0; $prof = 0;
                    foreach($products as $id => $name) { $rev += (float)$d["revenue_produk_$id"]; $cost += (float)$d["cost_produk_$id"]; $prof += (float)$d["profit_produk_$id"]; }
                    $datasets_financials[0]['data'][] = round($rev / $divisor); 
                    $datasets_financials[1]['data'][] = round($cost / $divisor); 
                    $datasets_financials[2]['data'][] = round($prof / $divisor);
                }
            } else {
                $unit_keuangan = '(dalam Jutaan)';
                $divisor = 1000000;
                 foreach ($chart_data_source as $d) {
                    $labels[] = $d['tahun'];
                    foreach ($products as $id => $name) {
                        for ($j = 0; $j < count($datasets_qty); $j++) {
                            if ($datasets_qty[$j]['label'] === $name) {
                                $datasets_qty[$j]['data'][] = (int)$d["qty_produk_$id"];
                                break;
                            }
                        }
                    }
                    $rev = 0; $cost = 0; $prof = 0;
                    foreach($products as $id => $name) { $rev += (float)$d["revenue_produk_$id"]; $cost += (float)$d["cost_produk_$id"]; $prof += (float)$d["profit_produk_$id"]; }
                    $datasets_financials[0]['data'][] = round($rev / $divisor); 
                    $datasets_financials[1]['data'][] = round($cost / $divisor); 
                    $datasets_financials[2]['data'][] = round($prof / $divisor);
                }
            }

            // Konfigurasi Chart.js
            $chart_unit_config = [
                'type' => 'bar',
                'data' => ['labels' => $labels, 'datasets' => $datasets_qty],
                'options' => ['title' => ['display' => true, 'text' => 'Jumlah Penjualan (Unit)'], 'legend' => ['position' => 'bottom']]
            ];
            $chart_finance_config = [
                'type' => 'line',
                'data' => ['labels' => $labels, 'datasets' => $datasets_financials],
                'options' => ['title' => ['display' => true, 'text' => 'Ringkasan Keuangan ' . $unit_keuangan], 'legend' => ['position' => 'bottom']]
            ];
            
            $chart_unit_url = generateQuickChartUrl($chart_unit_config);
            $chart_finance_url = generateQuickChartUrl($chart_finance_config);

            $chart_unit_data = get_image_data_from_url($chart_unit_url);
            $chart_finance_data = get_image_data_from_url($chart_finance_url);
        ?>
        
        <h3>Ringkasan Jumlah Pesanan (Unit)</h3>
        <table>
            <thead class="header-dark">
                <tr>
                    <th><?php echo $is_specific_year ? 'Bulan' : 'Tahun / Bulan'; ?></th>
                    <?php foreach ($products as $nama_produk): ?><th><?php echo htmlspecialchars($nama_produk); ?></th><?php endforeach; ?>
                    <th>TOTAL UNIT</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($is_specific_year):
                    $yearly_sub_total_unit_all_products = 0;
                    $yearly_product_sub_totals_qty = array_fill_keys(array_keys($products), 0);
                    foreach ($bulan_indonesia as $bulan_ke => $nama_bulan):
                        $data = $sales_data[$bulan_ke] ?? null;
                        $monthly_total_unit = 0; ?>
                        <tr>
                            <td class="font-bold"><?php echo $nama_bulan; ?></td>
                            <?php foreach ($products as $id => $name):
                                $value = $data ? (int)$data["qty_produk_$id"] : 0;
                                $monthly_total_unit += $value;
                                $yearly_product_sub_totals_qty[$id] += $value;
                                echo '<td class="text-center">' . ($value > 0 ? number_format($value) : '-') . '</td>';
                            endforeach;
                            $yearly_sub_total_unit_all_products += $monthly_total_unit;
                            echo '<td class="text-center font-bold">' . ($monthly_total_unit > 0 ? number_format($monthly_total_unit) : '-') . '</td>';
                        echo '</tr>';
                    endforeach; ?>
                    <tr class="total-row">
                        <th>TOTAL <?php echo $selected_option; ?></th>
                        <?php foreach ($products as $id => $name): ?><th><?php echo number_format($yearly_product_sub_totals_qty[$id]); ?></th><?php endforeach; ?>
                        <th><?php echo number_format($yearly_sub_total_unit_all_products); ?></th>
                    </tr>
                <?php else: // Semua Tahun
                    $overall_grand_total_unit_all_products = 0;
                    $overall_product_grand_totals_qty = array_fill_keys(array_keys($products), 0);
                    foreach ($sales_data as $year => $months):
                        $yearly_sub_total_unit_all_products = 0;
                        $yearly_product_sub_totals_qty = array_fill_keys(array_keys($products), 0);
                        echo '<tr class="header-year"><td colspan="' . (count($products) + 2) . '">' . $year . '</td></tr>';
                        foreach ($bulan_indonesia as $bulan_ke => $nama_bulan):
                            $data = $months[$bulan_ke] ?? null;
                            $monthly_total_unit = 0; ?>
                            <tr>
                                <td class="font-bold" style="padding-left: 15px;"><?php echo $nama_bulan; ?></td>
                                <?php foreach ($products as $id => $name):
                                    $value = $data ? (int)$data["qty_produk_$id"] : 0;
                                    $monthly_total_unit += $value;
                                    $yearly_product_sub_totals_qty[$id] += $value;
                                    echo '<td class="text-center">' . ($value > 0 ? number_format($value) : '-') . '</td>';
                                endforeach;
                                $yearly_sub_total_unit_all_products += $monthly_total_unit;
                                echo '<td class="text-center font-bold">' . ($monthly_total_unit > 0 ? number_format($monthly_total_unit) : '-') . '</td>';
                            echo '</tr>';
                        endforeach; ?>
                        <tr class="total-row">
                            <th>TOTAL <?php echo $year; ?></th>
                            <?php foreach ($products as $id => $name): ?><th><?php echo number_format($yearly_product_sub_totals_qty[$id]); ?></th><?php endforeach; ?>
                            <th><?php echo number_format($yearly_sub_total_unit_all_products); ?></th>
                        </tr>
                        <?php 
                        $overall_grand_total_unit_all_products += $yearly_sub_total_unit_all_products;
                        foreach ($products as $id => $name) { $overall_product_grand_totals_qty[$id] += $yearly_product_sub_totals_qty[$id]; }
                    endforeach; ?>
                    <tr class="grand-total-row">
                        <th>GRAND TOTAL KESELURUHAN</th>
                        <?php foreach ($products as $id => $name): ?><th><?php echo number_format($overall_product_grand_totals_qty[$id]); ?></th><?php endforeach; ?>
                        <th><?php echo number_format($overall_grand_total_unit_all_products); ?></th>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="page-break"></div>
        <h3>Ringkasan Keuangan</h3>
        <table>
            <thead class="header-dark">
                <tr>
                    <th>Bulan / Metrik</th>
                    <?php foreach ($products as $nama_produk): ?><th><?php echo htmlspecialchars($nama_produk); ?></th><?php endforeach; ?>
                    <th>TOTAL</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $metrics = ['revenue' => 'Pendapatan', 'cost' => 'Biaya', 'profit' => 'Laba'];
            if ($is_specific_year) {
                $yearly_totals = [];
                foreach ($metrics as $metric_key => $name) { $yearly_totals[$metric_key] = array_fill_keys(array_keys($products), 0); $yearly_totals[$metric_key]['total'] = 0; }
                foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
                    $data = $sales_data[$bulan_ke] ?? null;
                    echo '<tr class="header-month"><td colspan="' . (count($products) + 2) . '">' . $nama_bulan . '</td></tr>';
                    foreach ($metrics as $metric_key => $metric_name) {
                        echo '<tr><td class="font-bold">' . $metric_name . '</td>';
                        $monthly_metric_total = 0;
                        foreach ($products as $id => $name) {
                            $value = $data ? (float)$data["{$metric_key}_produk_$id"] : 0;
                            $monthly_metric_total += $value;
                            $yearly_totals[$metric_key][$id] += $value;
                            $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success' : 'text-danger') : '';
                            echo '<td class="text-right ' . $class . '">' . formatRupiah($value) . '</td>';
                        }
                        $yearly_totals[$metric_key]['total'] += $monthly_metric_total;
                        $total_class = ($metric_key == 'profit') ? ($monthly_metric_total >= 0 ? 'text-success' : 'text-danger') : '';
                        echo '<td class="text-right font-bold ' . $total_class . '">' . formatRupiah($monthly_metric_total) . '</td></tr>';
                    }
                }
                echo '<tr class="total-row"><th colspan="' . (count($products) + 2) . '">TOTAL ' . $selected_option . '</th></tr>';
                foreach ($metrics as $metric_key => $metric_name) {
                    echo '<tr class="total-row"><th class="font-bold">' . $metric_name . '</th>';
                    foreach ($products as $id => $name) {
                        $value = $yearly_totals[$metric_key][$id];
                        $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success' : 'text-danger') : '';
                        echo '<th class="text-right ' . $class . '">' . formatRupiah($value) . '</th>';
                    }
                    $total_value = $yearly_totals[$metric_key]['total'];
                    $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success' : 'text-danger') : '';
                    echo '<th class="text-right ' . $total_class . '">' . formatRupiah($total_value) . '</th></tr>';
                }
            } else { // Semua Tahun
                $grand_totals = [];
                foreach ($metrics as $mkey => $mname) { $grand_totals[$mkey] = array_fill_keys(array_keys($products), 0); $grand_totals[$mkey]['total'] = 0; }
                foreach ($sales_data as $year => $months_data) {
                    echo '<tr class="header-year"><td colspan="' . (count($products) + 2) . '">' . $year . '</td></tr>';
                    $yearly_totals = [];
                    foreach ($metrics as $mkey => $mname) { $yearly_totals[$mkey] = array_fill_keys(array_keys($products), 0); $yearly_totals[$mkey]['total'] = 0; }
                    foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
                        $data = $months_data[$bulan_ke] ?? null;
                        echo '<tr class="header-month"><td colspan="' . (count($products) + 2) . '">' . $nama_bulan . '</td></tr>';
                        foreach ($metrics as $metric_key => $metric_name) {
                            echo '<tr><td class="font-bold">' . $metric_name . '</td>';
                            $monthly_metric_total = 0;
                            foreach ($products as $id => $name) {
                                $value = $data ? (float)$data["{$metric_key}_produk_$id"] : 0;
                                $monthly_metric_total += $value;
                                $yearly_totals[$metric_key][$id] += $value;
                                $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success' : 'text-danger') : '';
                                echo '<td class="text-right ' . $class . '">' . formatRupiah($value) . '</td>';
                            }
                            $yearly_totals[$metric_key]['total'] += $monthly_metric_total;
                            $total_class = ($metric_key == 'profit') ? ($monthly_metric_total >= 0 ? 'text-success' : 'text-danger') : '';
                            echo '<td class="text-right font-bold ' . $total_class . '">' . formatRupiah($monthly_metric_total) . '</td></tr>';
                        }
                    }
                    echo '<tr class="total-row"><th colspan="' . (count($products) + 2) . '">TOTAL ' . $year . '</th></tr>';
                    foreach ($metrics as $metric_key => $metric_name) {
                        echo '<tr class="total-row"><th class="font-bold">' . $metric_name . '</th>';
                        foreach ($products as $id => $name) {
                            $value = $yearly_totals[$metric_key][$id];
                            $grand_totals[$metric_key][$id] += $value;
                            $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success' : 'text-danger') : '';
                            echo '<th class="text-right ' . $class . '">' . formatRupiah($value) . '</th>';
                        }
                        $total_value = $yearly_totals[$metric_key]['total'];
                        $grand_totals[$metric_key]['total'] += $total_value;
                        $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success' : 'text-danger') : '';
                        echo '<th class="text-right ' . $total_class . '">' . formatRupiah($total_value) . '</th></tr>';
                    }
                }
                echo '<tr class="grand-total-row"><th colspan="' . (count($products) + 2) . '">GRAND TOTAL KESELURUHAN</th></tr>';
                foreach ($metrics as $metric_key => $metric_name) {
                    echo '<tr class="grand-total-row"><th class="font-bold">' . $metric_name . '</th>';
                    foreach ($products as $id => $name) {
                        $value = $grand_totals[$metric_key][$id];
                        $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success' : 'text-danger') : '';
                        echo '<th class="text-right ' . $class . '">' . formatRupiah($value) . '</th>';
                    }
                    $total_value = $grand_totals[$metric_key]['total'];
                    $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success' : 'text-danger') : '';
                    echo '<th class="text-right ' . $total_class . '">' . formatRupiah($total_value) . '</th></tr>';
                }
            }
            ?>
            </tbody>
        </table>

        <div class="page-break"></div>
        <h3>Visualisasi Data</h3>
        <table style="border: none; page-break-inside: avoid;">
            <tr style="border: none;">
                <td style="width: 50%; border: none; padding: 10px;" class="chart-container">
                    <?php if ($chart_unit_data): ?>
                        <img src="data:image/png;base64,<?php echo base64_encode($chart_unit_data); ?>" alt="Grafik Unit" style="max-width: 100%;">
                    <?php else: ?>
                        <div class="chart-error">Gagal memuat grafik penjualan unit.</div>
                    <?php endif; ?>
                </td>
                <td style="width: 50%; border: none; padding: 10px;" class="chart-container">
                     <?php if ($chart_finance_data): ?>
                        <img src="data:image/png;base64,<?php echo base64_encode($chart_finance_data); ?>" alt="Grafik Keuangan" style="max-width: 100%;">
                    <?php else: ?>
                        <div class="chart-error">Gagal memuat grafik keuangan.</div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

    <?php endif; ?>
</body>
</html>
<?php
// 5. RENDER PDF DENGAN DOMPDF
// =============================================================================
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');

// Tambahkan context untuk cURL
$context = stream_context_create([
    'ssl' => [
        'verify_peer' => FALSE,
        'verify_peer_name' => FALSE,
        'allow_self_signed'=> TRUE
    ]
]);

$dompdf = new Dompdf($options);
$dompdf->setHttpContext($context); // Set context pada Dompdf

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

// Tampilkan PDF di browser, jangan paksa download
$dompdf->stream(str_replace(' ', '_', $report_title) . ".pdf", ["Attachment" => false]);

exit();
?>