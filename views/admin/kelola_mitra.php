<?php
/**
 * ============================================================================
 * FILE: views/admin/kelola_mitra.php
 * DESKRIPSI: Halaman Manajemen Status Mitra Bengkel untuk Admin.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan daftar seluruh bengkel mitra (dari MitraMekanikModel::getAllMitra())
 * di dalam .app-table-card dengan pill status dan tombol aksi POST untuk mengubah
 * status menjadi 'aktif', 'nonaktif', atau 'suspended'.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AdminKatalogController::kelolaMitra()
 * - Form submit ke: /admin/mitra/status -> AdminKatalogController::updateStatusMitra()
 *
 * DAMPAK BILA DIEDIT:
 * - Nilai tombol status_baru ('aktif'|'nonaktif'|'suspended') harus cocok dengan
 *   ENUM MITRA_BENGKEL.status_aktif di query/database/database.sql.
 * ============================================================================
 */
$pageTitle = 'Kelola Mitra — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Kelola Mitra Bengkel</h1>
            <p class="app-page-subtitle">Verifikasi, aktifkan, nonaktifkan, atau suspend bengkel mitra yang terdaftar.</p>
        </div>

        <div class="app-table-card">
            <?php if (empty($mitraList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada bengkel mitra terdaftar</p>
                    <p class="app-empty-desc">Data mitra bengkel akan tampil di sini setelah ditambahkan.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Nama Bengkel</th><th>Area Cakupan</th><th>Armada</th><th>Email Akun</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody><?php foreach (($mitraList ?? []) as $mitra): ?>
                        <?php
                        $stMitra = (string) ($mitra['status_aktif'] ?? '');
                        $stClass = $stMitra === 'aktif' ? 'app-pill-success' : ($stMitra === 'suspended' ? 'app-pill-danger' : '');
                        $armadaRaw = (string) ($mitra['jenis_armada'] ?? '');
                        $armadaLabel = ucwords(str_replace('_', ' ', $armadaRaw));
                        ?>
                        <tr>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($mitra['nama_bengkel'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($mitra['area_cakupan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill"><?= htmlspecialchars($armadaLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars((string) ($mitra['email'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill <?= $stClass ?>"><?= htmlspecialchars(ucfirst($stMitra), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <!-- Form perubahan status mitra ke AdminKatalogController::updateStatusMitra() -->
                            <td><form action="<?= BASE_URL ?>/admin/mitra/status" method="POST" class="d-flex flex-wrap gap-2">
                                <input type="hidden" name="id_mitra" value="<?= (int) ($mitra['id_mitra'] ?? 0) ?>">
                                <button class="btn <?= $stMitra === 'aktif' ? 'btn-success' : 'btn-outline-success' ?> btn-sm" name="status_baru" value="aktif" type="submit" <?= $stMitra === 'aktif' ? 'disabled' : '' ?>>Aktifkan</button>
                                <button class="btn <?= $stMitra === 'nonaktif' ? 'btn-secondary' : 'btn-outline-secondary' ?> btn-sm" name="status_baru" value="nonaktif" type="submit" <?= $stMitra === 'nonaktif' ? 'disabled' : '' ?>>Nonaktifkan</button>
                                <button class="btn btn-outline-danger btn-sm" name="status_baru" value="suspended" type="submit" <?= $stMitra === 'suspended' ? 'disabled' : '' ?>>Suspend</button>
                            </form></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
