<?php
session_start();
include "config/koneksi.php";

// VARIABEL DATA USER
$data_user  = [];
$email_masked = '';
$valid_request = false;

// ============================================================
// LOGIKA STRICT: WAJIB ADA PARAMETER DARI 'LUPA_PASSWORD.PHP'
// ============================================================
if (isset($_GET['q'])) {
    $params = [];
    parse_str(base64_decode($_GET['q']), $params);

    $id   = isset($params['id']) ? mysqli_real_escape_string($conn, $params['id']) : 0;
    $type = isset($params['type']) ? mysqli_real_escape_string($conn, $params['type']) : '';

    if ($id > 0 && ($type == 'users' || $type == 'members')) {
        // Cari Data User Target
        $table = ($type == 'users') ? 'users' : 'members';
        $col_nama = ($type == 'users') ? 'nama_lengkap' : 'nama';
        
        $q = mysqli_query($conn, "SELECT username, email, $col_nama as nama FROM $table WHERE id='$id'");
        
        if (mysqli_num_rows($q) > 0) {
            $data_user = mysqli_fetch_assoc($q);
            $valid_request = true;
            
            // Masking Email (co***@gmail.com)
            $email_full = $data_user['email'];
            if (filter_var($email_full, FILTER_VALIDATE_EMAIL)) {
                $em   = explode("@",$email_full);
                $name = implode('@', array_slice($em, 0, count($em)-1));
                $len  = floor(strlen($name)/2);
                $email_masked = substr($name,0, $len) . str_repeat('*', $len) . "@" . end($em);
            }
        }
    }
}

// JIKA AKSES ILEGAL (LANGSUNG BUKA FILE INI), TENDANG KEMBALI
if (!$valid_request) {
    echo "<script>window.location='lupa_password.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Reset | GM Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #e9ecef; font-family: 'Segoe UI', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card-reset { max-width: 480px; width: 100%; border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .bg-gradient-primary { background: linear-gradient(135deg, #0d6efd 0%, #004385 100%); color: white; }
    </style>
</head>
<body>

<div class="card card-reset animate__animated animate__fadeInDown">
    
    <div class="card-header bg-gradient-primary text-center py-4 border-0">
        <div class="bg-white bg-opacity-25 p-3 rounded-circle d-inline-block mb-2">
            <i class="fas fa-envelope-open-text fa-2x text-white"></i>
        </div>
        <h5 class="fw-bold mb-0">Verifikasi Akun</h5>
        <p class="mb-0 small opacity-75">Langkah terakhir sebelum reset</p>
    </div>

    <div class="card-body p-4 p-md-5 text-center">

        <p class="text-muted mb-1">Halo, <b><?= htmlspecialchars($data_user['nama']) ?></b></p>
        <p class="small text-muted mb-4">(@<?= htmlspecialchars($data_user['username']) ?>)</p>

        <?php if(!empty($data_user['email'])): ?>
            <div class="alert alert-light border border-primary border-opacity-25 mb-4">
                <small class="text-muted d-block mb-1">Link reset password akan dikirim ke:</small>
                <h5 class="fw-bold text-dark mb-0"><?= $email_masked ?></h5>
            </div>

            <form id="formSendEmail">
                <input type="hidden" name="action" value="request_token">
                <input type="hidden" name="identifier" value="<?= htmlspecialchars($data_user['username']) ?>"> 
                
                <button type="submit" class="btn btn-primary fw-bold w-100 py-2 shadow-sm mb-3">
                    <i class="fas fa-paper-plane me-2"></i> Kirim Email Sekarang
                </button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning text-start small">
                <div class="d-flex">
                    <i class="fas fa-exclamation-triangle me-3 mt-1 fa-2x"></i>
                    <div>
                        <strong>Email Belum Terdaftar!</strong><br>
                        Akun ini tidak memiliki alamat email yang tersimpan. Sistem tidak dapat mengirimkan link reset password.
                    </div>
                </div>
            </div>
            <div class="d-grid">
                <button class="btn btn-outline-secondary btn-sm" onclick="Swal.fire('Info', 'Silakan hubungi Admin atau Staff Gym di lokasi untuk mereset password Anda secara manual.', 'info')">
                    Solusi: Hubungi Admin
                </button>
            </div>
        <?php endif; ?>

        <div class="mt-4 border-top pt-3">
            <a href="lupa_password.php" class="text-decoration-none small text-muted">
                <i class="fas fa-arrow-left me-1"></i> Bukan akun Anda? Cari lagi
            </a>
        </div>

    </div>
</div>

<script>
document.getElementById('formSendEmail')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    Swal.fire({
        title: 'Mengirim Email...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    // Panggil Backend (Backend yang sama seperti sebelumnya)
    fetch('proses_reset.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                html: 'Link reset password telah dikirim ke email Anda.<br>Silakan cek Inbox atau folder Spam.<br><br><b>(Mode Dev) Link:</b><br><a href="'+data.debug_link+'" class="btn btn-sm btn-success mt-2">BUKA LINK RESET</a>',
                allowOutsideClick: false,
                showConfirmButton: false
            });
        } else {
            Swal.fire('Gagal', data.message, 'error');
        }
    })
    .catch(err => Swal.fire('Error', 'Terjadi kesalahan server', 'error'));
});
</script>

</body>
</html>