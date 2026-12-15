<?php
// Proteksi Halaman
if (!isset($_SESSION['status'])) {
    echo "<script>window.location='login.php';</script>"; exit;
}

// =============================================================================
// 1. PROSES TAMBAH JADWAL (Single & Recurring)
// =============================================================================
if (isset($_POST['simpan_jadwal']) && $_SESSION['role'] != 'Member') {
    $judul       = mysqli_real_escape_string($conn, $_POST['judul']);
    $tanggal_awal= mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jam_mulai   = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);
    $instruktur  = mysqli_real_escape_string($conn, $_POST['instruktur_id']);
    $ket         = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $warna       = mysqli_real_escape_string($conn, $_POST['warna_label']);

    $is_recurring = isset($_POST['is_recurring']); 
    $inserted_count = 0;

    if ($is_recurring) {
        $interval_hari = (int) $_POST['repeat_interval']; 
        $durasi_hari   = (int) $_POST['repeat_duration']; 
        
        if ($interval_hari < 1) $interval_hari = 1; 
        if ($durasi_hari < 1) $durasi_hari = 1;
        if ($durasi_hari > 365) $durasi_hari = 365; 

        $current_date = new DateTime($tanggal_awal);
        $end_date     = clone $current_date;
        $end_date->modify("+$durasi_hari days");

        while ($current_date <= $end_date) {
            $tgl_sql = $current_date->format('Y-m-d');
            $q_ins = mysqli_query($conn, "INSERT INTO jadwal_kegiatan (judul, tanggal, jam_mulai, jam_selesai, instruktur_id, keterangan, warna_label) 
                                          VALUES ('$judul', '$tgl_sql', '$jam_mulai', '$jam_selesai', '$instruktur', '$ket', '$warna')");
            if($q_ins) $inserted_count++;
            $current_date->modify("+$interval_hari days");
        }
        $pesan_sukses = "Berhasil membuat $inserted_count jadwal berulang!";
    } else {
        $q_ins = mysqli_query($conn, "INSERT INTO jadwal_kegiatan (judul, tanggal, jam_mulai, jam_selesai, instruktur_id, keterangan, warna_label) 
                                      VALUES ('$judul', '$tanggal_awal', '$jam_mulai', '$jam_selesai', '$instruktur', '$ket', '$warna')");
        if($q_ins) $pesan_sukses = "Jadwal berhasil ditambahkan";
    }
    
    if (isset($pesan_sukses)) {
        echo "<script>
            Swal.fire({title: 'Berhasil', text: '$pesan_sukses', icon: 'success', timer: 1500, showConfirmButton: false})
            .then(() => { 
                if(typeof loadPage === 'function') { loadPage('jadwal'); } else { location.reload(); }
            });
        </script>";
    }
}

// =============================================================================
// 2. PROSES HAPUS JADWAL
// =============================================================================
if (isset($_POST['hapus_jadwal']) && $_SESSION['role'] != 'Member') {
    $id_hapus = mysqli_real_escape_string($conn, $_POST['id_jadwal']);
    mysqli_query($conn, "DELETE FROM jadwal_kegiatan WHERE id = '$id_hapus'");
    echo "<script>
        Swal.fire({title: 'Dihapus', text: 'Jadwal berhasil dihapus', icon: 'success', timer: 1000, showConfirmButton: false})
        .then(() => { 
             if(typeof loadPage === 'function') { loadPage('jadwal'); } else { location.reload(); }
        });
    </script>";
}

// =============================================================================
// 3. SIAPKAN DATA JSON
// =============================================================================
$events = [];
$query_jadwal = mysqli_query($conn, "SELECT j.*, u.nama_lengkap, u.jabatan 
                                     FROM jadwal_kegiatan j 
                                     LEFT JOIN users u ON j.instruktur_id = u.id");

while ($row = mysqli_fetch_assoc($query_jadwal)) {
    $events[] = [
        'id'          => $row['id'],
        'title'       => $row['judul'],
        'start'       => $row['tanggal'] . 'T' . $row['jam_mulai'], 
        'end'         => $row['tanggal'] . 'T' . $row['jam_selesai'],
        'backgroundColor' => $row['warna_label'], 
        'borderColor' => $row['warna_label'],
        'extendedProps' => [
            'instruktur' => $row['nama_lengkap'],
            'jabatan'    => $row['jabatan'],
            'jam_show'   => date('H:i', strtotime($row['jam_mulai'])) . ' - ' . date('H:i', strtotime($row['jam_selesai'])),
            'ket'        => $row['keterangan']
        ]
    ];
}
$json_events = json_encode($events);
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

<style>
    /* =========================================
       CUSTOM CALENDAR THEME
       ========================================= */

    #calendar-wrapper {
        background: #ffffff;
        padding: 20px;
        min-height: 600px;
        height: auto;
        font-family: 'Inter', sans-serif;
        border-radius: 20px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        overflow: hidden; 
        opacity: 0; 
        transition: opacity 0.5s ease;
    }
    
    #calendar-wrapper.loaded { opacity: 1; }

    /* Header Hari */
    .fc-col-header-cell {
        background-color: #0d6efd !important; 
        padding: 15px 0 !important;
        border: none !important;
    }
    .fc-col-header-cell-cushion {
        color: #ffffff !important; 
        text-transform: uppercase;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-decoration: none !important;
    }

    .fc-scrollgrid { border: none !important; }
    .fc-theme-standard td, .fc-theme-standard th { border-color: #f0f2f5 !important; }

    /* Angka Tanggal */
    .fc-daygrid-day-top {
        justify-content: center !important; 
        padding-top: 8px !important;
    }
    .fc-daygrid-day-number {
        width: 32px; height: 32px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 50%;
        background-color: #f0f7ff;
        color: #0d6efd;
        font-weight: 700;
        font-size: 0.9rem;
        text-decoration: none !important;
        transition: all 0.3s;
    }
    .fc-daygrid-day-number:hover { background-color: #cfe2ff; transform: scale(1.1); }

    /* Highlight Hari Ini */
    .fc-day-today { background: transparent !important; }
    .fc-day-today .fc-daygrid-day-number {
        background-color: #0d6efd !important; 
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(13, 110, 253, 0.4);
    }

    /* Event Pill */
    .fc-event {
        border-radius: 6px !important;
        padding: 3px 6px !important;
        font-size: 0.75rem !important;
        font-weight: 600;
        border: none !important;
        margin: 2px 5px !important;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    /* Header Toolbar */
    .fc-header-toolbar { margin-bottom: 2rem !important; padding-bottom: 10px; }
    .fc-toolbar-title { font-weight: 800 !important; color: #343a40; }
    
    .fc-button-primary {
        background-color: transparent !important;
        border: 1px solid #0d6efd !important;
        color: #0d6efd !important;
        border-radius: 50px !important; 
        font-weight: 600 !important;
        padding: 0.4rem 1.2rem !important;
        box-shadow: none !important;
        text-transform: capitalize;
    }
    .fc-button-primary:hover, .fc-button-active {
        background-color: #0d6efd !important;
        color: white !important;
        box-shadow: 0 4px 8px rgba(13, 110, 253, 0.3) !important;
    }

    /* Mobile Responsive */
    .fc-list-day-cushion { background-color: #0d6efd !important; }
    .fc-list-day-text, .fc-list-day-side-text { color: white !important; font-weight: bold; }
    
    @media (max-width: 768px) {
        .fc-header-toolbar { flex-direction: column; gap: 10px; }
        .fc-toolbar-chunk { display: flex; justify-content: center; width: 100%; }
        #calendar-wrapper { padding: 10px; min-height: 500px; }
        
        .fc-daygrid-day-number { width: 24px; height: 24px; font-size: 0.75rem; }
        .fc-col-header-cell-cushion { font-size: 0.65rem; }
        .fc-event { font-size: 0.65rem !important; padding: 1px 3px !important; }

        /* PERUBAHAN DI SINI: Ukuran Title Lebih Kecil di Mobile */
        .fc-toolbar-title { font-size: 1.1rem !important; margin: 0 !important; }
        
        /* Tombol lebih kecil di mobile */
        .fc-button { 
            padding: 0.25rem 0.7rem !important; 
            font-size: 0.75rem !important; 
        }
    }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Jadwal Kegiatan</h3>
            <p class="text-muted small mb-0">Agenda rutin GM Fitness.</p>
        </div>
        
        <?php if($_SESSION['role'] != 'Member'): ?>
        <button class="btn btn-primary fw-bold shadow rounded-pill btn-sm px-4" data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
            <i class="fas fa-plus me-2"></i>Jadwal Baru
        </button>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow rounded-4 overflow-hidden">
        <div class="card-body p-0"> 
            <div id='calendar-wrapper'></div>
        </div>
    </div>
</div>

<?php if($_SESSION['role'] != 'Member'): ?>
<div class="modal fade" id="modalTambahJadwal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Buat Jadwal Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold small">Judul Kegiatan</label>
                        <input type="text" name="judul" class="form-control" required placeholder="Contoh: Yoga Class">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="fw-bold small">Tanggal Awal</label><input type="date" name="tanggal" id="inputTanggal" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                        <div class="col-3"><label class="fw-bold small">Mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
                        <div class="col-3"><label class="fw-bold small">Selesai</label><input type="time" name="jam_selesai" class="form-control" required></div>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold small">Instruktur</label>
                        <select name="instruktur_id" class="form-select select2" required style="width: 100%;">
                            <option value="">-- Pilih --</option>
                            <?php 
                            $q_kar = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role != 'Member' ORDER BY nama_lengkap ASC");
                            while($k = mysqli_fetch_assoc($q_kar)){ echo "<option value='{$k['id']}'>{$k['nama_lengkap']}</option>"; }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold small mb-2">Kategori / Warna Label</label>
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="warna_label" id="wBiru" value="#0d6efd" checked>
                                <label class="form-check-label fw-bold text-primary" for="wBiru">Biru (Umum)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="warna_label" id="wHijau" value="#198754">
                                <label class="form-check-label fw-bold text-success" for="wHijau">Hijau (Member)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="warna_label" id="wMerah" value="#dc3545">
                                <label class="form-check-label fw-bold text-danger" for="wMerah">Merah (Penting)</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3"><label class="fw-bold small">Keterangan</label><textarea name="keterangan" class="form-control" rows="2"></textarea></div>
                    <div class="mb-3 bg-light p-3 rounded border">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_recurring" id="checkRecurring" onchange="toggleRecurring()">
                            <label class="form-check-label fw-bold small text-primary" for="checkRecurring">Ulangi Jadwal Otomatis?</label>
                        </div>
                        <div id="boxRecurring" class="mt-3" style="display: none;">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="small text-muted">Ulangi Setiap (Hari)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="repeat_interval" class="form-control" value="7" min="1">
                                        <span class="input-group-text">Hari</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="small text-muted">Sampai (Durasi)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="repeat_duration" class="form-control" value="30" min="1" max="365">
                                        <span class="input-group-text">Hari</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" name="simpan_jadwal" class="btn btn-primary w-100 fw-bold">Simpan Jadwal</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="modalDetailEvent" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 bg-primary text-white py-3">
                <h6 class="modal-title fw-bold">Detail Kegiatan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center pt-4">
                <h5 id="detJudul" class="fw-bold text-dark mb-1"></h5>
                <span id="detJam" class="badge bg-light text-dark border mb-3 px-3 py-2 rounded-pill"></span>
                <div class="text-start bg-light p-3 rounded-3 small border mb-3">
                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                        <span class="text-muted">Instruktur</span>
                        <span class="fw-bold text-dark" id="detInstruktur"></span>
                    </div>
                    <div>
                        <span class="text-muted d-block mb-1">Catatan:</span>
                        <span id="detKet" class="text-dark fst-italic"></span>
                    </div>
                </div>
                <?php if($_SESSION['role'] != 'Member'): ?>
                <form method="POST">
                    <input type="hidden" name="id_jadwal" id="detId">
                    <button type="submit" name="hapus_jadwal" class="btn btn-danger w-100 rounded-pill fw-bold" onclick="return confirm('Hapus?')">Hapus Jadwal</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    var calendarInstance = null;

    function renderCalendar() {
        var calendarEl = document.getElementById('calendar-wrapper');
        if (!calendarEl) return;

        if (typeof FullCalendar === 'undefined') return;

        if (calendarInstance) {
            calendarInstance.render();
            return;
        }

        var initialView = 'dayGridMonth'; 

        calendarInstance = new FullCalendar.Calendar(calendarEl, {
            initialView: initialView,
            themeSystem: 'bootstrap5',
            locale: 'id',
            buttonIcons: false, 
            
            headerToolbar: {
                left: 'prev,next today', 
                center: 'title',         
                right: 'dayGridMonth,listWeek' 
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                list:  'Agenda', 
                prev:  '❮', 
                next:  '❯'
            },
            
            height: 'auto',
            contentHeight: 'auto',
            aspectRatio: 1.2, 
            events: <?= $json_events ?>,
            
            dateClick: function(info) {
                <?php if($_SESSION['role'] != 'Member'): ?>
                document.getElementById('inputTanggal').value = info.dateStr;
                new bootstrap.Modal(document.getElementById('modalTambahJadwal')).show();
                <?php endif; ?>
            },

            eventClick: function(info) {
                document.getElementById('detJudul').innerText = info.event.title;
                document.getElementById('detJam').innerText = info.event.extendedProps.jam_show;
                document.getElementById('detInstruktur').innerText = info.event.extendedProps.instruktur;
                document.getElementById('detKet').innerText = info.event.extendedProps.ket || '-';
                var inpId = document.getElementById('detId');
                if(inpId) inpId.value = info.event.id;
                new bootstrap.Modal(document.getElementById('modalDetailEvent')).show();
            },

            windowResize: function(view) {
                calendarInstance.updateSize();
            }
        });

        calendarInstance.render();
        
        setTimeout(function() {
            calendarInstance.updateSize();
            calendarEl.classList.add('loaded');
        }, 300);
    }

    function toggleRecurring() {
        var checkBox = document.getElementById("checkRecurring");
        var box = document.getElementById("boxRecurring");
        if (checkBox.checked == true){ box.style.display = "block"; } 
        else { box.style.display = "none"; }
    }

    // Interval Check agar kalender tidak blank putih
    var checkCount = 0;
    var initInterval = setInterval(function() {
        checkCount++;
        if (typeof FullCalendar !== 'undefined') {
            renderCalendar();
            clearInterval(initInterval);
        }
        if (checkCount > 50) { 
            clearInterval(initInterval);
        }
    }, 100);

</script>