<?php
/**
 * ============================================================================
 * FILE: views/admin/kelola_layanan.php
 * DESKRIPSI: Halaman CRUD Katalog Master Layanan Jasa untuk Admin.
 * ============================================================================
 * CARA KERJA:
 * 1. Mengecek apakah $layananEdit['id_layanan'] terisi ($isEdit). Jika ya, form mengarah ke
 *    POST /admin/layanan/update; jika tidak, ke POST /admin/layanan/store.
 * 2. Menampilkan tabel daftar seluruh layanan di dalam .app-table-card dengan pill kategori,
 *    formatRupiah(), dan tombol Ubah / Hapus.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AdminKatalogController::kelolaLayanan()
 * - Form submit ke: /admin/layanan/store, /admin/layanan/update, /admin/layanan/delete
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 *
 * DAMPAK BILA DIEDIT:
 * - Array $kategoriOpt harus selaras dengan KatalogModel::KATEGORI_LAYANAN dan ENUM LAYANAN.kategori.
 * - Atribut name (id_layanan, nama_layanan, kategori, tarif_dasar) harus cocok dengan
 *   AdminKatalogController::bacaInputLayanan().
 * ============================================================================
 */
$pageTitle   = 'Kelola Layanan — Servisku';
$layananEdit = $layananEdit ?? [];
// Mode edit aktif jika parameter ?edit=ID berhasil dimuat oleh controller.
$isEdit      = !empty($layananEdit['id_layanan']);
// Peta nilai ENUM LAYANAN.kategori -> label ramah pengguna.
$kategoriOpt = [
    'perawatan_rutin' => 'Perawatan Rutin',
    'perbaikan_berat' => 'Perbaikan Berat',
    'emergency_call'  => 'Emergency Call',
];
$selectedKat = $layananEdit['kategori'] ?? 'perawatan_rutin';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Kelola Katalog Jasa</h1>
            <p class="app-page-subtitle">Atur jenis layanan servis, kategori, serta tarif dasar resmi.</p>
        </div>

        <!-- Form tambah atau ubah layanan menuju AdminKatalogController::storeLayanan / updateLayanan -->
        <form action="<?= BASE_URL ?>/admin/layanan/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card app-card mb-4">
            <div class="app-card-body">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="app-section-title mb-0"><?= $isEdit ? 'Ubah Layanan Jasa' : 'Tambah Layanan Jasa Baru' ?></h2>
                    <?php if ($isEdit): ?>
                        <span class="app-pill app-pill-primary">Mode Edit</span>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="id_layanan" value="<?= htmlspecialchars((string) ($layananEdit['id_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label" for="nama_layanan">Nama layanan</label>
                        <input class="form-control" id="nama_layanan" name="nama_layanan" maxlength="150" placeholder="Contoh: Servis Ringan & Tune Up" value="<?= htmlspecialchars((string) ($layananEdit['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="kategori">Kategori</label>
                        <select class="form-select" id="kategori" name="kategori" required>
                            <?php foreach ($kategoriOpt as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $selectedKat === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="tarif_dasar">Tarif dasar (Rp)</label>
                        <input class="form-control app-num" id="tarif_dasar" name="tarif_dasar" type="number" step="0.01" min="0" placeholder="75000" value="<?= htmlspecialchars((string) ($layananEdit['tarif_dasar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui Layanan' : 'Simpan Layanan' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/layanan">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Tabel daftar layanan dari KatalogModel::getAllLayanan() -->
        <div class="app-table-card">
            <?php if (empty($layananList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada layanan terdaftar</p>
                    <p class="app-empty-desc">Tambahkan jenis layanan servis resmi menggunakan formulir di atas.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Nama Layanan</th><th>Kategori</th><th>Tarif Dasar</th><th>Aksi</th></tr></thead>
                    <tbody><?php foreach (($layananList ?? []) as $layanan): ?>
                        <?php
                        $katVal = (string) ($layanan['kategori'] ?? '');
                        $katClass = $katVal === 'emergency_call' ? 'app-pill-danger' : ($katVal === 'perbaikan_berat' ? 'app-pill-warning' : 'app-pill-info');
                        ?>
                        <tr>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($layanan['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-pill <?= $katClass ?>"><?= htmlspecialchars($kategoriOpt[$katVal] ?? $katVal, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <!-- Format tarif menggunakan helper formatRupiah() -->
                            <td class="fw-semibold app-num"><?= formatRupiah($layanan['tarif_dasar'] ?? 0) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <!-- Muat mode edit dengan query ?edit=ID -->
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/layanan?edit=<?= (int) ($layanan['id_layanan'] ?? 0) ?>">Ubah</a>
                                    <!-- Form hapus layanan menuju POST /admin/layanan/delete -->
                                    <form action="<?= BASE_URL ?>/admin/layanan/delete" method="POST" class="d-inline" onsubmit="return confirm('Hapus layanan ini?');">
                                        <input type="hidden" name="id_layanan" value="<?= (int) ($layanan['id_layanan'] ?? 0) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
