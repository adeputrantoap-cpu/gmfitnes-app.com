<?php
// Pastikan koneksi
if (!isset($conn)) include "config/koneksi.php";

// Ambil Token & Tipe dari URL
$token = isset($_GET['token']) ? mysqli_real_escape_string($conn, $_GET['token']) : '';
$type  = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';

// Validasi Awal
$isValid = false;
$email_user = '';
$table = '';

if (!empty($token) && !empty($type)) {
    $now = date('Y-m-d H:i:s');
    
    // Tentukan Tabel
    if ($type == 'users') {
        $table = 'users';
    } elseif ($type == 'members') {
        $table = 'members';
    }

    if ($table) {
        // Cari token yang cocok dan belum expired di tabel user terkait
        // Kolom: reset_token, reset_exp
        $q = mysqli_query($conn, "SELECT email FROM $table WHERE reset_token = '$token' AND reset_exp > '$now' LIMIT 1");
        
        if ($q && mysqli_num_rows($q) > 0) {
            $d = mysqli_fetch_assoc($q);
            $email_user = $d['email'];
            $isValid = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru | GM Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { background-color: #e9ecef; font-family: 'Segoe UI', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }</style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body p-5">
                    
                    <?php if ($isValid): ?>
                        <div class="text-center mb-4">
                            <div class="bg-success bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                                <i class="fas fa-key fa-3x text-success"></i>
                            </div>
                            <h4 class="fw-bold text-dark">Buat Password Baru</h4>
                            <p class="text-muted small">Untuk Akun: <strong><?= htmlspecialchars($email_user) ?></strong></p>
                        </div>

                        <form id="formNewPassword">
                            <input type="hidden" name="action" value="save_password">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>"> <div class="mb-3">
                                <label class="form-label small fw-bold">Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="pass_baru" id="pass_baru" class="form-control" placeholder="Minimal 6 karakter" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_baru')"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-bold">Ulangi Password Baru</label>
                                <div class="input-group has-validation">
                                    <input type="password" name="pass_baru_confirm" id="pass_baru_confirm" class="form-control" placeholder="Ketik ulang password" required>
                                    <div class="invalid-feedback">Password tidak sama!</div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" id="btnSimpan" class="btn btn-success fw-bold py-2 shadow-sm" disabled>
                                    <i class="fas fa-save me-2"></i> Simpan Password Baru
                                </button>
                            </div>
                        </form>

                    <?php else: ?>
                        <div class="text-center">
                            <div class="bg-secondary bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                                <i class="fas fa-link-slash fa-3x text-secondary"></i>
                            </div>
                            <h4 class="fw-bold text-danger">Link Tidak Valid</h4>
                            <p class="text-muted">Link reset password ini mungkin rusak, salah tabel, atau sudah kadaluarsa.</p>
                            <a href="lupa_password.php" class="btn btn-outline-dark mt-3">Request Ulang</a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isValid): ?>
<script>
function togglePass(id) {
    const field = document.getElementById(id);
    const icon = field.nextElementSibling.querySelector('i');
    if (field.type === "password") {
        field.type = "text";
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = "password";
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

const passBaru = document.getElementById('pass_baru');
const passConfirm = document.getElementById('pass_baru_confirm');
const btnSimpan = document.getElementById('btnSimpan');

function validatePassword() {
    const val1 = passBaru.value;
    const val2 = passConfirm.value;

    if (val1 === '' || val2 === '') {
        passConfirm.classList.remove('is-invalid', 'is-valid');
        btnSimpan.disabled = true;
        return;
    }

    if (val1 !== val2) {
        passConfirm.classList.add('is-invalid');
        passConfirm.classList.remove('is-valid');
        btnSimpan.disabled = true;
    } else {
        passConfirm.classList.remove('is-invalid');
        passConfirm.classList.add('is-valid');
        btnSimpan.disabled = false;
    }
}

passBaru.addEventListener('input', validatePassword);
passConfirm.addEventListener('input', validatePassword);

document.getElementById('formNewPassword').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    Swal.fire({ title: 'Menyimpan...', didOpen: () => Swal.showLoading() });

    fetch('proses_reset.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Password berhasil diubah. Silakan login kembali.',
                confirmButtonText: 'Ke Halaman Login'
            }).then(() => {
                window.location.href = 'login.php';
            });
        } else {
            Swal.fire('Gagal', data.message, 'error');
        }
    })
    .catch(err => Swal.fire('Error', 'Terjadi kesalahan server', 'error'));
});
</script>
<?php endif; ?>

</body>
</html>