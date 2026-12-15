<?php
// Proteksi: Hapus session_start jika sudah ada di index
if (!isset($conn)) { include "../config/koneksi.php"; }

// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

// =============================================================================
// 1. LOGIKA FILTER DINAMIS
// =============================================================================
$jenis_filter = $_GET['jenis'] ?? 'bulanan'; // bulanan, harian, rentang
$tahun_pilih  = $_GET['tahun'] ?? date('Y');
$bulan_pilih  = $_GET['bulan'] ?? date('m');
$tgl_awal     = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir    = $_GET['tgl_akhir'] ?? date('Y-m-d');

$today = date('Y-m-d');

// Judul Grafik Default
$chart_title = "Statistik Member";
$chart_labels = [];
$chart_data   = [];
$total_periode_ini = 0;

// LOGIKA DATA CHART BERDASARKAN FILTER
if ($jenis_filter == 'bulanan') {
    // --- MODE BULANAN (Jan - Des pada Tahun X) ---
    $chart_title = "Trend Member Baru Tahun $tahun_pilih";
    for ($i = 1; $i <= 12; $i++) {
        $bln_angka = str_pad($i, 2, '0', STR_PAD_LEFT);
        $chart_labels[] = date('M', mktime(0, 0, 0, $i, 10)); // Label Jan, Feb...
        
        $q_c = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE DATE_FORMAT(tgl_daftar, '%Y-%m') = '$tahun_pilih-$bln_angka'");
        $d_c = mysqli_fetch_assoc($q_c);
        $jml = $d_c['total'] ?? 0;
        $chart_data[] = $jml;
        $total_periode_ini += $jml;
    }

} elseif ($jenis_filter == 'harian') {
    // --- MODE HARIAN (Tgl 1 - 31 pada Bulan X Tahun Y) ---
    $nama_bulan = date('F', mktime(0, 0, 0, $bulan_pilih, 10));
    $chart_title = "Trend Member Harian: $nama_bulan $tahun_pilih";
    $jml_hari = cal_days_in_month(CAL_GREGORIAN, $bulan_pilih, $tahun_pilih);

    for ($i = 1; $i <= $jml_hari; $i++) {
        $tgl_angka = str_pad($i, 2, '0', STR_PAD_LEFT);
        $full_date = "$tahun_pilih-$bulan_pilih-$tgl_angka";
        $chart_labels[] = $i; // Label 1, 2, 3...
        
        $q_c = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE DATE(tgl_daftar) = '$full_date'");
        $d_c = mysqli_fetch_assoc($q_c);
        $jml = $d_c['total'] ?? 0;
        $chart_data[] = $jml;
        $total_periode_ini += $jml;
    }

} elseif ($jenis_filter == 'rentang') {
    // --- MODE RENTANG TANGGAL (Start - End) ---
    $chart_title = "Trend Member: " . date('d M', strtotime($tgl_awal)) . " s/d " . date('d M Y', strtotime($tgl_akhir));
    
    $start = new DateTime($tgl_awal);
    $end   = new DateTime($tgl_akhir);
    $end->modify('+1 day'); // Agar tgl akhir terhitung
    $period = new DatePeriod($start, new DateInterval('P1D'), $end);

    foreach ($period as $dt) {
        $curr_date = $dt->format("Y-m-d");
        $chart_labels[] = $dt->format("d M"); // Label 01 Jan, 02 Jan...
        
        $q_c = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE DATE(tgl_daftar) = '$curr_date'");
        $d_c = mysqli_fetch_assoc($q_c);
        $jml = $d_c['total'] ?? 0;
        $chart_data[] = $jml;
        $total_periode_ini += $jml;
    }
}

// 2. QUERY STATISTIK UMUM (SNAPSHOT SAAT INI)
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM members");
$d_total = mysqli_fetch_assoc($q_total);

$q_active = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE tgl_expired >= '$today'");
$d_active = mysqli_fetch_assoc($q_active);

$q_expired = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE tgl_expired < '$today' OR tgl_expired IS NULL");
$d_expired = mysqli_fetch_assoc($q_expired);
?>

<div class="container-fluid">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="laporan_membership">
                
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">Jenis Filter</label>
                    <select name="jenis" id="jenis_filter" class="form-select form-select-sm" onchange="toggleFilter()">
                        <option value="bulanan" <?= $jenis_filter == 'bulanan' ? 'selected' : '' ?>>Bulanan (Per Tahun)</option>
                        <option value="harian" <?= $jenis_filter == 'harian' ? 'selected' : '' ?>>Harian (Per Bulan)</option>
                        <option value="rentang" <?= $jenis_filter == 'rentang' ? 'selected' : '' ?>>Rentang Tanggal</option>
                    </select>
                </div>

                <div class="col-md-2 filter-group" id="box_tahun">
                    <label class="small fw-bold text-muted">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for($y=date('Y'); $y>=2023; $y--): ?>
                            <option value="<?= $y ?>" <?= ($y == $tahun_pilih) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-2 filter-group" id="box_bulan" style="display:none;">
                    <label class="small fw-bold text-muted">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <?php 
                        $nama_bln = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
                        for($i=1; $i<=12; $i++): 
                            $v = str_pad($i, 2, '0', STR_PAD_LEFT);
                        ?>
                            <option value="<?= $v ?>" <?= ($v == $bulan_pilih) ? 'selected' : '' ?>><?= $nama_bln[$i-1] ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-2 filter-group" id="box_awal" style="display:none;">
                    <label class="small fw-bold text-muted">Dari</label>
                    <input type="date" name="tgl_awal" class="form-control form-control-sm" value="<?= $tgl_awal ?>">
                </div>
                <div class="col-md-2 filter-group" id="box_akhir" style="display:none;">
                    <label class="small fw-bold text-muted">Sampai</label>
                    <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?= $tgl_akhir ?>">
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold"><i class="fas fa-filter me-1"></i> Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <small class="text-muted fw-bold text-uppercase">Total Member (All)</small>
                    <h2 class="fw-bold text-primary mb-0"><?= number_format($d_total['total']) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <small class="text-muted fw-bold text-uppercase">Status Aktif</small>
                    <h2 class="fw-bold text-success mb-0"><?= number_format($d_active['total']) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <small class="text-muted fw-bold text-uppercase">Expired</small>
                    <h2 class="fw-bold text-danger mb-0"><?= number_format($d_expired['total']) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info bg-info bg-opacity-10">
                <div class="card-body">
                    <small class="text-dark fw-bold text-uppercase">Baru (Periode Ini)</small>
                    <h2 class="fw-bold text-info mb-0">+<?= number_format($total_periode_ini) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-chart-line me-2"></i><?= $chart_title ?></h6>
                </div>
                <div class="card-body">
                    <canvas id="membershipLineChart" style="max-height: 350px;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-chart-pie me-2"></i>Rasio Status Member</h6>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <div style="width: 100%; max-width: 280px;">
                        <canvas id="statusDoughnutChart"></canvas>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 text-center pb-4">
                    <small class="text-muted">Perbandingan Total Aktif vs Expired</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="fas fa-history me-2"></i>10 Member Terdaftar Terakhir</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">ID Member</th>
                            <th>Nama Lengkap</th>
                            <th>Tgl Daftar</th>
                            <th>Paket Awal</th>
                            <th>Status Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q_list = mysqli_query($conn, "SELECT m.*, 
                                (SELECT p.nama_paket FROM transaksi t JOIN master_paket p ON t.paket_id = p.id WHERE t.member_id = m.member_id ORDER BY t.id_transaksi ASC LIMIT 1) as paket_awal 
                                FROM members m ORDER BY m.id DESC LIMIT 10");
                        
                        if($q_list && mysqli_num_rows($q_list) > 0) {
                            while($row = mysqli_fetch_assoc($q_list)) {
                                $status_badge = ($row['tgl_expired'] >= $today) 
                                    ? '<span class="badge bg-success">Aktif</span>' 
                                    : '<span class="badge bg-danger">Expired</span>';
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold text-primary"><?= $row['member_id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php $foto = !empty($row['foto']) && file_exists('assets/img/members/'.$row['foto']) ? 'assets/img/members/'.$row['foto'] : 'assets/img/default.png'; ?>
                                    <img src="<?= $foto ?>" class="rounded-circle me-2" width="30" height="30" style="object-fit:cover">
                                    <?= $row['nama'] ?>
                                </div>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['tgl_daftar'])) ?></td>
                            <td><?= $row['paket_awal'] ?? '-' ?></td>
                            <td><?= $status_badge ?></td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4 text-muted'>Belum ada data member.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // --- UI LOGIC: SHOW/HIDE FILTER ---
    function toggleFilter() {
        const jenis = document.getElementById('jenis_filter').value;
        const boxTahun = document.getElementById('box_tahun');
        const boxBulan = document.getElementById('box_bulan');
        const boxAwal = document.getElementById('box_awal');
        const boxAkhir = document.getElementById('box_akhir');

        // Reset display
        boxTahun.style.display = 'none';
        boxBulan.style.display = 'none';
        boxAwal.style.display = 'none';
        boxAkhir.style.display = 'none';

        if (jenis === 'bulanan') {
            boxTahun.style.display = 'block';
        } else if (jenis === 'harian') {
            boxTahun.style.display = 'block';
            boxBulan.style.display = 'block';
        } else if (jenis === 'rentang') {
            boxAwal.style.display = 'block';
            boxAkhir.style.display = 'block';
        }
    }
    // Jalankan saat load pertama kali
    toggleFilter();

    // --- CHART RENDERING ---
    function renderMembershipCharts() {
        if (typeof Chart === 'undefined') return;

        // 1. Line Chart (Trend)
        const lineCtx = document.getElementById('membershipLineChart');
        if (lineCtx) {
            new Chart(lineCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'Member Baru',
                        data: <?= json_encode($chart_data) ?>,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        pointRadius: 4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#0d6efd'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { intersect: false, mode: 'index' }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { borderDash: [2, 4] }, ticks: { stepSize: 1 } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // 2. Doughnut Chart (Status)
        const doughnutCtx = document.getElementById('statusDoughnutChart');
        if (doughnutCtx) {
            new Chart(doughnutCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Aktif', 'Expired'],
                    datasets: [{
                        data: [<?= $d_active['total'] ?>, <?= $d_expired['total'] ?>],
                        backgroundColor: ['#198754', '#dc3545'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                    },
                    cutout: '70%'
                }
            });
        }
    }

    // Lazy Load Chart.js
    if (typeof Chart === 'undefined') {
        var script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/chart.js";
        script.onload = renderMembershipCharts;
        document.head.appendChild(script);
    } else {
        renderMembershipCharts();
    }
</script>