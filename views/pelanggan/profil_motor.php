<?php
/**
 * Edit profil pelanggan dan kelola unit motor.
 * Variabel controller: $profil, $motorList, dan opsional $motorEdit.
 */
$pageTitle = 'Profil & Motor';
$motorEdit = $motorEdit ?? [];
$isEdit    = !empty($motorEdit['id_motor']);
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Profil pelanggan</h1>
        <form action="<?= BASE_URL ?>/pelanggan/profil" method="POST" class="card card-body mb-4">
            <div class="mb-3">
                <label class="form-label" for="no_hp">Nomor HP</label>
                <input class="form-control" id="no_hp" name="no_hp" value="<?= htmlspecialchars((string) ($profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="alamat_utama">Alamat utama</label>
                <textarea class="form-control" id="alamat_utama" name="alamat_utama" required><?= htmlspecialchars((string) ($profil['alamat_utama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <button class="btn btn-primary align-self-start" type="submit">Simpan profil</button>
        </form>

        <h2 class="h4"><?= $isEdit ? 'Ubah unit motor' : 'Tambah unit motor' ?></h2>
        <form action="<?= BASE_URL ?>/pelanggan/motor/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card card-body mb-3">
            <input type="hidden" name="id_motor" value="<?= htmlspecialchars((string) ($motorEdit['id_motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
                <label class="form-label" for="merk_tipe">Merk &amp; Tipe Motor</label>
                <input class="form-control" id="merk_tipe" name="merk_tipe" placeholder="Contoh: Honda Vario 160" value="<?= htmlspecialchars((string) ($motorEdit['merk_tipe'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="plat_nomor">Nomor Polisi / Plat Nomor</label>
                <input class="form-control" id="plat_nomor" name="plat_nomor" placeholder="Contoh: B 4321 XYZ" value="<?= htmlspecialchars((string) ($motorEdit['plat_nomor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui motor' : 'Tambah motor' ?></button>
                <?php if ($isEdit): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pelanggan/profil">Batal</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive"><table class="table">
            <thead><tr><th>Merk &amp; Tipe</th><th>Plat Nomor</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($motorList)): ?>
                <tr><td colspan="3" class="text-muted">Belum ada motor terdaftar.</td></tr>
            <?php else: ?>
                <?php foreach ($motorList as $motor): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($motor['merk_tipe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($motor['plat_nomor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pelanggan/profil?edit=<?= (int) ($motor['id_motor'] ?? 0) ?>">Ubah</a>
                            <form class="d-inline" action="<?= BASE_URL ?>/pelanggan/motor/delete" method="POST" onsubmit="return confirm('Hapus motor ini?');">
                                <input type="hidden" name="id_motor" value="<?= (int) ($motor['id_motor'] ?? 0) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
