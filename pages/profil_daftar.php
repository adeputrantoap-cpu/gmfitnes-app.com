<?php
// Proteksi halaman
if (!isset($_SESSION['role'])) {
    echo "<script>alert('Silakan login terlebih dahulu!'); window.location='login.php';</script>";
    exit;
}

// =============================================================================
// 1. CEK DATA LAMA (FLASH DATA)
// =============================================================================
$old = isset($_SESSION['form_old']) ? $_SESSION['form_old'] : [];
unset($_SESSION['form_old']); 

// =============================================================================
// 2. LOGIKA AUTO-SELECT REFERRAL
// =============================================================================
$role_login = $_SESSION['role'];
$my_username = $_SESSION['username'];
$default_referral = ""; 

if (!empty($old['referral_manual'])) {
    $default_referral = $old['referral_manual'];
} 
elseif ($role_login !== 'Member') {
    $q_my_profile = mysqli_query($conn, "SELECT id FROM users WHERE username = '$my_username'");
    $d_my_profile = mysqli_fetch_assoc($q_my_profile);
    if ($d_my_profile) {
        $default_referral = $d_my_profile['id'];
    }
}
?>

<div class="container-fluid">
    <div class="card p-4 shadow-sm border-0 rounded-4">
        <div class="d-flex align-items-center mb-4">
            <div class="bg-primary text-white rounded-circle p-3 me-3">
                <i class="fas fa-user-plus fa-lg"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold text-primary">Pendaftaran Member Baru</h4>
                <p class="text-muted small mb-0">Input data klien untuk akses fasilitas gym.</p>
            </div>
        </div>

        <form action="proses_tambah_member.php" method="POST" enctype="multipart/form-data">
            
            <input type="hidden" name="jenis_akun" value="Member">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">ID Member (Tap Kartu / Ketik)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-id-card"></i></span>
                        <input type="text" name="member_id" id="input_member_id" class="form-control form-control-lg fw-bold text-primary" 
                               placeholder="Tempel Kartu Disini..." 
                               value="<?= htmlspecialchars($old['member_id'] ?? '') ?>" 
                               required>
                    </div>
                    <div class="form-text small text-muted"><i class="fas fa-info-circle me-1"></i>Arahkan kursor kesini lalu tempel kartu member.</div>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Referral (Sales/Petugas)</label>
                    <select name="referral_manual" class="form-select select2">
                        <option value="" <?= ($default_referral == "") ? "selected" : "" ?>>-- Kosong / Tanpa Referral --</option>
                        <?php
                        $q_karyawan = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role != 'Member' ORDER BY nama_lengkap ASC");
                        while ($k = mysqli_fetch_assoc($q_karyawan)) {
                            $isSelected = ($default_referral != "" && $k['id'] == $default_referral) ? "selected" : "";
                            echo "<option value='{$k['id']}' $isSelected>{$k['nama_lengkap']}</option>";
                        }
                        ?>
                    </select>
                    <div class="form-text small text-muted">
                        <?php if($role_login != 'Member'): ?>
                            <i class="fas fa-check-circle text-success me-1"></i>Otomatis terisi akun Anda.
                        <?php else: ?>
                            Silakan pilih nama petugas jika ada.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Nama Lengkap Member</label>
                    <input type="text" name="nama" class="form-control" placeholder="Sesuai KTP" 
                           value="<?= htmlspecialchars($old['nama'] ?? '') ?>" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Jenis Kelamin</label>
                    <select name="gender" class="form-select">
                        <option value="Pria" <?= (isset($old['gender']) && $old['gender'] == 'Pria') ? 'selected' : '' ?>>Pria</option>
                        <option value="Wanita" <?= (isset($old['gender']) && $old['gender'] == 'Wanita') ? 'selected' : '' ?>>Wanita</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tanggal Lahir</label>
                    <input type="date" name="tgl_lahir" class="form-control" 
                           value="<?= htmlspecialchars($old['tgl_lahir'] ?? '') ?>" required>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label fw-bold">No. WhatsApp</label>
                    <input type="number" name="no_hp" class="form-control" placeholder="0812xxxx" 
                           value="<?= htmlspecialchars($old['no_hp'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Email (Opsional)</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                           value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Alamat Domisili</label>
                    <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap..."><?= htmlspecialchars($old['alamat'] ?? '') ?></textarea>
                </div>

                <div class="col-md-12">
                    <hr class="my-4">
                    <h5 class="text-primary fw-bold"><i class="fas fa-key me-2"></i>Akun Login Member</h5>
                    <p class="text-muted small">Username dan password untuk member login cek jadwal/riwayat.</p>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Username</label>
                    <input type="text" name="username_member" class="form-control" placeholder="Username login" 
                           value="<?= htmlspecialchars($old['username_member'] ?? '') ?>" required>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Password</label>
                    <div class="input-group">
                        <input type="password" name="password_member" id="pass_member" class="form-control" placeholder="Min. 6 karakter" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassDaftar()">
                            <i class="fas fa-eye" id="iconPassDaftar"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Role</label>
                    <input type="text" name="role" class="form-control bg-light" value="Member" readonly>
                </div>

                <div class="col-md-6 mt-4">
                    <label class="form-label fw-bold">Unggah Foto Profil</label>
                    <input type="file" name="foto" class="form-control" accept="image/*">
                    <div class="form-text small">Format: JPG, PNG. Rasio 1:1 lebih baik.</div>
                </div>
            </div>

            <div class="mt-5 pt-3 border-top d-flex justify-content-end">
                <button type="reset" class="btn btn-light me-2 px-4 fw-bold">Reset</button>
                <button type="submit" name="simpan" class="btn btn-primary px-5 fw-bold shadow-sm">
                    <i class="fas fa-save me-2"></i> Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // FUNGSI TOGGLE PASSWORD
    function togglePassDaftar() {
        const field = document.getElementById('pass_member');
        const icon = document.getElementById('iconPassDaftar');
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

    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. SOLUSI CONSOLE WARNING: Fokus via JS
        // Memberikan delay sedikit agar DOM render sempurna baru fokus
        setTimeout(() => {
            const inputID = document.getElementById('input_member_id');
            if(inputID) inputID.focus();
        }, 100);

        // 2. Select2 Initialization
        if (typeof $ !== 'undefined' && $.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Pilih Referral (Opsional)',
                allowClear: true
            });
        }

        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status');
        const msg = urlParams.get('msg');

        // --- ALERT SUKSES ---
        if (status === 'success_add') {
            Swal.fire({
                title: 'PENDAFTARAN BERHASIL!',
                text: 'Data member baru telah disimpan. Mengalihkan...',
                icon: 'success',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: true,
                confirmButtonText: 'Lihat Data Member',
                confirmButtonColor: '#198754'
            }).then((result) => {
                window.location.href = 'index.php?page=profil_data';
            });
        }
        // --- ALERT DUPLIKAT ---
        else if (status === 'duplicate') {
            Swal.fire({
                title: 'KARTU SUDAH TERDAFTAR!',
                html: `
                    <div class="mb-3 text-muted">Kartu ini sudah digunakan oleh member lain.</div>
                    <div class="alert alert-warning border-0 text-dark">
                        <i class="fas fa-exclamation-triangle me-2"></i>${msg ? decodeURIComponent(msg) : 'ID Kartu Duplikat'}
                    </div>
                    <div class="fw-bold">Data isian tidak hilang. Silakan ganti ID kartu!</div>
                `,
                icon: 'warning',
                confirmButtonText: 'Siap, Ganti Kartu',
                confirmButtonColor: '#ffc107',
                allowOutsideClick: false
            }).then(() => {
                const inputID = document.getElementById('input_member_id');
                if(inputID) {
                    inputID.value = ''; 
                    inputID.focus();
                }
            });
            cleanUrl();
        }
        // --- ALERT ERROR ---
        else if (status === 'error') {
            Swal.fire({
                title: 'Gagal Menyimpan!',
                text: msg ? decodeURIComponent(msg) : 'Terjadi kesalahan sistem.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
            cleanUrl();
        }

        function cleanUrl() {
            const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + "?page=profil_daftar";
            window.history.replaceState({path: newUrl}, '', newUrl);
        }
    });
</script>