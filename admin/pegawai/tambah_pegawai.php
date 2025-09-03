<?php
session_start();
require_once '../partials/koneksi.php'; // Pastikan path ini benar

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $nama_pengguna = trim($_POST['nama_pengguna']);
    $kata_sandi = $_POST['kata_sandi'];
    $peran = $_POST['peran'];

    if (empty($nama_lengkap) || empty($nama_pengguna) || empty($kata_sandi) || empty($peran)) {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Semua kolom wajib diisi.'];
        header('Location: index.php');
        exit;
    }

    $hashed_password = password_hash($kata_sandi, PASSWORD_DEFAULT);
    
    $query = "INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi, peran) VALUES (?, ?, ?, ?)";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("ssss", $nama_lengkap, $nama_pengguna, $hashed_password, $peran);

    // PERBAIKAN: Menggunakan try-catch untuk menangani exception
    try {
        if ($stmt->execute()) {
            $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => 'Pegawai baru berhasil ditambahkan.'];
        }
    } catch (mysqli_sql_exception $e) {
        // Cek kode error untuk duplikat entri (kode 1062)
        if ($e->getCode() == 1062) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal! Username "' . htmlspecialchars($nama_pengguna) . '" sudah digunakan. Silakan pilih username lain.'];
        } else {
            // Untuk error lainnya, bisa dicatat atau ditampilkan secara umum
            $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Terjadi kesalahan pada database.'];
            // Untuk debugging: error_log($e->getMessage());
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