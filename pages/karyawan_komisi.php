<?php
// --- 1. SETTING TIMEZONE & SESSION CHECK ---
date_default_timezone_set('Asia/Jakarta');

if (session_status() == PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

$logged_in_id = $_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
$my_id = $logged_in_id;

// Jika Super Admin ingin melihat detail karyawan lain
if ($_SESSION['role'] == 'Super Admin' && isset($_GET['view_user'])) {
    $my_id = $_GET['view_user'];
}

$bulan_filter = isset($_GET['bulan']) ? sprintf("%02d", $_GET['bulan']) : date('m');
$tahun_filter = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// --- 2. AMBIL DATA CONFIG & LOGIC FINANCE ---
if (!isset($conn)) { include "../config/koneksi.php"; }

// Panggil file logic
include __DIR__ . "/../includes/logic_finance.php";

// --- 3. HITUNG TOTAL KOMISI GENERATED ---
$komisi_generated = hitungKomisiUser($conn, $my_id, $bulan_filter, $tahun_filter);

// --- 4. HITUNG KLAIM ---
$data_klaim = ambilRingkasanKlaim($conn, $my_id, $bulan_filter, $tahun_filter);

$total_locked_balance = $data_klaim['locked'];
$total_cair_approved  = $data_klaim['approved'];
$total_rejected_val   = $data_klaim['rejected']; 

// --- 5. HITUNG SALDO TERSEDIA ---
$saldo_tersedia = hitungSaldoTersedia($komisi_generated, $total_locked_balance);

// --- 6. PROSES POST PENGAJUAN KLAIM ---
$js_alert = "";
if (isset($_POST['ajukan_klaim'])) {
    if ($logged_in_id != $my_id) {
         $js_alert = "Swal.fire('Gagal', 'Anda tidak bisa mengajukan klaim untuk orang lain.', 'error');";
    } else {
        $nominal_input = floatval(str_replace('.', '', $_POST['nominal_klaim']));
        $waktu_sekarang = date('Y-m-d H:i:s'); 
        
        if ($nominal_input <= 0) {
            $js_alert = "Swal.fire('Gagal', 'Nominal tidak boleh kosong.', 'error');";
        } elseif ($nominal_input > $saldo_tersedia + 100) { 
            $js_alert = "Swal.fire('Gagal', 'Nominal melebihi saldo tersedia.', 'error');";
        } else {
            // Insert data klaim
            $q_ins = mysqli_query($conn, "INSERT INTO komisi_klaim (user_id, nominal, status, keterangan, tgl_request) 
                                          VALUES ('$my_id', '$nominal_input', 'Pending', 'Klaim Mandiri', '$waktu_sekarang')");
            
            if ($q_ins) {
                // ============================================================
                // LOGIKA KIRIM EMAIL DENGAN PHPMAILER (SMTP)
                // ============================================================
                
                // 1. Ambil nama pengaju klaim
                $q_nama = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id='$my_id'");
                $d_nama = mysqli_fetch_assoc($q_nama);
                $nama_pengaju = $d_nama['nama_lengkap'] ?? 'Karyawan';

                // 2. Cari email Direktur
                $q_dir = mysqli_query($conn, "SELECT email FROM users WHERE jabatan = 'Direktur' AND email IS NOT NULL AND email != '' LIMIT 1");
                
                if(mysqli_num_rows($q_dir) > 0) {
                    $d_dir = mysqli_fetch_assoc($q_dir);
                    $email_direktur = $d_dir['email'];

                    require_once __DIR__ . '/../PHPMailer/src/Exception.php';
                    require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
                    require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                    try {
                        // Konfigurasi Server SMTP
                        $mail->isSMTP();
                        $mail->Host       = 'mail.gmfitness-app.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'admin@gmfitness-app.com';
                        $mail->Password   = 'Gmf@2025';
                        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                        $mail->Port       = 465;

                        // Penerima
                        $mail->setFrom('admin@gmfitness-app.com', 'GM Fitness System');
                        $mail->addAddress($email_direktur); 

                        // Konten Email
                        $nominal_rp = number_format($nominal_input, 0, ',', '.');
                        $tgl_req = date('d M Y H:i');

                        $mail->isHTML(true);
                        $mail->Subject = "Approval Needed: Klaim Komisi - $nama_pengaju";
                        $mail->Body    = "
                            <h3>Halo Direktur,</h3>
                            <p>Terdapat pengajuan klaim komisi baru yang memerlukan persetujuan Anda.</p>
                            <table style='border-collapse: collapse; width: 100%; max-width: 500px;'>
                                <tr>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>Nama Karyawan</td>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'><b>$nama_pengaju</b></td>
                                </tr>
                                <tr>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>Nominal</td>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd; color: green;'><b>Rp $nominal_rp</b></td>
                                </tr>
                                <tr>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>Tanggal</td>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>$tgl_req</td>
                                </tr>
                                <tr>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>Keterangan</td>
                                    <td style='padding: 8px; border-bottom: 1px solid #ddd;'>Klaim Mandiri</td>
                                </tr>
                            </table>
                            <br>
                            <p>Silakan login ke dashboard sistem untuk memproses pengajuan ini.</p>
                            <p><small>Email ini dikirim otomatis oleh sistem GM Fitness App.</small></p>
                        ";

                        $mail->send();
                    } catch (Exception $e) {
                        // Email gagal dikirim, tapi data klaim sudah masuk DB. Silent fail.
                    }
                }
                // ============================================================

                echo "<script>window.location.href='index.php?page=karyawan_komisi&bulan=$bulan_filter&tahun=$tahun_filter&t=".time()."';</script>";
                exit;
            } else {
                $js_alert = "Swal.fire('Error', 'Gagal menyimpan data.', 'error');";
            }
        }
    }
}

// --- 7. DATA PELENGKAP GAJI ---
$d_user     = ambilGajiPokokTunjangan($conn, $my_id);
$gaji_pokok = $d_user['gaji_pokok'];
$tunjangan  = $d_user['tunjangan'];

$bonus_bulan_ini  = ambilTotalBonus($conn, $my_id, $bulan_filter, $tahun_filter);
$reward_bulan_ini = ambilTotalReward($conn, $my_id, $bulan_filter, $tahun_filter);
$potongan_lain    = ambilTotalPotongan($conn, $my_id, $bulan_filter, $tahun_filter);

$total_pendapatan_kotor     = $gaji_pokok + $tunjangan + $bonus_bulan_ini + $reward_bulan_ini + $komisi_generated;
$total_potongan_keseluruhan = $total_cair_approved + $potongan_lain;
$sisa_gaji_transfer         = $total_pendapatan_kotor - $total_potongan_keseluruhan;

// --- LOGIKA NAMA KARYAWAN UNTUK PDF ---
$q_info = mysqli_query($conn, "SELECT nama_lengkap, jabatan FROM users WHERE id='$my_id'");
$user_info = mysqli_fetch_assoc($q_info);
$nama_tampil = $user_info['nama_lengkap'] ?? 'Karyawan';
$jbt_tampil  = $user_info['jabatan'] ?? '-';

$array_bulan_indo = [
    '01'=>'Januari', '02'=>'Februari', '03'=>'Maret', 
    '04'=>'April', '05'=>'Mei', '06¼ Juni', 
    '07'=>'Juli', '08'=>'Agustus', '09'=>'September', 
    '10'=>'Oktober', '11'=>'November', '12'=>'Desember'
];
$nama_bulan_pdf = $array_bulan_indo[$bulan_filter] ?? 'Bulan';
$nama_karyawan_pdf = preg_replace('/[^A-Za-z0-9\-]/', '_', $nama_tampil);
$file_name_pdf = "Slip_Gaji_{$nama_bulan_pdf}_{$nama_karyawan_pdf}";
?>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 d-print-none">
        <div>
            <h3 class="fw-bold text-primary mb-0"><i class="fas fa-wallet me-2"></i>Gaji & Komisi Saya</h3>
            <div class="d-flex align-items-center gap-2">
                <p class="text-muted small mb-0">Real-time Sync</p>
                <div class="spinner-grow spinner-grow-sm text-success" role="status" style="width: 0.5rem; height: 0.5rem; animation-duration: 2s;"></div>
            </div>
        </div>
        
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="hidden" name="page" value="karyawan_komisi">
            <?php if ($_SESSION['role'] == 'Super Admin'): ?>
            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text bg-primary text-white"><i class="fas fa-user-tie"></i></span>
                <select name="view_user" class="form-select fw-bold" onchange="this.form.submit()">
                    <?php
                    $q_emp = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role != 'Member' ORDER BY nama_lengkap ASC");
                    while($emp = mysqli_fetch_assoc($q_emp)) {
                        $sel = ($emp['id'] == $my_id) ? 'selected' : '';
                        echo "<option value='".$emp['id']."' $sel>".$emp['nama_lengkap']."</option>";
                    }
                    ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text bg-white"><i class="fas fa-calendar-alt"></i></span>
                <select name="bulan" class="form-select" onchange="this.form.submit()">
                    <?php 
                    for($m=1; $m<=12; $m++){ 
                        $sel = ($m == $bulan_filter) ? 'selected' : '';
                        echo "<option value='".sprintf("%02d", $m)."' $sel>".date('F', mktime(0,0,0,$m,1))."</option>";
                    } 
                    ?>
                </select>
                <select name="tahun" class="form-select" onchange="this.form.submit()">
                    <?php 
                    for($y=date('Y'); $y>=2023; $y--){ 
                        $sel = ($y == $tahun_filter) ? 'selected' : '';
                        echo "<option value='$y' $sel>$y</option>";
                    } 
                    ?>
                </select>
            </div>
        </form>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm d-print-none" id="pills-tab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" id="pills-gaji-tab" data-bs-toggle="pill" data-bs-target="#pills-gaji" type="button" role="tab">
                <i class="fas fa-file-invoice-dollar me-2"></i>Rincian Gaji
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="pills-komisi-tab" data-bs-toggle="pill" data-bs-target="#pills-komisi" type="button" role="tab">
                <i class="fas fa-hand-holding-usd me-2"></i>Klaim Komisi
                <?php if($saldo_tersedia > 0): ?>
                    <span class="badge bg-danger ms-2">Rp <?= number_format($saldo_tersedia/1000, 0) ?>k</span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" id="pills-history-tab" data-bs-toggle="pill" data-bs-target="#pills-history" type="button" role="tab">
                <i class="fas fa-list-ul me-2"></i>Riwayat Pendapatan
            </button>
        </li>
    </ul>

    <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade show active" id="pills-gaji" role="tabpanel">
            <div class="row g-4">
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="fw-bold text-dark mb-0">Slip Gaji Estimasi (<?= date('F Y', mktime(0,0,0,$bulan_filter,1,$tahun_filter)) ?>)</h5>
                            
                            <div class="d-flex gap-2 d-print-none">
                                <button type="button" onclick="downloadPDF('<?= $my_id ?>', '<?= $bulan_filter ?>', '<?= $tahun_filter ?>', '<?= $file_name_pdf ?>')" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-file-pdf me-1"></i> Download PDF
                                </button>
                                <button type="button" onclick="cetakSlip('<?= $my_id ?>', '<?= $bulan_filter ?>', '<?= $tahun_filter ?>')" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-print me-1"></i> Cetak Slip
                                </button>
                            </div>
                        </div>

                        <div class="px-4 py-3 border-top border-bottom bg-light bg-opacity-50">
                            <div class="row">
                                <div class="col-sm-6 border-end">
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.65rem;">Nama Karyawan</small>
                                    <h6 class="fw-bold mb-0"><?= $nama_tampil ?></h6>
                                </div>
                                <div class="col-sm-6 ps-sm-4 mt-2 mt-sm-0">
                                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.65rem;">Jabatan</small>
                                    <h6 class="fw-bold mb-0 text-primary"><?= $jbt_tampil ?></h6>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="bg-light">
                                        <tr><th class="ps-4">Komponen Pendapatan</th><th class="text-end pe-4">Nominal</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr><td class="ps-4">Gaji Pokok</td><td class="text-end pe-4">Rp <?= number_format($gaji_pokok, 0, ',', '.') ?></td></tr>
                                        <tr><td class="ps-4">Tunjangan Tetap</td><td class="text-end pe-4">Rp <?= number_format($tunjangan, 0, ',', '.') ?></td></tr>
                                        <tr><td class="ps-4">Bonus & THR</td><td class="text-end pe-4 text-success">+ Rp <?= number_format($bonus_bulan_ini, 0, ',', '.') ?></td></tr>
                                        <tr><td class="ps-4">Reward (Poin)</td><td class="text-end pe-4 text-warning fw-bold">+ Rp <?= number_format($reward_bulan_ini, 0, ',', '.') ?></td></tr>
                                        <tr><td class="ps-4">Total Komisi (Kinerja)</td><td class="text-end pe-4 text-primary fw-bold">+ Rp <?= number_format($komisi_generated, 0, ',', '.') ?></td></tr>
                                        
                                        <?php if($total_potongan_keseluruhan > 0): ?>
                                            <tr class="bg-light"><td colspan="2" class="ps-4 small fw-bold text-muted text-uppercase">Potongan & Penarikan</td></tr>
                                            <?php if($total_cair_approved > 0): ?>
                                                <tr><td class="ps-4 text-danger small">Komisi Telah Dicairkan</td><td class="text-end pe-4 text-danger">- Rp <?= number_format($total_cair_approved, 0, ',', '.') ?></td></tr>
                                            <?php endif; ?>
                                            <?php if($potongan_lain > 0): ?>
                                                <tr><td class="ps-4 text-danger small">Potongan Lainnya</td><td class="text-end pe-4 text-danger">- Rp <?= number_format($potongan_lain, 0, ',', '.') ?></td></tr>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </tbody>
                                    <tfoot class="bg-light">
                                        <tr><td class="ps-4 fw-bold py-3">SISA GAJI DITERIMA</td><td class="text-end pe-4 fw-bold fs-5 text-dark py-3">Rp <?= number_format($sisa_gaji_transfer, 0, ',', '.') ?></td></tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 d-print-none"> 
                    <div class="card border-0 shadow-sm rounded-4 h-100 bg-primary text-white">
                        <div class="card-body p-4 d-flex flex-column justify-content-center text-center">
                            <h6 class="text-uppercase text-white-50 fw-bold mb-2">Total Pendapatan Bruto</h6>
                            <h2 class="fw-bold mb-4">Rp <?= number_format($total_pendapatan_kotor, 0, ',', '.') ?></h2>
                            <hr class="border-white opacity-25">
                            <div class="text-start small">
                                <div class="d-flex justify-content-between mb-1"><span>Gaji & Bonus:</span><span class="fw-bold">Rp <?= number_format($gaji_pokok + $tunjangan + $bonus_bulan_ini + $reward_bulan_ini) ?></span></div>
                                <div class="d-flex justify-content-between"><span>Total Komisi:</span><span class="fw-bold">Rp <?= number_format($komisi_generated) ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pills-komisi" role="tabpanel">
            <div class="row g-4 mb-4">
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4 bg-success bg-opacity-10 h-100 border-start border-4 border-success">
                        <div class="card-body p-4">
                            <h6 class="text-uppercase text-success fw-bold mb-2">Saldo Bisa Diklaim</h6>
                            <h2 class="fw-bold mb-3 text-dark">Rp <?= number_format($saldo_tersedia, 0, ',', '.') ?></h2>
                            <p class="small text-muted mb-4">Saldo ini adalah sisa komisi bulan ini yang belum dicairkan.</p>
                            <hr>
                            <?php if($saldo_tersedia > 0): ?>
                                <form method="POST" id="formKlaim">
                                    <input type="hidden" name="ajukan_klaim" value="1">
                                    <label class="small fw-bold mb-1">Nominal Klaim</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text bg-white fw-bold">Rp</span>
                                        <input type="text" name="nominal_klaim" id="nominalInput" class="form-control uang fw-bold text-success" required placeholder="0" autocomplete="off">
                                        <button class="btn btn-outline-success" type="button" onclick="claimMax()">Max</button>
                                    </div>
                                    <button type="button" onclick="confirmSubmit()" class="btn btn-success fw-bold w-100 shadow-sm"><i class="fas fa-paper-plane me-2"></i> KIRIM PENGAJUAN</button>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-secondary border-0 small text-center mb-0">Tidak ada saldo tersedia.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0 text-dark">Riwayat Klaim (<?= date('F Y', mktime(0,0,0,$bulan_filter,1,$tahun_filter)) ?>)</h6></div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="bg-light"><tr><th class="ps-4">Tgl</th><th>Nominal</th><th>Status</th><th>Acc</th></tr></thead>
                                    <tbody>
                                        <?php
                                        $q_hist = mysqli_query($conn, "SELECT * FROM komisi_klaim WHERE user_id='$my_id' AND MONTH(tgl_request) = '$bulan_filter' AND YEAR(tgl_request) = '$tahun_filter' ORDER BY tgl_request DESC");
                                        if(mysqli_num_rows($q_hist) > 0){
                                            while($h = mysqli_fetch_assoc($q_hist)){
                                                $stt_badge = ($h['status'] == 'Approved') ? 'bg-success' : (($h['status'] == 'Pending') ? 'bg-warning text-dark' : 'bg-danger');
                                                $tgl_app = ($h['tgl_approval']) ? date('d/m/y H:i', strtotime($h['tgl_approval'])) : '-';
                                                echo "<tr><td class='ps-4'>".date('d/m H:i', strtotime($h['tgl_request']))."</td><td class='fw-bold text-primary'>Rp ".number_format($h['nominal'],0,',','.')."</td><td><span class='badge $stt_badge'>".$h['status']."</span></td><td>$tgl_app</td></tr>";
                                            }
                                        } else { echo "<tr><td colspan='4' class='text-center py-4 text-muted'>Belum ada riwayat.</td></tr>"; }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pills-history" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Tanggal</th>
                                    <th>Sumber</th>
                                    <th>Keterangan</th>
                                    <th class="text-center">Persentase</th>
                                    <th class="text-end pe-4">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $list_pendapatan = [];

                                // 1. QUERY KOMISI
                                $q_default_persen = mysqli_query($conn, "SELECT persen_komisi_pt FROM setting_gaji LIMIT 1");
                                $def_persen_row = mysqli_fetch_assoc($q_default_persen);
                                $def_persen_global = $def_persen_row['persen_komisi_pt'] ?? 0;

                                $sql_komisi = "SELECT t.tgl_bayar as tgl, 
                                                      t.id_transaksi, 
                                                      p.nama_paket,
                                                      td.nama_produk,
                                                      td.jenis,
                                                      td.qty,
                                                      td.base_komisi, 
                                                      td.persentase_komisi_saat_ini,
                                                      td.trainer_pt_id, 
                                                      td.trainer_kelas_id
                                               FROM transaksi t
                                               JOIN transaksi_detail td ON t.id_transaksi = td.id_transaksi
                                               LEFT JOIN master_paket p ON td.paket_id = p.id
                                               WHERE MONTH(t.tgl_bayar) = '$bulan_filter' 
                                               AND YEAR(t.tgl_bayar) = '$tahun_filter'
                                               AND (td.trainer_pt_id = '$my_id' OR td.trainer_kelas_id = '$my_id')";
                                
                                $q_res_komisi = mysqli_query($conn, $sql_komisi);

                                if ($q_res_komisi) {
                                    while($rk = mysqli_fetch_assoc($q_res_komisi)){
                                        $base_val   = floatval($rk['base_komisi']);
                                        $persen_val = floatval($rk['persentase_komisi_saat_ini']);
                                        $qty_val    = intval($rk['qty']); 
                                        
                                        if($persen_val <= 0) $persen_val = $def_persen_global;

                                        $komisi_full_item = ($base_val * ($persen_val / 100)) * $qty_val;

                                        $pt_id    = $rk['trainer_pt_id'];
                                        $kelas_id = $rk['trainer_kelas_id'];
                                        $has_pt   = !empty($pt_id);
                                        $has_kelas= !empty($kelas_id);

                                        $nominal_saya = 0;
                                        $peran = [];
                                        $is_split = false;

                                        if ($has_pt && $has_kelas) {
                                            $split = $komisi_full_item / 2;
                                            $is_split = true;
                                            if ($pt_id == $my_id) { $nominal_saya += $split; $peran[] = "PT"; }
                                            if ($kelas_id == $my_id) { $nominal_saya += $split; $peran[] = "Kelas"; }
                                        } else {
                                            $nominal_saya = $komisi_full_item;
                                            if ($pt_id == $my_id) $peran[] = "PT";
                                            if ($kelas_id == $my_id) $peran[] = "Kelas";
                                        }

                                        if ($nominal_saya > 0) {
                                            $nama_item = ($rk['jenis'] == 'Paket') ? $rk['nama_paket'] : $rk['nama_produk'];
                                            if(empty($nama_item)) $nama_item = 'Item #'.$rk['id_transaksi'];

                                            $str_peran = implode(" & ", $peran);
                                            $qty_info = ($qty_val > 1) ? " (x{$qty_val})" : ""; 
                                            
                                            $display_persen = $persen_val . '%';
                                            if ($is_split && count($peran) == 1) {
                                                $display_persen .= " <span class='text-muted small'>(Split 50%)</span>";
                                            }

                                            $list_pendapatan[] = [
                                                'tgl' => $rk['tgl'], 
                                                'tipe' => 'Komisi', 
                                                'ket' => "Trx #{$rk['id_transaksi']} - {$nama_item}{$qty_info} ({$str_peran})", 
                                                'persen' => $display_persen,
                                                'nom' => $nominal_saya
                                            ];
                                        }
                                    }
                                }

                                // 2. REWARD
                                $q_res_reward = mysqli_query($conn, "SELECT tgl_klaim as tgl, 'Reward' as tipe, `rank` as ket, nominal as nom FROM reward_klaim WHERE user_id='$my_id' AND status='Approved' AND MONTH(tgl_klaim) = '$bulan_filter' AND YEAR(tgl_klaim) = '$tahun_filter'");
                                if ($q_res_reward) {
                                    while($rr = mysqli_fetch_assoc($q_res_reward)) {
                                        $list_pendapatan[] = ['tgl' => $rr['tgl'], 'tipe' => 'Reward', 'ket' => 'Rank ' . $rr['ket'], 'persen' => '-', 'nom' => (float)$rr['nom']];
                                    }
                                }

                                // 3. BONUS
                                $def_date = "$tahun_filter-$bulan_filter-01";
                                $q_res_bonus = mysqli_query($conn, "SELECT 'Bonus' as tipe, keterangan as ket, nominal as nom FROM bonus_karyawan WHERE user_id='$my_id' AND bulan='$bulan_filter' AND tahun='$tahun_filter'");
                                if ($q_res_bonus) {
                                    while($rb = mysqli_fetch_assoc($q_res_bonus)) {
                                        $list_pendapatan[] = ['tgl' => $def_date, 'tipe' => 'Bonus', 'ket' => $rb['ket'], 'persen' => '-', 'nom' => $rb['nom']];
                                    }
                                }

                                usort($list_pendapatan, function($a, $b) { return strtotime($b['tgl']) - strtotime($a['tgl']); });

                                if(empty($list_pendapatan)) {
                                    echo "<tr><td colspan='5' class='text-center py-4 text-muted'>Tidak ada riwayat.</td></tr>";
                                } else {
                                    foreach($list_pendapatan as $lp) {
                                        $badge = ($lp['tipe'] == 'Komisi') ? 'bg-primary' : (($lp['tipe'] == 'Reward') ? 'bg-warning' : 'bg-success');
                                        echo "<tr>
                                                <td class='ps-4'>".date('d/m/Y', strtotime($lp['tgl']))."</td>
                                                <td><span class='badge $badge'>".$lp['tipe']."</span></td>
                                                <td class='small'>".$lp['ket']."</td>
                                                <td class='text-center small fw-bold text-muted'>".$lp['persen']."</td>
                                                <td class='text-end pe-4 fw-bold text-success'>+ Rp ".number_format($lp['nom'], 0, ',', '.')."</td>
                                              </tr>";
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe id="printFrame" style="position: absolute; width: 210mm; height: 148mm; left: -9999px; top: -9999px; border: none; background: #fff;"></iframe>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
    <?= $js_alert ?>

    // Fungsi baru: Membuka tab baru dengan parameter &download=1
    function downloadPDF(id, bulan, tahun, filename) {
        Swal.fire({
            title: 'Mempersiapkan PDF...',
            text: 'Membuka dokumen untuk diunduh',
            icon: 'info',
            timer: 2000,
            showConfirmButton: false
        });
        
        // Buka slip_gaji.php di tab baru dengan tambahan trigger download
        window.open('pages/slip_gaji.php?id=' + id + '&bulan=' + bulan + '&tahun=' + tahun + '&download=1&filename=' + filename, '_blank');
    }

    function cetakSlip(id, bulan, tahun) {
        // Fitur cetak juga kita perbaiki agar membuka pop-up yang bersih
        var printWindow = window.open('pages/slip_gaji.php?id=' + id + '&bulan=' + bulan + '&tahun=' + tahun, '_blank', 'width=800,height=600');
        printWindow.onload = function() {
            printWindow.focus();
            printWindow.print();
        };
    }
    
    function executeWhenReady(callback) {
        if (typeof jQuery === 'undefined') { setTimeout(function() { executeWhenReady(callback); }, 50); } else { callback(jQuery); }
    }
    
    executeWhenReady(function($) {
        if (typeof $.fn.mask === 'function') { $('.uang').mask('000.000.000.000', {reverse: true}); } 
        else { $.getScript("https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js", function() { $('.uang').mask('000.000.000.000', {reverse: true}); }); }
        
        window.claimMax = function() { document.getElementById('nominalInput').value = "<?= number_format($saldo_tersedia, 0, '', '.') ?>"; };
        window.confirmSubmit = function() {
            var nominal = $('#nominalInput').val();
            if(nominal == '' || nominal == '0') { Swal.fire('Perhatian', 'Isi nominal.', 'warning'); return; }
            Swal.fire({ title: 'Konfirmasi', html: 'Klaim <b class="text-success">Rp '+nominal+'</b>?', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya', confirmButtonColor: '#198754' }).then((r) => { if (r.isConfirmed) document.getElementById('formKlaim').submit(); });
        };
    });
</script>