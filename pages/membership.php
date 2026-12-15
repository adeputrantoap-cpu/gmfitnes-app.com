<?php
// Ambil Tab Aktif, Default 'membership'
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'membership';
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

// --- LOGIKA FILTER BERDASARKAN ROLE ---
$role_login = $_SESSION['role'] ?? 'Staff';
$my_id = $_SESSION['member_id'] ?? '';

// Default Filter Kosong (Untuk Admin/Staff -> Tampilkan Semua)
$filter_user = ""; 

// Jika Member Login -> Hanya Tampilkan Data Diri Sendiri
if ($role_login == 'Member' && !empty($my_id)) {
    // Sesuaikan nama kolom ID di tabel (biasanya 'member_id')
    // Perhatikan alias tabel pada query di bawah (m.member_id atau t.member_id)
    $filter_user = " AND member_id = '$my_id'"; 
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-primary"><i class="fas fa-users-cog me-2"></i>Data & Riwayat Membership</h4>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm flex-nowrap" style="overflow-x: auto; white-space: nowrap;">
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'membership' ? 'active' : '' ?>" href="index.php?page=membership&tab=membership">
                <i class="fas fa-id-card me-2"></i>Regular Gym
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'pt' ? 'active' : '' ?>" href="index.php?page=membership&tab=pt">
                <i class="fas fa-dumbbell me-2"></i>Personal Trainer
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'kelas' ? 'active' : '' ?>" href="index.php?page=membership&tab=kelas">
                <i class="fas fa-users me-2"></i>Kelas Studio
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'riwayat' ? 'active bg-secondary' : 'text-secondary' ?>" href="index.php?page=membership&tab=riwayat" title="Riwayat Membership">
                <i class="fas fa-history"></i> 
                <span class="d-none d-sm-inline ms-2">Riwayat Membership</span>
            </a>
        </li>
    </ul>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="50" class="text-center">No</th>
                            
                            <?php if($tab == 'riwayat'): ?>
                                <th>Member</th> <th>No. HP</th>
                                <th>Riwayat Paket</th>
                                <th>Status Member</th>
                                <th>Aksi</th>
                            <?php else: ?>
                                <th>Member</th> <th>No. HP</th>
                                
                                <?php if($tab == 'membership'): ?>
                                    <th>Masa Aktif</th>
                                    <th>Sisa Hari</th>
                                <?php elseif($tab == 'pt'): ?>
                                    <th>Sisa Sesi PT</th>
                                    <th>Berlaku Sampai</th>
                                <?php elseif($tab == 'kelas'): ?>
                                    <th>Sisa Sesi Kelas</th>
                                    <th>Status</th>
                                <?php endif; ?>
                                
                                <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "";

                        // --- PENERAPAN FILTER USER DI QUERY ---
                        
                        if ($tab == 'membership') {
                            $sql = "SELECT * FROM members WHERE tgl_expired >= '$today' $filter_user ORDER BY tgl_expired ASC";
                        } 
                        elseif ($tab == 'pt') {
                            $sql = "SELECT * FROM members WHERE sisa_sesi_pt > 0 $filter_user ORDER BY nama ASC";
                        } 
                        elseif ($tab == 'kelas') {
                            $sql = "SELECT * FROM members WHERE sisa_sesi_kelas > 0 $filter_user ORDER BY nama ASC";
                        }
                        elseif ($tab == 'riwayat') {
                            // Untuk riwayat, filter harus pakai alias tabel 't' (transaksi) atau 'm' (members)
                            $filter_riwayat = ($role_login == 'Member') ? "WHERE t.member_id = '$my_id'" : "";
                            
                            $sql = "SELECT 
                                        m.id as id_member_asli, 
                                        m.member_id, 
                                        m.nama, 
                                        m.foto,
                                        m.no_hp, 
                                        m.tgl_expired,      
                                        m.sisa_sesi_pt,     
                                        m.sisa_sesi_kelas,  
                                        p.nama_paket, 
                                        p.kategori,
                                        t.tgl_selesai
                                    FROM transaksi t
                                    LEFT JOIN members m ON t.member_id = m.member_id
                                    LEFT JOIN master_paket p ON t.paket_id = p.id
                                    $filter_riwayat
                                    ORDER BY t.tgl_bayar DESC LIMIT 100";
                        }

                        $query = mysqli_query($conn, $sql);
                        $no = 1; 
                        
                        if($query && mysqli_num_rows($query) > 0):
                            while($row = mysqli_fetch_assoc($query)):
                                // --- LOGIKA FOTO ---
                                $foto_db = $row['foto'] ?? '';
                                $path_foto = 'assets/img/members/' . $foto_db;
                                if (!file_exists($path_foto)) {
                                     $path_foto = 'assets/img/users/' . $foto_db; 
                                }
                                if (!empty($foto_db) && file_exists($path_foto)) {
                                    $foto_src = $path_foto;
                                } else {
                                    $foto_src = 'assets/img/default.png';
                                }

                                // --- LOGIKA WHATSAPP ---
                                $hp = $row['no_hp'];
                                $hp_clean = preg_replace('/[^0-9]/', '', $hp);
                                if (substr($hp_clean, 0, 1) == '0') {
                                    $hp_wa = '62' . substr($hp_clean, 1);
                                } else {
                                    $hp_wa = $hp_clean;
                                }

                                // Pesan khusus pengingat membership
                                $pesan_teks = "Hai GMFriends, saya admin mau ngingetin nih jangan lupa cek Membership kamu, kalau sudah mau habis segera perpanjang ya. Bisa langsung ketemu admin di GM Fitness atau melakukan pembelian secara mandiri melalui web GM Fitness App. Cek juga promonya sebelum kehabisan. Jangan sampai nggak aktif ya.\n\nSehat Bersama Kami\n\n\nAdmin\nGM Fitness";
                                
                                $encoded_pesan = urlencode($pesan_teks);
                                $link_wa = "https://wa.me/" . $hp_wa . "?text=" . $encoded_pesan;

                                // --- LOGIKA LINK DETAIL (PERBAIKAN UTAMA) ---
                                // Pastikan kita mengambil ID (Integer) dari tabel members
                                // Jika di tab riwayat, pakai alias 'id_member_asli'
                                // Jika di tab lain, pakai 'id' langsung
                                $id_detail = isset($row['id_member_asli']) ? $row['id_member_asli'] : $row['id'];
                        ?>
                        <tr>
                            <td class="text-center fw-bold text-muted"><?= $no++ ?></td>

                            <?php if($tab == 'riwayat'): ?>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $foto_src ?>" 
                                             class="rounded-circle me-2 shadow-sm border" width="40" height="40" style="object-fit:cover;"
                                             onerror="this.onerror=null; this.src='assets/img/default.png';">
                                        <div>
                                            <div class="fw-bold text-dark"><?= $row['nama'] ?></div>
                                            <small class="text-primary fw-bold" style="font-size: 0.75rem;"><?= $row['member_id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $row['no_hp'] ?></td>
                                
                                <td>
                                    <?php 
                                        $kategori_paket = strtolower($row['kategori'] ?? '');
                                        echo "<div class='fw-bold small mb-1'>".($row['nama_paket'] ?? '-')."</div>";
                                        
                                        if(strpos($kategori_paket, 'membership') !== false) echo '<span class="badge bg-primary me-1">Gym</span>';
                                        if(strpos($kategori_paket, 'pt') !== false) echo '<span class="badge bg-info text-dark me-1">PT</span>';
                                        if(strpos($kategori_paket, 'kelas') !== false) echo '<span class="badge bg-warning text-dark me-1">Kelas</span>';
                                    ?>
                                </td>

                                <td>
                                    <?php 
                                        $paket_aktif = []; 
                                        if (!empty($row['tgl_expired']) && $row['tgl_expired'] >= $today) $paket_aktif[] = 'Gym';
                                        if (!empty($row['sisa_sesi_pt']) && $row['sisa_sesi_pt'] > 0) $paket_aktif[] = 'PT';
                                        if (!empty($row['sisa_sesi_kelas']) && $row['sisa_sesi_kelas'] > 0) $paket_aktif[] = 'Kelas';

                                        if (count($paket_aktif) > 0) {
                                            echo '<span class="badge bg-success mb-1">Aktif</span><br>';
                                            echo '<span class="badge bg-light text-dark border border-success" style="font-size: 0.65rem;">'.implode(' + ', $paket_aktif).'</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">Tidak Aktif</span>';
                                        }
                                    ?>
                                </td>

                                <td>
                                    <a href="<?= $link_wa ?>" target="_blank" class="btn btn-sm btn-success me-1" title="Chat WhatsApp">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                    <a href="index.php?page=profil_data&detail=<?= $id_detail ?>" class="btn btn-sm btn-outline-primary" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>

                            <?php else: ?>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $foto_src ?>" 
                                             class="rounded-circle me-2 shadow-sm border" width="40" height="40" style="object-fit:cover;"
                                             onerror="this.onerror=null; this.src='assets/img/default.png';">
                                        <div>
                                            <div class="fw-bold text-dark"><?= $row['nama'] ?></div>
                                            <small class="text-primary fw-bold" style="font-size: 0.75rem;"><?= $row['member_id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $row['no_hp'] ?></td>

                                <?php if($tab == 'membership'): 
                                    $diff = date_diff(date_create($today), date_create($row['tgl_expired']));
                                    $days = $diff->format("%r%a");
                                ?>
                                    <td><?= date('d M Y', strtotime($row['tgl_expired'])) ?></td>
                                    <td>
                                        <?php if($days <= 7): ?>
                                            <span class="badge bg-warning text-dark"><?= $days ?> Hari Lagi</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?= $days ?> Hari</span>
                                        <?php endif; ?>
                                    </td>

                                <?php elseif($tab == 'pt'): ?>
                                    <td><span class="badge bg-info text-dark fs-6"><?= $row['sisa_sesi_pt'] ?> Sesi</span></td>
                                    <td><?= date('d M Y', strtotime($row['tgl_expired'])) ?></td>

                                <?php elseif($tab == 'kelas'): ?>
                                    <td><span class="badge bg-primary fs-6"><?= $row['sisa_sesi_kelas'] ?> Sesi</span></td>
                                    <td><span class="badge bg-success">Aktif</span></td>

                                <?php endif; ?>

                                <td>
                                    <a href="<?= $link_wa ?>" target="_blank" class="btn btn-sm btn-success me-1" title="Chat WhatsApp">
                                        <i class="fab fa-whatsapp"></i>
                                    </a>
                                    <a href="index.php?page=profil_data&detail=<?= $id_detail ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i><br>
                                    Belum ada data untuk kategori ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>