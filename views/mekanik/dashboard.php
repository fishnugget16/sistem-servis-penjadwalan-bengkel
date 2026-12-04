<?php
/**
 * Dashboard mekanik, perubahan status, dan daftar tugas aktif.
 * Variabel controller: $statusMekanik dan $tugasHariIni.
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
        <form action="<?= BASE_URL ?>/mekanik/status" method="POST" class="d-flex gap-2 mb-4">
            <button class="btn btn-outline-success" type="submit" name="status" value="tersedia">Tersedia</button>
            <button class="btn btn-outline-warning" type="submit" name="status" value="bertugas">Bertugas</button>
            <button class="btn btn-outline-secondary" type="submit" name="status" value="nonaktif">Nonaktif</button>
        </form>
        <h2 class="h5">Tugas aktif</h2>
        <ul>
        <?php if (empty($tugasHariIni)): ?>
            <li class="text-muted">Belum ada tugas aktif saat ini.</li>
        <?php else: ?>
            <?php foreach ($tugasHariIni as $tugas): ?>
                <li>
                    #<?= (int) ($tugas['id_pesanan'] ?? 0) ?>
                    — <?= htmlspecialchars((string) ($tugas['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars((string) ($tugas['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
                    <a href="<?= BASE_URL ?>/mekanik/tugas?id=<?= (int) ($tugas['id_pesanan'] ?? 0) ?>">Buka tugas</a>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
        </ul>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
