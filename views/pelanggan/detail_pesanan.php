<?php
/**
 * Nota pesanan pelanggan: informasi order, item, catatan mekanik, dan tombol pembayaran.
 * Variabel controller: $pesanan, $jasaItems, $sparepartItems, $catatanMekanik.
 */
$pageTitle = 'Detail Pesanan';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';

$idPesanan   = (int) ($pesanan['id_pesanan'] ?? 0);
$sudahLunas  = ($pesanan['status_pembayaran'] ?? '') === 'lunas';
$bisaBayar   = !$sudahLunas && (
    ((int) ($pesanan['jumlah_layanan'] ?? 0) > 0 && ($pesanan['status'] ?? '') === 'selesai')
    || ((int) ($pesanan['jumlah_layanan'] ?? 0) === 0 && in_array($pesanan['status'] ?? '', ['diterima_mitra', 'selesai'], true))
);
$infoMotor = trim(($pesanan['merk_tipe'] ?? '') . ' ' . (!empty($pesanan['plat_nomor']) ? '(' . $pesanan['plat_nomor'] . ')' : ''));
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Detail pesanan #<?= $idPesanan ?></h1>
        <dl class="row">
            <dt class="col-sm-3">Status Pesanan</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Status Pembayaran</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['status_pembayaran'] ?? 'belum_bayar'), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Motor</dt><dd class="col-sm-9"><?= htmlspecialchars($infoMotor !== '' ? $infoMotor : 'Tanpa Unit Motor', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Keluhan</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['keluhan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Jadwal</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Bengkel Mitra</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['nama_bengkel'] ?? 'Belum Ditentukan'), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Mekanik</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['nama_mekanik'] ?? 'Belum Ditugaskan'), ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>

        <?php if (!empty($jasaItems)): ?>
            <h2 class="h5">Item jasa</h2>
            <ul><?php foreach ($jasaItems as $item): ?>
                <li><?= htmlspecialchars((string) ($item['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= formatRupiah($item['biaya_layanan'] ?? 0) ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>

        <?php if (!empty($sparepartItems)): ?>
            <h2 class="h5">Item sparepart</h2>
            <ul><?php foreach ($sparepartItems as $item): ?>
                <li><?= htmlspecialchars((string) ($item['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?> &times; <?= (int) ($item['jumlah'] ?? 0) ?> — <?= formatRupiah($item['subtotal'] ?? 0) ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>

        <h2 class="h5">Catatan mekanik</h2>
        <p><?= nl2br(htmlspecialchars((string) (($catatanMekanik ?? '') !== '' ? $catatanMekanik : '-'), ENT_QUOTES, 'UTF-8')) ?></p>
        <p class="fw-bold fs-5">Estimasi biaya: <?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></p>

        <div class="d-flex gap-2">
            <?php if ($sudahLunas): ?>
                <a class="btn btn-success" href="<?= BASE_URL ?>/pembayaran/invoice?id=<?= $idPesanan ?>">Lihat Invoice</a>
            <?php elseif ($bisaBayar): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/pembayaran/checkout?id=<?= $idPesanan ?>">Bayar Sekarang</a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/riwayat">Kembali</a>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
