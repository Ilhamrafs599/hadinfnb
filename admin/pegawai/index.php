<?php
date_default_timezone_set('Asia/Makassar');
session_start();

// Cek jika pengguna belum login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: ../../auth/login.php'); // Sesuaikan path ini ke halaman login Anda
    exit;
}

// Mengambil data sesi
$nama_user_login = $_SESSION['nama_lengkap'];
$peran_user_login = $_SESSION['peran'];

// Memuat koneksi database
require_once '../partials/koneksi.php'; // Pastikan path ini benar!

// Mengambil semua data pengguna dengan peran 'admin' atau 'staff'
$query_pengguna = "SELECT id, nama_lengkap, nama_pengguna, peran, dibuat_pada FROM pengguna WHERE peran IN ('admin', 'staff') ORDER BY dibuat_pada DESC";
$hasil_pengguna = $koneksi->query($query_pengguna);

// Menghitung jumlah pegawai
$total_pegawai = $hasil_pengguna->num_rows;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Manajemen Pegawai</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">

    <link rel="icon" href="../../dist/assets/images/favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
    <link rel="stylesheet" href="../../dist/assets/fonts/tabler-icons.min.css">
    <link rel="stylesheet" href="../../dist/assets/css/style.css" id="main-style-link">
    <link rel="stylesheet" href="../../dist/assets/css/style-preset.css">
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    <?php include '../partials/sidebar.php'; ?>
    <?php include '../partials/navbar.php'; ?>

    <div class="pc-container">
        <div class="pc-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="../dashboard/index.html">Akuadin</a></li>
                                <li class="breadcrumb-item"><a href="javascript: void(0)">Manajemen Pegawai</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <?php if (isset($_SESSION['pesan'])): ?>
                <div class="col-md-12">
                    <div class="alert alert-<?php echo $_SESSION['pesan']['jenis']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['pesan']['isi']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
                <?php unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <h4 class="text-primary"><?php echo $total_pegawai; ?> Orang</h4>
                                    <h6 class="text-muted m-b-0">Total Pegawai Aktif</h6>
                                </div>
                                <div class="col-4 text-end">
                                    <i class="ti ti-users ti-3x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5>Data Pegawai</h5>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahPegawaiModal">
                                <i class="ti ti-plus me-2"></i>Tambah Pegawai
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="text-center bg-light">
                                        <tr>
                                            <th>NO</th>
                                            <th>NAMA LENGKAP</th>
                                            <th>USERNAME</th>
                                            <th>PERAN</th>
                                            <th>TANGGAL BERGABUNG</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($hasil_pengguna && $hasil_pengguna->num_rows > 0):
                                            $no = 1;
                                            while ($data = $hasil_pengguna->fetch_assoc()): ?>
                                                <tr data-id="<?php echo $data['id']; ?>" 
                                                    data-nama-lengkap="<?php echo htmlspecialchars($data['nama_lengkap']); ?>" 
                                                    data-nama-pengguna="<?php echo htmlspecialchars($data['nama_pengguna']); ?>" 
                                                    data-peran="<?php echo $data['peran']; ?>">
                                                    <td class="text-center"><?php echo $no++; ?></td>
                                                    <td><?php echo htmlspecialchars($data['nama_lengkap']); ?></td>
                                                    <td><?php echo htmlspecialchars($data['nama_pengguna']); ?></td>
                                                    <td class="text-center">
                                                        <span class="badge bg-<?php echo ($data['peran'] == 'admin') ? 'primary' : 'info'; ?>">
                                                            <?php echo ucfirst($data['peran']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center"><?php echo date('d M Y', strtotime($data['dibuat_pada'])); ?></td>
                                                    <td class="text-center">
                                                        <button class="btn btn-sm btn-info edit-btn" data-bs-toggle="modal" data-bs-target="#editPegawaiModal"><i class="ti ti-edit"></i></button>
                                                        <button class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $data['id']; ?>" data-bs-toggle="modal" data-bs-target="#konfirmasiHapusModal"><i class="ti ti-trash"></i></button>
                                                    </td>
                                                </tr>
                                            <?php endwhile;
                                        else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-5">Belum ada data pegawai.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="tambahPegawaiModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pegawai Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="tambah_pegawai.php" method="POST" id="formTambahPegawai" novalidate>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama_lengkap" required>
                                <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" name="nama_pengguna" required>
                                <div class="invalid-feedback">Username wajib diisi.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="kata_sandi" required>
                                <div class="invalid-feedback">Password wajib diisi.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Peran</label>
                                <select class="form-select" name="peran" required>
                                    <option value="" disabled selected>-- Pilih Peran --</option>
                                    <option value="staff">Staff</option>
                                    <option value="admin">Admin</option>
                                </select>
                                <div class="invalid-feedback">Silakan pilih peran.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editPegawaiModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Data Pegawai</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="edit_pegawai.php" method="POST" id="formEditPegawai" novalidate>
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama_lengkap" id="edit_nama_lengkap" required>
                                <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" name="nama_pengguna" id="edit_nama_pengguna" required>
                                <div class="invalid-feedback">Username wajib diisi.</div>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label class="form-label">Peran</label>
                                <select class="form-select" name="peran" id="edit_peran" required>
                                    <option value="staff">Staff</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password Baru (Opsional)</label>
                                <input type="password" class="form-control" name="kata_sandi" placeholder="Isi jika ingin mengubah password">
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Update Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="konfirmasiHapusModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Anda yakin ingin menghapus data pegawai ini secara permanen?</p>
                    <p class="text-danger fw-bold">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form action="hapus_pegawai.php" method="POST">
                        <input type="hidden" name="id" id="konfirmasi_hapus_id">
                        <button type="submit" class="btn btn-danger">Ya, Hapus Data</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

     <footer class="pc-footer">
    <div class="footer-wrapper container-fluid">
      <div class="row">
        <div class="col-sm my-1">
          <p class="m-0">Akuadin &copy; <?= date('Y') ?></p>
        </div>
      </div>
    </div>
  </footer>

    <script src="../../dist/assets/js/plugins/popper.min.js"></script>
    <script src="../../dist/assets/js/plugins/simplebar.min.js"></script>
    <script src="../../dist/assets/js/plugins/bootstrap.min.js"></script>
    <script src="../../dist/assets/js/pcoded.js"></script>
    <script src="../../dist/assets/js/plugins/feather.min.js"></script>

    <script>
        // --- VALIDASI FORMULIR BOOTSTRAP ---
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // --- MENGISI MODAL EDIT ---
        const editModal = document.getElementById('editPegawaiModal');
        editModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const row = button.closest('tr');
            const data = row.dataset;

            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_nama_lengkap').value = data.namaLengkap;
            document.getElementById('edit_nama_pengguna').value = data.namaPengguna;
            document.getElementById('edit_peran').value = data.peran;
        });

        // --- MENGISI MODAL HAPUS ---
        const deleteButtons = document.querySelectorAll('.delete-btn');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('konfirmasi_hapus_id').value = this.dataset.id;
            });
        });

        // --- RESET FORM SAAT MODAL DITUTUP ---
        const tambahModal = document.getElementById('tambahPegawaiModal');
        tambahModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('formTambahPegawai').classList.remove('was-validated');
            document.getElementById('formTambahPegawai').reset();
        });
        editModal.addEventListener('hidden.bs.modal', function() {
             document.getElementById('formEditPegawai').classList.remove('was-validated');
            document.getElementById('formEditPegawai').reset();
        });
    </script>
</body>
</html>