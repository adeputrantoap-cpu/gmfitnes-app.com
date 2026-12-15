<?php
// 1. Pengaturan Database Hosting (Rumahweb)
$host = "localhost";             // Di hosting, hampir selalu menggunakan localhost
$user = "gmft9639_gmfitness_admin";      // Username database cPanel Anda
$pass = "Gmf@2025";             // Password database cPanel Anda
$db   = "gmft9639_db_fitness";  // Nama database lengkap dengan prefix

$conn = mysqli_connect($host, $user, $pass, $db);

// 2. Cek Koneksi
if (!$conn) {
    // Pesan error lebih teknis untuk membantu debug jika gagal
    die("Koneksi ke database hosting gagal: " . mysqli_connect_error());
}

// 3. Set Zona Waktu (Sangat penting untuk laporan & absensi di Wonogiri)
date_default_timezone_set('Asia/Jakarta');

// 4. Sinkronisasi Waktu PHP ke Database (MySQL)
$now = new DateTime();
$mins = $now->getOffset() / 60;
$sgn = ($mins < 0 ? -1 : 1);
$mins = abs($mins);
$hrs = floor($mins / 60);
$mins -= $hrs * 60;
$offset = sprintf('%+03d:%02d', $hrs * $sgn, $mins);

mysqli_query($conn, "SET time_zone='$offset'");

// 5. Set Charset ke UTF-8
mysqli_set_charset($conn, "utf8mb4");

// 6. Tampilkan Error Asli di Layar (Aktif)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>