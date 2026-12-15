<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php';</script>"; exit;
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

// --- 2. DATA CHART PAKET ---
$paket_labels = [];
$paket_data   = [];

// Query Paket
$q_prog = mysqli_query($conn, "SELECT p.nama_paket, COUNT(t.id_transaksi) as jumlah 
                               FROM master_paket p 
                               LEFT JOIN transaksi t ON p.id = t.paket_id AND DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                               GROUP BY p.id 
                               ORDER BY jumlah DESC");

while($p = mysqli_fetch_assoc($q_prog)) {
    $paket_labels[] = $p['nama_paket'];
    $paket_data[]   = $p['jumlah'];
}

// --- 3. [BARU] DATA CHART ITEM TERLARIS ---
$item_labels = [];
$item_data   = [];

// Query Item (Top 5)
$q_item = mysqli_query($conn, "SELECT td.nama_produk, SUM(td.qty) as total_qty
                               FROM transaksi_detail td
                               JOIN transaksi t ON td.id_transaksi = t.id_transaksi
                               WHERE td.jenis = 'Item' 
                               AND DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                               GROUP BY td.nama_produk
                               ORDER BY total_qty DESC
                               LIMIT 5"); // Ambil Top 5

while($i = mysqli_fetch_assoc($q_item)) {
    $item_labels[] = $i['nama_produk'];
    $item_data[]   = $i['total_qty'];
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-warning mb-0"><i class="fas fa-box-open me-2"></i>Laporan Program & Item</h3>
            <p class="text-muted small mb-0">Analisis penjualan paket membership & item produk terlaris.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Cetak</button>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="page" value="laporan_program">
                
                <div class="col-auto">
                    <label class="small fw-bold text-muted d-block">Mode Filter</label>
                    <select name="mode" id="mode_prog_filter" class="form-select form-select-sm" onchange="toggleFilterProgram()">
                        <option value="bulanan" <?= $filter_mode == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="harian" <?= $filter_mode == 'harian' ? 'selected' : '' ?>>Harian</option>
                        <option value="tahunan" <?= $filter_mode == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                        <option value="rentang" <?= $filter_mode == 'rentang' ? 'selected' : '' ?>>Rentang Tanggal</option>
                    </select>
                </div>

                <div class="col-auto filter-prog" id="fp_harian" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tanggal</label>
                    <input type="date" name="tgl" class="form-control form-control-sm" value="<?= $tgl_filter ?>">
                </div>

                <div class="col-auto filter-prog" id="fp_bulan" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <?php for($m=1; $m<=12; $m++){ 
                            $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                            echo "<option value='$b' ".($b==$bulan?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                        } ?>
                    </select>
                </div>

                <div class="col-auto filter-prog" id="fp_tahun" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for($t=date('Y'); $t>=2020; $t--){ echo "<option value='$t' ".($t==$tahun?'selected':'').">$t</option>"; } ?>
                    </select>
                </div>

                <div class="col-auto filter-prog" id="fp_rentang_1" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Dari</label>
                    <input type="date" name="rentang_1" class="form-control form-control-sm" value="<?= $rentang_1 ?>">
                </div>
                <div class="col-auto filter-prog" id="fp_rentang_2" style="display:none;">
                    <label class="small fw-bold text-muted d-block">Sampai</label>
                    <input type="date" name="rentang_2" class="form-control form-control-sm" value="<?= $rentang_2 ?>">
                </div>

                <div class="col-auto align-self-end">
                    <button type="submit" class="btn btn-warning text-dark btn-sm px-3 fw-bold"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 d-flex justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark">Penjualan Paket Membership</h6>
                    <small class="text-muted"><?= $label_periode ?></small>
                </div>
                <div class="card-body">
                    <canvas id="paketBarChart" style="max-height: 250px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 d-flex justify-content-between">
                    <h6 class="fw-bold mb-0 text-dark">Top 5 Item Terlaris</h6>
                    <small class="text-muted"><?= $label_periode ?></small>
                </div>
                <div class="card-body">
                    <canvas id="itemBarChart" style="max-height: 250px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">Rincian Penjualan Paket</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-3">Nama Paket</th>
                                    <th class="text-center">Jml</th>
                                    <th class="text-end pe-3">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_detail = mysqli_query($conn, "SELECT p.nama_paket, COUNT(t.id_transaksi) as jumlah, SUM(t.total_bayar) as total_uang 
                                                                 FROM master_paket p 
                                                                 LEFT JOIN transaksi t ON p.id = t.paket_id AND DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                                                 GROUP BY p.id 
                                                                 ORDER BY jumlah DESC");
                                
                                $has_data = false;
                                while($pd = mysqli_fetch_assoc($q_detail)) {
                                    if($pd['jumlah'] > 0){
                                        $has_data = true;
                                        echo "<tr>
                                            <td class='px-3 fw-bold small'>".$pd['nama_paket']."</td>
                                            <td class='text-center'><span class='badge bg-warning text-dark rounded-pill'>".$pd['jumlah']."</span></td>
                                            <td class='text-end fw-bold text-success pe-3 small'>Rp ".number_format($pd['total_uang'], 0, ',', '.')."</td>
                                        </tr>";
                                    }
                                }
                                if(!$has_data) echo "<tr><td colspan='3' class='text-center py-4 text-muted small'>Tidak ada data.</td></tr>";
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-dark">Rincian Penjualan Item (Top 10)</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-3">Nama Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end pe-3">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_item_det = mysqli_query($conn, "SELECT td.nama_produk, SUM(td.qty) as total_qty, SUM(td.subtotal) as total_uang
                                                                   FROM transaksi_detail td
                                                                   JOIN transaksi t ON td.id_transaksi = t.id_transaksi
                                                                   WHERE td.jenis = 'Item' 
                                                                   AND DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                                                   GROUP BY td.nama_produk
                                                                   ORDER BY total_qty DESC
                                                                   LIMIT 10");
                                
                                $has_item = false;
                                while($id = mysqli_fetch_assoc($q_item_det)) {
                                    $has_item = true;
                                    echo "<tr>
                                        <td class='px-3 fw-bold small'>".$id['nama_produk']."</td>
                                        <td class='text-center'><span class='badge bg-info text-dark rounded-pill'>".$id['total_qty']."</span></td>
                                        <td class='text-end fw-bold text-success pe-3 small'>Rp ".number_format($id['total_uang'], 0, ',', '.')."</td>
                                    </tr>";
                                }
                                if(!$has_item) echo "<tr><td colspan='3' class='text-center py-4 text-muted small'>Tidak ada data.</td></tr>";
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // --- UI LOGIC ---
    function toggleFilterProgram() {
        const mode = document.getElementById('mode_prog_filter').value;
        ['fp_harian', 'fp_bulan', 'fp_tahun', 'fp_rentang_1', 'fp_rentang_2'].forEach(id => {
            document.getElementById(id).style.display = 'none';
        });

        if (mode === 'harian') {
            document.getElementById('fp_harian').style.display = 'block';
        } else if (mode === 'bulanan') {
            document.getElementById('fp_bulan').style.display = 'block';
            document.getElementById('fp_tahun').style.display = 'block';
        } else if (mode === 'tahunan') {
            document.getElementById('fp_tahun').style.display = 'block';
        } else if (mode === 'rentang') {
            document.getElementById('fp_rentang_1').style.display = 'block';
            document.getElementById('fp_rentang_2').style.display = 'block';
        }
    }
    toggleFilterProgram();

    // --- CHART LOGIC (AJAX SAFE) ---
    function renderProgramCharts() {
        if (typeof Chart === 'undefined') return;

        // 1. CHART PAKET (Bar)
        const barCtx = document.getElementById('paketBarChart');
        if(barCtx) {
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($paket_labels) ?>,
                    datasets: [{ label: 'Paket Terjual', data: <?= json_encode($paket_data) ?>, backgroundColor: '#ffc107', borderRadius: 5 }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        }

        // 2. [BARU] CHART ITEM (Bar Horizontal)
        const itemCtx = document.getElementById('itemBarChart');
        if(itemCtx) {
            new Chart(itemCtx, {
                type: 'bar', // Bisa ganti 'bar' biasa jika mau vertikal
                data: {
                    labels: <?= json_encode($item_labels) ?>,
                    datasets: [{ 
                        label: 'Qty Terjual', 
                        data: <?= json_encode($item_data) ?>, 
                        backgroundColor: '#0dcaf0', 
                        borderRadius: 5,
                        borderColor: '#0aa2c0',
                        borderWidth: 1
                    }]
                },
                options: { 
                    indexAxis: 'y', // Membuat bar menjadi horizontal agar nama produk panjang terbaca
                    responsive: true, 
                    maintainAspectRatio: false,
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } 
                }
            });
        }
    }

    if (typeof Chart === 'undefined') {
        var script = document.createElement('script');
        script.src = "https://cdn.jsdelivr.net/npm/chart.js";
        script.onload = renderProgramCharts;
        document.head.appendChild(script);
    } else {
        renderProgramCharts();
    }
</script>