<?php
/**
 * ============================================================================
 * FILE: views/layouts/navbar.php
 * DESKRIPSI: Bilah Navigasi Atas (Top Navbar) Bergaya top-nav DESIGN.md.
 * ============================================================================
 * CARA KERJA:
 * Membaca $_SESSION['nama'] dan $_SESSION['role'] (diisi di AuthController::login()),
 * menentukan URL beranda sesuai role ($homePaths), lalu merender top-nav putih bersih
 * dengan bottom hairline 1px (#ebebeb), logo Rausch (#ff385c), chip pengguna,
 * serta tombol Keluar (/logout).
 *
 * KETERGANTUNGAN:
 * - Di-require oleh semua halaman terautentikasi di views/admin/, views/mitra/,
 *   views/mekanik/, views/pelanggan/, dan views/pembayaran/.
 * - Menggunakan BASE_URL (config/app.php) dan gaya .app-topnav (public/assets/css/app.css).
 * - Rute tujuan brand sinkron dengan BaseController::homePathForRole() dan public/index.php.
 * ============================================================================
 */
// Fallback ke array $_SESSION['user'] jika ada modul yang menyimpannya di sub-array.
$currentUser = $_SESSION['user'] ?? [];
// Ambil nama lengkap pengguna aktif dari session (diisi saat login di AuthController.php).
$currentNama = $_SESSION['nama'] ?? $currentUser['nama'] ?? $currentUser['name'] ?? 'Pengguna';
// Ambil role pengguna aktif ('pelanggan'|'mitra'|'mekanik'|'admin').
$currentRole = $_SESSION['role'] ?? '';
// Peta rute dashboard beranda per role (selaras dengan BaseController::homePathForRole()).
$homePaths   = [
    'pelanggan' => '/pelanggan/dashboard',
    'mitra'     => '/mitra/dashboard',
    'mekanik'   => '/mekanik/dashboard',
    'admin'     => '/admin/dashboard',
];
// Tentukan URL tautan brand; fallback ke /login jika role tidak dikenali.
$brandPath = $homePaths[strtolower((string) $currentRole)] ?? '/login';
// Ambil inisial huruf pertama nama pengguna untuk avatar lingkaran.
$namaTrim    = trim((string) $currentNama);
$userInitial = $namaTrim !== '' ? strtoupper(substr($namaTrim, 0, 1)) : 'U';
?>
<!-- Top navigation putih dengan bottom hairline sesuai token top-nav pada DESIGN.md -->
<nav class="navbar app-topnav">
    <div class="container-fluid px-0">
        <!-- Tautan brand dengan ikon Rausch (#ff385c) mengarah ke dashboard role pengguna aktif -->
        <a class="app-brand" href="<?= BASE_URL . $brandPath ?>">
            <span class="app-brand-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                </svg>
            </span>
            <span>Servisku</span>
        </a>
        <!-- Identitas pengguna aktif + tombol keluar -->
        <div class="d-flex align-items-center gap-2 gap-sm-3">
            <div class="app-user-chip">
                <span class="app-user-avatar" aria-hidden="true"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="d-none d-sm-inline"><?= htmlspecialchars((string) $currentNama, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($currentRole !== ''): ?>
                    <span class="app-role-tag"><?= htmlspecialchars((string) $currentRole, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
            <!-- Tombol keluar mengarah ke GET /logout -> AuthController::logout() -->
            <a class="btn btn-outline-secondary btn-sm btn-pill d-inline-flex align-items-center gap-1" href="<?= BASE_URL ?>/logout">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Keluar</span>
            </a>
        </div>
    </div>
</nav>
