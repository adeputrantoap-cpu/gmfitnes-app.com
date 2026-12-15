<?php
// Matikan error display
error_reporting(0);
ini_set('display_errors', 0);

include "config/koneksi.php";
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $keyword = mysqli_real_escape_string($conn, trim($_POST['keyword']));

    if (empty($keyword)) {
        echo json_encode(['status' => 'error', 'message' => 'Masukkan kata kunci pencarian.']);
        exit;
    }

    // --- LOGIKA PENCARIAN ---
    
    // 1. CARI DI TABEL USERS (KARYAWAN)
    // Mencari berdasarkan: Username, Email, No WA, atau Karyawan ID (RFID)
    $sql_user = "SELECT id, username, nama_lengkap as nama, role 
                 FROM users 
                 WHERE username = '$keyword' 
                    OR email = '$keyword' 
                    OR no_whatsapp = '$keyword' 
                    OR karyawan_id = '$keyword' LIMIT 1";
    
    $q_user = mysqli_query($conn, $sql_user);

    if (mysqli_num_rows($q_user) > 0) {
        $d = mysqli_fetch_assoc($q_user);
        echo json_encode([
            'status'   => 'found',
            'type'     => 'users', // Penanda tabel
            'id'       => $d['id'],
            'username' => $d['username'],
            'nama'     => $d['nama'],
            'role'     => $d['role']
        ]);
        exit;
    }

    // 2. CARI DI TABEL MEMBERS
    // Mencari berdasarkan: Username, Email, No HP, atau Member ID
    $sql_member = "SELECT id, username, nama, 'Member' as role 
                   FROM members 
                   WHERE username = '$keyword' 
                      OR email = '$keyword' 
                      OR no_hp = '$keyword' 
                      OR member_id = '$keyword' LIMIT 1";

    $q_member = mysqli_query($conn, $sql_member);

    if (mysqli_num_rows($q_member) > 0) {
        $d = mysqli_fetch_assoc($q_member);
        echo json_encode([
            'status'   => 'found',
            'type'     => 'members', // Penanda tabel
            'id'       => $d['id'],
            'username' => $d['username'],
            'nama'     => $d['nama'],
            'role'     => 'Member'
        ]);
        exit;
    }

    // 3. JIKA TIDAK DITEMUKAN
    echo json_encode(['status' => 'error', 'message' => 'Data tidak ditemukan di sistem kami. Coba gunakan Username, Email, atau ID yang lain.']);

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>