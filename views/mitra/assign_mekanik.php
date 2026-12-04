<?php
/**
 * ============================================================================
 * FILE: views/mitra/assign_mekanik.php
 * DESKRIPSI: Halaman Formulir Penugasan Mekanik untuk Pesanan Diterima Mitra.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan ringkasan pesanan (#id & nama pelanggan) serta dropdown daftar mekanik
 * milik mitra yang saat ini berstatus 'tersedia' ($mekanikList) di dalam .app-card,
 * lalu mengirim pilihan ke POST /mitra/assign-mekanik (MitraController::assignMekanik()).
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: MitraController::formAssign()
 * - Variabel dari Controller: $pesanan, $mekanikList.
 * - Submit ke: /mitra/assign-mekanik
 * ============================================================================
 */
$pageTitle = 'Tugaskan Mekanik — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Tugaskan Mekanik</h1>
            <p class="app-page-subtitle">Pilih mekanik yang sedang tersedia untuk menangani pesanan servis ini.</p>
        </div>

        <div class="app-reservation-card" style="max-width: 34rem;">
            <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-4" style="background-color: var(--color-surface-soft); border: 1px solid var(--color-hairline-soft);">
                <span class="app-icon-circle app-icon-circle-brand" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </span>
                <div>
                    <span class="app-stat-label mb-1">Target Pesanan</span>
                    <strong class="app-num" style="color: var(--color-ink);">#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></strong>
                    <span class="text-muted">&mdash; <?= htmlspecialchars((string) ($pesanan['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <!-- Form penugasan mekanik menuju MitraController::assignMekanik() -->
            <form action="<?= BASE_URL ?>/mitra/assign-mekanik" method="POST">
                <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
                <div class="mb-4">
                    <label class="form-label" for="id_mekanik">Mekanik tersedia</label>
                    <select class="form-select" id="id_mekanik" name="id_mekanik" required>
                        <?php foreach (($mekanikList ?? []) as $mekanik): ?>
                            <option value="<?= (int) ($mekanik['id_mekanik'] ?? 0) ?>">
                                <?= htmlspecialchars((string) ($mekanik['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <?= !empty($mekanik['spesialisasi']) ? ' (' . htmlspecialchars((string) $mekanik['spesialisasi'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($mekanikList)): ?>
                        <div class="form-text text-danger mt-2">Tidak ada mekanik berstatus tersedia saat ini.</div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <!-- Tombol dinonaktifkan otomatis jika tidak ada mekanik berstatus 'tersedia' -->
                    <button class="btn btn-primary" type="submit" <?= empty($mekanikList) ? 'disabled' : '' ?>>Tugaskan Mekanik</button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/mitra/order-masuk">Kembali</a>
                </div>
            </form>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
