<?php
session_start();
// Jika sudah login, lempar ke dashboard
if (isset($_SESSION['status']) && $_SESSION['status'] == "login") {
    header("location:index.php?page=dashboard");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Akun | GM Fitness App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { 
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), 
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=2070&auto=format&fit=crop'); 
            background-size: cover; background-position: center; 
            min-height: 100vh; display: flex; align-items: center; justify-content: center; 
            font-family: 'Segoe UI', sans-serif;
        }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.5); overflow: hidden; }
        .input-group-text { background: #f8f9fa; border-right: none; }
        .form-control { border-left: none; background: #f8f9fa; }
        .form-control:focus { box-shadow: none; background: #fff; border-color: #ced4da; }
        .input-group:focus-within .input-group-text { background: #fff; border-color: #86b7fe; }
        .input-group:focus-within .form-control { border-color: #86b7fe; }
    </style>
</head>
<body>

<div class="container animate__animated animate__fadeInDown">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card card-custom">
                <div class="card-body p-5">
                    
                    <div class="text-center mb-4">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                            <i class="fas fa-search fa-3x text-primary"></i>
                        </div>
                        <h4 class="fw-bold text-dark">Temukan Akun Anda</h4>
                        <p class="text-muted small">Masukkan <b>Username</b>, <b>Email</b>, <b>No. HP</b>, atau <b>ID Member/Karyawan</b> untuk mencari akun.</p>
                    </div>

                    <form id="formCariAkun">
                        <div class="mb-4">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text text-muted"><i class="fas fa-id-card"></i></span>
                                <input type="text" name="keyword" class="form-control" placeholder="Ketik data akun..." required autofocus>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-bold py-2 shadow-sm">
                                <i class="fas fa-search me-2"></i> Cari Akun Saya
                            </button>
                            <a href="login.php" class="btn btn-light text-muted btn-sm mt-2">
                                <i class="fas fa-arrow-left me-1"></i> Kembali ke Login
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('formCariAkun').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    Swal.fire({
        title: 'Mencari...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('proses_cari_akun.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'found') {
            // DATA DITEMUKAN: Konfirmasi User
            Swal.fire({
                icon: 'question',
                title: 'Akun Ditemukan!',
                html: `
                    <div class="text-start bg-light p-3 rounded border">
                        <p class="mb-1"><small class="text-muted">Username:</small> <br><strong>${data.username}</strong></p>
                        <p class="mb-1"><small class="text-muted">Nama:</small> <br><strong>${data.nama}</strong></p>
                        <p class="mb-0"><small class="text-muted">Role:</small> <br><span class="badge bg-info text-dark">${data.role}</span></p>
                    </div>
                    <p class="mt-3">Apakah benar ini akun Anda?</p>
                `,
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Lanjut Reset Password',
                cancelButtonText: 'Bukan, Cari Lagi'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect ke reset_password.php dengan membawa ID dan Type (Tabel)
                    // Menggunakan base64 agar URL sedikit lebih bersih (bukan enkripsi kuat, tapi cukup untuk routing)
                    const secureParams = btoa(`id=${data.id}&type=${data.type}`);
                    window.location.href = `reset_password.php?q=${secureParams}`;
                }
            });

        } else {
            // DATA TIDAK DITEMUKAN
            Swal.fire({
                icon: 'error',
                title: 'Tidak Ditemukan',
                text: data.message,
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire('Error', 'Terjadi kesalahan sistem.', 'error');
    });
});
</script>

</body>
</html>