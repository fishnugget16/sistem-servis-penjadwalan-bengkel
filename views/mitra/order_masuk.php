<?php
/**
 * Daftar order menunggu dan order yang sudah diterima mitra.
 * Variabel controller: $pesananList, $pesananDiterima, $mitra.
 */
$pageTitle = 'Pesanan Masuk';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Pesanan menunggu</h1>
        <div class="table-responsive mb-5"><table class="table">
            <thead><tr><th>No.</th><th>Pelanggan</th><th>Jenis</th><th>Jadwal</th><th>Alamat &amp; Keluhan</th><th>Estimasi</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($pesananList)): ?>
                <tr><td colspan="7" class="text-muted">Tidak ada pesanan menunggu.</td></tr>
            <?php else: ?>
                <?php foreach ($pesananList as $pesanan): ?>
                    <tr>
                        <td>#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <div><?= htmlspecialchars((string) ($pesanan['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                            <small class="text-muted"><?= htmlspecialchars((string) ($pesanan['keluhan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                        <td><form action="<?= BASE_URL ?>/mitra/terima-order" method="POST">
                            <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
                            <button class="btn btn-primary btn-sm" type="submit">Terima order</button>
                        </form></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>

        <h2 class="h4">Pesanan diterima bengkel ini</h2>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>No.</th><th>Pelanggan</th><th>Jenis</th><th>Mekanik</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($pesananDiterima)): ?>
                <tr><td colspan="6" class="text-muted">Belum ada pesanan yang diterima.</td></tr>
            <?php else: ?>
                <?php foreach ($pesananDiterima as $order): ?>
                    <tr>
                        <td>#<?= (int) ($order['id_pesanan'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($order['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($order['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($order['nama_mekanik'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($order['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ((int) ($order['jumlah_layanan'] ?? 0) > 0 && empty($order['id_mekanik']) && ($order['status'] ?? '') === 'diterima_mitra'): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/mitra/assign-mekanik?id=<?= (int) ($order['id_pesanan'] ?? 0) ?>">Tugaskan Mekanik</a>
                            <?php elseif ((int) ($order['jumlah_layanan'] ?? 0) === 0 && ($order['status'] ?? '') === 'diterima_mitra'): ?>
                                <form action="<?= BASE_URL ?>/mitra/selesaikan-order" method="POST" class="d-inline">
                                    <input type="hidden" name="id_pesanan" value="<?= (int) ($order['id_pesanan'] ?? 0) ?>">
                                    <button class="btn btn-sm btn-success" type="submit">Selesaikan Order Part</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
