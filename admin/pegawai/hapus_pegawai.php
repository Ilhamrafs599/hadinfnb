<?php
session_start();
require_once '../partials/koneksi.php'; // Pastikan path ini benar!

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];

    // Prepared statement untuk keamanan
    $query = "DELETE FROM pengguna WHERE id = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Data pegawai berhasil dihapus.'];
    } else {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal menghapus data: ' . $stmt->error];
    }
    $stmt->close();
} else {
    $_SESSION['pesan'] = ['jenis' => 'warning', 'isi' => 'Akses tidak sah atau ID tidak ditemukan.'];
}

$koneksi->close();
header('Location: index.php'); // Diubah dari pegawai.php
exit;
?>