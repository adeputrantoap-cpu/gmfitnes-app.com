<?php
// Pastikan koneksi database tersedia
if (!isset($conn)) include "config/koneksi.php";
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

// Cek Role User Login
$role_login = $_SESSION['role'] ?? 'Staff';
$my_id = $_SESSION['member_id'] ?? '';

// =============================================================================
// LOGIKA STATUS GLOBAL (UNTUK ANIMASI BESAR)
// =============================================================================
$filter_status = "";
if ($role_login == 'Member' && !empty($my_id)) {
    $filter_status = " AND member_id = '$my_id'";
}

// Cek apakah ada latihan yang sedang berlangsung (Ongoing)
$q_global = mysqli_query($conn, "SELECT COUNT(*) as total FROM training_log WHERE status = 'Ongoing' $filter_status");
$d_global = mysqli_fetch_assoc($q_global);
$total_ongoing = $d_global['total'];

// Tentukan Class CSS dan Teks berdasarkan status
if ($total_ongoing > 0) {
    $anim_class = 'running-stopwatch';
    $anim_color = 'text-danger';
    $status_title = ($role_login == 'Member') ? "Latihan Sedang Berlangsung!" : "Mode Latihan Aktif";
    $status_desc = "$total_ongoing Sesi Latihan sedang berjalan saat ini.";
} else {
    $anim_class = 'static-stopwatch';
    $anim_color = 'text-muted opacity-25';
    $status_title = "Tidak Ada Aktivitas";
    $status_desc = "Belum ada sesi latihan yang dimulai.";
}

// =============================================================================
// FUNGSI RENDER TABEL (PT & KELAS)
// =============================================================================
function renderTrainingTable($conn, $kategori) {
    global $today, $role_login, $my_id;

    $filter_member = "";
    if ($role_login == 'Member' && !empty($my_id)) {
        $filter_member = " AND m.member_id = '$my_id'";
    }

    $col_trainer = ($kategori == 'PT') ? 'trainer_pt_id' : 'trainer_kelas_id';

    // QUERY UTAMA (ONGOING / AKTIF)
    $sql = "SELECT m.member_id, m.nama, m.foto, 
                   m.sisa_sesi_pt, m.sisa_sesi_kelas,
                   t.id as log_id, t.waktu_mulai, t.status as status_latih,
                   u_actual.nama_lengkap as nama_trainer_actual,
                   
                   -- SUBQUERY: AMBIL TRAINER DARI PAKET YANG AKTIF SAAT INI
                   (SELECT u_pkt.nama_lengkap
                    FROM transaksi trx
                    JOIN transaksi_detail td ON trx.id_transaksi = td.id_transaksi
                    JOIN users u_pkt ON td.$col_trainer = u_pkt.id
                    WHERE trx.member_id = m.member_id
                    AND trx.tgl_selesai >= '$today'
                    AND td.$col_trainer IS NOT NULL
                    ORDER BY trx.tgl_bayar DESC LIMIT 1
                   ) as trainer_paket,

                   (SELECT COUNT(*) FROM kehadiran k 
                    WHERE k.uid_kartu = m.member_id 
                    AND k.status = 'Inside' 
                    AND DATE(k.jam_masuk) = '$today') as is_checked_in

            FROM members m
            LEFT JOIN training_log t ON m.member_id = t.member_id AND t.status = 'Ongoing' AND t.kategori = '$kategori'
            LEFT JOIN users u_actual ON t.trainer_id = u_actual.karyawan_id
            
            WHERE ((t.status = 'Ongoing') 
            OR ('$kategori' = 'PT' AND m.sisa_sesi_pt > 0) 
            OR ('$kategori' = 'Kelas' AND m.sisa_sesi_kelas > 0))
            $filter_member
            ORDER BY t.status DESC, m.nama ASC";

    $q = mysqli_query($conn, $sql);
    
    $colspan = ($role_login == 'Member') ? 7 : 8; 

    if (mysqli_num_rows($q) == 0) {
        echo "<tr><td colspan='$colspan' class='text-center py-5 text-muted'>Tidak ada member aktif untuk kategori ini.</td></tr>";
        return;
    }

    while ($row = mysqli_fetch_assoc($q)) {
        $sisa = ($kategori == 'PT') ? $row['sisa_sesi_pt'] : $row['sisa_sesi_kelas'];
        $is_training = ($row['status_latih'] == 'Ongoing');
        $is_checked_in = ($row['is_checked_in'] > 0); 
        
        // Ambil nama trainer paket (untuk dikirim ke modal selesai)
        $nama_trainer_paket_raw = !empty($row['trainer_paket']) ? $row['trainer_paket'] : 'Bebas/Any';

        if ($is_training) {
            $start_time_js = strtotime($row['waktu_mulai']) * 1000;
            $timer_display = "<span class='badge bg-warning text-dark fw-bold live-timer' data-start='$start_time_js'><i class='fas fa-clock me-1'></i> 00:00:00</span>";
            
            $btn_class  = 'btn-danger';
            $btn_icon   = '<i class="fas fa-stop-circle me-1"></i>';
            $btn_text   = 'Akhiri';
            // UPDATE: Kirim parameter nama trainer paket ke fungsi confirmEnd
            $btn_action = "confirmEnd('".$row['log_id']."', '".addslashes($nama_trainer_paket_raw)."')";
            
            $status_badge = '<span class="badge bg-success animate__animated animate__pulse animate__infinite">Latihan...</span>';
            $trainer_actual = $row['nama_trainer_actual'];
            
        } else {
            $timer_display = '-';
            $status_badge = '<span class="badge bg-secondary">Menunggu</span>';
            $trainer_actual = '-';

            if ($is_checked_in) {
                $btn_class  = 'btn-primary';
                $btn_icon   = '<i class="fas fa-play-circle me-1"></i>';
                $btn_text   = 'Mulai';
                $btn_action = "openModalLatih('".$row['member_id']."', '".addslashes($row['nama'])."', '$kategori', '$sisa')";
            } else {
                $btn_class  = 'btn-secondary opacity-75';
                $btn_icon   = '<i class="fas fa-lock me-1"></i>';
                $btn_text   = 'Mulai';
                $btn_action = "alertCheckinRequired('".addslashes($row['nama'])."')";
            }
        }

        // Display Kolom Trainer Paket
        $trainer_paket_display = $nama_trainer_paket_raw;
        if($nama_trainer_paket_raw == 'Bebas/Any') $trainer_paket_display = '<span class="text-muted fst-italic small">Bebas / Any</span>';

        // Highlight jika Trainer Aktual BEDA dengan Trainer Paket
        $trainer_actual_display = $trainer_actual;
        if($is_training && $nama_trainer_paket_raw != 'Bebas/Any' && $trainer_actual != $nama_trainer_paket_raw) {
            $trainer_actual_display = "<span class='text-danger fw-bold' title='Beda dengan paket!'>$trainer_actual <i class='fas fa-exclamation-circle'></i></span>";
        } elseif ($is_training) {
            $trainer_actual_display = "<span class='text-success fw-bold'>$trainer_actual</span>";
        }

        // Foto
        $foto_db = $row['foto'] ?? '';
        $path_foto = 'assets/img/members/' . $foto_db;
        if (!file_exists($path_foto)) { $path_foto = 'assets/img/users/' . $foto_db; }
        $foto_src = (!empty($foto_db) && file_exists($path_foto)) ? $path_foto : 'assets/img/default.png';

        echo "<tr>
            <td>
                <div class='d-flex align-items-center'>
                    <img src='$foto_src' class='rounded-circle me-2 shadow-sm' width='40' height='40' style='object-fit:cover;' onerror=\"this.onerror=null; this.src='assets/img/default.png';\">
                    <div>
                        <div class='fw-bold text-dark'>{$row['nama']}</div>
                        <small class='text-muted'>{$row['member_id']}</small>
                    </div>
                </div>
            </td>
            <td><span class='badge bg-info text-dark fs-6'>$sisa Sesi</span></td>
            <td class='small'>$trainer_paket_display</td>
            <td>$status_badge</td>
            <td>$trainer_actual_display</td>
            <td>$timer_display</td>";
            
            if ($role_login != 'Member') {
                echo "<td>
                    <button class='btn btn-sm $btn_class fw-bold shadow-sm' onclick=\"$btn_action\">
                        $btn_icon $btn_text
                    </button>
                </td>";
            }
        echo "</tr>";
    }
}
?>

<style>
    @keyframes stopwatch-pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); filter: drop-shadow(0 0 8px rgba(220, 53, 69, 0.4)); }
        100% { transform: scale(1); }
    }
    .running-stopwatch { display: inline-block; animation: stopwatch-pulse 1s infinite ease-in-out; }
    .static-stopwatch { transform: scale(1); transition: all 0.3s; }
    .indicator-card { background: #fff; border-radius: 15px; position: relative; overflow: hidden; border-left: 5px solid #ccc; transition: all 0.3s; }
    .indicator-card.active { border-left: 5px solid #dc3545; background: linear-gradient(to right, #fff, #fff5f5); }
</style>

<div class="container-fluid">
    
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h3 class="fw-bold text-primary mb-0"><i class="fas fa-dumbbell me-2"></i>Menu Training</h3>
            <p class="text-muted small mb-0">Kelola sesi latihan personal trainer & kelas.</p>
        </div>
        <div class="col-md-6">
            <div class="indicator-card shadow-sm p-3 <?= ($total_ongoing > 0) ? 'active' : '' ?>">
                <div class="d-flex align-items-center">
                    <div class="me-4 text-center" style="width: 80px;">
                        <i class="fas fa-stopwatch fa-4x <?= $anim_class ?> <?= $anim_color ?>"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><?= $status_title ?></h5>
                        <p class="mb-0 text-muted small"><?= $status_desc ?></p>
                        <?php if($total_ongoing > 0): ?>
                            <small class="text-danger fw-bold"><i class="fas fa-circle fa-xs me-1"></i> Live Tracking...</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4">
            <ul class="nav nav-pills nav-fill gap-2 p-1 bg-light rounded" id="trainingTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-bold" id="pt-tab" data-bs-toggle="tab" data-bs-target="#tab-pt" type="button">
                        <i class="fas fa-user-friends me-2"></i>Personal Trainer
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="kelas-tab" data-bs-toggle="tab" data-bs-target="#tab-kelas" type="button">
                        <i class="fas fa-users me-2"></i>Kelas Studio
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#tab-riwayat" type="button">
                        <i class="fas fa-history me-2"></i>Riwayat Latihan
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body px-4 pb-4">
            <div class="tab-content">
                
                <div class="tab-pane fade show active" id="tab-pt">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Member</th>
                                    <th>Sisa Sesi</th>
                                    <th>Trainer Paket</th> 
                                    <th>Status</th>
                                    <th>Trainer Sesi Ini</th>
                                    <th>Durasi (Live)</th>
                                    <?php if($role_login != 'Member'): ?><th>Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php renderTrainingTable($conn, 'PT'); ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-kelas">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Member</th>
                                    <th>Sisa Sesi</th>
                                    <th>Instruktur Paket</th>
                                    <th>Status</th>
                                    <th>Instruktur Sesi Ini</th>
                                    <th>Durasi (Live)</th>
                                    <?php if($role_login != 'Member'): ?><th>Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php renderTrainingTable($conn, 'Kelas'); ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-riwayat">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Member</th>
                                    <th>Trainer (Aktual)</th>
                                    <th>Trainer (Paket)</th> 
                                    <th>Kategori</th>
                                    <th>Durasi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $filter_riwayat = "";
                                if ($role_login == 'Member' && !empty($my_id)) {
                                    $filter_riwayat = " AND t.member_id = '$my_id'";
                                }

                                // QUERY RIWAYAT
                                // Prioritas: Ambil dari kolom 'trainer_paket_name' (Database) jika ada.
                                // Fallback: Jika kosong (data lama), ambil via Subquery Transaksi.
                                $q_hist = mysqli_query($conn, "SELECT 
                                                                t.*, 
                                                                m.nama as nama_member, 
                                                                u_actual.nama_lengkap as nama_trainer_actual,
                                                                
                                                                -- Fallback untuk data lama yang belum punya kolom trainer_paket_name
                                                                (SELECT u_pkt.nama_lengkap
                                                                 FROM transaksi trx
                                                                 JOIN transaksi_detail td ON trx.id_transaksi = td.id_transaksi
                                                                 JOIN users u_pkt ON (
                                                                    CASE 
                                                                        WHEN t.kategori = 'PT' THEN td.trainer_pt_id
                                                                        WHEN t.kategori = 'Kelas' THEN td.trainer_kelas_id
                                                                    END
                                                                 ) = u_pkt.id
                                                                 WHERE trx.member_id = t.member_id
                                                                 AND trx.tgl_selesai >= DATE(t.waktu_mulai)
                                                                 LIMIT 1
                                                                ) as nama_trainer_paket_calc

                                                               FROM training_log t 
                                                               JOIN members m ON t.member_id = m.member_id
                                                               JOIN users u_actual ON t.trainer_id = u_actual.karyawan_id
                                                               WHERE t.status = 'Completed' $filter_riwayat
                                                               ORDER BY t.waktu_selesai DESC LIMIT 50");
                                
                                if(mysqli_num_rows($q_hist) == 0) {
                                    echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Belum ada riwayat latihan selesai.</td></tr>";
                                }

                                while($h = mysqli_fetch_assoc($q_hist)) {
                                    $durasi = round((strtotime($h['waktu_selesai']) - strtotime($h['waktu_mulai'])) / 60) . " Menit";
                                    
                                    // LOGIKA PENENTUAN NAMA TRAINER PAKET
                                    // 1. Cek kolom database (trainer_paket_name)
                                    // 2. Jika kosong, cek hasil kalkulasi subquery
                                    // 3. Jika kosong juga, tampilkan Bebas/Any
                                    
                                    if (!empty($h['trainer_paket_name'])) {
                                        $nama_paket_final = $h['trainer_paket_name'];
                                    } elseif (!empty($h['nama_trainer_paket_calc'])) {
                                        $nama_paket_final = $h['nama_trainer_paket_calc'];
                                    } else {
                                        $nama_paket_final = 'Bebas/Any';
                                    }

                                    $tr_paket_display = ($nama_paket_final == 'Bebas/Any') ? '<span class="text-muted small fst-italic">Bebas/Any</span>' : $nama_paket_final;
                                    
                                    // Highlight jika Trainer Aktual BERBEDA dengan Trainer Paket
                                    $tr_actual = $h['nama_trainer_actual'];
                                    
                                    if($nama_paket_final != 'Bebas/Any' && $tr_actual != $nama_paket_final) {
                                        // Trainer beda -> Merah
                                        $tr_actual_display = "<span class='text-danger fw-bold' title='Seharusnya: $nama_paket_final'>$tr_actual <i class='fas fa-exclamation-circle'></i></span>";
                                    } else {
                                        // Trainer sama atau paket bebas -> Biasa
                                        $tr_actual_display = $tr_actual;
                                    }

                                    echo "<tr>
                                        <td>
                                            <div class='fw-bold'>".date('d/m/Y', strtotime($h['waktu_mulai']))."</div>
                                            <small class='text-muted'>".date('H:i', strtotime($h['waktu_mulai']))." - ".date('H:i', strtotime($h['waktu_selesai']))."</small>
                                        </td>
                                        <td class='fw-bold'>{$h['nama_member']}</td>
                                        <td>$tr_actual_display</td>
                                        <td>$tr_paket_display</td>
                                        <td><span class='badge bg-secondary'>{$h['kategori']}</span></td>
                                        <td>$durasi</td>
                                        <td><span class='badge bg-success'>Selesai</span></td>
                                    </tr>";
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

<?php if($role_login != 'Member'): ?>
    <div class="modal fade" id="modalLatih" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-running me-2"></i>Mulai Sesi Latihan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="form_mulai_training" action="proses_training.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="aksi" value="mulai">
                        <input type="hidden" name="member_id" id="input_member_id">
                        <input type="hidden" name="kategori" id="input_kategori">
                        
                        <div class="alert alert-primary bg-opacity-10 border-primary border-opacity-25 py-2 mb-4">
                            <div class="d-flex justify-content-between">
                                <span>Member: <strong id="show_nama_member" class="text-primary"></strong></span>
                                <span>Sisa: <strong id="show_sisa_sesi" class="text-primary"></strong></span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted text-uppercase">1. Scan ID Trainer</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-qrcode text-primary"></i></span>
                                <input type="text" name="trainer_id" id="scan_trainer" class="form-control fw-bold" placeholder="Tempel Kartu Trainer Disini..." required autocomplete="off">
                            </div>
                        </div>

                        <div id="trainer_info" class="card bg-light border-0 mb-4 d-none animate__animated animate__fadeIn">
                            <div class="card-body d-flex align-items-center p-3">
                                <img src="" id="trainer_foto" class="rounded-circle me-3 border border-2 border-white shadow-sm" width="60" height="60" style="object-fit: cover;">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark" id="trainer_nama"></h6>
                                    <small class="text-muted d-block" id="trainer_jabatan"></small>
                                    <span class="badge bg-dark mt-1" id="trainer_id_badge"></span>
                                </div>
                                <div class="ms-auto">
                                    <i class="fas fa-check-circle text-success fa-2x"></i>
                                </div>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-bold small text-muted text-uppercase">2. Jumlah Sesi Latihan</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-outline-secondary" id="btn-min-sesi"><i class="fas fa-minus"></i></button>
                                <input type="number" name="jml_sesi" id="input_jml_sesi" class="form-control text-center fw-bold fs-5 text-primary" value="1" min="1" readonly style="max-width: 100px;">
                                <button type="button" class="btn btn-outline-primary" id="btn-plus-sesi"><i class="fas fa-plus"></i></button>
                                <span class="input-group-text bg-light text-muted small">Max: <span id="label_max_sesi" class="fw-bold ms-1">0</span></span>
                            </div>
                            <div id="alert_sesi" class="alert alert-danger border-0 d-none mt-2 p-2 small animate__animated animate__headShake">
                                <i class="fas fa-exclamation-triangle me-1"></i> <strong>Sesi Kurang!</strong> Sisa sesi member tidak mencukupi.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btn_mulai" class="btn btn-primary fw-bold px-4" disabled><i class="fas fa-play me-2"></i>Mulai Latihan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalAkhiri" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-body text-center pt-4 pb-4">
                    <div class="mb-3 text-warning animate__animated animate__tada"><i class="fas fa-question-circle fa-4x"></i></div>
                    <h5 class="fw-bold">Selesai Latihan?</h5>
                    <p class="text-muted small mb-4">Sesi ini akan ditutup dan disimpan ke riwayat.</p>
                    
                    <form action="proses_training.php" method="POST">
                        <input type="hidden" name="aksi" value="selesai">
                        <input type="hidden" name="log_id" id="input_log_id">
                        
                        <input type="hidden" name="trainer_paket_name" id="input_trainer_paket_name">
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success fw-bold">Ya, Selesaikan</button>
                            <button type="button" class="btn btn-light border text-muted" data-bs-dismiss="modal">Batal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function updateTimers() {
        $('.live-timer').each(function() {
            var start = $(this).data('start');
            var now = new Date().getTime();
            var diff = now - start;
            if (diff > 0) {
                var hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                var minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((diff % (1000 * 60)) / 1000);
                hours = (hours < 10) ? "0" + hours : hours;
                minutes = (minutes < 10) ? "0" + minutes : minutes;
                seconds = (seconds < 10) ? "0" + seconds : seconds;
                $(this).html('<i class="fas fa-clock me-1"></i> ' + hours + ":" + minutes + ":" + seconds);
            }
        });
    }
    setInterval(updateTimers, 1000);

    var myMemberId = "<?= $my_id ?>";
    var myRole = "<?= $role_login ?>";
    var currentStatus = <?= ($total_ongoing > 0) ? 'true' : 'false' ?>;

    if (myRole === 'Member' && myMemberId !== '') {
        setInterval(function() {
            $.ajax({
                url: 'ajax/check_status_training.php',
                type: 'POST',
                data: { member_id: myMemberId },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        if (response.is_training !== currentStatus) {
                            let pesan = response.is_training ? "Trainer memulai latihan!" : "Latihan selesai!";
                            Swal.fire({
                                toast: true, position: 'top-end', icon: 'info', title: pesan, showConfirmButton: false, timer: 1500
                            }).then(() => { window.location.reload(); });
                        }
                    }
                }
            });
        }, 3000);
    }

    <?php if($role_login != 'Member'): ?>
    let mulaiButtonLocked = false;
    $('#form_mulai_training').on('submit', function(event) {
        const button = $('#btn_mulai');
        if (mulaiButtonLocked || button.prop('disabled')) {
            event.preventDefault();
            return;
        }

        mulaiButtonLocked = true;
        button.prop('disabled', true);
        window.setTimeout(function() {
            mulaiButtonLocked = false;
            validateSesi();
        }, 5000);
    });

    function alertCheckinRequired(nama) {
        Swal.fire({ title: 'Akses Ditolak!', html: `Member <b>${nama}</b> belum Check-in.<br><span class="small text-muted">Silakan Check-in terlebih dahulu.</span>`, icon: 'warning', confirmButtonColor: '#ffc107' });
    }

    function openModalLatih(id, nama, kategori, sisa) {
        $('#input_member_id').val(id);
        $('#input_kategori').val(kategori);
        $('#show_nama_member').text(nama);
        $('#show_sisa_sesi').text(sisa + " Sesi");
        $('#scan_trainer').val(''); 
        $('#trainer_info').addClass('d-none');
        $('#btn_mulai').prop('disabled', true);
        $('#input_jml_sesi').val(1);
        $('#input_jml_sesi').attr('max-sesi', sisa);
        $('#label_max_sesi').text(sisa);
        $('#alert_sesi').addClass('d-none');
        var myModal = new bootstrap.Modal(document.getElementById('modalLatih'));
        myModal.show();
        setTimeout(function() { $('#scan_trainer').focus(); }, 500);
    }

    $('#btn-min-sesi').click(function() {
        let current = parseInt($('#input_jml_sesi').val());
        if (current > 1) { $('#input_jml_sesi').val(current - 1); validateSesi(); }
    });

    $('#btn-plus-sesi').click(function() {
        let current = parseInt($('#input_jml_sesi').val());
        $('#input_jml_sesi').val(current + 1);
        validateSesi();
    });

    function validateSesi() {
        let pilih = parseInt($('#input_jml_sesi').val());
        let sisa = parseInt($('#input_jml_sesi').attr('max-sesi'));
        let trainerScanned = !$('#trainer_info').hasClass('d-none');
        if (pilih > sisa) {
            $('#alert_sesi').removeClass('d-none'); $('#btn_mulai').prop('disabled', true);
        } else {
            $('#alert_sesi').addClass('d-none');
            $('#btn_mulai').prop('disabled', !trainerScanned);
        }
    }

    $('#scan_trainer').on('keyup', function() {
        var id = $(this).val();
        if(id.length >= 3) { 
            $.ajax({
                url: 'ajax/get_trainer.php', type: 'POST', data: {id: id},
                success: function(response) {
                    var res = JSON.parse(response);
                    if(res.status == 'found') {
                        $('#trainer_info').removeClass('d-none');
                        $('#trainer_nama').text(res.data.nama_lengkap);
                        $('#trainer_jabatan').text(res.data.jabatan);
                        $('#trainer_id_badge').text(res.data.karyawan_id);
                        $('#trainer_foto').attr('src', res.data.foto ? 'assets/img/users/'+res.data.foto : 'assets/img/default.png');
                        validateSesi(); 
                    } else {
                        $('#trainer_info').addClass('d-none'); $('#btn_mulai').prop('disabled', true);
                    }
                }
            });
        }
    });

    // UPDATE: Menerima Parameter Nama Trainer Paket
    function confirmEnd(logId, trainerPaketName) {
        $('#input_log_id').val(logId);
        // Set ke input hidden
        $('#input_trainer_paket_name').val(trainerPaketName);
        
        var modal = new bootstrap.Modal(document.getElementById('modalAkhiri'));
        modal.show();
    }
    <?php endif; ?>

    <?php if(isset($_GET['status'])): ?>
        <?php if($_GET['status'] == 'success_start'): ?>
            Swal.fire({title: 'Latihan Dimulai!', icon: 'success', timer: 1500, showConfirmButton: false}).then(() => { window.location = 'index.php?page=training'; });
        <?php elseif($_GET['status'] == 'success_end'): ?>
            Swal.fire({title: 'Latihan Selesai!', icon: 'success', timer: 1500, showConfirmButton: false}).then(() => { window.location = 'index.php?page=training'; });
        <?php elseif($_GET['status'] == 'error_sesi'): ?>
            Swal.fire('Gagal!', '<?= $_GET['msg'] ?>', 'error').then(() => { window.location = 'index.php?page=training'; });
        <?php elseif($_GET['status'] == 'error'): ?>
            Swal.fire('Error!', 'Terjadi kesalahan sistem.', 'error');
        <?php endif; ?>
    <?php endif; ?>
</script>