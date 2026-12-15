<?php
// 1. Proteksi & Koneksi
if (!isset($conn)) include "config/koneksi.php";

// 2. Ambil ID Member (Auto Increment ID dari Database)
if (!isset($_GET['id'])) {
    echo "<script>window.location='index.php?page=profil_data';</script>";
    exit;
}
$id_url = mysqli_real_escape_string($conn, $_GET['id']);

// 3. Query Data Member Lengkap
$q = mysqli_query($conn, "SELECT * FROM members WHERE id = '$id_url'");
$m = mysqli_fetch_assoc($q);

if (!$m) {
    echo "<div class='container mt-5'><div class='alert alert-danger shadow-sm border-0'>
            <h4 class='alert-heading'><i class='fas fa-exclamation-triangle me-2'></i>Data Tidak Ditemukan!</h4>
            <p>Member dengan ID Database <b>$id_url</b> tidak ditemukan.</p>
            <hr>
            <a href='index.php?page=profil_data' class='btn btn-outline-danger fw-bold'>Kembali ke Daftar</a>
          </div></div>";
    exit;
}

// =========================================================
// 4. PERBAIKAN LOGIKA FOTO (PHP SERVER-SIDE CHECK)
// =========================================================
$foto_name = !empty($m['foto']) ? trim($m['foto']) : '';
$path_local = 'assets/img/members/' . $foto_name;

// Cek apakah file benar-benar ada di folder
if (!empty($foto_name) && file_exists($path_local) && $foto_name != 'default.png') {
    $foto_tampil = $path_local;
} else {
    // Jika tidak ada atau error, pakai default
    $foto_tampil = 'assets/img/default.png';
}

// Tambahkan versi waktu agar browser selalu memuat gambar terbaru (bukan cache lama)
$foto_url = $foto_tampil . "?v=" . time();
// =========================================================


// 5. Hitung Statistik Transaksi & Poin (Pakai member_id string)
$q_trx = mysqli_query($conn, "SELECT COUNT(*) as jum, SUM(total_bayar) as total FROM transaksi WHERE member_id = '".$m['member_id']."'");
$d_trx = mysqli_fetch_assoc($q_trx);
$total_belanja = $d_trx['total'] ?? 0;
$poin_loyalty = floor($total_belanja / 100000); 

// 6. Logika Status Paket Aktif
$today = date('Y-m-d');
$paket_aktif = [];
if (!empty($m['tgl_expired']) && $m['tgl_expired'] >= $today) $paket_aktif[] = 'Gym';
if ($m['sisa_sesi_pt'] > 0) $paket_aktif[] = 'PT';
if ($m['sisa_sesi_kelas'] > 0) $paket_aktif[] = 'Kelas';
?>

<div class="container-fluid">
    <div class="mb-3">
        <a href="index.php?page=profil_data" class="btn btn-light border shadow-sm btn-sm fw-bold text-secondary">
            <i class="fas fa-arrow-left me-2"></i>Kembali ke Data Member
        </a>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                <div class="position-absolute top-0 start-0 w-100" style="height: 120px; background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%);"></div>
                
                <div class="card-body text-center pt-5 pb-4 position-relative">
                    <div class="position-relative d-inline-block mb-3 mt-3">
                        <img src="<?= $foto_url ?>" 
                             class="rounded-circle shadow border border-4 border-white bg-white"
                             style="width: 140px; height: 140px; object-fit: cover;">
                        
                        <span class="position-absolute bottom-0 end-0 p-3 border border-4 border-white rounded-circle <?= count($paket_aktif) > 0 ? 'bg-success' : 'bg-danger' ?>"
                              title="<?= count($paket_aktif) > 0 ? 'Member Aktif' : 'Tidak Aktif' ?>">
                        </span>
                    </div>

                    <h4 class="fw-bold text-dark mb-0"><?= $m['nama'] ?></h4>
                    <p class="text-muted small mb-3 badge bg-light text-dark border mt-1 px-3"><?= $m['member_id'] ?></p>

                    <div class="mb-4">
                        <?php if(count($paket_aktif) > 0): ?>
                            <?php foreach($paket_aktif as $pkt): ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1"><?= $pkt ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">Tidak Aktif</span>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2 px-2">
                        <?php 
                        $no_hp = $m['no_hp'];
                        $hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
                        if(substr($hp_clean, 0, 1) == '0') $hp_clean = '62'.substr($hp_clean, 1);
                        ?>
                        <a href="https://wa.me/<?= $hp_clean ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                            <i class="fab fa-whatsapp me-2"></i>Hubungi WhatsApp
                        </a>
                        
                        <?php if($_SESSION['role'] != 'Member'): ?>
                        <div class="row g-2">
                            <div class="col-6">
                                <a href="index.php?page=profil_edit&id=<?= $m['id'] ?>" class="btn btn-outline-secondary btn-sm w-100 fw-bold">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="index.php?page=pembelian&member=<?= $m['member_id'] ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                                    <i class="fas fa-cart-plus me-1"></i> Beli
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-footer bg-white border-top-0 pb-4">
                    <ul class="list-group list-group-flush small text-start">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Gender</span>
                            <span class="fw-bold"><?= $m['gender'] ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Tgl Lahir</span>
                            <span class="fw-bold"><?= !empty($m['tgl_lahir']) ? date('d M Y', strtotime($m['tgl_lahir'])) : '-' ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Bergabung</span>
                            <span class="fw-bold"><?= !empty($m['tgl_daftar']) ? date('d M Y', strtotime($m['tgl_daftar'])) : '-' ?></span>
                        </li>
                        <li class="list-group-item px-0">
                            <span class="text-muted d-block mb-1">Alamat</span>
                            <span class="fw-bold text-dark"><?= !empty($m['alamat']) ? $m['alamat'] : '-' ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4" style="min-height: 550px;">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                    <ul class="nav nav-pills nav-fill gap-2 p-1 bg-light rounded" id="profileTab" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold small" id="membership-tab" data-bs-toggle="tab" data-bs-target="#membership" type="button">
                                <i class="fas fa-id-card me-2"></i>Membership
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold small" id="progress-tab" data-bs-toggle="tab" data-bs-target="#progress" type="button">
                                <i class="fas fa-chart-line me-2"></i>Progress
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold small" id="pembelian-tab" data-bs-toggle="tab" data-bs-target="#pembelian" type="button">
                                <i class="fas fa-history me-2"></i>Transaksi
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold small" id="loyalty-tab" data-bs-toggle="tab" data-bs-target="#loyalty" type="button">
                                <i class="fas fa-crown me-2"></i>Loyalty
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body px-4 pb-4">
                    <div class="tab-content" id="profileTabContent">
                        
                        <div class="tab-pane fade show active" id="membership">
                            <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Status Paket Aktif</h6>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100 position-relative overflow-hidden">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold mb-1">Regular Gym</h6>
                                                <small class="text-muted">Akses Harian</small>
                                            </div>
                                            <i class="fas fa-dumbbell text-primary opacity-25 fa-2x"></i>
                                        </div>
                                        <?php if(!empty($m['tgl_expired']) && $m['tgl_expired'] >= $today): 
                                            $diff = date_diff(date_create($today), date_create($m['tgl_expired']));
                                        ?>
                                            <h2 class="text-success fw-bold mb-0"><?= $diff->days ?> <small class="fs-6 text-muted fw-normal">Hari Lagi</small></h2>
                                            <small class="text-muted">Exp: <?= date('d M Y', strtotime($m['tgl_expired'])) ?></small>
                                        <?php else: ?>
                                            <h4 class="text-danger fw-bold mb-0">Expired</h4>
                                            <small class="text-muted">Belum ada paket aktif.</small>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold mb-1">Personal Trainer</h6>
                                                <small class="text-muted">Sisa Kuota</small>
                                            </div>
                                            <i class="fas fa-user-friends text-info opacity-25 fa-2x"></i>
                                        </div>
                                        <?php if($m['sisa_sesi_pt'] > 0): ?>
                                            <h2 class="text-info fw-bold mb-0"><?= $m['sisa_sesi_pt'] ?> <small class="fs-6 text-muted fw-normal">Sesi</small></h2>
                                            <small class="text-muted">Siap digunakan.</small>
                                        <?php else: ?>
                                            <h4 class="text-muted fw-bold mb-0 opacity-50">0 Sesi</h4>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <div class="p-4 border rounded-4 bg-light position-relative overflow-hidden">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <h6 class="mb-0 fw-bold">Kelas Studio</h6>
                                                <small class="text-muted">Kuota Kelas Group</small>
                                            </div>
                                            <i class="fas fa-users text-warning opacity-25 fa-2x"></i>
                                        </div>
                                        <?php if($m['sisa_sesi_kelas'] > 0): ?>
                                            <h3 class="text-warning fw-bold mb-0"><?= $m['sisa_sesi_kelas'] ?> <small class="fs-6 text-muted text-dark fw-normal">Sesi Tersedia</small></h3>
                                        <?php else: ?>
                                            <h5 class="text-muted mb-0 opacity-75">0 Sesi</h5>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="progress">
                            
                            <?php
                                // Query Kehadiran
                                $q_stat = mysqli_query($conn, "SELECT jam_masuk, jam_keluar, durasi_menit FROM kehadiran WHERE uid_kartu = '".$m['member_id']."'");
                                
                                $total_hadir_all = 0;
                                $total_menit = 0;
                                $total_sesi_valid = 0;
                                $last_visit = "-";

                                while($row = mysqli_fetch_assoc($q_stat)) {
                                    $total_hadir_all++;
                                    $jam_in = $row['jam_masuk'];
                                    $jam_out = $row['jam_keluar'];

                                    // Hitung jika valid checkout
                                    if (!empty($jam_out) && $jam_out != '00:00:00') {
                                        $total_sesi_valid++;
                                        if (!empty($row['durasi_menit']) && $row['durasi_menit'] > 0) {
                                            $total_menit += $row['durasi_menit'];
                                        } else {
                                            $start = strtotime($jam_in);
                                            $end = strtotime(date('Y-m-d', $start) . ' ' . $jam_out);
                                            if ($end > $start) $total_menit += floor(($end - $start) / 60);
                                        }
                                    }
                                }

                                // Last Visit
                                $q_last = mysqli_query($conn, "SELECT jam_masuk FROM kehadiran WHERE uid_kartu = '".$m['member_id']."' ORDER BY jam_masuk DESC LIMIT 1");
                                if ($r_last = mysqli_fetch_assoc($q_last)) {
                                    $last_visit = date('d M Y', strtotime($r_last['jam_masuk']));
                                }

                                $avg_menit = ($total_sesi_valid > 0) ? floor($total_menit / $total_sesi_valid) : 0;
                                $total_jam_tampil = floor($total_menit / 60);
                                $sisa_menit_tampil = $total_menit % 60;
                            ?>

                            <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Analitik Latihan</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-6 col-md-3">
                                    <div class="p-3 border rounded bg-white text-center h-100">
                                        <h4 class="fw-bold mb-0 text-primary"><?= $total_hadir_all ?></h4>
                                        <small class="text-muted" style="font-size: 0.7rem;">Total Hadir</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-3 border rounded bg-white text-center h-100">
                                        <h5 class="fw-bold mb-0 text-warning"><?= $total_jam_tampil ?>j <?= $sisa_menit_tampil ?>m</h5>
                                        <small class="text-muted" style="font-size: 0.7rem;">Total Durasi</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-3 border rounded bg-white text-center h-100">
                                        <h4 class="fw-bold mb-0 text-info"><?= $avg_menit ?> <small class="fs-6 text-muted">mnt</small></h4>
                                        <small class="text-muted" style="font-size: 0.7rem;">Rata-rata</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-3 border rounded bg-white text-center h-100">
                                        <h6 class="fw-bold mb-0 text-success pt-1"><?= $last_visit ?></h6>
                                        <small class="text-muted" style="font-size: 0.7rem;">Terakhir</small>
                                    </div>
                                </div>
                            </div>

                            <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Riwayat 10 Kedatangan Terakhir</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="table-light"><tr><th>Tanggal</th><th>Masuk</th><th>Keluar</th><th>Durasi</th></tr></thead>
                                    <tbody>
                                        <?php
                                        $q_absen = mysqli_query($conn, "SELECT * FROM kehadiran WHERE uid_kartu = '".$m['member_id']."' ORDER BY jam_masuk DESC LIMIT 10");
                                        if(mysqli_num_rows($q_absen) == 0) echo "<tr><td colspan='4' class='text-center text-muted py-3'>Belum ada data.</td></tr>";
                                        while($abs = mysqli_fetch_assoc($q_absen)):
                                            $masuk = strtotime($abs['jam_masuk']);
                                            $keluar = (!empty($abs['jam_keluar']) && $abs['jam_keluar'] != '00:00:00') ? strtotime($abs['jam_keluar']) : null;
                                            
                                            if (!empty($abs['durasi_menit']) && $abs['durasi_menit'] > 0) $durasi_tampil = $abs['durasi_menit'] . " mnt";
                                            elseif ($keluar) $durasi_tampil = round(abs($keluar - $masuk) / 60, 0) . " mnt";
                                            else $durasi_tampil = "-";
                                        ?>
                                        <tr>
                                            <td><?= date('d/m/y', $masuk) ?></td>
                                            <td class="text-success"><?= date('H:i', $masuk) ?></td>
                                            <td class="text-danger"><?= $keluar ? date('H:i', $keluar) : '<span class="badge bg-success" style="font-size:0.6rem">Active</span>' ?></td>
                                            <td><span class="badge bg-light text-dark border fw-normal"><?= $durasi_tampil ?></span></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="pembelian">
                            <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Riwayat Pembelian Paket</h6>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light"><tr><th>Tanggal</th><th>Paket</th><th class="text-end">Nominal</th></tr></thead>
                                    <tbody>
                                        <?php
                                        $q_buy = mysqli_query($conn, "SELECT t.*, p.nama_paket FROM transaksi t LEFT JOIN master_paket p ON t.paket_id = p.id WHERE t.member_id = '".$m['member_id']."' ORDER BY t.tgl_bayar DESC");
                                        if(mysqli_num_rows($q_buy) == 0) echo "<tr><td colspan='3' class='text-center text-muted py-3'>Belum ada pembelian.</td></tr>";
                                        while($buy = mysqli_fetch_assoc($q_buy)):
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold small"><?= date('d M Y', strtotime($buy['tgl_bayar'])) ?></div>
                                                <small class="text-muted" style="font-size: 0.7rem;">#<?= $buy['id'] ?? $buy['id_transaksi'] ?? $buy['no_transaksi'] ?? '-' ?></small>
                                            </td>
                                            <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= $buy['nama_paket'] ?></span></td>
                                            <td class="text-end fw-bold text-dark">Rp <?= number_format($buy['total_bayar'], 0, ',', '.') ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="loyalty">
                            <div class="text-center py-5">
                                <div class="mb-3 animate__animated animate__pulse animate__infinite">
                                    <i class="fas fa-crown fa-4x text-warning"></i>
                                </div>
                                <h2 class="fw-bold text-dark mb-1"><?= number_format($poin_loyalty) ?></h2>
                                <p class="text-muted text-uppercase small ls-1">Total Loyalty Points</p>
                                
                                <div class="row justify-content-center mt-4">
                                    <div class="col-md-10">
                                        <div class="alert alert-info border-0 d-flex align-items-center">
                                            <i class="fas fa-info-circle fa-2x me-3"></i>
                                            <div class="text-start small">
                                                Poin dihitung dari total akumulasi transaksi Anda. Kumpulkan poin dan tukarkan dengan merchandise eksklusif atau sesi latihan gratis!
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>