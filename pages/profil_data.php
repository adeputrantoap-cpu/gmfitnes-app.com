<?php
// Pastikan koneksi database tersedia
if (!isset($conn)) include "config/koneksi.php";

// =============================================================================
// FITUR 0: AUTO-REDIRECT DETAIL (PERBAIKAN UTAMA)
// =============================================================================
// Jika ada parameter &detail=ID, langsung alihkan ke halaman profil_detail
if (isset($_GET['detail']) && !empty($_GET['detail'])) {
    $id_detail = mysqli_real_escape_string($conn, $_GET['detail']);
    echo "<script>window.location.href = 'index.php?page=profil_detail&id=$id_detail';</script>";
    exit;
}

// Set Timezone
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

// =============================================================================
// FITUR 1: AUTO-SYNC STATUS MEMBER
// =============================================================================

// 1. Set Aktif
$query_aktif = "UPDATE members 
                SET status = 'Aktif' 
                WHERE tgl_expired >= '$today' 
                   OR sisa_sesi_kelas > 0";
mysqli_query($conn, $query_aktif);

// 2. Set Tidak Aktif
$query_tidak_aktif = "UPDATE members 
                      SET status = 'Tidak Aktif' 
                      WHERE tgl_expired < '$today' 
                        AND sisa_sesi_kelas <= 0";
mysqli_query($conn, $query_tidak_aktif);


// =============================================================================
// FITUR 2: HAPUS MEMBER
// =============================================================================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Hapus Foto Lama
    $q_foto = mysqli_query($conn, "SELECT foto FROM members WHERE id = '$id'");
    $d_foto = mysqli_fetch_assoc($q_foto);
    
    // Pastikan path hapus file benar
    if ($d_foto && !empty($d_foto['foto']) && $d_foto['foto'] != 'default.png') {
        $path_hapus = 'assets/img/members/' . $d_foto['foto'];
        if (file_exists($path_hapus)) {
            unlink($path_hapus);
        }
    }

    $delete = mysqli_query($conn, "DELETE FROM members WHERE id = '$id'");
    if ($delete) {
        echo "<script>
            setTimeout(function() {
                window.location.href = 'index.php?page=profil_data';
            }, 100); 
        </script>";
        exit; 
    } else {
        echo "<script>alert('Gagal menghapus data.');</script>";
    }
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary"><i class="fas fa-address-book me-2"></i>Data Member</h3>
            <p class="text-muted small mb-0">Database biodata dan kontak member.</p>
        </div>
        
        <?php if($_SESSION['role'] == 'Super Admin' || $_SESSION['role'] == 'Admin'): ?>
        <a href="index.php?page=profil_daftar" class="btn btn-primary fw-bold shadow-sm">
            <i class="fas fa-user-plus"></i> <span class="d-none d-sm-inline ms-1">Baru</span>
        </a>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            
            <?php if($_SESSION['role'] != 'Member'): ?>
            <div class="d-flex justify-content-between gap-2 mb-4">
                
                <form action="" method="GET" id="formSearch" class="flex-grow-1" style="max-width: 400px;">
                    <input type="hidden" name="page" value="profil_data">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="q" id="searchInput" class="form-control border-start-0 bg-light" 
                            placeholder="Cari Nama / ID..." 
                            value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>"
                            autocomplete="off">
                    </div>
                </form>

                <a href="index.php?page=profil_data" class="btn btn-light border text-muted" title="Refresh Data">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th width="25%">Member Info</th>
                            <th>Alamat</th>
                            <th>Nomor HP</th>
                            <th>Masa Aktif</th>
                            <th>Status</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Pagination logic
                        $limit = 10;
                        $page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
                        $offset = ($page_num - 1) * $limit;

                        // =========================================================
                        // LOGIKA FILTER QUERY (Member Hanya Lihat Punya Sendiri)
                        // =========================================================
                        $where_clauses = [];

                        // Filter by Role
                        if ($_SESSION['role'] == 'Member') {
                            $target_id = '';
                            if (isset($_SESSION['member_id'])) {
                                $target_id = $_SESSION['member_id'];
                            } elseif (isset($_SESSION['karyawan_id'])) {
                                $target_id = $_SESSION['karyawan_id'];
                            }
                            
                            // Pastikan ID tidak kosong
                            if (!empty($target_id)) {
                                $where_clauses[] = "member_id = '$target_id'";
                            } else {
                                $where_clauses[] = "1 = 0"; // Force empty result jika ID tidak ketemu
                            }
                        }

                        // Filter by Search Keyword (Jika ada)
                        if (isset($_GET['q']) && !empty($_GET['q'])) {
                            $keyword = mysqli_real_escape_string($conn, $_GET['q']);
                            $where_clauses[] = "(nama LIKE '%$keyword%' OR member_id LIKE '%$keyword%')";
                        }

                        // Susun WHERE
                        $where_sql = "";
                        if (count($where_clauses) > 0) {
                            $where_sql = "WHERE " . implode(' AND ', $where_clauses);
                        }

                        // Order By Nama (Abjad A-Z)
                        $query = mysqli_query($conn, "SELECT * FROM members $where_sql ORDER BY nama ASC LIMIT $offset, $limit");
                        
                        if (!$query) {
                            echo "<tr><td colspan='7' class='text-center text-danger fw-bold'>Error SQL: " . mysqli_error($conn) . "</td></tr>";
                        } else {
                            $no = $offset + 1;

                            if (mysqli_num_rows($query) == 0) {
                                echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Data tidak ditemukan.</td></tr>";
                            }

                            while ($row = mysqli_fetch_assoc($query)) {
                                // 1. Badge Status
                                if ($row['status'] == 'Aktif') {
                                    $badge_status = '<span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Active</span>';
                                } else {
                                    $badge_status = '<span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill">Inactive</span>';
                                }

                                // 2. Tanggal Daftar (FIX NULL ERROR)
                                if (!empty($row['tgl_daftar'])) {
                                    $join_text = "Join: " . date('d/m/Y', strtotime($row['tgl_daftar']));
                                } else {
                                    $join_text = "Join: -";
                                }

                                // 3. Logika Warna Text Expired (FIX NULL ERROR)
                                $text_expired = "<span class='text-muted'>-</span>"; // Default
                                if (!empty($row['tgl_expired'])) {
                                    $expired_fmt = date('d M Y', strtotime($row['tgl_expired']));
                                    $is_expired_date = ($row['tgl_expired'] < $today);
                                    $has_class = ($row['sisa_sesi_kelas'] > 0);
                                    
                                    if ($is_expired_date && !$has_class) {
                                        $text_expired = "<span class='text-danger fw-bold'>$expired_fmt</span>";
                                    } elseif ($is_expired_date && $has_class) {
                                        $text_expired = "<span class='text-warning fw-bold'>$expired_fmt (Aktif Kls)</span>";
                                    } else {
                                        $text_expired = "<span class='text-dark'>$expired_fmt</span>";
                                    }
                                }

                                // 4. Logika Foto (Sesuaikan agar tidak mencari ke folder members jika default)
                                $nama_file = !empty($row['foto']) ? $row['foto'] : 'default.png';

                                if ($nama_file == 'default.png') {
                                    // Jika default, arahkan ke folder img saja
                                    $src_foto = "assets/img/" . $nama_file;
                                } else {
                                    // Jika ada foto member, arahkan ke folder members
                                    $src_foto = "assets/img/members/" . $nama_file;
                                }

                                // Tambahkan timestamp agar browser refresh cache
                                $src_foto .= "?v=" . time();
                                
                                // 5. Data Kontak & WA Link FIX dengan Template Pesan
                                $alamat = !empty($row['alamat']) ? $row['alamat'] : '-';
                                $no_hp  = !empty($row['no_hp']) ? $row['no_hp'] : '-';
                                
                                // Format Link WA
                                if ($no_hp != '-') {
                                    $hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
                                    
                                    if (!empty($hp_clean)) {
                                        if (substr($hp_clean, 0, 1) == '0') {
                                            $hp_clean = '62' . substr($hp_clean, 1);
                                        } elseif (substr($hp_clean, 0, 1) == '8') {
                                            $hp_clean = '62' . $hp_clean;
                                        }

                                        // --- TAMBAHAN TEKS OTOMATIS ---
                                        $pesan = "Hai GMFriends, saya admin...\n\nAdmin\nGM Fitness";
                                        $encoded_pesan = urlencode($pesan);
                                        
                                        $hp_display = "<a href='https://wa.me/$hp_clean?text=$encoded_pesan' target='_blank' class='text-decoration-none text-dark fw-bold'><i class='fab fa-whatsapp text-success me-1'></i>$no_hp</a>";
                                    } else {
                                        $hp_display = $no_hp;
                                    }
                                } else {
                                    $hp_display = '-';
                                }
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?= $src_foto ?>" 
                                        class="rounded-circle me-3 border shadow-sm" 
                                        width="45" height="45" 
                                        style="object-fit: cover;"
                                        onerror="this.onerror=null; this.src='assets/img/default.png';">
                                    
                                    <div>
                                        <div class="fw-bold text-dark"><?= $row['nama'] ?></div>
                                        <div class="small text-muted code"><?= $row['member_id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted small"><?= mb_strimwidth($alamat, 0, 30, "...") ?></span>
                            </td>
                            <td>
                                <?= $hp_display ?>
                            </td>
                            <td>
                                <?= $text_expired ?><br>
                                <small class="text-muted" style="font-size: 0.75rem;"><?= $join_text ?></small>
                            </td>
                            <td><?= $badge_status ?></td>
                            <td>
                                <?php if($_SESSION['role'] == 'Member'): ?>
                                    <div class="d-flex gap-1">
                                        <a href="index.php?page=profil_detail&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary shadow-sm fw-bold">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        <a href="index.php?page=profil_edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning shadow-sm fw-bold">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                            <li>
                                                <a class="dropdown-item py-2" href="index.php?page=profil_detail&id=<?= $row['id'] ?>">
                                                    <i class="fas fa-eye me-2 text-info"></i> Detail Profil
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item py-2" href="index.php?page=profil_edit&id=<?= $row['id'] ?>">
                                                    <i class="fas fa-edit me-2 text-warning"></i> Edit Data
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item py-2" href="index.php?page=pembelian&member=<?= $row['member_id'] ?>">
                                                    <i class="fas fa-shopping-cart me-2 text-success"></i> Perpanjang Paket
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item py-2" href="index.php?page=profil_body&id=<?= $row['id'] ?>">
                                                    <i class="fas fa-child me-2 text-primary"></i> Body Analytic
                                                </a>
                                            </li>
                                            <?php if($_SESSION['role'] == 'Super Admin'): ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item py-2 text-danger" href="#" onclick="hapusMember('<?= $row['id'] ?>', '<?= addslashes($row['nama']) ?>')">
                                                    <i class="fas fa-trash-alt me-2"></i> Hapus Member
                                                </a>
                                            </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                            } 
                        } 
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <?php 
                // Hitung Total Data untuk menentukan jumlah halaman
                $query_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM members $where_sql");
                $row_total = mysqli_fetch_assoc($query_total);
                $total_data = $row_total['total'];
                $total_halaman = ceil($total_data / $limit);
                
                // Ambil parameter pencarian agar tidak hilang saat pindah halaman
                $url_query = isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : '';
                ?>
                
                <div class="text-muted small">
                    Menampilkan <strong><?= ($total_data > 0) ? $offset + 1 : 0 ?></strong> 
                    sampai <strong><?= min($offset + $limit, $total_data) ?></strong> 
                    dari <strong><?= $total_data ?></strong> member
                </div>

                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page_num <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?page=profil_data&p=<?= $page_num - 1 ?><?= $url_query ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>

                        <?php for($i = 1; $i <= $total_halaman; $i++): ?>
                            <li class="page-item <?= ($page_num == $i) ? 'active' : '' ?>">
                                <a class="page-link" href="index.php?page=profil_data&p=<?= $i ?><?= $url_query ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page_num >= $total_halaman) ? 'disabled' : '' ?>">
                            <a class="page-link" href="index.php?page=profil_data&p=<?= $page_num + 1 ?><?= $url_query ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Fungsi ini harus di luar agar bisa dipanggil oleh atribut onclick di HTML
function hapusMember(id, nama) {
    Swal.fire({
        title: 'Hapus Member?',
        text: "Anda akan menghapus data " + nama + " secara permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'index.php?page=profil_data&hapus=' + id;
        }
    });
}

// Gunakan addEventListener 'load' untuk memastikan jQuery sudah siap (Sangat penting di Hosting)
window.addEventListener('load', function() {
    if (typeof jQuery !== 'undefined') {
        let timeout = null;

        // Menggunakan $(document).on agar event tetap nempel meski tabel di-update AJAX
        $(document).on('input', '#searchInput', function() {
            clearTimeout(timeout);
            let keyword = $(this).val();

            // Efek Loading
            $('.fa-search').addClass('fa-spinner fa-spin').removeClass('fa-search');

            timeout = setTimeout(function() {
                $.ajax({
                    url: 'ajax/search_member.php',
                    type: 'POST',
                    data: { keyword: keyword },
                    success: function(response) {
                        $('tbody').html(response);
                        // Kembalikan icon search
                        $('.fa-spinner').addClass('fa-search').removeClass('fa-spinner fa-spin');
                    },
                    error: function() {
                        $('.fa-spinner').addClass('fa-search').removeClass('fa-spinner fa-spin');
                        console.log("AJAX Error");
                    }
                });
            }, 500);
        });
    } else {
        console.error("jQuery tidak terdeteksi. Pastikan script jQuery dimuat di header atau footer.");
    }
});
</script>