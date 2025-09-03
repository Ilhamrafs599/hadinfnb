<?php
// Memanggil file koneksi ke database
require_once '../admin/partials/koneksi.php';

// Memastikan permintaan datang dari metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Mengambil dan Membersihkan Input
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $username = trim($_POST['nama_pengguna']);
    $password = trim($_POST['kata_sandi']);
    $confirm_password = trim($_POST['konfirmasi_kata_sandi']);

    // 2. Validasi Input
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($confirm_password)) {
        header("location: register.php?error=empty");
        exit;
    }

    if ($password !== $confirm_password) {
        header("location: register.php?error=password_mismatch");
        exit;
    }

    // 3. Cek Apakah Nama Pengguna Sudah Ada
    // Menggunakan prepared statement untuk keamanan
    $sql_check = "SELECT id FROM pengguna WHERE nama_pengguna = ?";
    if ($stmt_check = $koneksi->prepare($sql_check)) {
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            // Jika nama pengguna sudah ada, kirim pesan error
            header("location: register.php?error=user_exists");
            $stmt_check->close();
            exit;
        }
        $stmt_check->close();
    } else {
        die("Error saat menyiapkan statement pengecekan.");
    }

    // 4. Jika semua validasi lolos, masukkan pengguna baru ke database
    // Hash kata sandi untuk keamanan menggunakan algoritma terbaru
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // [DIUBAH] Query disesuaikan dengan struktur tabel baru (nama_lengkap, nama_pengguna, kata_sandi)
    // Kolom 'peran' dan 'dibuat_pada' akan diisi oleh nilai default dari database
    $sql_insert = "INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi) VALUES (?, ?, ?)";

    if ($stmt_insert = $koneksi->prepare($sql_insert)) {
        // [DIUBAH] bind_param disesuaikan
        $stmt_insert->bind_param("sss", $nama_lengkap, $username, $hashed_password);

        if ($stmt_insert->execute()) {
            // Jika registrasi berhasil, arahkan ke halaman login dengan pesan sukses
            header("location: login.php?success=registered");
            exit;
        } else {
            // Jika terjadi error saat insert
            header("location: register.php?error=unknown");
            exit;
        }
        $stmt_insert->close();
    } else {
         die("Error saat menyiapkan statement insert.");
    }

    // Menutup koneksi database
    $koneksi->close();

} else {
    // Jika file diakses langsung, kembalikan ke halaman registrasi
    header("location: register.php");
    exit;
}
?>
