<?php
/**
 * Aktivasi, penonaktifan, dan suspend mitra bengkel.
 * Variabel controller: $mitraList.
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
            <thead><tr><th>Nama Bengkel</th><th>Area Cakupan</th><th>Armada</th><th>Email Akun</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach (($mitraList ?? []) as $mitra): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($mitra['nama_bengkel'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['area_cakupan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['jenis_armada'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['email'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($mitra['status_aktif'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><form action="<?= BASE_URL ?>/admin/mitra/status" method="POST" class="d-flex gap-2">
                        <input type="hidden" name="id_mitra" value="<?= (int) ($mitra['id_mitra'] ?? 0) ?>">
                        <button class="btn btn-success btn-sm" name="status_baru" value="aktif" type="submit">Aktifkan</button>
                        <button class="btn btn-secondary btn-sm" name="status_baru" value="nonaktif" type="submit">Nonaktifkan</button>
                        <button class="btn btn-danger btn-sm" name="status_baru" value="suspended" type="submit">Suspend</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
