<?php
session_start();
// Jika pengguna sudah login, langsung arahkan ke dasbor
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: ../dashboard/index.php"); // Sesuaikan path ke dasbor Anda
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login - AKUADIN</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Halaman Login untuk Dasbor Akuadin">
    <meta name="author" content="CodedThemes & Gemini">

    <!-- Aset CSS dari Template Mantis (Lokal) -->
    <link rel="icon" href="../dist/assets/images/favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
    <link rel="stylesheet" href="../dist/assets/fonts/tabler-icons.min.css">
    <link rel="stylesheet" href="../dist/assets/fonts/feather.css">
    <link rel="stylesheet" href="../dist/assets/fonts/fontawesome.css">
    <link rel="stylesheet" href="../dist/assets/fonts/material.css">
    <link rel="stylesheet" href="../dist/assets/css/style.css" id="main-style-link">
    <link rel="stylesheet" href="../dist/assets/css/style-preset.css">

    <!-- Style kustom untuk layout dan animasi -->
    <style>
        body {
            background: linear-gradient(135deg, var(--bs-primary), var(--bs-cyan));
            overflow: hidden;
        }
        
        /* [DIPERBAIKI] Memastikan posisi kartu benar-benar di tengah */
        .auth-wrapper.v1 {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* Mengambil tinggi penuh layar */
        }

        .auth-wrapper .auth-form .card {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
        }
        .bubbles {
            position: fixed;
            width: 100%;
            height: 100%;
            z-index: 0;
            top: 0;
            left: 0;
        }
        
        .bubble {
            position: absolute;
            bottom: -150px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            animation: rise 25s infinite ease-in;
            position: relative;
        }

        .bubble::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 70%;
            height: 70%;
            background-image: url('../src/assets/images/akuadin.png');
            background-size: contain;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.5;
        }

        .bubble:nth-child(1) { width: 80px; height: 80px; left: 10%; animation-duration: 20s; }
        .bubble:nth-child(2) { width: 50px; height: 50px; left: 20%; animation-duration: 15s; animation-delay: 1s; }
        .bubble:nth-child(3) { width: 100px; height: 100px; left: 35%; animation-duration: 30s; animation-delay: 2s; }
        .bubble:nth-child(4) { width: 120px; height: 120px; left: 50%; animation-duration: 18s; animation-delay: 3s; }
        .bubble:nth-child(5) { width: 60px; height: 60px; left: 55%; animation-duration: 22s; animation-delay: 1s; }
        .bubble:nth-child(6) { width: 75px; height: 75px; left: 65%; animation-duration: 28s; }
        .bubble:nth-child(7) { width: 90px; height: 90px; left: 75%; animation-duration: 17s; animation-delay: 2s; }
        .bubble:nth-child(8) { width: 40px; height: 40px; left: 85%; animation-duration: 25s; animation-delay: 4s; }
        .bubble:nth-child(9) { width: 110px; height: 110px; left: 5%; animation-duration: 23s; animation-delay: 5s; }
        .bubble:nth-child(10) { width: 65px; height: 65px; left: 95%; animation-duration: 19s; animation-delay: 0s; }
        .bubble:nth-child(11) { width: 85px; height: 85px; left: 45%; animation-duration: 27s; animation-delay: 3s; }
        .bubble:nth-child(12) { width: 55px; height: 55px; left: 28%; animation-duration: 21s; animation-delay: 6s; }


        @keyframes rise {
            0% { bottom: -150px; transform: translateX(0); }
            50% { transform: translateX(100px); }
            100% { bottom: 100vh; transform: translateX(-200px); }
        }
    </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    
    <div class="bubbles">
        <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
        <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
        <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
        <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
    </div>

    <div class="auth-main">
        <div class="auth-wrapper v1">
            <div class="auth-form">
                <div class="card my-5 shadow-lg">
                    <div class="card-body">
                        <div class="text-center">
                            <img src="../src/assets/images/akuadin.png" alt="Logo AKUADIN" class="img-fluid mb-3" style="max-width: 220px;">
                            <p class="text-muted mb-4">Manajemen Penjualan Lebih Mudah dan Efisien</p>
                        </div>
                        
                        <?php
                        if (isset($_GET['error'])) {
                            $error_msg = "";
                            switch ($_GET['error']) {
                                case '1': $error_msg = "Nama pengguna atau kata sandi salah!"; break;
                                case '2': $error_msg = "Harap isi semua kolom yang tersedia!"; break;
                                case 'not_found': $error_msg = "Pengguna tidak ditemukan."; break;
                            }
                            if (!empty($error_msg)) {
                                echo '<div class="alert alert-danger text-center" role="alert">' . htmlspecialchars($error_msg) . '</div>';
                            }
                        }
                        ?>

                        <form action="proses_login.php" method="POST">
                            <div class="form-group mb-3">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-user"></i></span>
                                    <input type="text" class="form-control" id="nama_pengguna" name="nama_pengguna" placeholder="Nama Pengguna" required>
                                </div>
                            </div>
                            <div class="form-group mb-3">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-lock"></i></span>
                                    <input type="password" class="form-control" id="kata_sandi" name="kata_sandi" placeholder="Kata Sandi" required>
                                    <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                                        <i class="ti ti-eye" id="toggleIcon"></i>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary">Masuk</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Aset JavaScript dari Template Mantis (Lokal) -->
    <script src="../dist/assets/js/plugins/popper.min.js"></script>
    <script src="../dist/assets/js/plugins/simplebar.min.js"></script>
    <script src="../dist/assets/js/plugins/bootstrap.min.js"></script>
    <script src="../dist/assets/js/fonts/custom-font.js"></script>
    <script src="../dist/assets/js/pcoded.js"></script>
    <script src="../dist/assets/js/plugins/feather.min.js"></script>

    <!-- JavaScript untuk fungsi tampilkan/sembunyikan kata sandi -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.querySelector('#togglePassword');
            const password = document.querySelector('#kata_sandi');
            const icon = document.querySelector('#toggleIcon');

            if (togglePassword) {
                togglePassword.addEventListener('click', function (e) {
                    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                    password.setAttribute('type', type);
                    
                    if (type === 'password') {
                        icon.classList.remove('ti-eye-off');
                        icon.classList.add('ti-eye');
                    } else {
                        icon.classList.remove('ti-eye');
                        icon.classList.add('ti-eye-off');
                    }
                });
            }
        });
    </script>
</body>
</html>
