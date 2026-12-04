<?php
/**
 * Edit profil pelanggan dan kelola unit motor.
 * Variabel controller: $profil, $motorList, dan opsional $motorEdit.
 * POST profil: no_hp/alamat_utama; POST unit: aksi/id_motor/merek/model/nomor_polisi/tahun.
 */
$pageTitle = 'Profil & Motor';
$motorEdit = $motorEdit ?? [];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Profil pelanggan</h1>
        <form action="?page=pelanggan.profil_motor" method="POST" class="card card-body mb-4">
            <div class="mb-3">
                <label class="form-label" for="no_hp">Nomor HP</label>
                <!-- Controller membaca $_POST['no_hp']. -->
                <input class="form-control" id="no_hp" name="no_hp" value="<?= htmlspecialchars((string) ($profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="alamat_utama">Alamat utama</label>
                <!-- Controller membaca $_POST['alamat_utama']. -->
                <textarea class="form-control" id="alamat_utama" name="alamat_utama" required><?= htmlspecialchars((string) ($profil['alamat_utama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <button class="btn btn-primary align-self-start" type="submit">Simpan profil</button>
        </form>
        <h2 class="h4">Unit motor</h2>
        <form action="?page=pelanggan.profil_motor" method="POST" class="card card-body mb-3">
            <!-- aksi= simpan membedakan operasi create/update yang disepakati controller. -->
            <input type="hidden" name="aksi" value="simpan">
            <!-- id_motor kosong untuk tambah; terisi saat controller mengirim $motorEdit. -->
            <input type="hidden" name="id_motor" value="<?= htmlspecialchars((string) ($motorEdit['id_motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach (['merek' => 'Merek', 'model' => 'Model', 'nomor_polisi' => 'Nomor polisi', 'tahun' => 'Tahun'] as $field => $label): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                    <input class="form-control" id="<?= $field ?>" name="<?= $field ?>" value="<?= htmlspecialchars((string) ($motorEdit[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
            <?php endforeach; ?>
            <button class="btn btn-primary align-self-start" type="submit">Simpan unit</button>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Motor</th><th>Nomor polisi</th><th>Tahun</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach (($motorList ?? []) as $motor): ?>
                <tr>
                    <td><?= htmlspecialchars(trim(($motor['merek'] ?? '') . ' ' . ($motor['model'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($motor['nomor_polisi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($motor['tahun'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="?page=pelanggan.profil_motor&edit=<?= urlencode((string) ($motor['id_motor'] ?? '')) ?>">Ubah</a>
                        <form class="d-inline" action="?page=pelanggan.profil_motor" method="POST">
                            <input type="hidden" name="id_motor" value="<?= htmlspecialchars((string) ($motor['id_motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-link text-danger" name="aksi" value="hapus" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
