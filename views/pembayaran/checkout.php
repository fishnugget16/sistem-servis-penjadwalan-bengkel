<?php
/**
 * Checkout pesanan.
 * Variabel controller: $pesanan dan $metodePembayaranList.
 * POST: id_pesanan dan metode_pembayaran; controller menghitung ulang tagihan.
 */
$pageTitle = 'Checkout';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Checkout</h1>
        <p>Pesanan: <?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <p class="fs-5">Estimasi biaya: <strong><?= htmlspecialchars((string) ($pesanan['estimasi_biaya'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></p>
        <form action="?page=pembayaran.checkout" method="POST">
            <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars((string) ($pesanan['id_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="metode_pembayaran">Metode pembayaran</label>
            <select class="form-select mb-3" id="metode_pembayaran" name="metode_pembayaran" required>
                <?php foreach (($metodePembayaranList ?? ['QRIS', 'Transfer', 'E-Wallet', 'Tunai']) as $metode): ?>
                    <option value="<?= htmlspecialchars((string) $metode, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $metode, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit">Konfirmasi pembayaran</button>
        </form>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
