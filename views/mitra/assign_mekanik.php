<?php
/**
 * Penugasan mekanik untuk pesanan yang diterima.
 * Variabel controller: $pesanan dan $mekanikList (hanya mekanik tersedia).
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
        <p>Pesanan: <strong>#<?= (int) ($pesanan['id_pesanan'] ?? 0) ?></strong> — <?= htmlspecialchars((string) ($pesanan['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <form action="<?= BASE_URL ?>/mitra/assign-mekanik" method="POST">
            <input type="hidden" name="id_pesanan" value="<?= (int) ($pesanan['id_pesanan'] ?? 0) ?>">
            <label class="form-label" for="id_mekanik">Mekanik tersedia</label>
            <select class="form-select mb-3" id="id_mekanik" name="id_mekanik" required>
                <?php foreach (($mekanikList ?? []) as $mekanik): ?>
                    <option value="<?= (int) ($mekanik['id_mekanik'] ?? 0) ?>">
                        <?= htmlspecialchars((string) ($mekanik['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        <?= !empty($mekanik['spesialisasi']) ? ' (' . htmlspecialchars((string) $mekanik['spesialisasi'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit" <?= empty($mekanikList) ? 'disabled' : '' ?>>Tugaskan</button>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/mitra/order-masuk">Kembali</a>
            </div>
        </form>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
