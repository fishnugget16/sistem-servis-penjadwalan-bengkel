<?php
/**
 * ============================================================================
 * FILE: views/admin/dashboard.php
 * DESKRIPSI: Halaman Dashboard Ringkasan Metrik Platform untuk Admin.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan kartu-kartu angka metrik (.app-stat-card sesuai DESIGN.md) dari
 * array $metrik ('Total Akun', 'Mitra Aktif', 'Total Pesanan', 'Transaksi Lunas')
 * yang disiapkan oleh PembayaranModel::getAdminDashboardMetrik(), beserta tautan cepat.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AdminKatalogController::dashboard()
 * - Sumber data: PembayaranModel::getAdminDashboardMetrik()
 * - Memuat layout: header, navbar, sidebar, alert, footer.
 * ============================================================================
 */
$pageTitle = 'Dashboard Admin — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="app-page-title">Dashboard Admin</h1>
                <p class="app-page-subtitle">Ringkasan akun, bengkel mitra aktif, pesanan, dan transaksi lunas.</p>
            </div>
            <a class="btn btn-primary btn-pill" href="<?= BASE_URL ?>/admin/laporan">Lihat Laporan Transaksi</a>
        </div>

        <!-- Grid kartu metrik statistik platform -->
        <div class="row g-3 mb-4">
            <?php
            $adminStatIcons = [
                '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
                '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
                '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            ];
            $statIdx = 0;
            ?>
            <!-- Iterasi pasangan $label => $value dari PembayaranModel::getAdminDashboardMetrik() -->
            <?php foreach (($metrik ?? []) as $label => $value): ?>
                <div class="col-sm-6 col-xl-3">
                    <div class="app-stat-card d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <span class="app-stat-label"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="app-stat-value"><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <span class="app-icon-circle app-icon-circle-lg <?= $statIdx === 3 ? 'app-icon-circle-brand' : '' ?>" aria-hidden="true">
                            <?= $adminStatIcons[$statIdx % count($adminStatIcons)] ?>
                        </span>
                    </div>
                </div>
                <?php $statIdx++; ?>
            <?php endforeach; ?>
        </div>

        <!-- Pintasan navigasi modul admin bergaya action-card -->
        <h2 class="app-section-title">Akses Cepat Pengelolaan</h2>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <a class="app-action-card" href="<?= BASE_URL ?>/admin/mitra">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="app-icon-circle" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        </span>
                        <span class="small" style="color: var(--color-muted);">&rarr;</span>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1">Kelola Mitra Bengkel</div>
                        <p class="small mb-0" style="color: var(--color-muted);">Aktifkan, nonaktifkan, atau suspend bengkel mitra.</p>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a class="app-action-card" href="<?= BASE_URL ?>/admin/layanan">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="app-icon-circle app-icon-circle-brand" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </span>
                        <span class="small" style="color: var(--color-muted);">&rarr;</span>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1">Kelola Katalog Layanan</div>
                        <p class="small mb-0" style="color: var(--color-muted);">Atur daftar jasa servis dan tarif dasar resmi.</p>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a class="app-action-card" href="<?= BASE_URL ?>/admin/sparepart">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="app-icon-circle" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        </span>
                        <span class="small" style="color: var(--color-muted);">&rarr;</span>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1">Kelola Sparepart</div>
                        <p class="small mb-0" style="color: var(--color-muted);">Kelola katalog suku cadang, harga, dan restock.</p>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a class="app-action-card" href="<?= BASE_URL ?>/admin/laporan">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="app-icon-circle" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </span>
                        <span class="small" style="color: var(--color-muted);">&rarr;</span>
                    </div>
                    <div>
                        <div class="fw-semibold mb-1">Laporan Transaksi</div>
                        <p class="small mb-0" style="color: var(--color-muted);">Tinjau ringkasan pesanan jasa dan sparepart.</p>
                    </div>
                </a>
            </div>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
