<?php
include "config/koneksi.php";
date_default_timezone_set('Asia/Jakarta');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SCAN MANDIRI - GYM SYSTEM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <style>
    :root { 
        --primary-color: #007bff; 
        --success-color: #28a745; 
    }

    /* 1. LAYOUT ADJUSTMENT: Mengganti height kaku dengan min-height */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        /* min-height memastikan layar penuh, tapi bisa bertambah jika konten panjang */
        min-height: 100vh !important; 
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        /* Menghapus overflow: hidden agar di tab/hp bisa di-scroll jika layar pendek */
        overflow-x: hidden;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
        font-family: 'Segoe UI', Roboto, sans-serif;
    }

    /* Wrapper tambahan untuk memberi ruang napas saat di-scroll */
    .scan-wrapper {
        width: 100%;
        display: flex;
        justify-content: center;
        padding: 20px; /* Jarak aman agar kotak tidak mepet layar */
    }

    /* 2. SCAN CONTAINER: Dibuat lebih lebar dan fleksibel */
    .scan-container {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border-radius: 30px;
        /* Padding responsif: kecil di HP, besar di Tab/PC */
        padding: 40px 20px;
        color: #333;
        box-shadow: 0 20px 50px rgba(0,0,0,0.08);
        text-align: center;
        width: 95%; 
        max-width: 900px; /* Lebar maksimal ditingkatkan agar lebih lega */
        border: 1px solid #ffffff;
    }

    /* Perubahan padding khusus layar Tablet ke atas */
    @media (min-width: 768px) {
        .scan-container {
            padding: 50px 80px;
        }
    }

    /* Icon yang menyesuaikan ukuran layar */
    .rfid-icon {
        font-size: clamp(3rem, 10vw, 5rem); 
        color: var(--primary-color);
        margin-bottom: 15px;
        filter: drop-shadow(0 4px 6px rgba(0,123,255,0.15));
    }

    .scan-container h2 {
        font-size: clamp(1.2rem, 4vw, 1.8rem);
        letter-spacing: 1px;
        margin-bottom: 15px !important;
    }

    /* 3. CLOCK BOX: Dibuat lebih ramping */
    .clock-box {
        font-size: clamp(1.5rem, 5vw, 2.2rem);
        font-weight: 800;
        color: #2c3e50;
        background: #f8f9fa;
        display: inline-block;
        padding: 5px 30px;
        border-radius: 15px;
        border: 1px solid #e9ecef;
        margin-bottom: 20px;
    }

    /* 4. INPUT RFID: Ukuran font otomatis mengecil di layar kecil */
    #rfid {
        background: #f1f3f5 !important; 
        border: 2px solid #dee2e6 !important; 
        color: #333 !important;
        height: clamp(50px, 8vw, 70px);
        font-size: clamp(1rem, 3vw, 1.6rem) !important;
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    #rfid:focus {
        border-color: var(--primary-color) !important;
        background: #ffffff !important;
        box-shadow: 0 0 0 0.25rem rgba(0,123,255,0.1) !important;
    }

    /* 5. SWEETALERT: Diperlebar sedikit agar proporsional */
    .swal-small {
        width: 90% !important;
        max-width: 400px !important;
        border-radius: 20px !important;
    }

    /* Tambahkan ini di dalam <style> self_scan.php */
    .img-member-pop {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border: 5px solid #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .swal-small {
        padding: 1.5rem !important;
    }
</style>
</head>
<body>

<a href="rfid_simulator.php" class="btn btn-light btn-sm position-absolute top-0 end-0 m-3 shadow-sm" style="z-index: 999;">
    <i class="fas fa-keyboard me-1"></i> Input Manual
</a>

<div class="scan-wrapper">
    <div class="scan-container animate__animated animate__fadeIn">
        
        <div class="mb-4">
            <i class="fas fa-id-card rfid-icon animate__animated animate__pulse animate__infinite"></i>
            <h2 class="fw-bold text-dark mt-2">SILAKAN TAP KARTU</h2>
        </div>

        <div class="clock-box">
            <span id="liveClock">00:00:00</span>
        </div>

        <form action="proses_tap.php" method="POST" id="formTap">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <input type="text" name="member_id" id="rfid" 
                            class="form-control form-control-lg text-center fw-bold" 
                            placeholder="Silakan Tap Kartu..." 
                            required autocomplete="off" 
                            readonly 
                            inputmode="none"
                            style="background: #f1f3f5; border: 2px solid #dee2e6; border-radius: 12px; color: #333; font-size: 1.6rem; height: 65px;">

                    <p class="mt-3 text-muted">Tempelkan kartu member pada scanner</p>
                </div>
            </div>
            <input type="hidden" name="mode" value="self_service">
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        // 1. Live Clock
        setInterval(() => {
            const now = new Date();
            $('#liveClock').text(now.toLocaleTimeString('id-ID'));
        }, 1000);

        // 2. KUNCI KEYBOARD & AUTO FOCUS
        const inputRfid = $('#rfid');
        
        // Paksa fokus ke input rfid tanpa memicu keyboard virtual
        inputRfid.focus();

        // Mencegah keyboard virtual muncul saat input di-klik/sentuh
        inputRfid.on('mousedown touchstart click focus', function(e) {
            e.preventDefault();
            this.blur(); // Langsung hilangkan fokus agar keyboard OS tidak naik
            // Tapi tetap jaga fokus secara programmatik untuk scanner
            setTimeout(() => { this.focus({preventScroll: true}); }, 1);
        });

        // Menangkap input dari Scanner RFID secara global
        $(document).on('keypress', function(e) {
            // Jika ada SweetAlert terbuka, jangan proses input
            if (Swal.isVisible()) return;

            // Jika tombol 'Enter' ditekan (biasanya sinyal akhir dari scanner)
            if (e.which === 13) {
                if (inputRfid.val().length > 0) {
                    $('#formTap').submit();
                }
            } else {
                // Masukkan karakter yang ditangkap ke dalam input secara otomatis
                // Ini bekerja karena scanner mengirimkan karakter satu per satu
                inputRfid.val(inputRfid.val() + String.fromCharCode(e.which));
            }
        });

        // Cegah klik kanan dan paste
        inputRfid.on('paste contextmenu', (e) => e.preventDefault());

        // 3. Pop-up Logic PHP
        <?php 
        if(isset($_GET['status'])): 
            $status = $_GET['status'];
            $id = mysqli_real_escape_string($conn, $_GET['id']);
            
            if (!function_exists('tgl_indo')) {
                function tgl_indo($tanggal){
                    if(empty($tanggal)) return "-";
                    $bulan = array (1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
                    $split = explode('-', $tanggal);
                    return $split[2] . ' ' . $bulan[ (int)$split[1] ] . ' ' . $split[0];
                }
            }

            $nama = "User";
            $info_tambahan = "";
            $label_tipe = "";
            $foto_path = "assets/img/default.png"; // Default jika tidak ada foto

            // --- STRATEGI PENCARIAN DATA ---
            
            // 1. Cek Tabel Members
            $q_m = mysqli_query($conn, "SELECT nama, foto, tgl_expired FROM members WHERE member_id = '$id'");
            
            if($q_m && mysqli_num_rows($q_m) > 0) {
                $d = mysqli_fetch_assoc($q_m);
                $nama = $d['nama'];
                $label_tipe = "MEMBER";
                $info_tambahan = "Masa Aktif: " . tgl_indo($d['tgl_expired']);
                
                // Cek fisik file foto member
                if(!empty($d['foto']) && file_exists("assets/img/members/".$d['foto'])) {
                    $foto_path = "assets/img/members/".$d['foto'];
                }
            } 
            // 2. Jika tidak ada di member, Cek Tabel Users (Karyawan)
            else {
                $q_u = mysqli_query($conn, "SELECT nama_lengkap, foto, jabatan FROM users WHERE karyawan_id = '$id'");
                if($q_u && mysqli_num_rows($q_u) > 0) {
                    $d = mysqli_fetch_assoc($q_u);
                    $nama = $d['nama_lengkap'];
                    $label_tipe = "KARYAWAN";
                    $info_tambahan = "Jabatan: " . ($d['jabatan'] ?? 'Staff');
                    
                    // Cek fisik file foto user
                    if(!empty($d['foto']) && file_exists("assets/img/users/".$d['foto'])) {
                        $foto_path = "assets/img/users/".$d['foto'];
                    }
                }
            }
        ?>

        // Fungsi pembersih URL dan Reset Input
        const cleanURL = () => {
            inputRfid.val('').focus();
            const url = new URL(window.location);
            url.search = '';
            window.history.replaceState({}, document.title, url.toString());
        };

        const swalConfig = {
            customClass: { popup: 'swal-small' },
            showConfirmButton: false,
            timerProgressBar: true,
            heightAuto: false,
            scrollbarPadding: false,
            allowOutsideClick: false,
            backdrop: `rgba(0,0,0,0.5)`,
            willClose: cleanURL
        };

        <?php if($status == 'checkin' || $status == 'checkout'): ?>
            Swal.fire({
                ...swalConfig,
                title: '<?= ($status == 'checkin') ? "BERHASIL MASUK" : "BERHASIL KELUAR" ?>',
                icon: 'success',
                timer: 2500,
                html: `<div class="text-center">
                        <img src="<?= $foto_path ?>" class="rounded-circle img-member-pop mb-2 border-<?= ($status == 'checkin') ? 'success' : 'primary' ?>">
                        <h6 class="fw-bold mb-0 text-dark"><?= strtoupper($nama) ?></h6>
                        <p class="text-muted small mb-1">ID: <?= $id ?></p>
                        <div class="mb-2">
                            <span class="badge <?= ($label_tipe == 'MEMBER') ? 'bg-info' : 'bg-warning' ?> text-dark"><?= $label_tipe ?></span>
                            <div class="small fw-bold text-muted" style="font-size: 0.75rem;"><?= $info_tambahan ?></div>
                        </div>
                        <h2 class="fw-bold text-<?= ($status == 'checkin') ? 'success' : 'primary' ?>"><?= ($status == 'checkin') ? ($_GET['in'] ?? '') : ($_GET['out'] ?? '') ?></h2>
                    </div>`
            });

        <?php elseif($status == 'inactive'): ?>
            Swal.fire({
                ...swalConfig,
                title: '<span class="text-danger fw-bold">AKSES DITOLAK</span>',
                icon: 'error',
                timer: 5000,
                html: `<div class="text-center">
                        <img src="<?= $foto_path ?>" class="rounded-circle img-member-pop mb-2 border-danger" style="filter: grayscale(1);">
                        <h6 class="fw-bold text-dark mb-0"><?= $nama ?></h6>
                        <p class="text-muted small mb-2">ID: <?= $id ?></p>
                        <div class="alert alert-danger py-2 small mb-0">
                            <strong>Member Tidak Aktif!</strong><br><?= $info_tambahan ?><br><br>
                            Lakukan pembelian paket membership!
                        </div>
                    </div>`
            });

        <?php elseif($status == 'not_found'): ?>
            Swal.fire({
                ...swalConfig,
                title: 'KARTU TIDAK DIKENALI',
                text: 'ID <?= htmlspecialchars($id) ?> belum terdaftar.',
                icon: 'warning',
                timer: 3000
            });
        <?php endif; ?>
        <?php endif; ?>
    });
</script>
</body>
</html>