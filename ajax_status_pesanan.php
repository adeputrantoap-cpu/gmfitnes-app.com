<?php
// =============================================================================
// AJAX HANDLER: STATUS PESANAN (AUTO REFRESH)
// =============================================================================

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Koneksi Database
if (file_exists(__DIR__ . "/config/koneksi.php")) {
    include __DIR__ . "/config/koneksi.php";
} elseif (file_exists("../config/koneksi.php")) {
    include "../config/koneksi.php";
} else {
    include "config/koneksi.php"; // Fallback
}

// Ambil data setting untuk dikirim ke JS
$q_set = mysqli_query($conn, "SELECT nama_bank, no_rekening, an_rekening, foto_qris FROM setting_apps WHERE id = 1");
$d_set = mysqli_fetch_assoc($q_set);

// Gabungkan jadi satu string agar mudah dikirim ke JS (dipisahkan dengan karakter unik)
$data_bank_json = base64_encode(json_encode([
    'bank' => $d_set['nama_bank'] ?? 'Bank BCA',
    'no'   => $d_set['no_rekening'] ?? '-',
    'an'   => $d_set['an_rekening'] ?? '-',
    'qris' => $d_set['foto_qris'] ?? ''
]));

// 2. Proteksi & Init Data
if (!isset($_SESSION['role'])) { exit; }

$role_login   = $_SESSION['role'];
$my_member_id = $_SESSION['member_id'] ?? '';

// 3. Mapping Trainer (Untuk Tooltip/Info Tambahan)
$trainer_map = [];
$q_tr = mysqli_query($conn, "SELECT id, nama_lengkap FROM users");
while($tr = mysqli_fetch_assoc($q_tr)) {
    $trainer_map[$tr['id']] = $tr['nama_lengkap'];
}

// Helper Function: Trainer Name
function getTrainerNamesAjax($ids_str, $map) {
    if(empty($ids_str)) return '';
    $ids = array_unique(array_filter(explode(',', str_replace(' ', '', $ids_str))));
    $names = [];
    foreach($ids as $tid) { if(isset($map[$tid])) $names[] = $map[$tid]; }
    return implode(', ', $names);
}

// 4. Query Data Pending
$where_clause = "WHERE pt.status = 'Pending'";
if ($role_login == 'Member') {
    $where_clause .= " AND pt.member_id = '$my_member_id'";
}

// Kita tidak perlu JOIN ke master_paket lagi karena nama item ada di JSON item_details
$query = "SELECT pt.*, m.nama as nama_member 
          FROM pending_transaksi pt
          JOIN members m ON pt.member_id = m.member_id
          $where_clause
          ORDER BY pt.tgl_request DESC";

$sql = mysqli_query($conn, $query);

// 5. Render Baris Tabel
if(mysqli_num_rows($sql) > 0) {
    while($r = mysqli_fetch_assoc($sql)) {

        // Format ID
        $id_formatted = "<span class='font-monospace text-muted'>REQ-" . str_pad($r['id'], 5, '0', STR_PAD_LEFT) . "</span>";
        
        // --- LOGIC 1: ITEM DISPLAY (Parse JSON) ---
        $items = json_decode($r['item_details'] ?? '[]', true);
        $display_paket = '-';
        if (!empty($items)) {
            $first_item = $items[0];
            $count_lain = count($items) - 1;
            $nama_awal = $first_item['nama'] ?? 'Item';
            
            $display_paket = "<span class='fw-bold text-dark'>$nama_awal</span>";
            if ($count_lain > 0) {
                $display_paket .= " <span class='text-muted small'>(+$count_lain lainnya)</span>";
            }
        } else {
            // Fallback data lama (jika JSON kosong)
            $display_paket = "<span class='text-muted'>".$r['paket_id']."</span>";
        }

        // Trainer Info (Optional)
        $pt_names = getTrainerNamesAjax($r['trainer_pt_id'] ?? '', $trainer_map);
        $kls_names = getTrainerNamesAjax($r['trainer_kelas_id'] ?? '', $trainer_map);
        $trainer_html = "";
        if($pt_names) $trainer_html .= "<div class='text-info text-xs mt-1'><i class='fas fa-dumbbell me-1'></i>PT: $pt_names</div>";
        if($kls_names) $trainer_html .= "<div class='text-warning text-xs mt-1'><i class='fas fa-users me-1'></i>KLS: $kls_names</div>";

        // Tombol Lihat Detail (Akses ke Modal Ajax Detail)
        $btn_detail = "<button class='btn btn-link p-0 text-decoration-none small' style='font-size:11px;' onclick='lihatDetailPending({$r['id']})'>Lihat Rincian</button>";

        // --- LOGIC 2: BUKTI BAYAR ---
        $bukti_html = "";
        // Kita kirim data_bank_json ke fungsi uploadBukti
        $params = "{$r['id']}, '{$r['metode_pembayaran']}', '$data_bank_json'";

        if (!empty($r['bukti_bayar'])) {
            $img_url = "uploads/bukti_bayar/" . $r['bukti_bayar'];
            $bukti_html = "
                <div class='position-relative d-inline-block'>
                    <img src='$img_url' class='rounded border shadow-sm' style='width: 40px; height: 40px; object-fit: cover; cursor: pointer;' onclick='zoomBukti(\"$img_url\")'>
                    " . ($role_login == 'Member' ? "<button onclick='uploadBukti($params)' class='btn btn-xs btn-light position-absolute top-0 start-100 translate-middle badge rounded-pill border' title='Ganti'><i class='fas fa-pen text-dark' style='font-size:8px'></i></button>" : "") . "
                </div>";
        } else {
            if ($role_login == 'Member') {
                $bukti_html = "<button onclick='uploadBukti($params)' class='btn btn-sm btn-outline-primary py-0 px-2' style='font-size:10px'><i class='fas fa-upload me-1'></i>Upload</button>";
            } else {
                $bukti_html = "<span class='badge bg-light text-secondary border'>Belum Ada</span>";
            }
        }

        // --- LOGIC 3: TOMBOL AKSI ---
        $aksi_html = "";
        if ($role_login != 'Member') {
            // ADMIN: Validasi & Tolak
            // Parameter: id, nama_member, harga_paket (gross), biaya_admin, diskon
            // Kita kirim 'total_harga_items' sebagai harga dasar paket
            $harga_dasar = $r['total_harga_items'] > 0 ? $r['total_harga_items'] : $r['harga_paket'];
            
            // Di dalam file ajax_status_pesanan.php, cari bagian tombol aksi:
            $aksi_html = "
                <button onclick='bukaModalValidasi(
                    {$r['id']}, 
                    \"".addslashes($r['nama_member'])."\", 
                    {$r['total_harga_items']}, 
                    {$r['biaya_admin']}, 
                    {$r['biaya_tambahan']}, 
                    \"{$r['diskon_tipe']}\", 
                    {$r['diskon_value']}, 
                    {$r['diskon']}
                )' class='btn btn-sm btn-success fw-bold me-1 shadow-sm'>
                    <i class='fas fa-check'></i>
                </button>
                <button onclick='konfirmasiTolak({$r['id']})' class='btn btn-sm btn-outline-danger shadow-sm'>
                    <i class='fas fa-times'></i>
                </button>";
        } else {
            // MEMBER: Status Text
            $aksi_html = "<span class='text-muted small fst-italic'><i class='fas fa-spinner fa-spin me-1'></i>Diproses</span>";
        }
?>
    <tr id="row-<?= $r['id'] ?>" class="align-middle">
        <td class="px-4">
            <?= $id_formatted ?>
        </td>
        <td class="px-4">
            <div class="fw-bold small"><?= date('d/m/Y', strtotime($r['tgl_request'])) ?></div>
            <div class="text-muted text-xs"><?= date('H:i', strtotime($r['tgl_request'])) ?></div>
        </td>
        <td>
            <div class="fw-bold small text-dark"><?= $r['nama_member'] ?></div>
        </td>
        <td>
            <?= $display_paket ?>
            <?= $trainer_html ?>
            <div class="mt-1"><?= $btn_detail ?></div>
        </td>
        <td>
            <div class="fw-bold text-primary small">Rp <?= number_format($r['total_bayar'], 0, ',', '.') ?></div>
            <?php if($r['diskon'] > 0): ?>
                <div class="text-danger text-xs">Disc: -Rp <?= number_format($r['diskon'],0) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <span class="badge bg-light text-secondary border small"><?= $r['metode_pembayaran'] ?></span>
        </td>
        <td class="text-center">
            <?= $bukti_html ?>
        </td>
        <td>
            <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Menunggu</span>
        </td>
        <td class="text-center">
            <?= $aksi_html ?>
        </td>
    </tr>
<?php 
    }
} else {
    echo "<tr><td colspan='8' class='text-center py-5 text-muted'>Tidak ada pesanan pending saat ini.</td></tr>";
}
?>