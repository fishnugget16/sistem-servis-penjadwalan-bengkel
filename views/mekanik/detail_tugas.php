<?php
/**
 * Detail tugas mekanik dan perubahan progres.
 * Variabel controller: $tugas; POST: id_pesanan, status, catatan_mekanik.
 */
$pageTitle = 'Detail Tugas';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Tugas <?= htmlspecialchars((string) ($tugas['kode_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Status: <?= htmlspecialchars((string) ($tugas['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <p>Keluhan: <?= htmlspecialchars((string) ($tugas['keluhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <form action="?page=mekanik.detail_tugas" method="POST">
            <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars((string) ($tugas['id_pesanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="catatan_mekanik">Catatan mekanik</label>
            <textarea class="form-control mb-3" id="catatan_mekanik" name="catatan_mekanik"><?= htmlspecialchars((string) ($tugas['catatan_mekanik'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            <!-- Tiga nilai status mencerminkan tahapan progres yang diminta. -->
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" name="status" value="mekanik_menuju" type="submit">Mekanik menuju</button>
                <button class="btn btn-outline-warning" name="status" value="dikerjakan" type="submit">Mulai dikerjakan</button>
                <button class="btn btn-success" name="status" value="selesai" type="submit">Tandai selesai</button>
            </div>
        </form>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
