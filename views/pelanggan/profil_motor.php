<?php
/**
 * ============================================================================
 * FILE: views/pelanggan/profil_motor.php
 * DESKRIPSI: Halaman Edit Profil Pelanggan & CRUD Daftar Unit Motor.
 * ============================================================================
 * CARA KERJA:
 * 1. Form Profil (POST /pelanggan/profil -> PelangganController::updateProfil()):
 *    mengubah no_hp dan alamat_utama pelanggan di dalam .app-card.
 * 2. Form Motor (POST /pelanggan/motor/store atau /update):
 *    otomatis beralih ke mode edit jika $motorEdit['id_motor'] terisi dari '?edit=ID'.
 * 3. Tabel Daftar Motor: menampilkan motor milik pelanggan dengan pill plat nomor & tombol Ubah/Hapus.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: PelangganController::profilMotor()
 * - Submit ke: /pelanggan/profil, /pelanggan/motor/store, /pelanggan/motor/update, /pelanggan/motor/delete
 *
 * DAMPAK BILA DIEDIT:
 * - Name input (no_hp, alamat_utama, id_motor, merk_tipe, plat_nomor) harus sama dengan
 *   yang dibaca di PelangganController::updateProfil() & bacaInputMotor().
 * ============================================================================
 */
$pageTitle = 'Profil & Motor — Servisku';
$motorEdit = $motorEdit ?? [];
$isEdit    = !empty($motorEdit['id_motor']);
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/navbar.php';
?>
<div class="container-fluid app-shell"><div class="row g-0">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>
    <main class="col-md-9 col-lg-10 app-main">
        <?php require __DIR__ . '/../layouts/alert.php'; ?>

        <div class="app-page-header">
            <h1 class="app-page-title">Profil &amp; Unit Motor</h1>
            <p class="app-page-subtitle">Perbarui kontak alamat utama serta kelola daftar motor Anda.</p>
        </div>

        <div class="row g-4 mb-4">
            <!-- Form ubah profil pelanggan menuju PelangganController::updateProfil() -->
            <div class="col-lg-6">
                <form action="<?= BASE_URL ?>/pelanggan/profil" method="POST" class="card app-card h-100">
                    <div class="app-card-body d-flex flex-column">
                        <h2 class="app-section-title">Profil Pelanggan</h2>
                        <div class="mb-3">
                            <label class="form-label" for="no_hp">Nomor HP</label>
                            <input class="form-control" id="no_hp" name="no_hp" value="<?= htmlspecialchars((string) ($profil['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-4 flex-grow-1">
                            <label class="form-label" for="alamat_utama">Alamat utama</label>
                            <textarea class="form-control" id="alamat_utama" name="alamat_utama" required><?= htmlspecialchars((string) ($profil['alamat_utama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div>
                            <button class="btn btn-primary" type="submit">Simpan Profil</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Form tambah / ubah motor menuju PelangganController::storeMotor() / updateMotor() -->
            <div class="col-lg-6">
                <form action="<?= BASE_URL ?>/pelanggan/motor/<?= $isEdit ? 'update' : 'store' ?>" method="POST" class="card app-card h-100">
                    <div class="app-card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="app-section-title mb-0"><?= $isEdit ? 'Ubah Unit Motor' : 'Tambah Unit Motor' ?></h2>
                            <?php if ($isEdit): ?>
                                <span class="app-pill app-pill-primary">Mode Edit</span>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="id_motor" value="<?= htmlspecialchars((string) ($motorEdit['id_motor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label" for="merk_tipe">Merk &amp; Tipe Motor</label>
                            <input class="form-control" id="merk_tipe" name="merk_tipe" placeholder="Contoh: Honda Vario 160" value="<?= htmlspecialchars((string) ($motorEdit['merk_tipe'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-4 flex-grow-1">
                            <label class="form-label" for="plat_nomor">Nomor Polisi / Plat Nomor</label>
                            <input class="form-control" id="plat_nomor" name="plat_nomor" placeholder="Contoh: B 4321 XYZ" value="<?= htmlspecialchars((string) ($motorEdit['plat_nomor'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Perbarui Motor' : 'Tambah Motor' ?></button>
                            <?php if ($isEdit): ?>
                                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pelanggan/profil">Batal</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <h2 class="app-section-title">Daftar Motor Saya</h2>
        <!-- Tabel daftar unit motor milik pelanggan -->
        <div class="app-table-card">
            <?php if (empty($motorList)): ?>
                <div class="app-empty-state">
                    <p class="app-empty-title">Belum ada motor terdaftar</p>
                    <p class="app-empty-desc">Tambahkan unit motor Anda menggunakan formulir di atas untuk mempercepat pemesanan servis.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Merk &amp; Tipe</th><th>Plat Nomor</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($motorList as $motor): ?>
                        <tr>
                            <td class="fw-medium" style="color: var(--color-ink);"><?= htmlspecialchars((string) ($motor['merk_tipe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="app-plate-pill"><?= htmlspecialchars((string) ($motor['plat_nomor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pelanggan/profil?edit=<?= (int) ($motor['id_motor'] ?? 0) ?>">Ubah</a>
                                    <form class="d-inline" action="<?= BASE_URL ?>/pelanggan/motor/delete" method="POST" onsubmit="return confirm('Hapus motor ini?');">
                                        <input type="hidden" name="id_motor" value="<?= (int) ($motor['id_motor'] ?? 0) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </main>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
