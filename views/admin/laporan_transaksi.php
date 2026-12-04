<?php
/**
 * ============================================================================
 * FILE: views/admin/laporan_transaksi.php
 * DESKRIPSI: Halaman Laporan Transaksi Admin dari View SQL 'v_ringkasan_pesanan'.
 * ============================================================================
 * CARA KERJA:
 * 1. Menampilkan kartu filter metode GET (tanggal_dari, tanggal_sampai,
 *    kategori_transaksi, status) ke rute /admin/laporan.
 * 2. Menampilkan tabel hasil query dari View v_ringkasan_pesanan
 *    yang disiapkan oleh PembayaranModel::getLaporanRingkasan().
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PembayaranController::laporanAdmin()
 * - Memakai helper formatRupiah() dari helpers/auth_helper.php
 *
 * DAMPAK BILA DIEDIT:
 * - Nilai opsi <select name="kategori_transaksi"> ('Hanya Jasa', 'Jasa + Sparepart', 'Hanya Sparepart')
 *   harus cocok dengan PembayaranModel::KATEGORI_VIEW_MAP dan output View v_ringkasan_pesanan.
 * - Nilai opsi <select name="status"> harus cocok dengan PembayaranModel::STATUS_PESANAN.
 * ============================================================================
 */
$pageTitle        = 'Laporan Transaksi — Servisku';
$filter           = $filter ?? [];
$transaksiList    = $transaksiList ?? $laporanList ?? [];
$kategoriTerpilih = $kategoriTerpilih ?? ($filter['kategori_transaksi'] ?? '');
$statusTerpilih   = $filter['status'] ?? '';
$statusLabelMap   = [
    'menunggu'       => 'Menunggu',
    'diterima_mitra' => 'Diterima Mitra',
    'mekanik_menuju' => 'Mekanik Menuju',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
];
$sumJasa  = 0.0;
$sumPart  = 0.0;
$sumGrand = 0.0;
foreach ($transaksiList as $tr) {
    $sumJasa  += (float) ($tr['total_biaya_jasa'] ?? 0);
    $sumPart  += (float) ($tr['total_biaya_sparepart'] ?? 0);
    $sumGrand += (float) ($tr['grand_total'] ?? 0);
}
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Laporan Transaksi</h1>
            <p class="app-page-subtitle">Ringkasan seluruh pesanan berdasarkan rentang tanggal, kategori transaksi, dan status pengerjaan.</p>
        </div>

        <!-- Form filter metode GET menuju PembayaranController::laporanAdmin() -->
        <form action="<?= BASE_URL ?>/admin/laporan" method="GET" class="card app-card mb-4">
            <div class="app-card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label" for="tanggal_dari">Tanggal dari</label>
                        <input class="form-control" id="tanggal_dari" name="tanggal_dari" type="date" value="<?= htmlspecialchars((string) ($filter['tanggal_dari'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label" for="tanggal_sampai">Tanggal sampai</label>
                        <input class="form-control" id="tanggal_sampai" name="tanggal_sampai" type="date" value="<?= htmlspecialchars((string) ($filter['tanggal_sampai'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="kategori_transaksi">Kategori transaksi</label>
                        <select class="form-select" id="kategori_transaksi" name="kategori_transaksi">
                            <option value="">Semua kategori</option>
                            <?php foreach (['Hanya Jasa', 'Jasa + Sparepart', 'Hanya Sparepart'] as $kat): ?>
                                <option value="<?= $kat ?>" <?= $kategoriTerpilih === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="status">Status pesanan</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua status</option>
                            <?php foreach (['menunggu', 'diterima_mitra', 'mekanik_menuju', 'dikerjakan', 'selesai', 'dibatalkan'] as $st): ?>
                                <option value="<?= $st ?>" <?= $statusTerpilih === $st ? 'selected' : '' ?>><?= htmlspecialchars($statusLabelMap[$st] ?? $st, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button class="btn btn-primary w-100" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary d-inline-flex align-items-center" href="<?= BASE_URL ?>/admin/laporan">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <!-- Strip ringkasan nilai transaksi hasil filter -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="app-stat-card">
                    <span class="app-stat-label">Jumlah Transaksi</span>
                    <strong class="app-stat-value"><?= count($transaksiList) ?></strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="app-stat-card">
                    <span class="app-stat-label">Akumulasi Jasa &amp; Part</span>
                    <strong class="app-stat-value fs-4"><?= formatRupiah($sumJasa) ?> <span class="fw-normal fs-6" style="color: var(--color-muted);">/ <?= formatRupiah($sumPart) ?></span></strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="app-stat-card">
                    <span class="app-stat-label">Total Nilai Transaksi</span>
                    <strong class="app-stat-value fs-3"><?= formatRupiah($sumGrand) ?></strong>
                </div>
            </div>
        </div>

        <!-- Tabel laporan ringkasan pesanan dari SQL View v_ringkasan_pesanan -->
        <div class="app-table-card">
            <?php if (empty($transaksiList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Tidak ada data transaksi yang cocok</p>
                    <p class="app-empty-desc">Ubah rentang tanggal atau reset filter untuk melihat seluruh transaksi.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No.</th><th>Pelanggan</th><th>Bengkel Mitra</th><th>Kategori</th><th>Status</th><th>Total Jasa</th><th>Total Part</th><th>Grand Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($transaksiList as $transaksi): ?>
                        <?php
                        $stLap = (string) ($transaksi['status_pesanan'] ?? '');
                        $stLapClass = $stLap === 'selesai' ? 'app-pill-success' : ($stLap === 'dibatalkan' ? 'app-pill-danger' : ($stLap === 'menunggu' ? 'app-pill-warning' : 'app-pill-info'));
                        ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($transaksi['id_pesanan'] ?? 0) ?></td>
                            <td><?= htmlspecialchars((string) ($transaksi['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) (($transaksi['nama_bengkel'] ?? '') !== '' ? $transaksi['nama_bengkel'] : '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill app-pill-primary"><?= htmlspecialchars((string) ($transaksi['kategori_transaksi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="app-pill <?= $stLapClass ?>"><?= htmlspecialchars($statusLabelMap[$stLap] ?? $stLap, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="app-num"><?= formatRupiah($transaksi['total_biaya_jasa'] ?? 0) ?></td>
                            <td class="app-num"><?= formatRupiah($transaksi['total_biaya_sparepart'] ?? 0) ?></td>
                            <td class="app-num"><strong style="color: var(--color-ink);"><?= formatRupiah($transaksi['grand_total'] ?? 0) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
