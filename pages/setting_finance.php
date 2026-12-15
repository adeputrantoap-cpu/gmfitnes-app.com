<?php
// 1. Proteksi Halaman (Hanya Super Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Super Admin') {
    echo "
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Akses Ditolak', 
                text: 'Halaman ini hanya untuk Super Admin', 
                icon: 'error', 
                confirmButtonColor: '#002244'
            }).then(() => { 
                window.location.href='index.php?page=dashboard'; 
            });
        });
    </script>";
    exit;
}

date_default_timezone_set('Asia/Jakarta');

if (!isset($conn)) { include "../config/koneksi.php"; }
include __DIR__ . "/../includes/logic_finance.php";

// ==========================================================
// FIX PATH PHPMAILER (public_html/src/)
// ==========================================================
$root_dir = $_SERVER['DOCUMENT_ROOT']; // Mengarah ke public_html
$path_phpmailer = $root_dir . '/src/'; // Mengarah ke public_html/src/

// Cek keberadaan file utama untuk mencegah Fatal Error
if (file_exists($path_phpmailer . 'PHPMailer.php')) {
    require_once $path_phpmailer . 'Exception.php';
    require_once $path_phpmailer . 'PHPMailer.php';
    require_once $path_phpmailer . 'SMTP.php';
} else {
    // Tampilkan pesan error yang jelas jika file tidak ditemukan
    die("
        <div style='padding: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin: 20px;'>
            <strong>System Error:</strong> Library PHPMailer tidak ditemukan.<br>
            Sistem mencoba mencari di: <code>" . $path_phpmailer . "PHPMailer.php</code><br>
            Pastikan file <em>Exception.php, PHPMailer.php, SMTP.php</em> berada di dalam folder <strong>public_html/src/</strong>.
        </div>
    ");
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- DETEKSI SESI ID ---
$my_id = $_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
if ($my_id == 0) {
    echo "<script>window.location='logout.php';</script>";
    exit;
}

// --- FUNGSI KIRIM EMAIL NOTIFIKASI ---
function kirimEmailNotifikasi($conn, $userId, $subject, $pesanHtml) {
    // 1. Ambil Email User
    $q_u = mysqli_query($conn, "SELECT email, nama_lengkap FROM users WHERE id='$userId'");
    $d_u = mysqli_fetch_assoc($q_u);
    
    // Jika user tidak punya email, skip
    if (!$d_u || empty($d_u['email'])) return false;

    $userEmail = $d_u['email'];
    $userName  = $d_u['nama_lengkap'];

    $mail = new PHPMailer(true);
    try {
        // Konfigurasi SMTP
        $mail->isSMTP();
        $mail->Host       = 'mail.gmfitness-app.com';       // SMTP Host
        $mail->SMTPAuth   = true;
        $mail->Username   = 'admin@gmfitness-app.com';      // SMTP Username
        $mail->Password   = 'Gmf@2025';           // SMTP Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Penerima
        $mail->setFrom('admin@gmfitness-app.com', 'GM Fitness System');
        $mail->addAddress($userEmail, $userName);

        // Konten
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $pesanHtml;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Silent fail: error_log($mail->ErrorInfo);
        return false;
    }
}

// --- INISIALISASI VARIABEL ---
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'gaji'; 
$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_filter = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// =============================================================================
// LOGIC PHP (UPDATE, INPUT, APPROVAL)
// =============================================================================

// 1. Simpan Config Global
if (isset($_POST['simpan_config'])) {
    $pt_percent = floatval($_POST['persen_pt']);
    $gym_percent = 100 - $pt_percent; 
    $q_upd = mysqli_query($conn, "UPDATE setting_gaji SET persen_komisi_pt='$pt_percent', persen_komisi_gym='$gym_percent' WHERE id=1");
    if ($q_upd) echo "<script>Swal.fire('Berhasil', 'Konfigurasi global tersimpan.', 'success');</script>";
}

// 2. Simpan Config Per Paket
if (isset($_POST['simpan_persen_paket'])) {
    $ids = $_POST['id_paket'];
    $persens = $_POST['persen_komisi'];
    $count_update = 0;

    foreach ($ids as $index => $id_pkt) {
        $p_val = floatval($persens[$index]);
        if($p_val < 0) $p_val = 0;
        if($p_val > 100) $p_val = 100;

        $q_upd_pkt = mysqli_query($conn, "UPDATE master_paket SET persentase_komisi='$p_val' WHERE id='$id_pkt'");
        if($q_upd_pkt) $count_update++;
    }
    
    echo "<script>Swal.fire('Berhasil', '$count_update data paket berhasil diperbarui.', 'success');</script>";
}

// 3. Simpan Bonus Manual
if (isset($_POST['simpan_bonus'])) {
    $user_id = $_POST['user_id'];
    $nominal = str_replace('.', '', $_POST['nominal']); 
    $ket     = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $bln     = $_POST['bulan_bonus'];
    $thn     = $_POST['tahun_bonus'];
    mysqli_query($conn, "INSERT INTO bonus_karyawan (user_id, nominal, keterangan, bulan, tahun) VALUES ('$user_id', '$nominal', '$ket', '$bln', '$thn')");
    echo "<script>Swal.fire('Berhasil', 'Bonus ditambahkan.', 'success');</script>";
}

// 3.b Simpan Potongan Manual
if (isset($_POST['simpan_potongan'])) {
    $user_id = $_POST['user_id'];
    $nominal = str_replace('.', '', $_POST['nominal']); 
    $nama_pot   = mysqli_real_escape_string($conn, $_POST['nama_potongan']);
    $bln     = $_POST['bulan_potongan'];
    $thn     = $_POST['tahun_potongan'];
    mysqli_query($conn, "INSERT INTO potongan_karyawan (user_id, nominal, nama_potongan, bulan, tahun) VALUES ('$user_id', '$nominal', '$nama_pot', '$bln', '$thn')");
    echo "<script>Swal.fire('Berhasil', 'Potongan berhasil ditambahkan.', 'success');</script>";
}

// 4. Hapus Bonus
if (isset($_GET['hapus_bonus'])) {
    $id_bonus = $_GET['hapus_bonus'];
    mysqli_query($conn, "DELETE FROM bonus_karyawan WHERE id='$id_bonus'");
    echo "<script>window.location='index.php?page=setting_finance&tab=input_bonus';</script>";
}

// 4.b Hapus Potongan
if (isset($_GET['hapus_potongan'])) {
    $id_potongan = $_GET['hapus_potongan'];
    mysqli_query($conn, "DELETE FROM potongan_karyawan WHERE id='$id_potongan'");
    echo "<script>window.location='index.php?page=setting_finance&tab=input_potongan';</script>";
}

// 5. APPROVAL KLAIM KOMISI (CASH ADVANCE)
if (isset($_POST['aksi_klaim'])) {
    $id_klaim_act = intval($_POST['id_klaim']);
    $aksi         = $_POST['aksi_klaim']; 
    $status_baru  = ($aksi == 'approve') ? 'Approved' : 'Rejected';
    $waktu_now    = date('Y-m-d H:i:s');
    
    // Ambil data klaim SEBELUM update untuk info email
    $q_cek = mysqli_query($conn, "SELECT user_id, nominal, tgl_request FROM komisi_klaim WHERE id='$id_klaim_act'");
    $d_cek = mysqli_fetch_assoc($q_cek);

    $upd = mysqli_query($conn, "UPDATE komisi_klaim SET status='$status_baru', tgl_approval='$waktu_now', admin_id='$my_id' WHERE id='$id_klaim_act'");
    
    if ($upd) {
        // --- KIRIM EMAIL NOTIFIKASI ---
        if ($d_cek) {
            $user_id_target = $d_cek['user_id'];
            $nominal_rp = number_format($d_cek['nominal'], 0, ',', '.');
            $tgl_req = date('d M Y', strtotime($d_cek['tgl_request']));
            $status_msg = ($status_baru == 'Approved') ? "<span style='color:green; font-weight:bold;'>DISETUJUI</span>" : "<span style='color:red; font-weight:bold;'>DITOLAK</span>";
            
            $subject = "Status Pengajuan Klaim Komisi - GM Fitness";
            $pesan = "
            <h3>Halo,</h3>
            <p>Pengajuan klaim komisi Anda telah diproses oleh Admin/Direktur.</p>
            <p>Detail:</p>
            <ul>
                <li>Tanggal Request: $tgl_req</li>
                <li>Nominal: Rp $nominal_rp</li>
                <li>Status: $status_msg</li>
            </ul>
            <p>Silakan cek dashboard aplikasi untuk detail lebih lanjut.</p>
            ";
            
            // Panggil fungsi kirim email
            kirimEmailNotifikasi($conn, $user_id_target, $subject, $pesan);
        }
        // --- END EMAIL ---

        echo "<script>Swal.fire('Sukses', 'Status Komisi: $status_baru', 'success').then(()=>{window.location='index.php?page=setting_finance&tab=approval'});</script>";
    }
}

// 6. APPROVAL KLAIM REWARD
if (isset($_POST['aksi_reward'])) {
    $id_reward_act = intval($_POST['id_reward']);
    $aksi          = $_POST['aksi_reward']; 
    $status_baru   = ($aksi == 'approve') ? 'Approved' : 'Rejected';
    
    // Ambil data reward SEBELUM update untuk info email
    $q_cek_r = mysqli_query($conn, "SELECT user_id, nominal, `rank`, tgl_klaim FROM reward_klaim WHERE id='$id_reward_act'");
    $d_cek_r = mysqli_fetch_assoc($q_cek_r);

    $upd_rew = mysqli_query($conn, "UPDATE reward_klaim SET status='$status_baru' WHERE id='$id_reward_act'");
    
    if ($upd_rew) {
        // --- KIRIM EMAIL NOTIFIKASI ---
        if ($d_cek_r) {
            $user_id_target = $d_cek_r['user_id'];
            $nominal_rp = number_format($d_cek_r['nominal'], 0, ',', '.');
            $rank_name = $d_cek_r['rank'];
            $status_msg = ($status_baru == 'Approved') ? "<span style='color:green; font-weight:bold;'>DISETUJUI</span>" : "<span style='color:red; font-weight:bold;'>DITOLAK</span>";
            
            $subject = "Status Pengajuan Reward - GM Fitness";
            $pesan = "
            <h3>Halo,</h3>
            <p>Pengajuan klaim Reward (Rank $rank_name) Anda telah diproses.</p>
            <p>Detail:</p>
            <ul>
                <li>Rank: $rank_name</li>
                <li>Nominal: Rp $nominal_rp</li>
                <li>Status: $status_msg</li>
            </ul>
            <p>Silakan cek dashboard aplikasi untuk detail lebih lanjut.</p>
            ";
            
            // Panggil fungsi kirim email
            kirimEmailNotifikasi($conn, $user_id_target, $subject, $pesan);
        }
        // --- END EMAIL ---

        echo "<script>Swal.fire('Sukses', 'Status Reward: $status_baru', 'success').then(()=>{window.location='index.php?page=setting_finance&tab=approval'});</script>";
    } else {
        echo "<script>Swal.fire('Error', 'Gagal update database: ".mysqli_error($conn)."', 'error');</script>";
    }
}

// =============================================================================
// PRE-FETCH DATA (POOLING)
// =============================================================================

$q_set = mysqli_query($conn, "SELECT * FROM setting_gaji LIMIT 1");
$d_set = mysqli_fetch_assoc($q_set);
$persen_pt  = $d_set['persen_komisi_pt'] ?? 80;
$persen_gym = $d_set['persen_komisi_gym'] ?? 20;

// A. Pool Transaksi (Komisi)
$transactions_pool = [];
$q_trx_month = mysqli_query($conn, "SELECT 
    t.total_bayar, 
    t.base_komisi, 
    t.trainer_pt_id, 
    t.trainer_kelas_id, 
    mp.persentase_komisi AS persen_paket
    FROM transaksi t
    LEFT JOIN master_paket mp ON t.paket_id = mp.id
    WHERE MONTH(t.tgl_bayar) = '$bulan_filter' 
    AND YEAR(t.tgl_bayar) = '$tahun_filter'");

if (!$q_trx_month) {
    die("Query Error: " . mysqli_error($conn));
}

while($tr = mysqli_fetch_assoc($q_trx_month)) {
    $nilai_dasar = ($tr['base_komisi'] > 0) ? $tr['base_komisi'] : $tr['total_bayar'];
    $tr['nilai_hitung_komisi'] = $nilai_dasar;
    $transactions_pool[] = $tr;
}

// B. Pool Klaim Komisi (Approved Only - Pengurang)
$claims_pool = [];
$q_claims_approved = mysqli_query($conn, "SELECT user_id, SUM(nominal) as total_cair FROM komisi_klaim 
                                          WHERE status = 'Approved' AND MONTH(tgl_request) = '$bulan_filter' AND YEAR(tgl_request) = '$tahun_filter'
                                          GROUP BY user_id");
while($cl = mysqli_fetch_assoc($q_claims_approved)){
    $claims_pool[$cl['user_id']] = $cl['total_cair'];
}

// C. Pool Reward (Approved Only - Penambah)
$rewards_pool = [];
$q_rewards = mysqli_query($conn, "SELECT user_id, SUM(nominal) as total_reward FROM reward_klaim 
                                  WHERE status = 'Approved' AND MONTH(tgl_klaim) = '$bulan_filter' AND YEAR(tgl_klaim) = '$tahun_filter'
                                  GROUP BY user_id");
if($q_rewards){
    while($rw = mysqli_fetch_assoc($q_rewards)){
        $rewards_pool[$rw['user_id']] = $rw['total_reward'];
    }
}
?>

<div class="container-fluid">
    <div class="mb-4">
        <h3 class="fw-bold text-primary mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Finance & Payroll</h3>
        <p class="text-muted small mb-0">Kelola penggajian, komisi, bonus, dan potongan secara terpusat.</p>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'gaji' ? 'active' : '' ?>" href="index.php?page=setting_finance&tab=gaji">
                <i class="fas fa-money-check-alt me-2"></i>Penggajian
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'input_bonus' ? 'active' : '' ?>" href="index.php?page=setting_finance&tab=input_bonus">
                <i class="fas fa-gift me-2"></i>Input Bonus
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'input_potongan' ? 'active' : '' ?>" href="index.php?page=setting_finance&tab=input_potongan">
                <i class="fas fa-user-minus me-2"></i>Input Potongan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'approval' ? 'active' : '' ?>" href="index.php?page=setting_finance&tab=approval">
                <i class="fas fa-check-double me-2"></i>Approval Klaim
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-bold <?= $active_tab == 'konfigurasi' ? 'active' : '' ?>" href="index.php?page=setting_finance&tab=konfigurasi">
                <i class="fas fa-cogs me-2"></i>Konfigurasi
            </a>
        </li>
    </ul>

    <div class="tab-content">
        
        <?php if ($active_tab == 'gaji'): ?>
        <div class="tab-pane fade show active">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body py-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <input type="hidden" name="page" value="setting_finance">
                        <input type="hidden" name="tab" value="gaji">
                        <div class="col-auto"><label class="small fw-bold">Periode:</label></div>
                        <div class="col-auto">
                            <select name="bulan" class="form-select form-select-sm">
                                <?php for($m=1; $m<=12; $m++){ 
                                    $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                                    echo "<option value='$b' ".($b==$bulan_filter?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                                } ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <select name="tahun" class="form-select form-select-sm">
                                <?php for($t=2023; $t<=date('Y')+1; $t++){ 
                                    echo "<option value='$t' ".($t==$tahun_filter?'selected':'').">$t</option>"; 
                                } ?>
                            </select>
                        </div>
                        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Tampilkan</button></div>
                        <div class="col text-end"><button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-2"></i>Cetak</button></div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap table-striped">
                            <thead class="bg-primary text-white text-uppercase small">
                                <tr>
                                    <th class="px-3 py-3 border-0">Karyawan</th>
                                    <th class="text-end py-3 border-0">Gaji Pokok</th>
                                    <th class="text-end py-3 border-0">Tunjangan</th>
                                    <th class="text-end py-3 border-0">Komisi</th>
                                    <th class="text-end py-3 border-0 text-success">Bonus</th>
                                    <th class="text-end py-3 border-0 text-warning">Reward</th>
                                    <th class="text-end py-3 border-0 text-white bg-danger bg-opacity-50">Pot. Klaim</th>
                                    <th class="text-end py-3 border-0 text-danger">Pot. Lainnya</th>
                                    <th class="text-end py-3 border-0 fw-bold bg-success text-white">Total Transfer</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_user = mysqli_query($conn, "SELECT u.id, u.nama_lengkap, u.foto, mj.nama_jabatan, mj.gaji_pokok, mj.tunjangan FROM users u LEFT JOIN master_jabatan mj ON u.id_jabatan = mj.id WHERE u.role != 'Member' ORDER BY u.nama_lengkap ASC");
                                $grand_total = 0;
                                
                                $modal_list = "";

                                while ($row = mysqli_fetch_assoc($q_user)) {
                                    $uid = $row['id'];
    
                                    $my_commission   = hitungKomisiUser($conn, $uid, $bulan_filter, $tahun_filter);
                                    $nominal_bonus    = ambilTotalBonus($conn, $uid, $bulan_filter, $tahun_filter);
                                    $nominal_reward   = ambilTotalReward($conn, $uid, $bulan_filter, $tahun_filter);
                                    $nominal_pot_lain = ambilTotalPotongan($conn, $uid, $bulan_filter, $tahun_filter);
                                    
                                    $data_klaim    = ambilRingkasanKlaim($conn, $uid, $bulan_filter, $tahun_filter);
                                    $total_claimed = $data_klaim['approved']; 

                                    $total_potongan_gabungan = $total_claimed + $nominal_pot_lain;
                                    $total_transfer = ($row['gaji_pokok'] + $row['tunjangan'] + $my_commission + $nominal_bonus + $nominal_reward) - $total_potongan_gabungan;
                                    
                                    if($total_transfer < 0) $total_transfer = 0;
                                    $grand_total += $total_transfer;
                                    ?>
                                    <tr>
                                        <td class="px-3">
                                            <div class="fw-bold"><?= $row['nama_lengkap'] ?></div>
                                            <small class="text-muted"><?= $row['nama_jabatan'] ?></small>
                                        </td>
                                        <td class="text-end">Rp <?= number_format($row['gaji_pokok'],0,',','.') ?></td>
                                        <td class="text-end">Rp <?= number_format($row['tunjangan'],0,',','.') ?></td>
                                        <td class="text-end text-primary">Rp <?= number_format($my_commission,0,',','.') ?></td>
                                        <td class="text-end text-success">Rp <?= number_format($nominal_bonus,0,',','.') ?></td>
                                        <td class="text-end text-warning">Rp <?= number_format($nominal_reward,0,',','.') ?></td>
                                        <td class="text-end text-danger small">
                                            <?php if ($total_claimed > 0): ?>
                                                <a href="javascript:void(0)" class="text-danger fw-bold" data-bs-toggle="modal" data-bs-target="#modalKlaim<?= $uid ?>">- Rp <?= number_format($total_claimed, 0, ',', '.') ?></a>
                                            <?php else: ?>-<?php endif; ?>
                                        </td>
                                        <td class="text-end text-danger small">
                                            <?php if ($nominal_pot_lain > 0): ?>
                                                <a href="javascript:void(0)" class="text-danger fw-bold" data-bs-toggle="modal" data-bs-target="#modalPotLain<?= $uid ?>">- Rp <?= number_format($nominal_pot_lain, 0, ',', '.') ?></a>
                                            <?php else: ?>-<?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold bg-success bg-opacity-10">Rp <?= number_format($total_transfer,0,',','.') ?></td>
                                    </tr>
                                    <?php

                                    ob_start();
                                    ?>
                                    <div class="modal fade" id="modalPotLain<?= $uid ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-sm">
                                            <div class="modal-content">
                                                <div class="modal-header bg-danger text-white p-2 ps-3">
                                                    <h6 class="modal-title small">Detail Potongan: <?= $row['nama_lengkap'] ?></h6>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-0">
                                                    <table class="table table-sm mb-0 small">
                                                        <?php 
                                                        $dp = mysqli_query($conn, "SELECT nama_potongan, nominal FROM potongan_karyawan WHERE user_id='$uid' AND bulan='$bulan_filter' AND tahun='$tahun_filter'");
                                                        while($d = mysqli_fetch_assoc($dp)){
                                                            echo "<tr><td class='ps-3'>{$d['nama_potongan']}</td><td class='text-end pe-3'>Rp ".number_format($d['nominal'],0,',','.')."</td></tr>";
                                                        }
                                                        ?>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal fade" id="modalKlaim<?= $uid ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-sm">
                                            <div class="modal-content">
                                                <div class="modal-header bg-secondary text-white p-2 ps-3">
                                                    <h6 class="modal-title small">Detail Klaim: <?= $row['nama_lengkap'] ?></h6>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-0">
                                                    <table class="table table-sm mb-0 small">
                                                        <?php 
                                                        $dc = mysqli_query($conn, "SELECT tgl_request, nominal FROM komisi_klaim WHERE user_id='$uid' AND status='Approved' AND MONTH(tgl_request)='$bulan_filter' AND YEAR(tgl_request)='$tahun_filter'");
                                                        while($c = mysqli_fetch_assoc($dc)){
                                                            echo "<tr><td class='ps-3'>".date('d/m/y', strtotime($c['tgl_request']))."</td><td class='text-end pe-3'>Rp ".number_format($c['nominal'],0,',','.')."</td></tr>";
                                                        }
                                                        ?>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                    $modal_list .= ob_get_clean();
                                } 
                                ?>
                            </tbody>
                            <tfoot class="bg-light fw-bold">
                                <tr>
                                    <td colspan="8" class="text-end p-3">TOTAL PENGELUARAN GAJI (NET)</td>
                                    <td class="text-end p-3 text-success fs-5">Rp <?= number_format($grand_total,0,',','.') ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div> <?php echo $modal_list; ?>
                </div>
            </div>
        </div>

        <?php elseif ($active_tab == 'input_bonus'): ?>
        <div class="row g-4">
            <div class="col-12 mb-2">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body py-2 px-3">
                        <form method="GET" class="row g-2 align-items-center m-0">
                            <input type="hidden" name="page" value="setting_finance">
                            <input type="hidden" name="tab" value="input_bonus">
                            <div class="col-auto"><label class="small fw-bold text-muted">Filter Daftar Bonus:</label></div>
                            <div class="col-auto">
                                <select name="bulan" class="form-select form-select-sm border-0 bg-light">
                                    <?php for($m=1; $m<=12; $m++){ 
                                        $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                                        echo "<option value='$b' ".($b==$bulan_filter?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                                    } ?>
                                </select>
                            </div>
                            <div class="col-auto">
                                <select name="tahun" class="form-select form-select-sm border-0 bg-light">
                                    <?php for($t=2023; $t<=date('Y')+1; $t++){ 
                                        echo "<option value='$t' ".($t==$tahun_filter?'selected':'').">$t</option>"; 
                                    } ?>
                                </select>
                            </div>
                            <div class="col-auto"><button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i> Tampilkan</button></div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-success text-white border-0 fw-bold">Input Bonus Baru</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3"><label class="small fw-bold">Karyawan</label>
                                <select name="user_id" class="form-select select2" required>
                                    <?php $qk=mysqli_query($conn,"SELECT id,nama_lengkap FROM users WHERE role!='Member' ORDER BY nama_lengkap ASC"); while($k=mysqli_fetch_assoc($qk)){ echo "<option value='{$k['id']}'>{$k['nama_lengkap']}</option>"; } ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="small fw-bold">Nominal Bonus (Rp)</label><input type="text" name="nominal" class="form-control uang" required placeholder="0"></div>
                            <div class="row mb-3"><div class="col-6"><label class="small fw-bold">Bulan</label><select name="bulan_bonus" class="form-select"><?php for($m=1;$m<=12;$m++){ $b=str_pad($m,2,'0',STR_PAD_LEFT); echo "<option value='$b' ".($b==date('m')?'selected':'').">".date('F',mktime(0,0,0,$m,1))."</option>"; } ?></select></div><div class="col-6"><label class="small fw-bold">Tahun</label><input type="number" name="tahun_bonus" class="form-control" value="<?= date('Y') ?>"></div></div>
                            <div class="mb-3"><label class="small fw-bold">Keterangan</label><input type="text" name="keterangan" class="form-control" placeholder="Bonus Lembur, dll" required></div>
                            <button type="submit" name="simpan_bonus" class="btn btn-success w-100 fw-bold">Simpan Bonus</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-4 pt-2">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Daftar Bonus Periode Ini</h6>
                        <table class="table table-sm table-striped">
                            <thead><tr><th>Karyawan</th><th>Keterangan</th><th class="text-end">Nominal</th><th class="text-center">Aksi</th></tr></thead>
                            <tbody>
                                <?php 
                                $qb=mysqli_query($conn,"SELECT b.*, u.nama_lengkap FROM bonus_karyawan b JOIN users u ON b.user_id=u.id WHERE b.bulan='$bulan_filter' AND b.tahun='$tahun_filter'");
                                if(mysqli_num_rows($qb) > 0) {
                                    while($lb=mysqli_fetch_assoc($qb)){ 
                                ?>
                                    <tr>
                                        <td><?= $lb['nama_lengkap'] ?></td>
                                        <td><?= $lb['keterangan'] ?></td>
                                        <td class="text-end text-success fw-bold">Rp <?= number_format($lb['nominal'],0,',','.') ?></td>
                                        <td class="text-center">
                                            <a href="index.php?page=setting_finance&tab=input_bonus&hapus_bonus=<?= $lb['id'] ?>" class="btn btn-sm text-danger" onclick="return confirm('Hapus bonus ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php 
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center py-3 text-muted small'>Tidak ada input bonus pada periode ini.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($active_tab == 'input_potongan'): ?>
        <div class="row g-4">
            <div class="col-12 mb-2">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body py-2 px-3">
                        <form method="GET" class="row g-2 align-items-center m-0">
                            <input type="hidden" name="page" value="setting_finance">
                            <input type="hidden" name="tab" value="input_potongan">
                            <div class="col-auto"><label class="small fw-bold text-muted">Filter Daftar Potongan:</label></div>
                            <div class="col-auto">
                                <select name="bulan" class="form-select form-select-sm border-0 bg-light">
                                    <?php for($m=1; $m<=12; $m++){ 
                                        $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                                        echo "<option value='$b' ".($b==$bulan_filter?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                                    } ?>
                                </select>
                            </div>
                            <div class="col-auto">
                                <select name="tahun" class="form-select form-select-sm border-0 bg-light">
                                    <?php for($t=2023; $t<=date('Y')+1; $t++){ 
                                        echo "<option value='$t' ".($t==$tahun_filter?'selected':'').">$t</option>"; 
                                    } ?>
                                </select>
                            </div>
                            <div class="col-auto"><button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i> Tampilkan</button></div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-danger text-white border-0 fw-bold">Input Potongan Manual</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3"><label class="small fw-bold">Karyawan</label>
                                <select name="user_id" class="form-select select2" required>
                                    <?php $qk=mysqli_query($conn,"SELECT id,nama_lengkap FROM users WHERE role!='Member' ORDER BY nama_lengkap ASC"); while($k=mysqli_fetch_assoc($qk)){ echo "<option value='{$k['id']}'>{$k['nama_lengkap']}</option>"; } ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="small fw-bold">Nominal Potongan (Rp)</label><input type="text" name="nominal" class="form-control uang" required placeholder="0"></div>
                            <div class="row mb-3"><div class="col-6"><label class="small fw-bold">Bulan</label><select name="bulan_potongan" class="form-select"><?php for($m=1;$m<=12;$m++){ $b=str_pad($m,2,'0',STR_PAD_LEFT); echo "<option value='$b' ".($b==date('m')?'selected':'').">".date('F',mktime(0,0,0,$m,1))."</option>"; } ?></select></div><div class="col-6"><label class="small fw-bold">Tahun</label><input type="number" name="tahun_potongan" class="form-control" value="<?= date('Y') ?>"></div></div>
                            <div class="mb-3"><label class="small fw-bold">Kategori/Alasan</label><input type="text" name="nama_potongan" class="form-control" placeholder="BPJS, Kasbon, dll" required></div>
                            <button type="submit" name="simpan_potongan" class="btn btn-danger w-100 fw-bold">Simpan Potongan</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-4 pt-2">
                    <div class="card-body text-center">
                        <h6 class="fw-bold mb-3 text-start">Daftar Potongan Periode Ini</h6>
                        <table class="table table-sm">
                            <thead><tr><th class="text-start">Karyawan</th><th class="text-start">Keterangan</th><th class="text-end">Nominal</th><th class="text-center">Aksi</th></tr></thead>
                            <tbody>
                                <?php 
                                $qp = mysqli_query($conn, "SELECT p.*, u.nama_lengkap 
                                                        FROM potongan_karyawan p 
                                                        JOIN users u ON p.user_id = u.id 
                                                        WHERE p.bulan = '$bulan_filter' 
                                                        AND p.tahun = '$tahun_filter'
                                                        ORDER BY p.tgl_input DESC");

                                if(mysqli_num_rows($qp) > 0){ 
                                    while($lp = mysqli_fetch_assoc($qp)){ 
                                ?>
                                    <tr>
                                        <td class="text-start"><?= $lp['nama_lengkap'] ?></td>
                                        <td class="text-start"><?= $lp['nama_potongan'] ?></td>
                                        <td class="text-end text-danger fw-bold">Rp <?= number_format($lp['nominal'],0,',','.') ?></td>
                                        <td class="text-center">
                                            <a href="index.php?page=setting_finance&tab=input_potongan&hapus_potongan=<?= $lp['id'] ?>" 
                                            class="btn btn-sm text-danger" 
                                            onclick="return confirm('Hapus potongan ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php 
                                    } 
                                } else { 
                                    echo "<tr><td colspan='4' class='text-muted py-3'>Tidak ada potongan manual pada periode ini</td></tr>"; 
                                } 
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($active_tab == 'approval'): ?>
            <div class="tab-pane fade show active">
                <div class="row g-4">
                    
                    <div class="col-12 mb-2">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-body py-2 px-3">
                                <form method="GET" class="row g-2 align-items-center m-0">
                                    <input type="hidden" name="page" value="setting_finance">
                                    <input type="hidden" name="tab" value="approval">
                                    <div class="col-auto"><label class="small fw-bold text-muted">Filter Riwayat:</label></div>
                                    <div class="col-auto">
                                        <select name="bulan" class="form-select form-select-sm border-0 bg-light">
                                            <?php for($m=1; $m<=12; $m++){ 
                                                $b=str_pad($m,2,'0',STR_PAD_LEFT); 
                                                echo "<option value='$b' ".($b==$bulan_filter?'selected':'').">".date('F', mktime(0,0,0,$m,1))."</option>"; 
                                            } ?>
                                        </select>
                                    </div>
                                    <div class="col-auto">
                                        <select name="tahun" class="form-select form-select-sm border-0 bg-light">
                                            <?php for($t=2023; $t<=date('Y')+1; $t++){ 
                                                echo "<option value='$t' ".($t==$tahun_filter?'selected':'').">$t</option>"; 
                                            } ?>
                                        </select>
                                    </div>
                                    <div class="col-auto"><button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i> Tampilkan</button></div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-warning p-2 rounded-3 me-3 text-white"><i class="fas fa-trophy"></i></div>
                            <h5 class="fw-bold mb-0">Manajemen Reward</h5>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-header bg-white py-3 border-bottom border-warning border-3">
                                <h6 class="fw-bold mb-0 text-warning">Menunggu Persetujuan Reward</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 350px;">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light small">
                                            <tr>
                                                <th class="ps-3">Karyawan</th>
                                                <th>Nominal</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $q_rew_pend = mysqli_query($conn, "SELECT r.*, u.nama_lengkap FROM reward_klaim r JOIN users u ON r.user_id = u.id WHERE r.status = 'Pending' ORDER BY r.tgl_klaim ASC");
                                            if(mysqli_num_rows($q_rew_pend) > 0) {
                                                while($rp = mysqli_fetch_assoc($q_rew_pend)){ ?>
                                                    <tr>
                                                        <td class="ps-3">
                                                            <div class="fw-bold small"><?= $rp['nama_lengkap'] ?></div>
                                                            <small class="text-muted"><?= date('d/m/y', strtotime($rp['tgl_klaim'])) ?></small>
                                                        </td>
                                                        <td class="text-success fw-bold small">Rp <?= number_format($rp['nominal'],0,',','.') ?></td>
                                                        <td class="text-center">
                                                            <form method="POST" id="form_reward_<?= $rp['id'] ?>">
                                                                <input type="hidden" name="id_reward" value="<?= $rp['id'] ?>">
                                                                <button type="button" onclick="prosesApproval('form_reward_<?= $rp['id'] ?>', 'aksi_reward', 'approve', 'Setujui reward ini?')" class="btn btn-xs btn-success text-white px-2 py-1 mb-1" style="font-size: 0.7rem;">
                                                                    <i class="fas fa-check"></i> Approve
                                                                </button>
                                                                <button type="button" onclick="prosesApproval('form_reward_<?= $rp['id'] ?>', 'aksi_reward', 'reject', 'Tolak reward ini?')" class="btn btn-xs btn-outline-danger px-2 py-1 mb-1" style="font-size: 0.7rem;">
                                                                    <i class="fas fa-times"></i> Tolak
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                            <?php } } else { echo "<tr><td colspan='3' class='text-center py-4 text-muted small'>Tidak ada antrean</td></tr>"; } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-light py-2 border-bottom font-monospace d-flex justify-content-between align-items-center" style="font-size: 0.7rem;">
                                <span>RIWAYAT REWARD (PERIODE INI)</span>
                            </div>
                            <div class="list-group list-group-flush" style="max-height: 250px; overflow-y: auto;">
                                <?php
                                $q_hist_rew = mysqli_query($conn, "SELECT r.*, u.nama_lengkap FROM reward_klaim r JOIN users u ON r.user_id = u.id WHERE r.status != 'Pending' AND MONTH(r.tgl_klaim) = '$bulan_filter' AND YEAR(r.tgl_klaim) = '$tahun_filter' ORDER BY r.tgl_klaim DESC");
                                
                                if(mysqli_num_rows($q_hist_rew) > 0) {
                                    while($hr = mysqli_fetch_assoc($q_hist_rew)){
                                        $st_color = ($hr['status'] == 'Approved') ? 'success' : 'danger';
                                ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                            <div class="small">
                                                <strong><?= $hr['nama_lengkap'] ?></strong><br>
                                                <span class="text-muted">Rp <?= number_format($hr['nominal'],0,',','.') ?></span>
                                                <span style="font-size: 0.65rem;" class="d-block text-secondary"><?= date('d M Y', strtotime($hr['tgl_klaim'])) ?></span>
                                            </div>
                                            <span class="badge bg-<?= $st_color ?>-subtle text-<?= $st_color ?> rounded-pill" style="font-size: 0.6rem;"><?= $hr['status'] ?></span>
                                        </div>
                                <?php 
                                    } 
                                } else { 
                                    echo "<div class='p-3 text-center text-muted small'>Belum ada riwayat di periode ini.</div>";
                                } 
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary p-2 rounded-3 me-3 text-white"><i class="fas fa-hand-holding-usd"></i></div>
                            <h5 class="fw-bold mb-0">Manajemen Komisi</h5>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-header bg-white py-3 border-bottom border-primary border-3">
                                <h6 class="fw-bold mb-0 text-primary">Menunggu Persetujuan Komisi</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 350px;">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light small">
                                            <tr>
                                                <th class="ps-3">Karyawan</th>
                                                <th>Nominal</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $q_kom_pend = mysqli_query($conn, "SELECT c.*, u.nama_lengkap FROM komisi_klaim c JOIN users u ON c.user_id = u.id WHERE c.status = 'Pending' ORDER BY c.tgl_request ASC");
                                            if(mysqli_num_rows($q_kom_pend) > 0) {
                                                while($cp = mysqli_fetch_assoc($q_kom_pend)){ ?>
                                                    <tr>
                                                        <td class="ps-3">
                                                            <div class="fw-bold small"><?= $cp['nama_lengkap'] ?></div>
                                                            <small class="text-muted"><?= date('d/m/y', strtotime($cp['tgl_request'])) ?></small>
                                                        </td>
                                                        <td class="text-primary fw-bold small">Rp <?= number_format($cp['nominal'],0,',','.') ?></td>
                                                        <td class="text-center">
                                                            <form method="POST" id="form_komisi_<?= $cp['id'] ?>">
                                                                <input type="hidden" name="id_klaim" value="<?= $cp['id'] ?>">
                                                                <button type="button" onclick="prosesApproval('form_komisi_<?= $cp['id'] ?>', 'aksi_klaim', 'approve', 'Setujui komisi ini?')" class="btn btn-xs btn-primary text-white px-2 py-1 mb-1" style="font-size: 0.7rem;">
                                                                    <i class="fas fa-check"></i> Approve
                                                                </button>
                                                                <button type="button" onclick="prosesApproval('form_komisi_<?= $cp['id'] ?>', 'aksi_klaim', 'reject', 'Tolak komisi ini?')" class="btn btn-xs btn-outline-danger px-2 py-1 mb-1" style="font-size: 0.7rem;">
                                                                    <i class="fas fa-times"></i> Tolak
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                            <?php } } else { echo "<tr><td colspan='3' class='text-center py-4 text-muted small'>Tidak ada antrean</td></tr>"; } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-light py-2 border-bottom font-monospace d-flex justify-content-between align-items-center" style="font-size: 0.7rem;">
                                <span>RIWAYAT KOMISI (PERIODE INI)</span>
                            </div>
                            <div class="list-group list-group-flush" style="max-height: 250px; overflow-y: auto;">
                                <?php
                                $q_hist_kom = mysqli_query($conn, "SELECT c.*, u.nama_lengkap FROM komisi_klaim c JOIN users u ON c.user_id = u.id WHERE c.status != 'Pending' AND MONTH(c.tgl_request) = '$bulan_filter' AND YEAR(c.tgl_request) = '$tahun_filter' ORDER BY c.tgl_request DESC");
                                
                                if(mysqli_num_rows($q_hist_kom) > 0) {
                                    while($hc = mysqli_fetch_assoc($q_hist_kom)){
                                        $st_color = ($hc['status'] == 'Approved') ? 'success' : 'danger';
                                ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                            <div class="small">
                                                <strong><?= $hc['nama_lengkap'] ?></strong><br>
                                                <span class="text-muted">Rp <?= number_format($hc['nominal'],0,',','.') ?></span>
                                                <span style="font-size: 0.65rem;" class="d-block text-secondary"><?= date('d M Y', strtotime($hc['tgl_request'])) ?></span>
                                            </div>
                                            <span class="badge bg-<?= $st_color ?>-subtle text-<?= $st_color ?> rounded-pill" style="font-size: 0.6rem;"><?= $hc['status'] ?></span>
                                        </div>
                                <?php 
                                    } 
                                } else {
                                    echo "<div class='p-3 text-center text-muted small'>Belum ada riwayat di periode ini.</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            function prosesApproval(formId, inputName, actionValue, message) {
                Swal.fire({
                    title: 'Konfirmasi',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: actionValue === 'approve' ? '#28a745' : '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: actionValue === 'approve' ? 'Ya, Approve' : 'Ya, Tolak',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const targetForm = document.getElementById(formId);
                        if (targetForm) {
                            let inputAksi = targetForm.querySelector(`input[name="${inputName}"]`);
                            if (!inputAksi) {
                                inputAksi = document.createElement('input');
                                inputAksi.type = 'hidden';
                                inputAksi.name = inputName;
                                targetForm.appendChild(inputAksi);
                            }
                            inputAksi.value = actionValue;
                            targetForm.submit();
                        } else {
                            alert('Gagal menemukan form ID: ' + formId);
                        }
                    }
                });
            }
            </script>
        

        <?php elseif ($active_tab == 'konfigurasi'): ?>
        <div class="tab-pane fade show active">
            <div class="row g-4">
                
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-warning bg-opacity-10 text-warning border-0">
                            <h6 class="fw-bold mb-0"><i class="fas fa-cog me-2"></i>Persentase Komisi Global (Default)</h6>
                        </div>
                        <div class="card-body">
                            <p class="small text-muted mb-3">Persentase ini digunakan secara otomatis jika nilai pada Master Paket di bawah ini adalah 0.</p>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="fw-bold small">Komisi Personal Trainer (%)</label>
                                    <div class="input-group">
                                        <input type="number" name="persen_pt" id="input_pt" class="form-control" value="<?= floatval($persen_pt) ?>" oninput="document.getElementById('input_gym').value = 100 - this.value">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="fw-bold small">Pemasukan Gym (%)</label>
                                    <div class="input-group">
                                        <input type="number" id="input_gym" class="form-control bg-light" value="<?= floatval($persen_gym) ?>" readonly>
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <button type="submit" name="simpan_config" class="btn btn-warning w-100 fw-bold">Simpan Default</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-primary bg-opacity-10 text-primary border-0 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0"><i class="fas fa-list-alt me-2"></i>Pengaturan Komisi per Paket</h6>
                            <span class="badge bg-primary">Override Setting Global</span>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info small py-2 mb-3">
                                <i class="fas fa-info-circle me-1"></i> Isi <b>0</b> untuk menggunakan nilai global (<?= $persen_pt ?>%).
                            </div>
                            
                            <form method="POST">
                                <div class="table-responsive" style="max-height: 400px; overflow-y:auto;">
                                    <table class="table table-sm table-bordered table-hover align-middle mb-0">
                                        <thead class="bg-light sticky-top" style="z-index: 1;">
                                            <tr>
                                                <th>Nama Paket</th>
                                                <th width="120">Harga</th>
                                                <th width="150">Komisi (%)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $q_paket_all = mysqli_query($conn, "SELECT * FROM master_paket ORDER BY nama_paket ASC");
                                            if(mysqli_num_rows($q_paket_all) > 0) {
                                                while($pkg = mysqli_fetch_assoc($q_paket_all)) {
                                                    $harga_view = isset($pkg['harga']) ? number_format($pkg['harga'],0,',','.') : '0';
                                                    $persen_view = isset($pkg['persentase_komisi']) ? floatval($pkg['persentase_komisi']) : 0;
                                            ?>
                                            <tr>
                                                <td class="small fw-bold">
                                                    <?= $pkg['nama_paket'] ?>
                                                    <input type="hidden" name="id_paket[]" value="<?= $pkg['id'] ?>">
                                                </td>
                                                <td class="small text-muted text-nowrap">Rp <?= $harga_view ?></td>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" step="0.1" min="0" max="100" name="persen_komisi[]" class="form-control" value="<?= $persen_view ?>">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php 
                                                }
                                            } else {
                                                echo "<tr><td colspan='3' class='text-center text-muted py-3'>Belum ada data Master Paket.</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3 text-end">
                                    <button type="submit" name="simpan_persen_paket" class="btn btn-primary fw-bold">
                                        <i class="fas fa-save me-2"></i>Update Komisi Paket
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
<script>
    $(document).ready(function(){
        $('.uang').mask('000.000.000.000', {reverse: true});
        if($('.select2').length) { $('.select2').select2({ theme: 'bootstrap-5', width: '100%' }); }
    });

    // FUNGSI KONFIRMASI (REWARD & KOMISI)
    function konfirmasiAksi(tipe, id, nama, nominal, kategori) {
        let title = (tipe === 'approve') ? 'Setujui Pencairan?' : 'Tolak Pencairan?';
        let btnColor = (tipe === 'approve') ? '#198754' : '#dc3545';
        let formId = 'form-' + tipe + '-' + kategori + '-' + id;
        
        let text = (kategori === 'reward') 
            ? `Setujui Reward <b>${nama}</b> sebesar <b>Rp ${nominal}</b>?` 
            : `Setujui Klaim Komisi <b>${nama}</b> sebesar <b>Rp ${nominal}</b>?`;

        Swal.fire({
            title: title,
            html: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: btnColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Lanjutkan'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(formId).submit();
            }
        });
    }
</script>