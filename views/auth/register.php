<?php
/**
 * ============================================================================
 * FILE: views/auth/register.php
 * DESKRIPSI: Halaman Formulir Pendaftaran Akun Baru (Pelanggan atau Mekanik).
 * ============================================================================
 * CARA KERJA:
 * 1. Menampilkan kartu registrasi terpusat (.app-auth-wrapper + .app-auth-card)
 *    dengan pemilih role ('pelanggan' atau 'mekanik').
 * 2. JavaScript toggleRoleFields() menyembunyikan sekaligus menonaktifkan (disabled)
 *    fieldset yang tidak sesuai role terpilih agar browser hanya mengirim field relevan.
 * 3. Mengisi ulang nilai lama ($old) jika validasi di server gagal.
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AuthController::showRegister() dan AuthController::register()
 * - Variabel dari Controller: $old (array isian sebelumnya) dan $mitraList (mitra aktif dari MitraMekanikModel).
 * - Memuat layout: views/layouts/header.php, views/layouts/alert.php, views/layouts/footer.php.
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama input ('role', 'nama', 'email', 'no_hp', 'alamat_utama', 'id_mitra', 'spesialisasi',
 *   'password', 'konfirmasi_password') atau ID #role/#pelangganFields/#mekanikFields diubah,
 *   wajib sesuaikan AuthController::register() dan skrip JS di bawah.
 * ============================================================================
 */
// Set judul halaman tab browser.
$pageTitle    = 'Daftar Akun — Servisku';
// Fallback array kosong jika $old tidak dikirim saat buka form pertama kali.
$old          = $old ?? [];
// Role default saat form dibuka adalah 'pelanggan'.
$selectedRole = $old['role'] ?? 'pelanggan';
require __DIR__ . '/../layouts/header.php';
?>
<main class="app-auth-wrapper">
    <div style="width: 100%; max-width: 34rem;">
        <section class="app-auth-card">
            <!-- Header brand Servisku -->
            <div class="d-flex align-items-center gap-2 mb-4">
                <span class="app-brand-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                    </svg>
                </span>
                <span class="fw-bold fs-5" style="color: var(--color-ink);">Servisku</span>
            </div>

            <!-- Tampilkan alert error validasi / success dari AuthController -->
            <?php require __DIR__ . '/../layouts/alert.php'; ?>

            <h1 class="app-page-title">Buat akun baru</h1>
            <p class="app-page-subtitle mb-4">Daftar sebagai pelanggan untuk memesan servis, atau sebagai mekanik bengkel mitra.</p>

            <!-- Form dikirim via POST /register -> AuthController::register() -->
            <form action="<?= BASE_URL ?>/register" method="POST">
                <div class="mb-3">
                    <label class="form-label d-block mb-2" for="role">Daftar sebagai</label>
                    <!-- Pilihan role dibatasi hanya pelanggan & mekanik; disinkronkan dengan kartu visual di bawah -->
                    <select class="form-select visually-hidden" id="role" name="role" required aria-hidden="true" tabindex="-1">
                        <option value="pelanggan" <?= $selectedRole === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                        <option value="mekanik" <?= $selectedRole === 'mekanik' ? 'selected' : '' ?>>Mekanik</option>
                    </select>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="app-choice-card w-100 text-start <?= $selectedRole === 'pelanggan' ? 'is-selected' : '' ?>" data-role-choice="pelanggan">
                                <span class="app-icon-circle" style="width: 34px; height: 34px;" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </span>
                                <span>
                                    <span class="d-block fw-semibold small" style="color: var(--color-ink);">Pelanggan</span>
                                    <span class="d-block" style="font-size: 12px; color: var(--color-muted);">Pesan servis &amp; part</span>
                                </span>
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="app-choice-card w-100 text-start <?= $selectedRole === 'mekanik' ? 'is-selected' : '' ?>" data-role-choice="mekanik">
                                <span class="app-icon-circle" style="width: 34px; height: 34px;" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                </span>
                                <span>
                                    <span class="d-block fw-semibold small" style="color: var(--color-ink);">Mekanik</span>
                                    <span class="d-block" style="font-size: 12px; color: var(--color-muted);">Bengkel mitra</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="nama">Nama lengkap</label>
                        <input class="form-control" id="nama" name="nama" type="text" autocomplete="name" placeholder="Nama lengkap" value="<?= htmlspecialchars((string) ($old['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="no_hp">Nomor HP</label>
                        <input class="form-control" id="no_hp" name="no_hp" type="tel" autocomplete="tel" placeholder="081234567890" value="<?= htmlspecialchars((string) ($old['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <!-- Fieldset khusus Pelanggan: otomatis disembunyikan/disabled oleh JS saat memilih Mekanik -->
                <fieldset id="pelangganFields" class="app-fieldset mb-3">
                    <legend class="float-none w-auto">Data Pelanggan</legend>
                    <label class="form-label" for="alamat_utama">Alamat utama</label>
                    <textarea class="form-control" id="alamat_utama" name="alamat_utama" placeholder="Alamat lengkap lokasi servis atau pengiriman"><?= htmlspecialchars((string) ($old['alamat_utama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </fieldset>

                <!-- Fieldset khusus Mekanik: otomatis disembunyikan/disabled oleh JS saat memilih Pelanggan -->
                <fieldset id="mekanikFields" class="app-fieldset mb-3">
                    <legend class="float-none w-auto">Data Mekanik Mitra</legend>
                    <div class="mb-3">
                        <label class="form-label" for="id_mitra">Mitra bengkel</label>
                        <select class="form-select" id="id_mitra" name="id_mitra">
                            <option value="">-- Pilih bengkel mitra --</option>
                            <!-- Iterasi daftar bengkel berstatus 'aktif' dari MitraMekanikModel::getMitraAktif() -->
                            <?php foreach (($mitraList ?? []) as $mitra): ?>
                                <option value="<?= (int) $mitra['id_mitra'] ?>" <?= (int) ($old['id_mitra'] ?? 0) === (int) $mitra['id_mitra'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $mitra['nama_bengkel'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $mitra['area_cakupan'], ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="spesialisasi">Spesialisasi (opsional)</label>
                        <input class="form-control" id="spesialisasi" name="spesialisasi" type="text" placeholder="Contoh: Mesin Matic & Injeksi" value="<?= htmlspecialchars((string) ($old['spesialisasi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </fieldset>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Kata sandi (min. 8 karakter)</label>
                        <div class="app-password-wrap">
                            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" required>
                            <button class="app-password-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="konfirmasi_password">Ulangi kata sandi</label>
                        <div class="app-password-wrap">
                            <input class="form-control" id="konfirmasi_password" name="konfirmasi_password" type="password" autocomplete="new-password" minlength="8" placeholder="Ulangi kata sandi" required>
                            <button class="app-password-toggle" type="button" data-toggle-password="konfirmasi_password" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CTA utama Rausch (#ff385c) tinggi 48px sesuai button-primary DESIGN.md -->
                <button class="btn btn-primary btn-lg-cta w-100" type="submit">Daftar Sekarang</button>
            </form>

            <hr class="my-4" style="border-color: var(--color-hairline-soft);">
            <!-- Tautan balik ke halaman login -->
            <p class="text-center mb-0 small" style="color: var(--color-muted);">
                Sudah punya akun? <a class="app-link-brand" href="<?= BASE_URL ?>/login">Masuk di sini</a>
            </p>
        </section>
    </div>
</main>
<!-- Skrip toggle tampilan field Pelanggan vs Mekanik berdasarkan nilai dropdown #role -->
<script>
// Ambil elemen dropdown role, kartu pilihan visual, dan kedua fieldset profil.
const roleSelect = document.getElementById('role');
const roleCards = document.querySelectorAll('[data-role-choice]');
const pelangganFields = document.getElementById('pelangganFields');
const mekanikFields = document.getElementById('mekanikFields');
// Fungsi untuk menyinkronkan visibilitas dan status disabled kedua fieldset serta highlight kartu.
function toggleRoleFields() {
    // True jika pengguna memilih role 'mekanik'.
    const isMekanik = roleSelect.value === 'mekanik';
    // Sembunyikan & nonaktifkan fieldset pelanggan jika memilih mekanik.
    pelangganFields.hidden = isMekanik;
    pelangganFields.disabled = isMekanik;
    // Sembunyikan & nonaktifkan fieldset mekanik jika memilih pelanggan.
    mekanikFields.hidden = !isMekanik;
    mekanikFields.disabled = !isMekanik;
    roleCards.forEach(function (card) {
        card.classList.toggle('is-selected', card.getAttribute('data-role-choice') === roleSelect.value);
    });
}
roleCards.forEach(function (card) {
    card.addEventListener('click', function () {
        roleSelect.value = card.getAttribute('data-role-choice');
        toggleRoleFields();
    });
});
// Jalankan toggle setiap kali pilihan dropdown role berubah.
roleSelect.addEventListener('change', toggleRoleFields);
// Jalankan sekali saat halaman pertama dimuat (menjaga state $selectedRole dari $old).
toggleRoleFields();

document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
    });
});
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
