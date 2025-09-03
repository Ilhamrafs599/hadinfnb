<?php
session_start();
require_once '../partials/koneksi.php'; // Pastikan path ini benar

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $nama_pengguna = trim($_POST['nama_pengguna']);
    $peran = $_POST['peran'];
    $kata_sandi_baru = $_POST['kata_sandi'];

    if (empty($id) || empty($nama_lengkap) || empty($nama_pengguna) || empty($peran)) {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Data tidak lengkap.'];
        header('Location: index.php');
        exit;
    }

    if (!empty($kata_sandi_baru)) {
        $hashed_password = password_hash($kata_sandi_baru, PASSWORD_DEFAULT);
        $query = "UPDATE pengguna SET nama_lengkap = ?, nama_pengguna = ?, peran = ?, kata_sandi = ? WHERE id = ?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("ssssi", $nama_lengkap, $nama_pengguna, $peran, $hashed_password, $id);
    } else {
        $query = "UPDATE pengguna SET nama_lengkap = ?, nama_pengguna = ?, peran = ? WHERE id = ?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("sssi", $nama_lengkap, $nama_pengguna, $peran, $id);
    }
    
    // PERBAIKAN: Menggunakan try-catch untuk menangani exception
    try {
        if ($stmt->execute()) {
            $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Data pegawai berhasil diperbarui.'];
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal! Username "' . htmlspecialchars($nama_pengguna) . '" sudah digunakan. Silakan pilih username lain.'];
        } else {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Terjadi kesalahan pada database saat memperbarui data.'];
        }
    }

    $stmt->close();
} else {
    $_SESSION['pesan'] = ['jenis' => 'warning', 'isi' => 'Akses tidak sah.'];
}

$koneksi->close();
header('Location: index.php');
exit;
?>