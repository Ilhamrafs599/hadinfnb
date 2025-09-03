<?php
session_start();
require_once '../admin/partials/koneksi.php';

// Fungsi untuk mengubah angka bulan menjadi romawi
function getRomanMonth($month) {
    $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    return $romans[$month - 1];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $tanggal_penjualan = $_POST['tanggal_penjualan'];
    $nama_pembeli = $_POST['nama_pembeli'];
    $id_produk = $_POST['id_produk']; // Ini yang akan divalidasi
    $jumlah_terjual = (int)$_POST['jumlah_terjual'];
    $harga_satuan = (float)$_POST['harga_satuan'];
    $biaya_satuan = (float)$_POST['biaya_satuan'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $keterangan = $_POST['keterangan'] ?? '';

    // --- Validasi Sisi Server untuk Produk ---
    if (empty($id_produk) || $id_produk == "") { // Memastikan id_produk tidak kosong atau string kosong dari option "-- Pilih --"
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal menambahkan data: Produk harus dipilih.'];
        header("Location: index.php");
        exit();
    }

    // Pastikan id_produk adalah integer yang valid (opsional tapi baik)
    if (!filter_var($id_produk, FILTER_VALIDATE_INT)) {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal menambahkan data: ID Produk tidak valid.'];
        header("Location: index.php");
        exit();
    }
    // --- Akhir Validasi Sisi Server ---


    // --- LOGIKA PEMBUATAN INVOICE (tetap sama seperti sebelumnya) ---
    // 1. Ekstrak bulan dan tahun dari tanggal input
    $tgl_obj = date_create($tanggal_penjualan);
    $bulan_transaksi = date_format($tgl_obj, 'm');
    $tahun_transaksi = date_format($tgl_obj, 'Y');

    // 2. Hitung berapa banyak invoice yang sudah ada di bulan dan tahun ini
    $query_count = "SELECT COUNT(*) as count_bulanan FROM penjualan WHERE MONTH(tanggal_penjualan) = ? AND YEAR(tanggal_penjualan) = ?";
    $stmt_count = $koneksi->prepare($query_count);
    $stmt_count->bind_param("ii", $bulan_transaksi, $tahun_transaksi);
    $stmt_count->execute();
    $result = $stmt_count->get_result()->fetch_assoc();
    $nomor_urut = $result['count_bulanan'] + 1;
    $stmt_count->close();

    // 3. Buat nomor invoice lengkap
    $tgl_d = date_format($tgl_obj, 'd');
    $bln_romawi = getRomanMonth($bulan_transaksi);
    $nomor_invoice = "{$nomor_urut}/AKD/{$tgl_d}/{$bln_romawi}/{$tahun_transaksi}";
    // --- AKHIR LOGIKA INVOICE ---

    // Kalkulasi server-side
    $total_harga = $jumlah_terjual * $harga_satuan;
    $total_biaya = $jumlah_terjual * $biaya_satuan;
    $laba = $total_harga - $total_biaya;
    $status_pembayaran = ($metode_pembayaran === 'Cash') ? 'Paid' : 'Balance';

    // Query INSERT ke database
    $query = "INSERT INTO penjualan 
                (tanggal_penjualan, nama_pembeli, id_produk, jumlah_terjual, harga_satuan, total_harga, biaya_satuan, total_biaya, laba, metode_pembayaran, status_pembayaran, keterangan, nomor_invoice) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param(
        "ssiidddddssss",
        $tanggal_penjualan,
        $nama_pembeli,
        $id_produk,
        $jumlah_terjual,
        $harga_satuan,
        $total_harga,
        $biaya_satuan,
        $total_biaya,
        $laba,
        $metode_pembayaran,
        $status_pembayaran,
        $keterangan,
        $nomor_invoice
    );

    if ($stmt->execute()) {
        $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Data penjualan berhasil ditambahkan. Invoice: ' . $nomor_invoice];
    } else {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal menambahkan data: ' . $stmt->error];
    }
    $stmt->close();
}
$koneksi->close();
header("Location: index.php");
exit();
?>