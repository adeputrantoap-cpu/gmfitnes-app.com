<?php
// proses_training.php
session_start();
include "config/koneksi.php";
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'];

    // --- MULAI LATIHAN ---
    if ($aksi == 'mulai') {
        $member_id   = mysqli_real_escape_string($conn, $_POST['member_id']);
        $trainer_id  = mysqli_real_escape_string($conn, $_POST['trainer_id']);
        $kategori    = mysqli_real_escape_string($conn, $_POST['kategori']); // 'PT' atau 'Kelas'
        $jml_sesi    = (int)$_POST['jml_sesi'];
        $waktu_mulai = date('Y-m-d H:i:s');

        // 1. Cek Sisa Sesi Member
        $q_member = mysqli_query($conn, "SELECT sisa_sesi_pt, sisa_sesi_kelas FROM members WHERE member_id = '$member_id'");
        $m = mysqli_fetch_assoc($q_member);

        $sisa = ($kategori == 'PT') ? $m['sisa_sesi_pt'] : $m['sisa_sesi_kelas'];

        // 2. Validasi: Jika Sesi Kurang
        if ($sisa < $jml_sesi) {
            header("Location: index.php?page=training&status=error_sesi&msg=Sisa sesi tidak mencukupi (Sisa: $sisa)");
            exit;
        }

        // 3. Kurangi Sesi & Insert Log
        mysqli_begin_transaction($conn);
        try {
            // Update Member (Potong Sesi di Awal)
            if ($kategori == 'PT') {
                mysqli_query($conn, "UPDATE members SET sisa_sesi_pt = sisa_sesi_pt - $jml_sesi WHERE member_id = '$member_id'");
            } else {
                mysqli_query($conn, "UPDATE members SET sisa_sesi_kelas = sisa_sesi_kelas - $jml_sesi WHERE member_id = '$member_id'");
            }

            // Insert Log (trainer_paket_name masih kosong, nanti diisi saat selesai)
            $q_log = "INSERT INTO training_log (member_id, trainer_id, kategori, jml_sesi, waktu_mulai, status) 
                      VALUES ('$member_id', '$trainer_id', '$kategori', '$jml_sesi', '$waktu_mulai', 'Ongoing')";
            mysqli_query($conn, $q_log);

            mysqli_commit($conn);
            header("Location: index.php?page=training&status=success_start");

        } catch (Exception $e) {
            mysqli_rollback($conn);
            header("Location: index.php?page=training&status=error&msg=Gagal memproses data");
        }
    }

    // --- AKHIRI LATIHAN ---
    elseif ($aksi == 'selesai') {
        $log_id = mysqli_real_escape_string($conn, $_POST['log_id']);
        $waktu_selesai = date('Y-m-d H:i:s');

        // [BARU] Ambil nama trainer paket dari input hidden
        $trainer_paket_name = isset($_POST['trainer_paket_name']) ? mysqli_real_escape_string($conn, $_POST['trainer_paket_name']) : '';

        // [BARU] Update Query menambahkan kolom trainer_paket_name
        $update = mysqli_query($conn, "UPDATE training_log 
                                       SET waktu_selesai = '$waktu_selesai', 
                                           status = 'Completed',
                                           trainer_paket_name = '$trainer_paket_name'
                                       WHERE id = '$log_id'");
        
        if($update) {
            header("Location: index.php?page=training&status=success_end");
        } else {
            header("Location: index.php?page=training&status=error");
        }
    }
}
?>