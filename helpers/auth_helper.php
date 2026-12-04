<?php
// Line 1: Tag pembuka skrip PHP.

/**
 * Kumpulan Fungsi Bantuan (Helper) Autentikasi, Otorisasi, & Format Tampilan
 *
 * File ini dimuat secara global di public/index.php line 16
 * sehingga seluruh fungsi di dalamnya bisa langsung dipanggil di Controller maupun View.
 */

/**
 * Mengecek apakah pengguna saat ini sudah login atau belum.
 * Dipanggil di: helpers/auth_helper.php line 26 (di dalam fungsi requireLogin).
 *
 * @return bool True jika session 'user_id' tersedia, false jika belum login.
 */
function isLoggedIn(): bool
{
    // Line 18: Memeriksa keberadaan key 'user_id' di dalam superglobal $_SESSION.
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Memaksa pengguna untuk login terlebih dahulu sebelum mengakses halaman tertentu.
 * Dipanggil di: BaseController.php dan helpers/auth_helper.php line 42 (requireRole).
 */
function requireLogin(): void
{
    // Line 28: Jika belum login (memanggil fungsi isLoggedIn() di line 16 file ini), arahkan paksa ke halaman login.
    if (!isLoggedIn()) {
        setFlash('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('/login');
    }
}

/**
 * Membatasi akses halaman hanya untuk peran (role) tertentu (misal: 'admin', 'pelanggan', 'mekanik').
 * Dipanggil di: Awal method pada AdminKatalogController, PelangganController, dan MekanikController.
 *
 * @param array $allowedRoles Daftar role yang diizinkan masuk (contoh: ['admin']).
 */
function requireRole(array $allowedRoles): void
{
    // Line 44: Pastikan user sudah login terlebih dahulu (memanggil fungsi requireLogin() di line 25 file ini).
    requireLogin();

    // Line 47: Ambil role user yang sedang login dari session (di-set saat proses login di AuthController.php).
    $currentRole = $_SESSION['role'] ?? '';

    // Line 50: Jika role user tidak ada di dalam daftar yang diizinkan, tolak akses dan kembalikan ke dashboard/login.
    if (!in_array($currentRole, $allowedRoles, true)) {
        setFlash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect('/login');
    }
}

/**
 * Menyimpan pesan notifikasi sementara (Flash Message) ke dalam session.
 * Pesan ini akan ditampilkan satu kali oleh komponen views/layouts/alert.php.
 *
 * @param string $type Jenis notifikasi ('success' atau 'error').
 * @param string $message Isi teks pesan yang akan ditampilkan ke pengguna.
 */
function setFlash(string $type, string $message): void
{
    // Line 65: Menyimpan tipe dan teks pesan ke key $_SESSION['_flash'] (selaras dengan BaseController).
    $_SESSION['_flash'][$type] = $message;
}

/**
 * Mengambil sekaligus menghapus Flash Message dari session agar tidak muncul terus-menerus saat halaman di-refresh.
 * Dipanggil di: views/layouts/alert.php atau BaseController::pullFlash().
 *
 * @return array|null Array berisi ['type', 'message'] atau null jika tidak ada pesan.
 */
function getFlash(): ?array
{
    // Line 80: Cek apakah ada pesan tersimpan di session.
    if (!empty($_SESSION['_flash']) && is_array($_SESSION['_flash'])) {
        $type = array_key_first($_SESSION['_flash']);
        $flash = [
            'type'    => (string) $type,
            'message' => (string) $_SESSION['_flash'][$type],
        ];
        unset($_SESSION['_flash']);
        return $flash;
    }

    // Line 89: Kembalikan null jika tidak ada notifikasi.
    return null;
}

/**
 * Mengalihkan (redirect) browser pengguna ke rute URL internal aplikasi dan menghentikan eksekusi skrip.
 * Dipanggil di: BaseController.php dan berbagai Controller setelah proses simpan/hapus data.
 *
 * @param string $path Rute tujuan (contoh: '/pesanan/riwayat').
 */
function redirect(string $path): void
{
    // Line 101: Menggabungkan BASE_URL (dari config/app.php line 20) dengan path tujuan pada header HTTP Location.
    header('Location: ' . BASE_URL . $path);
    // Line 103: Menghentikan eksekusi kode PHP setelah perintah redirect agar baris di bawahnya tidak ikut dijalankan.
    exit;
}

/**
 * Memformat angka desimal/integer menjadi format mata uang Rupiah Indonesia.
 * Dipanggil di: File-file tampilan di dalam folder views/ (seperti detail_pesanan.php, checkout.php, laporan_transaksi.php).
 *
 * @param float|int|string $angka Nilai nominal uang.
 * @return string String terformat (contoh: 'Rp 75.000').
 */
function formatRupiah(float|int|string $angka): string
{
    // Line 115: Mengubah angka menjadi format ribuan dipisah titik tanpa angka di belakang koma.
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}