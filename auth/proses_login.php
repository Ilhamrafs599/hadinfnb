<?php
session_start(); // Memulai sesi

// Memanggil file koneksi
require_once '../admin/partials/koneksi.php';

// Memastikan form telah disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi input
    if (empty(trim($_POST['nama_pengguna'])) || empty(trim($_POST['kata_sandi']))) {
        header("location: login.php?error=2"); // error=2 artinya kolom tidak diisi
        exit();
    }

    // Mengambil input dari form dan membersihkannya
    $nama_pengguna = trim($_POST['nama_pengguna']);
    $kata_sandi = trim($_POST['kata_sandi']);

    // Menyiapkan query menggunakan prepared statement untuk keamanan
    // [DIUBAH] Menggunakan nama tabel 'pengguna' sesuai struktur Anda
    $sql = "SELECT id, nama_lengkap, nama_pengguna, kata_sandi, peran FROM pengguna WHERE nama_pengguna = ?";
    
    if ($stmt = $koneksi->prepare($sql)) {
        // Mengikat parameter
        $stmt->bind_param("s", $param_username);
        $param_username = $nama_pengguna;

        // Menjalankan statement
        if ($stmt->execute()) {
            // Menyimpan hasil
            $stmt->store_result();
            
            // Cek jika user ada
            if ($stmt->num_rows == 1) {
                // Mengikat hasil ke variabel
                $stmt->bind_result($id, $nama_lengkap, $username_db, $hashed_password, $peran);
                if ($stmt->fetch()) {
                    // Verifikasi password
                    if (password_verify($kata_sandi, $hashed_password)) {
                        // Password benar, mulai sesi baru
                        session_regenerate_id(true); // Keamanan tambahan
                        
                        // Simpan data ke dalam session
                        $_SESSION['loggedin'] = true;
                        $_SESSION['user_id'] = $id;
                        $_SESSION['nama_pengguna'] = $username_db;
                        $_SESSION['nama_lengkap'] = $nama_lengkap;
                        $_SESSION['peran'] = $peran;
                        
                        // [BARU] Logika pengalihan berdasarkan peran (role)
                        switch ($peran) {
                            case 'admin':
                                // Arahkan admin ke dasbor admin
                                header("location: ../admin/dashboard");
                                break;
                            case 'staff':
                                // Arahkan staff ke dasbor staff
                                header("location: ../staff/");
                                break;
                            case 'pelanggan':
                                // Arahkan pelanggan ke halaman profil atau toko
                                header("location: ../pelanggan/");
                                break;
                            default:
                                // Jika peran tidak dikenali, arahkan ke halaman login
                                header("location: login.php");
                                break;
                        }
                        exit(); // Pastikan script berhenti setelah redirect

                    } else {
                        // Password salah
                        header("location: login.php?error=1");
                        exit();
                    }
                }
            } else {
                // User tidak ditemukan
                header("location: login.php?error=1");
                exit();
            }
        } else {
            echo "Oops! Terjadi kesalahan. Silakan coba lagi nanti.";
        }
        // Menutup statement
        $stmt->close();
    }
    // Menutup koneksi
    $koneksi->close();
} else {
    // Jika file diakses langsung tanpa POST, redirect ke login
    header("location: login.php");
    exit();
}
?>
