<?php
/**
 * Detail tugas mekanik dan perubahan progres berurutan.
 * Variabel controller: $tugas, $statusBerikutnya.
 */
$pageTitle = 'Detail Tugas';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';

$labelStatus = [
    'mekanik_menuju' => 'Berangkat / Mekanik Menuju',
    'dikerjakan'     => 'Mulai Dikerjakan',
    'selesai'        => 'Tandai Selesai',
];
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Tugas #<?= (int) ($tugas['id_pesanan'] ?? 0) ?></h1>
        <dl class="row">
            <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($tugas['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Pelanggan</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($tugas['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Motor</dt><dd class="col-sm-9"><?= htmlspecialchars(trim(($tugas['merk_tipe'] ?? '') . ' ' . ($tugas['plat_nomor'] ?? '')), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($tugas['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Keluhan</dt><dd class="col-sm-9"><?= htmlspecialchars((string) ($tugas['keluhan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <form action="<?= BASE_URL ?>/mekanik/progres" method="POST">
            <input type="hidden" name="id_pesanan" value="<?= (int) ($tugas['id_pesanan'] ?? 0) ?>">
            <label class="form-label" for="catatan_mekanik">Catatan mekanik <?= $statusBerikutnya === 'selesai' ? '(wajib saat selesai)' : '(opsional)' ?></label>
            <textarea class="form-control mb-3" id="catatan_mekanik" name="catatan_mekanik"><?= htmlspecialchars((string) ($tugas['catatan_mekanik'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="d-flex flex-wrap gap-2">
                <?php if (!empty($statusBerikutnya)): ?>
                    <button class="btn btn-primary" name="status_baru" value="<?= htmlspecialchars((string) $statusBerikutnya, ENT_QUOTES, 'UTF-8') ?>" type="submit">
                        <?= htmlspecialchars($labelStatus[$statusBerikutnya] ?? $statusBerikutnya, ENT_QUOTES, 'UTF-8') ?>
                    </button>
                <?php else: ?>
                    <span class="badge text-bg-success align-self-center">Tugas sudah selesai</span>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/mekanik/dashboard">Kembali</a>
            </div>
        </form>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
