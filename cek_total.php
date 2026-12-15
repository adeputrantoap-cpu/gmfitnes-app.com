<?php
// Paksa tampilkan error secara absolut
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Laporan Status Sistem</h1>";

// 1. Cek Versi PHP
echo "Versi PHP: " . phpversion() . "<br>";

// 2. Cek Koneksi Database Langsung (Tanpa File Luar)
$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "db_fitness";

echo "Mencoba koneksi database... ";
try {
    $test_conn = new mysqli($host, $user, $pass, $db);
    echo "<b style='color:green'>BERHASIL!</b><br>";
} catch (Exception $e) {
    echo "<b style='color:red'>GAGAL: " . $e->getMessage() . "</b><br>";
}

// 3. Cek Folder Pages
echo "Mengecek folder 'pages': ";
if (is_dir("pages")) {
    echo "<b style='color:green'>Ditemukan</b><br>";
} else {
    echo "<b style='color:red'>TIDAK Ditemukan</b> (Buat folder bernama 'pages'!)<br>";
}

echo "<hr><p>Jika Anda melihat tulisan ini, berarti PHP Anda normal.</p>";
?>