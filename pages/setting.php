<?php
// Proteksi Halaman: Hanya Super Admin yang boleh akses manajemen user
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    echo "<script>
        Swal.fire({
            title: 'Akses Ditolak',
            text: 'Halaman ini khusus untuk Super Admin.',
            icon: 'error'
        }).then(() => {
            window.location='index.php?page=dashboard';
        });
    </script>";
    exit;
}
?>

<div class="container-fluid">
    <div class="row g-3 mb-4 align-items-center">
        <div class="col-12 col-md-6">
            <h3 class="mb-0 text-dark fw-bold"><i class="fas fa-users-cog me-2 text-primary"></i>User Management</h3>
            <p class="text-muted small mb-0">Kelola database Kartu, Akun Login, dan Jabatan Karyawan.</p>
        </div>
        <div class="col-12 col-md-6 text-md-end">
            <button class="btn btn-primary shadow-sm w-100 w-md-auto py-2 px-4" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
                <i class="fas fa-plus-circle me-2"></i>Tambah Staff/Trainer Baru
            </button>
        </div>
    </div>

    <div class="row mb-4 g-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3 text-danger">
                        <i class="fas fa-user-shield fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Admin/Owner</small>
                        <span class="fw-bold h5 mb-0">
                            <?= mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role IN ('Super Admin', 'Admin')")); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3 text-success">
                        <i class="fas fa-dumbbell fa-lg"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Personal Trainer</small>
                        <span class="fw-bold h5 mb-0">
                            <?= mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='Trainer'")); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3" width="50">No</th>
                            <th>ID Kartu (RFID)</th>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role / Jabatan</th>
                            <th width="150" class="text-center pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $sql = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, nama_lengkap ASC");
                        while($row = mysqli_fetch_assoc($sql)) {
                            // Badge Color Logic
                            $badge = 'bg-secondary';
                            if($row['role'] == 'Super Admin') $badge = 'bg-danger';
                            if($row['role'] == 'Admin') $badge = 'bg-primary'; 
                            if($row['role'] == 'Trainer') $badge = 'bg-success';
                            if($row['role'] == 'Staff') $badge = 'bg-info';
                        ?>
                        <tr>
                            <td class="ps-4"><?= $no++ ?></td>
                            <td><code class="fw-bold text-dark fs-6"><?= $row['karyawan_id'] ?></code></td>
                            <td><div class="fw-bold text-dark"><?= $row['nama_lengkap'] ?></div></td>
                            <td><span class="text-muted">@<?= $row['username'] ?></span></td>
                            <td>
                                <span class="badge <?= $badge ?> rounded-pill px-3">
                                    <?= $row['role'] ?>
                                </span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-warning" 
                                            onclick="editUser('<?= $row['id'] ?>', '<?= $row['karyawan_id'] ?>', '<?= addslashes($row['nama_lengkap']) ?>', '<?= $row['username'] ?>', '<?= $row['role'] ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if($row['username'] != $_SESSION['username']): ?>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="confirmDelete('<?= $row['id'] ?>', '<?= addslashes($row['nama_lengkap']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Tambah Staff/Trainer Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_tambah_user.php" method="POST">
                <div class="modal-body">
                    <div class="mb-4 p-3 bg-light border-primary border border-2 border-dashed rounded text-center">
                        <label class="form-label fw-bold text-primary d-block">SCAN KARTU RFID KARYAWAN</label>
                        <input type="text" name="karyawan_id" class="form-control form-control-lg text-center fw-bold border-primary shadow-sm" 
                               placeholder="Tap Kartu Disini" required autofocus autocomplete="off">
                        <small class="text-muted mt-2 d-block small">Klik kolom di atas lalu scan kartu RFID pada alat</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama asli sesuai identitas" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Untuk login" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Role / Jabatan</label>
                            <select name="role" class="form-select" required>
                                <option value="Staff">Staff / Resepsionis</option>
                                <option value="Trainer">Personal Trainer</option>
                                <option value="Admin">Admin</option>
                                <option value="Super Admin">Super Admin (Owner)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditKaryawan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning">
                <h5 class="modal-title fw-bold text-dark"><i class="fas fa-user-edit me-2"></i>Edit Akun Staff</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_edit_user.php" method="POST">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">ID Kartu (Ganti jika kartu hilang)</label>
                        <input type="text" name="karyawan_id" id="edit-karyawan-id" class="form-control border-warning" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="edit-nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" id="edit-username" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin ganti">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Role / Tingkatan</label>
                        <select name="role" id="edit-role" class="form-select" required>
                            <option value="Super Admin">Super Admin (Owner)</option>
                            <option value="Admin">Admin</option>
                            <option value="Trainer">Personal Trainer</option>
                            <option value="Staff">Staff</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-bold px-4">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Fungsi Menampilkan Data ke Modal Edit
function editUser(id, karyawan_id, nama, user, role) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-karyawan-id').value = karyawan_id;
    document.getElementById('edit-nama').value = nama;
    document.getElementById('edit-username').value = user;
    document.getElementById('edit-role').value = role;
    var modal = new bootstrap.Modal(document.getElementById('modalEditKaryawan'));
    modal.show();
}

// Konfirmasi Hapus dengan SweetAlert2
function confirmDelete(id, nama) {
    Swal.fire({
        title: 'Hapus Akun?',
        text: "Akun " + nama + " akan dihapus permanen. Data kehadiran tetap tersimpan namun nama mungkin tidak terbaca.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "proses_hapus_user.php?id=" + id;
        }
    })
}

// Otomatis Fokus ke input RFID saat modal tambah dibuka
$('#modalTambahUser').on('shown.bs.modal', function () {
    $('input[name="karyawan_id"]').focus();
});
</script>

<?php if (isset($_GET['status'])): ?>
<script>
    const status = "<?= $_GET['status'] ?>";
    if (status === 'added') {
        Swal.fire('Berhasil!', 'Staff baru telah didaftarkan.', 'success');
    } else if (status === 'updated') {
        Swal.fire('Diperbarui!', 'Data staff berhasil diupdate.', 'success');
    } else if (status === 'deleted') {
        Swal.fire('Terhapus!', 'Akun staff telah dihapus dari sistem.', 'success');
    } else if (status === 'error') {
        Swal.fire('Error!', 'Terjadi kesalahan sistem.', 'error');
    } else if (status === 'duplicate') {
        Swal.fire('Gagal!', 'ID Kartu atau Username sudah terdaftar!', 'warning');
    }
    // Bersihkan URL agar notifikasi tidak muncul lagi saat refresh
    window.history.replaceState({}, document.title, window.location.pathname + "?page=setting");
</script>
<?php endif; ?>