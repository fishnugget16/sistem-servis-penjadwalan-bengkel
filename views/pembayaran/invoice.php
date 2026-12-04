<?php
/**
 * Bukti pembayaran lunas.
 * Variabel controller: $pesanan, $invoice.
 */
$pageTitle = 'Invoice Pembayaran';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <section class="card card-body">
            <h1 class="h3">Bukti pembayaran</h1>
            <p class="text-success fw-bold">LUNAS</p>
            <dl class="row">
                <dt class="col-sm-4">No. pesanan</dt><dd class="col-sm-8">#<?= (int) ($invoice['id_pesanan'] ?? $pesanan['id_pesanan'] ?? 0) ?></dd>
                <dt class="col-sm-4">Metode pembayaran</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['metode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Total dibayar</dt><dd class="col-sm-8"><?= formatRupiah($invoice['total'] ?? 0) ?></dd>
                <dt class="col-sm-4">Waktu bayar</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['waktu_bayar'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary" type="button" onclick="window.print()">Cetak invoice</button>
                <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($invoice['id_pesanan'] ?? $pesanan['id_pesanan'] ?? 0) ?>">Kembali ke Detail</a>
            </div>
        </section>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
