<?php
/**
 * Form transaksi tiga skenario.
 * Variabel controller: $motorList, $layananList, $sparepartList, $profil, dan opsional $oldInput / $old.
 */
$pageTitle        = 'Buat Pesanan';
$oldInput         = $oldInput ?? $old ?? [];
$selectedScenario = $oldInput['jenis_order'] ?? $oldInput['kategori_transaksi'] ?? 'jasa';
$selectedLayanan  = array_map('intval', (array) ($oldInput['layanan'] ?? []));
$oldSparepart     = (array) ($oldInput['sparepart'] ?? []);
$defaultAlamat    = $oldInput['alamat'] ?? ($profil['alamat_utama'] ?? '');
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Buat pesanan</h1>
        <form action="<?= BASE_URL ?>/pesanan/store" method="POST">
            <div class="mb-3">
                <label class="form-label" for="jenis_order">Jenis transaksi</label>
                <select class="form-select" id="jenis_order" name="jenis_order">
                    <option value="jasa" <?= $selectedScenario === 'jasa' ? 'selected' : '' ?>>Hanya Jasa</option>
                    <option value="jasa_sparepart" <?= $selectedScenario === 'jasa_sparepart' ? 'selected' : '' ?>>Jasa + Sparepart</option>
                    <option value="sparepart" <?= $selectedScenario === 'sparepart' ? 'selected' : '' ?>>Hanya Sparepart</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="alamat">Alamat layanan / pengiriman</label>
                <textarea class="form-control" id="alamat" name="alamat" required><?= htmlspecialchars((string) $defaultAlamat, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <fieldset id="serviceFields" class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6">Kendaraan dan jasa</legend>
                <div class="mb-3">
                    <label class="form-label" for="id_motor">Motor</label>
                    <select class="form-select" id="id_motor" name="id_motor">
                        <option value="">-- Pilih motor --</option>
                        <?php foreach (($motorList ?? []) as $motor): ?>
                            <option value="<?= (int) $motor['id_motor'] ?>" <?= (int) ($oldInput['id_motor'] ?? 0) === (int) $motor['id_motor'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars(trim(($motor['merk_tipe'] ?? '') . ' - ' . ($motor['plat_nomor'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="keluhan">Keluhan</label>
                    <textarea class="form-control" id="keluhan" name="keluhan"><?= htmlspecialchars((string) ($oldInput['keluhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="jadwal">Jadwal servis</label>
                    <input class="form-control" id="jadwal" name="jadwal" type="datetime-local" value="<?= htmlspecialchars((string) ($oldInput['jadwal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <span class="form-label d-block">Pilih layanan jasa</span>
                    <?php foreach (($layananList ?? []) as $layanan): ?>
                        <?php $idL = (int) $layanan['id_layanan']; ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="layanan_<?= $idL ?>" name="layanan[]" value="<?= $idL ?>" <?= in_array($idL, $selectedLayanan, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="layanan_<?= $idL ?>">
                                <?= htmlspecialchars((string) $layanan['nama_layanan'], ENT_QUOTES, 'UTF-8') ?>
                                (<?= formatRupiah($layanan['tarif_dasar'] ?? 0) ?>)
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset id="partFields" class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6">Sparepart (isi jumlah &gt; 0 untuk memilih)</legend>
                <div class="table-responsive"><table class="table table-sm align-middle">
                    <thead><tr><th>Nama Sparepart</th><th>Harga</th><th>Stok</th><th style="width: 120px">Jumlah</th></tr></thead>
                    <tbody>
                    <?php foreach (($sparepartList ?? []) as $part): ?>
                        <?php
                        $idSp = (int) $part['id_sparepart'];
                        $stok = (int) ($part['stok'] ?? 0);
                        $qty  = (int) ($oldSparepart[$idSp] ?? 0);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($part['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= formatRupiah($part['harga'] ?? 0) ?></td>
                            <td><span class="badge <?= $stok < 5 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $stok ?></span></td>
                            <td>
                                <input class="form-control form-control-sm" type="number" name="sparepart[<?= $idSp ?>]" min="0" max="<?= $stok ?>" value="<?= $qty ?>" <?= $stok <= 0 ? 'disabled' : '' ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </fieldset>

            <button class="btn btn-primary" type="submit">Buat Pesanan</button>
        </form>
    </main>
</div></div>
<script>
const scenarioInput = document.getElementById('jenis_order');
const serviceFields = document.getElementById('serviceFields');
const partFields = document.getElementById('partFields');
function updateOrderFields() {
    const sparepartOnly = scenarioInput.value === 'sparepart';
    const serviceOnly = scenarioInput.value === 'jasa';
    serviceFields.hidden = sparepartOnly;
    serviceFields.disabled = sparepartOnly;
    partFields.hidden = serviceOnly;
    partFields.disabled = serviceOnly;
}
scenarioInput.addEventListener('change', updateOrderFields);
updateOrderFields();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
