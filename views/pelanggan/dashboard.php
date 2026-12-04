<?php
/**
 * ============================================================================
 * FILE: views/pelanggan/dashboard.php
 * DESKRIPSI: Halaman Dashboard Ringkasan Pelanggan (Unit Motor & Pesanan Aktif).
 * ============================================================================
 * CARA KERJA:
 * Menampilkan sapaan pelanggan, tombol pill Rausch "+ Buat Pesanan" (/pesanan/create),
 * 2 kartu statistik (.app-stat-card untuk $jumlahMotor & count($pesananAktifList)),
 * serta tabel pesanan aktif di dalam .app-table-card dengan pill status & estimasi formatRupiah().
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PelangganController::dashboard()
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 * ============================================================================
 */
$pageTitle = 'Dashboard Pelanggan — Servisku';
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
                <h1 class="app-page-title">Halo, <?= htmlspecialchars((string) ($pelanggan['nama'] ?? 'Pelanggan'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="app-page-subtitle">Pantau unit motor terdaftar dan progres pesanan servis Anda secara real-time.</p>
            </div>
            <!-- Tautan cepat ke form pesanan 3 skenario (PesananController::create()) -->
            <a class="btn btn-primary btn-pill" href="<?= BASE_URL ?>/pesanan/create">+ Buat Pesanan</a>
        </div>

        <!-- Dua kartu ringkasan jumlah motor dan pesanan berjalan -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="app-stat-card d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <span class="app-stat-label">Unit Motor Terdaftar</span>
                        <strong class="app-stat-value"><?= (int) ($jumlahMotor ?? 0) ?></strong>
                    </div>
                    <span class="app-icon-circle app-icon-circle-lg" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M15 6h3l2 5.5"/><path d="M5.5 17.5L9 11h5l2 3h2.5"/></svg>
                    </span>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="app-stat-card d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <span class="app-stat-label">Pesanan Aktif</span>
                        <strong class="app-stat-value"><?= count($pesananAktifList ?? []) ?></strong>
                    </div>
                    <span class="app-icon-circle app-icon-circle-lg app-icon-circle-brand" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
            </div>
        </div>

        <h2 class="app-section-title">Pesanan Aktif</h2>
        <div class="app-table-card">
            <?php if (empty($pesananAktifList)): ?>
                <div class="app-empty-state">
                    <span class="app-icon-circle app-icon-circle-lg mx-auto mb-3" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </span>
                    <p class="app-empty-title">Belum ada pesanan aktif saat ini</p>
                    <p class="app-empty-desc mb-3">Jadwalkan servis berkala atau pesan suku cadang motor Anda sekarang.</p>
                    <a class="btn btn-primary btn-sm btn-pill" href="<?= BASE_URL ?>/pesanan/create">+ Buat Pesanan Pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No. Pesanan</th><th>Jenis</th><th>Status</th><th>Jadwal</th><th>Estimasi</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pesananAktifList as $pesanan): ?>
                        <?php
                        $stAktif = (string) ($pesanan['status'] ?? '');
                        $stClass = $stAktif === 'menunggu' ? 'app-pill-warning' : 'app-pill-info';
                        ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></td>
                            <td><span class="app-pill app-pill-primary"><?= htmlspecialchars((string) ($pesanan['jenis_pesanan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="app-pill <?= $stClass ?>"><?= htmlspecialchars($statusLabelMap[$stAktif] ?? $stAktif, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars((string) ($pesanan['jadwal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-semibold app-num"><?= formatRupiah($pesanan['estimasi_biaya'] ?? 0) ?></td>
                            <!-- Tautan menuju PesananController::detail() -->
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pesanan/detail?id=<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
