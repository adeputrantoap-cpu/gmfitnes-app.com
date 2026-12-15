<?php
// includes/logic_finance.php

if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die("Akses langsung tidak diizinkan.");
}

// Pastikan koneksi tersedia
if (!isset($conn)) { 
    if(file_exists(__DIR__ . '/../config/koneksi.php')) {
        include __DIR__ . '/../config/koneksi.php';
    }
}

/**
 * FUNGSI 1: MENGHITUNG TOTAL KOMISI USER (PERBAIKAN QTY)
 */
if (!function_exists('hitungKomisiUser')) {
    function hitungKomisiUser($conn, $user_id, $bulan, $tahun) {
        $total_komisi = 0;

        // 1. Ambil Setting Global (Fallback)
        $q_set = mysqli_query($conn, "SELECT persen_komisi_pt FROM setting_gaji LIMIT 1");
        $d_set = mysqli_fetch_assoc($q_set);
        $global_persen = $d_set['persen_komisi_pt'] ?? 0;
        
        // 2. Query Transaksi Detail
        // [PERBAIKAN]: Tambahkan pengambilan kolom `qty`
        $sql = "SELECT td.base_komisi, 
                       td.persentase_komisi_saat_ini, 
                       td.trainer_pt_id, 
                       td.trainer_kelas_id,
                       td.qty 
                FROM transaksi t
                JOIN transaksi_detail td ON t.id_transaksi = td.id_transaksi
                WHERE MONTH(t.tgl_bayar) = '$bulan' 
                AND YEAR(t.tgl_bayar) = '$tahun'
                AND (td.trainer_pt_id = '$user_id' OR td.trainer_kelas_id = '$user_id')";

        $q = mysqli_query($conn, $sql);

        if (!$q) return 0;
        
        while ($row = mysqli_fetch_assoc($q)) {
            $base_val   = floatval($row['base_komisi']);
            $persen_val = floatval($row['persentase_komisi_saat_ini']);
            $qty_val    = intval($row['qty']); // Ambil qty

            // Fallback Persentase jika 0
            if ($persen_val <= 0) {
                $persen_val = $global_persen;
            }

            // [PERBAIKAN]: Hitung Total Potensi Komisi Item Ini (100%) dikalikan dengan QTY
            $komisi_full_item = ($base_val * ($persen_val / 100)) * $qty_val;

            // 2. Cek Peran User di Item Ini
            $pt_id    = $row['trainer_pt_id'];
            $kelas_id = $row['trainer_kelas_id'];

            // Cek apakah kolom terisi
            $has_pt    = !empty($pt_id);
            $has_kelas = !empty($kelas_id);

            // --- LOGIKA PEMBAGIAN (SPLIT) YANG DIPERBAIKI ---
            
            // KASUS A: Dual Trainer (Ada PT & Kelas di 1 item) -> Split 50:50
            if ($has_pt && $has_kelas) {
                $komisi_split = $komisi_full_item / 2;
                $subtotal_row = 0;

                // Jika user adalah PT-nya
                if ($pt_id == $user_id) {
                    $subtotal_row += $komisi_split;
                }
                // Jika user adalah Trainer Kelas-nya
                if ($kelas_id == $user_id) {
                    $subtotal_row += $komisi_split;
                }
                
                $total_komisi += $subtotal_row;
            }
            // KASUS B: Single Trainer (Hanya user ini yang terdaftar di item tersebut)
            else {
                // Karena di query SQL kita sudah filter `WHERE ... OR ...`, 
                // maka item ini pasti milik user ini (entah sebagai PT atau Kelas).
                // Dan karena TIDAK dual trainer (else dari if di atas), maka dia dapat FULL.
                
                $total_komisi += $komisi_full_item;
            }
        }

        return $total_komisi;
    }
}

// ... (Fungsi lainnya seperti ambilRingkasanKlaim, dll tetap sama, tidak perlu diubah)

if (!function_exists('ambilRingkasanKlaim')) {
    function ambilRingkasanKlaim($conn, $user_id, $bulan, $tahun) {
        $q = mysqli_query($conn, "SELECT nominal, status FROM komisi_klaim WHERE user_id='$user_id' AND MONTH(tgl_request) = '$bulan' AND YEAR(tgl_request) = '$tahun'");
        $res = ['locked' => 0, 'approved' => 0, 'rejected' => 0];
        if ($q) {
            while ($c = mysqli_fetch_assoc($q)) {
                $st = ucfirst(strtolower(trim($c['status'])));
                if ($st == 'Pending' || $st == 'Approved') { $res['locked'] += $c['nominal']; }
                if ($st == 'Approved') { $res['approved'] += $c['nominal']; }
                if ($st == 'Rejected') { $res['rejected'] += $c['nominal']; }
            }
        }
        return $res;
    }
}

if (!function_exists('hitungSaldoTersedia')) {
    function hitungSaldoTersedia($komisi_generated, $total_locked) {
        $saldo = $komisi_generated - $total_locked;
        return ($saldo < 0) ? 0 : $saldo;
    }
}

/**
 * FUNGSI 4: GAJI POKOK & TUNJANGAN (DIPERBAIKI)
 */
if (!function_exists('ambilGajiPokokTunjangan')) {
    function ambilGajiPokokTunjangan($conn, $user_id) {
        // PERBAIKAN: Gunakan JOIN ke master_jabatan
        // Kita ambil gaji_pokok dari tabel master_jabatan (mj), bukan users (u)
        $sql = "SELECT mj.gaji_pokok, mj.tunjangan 
                FROM users u
                LEFT JOIN master_jabatan mj ON u.id_jabatan = mj.id 
                WHERE u.id = '$user_id'";
                
        $q = mysqli_query($conn, $sql);
        
        // Cek jika query berhasil
        if ($q && mysqli_num_rows($q) > 0) {
            $d = mysqli_fetch_assoc($q);
            return [
                'gaji_pokok' => $d['gaji_pokok'] ?? 0,
                'tunjangan'  => $d['tunjangan'] ?? 0
            ];
        } else {
            return ['gaji_pokok' => 0, 'tunjangan' => 0];
        }
    }
}

if (!function_exists('ambilTotalBonus')) {
    function ambilTotalBonus($conn, $user_id, $bulan, $tahun) {
        $q = mysqli_query($conn, "SELECT SUM(nominal) as total FROM bonus_karyawan WHERE user_id='$user_id' AND bulan='$bulan' AND tahun='$tahun'");
        $d = mysqli_fetch_assoc($q);
        return $d['total'] ?? 0;
    }
}

if (!function_exists('ambilTotalPotongan')) {
    function ambilTotalPotongan($conn, $user_id, $bulan, $tahun) {
        $q = mysqli_query($conn, "SELECT SUM(nominal) as total FROM potongan_karyawan WHERE user_id='$user_id' AND bulan='$bulan' AND tahun='$tahun'");
        $d = mysqli_fetch_assoc($q);
        return $d['total'] ?? 0;
    }
}

if (!function_exists('ambilTotalReward')) {
    function ambilTotalReward($conn, $user_id, $bulan, $tahun) {
        $q = mysqli_query($conn, "SELECT SUM(nominal) as total FROM reward_klaim WHERE user_id='$user_id' AND status='Approved' AND MONTH(tgl_klaim)='$bulan' AND YEAR(tgl_klaim)='$tahun'");
        $d = mysqli_fetch_assoc($q);
        return $d['total'] ?? 0;
    }
}
?>