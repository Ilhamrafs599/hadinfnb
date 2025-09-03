<!-- [ Header ] start -->
<header class="pc-header">
  <div class="header-wrapper">
    <!-- [Mobile Media Block] start -->
    <div class="me-auto pc-mob-drp">
      <ul class="list-unstyled">
        <!-- ======= Menu collapse Icon ===== -->
        <li class="pc-h-item pc-sidebar-collapse">
          <a href="#" class="pc-head-link ms-0" id="sidebar-hide">
            <i class="ti ti-menu-2"></i>
          </a>
        </li>
        <li class="pc-h-item pc-sidebar-popup">
          <a href="#" class="pc-head-link ms-0" id="mobile-collapse">
            <i class="ti ti-menu-2"></i>
          </a>
        </li>
      </ul>
    </div>
    <!-- [Mobile Media Block end] -->

    <!-- Menyederhanakan semua elemen di sisi kanan -->
    <div class="ms-auto">
      <ul class="list-unstyled">
        <li class="dropdown pc-h-item header-user-profile">
          <a
            class="pc-head-link dropdown-toggle arrow-none me-0"
            data-bs-toggle="dropdown"
            href="#"
            role="button"
            aria-haspopup="false"
            data-bs-auto-close="outside"
            aria-expanded="false"
          >
            <!-- [DIPERBAIKI] Path ke gambar avatar disesuaikan -->
            <img src="../../dist/assets/images/user/avatar-2.jpg" alt="user-image" class="user-avtar">
            <span><?= htmlspecialchars($nama_user_login) ?></span>
          </a>
          <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
            <div class="dropdown-header">
              <div class="d-flex mb-1">
                <div class="flex-shrink-0">
                  <!-- [DIPERBAIKI] Path ke gambar avatar disesuaikan -->
                  <img src="../../dist/assets/images/user/avatar-2.jpg" alt="user-image" class="user-avtar wid-35">
                </div>
                <div class="flex-grow-1 ms-3">
                  <h6 class="mb-1"><?= htmlspecialchars($nama_user_login) ?></h6>
                  <span><?= htmlspecialchars(ucfirst($peran_user_login)) ?></span>
                </div>
              </div>
            </div>
            <div class="dropdown-divider"></div>
            
            <a href="#" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#profileModal">
              <i class="ti ti-user"></i>
              <span>Profil</span>
            </a>
            <!-- [DIUBAH] Tautan logout sekarang memicu modal konfirmasi -->
            <a href="#" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal">
              <i class="ti ti-power"></i>
              <span>Logout</span>
            </a>
            
          </div>
        </li>
      </ul>
    </div>
  </div>
</header>
<!-- [ Header ] end -->

<!-- Modal untuk Profil Pengguna -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="profileModalLabel">Profil Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="profileUpdateAlert"></div>
        <form id="profileForm" method="POST">
            <div class="text-center mb-4">
                <img src="../../dist/assets/images/user/avatar-2.jpg" class="rounded-circle" alt="user-image" style="width: 100px; height: 100px;">
            </div>
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($nama_user_login) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama Pengguna</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['nama_pengguna']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">Peran</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars(ucfirst($peran_user_login)) ?>" readonly>
            </div>
            <hr>
            <h6 class="mb-3">Ubah Kata Sandi</h6>
            <div class="mb-3">
                <label class="form-label">Kata Sandi Baru</label>
                <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Masukkan kata sandi baru">
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Kata Sandi Baru</label>
                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" placeholder="Konfirmasi kata sandi baru">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- [BARU] Modal untuk Konfirmasi Logout -->
<div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="logoutConfirmModalLabel">Konfirmasi Logout</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Apakah Anda yakin ingin keluar dari sesi ini?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <!-- [DIPERBAIKI] Path ke logout disesuaikan -->
        <a href="../../auth/logout.php" class="btn btn-danger">Logout</a>
      </div>
    </div>
  </div>
</div>

<!-- JavaScript untuk menangani update profil via AJAX -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.getElementById('profileForm');
    const alertContainer = document.getElementById('profileUpdateAlert');
    const newPasswordField = document.getElementById('new_password');
    const confirmNewPasswordField = document.getElementById('confirm_new_password');

    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault(); 
            const formData = new FormData(profileForm);

            // [DIPERBAIKI] Path ke update_profile.php disesuaikan
            fetch('..../auth/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                let alertClass = (data.status === 'success') ? 'alert-success' : 'alert-danger';
                if (data.status === 'success') {
                    newPasswordField.value = '';
                    confirmNewPasswordField.value = '';
                }
                alertContainer.innerHTML = `<div class="alert ${alertClass}" role="alert">${data.message}</div>`;
                setTimeout(() => {
                    alertContainer.innerHTML = '';
                }, 5000);
            })
            .catch(error => {
                console.error('Error:', error);
                alertContainer.innerHTML = `<div class="alert alert-danger" role="alert">Terjadi kesalahan koneksi.</div>`;
            });
        });
    }
});
</script>
