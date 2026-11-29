<?php
/**
 * Laporan transaksi yang datanya disiapkan controller dari v_ringkasan_pesanan.
 * Variabel controller: $transaksiList dan $kategoriTerpilih.
 * Filter GET: kategori_transaksi; view tidak menjalankan query ke database.
 */
$pageTitle = 'Laporan Transaksi';
$kategoriTerpilih = $kategoriTerpilih ?? '';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Laporan transaksi</h1>
        <form action="?page=admin.laporan_transaksi" method="GET" class="row g-2 mb-3">
            <input type="hidden" name="page" value="admin.laporan_transaksi">
            <div class="col-auto">
                <label class="visually-hidden" for="kategori_transaksi">Kategori transaksi</label>
                <select class="form-select" id="kategori_transaksi" name="kategori_transaksi">
                    <option value="">Semua kategori</option>
                    <?php foreach (['jasa' => 'Jasa', 'jasa_sparepart' => 'Jasa + Sparepart', 'sparepart' => 'Sparepart'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $kategoriTerpilih === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit">Filter</button></div>
        </form>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Mitra</th><th>Kategori</th><th>Status</th><th>Total</th></tr></thead>
            <tbody><?php foreach (($transaksiList ?? []) as $transaksi): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($transaksi['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($transaksi['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($transaksi['nama_mitra'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($transaksi['kategori_transaksi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($transaksi['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($transaksi['total'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
