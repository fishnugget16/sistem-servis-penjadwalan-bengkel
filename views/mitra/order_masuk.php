<?php
/**
 * Daftar order menunggu dan form penerimaan.
 * Variabel controller: $pesananList hanya order menunggu untuk mitra aktif.
 * POST menerima id_pesanan dan aksi=terima.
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
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Keluhan</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($pesananList ?? []) as $pesanan): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($pesanan['keluhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><form action="?page=mitra.order_masuk" method="POST">
                        <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars((string) ($pesanan['id_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-primary btn-sm" name="aksi" value="terima" type="submit">Terima order</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
