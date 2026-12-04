<?php
/**
 * CRUD katalog layanan.
 * Variabel controller: $layananList dan opsional $layananEdit.
 */
$pageTitle   = 'Kelola Layanan';
$layananEdit = $layananEdit ?? [];
$isEdit      = !empty($layananEdit['id_layanan']);
$kategoriOpt = [
    'perawatan_rutin' => 'Perawatan Rutin',
    'perbaikan_berat' => 'Perbaikan Berat',
    'emergency_call'  => 'Emergency Call',
];
$selectedKat = $layananEdit['kategori'] ?? 'perawatan_rutin';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Kelola katalog jasa</h1>
        <form action="<?= BASE_URL ?>/admin/layanan/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card card-body mb-4">
            <input type="hidden" name="id_layanan" value="<?= htmlspecialchars((string) ($layananEdit['id_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="nama_layanan">Nama layanan</label>
            <input class="form-control mb-3" id="nama_layanan" name="nama_layanan" maxlength="150" value="<?= htmlspecialchars((string) ($layananEdit['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label class="form-label" for="kategori">Kategori</label>
            <select class="form-select mb-3" id="kategori" name="kategori" required>
                <?php foreach ($kategoriOpt as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $selectedKat === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <label class="form-label" for="tarif_dasar">Tarif dasar (Rp)</label>
            <input class="form-control mb-3" id="tarif_dasar" name="tarif_dasar" type="number" step="0.01" min="0" value="<?= htmlspecialchars((string) ($layananEdit['tarif_dasar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui layanan' : 'Simpan layanan' ?></button>
                <?php if ($isEdit): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/layanan">Batal</a>
                <?php endif; ?>
            </div>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama</th><th>Kategori</th><th>Tarif Dasar</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($layananList ?? []) as $layanan): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($layanan['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($layanan['kategori'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= formatRupiah($layanan['tarif_dasar'] ?? 0) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/layanan?edit=<?= (int) ($layanan['id_layanan'] ?? 0) ?>">Ubah</a>
                        <form action="<?= BASE_URL ?>/admin/layanan/delete" method="POST" class="d-inline" onsubmit="return confirm('Hapus layanan ini?');">
                            <input type="hidden" name="id_layanan" value="<?= (int) ($layanan['id_layanan'] ?? 0) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
