<?php
/**
 * ============================================================================
 * FILE: views/auth/login.php
 * DESKRIPSI: Halaman Formulir Login Pengguna (Publik).
 * ============================================================================
 * CARA KERJA:
 * Menampilkan kartu login terpusat bergaya marketplace DESIGN.md (.app-auth-wrapper +
 * .app-auth-card dengan radius 20px dan shadow float tunggal) yang mengirim POST ke
 * /login (public/index.php -> AuthController::login()).
 *
 * KETERGANTUNGAN:
 * - Dirender oleh: AuthController::showLogin() dan AuthController::login() (controllers/AuthController.php)
 * - Memuat layout: views/layouts/header.php, views/layouts/alert.php, views/layouts/footer.php
 * - Menggunakan gaya dari: public/assets/css/app.css (mengacu views/Styles/css/DESIGN.md)
 *
 * DAMPAK BILA DIEDIT:
 * - Atribut name="email" dan name="password" harus tetap sama dengan yang dibaca oleh
 *   AuthController::login() (controllers/AuthController.php).
 * ============================================================================
 */
// Menetapkan judul halaman untuk tag <title> di layouts/header.php.
$pageTitle = 'Masuk — Servisku';
// Memuat pembuka dokumen HTML, font Inter, Bootstrap CSS, & app.css.
require __DIR__ . '/../layouts/header.php';
?>
<!-- Wrapper terpusat berlatar #f7f7f7 (surface-soft DESIGN.md) -->
<main class="app-auth-wrapper">
    <div style="width: 100%; max-width: 28rem;">
        <!-- Kartu login putih radius 20px + shadow tier tunggal dari DESIGN.md -->
        <section class="app-auth-card">
            <!-- Header brand Servisku beraksen Rausch (#ff385c) -->
            <div class="d-flex align-items-center gap-2 mb-4">
                <span class="app-brand-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                    </svg>
                </span>
                <span class="fw-bold fs-5" style="color: var(--color-ink);">Servisku</span>
            </div>

            <!-- Menampilkan flash error/success dari session (views/layouts/alert.php) -->
            <?php require __DIR__ . '/../layouts/alert.php'; ?>

            <h1 class="app-page-title">Selamat datang kembali</h1>
            <p class="app-page-subtitle mb-4">Masuk ke akun Anda untuk memesan servis atau mengelola bengkel.</p>

            <!-- Mengarah ke rute POST /login pada public/index.php -> AuthController::login() -->
            <form action="<?= BASE_URL ?>/login" method="POST">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <!-- name="email" dibaca oleh $this->input('email') di AuthController::login() -->
                    <input class="form-control" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Kata sandi</label>
                    <!-- name="password" dibaca oleh $_POST['password'] di AuthController::login() -->
                    <div class="app-password-wrap">
                        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                        <button class="app-password-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <!-- CTA utama Rausch (#ff385c) tinggi 48px sesuai button-primary DESIGN.md -->
                <button class="btn btn-primary btn-lg-cta w-100" type="submit">Masuk</button>
            </form>

            <hr class="my-4" style="border-color: var(--color-hairline-soft);">
            <!-- Tautan ke halaman registrasi GET /register (public/index.php) -->
            <p class="text-center mb-0 small" style="color: var(--color-muted);">
                Belum punya akun? <a class="app-link-brand" href="<?= BASE_URL ?>/register">Daftar sekarang</a>
            </p>
        </section>
    </div>
</main>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
    });
});
</script>
<!-- Memuat footer ringan, Bootstrap JS & penutup </body></html> -->
<?php require __DIR__ . '/../layouts/footer.php'; ?>
