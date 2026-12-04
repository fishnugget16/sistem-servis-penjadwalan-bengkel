<?php
/**
 * ============================================================================
 * FILE: views/mekanik/dashboard.php
 * DESKRIPSI: Halaman Dashboard Mekanik (Status Ketersediaan & Daftar Tugas Aktif).
 * ============================================================================
 * CARA KERJA:
 * 1. Menampilkan kartu status ketersediaan mekanik saat ini beserta 3 tombol ubah status
 *    ('tersedia', 'bertugas', 'nonaktif') ke POST /mekanik/status.
 * 2. Menampilkan daftar tugas aktif ($tugasHariIni) di dalam kartu/tabel bersih
 *    beserta tautan langsung ke halaman detail tugas (/mekanik/tugas?id=ID).
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: MekanikController::dashboard()
 * - Form status submit ke: /mekanik/status -> MekanikController::updateKetersediaan()
 * - Tautan tugas menuju: /mekanik/tugas -> MekanikController::detailTugas()
 * ============================================================================
 */
$pageTitle = 'Dashboard Mekanik — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';

$stSaatIni = (string) ($statusMekanik ?? '');
$stClass = $stSaatIni === 'tersedia' ? 'app-pill-success' : ($stSaatIni === 'bertugas' ? 'app-pill-warning' : '');
$statusLabelMap = [
    'diterima_mitra' => 'Siap Berangkat',
    'mekanik_menuju' => 'Menuju Lokasi',
    'dikerjakan'     => 'Sedang Dikerjakan',
    'selesai'        => 'Selesai',
];
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Dashboard Mekanik</h1>
            <p class="app-page-subtitle">Atur status ketersediaan kerja Anda dan pantau tugas lapangan aktif.</p>
        </div>

        <!-- Kartu perubahan status ketersediaan menuju MekanikController::updateKetersediaan() -->
        <div class="card app-card mb-4">
            <div class="app-card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="app-icon-circle app-icon-circle-lg app-icon-circle-brand" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </span>
                        <div>
                            <span class="app-stat-label mb-1">Status Ketersediaan Saat Ini</span>
                            <span class="app-pill <?= $stClass ?>"><?= htmlspecialchars(ucfirst($stSaatIni), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <form action="<?= BASE_URL ?>/mekanik/status" method="POST" class="d-flex flex-wrap gap-2">
                        <button class="btn <?= $stSaatIni === 'tersedia' ? 'btn-success' : 'btn-outline-success' ?> btn-sm btn-pill" type="submit" name="status" value="tersedia">Tersedia</button>
                        <button class="btn <?= $stSaatIni === 'bertugas' ? 'btn-warning' : 'btn-outline-warning' ?> btn-sm btn-pill" type="submit" name="status" value="bertugas">Bertugas</button>
                        <button class="btn <?= $stSaatIni === 'nonaktif' ? 'btn-secondary' : 'btn-outline-secondary' ?> btn-sm btn-pill" type="submit" name="status" value="nonaktif">Nonaktif</button>
                    </form>
                </div>
            </div>
        </div>

        <h2 class="app-section-title">Tugas Aktif</h2>
        <div class="app-table-card">
            <?php if (empty($tugasHariIni)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada tugas aktif saat ini</p>
                    <p class="app-empty-desc">Pastikan status Anda <strong>Tersedia</strong> agar mitra bengkel dapat menugaskan pesanan baru.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>No. Tugas</th><th>Pelanggan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($tugasHariIni as $tugas): ?>
                        <?php $stTgs = (string) ($tugas['status'] ?? ''); ?>
                        <tr>
                            <td class="fw-semibold app-num">#<?= (int) ($tugas['id_pesanan'] ?? 0) ?></td>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($tugas['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill app-pill-info"><?= htmlspecialchars($statusLabelMap[$stTgs] ?? $stTgs, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <!-- Tautan menuju MekanikController::detailTugas() -->
                            <td><a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/mekanik/tugas?id=<?= (int) ($tugas['id_pesanan'] ?? 0) ?>">Buka Tugas</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
