<?php
/**
 * ============================================================================
 * FILE: views/mitra/order_masuk.php
 * DESKRIPSI: Halaman Daftar Order Menunggu & Order Diterima Bengkel Mitra.
 * ============================================================================
 * CARA KERJA:
 * 1. Tabel atas ($pesananList): menampilkan seluruh pesanan berstatus 'menunggu' dengan
 *    tombol Terima Order (POST /mitra/terima-order -> MitraController::terimaOrder()).
 * 2. Tabel bawah ($pesananDiterima): menampilkan order milik mitra ini beserta aksi kondisional:
 *    - Jika ada item jasa & belum ada mekanik & status 'diterima_mitra': link ke /mitra/assign-mekanik?id=ID.
 *    - Jika 0 item jasa (Hanya Sparepart) & status 'diterima_mitra': form POST /mitra/selesaikan-order.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: MitraController::orderMasuk()
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 * ============================================================================
 */
$pageTitle = 'Pesanan Masuk — Servisku';
$statusLabelMap = [
    'menunggu'       => 'Menunggu',
    'diterima_mitra' => 'Diterima Mitra',
    'mekanik_menuju' => 'Mekanik Menuju',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
    'dibatalkan'     => 'Dibatalkan',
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
                <h1 class="app-page-title">Pesanan Menunggu</h1>
                <p class="app-page-subtitle">Klaim pesanan baru dari pelanggan sebelum ditugaskan ke mekanik bengkel Anda.</p>
            </div>
            <span class="app-pill app-pill-warning"><?= count($pesananList ?? []) ?> Menunggu</span>
        </div>

        <!-- Tabel order baru berstatus 'menunggu' yang bisa diklaim mitra -->
        <div class="app-table-card mb-5">
            <?php if (empty($pesananList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Tidak ada pesanan menunggu saat ini</p>
                    <p class="app-empty-desc">Pesanan baru dari pelanggan akan otomatis tampil di daftar ini untuk diklaim.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No.</th><th>Pelanggan</th><th>Jenis</th><th>Jadwal</th><th>Alamat &amp; Keluhan</th><th>Estimasi</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($pesananList as $pesanan): ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($pesanan['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill app-pill-primary"><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div><?= htmlspecialchars((string) ($pesanan['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= htmlspecialchars((string) ($pesanan['keluhan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td class="fw-semibold app-num"><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                            <!-- Form klaim order menuju MitraController::terimaOrder() -->
                            <td><form action="<?= BASE_URL ?>/mitra/terima-order" method="POST">
                                <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
                                <button class="btn btn-primary btn-sm" type="submit">Terima Order</button>
                            </form></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="app-section-title mb-0">Pesanan Diterima Bengkel Ini</h2>
            <span class="app-pill"><?= count($pesananDiterima ?? []) ?> Total</span>
        </div>
        <!-- Tabel order yang sudah diterima mitra -->
        <div class="app-table-card">
            <?php if (empty($pesananDiterima)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada pesanan yang diterima</p>
                    <p class="app-empty-desc">Order yang Anda klaim akan muncul di sini untuk penugasan mekanik atau penyelesaian sparepart.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No.</th><th>Pelanggan</th><th>Jenis</th><th>Mekanik</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($pesananDiterima as $order): ?>
                        <?php
                        $stOrd = (string) ($order['status'] ?? '');
                        $stOrdClass = $stOrd === 'selesai' ? 'app-pill-success' : ($stOrd === 'dibatalkan' ? 'app-pill-danger' : 'app-pill-info');
                        ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($order['id_pesanan'] ?? 0) ?></td>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($order['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill"><?= htmlspecialchars((string) ($order['jenis_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars((string) ($order['nama_mekanik'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill <?= $stOrdClass ?>"><?= htmlspecialchars($statusLabelMap[$stOrd] ?? $stOrd, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <!-- Skenario 1 & 2 (ada layanan jasa, belum ber-mekanik, status diterima_mitra): tampilkan tombol tugaskan mekanik -->
                                <?php if ((int) ($order['jumlah_layanan'] ?? 0) > 0 && empty($order['id_mekanik']) && $stOrd === 'diterima_mitra'): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/mitra/assign-mekanik?id=<?= (int) ($order['id_pesanan'] ?? 0) ?>">Tugaskan Mekanik</a>
                                <!-- Skenario 3 (Hanya Sparepart = 0 layanan jasa, status diterima_mitra): mitra bisa langsung menyelesaikan order -->
                                <?php elseif ((int) ($order['jumlah_layanan'] ?? 0) === 0 && $stOrd === 'diterima_mitra'): ?>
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
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
