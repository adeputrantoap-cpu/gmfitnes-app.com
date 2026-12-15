<?php
// =============================================================================
// HALAMAN TRANSAKSI PENDING & RIWAYAT
// =============================================================================

$role_login = $_SESSION['role'];
$my_member_id = $_SESSION['member_id'] ?? '';

// Mapping Trainer
$trainer_map = [];
$q_tr = mysqli_query($conn, "SELECT id, nama_lengkap FROM users");
while($tr = mysqli_fetch_assoc($q_tr)) {
    $trainer_map[$tr['id']] = $tr['nama_lengkap'];
}

function getTrainerNames($ids_str, $map) {
    if(empty($ids_str)) return '';
    $ids = array_unique(array_filter(explode(',', str_replace(' ', '', $ids_str))));
    $names = [];
    foreach($ids as $tid) { if(isset($map[$tid])) $names[] = $map[$tid]; }
    return implode(', ', $names);
}

// Tab Aktif
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';

// Ambil Data Bank & QRIS dari database sesuai referensi Anda
$q_setting = mysqli_query($conn, "SELECT foto_qris, nama_bank, no_rekening, an_rekening FROM setting_apps WHERE id = 1");
$d_setting = mysqli_fetch_assoc($q_setting);

$nama_bank   = $d_setting['nama_bank'] ?? 'Bank BCA';
$no_rekening = $d_setting['no_rekening'] ?? '-';
$an_rekening = $d_setting['an_rekening'] ?? '-';
$qris_file   = $d_setting['foto_qris'] ?? '';

// Tentukan path foto QRIS
$path_qris = (!empty($qris_file) && file_exists("assets/img/$qris_file")) 
             ? "assets/img/$qris_file?v=".time() 
             : "";
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fas fa-hourglass-half me-2"></i>Status Pesanan</h3>
        <?php if($role_login == 'Member' && $active_tab == 'pending'): ?>
            <span class="badge bg-info text-white shadow-sm"><i class="fas fa-sync fa-spin me-1"></i> Live Update</span>
        <?php endif; ?>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm">
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'pending' ? 'active' : '' ?>" href="index.php?page=transaksi_pending&tab=pending">
                <i class="fas fa-clock me-2"></i>Pending Approval
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'riwayat' ? 'active' : '' ?>" href="index.php?page=transaksi_pending&tab=riwayat">
                <i class="fas fa-history me-2"></i>Riwayat Pesanan
            </a>
        </li>
    </ul>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-4 py-3">No. Ref</th> <th>Tanggal Request</th>
                            <th>Member</th>
                            <th>Pesanan (Paket Utama)</th>
                            <th>Total</th>
                            <th>Metode</th>
                            <th>Bukti Bayar</th> <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    
                    <tbody id="<?= $active_tab == 'pending' ? 'live_data' : '' ?>">
                        <?php 
                        // Filter Query
                        $where_member = ($role_login == 'Member') ? "AND pt.member_id = '$my_member_id'" : "";
                        $status_filter = ($active_tab == 'pending') ? "WHERE pt.status = 'Pending'" : "WHERE pt.status IN ('Selesai', 'Ditolak')";
                        
                        // Query Data
                        $sql = "SELECT pt.*, m.nama as nama_member 
                                FROM pending_transaksi pt
                                JOIN members m ON pt.member_id = m.member_id
                                $status_filter $where_member
                                ORDER BY pt.tgl_request DESC";

                        $q = mysqli_query($conn, $sql);

                        if (mysqli_num_rows($q) > 0) {
                            while ($r = mysqli_fetch_assoc($q)) {
                                // LOGIC ID DISPLAY
                                $id_display = "";
                                if ($r['status'] == 'Selesai') {
                                    $id_display = "<span class='font-monospace text-primary'>REQ-" . str_pad($r['id'], 5, '0', STR_PAD_LEFT) . "</span>";
                                } else {
                                    $id_display = "<span class='font-monospace text-muted'>REQ-" . str_pad($r['id'], 5, '0', STR_PAD_LEFT) . "</span>";
                                }
                                
                                // 1. Badge Status (GANTI MATCH DENGAN SWITCH CASE)
                                $status_badge = '';
                                switch ($r['status']) {
                                    case 'Pending':
                                        $status_badge = '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Menunggu</span>';
                                        break;
                                    case 'Selesai':
                                        $status_badge = '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Selesai</span>';
                                        break;
                                    case 'Ditolak':
                                        $status_badge = '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i>Ditolak</span>';
                                        break;
                                    default:
                                        $status_badge = '<span class="badge bg-secondary">Unknown</span>';
                                        break;
                                }

                                // 2. Trainer Info
                                $pt_names = getTrainerNames($r['trainer_pt_id'] ?? '', $trainer_map);
                                $kls_names = getTrainerNames($r['trainer_kelas_id'] ?? '', $trainer_map);
                                $trainer_html = "";
                                if($pt_names) $trainer_html .= "<div class='text-info text-xs mt-1'><i class='fas fa-dumbbell me-1'></i>PT: $pt_names</div>";
                                if($kls_names) $trainer_html .= "<div class='text-warning text-xs mt-1'><i class='fas fa-users me-1'></i>KLS: $kls_names</div>";

                                // 3. Tampilan Paket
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
                                    $display_paket = "<span class='text-muted'>".$r['paket_id']."</span>";
                                }
                                
                                // Tombol Lihat Detail (Modal Ajax)
                                $btn_detail = "<button class='btn btn-link p-0 text-decoration-none small' style='font-size:11px;' onclick='lihatDetailPending({$r['id']})'>Lihat Rincian</button>";

                                // 4. Bukti Bayar Logic
                                $bukti_html = "";
                                if (!empty($r['bukti_bayar'])) {
                                    $img_url = "uploads/bukti_bayar/" . $r['bukti_bayar'];
                                    $btn_edit_bukti = ($role_login == 'Member') ? "<button onclick='uploadBukti({$r['id']})' class='btn btn-xs btn-light position-absolute top-0 start-100 translate-middle badge rounded-pill border' title='Ganti'><i class='fas fa-pen text-dark' style='font-size:8px'></i></button>" : "";
                                    
                                    $bukti_html = "
                                        <div class='position-relative d-inline-block'>
                                            <img src='$img_url' class='rounded border shadow-sm' style='width: 40px; height: 40px; object-fit: cover; cursor: pointer;' onclick='zoomBukti(\"$img_url\")'>
                                            $btn_edit_bukti
                                        </div>";
                                } else {
                                    if ($role_login == 'Member') {
                                        $bukti_html = "<button onclick='uploadBukti({$r['id']}, \"{$r['metode_pembayaran']}\")' class='btn btn-sm btn-outline-primary py-0 px-2' style='font-size:10px'><i class='fas fa-upload me-1'></i>Bayar</button>";
                                    } else {
                                        $bukti_html = "<span class='badge bg-light text-secondary border'>Belum Ada</span>";
                                    }
                                }

                                // 5. Tombol Aksi
                                $btn_aksi = "";
                                if ($r['status'] == 'Pending') {
                                    if ($role_login != 'Member') {
                                        $harga_dasar = isset($r['total_harga_items']) && $r['total_harga_items'] > 0 ? $r['total_harga_items'] : $r['harga_paket'];
                                        
                                        $btn_aksi = "
                                            <button onclick='bukaModalValidasi(
                                                {$r['id']}, 
                                                \"".addslashes($r['nama_member'])."\", 
                                                {$harga_dasar}, 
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
                                        $btn_aksi = "<span class='text-muted small fst-italic'><i class='fas fa-spinner fa-spin me-1'></i>Diproses Admin</span>";
                                    }
                                } else {
                                    $btn_aksi = "<button onclick='lihatDetailPending({$r['id']})' class='btn btn-sm btn-outline-primary'><i class='fas fa-eye'></i> Detail</button>";
                                }
                        ?>
                            <tr id="row-<?= $r['id'] ?>" class="align-middle">
                                <td class="px-4">
                                    <?= $id_display ?>
                                </td>
                                
                                <td>
                                    <div class="fw-bold small"><?= date('d/m/Y', strtotime($r['tgl_request'])) ?></div>
                                    <div class="text-muted text-xs"><?= date('H:i', strtotime($r['tgl_request'])) ?></div>
                                </td>
                                <td><div class="fw-bold small"><?= $r['nama_member'] ?></div></td>
                                <td>
                                    <div class="fw-bold text-dark small"><?= $display_paket ?></div>
                                    <?= $trainer_html ?>
                                    <div class="mt-1"><?= $btn_detail ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary small">Rp <?= number_format($r['total_bayar'], 0, ',', '.') ?></div>
                                    <?php if($r['diskon'] > 0): ?>
                                        <div class="text-danger text-xs">Disc: -Rp <?= number_format($r['diskon'],0) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-secondary border small"><?= $r['metode_pembayaran'] ?></span></td>
                                <td class="text-center">
                                    <?= $bukti_html ?>
                                </td>
                                <td><?= $status_badge ?></td>
                                <td class="text-center"><?= $btn_aksi ?></td>
                            </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-5 text-muted'>Tidak ada data pesanan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalValidasiAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold"><i class="fas fa-check-double me-2"></i>Validasi Pembayaran</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_validasi.php?aksi=terima" method="POST">
                <div class="modal-body bg-light">
                    <input type="hidden" name="id" id="val_id_transaksi">
                    <input type="hidden" name="harga_paket" id="val_harga_paket"> <input type="hidden" name="diskon_final" id="val_diskon_final">
                    <input type="hidden" name="total_akhir" id="val_total_akhir">

                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body p-3 d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Member</small>
                                <span class="fw-bold text-dark" id="val_nama_member">-</span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block">Harga Paket</small>
                                <span class="fw-bold text-dark" id="val_harga_paket_display">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-secondary mb-3 small text-uppercase">Rincian Biaya Transfer</h6>
                            
                            <div class="row g-2 mb-2">
                                <div class="col-5 small fw-bold">Biaya Admin</div>
                                <div class="col-7"><input type="number" id="val_biaya_admin" name="biaya_admin" class="form-control form-control-sm bg-light" readonly></div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-5 small fw-bold">Biaya Tambahan</div>
                                <div class="col-7"><input type="number" id="val_biaya_tambahan" name="biaya_tambahan" class="form-control form-control-sm bg-light" readonly></div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-5 small fw-bold">Diskon</div>
                                <div class="col-7">
                                    <div class="input-group input-group-sm">
                                        <select id="val_tipe_diskon" name="diskon_tipe" class="form-select bg-light" style="max-width: 70px;">
                                            <option value="nominal">Rp</option>
                                            <option value="persen">%</option>
                                        </select>
                                        <input type="number" id="val_diskon_input" name="diskon_value" class="form-control bg-light" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <input type="hidden" name="diskon_final" id="val_diskon_final">
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold small">Total Bayar:</span>
                                <span class="fs-5 fw-bold text-success" id="val_total_akhir_display">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-white">
                    <button type="button" class="btn btn-light btn-sm fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailPending" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" id="areaDetailPending">
            </div>
    </div>
</div>

<div class="modal fade" id="modalUploadBukti" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title small fw-bold">Pembayaran & Upload</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_upload_bukti.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id_pending" id="upload_id_pending">
                    
                    <div id="instruksiPembayaran" class="mb-3 p-2 bg-light rounded border border-dashed text-center">
                        </div>
                    
                    <div class="mb-3">
                        <label for="fileBukti" class="form-label small fw-bold text-muted">Upload Bukti Transfer</label>
                        <input class="form-control form-control-sm" type="file" name="bukti_bayar" id="fileBukti" accept="image/*" required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">Kirim Bukti Bayar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalZoomBukti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-body text-center p-0">
                <img id="imgZoomTarget" src="" class="img-fluid rounded shadow-lg" style="max-height: 80vh;">
                <button type="button" class="btn btn-light btn-sm mt-3 rounded-pill px-3 shadow" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Variable Control Auto Refresh
    let refreshInterval;
    const isPendingTab = <?= $active_tab == 'pending' ? 'true' : 'false' ?>;

    function startRefresh() {
        if (!isPendingTab) return; // Hanya refresh di tab pending
        
        if (refreshInterval) clearInterval(refreshInterval);
        
        refreshInterval = setInterval(() => {
            fetch('ajax_status_pesanan.php')
                .then(res => res.text())
                .then(html => {
                    const tbody = document.getElementById('live_data');
                    if (tbody && !document.querySelector('.modal.show')) { // Cek jika ada modal terbuka
                        tbody.innerHTML = html;
                    }
                })
                .catch(err => console.error(err));
        }, 5000); // 5 Detik
    }

    function stopRefresh() {
        if (refreshInterval) clearInterval(refreshInterval);
    }

    // Modal & Action Handlers
    window.lihatDetailPending = function(id) {
        stopRefresh(); // Stop refresh saat lihat detail
        const modalEl = document.getElementById('modalDetailPending');
        const contentEl = document.getElementById('areaDetailPending');
        const modal = new bootstrap.Modal(modalEl);

        contentEl.innerHTML = `<div class="modal-body text-center py-5"><div class="spinner-border text-primary"></div></div>`;
        modal.show();
        
        // Gunakan ajax/transaksi_detail.php yang sudah kita buat sebelumnya
        fetch(`ajax/transaksi_detail.php?id=${id}&status=Pending`)
            .then(res => res.text())
            .then(html => contentEl.innerHTML = html);
            
        modalEl.addEventListener('hidden.bs.modal', startRefresh, { once: true });
    };

    window.bukaModalValidasi = function(id, nama, hargaItems, admin, tambahan, tipeDisc, valDisc, rupiahDisc) {
        stopRefresh(); 
        
        // Set data ke hidden & label
        document.getElementById('val_id_transaksi').value = id;
        document.getElementById('val_nama_member').innerText = nama;
        document.getElementById('val_harga_paket').value = hargaItems;
        document.getElementById('val_harga_paket_display').innerText = 'Rp ' + parseInt(hargaItems).toLocaleString('id-ID');
        
        // Set field biaya (Set ke Readonly agar admin tidak mengubah data transfer)
        const fAdmin = document.getElementById('val_biaya_admin');
        const fTambahan = document.getElementById('val_biaya_tambahan');
        const fTipe = document.getElementById('val_tipe_diskon');
        const fValDisc = document.getElementById('val_diskon_input');

        fAdmin.value = admin;
        fTambahan.value = tambahan;
        fTipe.value = tipeDisc;
        fValDisc.value = valDisc;

        // Tambahkan atribut readonly/disabled
        [fAdmin, fTambahan, fValDisc].forEach(el => el.readOnly = true);
        fTipe.style.pointerEvents = 'none'; // Kunci select

        hitungTotalValidasi(); 

        const modal = new bootstrap.Modal(document.getElementById('modalValidasiAdmin'));
        modal.show();
    };

    window.hitungTotalValidasi = function() {
        const harga = parseFloat(document.getElementById('val_harga_paket').value) || 0;
        const admin = parseFloat(document.getElementById('val_biaya_admin').value) || 0;
        const tambahan = parseFloat(document.getElementById('val_biaya_tambahan').value) || 0;
        const tipeDisc = document.getElementById('val_tipe_diskon').value;
        const valDisc = parseFloat(document.getElementById('val_diskon_input').value) || 0;
        
        // Hitung nominal diskon
        let nominalDiskon = (tipeDisc === 'persen') ? (harga * valDisc / 100) : valDisc;
        
        // Kalkulasi Total Keseluruhan
        const total = (harga + admin + tambahan) - nominalDiskon;
        
        // Update Tampilan Modal
        document.getElementById('val_total_akhir_display').innerText = 'Rp ' + Math.max(0, total).toLocaleString('id-ID');
        document.getElementById('val_total_akhir').value = total;
        document.getElementById('val_diskon_final').value = nominalDiskon;
    };

    window.konfirmasiTolak = function(id) {
        Swal.fire({
            title: 'Tolak Pesanan?',
            text: "Pesanan akan ditandai sebagai Ditolak.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Ya, Tolak'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `proses_validasi.php?aksi=tolak&id=${id}`;
            }
        });
    };

    // Auto Run
    document.addEventListener("DOMContentLoaded", function() {
        startRefresh();
        
        // Notifikasi URL Parameter
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('status') === 'validated') Swal.fire('Sukses', 'Transaksi berhasil divalidasi.', 'success');
        if(urlParams.get('status') === 'rejected') Swal.fire('Ditolak', 'Transaksi telah ditolak.', 'info');
        
        // Clean URL
        if(urlParams.get('status')) {
            const newUrl = window.location.pathname + '?page=transaksi_pending&tab=<?= $active_tab ?>';
            window.history.replaceState(null, null, newUrl);
        }
    });

    // FUNGSI UPLOAD (Member) - PERBAIKAN DISINI
    window.uploadBukti = function(id, metode) {
        stopRefresh(); 
        document.getElementById('upload_id_pending').value = id;
        document.getElementById('fileBukti').value = ''; 
        
        const instruksi = document.getElementById('instruksiPembayaran');
        if (!instruksi) return; 

        let htmlContent = "";
        const mtd = metode ? metode.toLowerCase() : ""; 

        const namaBank = "<?= $nama_bank ?>";
        const noRek    = "<?= $no_rekening ?>";
        const anRek    = "<?= $an_rekening ?>";
        const pathQris = "<?= $path_qris ?>";

        // Menambahkan struktur flex dan tombol copy di bagian transfer
        if (mtd.includes('transfer') || mtd === 'bca' || mtd === 'mandiri') {
            htmlContent = `
                <div class="text-center">
                    <small class="text-muted d-block">Silahkan Transfer ke:</small>
                    <span class="badge bg-white text-primary border border-primary mb-2 mt-1">${namaBank}</span>
                    
                    <div class="d-flex justify-content-center align-items-center mb-1">
                        <strong class="fs-5 text-dark me-2">${noRek}</strong>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 shadow-sm" onclick="salinRekening('${noRek}')" title="Salin Nomor" style="font-size:12px;">
                            <i class="fas fa-copy"></i> Salin
                        </button>
                    </div>
                    
                    <small class="d-block fw-bold text-secondary">A/N: ${anRek}</small>
                </div>`;
        } else if (mtd.includes('qris') || mtd === 'gopay' || mtd === 'ovo' || mtd === 'dana') {
            if (pathQris !== "") {
                htmlContent = `
                    <div class="text-center">
                        <small class="text-muted d-block mb-2">Scan QRIS untuk Pembayaran:</small>
                        <img src="${pathQris}" class="img-fluid rounded border shadow-sm mb-2" style="max-width: 180px;">
                        <br><small class="text-xs text-danger">*Pastikan nama merchant sesuai</small>
                    </div>`;
            } else {
                htmlContent = `<div class="alert alert-warning small py-1">Foto QRIS belum diunggah.</div>`;
            }
        } else {
            htmlContent = `<div class="text-center py-2 small">Metode: <b>${metode}</b><br>Silahkan konfirmasi ke admin.</div>`;
        }

        instruksi.innerHTML = htmlContent;
        
        const modalEl = document.getElementById('modalUploadBukti');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
            modalEl.addEventListener('hidden.bs.modal', startRefresh, { once: true });
        }
    }

    // FUNGSI COPY KE CLIPBOARD (DENGAN FALLBACK)
    window.salinRekening = function(nomor) {
        // Fungsi notifikasi agar kode tidak berulang
        const tampilkanNotif = () => {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil disalin!',
                text: 'Nomor: ' + nomor,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
        };

        // Cek apakah browser mendukung navigator.clipboard (HTTPS/localhost)
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(nomor)
                .then(() => tampilkanNotif())
                .catch(err => {
                    console.error('Gagal menyalin text: ', err);
                    alert('Maaf, browser tidak mendukung fitur copy otomatis.');
                });
        } else {
            // FALLBACK UNTUK HTTP BIASA / IP ADDRESS LOKAL
            let textArea = document.createElement("textarea");
            textArea.value = nomor;
            
            // Buat textarea tidak terlihat dan tidak menggeser layar
            textArea.style.position = "fixed";
            textArea.style.top = "0";
            textArea.style.left = "0";
            textArea.style.opacity = "0";

            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();

            try {
                let sukses = document.execCommand('copy');
                if (sukses) {
                    tampilkanNotif();
                } else {
                    console.error('Fallback gagal dijalankan');
                    alert('Maaf, gagal menyalin nomor.');
                }
            } catch (err) {
                console.error('Fallback error', err);
                alert('Maaf, browser tidak mendukung fitur copy otomatis.');
            }

            // Hapus textarea setelah selesai
            document.body.removeChild(textArea);
        }
    }

    // FUNGSI ZOOM (Member & Admin)
    function zoomBukti(url) {
        stopRefresh();
        document.getElementById('imgZoomTarget').src = url;
        
        const modalEl = document.getElementById('modalZoomBukti');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        modalEl.addEventListener('hidden.bs.modal', startRefresh, { once: true });
    }

</script>