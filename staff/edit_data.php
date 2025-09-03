<?php
// edit_data.php

require_once '../admin/partials/koneksi.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil semua data dari form modal edit
    $id = $_POST['id'];
    $nama_pembeli = $_POST['nama_pembeli'];
    $tanggal_penjualan = $_POST['tanggal_penjualan'];
    $id_produk = $_POST['id_produk'];
    $jumlah_terjual = (int)$_POST['jumlah_terjual'];
    $harga_satuan = (float)$_POST['harga_satuan'];
    $biaya_satuan = (float)$_POST['biaya_satuan'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $keterangan = $_POST['keterangan'];

    // Lakukan kalkulasi ulang di server untuk memastikan integritas data
    $total_harga = $jumlah_terjual * $harga_satuan;
    $total_biaya = $jumlah_terjual * $biaya_satuan;
    $laba = $total_harga - $total_biaya;
    
    // Tentukan status pembayaran secara otomatis berdasarkan metode
    $status_pembayaran = ($metode_pembayaran == 'Cash') ? 'Paid' : 'Balance';

    // Siapkan query UPDATE menggunakan prepared statement untuk keamanan
    $query = "UPDATE penjualan SET 
                nama_pembeli = ?, 
                tanggal_penjualan = ?, 
                id_produk = ?, 
                jumlah_terjual = ?, 
                harga_satuan = ?, 
                biaya_satuan = ?, 
                total_harga = ?, 
                total_biaya = ?, 
                laba = ?, 
                metode_pembayaran = ?, 
                status_pembayaran = ?, 
                keterangan = ? 
              WHERE id = ?";
    
    $stmt = $koneksi->prepare($query);
    // Bind parameter sesuai dengan tipe data dan urutan di query
    $stmt->bind_param("ssiiidddssssi", 
        $nama_pembeli, $tanggal_penjualan, $id_produk, $jumlah_terjual, 
        $harga_satuan, $biaya_satuan, $total_harga, $total_biaya, $laba, 
        $metode_pembayaran, $status_pembayaran, $keterangan, $id
    );

    // Eksekusi query dan berikan pesan feedback
    if ($stmt->execute()) {
        $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Data penjualan berhasil diperbarui.'];
    } else {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal memperbarui data penjualan.'];
    }
    $stmt->close();
    
    // Arahkan kembali ke halaman utama
    header("Location: index.php");
    exit();
}
?>