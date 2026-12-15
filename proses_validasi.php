<?php
session_start();
include "config/koneksi.php";
date_default_timezone_set('Asia/Jakarta');

// 1. Cek Login & Role
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php"); exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>alert('Akses ditolak!'); window.history.back();</script>"; exit;
}

// 2. Ambil ID Admin yang sedang login
$admin_id = $_SESSION['user_id'] ?? 0;
if ($admin_id == 0 && !empty($_SESSION['username'])) {
    $uname_safe = mysqli_real_escape_string($conn, $_SESSION['username']);
    $q_cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$uname_safe'");
    $d_cek = mysqli_fetch_assoc($q_cek);
    $admin_id = $d_cek['id'] ?? 0;
}

// 3. Tangkap Data Utama
$id_pending = mysqli_real_escape_string($conn, $_POST['id'] ?? ($_GET['id'] ?? ''));
$aksi       = $_REQUEST['aksi'] ?? '';

if (empty($id_pending) || empty($aksi)) {
    echo "<script>alert('ID atau Aksi tidak valid.'); window.location='index.php?page=transaksi_pending';</script>"; exit;
}

// 4. Ambil Data Pending Existing
$q = mysqli_query($conn, "SELECT * FROM pending_transaksi WHERE id = '$id_pending' AND status = 'Pending'");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan atau sudah diproses.'); window.location='index.php?page=transaksi_pending';</script>"; exit;
}

// ================= ACTION: TOLAK =================
if ($aksi == 'tolak') {
    mysqli_query($conn, "UPDATE pending_transaksi SET status = 'Ditolak' WHERE id = '$id_pending'");
    header("Location: index.php?page=transaksi_pending&status=rejected");
    exit;
} 

// ================= ACTION: TERIMA =================
elseif ($aksi == 'terima') {
    
    // --- A. Ambil Input (Readonly dari Modal) ---
    $biaya_admin    = isset($_POST['biaya_admin']) ? floatval($_POST['biaya_admin']) : 0;
    $biaya_tambahan = isset($_POST['biaya_tambahan']) ? floatval($_POST['biaya_tambahan']) : 0;
    
    $tipe_diskon    = $_POST['diskon_tipe'] ?? 'nominal'; 
    $input_diskon   = isset($_POST['diskon_value']) ? floatval($_POST['diskon_value']) : 0; 
    
    // Data Asli dari Database Pending (PENTING: Gunakan kolom total_harga_items)
    $harga_gross_asli = floatval($data['total_harga_items']); 
    $member_id        = $data['member_id'];
    $paket_ringkasan  = $data['paket_id']; 

    // --- HITUNG ULANG DISKON DI SERVER (Agar sinkron dengan System) ---
    $diskon_rupiah = ($tipe_diskon === 'persen') 
                     ? ($harga_gross_asli * $input_diskon / 100) 
                     : $input_diskon;

    $total_final = isset($_POST['total_akhir']) ? floatval($_POST['total_akhir']) : 0;
    
    // Validasi Hitungan Server-Side
    $check_total = ($harga_gross_asli + $biaya_admin + $biaya_tambahan) - $diskon_rupiah;
    if ($check_total < 0) $check_total = 0;

    // Toleransi selisih 1000 rupiah (mengatasi pembulatan desimal)
    if (abs($total_final - $check_total) > 1000) {
        die("Error: Perhitungan tidak sinkron!<br>System (PHP): $check_total<br>Input (Modal): $total_final<br>Detail: Gross($harga_gross_asli) + Adm($biaya_admin) + Tamb($biaya_tambahan) - Disc($diskon_rupiah)");
    }

    // Persiapan Data Header
    $referral   = (!empty($data['referral_id']) && $data['referral_id'] != 'NULL') ? "'" . $data['referral_id'] . "'" : "NULL";
    $no_struk   = "TRX-" . time() . rand(10,99);
    $tgl_bayar  = date('Y-m-d H:i:s');
    $today      = date('Y-m-d');
    $tgl_mulai_fix = date('Y-m-d', strtotime($data['tgl_request'])); 

    $items = json_decode($data['item_details'], true);
    if (!$items) {
        die("Error: Data rincian item rusak (JSON Invalid).");
    }

    mysqli_begin_transaction($conn);
    try {
        $total_durasi = 0; 
        $total_pt     = 0; 
        $total_kls    = 0; 
        $is_membership = false;
        $arr_pt_ids   = [];
        $arr_kls_ids  = [];

        // 1. Loop Item
        foreach ($items as $item) {
            $id_ref = $item['id_ref'];
            $qty    = intval($item['qty']);
            $price  = floatval($item['price']); 
            $subtotal = $price * $qty;
            
            $nama_produk = mysqli_real_escape_string($conn, $item['nama']);
            $jenis       = $item['type']; 
            
            $base_komisi = 0;
            $persen_komisi = 0;
            $t_pt = "NULL";
            $t_kls = "NULL";

            if ($jenis == 'Paket') {
                $q_p = mysqli_query($conn, "SELECT * FROM master_paket WHERE id = '$id_ref'");
                $p   = mysqli_fetch_assoc($q_p);

                if ($p) {
                    $base_komisi = $p['harga_trainer'] ?? 0;
                    $persen_komisi = $p['persentase_komisi'] ?? 0;

                    if (!empty($p['trainer_pt_id'])) {
                        $t_pt = "'".$p['trainer_pt_id']."'";
                        $arr_pt_ids[] = $p['trainer_pt_id'];
                    }
                    if (!empty($p['trainer_kelas_id'])) {
                        $t_kls = "'".$p['trainer_kelas_id']."'";
                        $arr_kls_ids[] = $p['trainer_kelas_id'];
                    }

                    if (strpos(strtolower($p['kategori'] ?? ''), 'membership') !== false) {
                        $is_membership = true;
                        $total_durasi += (intval($p['durasi_hari'])); 
                    } else {
                         $total_durasi = max($total_durasi, intval($p['durasi_hari']));
                    }

                    $total_pt   += (intval($p['sesi_pt']) * $qty);
                    $total_kls  += (intval($p['sesi_kelas']) * $qty);
                }
            } 
            else if ($jenis == 'Item') {
                $upd_stok = "UPDATE master_item SET stok = stok - $qty WHERE id = '$id_ref'";
                mysqli_query($conn, $upd_stok);
            }

            $sql_detail = "INSERT INTO transaksi_detail 
                (id_transaksi, jenis, nama_produk, paket_id, qty, harga_paket, subtotal, 
                  base_komisi, persentase_komisi_saat_ini, trainer_pt_id, trainer_kelas_id) 
                VALUES 
                ('$no_struk', '$jenis', '$nama_produk', '$id_ref', '$qty', '$price', '$subtotal', 
                 '$base_komisi', '$persen_komisi', $t_pt, $t_kls)";
            
            if (!mysqli_query($conn, $sql_detail)) throw new Exception("Gagal Insert Detail: " . mysqli_error($conn));
        }

        // 2. Hitung Expired Baru
        $q_mem = mysqli_query($conn, "SELECT tgl_expired, status FROM members WHERE member_id = '$member_id'");
        $d_mem = mysqli_fetch_assoc($q_mem);
        
        $exp_lama = $d_mem['tgl_expired'];
        $tgl_selesai_baru = $exp_lama;

        $jenis_beli = 'Baru';
        if ($d_mem['status'] == 'Aktif' || (!empty($exp_lama) && $exp_lama >= $today)) {
            $jenis_beli = 'Perpanjangan';
        }

        if ($is_membership || $total_durasi > 0) {
            $basis = (!empty($exp_lama) && $exp_lama >= $today) ? new DateTime($exp_lama) : new DateTime($today);
            if($total_durasi > 0) {
                $basis->modify("+$total_durasi days");
                $tgl_selesai_baru = $basis->format('Y-m-d');
            }
        }

        // 3. String Trainer Header
        $str_pt  = !empty($arr_pt_ids) ? implode(',', array_unique($arr_pt_ids)) : "NULL";
        $str_kls = !empty($arr_kls_ids) ? implode(',', array_unique($arr_kls_ids)) : "NULL";
        if ($str_pt !== "NULL") $str_pt = "'$str_pt'";
        if ($str_kls !== "NULL") $str_kls = "'$str_kls'";

        // 4. INSERT KE TRANSAKSI (Header)
        // role_input diset ke 'Member' karena ini adalah pesanan Self Service yang divalidasi
        $sql_header = "INSERT INTO transaksi 
            (id_transaksi, member_id, paket_id, tgl_bayar, tgl_mulai, tgl_selesai, 
             harga_paket, biaya_admin, biaya_tambahan, diskon_tipe, diskon_value, diskon, total_bayar, 
             uang_bayar, kembalian, referral_beli, admin_id, role_input, metode_pembayaran,
             trainer_pt_id, trainer_kelas_id, jenis_beli)
            VALUES 
            ('$no_struk', '$member_id', '$paket_ringkasan', '$tgl_bayar', '$tgl_mulai_fix', '$tgl_selesai_baru', 
             '$harga_gross_asli', '$biaya_admin', '$biaya_tambahan', '$tipe_diskon', '$input_diskon', '$diskon_rupiah', '$total_final', 
             '$total_final', 0, $referral, '$admin_id', 'Member', '{$data['metode_pembayaran']}',
             $str_pt, $str_kls, '$jenis_beli')";
        
        if (!mysqli_query($conn, $sql_header)) throw new Exception("Gagal Header: " . mysqli_error($conn));

        // 5. Update Member
        $updates = ["status = 'Aktif'"];
        $updates[] = "tgl_daftar = IF(tgl_daftar IS NULL OR tgl_daftar <= '1970-01-01', '$today', tgl_daftar)";
        if ($is_membership || $total_durasi > 0) $updates[] = "tgl_expired = '$tgl_selesai_baru'";
        if ($total_pt > 0) $updates[] = "sisa_sesi_pt = sisa_sesi_pt + $total_pt";
        if ($total_kls > 0) $updates[] = "sisa_sesi_kelas = sisa_sesi_kelas + $total_kls";

        $sql_update_member = "UPDATE members SET " . implode(', ', $updates) . " WHERE member_id = '$member_id'";
        mysqli_query($conn, $sql_update_member);

        // 6. Update PENDING_TRANSAKSI (Menyimpan histori biaya akhir hasil validasi)
        $sql_finish = "UPDATE pending_transaksi SET 
            biaya_admin = '$biaya_admin', 
            biaya_tambahan = '$biaya_tambahan', 
            diskon = '$diskon_rupiah', 
            diskon_tipe = '$tipe_diskon',
            diskon_value = '$input_diskon',
            total_bayar = '$total_final', 
            status = 'Selesai' 
            WHERE id = '$id_pending'";
            
        mysqli_query($conn, $sql_finish);

        mysqli_commit($conn);
        header("Location: index.php?page=transaksi_pending&status=validated");
        exit;

    } catch (Exception $e) {
        mysqli_rollback($conn);
        die("Gagal Validasi Database: " . $e->getMessage());
    }
}
?>