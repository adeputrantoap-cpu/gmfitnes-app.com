<?php
date_default_timezone_set('Asia/Jakarta');
// File ini sekarang fokus hanya pada fitur Scan Kartu Member
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <h3 class="mb-1 mb-md-0 fw-bold text-primary">
            <i class="fas fa-qrcode me-2"></i>Check In Member
        </h3>
        <span class="badge bg-dark px-3 py-2 fw-normal mt-2 mt-md-0 align-self-start align-self-md-center" style="font-size: 0.85rem;">
            <i class="far fa-calendar-alt me-2"></i><?= date('l, d F Y'); ?>
        </span>
    </div>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="checkinTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" id="tap-tab" data-bs-toggle="tab" data-bs-target="#tab-tap" type="button">
                <i class="fas fa-id-card me-2"></i>Scan Kartu Member
            </button>
        </li>
    </ul>

    <div class="tab-content border-0 p-4 bg-white shadow-sm rounded-3">
        
        <div class="tab-pane fade show active" id="tab-tap">
            <div class="text-center py-5">
                <div class="mb-4">
                    <div class="display-1 text-primary mb-3">
                        <i class="fas fa-address-card"></i>
                    </div>
                </div>
                <h3 class="fw-bold">MODE SCAN MANDIRI</h3>
                <p class="text-muted mx-auto" style="max-width: 500px;">
                    Silakan klik tombol di bawah untuk membuka halaman scan kartu. 
                    Halaman tersebut dirancang untuk diletakkan di meja resepsionis agar member bisa melakukan tap kartu secara mandiri.
                </p>
                
                <div class="mt-4">
                    <a href="self_scan.php" target="_blank" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow">
                        <i class="fas fa-external-link-alt me-2"></i> Buka Halaman Scan Kartu
                    </a>
                </div>
                
                <div class="mt-5 row justify-content-center">
                    <div class="col-md-6">
                        <div class="alert alert-info border-0 shadow-sm text-start">
                            <h6 class="fw-bold"><i class="fas fa-info-circle me-2"></i>Informasi:</h6>
                            <ul class="small mb-0">
                                <li>Gunakan perangkat RFID Reader yang terhubung ke PC/Laptop.</li>
                                <li>Pastikan kursor fokus pada input field di halaman scan nantinya.</li>
                                <li>Halaman scan bisa dibuka di monitor kedua (Dual Monitor) agar admin tetap bisa bekerja di halaman ini.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    .nav-pills .nav-link.active {
        background-color: var(--bs-primary);
        box-shadow: 0 4px 10px rgba(13, 110, 253, 0.2);
    }
    .rounded-3 {
        border-radius: 1rem !important;
    }
</style>