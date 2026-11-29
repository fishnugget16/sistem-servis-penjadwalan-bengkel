<?php
/**
 * Ringkasan pelanggan.
 * Variabel controller: $pelanggan (array), $jumlahMotor (angka),
 * dan $pesananAktifList (array baris pesanan).
 */
$pageTitle = 'Dashboard Pelanggan';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Dashboard Pelanggan</h1>
        <p>Halo, <?= htmlspecialchars((string) ($pelanggan['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</p>
        <div class="row g-3 mb-4">
            <div class="col-sm-6"><div class="card card-body"><span>Unit motor</span><strong><?= (int) ($jumlahMotor ?? 0) ?></strong></div></div>
            <div class="col-sm-6"><div class="card card-body"><span>Pesanan aktif</span><strong><?= count($pesananAktifList ?? []) ?></strong></div></div>
        </div>
        <h2 class="h5">Pesanan aktif</h2>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>No. pesanan</th><th>Status</th><th>Jadwal</th><th></th></tr></thead>
            <tbody>
            <?php foreach (($pesananAktifList ?? []) as $pesanan): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><a href="?page=pelanggan.detail_pesanan&id=<?= urlencode((string) ($pesanan['id_pesanan'] ?? '')) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
