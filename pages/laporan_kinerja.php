<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

date_default_timezone_set('Asia/Jakarta');

// --- 1. FILTER PERIODE DINAMIS ---
$filter_mode = isset($_GET['mode']) ? $_GET['mode'] : 'bulanan';
$tgl_awal    = "";
$tgl_akhir   = "";
$label_periode = "";

// Nilai Default Form
$tgl_filter = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d');
$bulan      = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun      = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$rentang_1  = isset($_GET['rentang_1']) ? $_GET['rentang_1'] : date('Y-m-01');
$rentang_2  = isset($_GET['rentang_2']) ? $_GET['rentang_2'] : date('Y-m-d');

if ($filter_mode == 'harian') {
    $tgl_awal    = $tgl_filter;
    $tgl_akhir   = $tgl_filter;
    $label_periode = "Harian: " . date('d F Y', strtotime($tgl_filter));

} elseif ($filter_mode == 'bulanan') {
    $tgl_awal    = "$tahun-$bulan-01";
    $tgl_akhir   = date('Y-m-t', strtotime($tgl_awal));
    $label_periode = "Bulan: " . date('F Y', strtotime($tgl_awal));

} elseif ($filter_mode == 'tahunan') {
    $tgl_awal    = "$tahun-01-01";
    $tgl_akhir   = "$tahun-12-31";
    $label_periode = "Tahun: $tahun";

} elseif ($filter_mode == 'rentang') {
    $tgl_awal    = $rentang_1;
    $tgl_akhir   = $rentang_2;
    $label_periode = "Periode: " . date('d/m/Y', strtotime($tgl_awal)) . " s/d " . date('d/m/Y', strtotime($tgl_akhir));
}

// Array untuk Data Chart
$chart_labels = [];
$chart_data_member = [];
$chart_data_paket = [];
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-0"><i class="fas fa-user-clock me-2"></i>Laporan Kinerja Karyawan</h3>
            <p class="text-muted small mb-0">Monitor produktivitas staff dan personal trainer.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Cetak</button>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="page" value="laporan_kinerja">
                
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block">Mode Filter</label>
                    <select name="mode" id="mode_kinerja_filter" class="form-select form-select-sm" onchange="toggleFilterKinerja()">
                        <option value="bulanan" <?= $filter_mode == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="harian" <?= $filter_mode == 'harian' ? 'selected' : '' ?>>Harian</option>
                        <option value="tahunan" <?= $filter_mode == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                        <option value="rentang" <?= $filter_mode == 'rentang' ? 'selected' : '' ?>>Rentang Tanggal</option>
                    </select>
                </div>

                <div class="col-auto filter-kinerja" id="fk_harian" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tanggal</label>
                    <input type="date" name="tgl" class="form-control form-control-sm" value="<?= $tgl_filter ?>">
                </div>

                <div class="col-auto filter-kinerja" id="fk_bulan" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <?php for($m=1; $m<=12; $m++){ 
                            $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                            echo "<option value='$b' ".($b==$bulan?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                        } ?>
                    </select>
                </div>

                <div class="col-auto filter-kinerja" id="fk_tahun" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for($t=date('Y'); $t>=2020; $t--){ echo "<option value='$t' ".($t==$tahun?'selected':'').">$t</option>"; } ?>
                    </select>
                </div>

                <div class="col-auto filter-kinerja" id="fk_rentang_1" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Dari</label>
                    <input type="date" name="rentang_1" class="form-control form-control-sm" value="<?= $rentang_1 ?>">
                </div>
                <div class="col-auto filter-kinerja" id="fk_rentang_2" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Sampai</label>
                    <input type="date" name="rentang_2" class="form-control form-control-sm" value="<?= $rentang_2 ?>">
                </div>

                <div class="col-auto align-self-end">
                    <button type="submit" class="btn btn-primary text-white btn-sm px-3 fw-bold"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between">
            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-bar me-2 text-info"></i>Grafik Perbandingan Kinerja</h6>
            <small class="text-muted"><?= $label_periode ?></small>
        </div>
        <div class="card-body">
            <canvas id="performanceChart" style="max-height: 300px;"></canvas>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark">Detail Kinerja</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-3">Karyawan</th>
                            <th class="text-center">Kehadiran</th>
                            <th class="text-center bg-info bg-opacity-10">Member Baru</th>
                            <th class="text-center">Paket Terjual</th>
                            <th>Detail PT (Sesi & Program)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Ambil semua user kecuali Member
                        $q_staff = mysqli_query($conn, "SELECT id, nama_lengkap, role, jabatan, karyawan_id, foto FROM users WHERE role != 'Member' ORDER BY role ASC, nama_lengkap ASC");
                        
                        if (mysqli_num_rows($q_staff) > 0) {
                            while ($st = mysqli_fetch_assoc($q_staff)) {
                                $uid = $st['id']; 
                                $kid = $st['karyawan_id']; 
                                
                                // 1. Hitung Kehadiran
                                $q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '$kid' AND DATE(jam_masuk) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
                                $d_hadir = mysqli_fetch_assoc($q_hadir);
                                $jml_hadir = $d_hadir['total'];

                                // 2. Hitung Member yg Didaftarkan (Referral Daftar)
                                $q_ref = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$uid' AND DATE(tgl_daftar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
                                $d_ref = mysqli_fetch_assoc($q_ref);
                                $jml_member = $d_ref['total'];

                                // 3. Hitung Paket Terjual (Referral Beli)
                                $q_jual = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi WHERE referral_beli = '$uid' AND DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
                                $d_jual = mysqli_fetch_assoc($q_jual);
                                $jml_paket = $d_jual['total'];

                                // --- SIMPAN DATA KE ARRAY CHART ---
                                $chart_labels[] = $st['nama_lengkap'];
                                $chart_data_member[] = $jml_member;
                                $chart_data_paket[] = $jml_paket;

                                // 4. [PERBAIKAN] Hitung Sesi Training untuk SEMUA Karyawan (Tanpa cek Role)
                                $info_pt = "<span class='text-muted small'>-</span>";
                                
                                $q_sesi = mysqli_query($conn, "SELECT COUNT(*) as total FROM training_log WHERE trainer_id = '$kid' AND DATE(waktu_mulai) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
                                $d_sesi = mysqli_fetch_assoc($q_sesi);
                                $jml_sesi = $d_sesi['total'] ?? 0;
                                
                                if ($jml_sesi > 0) {
                                    $info_pt = "<span class='badge bg-warning text-dark'><i class='fas fa-dumbbell me-1'></i>$jml_sesi Sesi Melatih</span>";
                                }

                                // Cek Foto
                                $user_photo_path = 'assets/img/users/' . $st['foto'];
                                if (!empty($st['foto']) && file_exists($user_photo_path)) {
                                    $foto = $user_photo_path . "?v=" . time();
                                } else {
                                    $foto = 'assets/img/default.png'; 
                                }
                        ?>
                        <tr>
                            <td class="px-3">
                                <div class="d-flex align-items-center">
                                    <img src="<?= $foto ?>" class="rounded-circle me-2 border" width="40" height="40" style="object-fit:cover;" onerror="this.onerror=null; this.src='assets/img/default.png';">
                                    <div style="line-height: 1.2;">
                                        <div class="fw-bold text-dark"><?= $st['nama_lengkap'] ?></div>
                                        <small class="text-muted"><?= $st['role'] ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= $jml_hadir ?> Hari</span>
                            </td>
                            <td class="text-center bg-info bg-opacity-10">
                                <?php if($jml_member > 0): ?>
                                    <span class="fw-bold text-success">+<?= $jml_member ?> Org</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($jml_paket > 0): ?>
                                    <span class="fw-bold text-primary"><?= $jml_paket ?> Paket</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $info_pt ?>
                            </td>
                        </tr>
                        <?php 
                            }
                        } 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // --- UI LOGIC ---
    function toggleFilterKinerja() {
        const mode = document.getElementById('mode_kinerja_filter').value;
        
        ['fk_harian', 'fk_bulan', 'fk_tahun', 'fk_rentang_1', 'fk_rentang_2'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });

        if (mode === 'harian') {
            document.getElementById('fk_harian').style.display = 'block';
        } else if (mode === 'bulanan') {
            document.getElementById('fk_bulan').style.display = 'block';
            document.getElementById('fk_tahun').style.display = 'block';
        } else if (mode === 'tahunan') {
            document.getElementById('fk_tahun').style.display = 'block';
        } else if (mode === 'rentang') {
            document.getElementById('fk_rentang_1').style.display = 'block';
            document.getElementById('fk_rentang_2').style.display = 'block';
        }
    }
    toggleFilterKinerja();

    // --- CHART LOGIC (AJAX SAFE) ---
    function renderKinerjaChart() {
        if (typeof Chart === 'undefined') return;

        const ctx = document.getElementById('performanceChart');
        if(ctx) {
            new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [
                        {
                            label: 'Member Baru',
                            data: <?= json_encode($chart_data_member) ?>,
                            backgroundColor: 'rgba(25, 135, 84, 0.7)',
                            borderColor: '#198754',
                            borderWidth: 1
                        },
                        {
                            label: 'Paket Terjual',
                            data: <?= json_encode($chart_data_paket) ?>,
                            backgroundColor: 'rgba(13, 110, 253, 0.7)',
                            borderColor: '#0d6efd',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    },
                    plugins: { legend: { position: 'top' } }
                }
            });
        }
    }

    // Lazy Load Chart.js
    if (typeof Chart === 'undefined') {
        var script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/chart.js";
        script.onload = renderKinerjaChart;
        document.head.appendChild(script);
    } else {
        renderKinerjaChart();
    }
</script>