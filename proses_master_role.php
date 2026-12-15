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
    $nama = mysqli_real_escape_string($conn, $_POST['nama_role']);
    $ket  = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $query = "INSERT INTO master_roles (nama_role, keterangan) VALUES ('$nama', '$ket')";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Role berhasil ditambahkan']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal simpan: ' . mysqli_error($conn)]);

} elseif ($aksi == 'edit') {
    $id   = intval($_POST['id']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama_role']);
    $ket  = mysqli_real_escape_string($conn, $_POST['keterangan']);

    $query = "UPDATE master_roles SET nama_role='$nama', keterangan='$ket' WHERE id='$id'";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Role berhasil diupdate']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal update: ' . mysqli_error($conn)]);

} elseif ($aksi == 'hapus') {
    $id = intval($_POST['id']);
    $query = "DELETE FROM master_roles WHERE id='$id'";
    
    if (mysqli_query($conn, $query)) echo json_encode(['status' => 'success', 'message' => 'Role berhasil dihapus']);
    else echo json_encode(['status' => 'error', 'message' => 'Gagal hapus: ' . mysqli_error($conn)]);
}
?>