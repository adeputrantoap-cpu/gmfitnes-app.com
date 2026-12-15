<?php
// =============================================================================
// HALAMAN RIWAYAT TRANSAKSI (VERSI PHP 7 COMPATIBLE & ANTI-COLLATION ERROR)
// =============================================================================

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_SESSION['role']) && $_SESSION['role'] == 'Member') {
    echo "<script>window.location.href = 'index.php?page=dashboard';</script>";
    exit; 
}

$tgl_awal  = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fas fa-history me-2"></i>Riwayat Transaksi</h3>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <input type="hidden" name="page" value="transaksi">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Dari Tanggal</label>
                    <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Sampai Tanggal</label>
                    <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-filter me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-4 py-3">ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Nama Pembeli</th>
                            <th>Produk (Item Pertama)</th>
                            <th>Total Bayar</th>
                            <th>Status</th>
                            <th>Referral</th>
                            <th>Kasir</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // ============================================================
                        // QUERY SUPER SAFE: COLLATE FIX + PHP 7 COMPATIBLE
                        // ============================================================
                        
                        $sql_union = "
                            SELECT 
                                t.id_transaksi COLLATE utf8mb4_general_ci as id_raw,
                                t.id_transaksi COLLATE utf8mb4_general_ci as id_display, 
                                t.tgl_bayar as tanggal, 
                                
                                COALESCE(
                                    m.nama COLLATE utf8mb4_general_ci, 
                                    nm.nama COLLATE utf8mb4_general_ci, 
                                    'Tamu Umum'
                                ) as nama_pembeli, 
                                
                                CASE 
                                    WHEN t.member_id IS NOT NULL AND t.member_id != '' THEN 'Member' 
                                    ELSE 'Non-Member' 
                                END COLLATE utf8mb4_general_ci as status_pembeli,
                                
                                (SELECT nama_produk COLLATE utf8mb4_general_ci FROM transaksi_detail WHERE id_transaksi = t.id_transaksi LIMIT 1) as produk_utama,
                                
                                t.total_bayar, 
                                'Selesai' COLLATE utf8mb4_general_ci as status,
                                u_ref.nama_lengkap COLLATE utf8mb4_general_ci as referral_nama,
                                t.role_input COLLATE utf8mb4_general_ci as role_input,
                                u_kasir.nama_lengkap COLLATE utf8mb4_general_ci as nama_kasir_admin,
                                '' COLLATE utf8mb4_general_ci as item_details_json 
                            FROM transaksi t
                            -- FORCE COLLATION SAAT JOIN
                            LEFT JOIN members m ON t.member_id COLLATE utf8mb4_general_ci = m.member_id COLLATE utf8mb4_general_ci
                            LEFT JOIN non_members nm ON t.non_member_id = nm.id
                            LEFT JOIN users u_ref ON t.referral_beli = u_ref.id
                            LEFT JOIN users u_kasir ON t.admin_id = u_kasir.id
                            WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                            
                            UNION ALL
                            
                            SELECT 
                                CAST(pt.id AS CHAR) COLLATE utf8mb4_general_ci as id_raw,
                                CONCAT('REQ-', LPAD(pt.id, 5, '0')) COLLATE utf8mb4_general_ci as id_display, 
                                pt.tgl_request as tanggal, 
                                
                                m.nama COLLATE utf8mb4_general_ci as nama_pembeli,
                                'Member' COLLATE utf8mb4_general_ci as status_pembeli,
                                NULL as produk_utama, 
                                
                                pt.total_bayar, 
                                pt.status COLLATE utf8mb4_general_ci as status,
                                u_ref.nama_lengkap COLLATE utf8mb4_general_ci as referral_nama,
                                'Member' COLLATE utf8mb4_general_ci as role_input,
                                NULL as nama_kasir_admin,
                                pt.item_details COLLATE utf8mb4_general_ci as item_details_json 
                            FROM pending_transaksi pt
                            -- FORCE COLLATION SAAT JOIN
                            LEFT JOIN members m ON pt.member_id COLLATE utf8mb4_general_ci = m.member_id COLLATE utf8mb4_general_ci
                            LEFT JOIN users u_ref ON pt.referral_id = u_ref.id
                            WHERE DATE(pt.tgl_request) BETWEEN '$tgl_awal' AND '$tgl_akhir' 
                            AND pt.status != 'Selesai'
                            
                            ORDER BY tanggal DESC
                        ";
                        
                        $sql = mysqli_query($conn, $sql_union);

                        if (!$sql) {
                            echo "<tr><td colspan='9' class='text-center py-5 text-danger fw-bold'>
                                    <i class='fas fa-exclamation-circle fa-2x mb-2'></i><br>
                                    Error Database: " . mysqli_error($conn) . "
                                  </td></tr>";
                        } 
                        else if(mysqli_num_rows($sql) > 0) {
                            while($r = mysqli_fetch_assoc($sql)) {
                                
                                // Logic Nama Produk (Safe PHP)
                                $nama_produk_tampil = $r['produk_utama'];
                                if (empty($nama_produk_tampil) && !empty($r['item_details_json'])) {
                                    $json_items = json_decode($r['item_details_json'], true);
                                    if (json_last_error() === JSON_ERROR_NONE && !empty($json_items)) {
                                        $nama_produk_tampil = $json_items[0]['nama'] ?? 'Item';
                                        if (count($json_items) > 1) {
                                            $nama_produk_tampil .= " <span class='text-muted small'>(+" . (count($json_items)-1) . ")</span>";
                                        }
                                    } else {
                                        $nama_produk_tampil = "Paket Custom";
                                    }
                                }
                                if (empty($nama_produk_tampil)) $nama_produk_tampil = "Item Transaksi";

                                // Logic Kasir
                                $nama_karyawan = $r['nama_kasir_admin'] ?? '-';
                                $kasir_display = "";
                                if ($r['role_input'] == 'Member') {
                                    $kasir_display = "<div class='small lh-1'><span class='badge bg-info-subtle text-info border-info-subtle mb-1' style='font-size:9px'>Self Service</span><div class='fw-bold text-dark'>$nama_karyawan</div></div>";
                                } else {
                                    $kasir_display = "<div class='small lh-1'><span class='badge bg-secondary-subtle text-secondary border-secondary-subtle mb-1' style='font-size:9px'>Admin</span><div class='fw-bold text-dark'>$nama_karyawan</div></div>";
                                }

                                // Referral
                                $referral_display = $r['referral_nama'] ? '<span class="badge bg-info-subtle text-info border border-info-subtle"><i class="fas fa-user-tag me-1"></i>'.$r['referral_nama'].'</span>' : '-';

                                // Status Badge (GANTI MATCH DENGAN SWITCH CASE BIASA)
                                $status_cls = '';
                                $icon_status = '';
                                
                                switch ($r['status']) {
                                    case 'Selesai':
                                        $status_cls = 'bg-success-subtle text-success border-success-subtle';
                                        $icon_status = 'fa-check-circle';
                                        break;
                                    case 'Pending':
                                        $status_cls = 'bg-warning-subtle text-warning border-warning-subtle';
                                        $icon_status = 'fa-clock';
                                        break;
                                    case 'Ditolak':
                                        $status_cls = 'bg-danger-subtle text-danger border-danger-subtle';
                                        $icon_status = 'fa-times-circle';
                                        break;
                                    default:
                                        $status_cls = 'bg-secondary';
                                        $icon_status = 'fa-question-circle';
                                        break;
                                }
                        ?>
                        <tr>
                            <td class="px-4 fw-bold small text-primary font-monospace"><?= $r['id_display'] ?></td>
                            <td class="small">
                                <div><?= date('d/m/Y', strtotime($r['tanggal'])) ?></div>
                                <div class="text-muted" style="font-size:10px"><?= date('H:i', strtotime($r['tanggal'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold small"><?= htmlspecialchars($r['nama_pembeli']) ?></div>
                                <span class="badge bg-light text-secondary border" style="font-size: 9px;"><?= $r['status_pembeli'] ?></span>
                            </td>
                            <td class="small text-muted">
                                <i class="fas fa-box-open me-1"></i> <?= htmlspecialchars($nama_produk_tampil) ?>
                            </td>
                            <td class="fw-bold text-primary small">Rp <?= number_format($r['total_bayar'],0,',','.') ?></td>
                            <td><span class="badge border <?= $status_cls ?>"><i class="fas <?= $icon_status ?> me-1"></i><?= $r['status'] ?></span></td>
                            <td class="small"><?= $referral_display ?></td>
                            <td class="small fw-bold text-dark"><?= $kasir_display ?></td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" title="Detail" onclick="lihatDetail('<?= $r['id_raw'] ?>', '<?= $r['status'] ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <?php if($r['status'] == 'Selesai'): ?>
                                        <button class="btn btn-sm btn-outline-dark" title="Cetak Struk" onclick="previewStruk('<?= $r['id_display'] ?>')">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    <?php endif; ?>

                                    <button class="btn btn-sm btn-outline-danger" title="Hapus" onclick="hapusTransaksi('<?= $r['id_raw'] ?>', '<?= addslashes($r['nama_pembeli']) ?>')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='9' class='text-center py-5 text-muted'>Tidak ada data transaksi pada periode ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailTrx" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg"> 
        <div class="modal-content border-0 shadow-lg">
            <div id="areaDetailContent"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalStrukPreview" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm"> 
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold"><i class="fas fa-receipt me-2"></i>Preview Struk</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-secondary bg-opacity-10 text-center">
                <iframe id="frameStruk" name="frameStruk" src="" style="width: 100%; height: 450px; border: none; background: #fff;"></iframe>
            </div>
            <div class="modal-footer p-2 bg-white justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm btn-primary fw-bold px-4" onclick="cetakStrukReal()">
                    <i class="fas fa-print me-2"></i>Cetak Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function lihatDetail(id, status, autoPrint = false) {
        const modalEl = document.getElementById('modalDetailTrx');
        const contentEl = document.getElementById('areaDetailContent');
        const modal = new bootstrap.Modal(modalEl);
        
        contentEl.innerHTML = `<div class="modal-body text-center py-5"><div class="spinner-border text-primary"></div><div class="mt-2 text-muted">Memuat data...</div></div>`;
        modal.show();

        fetch(`ajax/transaksi_detail.php?id=${id}&status=${status}`)
            .then(response => {
                if (!response.ok) { throw new Error(response.status + " " + response.statusText); }
                return response.text();
            })
            .then(html => {
                contentEl.innerHTML = html;
            })
            .catch(error => {
                contentEl.innerHTML = `<div class="modal-body text-center text-danger py-4"><b>Gagal Memuat Data</b><br><small>${error}</small></div>`;
            });
    }

    function previewStruk(id_display) {
        const modalEl = document.getElementById('modalStrukPreview');
        const frameEl = document.getElementById('frameStruk');
        const modal = new bootstrap.Modal(modalEl);
        frameEl.src = `cetak_struk.php?id=${id_display}&t=${new Date().getTime()}`;
        modal.show();
    }

    function cetakStrukReal() {
        const frame = document.getElementById('frameStruk');
        if (frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        } else {
            alert("Gagal memuat struk.");
        }
    }

    function hapusTransaksi(id, nama) {
        Swal.fire({
            title: 'Hapus Transaksi?',
            html: `Anda yakin menghapus transaksi <b>#${id}</b> atas nama <b>${nama}</b>?<br>Data terkait (sesi/stok) akan terdampak.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'proses_hapus_transaksi.php?id=' + id;
            }
        });
    }
</script>