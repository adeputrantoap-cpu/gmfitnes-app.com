<?php
// --- 0. KEAMANAN AKSES ROLE ---
if (!isset($_SESSION)) { session_start(); }
$allowed_roles = ['Super Admin', 'Admin', 'Staff'];
$current_role = $_SESSION['role'] ?? '';

if (!in_array($current_role, $allowed_roles)) {
    echo "<script>window.location.href = 'index.php?page=dashboard';</script>";
    exit;
}

// --- 1. FUNGSI UPLOAD FOTO ---
function uploadFotoItem($file) {
    $namaFile = $file['name'];
    $error = $file['error'];
    $tmpName = $file['tmp_name'];
    if ($error === 4) return null;
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensiValid) || $file['size'] > 2000000) return false;
    $namaBaru = "ITEM_" . uniqid() . '.' . $ekstensi;
    $targetDir = 'assets/img/item/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    move_uploaded_file($tmpName, $targetDir . $namaBaru);
    return $namaBaru;
}

// --- 2. PROSES SIMPAN ---
if (isset($_POST['simpan_item'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_item']);
    $kat  = mysqli_real_escape_string($conn, $_POST['kategori']);
    $hrg  = intval($_POST['harga']);
    $stok = intval($_POST['stok']);
    $is_nm = isset($_POST['is_non_member']) ? 1 : 0;

    $foto = uploadFotoItem($_FILES['foto']);
    if ($foto === false) {
        echo "<script>alert('Gagal: File tidak valid atau terlalu besar');</script>";
    } else {
        $foto_db = $foto ? $foto : '';
        $sql = "INSERT INTO master_item (nama_item, kategori, harga, stok, foto, is_non_member) 
                VALUES ('$nama', '$kat', '$hrg', '$stok', '$foto_db', '$is_nm')";
        if(mysqli_query($conn, $sql)) {
            $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Berhasil!';
            echo "<script>window.location='index.php?page=master_item';</script>";
        }
    }
}

// --- 3. PROSES UPDATE ---
if (isset($_POST['update_item'])) {
    $id   = $_POST['id'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama_item']);
    $kat  = mysqli_real_escape_string($conn, $_POST['kategori']);
    $hrg  = intval($_POST['harga']);
    $stok = intval($_POST['stok']);
    $is_nm = isset($_POST['is_non_member']) ? 1 : 0;

    if ($_FILES['foto']['error'] === 4) {
        $foto = $_POST['foto_lama'];
    } else {
        $foto = uploadFotoItem($_FILES['foto']);
        if ($foto !== false && $_POST['foto_lama'] != '' && file_exists('assets/img/item/' . $_POST['foto_lama'])) unlink('assets/img/item/' . $_POST['foto_lama']);
    }

    $sql = "UPDATE master_item SET nama_item='$nama', kategori='$kat', harga='$hrg', stok='$stok', foto='$foto', is_non_member='$is_nm' WHERE id='$id'";
    if(mysqli_query($conn, $sql)) {
        $_SESSION['swal_type'] = 'success'; $_SESSION['swal_title'] = 'Update Berhasil!';
        echo "<script>window.location='index.php?page=master_item';</script>";
    }
}

// --- 4. PROSES HAPUS ---
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $q = mysqli_query($conn, "SELECT foto FROM master_item WHERE id='$id'");
    $d = mysqli_fetch_assoc($q);
    if ($d && $d['foto'] != '' && file_exists('assets/img/item/' . $d['foto'])) unlink('assets/img/item/' . $d['foto']);
    mysqli_query($conn, "DELETE FROM master_item WHERE id = '$id'");
    echo "<script>window.location='index.php?page=master_item';</script>";
}
?>

<style>
    .item-card { border: 1px solid #eee; border-radius: 12px; transition: 0.3s; background: #fff; }
    .item-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); border-color: #0d6efd; }
    .img-container { height: 120px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 12px 12px 0 0; overflow: hidden; }
    .img-container img { max-width: 100%; max-height: 100%; object-fit: contain; }
    .badge-stok { position: absolute; top: 10px; left: 10px; font-size: 0.7rem; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-primary"><i class="fas fa-shoppping-bag me-2"></i>Master Item / Produk</h4>
        <button class="btn btn-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalItem" onclick="resetFormItem()">
            <i class="fas fa-plus me-1"></i> Tambah Item
        </button>
    </div>

    <div class="row row-cols-2 row-cols-md-4 row-cols-lg-5 g-3">
        <?php 
        $q = mysqli_query($conn, "SELECT * FROM master_item ORDER BY id DESC");
        while($row = mysqli_fetch_assoc($q)):
        ?>
        <div class="col">
            <div class="item-card position-relative h-100">
                <span class="badge <?= ($row['stok'] > 5) ? 'bg-success' : 'bg-danger' ?> badge-stok">Stok: <?= $row['stok'] ?></span>
                <div class="img-container">
                    <?php if($row['foto']): ?>
                        <img src="assets/img/item/<?= $row['foto'] ?>">
                    <?php else: ?>
                        <i class="fas fa-box fa-3x text-light"></i>
                    <?php endif; ?>
                </div>
                <div class="p-3">
                    <small class="text-muted text-uppercase" style="font-size: 0.65rem;"><?= $row['kategori'] ?></small>
                    <h6 class="fw-bold mb-1 text-truncate"><?= $row['nama_item'] ?></h6>
                    <p class="text-primary fw-bold mb-2">Rp <?= number_format($row['harga'],0,',','.') ?></p>
                    
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary w-100" onclick='editItem(<?= json_encode($row) ?>)' data-bs-toggle="modal" data-bs-target="#modalItem">Edit</button>
                        <button class="btn btn-sm btn-outline-danger" onclick="konfirmasiHapusItem(<?= $row['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="modal fade" id="modalItem" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <form action="" method="POST" enctype="multipart/form-data" id="formItem">
                <input type="hidden" name="id" id="item_id">
                <input type="hidden" name="foto_lama" id="item_foto_lama">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">Form Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Item / Produk</label>
                        <input type="text" name="nama_item" id="item_nama" class="form-control" required placeholder="Contoh: Aqua 600ml">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold">Kategori</label>
                            <select name="kategori" id="item_kategori" class="form-select">
                                <option value="Minuman">Minuman</option>
                                <option value="Suplemen">Suplemen</option>
                                <option value="Merchandise">Merchandise</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-bold">Stok Awal</label>
                            <input type="number" name="stok" id="item_stok" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Harga Jual (Rp)</label>
                        <input type="number" name="harga" id="item_harga" class="form-control" required placeholder="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Foto Produk</label>
                        <input type="file" name="foto" class="form-control">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_non_member" value="1" id="item_nm" checked>
                        <label class="form-check-label small fw-bold" for="item_nm">Tersedia untuk Non-Member</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="simpan_item" id="btnSimpanItem" class="btn btn-primary">Simpan Item</button>
                    <button type="submit" name="update_item" id="btnUpdateItem" class="btn btn-success" style="display:none;">Update Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editItem(data) {
    resetFormItem();
    $('#item_id').val(data.id);
    $('#item_nama').val(data.nama_item);
    $('#item_kategori').val(data.kategori);
    $('#item_harga').val(data.harga);
    $('#item_stok').val(data.stok);
    $('#item_foto_lama').val(data.foto);
    $('#item_nm').prop('checked', data.is_non_member == 1);
    
    $('#btnSimpanItem').hide();
    $('#btnUpdateItem').show();
}

function resetFormItem() {
    $('#formItem')[0].reset();
    $('#item_id').val('');
    $('#btnSimpanItem').show();
    $('#btnUpdateItem').hide();
}

function konfirmasiHapusItem(id) {
    Swal.fire({
        title: 'Hapus Item?',
        text: "Data produk ini akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) window.location = 'index.php?page=master_item&hapus=' + id;
    });
}
</script>