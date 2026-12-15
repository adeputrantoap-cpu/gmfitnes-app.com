<?php
session_start();
include "config/koneksi.php"; 
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['paket_id']) || isset($_POST['item_qty']))) {
    
    // =========================================================================
    // 1. SANITASI & PERSIAPAN DATA ADMIN / USER
    // =========================================================================
    $member_id      = mysqli_real_escape_string($conn, $_POST['member_id']);
    $array_paket_id = $_POST['paket_id'] ?? []; 
    $array_item_qty = $_POST['item_qty'] ?? []; 
    $tgl_mulai      = mysqli_real_escape_string($conn, $_POST['tgl_mulai']);
    $uang_bayar     = isset($_POST['uang_bayar']) ? floatval(str_replace('.', '', $_POST['uang_bayar'])) : 0;
    $metode_bayar   = isset($_POST['metode_pembayaran']) ? mysqli_real_escape_string($conn, $_POST['metode_pembayaran']) : 'Cash';
    
    // --- [PERBAIKAN UTAMA: DETEKSI ID ADMIN] ---
    $role_session = $_SESSION['role'] ?? 'Member';
    $role_input   = ($role_session == 'Member') ? 'Member' : 'Admin';
    
    $admin_id = 0;
    if ($role_session != 'Member') {
        // Cek berbagai kemungkinan nama session ID
        if (isset($_SESSION['user_id'])) {
            $admin_id = $_SESSION['user_id'];
        } elseif (isset($_SESSION['id'])) {
            $admin_id = $_SESSION['id'];
        } elseif (isset($_SESSION['id_user'])) {
            $admin_id = $_SESSION['id_user'];
        }
    }

    // Input Keuangan Tambahan
    $input_admin      = floatval($_POST['biaya_admin'] ?? 0);
    $input_tambahan   = floatval($_POST['biaya_tambahan'] ?? 0);
    $input_diskon_val = floatval($_POST['diskon_value'] ?? 0);
    $tipe_diskon      = $_POST['diskon_tipe'] ?? 'nominal'; 

    $referral_val = !empty($_POST['referral_beli']) ? "'" . mysqli_real_escape_string($conn, $_POST['referral_beli']) . "'" : "NULL";

    // =========================================================================
    // 2. LOGIKA HITUNG PRODUK & HARGA
    // =========================================================================
    $total_harga_gross = 0;
    $detail_items      = []; 
    $ids_paket_header  = []; 
    $nama_paket_display = []; 

    $max_durasi        = 0;
    $total_tambah_pt   = 0;
    $total_tambah_kls  = 0;
    $is_membership     = false;

    $all_pt_ids        = [];
    $all_kelas_ids     = [];

    // --- A. PROSES PAKET ---
    foreach ($array_paket_id as $pid) {
        $pid = mysqli_real_escape_string($conn, $pid);
        $q_p = mysqli_query($conn, "SELECT * FROM master_paket WHERE id = '$pid'");
        if ($p = mysqli_fetch_assoc($q_p)) {
            $harga_paket = floatval($p['harga']);
            $total_harga_gross += $harga_paket;
            
            $ids_paket_header[] = $p['id'];
            $nama_paket_display[] = $p['nama_paket'];

            if (!empty($p['trainer_pt_id'])) $all_pt_ids[] = $p['trainer_pt_id'];
            if (!empty($p['trainer_kelas_id'])) $all_kelas_ids[] = $p['trainer_kelas_id'];

            $detail_items[] = [
                'id'       => $p['id'],          
                'id_ref'   => $p['id'],          
                'type'     => 'Paket',           
                'jenis'    => 'Paket',           
                'nama'     => $p['nama_paket'],
                'price'    => $harga_paket,      
                'harga'    => $harga_paket,      
                'qty'      => 1,
                'persen'   => floatval($p['persentase_komisi'] ?? 0),
                'base'     => floatval($p['harga_trainer'] ?? 0),
                'pt_id'    => $p['trainer_pt_id'],
                'kls_id'   => $p['trainer_kelas_id']
            ];
            
            if (intval($p['durasi_hari']) > $max_durasi) $max_durasi = intval($p['durasi_hari']);
            $total_tambah_pt   += intval($p['sesi_pt']);
            $total_tambah_kls  += intval($p['sesi_kelas']);
            if (strpos(strtolower($p['kategori'] ?? ''), 'membership') !== false) $is_membership = true;
        }
    }

    // --- B. PROSES ITEM FISIK ---
    foreach ($array_item_qty as $item_id => $qty) {
        $qty = intval($qty);
        if ($qty > 0) {
            $item_id = mysqli_real_escape_string($conn, $item_id);
            $q_i = mysqli_query($conn, "SELECT * FROM master_item WHERE id = '$item_id'");
            if ($item = mysqli_fetch_assoc($q_i)) {
                $harga_item = floatval($item['harga']);
                $sub_item   = $harga_item * $qty;
                $total_harga_gross += $sub_item;
                
                $nama_paket_display[] = $item['nama_item'] . " (x$qty)";

                $detail_items[] = [
                    'id'       => $item['id'],
                    'id_ref'   => $item['id'],
                    'type'     => 'Item',
                    'jenis'    => 'Item',
                    'nama'     => $item['nama_item'],
                    'price'    => $harga_item,
                    'harga'    => $harga_item,
                    'qty'      => $qty,
                    'persen'   => 0,
                    'base'     => 0,
                    'pt_id'    => NULL,
                    'kls_id'   => NULL
                ];
            }
        }
    }

    // =========================================================================
    // 3. KALKULASI DISKON & TOTAL
    // =========================================================================
    $nominal_diskon_final = 0; 
    
    if ($tipe_diskon === 'persen' && $input_diskon_val > 0) {
        $nominal_diskon_final = ($total_harga_gross * $input_diskon_val) / 100;
    } else {
        $nominal_diskon_final = $input_diskon_val;
    }

    $total_bayar = ($total_harga_gross + $input_admin + $input_tambahan) - $nominal_diskon_final;
    if ($total_bayar < 0) $total_bayar = 0;
    
    $kembalian = $uang_bayar - $total_bayar;
    
    $header_paket_ids = implode(',', $ids_paket_header);
    $header_nama_full = implode(', ', $nama_paket_display);

    $q_mem = mysqli_query($conn, "SELECT tgl_expired, nama, no_hp, status FROM members WHERE member_id = '$member_id'");
    $d_mem = mysqli_fetch_assoc($q_mem);
    if (!$d_mem) { die("Fatal Error: Member ID tidak ditemukan."); }

    // =========================================================================
    // 4. SKENARIO 1: MEMBER (MASUK KE PENDING TRANSAKSI)
    // =========================================================================
    if ($role_session == 'Member') {
        $json_details = json_encode($detail_items);
        $json_safe    = mysqli_real_escape_string($conn, $json_details);

        $pt_ids_from_form    = mysqli_real_escape_string($conn, $_POST['trainer_pt_id'] ?? '');
        $kelas_ids_from_form = mysqli_real_escape_string($conn, $_POST['trainer_kelas_id'] ?? '');

        $sql_pending = "INSERT INTO pending_transaksi 
                        (member_id, paket_id, item_details, tgl_request, 
                         total_harga_items, harga_paket, 
                         biaya_admin, biaya_tambahan, 
                         diskon, diskon_tipe, diskon_value, 
                         total_bayar, metode_pembayaran, status, referral_id,
                         trainer_pt_id, trainer_kelas_id)
                        VALUES 
                        ('$member_id', '$header_paket_ids', '$json_safe', NOW(), 
                         '$total_harga_gross', '$total_harga_gross', 
                         '$input_admin', '$input_tambahan', 
                         '$nominal_diskon_final', '$tipe_diskon', '$input_diskon_val', 
                         '$total_bayar', '$metode_bayar', 'Pending', $referral_val,
                         '$pt_ids_from_form', '$kelas_ids_from_form')";
        
        if (mysqli_query($conn, $sql_pending)) {
            $_SESSION['sukses_request'] = true;
            header("Location: index.php?page=pembelian"); exit;
        } else {
            die("Error SQL Pending: " . mysqli_error($conn));
        }
    }

    // =========================================================================
    // 5. SKENARIO 2: ADMIN (TRANSAKSI LANGSUNG / SELESAI)
    // =========================================================================
    else {
        mysqli_begin_transaction($conn);
        try {
            $no_struk = "TRX-" . time() . rand(100,999);

            $tgl_selesai_baru = $d_mem['tgl_expired']; 
            $jenis_beli = ($d_mem['status'] == 'Aktif' || (!empty($d_mem['tgl_expired']) && $d_mem['tgl_expired'] >= date('Y-m-d'))) ? 'Perpanjangan' : 'Baru';

            if ($is_membership) {
                $today = date('Y-m-d');
                $basis_date = (!empty($d_mem['tgl_expired']) && $d_mem['tgl_expired'] >= $today) ? $d_mem['tgl_expired'] : $tgl_mulai;
                
                $date_obj = new DateTime($basis_date);
                $date_obj->modify("+$max_durasi days");
                $tgl_selesai_baru = $date_obj->format('Y-m-d');
            }

            // --- [FIX ADMIN ID] ---
            // Pastikan admin_val berisi angka ID yang valid atau NULL jika 0
            $admin_val  = ($admin_id > 0) ? "'$admin_id'" : "NULL";
            
            $unique_pt  = array_filter(array_unique($all_pt_ids));
            $unique_kls = array_filter(array_unique($all_kelas_ids));
            $string_pt  = !empty($unique_pt) ? implode(',', $unique_pt) : NULL;
            $string_kls = !empty($unique_kls) ? implode(',', $unique_kls) : NULL;

            // INSERT HEADER TRANSAKSI
            $sql_trx = "INSERT INTO transaksi 
                        (id_transaksi, member_id, paket_id, tgl_bayar, tgl_mulai, tgl_selesai, 
                         harga_paket, biaya_admin, biaya_tambahan, 
                         diskon_tipe, diskon_value, diskon, 
                         total_bayar, uang_bayar, kembalian, referral_beli, admin_id, role_input, metode_pembayaran,
                         trainer_pt_id, trainer_kelas_id, jenis_beli) 
                        VALUES 
                        ('$no_struk', '$member_id', '$header_paket_ids', NOW(), '$tgl_mulai', '$tgl_selesai_baru', 
                         '$total_harga_gross', '$input_admin', '$input_tambahan', 
                         '$tipe_diskon', '$input_diskon_val', '$nominal_diskon_final', 
                         '$total_bayar', '$uang_bayar', '$kembalian', $referral_val, $admin_val, '$role_input', '$metode_bayar',
                         '$string_pt', '$string_kls', '$jenis_beli')";

            if (!mysqli_query($conn, $sql_trx)) throw new Exception("Gagal Header: " . mysqli_error($conn));

            // INSERT DETAIL
            foreach ($detail_items as $item) {
                $v_pt      = !empty($item['pt_id']) ? "'".$item['pt_id']."'" : "NULL";
                $v_kls     = !empty($item['kls_id']) ? "'".$item['kls_id']."'" : "NULL";
                $subtotal  = floatval($item['harga']) * intval($item['qty']);
                $nama_prod = mysqli_real_escape_string($conn, $item['nama']);
                
                // Pastikan nilai float menggunakan titik, bukan koma (untuk SQL)
                $base_kom  = floatval($item['base']);
                $persen_kom= floatval($item['persen']);

                $sql_det = "INSERT INTO transaksi_detail 
                            (id_transaksi, jenis, nama_produk, paket_id, qty, harga_paket, subtotal, 
                             base_komisi, persentase_komisi_saat_ini, trainer_pt_id, trainer_kelas_id) 
                            VALUES 
                            ('$no_struk', '{$item['jenis']}', '$nama_prod', '{$item['id_ref']}', '{$item['qty']}', 
                             '{$item['harga']}', '$subtotal', '$base_kom', '$persen_kom', $v_pt, $v_kls)";
                
                if (!mysqli_query($conn, $sql_det)) throw new Exception("Gagal Detail: " . mysqli_error($conn));

                if ($item['jenis'] == 'Item') {
                    $upd_stok = "UPDATE master_item SET stok = stok - {$item['qty']} WHERE id = '{$item['id_ref']}'";
                    mysqli_query($conn, $upd_stok);
                }
            }

            // UPDATE MEMBER
            $updates = ["status = 'Aktif'"];
            $updates[] = "tgl_daftar = IF(tgl_daftar IS NULL OR tgl_daftar <= '1970-01-01', NOW(), tgl_daftar)";
            if ($is_membership) $updates[] = "tgl_expired = '$tgl_selesai_baru'";
            if ($total_tambah_pt > 0) $updates[] = "sisa_sesi_pt = sisa_sesi_pt + $total_tambah_pt";
            if ($total_tambah_kls > 0) $updates[] = "sisa_sesi_kelas = sisa_sesi_kelas + $total_tambah_kls";

            $sql_upd = "UPDATE members SET " . implode(', ', $updates) . " WHERE member_id = '$member_id'";
            if (!mysqli_query($conn, $sql_upd)) throw new Exception("Gagal Update Member: " . mysqli_error($conn));

            mysqli_commit($conn);

            $_SESSION['sukses_transaksi'] = [
                'id_transaksi' => $no_struk,
                'nama'         => $d_mem['nama'],
                'no_hp'        => $d_mem['no_hp'],
                'paket'        => $header_nama_full,
                'total'        => $total_bayar,
                'uang_bayar'   => $uang_bayar,
                'kembalian'    => $kembalian,
                'admin'        => $input_admin,
                'tambahan'     => $input_tambahan,
                'diskon'       => $nominal_diskon_final 
            ];

            header("Location: index.php?page=pembelian"); exit;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            die("Transaksi Gagal! Pesan Error: " . $e->getMessage());
        }
    }
} else {
    header("Location: index.php?page=pembelian"); exit;
}
?>