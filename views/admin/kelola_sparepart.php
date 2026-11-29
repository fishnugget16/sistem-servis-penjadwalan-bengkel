<?php
/**
 * CRUD katalog sparepart dan formulir restock.
 * Variabel controller: $sparepartList dan opsional $sparepartEdit.
 * POST katalog: aksi, id_sparepart, nama_sparepart, harga, stok.
 * POST restock: aksi=restock, id_sparepart, jumlah_restock.
 */
$pageTitle = 'Kelola Sparepart';
$sparepartEdit = $sparepartEdit ?? [];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Kelola katalog sparepart</h1>
        <form action="?page=admin.kelola_sparepart" method="POST" class="card card-body mb-4">
            <input type="hidden" name="id_sparepart" value="<?= htmlspecialchars((string) ($sparepartEdit['id_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="nama_sparepart">Nama sparepart</label>
            <input class="form-control mb-3" id="nama_sparepart" name="nama_sparepart" value="<?= htmlspecialchars((string) ($sparepartEdit['nama_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label class="form-label" for="harga">Harga</label>
            <input class="form-control mb-3" id="harga" name="harga" type="number" min="0" value="<?= htmlspecialchars((string) ($sparepartEdit['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label class="form-label" for="stok">Stok awal</label>
            <input class="form-control mb-3" id="stok" name="stok" type="number" min="0" value="<?= htmlspecialchars((string) ($sparepartEdit['stok'] ?? 0), ENT_QUOTES, 'UTF-8') ?>" required>
            <button class="btn btn-primary align-self-start" name="aksi" value="simpan" type="submit">Simpan sparepart</button>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama</th><th>Harga</th><th>Stok</th><th>Restock</th></tr></thead>
            <tbody><?php foreach (($sparepartList ?? []) as $part): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($part['nama_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($part['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="badge <?= (int) ($part['stok'] ?? 0) < 5 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= (int) ($part['stok'] ?? 0) ?></span></td>
                    <td><form action="?page=admin.kelola_sparepart" method="POST" class="d-flex gap-2">
                        <input type="hidden" name="id_sparepart" value="<?= htmlspecialchars((string) ($part['id_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input class="form-control form-control-sm" name="jumlah_restock" type="number" min="1" aria-label="Jumlah restock" required>
                        <button class="btn btn-outline-primary btn-sm" name="aksi" value="restock" type="submit">Restock</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
