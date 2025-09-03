<?php
// hapus_data.php

require_once '../admin/partials/koneksi.php';
session_start();

// Pastikan request method adalah POST dan ID ada
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];

    // Siapkan query DELETE menggunakan prepared statement
    $query = "DELETE FROM penjualan WHERE id = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $id);

    // Eksekusi query dan berikan pesan feedback
    if ($stmt->execute()) {
        $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Data penjualan berhasil dihapus.'];
    } else {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal menghapus data penjualan.'];
    }
    $stmt->close();

    // Arahkan kembali ke halaman utama
    header("Location: index.php");
    exit();
} else {
    // Jika akses tidak sah, kembalikan ke halaman utama
    header("Location: index.php");
    exit();
}
?>