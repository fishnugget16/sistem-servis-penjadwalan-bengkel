<?php
/**
 * ============================================================================
 * FILE: views/pelanggan/order_form.php
 * DESKRIPSI: Halaman Formulir Pembuatan Pesanan 3 Skenario (Pelanggan).
 * ============================================================================
 * CARA KERJA:
 * 1. Mendukung 3 skenario transaksi lewat dropdown #jenis_order:
 *    - 'jasa'           : hanya #serviceFields aktif (#partFields disembunyikan & disabled).
 *    - 'jasa_sparepart' : kedua fieldset (#serviceFields dan #partFields) aktif.
 *    - 'sparepart'      : hanya #partFields aktif (#serviceFields disembunyikan & disabled).
 * 2. Fungsi JavaScript updateOrderFields() menyinkronkan visibilitas dan atribut disabled.
 * 3. Mengisi nilai bawaan alamat dari $profil['alamat_utama'] jika $oldInput['alamat'] kosong.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PesananController::renderForm()
 * - Submit POST ke: /pesanan/store -> PesananController::store()
 * - Memakai formatRupiah() dari helpers/auth_helper.php
 *
 * DAMPAK BILA DIEDIT:
 * - Name field ('jenis_order', 'alamat', 'id_motor', 'keluhan', 'jadwal', 'layanan[]', 'sparepart[id]')
 *   dan ID #jenis_order/#serviceFields/#partFields wajib dijaga agar selaras dengan PesananController & JS.
 * ============================================================================
 */
$pageTitle        = 'Buat Pesanan — Servisku';
// Ambil ulang isian form lama jika validasi server gagal.
$oldInput         = $oldInput ?? $old ?? [];
$selectedScenario = $oldInput['jenis_order'] ?? $oldInput['kategori_transaksi'] ?? 'jasa';
$selectedLayanan  = array_map('intval', (array) ($oldInput['layanan'] ?? []));
$oldSparepart     = (array) ($oldInput['sparepart'] ?? []);
// Default alamat otomatis terisi dari alamat_utama profil pelanggan.
$defaultAlamat    = $oldInput['alamat'] ?? ($profil['alamat_utama'] ?? '');
$kategoriLayananLabel = [
    'perawatan_rutin' => 'Perawatan Rutin',
    'perbaikan_berat' => 'Perbaikan Berat',
    'emergency_call'  => 'Emergency Call',
];
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Buat Pesanan Baru</h1>
            <p class="app-page-subtitle">Pilih skenario layanan servis, pembelian sparepart, atau keduanya dalam satu pesanan.</p>
        </div>

        <!-- Form transaksi 3 skenario menuju PesananController::store() -->
        <form action="<?= BASE_URL ?>/pesanan/store" method="POST" class="card app-card">
            <div class="app-card-body">
                <!-- Pemilih 3 skenario transaksi bergaya choice-card (disinkronkan dengan #jenis_order) -->
                <div class="mb-4">
                    <label class="form-label d-block mb-2" for="jenis_order">Jenis transaksi</label>
                    <select class="form-select visually-hidden" id="jenis_order" name="jenis_order" aria-hidden="true" tabindex="-1">
                        <option value="jasa" <?= $selectedScenario === 'jasa' ? 'selected' : '' ?>>Hanya Jasa</option>
                        <option value="jasa_sparepart" <?= $selectedScenario === 'jasa_sparepart' ? 'selected' : '' ?>>Jasa + Sparepart</option>
                        <option value="sparepart" <?= $selectedScenario === 'sparepart' ? 'selected' : '' ?>>Hanya Sparepart</option>
                    </select>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <button type="button" class="app-choice-card w-100 text-start <?= $selectedScenario === 'jasa' ? 'is-selected' : '' ?>" data-scenario-choice="jasa">
                                <span class="app-icon-circle app-icon-circle-brand" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                </span>
                                <span>
                                    <span class="d-block fw-semibold" style="color: var(--color-ink);">Hanya Jasa</span>
                                    <span class="d-block small" style="color: var(--color-muted);">Servis berkala, perbaikan, atau panggilan darurat.</span>
                                </span>
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="app-choice-card w-100 text-start <?= $selectedScenario === 'jasa_sparepart' ? 'is-selected' : '' ?>" data-scenario-choice="jasa_sparepart">
                                <span class="app-icon-circle app-icon-circle-brand" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                </span>
                                <span>
                                    <span class="d-block fw-semibold" style="color: var(--color-ink);">Jasa + Sparepart</span>
                                    <span class="d-block small" style="color: var(--color-muted);">Servis sekaligus penggantian suku cadang resmi.</span>
                                </span>
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="app-choice-card w-100 text-start <?= $selectedScenario === 'sparepart' ? 'is-selected' : '' ?>" data-scenario-choice="sparepart">
                                <span class="app-icon-circle" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                                </span>
                                <span>
                                    <span class="d-block fw-semibold" style="color: var(--color-ink);">Hanya Sparepart</span>
                                    <span class="d-block small" style="color: var(--color-muted);">Pembelian suku cadang tanpa jasa pemasangan.</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="alamat">Alamat layanan / pengiriman</label>
                    <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat lengkap lokasi servis atau pengantaran sparepart" required><?= htmlspecialchars((string) $defaultAlamat, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- Fieldset 1: Motor, Keluhan, Jadwal, dan Layanan Jasa (aktif untuk 'jasa' & 'jasa_sparepart') -->
                <fieldset id="serviceFields" class="app-fieldset mb-4">
                    <legend class="float-none w-auto">Kendaraan dan Layanan Jasa</legend>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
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
                        <div class="col-md-6">
                            <label class="form-label" for="jadwal">Jadwal servis</label>
                            <!-- Format nilai HTML datetime-local (YYYY-MM-DDTHH:MM) diparsing di PesananController::store() -->
                            <input class="form-control" id="jadwal" name="jadwal" type="datetime-local" value="<?= htmlspecialchars((string) ($oldInput['jadwal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="keluhan">Keluhan</label>
                        <textarea class="form-control" id="keluhan" name="keluhan" placeholder="Jelaskan keluhan atau kondisi motor (opsional)..."><?= htmlspecialchars((string) ($oldInput['keluhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div>
                        <span class="form-label d-block mb-2">Pilih layanan jasa</span>
                        <div class="row g-2">
                            <?php foreach (($layananList ?? []) as $layanan): ?>
                                <?php
                                $idL    = (int) $layanan['id_layanan'];
                                $katL   = (string) ($layanan['kategori'] ?? 'perawatan_rutin');
                                $katLbl = $kategoriLayananLabel[$katL] ?? $katL;
                                ?>
                                <div class="col-md-6">
                                    <label class="app-choice-card justify-content-between align-items-center" for="layanan_<?= $idL ?>">
                                        <span class="d-flex align-items-start gap-2">
                                            <input class="form-check-input mt-1 js-layanan-check" type="checkbox" id="layanan_<?= $idL ?>" name="layanan[]" value="<?= $idL ?>" data-price="<?= (float) ($layanan['tarif_dasar'] ?? 0) ?>" <?= in_array($idL, $selectedLayanan, true) ? 'checked' : '' ?>>
                                            <span>
                                                <span class="d-block fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) $layanan['nama_layanan'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="d-inline-block mt-1" style="font-size: 11px; color: var(--color-muted);"><?= htmlspecialchars($katLbl, ENT_QUOTES, 'UTF-8') ?></span>
                                            </span>
                                        </span>
                                        <span class="fw-semibold small app-num flex-shrink-0" style="color: var(--color-ink);"><?= formatRupiah($layanan['tarif_dasar'] ?? 0) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </fieldset>

                <!-- Fieldset 2: Daftar Sparepart & Jumlah Beli (aktif untuk 'jasa_sparepart' & 'sparepart') -->
                <fieldset id="partFields" class="app-fieldset mb-4">
                    <legend class="float-none w-auto">Sparepart (isi jumlah &gt; 0 untuk memilih)</legend>
                    <div class="app-table-card"><div class="table-responsive"><table class="table align-middle">
                        <thead><tr><th>Nama Sparepart</th><th>Harga</th><th>Stok</th><th style="width: 130px">Jumlah</th></tr></thead>
                        <tbody>
                        <?php foreach (($sparepartList ?? []) as $part): ?>
                            <?php
                            $idSp = (int) $part['id_sparepart'];
                            $stok = (int) ($part['stok'] ?? 0);
                            $qty  = (int) ($oldSparepart[$idSp] ?? 0);
                            ?>
                            <tr>
                                <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($part['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="fw-semibold app-num"><?= formatRupiah($part['harga'] ?? 0) ?></td>
                                <!-- Pill merah jika stok < 5, hijau jika >= 5 -->
                                <td><span class="app-pill <?= $stok < 5 ? 'app-pill-danger' : 'app-pill-success' ?>"><?= $stok ?></span></td>
                                <td>
                                    <!-- Input jumlah dinonaktifkan otomatis jika stok <= 0 -->
                                    <input class="form-control form-control-sm js-part-qty app-num" type="number" name="sparepart[<?= $idSp ?>]" min="0" max="<?= $stok ?>" value="<?= $qty ?>" data-price="<?= (float) ($part['harga'] ?? 0) ?>" <?= $stok <= 0 ? 'disabled' : '' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div></div>
                </fieldset>

                <!-- Pratinjau estimasi biaya otomatis (perhitungan akhir tetap dihitung server) -->
                <div class="app-estimate-bar mb-4">
                    <div>
                        <span class="app-stat-label mb-1">Estimasi Total Sementara</span>
                        <span class="small" style="color: var(--color-muted);">Total resmi dihitung otomatis saat pesanan dibuat.</span>
                    </div>
                    <strong class="fs-4 app-num" style="color: var(--color-ink);" id="estimasiPreview">Rp 0</strong>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary btn-lg-cta" type="submit">Buat Pesanan</button>
                    <a class="btn btn-outline-secondary d-inline-flex align-items-center" href="<?= BASE_URL ?>/pelanggan/dashboard">Batal</a>
                </div>
            </div>
        </form>
    </main>
</div></div>
<!-- Skrip toggle fieldset Jasa vs Sparepart & kalkulator estimasi sementara -->
<script>
// Ambil elemen dropdown skenario, kartu skenario visual, dan kedua fieldset.
const scenarioInput = document.getElementById('jenis_order');
const scenarioCards = document.querySelectorAll('[data-scenario-choice]');
const serviceFields = document.getElementById('serviceFields');
const partFields = document.getElementById('partFields');
const estimasiPreview = document.getElementById('estimasiPreview');

function formatIdr(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

function updateEstimatePreview() {
    let total = 0;
    if (!serviceFields.disabled) {
        document.querySelectorAll('.js-layanan-check:checked').forEach(function (el) {
            total += parseFloat(el.getAttribute('data-price') || '0');
        });
    }
    if (!partFields.disabled) {
        document.querySelectorAll('.js-part-qty:not(:disabled)').forEach(function (el) {
            const qty = Math.max(0, parseInt(el.value || '0', 10) || 0);
            const price = parseFloat(el.getAttribute('data-price') || '0');
            total += qty * price;
        });
    }
    estimasiPreview.textContent = formatIdr(total);
}

// Tampilkan/sembunyikan serta aktif/nonaktifkan fieldset sesuai skenario.
function updateOrderFields() {
    // True bila skenario 'sparepart' (Hanya Sparepart).
    const sparepartOnly = scenarioInput.value === 'sparepart';
    // True bila skenario 'jasa' (Hanya Jasa).
    const serviceOnly = scenarioInput.value === 'jasa';
    // Sembunyikan & disable bagian jasa jika Hanya Sparepart.
    serviceFields.hidden = sparepartOnly;
    serviceFields.disabled = sparepartOnly;
    // Sembunyikan & disable bagian sparepart jika Hanya Jasa.
    partFields.hidden = serviceOnly;
    partFields.disabled = serviceOnly;
    scenarioCards.forEach(function (card) {
        card.classList.toggle('is-selected', card.getAttribute('data-scenario-choice') === scenarioInput.value);
    });
    updateEstimatePreview();
}

scenarioCards.forEach(function (card) {
    card.addEventListener('click', function () {
        scenarioInput.value = card.getAttribute('data-scenario-choice');
        updateOrderFields();
    });
});
document.querySelectorAll('.js-layanan-check').forEach(function (el) {
    el.addEventListener('change', updateEstimatePreview);
});
document.querySelectorAll('.js-part-qty').forEach(function (el) {
    el.addEventListener('input', updateEstimatePreview);
});

// Jalankan setiap dropdown berubah.
scenarioInput.addEventListener('change', updateOrderFields);
// Jalankan saat halaman pertama dimuat.
updateOrderFields();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
