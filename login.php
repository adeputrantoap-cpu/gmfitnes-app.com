<?php
session_start();
include "config/koneksi.php";

// --- VALIDASI DATA DARI SETTING GENERAL ---
$alamat_gym = "Jl. Sudirman No. 123, Wonogiri"; 
$no_telp_display = "081234567890"; // Default jika db kosong
$link_wa = "#";

$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'setting_apps'");

if (mysqli_num_rows($check_table) > 0) {
    $q_setting = mysqli_query($conn, "SELECT * FROM setting_apps LIMIT 1");
    if ($q_setting && mysqli_num_rows($q_setting) > 0) {
        $s = mysqli_fetch_assoc($q_setting);
        $alamat_gym = $s['alamat_gym'] ?? $alamat_gym;
        
        // --- LOGIKA FORMAT NOMOR HP ---
        $raw_hp = $s['no_telp'] ?? $no_telp_display;
        $no_telp_display = $raw_hp; // Simpan format asli untuk tampilan teks

        // 1. Bersihkan karakter selain angka (hapus +, -, spasi)
        $hp_clean = preg_replace('/[^0-9]/', '', $raw_hp);

        // 2. Cek angka depan, jika 0 ganti 62
        if (substr($hp_clean, 0, 1) == '0') {
            $hp_clean = '62' . substr($hp_clean, 1);
        }
        
        // 3. Buat Link WA
        $pesan_wa = urlencode("Hai admin GM Fitness, saya ingin bertanya seputar membership.");
        $link_wa = "https://wa.me/$hp_clean?text=$pesan_wa";
    }
}

// --- LOGIKA LOGO ---
$path_logo = "assets/img/logo_login.png";
$pakai_logo_img = file_exists($path_logo) ? true : false;

if (isset($_SESSION['status']) && $_SESSION['status'] == "login") {
    header("location:index.php?page=dashboard");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login | GM Fitness App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-color: #0d6efd;
            --dark-overlay: rgba(0, 0, 0, 0.75);
        }
        
        body { 
            background: linear-gradient(var(--dark-overlay), var(--dark-overlay)), 
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=2070&auto=format&fit=crop'); 
            background-size: cover; background-position: center; background-attachment: fixed;
            min-height: 100vh; display: flex; align-items: center; justify-content: center; 
            font-family: 'Segoe UI', sans-serif; margin: 0; padding: 10px;
        }

        .login-container { width: 100%; max-width: 820px; margin: auto; }

        .main-card {
            border: none; border-radius: 20px; overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5); background: #fff;
        }

        .info-side {
            background: linear-gradient(135deg, #0d6efd 0%, #001a33 100%);
            color: white; padding: 30px; display: flex; flex-direction: column; justify-content: center;
        }

        .info-side h2 { font-weight: 800; font-size: 1.3rem; margin-bottom: 5px; line-height: 1.2; }
        .info-side p.tagline { opacity: 0.8; font-size: 0.75rem; margin-bottom: 20px; }

        .login-side { padding: 35px; background: white; }

        .gym-logo { 
            max-width: 90px; height: auto; margin-bottom: 12px;
            /* filter: drop-shadow(0 0 8px rgba(113, 204, 250, 0.9)); */
            transition: all 0.3s ease;
        }

        .gym-logo:hover {
            filter: drop-shadow(0 0 15px rgb(155, 223, 255)); 
            transform: scale(1.05);
        }

        .sosmed-list { list-style: none; padding: 0; margin-bottom: 15px; }
        .sosmed-item {
            display: flex; align-items: center; margin-bottom: 6px;
            text-decoration: none; color: white; transition: 0.3s; opacity: 0.85;
        }
        .sosmed-item:hover { opacity: 1; color: #ffc107; transform: translateX(3px); }
        .sosmed-item i {
            width: 22px; height: 22px; background: rgba(255,255,255,0.1);
            border-radius: 5px; display: flex; align-items: center; justify-content: center;
            margin-right: 8px; font-size: 0.7rem;
        }
        .sosmed-text { font-size: 0.7rem; font-weight: 400; }

        .form-control { border-radius: 8px; padding: 9px 12px; background-color: #f1f4f9; border: 1px solid #dee2e6; font-size: 0.9rem; }
        .btn-login { background: #0d6efd; border: none; padding: 10px; border-radius: 8px; font-weight: 700; transition: 0.3s; font-size: 0.85rem; }

        .address-box { padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.15); margin-top: 5px; }
        .address-text { font-size: 0.65rem; opacity: 0.7; line-height: 1.3; }

        /* Style tambahan untuk link lupa password */
        .link-forgot { font-size: 0.75rem; text-decoration: none; color: #0d6efd; transition: 0.3s; font-weight: 600; }
        .link-forgot:hover { color: #004085; text-decoration: underline; }

        @media (max-width: 767px) {
            body { align-items: flex-start; padding: 15px 10px; }
            .login-container { max-width: 100%; }
            .main-card { border-radius: 15px; }
            .info-side { padding: 20px; text-align: center; align-items: center; }
            .info-side h2 { font-size: 1.1rem; }
            .sosmed-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 10px; }
            .sosmed-text { display: none; } 
            .sosmed-item { margin-bottom: 0; }
            .sosmed-item i { width: 32px; height: 32px; font-size: 1rem; margin-right: 0; }
            .login-side { padding: 20px 15px; }
            .login-side h5 { font-size: 1rem; }
            .address-box { margin-top: 10px; width: 100%; }
            .address-text { font-size: 0.6rem; }
            .form-control { font-size: 16px; }
        }
    </style>
</head>
<body>

<div class="login-container animate__animated animate__fadeIn">
    <div class="card main-card">
        <div class="row g-0">
            <div class="col-md-5 info-side">
                <div class="text-center text-md-start">
                    <?php if($pakai_logo_img): ?>
                        <img src="<?= $path_logo ?>?v=<?= time() ?>" alt="Logo Gym" class="gym-logo animate__animated animate__zoomIn">
                    <?php else: ?>
                        <i class="fas fa-dumbbell fa-2x mb-3 text-warning animate__animated animate__bounceIn"></i>
                    <?php endif; ?>
                    
                    <h2 class="animate__animated animate__fadeInLeft">Selamat Datang di GM Fitness App</h2>
                    <p class="tagline animate__animated animate__fadeInLeft">Manajemen fitness interaktif dan profesional.</p>
                </div>
                
                <div class="sosmed-list animate__animated animate__fadeInUp">
                    <a href="<?= $link_wa ?>" target="_blank" class="sosmed-item" title="Hubungi Admin">
                        <i class="fab fa-whatsapp"></i> 
                        <span class="sosmed-text fw-bold"><?= $no_telp_display ?> (Admin)</span>
                    </a>
                    
                    <a href="https://instagram.com/gm.fitnessofficial" target="_blank" class="sosmed-item">
                        <i class="fab fa-instagram"></i> <span class="sosmed-text">gm.fitnessofficial</span>
                    </a>
                    <a href="https://facebook.com/Gajah Mungkur Fitness" target="_blank" class="sosmed-item">
                        <i class="fab fa-facebook-f"></i> <span class="sosmed-text">Gajah Mungkur Fitness</span>
                    </a>
                    <a href="https://tiktok.com/@gm.fitnessofficial" target="_blank" class="sosmed-item">
                        <i class="fab fa-tiktok"></i> <span class="sosmed-text">@gm.fitnessofficial</span>
                    </a>
                    <a href="https://gmfitness-app.com" target="_blank" class="sosmed-item">
                        <i class="fas fa-globe"></i> <span class="sosmed-text">https://gmfitness-app.com</span>
                    </a>
                </div>

                <div class="address-box animate__animated animate__fadeInUp">
                    <p class="address-text mb-0"><i class="fas fa-map-marker-alt me-1 text-warning"></i> <?= $alamat_gym ?></p>
                </div>
            </div>

            <div class="col-md-7 login-side">
                <div class="text-center mb-4">
                    <h5 class="fw-bold text-dark mb-1">LOGIN</h5>
                    <p class="text-muted" style="font-size: 0.75rem;">Masukkan Username dan Password anda</p>
                </div>

                <form id="loginForm">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary" style="font-size: 0.65rem;">USERNAME</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-user" style="font-size: 0.7rem;"></i></span>
                            <input type="text" name="username" class="form-control border-start-0" placeholder="Username" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary" style="font-size: 0.65rem;">PASSWORD</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-lock" style="font-size: 0.7rem;"></i></span>
                            <input type="password" name="password" id="password" class="form-control border-start-0 border-end-0" placeholder="••••••••" required>
                            <span class="input-group-text bg-light border-start-0" style="cursor:pointer" onclick="togglePass()">
                                <i class="fas fa-eye text-muted" id="eye-icon" style="font-size: 0.7rem;"></i>
                            </span>
                        </div>
                        
                        <div class="text-end mt-2">
                            <a href="lupa_password.php" class="link-forgot">Lupa Password?</a>
                        </div>
                        </div>

                    <button type="submit" class="btn btn-primary w-100 btn-login shadow text-white">
                        MASUK <i class="fas fa-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-4">
                    <p class="text-muted" style="font-size: 0.6rem;">&copy; <?= date('Y') ?> <strong>GM Fitness Management</strong></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ----------------------------------------------------------------
    // ----------------------------------------------------------------
    // 1. DEVICE TOKEN & NOTIFICATION LOGIC
    // ----------------------------------------------------------------
    function getDeviceToken() {
        let token = localStorage.getItem('gm_device_token');
        if (!token) {
            token = 'device_' + Math.random().toString(36).substr(2, 9) + '_' + Date.now();
            localStorage.setItem('gm_device_token', token);
        }
        return token;
    }

    document.addEventListener("DOMContentLoaded", function() {
        const form = document.getElementById('loginForm');
        const urlParams = new URLSearchParams(window.location.search);
        const msg = urlParams.get('msg');
        const pesan = urlParams.get('pesan');

        // --- LOGIKA NOTIFIKASI ---
        //if (msg === 'device_removed') {
           // Swal.fire({
               // icon: 'info',
              //  title: 'Sesi Berakhir',
              //  text: 'Perangkat Anda telah direset oleh Admin. Silakan login kembali.',
              //  confirmButtonColor: '#0d6efd'
           // }).then(() => {
            //    window.history.replaceState(null, null, window.location.pathname);
           // });
       // } 
        if (pesan === 'force_logout') {
            Swal.fire({
                icon: 'warning',
                title: 'Akses Diambil Alih',
                text: 'Akun Anda baru saja login di perangkat lain. Sesi di perangkat ini dihentikan.',
                confirmButtonColor: '#0d6efd',
                confirmButtonText: 'Mengerti'
            }).then(() => {
                window.history.replaceState(null, null, window.location.pathname);
            });
        }

        // --- APPEND TOKEN KE FORM ---
        const inputToken = document.createElement("input");
        inputToken.type = "hidden";
        inputToken.name = "device_token";
        inputToken.value = getDeviceToken();
        form.appendChild(inputToken);
    });

    // ----------------------------------------------------------------
    // 2. TOGGLE PASSWORD
    // ----------------------------------------------------------------
    function togglePass() {
        const passwordField = document.getElementById("password");
        const eyeIcon = document.getElementById("eye-icon");
        if (passwordField.type === "password") {
            passwordField.type = "text";
            eyeIcon.classList.replace("fa-eye", "fa-eye-slash");
        } else {
            passwordField.type = "password";
            eyeIcon.classList.replace("fa-eye-slash", "fa-eye");
        }
    }

    // ----------------------------------------------------------------
    // 3. AJAX LOGIN HANDLING
    // ----------------------------------------------------------------
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault(); 
        doLogin(false);
    });

    function doLogin(forceLogout) {
        const form = document.getElementById('loginForm');
        const formData = new FormData(form);
        
        if(forceLogout) {
            formData.append('force_logout', 'true');
        }

        Swal.fire({
            title: 'Memeriksa...',
            text: 'Mohon tunggu sebentar',
            icon: 'info',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => { Swal.showLoading(); }
        });

        fetch('cek_login.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text()) 
        .then(text => {
            try {
                const data = JSON.parse(text);

                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Login sukses, mengalihkan...',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect || 'index.php?page=dashboard';
                    });
                } else if (data.status === 'confirm_logout') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Akun Sedang Aktif!',
                        text: 'Akun login di perangkat lain. Logout paksa perangkat tersebut?',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Ya, Logout Paksa!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            doLogin(true); 
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message || 'Username atau Password salah!'
                    });
                }
            } catch (e) {
                console.error("Server Error:", text);
                Swal.fire({
                    icon: 'error',
                    title: 'System Error',
                    html: 'Terjadi kesalahan di server (cek_login.php).<br>Lihat Console atau pesan di bawah:<br><br>' + text
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Network Error',
                text: 'Gagal menghubungi server.'
            });
        });
    }
</script>

</body>
</html>