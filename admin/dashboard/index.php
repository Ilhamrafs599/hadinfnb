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


// ==========================================================================================
// MEMANGGIL FILE KONEKSI DATABASE
// ==========================================================================================
require_once '../partials/koneksi.php';

// ==========================================================================================
// LOGIKA DAN PENGAMBILAN DATA
// ==========================================================================================

// Mengatur locale ke Indonesia untuk format mata uang (Rupiah)
if (class_exists('NumberFormatter')) {
    $formatter = new NumberFormatter('id_ID', NumberFormatter::CURRENCY);
    $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);
} else {
    function format_rupiah($number) {
        return 'Rp ' . number_format($number, 0, ',', '.');
    }
}

function format_uang($number) {
    global $formatter;
    if (isset($formatter)) {
        return $formatter->format(floatval($number));
    }
    return format_rupiah(floatval($number));
}


// 1. KPI Card: Total Transaksi Pelanggan
$query_pelanggan = "SELECT COUNT(nama_pembeli) as total_pelanggan FROM penjualan";
$result_pelanggan = $koneksi->query($query_pelanggan);
$total_pelanggan = $result_pelanggan->fetch_assoc()['total_pelanggan'] ?? 0;

// 2. KPI Card: Total Laba
$query_laba = "SELECT SUM(laba) as total_laba FROM penjualan";
$result_laba = $koneksi->query($query_laba);
$total_laba = $result_laba->fetch_assoc()['total_laba'] ?? 0;

// 3. KPI Card: Total Produk Terjual
$query_produk_terjual = "SELECT SUM(jumlah_terjual) as total_produk_terjual FROM penjualan";
$result_produk_terjual = $koneksi->query($query_produk_terjual);
$total_produk_terjual = $result_produk_terjual->fetch_assoc()['total_produk_terjual'] ?? 0;

// 4. KPI Card: Total Sales (Penjualan)
$query_penjualan = "SELECT SUM(total_harga) as total_penjualan FROM penjualan";
$result_penjualan = $koneksi->query($query_penjualan);
$total_penjualan = $result_penjualan->fetch_assoc()['total_penjualan'] ?? 0;

// 5. Grafik Penjualan (3 Bulan Terakhir)
$query_grafik_bulanan = "
    SELECT 
        DATE_FORMAT(tanggal_penjualan, '%b') as bulan, 
        SUM(total_harga) as total 
    FROM penjualan 
    WHERE tanggal_penjualan >= CURDATE() - INTERVAL 3 MONTH 
    GROUP BY YEAR(tanggal_penjualan), MONTH(tanggal_penjualan) 
    ORDER BY YEAR(tanggal_penjualan), MONTH(tanggal_penjualan) ASC";
$result_grafik_bulanan = $koneksi->query($query_grafik_bulanan);

$labels_bulanan = [];
$data_bulanan = [];
if ($result_grafik_bulanan->num_rows > 0) {
    while($row = $result_grafik_bulanan->fetch_assoc()) {
        $labels_bulanan[] = $row['bulan'];
        $data_bulanan[] = $row['total'];
    }
}

// 6. Laba Minggu Ini
$query_laba_mingguan = "SELECT SUM(laba) as laba_minggu_ini FROM penjualan WHERE DATE(tanggal_penjualan) >= CURDATE() - INTERVAL 6 DAY";
$result_laba_mingguan = $koneksi->query($query_laba_mingguan);
$laba_minggu_ini = $result_laba_mingguan->fetch_assoc()['laba_minggu_ini'] ?? 0;

// 7. Tabel Pesanan Terbaru
$query_pesanan_terbaru = "
    SELECT p.nomor_invoice, 'Produk Fiktif' AS nama_produk, p.jumlah_terjual, p.metode_pembayaran, p.total_harga
    FROM penjualan p
    ORDER BY p.tanggal_penjualan DESC
    LIMIT 5";
$result_pesanan_terbaru = $koneksi->query($query_pesanan_terbaru);

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <title>Dasbor Penjualan | Akuadin</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="description" content="Dasbor Penjualan Dinamis yang dibuat menggunakan template Mantis dan PHP.">
  <meta name="author" content="CodedThemes & Gemini">

  <link rel="icon" href="../../dist/assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../../dist/assets/fonts/tabler-icons.min.css" >
  <link rel="stylesheet" href="../../dist/assets/fonts/feather.css" >
  <link rel="stylesheet" href="../../dist/assets/fonts/fontawesome.css" >
  <link rel="stylesheet" href="../../dist/assets/fonts/material.css" >
  <link rel="stylesheet" href="../../dist/assets/css/style.css" id="main-style-link" >
  <link rel="stylesheet" href="../../dist/assets/css/style-preset.css" >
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
                <li class="breadcrumb-item"><a href="javascript: void(0)">Dashboard</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-md-6 col-xl-3">
          <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-2 f-w-400 text-muted">Total Transaksi Pelanggan</h6>
                        <h4 class="mb-3"><?= number_format($total_pelanggan) ?></h4>
                        <p class="mb-0 text-muted text-sm">Total transaksi (termasuk berulang)</p>
                    </div>
                    <div>
                        <i class="fas fa-users display-5 text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-2 f-w-400 text-muted">Total Laba</h6>
                        <h4 class="mb-3"><?= format_uang($total_laba) ?></h4>
                        <p class="mb-0 text-muted text-sm">Keuntungan bersih dari penjualan</p>
                    </div>
                    <div>
                        <i class="fas fa-wallet display-5 text-success opacity-50"></i>
                    </div>
                </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-2 f-w-400 text-muted">Total Produk Terjual</h6>
                        <h4 class="mb-3"><?= number_format($total_produk_terjual) ?></h4>
                        <p class="mb-0 text-muted text-sm">Jumlah semua item produk terjual</p>
                    </div>
                    <div>
                        <i class="fas fa-box display-5 text-warning opacity-50"></i>
                    </div>
                </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-2 f-w-400 text-muted">Total Penjualan</h6>
                        <h4 class="mb-3"><?= format_uang($total_penjualan) ?></h4>
                        <p class="mb-0 text-muted text-sm">Total pendapatan kotor</p>
                    </div>
                    <div>
                        <i class="fas fa-cash-register display-5 text-danger opacity-50"></i>
                    </div>
                </div>
            </div>
          </div>
        </div>

        <div class="col-md-12 col-xl-8">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="mb-0">Grafik Penjualan (3 Bulan Terakhir)</h5>
          </div>
          <div class="card">
            <div class="card-body">
              <div id="penjualan-chart"></div>
            </div>
          </div>
        </div>
        <div class="col-md-12 col-xl-4">
          <h5 class="mb-3">Laba Minggu Ini</h5>
          <div class="card">
            <div class="card-body">
              <h6 class="mb-2 f-w-400 text-muted">Statistik 7 Hari Terakhir</h6>
              <h3 class="mb-3"><?= format_uang($laba_minggu_ini) ?></h3>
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

  <script src="../../dist/assets/js/plugins/apexcharts.min.js"></script>
  <script src="../../dist/assets/js/plugins/popper.min.js"></script>
  <script src="../../dist/assets/js/plugins/simplebar.min.js"></script>
  <script src="../../dist/assets/js/plugins/bootstrap.min.js"></script>
  <script src="../../dist/assets/js/fonts/custom-font.js"></script>
  <script src="../../dist/assets/js/pcoded.js"></script>
  <script src="../../dist/assets/js/plugins/feather.min.js"></script>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      // Mengambil data dari PHP
      const labelsBulanan = <?= json_encode($labels_bulanan) ?>;
      const dataBulanan = <?= json_encode($data_bulanan) ?>;

      var options = {
        chart: { type: 'area', height: 350, toolbar: { show: false } },
        noData: {
          text: "Tidak ada data penjualan dalam 3 bulan terakhir.",
          align: 'center',
          verticalAlign: 'middle',
          style: { color: "#6c757d", fontSize: '14px' }
        },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 2 },
        series: [{ name: 'Penjualan', data: dataBulanan }],
        xaxis: { categories: labelsBulanan, labels: { style: { colors: '#8A92A6' } } },
        yaxis: {
          labels: {
            formatter: function (value) {
              return "Rp " + new Intl.NumberFormat('id-ID').format(value);
            },
            style: { colors: '#8A92A6' }
          }
        },
        tooltip: { y: { formatter: (val) => `Rp ${new Intl.NumberFormat('id-ID').format(val)}` } },
        grid: { borderColor: '#e0e0e0', strokeDashArray: 4 },
        colors: ['#5E81F4']
      };

      var chart = new ApexCharts(document.querySelector("#penjualan-chart"), options);
      chart.render();
    });
  </script>
</body>
</html>
<?php
$koneksi->close();
?>
