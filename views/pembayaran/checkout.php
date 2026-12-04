<?php
/**
 * Checkout pesanan.
 * Variabel controller: $pesanan, $metodeList, $bisaBayar.
 */
$pageTitle  = 'Checkout';
$metodeList = $metodeList ?? $metodePembayaranList ?? [
    'qris'          => 'QRIS',
    'transfer_bank' => 'Transfer Bank',
    'e_wallet'      => 'E-Wallet',
    'tunai'         => 'Tunai',
];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Checkout</h1>
        <p>Pesanan: <strong>#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></strong> (Status: <?= htmlspecialchars((string) ($pesanan['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</p>
        <p class="fs-5">Total Tagihan: <strong><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></strong></p>

        <?php if (empty($bisaBayar)): ?>
            <div class="alert alert-warning">Pesanan ini belum selesai diproses sehingga belum dapat dibayar.</div>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Kembali ke Detail Pesanan</a>
        <?php else: ?>
            <form action="<?= BASE_URL ?>/pembayaran/proses" method="POST">
                <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
                <label class="form-label" for="metode_bayar">Metode pembayaran</label>
                <select class="form-select mb-3" id="metode_bayar" name="metode_bayar" required>
                    <?php foreach ($metodeList as $kode => $label): ?>
                        <option value="<?= htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Konfirmasi pembayaran</button>
            </form>
        <?php endif; ?>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
