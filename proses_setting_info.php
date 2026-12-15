<?php
// Matikan semua output error text agar tidak merusak format JSON
error_reporting(0); 
ini_set('display_errors', 0);

session_start();
include "config/koneksi.php";

header('Content-Type: application/json; charset=utf-8');

// 1. Cek Koneksi Database
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi Database Terputus']);
    exit;
}

// 2. Proteksi Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 3. Ambil Data
    $info_content = $_POST['info_dashboard'] ?? '';
    
    // Escape String untuk keamanan SQL
    $info_safe = mysqli_real_escape_string($conn, $info_content);

    // 4. Cek apakah data ID 1 sudah ada?
    $cek = mysqli_query($conn, "SELECT id FROM setting_apps WHERE id = 1");
    
    if (mysqli_num_rows($cek) > 0) {
        // UPDATE jika sudah ada
        $sql = "UPDATE setting_apps SET info_dashboard = '$info_safe' WHERE id = 1";
    } else {
        // INSERT jika belum ada
        $sql = "INSERT INTO setting_apps (id, info_dashboard) VALUES (1, '$info_safe')";
    }

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Berhasil disimpan!']);
    } else {
        // Kirim pesan error asli dari MySQL untuk debugging
        echo json_encode(['status' => 'error', 'message' => 'SQL Error: ' . mysqli_error($conn)]);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak valid']);
}
?>