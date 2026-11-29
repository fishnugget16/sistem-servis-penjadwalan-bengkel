<?php
/**
 * Form transaksi tiga skenario.
 * Variabel controller: $motorList, $layananList, $sparepartList, dan opsional $oldInput.
 * Field POST: kategori_transaksi, id_motor, keluhan, jadwal, id_layanan,
 * id_sparepart, jumlah_sparepart. Backend tetap wajib memvalidasi input.
 */
$pageTitle = 'Buat Pesanan';
$selectedScenario = $oldInput['kategori_transaksi'] ?? 'jasa';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid"><div class="row">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 p-4">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>
        <h1 class="h3">Buat pesanan</h1>
        <form action="?page=pelanggan.order_form" method="POST">
            <div class="mb-3">
                <label class="form-label" for="kategori_transaksi">Jenis transaksi</label>
                <!-- Nilai pilihan dipakai JS untuk menentukan field yang aktif. -->
                <select class="form-select" id="kategori_transaksi" name="kategori_transaksi">
                    <option value="jasa" <?= $selectedScenario === 'jasa' ? 'selected' : '' ?>>Hanya Jasa</option>
                    <option value="jasa_sparepart" <?= $selectedScenario === 'jasa_sparepart' ? 'selected' : '' ?>>Jasa + Sparepart</option>
                    <option value="sparepart" <?= $selectedScenario === 'sparepart' ? 'selected' : '' ?>>Hanya Sparepart</option>
                </select>
            </div>
            <!-- Fieldset ini disembunyikan sekaligus dinonaktifkan untuk transaksi sparepart saja. -->
            <fieldset id="serviceFields" class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6">Kendaraan dan jasa</legend>
                <div class="mb-3">
                    <label class="form-label" for="id_motor">Motor</label>
                    <select class="form-select" id="id_motor" name="id_motor">
                        <?php foreach (($motorList ?? []) as $motor): ?>
                            <option value="<?= htmlspecialchars((string) ($motor['id_motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(trim(($motor['merek'] ?? '') . ' ' . ($motor['model'] ?? '') . ' - ' . ($motor['nomor_polisi'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="keluhan">Keluhan</label>
                    <textarea class="form-control" id="keluhan" name="keluhan"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="jadwal">Jadwal servis</label>
                    <input class="form-control" id="jadwal" name="jadwal" type="datetime-local">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="id_layanan">Layanan</label>
                    <select class="form-select" id="id_layanan" name="id_layanan">
                        <?php foreach (($layananList ?? []) as $layanan): ?>
                            <option value="<?= htmlspecialchars((string) ($layanan['id_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) ($layanan['nama_layanan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </fieldset>
            <!-- Fieldset sparepart aktif untuk skenario jasa+sparepart atau sparepart saja. -->
            <fieldset id="partFields" class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6">Sparepart</legend>
                <label class="form-label" for="id_sparepart">Pilih sparepart</label>
                <select class="form-select mb-3" id="id_sparepart" name="id_sparepart">
                    <?php foreach (($sparepartList ?? []) as $part): ?>
                        <option value="<?= htmlspecialchars((string) ($part['id_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) ($part['nama_sparepart'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            (stok <?= (int) ($part['stok'] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="form-label" for="jumlah_sparepart">Jumlah</label>
                <input class="form-control" id="jumlah_sparepart" name="jumlah_sparepart" type="number" min="1" value="1">
            </fieldset>
            <button class="btn btn-primary" type="submit">Lanjutkan pemesanan</button>
        </form>
    </main>
</div></div>
<script>
// Toggle hanya mengubah tampilan dan status disabled; validasi otoritatif tetap di controller.
const scenarioInput = document.getElementById('kategori_transaksi');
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
