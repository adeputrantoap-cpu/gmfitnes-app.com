<?php
// Pastikan koneksi database sudah include di index.php
date_default_timezone_set('Asia/Jakarta');
$current_page = "index.php?page=non_member_data";

// --- PROSES HAPUS DATA ---
if (isset($_GET['hapus_id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus_id']);
    
    // Hapus data dari tabel non_members
    $q_del = mysqli_query($conn, "DELETE FROM non_members WHERE id='$id'");
    
    if($q_del) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Berhasil',
                    text: 'Data Non-Member berhasil dihapus.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => { window.location.href='$current_page'; });
            });
        </script>";
    } else {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Gagal', 'Terjadi kesalahan saat menghapus data.', 'error');
            });
        </script>";
    }
}

// --- LOGIKA PENCARIAN & PAGINATION ---
$keyword = $_GET['keyword'] ?? '';
$search_query = "";
if (!empty($keyword)) {
    $keyword_safe = mysqli_real_escape_string($conn, $keyword);
    $search_query = "WHERE nama LIKE '%$keyword_safe%' OR no_hp LIKE '%$keyword_safe%' OR alamat LIKE '%$keyword_safe%'";
}

// Setur Batasan (Limit) Data Per Halaman
$limit = 50; 
$halaman_aktif = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$offset = ($halaman_aktif - 1) * $limit;

// Menghitung Total Data untuk Pagination
$q_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM non_members $search_query");
$d_total = mysqli_fetch_assoc($q_total);
$total_data = $d_total['total'];
$total_halaman = ceil($total_data / $limit);
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fas fa-address-book me-2"></i>Database Non-Member</h3>
        
        <a href="index.php?page=non_member_input" class="btn btn-success btn-sm shadow-sm">
            <i class="fas fa-plus me-1"></i> Tambah Baru
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <form method="GET" class="row g-2">
                <input type="hidden" name="page" value="non_member_data">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="keyword" class="form-control border-start-0 ps-0" placeholder="Cari Nama / No.HP..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark w-100 fw-bold">Cari</button>
                </div>
                <?php if(!empty($keyword)): ?>
                <div class="col-md-1">
                    <a href="<?= $current_page ?>" class="btn btn-outline-secondary w-100" title="Reset"><i class="fas fa-sync-alt"></i></a>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-uppercase small text-muted">
                        <tr>
                            <th class="text-center py-3" width="5%">No</th>
                            <th width="25%">Nama Lengkap</th>
                            <th width="30%">Alamat</th>
                            <th width="15%">No. HP</th>
                            <th width="15%">Terakhir Datang</th>
                            <th class="text-center" width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Penomoran berlanjut sesuai halaman
                        $no = $offset + 1; 
                        
                        // Query dengan LIMIT dan OFFSET
                        $sql = "SELECT * FROM non_members $search_query ORDER BY last_transaction DESC, nama ASC LIMIT $limit OFFSET $offset";
                        $q = mysqli_query($conn, $sql);
                        
                        if(mysqli_num_rows($q) > 0) {
                            while($row = mysqli_fetch_assoc($q)) {
                                // 1. Format No HP untuk WhatsApp (08xx -> 628xx)
                                $hp_raw = preg_replace('/[^0-9]/', '', $row['no_hp']); // Hapus karakter non-angka
                                if(substr($hp_raw, 0, 1) == '0') {
                                    $hp_wa = '62' . substr($hp_raw, 1);
                                } elseif(substr($hp_raw, 0, 2) == '62') {
                                    $hp_wa = $hp_raw;
                                } else {
                                    $hp_wa = '62' . $hp_raw; // Default tambah 62 jika format aneh
                                }
                                $wa_link = "https://wa.me/" . $hp_wa;

                                // 2. Format Tanggal Terakhir
                                if (!empty($row['last_transaction']) && $row['last_transaction'] != '0000-00-00 00:00:00') {
                                    $last_visit = date('d M Y', strtotime($row['last_transaction']));
                                    $last_visit_full = date('H:i', strtotime($row['last_transaction']));
                                    $visit_display = "<div class='fw-bold text-dark'>$last_visit</div><small class='text-muted'>$last_visit_full</small>";
                                } else {
                                    // Jika kosong, ambil tgl_daftar sebagai fallback atau strip
                                    $last_visit = date('d M Y', strtotime($row['tgl_daftar']));
                                    $visit_display = "<div class='text-muted small'>$last_visit <br>(Daftar)</div>";
                                }

                                // 3. Alamat
                                $alamat = !empty($row['alamat']) ? $row['alamat'] : '<span class="text-muted small">-</span>';
                        ?>
                        <tr>
                            <td class="text-center fw-bold text-secondary"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama']) ?></div>
                                <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.7rem;"><?= $row['jenis'] ?></span>
                            </td>
                            <td class="small text-secondary text-truncate" style="max-width: 200px;">
                                <i class="fas fa-map-marker-alt me-1 text-danger opacity-50"></i><?= $alamat ?>
                            </td>
                            <td>
                                <?php if(!empty($row['no_hp'])): ?>
                                    <span class="d-block fw-bold text-dark"><?= $row['no_hp'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $visit_display ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <?php if(!empty($row['no_hp'])): ?>
                                        <a href="<?= $wa_link ?>" target="_blank" class="btn btn-success btn-sm" title="Chat WhatsApp">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-sm" disabled><i class="fab fa-whatsapp"></i></button>
                                    <?php endif; ?>

                                    <button onclick="hapusData('<?= $row['id'] ?>', '<?= htmlspecialchars($row['nama'], ENT_QUOTES) ?>')" 
                                            class="btn btn-outline-danger btn-sm" title="Hapus Permanen">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Data tidak ditemukan.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($total_halaman > 1): ?>
            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center border-top">
                <small class="text-muted">
                    Menampilkan <?= ($offset + 1) ?> - <?= min($offset + $limit, $total_data) ?> dari <?= $total_data ?> data
                </small>
                
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($halaman_aktif <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $current_page ?>&halaman=<?= $halaman_aktif - 1 ?>&keyword=<?= urlencode($keyword) ?>">Prev</a>
                        </li>
                        
                        <?php 
                        // Logic menampilkan angka halaman (Max 5 angka tampil)
                        $start_page = max(1, $halaman_aktif - 2);
                        $end_page   = min($total_halaman, $halaman_aktif + 2);

                        if($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="'.$current_page.'&halaman=1&keyword='.urlencode($keyword).'">1</a></li>';
                            if($start_page > 2) echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                        }

                        for($i = $start_page; $i <= $end_page; $i++) {
                            $active = ($i == $halaman_aktif) ? 'active' : '';
                            echo '<li class="page-item '.$active.'"><a class="page-link" href="'.$current_page.'&halaman='.$i.'&keyword='.urlencode($keyword).'">'.$i.'</a></li>';
                        }

                        if($end_page < $total_halaman) {
                            if($end_page < $total_halaman - 1) echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                            echo '<li class="page-item"><a class="page-link" href="'.$current_page.'&halaman='.$total_halaman.'&keyword='.urlencode($keyword).'">'.$total_halaman.'</a></li>';
                        }
                        ?>

                        <li class="page-item <?= ($halaman_aktif >= $total_halaman) ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $current_page ?>&halaman=<?= $halaman_aktif + 1 ?>&keyword=<?= urlencode($keyword) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function hapusData(id, nama) {
        Swal.fire({
            title: 'Hapus Data?',
            html: `Anda akan menghapus data <b>${nama}</b> secara permanen.<br>Riwayat kehadiran juga mungkin akan hilang.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '<?= $current_page ?>&hapus_id=' + id;
            }
        });
    }
</script>