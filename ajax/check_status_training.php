<?php
// Matikan error reporting text agar JSON tidak rusak
error_reporting(0);
ini_set('display_errors', 0);

include "../config/koneksi.php"; // Sesuaikan path koneksi Anda

$member_id = $_POST['member_id'] ?? '';

if (empty($member_id)) {
    echo json_encode(['status' => 'error']);
    exit;
}

// Cek apakah ada sesi 'Ongoing' untuk member ini
$q = mysqli_query($conn, "SELECT COUNT(*) as total FROM training_log WHERE member_id = '$member_id' AND status = 'Ongoing'");
$d = mysqli_fetch_assoc($q);

$is_training = ($d['total'] > 0) ? true : false;

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'is_training' => $is_training
]);
?>