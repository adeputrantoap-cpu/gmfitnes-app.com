<?php
// Proteksi Halaman: Izinkan Super Admin, Admin, Trainer, dan Personal Trainer
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin', 'Trainer', 'Personal Trainer'])) {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

// 1. FILTER PERIODE
$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_filter = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// 2. AMBIL KONFIGURASI POIN DARI DATABASE
$q_set = mysqli_query($conn, "SELECT poin_daftar, poin_sesi FROM setting_apps WHERE id = 1");
$d_set = mysqli_fetch_assoc($q_set);
$cfg_poin_daftar = $d_set['poin_daftar'] ?? 10; 
$cfg_poin_sesi   = $d_set['poin_sesi'] ?? 0.25; 

// Helper Function: Nama Bulan
function getBulan($bln){
    $namaBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
    return $namaBulan[(int)$bln - 1];
}
?>

<div class="container-fluid">
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h3 class="fw-bold mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Laporan Kinerja</h3>
            <p class="text-muted small mb-0">Periode: <?= getBulan($bulan_filter) . " " . $tahun_filter ?></p>
        </div>
        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <form method="GET" class="d-flex gap-2 justify-content-md-end">
                <input type="hidden" name="page" value="kinerja">
                <select name="bulan" class="form-select form-select-sm" style="width: auto;">
                    <?php for($i=1; $i<=12; $i++): $b = str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                        <option value="<?= $b ?>" <?= ($bulan_filter == $b) ? 'selected' : '' ?>><?= getBulan($b) ?></option>
                    <?php endfor; ?>
                </select>
                <select name="tahun" class="form-select form-select-sm" style="width: auto;">
                    <?php for($y=date('Y'); $y>=2023; $y--): ?>
                        <option value="<?= $y ?>" <?= ($tahun_filter == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filter</button>
            </form>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="kinerjaTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" id="staff-tab" data-bs-toggle="tab" data-bs-target="#kpi-staff">
                <i class="fas fa-user-tie me-2"></i>Kinerja Staff
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="pt-tab" data-bs-toggle="tab" data-bs-target="#kpi-pt">
                <i class="fas fa-dumbbell me-2"></i>Kinerja Personal Trainer
            </button>
        </li>
    </ul>

    <div class="tab-content">
        
        <div class="tab-pane fade show active" id="kpi-staff">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 table-hover">
                            <thead class="bg-light">
                                <tr class="text-center align-middle small text-uppercase">
                                    <th rowspan="2">Karyawan</th>
                                    <th rowspan="2">Kehadiran</th>
                                    <th colspan="2">Sesi Melatih</th>
                                    <th colspan="2">Ref. Pendaftaran</th>
                                    <th colspan="2">Ref. Transaksi</th>
                                    <th rowspan="2" class="table-warning text-dark">TOTAL POIN</th>
                                </tr>
                                <tr class="text-center small text-muted">
                                    <th>Jml</th>
                                    <th>Poin</th>
                                    <th>Jml</th>
                                    <th>Poin</th>
                                    <th>Jml</th>
                                    <th>Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_staff = mysqli_query($conn, "SELECT id, nama_lengkap, karyawan_id, jabatan, foto FROM users WHERE role NOT IN ('Trainer', 'Personal Trainer') AND role != 'Member' ORDER BY nama_lengkap ASC");
                                
                                if(mysqli_num_rows($q_staff) > 0) {
                                    while($st = mysqli_fetch_assoc($q_staff)) {
                                        $kid = $st['karyawan_id']; 
                                        $uid = $st['id'];

                                        // 1. Kehadiran
                                        $q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '$kid' AND MONTH(jam_masuk) = '$bulan_filter' AND YEAR(jam_masuk) = '$tahun_filter'");
                                        $jml_hadir = mysqli_fetch_assoc($q_hadir)['total'] ?? 0;
                                        $poin_hadir = $jml_hadir * 1;

                                        // 2. Sesi Melatih (BARU DITAMBAHKAN UNTUK STAFF)
                                        $jml_sesi_st = 0;
                                        $q_latih = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$kid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
                                        if($q_latih) {
                                            $d_latih = mysqli_fetch_assoc($q_latih);
                                            $jml_sesi_st = floatval($d_latih['total_sesi'] ?? 0);
                                        }
                                        // Fallback ID Integer
                                        if($jml_sesi_st == 0){
                                            $q_latih_fb = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$uid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
                                            if($q_latih_fb) {
                                                $d_latih_fb = mysqli_fetch_assoc($q_latih_fb);
                                                $jml_sesi_st += floatval($d_latih_fb['total_sesi'] ?? 0);
                                            }
                                        }
                                        $poin_sesi_st = $jml_sesi_st * $cfg_poin_sesi;

                                        // 3. Ref Daftar
                                        $q_ref = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$uid' AND MONTH(tgl_daftar) = '$bulan_filter' AND YEAR(tgl_daftar) = '$tahun_filter'");
                                        $jml_ref_daftar = mysqli_fetch_assoc($q_ref)['total'] ?? 0;
                                        $poin_ref_daftar = $jml_ref_daftar * $cfg_poin_daftar;

                                        // 4. Ref Transaksi (Poin Paket)
                                        $q_trx = mysqli_query($conn, "SELECT COUNT(*) as total_trx, SUM(mp.poin_referral) as total_poin_paket 
                                                                      FROM transaksi t JOIN master_paket mp ON t.paket_id = mp.id
                                                                      WHERE t.referral_beli = '$uid' AND MONTH(t.tgl_bayar) = '$bulan_filter' AND YEAR(t.tgl_bayar) = '$tahun_filter'");
                                        $d_trx = mysqli_fetch_assoc($q_trx);
                                        $jml_trx = $d_trx['total_trx'] ?? 0;
                                        $poin_trx = $d_trx['total_poin_paket'] ?? 0;

                                        // Total Poin
                                        $total_poin = $poin_hadir + $poin_sesi_st + $poin_ref_daftar + $poin_trx;
                                        
                                        $foto = (!empty($st['foto']) && file_exists('assets/img/users/'.$st['foto'])) ? 'assets/img/users/'.$st['foto'] : 'assets/img/default.png';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto ?>" class="rounded-circle me-2 border shadow-sm" width="35" height="35" style="object-fit:cover;">
                                            <div>
                                                <div class="fw-bold text-dark"><?= $st['nama_lengkap'] ?></div>
                                                <small class="text-muted"><?= $st['jabatan'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center bg-light"><?= $jml_hadir ?></td>

                                    <td class="text-center"><?= $jml_sesi_st ?></td>
                                    <td class="text-center text-primary fw-bold">+<?= number_format($poin_sesi_st, 2) ?></td>
                                    
                                    <td class="text-center"><?= $jml_ref_daftar ?></td>
                                    <td class="text-center text-success fw-bold">+<?= number_format($poin_ref_daftar) ?></td>
                                    
                                    <td class="text-center"><?= $jml_trx ?></td>
                                    <td class="text-center text-info fw-bold">+<?= number_format($poin_trx) ?></td>
                                    
                                    <td class="text-center fw-bold text-success fs-5 bg-warning bg-opacity-10"><?= number_format($total_poin, 2) ?></td>
                                </tr>
                                <?php 
                                    }
                                } else { echo "<tr><td colspan='9' class='text-center py-4 text-muted'>Tidak ada data staff.</td></tr>"; } // Colspan disesuaikan jadi 9
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="kpi-pt">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 table-hover">
                            <thead class="bg-light">
                                <tr class="text-center align-middle small text-uppercase">
                                    <th rowspan="2">Trainer</th>
                                    <th rowspan="2">Kehadiran</th>
                                    <th colspan="2">Sesi Melatih</th>
                                    <th colspan="2">Ref. Pendaftaran</th>
                                    <th colspan="2">Ref. Transaksi</th>
                                    <th rowspan="2" class="table-info text-dark">TOTAL POIN</th>
                                </tr>
                                <tr class="text-center small text-muted">
                                    <th>Jml</th>
                                    <th>Poin (x<?= $cfg_poin_sesi ?>)</th>
                                    <th>Jml</th>
                                    <th>Poin</th>
                                    <th>Jml</th>
                                    <th>Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_pt = mysqli_query($conn, "SELECT id, nama_lengkap, karyawan_id, foto, jabatan FROM users WHERE role IN ('Trainer', 'Personal Trainer') ORDER BY nama_lengkap ASC");
                                
                                if(mysqli_num_rows($q_pt) > 0) {
                                    while($pt = mysqli_fetch_assoc($q_pt)) {
                                        $kid = $pt['karyawan_id']; 
                                        $uid = $pt['id'];

                                        // 1. Kehadiran
                                        $q_hadir_pt = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '$kid' AND MONTH(jam_masuk) = '$bulan_filter' AND YEAR(jam_masuk) = '$tahun_filter'");
                                        $jml_hadir_pt = mysqli_fetch_assoc($q_hadir_pt)['total'] ?? 0;
                                        $poin_hadir_pt = $jml_hadir_pt * 1;

                                        // 2. Sesi Melatih
                                        $jml_sesi_real = 0;
                                        $q_latih = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$kid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
                                        if($q_latih) {
                                            $d_latih = mysqli_fetch_assoc($q_latih);
                                            $jml_sesi_real = floatval($d_latih['total_sesi'] ?? 0);
                                        }
                                        if($jml_sesi_real == 0){
                                            $q_latih_fb = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$uid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
                                            if($q_latih_fb) {
                                                $d_latih_fb = mysqli_fetch_assoc($q_latih_fb);
                                                $jml_sesi_real = floatval($d_latih_fb['total_sesi'] ?? 0);
                                            }
                                        }
                                        $poin_sesi = $jml_sesi_real * $cfg_poin_sesi;

                                        // 3. Ref Daftar
                                        $q_ref_pt = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$uid' AND MONTH(tgl_daftar) = '$bulan_filter' AND YEAR(tgl_daftar) = '$tahun_filter'");
                                        $jml_ref_daftar_pt = mysqli_fetch_assoc($q_ref_pt)['total'] ?? 0;
                                        $poin_ref_daftar_pt = $jml_ref_daftar_pt * $cfg_poin_daftar;

                                        // 4. Ref Transaksi
                                        $q_trx_pt = mysqli_query($conn, "SELECT COUNT(*) as total_trx, SUM(mp.poin_referral) as total_poin_paket 
                                                                         FROM transaksi t JOIN master_paket mp ON t.paket_id = mp.id
                                                                         WHERE t.referral_beli = '$uid' AND MONTH(t.tgl_bayar) = '$bulan_filter' AND YEAR(t.tgl_bayar) = '$tahun_filter'");
                                        $d_trx_pt = mysqli_fetch_assoc($q_trx_pt);
                                        $jml_trx_pt = $d_trx_pt['total_trx'] ?? 0;
                                        $poin_trx_pt = $d_trx_pt['total_poin_paket'] ?? 0;

                                        // TOTAL POIN PT
                                        $total_poin_pt = $poin_hadir_pt + $poin_sesi + $poin_ref_daftar_pt + $poin_trx_pt;
                                        
                                        $foto = (!empty($pt['foto']) && file_exists('assets/img/users/'.$pt['foto'])) ? 'assets/img/users/'.$pt['foto'] : 'assets/img/default.png';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= $foto ?>" class="rounded-circle me-2 border shadow-sm" width="35" height="35" style="object-fit:cover;">
                                            <div>
                                                <div class="fw-bold text-dark"><?= $pt['nama_lengkap'] ?></div>
                                                <small class="text-muted"><?= $pt['jabatan'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center bg-light text-secondary"><?= $jml_hadir_pt ?></td>
                                    
                                    <td class="text-center"><?= $jml_sesi_real ?></td>
                                    <td class="text-center text-primary fw-bold">+<?= number_format($poin_sesi, 2) ?></td>
                                    
                                    <td class="text-center"><?= $jml_ref_daftar_pt ?></td>
                                    <td class="text-center text-success fw-bold">+<?= number_format($poin_ref_daftar_pt) ?></td>
                                    
                                    <td class="text-center"><?= $jml_trx_pt ?></td>
                                    <td class="text-center text-success fw-bold">+<?= number_format($poin_trx_pt) ?></td>
                                    
                                    <td class="text-center fw-bold text-primary fs-5 bg-info bg-opacity-10"><?= number_format($total_poin_pt, 2) ?></td>
                                </tr>
                                <?php 
                                    }
                                } else { echo "<tr><td colspan='9' class='text-center py-4 text-muted'>Belum ada data Personal Trainer.</td></tr>"; }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>