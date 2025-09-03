<?php
date_default_timezone_set('Asia/Makassar');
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
require_once '../partials/koneksi.php'; // Pastikan path ini benar!

// --- FILTER BULANAN ---
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
list($tahun, $bulan) = explode('-', $filter_bulan);

// --- Kueri data untuk Rangkuman & Grafik ---
// 1. Kalkulasi untuk Rangkuman Keuangan
$stmt_summary = $koneksi->prepare("SELECT SUM(total_harga) as total_omset, SUM(total_biaya) as total_modal_terjual, SUM(laba) as total_laba FROM penjualan WHERE YEAR(tanggal_penjualan) = ? AND MONTH(tanggal_penjualan) = ?");
$stmt_summary->bind_param("ii", $tahun, $bulan);
$stmt_summary->execute();
$summary = $stmt_summary->get_result()->fetch_assoc();
$stmt_summary->close();

$total_omset = $summary['total_omset'] ?? 0;
$total_biaya = $summary['total_modal_terjual'] ?? 0;
$total_laba = $summary['total_laba'] ?? 0;

// 2. Data untuk Grafik
$stmt_grafik = $koneksi->prepare("SELECT DATE(tanggal_penjualan) as tanggal, SUM(total_harga) as omset_harian FROM penjualan WHERE YEAR(tanggal_penjualan) = ? AND MONTH(tanggal_penjualan) = ? GROUP BY DATE(tanggal_penjualan) ORDER BY tanggal ASC");
$stmt_grafik->bind_param("ii", $tahun, $bulan);
$stmt_grafik->execute();
$hasil_grafik = $stmt_grafik->get_result();
$data_grafik = [];
while ($row = $hasil_grafik->fetch_assoc()) {
    $data_grafik[] = ['x' => $row['tanggal'], 'y' => $row['omset_harian']];
}
$stmt_grafik->close();
$json_data_grafik = json_encode($data_grafik);

// 3. Data Laporan Mingguan
$stmt_weekly = $koneksi->prepare("SELECT YEARWEEK(tanggal_penjualan, 1) as minggu, MIN(DATE(tanggal_penjualan)) as tgl_awal, MAX(DATE(tanggal_penjualan)) as tgl_akhir, SUM(total_harga) as omset_mingguan, SUM(laba) as laba_mingguan FROM penjualan WHERE YEAR(tanggal_penjualan) = ? AND MONTH(tanggal_penjualan) = ? GROUP BY minggu ORDER BY minggu ASC");
$stmt_weekly->bind_param("ii", $tahun, $bulan);
$stmt_weekly->execute();
$laporan_mingguan = $stmt_weekly->get_result();
$stmt_weekly->close();

// 4. Ambil data untuk tabel detail dan modal
$hasil_produk = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY nama_produk ASC");
$daftar_produk = [];
while ($row = $hasil_produk->fetch_assoc()) {
    $daftar_produk[] = $row;
}
$query_penjualan = "SELECT p.*, pr.nama_produk FROM penjualan p JOIN produk pr ON p.id_produk = pr.id WHERE YEAR(p.tanggal_penjualan) = $tahun AND MONTH(p.tanggal_penjualan) = $bulan ORDER BY p.tanggal_penjualan DESC, p.id DESC";
$hasil_penjualan = $koneksi->query($query_penjualan);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Dashboard Penjualan</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">

    <!-- [Favicon] icon -->
    <link rel="icon" href="../../dist/assets/images/favicon.svg" type="image/x-icon"> <!-- [Google Font] Family -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
    <link rel="stylesheet" href="../../dist/assets/fonts/tabler-icons.min.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/feather.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/fontawesome.css">
    <link rel="stylesheet" href="../../dist/assets/fonts/material.css">
    <link rel="stylesheet" href="../../dist/assets/css/style.css" id="main-style-link">
    <link rel="stylesheet" href="../../dist/assets/css/style-preset.css">

</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    <?php include '../partials/sidebar.php'; ?>
    <?php include '../partials/navbar.php'; ?>

    <div class="pc-container">
        <div class="pc-content">
                   <!-- [ breadcrumb ] start -->
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="../dashboard/index.html">Akuadin</a></li>
                <li class="breadcrumb-item"><a href="javascript: void(0)">Data Penjualan</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <!-- [ breadcrumb ] end -->

            <div class="row">
                <?php if (isset($_SESSION['pesan'])): ?>
                    <div class="col-md-12">
                        <div class="alert alert-<?php echo $_SESSION['pesan']['jenis']; ?> alert-dismissible fade show" role="alert"><?php echo $_SESSION['pesan']['isi']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                    </div>
                    <?php unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" id="filterForm" class="row g-3 align-items-center">
                                <div class="col-md-4">
                                    <label for="bulan" class="form-label">Tampilkan Data untuk Bulan</label>
                                    <input type="month" class="form-control" name="bulan" id="bulan" value="<?php echo htmlspecialchars($filter_bulan); ?>">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h5>Rangkuman Keuangan (<?php echo date('F Y', strtotime($filter_bulan)); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-4 col-6"><i class="ti ti-trending-up ti-2x text-success"></i>
                                    <h4 class="my-1">Rp <?php echo number_format($total_omset, 0, ',', '.'); ?></h4>
                                    <p class="text-muted mb-0">Total Omset</p>
                                </div>
                                <div class="col-md-4 col-6"><i class="ti ti-receipt-2 ti-2x text-danger"></i>
                                    <h4 class="my-1">Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></h4>
                                    <p class="text-muted mb-0">Total Biaya</p>
                                </div>
                                <div class="col-md-4 col-12 mt-3 mt-md-0"><i class="ti ti-wallet ti-2x text-primary"></i>
                                    <h4 class="my-1">Rp <?php echo number_format($total_laba, 0, ',', '.'); ?></h4>
                                    <p class="text-muted mb-0">Total Laba</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h5>Laporan per Minggu</h5>
                        </div>
                        <div class="card-body" style="max-height: 160px; overflow-y: auto;">
                            <table class="table table-sm">
                                <?php if ($laporan_mingguan->num_rows > 0): while ($minggu = $laporan_mingguan->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d M', strtotime($minggu['tgl_awal'])) . ' - ' . date('d M Y', strtotime($minggu['tgl_akhir'])); ?></td>
                                            <td class="text-end fw-bold text-success">Rp <?php echo number_format($minggu['laba_mingguan'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr>
                                        <td>Tidak ada data untuk periode ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Grafik Tren Omset Harian</h5>
                        </div>
                        <div class="card-body">
                            <div id="grafikPenjualan"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                            <h5 class="mb-2 mb-md-0">Data Transaksi Penjualan</h5>
                            <div class="ms-auto">
                                <a href="export_excel.php?bulan=<?php echo htmlspecialchars($filter_bulan); ?>" class="btn btn-success"><i class="ti ti-file-spreadsheet me-2"></i>Export Excel</a>
                                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#importDataModal"><i class="ti ti-file-arrow-up me-2"></i>Import Excel</button>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahDataModal"><i class="ti ti-plus me-2"></i>Tambah Data</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="text-center bg-light">
                                        <tr>
                                            <th>NO</th>
                                            <th>TANGGAL</th>
                                            <th>NAMA PEMBELI</th>
                                            <th>PRODUK</th>
                                            <th>QTY</th>
                                            <th class="text-end">TOTAL HARGA</th>
                                            <th class="text-end">LABA</th>
                                            <th>METODE</th>
                                            <th>NOMOR INVOICE</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($hasil_penjualan && $hasil_penjualan->num_rows > 0):
                                            $no = 1;
                                            $hasil_penjualan->data_seek(0);
                                            while ($data = $hasil_penjualan->fetch_assoc()): ?>
                                                <tr data-id="<?php echo $data['id']; ?>" data-pembeli="<?php echo htmlspecialchars($data['nama_pembeli']); ?>" data-tanggal="<?php echo date('Y-m-d', strtotime($data['tanggal_penjualan'])); ?>" data-produk-id="<?php echo $data['id_produk']; ?>" data-jumlah="<?php echo $data['jumlah_terjual']; ?>" data-harga="<?php echo $data['harga_satuan']; ?>" data-biaya="<?php echo $data['biaya_satuan']; ?>" data-metode="<?php echo $data['metode_pembayaran']; ?>" data-keterangan="<?php echo htmlspecialchars($data['keterangan']); ?>" data-invoice="<?php echo htmlspecialchars($data['nomor_invoice']); ?>">
                                                    <td class="text-center"><?php echo $no++; ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($data['tanggal_penjualan'])); ?></td>
                                                    <td><?php echo htmlspecialchars($data['nama_pembeli']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['nama_produk']); ?></td>
                                                    <td class="text-center"><?php echo $data['jumlah_terjual']; ?></td>
                                                    <td class="text-end">Rp <?php echo number_format($data['total_harga'], 0, ',', '.'); ?></td>
                                                    <td class="text-end text-<?php echo ($data['laba'] >= 0) ? 'success' : 'danger'; ?>">Rp <?php echo number_format($data['laba'], 0, ',', '.'); ?></td>
                                                    <td class="text-center"><?php echo htmlspecialchars($data['metode_pembayaran']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['nomor_invoice'] ?? '-'); ?></td>
                                                    <td class="text-center">
                                                        <button class="btn btn-sm btn-info edit-btn" data-bs-toggle="modal" data-bs-target="#editDataModal"><i class="ti ti-edit"></i></button>
                                                        <button class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $data['id']; ?>" data-bs-toggle="modal" data-bs-target="#konfirmasiHapusModal"><i class="ti ti-trash"></i></button>
                                                    </td>
                                                </tr>
                                            <?php endwhile;
                                        else: ?>
                                            <tr>
                                                <td colspan="10" class="text-center py-5">Belum ada data penjualan pada periode ini.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="tambahDataModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Penjualan Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="tambah_data.php" method="POST" id="formTambahData" novalidate>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Nama Pembeli</label><input type="text" class="form-control" name="nama_pembeli" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Nomor Invoice</label><input type="text" class="form-control" value="Akan dibuat otomatis setelah disimpan" disabled></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal_penjualan" value="<?php echo date('Y-m-d'); ?>" required></div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Produk</label>
                                        <select class="form-select" name="id_produk" id="tambah_id_produk" required>
                                            <option value="" disabled selected>-- Pilih --</option>
                                            <?php foreach ($daftar_produk as $produk): ?>
                                                <option value="<?php echo $produk['id']; ?>"><?php echo htmlspecialchars($produk['nama_produk']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Silakan pilih produk.
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Jumlah (Qty)</label><input type="number" class="form-control" name="jumlah_terjual" id="jumlah_item" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Harga Satuan</label><input type="number" class="form-control" name="harga_satuan" id="harga_satuan" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Biaya Satuan</label><input type="number" class="form-control" name="biaya_satuan" id="biaya_satuan" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Metode</label><select class="form-select" name="metode_pembayaran">
                                            <option value="Cash">Cash</option>
                                            <option value="Kredit">Kredit</option>
                                        </select></div>
                                    <div class="col-md-12 mb-3"><label class="form-label">Keterangan</label><input type="text" class="form-control" name="keterangan"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light h-100">
                                    <div class="card-body">
                                        <h5 class="card-title mb-4">Kalkulasi Otomatis</h5>
                                        <div class="mb-3">
                                            <p class="mb-0 text-muted">Total Harga</p>
                                            <h4 id="display_total_harga" class="fw-bold">Rp 0</h4>
                                        </div>
                                        <div class="mb-3">
                                            <p class="mb-0 text-muted">Total Biaya</p>
                                            <h4 id="display_total_biaya" class="fw-bold">Rp 0</h4>
                                        </div>
                                        <hr>
                                        <div class="mt-3">
                                            <p class="mb-0 text-muted">Laba</p>
                                            <h4 id="display_laba" class="fw-bold text-primary">Rp 0</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer mt-3"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary">Simpan Data</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editDataModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Data Penjualan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="edit_data.php" method="POST" id="formEditPenjualan" novalidate>
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Nama Pembeli</label><input type="text" class="form-control" name="nama_pembeli" id="edit_nama_pembeli" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Tanggal (Tidak bisa diubah)</label>
                                        <p class="form-control-plaintext ps-3" id="edit_tanggal_display"></p><input type="hidden" name="tanggal_penjualan" id="edit_tanggal_hidden">
                                    </div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Nomor Invoice</label>
                                        <p class="form-control-plaintext ps-3" id="edit_invoice_display"></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Produk</label>
                                        <select class="form-select" name="id_produk" id="edit_id_produk" required>
                                            <option value="" disabled selected>-- Pilih --</option>
                                            <?php foreach ($daftar_produk as $produk): ?>
                                                <option value="<?php echo $produk['id']; ?>"><?php echo htmlspecialchars($produk['nama_produk']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Silakan pilih produk.</div>
                                    </div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Jumlah (Qty)</label><input type="number" class="form-control" name="jumlah_terjual" id="edit_jumlah_terjual" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Harga Satuan</label><input type="number" class="form-control" name="harga_satuan" id="edit_harga_satuan" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Biaya Satuan</label><input type="number" class="form-control" name="biaya_satuan" id="edit_biaya_satuan" step="1" required></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Metode</label><select class="form-select" name="metode_pembayaran" id="edit_metode_pembayaran">
                                            <option value="Cash">Cash</option>
                                            <option value="Kredit">Kredit</option>
                                        </select></div>
                                    <div class="col-md-12 mb-3"><label class="form-label">Keterangan</label><input type="text" class="form-control" name="keterangan" id="edit_keterangan"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light h-100">
                                    <div class="card-body">
                                        <h5 class="card-title mb-4">Kalkulasi Otomatis</h5>
                                        <div class="mb-3">
                                            <p class="mb-0 text-muted">Total Harga</p>
                                            <h4 id="edit_display_total_harga" class="fw-bold">Rp 0</h4>
                                        </div>
                                        <div class="mb-3">
                                            <p class="mb-0 text-muted">Total Biaya</p>
                                            <h4 id="edit_display_total_biaya" class="fw-bold">Rp 0</h4>
                                        </div>
                                        <hr>
                                        <div class="mt-3">
                                            <p class="mb-0 text-muted">Laba</p>
                                            <h4 id="edit_display_laba" class="fw-bold text-primary">Rp 0</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer mt-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-danger" id="btnHapusKonfirmasi">Hapus</button>
                            <div><button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary">Update Data</button></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="konfirmasiHapusModal" tabindex="-1" aria-labelledby="konfirmasiHapusModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="konfirmasiHapusModalLabel">Konfirmasi Hapus Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Anda yakin ingin menghapus data penjualan ini secara permanen?</p>
                    <p class="text-danger fw-bold">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form id="formHapusData" method="POST" action="hapus_data.php">
                        <input type="hidden" name="id" id="konfirmasi_hapus_id">
                        <button type="submit" class="btn btn-danger">Ya, Hapus Data Ini</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="importDataModal" tabindex="-1" aria-labelledby="importDataModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importDataModalLabel">Import Data Penjualan dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="import_excel.php" method="POST" enctype="multipart/form-data" novalidate>
                    <div class="modal-body">
                        <p>Unggah file Excel (.xlsx atau .xls) yang berisi data penjualan.</p>
                        <div class="mb-3">
                            <label for="excel_file" class="form-label">Pilih File Excel</label>
                            <input class="form-control" type="file" id="excel_file" name="excel_file" accept=".xlsx, .xls" required>
                            <div class="invalid-feedback">
                                Mohon pilih file Excel untuk diunggah.
                            </div>
                        </div>
                        <p class="text-muted small">
                            **Format Kolom yang Diharapkan:**<br>
                            `Tanggal (YYYY-MM-DD)`, `Nama Pembeli`, `Nama Produk`, `Jumlah Terjual`, `Harga Satuan`, `Biaya Satuan`, `Metode Pembayaran (Cash/Kredit)`, `Keterangan (Opsional)`
                        </p>
                        <p class="text-danger small">
                            Pastikan nama produk yang diimpor sudah ada di database 'produk', jika tidak, data tidak akan tersimpan.
                        </p>
                        <hr>
                        <p class="mb-2">Tidak yakin formatnya?</p>
                        <a href="download_template.php" class="btn btn-outline-info btn-sm" download="template_import_penjualan.xlsx">
                            <i class="ti ti-download me-1"></i> Download Template Excel
                        </a>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Import Data</button>
                    </div>
                </form>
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

    <!-- [Page Specific JS] start -->
    <script src="../../dist/assets/js/plugins/apexcharts.min.js"></script>
    <script src="../../dist/assets/js/pages/dashboard-default.js"></script>
    <script src="../../dist/assets/js/plugins/popper.min.js"></script>
    <script src="../../dist/assets/js/plugins/simplebar.min.js"></script>
    <script src="../../dist/assets/js/plugins/bootstrap.min.js"></script>
    <script src="../../dist/assets/js/fonts/custom-font.js"></script>
    <script src="../../dist/assets/js/pcoded.js"></script>
    <script src="../../dist/assets/js/plugins/feather.min.js"></script>

    <script>
        // --- Variabel Global untuk Modal & Form ---
        const editModal = document.getElementById('editDataModal');
        const formEditPenjualan = document.getElementById('formEditPenjualan');
        const tambahDataModal = document.getElementById('tambahDataModal');
        const formTambahData = document.getElementById('formTambahData');
        // Tambahkan variabel untuk modal import
        const importDataModal = document.getElementById('importDataModal');
        const formImportData = document.querySelector('#importDataModal form'); // Ambil form di dalam modal import
        // --- Akhir Variabel Global ---


        // Inisialisasi Grafik ApexCharts
        var options = {
            series: [{
                name: 'Omset Harian',
                data: <?php echo $json_data_grafik; ?>
            }],
            chart: {
                type: 'area',
                height: 350,
                zoom: {
                    enabled: false
                },
                toolbar: {
                    show: false
                }
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth'
            },
            xaxis: {
                type: 'datetime',
                labels: {
                    datetimeUTC: false,
                    format: 'dd MMM'
                }
            },
            yaxis: {
                labels: {
                    formatter: function(val) {
                        return "Rp " + val.toLocaleString('id-ID');
                    }
                }
            },
            tooltip: {
                x: {
                    format: 'dd MMMM yyyy'
                },
                y: {
                    formatter: function(val) {
                        return "Rp " + val.toLocaleString('id-ID');
                    }
                }
            },
        };
        var chart = new ApexCharts(document.querySelector("#grafikPenjualan"), options);
        chart.render();

        // Logika Kalkulasi Otomatis di Modal Tambah
        const formInputs = {
            jumlah: document.getElementById('jumlah_item'),
            hargaSatuan: document.getElementById('harga_satuan'),
            biayaSatuan: document.getElementById('biaya_satuan'),
            idProduk: document.getElementById('tambah_id_produk')
        };
        const displayElements = {
            totalHarga: document.getElementById('display_total_harga'),
            totalBiaya: document.getElementById('display_total_biaya'),
            laba: document.getElementById('display_laba')
        };

        function hitungOtomatis() {
            const jumlah = parseInt(formInputs.jumlah.value) || 0;
            const hargaSatuan = parseInt(formInputs.hargaSatuan.value) || 0;
            const biayaSatuan = parseInt(formInputs.biayaSatuan.value) || 0;
            const totalHarga = jumlah * hargaSatuan;
            const totalBiaya = jumlah * biayaSatuan;
            const laba = totalHarga - totalBiaya;
            const formatter = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
            displayElements.totalHarga.textContent = formatter.format(totalHarga);
            displayElements.totalBiaya.textContent = formatter.format(totalBiaya);
            displayElements.laba.textContent = formatter.format(laba);
            displayElements.laba.className = 'fw-bold ';
            if (laba < 0) displayElements.laba.className += 'text-danger';
            else displayElements.laba.className += 'text-primary';
        }
        formInputs.jumlah.addEventListener('input', hitungOtomatis);
        formInputs.hargaSatuan.addEventListener('input', hitungOtomatis);
        formInputs.biayaSatuan.addEventListener('input', hitungOtomatis);

        // Bootstrap form validation for Tambah Data Modal
        formTambahData.addEventListener('submit', function(event) {
            if (!formTambahData.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            formTambahData.classList.add('was-validated');
        }, false);

        // Reset validasi saat modal tambah ditutup
        tambahDataModal.addEventListener('hidden.bs.modal', function() {
            formTambahData.classList.remove('was-validated');
            formTambahData.reset();
            hitungOtomatis();
        });


        // Logika Kalkulasi Otomatis untuk Modal Edit
        const editFormInputs = {
            jumlah: document.getElementById('edit_jumlah_terjual'),
            hargaSatuan: document.getElementById('edit_harga_satuan'),
            biayaSatuan: document.getElementById('edit_biaya_satuan'),
            idProduk: document.getElementById('edit_id_produk')
        };
        const editDisplayElements = {
            totalHarga: document.getElementById('edit_display_total_harga'),
            totalBiaya: document.getElementById('edit_display_total_biaya'),
            laba: document.getElementById('edit_display_laba')
        };

        function hitungOtomatisEdit() {
            const jumlah = parseInt(editFormInputs.jumlah.value) || 0;
            const hargaSatuan = parseInt(editFormInputs.hargaSatuan.value) || 0;
            const biayaSatuan = parseInt(editFormInputs.biayaSatuan.value) || 0;
            const totalHarga = jumlah * hargaSatuan;
            const totalBiaya = jumlah * biayaSatuan;
            const laba = totalHarga - totalBiaya;
            const formatter = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
            editDisplayElements.totalHarga.textContent = formatter.format(totalHarga);
            editDisplayElements.totalBiaya.textContent = formatter.format(totalBiaya);
            editDisplayElements.laba.textContent = formatter.format(laba);
            editDisplayElements.laba.className = 'fw-bold ';
            if (laba < 0) editDisplayElements.laba.className += 'text-danger';
            else editDisplayElements.laba.className += 'text-primary';
        }
        editFormInputs.jumlah.addEventListener('input', hitungOtomatisEdit);
        editFormInputs.hargaSatuan.addEventListener('input', hitungOtomatisEdit);
        editFormInputs.biayaSatuan.addEventListener('input', hitungOtomatisEdit);

        // Bootstrap form validation for Edit Data Modal
        formEditPenjualan.addEventListener('submit', function(event) {
            if (!formEditPenjualan.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            formEditPenjualan.classList.add('was-validated');
        }, false);

        // Reset validasi saat modal edit ditutup
        editModal.addEventListener('hidden.bs.modal', function() {
            formEditPenjualan.classList.remove('was-validated');
        });


        // Logika untuk mengisi Modal Edit Data (edit-btn)
        editModal.addEventListener('show.bs.modal', function(event) {
            formEditPenjualan.classList.remove('was-validated');

            const button = event.relatedTarget;
            const row = button.closest('tr');
            if (!row) {
                return;
            }

            const data = row.dataset;

            // Cek apakah data yang diharapkan ada (opsional, bisa dihapus jika yakin data selalu lengkap)
            if (!data.id || !data.pembeli || !data.tanggal || !data.produkId || !data.jumlah || !data.harga || !data.biaya || !data.metode) {
                return;
            }

            const harga = parseFloat(data.harga) || 0;
            const biaya = parseFloat(data.biaya) || 0;
            const jumlah = parseInt(data.jumlah) || 0;

            const modalTanggalDisplay = editModal.querySelector('#edit_tanggal_display');
            const modalTanggalHidden = editModal.querySelector('#edit_tanggal_hidden');

            let dateForDisplay = '';
            try {
                const dateObj = new Date(data.tanggal + 'T00:00:00');
                dateForDisplay = new Intl.DateTimeFormat('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric'
                }).format(dateObj);
            } catch (e) {
                dateForDisplay = data.tanggal;
            }

            modalTanggalDisplay.textContent = dateForDisplay;
            modalTanggalHidden.value = data.tanggal;
            editModal.querySelector('#edit_invoice_display').textContent = data.invoice || '-';
            editModal.querySelector('#edit_id').value = data.id;
            editModal.querySelector('#edit_nama_pembeli').value = data.pembeli;

            const selectProduk = editModal.querySelector('#edit_id_produk');
            let produkSelected = false;
            for (let i = 0; i < selectProduk.options.length; i++) {
                if (selectProduk.options[i].value == data.produkId) {
                    selectProduk.options[i].selected = true;
                    produkSelected = true;
                    break;
                }
            }
            if (!produkSelected) {
                selectProduk.value = '';
            }

            editModal.querySelector('#edit_jumlah_terjual').value = jumlah;
            editModal.querySelector('#edit_harga_satuan').value = harga;
            editModal.querySelector('#edit_biaya_satuan').value = biaya;
            editModal.querySelector('#edit_metode_pembayaran').value = data.metode;
            editModal.querySelector('#edit_keterangan').value = data.keterangan;

            setTimeout(hitungOtomatisEdit, 50);
        });

        // Logika untuk menampilkan Modal Konfirmasi Hapus dari dalam modal edit
        document.getElementById('btnHapusKonfirmasi').addEventListener('click', function() {
            const idToDelete = document.getElementById('edit_id').value;
            document.getElementById('konfirmasi_hapus_id').value = idToDelete;
            const editModalBs = bootstrap.Modal.getInstance(editModal);
            if (editModalBs) {
                editModalBs.hide();
            }
            const confirmModal = new bootstrap.Modal(document.getElementById('konfirmasiHapusModal'));
            confirmModal.show();
        });

        // Logika untuk menampilkan Modal Konfirmasi Hapus dari tombol di tabel
        const deleteButtons = document.querySelectorAll('.delete-btn');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const idToDelete = this.dataset.id;
                document.getElementById('konfirmasi_hapus_id').value = idToDelete;
            });
        });

        // Validasi form import Excel (dipindahkan ke bawah agar formImportData terdefinisi)
        formImportData.addEventListener('submit', function(event) {
            if (!formImportData.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            formImportData.classList.add('was-validated');
        }, false);

        // Reset validasi saat modal import ditutup (dipindahkan ke bawah)
        importDataModal.addEventListener('hidden.bs.modal', function() {
            formImportData.classList.remove('was-validated');
            formImportData.reset();
        });

        // Logika untuk Filter Otomatis
        document.getElementById('bulan').addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    </script>
</body>

</html>