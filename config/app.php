<?php
/**
 * ============================================================================
 * FILE: config/app.php
 * DESKRIPSI: Konfigurasi Global Aplikasi Servisku.
 * ============================================================================
 * CARA KERJA:
 * File ini dimuat pertama kali oleh Front Controller (lihat di file public/index.php line 25)
 * sebelum koneksi database, helper, maupun controller dijalankan.
 * Tugas utamanya adalah:
 * 1. Mengaktifkan PHP Session untuk menyimpan status login & flash message.
 * 2. Menyeragamkan zona waktu seluruh fungsi tanggal PHP ke WIB (Asia/Jakarta).
 * 3. Mendefinisikan konstanta BASE_URL (URL publik dasar untuk link & redirect).
 * 4. Mendefinisikan konstanta ROOT_PATH (path fisik folder proyek di server).
 *
 * KETERGANTUNGAN:
 * - Dimuat oleh: file public/index.php line 25
 * - Konstanta BASE_URL dipakai oleh:
 *   - redirect() (lihat di file helpers/auth_helper.php line 158)
 *   - BaseController::url() (lihat di file controllers/BaseController.php line 95)
 *   - Seluruh link/action form pada folder views/ (misal file views/auth/login.php line 30)
 * - Konstanta ROOT_PATH dipakai oleh:
 *   - Router di file public/index.php line 125 untuk memuat file Controller.
 *
 * DAMPAK BILA DIEDIT:
 * - Jika BASE_URL diubah (misalnya pindah domain/folder htdocs), tidak perlu edit
 *   file lain selama semua view/redirect memakai BASE_URL; namun pastikan juga
 *   RewriteRule di file public/.htaccess line 29 sesuai struktur folder.
 * - Jika session atau timezone diubah di sini, cek juga file controllers/BaseController.php line 45
 *   karena BaseController juga memanggil date_default_timezone_set & session_start sebagai pengaman.
 * ============================================================================
 */

// Mengecek apakah status session PHP saat ini belum aktif (PHP_SESSION_NONE).
// Wajib dicek sebelum memanggil session_start() agar tidak muncul warning "session already active".
if (session_status() === PHP_SESSION_NONE) {
    // Memulai / melanjutkan sesi PHP agar superglobal $_SESSION siap menyimpan data user_id, role, dan _flash.
    // Nilai $_SESSION ini nanti diisi saat login (lihat di file controllers/AuthController.php line 79)
    // dan dibaca di seluruh controller (lihat di file controllers/BaseController.php line 235).
    session_start();
}

// Mengatur zona waktu default seluruh fungsi date() dan DateTime PHP ke Asia/Jakarta (WIB / UTC+7).
// Penting agar validasi jadwal servis masa depan (lihat di file controllers/PesananController.php line 74)
// dan pencatatan waktu lokal sesuai dengan zona waktu server & pengguna Indonesia.
// Bila diedit ke zona lain, periksa juga setting yang sama di file controllers/BaseController.php line 45.
date_default_timezone_set('Asia/Jakarta');

// Mendefinisikan konstanta global BASE_URL yang menunjuk ke folder public/ aplikasi.
// Nilai ini dipakai saat membangun URL redirect dan atribut href/action di seluruh file views/.
// Bila folder proyek di htdocs diubah namanya, cukup ubah konstanta ini tanpa mengedit seluruh file views/.
define('BASE_URL', 'http://localhost/sistem-servis-penjadwalan-bengkel/public');

// Mendefinisikan konstanta global ROOT_PATH berisi path absolut folder induk (root) proyek.
// dirname(__DIR__) naik satu tingkat dari folder config/ ke C:\...\sistem-servis-penjadwalan-bengkel.
// Dipakai oleh router (lihat di file public/index.php line 125) untuk memanggil file di controllers/.
define('ROOT_PATH', dirname(__DIR__));
