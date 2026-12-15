<?php
// ... (Bagian PHP di atas tetap sama, tidak berubah) ...
// 1. Proteksi Halaman
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin', 'Staff', 'Member'])) {
    echo "<script>alert('Anda tidak memiliki akses ke halaman ini!'); window.location='index.php';</script>";
    exit;
}

// 2. Ambil ID dari URL
$id_url = mysqli_real_escape_string($conn, $_GET['id']); 

// 3. Keamanan Tambahan
if ($_SESSION['role'] === 'Member') {
    $my_id = $_SESSION['member_id'];
    $check_owner = mysqli_query($conn, "SELECT id, member_id FROM members WHERE id = '$id_url' OR member_id = '$id_url'");
    $owner = mysqli_fetch_assoc($check_owner);
    
    if (!$owner || $owner['member_id'] !== $my_id) {
        echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=dashboard';</script>";
        exit;
    }
}

// 4. Ambil data member
$query = mysqli_query($conn, "SELECT m.*, u.nama_lengkap as nama_referral 
                              FROM members m 
                              LEFT JOIN users u ON m.referral_daftar = u.id 
                              WHERE m.id = '$id_url' OR m.member_id = '$id_url'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "<div class='container-fluid mt-4'><div class='alert alert-danger'>Data member tidak ditemukan!</div></div>";
    exit;
}

$path_folder = "assets/img/members/"; 
$nama_file = $data['foto'];
$foto_tampil = (!empty($nama_file) && file_exists($path_folder . $nama_file)) ? $path_folder . $nama_file : "assets/img/default.png";

// Cek Admin
$isAdmin = ($_SESSION['role'] !== 'Member');
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-11">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 text-primary fw-bold">
                        <i class="fas fa-user-edit me-2"></i>Edit Data Member
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="proses_edit_member.php" method="POST" enctype="multipart/form-data" id="formEditMember">
                        <input type="hidden" name="id_asli" value="<?= $data['id'] ?>">
                        <input type="hidden" name="old_member_id" value="<?= $data['member_id'] ?>">
                        <input type="hidden" name="foto_lama" value="<?= $data['foto'] ?>">

                        <div class="row">
                            <div class="col-md-3 text-center mb-4 border-end">
                                <label class="form-label d-block text-muted small fw-bold mb-3 text-uppercase">Foto Member</label>
                                <div class="position-relative d-inline-block">
                                    <img src="<?= $foto_tampil ?>?v=<?= time() ?>" class="img-thumbnail shadow-sm" id="preview" style="width: 200px; height: 200px; object-fit: cover; border-radius: 15px;" onerror="this.src='assets/img/default.png';">
                                </div>
                                <div class="mt-3 px-2">
                                    <input type="file" name="foto" class="form-control form-control-sm" accept="image/*" onchange="previewImg(this)">
                                </div>
                            </div>
                            
                            <div class="col-md-9 px-md-4">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">ID Member</label>
                                        <input type="text" name="member_id" 
                                            class="form-control <?= $isAdmin ? 'border-primary fw-bold' : 'bg-light' ?>" 
                                            value="<?= $data['member_id'] ?>" 
                                            <?= !$isAdmin ? 'readonly' : '' ?>>
                                        
                                        <?php if($isAdmin): ?>
                                            <div class="form-text text-danger" style="font-size: 0.7rem;">
                                                *Hati-hati: Mengubah ID Member dapat memengaruhi riwayat transaksi.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Referral</label>
                                        <input type="text" class="form-control bg-light" value="<?= !empty($data['nama_referral']) ? $data['nama_referral'] : 'Direct' ?>" readonly>
                                    </div>

                                    <div class="col-md-8">
                                        <label class="form-label fw-bold small">Nama Lengkap</label>
                                        <input type="text" name="nama" class="form-control" value="<?= $data['nama'] ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="Pria" <?= $data['gender'] == 'Pria' ? 'selected' : '' ?>>Pria</option>
                                            <option value="Wanita" <?= $data['gender'] == 'Wanita' ? 'selected' : '' ?>>Wanita</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Email</label>
                                        <input type="email" name="email" class="form-control" value="<?= $data['email'] ?? '' ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">No. HP</label>
                                        <input type="number" name="no_hp" class="form-control" value="<?= $data['no_hp'] ?>">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Tanggal Lahir</label>
                                        <input type="date" name="tgl_lahir" class="form-control" value="<?= $data['tgl_lahir'] ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-muted">Status</label>
                                        <div class="form-control bg-light"><?= strtoupper($data['status']) ?></div>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fw-bold small">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2"><?= $data['alamat'] ?></textarea>
                                    </div>

                                    <?php if ($isAdmin): ?>
                                    <div class="col-md-12 mt-4">
                                        <div class="card border-warning">
                                            <div class="card-header bg-warning bg-opacity-10 border-warning fw-bold text-dark">
                                                <i class="fas fa-user-lock me-2"></i>Area Admin: Kelola Akses Login
                                            </div>
                                            <div class="card-body">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold text-dark">Username</label>
                                                        <input type="text" name="admin_username" class="form-control border-warning" value="<?= $data['username'] ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold text-dark">Reset Password</label>
                                                        <div class="input-group">
                                                            <input type="password" name="admin_password" id="adminPassInput" class="form-control border-warning" placeholder="Isi untuk mereset password">
                                                            
                                                            <button class="btn btn-outline-warning text-dark border-start-0" type="button" onclick="toggleAdminPass()">
                                                                <i class="fas fa-eye" id="eyeIconAdmin"></i>
                                                            </button>
                                                            
                                                            <button class="btn btn-outline-dark" type="button" onclick="generatePass()" title="Acak Password">
                                                                <i class="fas fa-random"></i>
                                                            </button>
                                                        </div>
                                                        <div class="form-text text-xs text-muted">Mengisi password akan memaksa member logout.</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                        <input type="hidden" name="admin_username" value="<?= $data['username'] ?>">
                                    <?php endif; ?>
                                    </div>

                                <div class="mt-5 d-flex justify-content-between border-top pt-3">
                                    <a href="javascript:history.back()" class="btn btn-light border px-4">Kembali</a>
                                    <button type="submit" name="update" class="btn btn-primary shadow px-5 fw-bold">
                                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');

    if (status === 'success_edit') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Data member telah diperbarui.',
            timer: 2000, showConfirmButton: false
        }).then(() => { window.location.href = 'index.php?page=profil_data'; });
    } else if (status === 'duplicate_id') {
        Swal.fire('Gagal!', 'ID Member sudah digunakan.', 'error');
    } else if (status === 'duplicate_username') {
        Swal.fire('Gagal!', 'Username sudah digunakan orang lain.', 'error');
    }
});

function previewImg(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById('preview').src = e.target.result; }
        reader.readAsDataURL(input.files[0]);
    }
}

// FITUR TOGGLE PASSWORD ADMIN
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

// FITUR GENERATE PASSWORD (AUTO SHOW)
function generatePass() {
    const randomString = Math.random().toString(36).slice(-8);
    const passInput = document.getElementById('adminPassInput');
    passInput.value = randomString;
    
    // Saat generate, otomatis tampilkan text agar admin bisa lihat/copy
    passInput.type = "text"; 
    document.getElementById('eyeIconAdmin').classList.remove('fa-eye');
    document.getElementById('eyeIconAdmin').classList.add('fa-eye-slash');
}
</script>