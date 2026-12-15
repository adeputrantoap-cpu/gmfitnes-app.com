<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

session_start();

// PERBAIKAN: Gunakan pengecekan sesi yang sama dengan file utama
$my_id = $_SESSION['id_user'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;

if ($my_id == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$path_koneksi = "../config/koneksi.php";
if (!file_exists($path_koneksi)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection fail']);
    exit;
}
include $path_koneksi;

// Gunakan parameter POST yang dikirim dari JS
if(isset($_POST['user_id'])) {
    
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $bulan   = (int)$_POST['bulan']; // Paksa ke integer untuk keamanan
    $tahun   = (int)$_POST['tahun'];

    // QUERY GABUNGAN: 
    // total_locked adalah semua kecuali Rejected (Pending + Approved)
    $q = mysqli_query($conn, "SELECT 
            SUM(CASE WHEN status = 'Approved' THEN nominal ELSE 0 END) as total_approved,
            SUM(CASE WHEN status != 'Rejected' THEN nominal ELSE 0 END) as total_locked,
            SUM(CASE WHEN status = 'Rejected' THEN nominal ELSE 0 END) as total_rejected,
            COUNT(*) as jumlah_row 
            FROM komisi_klaim 
            WHERE user_id='$user_id' 
            AND MONTH(tgl_request) = '$bulan' 
            AND YEAR(tgl_request) = '$tahun'");
            
    $d = mysqli_fetch_assoc($q);

    echo json_encode([
        'status'          => 'success',
        'approved_amount' => (float)($d['total_approved'] ?? 0),
        'locked_amount'   => (float)($d['total_locked'] ?? 0),
        'rejected_amount' => (float)($d['total_rejected'] ?? 0),
        'row_count'       => (int)($d['jumlah_row'] ?? 0)
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
}