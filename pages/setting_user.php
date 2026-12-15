<?php
// 1. Proteksi Halaman (Hanya Super Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Super Admin') {
    // Cek apakah library SweetAlert sudah ada, jika tidak, kita panggil secara instan
    echo "
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Akses Ditolak', 
                text: 'Halaman ini hanya untuk Super Admin', 
                icon: 'error',
                confirmButtonColor: '#002244'
            }).then(() => { 
                window.location.href='index.php?page=dashboard'; 
            });
        });
    </script>";
    exit;
}
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-0"><i class="fas fa-sliders-h me-2 text-primary"></i>Pengaturan Role & Jabatan</h3>
            <p class="text-muted small">Atur hak akses sistem (Role) dan struktur organisasi (Jabatan) serta standar gaji.</p>
        </div>
    </div>

    <ul class="nav nav-pills nav-fill mb-4 bg-white p-2 rounded shadow-sm">
        <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-jabatan">
                <i class="fas fa-briefcase me-2"></i>Master Jabatan & Gaji
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-role">
                <i class="fas fa-user-shield me-2"></i>Master Role (Akses)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        
        <div class="tab-pane fade show active" id="tab-jabatan">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-primary">Daftar Jabatan & Standar Gaji</h6>
                    <button class="btn btn-primary btn-sm fw-bold" onclick="modalJabatan('tambah')">
                        <i class="fas fa-plus me-1"></i> Tambah Jabatan
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">No</th>
                                    <th>Nama Jabatan</th>
                                    <th>Gaji Pokok</th>
                                    <th>Tunjangan</th>
                                    <th>Total Take Home</th>
                                    <th>Keterangan</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                $qJ = mysqli_query($conn, "SELECT * FROM master_jabatan ORDER BY id ASC");
                                while($j = mysqli_fetch_assoc($qJ)):
                                    $total = $j['gaji_pokok'] + $j['tunjangan'];
                                ?>
                                <tr>
                                    <td class="ps-4"><?= $no++ ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($j['nama_jabatan']) ?></td>
                                    <td>Rp <?= number_format($j['gaji_pokok'],0,',','.') ?></td>
                                    <td>Rp <?= number_format($j['tunjangan'],0,',','.') ?></td>
                                    <td class="fw-bold text-success">Rp <?= number_format($total,0,',','.') ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($j['keterangan']) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-warning" onclick='modalJabatan("edit", <?= json_encode($j) ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="hapusData('jabatan', <?= $j['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-role">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-primary">Daftar Role Sistem</h6>
                    <button class="btn btn-primary btn-sm fw-bold" onclick="modalRole('tambah')">
                        <i class="fas fa-plus me-1"></i> Tambah Role
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="width:50px">No</th>
                                    <th>Nama Role</th>
                                    <th>Keterangan Hak Akses</th>
                                    <th class="text-center" style="width:150px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                $qR = mysqli_query($conn, "SELECT * FROM master_roles ORDER BY id ASC");
                                while($r = mysqli_fetch_assoc($qR)):
                                ?>
                                <tr>
                                    <td class="ps-4"><?= $no++ ?></td>
                                    <td><span class="badge bg-info text-dark px-3"><?= htmlspecialchars($r['nama_role']) ?></span></td>
                                    <td class="text-muted small"><?= htmlspecialchars($r['keterangan']) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-warning" onclick='modalRole("edit", <?= json_encode($r) ?>)'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if($r['nama_role'] !== 'Super Admin'): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="hapusData('role', <?= $r['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal fade" id="modalJabatan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="titleJabatan">Tambah Jabatan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formJabatan">
                <input type="hidden" name="id" id="j_id">
                <input type="hidden" name="aksi" id="j_aksi"> <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Jabatan</label>
                        <input type="text" name="nama_jabatan" id="j_nama" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small">Gaji Pokok</label>
                            <input type="number" name="gaji_pokok" id="j_gaji" class="form-control" value="0">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold small">Tunjangan</label>
                            <input type="number" name="tunjangan" id="j_tunjangan" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Keterangan</label>
                        <textarea name="keterangan" id="j_ket" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRole" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="titleRole">Tambah Role</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formRole">
                <input type="hidden" name="id" id="r_id">
                <input type="hidden" name="aksi" id="r_aksi">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Role (Wajib sama dengan Kode)</label>
                        <input type="text" name="nama_role" id="r_nama" class="form-control" placeholder="Contoh: Admin, Trainer" required>
                        <small class="text-danger" style="font-size:10px;">*Hati-hati mengubah nama role, berpengaruh ke hak akses sistem.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Keterangan</label>
                        <textarea name="keterangan" id="r_ket" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // --- HANDLING JABATAN ---
    function modalJabatan(mode, data = null) {
        document.getElementById('j_aksi').value = mode;
        const modal = new bootstrap.Modal(document.getElementById('modalJabatan'));
        
        if(mode === 'tambah') {
            document.getElementById('titleJabatan').innerText = 'Tambah Jabatan';
            document.getElementById('formJabatan').reset();
        } else {
            document.getElementById('titleJabatan').innerText = 'Edit Jabatan';
            document.getElementById('j_id').value = data.id;
            document.getElementById('j_nama').value = data.nama_jabatan;
            document.getElementById('j_gaji').value = data.gaji_pokok;
            document.getElementById('j_tunjangan').value = data.tunjangan;
            document.getElementById('j_ket').value = data.keterangan;
        }
        modal.show();
    }

    document.getElementById('formJabatan').addEventListener('submit', function(e) {
        e.preventDefault();
        kirimData('proses_master_jabatan.php', new FormData(this), 'modalJabatan');
    });

    // --- HANDLING ROLE ---
    function modalRole(mode, data = null) {
        document.getElementById('r_aksi').value = mode;
        const modal = new bootstrap.Modal(document.getElementById('modalRole'));
        
        if(mode === 'tambah') {
            document.getElementById('titleRole').innerText = 'Tambah Role';
            document.getElementById('formRole').reset();
        } else {
            document.getElementById('titleRole').innerText = 'Edit Role';
            document.getElementById('r_id').value = data.id;
            document.getElementById('r_nama').value = data.nama_role;
            document.getElementById('r_ket').value = data.keterangan;
        }
        modal.show();
    }

    document.getElementById('formRole').addEventListener('submit', function(e) {
        e.preventDefault();
        kirimData('proses_master_role.php', new FormData(this), 'modalRole');
    });

    // --- FUNGSI GLOBAL AJAX ---
    function kirimData(url, formData, modalId) {
        fetch(url, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                const modalEl = document.getElementById(modalId);
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if(modalInstance) modalInstance.hide();
                
                Swal.fire('Berhasil', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Gagal', data.message, 'error');
            }
        })
        .catch(err => Swal.fire('Error', 'Terjadi kesalahan sistem', 'error'));
    }

    function hapusData(type, id) {
        let url = (type === 'jabatan') ? 'proses_master_jabatan.php' : 'proses_master_role.php';
        
        Swal.fire({
            title: 'Hapus Data?',
            text: "Data akan dihapus permanen.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append('aksi', 'hapus');
                formData.append('id', id);
                kirimData(url, formData, null);
            }
        });
    }
</script>