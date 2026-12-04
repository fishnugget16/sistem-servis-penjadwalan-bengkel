<?php
/**
 * Ringkasan pelanggan.
 * Variabel controller: $pelanggan (array), $jumlahMotor (angka), $pesananAktifList (array).
 */
$pageTitle = 'Dashboard Pelanggan';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 mb-0">Dashboard Pelanggan</h1>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/pesanan/create">+ Buat Pesanan</a>
        </div>
        <p>Halo, <?= htmlspecialchars((string) ($pelanggan['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</p>
        <div class="row g-3 mb-4">
            <div class="col-sm-6"><div class="card card-body"><span>Unit motor</span><strong><?= (int) ($jumlahMotor ?? 0) ?></strong></div></div>
            <div class="col-sm-6"><div class="card card-body"><span>Pesanan aktif</span><strong><?= count($pesananAktifList ?? []) ?></strong></div></div>
        </div>
        <h2 class="h5">Pesanan aktif</h2>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>No. Pesanan</th><th>Jenis</th><th>Status</th><th>Jadwal</th><th>Estimasi</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($pesananAktifList)): ?>
                <tr><td colspan="6" class="text-muted">Belum ada pesanan aktif.</td></tr>
            <?php else: ?>
                <?php foreach ($pesananAktifList as $pesanan): ?>
                    <tr>
                        <td>#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                        <td><a href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
