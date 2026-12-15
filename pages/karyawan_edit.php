<?php
// 1. Proteksi & Koneksi
if (!isset($conn)) include "config/koneksi.php";

// Cek session role
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

// 2. Ambil ID Target & Data Session
$target_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;
$my_role   = $_SESSION['role'];
$my_id     = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;

// 3. Ambil Data User Target
$q_user = mysqli_query($conn, "SELECT * FROM users WHERE id = '$target_id'");
$d = mysqli_fetch_assoc($q_user);

if (!$d) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Data tidak ditemukan. <a href='index.php?page=karyawan' class='fw-bold'>Kembali</a></div></div>";
    exit;
}

// 4. Setup Hak Akses
$is_me    = ($target_id == $my_id);
$is_super = ($my_role == 'Super Admin');
$is_admin = ($my_role == 'Admin');

// Admin boleh edit orang lain, tapi Admin Biasa TIDAK BOLEH edit Super Admin
$can_edit_others = $is_super || ($is_admin && $d['role'] !== 'Super Admin');

// Helper Foto
$foto_path = 'assets/img/users/' . $d['foto'];
if (empty($d['foto']) || !file_exists($foto_path)) { $foto_path = 'assets/img/default.png'; }
$foto_url = $foto_path . "?v=" . time();
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0"><i class="fas fa-user-edit me-2 text-warning"></i>Edit Profil Karyawan</h3>
                <p class="text-muted small">Perbarui data karyawan atau profil pribadi.</p>
            </div>
            <a href="javascript:history.back()" class="btn btn-light border shadow-sm btn-sm fw-bold">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form id="formEditUserPage" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $d['id'] ?>">
                
                <input type="hidden" name="old_username" value="<?= $d['username'] ?>"> 

                <div class="row">
                    <div class="col-md-3 text-center border-end">
                        <label class="form-label fw-bold">Foto Profil</label>
                        <br>
                        <img src="<?= $foto_url ?>" id="previewPage" class="img-thumbnail rounded-circle mb-3 shadow-sm" style="width: 150px; height: 150px; object-fit: cover;">
                        <input type="file" name="foto" class="form-control form-control-sm mb-4" accept="image/*" onchange="previewFilePage(this)">
                        
                        <div class="p-3 bg-light border rounded text-start">
                            <label class="small fw-bold text-primary">RFID ID (Kartu)</label>
                            <input type="text" name="karyawan_id" value="<?= $d['karyawan_id'] ?>" class="form-control form-control-sm font-monospace fw-bold" <?= $can_edit_others ? '' : 'readonly' ?>>
                            <?php if(!$can_edit_others): ?>
                                <small class="text-muted" style="font-size:10px;">*Hanya Admin yang bisa ubah</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-9 ps-md-4">
                        
                        <?php if ($is_me): ?>
                        <div class="alert alert-info d-flex align-items-center mb-4">
                            <i class="fas fa-info-circle fs-4 me-3"></i>
                            <div>
                                <strong>Info:</strong> Untuk mengubah Username, Password, atau Role, silakan gunakan menu <a href="index.php?page=setting_akun" class="fw-bold text-decoration-underline">Pengaturan Akun</a>.
                            </div>
                        </div>
                        <?php endif; ?>

                        <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">Informasi Pribadi</h6>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" value="<?= $d['nama_lengkap'] ?>" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">No. WhatsApp</label>
                                <input type="number" name="no_whatsapp" value="<?= $d['no_whatsapp'] ?>" class="form-control" placeholder="08...">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Email</label>
                                <input type="email" name="email" value="<?= $d['email'] ?>" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select">
                                    <option value="Laki-laki" <?= ($d['jenis_kelamin'] == 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="Perempuan" <?= ($d['jenis_kelamin'] == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" value="<?= $d['tempat_lahir'] ?>" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" value="<?= $d['tanggal_lahir'] ?>" class="form-control">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold small">Alamat Lengkap</label>
                                <textarea name="alamat" class="form-control" rows="2"><?= $d['alamat'] ?></textarea>
                            </div>
                        </div>

                        <h6 class="text-primary fw-bold mt-4 mb-3 border-bottom pb-2">Jabatan & Gaji</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-success">1. Golongan Gaji (Master)</label>
                                <select name="id_jabatan" class="form-select select2" <?= $can_edit_others ? '' : 'disabled' ?>>
                                    <option value="">-- Pilih --</option>
                                    <?php 
                                    $q_jab = mysqli_query($conn, "SELECT * FROM master_jabatan ORDER BY nama_jabatan ASC");
                                    while($jb = mysqli_fetch_assoc($q_jab)) {
                                        $sel = ($jb['id'] == $d['id_jabatan']) ? 'selected' : '';
                                        echo "<option value='{$jb['id']}' $sel>{$jb['nama_jabatan']}</option>";
                                    }
                                    ?>
                                </select>
                                <?php if(!$can_edit_others): ?><input type="hidden" name="id_jabatan" value="<?= $d['id_jabatan'] ?>"><?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">2. Jabatan Spesifik</label>
                                <input type="text" name="jabatan" value="<?= $d['jabatan'] ?>" class="form-control" <?= $can_edit_others ? '' : 'readonly' ?>>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-primary">3. Status Karyawan</label>
                            <select name="status_kerja" class="form-select" <?= $can_edit_others ? '' : 'disabled' ?>>
                                <option value="Karyawan Tetap" <?= ($d['status_kerja'] == 'Karyawan Tetap') ? 'selected' : '' ?>>Karyawan Tetap</option>
                                <option value="Kontrak" <?= ($d['status_kerja'] == 'Kontrak') ? 'selected' : '' ?>>Kontrak</option>
                                <option value="Training" <?= ($d['status_kerja'] == 'Training') ? 'selected' : '' ?>>Training</option>
                                <option value="Mitra" <?= ($d['status_kerja'] == 'Mitra') ? 'selected' : '' ?>>Mitra</option>
                            </select>
                            
                            <?php if(!$can_edit_others): ?>
                                <input type="hidden" name="status_kerja" value="<?= $d['status_kerja'] ?>">
                            <?php endif; ?>
                        </div>

                        <?php if ($can_edit_others && !$is_me): ?>
                        <div class="card mt-4 border-warning">
                            <div class="card-header bg-warning bg-opacity-10 border-warning fw-bold text-dark">
                                <i class="fas fa-user-lock me-2"></i>Area Admin: Kelola Akses Login
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small text-danger">Role System</label>
                                        <select name="role" class="form-select border-warning">
                                            <option value="Staff" <?= ($d['role'] == 'Staff') ? 'selected' : '' ?>>Staff</option>
                                            <option value="Trainer" <?= ($d['role'] == 'Trainer') ? 'selected' : '' ?>>Trainer</option>
                                            <option value="Admin" <?= ($d['role'] == 'Admin') ? 'selected' : '' ?>>Admin</option>
                                            <?php if($is_super): ?>
                                            <option value="Super Admin" <?= ($d['role'] == 'Super Admin') ? 'selected' : '' ?>>Super Admin</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-dark">Username</label>
                                        <input type="text" name="admin_username" value="<?= $d['username'] ?>" class="form-control border-warning" required>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-dark">Reset Password</label>
                                        <div class="input-group">
                                            <input type="password" name="admin_password" id="adminPassInput" class="form-control border-warning" placeholder="Isi untuk reset">
                                            <button class="btn btn-outline-warning text-dark border-start-0" type="button" onclick="toggleAdminPass()">
                                                <i class="fas fa-eye" id="eyeIconAdmin"></i>
                                            </button>
                                            <button class="btn btn-outline-dark" type="button" onclick="generatePass()" title="Acak">
                                                <i class="fas fa-random"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-text text-xs text-muted"><i class="fas fa-exclamation-circle"></i> Mengubah password akan memaksa user ini logout dari semua perangkat.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                            <input type="hidden" name="role" value="<?= $d['role'] ?>">
                            <input type="hidden" name="admin_username" value="<?= $d['username'] ?>">
                        <?php endif; ?>

                        <div class="mt-4 text-end">
                            <button type="submit" id="btnSimpanPage" class="btn btn-primary fw-bold px-5 shadow-sm">
                                <i class="fas fa-save me-2"></i>SIMPAN PERUBAHAN
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewFilePage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById('previewPage').src = e.target.result; }
        reader.readAsDataURL(input.files[0]);
    }
}

// TOGGLE PASSWORD
function toggleAdminPass() {
    const passInput = document.getElementById('adminPassInput');
    const eyeIcon = document.getElementById('eyeIconAdmin');
    if (passInput.type === "password") {
        passInput.type = "text";
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passInput.type = "password";
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}

// GENERATE PASSWORD
function generatePass() {
    const randomString = Math.random().toString(36).slice(-8);
    const passInput = document.getElementById('adminPassInput');
    passInput.value = randomString;
    passInput.type = "text"; 
    document.getElementById('eyeIconAdmin').classList.remove('fa-eye');
    document.getElementById('eyeIconAdmin').classList.add('fa-eye-slash');
}

// AJAX SUBMIT
document.getElementById('formEditUserPage').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSimpanPage');
    const originalText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

    fetch('proses_karyawan_edit.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        if (data.status === 'success') {
            Swal.fire('Berhasil', data.message, 'success').then(() => {
                location.reload(); 
            });
        } else {
            Swal.fire('Gagal', data.message, 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        Swal.fire('Error', 'Gagal menghubungi server', 'error');
    });
});
</script>