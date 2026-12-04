<?php
/**
 * Laporan transaksi dari view v_ringkasan_pesanan.
 * Variabel controller: $laporanList / $transaksiList, $filter, $kategoriTerpilih.
 */
$pageTitle        = 'Laporan Transaksi';
$filter           = $filter ?? [];
$transaksiList    = $transaksiList ?? $laporanList ?? [];
$kategoriTerpilih = $kategoriTerpilih ?? ($filter['kategori_transaksi'] ?? '');
$statusTerpilih   = $filter['status'] ?? '';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Laporan transaksi</h1>
        <form action="<?= BASE_URL ?>/admin/laporan" method="GET" class="row g-2 mb-3">
            <div class="col-auto">
                <label class="visually-hidden" for="tanggal_dari">Tanggal dari</label>
                <input class="form-control" id="tanggal_dari" name="tanggal_dari" type="date" value="<?= htmlspecialchars((string) ($filter['tanggal_dari'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-auto">
                <label class="visually-hidden" for="tanggal_sampai">Tanggal sampai</label>
                <input class="form-control" id="tanggal_sampai" name="tanggal_sampai" type="date" value="<?= htmlspecialchars((string) ($filter['tanggal_sampai'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-auto">
                <label class="visually-hidden" for="kategori_transaksi">Kategori transaksi</label>
                <select class="form-select" id="kategori_transaksi" name="kategori_transaksi">
                    <option value="">Semua kategori</option>
                    <?php foreach (['Hanya Jasa', 'Jasa + Sparepart', 'Hanya Sparepart'] as $kat): ?>
                        <option value="<?= $kat ?>" <?= $kategoriTerpilih === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="visually-hidden" for="status">Status pesanan</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach (['menunggu', 'diterima_mitra', 'mekanik_menuju', 'dikerjakan', 'selesai', 'dibatalkan'] as $st): ?>
                        <option value="<?= $st ?>" <?= $statusTerpilih === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit">Filter</button></div>
        </form>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>No.</th><th>Pelanggan</th><th>Bengkel Mitra</th><th>Kategori</th><th>Status</th><th>Total Jasa</th><th>Total Part</th><th>Grand Total</th></tr></thead>
            <tbody>
            <?php if (empty($transaksiList)): ?>
                <tr><td colspan="8" class="text-muted">Tidak ada data transaksi.</td></tr>
            <?php else: ?>
                <?php foreach ($transaksiList as $transaksi): ?>
                    <tr>
                        <td>#<?= (int) ($transaksi['id_pesanan'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string) ($transaksi['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($transaksi['nama_bengkel'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($transaksi['kategori_transaksi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($transaksi['status_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= formatRupiah($transaksi['total_biaya_jasa'] ?? 0) ?></td>
                        <td><?= formatRupiah($transaksi['total_biaya_sparepart'] ?? 0) ?></td>
                        <td><strong><?= formatRupiah($transaksi['grand_total'] ?? 0) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
