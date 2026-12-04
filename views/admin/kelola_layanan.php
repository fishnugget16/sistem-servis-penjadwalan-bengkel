<?php
/**
 * CRUD katalog layanan.
 * Variabel controller: $layananList dan opsional $layananEdit.
 * POST: aksi, id_layanan, nama_layanan, deskripsi, harga.
 */
$pageTitle = 'Kelola Layanan';
$layananEdit = $layananEdit ?? [];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Kelola katalog jasa</h1>
        <form action="?page=admin.kelola_layanan" method="POST" class="card card-body mb-4">
            <input type="hidden" name="id_layanan" value="<?= htmlspecialchars((string) ($layananEdit['id_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="nama_layanan">Nama layanan</label>
            <input class="form-control mb-3" id="nama_layanan" name="nama_layanan" value="<?= htmlspecialchars((string) ($layananEdit['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea class="form-control mb-3" id="deskripsi" name="deskripsi"><?= htmlspecialchars((string) ($layananEdit['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            <label class="form-label" for="harga">Harga</label>
            <input class="form-control mb-3" id="harga" name="harga" type="number" min="0" value="<?= htmlspecialchars((string) ($layananEdit['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <button class="btn btn-primary align-self-start" name="aksi" value="simpan" type="submit">Simpan layanan</button>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama</th><th>Deskripsi</th><th>Harga</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($layananList ?? []) as $layanan): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($layanan['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($layanan['deskripsi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($layanan['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="?page=admin.kelola_layanan&edit=<?= urlencode((string) ($layanan['id_layanan'] ?? '')) ?>">Ubah</a>
                        <form action="?page=admin.kelola_layanan" method="POST" class="d-inline">
                            <input type="hidden" name="id_layanan" value="<?= htmlspecialchars((string) ($layanan['id_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-link text-danger" name="aksi" value="hapus" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
