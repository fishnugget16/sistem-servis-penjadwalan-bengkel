<?php
/**
 * Ringkasan operasional mitra.
 * Variabel controller: $statistik (key order_masuk/berjalan/selesai) dan $mekanikList.
 */
$pageTitle = 'Dashboard Mitra';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Dashboard mitra bengkel</h1>
        <div class="row g-3">
            <?php foreach (['order_masuk' => 'Order masuk', 'berjalan' => 'Sedang berjalan', 'selesai' => 'Selesai'] as $key => $label): ?>
                <div class="col-md-4"><div class="card card-body"><span><?= $label ?></span><strong><?= (int) ($statistik[$key] ?? 0) ?></strong></div></div>
            <?php endforeach; ?>
        </div>
        <h2 class="h5 mt-4">Status mekanik</h2>
        <ul><?php foreach (($mekanikList ?? []) as $mekanik): ?>
            <li><?= htmlspecialchars((string) ($mekanik['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars((string) ($mekanik['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?></ul>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
