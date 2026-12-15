<?php
date_default_timezone_set('Asia/Jakarta');

// Ambil Filter Rentang Tanggal (Default: Hari ini)
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0 fw-bold text-success"><i class="fas fa-history me-2"></i>Rekap Kehadiran</h3>
        <span class="badge bg-light text-dark border px-3 py-2 fs-6">
            <i class="far fa-calendar-alt me-2"></i><?= date('d M Y', strtotime($tgl_awal)) ?> - <?= date('d M Y', strtotime($tgl_akhir)) ?>
        </span>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="" method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="rekap_kehadiran">
                
                <div class="col-md-4">
                    <label class="small fw-bold text-muted">Dari Tanggal</label>
                    <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>">
                </div>
                <div class="col-md-4">
                    <label class="small fw-bold text-muted">Sampai Tanggal</label>
                    <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success w-100 fw-bold"><i class="fas fa-filter me-2"></i>Tampilkan Data</button>
                </div>
            </form>
        </div>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="rekapTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#tab-all" type="button">
                <i class="fas fa-list me-2"></i>Semua
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="member-tab" data-bs-toggle="tab" data-bs-target="#tab-member" type="button">
                <i class="fas fa-user me-2"></i>Membership Only
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="staff-tab" data-bs-toggle="tab" data-bs-target="#tab-staff" type="button">
                <i class="fas fa-id-badge me-2"></i>Karyawan & Trainer
            </button>
        </li>
    </ul>

    <div class="tab-content border-0 p-4 bg-white shadow-sm rounded-3">
        
        <div class="tab-pane fade show active" id="tab-all">
            <?php renderTabelRekap($conn, $tgl_awal, $tgl_akhir, ""); ?>
        </div>

        <div class="tab-pane fade" id="tab-member">
            <?php renderTabelRekap($conn, $tgl_awal, $tgl_akhir, "AND h.tipe_user = 'Member'"); ?>
        </div>

        <div class="tab-pane fade" id="tab-staff">
            <?php renderTabelRekap($conn, $tgl_awal, $tgl_akhir, "AND h.tipe_user = 'Karyawan'"); ?>
        </div>

    </div>
</div>

<?php
// FUNGSI RENDER TABEL KHUSUS REKAP
function renderTabelRekap($conn, $start, $end, $extra_where) {
?>
    <div class="table-responsive">
        <table class="table table-hover align-middle table-striped">
            <thead class="bg-success text-white">
                <tr>
                    <th>Nama Lengkap</th>
                    <th>ID Kartu</th>
                    <th>Kategori</th>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Keluar</th>
                    <th>Durasi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query_sql = "SELECT h.*, 
                                     m.nama as nama_member, 
                                     u.nama_lengkap as nama_karyawan, 
                                     u.role as role_karyawan, 
                                     u.jabatan as jabatan_karyawan 
                              FROM kehadiran h 
                              LEFT JOIN members m ON h.uid_kartu = m.member_id 
                              LEFT JOIN users u ON h.uid_kartu = u.karyawan_id 
                              WHERE DATE(h.jam_masuk) BETWEEN '$start' AND '$end' 
                              $extra_where 
                              ORDER BY h.jam_masuk DESC";

                $sql = mysqli_query($conn, $query_sql);
                
                if (mysqli_num_rows($sql) == 0) {
                    echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Tidak ada data kehadiran.</td></tr>";
                } else {
                    while($row = mysqli_fetch_array($sql)){
                        
                        if ($row['tipe_user'] == 'Member') {
                            $nama_tampil = !empty($row['nama_member']) ? $row['nama_member'] : $row['nama_pengguna'];
                            $badge = "<span class='badge bg-info text-dark'>Member</span>";
                        } else {
                            $nama_tampil = !empty($row['nama_karyawan']) ? $row['nama_karyawan'] : $row['nama_pengguna'];
                            $jabatan = !empty($row['jabatan_karyawan']) ? $row['jabatan_karyawan'] : ($row['role_karyawan'] ?? 'Staff');
                            $badge = "<span class='badge bg-dark'>$jabatan</span>";
                        }
                        
                        // Hitung Durasi jika sudah checkout
                        $durasi = "-";
                        if ($row['jam_keluar'] && $row['jam_keluar'] != '00:00:00') {
                            $t1 = strtotime($row['jam_masuk']);
                            $t2 = strtotime($row['jam_keluar']);
                            $diff = $t2 - $t1;
                            $jam = floor($diff / (60 * 60));
                            $menit = floor(($diff - $jam * (60 * 60)) / 60);
                            $durasi = $jam . "j " . $menit . "m";
                        }
                    ?>
                        <tr>
                            <td class="fw-bold"><?= $nama_tampil ?></td>
                            <td><small class="text-muted"><?= $row['uid_kartu'] ?></small></td>
                            <td><?= $badge ?></td>
                            <td><?= date('d/m/Y', strtotime($row['jam_masuk'])) ?></td>
                            <td class="text-success fw-bold"><?= date('H:i', strtotime($row['jam_masuk'])) ?></td>
                            <td class="text-danger fw-bold"><?= ($row['jam_keluar'] && $row['jam_keluar'] != '00:00:00') ? date('H:i', strtotime($row['jam_keluar'])) : '-' ?></td>
                            <td><?= $durasi ?></td>
                        </tr>
                    <?php 
                    } 
                } 
                ?>
            </tbody>
        </table>
    </div>
<?php } ?>

<script>
    // Script Sederhana untuk Tab Persistence di Halaman Rekap
    document.addEventListener("DOMContentLoaded", function() {
        const activeTab = localStorage.getItem('activeTab_rekap');
        if (activeTab) {
            const tabTrigger = document.querySelector(`button[data-bs-target="${activeTab}"]`);
            if (tabTrigger) bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
        }

        const tabButtons = document.querySelectorAll('button[data-bs-toggle="tab"]');
        tabButtons.forEach(btn => {
            btn.addEventListener('shown.bs.tab', event => {
                localStorage.setItem('activeTab_rekap', event.target.getAttribute('data-bs-target'));
            });
        });
    });
</script>