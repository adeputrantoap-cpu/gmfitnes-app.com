<?php
session_start();
include "../config/koneksi.php";

// Set Timezone agar sinkron dengan profil_data.php
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

$keyword = isset($_POST['keyword']) ? mysqli_real_escape_string($conn, $_POST['keyword']) : '';
$role_login = $_SESSION['role'] ?? '';

// --- LOGIKA FILTER QUERY (Sesuai profil_data.php) ---
$where_clauses = [];

if ($role_login == 'Member') {
    $target_id = $_SESSION['member_id'] ?? $_SESSION['karyawan_id'] ?? '';
    if (!empty($target_id)) {
        $where_clauses[] = "member_id = '$target_id'";
    } else {
        $where_clauses[] = "1 = 0"; 
    }
}

if (!empty($keyword)) {
    $where_clauses[] = "(nama LIKE '%$keyword%' OR member_id LIKE '%$keyword%')";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(' AND ', $where_clauses) : "";

// Query (Limit 50 untuk pencarian agar cepat)
$query = mysqli_query($conn, "SELECT * FROM members $where_sql ORDER BY nama ASC LIMIT 10");

if (!$query || mysqli_num_rows($query) == 0) {
    echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Data tidak ditemukan.</td></tr>";
} else {
    $no = 1;
    while ($row = mysqli_fetch_assoc($query)) {
        // 1. Badge Status
        $badge_status = ($row['status'] == 'Aktif') 
            ? '<span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Active</span>' 
            : '<span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill">Inactive</span>';

        // 2. Tanggal Daftar
        $join_text = !empty($row['tgl_daftar']) ? "Join: " . date('d/m/Y', strtotime($row['tgl_daftar'])) : "Join: -";

        // 3. Logika Warna Text Expired (Sesuai profil_data.php)
        $text_expired = "<span class='text-muted'>-</span>";
        if (!empty($row['tgl_expired'])) {
            $expired_fmt = date('d M Y', strtotime($row['tgl_expired']));
            $is_expired_date = ($row['tgl_expired'] < $today);
            $has_class = (isset($row['sisa_sesi_kelas']) && $row['sisa_sesi_kelas'] > 0);
            
            if ($is_expired_date && !$has_class) {
                $text_expired = "<span class='text-danger fw-bold'>$expired_fmt</span>";
            } elseif ($is_expired_date && $has_class) {
                $text_expired = "<span class='text-warning fw-bold'>$expired_fmt (Aktif Kls)</span>";
            } else {
                $text_expired = "<span class='text-dark'>$expired_fmt</span>";
            }
        }

        // 4. Logika Foto (Perbaikan Path agar tidak 404)
        $nama_file = !empty($row['foto']) ? $row['foto'] : 'default.png';

        // Jika filenya default.png, ambil langsung dari folder img
        // Jika ada fotonya, ambil dari folder members
        if ($nama_file == 'default.png') {
            $src_foto = "assets/img/" . $nama_file;
        } else {
            $src_foto = "assets/img/members/" . $nama_file;
        }

        // Tambahkan timestamp agar tidak terkena cache browser
        $src_foto .= "?v=" . time();

        // 5. Data Kontak & WA Link
        $alamat = !empty($row['alamat']) ? $row['alamat'] : '-';
        $no_hp  = !empty($row['no_hp']) ? $row['no_hp'] : '-';
        $hp_display = $no_hp;

        if ($no_hp != '-') {
            $hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
            if (!empty($hp_clean)) {
                if (substr($hp_clean, 0, 1) == '0') {
                    $hp_clean = '62' . substr($hp_clean, 1);
                } elseif (substr($hp_clean, 0, 1) == '8') {
                    $hp_clean = '62' . $hp_clean;
                }
                $pesan = "Hai GMFriends, saya admin...\n\nAdmin\nGM Fitness";
                $encoded_pesan = urlencode($pesan);
                $hp_display = "<a href='https://wa.me/$hp_clean?text=$encoded_pesan' target='_blank' class='text-decoration-none text-dark fw-bold'><i class='fab fa-whatsapp text-success me-1'></i>$no_hp</a>";
            }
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
            <td><span class="text-muted small"><?= mb_strimwidth($alamat, 0, 30, "...") ?></span></td>
            <td><?= $hp_display ?></td>
            <td>
                <?= $text_expired ?><br>
                <small class="text-muted" style="font-size: 0.75rem;"><?= $join_text ?></small>
            </td>
            <td><?= $badge_status ?></td>
            <td>
                <?php if($role_login == 'Member'): ?>
                    <div class="d-flex gap-1">
                        <a href="index.php?page=profil_detail&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary shadow-sm fw-bold"><i class="fas fa-eye"></i> Detail</a>
                        <a href="index.php?page=profil_edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning shadow-sm fw-bold"><i class="fas fa-edit"></i> Edit</a>
                    </div>
                <?php else: ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                            <li><a class="dropdown-item py-2" href="index.php?page=profil_detail&id=<?= $row['id'] ?>"><i class="fas fa-eye me-2 text-info"></i> Detail Profil</a></li>
                            <li><a class="dropdown-item py-2" href="index.php?page=profil_edit&id=<?= $row['id'] ?>"><i class="fas fa-edit me-2 text-warning"></i> Edit Data</a></li>
                            <li><a class="dropdown-item py-2" href="index.php?page=pembelian&member=<?= $row['member_id'] ?>"><i class="fas fa-shopping-cart me-2 text-success"></i> Perpanjang Paket</a></li>
                            <li><a class="dropdown-item py-2" href="index.php?page=profil_body&id=<?= $row['id'] ?>"><i class="fas fa-child me-2 text-primary"></i> Body Analytic</a></li>
                            <?php if($role_login == 'Super Admin'): ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="#" onclick="hapusMember('<?= $row['id'] ?>', '<?= addslashes($row['nama']) ?>')"><i class="fas fa-trash-alt me-2"></i> Hapus Member</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }
}