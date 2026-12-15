<style>
    .payment-method-group .btn-check:checked + .btn-outline-success {
        background-color: #198754;
        color: white;
        box-shadow: 0 4px 10px rgba(25, 135, 84, 0.3);
    }
    .payment-method-item {
        transition: all 0.2s;
        border: 2px solid #e9ecef;
    }
    #display_total_modal { font-size: 2rem; }
    #btn_uang_pas {
        z-index: 5;
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
</style>

<div class="modal fade" id="modalBayar" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-cash-register me-2"></i>Konfirmasi Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <p class="text-muted mb-1">Total Tagihan</p>
                    <h2 class="fw-bold text-dark" id="display_total_modal">Rp 0</h2>
                </div>

                <div class="mb-4 text-center">
                    <label class="small fw-bold mb-2 d-block text-start">Pilih Metode Pembayaran</label>
                    <div class="d-flex justify-content-between payment-method-group">
                        <div class="flex-fill mx-1">
                            <input type="radio" class="btn-check" name="metode_pembayaran" id="pay_cash" value="Cash" checked autocomplete="off">
                            <label class="btn btn-outline-success w-100 py-3 payment-method-item" for="pay_cash">
                                <i class="fas fa-money-bill-wave d-block fs-3 mb-1"></i>
                                <small class="fw-bold">CASH</small>
                            </label>
                        </div>
                        <div class="flex-fill mx-1">
                            <input type="radio" class="btn-check" name="metode_pembayaran" id="pay_trf" value="Transfer" autocomplete="off">
                            <label class="btn btn-outline-success w-100 py-3 payment-method-item" for="pay_trf">
                                <i class="fas fa-university d-block fs-3 mb-1"></i>
                                <small class="fw-bold">TRANSFER</small>
                            </label>
                        </div>
                        <div class="flex-fill mx-1">
                            <input type="radio" class="btn-check" name="metode_pembayaran" id="pay_qris" value="QRIS" autocomplete="off">
                            <label class="btn btn-outline-success w-100 py-3 payment-method-item" for="pay_qris">
                                <i class="fas fa-qrcode d-block fs-3 mb-1"></i>
                                <small class="fw-bold">QRIS</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold mb-1">Uang yang Diterima</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-light fw-bold">Rp</span>
                        <input type="number" id="uang_diterima" class="form-control fw-bold text-success" 
                               value="0" placeholder="0" required>
                        <button type="button" class="btn btn-primary fw-bold px-3" id="btn_uang_pas">
                            Uang Pas
                        </button>
                    </div>
                </div>

                <div class="card bg-light border-0 mb-3">
                    <div class="card-body d-flex justify-content-between align-items-center py-2">
                        <span class="small fw-bold">Kembalian:</span>
                        <h4 class="mb-0 fw-bold text-primary" id="txt_kembalian">Rp 0</h4>
                    </div>
                </div>

                <input type="hidden" name="input_uang_bayar" id="hidden_uang_bayar" value="0">
                <input type="hidden" name="input_uang_kembalian" id="hidden_uang_kembalian" value="0">
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btn_simpan_transaksi" name="proses_bayar_non_member" class="btn btn-success px-5 fw-bold">
                    <i class="fas fa-check-circle me-1"></i> SIMPAN TRANSAKSI
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Kita wrap juga script modal agar aman dari $ is not defined
window.addEventListener('load', function() {
    if (typeof jQuery !== 'undefined') {
        $(document).ready(function() {
            
            // FUNGSI HELPER LOKAL (Agar tidak bergantung file lain)
            function updateKembalian() {
                let diterima = parseFloat($('#uang_diterima').val()) || 0;
                let total = parseFloat($('#val_total').val()) || 0;
                let kembalian = diterima - total;
                let displayKembalian = kembalian < 0 ? 0 : kembalian;
                
                $('#txt_kembalian').text('Rp ' + new Intl.NumberFormat('id-ID').format(displayKembalian));
                $('#hidden_uang_bayar').val(diterima);
                $('#hidden_uang_kembalian').val(displayKembalian);

                // Cek Validasi
                if (diterima < total) {
                    $('#btn_simpan_transaksi').prop('disabled', true).addClass('opacity-50');
                } else {
                    $('#btn_simpan_transaksi').prop('disabled', false).removeClass('opacity-50');
                }
            }

            // INIT MODAL
            var modalElement = document.getElementById('modalBayar');
            modalElement.addEventListener('shown.bs.modal', function () {
                let totalVal = parseFloat($('#val_total').val()) || 0;
                $('#display_total_modal').text('Rp ' + new Intl.NumberFormat('id-ID').format(totalVal));
                
                // Reset
                $('#pay_cash').prop('checked', true);
                $('#uang_diterima').val('0').prop('readonly', false).focus().select();
                $('#txt_kembalian').text('Rp 0');
                $('#btn_uang_pas').prop('disabled', false);
                
                updateKembalian();
            });

            // TOMBOL UANG PAS
            $(document).off('click', '#btn_uang_pas').on('click', '#btn_uang_pas', function() {
                let totalTagihan = parseFloat($('#val_total').val()) || 0;
                $('#uang_diterima').val(totalTagihan);
                updateKembalian(); // Hitung langsung
                $('#uang_diterima').focus();
            });

            // INPUT MANUAL
            $(document).off('input', '#uang_diterima').on('input', '#uang_diterima', function() {
                updateKembalian();
            });

            // GANTI METODE
            $(document).off('change', 'input[name="metode_pembayaran"]').on('change', 'input[name="metode_pembayaran"]', function() {
                let metode = $(this).val();
                let total = parseFloat($('#val_total').val()) || 0;
                
                if(metode !== 'Cash') {
                    $('#uang_diterima').val(total).prop('readonly', true);
                    $('#btn_uang_pas').prop('disabled', true); 
                } else {
                    $('#uang_diterima').val('0').prop('readonly', false).focus().select();
                    $('#btn_uang_pas').prop('disabled', false);
                }
                updateKembalian();
            });
        });
    }
});
</script>