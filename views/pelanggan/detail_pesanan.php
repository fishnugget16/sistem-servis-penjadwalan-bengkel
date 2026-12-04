<?php
/**
 * Nota pesanan pelanggan: informasi order, item, dan catatan mekanik.
 * Variabel controller: $pesanan, $jasaItems, $sparepartItems, $catatanMekanik.
 */
$pageTitle = 'Detail Pesanan';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Detail pesanan <?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
        <dl class="row">
            <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Motor</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Keluhan</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['keluhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Jadwal</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <h2 class="h5">Item jasa</h2>
        <ul><?php foreach (($jasaItems ?? []) as $item): ?>
            <li><?= htmlspecialchars((string) ($item['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars((string) ($item['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?></ul>
        <h2 class="h5">Item sparepart</h2>
        <ul><?php foreach (($sparepartItems ?? []) as $item): ?>
            <li><?= htmlspecialchars((string) ($item['nama_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?> × <?= (int) ($item['jumlah'] ?? 0) ?> — <?= htmlspecialchars((string) ($item['subtotal'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?></ul>
        <h2 class="h5">Catatan mekanik</h2>
        <p><?= nl2br(htmlspecialchars((string) ($catatanMekanik ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
        <p class="fw-bold">Estimasi biaya: <?= htmlspecialchars((string) ($pesanan['estimasi_biaya'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
