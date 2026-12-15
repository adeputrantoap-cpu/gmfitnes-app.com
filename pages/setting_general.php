<?php
// [PERBAIKAN] HAPUS session_start() karena sudah ada di index.php
// Proteksi Halaman: Izinkan Super Admin dan Admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

// Ambil Data Setting
$query = mysqli_query($conn, "SELECT * FROM setting_apps WHERE id = 1");
$d = mysqli_fetch_assoc($query);

// Data Dasar
$nama_gym = $d['nama_gym'] ?? 'GM Fitness';
$inisial  = strtoupper(substr($nama_gym, 0, 2));

// Helper Path Gambar
function getImgPath($filename) {
    $path = 'assets/img/' . $filename;
    if (!empty($filename) && file_exists($path)) {
        return $path . "?t=" . time(); // Anti cache
    }
    return '';
}

// Path Gambar
$logo_app_src   = getImgPath($d['logo'] ?? '');
$logo_struk_src = getImgPath($d['logo_struk'] ?? '');
$qris_src       = getImgPath($d['foto_qris'] ?? '');
?>

<style>
    .avatar-placeholder {
        width: 100px; height: 100px;
        background: linear-gradient(135deg, #e9ecef, #dee2e6);
        color: #6c757d; font-size: 2rem; font-weight: bold;
        display: flex; align-items: center; justify-content: center;
        border-radius: 12px; margin: 0 auto;
        border: 2px dashed #ced4da;
    }
    .img-preview-box {
        background: #f8f9fa; border: 1px solid #dee2e6;
        border-radius: 12px; padding: 15px; text-align: center;
        margin-bottom: 15px; min-height: 180px;
        display: flex; flex-direction: column; justify-content: center; align-items: center;
    }
    .preview-img { max-height: 120px; width: auto; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
</style>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-0"><i class="fas fa-cogs me-2 text-primary"></i>General Settings</h3>
            <p class="text-muted small">Pengaturan umum aplikasi, branding, dan keuangan.</p>
        </div>
    </div>

    <form id="formGeneral" enctype="multipart/form-data">
        <div class="row g-4">
            
            <div class="col-lg-4">
                
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold py-3">Branding & Media</div>
                    <div class="card-body">
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Logo Aplikasi (Utama)</label>
                            <div class="img-preview-box">
                                <div id="ph_logo" class="avatar-placeholder <?= $logo_app_src ? 'd-none' : '' ?>"><i class="fas fa-dumbbell"></i></div>
                                <img src="<?= $logo_app_src ?>" id="prev_logo" class="preview-img <?= $logo_app_src ? '' : 'd-none' ?>">
                            </div>
                            <input type="file" name="logo" class="form-control form-control-sm" accept="image/*" onchange="previewFile(this, 'prev_logo', 'ph_logo')">
                        </div>

                        <hr class="border-light">

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-muted">Logo Struk (Hitam Putih)</label>
                            <div class="img-preview-box">
                                <div id="ph_struk" class="avatar-placeholder <?= $logo_struk_src ? 'd-none' : '' ?>"><i class="fas fa-receipt"></i></div>
                                <img src="<?= $logo_struk_src ?>" id="prev_struk" class="preview-img <?= $logo_struk_src ? '' : 'd-none' ?>" style="filter: grayscale(100%);">
                            </div>
                            <input type="file" name="logo_struk" class="form-control form-control-sm" accept="image/*" onchange="previewFile(this, 'prev_struk', 'ph_struk')">
                            <div class="form-text small">Disarankan format PNG transparan.</div>
                        </div>

                        <hr class="border-light">

                        <div class="mb-2">
                            <label class="form-label small fw-bold text-muted">Foto QRIS (Scan Payment)</label>
                            <div class="img-preview-box">
                                <div id="ph_qris" class="avatar-placeholder <?= $qris_src ? 'd-none' : '' ?>"><i class="fas fa-qrcode"></i></div>
                                <img src="<?= $qris_src ?>" id="prev_qris" class="preview-img <?= $qris_src ? '' : 'd-none' ?>">
                            </div>
                            <input type="file" name="foto_qris" class="form-control form-control-sm" accept="image/*" onchange="previewFile(this, 'prev_qris', 'ph_qris')">
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3">Informasi Detail</div>
                    <div class="card-body">
                        
                        <h6 class="text-primary fw-bold mb-3"><i class="fas fa-building me-2"></i>Identitas Gym</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label class="small fw-bold">Nama Gym</label>
                                <input type="text" name="nama_gym" class="form-control fw-bold" value="<?= $nama_gym ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">No. Telp / WhatsApp</label>
                                <input type="text" name="no_telp" class="form-control" value="<?= $d['no_telp']??'' ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= $d['email']??'' ?>">
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold">Alamat Lengkap</label>
                                <textarea name="alamat_gym" class="form-control" rows="2"><?= $d['alamat_gym']??'' ?></textarea>
                            </div>
                        </div>

                        <hr>

                        <h6 class="text-success fw-bold mb-3 mt-4"><i class="fas fa-wallet me-2"></i>Data Keuangan (Transfer)</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="small fw-bold">Nama Bank</label>
                                <input type="text" name="nama_bank" class="form-control" placeholder="Contoh: BCA" value="<?= $d['nama_bank']??'' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold">Nomor Rekening</label>
                                <input type="number" name="no_rekening" class="form-control font-monospace" placeholder="1234xxxx" value="<?= $d['no_rekening']??'' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold">Atas Nama (A/N)</label>
                                <input type="text" name="an_rekening" class="form-control" placeholder="Nama Pemilik" value="<?= $d['an_rekening']??'' ?>">
                            </div>
                        </div>

                        <hr>

                        <h6 class="text-secondary fw-bold mb-3 mt-4"><i class="fas fa-receipt me-2"></i>Pengaturan Struk</h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="small fw-bold">Teks Footer Struk (Akhir)</label>
                                <input type="text" name="footer_struk" class="form-control" placeholder="Contoh: Terima Kasih, Sehat Selalu!" value="<?= $d['footer_struk']??'' ?>">
                                <div class="form-text small">Teks ini akan muncul di bagian paling bawah struk thermal.</div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer bg-white text-end py-3">
                        <button type="submit" id="btnSimpan" class="btn btn-primary fw-bold px-4">
                            <i class="fas fa-save me-2"></i>Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    // Fungsi Preview Gambar Generik
    function previewFile(input, imgId, placeholderId) {
        const preview = document.getElementById(imgId);
        const placeholder = document.getElementById(placeholderId);
        
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                if(placeholder) placeholder.classList.add('d-none');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Submit Form via AJAX
    document.getElementById('formGeneral').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSimpan');
        
        // Loading State
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

        fetch('proses_setting_general.php', {
            method: 'POST',
            body: new FormData(this)
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save me-2"></i>Simpan Perubahan';
            
            if (data.status === 'success') {
                Swal.fire({
                    title: 'Berhasil',
                    text: data.message,
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => location.reload());
            } else {
                Swal.fire('Gagal', data.message, 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save me-2"></i>Simpan Perubahan';
            Swal.fire('Error', 'Terjadi kesalahan server.', 'error');
            console.error(err);
        });
    });
</script>