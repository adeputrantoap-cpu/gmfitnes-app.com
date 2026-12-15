<?php
// Matikan error reporting agar JSON bersih
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once "config/koneksi.php";
header('Content-Type: application/json');

// 1. Cek Sesi Lokal
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'logout']);
    exit;
}

$uid        = $_SESSION['user_id'];
$role       = $_SESSION['role'] ?? '';
$sess_lokal = session_id();

$tabel = ($role == 'Member') ? 'members' : 'users';

// 1. UPDATE HEARTBEAT
mysqli_query($conn, "UPDATE $tabel SET last_activity = NOW() WHERE id='$uid'");

// 2. Ambil Session ID DAN Primary Device Token dari Database
$q = mysqli_query($conn, "SELECT session_id, primary_device_token FROM $tabel WHERE id='$uid'");

if ($q && mysqli_num_rows($q) > 0) {
    $d = mysqli_fetch_assoc($q);
    $sess_db    = $d['session_id'];
    $device_db  = $d['primary_device_token'];

    // ============================================================
    // LOGIKA PENGECEKAN STATUS (Hirarki Kepentingan)
    // ============================================================

    // A. CEK APAKAH DEVICE DIHAPUS ADMIN (Token Jadi Kosong)
    if (empty($device_db)) {
        session_unset();
        session_destroy(); 
        echo json_encode(['status' => 'device_removed']); 
    } 
    // B. CEK APAKAH PASSWORD DIRESET
    elseif ($sess_db === 'PASS_RESET') {
        session_unset();
        session_destroy(); 
        echo json_encode(['status' => 'password_changed']); 
    } 
    // C. CEK APAKAH LOGIN DI TEMPAT LAIN (Kicked)
    elseif ($sess_db !== $sess_lokal) {
        session_unset();
        session_destroy(); 
        echo json_encode(['status' => 'kicked']); 
    } 
    // D. SESI MASIH VALID
    else {
        echo json_encode(['status' => 'active']);
    }

} else {
    session_unset();
    session_destroy();
    echo json_encode(['status' => 'logout']);
}
?>