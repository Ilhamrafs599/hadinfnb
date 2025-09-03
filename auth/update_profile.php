<?php
session_start();

// Mengatur header output sebagai JSON
header('Content-Type: application/json');

// Memanggil file koneksi database
// Path ini mengasumsikan file ini ada di dalam folder 'proses'
require_once '../admin/partials/koneksi.php';

// Fungsi untuk mengirim response JSON dan menghentikan skrip
function send_json_response($status, $message) {
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

// 1. Cek apakah pengguna sudah login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    send_json_response('error', 'Sesi tidak valid. Silakan login kembali.');
}

// 2. Memastikan permintaan datang dari metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. Mengambil data dari form
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];
    $user_id = $_SESSION['user_id'];

    // 4. Validasi input
    if (empty(trim($new_password)) || empty(trim($confirm_new_password))) {
        send_json_response('error', 'Semua kolom kata sandi harus diisi.');
    }

    if ($new_password !== $confirm_new_password) {
        send_json_response('error', 'Konfirmasi kata sandi tidak cocok.');
    }

    // 5. Jika validasi berhasil, hash kata sandi baru
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // 6. Menyiapkan query UPDATE menggunakan prepared statement
    $sql = "UPDATE pengguna SET kata_sandi = ? WHERE id = ?";

    if ($stmt = $koneksi->prepare($sql)) {
        $stmt->bind_param("si", $hashed_password, $user_id);

        if ($stmt->execute()) {
            send_json_response('success', 'Kata sandi berhasil diperbarui!');
        } else {
            send_json_response('error', 'Gagal memperbarui kata sandi di database.');
        }

        $stmt->close();
    } else {
        send_json_response('error', 'Terjadi kesalahan pada server.');
    }

    $koneksi->close();

} else {
    // Jika file diakses langsung
    send_json_response('error', 'Akses tidak diizinkan.');
}
?>
