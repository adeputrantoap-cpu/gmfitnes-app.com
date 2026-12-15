<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

// Set Timezone
date_default_timezone_set('Asia/Jakarta');

// --- 1. MENENTUKAN PERIODE FILTER ---
$filter_mode = isset($_GET['mode']) ? $_GET['mode'] : 'bulanan'; // harian, bulanan, tahunan
$tgl_awal    = "";
$tgl_akhir   = "";
$label_periode = "";

if ($filter_mode == 'harian') {
    $tgl_filter = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d');
    $tgl_awal   = $tgl_filter;
    $tgl_akhir  = $tgl_filter;
    $label_periode = "Harian: " . date('d F Y', strtotime($tgl_filter));
} 
elseif ($filter_mode == 'bulanan') {
    $bulan   = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
    $tahun   = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
    $tgl_awal  = "$tahun-$bulan-01";
    $tgl_akhir = date('Y-m-t', strtotime($tgl_awal));
    $label_periode = "Bulan: " . date('F Y', strtotime($tgl_awal));
} 
elseif ($filter_mode == 'tahunan') {
    $tahun   = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
    $tgl_awal  = "$tahun-01-01";
    $tgl_akhir = "$tahun-12-31";
    $label_periode = "Tahun: $tahun";
}

// --- 2. QUERY DATA KEUANGAN ---
// Total Pemasukan (Total Bayar)
$q_uang = mysqli_query($conn, "SELECT SUM(total_bayar) as omzet, COUNT(*) as jml_trx FROM transaksi WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_uang = mysqli_fetch_assoc($q_uang);
$omzet  = $d_uang['omzet'] ?? 0;
$trx    = $d_uang['jml_trx'] ?? 0;

// Total Diskon Diberikan
$q_disc = mysqli_query($conn, "SELECT SUM(diskon) as total_diskon FROM transaksi WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_disc = mysqli_fetch_assoc($q_disc);
$diskon = $d_disc['total_diskon'] ?? 0;

// --- 3. QUERY DATA MEMBER ---
// Member Baru Daftar di periode ini
$q_new = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE DATE(tgl_daftar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
$d_new = mysqli_fetch_assoc($q_new);
$member_baru = $d_new['total'] ?? 0;

// Member Aktif & Tidak Aktif (Status Saat Ini - Snapshot)
// Note: Ini status realtime, bukan historical.
$q_stat = mysqli_query($conn, "SELECT 
    SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) as aktif,
    SUM(CASE WHEN status = 'Tidak Aktif' THEN 1 ELSE 0 END) as non_aktif
    FROM members");
$d_stat = mysqli_fetch_assoc($q_stat);
$mem_aktif = $d_stat['aktif'] ?? 0;
$mem_mati  = $d_stat['non_aktif'] ?? 0;
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-0"><i class="fas fa-chart-line me-2"></i>Laporan & Statistik</h3>
            <p class="text-muted small mb-0">Rekapitulasi keuangan dan data member.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Cetak</button>
    </div>

    <div class="card border-0 shadow-sm mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="page" value="laporan">
                
                <div class="col-auto">
                    <select name="mode" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="harian" <?= $filter_mode == 'harian' ? 'selected' : '' ?>>Laporan Harian</option>
                        <option value="bulanan" <?= $filter_mode == 'bulanan' ? 'selected' : '' ?>>Laporan Bulanan</option>
                        <option value="tahunan" <?= $filter_mode == 'tahunan' ? 'selected' : '' ?>>Laporan Tahunan</option>
                    </select>
                </div>

                <?php if ($filter_mode == 'harian'): ?>
                    <div class="col-auto">
                        <input type="date" name="tgl" class="form-control form-control-sm" value="<?= $tgl_filter ?>">
                    </div>
                <?php elseif ($filter_mode == 'bulanan'): ?>
                    <div class="col-auto">
                        <select name="bulan" class="form-select form-select-sm">
                            <?php 
                            for($m=1; $m<=12; $m++){ 
                                $b = str_pad($m, 2, '0', STR_PAD_LEFT);
                                $sel = ($b == $bulan) ? 'selected' : '';
                                echo "<option value='$b' $sel>".date('F', mktime(0,0,0,$m,1))."</option>";
                            } 
                            ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <select name="tahun" class="form-select form-select-sm">
                            <?php 
                            $thn_skrg = date('Y');
                            for($t=$thn_skrg; $t>=2020; $t--){
                                $sel = ($t == $tahun) ? 'selected' : '';
                                echo "<option value='$t' $sel>$t</option>";
                            } 
                            ?>
                        </select>
                    </div>
                <?php elseif ($filter_mode == 'tahunan'): ?>
                    <div class="col-auto">
                        <select name="tahun" class="form-select form-select-sm">
                            <?php 
                            $thn_skrg = date('Y');
                            for($t=$thn_skrg; $t>=2020; $t--){
                                $sel = ($t == $tahun) ? 'selected' : '';
                                echo "<option value='$t' $sel>$t</option>";
                            } 
                            ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="fas fa-filter"></i> Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 small text-uppercase mb-1">Total Omzet (<?= ucfirst($filter_mode) ?>)</h6>
                            <h4 class="fw-bold mb-0">Rp <?= number_format($omzet, 0, ',', '.') ?></h4>
                        </div>
                        <i class="fas fa-wallet fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase mb-1">Jumlah Transaksi</h6>
                            <h4 class="fw-bold text-dark mb-0"><?= number_format($trx) ?> <small class="fs-6 text-muted">Trx</small></h4>
                        </div>
                        <i class="fas fa-receipt fa-2x text-success opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted small text-uppercase mb-1">Member Baru Daftar</h6>
                            <h4 class="fw-bold text-dark mb-0"><?= number_format($member_baru) ?> <small class="fs-6 text-muted">Org</small></h4>
                        </div>
                        <i class="fas fa-user-plus fa-2x text-info opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-dark text-white h-100">
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col border-end border-secondary">
                            <h6 class="text-white-50 small mb-0">Aktif</h6>
                            <h4 class="fw-bold text-success mb-0"><?= $mem_aktif ?></h4>
                        </div>
                        <div class="col">
                            <h6 class="text-white-50 small mb-0">Non-Aktif</h6>
                            <h4 class="fw-bold text-danger mb-0"><?= $mem_mati ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">Rincian Transaksi - <?= $label_periode ?></h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-3 py-3" width="5%">No</th>
                            <th width="15%">Tanggal</th>
                            <th width="20%">Member</th>
                            <th>Paket / Layanan</th>
                            <th>Metode</th> <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query_trx = "SELECT t.*, m.nama as nama_member, p.nama_paket 
                                      FROM transaksi t
                                      LEFT JOIN members m ON t.member_id = m.member_id
                                      LEFT JOIN master_paket p ON t.paket_id = p.id
                                      WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                      ORDER BY t.tgl_bayar DESC";
                        
                        $sql_trx = mysqli_query($conn, $query_trx);

                        if(mysqli_num_rows($sql_trx) > 0) {
                            while($r = mysqli_fetch_assoc($sql_trx)) {
                                // Metode Pembayaran (Asumsi Cash jika tidak ada kolom khusus, atau ambil dari keterangan)
                                // Jika Anda sudah menambahkan kolom metode_pembayaran di tabel transaksi, ganti string 'Cash' dengan $r['metode_pembayaran']
                                $metode = "Cash"; 
                        ?>
                        <tr>
                            <td class="px-3"><?= $no++ ?></td>
                            <td>
                                <span class="fw-bold"><?= date('d/m/Y', strtotime($r['tgl_bayar'])) ?></span><br>
                                <small class="text-muted"><?= date('H:i', strtotime($r['tgl_bayar'])) ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= $r['nama_member'] ?></div>
                                <small class="text-muted"><?= $r['member_id'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= $r['nama_paket'] ?></span>
                            </td>
                            <td><?= $metode ?></td>
                            <td class="text-end fw-bold text-primary">Rp <?= number_format($r['total_bayar'], 0, ',', '.') ?></td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Tidak ada transaksi pada periode ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                    <tfoot class="bg-light fw-bold">
                        <tr>
                            <td colspan="5" class="text-end py-3">TOTAL PENDAPATAN</td>
                            <td class="text-end text-success py-3">Rp <?= number_format($omzet, 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>