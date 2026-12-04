<?php
/**
 * Penugasan mekanik untuk pesanan yang diterima.
 * Variabel controller: $pesanan dan $mekanikList (hanya mekanik tersedia).
 * POST: id_pesanan dan id_mekanik.
 */
$pageTitle = 'Tugaskan Mekanik';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Tugaskan mekanik</h1>
        <p>Pesanan: <?= htmlspecialchars((string) ($pesanan['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <form action="?page=mitra.assign_mekanik" method="POST">
            <!-- Identitas pesanan dikirim kembali untuk dipasangkan dengan mekanik. -->
            <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars((string) ($pesanan['id_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="id_mekanik">Mekanik tersedia</label>
            <select class="form-select mb-3" id="id_mekanik" name="id_mekanik" required>
                <?php foreach (($mekanikList ?? []) as $mekanik): ?>
                    <option value="<?= htmlspecialchars((string) ($mekanik['id_mekanik'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) ($mekanik['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" type="submit">Tugaskan</button>
        </form>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
