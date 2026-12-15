<?php
session_start();
include "config/koneksi.php";

if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Super Admin' && $_SESSION['role'] != 'Admin')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php?page=transaksi';</script>";
    exit;
}

if (isset($_GET['id'])) {
    $id_trx = mysqli_real_escape_string($conn, $_GET['id']);

    // 1. AMBIL SEMUA RINCIAN PAKET (Karena satu transaksi bisa banyak paket)
    $query_cek = "SELECT td.*, p.durasi_hari, p.sesi_pt, p.sesi_kelas, p.kategori, t.member_id, m.tgl_expired 
                  FROM transaksi_detail td
                  JOIN transaksi t ON td.id_transaksi = t.id_transaksi
                  JOIN master_paket p ON td.paket_id = p.id 
                  LEFT JOIN members m ON t.member_id = m.member_id
                  WHERE t.id_transaksi = '$id_trx'"; 

    $sql_cek = mysqli_query($conn, $query_cek);
    
    // Simpan data ke array karena kita butuh looping untuk hitung total jatah yang ditarik
    $rincian_paket = [];
    $member_id = null;
    $exp_sekarang = null;

    while ($row = mysqli_fetch_assoc($sql_cek)) {
        $rincian_paket[] = $row;
        $member_id = $row['member_id'];
        $exp_sekarang = $row['tgl_expired'];
    }

    if (empty($rincian_paket)) {
        echo "<script>alert('Data Transaksi tidak ditemukan.'); window.location='index.php?page=transaksi';</script>";
        exit;
    }

    mysqli_begin_transaction($conn);

    try {
        // A. HAPUS RINCIAN DETAIL TERLEBIH DAHULU
        $sql_del_detail = "DELETE FROM transaksi_detail WHERE id_transaksi = '$id_trx'";
        if (!mysqli_query($conn, $sql_del_detail)) {
            throw new Exception("Gagal menghapus rincian transaksi.");
        }

        // B. HAPUS TRANSAKSI INDUK
        $sql_del_main = "DELETE FROM transaksi WHERE id_transaksi = '$id_trx'";
        if (!mysqli_query($conn, $sql_del_main)) {
            throw new Exception("Gagal menghapus data utama transaksi.");
        }

        // C. ROLLBACK JATAH MEMBER (Hanya jika itu Member)
        if (!empty($member_id)) {
            $total_durasi = 0;
            $total_pt = 0;
            $total_kelas = 0;

            foreach ($rincian_paket as $p) {
                $total_durasi += intval($p['durasi_hari']);
                $total_pt += intval($p['sesi_pt']);
                $total_kelas += intval($p['sesi_kelas']);
            }

            $updates = [];

            // Rollback Tanggal Expired
            if ($total_durasi > 0 && !empty($exp_sekarang) && $exp_sekarang != '0000-00-00') {
                $date = new DateTime($exp_sekarang);
                $date->modify("-$total_durasi days");
                $exp_baru = $date->format('Y-m-d');
                $updates[] = "tgl_expired = '$exp_baru'";

                if ($exp_baru < date('Y-m-d')) {
                    $updates[] = "status = 'Tidak Aktif'";
                }
            }

            // Rollback Sesi
            if ($total_pt > 0) {
                $updates[] = "sisa_sesi_pt = GREATEST(0, sisa_sesi_pt - $total_pt)";
            }
            if ($total_kelas > 0) {
                $updates[] = "sisa_sesi_kelas = GREATEST(0, sisa_sesi_kelas - $total_kelas)";
            }

            if (!empty($updates)) {
                $sql_update_mem = "UPDATE members SET " . implode(', ', $updates) . " WHERE member_id = '$member_id'";
                if (!mysqli_query($conn, $sql_update_mem)) {
                    throw new Exception("Gagal mengembalikan jatah member.");
                }
            }
        }

        mysqli_commit($conn);
        header("Location: index.php?page=transaksi&status=success_delete");
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $msg = addslashes($e->getMessage());
        echo "<script>alert('Error: $msg'); window.location='index.php?page=transaksi';</script>";
        exit;
    }
}