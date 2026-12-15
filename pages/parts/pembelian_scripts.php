<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
    // ============================================================
    // 1. INISIALISASI VARIABEL GLOBAL (DARI PHP)
    // ============================================================
    // Menggunakan window. memastikan variabel ditimpa tanpa error deklarasi ulang
    // meskipun halaman di-load berkali-kali via AJAX.
    window.CONFIG = <?= isset($js_config) ? $js_config : '{}' ?>;
    window.USER_ROLE = '<?= isset($role_login) ? $role_login : 'Member' ?>';

    // ============================================================
    // 2. LOGIKA AUTO-CONFIG (MEMBER BARU/SELF SERVICE)
    // ============================================================
    window.cekStatusMember = function() {
        // Jika fitur dimatikan, stop.
        // Pastikan CONFIG terdefinisi, jika tidak, anggap default 0
        const active = (typeof CONFIG !== 'undefined' && CONFIG.aktifkan_otomatis) ? CONFIG.aktifkan_otomatis : 0;
        if (active != 1) return;

        const select = document.getElementById('select_member');
        const inputAdmin = document.getElementById('input_admin');
        const inputTambahan = document.getElementById('input_tambahan');
        const inputDiskon = document.getElementById('input_diskon');
        const selectTipe = document.getElementById('tipe_diskon');

        // Pastikan elemen input ada sebelum lanjut
        if (!inputAdmin || !inputTambahan || !inputDiskon) return;

        let isNewMember = false;

        // LOGIKA DETEKSI MEMBER
        if (USER_ROLE === 'Member') {
            // Jika Member Login, kita bisa ambil data langsung dari option yang terpilih (biasanya index 0)
            if (select && select.options.length > 0) {
                 // Ambil opsi pertama (karena member cuma punya 1 opsi: Dirinya Sendiri)
                 const opt = select.options[0]; 
                 isNewMember = opt.getAttribute('data-expired') === 'true';
            }
        } else {
            // Jika Admin, harus cek apakah ada yang dipilih
            if (!select || select.selectedIndex === -1 || select.value === "") {
                // Jika belum pilih member, reset ke 0
                inputAdmin.value = 0;
                // inputTambahan & Diskon tetap diisi default config agar admin tidak capek ngetik
                inputTambahan.value = CONFIG.biaya_tambahan_self_service || 0;
                inputDiskon.value = CONFIG.diskon_self_service || 0;
                return; 
            }
            const selectedOption = select.options[select.selectedIndex];
            isNewMember = selectedOption.getAttribute('data-expired') === 'true';
        }

        // A. SET BIAYA ADMIN
        // Admin New Member hanya kena jika dia benar-benar baru
        if (isNewMember) {
            inputAdmin.value = CONFIG.biaya_admin_new_member || 0;
        } else {
            inputAdmin.value = 0; 
        }

        // B. SET BIAYA TAMBAHAN
        inputTambahan.value = CONFIG.biaya_tambahan_self_service || 0;

        // C. SET DISKON
        inputDiskon.value = CONFIG.diskon_self_service || 0;
        if(selectTipe) selectTipe.value = CONFIG.tipe_diskon || 'nominal';

        // D. KUNCI INPUT JIKA ROLE MEMBER (Agar tidak bisa diedit)
        if (USER_ROLE === 'Member') {
            inputAdmin.readOnly = true;
            inputTambahan.readOnly = true;
            inputDiskon.readOnly = true;
            
            if(selectTipe) {
                selectTipe.style.pointerEvents = 'none'; 
                selectTipe.style.backgroundColor = '#e9ecef';
            }
            
            [inputAdmin, inputTambahan, inputDiskon].forEach(el => el.classList.add('bg-light'));
        }

        // Hitung Ulang Total
        if(typeof window.hitungOtomatis === 'function') {
            window.hitungOtomatis();
        }
    };

    // ============================================================
    // 3. FUNGSI QTY ITEM (MARKETPLACE STYLE)
    // ============================================================
    window.changeQty = function(id, delta) {
        const input = document.getElementById('qty_' + id);
        if(!input) return;
        let val = parseInt(input.value) + delta;
        if (val < 0) val = 0;
        input.value = val;
        window.hitungOtomatis();
    };

    window.clickItemCard = function(id) {
        window.changeQty(id, 1);
    };

    // ============================================================
    // 4. LOGIKA HITUNG OTOMATIS (CORE)
    // ============================================================
    window.hitungOtomatis = function() {
        
        // --- [PERBAIKAN LOGIKA] TRIGGER CONFIG OTOMATIS ---
        if (typeof USER_ROLE !== 'undefined' && USER_ROLE === 'Member') {
             if(typeof CONFIG !== 'undefined' && CONFIG.aktifkan_otomatis == 1) {
                 const selectMember = document.getElementById('select_member');
                 const iAdm = document.getElementById('input_admin');
                 const iTam = document.getElementById('input_tambahan');
                 const iDis = document.getElementById('input_diskon');
                 
                 // 1. Cek apakah member ini "Baru" (expired kosong)
                 // Kita ambil dari atribut data-expired di <option>
                 let isNewMember = false;
                 if (selectMember && selectMember.options.length > 0) {
                     // Member login pasti ada di index 0 atau selectedIndex
                     const opt = selectMember.options[selectMember.selectedIndex || 0];
                     isNewMember = opt.getAttribute('data-expired') === 'true';
                 }

                 // 2. Terapkan Logika
                 if(iAdm) {
                    // Jika New Member -> Kena Biaya Admin. Jika Tidak -> 0
                    iAdm.value = isNewMember ? (CONFIG.biaya_admin_new_member || 0) : 0;
                 }
                 
                 // Biaya Tambahan & Diskon selalu kena untuk Self Service
                 if(iTam) iTam.value = CONFIG.biaya_tambahan_self_service || 0;
                 if(iDis) iDis.value = CONFIG.diskon_self_service || 0;
             }
        }
        // -----------------------------------------------

        const paketCheckboxes = document.querySelectorAll('input[name="paket_id[]"]:checked');
        const itemQtyInputs = document.querySelectorAll('.item-qty-input');
        const listKeranjang = document.getElementById('list_keranjang');
        const keranjangKosong = document.getElementById('keranjang_kosong');
        
        if(!listKeranjang) return;

        let totalHargaGross = 0;
        let maxDurasi = 0;
        let totalSesiPT = 0;
        let totalSesiKelas = 0;
        let htmlKeranjang = "";

        let isGym = false, isPt = false, isKelas = false;

        // A. PROSES PAKET
        paketCheckboxes.forEach(cb => {
            let harga = parseInt(cb.getAttribute('data-harga')) || 0;
            let nama = cb.getAttribute('data-nama') || 'Paket';
            let dur = parseInt(cb.getAttribute('data-durasi')) || 0;
            let pt = parseInt(cb.getAttribute('data-pt')) || 0;
            let kls = parseInt(cb.getAttribute('data-kelas')) || 0;
            let kat = (cb.getAttribute('data-kat') || '').toLowerCase();

            totalHargaGross += harga;
            totalSesiPT += pt;
            totalSesiKelas += kls;
            
            if(dur > maxDurasi) maxDurasi = dur;

            if (kat.includes('membership')) isGym = true;
            if (kat.includes('pt')) isPt = true;
            if (kat.includes('kelas')) isKelas = true;

            htmlKeranjang += renderRowKeranjang('Paket', nama, 1, harga, `hapusPilihanPaket('${cb.id}')`);
        });

        // B. PROSES ITEM PRODUK
        itemQtyInputs.forEach(input => {
            let qty = parseInt(input.value) || 0;
            if (qty > 0) {
                let harga = parseInt(input.getAttribute('data-harga')) || 0;
                let nama = input.getAttribute('data-nama');
                let sub = harga * qty;
                totalHargaGross += sub;
                htmlKeranjang += renderRowKeranjang('Produk', nama, qty, sub, `hapusPilihanItem('${input.id}')`);
            }
        });

        // TAMPILKAN KERANJANG
        if (htmlKeranjang === "") {
            listKeranjang.innerHTML = "";
            if(keranjangKosong) keranjangKosong.style.display = 'block';
        } else {
            listKeranjang.innerHTML = htmlKeranjang;
            if(keranjangKosong) keranjangKosong.style.display = 'none';
        }

        // C. HITUNG TOTAL & DISKON
        const admin = parseInt(document.getElementById('input_admin')?.value) || 0;
        const tambahan = parseInt(document.getElementById('input_tambahan')?.value) || 0;
        const diskonVal = parseInt(document.getElementById('input_diskon')?.value) || 0;
        const tipeDiskon = document.getElementById('tipe_diskon')?.value || 'nominal';
        
        let diskonRupiah = (tipeDiskon === 'persen') ? (totalHargaGross * diskonVal / 100) : diskonVal;
        
        const hiddenDiskon = document.getElementById('hidden_diskon_final');
        if(hiddenDiskon) hiddenDiskon.value = diskonRupiah;

        let totalAkhir = (totalHargaGross + admin + tambahan) - diskonRupiah;
        if (totalAkhir < 0) totalAkhir = 0; // Prevent negatif

        const displayTotal = document.getElementById('total_bayar_display');
        if(displayTotal) displayTotal.innerText = 'Rp ' + totalAkhir.toLocaleString('id-ID');

        updateInformasiGym(maxDurasi, totalSesiPT, totalSesiKelas, isGym, isPt, isKelas);
    };

    // Helper: Render HTML Baris Keranjang
    function renderRowKeranjang(type, nama, qty, subtotal, action) {
        const badgeColor = type === 'Paket' ? 'bg-primary' : 'bg-success';
        return `
        <div class="list-group-item d-flex justify-content-between align-items-center px-0 border-dashed">
            <div>
                <span class="badge ${badgeColor} me-2" style="font-size:10px">${type}</span>
                <span class="fw-bold text-dark small">${nama}</span>
                ${qty > 1 ? `<div class="small text-muted" style="font-size:11px">${qty} x Rp ${(subtotal/qty).toLocaleString('id-ID')}</div>` : ''}
            </div>
            <div class="text-end">
                <div class="fw-bold text-primary small">Rp ${subtotal.toLocaleString('id-ID')}</div>
                <a href="javascript:void(0)" class="text-danger small" style="font-size:11px" onclick="${action}">Hapus</a>
            </div>
        </div>`;
    }

    // Helper: Update Info Gym (Sesi/Durasi) & Kumpulkan ID Trainer
    function updateInformasiGym(durasi, pt, kelas, isGym, isPt, isKelas) {
        const tglM = document.getElementById('input_tgl_mulai')?.value;
        const inputSelesai = document.getElementById('input_tgl_selesai');
        const displaySelesai = document.getElementById('display_tgl_selesai');
        
        if(tglM && durasi > 0) {
            let d = new Date(tglM);
            d.setDate(d.getDate() + durasi);
            let yyyy = d.getFullYear();
            let mm = String(d.getMonth() + 1).padStart(2, '0');
            let dd = String(d.getDate()).padStart(2, '0');
            if(inputSelesai) inputSelesai.value = `${yyyy}-${mm}-${dd}`;
            if(displaySelesai) displaySelesai.value = `${dd}/${mm}/${yyyy} (${durasi} Hari)`;
        } else {
            if(inputSelesai) inputSelesai.value = "";
            if(displaySelesai) displaySelesai.value = "-";
        }

        // --- LOGIKA BARU: KUMPULKAN ID TRAINER ---
        // Kita cari semua paket yang dicentang, lalu ambil data-trainer-nya
        let trainerPT_IDs = [];
        let trainerKls_IDs = [];
        document.querySelectorAll('input[name="paket_id[]"]:checked').forEach(cb => {
            let ptId = cb.getAttribute('data-pt-id'); // Pastikan di modal katalog ada attribute ini
            let klsId = cb.getAttribute('data-kls-id');
            if(ptId) trainerPT_IDs.push(ptId);
            if(klsId) trainerKls_IDs.push(klsId);
        });

        // Masukkan ke hidden input (Jika belum ada, kita buatkan secara dinamis)
        updateOrCreateHiddenInput('trainer_pt_id', trainerPT_IDs.join(','));
        updateOrCreateHiddenInput('trainer_kelas_id', trainerKls_IDs.join(','));
        // ------------------------------------------

        const bMem = document.getElementById('val_mem'), bPt = document.getElementById('val_pt'), bKls = document.getElementById('val_kelas');
        const iMem = document.getElementById('ico_mem'), iPt = document.getElementById('ico_pt'), iKls = document.getElementById('ico_kelas');

        if(bMem) bMem.value = "Gym: " + durasi + " Hari"; 
        if(bPt) bPt.value = "PT: " + pt + " Sesi"; 
        if(bKls) bKls.value = "Kelas: " + kelas + " Sesi";

        [bMem, bPt, bKls, iMem, iPt, iKls].forEach(el => el?.classList.remove('bg-active', 'bg-active-icon'));
        if(isGym && bMem) { bMem.classList.add('bg-active'); iMem.classList.add('bg-active-icon'); }
        if(isPt && bPt) { bPt.classList.add('bg-active'); iPt.classList.add('bg-active-icon'); }
        if(isKelas && bKls) { bKls.classList.add('bg-active'); iKls.classList.add('bg-active-icon'); }
    }

    // Fungsi Pembantu untuk update input hidden
    function updateOrCreateHiddenInput(name, value) {
        let input = document.querySelector(`input[name="${name}"]`);
        if(!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            document.getElementById('formBeli').appendChild(input);
        }
        input.value = value;
    }

    // ============================================================
    // 5. EVENT HANDLERS (HAPUS, MODAL, SUBMIT)
    // ============================================================
    window.hapusPilihanPaket = function(id) {
        const el = document.getElementById(id);
        if(el) { el.checked = false; window.hitungOtomatis(); }
    };

    window.hapusPilihanItem = function(id) {
        const el = document.getElementById(id);
        if(el) { el.value = 0; window.hitungOtomatis(); }
    };

    window.tampilkanModalBayar = function() {
        const member = document.querySelector('select[name="member_id"]')?.value;
        const paketChecked = document.querySelectorAll('input[name="paket_id[]"]:checked').length;
        const items = Array.from(document.querySelectorAll('.item-qty-input')).filter(i => parseInt(i.value) > 0).length;

        if(!member || (paketChecked === 0 && items === 0)) { 
            Swal.fire('Data Belum Lengkap', 'Pilih Member dan minimal satu Paket/Produk.', 'warning'); 
            return; 
        }

        const textTotal = document.getElementById('total_bayar_display')?.innerText || "Rp 0";
        const angkaTotal = parseInt(textTotal.replace(/[^0-9]/g, ''));
        
        // Cek Role untuk menentukan Modal mana yang muncul
        if (USER_ROLE === 'Member') {
            const lblMember = document.getElementById('label_total_member');
            if(lblMember) lblMember.innerText = textTotal;
            new bootstrap.Modal(document.getElementById('modalMetodePembayaran')).show();
        } else {
            const lblTotal = document.getElementById('modal_total_label');
            const hidTotal = document.getElementById('hidden_total_bayar');
            const inpBayar = document.getElementById('input_uang_bayar');
            if(lblTotal) lblTotal.innerText = textTotal;
            if(hidTotal) hidTotal.value = angkaTotal;
            if(inpBayar) inpBayar.value = "";
            window.hitungKembalian();
            new bootstrap.Modal(document.getElementById('modalPembayaran')).show();
        }
    };

    window.hitungKembalian = function() {
        const total = parseInt(document.getElementById('hidden_total_bayar')?.value) || 0;
        const bayar = parseInt(document.getElementById('input_uang_bayar')?.value) || 0;
        const kembalian = bayar - total;
        const label = document.getElementById('text_kembalian');
        const btn = document.getElementById('btn_final_save');
        
        if(!label || !btn) return;

        if(kembalian < 0) {
            label.innerHTML = `<span class='text-danger'>Kurang: Rp ${Math.abs(kembalian).toLocaleString('id-ID')}</span>`;
            btn.disabled = true;
        } else {
            label.innerHTML = `<span class='text-success'>Rp ${kembalian.toLocaleString('id-ID')}</span>`;
            btn.disabled = false;
        }
    };

    window.setUangPas = function() {
        const val = document.getElementById('hidden_total_bayar')?.value;
        const inp = document.getElementById('input_uang_bayar');
        if(inp && val) { inp.value = val; window.hitungKembalian(); }
    };

    window.submitTransaksi = function() { 
        document.getElementById('formBeli')?.submit(); 
    };

    window.zoomQRIS = function(src) {
        const target = document.getElementById('img_zoom_target');
        if(target) {
            target.src = src;
            new bootstrap.Modal(document.getElementById('modalZoomQRIS')).show();
        }
    };

    window.resetUangBayar = function() {
        const inp = document.getElementById('input_uang_bayar');
        if(inp) { inp.value = "0"; window.hitungKembalian(); inp.focus(); }
    };

    window.tambahNominal = function(jumlah) {
        const inp = document.getElementById('input_uang_bayar');
        if(inp) {
            let currentVal = parseInt(inp.value) || 0;
            inp.value = currentVal + jumlah;
            window.hitungKembalian();
        }
    };

    // ============================================================
    // 6. INITIALIZATION (DOM READY)
    // ============================================================
    document.addEventListener("DOMContentLoaded", function() { 
        
        // 1. Cek Notifikasi setting tersimpan
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('status') === 'setting_saved') {
            Swal.fire({ title: 'Tersimpan', text: 'Konfigurasi biaya berhasil diperbarui.', icon: 'success', timer: 1500, showConfirmButton: false });
            window.history.replaceState(null, null, window.location.pathname + '?page=pembelian');
        }

        // 2. [PERBAIKAN] JALANKAN CEK STATUS MEMBER SECARA PAKSA
        // Ini agar saat pertama buka, field langsung terisi dan terkunci (untuk Member)
        
        // Sedikit delay 100ms untuk memastikan elemen select2 atau DOM sudah siap sepenuhnya
        setTimeout(function() {
            window.cekStatusMember();
            
            // Tambahan keamanan: Jika Role Member, Paksa Lock lagi manual (Double Check)
            if (USER_ROLE === 'Member') {
                const iAdmin = document.getElementById('input_admin');
                const iTamb = document.getElementById('input_tambahan');
                const iDisc = document.getElementById('input_diskon');
                const sTipe = document.getElementById('tipe_diskon');

                if(iAdmin) { iAdmin.value = CONFIG.biaya_admin_new_member || 0; iAdmin.readOnly = true; iAdmin.classList.add('bg-light'); }
                if(iTamb) { iTamb.value = CONFIG.biaya_tambahan_self_service || 0; iTamb.readOnly = true; iTamb.classList.add('bg-light'); }
                if(iDisc) { iDisc.value = CONFIG.diskon_self_service || 0; iDisc.readOnly = true; iDisc.classList.add('bg-light'); }
                if(sTipe) { 
                    sTipe.value = CONFIG.tipe_diskon || 'nominal'; 
                    sTipe.style.pointerEvents = 'none'; 
                    sTipe.style.backgroundColor = '#e9ecef'; 
                }
                
                // Hitung ulang total agar angka rupiah muncul
                window.hitungOtomatis();
            }
        }, 100);
    });
</script>