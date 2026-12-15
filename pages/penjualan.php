<?php
// Mengambil sub-menu dari Sidebar
$sub = isset($_GET['sub']) ? $_GET['sub'] : 'membership';

// Mengambil tab internal (untuk grup POS)
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'list_order';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">
            <i class="fas <?= ($sub == 'pos') ? 'fa-cash-register' : 'fa-shopping-cart' ?> me-2 text-primary"></i>
            Modul <?= ucfirst($sub == 'pos' ? 'Kasir (POS)' : 'Penjualan ' . $sub) ?>
        </h3>
    </div>

    <?php if ($sub !== 'pos'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white pt-3 border-0">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link <?= $sub == 'membership' ? 'active' : '' ?>" href="index.php?page=penjualan&sub=membership">Paket Membership</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $sub == 'pt' ? 'active' : '' ?>" href="index.php?page=penjualan&sub=pt">Paket Personal Trainer</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $sub == 'kelas' ? 'active' : '' ?>" href="index.php?page=penjualan&sub=kelas">Paket Kelas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $sub == 'produk' ? 'active' : '' ?>" href="index.php?page=penjualan&sub=produk">Produk/Suplemen</a>
                    </li>
                </ul>
            </div>
            <hr class="mx-3 my-0">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5 class="fw-bold mb-3">Pilih Paket <?= ucfirst($sub) ?></h5>
                        <div class="row g-3">
                            <?php
                            // Simulasi data paket (Nantinya ambil dari database)
                            $items = [
                                ['id' => 1, 'nama' => 'Paket Hemat 1 Bulan', 'harga' => 350000],
                                ['id' => 2, 'nama' => 'Paket Pro 3 Bulan', 'harga' => 900000],
                                ['id' => 3, 'nama' => 'Paket Elite 1 Tahun', 'harga' => 3000000],
                            ];
                            foreach($items as $item): 
                            ?>
                            <div class="col-md-4">
                                <div class="card h-100 border-primary-subtle shadow-sm hover-shadow">
                                    <div class="card-body text-center">
                                        <h6 class="fw-bold"><?= $item['nama'] ?></h6>
                                        <h5 class="text-primary">Rp <?= number_format($item['harga'], 0, ',', '.') ?></h5>
                                        <button class="btn btn-sm btn-primary mt-2 w-100">Pilih Paket</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light border-0">
                            <div class="card-body">
                                <h5 class="fw-bold"><i class="fas fa-receipt me-2"></i>Checkout</h5>
                                <hr>
                                <div class="mb-3">
                                    <label class="small fw-bold">Member / Pelanggan</label>
                                    <select class="form-select select2">
                                        <option>Cari Member...</option>
                                    </select>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal</span>
                                    <span class="fw-bold">Rp 0</span>
                                </div>
                                <button class="btn btn-success w-100 mt-3 py-2 fw-bold">PROSES PEMBAYARAN</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white pt-3 border-0">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item">
                        <a class="nav-link <?= $tab == 'list_order' ? 'active fw-bold' : '' ?>" href="index.php?page=penjualan&sub=pos&tab=list_order">
                            <i class="fas fa-list me-1"></i> List Order (Antrean)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab == 'order_selesai' ? 'active fw-bold' : '' ?>" href="index.php?page=penjualan&sub=pos&tab=order_selesai">
                            <i class="fas fa-check-circle me-1"></i> Order Selesai
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <?php if ($tab == 'list_order'): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Pelanggan</th>
                                    <th>Total Item</th>
                                    <th>Total Bayar</th>
                                    <th>Waktu</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>#INV-2023001</code></td>
                                    <td>Budi Santoso</td>
                                    <td>3 Item</td>
                                    <td class="fw-bold text-primary">Rp 450.000</td>
                                    <td>10:45 WIB</td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-info text-white"><i class="fas fa-eye"></i> Detail</button>
                                        <button class="btn btn-sm btn-success"><i class="fas fa-print"></i> Cetak</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-light-emphasis mb-3"></i>
                        <h5>Riwayat Transaksi Selesai</h5>
                        <p class="text-muted">Menampilkan data penjualan yang sudah lunas hari ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .hover-shadow:hover {
        transform: translateY(-5px);
        transition: all 0.3s ease;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .nav-pills .nav-link {
        color: #6c757d;
        margin-right: 5px;
    }
    .nav-pills .nav-link.active {
        background-color: #0d6efd;
    }
</style>