<?php
session_start();

// ==========================================================================================
// PENGAMANAN HALAMAN DAN PENGAMBILAN DATA SESI
// ==========================================================================================
// Cek jika pengguna belum login, maka arahkan ke halaman login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: ../../auth/login.php'); // Sesuaikan path ini ke halaman login Anda
    
    exit;
}

// Mengambil nama lengkap dan peran dari sesi untuk ditampilkan di halaman
$nama_user_login = $_SESSION['nama_lengkap'];
$peran_user_login = $_SESSION['peran'];

// Pastikan file koneksi ada
require_once '../partials/koneksi.php';

// Set zona waktu
date_default_timezone_set('Asia/Makassar');

// Ambil daftar tahun yang tersedia untuk filter
$years_query = $koneksi->query("SELECT DISTINCT YEAR(tanggal_penjualan) AS tahun FROM penjualan ORDER BY tahun DESC");
$available_years = [];
while ($row = $years_query->fetch_assoc()) {
    $available_years[] = $row['tahun'];
}

// Tentukan opsi tahun yang dipilih, default ke tahun terbaru jika ada
$selected_option = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$is_specific_year = is_numeric($selected_option);

// Ambil daftar produk
$products_query = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY id ASC");
$products = [];
while ($row = $products_query->fetch_assoc()) {
    $products[$row['id']] = $row['nama_produk'];
}

// --- PERSIAPAN DATA ---
$sales_data = [];
$json_data_for_chart = "[]"; // Default JSON kosong

// Array untuk memetakan nomor bulan ke nama bulan dalam Bahasa Indonesia
$month_map_full = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April", 5 => "Mei", 6 => "Juni",
    7 => "Juli", 8 => "Agustus", 9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
];
$month_map_short = [
    1 => "Jan", 2 => "Feb", 3 => "Mar", 4 => "Apr", 5 => "Mei", 6 => "Jun",
    7 => "Jul", 8 => "Agu", 9 => "Sep", 10 => "Okt", 11 => "Nov", 12 => "Des"
];


// --- BAGIAN UTAMA LOGIKA DATA ---

// Buat query dasar untuk pivot bulanan yang akan digunakan
$base_monthly_sql = "SELECT YEAR(p.tanggal_penjualan) AS tahun, MONTH(p.tanggal_penjualan) AS nomor_bulan, ";
$case_statements = [];
foreach ($products as $id => $nama) {
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.jumlah_terjual ELSE 0 END) AS 'qty_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_harga ELSE 0 END) AS 'revenue_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_biaya ELSE 0 END) AS 'cost_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.laba ELSE 0 END) AS 'profit_produk_$id'";
}
$base_monthly_sql .= implode(",\n", $case_statements);
$base_monthly_sql .= " FROM penjualan p ";

// Menyiapkan data untuk grafik
$chart_categories = [];
$chart_series_qty = [];
foreach ($products as $id => $nama_produk) {
    $chart_series_qty[] = ['name' => $nama_produk, 'data' => []];
}
$chart_series_financials = [['name' => 'Pendapatan', 'data' => []], ['name' => 'Biaya', 'data' => []], ['name' => 'Laba', 'data' => []]];

if ($is_specific_year) {
    // **LOGIKA UNTUK TAHUN SPESIFIK**
    $sql_monthly = $base_monthly_sql . " WHERE YEAR(p.tanggal_penjualan) = ? GROUP BY tahun, nomor_bulan ORDER BY tahun, nomor_bulan ASC;";
    $stmt = $koneksi->prepare($sql_monthly);
    $stmt->bind_param("i", $selected_option);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $total_qty_check = 0;
        foreach ($products as $id => $name) {
            $total_qty_check += (int)$row["qty_produk_$id"];
        }
        if ($total_qty_check > 0) {
            $bulan_indonesia = $month_map_full[$row['nomor_bulan']];
            // Data untuk tabel
            $sales_data[$bulan_indonesia] = $row;
            // Data untuk grafik
            $chart_categories[] = $month_map_short[$row['nomor_bulan']];
            
            foreach ($products as $id => $nama_produk) {
                foreach ($chart_series_qty as &$series) {
                    if ($series['name'] === $nama_produk) {
                        $series['data'][] = (int)$row["qty_produk_$id"];
                        break;
                    }
                }
            }
            $revenue = 0; $cost = 0; $profit = 0;
            foreach ($products as $id => $name) {
                $revenue += (float)$row["revenue_produk_$id"];
                $cost += (float)$row["cost_produk_$id"];
                $profit += (float)$row["profit_produk_$id"];
            }
            $chart_series_financials[0]['data'][] = $revenue;
            $chart_series_financials[1]['data'][] = $cost;
            $chart_series_financials[2]['data'][] = $profit;
        }
    }
    $stmt->close();

} else {
    // **LOGIKA UNTUK "SEMUA TAHUN"**
    $sql_all_monthly = $base_monthly_sql . " GROUP BY tahun, nomor_bulan ORDER BY tahun, nomor_bulan ASC;";
    $result_all_monthly = $koneksi->query($sql_all_monthly);
    if ($result_all_monthly) {
        while ($row = $result_all_monthly->fetch_assoc()) {
            $total_qty_check = 0;
            foreach ($products as $id => $name) {
                $total_qty_check += (int)$row["qty_produk_$id"];
            }
            if ($total_qty_check > 0) {
                $bulan_indonesia = $month_map_full[$row['nomor_bulan']];
                // Data untuk tabel
                $sales_data[$row['tahun']][$bulan_indonesia] = $row;
                // Data untuk grafik
                $chart_categories[] = $month_map_short[$row['nomor_bulan']] . ' ' . substr($row['tahun'], -2);
                
                foreach ($products as $id => $nama_produk) {
                    foreach ($chart_series_qty as &$series) {
                        if ($series['name'] === $nama_produk) {
                            $series['data'][] = (int)$row["qty_produk_$id"];
                            break;
                        }
                    }
                }
                $revenue = 0; $cost = 0; $profit = 0;
                foreach ($products as $id => $name) {
                    $revenue += (float)$row["revenue_produk_$id"];
                    $cost += (float)$row["cost_produk_$id"];
                    $profit += (float)$row["profit_produk_$id"];
                }
                $chart_series_financials[0]['data'][] = $revenue;
                $chart_series_financials[1]['data'][] = $cost;
                $chart_series_financials[2]['data'][] = $profit;
            }
        }
    }
}

// Persiapan data JSON untuk dikirim ke JavaScript
if (!empty($sales_data)) {
    $json_data_for_chart = json_encode([
        'categories' => $chart_categories,
        'series_qty' => $chart_series_qty,
        'series_financials' => $chart_series_financials
    ]);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Laporan Rekap Penjualan | Aplikasi Akuadin</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    
    <link rel="icon" href="../../dist/assets/images/favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
    <link rel="stylesheet" href="../../dist/assets/fonts/tabler-icons.min.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/feather.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/fontawesome.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/material.css">
    <link rel="stylesheet" href="../../dist/assets/css/style.css" id="main-style-link">
    <link rel="stylesheet" href="../../dist/assets/css/style-preset.css">

    <style>
        .table-responsive th,
        .table-responsive td {
            white-space: nowrap;
            padding: 10px 12px;
            vertical-align: middle;
        }
        .text-success-profit {
            color: #28a745 !important;
            font-weight: 600;
        }
        .text-danger-profit {
            color: #dc3545 !important;
            font-weight: 600;
        }
        .year-header {
            background-color: #00529B !important;
            color: #ffffff !important;
            text-align: left;
            font-weight: bold;
            font-size: 1.1rem;
        }
        .month-header {
            background-color: #e9ecef;
            font-weight: bold;
            border-top: 2px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
        }
        .metric-row td {
            border-bottom: 1px solid #f0f0f0;
        }
        .metric-row:last-child td {
            border-bottom: 2px solid #dee2e6;
        }
    </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <?php include '../partials/sidebar.php'; ?>
    <?php include '../partials/navbar.php'; ?>

    <div class="pc-container">
        <div class="pc-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="#">Akuadin</a></li>
                                <li class="breadcrumb-item">Laporan</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" action="" class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label for="tahun" class="form-label">Pilih Tampilan</label>
                                    <select name="tahun" id="tahun" class="form-select" onchange="this.form.submit()">
                                        <option value="semua" <?php if ($selected_option == 'semua') echo 'selected'; ?>>Semua Tahun</option>
                                        <?php foreach ($available_years as $year): ?>
                                            <option value="<?php echo $year; ?>" <?php if ($year == $selected_option) echo 'selected'; ?>>Tahun <?php echo $year; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <a href="export_excel.php?tahun=<?php echo htmlspecialchars($selected_option); ?>" class="btn btn-success w-100" target="_blank"><i class="ti ti-file-spreadsheet me-2"></i>Export Excel</a>
                                </div>
                                <div class="col-md-2">
                                    <a href="export_pdf.php?tahun=<?php echo htmlspecialchars($selected_option); ?>" class="btn btn-danger w-100" target="_blank"><i class="ti ti-file-type-pdf me-2"></i>Export PDF</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <?php if (!empty($sales_data)): ?>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Grafik Jumlah Pesanan (Unit) - <?php echo $is_specific_year ? "Tahun $selected_option" : 'Keseluruhan'; ?></h5>
                                </div>
                                <div class="card-body">
                                    <div id="chartUnitSales"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Grafik Keuangan - <?php echo $is_specific_year ? "Tahun $selected_option" : 'Keseluruhan'; ?></h5>
                                </div>
                                <div class="card-body">
                                    <div id="chartFinancials"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Ringkasan Jumlah Pesanan (Unit) - <?php echo $is_specific_year ? "Tahun $selected_option" : "Keseluruhan"; ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover text-center">
                                    <thead class="table-dark">
                                        <tr>
                                            <th class="text-start"><?php echo $is_specific_year ? 'Bulan' : 'Tahun / Bulan'; ?></th>
                                            <?php foreach ($products as $nama_produk): ?>
                                                <th><?php echo htmlspecialchars($nama_produk); ?></th>
                                            <?php endforeach; ?>
                                            <th>TOTAL UNIT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($sales_data)): ?>
                                            <tr><td colspan="<?php echo count($products) + 2; ?>">Tidak ada data penjualan yang ditemukan.</td></tr>
                                        <?php else: ?>
                                            <?php if ($is_specific_year): ?>
                                                <?php
                                                $yearly_sub_total_unit_all_products = 0;
                                                $yearly_product_sub_totals_qty = array_fill_keys(array_keys($products), 0);
                                                foreach ($sales_data as $month_name => $data):
                                                    $monthly_total_unit = 0;
                                                ?>
                                                    <tr>
                                                        <td class="text-start fw-bold"><?php echo $month_name; ?></td>
                                                        <?php foreach ($products as $id => $name):
                                                            $value = (int)$data["qty_produk_$id"];
                                                            $monthly_total_unit += $value;
                                                            $yearly_product_sub_totals_qty[$id] += $value;
                                                            echo '<td>' . ($value > 0 ? number_format($value) : '-') . '</td>';
                                                        endforeach;
                                                        $yearly_sub_total_unit_all_products += $monthly_total_unit;
                                                        ?>
                                                        <td class="fw-bold"><?php echo ($monthly_total_unit > 0 ? number_format($monthly_total_unit) : '-'); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr class="table-light">
                                                    <th class="text-start">TOTAL <?php echo $selected_option; ?></th>
                                                    <?php foreach ($products as $id => $name): ?>
                                                        <th><?php echo number_format($yearly_product_sub_totals_qty[$id]); ?></th>
                                                    <?php endforeach; ?>
                                                    <th><?php echo number_format($yearly_sub_total_unit_all_products); ?></th>
                                                </tr>
                                            <?php else: // "Semua Tahun"
                                                $overall_grand_total_unit_all_products = 0;
                                                $overall_product_grand_totals_qty = array_fill_keys(array_keys($products), 0);
                                                foreach ($sales_data as $year => $months):
                                                    $yearly_sub_total_unit_all_products = 0;
                                                    $yearly_product_sub_totals_qty = array_fill_keys(array_keys($products), 0);
                                                ?>
                                                    <tr class="year-header"><td colspan="<?php echo count($products) + 2; ?>">TAHUN <?php echo $year; ?></td></tr>
                                                    <?php foreach ($months as $month_name => $data):
                                                        $monthly_total_unit = 0;
                                                    ?>
                                                        <tr>
                                                            <td class="text-start fw-bold ps-4"><?php echo $month_name; ?></td>
                                                            <?php foreach ($products as $id => $name):
                                                                $value = (int)$data["qty_produk_$id"];
                                                                $monthly_total_unit += $value;
                                                                $yearly_product_sub_totals_qty[$id] += $value;
                                                                echo '<td>' . ($value > 0 ? number_format($value) : '-') . '</td>';
                                                            endforeach;
                                                            $yearly_sub_total_unit_all_products += $monthly_total_unit;
                                                            ?>
                                                            <td class="fw-bold"><?php echo ($monthly_total_unit > 0 ? number_format($monthly_total_unit) : '-'); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <tr class="table-light">
                                                        <th class="text-start">TOTAL <?php echo $year; ?></th>
                                                        <?php foreach ($products as $id => $name): ?>
                                                            <th><?php echo number_format($yearly_product_sub_totals_qty[$id]); ?></th>
                                                        <?php endforeach; ?>
                                                        <th><?php echo number_format($yearly_sub_total_unit_all_products); ?></th>
                                                    </tr>
                                                <?php
                                                    $overall_grand_total_unit_all_products += $yearly_sub_total_unit_all_products;
                                                    foreach ($products as $id => $name) {
                                                        $overall_product_grand_totals_qty[$id] += $yearly_product_sub_totals_qty[$id];
                                                    }
                                                endforeach;
                                                ?>
                                                <tr class="table-dark">
                                                    <th class="text-start">GRAND TOTAL KESELURUHAN</th>
                                                    <?php foreach ($products as $id => $name): ?>
                                                        <th><?php echo number_format($overall_product_grand_totals_qty[$id]); ?></th>
                                                    <?php endforeach; ?>
                                                    <th><?php echo number_format($overall_grand_total_unit_all_products); ?></th>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Ringkasan Keuangan - <?php echo $is_specific_year ? "Tahun $selected_option" : "Keseluruhan"; ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th class="text-start">Bulan / Metrik</th>
                                            <?php foreach ($products as $nama_produk): ?>
                                                <th class="text-center"><?php echo htmlspecialchars($nama_produk); ?></th>
                                            <?php endforeach; ?>
                                            <th class="text-center">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $metrics = ['revenue' => 'Pendapatan (Omset)', 'cost' => 'Biaya', 'profit' => 'Laba'];
                                        if (empty($sales_data)):
                                        ?>
                                            <tr><td colspan="<?php echo count($products) + 2; ?>" class="text-center">Tidak ada data penjualan yang ditemukan.</td></tr>
                                        <?php else:
                                            if ($is_specific_year) {
                                                $yearly_totals = [];
                                                foreach ($metrics as $metric_key => $name) {
                                                    $yearly_totals[$metric_key] = array_fill_keys(array_keys($products), 0);
                                                    $yearly_totals[$metric_key]['total'] = 0;
                                                }
                                                foreach ($sales_data as $month_name => $data) {
                                                    echo '<tr><td colspan="' . (count($products) + 2) . '" class="text-start fw-bold month-header">' . $month_name . '</td></tr>';
                                                    foreach ($metrics as $metric_key => $metric_name) {
                                                        echo '<tr class="metric-row"><td class="text-start ps-4">' . $metric_name . '</td>';
                                                        $monthly_metric_total = 0;
                                                        foreach ($products as $id => $name) {
                                                            $value = (float)$data["{$metric_key}_produk_$id"];
                                                            $monthly_metric_total += $value;
                                                            $yearly_totals[$metric_key][$id] += $value;
                                                            $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                            echo '<td class="text-end ' . $class . '">Rp ' . number_format($value, 0, ',', '.') . '</td>';
                                                        }
                                                        $yearly_totals[$metric_key]['total'] += $monthly_metric_total;
                                                        $total_class = ($metric_key == 'profit') ? ($monthly_metric_total >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                        echo '<td class="fw-bold text-end ' . $total_class . '">Rp ' . number_format($monthly_metric_total, 0, ',', '.') . '</td></tr>';
                                                    }
                                                }
                                                echo '<tr><td colspan="' . (count($products) + 2) . '" class="text-start fw-bold month-header table-light">TOTAL ' . $selected_option . '</td></tr>';
                                                foreach ($metrics as $metric_key => $metric_name) {
                                                    echo '<tr class="table-light total-year-row"><th class="text-start ps-4">' . $metric_name . '</th>';
                                                    foreach ($products as $id => $name) {
                                                        $value = $yearly_totals[$metric_key][$id];
                                                        $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                        echo '<th class="text-end ' . $class . '">Rp ' . number_format($value, 0, ',', '.') . '</th>';
                                                    }
                                                    $total_value = $yearly_totals[$metric_key]['total'];
                                                    $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                    echo '<th class="text-end ' . $total_class . '">Rp ' . number_format($total_value, 0, ',', '.') . '</th></tr>';
                                                }
                                            } else { // "Semua Tahun"
                                                $grand_totals = [];
                                                foreach ($metrics as $metric_key => $name) {
                                                    $grand_totals[$metric_key] = array_fill_keys(array_keys($products), 0);
                                                    $grand_totals[$metric_key]['total'] = 0;
                                                }
                                                foreach ($sales_data as $year => $months_data) {
                                                    echo '<tr class="year-header"><td colspan="' . (count($products) + 2) . '">TAHUN ' . $year . '</td></tr>';
                                                    $yearly_totals = [];
                                                    foreach ($metrics as $metric_key => $name) {
                                                        $yearly_totals[$metric_key] = array_fill_keys(array_keys($products), 0);
                                                        $yearly_totals[$metric_key]['total'] = 0;
                                                    }
                                                    foreach ($months_data as $month_name => $data) {
                                                        echo '<tr><td colspan="' . (count($products) + 2) . '" class="text-start fw-bold month-header">' . $month_name . '</td></tr>';
                                                        foreach ($metrics as $metric_key => $metric_name) {
                                                            echo '<tr class="metric-row"><td class="text-start ps-4">' . $metric_name . '</td>';
                                                            $monthly_metric_total = 0;
                                                            foreach ($products as $id => $name) {
                                                                $value = (float)$data["{$metric_key}_produk_$id"];
                                                                $monthly_metric_total += $value;
                                                                $yearly_totals[$metric_key][$id] += $value;
                                                                $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                                echo '<td class="text-end ' . $class . '">Rp ' . number_format($value, 0, ',', '.') . '</td>';
                                                            }
                                                            $yearly_totals[$metric_key]['total'] += $monthly_metric_total;
                                                            $total_class = ($metric_key == 'profit') ? ($monthly_metric_total >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                            echo '<td class="fw-bold text-end ' . $total_class . '">Rp ' . number_format($monthly_metric_total, 0, ',', '.') . '</td></tr>';
                                                        }
                                                    }
                                                    echo '<tr><td colspan="' . (count($products) + 2) . '" class="text-start fw-bold month-header table-light">TOTAL ' . $year . '</td></tr>';
                                                    foreach ($metrics as $metric_key => $metric_name) {
                                                        echo '<tr class="table-light total-year-row"><th class="text-start ps-4">' . $metric_name . '</th>';
                                                        foreach ($products as $id => $name) {
                                                            $value = $yearly_totals[$metric_key][$id];
                                                            $grand_totals[$metric_key][$id] += $value;
                                                            $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                            echo '<th class="text-end ' . $class . '">Rp ' . number_format($value, 0, ',', '.') . '</th>';
                                                        }
                                                        $total_value = $yearly_totals[$metric_key]['total'];
                                                        $grand_totals[$metric_key]['total'] += $total_value;
                                                        $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                        echo '<th class="text-end ' . $total_class . '">Rp ' . number_format($total_value, 0, ',', '.') . '</th></tr>';
                                                    }
                                                }
                                                echo '<tr class="table-dark"><th colspan="' . (count($products) + 2) . '" class="text-start">GRAND TOTAL KESELURUHAN</th></tr>';
                                                foreach ($metrics as $metric_key => $metric_name) {
                                                    echo '<tr class="table-dark"><th class="text-start ps-4">' . $metric_name . '</th>';
                                                    foreach ($products as $id => $name) {
                                                        $value = $grand_totals[$metric_key][$id];
                                                        $class = ($metric_key == 'profit') ? ($value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                        echo '<th class="text-end ' . $class . '">Rp ' . number_format($value, 0, ',', '.') . '</th>';
                                                    }
                                                    $total_value = $grand_totals[$metric_key]['total'];
                                                    $total_class = ($metric_key == 'profit') ? ($total_value >= 0 ? 'text-success-profit' : 'text-danger-profit') : '';
                                                    echo '<th class="text-end ' . $total_class . '">Rp ' . number_format($total_value, 0, ',', '.') . '</th></tr>';
                                                }
                                            }
                                        endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <footer class="pc-footer">
        <div class="footer-wrapper container-fluid">
            <div class="row">
                <div class="col-sm my-1">
                    <p class="m-0">Akuadin &copy; <?= date('Y') ?></p>
                </div>
            </div>
        </div>
    </footer>

    <script src="../../dist/assets/js/plugins/popper.min.js"></script>
    <script src="../../dist/assets/js/plugins/simplebar.min.js"></script>
    <script src="../../dist/assets/js/plugins/bootstrap.min.js"></script>
    <script src="../../dist/assets/js/fonts/custom-font.js"></script>
    <script src="../../dist/assets/js/pcoded.js"></script>
    <script src="../../dist/assets/js/plugins/feather.min.js"></script>

    <script src="../../dist/assets/js/plugins/apexcharts.min.js"></script>

    <?php if (!empty($sales_data)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const chartData = JSON.parse('<?php echo $json_data_for_chart; ?>');
                const formatRupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);

                // Fungsi untuk membersihkan elemen chart sebelum render ulang
                const clearChart = (selector) => {
                    const el = document.querySelector(selector);
                    if (el) el.innerHTML = '';
                };
                clearChart("#chartUnitSales");
                clearChart("#chartFinancials");

                // Opsi untuk Grafik Jumlah Pesanan (Unit) - LINE
                var optionsUnit = {
                    chart: { type: 'line', height: 350, zoom: { enabled: true } },
                    stroke: { curve: 'smooth', width: 3 },
                    series: chartData.series_qty,
                    xaxis: {
                        categories: chartData.categories,
                        title: { text: 'Periode' },
                        labels: {
                            rotate: -45,
                            rotateAlways: false,
                            trim: true,
                            minHeight: 60
                        }
                    },
                    yaxis: { title: { text: 'Jumlah Unit' } },
                    tooltip: { y: { formatter: (val) => val + " unit" } },
                    legend: { position: 'top' }
                };
                new ApexCharts(document.querySelector("#chartUnitSales"), optionsUnit).render();

                // Opsi untuk Grafik Keuangan - BAR
                var optionsFinancials = {
                    chart: { type: 'bar', height: 350, zoom: { enabled: true } },
                    series: chartData.series_financials,
                    xaxis: {
                        categories: chartData.categories,
                        title: { text: 'Periode' },
                        labels: {
                            rotate: -45,
                            rotateAlways: false,
                            trim: true,
                            minHeight: 60
                        }
                    },
                    yaxis: {
                        title: { text: 'Jumlah (Rp)' },
                        labels: { formatter: formatRupiah }
                    },
                    tooltip: { y: { formatter: formatRupiah } },
                    plotOptions: { bar: { horizontal: false, columnWidth: '75%' } },
                    dataLabels: { enabled: false },
                    colors: ['#008FFB', '#F44336', '#28a745'], // Biru, Merah, Hijau
                    legend: { position: 'top' }
                };
                new ApexCharts(document.querySelector("#chartFinancials"), optionsFinancials).render();
            });
        </script>
    <?php endif; ?>
</body>

</html>