<?php
// --- 0. KEAMANAN AKSES ROLE ---
if (!isset($_SESSION)) { session_start(); }

$allowed_roles = ['Super Admin', 'Admin', 'Staff'];
$current_role = $_SESSION['role'] ?? '';

if (!in_array($current_role, $allowed_roles)) {
    echo '<script>window.location.href = "index.php?page=dashboard";</script>'; exit; 
}

// =============================================================================
// LOGIC PHP
// =============================================================================
// Ambil Data Group
$groups_data = [];
$q_grp = mysqli_query($conn, "SELECT * FROM master_paket_group ORDER BY urutan ASC");
while($g = mysqli_fetch_assoc($q_grp)) {
    $groups_data[] = $g;
}

function uploadFoto($file) {
    $namaFile = $file['name'];
    $error = $file['error'];
    $tmpName = $file['tmp_name'];
    if ($error === 4) return null;
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = explode('.', $namaFile);
    $ekstensi = strtolower(end($ekstensi));
    if (!in_array($ekstensi, $ekstensiValid) || $file['size'] > 2000000) return false;
    $namaBaru = uniqid() . '.' . $ekstensi;
    $targetDir = 'assets/img/paket/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    move_uploaded_file($tmpName, $targetDir . $namaBaru);
    return $namaBaru;
}

// --- 1. PROSES SIMPAN ---
if (isset($_POST['simpan_paket'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_paket']);
    $id_group = intval($_POST['id_group']);
    $harga_mem = !empty($_POST['harga_membership']) ? intval($_POST['harga_membership']) : 0;
    $harga_trn = !empty($_POST['harga_trainer']) ? intval($_POST['harga_trainer']) : 0;
    $harga_total = $harga_mem + $harga_trn;
    $durasi   = intval($_POST['durasi_hari']);
    $pt       = intval($_POST['sesi_pt'] ?? 0);
    $kelas    = intval($_POST['sesi_kelas'] ?? 0);
    $kategori = isset($_POST['kategori']) ? implode(',', $_POST['kategori']) : '';
    $is_non_member = isset($_POST['is_non_member']) ? 1 : 0;

    $pt_id    = !empty($_POST['trainer_pt_id']) ? "'".mysqli_real_escape_string($conn, $_POST['trainer_pt_id'])."'" : "NULL";
    $kelas_id = !empty($_POST['trainer_kelas_id']) ? "'".mysqli_real_escape_string($conn, $_POST['trainer_kelas_id'])."'" : "NULL";

    $foto = uploadFoto($_FILES['foto']);
    $foto_db = ($foto !== false && $foto !== null) ? $foto : '';

    $sql = "INSERT INTO master_paket (nama_paket, id_group, harga, harga_membership, harga_trainer, durasi_hari, sesi_pt, sesi_kelas, kategori, foto, trainer_pt_id, trainer_kelas_id, is_non_member) 
            VALUES ('$nama', '$id_group', '$harga_total', '$harga_mem', '$harga_trn', '$durasi', '$pt', '$kelas', '$kategori', '$foto_db', $pt_id, $kelas_id, '$is_non_member')";
    
    if(mysqli_query($conn, $sql)) {
        $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Berhasil!'; $_SESSION['swal_text'] = 'Paket baru disimpan.';
        echo "<script>window.location='index.php?page=master_paket';</script>";
    }
}

// --- 2. PROSES UPDATE ---
if (isset($_POST['update_paket'])) {
    $id       = intval($_POST['id']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_paket']);
    $id_group = intval($_POST['id_group']);
    $harga_mem = !empty($_POST['harga_membership']) ? intval($_POST['harga_membership']) : 0;
    $harga_trn = !empty($_POST['harga_trainer']) ? intval($_POST['harga_trainer']) : 0;
    $harga_total = $harga_mem + $harga_trn;
    $durasi   = intval($_POST['durasi_hari']);
    $kategori = isset($_POST['kategori']) ? implode(',', $_POST['kategori']) : '';
    $is_non_member = isset($_POST['is_non_member']) ? 1 : 0;

    $pt_id    = !empty($_POST['trainer_pt_id']) ? "'".mysqli_real_escape_string($conn, $_POST['trainer_pt_id'])."'" : "NULL";
    $kelas_id = !empty($_POST['trainer_kelas_id']) ? "'".mysqli_real_escape_string($conn, $_POST['trainer_kelas_id'])."'" : "NULL";

    if ($_FILES['foto']['error'] === 4) {
        $foto = $_POST['foto_lama'];
    } else {
        $foto = uploadFoto($_FILES['foto']);
        if ($foto !== false && $_POST['foto_lama'] != '' && file_exists('assets/img/paket/' . $_POST['foto_lama'])) unlink('assets/img/paket/' . $_POST['foto_lama']);
    }

    $sql = "UPDATE master_paket SET 
            nama_paket='$nama', id_group='$id_group', harga='$harga_total', harga_membership='$harga_mem', 
            harga_trainer='$harga_trn', durasi_hari='$durasi', sesi_pt='".intval($_POST['sesi_pt'])."', 
            sesi_kelas='".intval($_POST['sesi_kelas'])."', kategori='$kategori', foto='$foto',
            trainer_pt_id=$pt_id, trainer_kelas_id=$kelas_id, is_non_member='$is_non_member' WHERE id='$id'";
    
    if(mysqli_query($conn, $sql)) {
        $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Update Berhasil!';
        echo "<script>window.location='index.php?page=master_paket';</script>";
    }
}

// --- 3. PROSES HAPUS ---
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    $q = mysqli_query($conn, "SELECT foto FROM master_paket WHERE id='$id'");
    $d = mysqli_fetch_assoc($q);
    if ($d && $d['foto'] != '' && file_exists('assets/img/paket/' . $d['foto'])) unlink('assets/img/paket/' . $d['foto']);
    mysqli_query($conn, "DELETE FROM master_paket WHERE id = '$id'");
    $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Terhapus!'; $_SESSION['swal_text'] = 'Paket dihapus.';
    echo "<script>window.location='index.php?page=master_paket';</script>";
}

// --- LOGIC GROUP ---
if (isset($_POST['simpan_group'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_group']);
    $urt  = intval($_POST['urutan']);
    $id_e = $_POST['id_group_edit'];

    if(!empty($id_e)) {
        $sql = "UPDATE master_paket_group SET nama_group='$nama', urutan='$urt' WHERE id='$id_e'";
    } else {
        $sql = "INSERT INTO master_paket_group (nama_group, urutan) VALUES ('$nama', '$urt')";
    }
    
    if(mysqli_query($conn, $sql)) {
        echo "<script>window.location='index.php?page=master_paket';</script>";
    }
}

if (isset($_GET['hapus_group'])) {
    $id_g = intval($_GET['hapus_group']);
    $cek_pak = mysqli_query($conn, "SELECT id FROM master_paket WHERE id_group = '$id_g' LIMIT 1");
    if(mysqli_num_rows($cek_pak) > 0) {
        $_SESSION['swal_type'] = 'error'; $_SESSION['swal_title'] = 'Gagal!'; $_SESSION['swal_text'] = 'Group masih berisi paket.';
    } else {
        mysqli_query($conn, "DELETE FROM master_paket_group WHERE id = '$id_g'");
        $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Terhapus!'; $_SESSION['swal_text'] = 'Group dihapus.';
    }
    echo "<script>window.location='index.php?page=master_paket';</script>";
}

// --- 4. DATA TRAINER MAP ---
$trainer_map = [];
$q_tr = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role != 'Member' ORDER BY nama_lengkap ASC");
while($tr = mysqli_fetch_assoc($q_tr)) {
    $trainer_map[$tr['id']] = $tr['nama_lengkap'];
}

function renderTrainerBadge($id, $map, $label, $colorClass) {
    if(empty($id) || !isset($map[$id])) return '';
    return '<div class="mb-1 small text-truncate"><span class="badge '.$colorClass.' me-1" style="font-size:0.65rem;">'.$label.'</span> <span class="text-muted" style="font-size:0.7rem;">'.$map[$id].'</span></div>';
}
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .paket-card { border: 1px solid #f1f3f5; border-radius: 8px; background: #fff; transition: 0.3s ease; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.05); height: 100%; display: flex; flex-direction: column; }
    .paket-card:hover { border-color: #0d6efd; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(13, 110, 253, 0.1); }
    .paket-img-wrapper { width: 100%; height: 100px; background: #f8f9fa; border-bottom: 1px solid #eee; display: flex; align-items: flex-end; justify-content: center; overflow: hidden; position: relative; padding: 5px 5px 0 5px; }
    .paket-img-display { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; }
    .icon-placeholder { font-size: 2.5rem; color: #ced4da; opacity: 0.8; }
    .paket-body { padding: 10px; flex-grow: 1; }
    .paket-title { font-size: 0.85rem; font-weight: bold; margin-bottom: 4px; line-height: 1.3; min-height: 2.6em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .paket-price { font-size: 0.95rem; color: #0d6efd; font-weight: bold; }
    .trainer-area { background: #f8f9fa; border-top: 1px dashed #dee2e6; padding: 5px 10px; font-size: 0.75rem; }
    .badge-mini { font-size: 0.65rem !important; padding: 3px 6px !important; }
    .action-btn { width: 25px; height: 25px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem; padding: 0; }
    .setting-active { background-color: #f0f8ff; border: 1px solid #cce5ff; padding: 10px; border-radius: 8px; margin-bottom: 10px; }
    .select2-container { width: 100% !important; }
    .select2-container--open { z-index: 9999 !important; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-primary fs-5"><i class="fas fa-box-open me-2"></i>Master Paket</h4>
    </div>

    <ul class="nav nav-tabs mb-4" id="paketTab" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-paket"><i class="fas fa-list me-1"></i> Daftar Paket</button></li>
        <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-group"><i class="fas fa-tags me-1"></i> Pengaturan Group</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-paket">
            <div class="d-flex justify-content-end mb-3">
                <button class="btn btn-primary fw-bold btn-sm" onclick="resetForm()" data-bs-toggle="modal" data-bs-target="#modalPaket">
                    <i class="fas fa-plus me-1"></i>Buat Paket Baru
                </button>
            </div>

            <?php
            if (!empty($groups_data)):
                foreach ($groups_data as $g):
                    $id_g = $g['id'];
                    $query_paket = mysqli_query($conn, "SELECT * FROM master_paket WHERE id_group = '$id_g' ORDER BY harga ASC");
                    
                    if (mysqli_num_rows($query_paket) > 0):
            ?>
                        <div class="group-header mb-3 mt-4 d-flex align-items-center">
                            <div style="width: 4px; height: 20px; background-color: #0d6efd; margin-right: 10px; border-radius: 10px;"></div>
                            <h6 class="fw-bold mb-0 text-dark"><?= strtoupper($g['nama_group']) ?></h6>
                            <hr class="flex-grow-1 ms-3 opacity-25">
                        </div>

                        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-2 g-md-3 mb-5">
                            <?php 
                            while ($row = mysqli_fetch_assoc($query_paket)): 
                                $kat = strtolower($row['kategori']);
                                $icon = (strpos($kat, 'pt') !== false) ? 'fa-dumbbell' : ((strpos($kat, 'kelas') !== false) ? 'fa-users' : 'fa-id-card');
                            ?>
                                <div class="col">
                                    <div class="paket-card">
                                        <div class="paket-img-wrapper">
                                            <?php if(!empty($row['foto']) && file_exists('assets/img/paket/'.$row['foto'])): ?>
                                                <img src="assets/img/paket/<?= $row['foto'] ?>?v=<?= time() ?>" class="paket-img-display">
                                            <?php else: ?>
                                                <div class="icon-placeholder"><i class="fas <?= $icon ?>"></i></div> 
                                            <?php endif; ?>
                                            
                                            <div class="position-absolute top-0 end-0 p-1">
                                                <button class="btn btn-light rounded-circle shadow-sm action-btn" onclick="editPaket(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)" data-bs-toggle="modal" data-bs-target="#modalPaket"><i class="fas fa-edit text-primary"></i></button>
                                                <button class="btn btn-light rounded-circle shadow-sm text-danger ms-1 action-btn" onclick="konfirmasiHapus(<?= $row['id'] ?>)"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="paket-body flex-grow-1">
                                            <div class="paket-title"><?= htmlspecialchars($row['nama_paket']) ?></div>
                                            <div class="paket-price">Rp <?= number_format($row['harga'], 0, ',', '.') ?></div>
                                            
                                            <div class="mt-2 d-flex flex-wrap gap-1">
                                                <?php if(strpos($kat, 'pt') !== false): ?> <span class="badge bg-info text-dark badge-mini">PT</span> <?php endif; ?>
                                                <?php if(strpos($kat, 'kelas') !== false): ?> <span class="badge bg-warning text-dark badge-mini">Kelas</span> <?php endif; ?>
                                                <?php if(strpos($kat, 'membership') !== false): ?> <span class="badge bg-primary badge-mini">Member</span> <?php endif; ?>
                                                <?php if(!empty($row['is_non_member'])): ?> <span class="badge bg-danger badge-mini">NON-MEMBER</span> <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <?php if(!empty($row['trainer_pt_id']) || !empty($row['trainer_kelas_id'])): ?>
                                        <div class="trainer-area">
                                            <?= renderTrainerBadge($row['trainer_pt_id'], $trainer_map, 'PT', 'bg-info text-dark') ?>
                                            <?= renderTrainerBadge($row['trainer_kelas_id'], $trainer_map, 'KLS', 'bg-warning text-dark') ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
            <?php 
                    endif; 
                endforeach; 
            else:
            ?>
                <div class="text-center p-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Belum ada group paket yang dibuat. Silakan tambahkan di tab Pengaturan Group.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-group">
            <div class="row">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">Kelola Kelompok Paket</h6>
                            <form action="" method="POST">
                                <input type="hidden" name="id_group_edit" id="id_group_edit">
                                <div class="mb-2">
                                    <label class="small fw-bold">NAMA GROUP</label>
                                    <input type="text" name="nama_group" id="nama_group" class="form-control form-control-sm" required>
                                </div>
                                <div class="mb-3">
                                    <label class="small fw-bold">URUTAN</label>
                                    <input type="number" name="urutan" id="urutan_group" class="form-control form-control-sm" value="0">
                                </div>
                                <button type="submit" name="simpan_group" class="btn btn-primary btn-sm w-100">Simpan Group</button>
                                <button type="button" onclick="resetFormGroup()" class="btn btn-link btn-sm w-100 mt-1 text-muted">Reset</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="table-responsive bg-white p-3 rounded shadow-sm border">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Urutan</th><th>Nama Group</th><th class="text-center">Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                $q_list = mysqli_query($conn, "SELECT * FROM master_paket_group ORDER BY urutan ASC");
                                while($lg = mysqli_fetch_assoc($q_list)): ?>
                                <tr>
                                    <td><?= $lg['urutan'] ?></td>
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($lg['nama_group']) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editGroup(<?= htmlspecialchars(json_encode($lg), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-edit"></i></button>
                                        <a href="index.php?page=master_paket&hapus_group=<?= $lg['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus group ini?')"><i class="fas fa-trash"></i></a>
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

<div class="modal fade" id="modalPaket" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="" method="POST" id="formPaket" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="foto_lama" id="edit_foto_lama">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold fs-6" id="modalTitle">Paket Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="row">
                        <div class="col-md-7">
                            <div class="mb-2">
                                <label class="form-label fw-bold small text-uppercase">Nama Paket</label>
                                <input type="text" name="nama_paket" id="edit_nama" class="form-control form-control-sm" required>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small text-uppercase">Kelompok Paket (Group)</label>
                                <select name="id_group" id="edit_id_group" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Kelompok --</option>
                                    <?php 
                                    $q_grp_modal = mysqli_query($conn, "SELECT * FROM master_paket_group ORDER BY urutan ASC");
                                    while($gm = mysqli_fetch_assoc($q_grp_modal)): 
                                    ?>
                                        <option value="<?= $gm['id'] ?>"><?= $gm['nama_group'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="row bg-light border rounded p-2 mb-2 g-2">
                                <div class="col-12"><small class="fw-bold text-primary text-uppercase">Rincian Harga</small></div>
                                <div class="col-6">
                                    <label class="form-label fw-bold small">Membership (Rp)</label>
                                    <input type="number" name="harga_membership" id="edit_harga_mem" class="form-control form-control-sm" oninput="hitungTotalHarga()">
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-bold small">Jasa Trainer (Rp)</label>
                                    <input type="number" name="harga_trainer" id="edit_harga_trn" class="form-control form-control-sm" oninput="hitungTotalHarga()">
                                    <small class="text-muted" style="font-size:0.65rem">*Dasar hitungan komisi</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small">Total Harga Paket (Otomatis)</label>
                                    <input type="number" name="harga" id="edit_harga" class="form-control form-control-sm fw-bold text-success bg-white" readonly required>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small">Durasi (Hari)</label>
                                <input type="number" name="durasi_hari" id="edit_durasi" class="form-control form-control-sm" required>
                            </div>

                            <hr class="my-2">
                            <label class="fw-bold mb-1 small text-uppercase">Komponen Paket:</label>
                            <div class="d-flex gap-3 mb-2 p-2 bg-light rounded border flex-wrap">
                                <div class="form-check">
                                    <input class="form-check-input chk-trigger" type="checkbox" name="kategori[]" value="membership" id="k_m">
                                    <label class="form-check-label small" for="k_m">Membership</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input chk-trigger" type="checkbox" name="kategori[]" value="pt" id="k_p">
                                    <label class="form-check-label small text-info fw-bold" for="k_p">PT</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input chk-trigger" type="checkbox" name="kategori[]" value="kelas" id="k_k">
                                    <label class="form-check-label small text-warning fw-bold" for="k_k">Kelas</label>
                                </div>
                            </div>
                            
                            <div class="form-check mt-2 mb-3">
                                <input class="form-check-input" type="checkbox" name="is_non_member" value="1" id="k_nm">
                                <label class="form-check-label small fw-bold text-danger" for="k_nm">
                                    <i class="fas fa-users-slash me-1"></i> Tersedia untuk Non-Member (Walk-in)
                                </label>
                            </div>

                            <div id="block_pt" class="setting-active" style="display:none;">
                                <div class="row g-2">
                                    <div class="col-4">
                                        <label class="small fw-bold">Sesi PT</label>
                                        <input type="number" name="sesi_pt" id="edit_pt" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-8">
                                        <label class="small fw-bold">Pilih Trainer</label>
                                        <select name="trainer_pt_id" id="trainer_pt_id" class="form-select form-select-sm select2-js">
                                            <option value="">-- Pilih --</option>
                                            <?php foreach($trainer_map as $id => $nama): ?>
                                                <option value="<?= $id ?>"><?= $nama ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div id="block_kelas" class="setting-active" style="display:none;">
                                <div class="row g-2">
                                    <div class="col-4">
                                        <label class="small fw-bold">Sesi Kelas</label>
                                        <input type="number" name="sesi_kelas" id="edit_kelas" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-8">
                                        <label class="small fw-bold">Pilih Instruktur</label>
                                        <select name="trainer_kelas_id" id="trainer_kelas_id" class="form-select form-select-sm select2-js">
                                            <option value="">-- Pilih --</option>
                                            <?php foreach($trainer_map as $id => $nama): ?>
                                                <option value="<?= $id ?>"><?= $nama ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5 border-start text-center">
                            <label class="form-label fw-bold small text-uppercase">Foto Paket</label>
                            <div class="rounded shadow-sm w-100 bg-light d-flex align-items-center justify-content-center mb-2" style="height:150px; overflow:hidden;">
                                <img id="preview_img" style="max-width:100%; max-height:100%; width:auto; height:auto; object-fit:contain; display:none;">
                            </div>
                            <input type="file" name="foto" class="form-control form-control-sm" onchange="previewImage(this)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-1">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_paket" id="btnAksi" class="btn btn-primary btn-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Pindahkan ke Global Scope agar siap dipanggil seketika halaman dimuat
function hitungTotalHarga() {
    let mem = parseInt(document.getElementById('edit_harga_mem').value) || 0;
    let trn = parseInt(document.getElementById('edit_harga_trn').value) || 0;
    document.getElementById('edit_harga').value = mem + trn;
}

function initSelect2() {
    // Tambahan safety check untuk memastikan Select2 sudah ter-load
    if ($.fn.select2) {
        $('.select2-js').select2({
            theme: 'bootstrap-5',
            dropdownParent: $('#modalPaket'),
            width: '100%',
            placeholder: "-- Cari Nama --",
            allowClear: true
        });
    }
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { $('#preview_img').attr('src', e.target.result).show(); }
        reader.readAsDataURL(input.files[0]);
    }
}

// FUNGSI EDIT PAKET SEKARANG BERSIFAT GLOBAL (Tidak terjebak di $(document).ready)
function editPaket(data) {
    $('#modalTitle').text("Edit Paket");
    
    $('#edit_id').val(data.id); 
    $('#edit_nama').val(data.nama_paket);
    $('#edit_id_group').val(data.id_group); 
    $('#edit_harga').val(data.harga);
    $('#edit_harga_mem').val(data.harga_membership || 0);
    $('#edit_harga_trn').val(data.harga_trainer || 0);
    $('#edit_durasi').val(data.durasi_hari);
    $('#edit_pt').val(data.sesi_pt);
    $('#edit_kelas').val(data.sesi_kelas);
    $('#edit_foto_lama').val(data.foto);

    $('.chk-trigger').prop('checked', false);
    $('#k_nm').prop('checked', false);

    let kat = data.kategori || ""; 
    if(kat.includes('membership')) $('#k_m').prop('checked', true);
    if(kat.includes('pt')) $('#k_p').prop('checked', true);
    if(kat.includes('kelas')) $('#k_k').prop('checked', true);
    
    if(data.is_non_member == 1) $('#k_nm').prop('checked', true);

    $('#block_pt').toggle($('#k_p').is(':checked'));
    $('#block_kelas').toggle($('#k_k').is(':checked'));
    
    initSelect2();
    $('#trainer_pt_id').val(data.trainer_pt_id).trigger('change');
    $('#trainer_kelas_id').val(data.trainer_kelas_id).trigger('change');

    if(data.foto) {
        $('#preview_img').attr('src', 'assets/img/paket/'+data.foto).show();
    } else {
        $('#preview_img').hide();
    }

    // UBAH TOMBOL MENJADI UPDATE SAAT EDIT
    $('#btnAksi').attr('name', 'update_paket').text('Update Paket').removeClass('btn-primary').addClass('btn-success');
}

// FUNGSI RESET FORM SEKARANG BERSIFAT GLOBAL
function resetForm() {
    $('#formPaket')[0].reset();
    $('#edit_id').val(''); 
    $('#edit_id_group').val(''); 
    $('.chk-trigger').prop('checked', false);
    $('#k_nm').prop('checked', false);
    
    if ($.fn.select2) {
        $('.select2-js').val(null).trigger('change');
    }
    
    $('#block_pt, #block_kelas').hide();
    $('#preview_img').hide();
    $('#modalTitle').text("Paket Baru");

    // KEMBALIKAN TOMBOL KE MODE SIMPAN NORMAL
    $('#btnAksi').attr('name', 'simpan_paket').text('Simpan').removeClass('btn-success').addClass('btn-primary');
}

function editGroup(data) {
    document.getElementById('nama_group').focus();
    document.getElementById('id_group_edit').value = data.id;
    document.getElementById('nama_group').value = data.nama_group;
    document.getElementById('urutan_group').value = data.urutan;
    const btn = document.querySelector('[name="simpan_group"]');
    btn.innerText = "Update Group";
    btn.classList.replace('btn-primary', 'btn-success');
}

function resetFormGroup() {
    document.getElementById('id_group_edit').value = "";
    document.getElementById('nama_group').value = "";
    document.getElementById('urutan_group').value = "0";
    const btn = document.querySelector('[name="simpan_group"]');
    btn.innerText = "Simpan Group";
    btn.classList.replace('btn-success', 'btn-primary');
}

function konfirmasiHapus(id) {
    Swal.fire({
        title: 'Hapus?',
        text: "Tidak bisa dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) window.location = 'index.php?page=master_paket&hapus=' + id;
    });
}

// JQUERY TRIGGER SAAT HALAMAN SUDAH SIAP
$(document).ready(function() {
    $('.chk-trigger').on('change', function() {
        const isPt = $('#k_p').is(':checked');
        const isKelas = $('#k_k').is(':checked');
        
        $('#block_pt').toggle(isPt);
        $('#block_kelas').toggle(isKelas);
        
        if(isPt || isKelas) initSelect2();
    });
});
</script>

<?php if (isset($_SESSION['swal_type'])): ?>
<script>
    Swal.fire({
        icon: '<?= $_SESSION['swal_type'] ?>',
        title: '<?= $_SESSION['swal_title'] ?>',
        text: '<?= $_SESSION['swal_text'] ?>',
        timer: 2000, showConfirmButton: false
    });
</script>
<?php unset($_SESSION['swal_type']); unset($_SESSION['swal_title']); unset($_SESSION['swal_text']); endif; ?>