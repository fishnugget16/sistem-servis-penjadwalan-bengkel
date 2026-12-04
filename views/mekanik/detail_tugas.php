<?php
/**
 * ============================================================================
 * FILE: views/mekanik/detail_tugas.php
 * DESKRIPSI: Halaman Detail Tugas Mekanik & Form Pembaruan Progres Berurutan.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan kartu rincian pelanggan, motor, alamat, keluhan (.app-dl-grid),
 * serta kartu form POST /mekanik/progres berisi textarea catatan_mekanik
 * (wajib saat menandai selesai) dan satu tombol maju satu tahap sesuai $statusBerikutnya.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: MekanikController::detailTugas()
 * - Form submit ke: /mekanik/progres -> MekanikController::updateProgres()
 *
 * DAMPAK BILA DIEDIT:
 * - Key array $labelStatus harus cocok dengan nilai $alurStatus di MekanikController.
 * ============================================================================
 */
$pageTitle = 'Detail Tugas — Servisku';
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';

// Peta nilai status langkah berikutnya -> label tombol UI yang ramah dibaca.
$labelStatus = [
    'mekanik_menuju' => 'Berangkat / Mekanik Menuju',
    'dikerjakan'     => 'Mulai Dikerjakan',
    'selesai'        => 'Tandai Selesai',
];
$stepperStages = [
    'diterima_mitra' => 'Ditugaskan',
    'mekanik_menuju' => 'Menuju Lokasi',
    'dikerjakan'     => 'Dikerjakan',
    'selesai'        => 'Selesai',
];
$stTugas      = (string) ($tugas['status'] ?? '');
$stageKeys    = array_keys($stepperStages);
$currentIndex = array_search($stTugas, $stageKeys, true);
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="app-page-title">Tugas #<?= (int) ($tugas['id_pesanan'] ?? 0) ?></h1>
                <p class="app-page-subtitle">Perbarui progres pengerjaan lapangan secara berurutan dan catat hasil servis.</p>
            </div>
            <span class="app-pill <?= $stTugas === 'selesai' ? 'app-pill-success' : 'app-pill-info' ?>"><?= htmlspecialchars($stepperStages[$stTugas] ?? $stTugas, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <!-- Stepper tahapan pengerjaan mekanik -->
        <div class="card app-card mb-4">
            <div class="app-card-body py-3">
                <div class="app-stepper">
                    <?php $stepNum = 1; ?>
                    <?php foreach ($stepperStages as $key => $label): ?>
                        <?php
                        $idx = array_search($key, $stageKeys, true);
                        $isDone = $currentIndex !== false && ($idx < $currentIndex || ($stTugas === 'selesai' && $idx === $currentIndex));
                        $isCurr = $currentIndex !== false && $idx === $currentIndex && $stTugas !== 'selesai';
                        $stepClass = $isDone ? 'is-done' : ($isCurr ? 'is-current' : '');
                        ?>
                        <div class="app-step <?= $stepClass ?>">
                            <span class="app-step-dot"><?= $isDone ? '✓' : $stepNum ?></span>
                            <span class="app-step-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <?php $stepNum++; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kolom informasi pelanggan & lokasi tugas -->
            <div class="col-lg-6">
                <div class="card app-card h-100">
                    <div class="app-card-body">
                        <h2 class="app-section-title">Informasi Tugas</h2>
                        <dl class="row app-dl-grid">
                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars($stepperStages[$stTugas] ?? $stTugas, ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Pelanggan</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($tugas['nama_pelanggan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Motor</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars(trim(($tugas['merk_tipe'] ?? '') . ' ' . ($tugas['plat_nomor'] ?? '')), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Alamat</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) ($tugas['alamat'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                            <dt class="col-sm-4">Keluhan</dt>
                            <dd class="col-sm-8"><?= htmlspecialchars((string) (($tugas['keluhan'] ?? '') !== '' ? $tugas['keluhan'] : '-'), ENT_QUOTES, 'UTF-8') ?></dd>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Kolom form pembaruan progres & catatan mekanik menuju MekanikController::updateProgres() -->
            <div class="col-lg-6">
                <div class="card app-card h-100">
                    <div class="app-card-body">
                        <h2 class="app-section-title">Update Progres Pengerjaan</h2>
                        <form action="<?= BASE_URL ?>/mekanik/progres" method="POST">
                            <input type="hidden" name="id_pesanan" value="<?= (int) ($tugas['id_pesanan'] ?? 0) ?>">
                            <div class="mb-4">
                                <label class="form-label" for="catatan_mekanik">Catatan mekanik <?= $statusBerikutnya === 'selesai' ? '(wajib saat selesai)' : '(opsional)' ?></label>
                                <textarea class="form-control" id="catatan_mekanik" name="catatan_mekanik" rows="4" placeholder="Tuliskan catatan pemeriksaan atau hasil servis..."><?= htmlspecialchars((string) ($tugas['catatan_mekanik'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if (!empty($statusBerikutnya)): ?>
                                    <button class="btn btn-primary" name="status_baru" value="<?= htmlspecialchars((string) $statusBerikutnya, ENT_QUOTES, 'UTF-8') ?>" type="submit">
                                        <?= htmlspecialchars($labelStatus[$statusBerikutnya] ?? $statusBerikutnya, ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                <?php else: ?>
                                    <span class="app-pill app-pill-success">Tugas sudah selesai</span>
                                <?php endif; ?>
                                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/mekanik/dashboard">Kembali</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
