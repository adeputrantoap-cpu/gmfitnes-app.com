<?php
session_start();
include "config/koneksi.php";
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit;
}

$aksi = $_POST['aksi'] ?? '';

if ($aksi == 'tambah') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_jabatan']);
    $gaji = intval($_POST['gaji_pokok']);
    $tunj = intval($_POST['tunjangan']);
    $ket  = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $query = "INSERT INTO master_jabatan (nama_jabatan, gaji_pokok, tunjangan, keterangan) VALUES ('$nama', '$gaji', '$tunj', '$ket')";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil ditambahkan']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal simpan: ' . mysqli_error($conn)]);

} elseif ($aksi == 'edit') {
    $id   = intval($_POST['id']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_jabatan']);
    $gaji = intval($_POST['gaji_pokok']);
    $tunj = intval($_POST['tunjangan']);
    $ket  = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $query = "UPDATE master_jabatan SET nama_jabatan='$nama', gaji_pokok='$gaji', tunjangan='$tunj', keterangan='$ket' WHERE id='$id'";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil diupdate']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal update: ' . mysqli_error($conn)]);

} elseif ($aksi == 'hapus') {
    $id = intval($_POST['id']);
    $query = "DELETE FROM master_jabatan WHERE id='$id'";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Jabatan berhasil dihapus']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal hapus: ' . mysqli_error($conn)]);
}
?>