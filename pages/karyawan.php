<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

$my_role = $_SESSION['role'];
$my_id = 0;
if(isset($_SESSION['user_id'])) { $my_id = $_SESSION['user_id']; }
elseif(isset($_SESSION['id'])) { $my_id = $_SESSION['id']; }
elseif(isset($_SESSION['id_user'])) { $my_id = $_SESSION['id_user']; }

// Hak Akses
$is_super = ($my_role === 'Super Admin');
$is_admin = ($my_role === 'Admin');
$can_add = in_array($my_role, ['Super Admin', 'Admin', 'Staff']);
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-0"><i class="fas fa-users-cog me-2 text-primary"></i>Data Karyawan</h3>
            <p class="text-muted small">Kelola biodata, foto profil, dan hak akses karyawan.</p>
        </div>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="dataTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#list-karyawan">
                <i class="fas fa-list me-2"></i>Daftar Karyawan
            </button>
        </li>
        <?php if($can_add): ?>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#add-karyawan">
                <i class="fas fa-user-plus me-2"></i>Tambah Karyawan
            </button>
        </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="list-karyawan">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">No</th>
                                    <th>Karyawan</th>
                                    <th>Info Kontak</th>
                                    <th>Jabatan & Status</th> <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                // Menambahkan u.status_kerja ke query
                                $query = mysqli_query($conn, "SELECT u.*, mj.nama_jabatan as jabatan_master 
                                                              FROM users u 
                                                              LEFT JOIN master_jabatan mj ON u.id_jabatan = mj.id
                                                              WHERE u.role != 'Member'
                                                              ORDER BY u.id DESC");
                                while ($row = mysqli_fetch_assoc($query)) {
                                    $foto_path = 'assets/img/users/' . $row['foto'];
                                    if (empty($row['foto']) || !file_exists($foto_path)) { $foto_path = 'assets/img/default.png'; }
                                    
                                    $jabatan_show = !empty($row['jabatan']) ? $row['jabatan'] : ($row['jabatan_master'] ?? '-');
                                    
                                    // Logika Warna Badge Status
                                    $status_kerja = $row['status_kerja'] ?? 'Karyawan Tetap';

                                    if ($status_kerja == 'Karyawan Tetap') {
                                        $badge_color = 'bg-success'; 
                                    } elseif ($status_kerja == 'Kontrak') {
                                        $badge_color = 'bg-info text-white';
                                    } elseif ($status_kerja == 'Training') {
                                        $badge_color = 'bg-secondary text-white'; // Mengubah training agar tidak tabrakan dengan Mitra
                                    } elseif ($status_kerja == 'Mitra') {
                                        $badge_color = 'bg-warning text-dark'; // Kuning untuk Mitra
                                    } else {
                                        $badge_color = 'bg-light text-dark';
                                    }

                                    $is_me = (intval($row['id']) === intval($my_id));
                                    $target_is_super = ($row['role'] === 'Super Admin');

                                    $show_detail = in_array($my_role, ['Super Admin', 'Admin', 'Staff']) || $is_me;
                                    $show_edit = $is_me || $is_super || ($is_admin && !$target_is_super);
                                    $show_delete = ($is_super && !$is_me) || ($is_admin && !$is_me && !$target_is_super);
                                ?>
                                <tr>
                                    <td class="ps-4"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto_path ?>" class="rounded-circle me-3 shadow-sm" style="width: 45px; height: 45px; object-fit: cover;">
                                            <div>
                                                <div class="fw-bold mb-0"><?= htmlspecialchars($row['nama_lengkap']) ?></div>
                                                <small class="text-primary fw-bold"><?= htmlspecialchars($row['karyawan_id'] ?? '-') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <small><i class="fab fa-whatsapp text-success me-1"></i><?= $row['no_whatsapp'] ?? '-' ?></small><br>
                                        <small><i class="fas fa-envelope text-muted me-1"></i><?= !empty($row['email']) ? $row['email'] : '-' ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= $jabatan_show ?></div>
                                        <div class="d-flex gap-1 mt-1">
                                            <span class="badge bg-light text-dark border" style="font-size: 10px;"><?= $row['role'] ?></span>
                                            <span class="badge <?= $badge_color ?>" style="font-size: 10px;"><?= $status_kerja ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if($show_detail): ?>
                                        <a href="index.php?page=karyawan_detail&id=<?= $row['id'] ?>" class="btn btn-sm btn-info text-white me-1" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php endif; ?>

                                        <?php if($show_edit): ?>
                                        <a href="index.php?page=karyawan_edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit Profil">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php endif; ?>
                                        
                                        <?php if($show_delete): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="hapusKaryawan('<?= $row['id'] ?>', '<?= addslashes($row['nama_lengkap']) ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="add-karyawan">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <form id="formTambahUser" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-3 text-center border-end">
                                <label class="form-label fw-bold">Foto Profil</label>
                                <img src="assets/img/default.png" id="previewTambah" class="img-thumbnail rounded-circle mb-3 shadow-sm" style="width: 140px; height: 140px; object-fit: cover;">
                                <input type="file" name="foto" class="form-control form-control-sm mb-4" accept="image/*" onchange="previewFile(this, 'previewTambah')">
                                
                                <div class="p-3 bg-light border border-primary border-dashed rounded">
                                    <label class="form-label fw-bold text-primary small">SCAN KARTU RFID</label>
                                    <input type="text" name="karyawan_id" id="rfid_tambah" class="form-control text-center border-primary fw-bold" placeholder="Tap Kartu" required autocomplete="off">
                                </div>
                            </div>
                            
                            <div class="col-md-9 ps-md-4">
                                <h6 class="text-primary fw-bold mb-3 border-bottom pb-2"><i class="fas fa-user me-2"></i>Biodata Karyawan</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">Nama Lengkap</label>
                                        <input type="text" name="nama_lengkap" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold small">Gender</label>
                                        <select name="jenis_kelamin" class="form-select" required>
                                            <option value="Laki-laki">Laki-laki</option>
                                            <option value="Perempuan">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-bold small">No. WhatsApp</label>
                                        <input type="number" name="no_whatsapp" class="form-control" placeholder="08..." required>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Email (Opsional)</label>
                                        <input type="email" name="email" class="form-control" placeholder="nama@email.com">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fw-bold small">Alamat Lengkap</label>
                                        <textarea name="alamat" class="form-control" rows="2" required></textarea>
                                    </div>
                                </div>

                                <h6 class="text-primary fw-bold mb-3 border-bottom pb-2"><i class="fas fa-briefcase me-2"></i>Jabatan & Akses</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-success">1. Golongan / Master Jabatan (Gaji)</label>
                                        <select name="id_jabatan" class="form-select select2" required>
                                            <option value="">-- Pilih Golongan --</option>
                                            <?php 
                                            $q_jab = mysqli_query($conn, "SELECT * FROM master_jabatan ORDER BY nama_jabatan ASC");
                                            while($jb = mysqli_fetch_assoc($q_jab)) {
                                                echo "<option value='{$jb['id']}'>{$jb['nama_jabatan']}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-dark">2. Nama Jabatan Spesifik</label>
                                        <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Trainer Zumba" required>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small text-danger">Role Akses</label>
                                        <select name="role" class="form-select">
                                            <option value="Staff">Staff</option>
                                            <option value="Trainer">Trainer</option>
                                            <option value="Admin">Admin</option>
                                            <option value="Super Admin">Super Admin</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small text-primary">Status Karyawan</label>
                                        <select name="status_kerja" class="form-select">
                                            <option value="Karyawan Tetap">Karyawan Tetap</option>
                                            <option value="Kontrak">Kontrak</option>
                                            <option value="Training">Training</option>
                                            <option value="Mitra">Mitra</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-danger">Username</label>
                                        <input type="text" name="username" class="form-control" required autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-danger">Password</label>
                                        <div class="input-group">
                                            <input type="password" name="password" id="passInputTambah" class="form-control" required autocomplete="off">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassTambah()">
                                                <i class="fas fa-eye" id="eyeIconTambah"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 d-flex justify-content-end mt-4">
                                        <button type="submit" id="btnSimpan" class="btn btn-primary fw-bold shadow-sm px-5">
                                            <i class="fas fa-save me-2"></i>SIMPAN DATA
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

// Fungsi untuk Form Tambah (Baru)
function togglePassTambah() {
    const passInput = document.getElementById('passInputTambah');
    const eyeIcon = document.getElementById('eyeIconTambah');
    
    if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passInput.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}

// Pastikan fungsi toggleAdminPass (yang sudah ada) Anda strukturnya seperti ini:
function toggleAdminPass() {
    const passInput = document.getElementById('adminPassInput');
    const eyeIcon = document.getElementById('eyeIconAdmin');
    
    if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        passInput.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}

// (Sisa script JavaScript Anda tetap sama seperti sebelumnya)
document.addEventListener("DOMContentLoaded", function() {
    var tambahTab = document.querySelector('button[data-bs-target="#add-karyawan"]');
    if(tambahTab) {
        tambahTab.addEventListener('shown.bs.tab', function () {
            document.getElementById('rfid_tambah').focus();
        });
    }

    if ($('.select2').length) { $('.select2').select2({ theme: 'bootstrap-5', width: '100%' }); }

    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');

    if (status === 'deleted') {
        Swal.fire('Berhasil Dihapus!', 'Data karyawan telah berhasil dihapus.', 'success')
            .then(() => {
                const newUrl = window.location.pathname + '?page=karyawan';
                window.history.replaceState(null, null, newUrl);
            });
    } else if (status === 'self_delete_error') {
        Swal.fire('Gagal!', 'Anda tidak bisa menghapus akun sendiri.', 'error');
    } else if (status === 'forbidden') {
        Swal.fire('Akses Ditolak!', 'Anda tidak memiliki izin.', 'error');
    } else if (status === 'error') {
        Swal.fire('Error!', 'Terjadi kesalahan sistem saat menghapus.', 'error');
    }
});

function previewFile(input, targetId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { document.getElementById(targetId).src = e.target.result; }
        reader.readAsDataURL(input.files[0]);
    }
}

document.getElementById('formTambahUser').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSimpan');
    const originalText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

    fetch('proses_karyawan_tambah.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        if (data.status === 'success') {
            Swal.fire('Berhasil', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Gagal', data.message, 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        Swal.fire('Error', 'Kesalahan koneksi ke server', 'error');
    });
});

function hapusKaryawan(id, nama) {
    Swal.fire({
        title: 'Hapus Karyawan?',
        text: "Anda akan menghapus " + nama + ". Tindakan ini tidak bisa dibatalkan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "proses_karyawan_hapus.php?id=" + id;
        }
    });
}
</script>