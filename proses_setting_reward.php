<?php
session_start();

// Cek lokasi file koneksi (Root atau Parent Directory)
if (file_exists("../config/koneksi.php")) {
    include "../config/koneksi.php";
} elseif (file_exists("config/koneksi.php")) {
    include "config/koneksi.php";
} else {
    echo json_encode(['status' => 'error', 'message' => 'File koneksi.php tidak ditemukan']);
    exit;
}

header('Content-Type: application/json');

// 1. Proteksi Akses: Izinkan Super Admin DAN Admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
    exit;
}

$aksi = $_POST['aksi'] ?? '';

// --- A. UPDATE POIN PENDAFTARAN ---
if ($aksi == 'update_daftar') {
    $poin = intval($_POST['poin_daftar']);
    $query = "UPDATE setting_apps SET poin_daftar = '$poin' WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success', 'message' => 'Poin pendaftaran berhasil diperbarui.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui database: ' . mysqli_error($conn)]);
    }

// --- B. UPDATE POIN SESI TRAINER (BARU) ---
} elseif ($aksi == 'update_sesi') {
    // Gunakan floatval() karena poin sesi bisa desimal (misal 0.25)
    $poin = floatval($_POST['poin_sesi']);
    
    // Query Update
    $query = "UPDATE setting_apps SET poin_sesi = '$poin' WHERE id = 1";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success', 'message' => 'Poin sesi latihan berhasil diperbarui.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal update: ' . mysqli_error($conn)]);
    }

// --- C. UPDATE POIN PER PAKET ---
} elseif ($aksi == 'update_paket') {
    $ids = $_POST['id_paket'] ?? [];
    $poins = $_POST['poin_paket'] ?? [];
    
    $error = false;
    
    // Loop update per item
    for ($i = 0; $i < count($ids); $i++) {
        $id = mysqli_real_escape_string($conn, $ids[$i]);
        $poin = intval($poins[$i]);
        
        if (!mysqli_query($conn, "UPDATE master_paket SET poin_referral = '$poin' WHERE id = '$id'")) {
            $error = true;
        }
    }
    
    if (!$error) {
        echo json_encode(['status' => 'success', 'message' => 'Konfigurasi poin paket berhasil disimpan.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Sebagian data gagal disimpan.']);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Permintaan tidak valid (Invalid Action)']);
}
?>