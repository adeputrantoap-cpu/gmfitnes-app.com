<?php
// 1. Proteksi & Koneksi
if (!isset($_SESSION)) { session_start(); }
if (!isset($conn)) include "config/koneksi.php";

// =============================================================================
// LOGIKA IDENTIFIKASI MEMBER
// =============================================================================
$target_id_db = "";
$role_saat_ini = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// -----------------------------------------------------------
// KASUS 1: YANG LOGIN ADALAH MEMBER
// -----------------------------------------------------------
if ($role_saat_ini == 'Member') {
    if (isset($_SESSION['member_id']) && !empty($_SESSION['member_id'])) {
        $target_id_db = $_SESSION['member_id'];
    } 
    else if (isset($_SESSION['username'])) {
        $uname_session = mysqli_real_escape_string($conn, $_SESSION['username']);
        $q_cari = mysqli_query($conn, "SELECT member_id FROM members WHERE username = '$uname_session'");
        
        if ($row_cari = mysqli_fetch_assoc($q_cari)) {
            $target_id_db = $row_cari['member_id'];
            $_SESSION['member_id'] = $target_id_db; 
        } else {
            echo "<script>alert('Error: Data member tidak ditemukan.'); window.location='logout.php';</script>"; exit;
        }
    }
    else {
        echo "<script>alert('Sesi tidak valid. Silakan login ulang.'); window.location='login.php';</script>"; exit;
    }
}

// -----------------------------------------------------------
// KASUS 2: ADMIN / STAFF MEMBUKA PROFIL ORANG LAIN
// -----------------------------------------------------------
else {
    if (isset($_GET['id']) && !empty($_GET['id'])) {
        $target_id_url = mysqli_real_escape_string($conn, $_GET['id']);
        $q_cek = mysqli_query($conn, "SELECT member_id FROM members WHERE id = '$target_id_url' OR member_id = '$target_id_url'");
        
        if ($r_cek = mysqli_fetch_assoc($q_cek)) {
            $target_id_db = $r_cek['member_id']; 
        } else {
            echo "<script>alert('Data Member tidak ditemukan!'); window.history.back();</script>"; exit;
        }
    } else {
        echo "<script>alert('Parameter ID tidak ditemukan!'); window.location='index.php?page=profil_data';</script>"; exit;
    }
}

// =============================================================================
// 2. AMBIL DATA MEMBER LENGKAP
// =============================================================================
$q = mysqli_query($conn, "SELECT * FROM members WHERE member_id = '$target_id_db'");
$m = mysqli_fetch_assoc($q);

if (!$m) {
    echo "<script>alert('Terjadi kesalahan data.'); window.history.back();</script>"; exit;
}

// =============================================================================
// PROSES SIMPAN DATA BODY ANALYTIC
// =============================================================================
if (isset($_POST['simpan_body'])) {
    $tgl        = $_POST['tanggal'];
    $bb         = !empty($_POST['berat_badan']) ? $_POST['berat_badan'] : 0;
    $tb         = !empty($_POST['tinggi_badan']) ? $_POST['tinggi_badan'] : 0;
    $tulang     = !empty($_POST['massa_tulang']) ? $_POST['massa_tulang'] : 0;
    $otot       = !empty($_POST['massa_otot']) ? $_POST['massa_otot'] : 0;
    $lemak      = !empty($_POST['lemak_tubuh']) ? $_POST['lemak_tubuh'] : 0;
    $visceral   = !empty($_POST['lemak_perut']) ? $_POST['lemak_perut'] : 0;
    $lingkar    = !empty($_POST['lingkar_perut']) ? $_POST['lingkar_perut'] : 0;
    
    $bmi = 0;
    if ($tb > 0) {
        $tb_m = $tb / 100;
        $bmi = $bb / ($tb_m * $tb_m);
    }

    $q_add = "INSERT INTO body_analytics (member_id, tanggal, berat_badan, tinggi_badan, bmi, massa_tulang, massa_otot, lemak_tubuh, lemak_perut, lingkar_perut) 
              VALUES ('".$m['member_id']."', '$tgl', '$bb', '$tb', '$bmi', '$tulang', '$otot', '$lemak', '$visceral', '$lingkar')";
    
    if (mysqli_query($conn, $q_add)) {
        $redirect_id = isset($_GET['id']) ? $_GET['id'] : $m['member_id'];
        echo "<script>
            Swal.fire('Berhasil', 'Data tersimpan!', 'success').then(() => {
                window.location = 'index.php?page=profil_body&id=$redirect_id';
            });
        </script>";
    } else {
        echo "<script>Swal.fire('Gagal', 'DB Error: " . mysqli_error($conn) . "', 'error');</script>";
    }
}

// =============================================================================
// AMBIL DATA TERAKHIR & HISTORI
// =============================================================================
$q_body_last = mysqli_query($conn, "SELECT * FROM body_analytics WHERE member_id = '".$m['member_id']."' ORDER BY tanggal DESC LIMIT 1");
$body = mysqli_fetch_assoc($q_body_last);

if ($body === null) { $body = []; }

// Siapkan variabel data terakhir untuk Value Input Form
$bb_curr      = $body['berat_badan'] ?? '';
$tb_curr      = $body['tinggi_badan'] ?? '';
$bmi_curr     = $body['bmi'] ?? 0;
$tulang_curr  = $body['massa_tulang'] ?? '';
$otot_curr    = $body['massa_otot'] ?? '';
$lemak_curr   = $body['lemak_tubuh'] ?? '';
$visceral_curr= $body['lemak_perut'] ?? '';
$lingkar_curr = $body['lingkar_perut'] ?? '';

// LOGIKA GENDER
$gender_db = strtolower(trim($m['gender'] ?? ''));
if (strpos($gender_db, 'puan') !== false || strpos($gender_db, 'wanita') !== false || $gender_db == 'female' || $gender_db == 'f') {
    $gender_img_url = 'assets/img/body_female.png';
    $gender_label = "WANITA";
    $gender_class = "text-pink"; 
} else {
    $gender_img_url = 'assets/img/body_male.png';
    $gender_label = "PRIA";
    $gender_class = "text-primary";
}
$gender_img_url .= "?v=" . time();
?>

<style>
    .body-scan-container {
        position: relative;
        height: 260px; 
        display: flex;
        justify-content: center;
        align-items: flex-end; 
        background: radial-gradient(circle at center, rgba(240,242,245,1) 0%, rgba(255,255,255,0) 70%);
        overflow: hidden;
        padding-top: 55px; 
        padding-bottom: 5px;
    }
    .body-img {
        height: 100%;
        width: auto;
        z-index: 2;
        transition: transform 0.5s ease-in-out;
        filter: drop-shadow(0 5px 10px rgba(0,0,0,0.1));
    }
    .body-img:hover { transform: scale(1.02); }
    .scan-line {
        position: absolute;
        width: 100%;
        height: 3px;
        background: #0d6efd;
        box-shadow: 0 0 15px #0d6efd, 0 0 30px #6610f2;
        top: 0;
        z-index: 3;
        animation: scanBody 4s infinite ease-in-out;
        opacity: 0.8;
    }
    @keyframes scanBody {
        0% { top: 0%; opacity: 0; }
        15% { opacity: 1; }
        85% { opacity: 1; }
        100% { top: 100%; opacity: 0; }
    }
    .text-pink { color: #d63384 !important; }
    .table-responsive-custom::-webkit-scrollbar { height: 8px; }
    .table-responsive-custom::-webkit-scrollbar-thumb { background: #dee2e6; border-radius: 4px; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-0"><i class="fas fa-child me-2"></i>Body Analytics</h3>
            <p class="text-muted small mb-0">Analisis komposisi tubuh dan perkembangan fisik.</p>
        </div>
        <div>
            <?php if($_SESSION['role'] != 'Member'): ?>
            <a href="index.php?page=profil_data" class="btn btn-light border fw-bold text-secondary">
                <i class="fas fa-arrow-left me-2"></i>Data Member
            </a>
            <?php endif; ?>
            <button class="btn btn-primary fw-bold shadow-sm ms-2" data-bs-toggle="modal" data-bs-target="#modalAddBody">
                <i class="fas fa-plus me-2"></i>Update Data
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex align-items-center">
                <div class="me-3">
                    <?php 
                        $file_foto = !empty($m['foto']) ? $m['foto'] : 'default.png';
                        if (file_exists('assets/img/members/'.$file_foto)) {
                            $path_foto = 'assets/img/members/'.$file_foto;
                        } else {
                            $path_foto = 'assets/img/default.png';
                        }
                    ?>
                    <img src="<?= $path_foto ?>?v=<?= time() ?>" class="rounded-circle border" width="50" height="50" style="object-fit: cover;">
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $m['nama'] ?></h5>
                    <small class="text-muted"><?= $m['member_id'] ?> • <?= $m['gender'] ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                <div class="card-body p-0">
                    <div class="body-scan-container">
                        <div class="scan-line"></div>
                        <img src="<?= $gender_img_url ?>" class="body-img" alt="Anatomi Tubuh" onerror="this.src='https://via.placeholder.com/350x600?text=Body+Image+Not+Found';">
                        
                        <div class="position-absolute top-50 start-0 translate-middle-y ms-2" style="z-index: 4;">
                            <div class="bg-white p-1 px-2 rounded-3 shadow-sm mb-2 border-start border-3 border-primary" style="opacity: 0.9;">
                                <small class="text-muted d-block" style="font-size: 0.6rem;">TINGGI</small>
                                <span class="fw-bold small"><?= $tb_curr > 0 ? $tb_curr . ' cm' : '-' ?></span>
                            </div>
                            <div class="bg-white p-1 px-2 rounded-3 shadow-sm border-start border-3 border-info" style="opacity: 0.9;">
                                <small class="text-muted d-block" style="font-size: 0.6rem;">BERAT</small>
                                <span class="fw-bold small"><?= $bb_curr > 0 ? $bb_curr . ' kg' : '-' ?></span>
                            </div>
                        </div>

                        <div class="position-absolute top-0 start-50 translate-middle-x mt-2 bg-white px-2 py-1 rounded-pill shadow-sm border fw-bold ls-1 <?= $gender_class ?>" style="font-size: 0.65rem; z-index: 4;">
                            <i class="fas fa-venus-mars me-1"></i>ANATOMI <?= $gender_label ?>
                        </div>
                    </div>

                    <div class="p-3 bg-white border-top position-relative" style="z-index: 5;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold small text-dark">BMI Score: <?= $bmi_curr > 0 ? number_format($bmi_curr, 1) : '-' ?></span>
                            <?php
                                $status_bmi = "N/A"; $color_bmi = "secondary";
                                if($bmi_curr > 0) {
                                    if($bmi_curr < 18.5) { $status_bmi="Kurus"; $color_bmi="info"; }
                                    elseif($bmi_curr >= 18.5 && $bmi_curr < 25) { $status_bmi="Normal"; $color_bmi="success"; }
                                    elseif($bmi_curr >= 25 && $bmi_curr < 30) { $status_bmi="Gemuk"; $color_bmi="warning"; }
                                    elseif($bmi_curr >= 30) { $status_bmi="Obesitas"; $color_bmi="danger"; }
                                }
                            ?>
                            <span class="badge bg-<?= $color_bmi ?>" style="font-size: 0.7rem;"><?= $status_bmi ?></span>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 4px;">
                            <div class="progress-bar bg-info" style="width: 18.5%" data-bs-toggle="tooltip" title="Kurus"></div>
                            <div class="progress-bar bg-success" style="width: 25%" data-bs-toggle="tooltip" title="Normal"></div>
                            <div class="progress-bar bg-warning" style="width: 25%" data-bs-toggle="tooltip" title="Gemuk"></div>
                            <div class="progress-bar bg-danger" style="width: 31.5%" data-bs-toggle="tooltip" title="Obesitas"></div>
                        </div>
                        
                        <?php 
                            $pos = ($bmi_curr / 40) * 100; 
                            if($pos > 100) $pos = 100; if($pos < 0) $pos = 0;
                        ?>
                        <div style="position: relative; height: 15px; margin-top: -5px;">
                            <div style="position: absolute; left: <?= $pos ?>%; transform: translateX(-50%); transition: left 1s ease-out; opacity: <?= $bmi_curr > 0 ? 1 : 0 ?>;">
                                <i class="fas fa-caret-up text-dark fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 col-xl-8">
            <div class="row g-3">
                <?php 
                    $stats = [
                        ['label' => 'Massa Tulang', 'val' => $body['massa_tulang'] ?? '-', 'unit' => 'kg', 'icon' => 'fa-bone', 'color' => 'secondary'],
                        ['label' => 'Massa Otot', 'val' => $body['massa_otot'] ?? '-', 'unit' => 'kg', 'icon' => 'fa-dumbbell', 'color' => 'danger'],
                        ['label' => 'Lemak Tubuh', 'val' => $body['lemak_tubuh'] ?? '-', 'unit' => '%', 'icon' => 'fa-tint', 'color' => 'warning'],
                        ['label' => 'Lemak Perut', 'val' => $body['lemak_perut'] ?? '-', 'unit' => 'Lvl', 'icon' => 'fa-fire', 'color' => 'orange'],
                        ['label' => 'Lingkar Perut', 'val' => $body['lingkar_perut'] ?? '-', 'unit' => 'cm', 'icon' => 'fa-ruler-horizontal', 'color' => 'primary'],
                        ['label' => 'Update Terakhir', 'val' => !empty($body['tanggal']) ? date('d/m/y', strtotime($body['tanggal'])) : '-', 'unit' => '', 'icon' => 'fa-calendar-check', 'color' => 'success'],
                    ];
                    foreach($stats as $s):
                ?>
                <div class="col-6 col-md-4">
                    <div class="card border-0 shadow-sm h-100 hover-shadow transition-all">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center mb-2">
                                <div class="bg-<?= $s['color'] ?> bg-opacity-10 p-2 rounded-circle me-2 text-<?= $s['color'] ?>">
                                    <i class="fas <?= $s['icon'] ?>"></i>
                                </div>
                                <small class="text-muted fw-bold ls-1" style="font-size: 0.65rem;"><?= strtoupper($s['label']) ?></small>
                            </div>
                            <h5 class="fw-bold mb-0 text-dark"><?= $s['val'] ?><small class="fs-6 text-muted fw-normal ms-1"><?= $s['unit'] ?></small></h5>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-history me-2"></i>Riwayat Analisis (10 Terakhir)</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom px-4 pb-4 pt-3">
                        <?php
                        $q_hist = mysqli_query($conn, "SELECT * FROM body_analytics WHERE member_id = '".$m['member_id']."' ORDER BY tanggal DESC LIMIT 10");
                        $dates = [];
                        $data_rows = [
                            'Berat Badan (kg)' => [],
                            'BMI Score' => [],
                            'Massa Tulang (kg)' => [],
                            'Massa Otot (kg)' => [],
                            'Lemak Tubuh (%)' => [],
                            'Lemak Perut (Lvl)' => [],
                            'Lingkar Perut (cm)' => []
                        ];

                        if(mysqli_num_rows($q_hist) > 0) {
                            while($h = mysqli_fetch_assoc($q_hist)) {
                                $dates[] = date('d/m/y', strtotime($h['tanggal']));
                                $data_rows['Berat Badan (kg)'][] = $h['berat_badan'];
                                $data_rows['BMI Score'][] = $h['bmi'];
                                $data_rows['Massa Tulang (kg)'][] = $h['massa_tulang'];
                                $data_rows['Massa Otot (kg)'][] = $h['massa_otot'];
                                $data_rows['Lemak Tubuh (%)'][] = $h['lemak_tubuh'];
                                $data_rows['Lemak Perut (Lvl)'][] = $h['lemak_perut'];
                                $data_rows['Lingkar Perut (cm)'][] = $h['lingkar_perut'];
                            }
                        }
                        ?>
                        
                        <table class="table table-bordered table-sm text-center mb-0 align-middle" style="min-width: 700px;">
                            <thead>
                                <tr class="bg-light text-secondary">
                                    <th class="text-start p-2 bg-light" style="position:sticky; left:0; width:160px; z-index:5; border-right: 2px solid #dee2e6;">INDIKATOR</th>
                                    <?php foreach($dates as $d): ?>
                                        <th class="p-2"><?= $d ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($dates)): ?>
                                    <tr><td colspan="2" class="text-muted py-5 fst-italic">Belum ada riwayat pengukuran. Silakan update data.</td></tr>
                                <?php else: ?>
                                    <?php foreach($data_rows as $label => $values): ?>
                                    <tr>
                                        <td class="text-start fw-bold bg-white text-dark p-2" style="position:sticky; left:0; z-index:5; border-right: 2px solid #dee2e6;"><?= $label ?></td>
                                        <?php foreach($values as $v): ?>
                                            <td class="p-2"><?= $v ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-chart-line me-2"></i>Grafik Perkembangan</h6>
                </div>
                <div class="card-body p-4">
                    <canvas id="bodyProgressChart" style="width: 100%; height: 350px;"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAddBody" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-primary text-white px-4">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Update Data Tubuh</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body px-4 py-4">
                    <div class="alert alert-info border-0 d-flex align-items-center small mb-4">
                        <i class="fas fa-info-circle fa-lg me-3"></i>
                        <div>Form ini otomatis terisi data terakhir. Ubah angka pada kolom yang mengalami perubahan.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase ls-1">Tanggal Pengukuran</label>
                        <input type="date" name="tanggal" class="form-control fw-bold" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">Pengukuran Wajib</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <label class="form-label small">Berat Badan (kg) <span class="text-danger">*</span></label>
                            <input type="number" step="0.1" name="berat_badan" class="form-control fw-bold" value="<?= $bb_curr ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                            <input type="number" name="tinggi_badan" class="form-control fw-bold" value="<?= $tb_curr ?>" required>
                        </div>
                    </div>

                    <h6 class="fw-bold text-secondary mb-3 pb-2 border-bottom">Analisis Komposisi (Opsional)</h6>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small text-muted">Massa Tulang</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.1" name="massa_tulang" class="form-control" value="<?= $tulang_curr ?>">
                                <span class="input-group-text bg-light">kg</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Massa Otot</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.1" name="massa_otot" class="form-control" value="<?= $otot_curr ?>">
                                <span class="input-group-text bg-light">kg</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Lemak Tubuh</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.1" name="lemak_tubuh" class="form-control" value="<?= $lemak_curr ?>">
                                <span class="input-group-text bg-light">%</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Lemak Perut (Visceral)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="lemak_perut" class="form-control" value="<?= $visceral_curr ?>">
                                <span class="input-group-text bg-light">Lvl</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-muted">Lingkar Perut</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.1" name="lingkar_perut" class="form-control" value="<?= $lingkar_curr ?>">
                                <span class="input-group-text bg-light">cm</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-light text-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_body" class="btn btn-primary fw-bold px-4">
                        <i class="fas fa-save me-2"></i>Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        <?php if(!empty($dates)): ?>
        const ctx = document.getElementById('bodyProgressChart').getContext('2d');
        
        const labels = <?= json_encode(array_reverse($dates)) ?>;
        const dataBB = <?= json_encode(array_reverse($data_rows['Berat Badan (kg)'])) ?>;
        const dataOtot = <?= json_encode(array_reverse($data_rows['Massa Otot (kg)'])) ?>;
        const dataLemak = <?= json_encode(array_reverse($data_rows['Lemak Tubuh (%)'])) ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Berat Badan (kg)',
                        data: dataBB,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 5
                    },
                    {
                        label: 'Massa Otot (kg)',
                        data: dataOtot,
                        borderColor: '#dc3545',
                        backgroundColor: 'transparent',
                        tension: 0.4,
                        borderDash: [5, 5],
                        pointStyle: 'rectRot',
                        pointRadius: 6
                    },
                    {
                        label: 'Lemak Tubuh (%)',
                        data: dataLemak,
                        borderColor: '#ffc107',
                        backgroundColor: 'transparent',
                        tension: 0.4,
                        pointStyle: 'triangle',
                        pointRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false, 
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: false }
                }
            }
        });
        <?php endif; ?>
    });
</script>