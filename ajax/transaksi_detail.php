<?php
// =============================================================================
// AJAX DETAIL: PERBAIKAN SUPPORT NON-MEMBER & TRANSAKSI DETAIL
// =============================================================================

if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "../config/koneksi.php";

if (!isset($_GET['id'])) exit;

$id = mysqli_real_escape_string($conn, $_GET['id']);
$status_req = $_GET['status'] ?? 'Pending'; // Pending / Selesai / Ditolak

// 1. Tentukan Tabel Berdasarkan Status
if ($status_req == 'Pending' || $status_req == 'Ditolak') {
    // --- SKENARIO 1: DATA DARI PENDING TRANSAKSI (MEMBER APP) ---
    $q = mysqli_query($conn, "SELECT pt.*, m.nama as nama_member, m.no_hp 
                              FROM pending_transaksi pt 
                              LEFT JOIN members m ON pt.member_id = m.member_id 
                              WHERE pt.id = '$id'");
    $data = mysqli_fetch_assoc($q);
    
    // Fallback harga & tanggal
    $harga_dasar = $data['total_harga_items'] ?? $data['harga_paket'];
    $tgl_transaksi = $data['tgl_request'];
    
    // FORMAT ID DISPLAY
    $id_display = "REQ-" . str_pad($data['id'], 5, '0', STR_PAD_LEFT);

    // Parse Items (Pending biasanya masih pakai JSON)
    $items = [];
    if (!empty($data['item_details'])) {
        $items = json_decode($data['item_details'], true);
    } else {
        $items[] = [
            'nama' => $data['paket_id'], 
            'qty' => 1,
            'price' => $harga_dasar,
            'type' => 'Paket'
        ];
    }

} else {
    // --- SKENARIO 2: DATA DARI RIWAYAT TRANSAKSI (MEMBER & NON-MEMBER) ---
    
    // Query Utama: Gunakan LEFT JOIN ke members DAN non_members
    // Gunakan COALESCE untuk memilih nama yang tidak NULL
    $q = mysqli_query($conn, "SELECT t.*, 
                                COALESCE(m.nama, nm.nama, 'Tamu Umum') as nama_member, 
                                COALESCE(m.no_hp, nm.no_hp, '-') as no_hp,
                                t.role_input
                              FROM transaksi t 
                              LEFT JOIN members m ON t.member_id = m.member_id 
                              LEFT JOIN non_members nm ON t.non_member_id = nm.id
                              WHERE t.id_transaksi = '$id'"); 
    
    $data = mysqli_fetch_assoc($q);
    
    // Cek jika data kosong (Safety check)
    if (!$data) {
        echo "<div class='p-4 text-center text-muted'>Data transaksi tidak ditemukan di database.</div>";
        exit;
    }

    $harga_dasar = $data['harga_paket']; 
    $tgl_transaksi = $data['tgl_bayar'];
    $id_display = $data['id_transaksi']; 

    // --- AMBIL DETAIL BARANG/PAKET + NAMA TRAINER ---
    // [UPDATE] Tambahkan LEFT JOIN ke users untuk ambil nama Trainer
    $items = [];
    $sql_detail = "SELECT td.nama_produk, td.qty, td.harga_paket, td.jenis, td.subtotal,
                          u_pt.nama_lengkap as nama_pt,
                          u_kls.nama_lengkap as nama_kls
                   FROM transaksi_detail td
                   LEFT JOIN users u_pt ON td.trainer_pt_id = u_pt.id
                   LEFT JOIN users u_kls ON td.trainer_kelas_id = u_kls.id
                   WHERE td.id_transaksi = '$id'";
                   
    $q_detail = mysqli_query($conn, $sql_detail);
    
    if (mysqli_num_rows($q_detail) > 0) {
        // Jika ada di tabel detail, pakai ini
        while ($d = mysqli_fetch_assoc($q_detail)) {
            $items[] = [
                'nama'     => $d['nama_produk'],
                'qty'      => $d['qty'],
                'price'    => $d['harga_paket'],
                'subtotal' => $d['subtotal'], 
                'type'     => $d['jenis'],
                'nama_pt'  => $d['nama_pt'],   // Tambahan
                'nama_kls' => $d['nama_kls']   // Tambahan
            ];
        }
    } else {
        // Jika tidak ada, cek kolom JSON (Sistem Lama/Legacy)
        if (!empty($data['item_details'])) {
            $items = json_decode($data['item_details'], true);
        } else {
            // Fallback terakhir: Ambil dari nama paket di header
            $items[] = [
                'nama'  => $data['paket_id'], 
                'qty'   => 1,
                'price' => $data['total_bayar'], 
                'type'  => 'Paket'
            ];
        }
    }
}
?>

<div class="modal-header bg-light py-2">
    <h6 class="modal-title fw-bold">
        <i class="fas fa-file-invoice me-2 text-primary"></i>Rincian Pesanan
    </h6>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body p-0">
    
    <div class="p-3 bg-white border-bottom">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">No. Transaksi</small>
                <span class="fw-bold text-dark font-monospace"><?= $id_display ?></span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Tanggal</small>
                <span class="fw-bold text-dark"><?= date('d/m/Y H:i', strtotime($tgl_transaksi)) ?></span>
            </div>
        </div>
        <div class="mt-3 p-2 bg-light rounded border">
            <div class="d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <span class="fw-bold text-dark d-block"><?= htmlspecialchars($data['nama_member']) ?></span> 
                    <small class="text-muted"><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($data['no_hp']) ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-sm mb-0" style="font-size: 0.9rem;">
            <thead class="bg-light">
                <tr>
                    <th class="ps-3 py-2">Item / Paket</th>
                    <th class="text-center py-2">Qty</th>
                    <th class="text-end pe-3 py-2">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grand_subtotal = 0;
                foreach($items as $item): 
                    // Pastikan harga dan qty angka
                    $prc = isset($item['price']) ? (float)$item['price'] : 0;
                    $qty = isset($item['qty']) ? (int)$item['qty'] : 1;
                    
                    // Gunakan subtotal dari DB jika ada, jika tidak hitung manual
                    if (isset($item['subtotal'])) {
                        $sub = (float)$item['subtotal'];
                    } else {
                        $sub = $prc * $qty;
                    }
                    $grand_subtotal += $sub;
                    
                    $badge = ($item['type'] ?? 'Paket') == 'Paket' ? 'bg-danger' : 'bg-success';
                ?>
                <tr>
                    <td class="ps-3 align-middle py-2">
                        <span class="badge <?= $badge ?> me-1" style="font-size: 0.6rem;"><?= $item['type'] ?? 'Paket' ?></span>
                        <span class="fw-bold text-dark"><?= htmlspecialchars($item['nama']) ?></span>
                        
                        <?php if(!empty($item['nama_pt']) || !empty($item['nama_kls'])): ?>
                            <div class="mt-1" style="font-size: 0.75rem; line-height: 1.2;">
                                <?php if(!empty($item['nama_pt'])): ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle badge-sm me-1">
                                        <i class="fas fa-dumbbell me-1"></i>PT: <?= htmlspecialchars($item['nama_pt']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if(!empty($item['nama_kls'])): ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle badge-sm">
                                        <i class="fas fa-users me-1"></i>Kls: <?= htmlspecialchars($item['nama_kls']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="text-muted small mt-1">@ Rp <?= number_format($prc, 0, ',', '.') ?></div>
                    </td>
                    <td class="text-center align-middle"><?= $qty ?></td>
                    <td class="text-end pe-3 align-middle fw-bold">
                        Rp <?= number_format($sub, 0, ',', '.') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="p-3 bg-white border-top">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted small">Subtotal Item</span>
            <span class="fw-bold small">Rp <?= number_format($grand_subtotal, 0, ',', '.') ?></span>
        </div>

        <?php if(isset($data['biaya_admin']) && $data['biaya_admin'] > 0): ?>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted small">Biaya Admin</span>
            <span class="fw-bold small text-dark">+ Rp <?= number_format($data['biaya_admin'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>

        <?php if(!empty($data['biaya_tambahan']) && $data['biaya_tambahan'] > 0): ?>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted small">Biaya Tambahan</span>
            <span class="fw-bold small text-dark">+ Rp <?= number_format($data['biaya_tambahan'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>

        <?php if(!empty($data['diskon']) && $data['diskon'] > 0): ?>
        <div class="d-flex justify-content-between mb-2">
            <span class="text-muted small">Diskon</span>
            <span class="fw-bold small text-danger">- Rp <?= number_format($data['diskon'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>

        <hr class="my-2">

        <div class="d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">TOTAL BAYAR</span>
            <span class="fw-bold text-primary fs-5">Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></span>
        </div>

        <div class="mt-3 d-flex justify-content-between align-items-center bg-light p-2 rounded">
            <div>
                <small class="text-muted d-block" style="font-size:0.7rem;">Metode Bayar</small>
                <span class="fw-bold text-dark small"><?= strtoupper($data['metode_pembayaran']) ?></span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block" style="font-size:0.7rem;">Uang Masuk</small>
                <span class="fw-bold text-success small">Rp <?= number_format($data['uang_bayar'] ?? 0, 0, ',', '.') ?></span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block" style="font-size:0.7rem;">Kembalian</small>
                <span class="fw-bold text-secondary small">Rp <?= number_format($data['kembalian'] ?? 0, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>
    
    <?php if(!empty($data['bukti_bayar'])): ?>
    <div class="p-3 bg-light border-top">
        <small class="fw-bold text-muted d-block mb-2">Bukti Pembayaran</small>
        <img src="uploads/bukti_bayar/<?= $data['bukti_bayar'] ?>" class="img-fluid rounded border shadow-sm" style="max-height: 200px; width: 100%; object-fit: contain;">
    </div>
    <?php endif; ?>

</div>

<?php if ($status_req == 'Selesai' || isset($data['id_transaksi'])): ?>
<div class="modal-footer bg-white p-2">
    <a href="cetak_struk.php?id=<?= $id_display ?>" target="_blank" class="btn btn-dark btn-sm w-100">
        <i class="fas fa-print me-2"></i>Cetak Struk Resmi
    </a>
</div>
<?php else: ?>
<div class="modal-footer bg-white p-2">
    <button type="button" class="btn btn-secondary btn-sm w-100" data-bs-dismiss="modal">Tutup</button>
</div>
<?php endif; ?>