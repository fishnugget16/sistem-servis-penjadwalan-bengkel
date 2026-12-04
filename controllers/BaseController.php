<?php
/**
 * ====================================================================
 *  BaseController.php  —  KELAS INDUK SEMUA CONTROLLER
 * ====================================================================
 *  Fungsi file ini:
 *   - Menyimpan helper umum yang dipakai 7 controller lain
 *     (renderView, redirect, jsonResponse, dll).
 *   - Menyimpan pengecekan session login & role
 *     (pelanggan, admin, mekanik, mitra).
 *   - Menyimpan konstanta status supaya tidak ada typo string
 *     (contoh: 'diterima_mitra' tidak perlu diketik ulang di mana-mana).
 *
 *  Cara pakai di controller lain:
 *      require_once __DIR__ . '/BaseController.php';
 *      class NamaController extends BaseController { ... }
 *
 *  Contoh pemakaian nyata:
 *   - AuthController.php   line 70  (method login)
 *   - PesananController.php line 88 (method store)
 *
 *  Variabel yang SELALU dikirim ke semua View (lewat renderView):
 *   - $success : string|null  -> pesan sukses (dari flash message)
 *   - $error   : string|null  -> pesan error  (dari flash message)
 *
 *  Asumsi yang perlu dikonfirmasi tim:
 *   - Ada konstanta BASE_URL (opsional) di config. Kalau tidak ada,
 *     dianggap kosong (URL relatif dari root domain).
 *   - Tim Model mengatur PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
 *     supaya error database (termasuk error trigger) bisa ditangkap
 *     dengan try/catch di controller.
 * ====================================================================
 */

// Atur zona waktu ke WIB supaya date() dan DateTime di semua controller konsisten.
date_default_timezone_set('Asia/Jakarta');

// Cek apakah session belum aktif; kalau belum, nyalakan.
// session_start() harus dipanggil SEBELUM ada output apa pun ke browser.
if (session_status() === PHP_SESSION_NONE) {
    // Mulai session supaya $_SESSION bisa dipakai untuk menyimpan data login.
    session_start();
}

// 'abstract' artinya kelas ini tidak boleh di-new langsung, hanya boleh diwarisi.
abstract class BaseController
{
    // ================================================================
    //  BAGIAN 1 — KONSTANTA (nama role & status, biar anti-typo)
    // ================================================================

    // Nama role sesuai kolom USERS.role di database.
    const ROLE_PELANGGAN = 'pelanggan';
    const ROLE_ADMIN     = 'admin';
    const ROLE_MEKANIK   = 'mekanik';
    // Role mitra bengkel (ASUMSI: akun mitra login dengan role 'mitra' — konfirmasi ke tim DB).
    const ROLE_MITRA     = 'mitra';

    // Status alur PESANAN.status (urutan: menunggu -> diterima_mitra -> mekanik_menuju -> dikerjakan -> selesai).
    const STATUS_MENUNGGU   = 'menunggu';
    const STATUS_DITERIMA   = 'diterima_mitra';
    const STATUS_MENUJU     = 'mekanik_menuju';
    const STATUS_DIKERJAKAN = 'dikerjakan';
    const STATUS_SELESAI    = 'selesai';

    // Status ketersediaan MEKANIK.
    const MEKANIK_TERSEDIA = 'tersedia';
    const MEKANIK_BERTUGAS = 'bertugas';

    // Status aktif MITRA_BENGKEL sesuai ENUM database ('aktif', 'nonaktif', 'suspended').
    const MITRA_AKTIF         = 'aktif';
    const MITRA_NONAKTIF      = 'nonaktif';
    const MITRA_SUSPEND       = 'suspended';
    const MITRA_TERVERIFIKASI = 'aktif';

    // Status pembayaran saat sudah dibayar.
    const BAYAR_LUNAS = 'lunas';

    /** @var PDO|null Koneksi database opsional yang disuntikkan oleh Front Controller. */
    protected ?PDO $db = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo;
    }

    // ================================================================
    //  BAGIAN 2 — HELPER TAMPILAN & NAVIGASI
    // ================================================================

    /**
     * url(): membuat URL lengkap dari path, contoh url('/login') -> '/login' atau 'http://.../login'.
     */
    protected function url(string $path): string
    {
        // Ambil BASE_URL dari config kalau ada, kalau tidak pakai string kosong.
        $base = defined('BASE_URL') ? BASE_URL : '';
        // Hapus '/' di ujung base dan di awal path, lalu gabung dengan satu '/' di tengah.
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    /**
     * renderView(): memanggil file View dari folder views/ dan mengirim data ke dalamnya.
     * Contoh: $this->renderView('auth/login', ['old' => []]);  -> membuka views/auth/login.php
     * Dipanggil dari hampir semua method controller, contoh:
     *   AuthController.php line 52 (showLogin)
     */
    protected function renderView(string $view, array $data = []): void
    {
        // Ambil flash message (pesan sekali-tampil) dan hapus dari session.
        $flash = $this->pullFlash();
        // Gabungkan: default $success/$error dari flash, tapi data dari controller boleh menimpa.
        $data = array_merge(['success' => $flash['success'], 'error' => $flash['error']], $data);
        // Susun lokasi file view: naik satu folder dari controllers/ lalu masuk views/.
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        // Kalau file view belum dibuat tim View, tampilkan pesan jelas (bukan error PHP membingungkan).
        if (!file_exists($viewFile)) {
            // Kirim status HTTP 404 (halaman tidak ditemukan).
            http_response_code(404);
            // htmlspecialchars mencegah XSS kalau nama view berasal dari input.
            echo 'View tidak ditemukan: ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
            // Hentikan method (tidak ada yang bisa dirender).
            return;
        }
        // Ubah isi array $data jadi variabel biasa: ['pesananList' => ...] -> $pesananList.
        // EXTR_SKIP = jangan timpa variabel lokal yang sudah ada ($view, $data, $flash, $viewFile).
        extract($data, EXTR_SKIP);
        // Muat file view; semua variabel di atas langsung bisa dipakai di dalamnya.
        require $viewFile;
    }

    /**
     * redirect(): pindah halaman lalu hentikan script.
     * Dipakai setelah proses POST (pola Post-Redirect-Get) supaya refresh tidak submit ulang.
     */
    protected function redirect(string $path): void
    {
        // Kirim header Location ke browser dengan URL lengkap.
        header('Location: ' . $this->url($path));
        // exit WAJIB supaya kode di bawah redirect tidak ikut jalan.
        exit;
    }

    /**
     * jsonResponse(): kirim jawaban format JSON (untuk AJAX / fetch dari JavaScript).
     */
    protected function jsonResponse(array $data, int $status = 200): void
    {
        // Set kode status HTTP (200 sukses, 400 salah input, 403 dilarang, dst).
        http_response_code($status);
        // Beri tahu browser bahwa isinya JSON dengan encoding UTF-8.
        header('Content-Type: application/json; charset=utf-8');
        // Ubah array PHP jadi teks JSON; UNESCAPED_UNICODE agar huruf Indonesia tidak jadi \uXXXX.
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        // Hentikan script setelah JSON terkirim.
        exit;
    }

    // ================================================================
    //  BAGIAN 3 — HELPER INPUT
    // ================================================================

    /**
     * isPost(): true kalau request ini adalah POST (form disubmit).
     */
    protected function isPost(): bool
    {
        // $_SERVER['REQUEST_METHOD'] berisi 'GET' / 'POST' / dst.
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    /**
     * requirePost(): dipakai di method yang MENGUBAH data (store, update, delete, dll).
     * Kalau diakses lewat URL biasa (GET), user dilempar ke halaman $fallbackPath.
     */
    protected function requirePost(string $fallbackPath): void
    {
        // Kalau bukan POST...
        if (!$this->isPost()) {
            // ...simpan pesan error untuk ditampilkan di halaman tujuan...
            $this->setFlash('error', 'Permintaan tidak valid.');
            // ...lalu kembalikan ke halaman aman.
            $this->redirect($fallbackPath);
        }
    }

    /**
     * input(): ambil nilai $_POST[$key] sebagai string yang sudah di-trim (spasi ujung dibuang).
     * Kalau key tidak ada, kembalikan $default.
     */
    protected function input(string $key, string $default = ''): string
    {
        // Kalau key tidak dikirim atau bukan string (misal array), pakai default.
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return $default;
        }
        // Buang spasi/enter di awal & akhir.
        return trim($_POST[$key]);
    }

    /**
     * queryInt(): ambil parameter integer dari $_GET atau $_POST (atau fallback $default).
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

    // ================================================================
    //  BAGIAN 4 — SESSION LOGIN & ROLE
    // ================================================================

    /**
     * isLoggedIn(): true kalau user sudah login.
     * Session 'user_id' diisi di AuthController.php line 70 (method login).
     */
    protected function isLoggedIn(): bool
    {
        // Login dianggap sah kalau ada user_id di session.
        return isset($_SESSION['user_id']);
    }

    /**
     * currentUserId(): ID dari tabel USERS milik user yang login (null kalau belum login).
     */
    protected function currentUserId(): ?int
    {
        // Cast ke int supaya aman dipakai sebagai parameter query.
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    /**
     * currentRole(): role user yang login ('pelanggan' / 'admin' / 'mekanik' / 'mitra').
     */
    protected function currentRole(): ?string
    {
        // Ambil dari session, null kalau belum login.
        return $_SESSION['role'] ?? null;
    }

    /**
     * currentProfilId(): ID profil sesuai role.
     *   pelanggan -> PELANGGAN.id_pelanggan
     *   mekanik   -> MEKANIK.id_mekanik
     *   mitra     -> MITRA_BENGKEL.id_mitra
     *   admin     -> null (admin tidak punya tabel profil)
     */
    protected function currentProfilId(): ?int
    {
        // Kalau profil_id kosong (misal admin) kembalikan null.
        return isset($_SESSION['profil_id']) ? (int)$_SESSION['profil_id'] : null;
    }

    /**
     * requireLogin(): halaman wajib login. Kalau belum, lempar ke /login.
     */
    protected function requireLogin(): void
    {
        // Kalau belum login...
        if (!$this->isLoggedIn()) {
            // ...beri pesan...
            $this->setFlash('error', 'Silakan login terlebih dahulu.');
            // ...dan arahkan ke halaman login (lihat AuthController.php line 52, method showLogin).
            $this->redirect('/login');
        }
    }

    /**
     * requireRole(): halaman hanya boleh untuk role tertentu.
     * Contoh: $this->requireRole('admin');  atau  $this->requireRole(['admin', 'mitra']);
     * Dipanggil di constructor setiap controller, contoh:
     *   PelangganController.php line 43 (constructor)
     */
    protected function requireRole($roles): void
    {
        // Pastikan sudah login dulu (kalau belum akan di-redirect ke /login).
        $this->requireLogin();
        // Ubah jadi array supaya string tunggal maupun array bisa diproses sama.
        $roles = (array)$roles;
        // Kalau role user TIDAK ada di daftar yang diizinkan...
        if (!in_array($this->currentRole(), $roles, true)) {
            // ...beri pesan dilarang...
            $this->setFlash('error', 'Anda tidak punya akses ke halaman tersebut.');
            // ...dan kembalikan ke halaman beranda sesuai role-nya sendiri.
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
    }

    /**
     * homePathForRole(): menentukan halaman beranda tiap role.
     * Dipakai di requireRole (di atas) dan di AuthController.php line 70 (login).
     * ASUMSI route — samakan dengan file router tim.
     */
    protected function homePathForRole(string $role): string
    {
        // Pilih path sesuai role (sinkron dengan public/index.php).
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
                // Role tidak dikenal -> balik ke login.
                return '/login';
        }
    }

    // ================================================================
    //  BAGIAN 5 — FLASH MESSAGE (pesan sekali tampil setelah redirect)
    // ================================================================

    /**
     * setFlash(): simpan pesan di session. $type isinya 'success' atau 'error'.
     * Pesan akan dibaca oleh pullFlash() di request berikutnya.
     */
    protected function setFlash(string $type, string $message): void
    {
        // Simpan ke $_SESSION['_flash'][tipe] = pesan.
        $_SESSION['_flash'][$type] = $message;
    }

    /**
     * pullFlash(): ambil semua flash lalu HAPUS (supaya pesan tidak muncul dua kali).
     * Dipanggil otomatis oleh renderView di atas.
     */
    protected function pullFlash(): array
    {
        // Susun hasil; kalau tidak ada pesan, isinya null.
        $hasil = [
            'success' => $_SESSION['_flash']['success'] ?? null,
            'error'   => $_SESSION['_flash']['error'] ?? null,
        ];
        // Hapus flash dari session.
        unset($_SESSION['_flash']);
        // Kembalikan pesan yang tadi diambil.
        return $hasil;
    }

    // ================================================================
    //  BAGIAN 6 — HELPER ERROR DATABASE (termasuk error Trigger)
    // ================================================================

    /**
     * dbErrorMessage(): mengubah PDOException jadi pesan yang ramah dibaca user.
     *
     * Kasus yang dikenali (MySQL/MariaDB):
     *  - SQLSTATE '45000' : error yang sengaja dilempar Trigger lewat SIGNAL
     *                       (contoh: stok sparepart habis). Pesan trigger ditampilkan.
     *  - kode 1062        : data duplikat (misal plat nomor kembar).
     *  - kode 1451        : data tidak bisa dihapus karena masih dipakai tabel lain.
     *  - kode 1452        : data referensi (foreign key) tidak ada.
     *
     * Dipakai oleh: PesananController.php line 88 (store),
     *               PelangganController.php line 149 (storeMotor),
     *               AdminKatalogController.php line 188 (deleteLayanan).
     */
    protected function dbErrorMessage(PDOException $e, string $fallback): string
    {
        // SQLSTATE (5 karakter) ada di errorInfo[0]; kalau tidak ada pakai getCode().
        $sqlState = (string)($e->errorInfo[0] ?? $e->getCode());
        // Kode error khusus MySQL ada di errorInfo[1].
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        // Teks error dari database ada di errorInfo[2].
        $driverMsg = (string)($e->errorInfo[2] ?? $e->getMessage());

        // Error dari Trigger (SIGNAL SQLSTATE '45000') -> tampilkan pesan buatan tim DB.
        if ($sqlState === '45000') {
            return 'Pesanan ditolak: ' . $driverMsg;
        }
        // Data duplikat (UNIQUE constraint).
        if ($driverCode === 1062) {
            return 'Data sudah terdaftar (duplikat). Periksa kembali isian Anda.';
        }
        // Tidak bisa hapus karena dipakai data lain.
        if ($driverCode === 1451) {
            return 'Data tidak bisa dihapus karena masih dipakai data lain.';
        }
        // Foreign key tidak valid.
        if ($driverCode === 1452) {
            return 'Data referensi tidak ditemukan. Muat ulang halaman lalu coba lagi.';
        }
        // Error tidak dikenal: catat detail di log server (bukan ke user) lalu pakai pesan umum.
        error_log('[DB ERROR] ' . $e->getMessage());
        return $fallback;
    }
}