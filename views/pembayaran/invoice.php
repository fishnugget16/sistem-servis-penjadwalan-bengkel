<?php
/**
 * ============================================================================
 * FILE: views/pembayaran/invoice.php
 * DESKRIPSI: Halaman Bukti Pembayaran Lunas (Invoice Pelanggan).
 * ============================================================================
 * CARA KERJA:
 * Menampilkan bukti pembayaran lunas dalam kartu nota rapi (.app-card + .app-dl-grid),
 * dilengkapi badge pill LUNAS, nominal formatRupiah(), tombol cetak window.print(),
 * dan aturan @media print (di app.css) agar navbar/sidebar/tombol disembunyikan saat dicetak.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PembayaranController::invoice() (controllers/PembayaranController.php)
 * - Variabel dari Controller: $pesanan dan $invoice (hasil PembayaranModel::getByPesanan()).
 * - Memakai helper formatRupiah() dari helpers/auth_helper.php.
 * ============================================================================
 */
$pageTitle = 'Invoice Pembayaran — Servisku';
$metodeLabelMap = [
    'qris'          => 'QRIS',
    'transfer_bank' => 'Transfer Bank',
    'e_wallet'      => 'E-Wallet',
    'tunai'         => 'Tunai',
];
$metodeKode = (string) ($invoice['metode'] ?? '');
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <section class="app-reservation-card" style="max-width: 38rem;">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-4 pb-3" style="border-bottom: 1px solid var(--color-hairline-soft);">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="app-brand-icon" style="width: 28px; height: 28px;" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                            </svg>
                        </span>
                        <span class="fw-bold small" style="color: var(--color-primary);">Servisku Official Receipt</span>
                    </div>
                    <h1 class="app-page-title mb-1">Bukti Pembayaran</h1>
                    <p class="app-page-subtitle">Invoice resmi transaksi layanan &amp; suku cadang Servisku</p>
                </div>
                <!-- Penanda status pembayaran sudah LUNAS -->
                <span class="app-pill app-pill-success">LUNAS</span>
            </div>

            <!-- Daftar definisi rincian transaksi pembayaran dari tabel PEMBAYARAN -->
            <dl class="row app-dl-grid mb-4">
                <dt class="col-sm-4">No. pesanan</dt>
                <dd class="col-sm-8 app-num">#<?= (int) ($invoice['id_pesanan'] ?? $pesanan['id_pesanan'] ?? 0) ?></dd>
                <dt class="col-sm-4">Metode pembayaran</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($metodeLabelMap[$metodeKode] ?? $metodeKode, ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Total dibayar</dt>
                <dd class="col-sm-8 fw-bold fs-5 app-num"><?= formatRupiah($invoice['total'] ?? 0) ?></dd>
                <dt class="col-sm-4">Waktu bayar</dt>
                <dd class="col-sm-8 app-num"><?= htmlspecialchars((string) ($invoice['waktu_bayar'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>

            <div class="d-flex flex-wrap gap-2 no-print">
                <!-- Tombol cetak halaman browser langsung via JavaScript window.print() -->
                <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" onclick="window.print()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Cetak Invoice</span>
                </button>
                <!-- Tautan balik ke halaman detail pesanan -->
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($invoice['id_pesanan'] ?? $pesanan['id_pesanan'] ?? 0) ?>">Kembali ke Detail</a>
            </div>
        </section>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
