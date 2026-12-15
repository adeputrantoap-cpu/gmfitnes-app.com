<style>
    /* 1. DASAR KARTU (PAKET & ITEM) */
    .paket-card, .item-card { 
        cursor: pointer; border: 1px solid #f1f3f5; border-radius: 12px; background: #fff; 
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); overflow: hidden; height: 100%; display: flex; 
        flex-direction: column; text-align: left; position: relative; box-shadow: 0 2px 4px rgba(0,0,0,0.04);
    }
    
    .paket-card:hover, .item-card:hover { 
        border-color: #0d6efd; 
        transform: translateY(-4px); 
        box-shadow: 0 10px 20px rgba(0,0,0,0.08); 
    }

    /* 2. STYLE SAAT DIPILIH (CHECKED/SELECTED) */
    .btn-check:checked + .paket-card { 
        border-color: #0d6efd; 
        background-color: #f0f7ff; 
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15); 
    }

    /* Indikator Centang Marketplace Style */
    .btn-check:checked + .paket-card::after {
        content: "\f058";
        font-family: "Font Awesome 5 Free";
        font-weight: 900;
        position: absolute;
        top: 8px;
        right: 8px;
        color: #0d6efd;
        font-size: 20px;
        z-index: 10;
        background: #fff;
        border-radius: 50%;
        line-height: 1;
    }

    /* 3. WRAPPER GAMBAR */
    .paket-img-wrapper, .img-container-sm { 
        width: 100%; height: 110px; background: #f8f9fa; 
        border-bottom: 1px solid #f1f3f5; display: flex; 
        align-items: center; justify-content: center; 
        position: relative; overflow: hidden; padding: 12px; 
    }
    .paket-img-display, .item-img-sm { 
        max-width: 100%; max-height: 100%; width: auto; 
        height: auto; object-fit: contain; transition: 0.5s;
    }
    .item-card:hover img { transform: scale(1.1); }

    /* 4. AREA KERANJANG (LIST GROUP) */
    .border-dashed { border-style: dashed !important; }
    
    #list_keranjang .list-group-item {
        border-left: 0; border-right: 0;
        padding: 12px 0;
        transition: 0.2s;
    }
    
    #list_keranjang .badge {
        font-size: 0.65rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        padding: 4px 8px;
        border-radius: 4px;
    }

    /* 5. KONTROL QUANTITY PRODUK */
    .item-qty-control { 
        display: flex; align-items: center; gap: 4px; 
        margin-top: auto; padding: 5px; background: #f8f9fa;
        border-radius: 8px;
    }
    .item-qty-input { 
        width: 35px; text-align: center; border: none; 
        background: transparent; font-weight: 800; font-size: 0.9rem;
    }
    .btn-qty { 
        width: 26px; height: 26px; padding: 0; 
        display: flex; align-items: center; justify-content: center; 
        font-size: 0.7rem; border-radius: 6px !important;
        background: #fff; border: 1px solid #dee2e6;
    }
    .btn-qty:hover { background: #0d6efd; color: #fff; border-color: #0d6efd; }

    /* 6. STYLE PEMBAYARAN & MODAL */
    .payment-option { 
        border: 2px solid #f1f3f5; border-radius: 12px; padding: 15px; 
        cursor: pointer; transition: 0.2s; text-align: center; height: 100%; 
    }
    .btn-check:checked + .payment-option { 
        border-color: #0d6efd; background-color: #f0f7ff; 
        color: #0d6efd; box-shadow: 0 4px 12px rgba(13, 110, 253, 0.1);
    }
    .payment-icon { font-size: 1.8rem; margin-bottom: 8px; display: block; }

    /* 7. STRUK LOGIKA */
    .struk-line { border-bottom: 1px dashed #ccc; margin: 8px 0; }
    .struk-bold { font-weight: bold; color: #000; }

    /* 8. ANIMASI UNTUK BADGE AKTIF DI SIDEBAR */
    .bg-active { 
        background-color: #0d6efd !important; color: #fff !important; 
        font-weight: bold; border: none !important; 
    }
    .bg-active-icon { 
        background-color: #0056b3 !important; color: #fff !important; 
    }

    /* Scrollbar Cantik untuk Modal */
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar { width: 6px; }
    .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb { background: #ced4da; border-radius: 10px; }
</style>