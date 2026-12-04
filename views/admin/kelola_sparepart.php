<?php
/**
 * ============================================================================
 * FILE: views/admin/kelola_sparepart.php
 * DESKRIPSI: Halaman CRUD Katalog Master Sparepart dan Restock Stok untuk Admin.
 * ============================================================================
 * CARA KERJA:
 * 1. Form utama mendukung mode tambah (/admin/sparepart/store) dan mode edit
 *    (/admin/sparepart/update); pada mode edit, kolom stok awal disembunyikan karena
 *    penambahan stok dilakukan lewat form Restock atomik di tabel bawah.
 * 2. Tabel menampilkan nama, harga (formatRupiah), pill stok (merah jika < 5),
 *    form restock per baris, serta tombol Ubah & Hapus.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AdminKatalogController::kelolaSparepart()
 * - Submit ke: /admin/sparepart/store, /admin/sparepart/update, /admin/sparepart/restock, /admin/sparepart/delete
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 * ============================================================================
 */
$pageTitle     = 'Kelola Sparepart — Servisku';
$sparepartEdit = $sparepartEdit ?? [];
$isEdit        = !empty($sparepartEdit['id_sparepart']);
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Kelola Katalog Sparepart</h1>
            <p class="app-page-subtitle">Kelola data suku cadang, harga jual satuan, dan penambahan stok gudang.</p>
        </div>

        <!-- Form tambah / edit nama & harga sparepart -->
        <form action="<?= BASE_URL ?>/admin/sparepart/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card app-card mb-4">
            <div class="app-card-body">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="app-section-title mb-0"><?= $isEdit ? 'Ubah Data Sparepart' : 'Tambah Sparepart Baru' ?></h2>
                    <?php if ($isEdit): ?>
                        <span class="app-pill app-pill-primary">Mode Edit</span>
                    <?php endif; ?>
                </div>
                <input type="hidden" name="id_sparepart" value="<?= htmlspecialchars((string) ($sparepartEdit['id_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3 mb-3">
                    <div class="<?= $isEdit ? 'col-md-7' : 'col-md-5' ?>">
                        <label class="form-label" for="nama">Nama sparepart</label>
                        <input class="form-control" id="nama" name="nama" maxlength="150" placeholder="Contoh: Oli MPX2 0.8L Matic" value="<?= htmlspecialchars((string) ($sparepartEdit['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="<?= $isEdit ? 'col-md-5' : 'col-md-4' ?>">
                        <label class="form-label" for="harga">Harga (Rp)</label>
                        <input class="form-control app-num" id="harga" name="harga" type="number" step="0.01" min="0" placeholder="55000" value="<?= htmlspecialchars((string) ($sparepartEdit['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <!-- Stok awal hanya diisi saat membuat sparepart baru -->
                    <?php if (!$isEdit): ?>
                        <div class="col-md-3">
                            <label class="form-label" for="stok">Stok awal</label>
                            <input class="form-control app-num" id="stok" name="stok" type="number" min="0" value="0" required>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui Sparepart' : 'Simpan Sparepart' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/sparepart">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Tabel daftar sparepart, form restock, dan tombol ubah/hapus -->
        <div class="app-table-card">
            <?php if (empty($sparepartList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada sparepart terdaftar</p>
                    <p class="app-empty-desc">Tambahkan suku cadang menggunakan formulir di atas.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Nama Sparepart</th><th>Harga</th><th>Stok</th><th>Restock</th><th>Aksi</th></tr></thead>
                    <tbody><?php foreach (($sparepartList ?? []) as $part): ?>
                        <?php $stokPart = (int) ($part['stok'] ?? 0); ?>
                        <tr>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($part['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="fw-semibold app-num"><?= formatRupiah($part['harga'] ?? 0) ?></td>
                            <!-- Pill merah jika stok < 5 (menipis), hijau jika >= 5 -->
                            <td><span class="app-pill app-num <?= $stokPart < 5 ? 'app-pill-danger' : 'app-pill-success' ?>"><?= $stokPart ?> unit</span></td>
                            <!-- Form restock atomik menuju AdminKatalogController::restockSparepart() -->
                            <td><form action="<?= BASE_URL ?>/admin/sparepart/restock" method="POST" class="d-flex gap-2" style="max-width: 210px;">
                                <input type="hidden" name="id_sparepart" value="<?= (int) ($part['id_sparepart'] ?? 0) ?>">
                                <input class="form-control form-control-sm app-num" name="jumlah_tambah" type="number" min="1" max="10000" placeholder="+ Qty" aria-label="Jumlah tambah stok" required>
                                <button class="btn btn-outline-primary btn-sm" type="submit">Restock</button>
                            </form></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/sparepart?edit=<?= (int) ($part['id_sparepart'] ?? 0) ?>">Ubah</a>
                                    <form action="<?= BASE_URL ?>/admin/sparepart/delete" method="POST" class="d-inline" onsubmit="return confirm('Hapus sparepart ini?');">
                                        <input type="hidden" name="id_sparepart" value="<?= (int) ($part['id_sparepart'] ?? 0) ?>">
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
