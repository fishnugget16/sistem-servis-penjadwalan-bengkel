<?php
/**
 * Daftar histori dan status pesanan pelanggan.
 * Variabel controller: $pesananList.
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
            <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Pembayaran</th><th>Estimasi</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($pesananList)): ?>
                <tr><td colspan="7" class="text-muted">Belum ada riwayat pesanan.</td></tr>
            <?php else: ?>
                <?php foreach ($pesananList as $pesanan): ?>
                    <tr>
                        <td>#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['status_pembayaran'] ?? 'belum_bayar'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                        <td><a href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Lacak / detail</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
