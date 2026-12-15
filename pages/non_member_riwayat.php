<?php
// Pastikan koneksi database sudah include di index.php
date_default_timezone_set('Asia/Jakarta');
$current_page = "index.php?page=non_member_riwayat";
$today_stat = date('Y-m-d'); 

// --- 0. AUTO UPDATE STATUS (PULANGKAN TAMU KEMARIN) ---
// Jika ada tamu yang masih 'Latihan' tapi transaksi terakhirnya < hari ini, otomatis ubah jadi 'Pulang'
mysqli_query($conn, "UPDATE non_members SET status='Pulang' WHERE status='Latihan' AND DATE(last_transaction) < '$today_stat'");

// --- 1. HITUNG STATISTIK HARI INI (BERDASARKAN ORANG UNIK, BUKAN TRANSAKSI DOBEL) ---
// PERBAIKAN: Menggunakan DISTINCT dan Subquery agar tidak dobel hitung per orang
$q_stat = mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT t.non_member_id) as total,
        SUM(CASE WHEN n.status = 'Latihan' THEN 1 ELSE 0 END) as sedang_latih,
        SUM(CASE WHEN n.status = 'Pulang' THEN 1 ELSE 0 END) as sudah_pulang
    FROM (
        -- Subquery: ambil 1 transaksi terbaru per orang per hari ini
        SELECT non_member_id 
        FROM transaksi 
        WHERE DATE(tgl_bayar) = '$today_stat' 
        GROUP BY non_member_id
    ) t_unik
    JOIN transaksi t ON t_unik.non_member_id = t.non_member_id
    JOIN non_members n ON t.non_member_id = n.id
    WHERE DATE(t.tgl_bayar) = '$today_stat'
    GROUP BY n.id
");

// Karena kita menggunakan GROUP BY n.id, kita harus menjumlahkan hasil akhirnya di PHP
$stat_total = 0;
$stat_latihan = 0;
$stat_pulang = 0;

if($q_stat) {
    // Kita reset query yang lebih aman dan simpel:
    $q_stat_simple = mysqli_query($conn, "
        SELECT 
            COUNT(DISTINCT n.id) as total,
            SUM(CASE WHEN n.status = 'Latihan' THEN 1 ELSE 0 END) as sedang_latih,
            SUM(CASE WHEN n.status = 'Pulang' THEN 1 ELSE 0 END) as sudah_pulang
        FROM non_members n
        INNER JOIN transaksi t ON n.id = t.non_member_id
        WHERE DATE(t.tgl_bayar) = '$today_stat'
    ");
    
    // Perbaikan Akhir Statistik: Menggunakan Group by tamu
    $q_real_stat = mysqli_query($conn, "
        SELECT 
            COUNT(DISTINCT n.id) as total,
            COUNT(DISTINCT CASE WHEN n.status = 'Latihan' THEN n.id END) as sedang_latih,
            COUNT(DISTINCT CASE WHEN n.status = 'Pulang' THEN n.id END) as sudah_pulang
        FROM transaksi t
        JOIN non_members n ON t.non_member_id = n.id
        WHERE DATE(t.tgl_bayar) = '$today_stat'
    ");

    $d_stat = mysqli_fetch_assoc($q_real_stat);
}

// --- 2. PROSES CHECKOUT (SELESAI LATIHAN) ---
if (isset($_GET['pulang_tamu'])) {
    $id_tamu = mysqli_real_escape_string($conn, $_GET['pulang_tamu']);
    $q_upd = mysqli_query($conn, "UPDATE non_members SET status='Pulang' WHERE id='$id_tamu'");
    
    if($q_upd) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Berhasil',
                    text: 'Status pengunjung diperbarui menjadi Selesai.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => { window.location.href='$current_page'; });
            });
        </script>";
    }
}

// --- 3. PROSES PULANGKAN SEMUA (RESET HARIAN) ---
if (isset($_POST['pulang_semua'])) {
    mysqli_query($conn, "UPDATE non_members SET status='Pulang' WHERE status='Latihan' AND DATE(last_transaction) = '$today_stat'");
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Selesai', 'Semua tamu hari ini telah dipulangkan.', 'success')
            .then(()=> { window.location.href='$current_page'; });
        });
    </script>";
}

// --- 4. PROSES HAPUS DATA KUNJUNGAN (TRANSAKSI) ---
if (isset($_GET['hapus_trx'])) {
    $id_trx = mysqli_real_escape_string($conn, $_GET['hapus_trx']);
    
    // Hapus detail transaksi terlebih dahulu (mencegah error constraint foreign key)
    mysqli_query($conn, "DELETE FROM transaksi_detail WHERE id_transaksi='$id_trx'");
    
    // Baru hapus header transaksi
    $q_del = mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi='$id_trx'");
    
    if($q_del) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Terhapus', 'Data riwayat kunjungan berhasil dihapus.', 'success')
                .then(()=> { window.location.href='$current_page'; });
            });
        </script>";
    }
}

// --- FILTER TANGGAL ---
$tgl_awal  = $_GET['tgl_awal'] ?? date('Y-m-d');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* Styling Kartu Statistik Mini */
    .stat-badge {
        display: flex;
        align-items: center;
        padding: 8px 15px;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #dee2e6;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        min-width: 140px;
    }
    .stat-icon {
        width: 35px; height: 35px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 50%;
        margin-right: 10px;
        font-size: 1rem;
    }
    .stat-info { line-height: 1.1; }
    .stat-label { font-size: 0.65rem; text-transform: uppercase; font-weight: bold; color: #6c757d; display: block; margin-bottom: 2px;}
    .stat-value { font-size: 1.1rem; font-weight: 800; color: #212529; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fas fa-history me-2"></i>Riwayat Pengunjung</h3>
        
        <a href="index.php?page=non_member_input" class="btn btn-primary btn-sm shadow-sm">
            <i class="fas fa-plus me-1"></i> Input Tamu Baru
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            
            <div class="row g-4 align-items-end">
                <div class="col-lg-5">
                    <label class="small fw-bold text-muted mb-2 d-block">Statistik Hari Ini (<?= date('d M Y') ?>)</label>
                    <div class="d-flex flex-wrap gap-2">
                        <div class="stat-badge border-primary border-start border-4">
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-users"></i></div>
                            <div class="stat-info">
                                <span class="stat-label">Total Tamu</span>
                                <span class="stat-value"><?= $d_stat['total'] ?? 0 ?></span>
                            </div>
                        </div>
                        <div class="stat-badge border-warning border-start border-4">
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-dumbbell"></i></div>
                            <div class="stat-info">
                                <span class="stat-label">Latihan</span>
                                <span class="stat-value"><?= $d_stat['sedang_latih'] ?? 0 ?></span>
                            </div>
                        </div>
                        <div class="stat-badge border-success border-start border-4">
                            <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-check"></i></div>
                            <div class="stat-info">
                                <span class="stat-label">Selesai</span>
                                <span class="stat-value"><?= $d_stat['sudah_pulang'] ?? 0 ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <form method="GET" class="row g-2 align-items-end justify-content-lg-end">
                        <input type="hidden" name="page" value="non_member_riwayat">
                        
                        <div class="col-auto">
                            <label class="small fw-bold text-muted d-block">Dari</label>
                            <input type="date" name="tgl_awal" class="form-control form-control-sm" value="<?= $tgl_awal ?>">
                        </div>
                        <div class="col-auto">
                            <label class="small fw-bold text-muted d-block">Sampai</label>
                            <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?= $tgl_akhir ?>">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark btn-sm fw-bold"><i class="fas fa-filter"></i></button>
                            <a href="index.php?page=non_member_riwayat" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync-alt"></i></a>
                        </div>
                        
                        <?php if($tgl_awal == date('Y-m-d') && $tgl_akhir == date('Y-m-d') && ($d_stat['sedang_latih'] ?? 0) > 0): ?>
                        <div class="col-auto ms-lg-3 border-start ps-3">
                             <button type="button" onclick="konfirmasiPulangSemua()" class="btn btn-danger btn-sm text-nowrap shadow-sm">
                                <i class="fas fa-check-double me-1"></i> Pulangkan Semua
                            </button>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <form method="POST" id="formPulangSemua">
                <input type="hidden" name="pulang_semua" value="1">
            </form>

        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-uppercase small text-muted">
                        <tr>
                            <th class="ps-4 py-3">Waktu Masuk</th>
                            <th>Nama Pengunjung</th>
                            <th>Kategori</th>
                            <th>Trainer / Info</th>
                            <th>Status</th>
                            <th>Admin</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // PERBAIKAN PADA QUERY TABEL: 
                        // Menggunakan INNER JOIN pada subquery untuk mengambil transaksi "terbaru"
                        // demi menghindari MySQL ONLY_FULL_GROUP_BY error saat mengambil transaksi unik tiap orang
                        $sql_query = "
                            SELECT 
                                t.id_transaksi, t.tgl_bayar,
                                n.id as non_member_id, n.nama, n.no_hp, n.jenis, n.status as status_kunjungan,
                                u_adm.nama_lengkap as nama_admin,
                                u_pt.nama_lengkap as nama_pt,
                                u_kls.nama_lengkap as nama_kls
                            FROM (
                                -- Subquery untuk mencari ID transaksi terakhir/terbaru tiap non_member_id
                                SELECT t2.non_member_id, MAX(t2.id_transaksi) AS last_trans_id
                                FROM transaksi t2
                                WHERE DATE(t2.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                GROUP BY t2.non_member_id
                            ) as last_trx
                            JOIN transaksi t ON t.id_transaksi = last_trx.last_trans_id
                            JOIN non_members n ON t.non_member_id = n.id
                            LEFT JOIN users u_adm ON t.admin_id = u_adm.id
                            LEFT JOIN users u_pt ON t.trainer_pt_id = u_pt.id
                            LEFT JOIN users u_kls ON t.trainer_kelas_id = u_kls.id
                            ORDER BY t.tgl_bayar DESC
                        ";
                        
                        $q = mysqli_query($conn, $sql_query);
                        
                        if($q && mysqli_num_rows($q) > 0) {
                            while($t = mysqli_fetch_assoc($q)) {
                                
                                // Tanggal transaksi riwayat ini
                                $tgl_kunjungan = date('Y-m-d', strtotime($t['tgl_bayar']));
                                $status_db = $t['status_kunjungan'];
                                $is_active = false;
                                
                                // --- LOGIKA VALIDASI STATUS SESUAI PERMINTAAN ---
                                
                                // 1. Jika status database 'Latihan' DAN tanggal transaksinya adalah hari ini
                                if ($status_db == 'Latihan' && $tgl_kunjungan == $today_stat) { 
                                    $badge = '<span class="badge bg-warning text-dark border border-warning px-3 py-2"><i class="fas fa-dumbbell me-1"></i> Sedang Latihan</span>';
                                    $is_active = true;
                                } 
                                // 2. Jika status database 'Pulang' DAN tanggal transaksinya adalah hari ini
                                else if ($status_db == 'Pulang' && $tgl_kunjungan == $today_stat) {
                                    $badge = '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fas fa-check me-1"></i> Selesai</span>';
                                }
                                // 3. Jika tanggal transaksinya BUKAN hari ini (sudah lewat), abaikan status database, paksa 'Selesai'
                                else {
                                    $badge = '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fas fa-check me-1"></i> Selesai</span>';
                                }

                                // Logic Trainer
                                $trainers = [];
                                if(!empty($t['nama_pt'])) $trainers[] = '<span class="badge bg-info badge-sm">PT: '.$t['nama_pt'].'</span>';
                                if(!empty($t['nama_kls'])) $trainers[] = '<span class="badge bg-warning text-dark badge-sm">Kls: '.$t['nama_kls'].'</span>';
                                $trainer_display = !empty($trainers) ? implode(' ', $trainers) : '<span class="text-muted small">-</span>';
                                
                                $admin_display = !empty($t['nama_admin']) ? $t['nama_admin'] : '<span class="text-muted small">-</span>';
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?= date('H:i', strtotime($t['tgl_bayar'])) ?></div>
                                <div class="text-muted small" style="font-size: 0.75rem;"><?= date('d M Y', strtotime($t['tgl_bayar'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($t['nama']) ?></div>
                                <div class="text-muted small"><i class="fab fa-whatsapp me-1 text-success"></i><?= $t['no_hp'] ?: '-' ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= $t['jenis'] ?></span></td>
                            <td><?= $trainer_display ?></td>
                            <td><?= $badge ?></td>
                            <td class="small text-muted"><i class="fas fa-user-shield me-1"></i><?= $admin_display ?></td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <?php if($is_active): ?>
                                        <button onclick="prosesPulang('<?= $t['non_member_id'] ?>', '<?= htmlspecialchars($t['nama'], ENT_QUOTES) ?>')" 
                                                class="btn btn-success btn-sm fw-bold shadow-sm" title="Selesaikan Sesi">
                                            <i class="fas fa-check-circle me-1"></i> Selesai
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-light btn-sm text-muted border" disabled><i class="fas fa-check"></i></button>
                                    <?php endif; ?>
                                    
                                    <button onclick="hapusKunjungan('<?= $t['id_transaksi'] ?>', '<?= htmlspecialchars($t['nama'], ENT_QUOTES) ?>')" 
                                            class="btn btn-outline-danger btn-sm ms-1" title="Hapus Riwayat Kunjungan (Membatalkan Transaksi)"><i class="fas fa-trash-alt"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Belum ada data kunjungan pada periode ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function prosesPulang(id, nama) {
        Swal.fire({
            title: 'Selesai Latihan?',
            html: `Apakah <b>${nama}</b> sudah selesai latihan dan akan pulang?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Selesai',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'index.php?page=non_member_riwayat&pulang_tamu=' + id;
            }
        });
    }

    function konfirmasiPulangSemua() {
        Swal.fire({
            title: 'Selesaikan Semua?',
            text: "Semua tamu berstatus 'Sedang Latihan' hari ini akan diubah menjadi 'Selesai'.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Proses Semua'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('formPulangSemua').submit();
            }
        });
    }

    function hapusKunjungan(id_trx, nama) {
        Swal.fire({
            title: 'Batalkan / Hapus Kunjungan?',
            html: `Anda akan menghapus riwayat kunjungan <b>${nama}</b> secara permanen.<br><small class="text-danger">Tindakan ini juga akan membatalkan data Keuangan/Transaksi yang bersangkutan.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus Transaksi'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'index.php?page=non_member_riwayat&hapus_trx=' + id_trx;
            }
        });
    }
</script>