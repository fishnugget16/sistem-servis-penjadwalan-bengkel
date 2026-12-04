<?php
/**
 * ============================================================================
 * FILE: views/pelanggan/detail_pesanan.php
 * DESKRIPSI: Halaman Nota & Pelacakan Detail Satu Pesanan Pelanggan.
 * ============================================================================
 * CARA KERJA:
 * 1. Menghitung apakah pembayaran sudah 'lunas' ($sudahLunas) atau memenuhi syarat
 *    pembayaran ($bisaBayar) sesuai aturan di PembayaranController::bisaDibayar().
 * 2. Menampilkan tata letak 2-kolom ala listing detail DESIGN.md: rincian order & item
 *    jasa/sparepart di kolom kiri, serta kartu ringkasan biaya & CTA bayar di kolom kanan.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PesananController::detail()
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 * - Tombol mengarah ke: /pembayaran/invoice atau /pembayaran/checkout
 *
 * DAMPAK BILA DIEDIT:
 * - Logika $bisaBayar di baris awal wajib selalu disinkronkan dengan method
 *   PembayaranController::bisaDibayar() (controllers/PembayaranController.php).
 * ============================================================================
 */
$pageTitle = 'Detail Pesanan — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';

$idPesanan   = (int) ($pesanan['id_pesanan'] ?? 0);
$sudahLunas  = ($pesanan['status_pembayaran'] ?? '') === 'lunas';
// Aturan kelayakan bayar (wajib sinkron dengan PembayaranController::bisaDibayar()).
$bisaBayar   = !$sudahLunas && (
    ((int) ($pesanan['jumlah_layanan'] ?? 0) > 0 && ($pesanan['status'] ?? '') === 'selesai')
    || ((int) ($pesanan['jumlah_layanan'] ?? 0) === 0 && in_array($pesanan['status'] ?? '', ['diterima_mitra', 'selesai'], true))
);
$infoMotor = trim(($pesanan['merk_tipe'] ?? '') . ' ' . (!empty($pesanan['plat_nomor']) ? '(' . $pesanan['plat_nomor'] . ')' : ''));
$stPes = (string) ($pesanan['status'] ?? '');
$stPesClass = $stPes === 'selesai' ? 'app-pill-success' : ($stPes === 'dibatalkan' ? 'app-pill-danger' : ($stPes === 'menunggu' ? 'app-pill-warning' : 'app-pill-info'));
$statusLabelMap = [
    'menunggu'       => 'Menunggu',
    'diterima_mitra' => 'Diterima Mitra',
    'mekanik_menuju' => 'Mekanik Menuju',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
];
$hasJasa = (int) ($pesanan['jumlah_layanan'] ?? count($jasaItems ?? [])) > 0;
$stepperStages = $hasJasa
    ? [
        'menunggu'       => 'Menunggu',
        'diterima_mitra' => 'Diterima Mitra',
        'mekanik_menuju' => 'Mekanik Menuju',
        'dikerjakan'     => 'Dikerjakan',
        'selesai'        => 'Selesai',
    ]
    : [
        'menunggu'       => 'Menunggu',
        'diterima_mitra' => 'Diproses Mitra',
        'selesai'        => 'Selesai',
    ];
$stageKeys    = array_keys($stepperStages);
$currentIndex = array_search($stPes, $stageKeys, true);
$totalJasa = 0.0;
foreach (($jasaItems ?? []) as $ji) {
    $totalJasa += (float) ($ji['biaya_layanan'] ?? 0);
}
$totalPart = 0.0;
foreach (($sparepartItems ?? []) as $si) {
    $totalPart += (float) ($si['subtotal'] ?? 0);
}
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="app-page-title">Detail Pesanan #<?= $idPesanan ?></h1>
                <p class="app-page-subtitle">Pantau status pengerjaan, rincian item, dan tagihan pesanan Anda.</p>
            </div>
            <div class="d-flex gap-2">
                <span class="app-pill <?= $stPesClass ?>"><?= htmlspecialchars($statusLabelMap[$stPes] ?? $stPes, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="app-pill <?= $sudahLunas ? 'app-pill-success' : 'app-pill-warning' ?>"><?= $sudahLunas ? 'Lunas' : 'Belum Bayar' ?></span>
            </div>
        </div>

        <!-- Pelacakan tahapan progres pesanan -->
        <?php if ($stPes === 'dibatalkan'): ?>
            <div class="alert alert-danger mb-4">Pesanan ini telah dibatalkan.</div>
        <?php else: ?>
            <div class="card app-card mb-4">
                <div class="app-card-body py-3">
                    <div class="app-stepper">
                        <?php $stepNum = 1; ?>
                        <?php foreach ($stepperStages as $key => $label): ?>
                            <?php
                            $idx = array_search($key, $stageKeys, true);
                            $isDone = $currentIndex !== false && ($idx < $currentIndex || ($stPes === 'selesai' && $idx === $currentIndex));
                            $isCurr = $currentIndex !== false && $idx === $currentIndex && $stPes !== 'selesai';
                            $stepClass = $isDone ? 'is-done' : ($isCurr ? 'is-current' : '');
                            ?>
                            <div class="app-step <?= $stepClass ?>">
                                <span class="app-step-dot"><?= $isDone ? '✓' : $stepNum ?></span>
                                <span class="app-step-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <?php $stepNum++; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Kolom kiri: metadata order, item jasa/sparepart, & catatan mekanik -->
            <div class="col-lg-8">
                <div class="card app-card mb-4">
                    <div class="app-card-body">
                        <h2 class="app-section-title">Informasi Pesanan</h2>
                        <dl class="row app-dl-grid">
                            <dt class="col-sm-4">Motor</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($infoMotor !== '' ? $infoMotor : 'Tanpa Unit Motor', ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Alamat</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($pesanan['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Keluhan</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) (($pesanan['keluhan'] ?? '') !== '' ? $pesanan['keluhan'] : '-'), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Jadwal</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Bengkel Mitra</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($pesanan['nama_bengkel'] ?? 'Belum Ditentukan'), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Mekanik</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($pesanan['nama_mekanik'] ?? 'Belum Ditugaskan'), ENT_QUOTES, 'UTF-8') ?></dd>
                        </dl>
                    </div>
                </div>

                <!-- Rincian item jasa jika pesanan mencakup layanan servis -->
                <?php if (!empty($jasaItems)): ?>
                    <div class="card app-card mb-4">
                        <div class="app-card-body">
                            <h2 class="app-section-title">Item Jasa Servis</h2>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($jasaItems as $item): ?>
                                    <li class="d-flex justify-content-between py-2" style="border-bottom: 1px solid var(--color-hairline-soft);">
                                        <span><?= htmlspecialchars((string) ($item['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        <strong class="app-num" style="color: var(--color-ink);"><?= formatRupiah($item['biaya_layanan'] ?? 0) ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Rincian item sparepart jika pesanan mencakup suku cadang -->
                <?php if (!empty($sparepartItems)): ?>
                    <div class="card app-card mb-4">
                        <div class="app-card-body">
                            <h2 class="app-section-title">Item Sparepart</h2>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($sparepartItems as $item): ?>
                                    <li class="d-flex justify-content-between py-2" style="border-bottom: 1px solid var(--color-hairline-soft);">
                                        <span><?= htmlspecialchars((string) ($item['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) ($item['jumlah'] ?? 0) ?></span>
                                        <strong class="app-num" style="color: var(--color-ink);"><?= formatRupiah($item['subtotal'] ?? 0) ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Catatan laporan mekanik -->
                <div class="card app-card">
                    <div class="app-card-body">
                        <h2 class="app-section-title">Catatan Mekanik</h2>
                        <p class="mb-0"><?= nl2br(htmlspecialchars((string) (($catatanMekanik ?? '') !== '' ? $catatanMekanik : '-'), ENT_QUOTES, 'UTF-8')) ?></p>
                    </div>
                </div>
            </div>

            <!-- Kolom kanan: kartu ringkasan tagihan & tombol pembayaran (reservation-card DESIGN.md) -->
            <div class="col-lg-4">
                <div class="app-reservation-card app-sticky-rail">
                    <span class="app-stat-label">Estimasi Total Biaya</span>
                    <div class="app-stat-value mb-3"><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></div>

                    <div class="small mb-4 pt-3" style="border-top: 1px solid var(--color-hairline-soft);">
                        <div class="d-flex justify-content-between mb-2">
                            <span style="color: var(--color-muted);">Subtotal Jasa</span>
                            <span class="fw-medium app-num" style="color: var(--color-ink);"><?= formatRupiah($totalJasa) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span style="color: var(--color-muted);">Subtotal Sparepart</span>
                            <span class="fw-medium app-num" style="color: var(--color-ink);"><?= formatRupiah($totalPart) ?></span>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <?php if ($sudahLunas): ?>
                            <a class="btn btn-success btn-lg-cta" href="<?= BASE_URL ?>/pembayaran/invoice?id=<?= $idPesanan ?>">Lihat Invoice</a>
                        <?php elseif ($bisaBayar): ?>
                            <a class="btn btn-primary btn-lg-cta" href="<?= BASE_URL ?>/pembayaran/checkout?id=<?= $idPesanan ?>">Bayar Sekarang</a>
                        <?php endif; ?>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/riwayat">Kembali ke Riwayat</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
