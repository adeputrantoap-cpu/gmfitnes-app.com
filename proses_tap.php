<?php
session_start();
include "config/koneksi.php";
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['member_id'])) {
    
    $uid = mysqli_real_escape_string($conn, $_POST['member_id']);
    $mode = $_POST['mode'] ?? 'admin';
    
    // Tentukan Base Redirect
    $redirect_to = ($mode == 'self_service') ? 'self_scan.php' : 'index.php?page=checkin';
    
    if (empty($uid)) {
        header("Location: $redirect_to");
        exit();
    }

    $tgl_skrg = date('Y-m-d');

    // 1. CEK KARYAWAN
    $q_user = mysqli_query($conn, "SELECT nama_lengkap, role FROM users WHERE karyawan_id = '$uid'");
    if (mysqli_num_rows($q_user) > 0) {
        $data = mysqli_fetch_assoc($q_user);
        proses_kehadiran($conn, $uid, $data['nama_lengkap'], 'Karyawan', $data['role'], $redirect_to);
        exit;
    }

    // 2. CEK MEMBER
    $q_member = mysqli_query($conn, "SELECT nama, tgl_expired, sisa_sesi_pt, sisa_sesi_kelas FROM members WHERE member_id = '$uid'");
    if (mysqli_num_rows($q_member) > 0) {
        $m = mysqli_fetch_assoc($q_member);
        
        // Cek status kehadiran terakhir hari ini
        $cek_inside = mysqli_query($conn, "SELECT id, jam_masuk FROM kehadiran WHERE uid_kartu = '$uid' AND DATE(jam_masuk) = '$tgl_skrg' AND status = 'Inside' ORDER BY jam_masuk DESC LIMIT 1");
        
        if (mysqli_num_rows($cek_inside) > 0) {
            $row_inside = mysqli_fetch_assoc($cek_inside);
            
            // --- FITUR JEDA WAKTU (Mencegah double tap tidak sengaja) ---
            $jam_masuk_ts = strtotime($row_inside['jam_masuk']);
            $jam_sekarang_ts = time();
            $selisih_detik = $jam_sekarang_ts - $jam_masuk_ts;
            
            // Jika belum 30 detik, abaikan scan (supaya pop-up check-in tidak langsung ketutup check-out)
            if ($selisih_detik < 30) { 
                header("Location: $redirect_to"); 
                exit;
            }
            
            // Jika sudah lewat jeda, proses sebagai Check-out
            proses_kehadiran($conn, $uid, $m['nama'], 'Member', 'Member', $redirect_to);
            exit;
        }

        // Validasi Membership Aktif (Hanya saat mau Check-in)
        $is_active = false;
        if (!empty($m['tgl_expired']) && $m['tgl_expired'] >= $tgl_skrg) { $is_active = true; }
        if ($m['sisa_sesi_pt'] > 0) { $is_active = true; }
        if ($m['sisa_sesi_kelas'] > 0) { $is_active = true; }

        if (!$is_active) {
            // Gunakan separator yang benar untuk URL
            $sep = (strpos($redirect_to, '?') !== false) ? "&" : "?";
            header("Location: $redirect_to" . $sep . "status=inactive&id=$uid");
            exit();
        }

        proses_kehadiran($conn, $uid, $m['nama'], 'Member', 'Member', $redirect_to);
        exit;
    }

    // 3. TIDAK DITEMUKAN
    $sep = (strpos($redirect_to, '?') !== false) ? "&" : "?";
    header("Location: $redirect_to" . $sep . "status=not_found&id=$uid");
    exit();

} else {
    header("Location: index.php?page=checkin");
    exit();
}

/**
 * Fungsi untuk menghandle Insert/Update Kehadiran
 */
function proses_kehadiran($conn, $uid, $nama, $tipe, $kategori, $redirect) {
    $tgl_skrg = date('Y-m-d');
    $waktu_lengkap = date('Y-m-d H:i:s');
    $jam_saja = date('H:i');
    $sep = (strpos($redirect, '?') !== false) ? "&" : "?";

    // Cek apakah user berstatus 'Inside'
    $cek_log = mysqli_query($conn, "SELECT id, jam_masuk FROM kehadiran WHERE uid_kartu = '$uid' AND DATE(jam_masuk) = '$tgl_skrg' AND status = 'Inside' ORDER BY jam_masuk DESC LIMIT 1");

    if (mysqli_num_rows($cek_log) > 0) {
        // --- PROSES CHECK-OUT ---
        $row = mysqli_fetch_assoc($cek_log);
        $id_log = $row['id'];
        $start = strtotime($row['jam_masuk']);
        $end = strtotime($waktu_lengkap);
        $durasi_menit = floor(abs($end - $start) / 60);

        $update = mysqli_query($conn, "UPDATE kehadiran SET 
                                        jam_keluar = '$waktu_lengkap', 
                                        status = 'Outside', 
                                        durasi_menit = '$durasi_menit' 
                                        WHERE id = '$id_log'");
        
        header("Location: $redirect" . $sep . "status=checkout&id=$uid&out=$jam_saja&kat=$kategori");

    } else {
        // --- PROSES CHECK-IN ---
        $insert = mysqli_query($conn, "INSERT INTO kehadiran (uid_kartu, nama_pengguna, tipe_user, jam_masuk, status, durasi_menit) 
                                        VALUES ('$uid', '$nama', '$tipe', '$waktu_lengkap', 'Inside', 0)");
        
        header("Location: $redirect" . $sep . "status=checkin&id=$uid&in=$jam_saja&kat=$kategori");
    }
}