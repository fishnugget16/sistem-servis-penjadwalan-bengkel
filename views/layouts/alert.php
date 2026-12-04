<?php
/**
 * ============================================================================
 * FILE: views/layouts/alert.php
 * DESKRIPSI: Komponen Tampilan Notifikasi Flash Message ($success dan $error).
 * ============================================================================
 * CARA KERJA:
 * Menampilkan kotak alert bertepi membulat (14px sesuai DESIGN.md) untuk $success
 * dan $error yang disuntikkan oleh BaseController::renderView() -> pullFlash(),
 * lengkap dengan tombol tutup (dismissible Bootstrap).
 *
 * KETERGANTUNGAN:
 * - Di-require di dalam area <main> pada seluruh 19 halaman view.
 * - Menerima variabel: $success (?string) dan $error (?string) dari Controller.
 * ============================================================================
 */
?>
<!-- Tampilkan banner sukses bila Controller mengirim pesan $success -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="status">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
            <polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        <div class="flex-grow-1"><?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
<!-- Tampilkan banner error bila Controller mengirim pesan $error -->
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <div class="flex-grow-1"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
