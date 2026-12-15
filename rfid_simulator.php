<?php
// rfid_simulator.php
// FILE INI HANYA UNTUK DARURAT SAAT ALAT RFID RUSAK
// FUNGSINYA MENGGANTIKAN "TAP KARTU" DENGAN "KLIK TOMBOL"

include "config/koneksi.php";

// A. LOGIKA PENCARIAN (SEARCH)
$search_query = "";
$where_clause_member = "";
$where_clause_user = "";

if (isset($_GET['q'])) {
    $q = mysqli_real_escape_string($conn, $_GET['q']);
    $search_query = htmlspecialchars($q);
    $where_clause_member = "AND (nama LIKE '%$q%' OR member_id LIKE '%$q%')";
    $where_clause_user = "AND (nama_lengkap LIKE '%$q%' OR karyawan_id LIKE '%$q%')";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFID SIMULATOR (DARURAT)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-simulator { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .card-simulator:hover { transform: translateY(-3px); }
        .avatar-sim { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .status-dot { height: 10px; width: 10px; background-color: #bbb; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .status-active { background-color: #28a745; }
        .status-inactive { background-color: #dc3545; }
        .sticky-search { position: sticky; top: 0; z-index: 100; background: rgba(240, 242, 245, 0.95); backdrop-filter: blur(5px); padding: 15px 0; border-bottom: 1px solid rgba(0,0,0,0.05); }
    </style>
</head>
<body>

    <div class="sticky-search shadow-sm mb-4">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0 fw-bold text-primary"><i class="fas fa-microchip me-2"></i>RFID SIMULATOR</h4>
                <a href="index.php" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left me-1"></i> Dashboard</a>
            </div>
            
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" class="form-control form-control-lg border-0 shadow-sm" placeholder="Cari Nama atau ID..." value="<?= $search_query ?>" autofocus>
                <button type="submit" class="btn btn-primary btn-lg shadow-sm px-4"><i class="fas fa-search"></i></button>
                <?php if(!empty($search_query)): ?>
                    <a href="rfid_simulator.php" class="btn btn-light btn-lg shadow-sm text-danger" title="Reset"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>
            <small class="text-muted mt-2 d-block"><i class="fas fa-info-circle me-1"></i> Klik tombol "TAP" untuk mensimulasikan scan kartu.</small>
        </div>
    </div>

    <div class="container pb-5">
        <div class="row g-4">
            
            <div class="col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <span class="badge bg-primary me-2 p-2 rounded-circle"><i class="fas fa-users"></i></span>
                    <h5 class="fw-bold mb-0 text-secondary">MEMBERSHIP</h5>
                </div>

                <?php
                // Query Member
                $sql_m = "SELECT member_id, nama, foto, tgl_expired, status 
                          FROM members 
                          WHERE 1=1 $where_clause_member 
                          ORDER BY nama ASC LIMIT 20";
                
                $q_m = mysqli_query($conn, $sql_m);
                
                if(mysqli_num_rows($q_m) > 0) {
                    while($m = mysqli_fetch_assoc($q_m)) {
                        // Cek status aktif (expired date vs hari ini)
                        $is_active = (strtotime($m['tgl_expired']) >= time()) && $m['status'] == 'Aktif';
                        $status_class = $is_active ? 'status-active' : 'status-inactive';
                        $status_text = $is_active ? 'Aktif' : 'Non-Aktif/Expired';
                        
                        // Foto path handling
                        $foto = "assets/img/default.png";
                        if(!empty($m['foto']) && file_exists("assets/img/members/".$m['foto'])){
                            $foto = "assets/img/members/".$m['foto'];
                        }
                ?>
                    <div class="card card-simulator mb-3">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <img src="<?= $foto ?>" class="avatar-sim me-3">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-0 text-dark"><?= $m['nama'] ?></h6>
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">ID: <b><?= $m['member_id'] ?></b></small>
                                    <small class="d-flex align-items-center mt-1" style="font-size: 0.7rem;">
                                        <span class="status-dot <?= $status_class ?>"></span> <?= $status_text ?>
                                    </small>
                                </div>
                                <div>
                                    <form action="proses_tap.php" method="POST">
                                        <input type="hidden" name="member_id" value="<?= $m['member_id'] ?>">
                                        <input type="hidden" name="mode" value="self_service">
                                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                                            <i class="fas fa-wifi me-1"></i> TAP
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php 
                    }
                } else {
                    echo "<div class='alert alert-light text-center small text-muted'>Tidak ada data member ditemukan.</div>";
                }
                ?>
            </div>

            <div class="col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <span class="badge bg-success me-2 p-2 rounded-circle"><i class="fas fa-user-tie"></i></span>
                    <h5 class="fw-bold mb-0 text-secondary">STAFF / KARYAWAN</h5>
                </div>

                <?php
                // Query User (FIX: Menghapus kolom 'status' yang menyebabkan error)
                $sql_u = "SELECT karyawan_id, nama_lengkap, foto, jabatan 
                          FROM users 
                          WHERE role != 'Member' AND karyawan_id IS NOT NULL AND karyawan_id != '' $where_clause_user 
                          ORDER BY nama_lengkap ASC LIMIT 20";
                
                $q_u = mysqli_query($conn, $sql_u);
                
                if(mysqli_num_rows($q_u) > 0) {
                    while($u = mysqli_fetch_assoc($q_u)) {
                        // Karena tidak ada kolom status, kita anggap semua user yang punya karyawan_id adalah aktif
                        $status_class_u = 'status-active';
                        
                        $foto_u = "assets/img/default.png";
                        if(!empty($u['foto']) && file_exists("assets/img/users/".$u['foto'])){
                            $foto_u = "assets/img/users/".$u['foto'];
                        }
                ?>
                    <div class="card card-simulator mb-3 bg-light bg-opacity-50">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <img src="<?= $foto_u ?>" class="avatar-sim me-3 border-success">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-0 text-dark"><?= $u['nama_lengkap'] ?></h6>
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">ID: <b><?= $u['karyawan_id'] ?></b></small>
                                    <small class="text-success fw-bold" style="font-size: 0.7rem;">
                                        <span class="status-dot status-active"></span>
                                        <?= strtoupper($u['jabatan'] ?? 'Staff') ?>
                                    </small>
                                </div>
                                <div>
                                    <form action="proses_tap.php" method="POST">
                                        <input type="hidden" name="member_id" value="<?= $u['karyawan_id'] ?>">
                                        <input type="hidden" name="mode" value="self_service">
                                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 fw-bold text-white shadow-sm">
                                            <i class="fas fa-wifi me-1"></i> TAP
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php 
                    }
                } else {
                    echo "<div class='alert alert-light text-center small text-muted'>Tidak ada data karyawan scan-able ditemukan.</div>";
                }
                ?>
            </div>
        </div>
    </div>

    <script>
        // Memastikan form melakukan redirect ke halaman proses -> self_scan
        document.querySelectorAll('form').forEach(form => {
             form.removeAttribute('target'); 
        });
    </script>

</body>
</html>