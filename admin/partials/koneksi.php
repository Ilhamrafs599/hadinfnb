<?php
// Pengaturan untuk koneksi database
$nama_server = "localhost"; // Biasanya "localhost"
$nama_pengguna = "root";      // Username database Anda, defaultnya "root"
$kata_sandi = "";           // Password database Anda, defaultnya kosong
$nama_database = "akuadin";   // Nama database yang sudah Anda buat

// Membuat koneksi menggunakan MySQLi
$koneksi = new mysqli($nama_server, $nama_pengguna, $kata_sandi, $nama_database);

// Memeriksa apakah koneksi berhasil atau gagal
if ($koneksi->connect_error) {
    // Jika koneksi gagal, hentikan skrip dan tampilkan pesan error
    die("Koneksi ke database gagal: " . $koneksi->connect_error);
}

// Mengatur set karakter ke utf8mb4 untuk mendukung berbagai karakter
$koneksi->set_charset("utf8mb4");

?>