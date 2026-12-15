<?php
// Proteksi Halaman: Izinkan Super Admin dan Admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

// ---------------------------------------------------------
// AUTO UPDATE DATABASE (JIKA KOLOM BELUM ADA)
// ---------------------------------------------------------
$cek_kolom = mysqli_query($conn, "SHOW COLUMNS FROM setting_apps LIKE 'poin_sesi'");
if (mysqli_num_rows($cek_kolom) == 0) {
    mysqli_query($conn, "ALTER TABLE setting_apps ADD COLUMN poin_sesi FLOAT DEFAULT 0.25");
}
// ---------------------------------------------------------

// Ambil Data Setting Global
$q_set = mysqli_query($conn, "SELECT poin_daftar, poin_sesi FROM setting_apps WHERE id = 1");
$d_set = mysqli_fetch_assoc($q_set);
$poin_daftar_saat_ini = $d_set['poin_daftar'] ?? 0;
$poin_sesi_saat_ini   = $d_set['poin_sesi'] ?? 0.25;
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-0"><i class="fas fa-gift me-2 text-primary"></i>Konfigurasi Reward</h3>
            <p class="text-muted small">Atur jumlah poin reward untuk berbagai aktivitas.</p>
        </div>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="rewardConfTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" id="daftar-tab" data-bs-toggle="tab" data-bs-target="#tab-daftar">
                <i class="fas fa-user-plus me-2"></i>Reward Pendaftaran
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="paket-tab" data-bs-toggle="tab" data-bs-target="#tab-paket">
                <i class="fas fa-box-open me-2"></i>Reward Penjualan Paket
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="sesi-tab" data-bs-toggle="tab" data-bs-target="#tab-sesi">
                <i class="fas fa-dumbbell me-2"></i>Reward Sesi Trainer
            </button>
        </li>
    </ul>

    <div class="tab-content">
        
        <div class="tab-pane fade show active" id="tab-daftar">
            <div class="card border-0 shadow-sm rounded-4" style="max-width: 600px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">Poin Pendaftaran Member Baru</h5>
                    <form id="formDaftar">
                        <input type="hidden" name="aksi" value="update_daftar">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Jumlah Poin per Pendaftaran</label>
                            <div class="input-group">
                                <input type="number" name="poin_daftar" class="form-control form-control-lg fw-bold text-primary" value="<?= $poin_daftar_saat_ini ?>" min="0" required>
                                <span class="input-group-text">Poin</span>
                            </div>
                            <div class="form-text">Poin yang didapat staff/trainer jika berhasil mendaftarkan member baru.</div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="fas fa-save me-2"></i>Simpan Pengaturan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-paket">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <form id="formPaket">
                        <input type="hidden" name="aksi" value="update_paket">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark mb-0">Daftar Poin per Paket</h5>
                            <button type="submit" class="btn btn-success fw-bold">
                                <i class="fas fa-save me-2"></i>Simpan Semua Perubahan
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Paket</th>
                                        <th>Harga</th>
                                        <th>Poin Referral</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    $q_pkt = mysqli_query($conn, "SELECT * FROM master_paket ORDER BY harga ASC");
                                    while($p = mysqli_fetch_assoc($q_pkt)):
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="fw-bold"><?= $p['nama_paket'] ?></div>
                                            <small class="text-muted"><?= $p['kategori'] ?></small>
                                        </td>
                                        <td>Rp <?= number_format($p['harga'],0,',','.') ?></td>
                                        <td>
                                            <div class="input-group input-group-sm" style="max-width: 150px;">
                                                <input type="hidden" name="id_paket[]" value="<?= $p['id'] ?>">
                                                <input type="number" name="poin_paket[]" class="form-control fw-bold text-center text-primary" value="<?= $p['poin_referral'] ?>" min="0">
                                                <span class="input-group-text">Poin</span>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-sesi">
            <div class="card border-0 shadow-sm rounded-4" style="max-width: 600px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">Poin Sesi Melatih (Trainer)</h5>
                    <form id="formSesi">
                        <input type="hidden" name="aksi" value="update_sesi">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Jumlah Poin per Sesi</label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="poin_sesi" class="form-control form-control-lg fw-bold text-primary" value="<?= $poin_sesi_saat_ini ?>" min="0" required>
                                <span class="input-group-text">Poin</span>
                            </div>
                            <div class="form-text">Contoh: 0.25 (Gunakan titik sebagai pemisah desimal).</div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="fas fa-save me-2"></i>Simpan Pengaturan
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('#formDaftar, #formPaket, #formSesi').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        Swal.fire({
            title: 'Memproses...',
            text: 'Harap tunggu sebentar',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        // Pastikan file proses_setting_reward.php sudah diperbarui untuk menangani 'update_sesi'
        fetch('proses_setting_reward.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire('Berhasil!', data.message, 'success').then(() => {
                    // Opsional: Reload halaman untuk memastikan data terupdate
                    location.reload(); 
                });
            } else {
                Swal.fire('Gagal!', data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error!', 'Terjadi kesalahan koneksi atau akses ditolak. Cek console untuk detail.', 'error');
        });
    });
});
</script>