<?php
// Pastikan user login
if (!isset($_SESSION['status'])) { exit; }

$uid   = $_SESSION['user_id'];
$role_session = $_SESSION['role']; 
$table = ($role_session == 'Member') ? 'members' : 'users';

// Ambil Data Terbaru User
$q = mysqli_query($conn, "SELECT * FROM $table WHERE id='$uid'");
$u = mysqli_fetch_assoc($q);

// Handle data
$email_db = $u['email'] ?? ''; 
$role_db  = $u['role'] ?? 'Member'; 
?>

<div class="container-fluid animate__animated animate__fadeIn">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="fas fa-cog me-2"></i> Pengaturan Akun</h4>
    </div>

    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 100px; z-index: 1;">
                <div class="card-body p-0">
                    <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        
                        <button class="nav-link active text-start py-3 px-4 border-bottom rounded-0" id="tab-profil" data-bs-toggle="pill" data-bs-target="#content-profil" type="button">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 p-2 rounded me-3 text-primary">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">Profil & Keamanan</div>
                                    <div class="small text-muted" style="font-size: 0.75rem;">Username, Password, Role</div>
                                </div>
                            </div>
                        </button>

                        <button class="nav-link text-start py-3 px-4 rounded-0" id="tab-device" data-bs-toggle="pill" data-bs-target="#content-device" type="button">
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-opacity-10 p-2 rounded me-3 text-success">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">Device Utama</div>
                                    <div class="small text-muted" style="font-size: 0.75rem;">Kelola akses perangkat</div>
                                </div>
                            </div>
                        </button>

                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="tab-content" id="v-pills-tabContent">
                
                <div class="tab-pane fade show active" id="content-profil">
                    
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="mb-0 fw-bold text-dark">Update Informasi Akun</h6>
                        </div>
                        <div class="card-body p-4">
                            <form id="formGantiPassword">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label small fw-bold text-secondary">Role Akses</label>
                                        
                                        <?php if ($role_session === 'Super Admin'): ?>
                                            <select name="role" class="form-select bg-warning bg-opacity-10 border-warning text-dark fw-bold">
                                                <option value="Super Admin" <?= $role_db == 'Super Admin' ? 'selected' : '' ?>>Super Admin</option>
                                                <option value="Admin" <?= $role_db == 'Admin' ? 'selected' : '' ?>>Admin</option>
                                                <option value="Staff" <?= $role_db == 'Staff' ? 'selected' : '' ?>>Staff</option>
                                                <option value="Trainer" <?= $role_db == 'Trainer' ? 'selected' : '' ?>>Trainer</option>
                                            </select>
                                            <div class="form-text text-warning"><i class="fas fa-exclamation-triangle"></i> Perhatian: Mengubah role dapat mengurangi hak akses Anda.</div>
                                        <?php else: ?>
                                            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($role_db) ?>" readonly>
                                            <div class="form-text"><i class="fas fa-lock"></i> Role hanya dapat diubah oleh Super Admin.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small fw-bold text-secondary">Username</label>
                                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($u['username']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label small fw-bold text-secondary">Email</label>
                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email_db) ?>" placeholder="contoh@email.com">
                                    </div>
                                </div>

                                <div class="alert alert-light border border-secondary border-opacity-25 rounded-3 mt-2 mb-4">
                                    <div class="d-flex">
                                        <i class="fas fa-key text-warning mt-1 me-3"></i>
                                        <div>
                                            <strong class="text-dark">Ganti Password</strong>
                                            <p class="mb-0 small text-muted">Biarkan kosong jika tidak ingin mengganti password.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-3">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-bold">Password Baru</label>
                                            <div class="input-group">
                                                <input type="password" name="pass_baru" id="pass_baru" class="form-control" placeholder="Minimal 6 karakter">
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_baru')"><i class="fas fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label small fw-bold">Ulangi Password Baru</label>
                                            <div class="input-group has-validation">
                                                <input type="password" name="pass_baru_confirm" id="pass_baru_confirm" class="form-control" placeholder="Ketik ulang password">
                                                <div class="invalid-feedback">Password tidak sama! Silakan cek kembali.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-danger">Verifikasi Password Lama (Wajib Diisi)*</label>
                                    <div class="input-group">
                                        <input type="password" name="pass_lama" id="pass_lama" class="form-control" placeholder="Masukkan password saat ini untuk menyimpan perubahan" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_lama')"><i class="fas fa-eye"></i></button>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" id="btnSimpanProfil" class="btn btn-primary fw-bold px-4"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    </div>

                <div class="tab-pane fade" id="content-device">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="mb-0 fw-bold text-dark">Manajemen Device Utama</h6>
                        </div>
                        <div class="card-body p-4"> <?php if ($role_session == 'Super Admin' || $role_session == 'Admin'): ?>
                                <div class="alert alert-light border-warning shadow-sm mb-5">
                                    <label class="form-label fw-bold small text-dark"><i class="fas fa-user-shield me-2 text-warning"></i> Reset Device Karyawan / Member</label>
                                    <div class="input-group mb-3">
                                            <select id="select_user_device" class="form-select border-warning" onchange="tampilkanDetailDevice(this)">
                                                <option value="">-- Pilih Nama User --</option>
                                                <optgroup label="KARYAWAN">
                                                    <?php 
                                                    $q_u = mysqli_query($conn, "SELECT id, nama_lengkap, username, primary_device_name, primary_device_token FROM users WHERE primary_device_token != '' AND primary_device_token IS NOT NULL");
                                                    while($row = mysqli_fetch_assoc($q_u)): 
                                                        $dev_name = $row['primary_device_name'] ?? 'Tidak Terdeteksi';
                                                        $token = $row['primary_device_token'] ?? '-';
                                                    ?>
                                                        <option value="users|<?= $row['id'] ?>" data-device="<?= htmlspecialchars($dev_name) ?>" data-token="<?= $token ?>">
                                                            [Staff] <?= $row['nama_lengkap'] ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </optgroup>
                                                <optgroup label="MEMBER">
                                                    <?php 
                                                    $q_m = mysqli_query($conn, "SELECT id, nama, username, primary_device_name, primary_device_token FROM members WHERE primary_device_token != '' AND primary_device_token IS NOT NULL");
                                                    while($row = mysqli_fetch_assoc($q_m)): 
                                                        $dev_name = $row['primary_device_name'] ?? 'Tidak Terdeteksi';
                                                        $token = $row['primary_device_token'] ?? '-';
                                                    ?>
                                                        <option value="members|<?= $row['id'] ?>" data-device="<?= htmlspecialchars($dev_name) ?>" data-token="<?= $token ?>">
                                                            [Member] <?= $row['nama'] ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </optgroup>
                                            </select>
                                            <button class="btn btn-warning fw-bold" type="button" onclick="hapusDeviceLain()">
                                                <i class="fas fa-trash-alt me-1"></i> Hapus Device
                                            </button>
                                        </div>

                                        <div id="detail_device_admin" class="d-none animate__animated animate__fadeIn">
                                            <div class="card bg-white border-0 shadow-sm">
                                                <div class="card-body p-3">
                                                    <div class="row align-items-center">
                                                        <div class="col-auto">
                                                            <i class="fas fa-laptop-code fa-2x text-muted"></i>
                                                        </div>
                                                        <div class="col">
                                                            <div class="small fw-bold text-uppercase text-muted" style="font-size: 0.65rem;">Perangkat Terdaftar</div>
                                                            <div id="txt_device_name" class="fw-bold text-dark">-</div>
                                                        </div>
                                                        <div class="col-md-6 border-start">
                                                            <div class="small fw-bold text-uppercase text-muted" style="font-size: 0.65rem;">Token ID</div>
                                                            <div id="txt_device_token" class="font-monospace small text-truncate" style="max-width: 250px;">-</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-text mt-2 small text-muted">Pilih user untuk melihat detail perangkat sebelum melakukan reset.</div>
                                    </div>
                                    <div class="form-text mt-2 small text-muted">Fitur ini digunakan untuk mengeluarkan akun user dari perangkat lamanya.</div>
                                </div>
                                <hr class="my-4">
                                <h6 class="text-center fw-bold text-muted mb-4 small">STATUS DEVICE ANDA SENDIRI</h6>
                            <?php endif; ?>
                            <div class="text-center">
                                <?php 
                                    $dev_name = $u['primary_device_name'] ?? '';
                                    $icon_dev = 'fa-mobile-alt';
                                    if (stripos($dev_name, 'Windows') !== false || stripos($dev_name, 'Mac') !== false || stripos($dev_name, 'Linux') !== false) {
                                        $icon_dev = 'fa-laptop';
                                    }
                                ?>

                                <div class="mb-4 position-relative d-inline-block">
                                    <div class="bg-success bg-opacity-10 p-4 rounded-circle">
                                        <i class="fas <?= $icon_dev ?> fa-4x text-success"></i>
                                    </div>
                                    <?php if(!empty($u['primary_device_token'])): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary border border-light">Aktif</span>
                                    <?php endif; ?>
                                </div>

                                <h5 class="fw-bold">Status Device Utama</h5>
                                
                                <?php if(!empty($u['primary_device_token'])): ?>
                                    <h4 class="fw-bold text-dark mb-1"><?= !empty($dev_name) ? htmlspecialchars($dev_name) : 'Perangkat Tidak Dikenal' ?></h4>
                                    <p class="text-muted small mb-4">Perangkat ini terdaftar sebagai pemegang akses utama.</p>
                                    <div class="alert alert-secondary d-inline-block px-4 py-2 mb-4 text-break" style="max-width: 100%;">
                                        <small class="text-uppercase fw-bold text-muted" style="font-size: 0.65rem;">Token ID</small><br>
                                        <span class="font-monospace"><?= substr($u['primary_device_token'], 0, 30) ?>...</span>
                                    </div>
                                    <div>
                                        <button onclick="hapusDevice()" class="btn btn-danger px-4 py-2 fw-bold shadow-sm">
                                            <i class="fas fa-trash-alt me-2"></i> Hapus Device Utama
                                        </button>
                                    </div>
                                    <p class="small text-danger mt-3 fst-italic">
                                        <i class="fas fa-exclamation-triangle me-1"></i> Perhatian: Menghapus device utama akan memaksa Anda <b>LOGOUT</b> otomatis.
                                    </p>
                                <?php else: ?>
                                    <p class="text-muted mb-4">Belum ada device utama yang diatur.<br>Login berikutnya akan otomatis menjadikan perangkat tersebut sebagai Device Utama.</p>
                                    <button class="btn btn-secondary px-4" disabled>Tidak ada device tersimpan</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// 1. Toggle Password
function togglePass(id) {
    const field = document.getElementById(id);
    const icon = field.nextElementSibling.querySelector('i');
    if (field.type === "password") {
        field.type = "text";
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = "password";
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// 2. Real-time Validation
const passBaru = document.getElementById('pass_baru');
const passConfirm = document.getElementById('pass_baru_confirm');
const btnSimpan = document.getElementById('btnSimpanProfil');

function validatePassword() {
    const val1 = passBaru.value;
    const val2 = passConfirm.value;

    if (val1 === '' && val2 === '') {
        passConfirm.classList.remove('is-invalid', 'is-valid');
        return;
    }

    if (val2 !== '') {
        if (val1 !== val2) {
            passConfirm.classList.add('is-invalid');
            passConfirm.classList.remove('is-valid');
            btnSimpan.disabled = true;
        } else {
            passConfirm.classList.remove('is-invalid');
            passConfirm.classList.add('is-valid');
            btnSimpan.disabled = false;
        }
    } else {
        passConfirm.classList.remove('is-invalid', 'is-valid');
    }
}

if(passBaru && passConfirm){
    passBaru.addEventListener('input', validatePassword);
    passConfirm.addEventListener('input', validatePassword);
}

// 3. AJAX Update Profile
document.getElementById('formGantiPassword').addEventListener('submit', function(e) {
    e.preventDefault();
    if (passBaru.value !== "" && passBaru.value !== passConfirm.value) {
        Swal.fire('Error', 'Konfirmasi password baru tidak cocok!', 'error');
        return;
    }

    const formData = new FormData(this);

    Swal.fire({
        title: 'Konfirmasi Simpan',
        text: "Pastikan password lama Anda benar untuk menyimpan perubahan.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Simpan'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Menyimpan...', didOpen: () => Swal.showLoading() });

            fetch('proses_setting_akun.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            })
            .catch(err => Swal.fire('Error', 'Terjadi kesalahan sistem', 'error'));
        }
    });
});

function tampilkanDetailDevice(selectElement) {
    const detailBox = document.getElementById('detail_device_admin');
    const txtDevice = document.getElementById('txt_device_name');
    const txtToken = document.getElementById('txt_device_token');
    
    // Ambil option yang sedang dipilih
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    
    if (selectElement.value === "") {
        detailBox.classList.add('d-none');
        return;
    }

    // Ambil data dari atribut data-
    const deviceName = selectedOption.getAttribute('data-device');
    const deviceToken = selectedOption.getAttribute('data-token');

    // Masukkan ke UI
    txtDevice.innerText = deviceName;
    txtToken.innerText = deviceToken;
    
    // Tampilkan box detail
    detailBox.classList.remove('d-none');
}

// 4. Hapus Device
function hapusDevice() {
    Swal.fire({
        title: 'Hapus Device Utama?',
        text: "Tindakan ini akan mereset akses perangkat. Anda akan dipaksa LOGOUT dan harus login ulang untuk mendaftarkan perangkat baru.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Ya, Hapus & Logout',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'hapus_device');
            
            fetch('proses_setting_akun.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = 'logout.php';
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
    });
}

function hapusDeviceLain() {
    const userData = document.getElementById('select_user_device').value;
    if (!userData) {
        Swal.fire('Info', 'Pilih karyawan atau member lebih dulu', 'info');
        return;
    }

    const [tTable, tId] = userData.split('|');

    Swal.fire({
        title: 'Hapus Device User?',
        text: "User ini akan otomatis logout dari perangkatnya.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'hapus_device_admin');
            formData.append('target_id', tId);
            formData.append('target_table', tTable);
            
            fetch('proses_setting_akun.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire('Berhasil', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            });
        }
    });
}
</script>