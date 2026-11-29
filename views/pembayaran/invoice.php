<?php
/**
 * Bukti pembayaran lunas.
 * Variabel controller: $invoice dengan kode_pesanan, metode_pembayaran,
 * total_bayar, dan waktu_bayar. Controller memastikan invoice telah lunas.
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
                <dt class="col-sm-4">Kode pesanan</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Metode pembayaran</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['metode_pembayaran'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Total dibayar</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['total_bayar'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Waktu bayar</dt><dd class="col-sm-8"><?= htmlspecialchars((string) ($invoice['waktu_bayar'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
            <button class="btn btn-outline-secondary align-self-start" type="button" onclick="window.print()">Cetak invoice</button>
        </section>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
