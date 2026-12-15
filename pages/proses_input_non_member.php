<?php
session_start();
include "../config/koneksi.php"; 

date_default_timezone_set('Asia/Jakarta');

if (isset($_POST['act_simpan'])) {
    
    global $conn;

    // --- 1. AMBIL DATA INPUT ---
    $id_lama    = $_POST['id_non_member'] ?? '';
    $nama       = mysqli_real_escape_string($conn, $_POST['nama']);
    $hp         = mysqli_real_escape_string($conn, $_POST['hp']);
    $alamat     = mysqli_real_escape_string($conn, $_POST['alamat']);
    $jenis      = mysqli_real_escape_string($conn, $_POST['jenis']);
    
    // --- PERBAIKAN LOGIKA ADMIN ID ---
    // Cek berbagai kemungkinan nama session ID user
    $admin_id = 0;
    if(isset($_SESSION['id_user'])) {
        $admin_id = $_SESSION['id_user'];
    } elseif (isset($_SESSION['id'])) {
        $admin_id = $_SESSION['id'];
    } elseif (isset($_SESSION['user_id'])) {
        $admin_id = $_SESSION['user_id'];
    } elseif (isset($_SESSION['id_karyawan'])) {
        $admin_id = $_SESSION['id_karyawan'];
    }

    $admin_nama = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Admin';
    // [BARU] Sanitisasi nama admin untuk database
    $safe_admin_nama = mysqli_real_escape_string($conn, $admin_nama);

    $role_input = $_SESSION['role'] ?? 'Admin';

    $waktu      = date('Y-m-d H:i:s');
    $tgl_today  = date('Y-m-d');
    $notrans    = "TRX-NM-" . date('YmdHis'); 

    $cart_data  = json_decode($_POST['cart_json'], true);

    if (empty($cart_data)) {
        $_SESSION['error'] = "Keranjang belanja kosong!";
        header("Location: ../index.php?page=non_member_input");
        exit;
    }

    mysqli_begin_transaction($conn);

    try {
        // --- 2. HITUNG DATA ---
        $add_days = 0;
        $add_pt   = 0;
        $add_kls  = 0;
        $paket_ids = []; 
        $total_harga_paket_murni = 0; 
        $total_base_komisi = 0;
        $trainer_pt_id = "NULL"; 
        $trainer_kls_id = "NULL";

        foreach ($cart_data as $c) {
            $pid = $c['id'];
            $qty = $c['qty'];
            
            if ($c['type'] === 'Paket') {
                $q_pak = mysqli_query($conn, "SELECT id, durasi_hari, sesi_pt, sesi_kelas, harga_trainer, trainer_pt_id, trainer_kelas_id, harga FROM master_paket WHERE id = '$pid'");
                $d_pak = mysqli_fetch_assoc($q_pak);
                
                if ($d_pak) {
                    $paket_ids[] = $d_pak['id'];
                    $total_harga_paket_murni += ($d_pak['harga'] * $qty);
                    
                    $add_days += ($d_pak['durasi_hari'] * $qty); 
                    $add_pt   += ($d_pak['sesi_pt'] * $qty);
                    $add_kls  += ($d_pak['sesi_kelas'] * $qty);
                    $total_base_komisi += ($d_pak['harga_trainer'] * $qty);

                    if($trainer_pt_id == "NULL" && !empty($d_pak['trainer_pt_id'])) $trainer_pt_id = "'".$d_pak['trainer_pt_id']."'";
                    if($trainer_kls_id == "NULL" && !empty($d_pak['trainer_kelas_id'])) $trainer_kls_id = "'".$d_pak['trainer_kelas_id']."'";
                }
            } else {
                // Item
                $total_harga_paket_murni += ($c['harga'] * $qty);
            }
        }
        
        $str_paket_id = implode(',', $paket_ids); 

        // --- 3. MANAJEMEN NON_MEMBER ---
        $final_id_non_member = 0;
        $tgl_expired_baru = $tgl_today;

        if (!empty($id_lama)) {
            $q_cek = mysqli_query($conn, "SELECT tgl_expired, sisa_sesi_pt, sisa_sesi_kelas FROM non_members WHERE id = '$id_lama'");
            $d_old = mysqli_fetch_assoc($q_cek);
            
            $base_date = ($d_old['tgl_expired'] > $tgl_today) ? $d_old['tgl_expired'] : $tgl_today;
            
            if ($add_days > 0) {
                $tgl_expired_baru = date('Y-m-d', strtotime($base_date . " + $add_days days"));
            } else {
                $tgl_expired_baru = $base_date;
            }
            
            $new_pt    = $d_old['sisa_sesi_pt'] + $add_pt;
            $new_kls   = $d_old['sisa_sesi_kelas'] + $add_kls;

            // [PERBAIKAN] Menambahkan status='Latihan' agar tamu lama otomatis di-reset jadi sedang latihan
            $sql_upd = "UPDATE non_members SET 
                        nama='$nama', no_hp='$hp', alamat='$alamat', jenis='$jenis',
                        status='Latihan',
                        tgl_expired='$tgl_expired_baru', sisa_sesi_pt='$new_pt', sisa_sesi_kelas='$new_kls',
                        last_transaction='$waktu', admin_input='$safe_admin_nama'
                        WHERE id='$id_lama'";
            mysqli_query($conn, $sql_upd);
            $final_id_non_member = $id_lama;

        } else {
            if ($add_days > 0) {
                $tgl_expired_baru = date('Y-m-d', strtotime("+$add_days days"));
            }
            
            // [PERBAIKAN] Menambahkan kolom status berisi 'Latihan' secara default saat tamu baru diinput
            $sql_ins = "INSERT INTO non_members (nama, no_hp, alamat, jenis, status, tgl_daftar, tgl_expired, sisa_sesi_pt, sisa_sesi_kelas, last_transaction, admin_input) 
                        VALUES ('$nama', '$hp', '$alamat', '$jenis', 'Latihan', '$waktu', '$tgl_expired_baru', '$add_pt', '$add_kls', '$waktu', '$safe_admin_nama')";
            
            if (!mysqli_query($conn, $sql_ins)) throw new Exception("Gagal insert non_member: " . mysqli_error($conn));
            $final_id_non_member = mysqli_insert_id($conn);
        }

        // --- 4. INSERT TRANSAKSI HEADER ---
        $grand_total    = (float)$_POST['grand_total'];
        $biaya_admin    = (float)$_POST['biaya_admin'];
        $biaya_extra    = (float)$_POST['biaya_tambahan'];
        $disc_tipe      = $_POST['diskon_tipe'];
        $disc_val       = (float)$_POST['diskon_value'];
        $disc_nominal   = (float)$_POST['diskon_nominal_final'];
        $uang_bayar     = (float)$_POST['uang_bayar'];
        $kembalian      = (float)$_POST['uang_kembali'];
        $metode         = $_POST['metode_pembayaran'];

        $q_trx = "INSERT INTO transaksi 
                  (id_transaksi, non_member_id, paket_id, harga_paket, biaya_admin, biaya_tambahan, 
                   diskon_tipe, diskon_value, diskon, total_bayar, uang_bayar, kembalian, 
                   metode_pembayaran, tgl_bayar, tgl_mulai, tgl_selesai, jenis_beli, 
                   trainer_pt_id, trainer_kelas_id, base_komisi, role_input, admin_id)
                  VALUES 
                  ('$notrans', '$final_id_non_member', '$str_paket_id', '$total_harga_paket_murni', '$biaya_admin', '$biaya_extra',
                   '$disc_tipe', '$disc_val', '$disc_nominal', '$grand_total', '$uang_bayar', '$kembalian',
                   '$metode', '$waktu', '$tgl_today', '$tgl_expired_baru', 'Baru',
                   $trainer_pt_id, $trainer_kls_id, '$total_base_komisi', '$role_input', '$admin_id')";
        
        if (!mysqli_query($conn, $q_trx)) throw new Exception("Gagal simpan transaksi header: " . mysqli_error($conn));

        // --- 5. INSERT DETAIL ---
        foreach ($cart_data as $c) {
            $pid    = $c['id'];
            $pharga = $c['harga'];
            $pqty   = $c['qty'];
            $ptype  = $c['type']; 
            $pnama  = $c['nama'];
            $psub   = $pharga * $pqty;

            $d_pt = "NULL"; $d_kls = "NULL"; $d_komisi = 0;
            $persentase_komisi = 0;

            if ($ptype === 'Paket') {
                $qp = mysqli_query($conn, "SELECT trainer_pt_id, trainer_kelas_id, harga_trainer, persentase_komisi FROM master_paket WHERE id='$pid'");
                $dp = mysqli_fetch_assoc($qp);
                if ($dp) {
                    $d_pt = !empty($dp['trainer_pt_id']) ? "'".$dp['trainer_pt_id']."'" : "NULL";
                    $d_kls = !empty($dp['trainer_kelas_id']) ? "'".$dp['trainer_kelas_id']."'" : "NULL";
                    $d_komisi = $dp['harga_trainer'];
                    $persentase_komisi = $dp['persentase_komisi'] ?? 0;
                }
            } else {
                mysqli_query($conn, "UPDATE master_item SET stok = stok - $pqty WHERE id = '$pid'");
            }

            $q_det = "INSERT INTO transaksi_detail (id_transaksi, jenis, nama_produk, paket_id, qty, harga_paket, subtotal, trainer_pt_id, trainer_kelas_id, base_komisi, persentase_komisi_saat_ini)
                      VALUES ('$notrans', '$ptype', '$pnama', '$pid', '$pqty', '$pharga', '$psub', $d_pt, $d_kls, '$d_komisi', '$persentase_komisi')";
            
            if (!mysqli_query($conn, $q_det)) throw new Exception("Gagal simpan detail: " . mysqli_error($conn));
        }

        mysqli_commit($conn);
        $_SESSION['success_msg'] = "Transaksi Berhasil Disimpan!";
        header("Location: ../index.php?page=non_member_riwayat"); 
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_msg'] = "Terjadi Kesalahan: " . $e->getMessage();
        header("Location: ../index.php?page=non_member_input"); 
        exit;
    }
}
?>