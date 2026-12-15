<?php
session_start();
include "../config/koneksi.php";
include __DIR__ . "/../includes/logic_finance.php";

// 1. Ambil Parameter & Proteksi
$id_user = $_GET['id'] ?? 0;
$bulan   = $_GET['bulan'] ?? date('m');
$tahun   = $_GET['tahun'] ?? date('Y');

if ($id_user == 0) { die("ID Karyawan tidak valid."); }

// 2. Query Data Gym (Setting Apps)
$q_gym = mysqli_query($conn, "SELECT nama_gym, alamat_gym, no_telp, email, logo FROM setting_apps LIMIT 1");
$d_gym = mysqli_fetch_assoc($q_gym);

// 3. Query Data Karyawan (Ambil 'jabatan' langsung dari tabel users, tapi tetap join untuk gaji_pokok & tunjangan)
$q_user = mysqli_query($conn, "SELECT u.nama_lengkap, u.karyawan_id, u.status_kerja, u.jabatan, mj.gaji_pokok, mj.tunjangan 
                               FROM users u 
                               LEFT JOIN master_jabatan mj ON u.id_jabatan = mj.id 
                               WHERE u.id = '$id_user'");
$d_user = mysqli_fetch_assoc($q_user);

if (!$d_user) { die("Data karyawan tidak ditemukan."); }

// 4. Hitung Penghasilan & Potongan
$gaji_pokok      = (float)($d_user['gaji_pokok'] ?? 0);
$tunjangan       = (float)($d_user['tunjangan'] ?? 0);
$komisi          = (float)hitungKomisiUser($conn, $id_user, $bulan, $tahun);
$bonus           = (float)ambilTotalBonus($conn, $id_user, $bulan, $tahun);
$reward          = (float)ambilTotalReward($conn, $id_user, $bulan, $tahun);

$data_klaim      = ambilRingkasanKlaim($conn, $id_user, $bulan, $tahun);
$potongan_cair   = (float)$data_klaim['approved']; 
$potongan_lain   = (float)ambilTotalPotongan($conn, $id_user, $bulan, $tahun);

$total_penghasilan = $gaji_pokok + $tunjangan + $bonus + $reward + $komisi;
$total_potongan    = $potongan_cair + $potongan_lain;
$take_home_pay     = $total_penghasilan - $total_potongan;
if($take_home_pay < 0) $take_home_pay = 0;

function terbilang($nilai) {
    $nilai = abs((int)floor($nilai));
    $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
    $temp = "";
    if ($nilai < 12) { $temp = " ". $huruf[$nilai];
    } else if ($nilai < 20) { $temp = terbilang($nilai - 10). " belas";
    } else if ($nilai < 100) { $temp = terbilang($nilai/10)." puluh". terbilang($nilai % 10);
    } else if ($nilai < 200) { $temp = " seratus" . terbilang($nilai - 100);
    } else if ($nilai < 1000) { $temp = terbilang($nilai/100) . " ratus" . terbilang($nilai % 100);
    } else if ($nilai < 2000) { $temp = " seribu" . terbilang($nilai - 1000);
    } else if ($nilai < 1000000) { $temp = terbilang($nilai/1000) . " ribu" . terbilang($nilai % 1000);
    } else if ($nilai < 1000000000) { $temp = terbilang($nilai/1000000) . " juta" . terbilang($nilai % 1000000);
    }
    return $temp;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip_Gaji_<?= str_replace(' ', '_', $d_user['nama_lengkap']) ?></title>
    <style>
        @page {
            size: 210mm 148mm;
            margin: 0;
        }

        body { 
            font-family: 'Arial', sans-serif; 
            font-size: 10px; 
            color: #333; 
            background: #eee; 
            margin: 0; 
            padding: 0; 
        }

        .wrapper { 
            width: 210mm; 
            /* PERBAIKAN: Dikurangi 0.5mm untuk mencegah bug rendering lembar kosong kedua pada html2pdf */
            height: 147.5mm; 
            margin: 0 auto; 
            padding: 8mm; 
            background: #fff; 
            box-sizing: border-box;
            position: relative;
            overflow: hidden;
        }

        .header { display: flex; align-items: center; border-bottom: 1.5px solid #000; padding-bottom: 2mm; margin-bottom: 3mm; }
        .header-left { flex: 0 0 50px; }
        
        .header-left img { width: 45px; height: 45px; object-fit: contain; }
        
        .header-center { flex: 1; text-align: center; }
        .header-center h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header-center p { margin: 0; font-size: 8px; color: #555; }
        .header-right { flex: 0 0 100px; text-align: right; border-left: 1px solid #ddd; padding-left: 3mm; }

        .info-karyawan { display: flex; justify-content: space-between; margin-bottom: 3mm; padding: 2mm; background: #f9f9f9; border: 1px solid #eee; }
        .info-karyawan table td { padding: 1px 2px; line-height: 1.2; }

        table.main-table { width: 100%; border-collapse: collapse; }
        table.main-table th { background: #f0f0f0; border: 1px solid #333; padding: 4px; text-align: left; font-size: 9px; }
        table.main-table td { border: 1px solid #333; vertical-align: top; font-size: 9px; }
        
        .sub-table { width: 100%; border-collapse: collapse; }
        .sub-table td { border: none !important; padding: 2px 8px; }

        .row-total { background: #f0f0f0; font-weight: bold; }

        .thp-box { 
            margin-top: 3mm;
            border: 1.5px solid #000; 
            padding: 2mm 4mm; 
            text-align: right; 
            background: #fafafa;
        }
        .thp-box b { font-size: 12px; }
        .terbilang { font-size: 8px; font-style: italic; color: #444; }

        .footer-ttd { margin-top: 5mm; display: flex; justify-content: space-around; text-align: center; }
        .ttd-box { width: 150px; }
        .space { height: 12mm; }

        @media print {
            body { background: none; }
            .wrapper { border: none; }
            .no-print { display: none; }
        }
        .no-print { text-align: center; padding: 10px; background: #444; }
        .btn-print { padding: 8px 20px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ CETAK SLIP (A5)</button>
</div>

<div class="wrapper" id="areaCetak">
    <div class="header">
        <div class="header-left">
            <img src="../assets/img/<?= $d_gym['logo'] ?>" alt="Logo" width="45" height="45" style="width: 45px; height: 45px; max-width: 45px; object-fit: contain;">
        </div>
        <div class="header-center">
            <h2><?= $d_gym['nama_gym'] ?></h2>
            <p><?= $d_gym['alamat_gym'] ?></p>
            <p>Telp: <?= $d_gym['no_telp'] ?></p>
        </div>
        <div class="header-right">
            <h3 style="margin:0; font-size: 11px; border-bottom: 1px solid #000; display: inline-block;">SLIP GAJI</h3>
            <p style="margin-top: 2px; font-size: 9px;">Periode: <b><?= date('M Y', mktime(0,0,0,$bulan, 1, $tahun)) ?></b></p>
        </div>
    </div>

    <div class="info-karyawan">
        <table width="55%">
            <tr><td width="35%">ID</td><td>: <?= $d_user['karyawan_id'] ?></td></tr>
            <tr><td>Nama</td><td>: <b><?= $d_user['nama_lengkap'] ?></b></td></tr>
            <tr><td>Jabatan</td><td>: <?= $d_user['jabatan'] ?? '-' ?></td></tr>
        </table>
        <table width="40%">
            <tr><td>Tgl Cetak</td><td>: <?= date('d/m/Y') ?></td></tr>
            <tr><td>Status</td><td>: <b style="color: #000; text-transform: capitalize;"><?= strtolower($d_user['status_kerja'] ?? 'training') ?></b></td></tr>
        </table>
    </div>

    <table class="main-table">
        <thead>
            <tr>
                <th width="50%">PENGHASILAN (+)</th>
                <th width="50%">POTONGAN (-)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <table class="sub-table">
                        <tr><td>Gaji Pokok</td><td align="right"><?= number_format($gaji_pokok, 0, ',', '.') ?></td></tr>
                        <tr><td>Tunjangan</td><td align="right"><?= number_format($tunjangan, 0, ',', '.') ?></td></tr>
                        <tr><td>Komisi</td><td align="right"><?= number_format($komisi, 0, ',', '.') ?></td></tr>
                        <tr><td>Bonus/Reward</td><td align="right"><?= number_format($bonus + $reward, 0, ',', '.') ?></td></tr>
                    </table>
                </td>
                <td>
                    <table class="sub-table">
                        <?php if($total_potongan > 0): ?>
                            <?php if($potongan_cair > 0): ?>
                            <tr><td>Klaim Cair</td><td align="right"><?= number_format($potongan_cair, 0, ',', '.') ?></td></tr>
                            <?php endif; ?>
                            <?php if($potongan_lain > 0): ?>
                            <tr><td>Lain-lain</td><td align="right"><?= number_format($potongan_lain, 0, ',', '.') ?></td></tr>
                            <?php endif; ?>
                        <?php else: ?>
                            <tr><td colspan="2" style="color:#999; text-align:center; padding-top:10px;">Tidak ada potongan</td></tr>
                        <?php endif; ?>
                    </table>
                </td>
            </tr>
            <tr class="row-total">
                <td>
                    <table class="sub-table">
                        <tr><td>Total Bruto</td><td align="right">Rp <?= number_format($total_penghasilan, 0, ',', '.') ?></td></tr>
                    </table>
                </td>
                <td>
                    <table class="sub-table">
                        <tr><td>Total Potongan</td><td align="right">Rp <?= number_format($total_potongan, 0, ',', '.') ?></td></tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="thp-box">
        <b>TAKE HOME PAY : Rp <?= number_format($take_home_pay, 0, ',', '.') ?></b>
        <div class="terbilang">Terbilang: # <?= ucwords(terbilang($take_home_pay)) ?> Rupiah #</div>
    </div>

    <div class="footer-ttd">
        <div class="ttd-box">
            <p style="margin-bottom:0">Admin Keuangan</p>
            <div class="space"></div>
            <p><b>( ............................ )</b></p>
        </div>
        <div class="ttd-box">
            <p style="margin-bottom:0">Karyawan</p>
            <div class="space"></div>
            <p><b>( <?= $d_user['nama_lengkap'] ?> )</b></p>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
    // Mengecek apakah ada parameter 'download=1' di URL
    const urlParams = new URLSearchParams(window.location.search);
    const isDownload = urlParams.get('download');
    let fileName = urlParams.get('filename') || 'Slip_Gaji';

    if (isDownload === '1') {
        // Sembunyikan tombol cetak saat proses download
        document.querySelector('.no-print').style.display = 'none';

        // Mencegah body memiliki scroll saat proses capture agar lebih presisi
        document.body.style.overflow = 'hidden';

        // Ambil elemen wrapper 
        const element = document.querySelector('.wrapper');

        // Setting html2pdf
        const opt = {
            margin:       0,
            filename:     fileName + '.pdf',
            image:        { type: 'jpeg', quality: 1 },
            html2canvas:  { scale: 2, useCORS: true, scrollY: 0 }, 
            jsPDF:        { unit: 'mm', format: 'a5', orientation: 'landscape' }
        };

        // Tunggu sejenak agar gambar logo termuat utuh, lalu proses PDF
        setTimeout(() => {
            html2pdf().set(opt).from(element).save().then(() => {
                // Tutup tab otomatis setelah file terdownload (beri jeda 1 detik)
                setTimeout(() => {
                    window.close();
                }, 1000);
            });
        }, 500);
    }
</script>
</body>
</html>