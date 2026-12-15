<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

// Ambil Data
$q = mysqli_query($conn, "SELECT info_dashboard FROM setting_apps WHERE id = 1");
$d = mysqli_fetch_assoc($q);
$konten = $d['info_dashboard'] ?? '';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">

<style>
    .note-editor .note-toolbar { background-color: #f8f9fa !important; border-bottom: 1px solid #dee2e6 !important; }
    .note-btn { background: white !important; border: 1px solid #ced4da !important; color: #495057 !important; padding: 5px 10px !important; }
    .note-modal { z-index: 1055 !important; } /* Fix modal tertutup */
    .note-dropdown-menu { z-index: 9999 !important; }
</style>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-0"><i class="fas fa-bullhorn me-2 text-primary"></i>Info Dashboard</h3>
            <p class="text-muted small">Atur pengumuman yang muncul di dashboard.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-edit me-2"></i>Editor Konten</h6>
        </div>
        <div class="card-body">
            <form id="formInfo">
                <div class="mb-3">
                    <textarea id="summernote" name="info_dashboard"><?= $konten ?></textarea>
                </div>
                
                <div class="d-flex justify-content-end mt-3 gap-2">
                    <button type="button" id="btnReset" class="btn btn-outline-danger px-4 fw-bold shadow-sm me-2">
                        <i class="fas fa-trash-alt me-2"></i> Kosongkan
                    </button>

                    <button type="submit" id="btnSimpan" class="btn btn-primary px-5 fw-bold shadow-sm">
                        <i class="fas fa-save me-2"></i> SIMPAN PERUBAHAN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    // --- FUNGSI LOAD SCRIPT DINAMIS ---
    function loadScript(src, callback) {
        var s = document.createElement('script');
        s.src = src;
        s.onload = callback;
        document.head.appendChild(s);
    }

    // --- FUNGSI UTAMA (INIT SUMMERNOTE) ---
    function initEditor() {
        // Hapus instance lama jika ada (untuk mencegah duplikasi saat reload ajax)
        if ($('#summernote').next('.note-editor').length > 0) {
            $('#summernote').summernote('destroy');
        }

        $('#summernote').summernote({
            placeholder: 'Tulis info di sini...',
            tabsize: 2,
            height: 400,
            dialogsInBody: true,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture', 'hr']],
                ['view', ['fullscreen', 'codeview']]
            ]
        });

        // Event Listener Tombol (Menggunakan .off() agar tidak double event)
        $('#btnReset').off('click').on('click', function() {
            Swal.fire({
                title: 'Kosongkan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya'
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#summernote').summernote('code', '');
                }
            });
        });

        $('#formInfo').off('submit').on('submit', function(e) {
            e.preventDefault();
            var btn = $('#btnSimpan');
            var txt = btn.html();
            
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
            
            var content = $('#summernote').summernote('code');
            var fd = new FormData();
            fd.append('info_dashboard', content);

            $.ajax({
                url: 'proses_setting_info.php',
                type: 'POST',
                data: fd,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html(txt);
                    if(res.status == 'success') {
                        Swal.fire({icon:'success', title:'Tersimpan', timer:1500, showConfirmButton:false});
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                },
                error: function() {
                    btn.prop('disabled', false).html(txt);
                    Swal.fire('Error', 'Gagal koneksi.', 'error');
                }
            });
        });
    }

    // --- LOGIKA PENGECEKAN LIBRARY ---
    // 1. Cek apakah jQuery ada DAN Full Version (bukan Slim)
    // jQuery Slim tidak punya .ajax, jadi kita cek ketersediaan $.ajax
    var needJQuery = (typeof jQuery === 'undefined') || (typeof jQuery.ajax === 'undefined');

    if (needJQuery) {
        // Jika jQuery tidak ada atau Slim -> Load jQuery Full dulu
        console.warn("jQuery tidak ada atau Slim Version. Loading Full Version...");
        loadScript("https://code.jquery.com/jquery-3.6.0.min.js", function() {
            // Setelah jQuery Full siap -> Load Summernote
            loadScript("https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js", function() {
                initEditor();
            });
        });
    } else {
        // Jika jQuery sudah Full -> Langsung Load Summernote
        if (typeof $.fn.summernote === 'undefined') {
            loadScript("https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js", function() {
                initEditor();
            });
        } else {
            // Jika Summernote juga sudah ada -> Langsung Init
            initEditor();
        }
    }

})();
</script>