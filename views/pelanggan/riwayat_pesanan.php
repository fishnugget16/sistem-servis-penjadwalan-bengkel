<?php
/**
 * Daftar histori dan status pesanan pelanggan.
 * Variabel controller: $pesananList berupa daftar pesanan milik pelanggan aktif.
 */
$pageTitle = 'Riwayat Pesanan';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Riwayat pesanan</h1>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>Kode</th><th>Tanggal</th><th>Status</th><th>Estimasi</th><th></th></tr></thead>
            <tbody>
            <?php foreach (($pesananList ?? []) as $pesanan): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['estimasi_biaya'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><a href="?page=pelanggan.detail_pesanan&id=<?= urlencode((string) ($pesanan['id_pesanan'] ?? '')) ?>">Lacak/detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
