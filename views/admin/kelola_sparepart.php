<?php
/**
 * CRUD katalog sparepart dan formulir restock.
 * Variabel controller: $sparepartList dan opsional $sparepartEdit.
 */
$pageTitle     = 'Kelola Sparepart';
$sparepartEdit = $sparepartEdit ?? [];
$isEdit        = !empty($sparepartEdit['id_sparepart']);
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Kelola katalog sparepart</h1>
        <form action="<?= BASE_URL ?>/admin/sparepart/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card card-body mb-4">
            <input type="hidden" name="id_sparepart" value="<?= htmlspecialchars((string) ($sparepartEdit['id_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="nama">Nama sparepart</label>
            <input class="form-control mb-3" id="nama" name="nama" maxlength="150" value="<?= htmlspecialchars((string) ($sparepartEdit['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label class="form-label" for="harga">Harga (Rp)</label>
            <input class="form-control mb-3" id="harga" name="harga" type="number" step="0.01" min="0" value="<?= htmlspecialchars((string) ($sparepartEdit['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <?php if (!$isEdit): ?>
                <label class="form-label" for="stok">Stok awal</label>
                <input class="form-control mb-3" id="stok" name="stok" type="number" min="0" value="0" required>
            <?php endif; ?>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui sparepart' : 'Simpan sparepart' ?></button>
                <?php if ($isEdit): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/sparepart">Batal</a>
                <?php endif; ?>
            </div>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama</th><th>Harga</th><th>Stok</th><th>Restock</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($sparepartList ?? []) as $part): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($part['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= formatRupiah($part['harga'] ?? 0) ?></td>
                    <td><span class="badge <?= (int) ($part['stok'] ?? 0) < 5 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= (int) ($part['stok'] ?? 0) ?></span></td>
                    <td><form action="<?= BASE_URL ?>/admin/sparepart/restock" method="POST" class="d-flex gap-2">
                        <input type="hidden" name="id_sparepart" value="<?= (int) ($part['id_sparepart'] ?? 0) ?>">
                        <input class="form-control form-control-sm" name="jumlah_tambah" type="number" min="1" max="10000" aria-label="Jumlah tambah stok" required>
                        <button class="btn btn-outline-primary btn-sm" type="submit">Restock</button>
                    </form></td>
                    <td>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/sparepart?edit=<?= (int) ($part['id_sparepart'] ?? 0) ?>">Ubah</a>
                        <form action="<?= BASE_URL ?>/admin/sparepart/delete" method="POST" class="d-inline" onsubmit="return confirm('Hapus sparepart ini?');">
                            <input type="hidden" name="id_sparepart" value="<?= (int) ($part['id_sparepart'] ?? 0) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
