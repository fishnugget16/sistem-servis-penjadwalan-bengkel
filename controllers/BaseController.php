<?php
/**
 * ============================================================================
 * FILE: controllers/BaseController.php
 * DESKRIPSI: Kelas Induk Abstrak (Abstract Parent Class) untuk Seluruh Controller.
 * ============================================================================
 * CARA KERJA:
 * 1. Menyimpan koneksi $db (PDO) yang disuntikkan oleh Front Controller (file public/index.php line 125).
 * 2. Menyimpan konstanta role & status agar tidak terjadi typo string di controller anak.
 * 3. Menyediakan helper rendering view (renderView), navigasi (url, redirect, jsonResponse),
 *    pembacaan input aman (isPost, requirePost, input, queryInt), otorisasi session
 *    (isLoggedIn, currentUserId, currentRole, currentProfilId, requireLogin, requireRole, homePathForRole),
 *    flash message (setFlash, pullFlash), serta penerjemah PDOException (dbErrorMessage).
 *
 * KETERGANTUNGAN:
 * - Dimuat oleh: file public/index.php line 125 dan seluruh 7 controller anak:
 *   - file controllers/AuthController.php line 38
 *   - file controllers/AdminKatalogController.php line 42
 *   - file controllers/PelangganController.php line 36
 *   - file controllers/PesananController.php line 41
 *   - file controllers/MitraController.php line 39
 *   - file controllers/MekanikController.php line 35
 *   - file controllers/PembayaranController.php line 38
 * - Menggunakan BASE_URL dari file config/app.php line 49
 * - Session key ('user_id', 'role', 'profil_id', '_flash') diisi oleh file controllers/AuthController.php line 79
 *   dan juga selaras dengan file helpers/auth_helper.php line 37.
 *
 * DAMPAK BILA DIEDIT:
 * - Bila signature atau nama helper (renderView, redirect, requireRole, input, queryInt,
 *   setFlash, dbErrorMessage) diubah, seluruh 7 controller anak di atas wajib ikut diubah!
 * - Bila konstanta ROLE_* atau STATUS_* diubah, wajib sinkronkan dengan ENUM di
 *   file query/database/database.sql line 81 & file query/database/database.sql line 338
 *   serta file models/PesananModel.php line 52.
 * ============================================================================
 */

// Menjaga konsistensi zona waktu WIB apabila BaseController dimuat secara terpisah (selaras dengan file config/app.php line 43).
date_default_timezone_set('Asia/Jakarta');

// Memastikan session PHP aktif sebelum controller mengakses $_SESSION (selaras dengan file config/app.php line 34).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kata kunci 'abstract' artinya BaseController hanya untuk diwarisi oleh controller anak, tidak di-new langsung.
abstract class BaseController
{
    // =========================================================================
    // BAGIAN 1: KONSTANTA ROLE & STATUS (SINKRON DENGAN ENUM DATABASE)
    // =========================================================================

    /** Konstanta role sesuai ENUM USERS.role di file query/database/database.sql line 81. */
    const ROLE_PELANGGAN = 'pelanggan';
    const ROLE_ADMIN     = 'admin';
    const ROLE_MEKANIK   = 'mekanik';
    const ROLE_MITRA     = 'mitra';

    /** Konstanta alur PESANAN.status di file query/database/database.sql line 338. */
    const STATUS_MENUNGGU   = 'menunggu';
    const STATUS_DITERIMA   = 'diterima_mitra';
    const STATUS_MENUJU     = 'mekanik_menuju';
    const STATUS_DIKERJAKAN = 'dikerjakan';
    const STATUS_SELESAI    = 'selesai';

    /** Konstanta status MEKANIK.status_ketersediaan di file query/database/database.sql line 219. */
    const MEKANIK_TERSEDIA = 'tersedia';
    const MEKANIK_BERTUGAS = 'bertugas';

    /** Konstanta status MITRA_BENGKEL.status_aktif di file query/database/database.sql line 176. */
    const MITRA_AKTIF         = 'aktif';
    const MITRA_NONAKTIF      = 'nonaktif';
    const MITRA_SUSPEND       = 'suspended';
    const MITRA_TERVERIFIKASI = 'aktif';

    /** Konstanta status lunas pada PEMBAYARAN.status di file query/database/database.sql line 465. */
    const BAYAR_LUNAS = 'lunas';

    /** Koneksi PDO opsional yang disuntikkan oleh Router (file public/index.php line 125) ke semua model. */
    protected ?PDO $db = null;

    /**
     * __construct()
     * Menyimpan objek PDO dari Front Controller agar diteruskan ke Model saat konstruktor anak berjalan.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo;
    }

    // =========================================================================
    // BAGIAN 2: HELPER TAMPILAN & NAVIGASI
    // =========================================================================

    /**
     * url()
     * Menggabungkan BASE_URL (file config/app.php line 49) dengan path rute menjadi URL lengkap.
     * Dipanggil oleh: redirect() (lihat di line 144).
     */
    protected function url(string $path): string
    {
        // Gunakan BASE_URL jika sudah didefinisikan, atau '' sebagai fallback.
        $base = defined('BASE_URL') ? BASE_URL : '';
        // Pastikan hanya ada satu '/' pemisah di antara $base dan $path.
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    /**
     * renderView()
     * Memuat file template di folder views/ dan mengekstrak array $data menjadi variabel PHP di dalam View.
     *
     * CARA KERJA:
     * 1. Mengambil dan menghapus flash message via pullFlash() (line 346).
     * 2. Menyuntikkan variabel default $success & $error ke $data (bisa ditimpa bila controller mengirim $error langsung).
     * 3. Mengecek keberadaan file views/$view.php; jika tidak ada, tampilkan HTTP 404.
     * 4. Mengekstrak array $data menjadi variabel lokal via extract(..., EXTR_SKIP) lalu me-require file view.
     *
     * KETERGANTUNGAN:
     * - Memanggil: pullFlash() (lihat di line 346).
     * - Dipanggil oleh hampir seluruh method tampilan di 7 controller anak.
     * - Variabel $success dan $error yang disuntikkan otomatis dibaca oleh file views/layouts/alert.php line 4.
     */
    protected function renderView(string $view, array $data = []): void
    {
        // Ambil pesan flash sekali-tampil dari session lalu hapus.
        $flash = $this->pullFlash();
        // Gabungkan flash ke $data; $data dari controller (kanan) meng-override flash bila key sama.
        $data = array_merge(['success' => $flash['success'], 'error' => $flash['error']], $data);
        // Susun path fisik file view di folder views/.
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        // Jika template tidak ditemukan, kirim status 404 dan pesan aman (di-escape htmlspecialchars).
        if (!file_exists($viewFile)) {
            http_response_code(404);
            echo 'View tidak ditemukan: ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
            return;
        }
        // Ubah tiap key asosiatif di $data menjadi variabel PHP ($pesanan, $motorList, dll);
        // EXTR_SKIP mencegah penimpaan variabel internal ($view, $data, $flash, $viewFile).
        extract($data, EXTR_SKIP);
        // Jalankan file template HTML+PHP yang diminta.
        require $viewFile;
    }

    /**
     * redirect()
     * Mengalihkan browser ke rute tujuan menggunakan pola Post-Redirect-Get lalu menghentikan skrip (exit).
     *
     * KETERGANTUNGAN:
     * - Memanggil: url() (lihat di line 95).
     * - Dipanggil oleh seluruh controller anak setelah operasi POST / validasi gagal / belum login.
     */
    protected function redirect(string $path): void
    {
        // Kirim header HTTP Location agar browser melakukan request GET ke rute tujuan.
        header('Location: ' . $this->url($path));
        // Wajib exit agar baris PHP di bawahnya tidak ikut dieksekusi.
        exit;
    }

    /**
     * jsonResponse()
     * Mengirim respons berformat JSON beserta status HTTP-nya (disediakan untuk endpoint AJAX/API).
     */
    protected function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =========================================================================
    // BAGIAN 3: HELPER PEMBACAAN INPUT HTTP
    // =========================================================================

    /**
     * isPost()
     * Mengecek apakah request HTTP saat ini menggunakan metode POST.
     */
    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    /**
     * requirePost()
     * Memastikan method controller pengubah data hanya bisa diakses via POST.
     * Jika diakses via GET, set flash error dan redirect ke $fallbackPath.
     *
     * KETERGANTUNGAN:
     * - Memanggil: isPost() (line 176), setFlash() (line 336), redirect() (line 144).
     * - Dipanggil di baris awal method store/update/delete/prosesBayar/terimaOrder/updateProgres.
     */
    protected function requirePost(string $fallbackPath): void
    {
        if (!$this->isPost()) {
            $this->setFlash('error', 'Permintaan tidak valid.');
            $this->redirect($fallbackPath);
        }
    }

    /**
     * input()
     * Mengambil satu nilai string dari $_POST[$key] dan melakukan trim spasi tepi.
     * Mengembalikan $default jika key tidak ada atau bukan bertipe string (misal array).
     */
    protected function input(string $key, string $default = ''): string
    {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return $default;
        }
        return trim($_POST[$key]);
    }

    /**
     * queryInt()
     * Mengambil parameter bilangan bulat (seperti id atau edit) dari $_POST lebih dulu,
     * atau dari $_GET jika tidak ada di $_POST, atau $default jika keduanya tidak ada.
     */
    protected function queryInt(string $key, int $default = 0): int
    {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            return (int) $_POST[$key];
        }
        if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
            return (int) $_GET[$key];
        }
        return $default;
    }

    // =========================================================================
    // BAGIAN 4: SESSION LOGIN & OTORISASI ROLE
    // =========================================================================

    /**
     * isLoggedIn()
     * Mengecek apakah $_SESSION['user_id'] sudah terisi (diisi oleh file controllers/AuthController.php line 79).
     */
    protected function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * currentUserId()
     * Mengembalikan ID akun tabel USERS yang sedang login dari $_SESSION['user_id'], atau null.
     */
    protected function currentUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    /**
     * currentRole()
     * Mengembalikan role pengguna yang sedang login dari $_SESSION['role'], atau null.
     */
    protected function currentRole(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    /**
     * currentProfilId()
     * Mengembalikan ID tabel profil anak yang disimpan di $_SESSION['profil_id'] saat login:
     * pelanggan -> id_pelanggan, mekanik -> id_mekanik, mitra -> id_mitra, admin -> id_admin/null.
     * (Diisi oleh file controllers/AuthController.php line 79 via file models/UserModel.php line 149).
     */
    protected function currentProfilId(): ?int
    {
        return isset($_SESSION['profil_id']) ? (int)$_SESSION['profil_id'] : null;
    }

    /**
     * requireLogin()
     * Mengarahkan pengguna ke /login jika belum login.
     * Dipanggil oleh: requireRole() (line 286) dan file controllers/PembayaranController.php line 55.
     */
    protected function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            $this->setFlash('error', 'Silakan login terlebih dahulu.');
            $this->redirect('/login');
        }
    }

    /**
     * requireRole()
     * Membatasi akses halaman/aksi hanya untuk role yang diizinkan.
     * Bila role tidak cocok, pengguna diarahkan balik ke dashboard rolenya sendiri via homePathForRole().
     *
     * KETERGANTUNGAN:
     * - Dipanggil di __construct() atau method di AdminKatalogController, PelangganController,
     *   PesananController, MitraController, MekanikController, dan PembayaranController.
     */
    protected function requireRole($roles): void
    {
        // Pastikan sudah login dulu.
        $this->requireLogin();
        // Normalkan $roles menjadi array agar string tunggal maupun array diproses seragam.
        $roles = (array)$roles;
        // Jika role saat ini tidak berada di daftar whitelist $roles, tolak dan redirect ke dashboardnya sendiri.
        if (!in_array($this->currentRole(), $roles, true)) {
            $this->setFlash('error', 'Anda tidak punya akses ke halaman tersebut.');
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
    }

    /**
     * homePathForRole()
     * Mengembalikan rute dashboard beranda sesuai role pengguna.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: requireRole() (line 286) dan AuthController::showLogin/login/showRegister.
     * - Rute tujuan harus terdaftar di file public/index.php line 60.
     */
    protected function homePathForRole(string $role): string
    {
        switch ($role) {
            case self::ROLE_PELANGGAN:
                return '/pelanggan/dashboard';
            case self::ROLE_ADMIN:
                return '/admin/dashboard';
            case self::ROLE_MEKANIK:
                return '/mekanik/dashboard';
            case self::ROLE_MITRA:
                return '/mitra/dashboard';
            default:
                return '/login';
        }
    }

    // =========================================================================
    // BAGIAN 5: FLASH MESSAGE
    // =========================================================================

    /**
     * setFlash()
     * Menyimpan pesan notifikasi sekali-tampil ke $_SESSION['_flash'][$type].
     * (Selaras dengan file helpers/auth_helper.php line 105).
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    /**
     * pullFlash()
     * Mengambil pesan 'success' dan 'error' dari $_SESSION['_flash'] lalu langsung menghapusnya.
     * Dipanggil otomatis oleh renderView() (line 108).
     */
    protected function pullFlash(): array
    {
        $hasil = [
            'success' => $_SESSION['_flash']['success'] ?? null,
            'error'   => $_SESSION['_flash']['error'] ?? null,
        ];
        unset($_SESSION['_flash']);
        return $hasil;
    }

    // =========================================================================
    // BAGIAN 6: PENERJEMAH ERROR DATABASE
    // =========================================================================

    /**
     * dbErrorMessage()
     * Mengonversi PDOException menjadi pesan error ramah pengguna sesuai kode error MySQL/SQLSTATE:
     * - SQLSTATE 45000 : Error SIGNAL buatan Trigger database -> tampilkan pesan trigger.
     * - Kode 1062      : Duplicate entry (UNIQUE KEY, misal email atau plat nomor kembar).
     * - Kode 1451      : Foreign key parent constraint (gagal hapus karena dipakai transaksi lain).
     * - Kode 1452      : Foreign key child constraint (referensi ID tidak ditemukan).
     * - Lainnya        : Catat ke error_log() server dan tampilkan pesan $fallback yang aman.
     *
     * KETERGANTUNGAN:
     * - Dipanggil di blok catch (PDOException $e) hampir seluruh Controller anak.
     */
    protected function dbErrorMessage(PDOException $e, string $fallback): string
    {
        $sqlState   = (string)($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        $driverMsg  = (string)($e->errorInfo[2] ?? $e->getMessage());

        if ($sqlState === '45000') {
            return 'Pesanan ditolak: ' . $driverMsg;
        }
        if ($driverCode === 1062) {
            return 'Data sudah terdaftar (duplikat). Periksa kembali isian Anda.';
        }
        if ($driverCode === 1451) {
            return 'Data tidak bisa dihapus karena masih dipakai data lain.';
        }
        if ($driverCode === 1452) {
            return 'Data referensi tidak ditemukan. Muat ulang halaman lalu coba lagi.';
        }
        error_log('[DB ERROR] ' . $e->getMessage());
        return $fallback;
    }
}
