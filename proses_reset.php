<?php
// Matikan error display agar JSON bersih
error_reporting(0);
ini_set('display_errors', 0);

require_once "config/koneksi.php";

// LOAD PHPMAILER SECARA MANUAL
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

// ==========================================================
// 1. REQUEST TOKEN (KIRIM EMAIL)
// ==========================================================
if ($action == 'request_token') {
    
    $input = mysqli_real_escape_string($conn, trim($_POST['identifier']));

    if(empty($input)) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
        exit;
    }

    // A. Cari User (Users/Members)
    $q_user = mysqli_query($conn, "SELECT id, email, nama_lengkap as nama FROM users WHERE username='$input' LIMIT 1");
    if (mysqli_num_rows($q_user) > 0) {
        $data = mysqli_fetch_assoc($q_user);
        $table = 'users';
    } else {
        $q_member = mysqli_query($conn, "SELECT id, email, nama FROM members WHERE username='$input' LIMIT 1");
        if (mysqli_num_rows($q_member) > 0) {
            $data = mysqli_fetch_assoc($q_member);
            $table = 'members';
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Akun tidak ditemukan.']);
            exit;
        }
    }

    if (empty($data['email'])) {
        echo json_encode(['status' => 'error', 'message' => 'Akun ini tidak memiliki email terdaftar.']);
        exit;
    }

    // B. Generate Token
    $token  = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    $id     = $data['id'];

    // C. Simpan Token
    $update = mysqli_query($conn, "UPDATE $table SET reset_token='$token', reset_exp='$expiry' WHERE id='$id'");

    if ($update) {
        // D. Buat Link Reset (Otomatis deteksi domain)
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain   = $_SERVER['HTTP_HOST'];
        $path     = dirname($_SERVER['PHP_SELF']); // Otomatis ambil folder project
        
        $reset_link = $protocol . "://" . $domain . $path . "/new_password.php?token=" . $token . "&type=" . $table;

        // ============================================================
        // E. KIRIM EMAIL DENGAN PHPMAILER (SMTP)
        // ============================================================
        $mail = new PHPMailer(true);

        try {
            // 1. Konfigurasi Server SMTP (GANTI DENGAN EMAIL ANDA)
            $mail->isSMTP();
            $mail->Host       = 'mail.gmfitness-app.com';                     // Server SMTP (contoh: Gmail)
            $mail->SMTPAuth   = true;
            $mail->Username   = 'admin@gmfitness-app.com';                // <--- GANTI EMAIL ANDA
            $mail->Password   = 'Gmf@2025';             // <--- GANTI APP PASSWORD (Bukan password login biasa)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;       // Enkripsi
            $mail->Port       = 465;                                  // Port SMTP

            // 2. Penerima
            $mail->setFrom('admin@gmfitness-app.com', 'GM Fitness App'); // Email Pengirim & Nama
            $mail->addAddress($data['email'], $data['nama']);           // Email Tujuan

            // 3. Konten Email
            $mail->isHTML(true);
            $mail->Subject = 'Reset Password - GM Fitness';
            $mail->Body    = "
                <h3>Halo, {$data['nama']}</h3>
                <p>Kami menerima permintaan untuk mereset password akun GM Fitness Anda.</p>
                <p>Silakan klik tombol di bawah ini untuk membuat password baru:</p>
                <p><a href='$reset_link' style='background:#d33; color:#fff; padding:10px 20px; text-decoration:none; border-radius:5px;'>Reset Password</a></p>
                <p><small>Atau copy link ini: $reset_link</small></p>
                <p>Link ini berlaku selama 1 jam.</p>
            ";

            $mail->send();

            // RESPONSE SUKSES (Live Mode: Tidak menampilkan link debug)
            echo json_encode([
                'status'  => 'success',
                'message' => 'Email reset password telah dikirim ke <b>' . $data['email'] . '</b>'
            ]);

        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengirim email. Error: ' . $mail->ErrorInfo]);
        }

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal membuat token.']);
    }
}

// ==========================================================
// 2. SIMPAN PASSWORD BARU (Tetap Sama)
// ==========================================================
elseif ($action == 'save_password') {
    $token     = mysqli_real_escape_string($conn, $_POST['token']);
    $type      = mysqli_real_escape_string($conn, $_POST['type']);
    $pass_baru = $_POST['pass_baru'];
    $now       = date('Y-m-d H:i:s');

    if (empty($token) || empty($pass_baru)) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap.']);
        exit;
    }

    $table = ($type == 'users') ? 'users' : 'members';

    $q = mysqli_query($conn, "SELECT id FROM $table WHERE reset_token='$token' AND reset_exp > '$now' LIMIT 1");

    if ($q && mysqli_num_rows($q) > 0) {
        $d = mysqli_fetch_assoc($q);
        $id_user = $d['id'];
        $new_hash = password_hash($pass_baru, PASSWORD_DEFAULT);

        $update = mysqli_query($conn, "UPDATE $table SET 
                                       password    = '$new_hash', 
                                       reset_token = NULL, 
                                       reset_exp   = NULL,
                                       session_id  = 'PASS_RESET',
                                       primary_device_token = NULL 
                                       WHERE id    = '$id_user'");

        if ($update) {
            echo json_encode(['status' => 'success', 'message' => 'Password berhasil diubah. Silakan login.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan password.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Link tidak valid atau kadaluarsa.']);
    }
}
else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>