<?php
// Pastikan variabel koneksi tersedia
if (!isset($conn)) { include "../config/koneksi.php"; }

// =============================================================================
// 1. LOGIKA AUTO-SELECT REFERRAL & PREPARE DATA
// =============================================================================
$role_login = $_SESSION['role'] ?? 'Member';
$my_username = $_SESSION['username'] ?? '';
$default_referral_id = ""; 

if ($role_login !== 'Member') {
    $q_my_profile = mysqli_query($conn, "SELECT id FROM users WHERE username = '$my_username'");
    if ($q_my_profile && mysqli_num_rows($q_my_profile) > 0) {
        $d_my_profile = mysqli_fetch_assoc($q_my_profile);
        $default_referral_id = $d_my_profile['id'];
    }
}

// Ambil Data Trainer
$trainer_map = [];
$q_tr = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role IN ('Trainer', 'Personal Trainer')");
while($tr = mysqli_fetch_assoc($q_tr)) {
    $trainer_map[$tr['id']] = $tr['nama_lengkap'];
}
// Ambil Data Group untuk Pengelompokan Paket
$groups_data = [];
$q_grp = mysqli_query($conn, "SELECT * FROM master_paket_group ORDER BY urutan ASC");
while($g = mysqli_fetch_assoc($q_grp)) {
    $groups_data[] = $g;
}

// [FIX ERROR 404 & AMBIL DATA BANK] Cek Ketersediaan File QRIS & Info Rekening
$q_setting = mysqli_query($conn, "SELECT foto_qris, nama_bank, no_rekening, an_rekening FROM setting_apps WHERE id = 1");
$d_setting = mysqli_fetch_assoc($q_setting);

// Info Rekening
$nama_bank = $d_setting['nama_bank'] ?? 'Bank BCA'; // Default jika kosong
$no_rekening = $d_setting['no_rekening'] ?? '1234567890';
$an_rekening = $d_setting['an_rekening'] ?? 'GM Fitness Official';

// Info QRIS
$qris_filename = $d_setting['foto_qris'] ?? '';
$qris_path_local = 'assets/img/' . $qris_filename;

// Boolean: Apakah QRIS siap ditampilkan?
$qris_ready = (!empty($qris_filename) && file_exists($qris_path_local)); 
if ($qris_ready) {
    $qris_src_final = $qris_path_local . "?v=" . time();
} else {
    $qris_ready = false;
}
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
    .paket-card { 
        cursor: pointer; border: 1px solid #f1f3f5; border-radius: 8px; background: #fff; 
        transition: 0.3s ease; overflow: hidden; height: 100%; display: flex; 
        flex-direction: column; text-align: left; position: relative; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .paket-card:hover { border-color: #0d6efd; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(13, 110, 253, 0.1); }
    /* Checkbox checked style */
    .btn-check:checked + .paket-card { 
        border-color: #198754; 
        background-color: #f0fff4; 
        box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.15); 
    }
    /* Tambahan indikator centang saat dipilih */
    .btn-check:checked + .paket-card::after {
        content: "\f00c";
        font-family: "Font Awesome 5 Free";
        font-weight: 900;
        position: absolute;
        top: 10px;
        right: 10px;
        background: #198754;
        color: white;
        width: 25px;
        height: 25px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        z-index: 10;
    }
    
    .paket-img-wrapper { width: 100%; height: 120px; background: #f8f9fa; border-bottom: 1px solid #eee; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; padding: 10px; }
    .paket-img-display { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; }
    .icon-placeholder { font-size: 2.5rem; color: #ced4da; opacity: 0.8; }
    .paket-body { padding: 12px; flex-grow: 1; display: flex; flex-direction: column; }
    .paket-title { font-size: 0.9rem; font-weight: bold; margin-bottom: 5px; line-height: 1.3; color: #212529; }
    .paket-price { font-size: 1rem; color: #0d6efd; font-weight: bold; margin-bottom: 8px; }
    .badge-mini { font-size: 0.65rem !important; padding: 4px 6px !important; font-weight: normal; }
    .trainer-area { background: #f8f9fa; border-top: 1px dashed #dee2e6; padding: 8px 12px; font-size: 0.75rem; }
    .bg-active { background-color: #198754 !important; color: #fff !important; font-weight: bold; border-color: #198754 !important; }
    .bg-active-icon { background-color: #146c43 !important; color: #fff !important; border-color: #146c43 !important; }
    .payment-option { border: 2px solid #dee2e6; border-radius: 10px; padding: 15px; cursor: pointer; transition: 0.2s; text-align: center; height: 100%; position: relative; }
    .payment-option:hover { border-color: #0d6efd; background-color: #f8f9fa; }
    .btn-check:checked + .payment-option { border-color: #0d6efd; background-color: #e7f1ff; color: #0d6efd; font-weight: bold; }
    .payment-icon { font-size: 2rem; margin-bottom: 10px; display: block; }
    
    #struk-content { font-family: 'Courier New', Courier, monospace; font-size: 10px; color: #000; line-height: 1.2; background: #fff; }
    .struk-wrapper { width: 100%; margin: 0 auto; padding: 2px 0; text-align: left; }
    .struk-header { text-align: center; margin-bottom: 8px; }
    .struk-logo { width: 40px; height: auto; filter: grayscale(100%); margin-bottom: 5px; }
    .struk-bold { font-weight: bold; }
    .struk-line { border-bottom: 1px dashed #000; margin: 5px 0; }
    .struk-row { display: flex; justify-content: space-between; }
    .struk-col-left { width: 60%; }
    .struk-col-right { width: 40%; text-align: right; }
    .struk-footer { text-align: center; margin-top: 10px; margin-bottom: 10px; font-size: 9px; }

    .item-qty-control { display: flex; align-items: center; gap: 5px; margin-top: 8px; }
    .item-qty-input { width: 45px; text-align: center; border: 1px solid #ddd; border-radius: 4px; font-weight: bold; }
    .btn-qty { width: 28px; height: 28px; padding: 0; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; }
    .item-card { border: 1px solid #eee; border-radius: 10px; transition: 0.2s; background: #fff; height: 100%; position: relative; }
    .item-card.selected { border-color: #198754; background-color: #f0fff4; }
    .item-img-sm { width: 100%; height: 80px; object-fit: contain; background: #f8f9fa; border-radius: 8px 8px 0 0; }
</style>

<script>
    window.hitungOtomatis = function() {
        const selectedCheckboxes = document.querySelectorAll('input[name="paket_id[]"]:checked');
        
        let totalHargaPaket = 0;
        let maxDurasi = 0;
        let totalSesiPT = 0;
        let totalSesiKelas = 0;
        
        let isGym = false;
        let isPt = false;
        let isKelas = false;

        let htmlRincian = "";

        selectedCheckboxes.forEach(cb => {
            let harga = parseInt(cb.getAttribute('data-harga')) || 0;
            let nama = cb.getAttribute('data-nama') || 'Paket'; 

            totalHargaPaket += harga;
            totalSesiPT += parseInt(cb.getAttribute('data-pt')) || 0;
            totalSesiKelas += parseInt(cb.getAttribute('data-kelas')) || 0;
            
            let kat = cb.getAttribute('data-kat') || '';
            if (kat.includes('membership')) isGym = true;
            if (kat.includes('pt')) isPt = true;
            if (kat.includes('kelas')) isKelas = true;
            
            let dur = parseInt(cb.getAttribute('data-durasi')) || 0;
            if(dur > maxDurasi) maxDurasi = dur;

            htmlRincian += `<div class="d-flex justify-content-between align-items-center mb-1 border-bottom border-light pb-1">
                                <span class="text-dark small" style="line-height:1.2;">${nama}</span>
                                <span class="fw-bold text-primary small">Rp ${harga.toLocaleString('id-ID')}</span>
                            </div>`;
        });

        const divRincian = document.getElementById('list_rincian_paket');
        if (selectedCheckboxes.length > 0) {
            divRincian.innerHTML = htmlRincian + `<div class="d-flex justify-content-between mt-2 pt-1 border-top"><span class="small fw-bold">Subtotal</span><span class="small fw-bold">Rp ${totalHargaPaket.toLocaleString('id-ID')}</span></div>`;
        } else {
            divRincian.innerHTML = `<i class="text-muted small">- Belum ada paket dipilih -</i>`;
        }


        const admin = parseInt(document.getElementById('input_admin').value) || 0;
        const tambahan = parseInt(document.getElementById('input_tambahan').value) || 0; 
        
        const diskonValue = parseInt(document.getElementById('input_diskon').value) || 0;
        const diskonTipe = document.getElementById('tipe_diskon').value;
        
        let diskonRupiah = 0;
        if (diskonTipe === 'persen') {
            diskonRupiah = (totalHargaPaket * diskonValue) / 100;
        } else {
            diskonRupiah = diskonValue;
        }

        document.getElementById('hidden_diskon_final').value = diskonRupiah;

        const totalAkhir = (totalHargaPaket + admin + tambahan) - diskonRupiah;

        document.getElementById('total_bayar_display').innerText = 'Rp ' + (totalAkhir < 0 ? 0 : totalAkhir).toLocaleString('id-ID');
        
        const tglM = document.getElementById('input_tgl_mulai').value;
        if(tglM && maxDurasi > 0) {
            let d = new Date(tglM);
            d.setDate(d.getDate() + maxDurasi);
            document.getElementById('input_tgl_selesai').value = d.toISOString().split('T')[0];
        } else {
            document.getElementById('input_tgl_selesai').value = "";
        }
        
        const bMem = document.getElementById('val_mem'), bPt = document.getElementById('val_pt'), bKls = document.getElementById('val_kelas');
        const iMem = document.getElementById('ico_mem'), iPt = document.getElementById('ico_pt'), iKls = document.getElementById('ico_kelas');
        
        bMem.value = "Gym: " + maxDurasi + " Hari"; 
        bPt.value = "PT: " + totalSesiPT + " Sesi"; 
        bKls.value = "Kelas: " + totalSesiKelas + " Sesi";

        [bMem, bPt, bKls, iMem, iPt, iKls].forEach(el => el.classList.remove('bg-active', 'bg-active-icon'));
        
        if(isGym) { bMem.classList.add('bg-active'); iMem.classList.add('bg-active-icon'); }
        if(isPt) { bPt.classList.add('bg-active'); iPt.classList.add('bg-active-icon'); }
        if(isKelas) { bKls.classList.add('bg-active'); iKls.classList.add('bg-active-icon'); }
    };

    window.tampilkanModalBayar = function() {
        const member = document.querySelector('select[name="member_id"]').value;
        const paketTerpilih = document.querySelectorAll('input[name="paket_id[]"]:checked');
        
        if(!member || paketTerpilih.length === 0) { 
            Swal.fire('Data Belum Lengkap', 'Pilih Member dan minimal satu Paket terlebih dahulu.', 'warning'); 
            return; 
        }

        const textTotal = document.getElementById('total_bayar_display').innerText;
        const angkaTotal = parseInt(textTotal.replace(/[^0-9]/g, ''));
        const userRole = "<?= $role_login ?>";

        if (userRole === 'Member') {
            document.getElementById('label_total_member').innerText = textTotal;
            document.getElementById('metode_cash').checked = false; 
            gantiMetode(''); 
            var modalMember = new bootstrap.Modal(document.getElementById('modalMetodePembayaran'));
            modalMember.show();
        } else {
            document.getElementById('modal_total_label').innerText = textTotal;
            document.getElementById('hidden_total_bayar').value = angkaTotal;
            document.getElementById('input_uang_bayar').value = "";
            document.getElementById('text_kembalian').innerText = 'Rp 0';
            document.getElementById('btn_final_save').disabled = true;

            document.getElementById('kasir_cash').checked = true; 
            document.getElementById('input_metode_pembayaran').value = 'Cash';
            
            var modalAdmin = new bootstrap.Modal(document.getElementById('modalPembayaran'));
            modalAdmin.show();
        }
    };

    window.hitungKembalian = function() {
        const total = parseInt(document.getElementById('hidden_total_bayar').value) || 0;
        const bayar = parseInt(document.getElementById('input_uang_bayar').value) || 0;
        const kembalian = bayar - total;
        const label = document.getElementById('text_kembalian');
        const btn = document.getElementById('btn_final_save');
        
        if(kembalian < 0) {
            label.innerHTML = "<span class='text-danger'>Kurang: Rp " + Math.abs(kembalian).toLocaleString('id-ID') + "</span>";
            btn.disabled = true;
        } else {
            label.innerHTML = "<span class='text-success'>Rp " + kembalian.toLocaleString('id-ID') + "</span>";
            btn.disabled = false;
        }
    };

    window.setUangPas = function() {
        const total = document.getElementById('hidden_total_bayar').value;
        document.getElementById('input_uang_bayar').value = total;
        hitungKembalian(); 
    };

    window.setMetodeKasir = function(metode) {
        document.getElementById('input_metode_pembayaran').value = metode;
        const inputBayar = document.getElementById('input_uang_bayar');
        
        // Hide all info first
        document.getElementById('kasir_info_transfer').style.display = 'none';
        document.getElementById('kasir_info_qris').style.display = 'none';

        if (metode === 'QRIS') {
            window.setUangPas();
            inputBayar.classList.replace('border-success', 'border-primary');
            document.getElementById('kasir_info_qris').style.display = 'block'; // Show QRIS for admin
        } else if (metode === 'Transfer') {
             // Admin pilih transfer (jarang, tapi mungkin)
             window.setUangPas();
             inputBayar.classList.replace('border-success', 'border-primary');
             document.getElementById('kasir_info_transfer').style.display = 'block'; // Show Transfer info for admin
        } else {
            // Cash
            inputBayar.value = "";
            inputBayar.classList.replace('border-primary', 'border-success');
            document.getElementById('text_kembalian').innerText = 'Rp 0';
            document.getElementById('btn_final_save').disabled = true;
        }
    };

    window.gantiMetode = function(tipe) {
        document.getElementById('input_metode_pembayaran').value = tipe;
        document.getElementById('info_transfer').style.display = 'none';
        document.getElementById('info_qris').style.display = 'none';
        document.getElementById('info_cash').style.display = 'none';
        
        if (tipe === 'Transfer') document.getElementById('info_transfer').style.display = 'block';
        else if (tipe === 'QRIS') document.getElementById('info_qris').style.display = 'block';
        else if (tipe === 'Cash') document.getElementById('info_cash').style.display = 'block';
    };

    window.submitTransaksi = function() { 
        if ("<?= $role_login ?>" === 'Member') {
             const metode = document.querySelector('input[name="opsi_bayar"]:checked');
             if(!metode) { Swal.fire('Pilih Metode', 'Silakan pilih metode pembayaran.', 'warning'); return; }
        }
        document.getElementById('formBeli').submit(); 
    };
    
    // Auto Calc on Load
    document.addEventListener("DOMContentLoaded", function() { 
        window.hitungOtomatis(); 
    });
</script>

<script>
    function printStruk() {
        var content = document.getElementById('struk-content').innerHTML;
        var mywindow = window.open('', 'PRINT', 'height=600,width=400');
        mywindow.document.write('<html><head><title>Struk</title><style>@page { size: 58mm auto; margin: 0; } body { margin: 0; padding: 10px; font-family: monospace; font-size: 10px; } .struk-wrapper { width: 100%; margin: 0 auto; } .struk-header { text-align: center; margin-bottom: 5px; } .struk-logo { width: 40px; filter: grayscale(100%); } .struk-line { border-bottom: 1px dashed #000; margin: 5px 0; } .struk-row { display: flex; justify-content: space-between; } .struk-col-right { text-align: right; } .struk-bold { font-weight: bold; } .struk-footer { text-align: center; margin-top: 10px; font-size: 9px; }</style></head><body>');
        mywindow.document.write(content);
        mywindow.document.write('</body></html>');
        mywindow.document.close(); 
        mywindow.focus(); 
        setTimeout(function(){ mywindow.print(); mywindow.close(); }, 500);
    }
    
    function downloadPDF() {
        var element = document.getElementById('struk-content');
        var opt = { margin: 1, filename: 'Struk_GM_Fitness.pdf', image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2 }, jsPDF: { unit: 'mm', format: [60, 150], orientation: 'portrait' } };
        html2pdf().set(opt).from(element).save();
    }
    
    function kirimWA(no_hp, text) {
        if(!no_hp || no_hp.trim() === "") { Swal.fire('Gagal', 'Nomor HP tidak tersedia.', 'error'); return; }
        let hp = no_hp.replace(/[^0-9]/g, ''); 
        if (hp.startsWith('0')) { hp = '62' + hp.substring(1); } else if (hp.startsWith('8')) { hp = '62' + hp; }
        let url = 'https://wa.me/' + hp + '?text=' + encodeURIComponent(text);
        window.open(url, '_blank');
    }
</script>

<div class="modal fade" id="modalPembayaran" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Kasir</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <small class="text-muted">Total Tagihan</small>
                <h2 class="fw-bold text-dark mb-4" id="modal_total_label">Rp 0</h2>
                <input type="hidden" id="hidden_total_bayar">
                
                <div class="mb-4 text-start">
                    <label class="fw-bold mb-2 small text-muted text-uppercase">Metode Pembayaran</label>
                    <div class="row g-2">
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="metode_kasir" id="kasir_cash" value="Cash" checked onclick="setMetodeKasir('Cash')">
                            <label class="btn btn-outline-success w-100 fw-bold py-2" for="kasir_cash">
                                <i class="fas fa-money-bill-wave me-1"></i> CASH
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="metode_kasir" id="kasir_transfer" value="Transfer" onclick="setMetodeKasir('Transfer')">
                            <label class="btn btn-outline-info w-100 fw-bold py-2" for="kasir_transfer">
                                <i class="fas fa-university me-1"></i> TRF
                            </label>
                        </div>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="metode_kasir" id="kasir_qris" value="QRIS" onclick="setMetodeKasir('QRIS')">
                            <label class="btn btn-outline-primary w-100 fw-bold py-2" for="kasir_qris">
                                <i class="fas fa-qrcode me-1"></i> QRIS
                            </label>
                        </div>
                    </div>
                </div>

                <div id="kasir_info_transfer" class="card bg-light border-0 mb-3 text-start" style="display:none;">
                    <div class="card-body py-2">
                        <h6 class="fw-bold text-dark mb-1 small"><?= $nama_bank ?></h6>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fs-6 font-monospace select-all"><?= $no_rekening ?></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0" onclick="navigator.clipboard.writeText('<?= $no_rekening ?>')"><i class="fas fa-copy" style="font-size:10px"></i></button>
                        </div>
                        <small class="text-muted" style="font-size:10px">A/N: <?= $an_rekening ?></small>
                    </div>
                </div>

                <div id="kasir_info_qris" class="mb-3 text-center" style="display:none;">
                    <?php if($qris_ready): ?>
                        <div class="position-relative d-inline-block">
                            <img src="<?= $qris_src_final ?>" id="img_qris_kasir" class="img-fluid border rounded" 
                                style="max-height: 150px; cursor: zoom-in;" onclick="zoomQRIS(this.src)">
                            <div class="mt-2">
                                <a href="<?= $qris_src_final ?>" download="QRIS_GM_Fitness.png" class="btn btn-sm btn-light border shadow-sm">
                                    <i class="fas fa-download me-1"></i> Download QRIS
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small border border-dashed p-3">QRIS Tidak Tersedia</div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3 text-start">
                    <label class="fw-bold mb-1">Uang Diterima</label>
                    <div class="input-group mb-2">
                        <input type="number" name="uang_bayar" id="input_uang_bayar" 
                            class="form-control form-control-lg border-success fw-bold" placeholder="0" 
                            oninput="hitungKembalian()"
                            onfocus="if(this.value=='0') this.value=''" 
                            onblur="if(this.value=='') this.value='0'">
                        <button type="button" class="btn btn-outline-danger" onclick="resetUangBayar()" title="Reset">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        <button type="button" class="btn btn-outline-success fw-bold" onclick="setUangPas()">Uang Pas</button>
                    </div>
                    
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="tambahNominal(50000)">50k</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="tambahNominal(100000)">100k</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="tambahNominal(200000)">200k</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="tambahNominal(500000)">500k</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="tambahNominal(1000000)">1M</button>
                    </div>
                </div>

                <div class="p-3 bg-light rounded border border-dashed"><small class="text-muted">Kembalian</small><div id="text_kembalian" class="fw-bold fs-4 text-secondary">Rp 0</div></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="button" id="btn_final_save" onclick="submitTransaksi()" class="btn btn-success px-4 fw-bold" disabled>SELESAI</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMetodePembayaran" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-wallet me-2"></i>Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <small class="text-muted text-uppercase">Total Yang Harus Dibayar</small>
                    <h2 class="fw-bold text-dark" id="label_total_member">Rp 0</h2>
                </div>

                <label class="fw-bold mb-3 small text-muted">PILIH METODE PEMBAYARAN:</label>
                <div class="row g-3 mb-4">
                    <div class="col-4">
                        <input type="radio" class="btn-check" name="opsi_bayar" id="metode_cash" value="Cash" onchange="gantiMetode('Cash')">
                        <label class="payment-option w-100" for="metode_cash">
                            <i class="fas fa-money-bill-wave payment-icon text-success"></i>
                            <div class="small fw-bold">Cash</div>
                        </label>
                    </div>
                    <div class="col-4">
                        <input type="radio" class="btn-check" name="opsi_bayar" id="metode_transfer" value="Transfer" onchange="gantiMetode('Transfer')">
                        <label class="payment-option w-100" for="metode_transfer">
                            <i class="fas fa-university payment-icon text-primary"></i>
                            <div class="small fw-bold">Transfer</div>
                        </label>
                    </div>
                    <div class="col-4">
                        <input type="radio" class="btn-check" name="opsi_bayar" id="metode_qris" value="QRIS" onchange="gantiMetode('QRIS')">
                        <label class="payment-option w-100" for="metode_qris">
                            <i class="fas fa-qrcode payment-icon text-dark"></i>
                            <div class="small fw-bold">QRIS</div>
                        </label>
                    </div>
                </div>

                <div id="info_cash" class="alert alert-warning border-0 small" style="display:none;">
                    <i class="fas fa-info-circle me-1"></i> Silakan lakukan pembayaran tunai di kasir.
                </div>

                <div id="info_transfer" class="card bg-light border-0 mb-2" style="display:none;">
                    <div class="card-body">
                        <h6 class="fw-bold text-dark mb-1"><?= $nama_bank ?></h6>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fs-5 font-monospace select-all"><?= $no_rekening ?></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText('<?= $no_rekening ?>')"><i class="fas fa-copy"></i></button>
                        </div>
                        <small class="text-muted">A/N: <?= $an_rekening ?></small>
                    </div>
                </div>

                <div id="info_qris" class="text-center" style="display:none;">
                    <?php if($qris_ready): ?>
                        <div class="bg-white p-2 d-inline-block border rounded mb-2 position-relative">
                            <img src="<?= $qris_src_final ?>" class="img-fluid" style="max-height: 200px; cursor: zoom-in;" 
                                onclick="zoomQRIS(this.src)">
                            <div class="mt-2">
                                <a href="<?= $qris_src_final ?>" download="QRIS_GM_Fitness.png" class="btn btn-sm btn-outline-dark w-100">
                                    <i class="fas fa-download me-1"></i> Simpan Gambar
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center p-3 text-muted border border-dashed">QRIS Tidak Tersedia</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" onclick="submitTransaksi()" class="btn btn-primary fw-bold px-4">Lanjutkan <i class="fas fa-arrow-right ms-2"></i></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalZoomQRIS" tabindex="-1" style="z-index: 2000;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body text-center p-0">
                <img src="" id="img_zoom_target" class="img-fluid rounded shadow-lg" style="max-height: 90vh;">
                <div class="mt-3">
                    <button type="button" class="btn btn-light btn-sm fw-bold shadow" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['sukses_transaksi']) || isset($_SESSION['sukses_request'])): ?>
    
    <?php if(isset($_SESSION['sukses_request'])): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    title: 'Permintaan Terkirim!',
                    text: 'Pesanan Anda sedang diproses.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => { window.location.href='index.php?page=transaksi_pending'; });
            });
        </script>
        <?php unset($_SESSION['sukses_request']); ?>

    <?php elseif(isset($_SESSION['sukses_transaksi'])): ?>
        <?php 
        $st = $_SESSION['sukses_transaksi'];
        $wa_text = "Halo " . $st['nama'] . ",\n\nTerima kasih telah bertransaksi di GM FITNESS.\nTotal: Rp " . number_format($st['total'],0,',','.') . "\nSalam Sehat!";
        ?>
        
        <div class="modal fade" id="modalStruk" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white py-2"><h6 class="modal-title">Transaksi Sukses</h6></div>
                    <div class="modal-body bg-light p-3">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body p-2" id="struk-content">
                                <div class="struk-wrapper">
                                    <div class="struk-header">
                                        <div class="struk-bold">GM FITNESS</div>
                                        <div style="font-size:8px;">Wonogiri, Jawa Tengah</div>
                                    </div>
                                    <div class="struk-line"></div>
                                    <div style="font-size:9px;">
                                        ID: #<?= $st['id_transaksi'] ?? '-' ?><br>
                                        Kasir: <?= $_SESSION['nama_lengkap'] ?? 'Admin' ?><br>
                                        Member: <?= $st['nama'] ?>
                                    </div>
                                    <div class="struk-line"></div>
                                    <div class="struk-row">
                                        <div class="struk-col-left"><?= $st['paket'] ?></div>
                                        <div class="struk-col-right"><?= number_format($st['total'],0,',','.') ?></div>
                                    </div>
                                    <div class="struk-line"></div>
                                    <div class="struk-row struk-bold">
                                        <div>TOTAL</div>
                                        <div><?= number_format($st['total'],0,',','.') ?></div>
                                    </div>
                                    <div class="struk-footer mt-2">Terima Kasih!</div>
                                </div>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button class="btn btn-primary btn-sm" onclick="printStruk()"><i class="fas fa-print me-1"></i> Print</button>
                            <button class="btn btn-outline-success btn-sm" onclick="kirimWA('<?= $st['no_hp'] ?? '' ?>', `<?= $wa_text ?>`)"><i class="fab fa-whatsapp me-1"></i> WhatsApp</button>
                            <button class="btn btn-secondary btn-sm" onclick="window.location.href='index.php?page=pembelian'">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var myModal = new bootstrap.Modal(document.getElementById('modalStruk'));
                myModal.show();
            });
        </script>
        <?php unset($_SESSION['sukses_transaksi']); ?>
    <?php endif; ?>
<?php endif; ?>