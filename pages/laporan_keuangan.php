<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

date_default_timezone_set('Asia/Jakarta');

// --- 1. FILTER PERIODE ---
$filter_mode = isset($_GET['mode']) ? $_GET['mode'] : 'bulanan';
$tgl_awal    = "";
$tgl_akhir   = "";
$label_periode = "";

// Nilai Default untuk Form
$tgl_filter = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d');
$bulan      = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun      = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$rentang_1  = isset($_GET['rentang_1']) ? $_GET['rentang_1'] : date('Y-m-01');
$rentang_2  = isset($_GET['rentang_2']) ? $_GET['rentang_2'] : date('Y-m-d');

if ($filter_mode == 'harian') {
    $tgl_awal     = $tgl_filter;
    $tgl_akhir    = $tgl_filter;
    $label_periode = "Harian: " . date('d F Y', strtotime($tgl_filter));

} elseif ($filter_mode == 'bulanan') {
    $tgl_awal     = "$tahun-$bulan-01";
    $tgl_akhir    = date('Y-m-t', strtotime($tgl_awal));
    $label_periode = "Bulan: " . date('F Y', strtotime($tgl_awal));

} elseif ($filter_mode == 'tahunan') {
    $tgl_awal     = "$tahun-01-01";
    $tgl_akhir    = "$tahun-12-31";
    $label_periode = "Tahun: $tahun";

} elseif ($filter_mode == 'rentang') {
    $tgl_awal     = $rentang_1;
    $tgl_akhir    = $rentang_2;
    $label_periode = "Periode: " . date('d/m/Y', strtotime($tgl_awal)) . " s/d " . date('d/m/Y', strtotime($tgl_akhir));
}

// --- 2. HITUNG PEMASUKAN (OMZET TOTAL & RINCIANNYA) ---
$q_uang = mysqli_query($conn, "SELECT 
                                SUM(total_bayar) as omzet, 
                                SUM(biaya_admin) as total_admin,
                                SUM(biaya_tambahan) as total_tambahan,
                                SUM(diskon) as total_diskon,
                                COUNT(*) as jml_trx 
                               FROM transaksi 
                               WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");

if (!$q_uang) {
    $omzet = 0; $total_admin = 0; $total_tambahan = 0; $total_diskon = 0; $trx = 0;
} else {
    $d_uang = mysqli_fetch_assoc($q_uang);
    $omzet          = $d_uang['omzet'] ?? 0;
    $total_admin    = $d_uang['total_admin'] ?? 0;
    $total_tambahan = $d_uang['total_tambahan'] ?? 0;
    $total_diskon   = $d_uang['total_diskon'] ?? 0;
    $trx            = $d_uang['jml_trx'] ?? 0;
}

// Hitung Gross (Murni Harga Produk)
$total_gross_produk = $omzet - $total_admin - $total_tambahan + $total_diskon;

// --- 2.1. ANALISA PELANGGAN (MEMBER vs NON-MEMBER) ---
$cek_kolom = mysqli_query($conn, "SHOW COLUMNS FROM transaksi LIKE 'non_member_id'");
$has_non_member = (mysqli_num_rows($cek_kolom) > 0);

if ($has_non_member) {
    $sql_analisa = "SELECT 
                        SUM(CASE WHEN member_id IS NOT NULL AND member_id != '' THEN total_bayar ELSE 0 END) as total_member,
                        SUM(CASE WHEN non_member_id IS NOT NULL AND non_member_id > 0 THEN total_bayar ELSE 0 END) as total_non_member
                    FROM transaksi 
                    WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
} else {
    $sql_analisa = "SELECT SUM(total_bayar) as total_member, 0 as total_non_member FROM transaksi WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
}

$q_analisa = mysqli_query($conn, $sql_analisa);
$d_analisa = ($q_analisa) ? mysqli_fetch_assoc($q_analisa) : ['total_member'=>0, 'total_non_member'=>0];
$inc_member     = $d_analisa['total_member'] ?? 0;
$inc_non_member = $d_analisa['total_non_member'] ?? 0;

// --- 2.2. ANALISA PRODUK (PAKET vs ITEM) ---
$sql_prod = "SELECT 
                SUM(CASE WHEN td.jenis = 'Paket' THEN td.subtotal ELSE 0 END) as total_paket,
                SUM(CASE WHEN td.jenis = 'Item' THEN td.subtotal ELSE 0 END) as total_item
             FROM transaksi_detail td
             JOIN transaksi t ON td.id_transaksi = t.id_transaksi
             WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
$q_prod = mysqli_query($conn, $sql_prod);
$d_prod = ($q_prod) ? mysqli_fetch_assoc($q_prod) : ['total_paket'=>0, 'total_item'=>0];
$inc_paket = $d_prod['total_paket'] ?? 0;
$inc_item  = $d_prod['total_item'] ?? 0;


// --- 3. HITUNG ESTIMASI PENGELUARAN ---
// A. Gaji Pokok & Tunjangan (Fixed Cost)
$q_gaji = mysqli_query($conn, "SELECT SUM(mj.gaji_pokok + mj.tunjangan) as total_fixed 
                               FROM users u 
                               JOIN master_jabatan mj ON u.id_jabatan = mj.id 
                               WHERE u.role != 'Member'");
$d_gaji = ($q_gaji) ? mysqli_fetch_assoc($q_gaji) : ['total_fixed'=>0];
$total_fixed_monthly = $d_gaji['total_fixed'] ?? 0;

$jml_hari = (strtotime($tgl_akhir) - strtotime($tgl_awal)) / (60 * 60 * 24) + 1;
if ($filter_mode == 'bulanan') {
    $est_gaji_periode = $total_fixed_monthly;
} elseif ($filter_mode == 'tahunan') {
    $est_gaji_periode = $total_fixed_monthly * 12;
} else {
    $est_gaji_periode = ($total_fixed_monthly / 30) * $jml_hari;
}

// B. Komisi Trainer
$q_komisi = mysqli_query($conn, "SELECT td.base_komisi, td.persentase_komisi_saat_ini 
                                 FROM transaksi_detail td
                                 JOIN transaksi t ON td.id_transaksi = t.id_transaksi
                                 WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                 AND (td.trainer_pt_id IS NOT NULL OR td.trainer_kelas_id IS NOT NULL)");
$total_komisi_keluar = 0;

$q_set = mysqli_query($conn, "SELECT persen_komisi_pt FROM setting_gaji LIMIT 1");
$d_set = ($q_set) ? mysqli_fetch_assoc($q_set) : ['persen_komisi_pt'=>0];
$persen_global = $d_set['persen_komisi_pt'] ?? 0;

if ($q_komisi) {
    while($rk = mysqli_fetch_assoc($q_komisi)){
        $base   = $rk['base_komisi'];
        $persen = ($rk['persentase_komisi_saat_ini'] > 0) ? $rk['persentase_komisi_saat_ini'] : $persen_global;
        $komisi_item = $base * ($persen / 100);
        $total_komisi_keluar += $komisi_item;
    }
}

// C. Bonus & Reward
$q_bonus = mysqli_query($conn, "SELECT SUM(nominal) as total FROM bonus_karyawan WHERE DATE(created_at) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_bonus = ($q_bonus) ? mysqli_fetch_assoc($q_bonus) : ['total'=>0];
$total_bonus = $d_bonus['total'] ?? 0;

$q_reward = mysqli_query($conn, "SELECT SUM(nominal) as total FROM reward_klaim WHERE status = 'Approved' AND DATE(tgl_klaim) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_reward = ($q_reward) ? mysqli_fetch_assoc($q_reward) : ['total'=>0];
$total_reward = $d_reward['total'] ?? 0;

// TOTAL PENGELUARAN & PROFIT
$total_pengeluaran = $est_gaji_periode + $total_komisi_keluar + $total_bonus + $total_reward;
$profit_bersih = $omzet - $total_pengeluaran;
$margin_profit = ($omzet > 0) ? ($profit_bersih / $omzet) * 100 : 0;


// =================================================================================
// 4. PERSIAPAN DATA GRAFIK
// =================================================================================
$chart_labels = [];
$chart_data   = [];
$chart_title  = "";

if ($filter_mode == 'harian') {
    $chart_title = "Trend Pemasukan per Jam (" . date('d M Y', strtotime($tgl_awal)) . ")";
    // Query Group by Hour
    $q_chart = mysqli_query($conn, "SELECT HOUR(tgl_bayar) as jam, SUM(total_bayar) as total 
                                    FROM transaksi 
                                    WHERE DATE(tgl_bayar) = '$tgl_awal' 
                                    GROUP BY HOUR(tgl_bayar)");
    $temp_data = [];
    while($r = mysqli_fetch_assoc($q_chart)) { $temp_data[$r['jam']] = $r['total']; }
    
    // Loop Jam Operasional (misal 07:00 - 22:00)
    for ($i=7; $i<=22; $i++) {
        $chart_labels[] = str_pad($i, 2, '0', STR_PAD_LEFT) . ":00";
        $chart_data[]   = $temp_data[$i] ?? 0;
    }

} elseif ($filter_mode == 'bulanan' || $filter_mode == 'rentang') {
    $chart_title = "Trend Pemasukan Harian";
    // Query Group by Date
    $q_chart = mysqli_query($conn, "SELECT DATE(tgl_bayar) as tgl, SUM(total_bayar) as total 
                                    FROM transaksi 
                                    WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir' 
                                    GROUP BY DATE(tgl_bayar)");
    $temp_data = [];
    while($r = mysqli_fetch_assoc($q_chart)) { $temp_data[$r['tgl']] = $r['total']; }
    
    // Loop Range Tanggal
    $period = new DatePeriod(new DateTime($tgl_awal), new DateInterval('P1D'), (new DateTime($tgl_akhir))->modify('+1 day'));
    foreach ($period as $date) {
        $cur_date = $date->format("Y-m-d");
        $chart_labels[] = $date->format("d M"); // Format Label: 01 Jan
        $chart_data[]   = $temp_data[$cur_date] ?? 0;
    }

} elseif ($filter_mode == 'tahunan') {
    $chart_title = "Trend Pemasukan Bulanan ($tahun)";
    // Query Group by Month
    $q_chart = mysqli_query($conn, "SELECT MONTH(tgl_bayar) as bln, SUM(total_bayar) as total 
                                    FROM transaksi 
                                    WHERE YEAR(tgl_bayar) = '$tahun' 
                                    GROUP BY MONTH(tgl_bayar)");
    $temp_data = [];
    while($r = mysqli_fetch_assoc($q_chart)) { $temp_data[$r['bln']] = $r['total']; }
    
    $nama_bln_ind = ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Ags","Sep","Okt","Nov","Des"];
    for ($i=1; $i<=12; $i++) {
        $chart_labels[] = $nama_bln_ind[$i-1];
        $chart_data[]   = $temp_data[$i] ?? 0;
    }
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-success mb-0"><i class="fas fa-wallet me-2"></i>Laporan Keuangan</h3>
            <p class="text-muted small mb-0">Rekapitulasi pendapatan, biaya admin, diskon & estimasi profit.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Cetak</button>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="page" value="laporan_keuangan">
                
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block">Mode Filter</label>
                    <select name="mode" id="mode_filter" class="form-select form-select-sm" onchange="toggleFilterKeuangan()">
                        <option value="bulanan" <?= $filter_mode == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="harian" <?= $filter_mode == 'harian' ? 'selected' : '' ?>>Harian</option>
                        <option value="tahunan" <?= $filter_mode == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                        <option value="rentang" <?= $filter_mode == 'rentang' ? 'selected' : '' ?>>Rentang Tanggal</option>
                    </select>
                </div>

                <div class="col-auto filter-group" id="f_harian" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tanggal</label>
                    <input type="date" name="tgl" class="form-control form-control-sm" value="<?= $tgl_filter ?>">
                </div>

                <div class="col-auto filter-group" id="f_bulan" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <?php 
                        $nama_bln = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
                        for($m=1; $m<=12; $m++){ 
                            $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                            echo "<option value='$b' ".($b==$bulan?'selected':'').">".$nama_bln[$m-1]."</option>"; 
                        } 
                        ?>
                    </select>
                </div>

                <div class="col-auto filter-group" id="f_tahun" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for($t=date('Y'); $t>=2020; $t--){ echo "<option value='$t' ".($t==$tahun?'selected':'').">$t</option>"; } ?>
                    </select>
                </div>

                <div class="col-auto filter-group" id="f_rentang_1" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Dari</label>
                    <input type="date" name="rentang_1" class="form-control form-control-sm" value="<?= $rentang_1 ?>">
                </div>
                <div class="col-auto filter-group" id="f_rentang_2" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Sampai</label>
                    <input type="date" name="rentang_2" class="form-control form-control-sm" value="<?= $rentang_2 ?>">
                </div>

                <div class="col-auto align-self-end">
                    <button type="submit" class="btn btn-success btn-sm px-3 fw-bold"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-white-50 text-uppercase mb-0">Total Pemasukan (Net)</h6>
                        <i class="fas fa-arrow-down fa-2x text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($omzet, 0, ',', '.') ?></h3>
                    <small class="text-white-50"><?= number_format($trx) ?> Transaksi</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-danger text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-white-50 text-uppercase mb-0">Estimasi Pengeluaran</h6>
                        <i class="fas fa-arrow-up fa-2x text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h3>
                    <small class="text-white-50">Gaji, Komisi, Bonus, Reward</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-white-50 text-uppercase mb-0">Profit Bersih</h6>
                        <i class="fas fa-chart-line fa-2x text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($profit_bersih, 0, ',', '.') ?></h3>
                    <small class="text-white-50">Margin: <?= number_format($margin_profit, 1) ?>%</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-line me-2 text-primary"></i><?= $chart_title ?></h6>
        </div>
        <div class="card-body">
            <div style="height: 300px;">
                <canvas id="financialChart"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold"><i class="fas fa-calculator me-2 text-info"></i>Breakdown Komponen Pemasukan</div>
                <div class="card-body p-0">
                    <div class="row g-0 text-center">
                        <div class="col-md-3 p-3 border-end">
                            <small class="text-muted fw-bold d-block text-uppercase">Penjualan Produk (Gross)</small>
                            <span class="fw-bold text-dark fs-5">Rp <?= number_format($total_gross_produk, 0, ',', '.') ?></span>
                        </div>
                        <div class="col-md-3 p-3 border-end">
                            <small class="text-muted fw-bold d-block text-uppercase">Total Biaya Admin</small>
                            <span class="fw-bold text-primary fs-5">+ Rp <?= number_format($total_admin, 0, ',', '.') ?></span>
                        </div>
                        <div class="col-md-3 p-3 border-end">
                            <small class="text-muted fw-bold d-block text-uppercase">Biaya Tambahan</small>
                            <span class="fw-bold text-primary fs-5">+ Rp <?= number_format($total_tambahan, 0, ',', '.') ?></span>
                        </div>
                        <div class="col-md-3 p-3">
                            <small class="text-muted fw-bold d-block text-uppercase">Total Diskon Diberikan</small>
                            <span class="fw-bold text-danger fs-5">- Rp <?= number_format($total_diskon, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light text-center">
                    <small class="text-muted">Rumus: Omzet = (Gross Produk + Admin + Biaya Tambahan) - Diskon</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold"><i class="fas fa-users me-2 text-secondary"></i>Pendapatan Berdasarkan Pelanggan</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">Kategori</th>
                                <th class="text-end pe-3">Nominal</th>
                                <th class="text-end pe-3" width="20%">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="ps-3">Member Tetap</td>
                                <td class="text-end pe-3 fw-bold text-dark">Rp <?= number_format($inc_member, 0, ',', '.') ?></td>
                                <td class="text-end pe-3 text-muted"><?= ($omzet > 0) ? round(($inc_member / $omzet) * 100, 1) : 0 ?>%</td>
                            </tr>
                            <tr>
                                <td class="ps-3">Non-Member / Tamu</td>
                                <td class="text-end pe-3 fw-bold text-dark">Rp <?= number_format($inc_non_member, 0, ',', '.') ?></td>
                                <td class="text-end pe-3 text-muted"><?= ($omzet > 0) ? round(($inc_non_member / $omzet) * 100, 1) : 0 ?>%</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <td class="ps-3 fw-bold">Total</td>
                                <td class="text-end pe-3 fw-bold text-success">Rp <?= number_format($omzet, 0, ',', '.') ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold"><i class="fas fa-box me-2 text-warning"></i>Pendapatan Berdasarkan Produk</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">Kategori</th>
                                <th class="text-end pe-3">Nominal</th>
                                <th class="text-end pe-3" width="20%">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="ps-3">Paket Membership & Sesi</td>
                                <td class="text-end pe-3 fw-bold text-dark">Rp <?= number_format($inc_paket, 0, ',', '.') ?></td>
                                <td class="text-end pe-3 text-muted"><?= ($omzet > 0) ? round(($inc_paket / $omzet) * 100, 1) : 0 ?>%</td>
                            </tr>
                            <tr>
                                <td class="ps-3">Penjualan Item / Produk</td>
                                <td class="text-end pe-3 fw-bold text-dark">Rp <?= number_format($inc_item, 0, ',', '.') ?></td>
                                <td class="text-end pe-3 text-muted"><?= ($omzet > 0) ? round(($inc_item / $omzet) * 100, 1) : 0 ?>%</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <td class="ps-3 fw-bold">Total (Gross)</td>
                                <td class="text-end pe-3 fw-bold text-success">Rp <?= number_format($inc_paket + $inc_item, 0, ',', '.') ?></td>
                                <td class="text-end pe-3 small text-muted">*Exclude Admin/Diskon</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark">Rincian Transaksi Pemasukan - <span class="text-primary"><?= $label_periode ?></span></h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-3 py-3" width="5%">No</th>
                            <th width="15%">Tanggal</th>
                            <th width="20%">Pelanggan</th>
                            <th>Rincian Item</th>
                            <th class="text-center">Biaya Lain</th>
                            <th class="text-center">Diskon</th>
                            <th class="text-end pe-3">Total Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $sql_trx = mysqli_query($conn, "SELECT t.*, t.biaya_tambahan,
                                                               m.nama as nama_member, 
                                                               nm.nama as nama_non_member,
                                                               GROUP_CONCAT(td.nama_produk SEPARATOR ', ') as list_produk
                                                        FROM transaksi t
                                                        LEFT JOIN members m ON t.member_id = m.member_id
                                                        LEFT JOIN non_members nm ON t.non_member_id = nm.id
                                                        LEFT JOIN transaksi_detail td ON t.id_transaksi = td.id_transaksi
                                                        WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                                        GROUP BY t.id_transaksi
                                                        ORDER BY t.tgl_bayar DESC");
                        
                        if($sql_trx && mysqli_num_rows($sql_trx) > 0) {
                            while($r = mysqli_fetch_assoc($sql_trx)) {
                                $nama_pelanggan = !empty($r['nama_member']) ? $r['nama_member'] : ($r['nama_non_member'] ?? 'Tamu Umum');
                                $tipe_pelanggan = !empty($r['nama_member']) ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle badge-sm">Member</span>' : '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle badge-sm">Non-Member</span>';
                                
                                $produk_display = $r['list_produk'];
                                if(empty($produk_display)) { $produk_display = "Paket ID: " . $r['paket_id']; }
                                $produk_display = mb_strimwidth($produk_display, 0, 50, "...");
                                
                                $biaya_lain_display = "-";
                                $b_admin = $r['biaya_admin'] ?? 0;
                                $b_extra = $r['biaya_tambahan'] ?? 0;
                                
                                if($b_admin > 0 || $b_extra > 0){
                                    $biaya_lain_display = "";
                                    if($b_admin > 0) $biaya_lain_display .= "<div class='text-primary small'>Adm: +".number_format($b_admin)."</div>";
                                    if($b_extra > 0) $biaya_lain_display .= "<div class='text-primary small'>Add: +".number_format($b_extra)."</div>";
                                }

                                $diskon_display = ($r['diskon'] > 0) ? "<span class='text-danger fw-bold small'>-".number_format($r['diskon'])."</span>" : "-";

                                echo "<tr>
                                    <td class='px-3'>".$no++."</td>
                                    <td><span class='fw-bold'>".date('d/m/Y', strtotime($r['tgl_bayar']))."</span><br><small class='text-muted'>".date('H:i', strtotime($r['tgl_bayar']))."</small></td>
                                    <td><div class='fw-bold text-dark'>".$nama_pelanggan."</div>$tipe_pelanggan</td>
                                    <td><small class='text-muted'>".$produk_display."</small></td>
                                    <td class='text-center'>$biaya_lain_display</td>
                                    <td class='text-center'>$diskon_display</td>
                                    <td class='text-end fw-bold text-success pe-3'>Rp ".number_format($r['total_bayar'], 0, ',', '.')."</td>
                                </tr>";
                            }
                        } else { 
                            echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Tidak ada data transaksi pada periode ini.</td></tr>"; 
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleFilterKeuangan() {
        const mode = document.getElementById('mode_filter').value;
        ['f_harian', 'f_bulan', 'f_tahun', 'f_rentang_1', 'f_rentang_2'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });

        if (mode === 'harian') {
            document.getElementById('f_harian').style.display = 'block';
        } else if (mode === 'bulanan') {
            document.getElementById('f_bulan').style.display = 'block';
            document.getElementById('f_tahun').style.display = 'block';
        } else if (mode === 'tahunan') {
            document.getElementById('f_tahun').style.display = 'block';
        } else if (mode === 'rentang') {
            document.getElementById('f_rentang_1').style.display = 'block';
            document.getElementById('f_rentang_2').style.display = 'block';
        }
    }
    toggleFilterKeuangan();

    // --- LAZY LOAD CHART.JS & RENDER CHART ---
    function renderFinancialChart() {
        if (typeof Chart === 'undefined') return;

        const ctx = document.getElementById('financialChart');
        if (ctx) {
            new Chart(ctx.getContext('2d'), {
                type: 'line', // Menggunakan Line Chart untuk Trend
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'Total Pemasukan (Rp)',
                        data: <?= json_encode($chart_data) ?>,
                        backgroundColor: 'rgba(25, 135, 84, 0.2)',
                        borderColor: '#198754',
                        borderWidth: 2,
                        pointBackgroundColor: '#198754',
                        pointRadius: 3,
                        fill: true,
                        tension: 0.3 // Membuat garis sedikit melengkung (smooth)
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    // Cek apakah Chart.js sudah ada, jika belum load dari CDN
    if (typeof Chart === 'undefined') {
        var script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/chart.js";
        script.onload = renderFinancialChart;
        document.head.appendChild(script);
    } else {
        renderFinancialChart();
    }
</script>