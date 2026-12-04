<?php
/**
 * Dashboard mekanik, perubahan status, dan daftar tugas hari ini.
 * Variabel controller: $statusMekanik dan $tugasHariIni.
 * POST untuk status: status dengan nilai tersedia atau bertugas.
 */
$pageTitle = 'Dashboard Mekanik';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Dashboard mekanik</h1>
        <p>Status saat ini: <strong><?= htmlspecialchars((string) ($statusMekanik ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></p>
        <form action="?page=mekanik.dashboard" method="POST" class="d-flex gap-2 mb-4">
            <button class="btn btn-outline-success" type="submit" name="status" value="tersedia">Tersedia</button>
            <button class="btn btn-outline-warning" type="submit" name="status" value="bertugas">Bertugas</button>
        </form>
        <h2 class="h5">Tugas hari ini</h2>
        <ul><?php foreach (($tugasHariIni ?? []) as $tugas): ?>
            <li>
                <?= htmlspecialchars((string) ($tugas['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                — <?= htmlspecialchars((string) ($tugas['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                <a href="?page=mekanik.detail_tugas&id=<?= urlencode((string) ($tugas['id_pesanan'] ?? '')) ?>">Buka tugas</a>
            </li>
        <?php endforeach; ?></ul>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
