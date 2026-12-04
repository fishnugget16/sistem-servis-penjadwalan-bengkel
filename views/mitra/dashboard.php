<?php
/**
 * ============================================================================
 * FILE: views/mitra/dashboard.php
 * DESKRIPSI: Halaman Dashboard Ringkasan Operasional Bengkel Mitra.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan nama bengkel & status_aktif mitra, 3 kartu statistik (.app-stat-card)
 * (order_masuk, berjalan, selesai), serta daftar status ketersediaan seluruh
 * mekanik yang bernaung di bengkel mitra tersebut dalam kartu bersih.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: MitraController::dashboard()
 * - Variabel dari Controller: $mitra, $statistik, $mekanikList.
 * ============================================================================
 */
$pageTitle = 'Dashboard Mitra — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="app-page-title">Dashboard Mitra Bengkel</h1>
                <!-- Identitas bengkel mitra dan status operasionalnya (aktif/nonaktif/suspended) -->
                <?php if (!empty($mitra)): ?>
                    <?php
                    $stMitra = (string) ($mitra['status_aktif'] ?? '');
                    $stMitraClass = $stMitra === 'aktif' ? 'app-pill-success' : ($stMitra === 'suspended' ? 'app-pill-danger' : '');
                    ?>
                    <p class="app-page-subtitle d-flex flex-wrap align-items-center gap-2">
                        <span><?= htmlspecialchars((string) ($mitra['nama_bengkel'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="app-pill <?= $stMitraClass ?>"><?= htmlspecialchars($stMitra, ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                <?php endif; ?>
            </div>
            <a class="btn btn-primary btn-pill" href="<?= BASE_URL ?>/mitra/order-masuk">Lihat Pesanan Masuk</a>
        </div>

        <!-- Tiga kartu statistik order -->
        <div class="row g-3 mb-4">
            <?php
            $statIcons = [
                'order_masuk' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>',
                'berjalan'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                'selesai'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            ];
            ?>
            <?php foreach (['order_masuk' => 'Order masuk', 'berjalan' => 'Sedang berjalan', 'selesai' => 'Selesai'] as $key => $label): ?>
                <div class="col-md-4">
                    <div class="app-stat-card d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <span class="app-stat-label"><?= $label ?></span>
                            <strong class="app-stat-value"><?= (int) ($statistik[$key] ?? 0) ?></strong>
                        </div>
                        <span class="app-icon-circle app-icon-circle-lg <?= $key === 'order_masuk' ? 'app-icon-circle-brand' : '' ?>" aria-hidden="true">
                            <?= $statIcons[$key] ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Daftar status ketersediaan mekanik milik bengkel ini -->
        <div class="card app-card">
            <div class="app-card-body">
                <h2 class="app-section-title">Status Mekanik</h2>
                <?php if (empty($mekanikList)): ?>
                    <div class="app-empty-state py-4">
                        <p class="app-empty-title">Belum ada mekanik terdaftar</p>
                        <p class="app-empty-desc">Mekanik yang mendaftar ke bengkel Anda akan muncul di daftar ini.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($mekanikList as $mekanik): ?>
                            <?php
                            $stMek      = (string) ($mekanik['status_ketersediaan'] ?? $mekanik['status'] ?? '');
                            $stMekClass = $stMek === 'tersedia' ? 'app-pill-success' : ($stMek === 'bertugas' ? 'app-pill-warning' : '');
                            $namaMek    = trim((string) ($mekanik['nama'] ?? 'M'));
                            $inisialMek = $namaMek !== '' ? strtoupper(substr($namaMek, 0, 1)) : 'M';
                            ?>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="border: 1px solid var(--color-hairline-soft); background-color: var(--color-surface-soft);">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="app-user-avatar" style="width: 36px; height: 36px; font-size: 13px;" aria-hidden="true"><?= htmlspecialchars($inisialMek, ENT_QUOTES, 'UTF-8') ?></span>
                                        <div>
                                            <div class="fw-semibold" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($mekanik['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php if (!empty($mekanik['spesialisasi'])): ?>
                                                <small class="text-muted"><?= htmlspecialchars((string) $mekanik['spesialisasi'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="app-pill <?= $stMekClass ?>"><?= htmlspecialchars(ucfirst($stMek), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
