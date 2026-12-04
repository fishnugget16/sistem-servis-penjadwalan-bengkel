<?php
/**
 * ============================================================================
 * FILE: helpers/auth_helper.php
 * DESKRIPSI: Kumpulan Fungsi Bantuan Global (Autentikasi, Flash, Redirect, Rupiah).
 * ============================================================================
 * CARA KERJA:
 * File ini berisi fungsi prosedural global yang dimuat sekali oleh Front Controller
 * (lihat di file public/index.php line 33). Fungsi-fungsi ini dapat dipanggil
 * langsung di mana saja (terutama di folder views/ seperti formatRupiah()).
 *
 * CATATAN ARSITEKTUR:
 * Controller yang mewarisi BaseController (lihat di file controllers/BaseController.php line 45)
 * memiliki method OOP sendiri untuk login/role/flash/redirect yang memakai key $_SESSION
 * yang sama ('user_id', 'role', '_flash'). Sedangkan file-file Views aktif memanggil
 * fungsi formatRupiah() dari file ini.
 *
 * KETERGANTUNGAN:
 * - Dimuat oleh: file public/index.php line 33
 * - Memakai konstanta BASE_URL dari file config/app.php line 49
 * - Memakai $_SESSION yang dimulai oleh file config/app.php line 34
 * - formatRupiah() dipanggil oleh banyak file di views/, antara lain:
 *   file views/admin/kelola_layanan.php line 4, file views/admin/kelola_sparepart.php line 4,
 *   file views/admin/laporan_transaksi.php line 4, file views/mitra/order_masuk.php line 4,
 *   file views/pelanggan/dashboard.php line 4, file views/pelanggan/order_form.php line 4,
 *   file views/pelanggan/riwayat_pesanan.php line 4, file views/pelanggan/detail_pesanan.php line 4,
 *   file views/pembayaran/checkout.php line 4, file views/pembayaran/invoice.php line 4.
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama key session ('user_id', 'role', '_flash') diubah di sini, wajib ubah juga di
 *   file controllers/AuthController.php line 79 dan file controllers/BaseController.php line 235.
 * - Bila signature atau nama formatRupiah() diubah, seluruh 10+ file view di atas akan error fatal.
 * ============================================================================
 */

/**
 * isLoggedIn()
 * Mengecek apakah pengguna saat ini sudah login (memiliki session 'user_id' yang tidak kosong).
 *
 * KETERGANTUNGAN:
 * - Dipanggil di: requireLogin() (lihat di line 54)
 * - Key $_SESSION['user_id'] diisi saat login di file controllers/AuthController.php line 79
 * - Padanan OOP di Controller: BaseController::isLoggedIn() (lihat di file controllers/BaseController.php line 235)
 *
 * @return bool True jika sudah login, false jika belum.
 */
function isLoggedIn(): bool
{
    // Memastikan key 'user_id' ada di $_SESSION dan nilainya tidak kosong (bukan null/0/'').
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * requireLogin()
 * Penjaga akses (guard) prosedural: memaksa pengguna login sebelum melanjutkan eksekusi.
 *
 * KETERGANTUNGAN:
 * - Memanggil: isLoggedIn() (line 37), setFlash() (line 105), redirect() (line 158).
 * - Dipanggil oleh: requireRole() (lihat di line 77).
 * - Padanan OOP di Controller: BaseController::requireLogin() (lihat di file controllers/BaseController.php line 273).
 *
 * DAMPAK BILA DIEDIT:
 * - Jika rute login '/login' berubah, perbarui parameter redirect('/login') di sini dan di file public/index.php line 70.
 */
function requireLogin(): void
{
    // Cek status login melalui isLoggedIn() (lihat di line 37).
    if (!isLoggedIn()) {
        // Simpan pesan error sekali-tampil agar ditampilkan di halaman login (lihat di file views/layouts/alert.php line 4).
        setFlash('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        // Alihkan browser ke rute /login dan hentikan eksekusi skrip.
        redirect('/login');
    }
}

/**
 * requireRole()
 * Penjaga otorisasi prosedural: membatasi akses hanya untuk role tertentu.
 *
 * KETERGANTUNGAN:
 * - Memanggil: requireLogin() (line 54), setFlash() (line 105), redirect() (line 158).
 * - Nilai $_SESSION['role'] diisi saat login di file controllers/AuthController.php line 79.
 * - Padanan OOP di Controller: BaseController::requireRole() (lihat di file controllers/BaseController.php line 286).
 *
 * @param array $allowedRoles Daftar string role yang diizinkan (misal ['admin', 'mitra']).
 */
function requireRole(array $allowedRoles): void
{
    // Pastikan pengguna sudah login terlebih dahulu (lihat di line 54).
    requireLogin();

    // Ambil role pengguna aktif dari session; jika tidak ada, gunakan string kosong ''.
    $currentRole = $_SESSION['role'] ?? '';

    // Periksa secara ketat (strict ===) apakah role pengguna ada di daftar $allowedRoles.
    if (!in_array($currentRole, $allowedRoles, true)) {
        // Set notifikasi penolakan akses ke session flash.
        setFlash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        // Kembalikan pengguna ke rute /login.
        redirect('/login');
    }
}

/**
 * setFlash()
 * Menyimpan satu pesan notifikasi sementara (Flash Message) di dalam $_SESSION['_flash'].
 *
 * KETERGANTUNGAN:
 * - Dibaca oleh: getFlash() (line 126) dan BaseController::pullFlash() (lihat di file controllers/BaseController.php line 346).
 * - Padanan OOP di Controller: BaseController::setFlash() (lihat di file controllers/BaseController.php line 336).
 *
 * DAMPAK BILA DIEDIT:
 * - Struktur key $_SESSION['_flash'][$type] harus selalu sama dengan BaseController::setFlash() & pullFlash()
 *   agar pesan tidak gagal terbaca saat render view.
 *
 * @param string $type    Tipe alert ('success' atau 'error').
 * @param string $message Isi teks pesan untuk pengguna.
 */
function setFlash(string $type, string $message): void
{
    // Simpan pesan pada array asosiatif $_SESSION['_flash'] berdasarkan tipenya.
    $_SESSION['_flash'][$type] = $message;
}

/**
 * getFlash()
 * Mengambil satu pesan flash dari $_SESSION['_flash'] lalu langsung menghapusnya (agar muncul sekali saja).
 *
 * KETERGANTUNGAN:
 * - Membaca key $_SESSION['_flash'] yang ditulis oleh setFlash() (line 105) atau BaseController::setFlash().
 * - Catatan: Saat ini BaseController::renderView() memakai BaseController::pullFlash() (lihat di file controllers/BaseController.php line 346)
 *   untuk mengirim variabel $success dan $error ke file views/layouts/alert.php line 4.
 *
 * @return array|null Array ['type' => string, 'message' => string] atau null jika kosong.
 */
function getFlash(): ?array
{
    // Pastikan $_SESSION['_flash'] ada, bertipe array, dan tidak kosong.
    if (!empty($_SESSION['_flash']) && is_array($_SESSION['_flash'])) {
        // Ambil key pertama ('success' atau 'error') sebagai tipe pesan.
        $type = array_key_first($_SESSION['_flash']);
        // Susun array hasil berformat standar ['type', 'message'] dengan casting string eksplisit.
        $flash = [
            'type'    => (string) $type,
            'message' => (string) $_SESSION['_flash'][$type],
        ];
        // Hapus seluruh $_SESSION['_flash'] agar pesan tidak muncul lagi saat halaman di-refresh.
        unset($_SESSION['_flash']);
        // Kembalikan data pesan ke pemanggil.
        return $flash;
    }

    // Tidak ada pesan tersimpan -> kembalikan null.
    return null;
}

/**
 * redirect()
 * Mengalihkan browser ke rute internal aplikasi menggunakan HTTP header Location lalu menghentikan eksekusi skrip.
 *
 * KETERGANTUNGAN:
 * - Menggunakan konstanta BASE_URL (lihat di file config/app.php line 49).
 * - Dipanggil oleh: requireLogin() (line 54) dan requireRole() (line 77).
 * - Padanan OOP di Controller: BaseController::redirect() (lihat di file controllers/BaseController.php line 144).
 *
 * @param string $path Path rute tujuan diawali '/' (contoh: '/login').
 */
function redirect(string $path): void
{
    // Mengirim header HTTP Location gabungan BASE_URL + $path agar browser melakukan request GET ke tujuan.
    header('Location: ' . BASE_URL . $path);
    // Wajib exit agar instruksi PHP di bawah pemanggilan redirect() tidak tetap dijalankan di server.
    exit;
}

/**
 * formatRupiah()
 * Memformat angka numerik (int/float/string DECIMAL dari MySQL) menjadi format mata uang Indonesia 'Rp X.XXX'.
 *
 * KETERGANTUNGAN:
 * - Dipanggil langsung di seluruh template tampilan harga/biaya pada folder views/, seperti:
 *   - file views/admin/kelola_layanan.php line 4
 *   - file views/admin/kelola_sparepart.php line 4
 *   - file views/admin/laporan_transaksi.php line 4
 *   - file views/mitra/order_masuk.php line 4
 *   - file views/pelanggan/dashboard.php line 4
 *   - file views/pelanggan/order_form.php line 4
 *   - file views/pelanggan/riwayat_pesanan.php line 4
 *   - file views/pelanggan/detail_pesanan.php line 4
 *   - file views/pembayaran/checkout.php line 4
 *   - file views/pembayaran/invoice.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Perubahan format (misal menambah ',00' atau mengubah prefix 'Rp ') akan langsung berubah
 *   di seluruh 10 halaman view yang menampilkan nominal uang tersebut.
 *
 * @param float|int|string $angka Nilai nominal uang (misal 75000 atau '75000.00').
 * @return string String mata uang terformat (misal 'Rp 75.000').
 */
function formatRupiah(float|int|string $angka): string
{
    // Cast nilai input ke float, lalu format tanpa desimal (0), pemisah desimal ',', dan pemisah ribuan '.'.
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
