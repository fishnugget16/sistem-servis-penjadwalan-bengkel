<?php
/**
 * ============================================================================
 * FILE: views/pembayaran/checkout.php
 * DESKRIPSI: Halaman Checkout & Pemilihan Metode Pembayaran Pelanggan.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan ringkasan tagihan pesanan (status + total tagihan terformat via
 * formatRupiah()) dalam kartu bersih bergaya reservation-card DESIGN.md, serta
 * form pemilihan metode pembayaran apabila $bisaBayar bernilai true.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PembayaranController::checkout() (controllers/PembayaranController.php)
 * - Variabel dari Controller: $pesanan, $metodeList / $metodePembayaranList, $bisaBayar.
 * - Form POST menuju: /pembayaran/proses -> PembayaranController::prosesBayar()
 * - Memakai helper formatRupiah() dari helpers/auth_helper.php.
 *
 * DAMPAK BILA DIEDIT:
 * - Name input id_pesanan dan metode_bayar harus sesuai dengan yang dibaca
 *   PembayaranController::prosesBayar().
 * ============================================================================
 */
// Set judul halaman.
$pageTitle  = 'Checkout Pembayaran — Servisku';
// Fallback daftar metode pembayaran jika tidak dikirim dari controller.
$metodeList = $metodeList ?? $metodePembayaranList ?? [
    'qris'          => 'QRIS',
    'transfer_bank' => 'Transfer Bank',
    'e_wallet'      => 'E-Wallet',
    'tunai'         => 'Tunai',
];
$metodeDesc = [
    'qris'          => 'Scan instan seluruh aplikasi bank & e-wallet',
    'transfer_bank' => 'Transfer virtual account / rekening resmi',
    'e_wallet'      => 'GoPay, OVO, DANA, atau ShopeePay',
    'tunai'         => 'Bayar langsung saat selesai / di lokasi',
];
$statusLabelMap = [
    'menunggu'       => 'Menunggu',
    'diterima_mitra' => 'Diterima Mitra',
    'mekanik_menuju' => 'Mekanik Menuju',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
];
$stPesanan = (string) ($pesanan['status'] ?? '');
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <!-- Menu navigasi kiri -->
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Checkout Pembayaran</h1>
            <p class="app-page-subtitle">Tinjau total tagihan Anda dan pilih metode pembayaran yang diinginkan.</p>
        </div>

        <div class="app-reservation-card" style="max-width: 38rem;">
            <!-- Ringkasan nomor pesanan & status -->
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3" style="border-bottom: 1px solid var(--color-hairline-soft);">
                <div>
                    <span class="app-stat-label mb-1">Nomor Pesanan</span>
                    <strong class="fs-5 app-num" style="color: var(--color-ink);">#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></strong>
                </div>
                <span class="app-pill app-pill-info"><?= htmlspecialchars($statusLabelMap[$stPesanan] ?? $stPesanan, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <!-- Menampilkan total tagihan resmi dari PESANAN.estimasi_biaya via formatRupiah() -->
            <div class="p-3 rounded-3 mb-4" style="background-color: var(--color-surface-soft); border: 1px solid var(--color-hairline-soft);">
                <span class="app-stat-label mb-1">Total Tagihan</span>
                <span class="app-stat-value"><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></span>
            </div>

            <!-- Jika $bisaBayar false (cek logika di PembayaranController::bisaDibayar()), tampilkan peringatan -->
            <?php if (empty($bisaBayar)): ?>
                <div class="alert alert-warning mb-3">Pesanan ini belum selesai diproses sehingga belum dapat dibayar.</div>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Kembali ke Detail Pesanan</a>
            <?php else: ?>
                <!-- Form pelunasan mengarah ke POST /pembayaran/proses -> PembayaranController::prosesBayar() -->
                <form action="<?= BASE_URL ?>/pembayaran/proses" method="POST">
                    <!-- ID pesanan yang akan dilunasi -->
                    <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
                    <div class="mb-4">
                        <label class="form-label d-block mb-2" for="metode_bayar">Pilih metode pembayaran</label>
                        <!-- Pilihan metode pembayaran sesuai ENUM PEMBAYARAN.metode -->
                        <select class="form-select visually-hidden" id="metode_bayar" name="metode_bayar" required aria-hidden="true" tabindex="-1">
                            <?php foreach ($metodeList as $kode => $label): ?>
                                <option value="<?= htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="row g-2">
                            <?php $firstMetode = true; ?>
                            <?php foreach ($metodeList as $kode => $label): ?>
                                <div class="col-sm-6">
                                    <button type="button" class="app-choice-card w-100 text-start <?= $firstMetode ? 'is-selected' : '' ?>" data-metode-choice="<?= htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="app-icon-circle" style="width: 34px; height: 34px;" aria-hidden="true">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                        </span>
                                        <span>
                                            <span class="d-block fw-semibold small" style="color: var(--color-ink);"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="d-block" style="font-size: 12px; color: var(--color-muted);"><?= htmlspecialchars($metodeDesc[$kode] ?? 'Metode pembayaran resmi', ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                    </button>
                                </div>
                                <?php $firstMetode = false; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary btn-lg-cta flex-grow-1" type="submit">Konfirmasi Pembayaran</button>
                        <a class="btn btn-outline-secondary d-inline-flex align-items-center" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Batal</a>
                    </div>
                </form>
                <script>
                const metodeSelect = document.getElementById('metode_bayar');
                const metodeCards = document.querySelectorAll('[data-metode-choice]');
                metodeCards.forEach(function (card) {
                    card.addEventListener('click', function () {
                        const val = card.getAttribute('data-metode-choice');
                        metodeSelect.value = val;
                        metodeCards.forEach(function (c) {
                            c.classList.toggle('is-selected', c.getAttribute('data-metode-choice') === val);
                        });
                    });
                });
                </script>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
