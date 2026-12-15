<?php
session_start();
include "config/koneksi.php";

if (!isset($_GET['id'])) { die("Error: ID Transaksi tidak ditemukan."); }
$id_trx = mysqli_real_escape_string($conn, $_GET['id']);

// 1. Ambil Data Header Transaksi
$sql_header = "SELECT t.*, m.nama as nama_member, u.nama_lengkap as nama_admin 
               FROM transaksi t 
               LEFT JOIN members m ON t.member_id = m.member_id 
               LEFT JOIN users u ON t.admin_id = u.id
               WHERE t.id_transaksi = '$id_trx'";

$q_header = mysqli_query($conn, $sql_header);
$d_header = mysqli_fetch_assoc($q_header);

if (!$d_header) { die("Data transaksi #$id_trx tidak ditemukan."); }

// 2. Ambil Detail (Layanan & Item Fisik)
$sql_detail = "SELECT * FROM transaksi_detail WHERE id_transaksi = '$id_trx' ORDER BY jenis ASC";
$q_detail = mysqli_query($conn, $sql_detail);

$items_layanan = [];
$items_fisik = [];
$total_produk_gross = 0; 

while($row = mysqli_fetch_assoc($q_detail)) {
    $total_produk_gross += $row['subtotal'];
    if($row['jenis'] == 'Paket') {
        $items_layanan[] = $row;
    } else {
        $items_fisik[] = $row;
    }
}

// 3. Helper Trainer
function getTrainerNames($conn, $ids_str) {
    if(empty($ids_str)) return '';
    $ids_array = explode(',', $ids_str);
    $clean_ids = array_filter(array_map('intval', $ids_array));
    if(empty($clean_ids)) return '';
    
    $ids_list = implode(',', $clean_ids);
    $q = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id IN ($ids_list)");
    $names = [];
    while($r = mysqli_fetch_assoc($q)) {
        $parts = explode(' ', trim($r['nama_lengkap']));
        $names[] = $parts[0]; 
    }
    return implode(', ', $names);
}

// 4. Setting Aplikasi
$qSet = mysqli_query($conn, "SELECT * FROM setting_apps WHERE id = 1");
$sApp = mysqli_fetch_assoc($qSet);
$gymName = $sApp['nama_gym'] ?? 'GM FITNESS';
$gymAddr = $sApp['alamat_gym'] ?? 'Wonogiri, Jawa Tengah';
$gymFoot = $sApp['footer_struk'] ?? "Terima Kasih\nSehat Selalu";

// PERBAIKAN: Menggunakan kolom logo_struk sesuai permintaan
$logoPath = '';
if (!empty($sApp['logo_struk']) && file_exists('assets/img/' . $sApp['logo_struk'])) {
    $logoPath = 'assets/img/' . $sApp['logo_struk'];
}

$tgl = date('d/m/y H:i', strtotime($d_header['tgl_bayar']));
$kasir = ($d_header['role_input'] == 'Member') ? 'Self Service' : ($d_header['nama_admin'] ?? 'Admin');

$subtotal_setelah_diskon = $total_produk_gross - $d_header['diskon'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk #<?= $id_trx ?></title>
    <style>
        body { margin: 0; padding: 0; font-family: 'Courier New', monospace; font-size: 10px; width: 58mm; color: #000; }
        .wrapper { padding: 2mm 2mm 5mm 2mm; width: 100%; box-sizing: border-box; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .line { border-bottom: 1px dashed #000; margin: 4px 0; width: 100%; display: block; }
        .row { display: flex; justify-content: space-between; width: 100%; margin-bottom: 2px; }
        .col-item { width: 65%; line-height: 1.1; }
        .col-price { width: 35%; text-align: right; }
        .logo { width: 45px; height: auto; filter: grayscale(100%); margin-bottom: 5px; }
        .small-text { font-size: 8px; color: #333; }
        
        .btn-print { display: block; width: 100%; padding: 10px; background: #333; color: #fff; text-align: center; border: none; font-weight: bold; margin-bottom: 10px; text-decoration: none; font-family: sans-serif; }
        @media print { .btn-print { display: none; } }
    </style>
</head>
<body onload="window.print()">

    <a href="#" class="btn-print" onclick="window.print()">CETAK STRUK</a>

    <div class="wrapper">
        <div class="text-center">
            <?php if($logoPath): ?>
                <img src="<?= $logoPath ?>" class="logo">
            <?php endif; ?>
            <div class="bold" style="font-size: 11px;"><?= strtoupper($gymName) ?></div>
            <div class="small-text"><?= nl2br($gymAddr) ?></div>
        </div>

        <div class="line"></div>

        <div class="small-text">
            No   : #<?= $id_trx ?><br>
            Tgl  : <?= $tgl ?><br>
            Ksr  : <?= substr($kasir, 0, 15) ?><br>
            Mem  : <?= substr($d_header['nama_member'] ?? 'Umum', 0, 18) ?>
        </div>

        <div class="line"></div>

        <?php foreach($items_layanan as $it): 
            $pt = getTrainerNames($conn, $it['trainer_pt_id']);
            $kls = getTrainerNames($conn, $it['trainer_kelas_id']);
        ?>
            <div class="row">
                <div class="col-item">
                    <?= $it['nama_produk'] ?>
                    <?php if($pt || $kls): ?>
                        <div class="small-text" style="font-style: italic;">
                            (<?= $pt ? "PT:$pt" : "" ?> <?= $kls ? "Ins:$kls" : "" ?>)
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-price"><?= number_format($it['subtotal'], 0, ',', '.') ?></div>
            </div>
        <?php endforeach; ?>

        <?php foreach($items_fisik as $if): ?>
            <div class="row">
                <div class="col-item">
                    <?= $if['nama_produk'] ?><br>
                    <span class="small-text"><?= $if['qty'] ?> x <?= number_format($if['harga_paket'], 0, ',', '.') ?></span>
                </div>
                <div class="col-price"><?= number_format($if['subtotal'], 0, ',', '.') ?></div>
            </div>
        <?php endforeach; ?>

        <div class="line"></div>

        <div class="row">
            <div class="col-item">Subtotal Produk</div>
            <div class="col-price"><?= number_format($total_produk_gross, 0, ',', '.') ?></div>
        </div>

        <?php if($d_header['diskon'] > 0): ?>
        <div class="row">
            <div class="col-item">Diskon</div>
            <div class="col-price">-<?= number_format($d_header['diskon'], 0, ',', '.') ?></div>
        </div>
        <div class="row bold">
            <div class="col-item">Total Nett</div>
            <div class="col-price"><?= number_format($subtotal_setelah_diskon, 0, ',', '.') ?></div>
        </div>
        <?php endif; ?>

        <?php if($d_header['biaya_admin'] > 0): ?>
        <div class="row">
            <div class="col-item">Biaya Admin</div>
            <div class="col-price"><?= number_format($d_header['biaya_admin'], 0, ',', '.') ?></div>
        </div>
        <?php endif; ?>

        <?php if($d_header['biaya_tambahan'] > 0): ?>
        <div class="row">
            <div class="col-item">Biaya Tambah</div>
            <div class="col-price"><?= number_format($d_header['biaya_tambahan'], 0, ',', '.') ?></div>
        </div>
        <?php endif; ?>

        <div class="row bold" style="font-size: 11px; margin-top: 3px;">
            <div class="col-item">TOTAL AKHIR</div>
            <div class="col-price">Rp <?= number_format($d_header['total_bayar'], 0, ',', '.') ?></div>
        </div>

        <div class="line"></div>

        <div class="row">
            <div class="col-item">Metode</div>
            <div class="col-price"><?= $d_header['metode_pembayaran'] ?></div>
        </div>
        <div class="row">
            <div class="col-item">Bayar</div>
            <div class="col-price"><?= number_format($d_header['uang_bayar'], 0, ',', '.') ?></div>
        </div>
        <div class="row">
            <div class="col-item">Kembali</div>
            <div class="col-price fw-bold"><?= number_format($d_header['kembalian'], 0, ',', '.') ?></div>
        </div>

        <div class="line"></div>

        <div class="text-center small-text" style="margin-top: 8px;">
            <?= nl2br($gymFoot) ?>
        </div>
    </div>
</body>
</html>