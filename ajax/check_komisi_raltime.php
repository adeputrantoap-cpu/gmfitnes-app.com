<?php
// 1. Matikan laporan error ke output (Agar JSON tidak rusak oleh Warning PHP)
error_reporting(0);
ini_set('display_errors', 0);

// 2. Set Header agar dibaca sebagai JSON oleh Browser
header('Content-Type: application/json');

// 3. Koneksi Database (Gunakan path absolut atau deteksi cerdas)
$path_koneksi = "../config/koneksi.php";
if (!file_exists($path_koneksi)) {
    echo json_encode(['status' => 'error', 'message' => 'File koneksi tidak ditemukan']);
    exit;
}
include $path_koneksi;

// 4. Proses Request
if(isset($_POST['user_id'])) {
    
    // Sanitasi Input (Mencegah SQL Injection sederhana)
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $bulan   = mysqli_real_escape_string($conn, $_POST['bulan']);
    $tahun   = mysqli_real_escape_string($conn, $_POST['tahun']);

    // QUERY A: Cek Total Nominal yang statusnya APPROVED
    // (Pemicu notifikasi "Klaim Disetujui")
    $q_approved = mysqli_query($conn, "SELECT SUM(nominal) as total FROM komisi_klaim 
                                       WHERE user_id='$user_id' 
                                       AND status='Approved'
                                       AND MONTH(tgl_request) = '$bulan' 
                                       AND YEAR(tgl_request) = '$tahun'");
    $d_approved = mysqli_fetch_assoc($q_approved);
    // Pastikan angka 0 jika null
    $current_approved = $d_approved['total'] === null ? 0 : $d_approved['total'];

    // QUERY B: Cek Total Nominal yang statusnya LOCKED (Pending + Approved)
    // (Pemicu refresh saldo tersedia)
    $q_all = mysqli_query($conn, "SELECT SUM(nominal) as total, COUNT(*) as jumlah_row FROM komisi_klaim 
                                  WHERE user_id='$user_id' 
                                  AND status != 'Rejected'
                                  AND MONTH(tgl_request) = '$bulan' 
                                  AND YEAR(tgl_request) = '$tahun'");
    $d_all = mysqli_fetch_assoc($q_all);
    
    $current_locked = $d_all['total'] === null ? 0 : $d_all['total'];
    $row_count      = $d_all['jumlah_row'] === null ? 0 : $d_all['jumlah_row'];

    // 5. Output JSON Bersih
    echo json_encode([
        'status'          => 'success',
        'approved_amount' => (float)$current_approved,
        'locked_amount'   => (float)$current_locked,
        'row_count'       => (int)$row_count,
        'debug_info'      => "UID:$user_id | B:$bulan | T:$tahun" // Opsional: untuk cek di console network
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Parameter tidak lengkap']);
}
?>