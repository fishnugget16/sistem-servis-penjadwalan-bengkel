<?php
/**
 * Ringkasan metrik platform untuk administrator.
 * Variabel controller: $metrik berupa associative array berisi jumlah akun,
 * mitra, pesanan, dan transaksi.
 */
$pageTitle = 'Dashboard Admin';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Dashboard admin</h1>
        <div class="row g-3">
            <?php foreach (($metrik ?? []) as $label => $value): ?>
                <div class="col-sm-6 col-xl-3"><div class="card card-body">
                    <span><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></strong>
                </div></div>
            <?php endforeach; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
