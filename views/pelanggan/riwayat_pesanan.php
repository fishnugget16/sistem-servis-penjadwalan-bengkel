<?php
/**
 * ============================================================================
 * FILE: views/pelanggan/riwayat_pesanan.php
 * DESKRIPSI: Halaman Daftar Riwayat & Status Pesanan Pelanggan.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan seluruh histori pesanan pelanggan ($pesananList) di dalam .app-table-card
 * meliputi nomor order, tanggal dibuat, jenis_pesanan, pill status pesanan, pill status
 * pembayaran, estimasi biaya (formatRupiah), dan tombol ke halaman detail pesanan.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PesananController::riwayat()
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 * ============================================================================
 */
$pageTitle = 'Riwayat Pesanan — Servisku';
$statusLabelMap = [
    'menunggu'       => 'Menunggu',
    'diterima_mitra' => 'Diterima Mitra',
    'mekanik_menuju' => 'Mekanik Menuju',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
];
$payLabelMap = [
    'lunas'       => 'Lunas',
    'belum_bayar' => 'Belum Bayar',
];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="app-page-title">Riwayat Pesanan</h1>
                <p class="app-page-subtitle">Daftar seluruh transaksi jasa dan pembelian sparepart Anda.</p>
            </div>
            <a class="btn btn-primary btn-pill" href="<?= BASE_URL ?>/pesanan/create">+ Buat Pesanan</a>
        </div>

        <div class="app-table-card">
            <?php if (empty($pesananList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada riwayat pesanan</p>
                    <p class="app-empty-desc mb-3">Pesanan jasa servis dan pembelian suku cadang Anda akan muncul di sini.</p>
                    <a class="btn btn-primary btn-sm btn-pill" href="<?= BASE_URL ?>/pesanan/create">+ Buat Pesanan Baru</a>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Pembayaran</th><th>Estimasi</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pesananList as $pesanan): ?>
                        <?php
                        $stRiw = (string) ($pesanan['status'] ?? '');
                        $stRiwClass = $stRiw === 'selesai' ? 'app-pill-success' : ($stRiw === 'dibatalkan' ? 'app-pill-danger' : ($stRiw === 'menunggu' ? 'app-pill-warning' : 'app-pill-info'));
                        $stPay = (string) ($pesanan['status_pembayaran'] ?? 'belum_bayar');
                        $stPayClass = $stPay === 'lunas' ? 'app-pill-success' : 'app-pill-warning';
                        ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                            <td><?= htmlspecialchars((string) ($pesanan['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill app-pill-primary"><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="app-pill <?= $stRiwClass ?>"><?= htmlspecialchars($statusLabelMap[$stRiw] ?? $stRiw, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="app-pill <?= $stPayClass ?>"><?= htmlspecialchars($payLabelMap[$stPay] ?? $stPay, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="fw-semibold app-num"><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                            <!-- Tautan menuju PesananController::detail() -->
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Lacak / Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
