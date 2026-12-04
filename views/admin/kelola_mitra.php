<?php
/**
 * Verifikasi dan suspend mitra.
 * Variabel controller: $mitraList. POST: id_mitra dan aksi (verifikasi/suspend).
 */
$pageTitle = 'Kelola Mitra';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Kelola mitra bengkel</h1>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama</th><th>Email</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($mitraList ?? []) as $mitra): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($mitra['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><form action="?page=admin.kelola_mitra" method="POST" class="d-flex gap-2">
                        <input type="hidden" name="id_mitra" value="<?= htmlspecialchars((string) ($mitra['id_mitra'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-success btn-sm" name="aksi" value="verifikasi" type="submit">Verifikasi</button>
                        <button class="btn btn-danger btn-sm" name="aksi" value="suspend" type="submit">Suspend</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
