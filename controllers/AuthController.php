<?php
/**
 * ============================================================================
 * FILE: controllers/AuthController.php
 * DESKRIPSI: Controller Autentikasi (Login, Registrasi Pelanggan/Mekanik, Logout).
 * ============================================================================
 * CARA KERJA:
 * Menangani 5 rute publik autentikasi dari file public/index.php line 69 s/d file public/index.php line 74:
 * - GET  / & /login  -> showLogin()    : tampilkan form login atau redirect ke dashboard jika sudah login.
 * - POST /login      -> login()        : validasi kredensial, password_verify, isi $_SESSION, redirect.
 * - GET  /register   -> showRegister() : tampilkan form daftar beserta daftar mitra aktif untuk mekanik.
 * - POST /register   -> register()     : validasi input, hash password, simpan USERS + profil via UserModel.
 * - GET  /logout     -> logout()       : hapus session & cookie, lalu redirect ke /login.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/UserModel.php line 36 dan file models/MitraMekanikModel.php line 32
 * - Merender View: file views/auth/login.php line 4 dan file views/auth/register.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama key $_SESSION ('user_id', 'role', 'nama', 'email', 'profil_id') diubah di login(),
 *   wajib ubah juga pembacaannya di file controllers/BaseController.php line 235,
 *   file helpers/auth_helper.php line 37, file views/layouts/navbar.php line 4,
 *   dan file views/layouts/sidebar.php line 4.
 * - Bila nama field POST ('email', 'password', 'role', 'no_hp', 'alamat_utama', 'id_mitra', 'spesialisasi')
 *   diubah, wajib ubah atribut name="" di file views/auth/login.php line 30 dan file views/auth/register.php line 37.
 * ============================================================================
 */

// Memuat kelas induk BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat UserModel untuk lookup email, profil ID, dan pembuatan akun + profil 1:1.
require_once __DIR__ . '/../models/UserModel.php';
// Memuat MitraMekanikModel untuk mengambil daftar bengkel mitra aktif pada form pendaftaran mekanik.
require_once __DIR__ . '/../models/MitraMekanikModel.php';

/**
 * Kelas AuthController
 * Menangani proses masuk, daftar, dan keluar pengguna.
 */
class AuthController extends BaseController
{
    /** Instance UserModel untuk operasi tabel USERS dan profil anak. */
    private UserModel $userModel;
    /** Instance MitraMekanikModel untuk daftar pilihan mitra aktif. */
    private MitraMekanikModel $mitraModel;

    /**
     * __construct()
     * Menginisialisasi BaseController dengan $pdo lalu membuat instance UserModel dan MitraMekanikModel.
     * Catatan: Tidak memanggil requireLogin() karena halaman login & register bersifat publik.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->userModel  = new UserModel($this->db);
        $this->mitraModel = new MitraMekanikModel($this->db);
    }

    /**
     * showLogin()
     * Menampilkan halaman form login (GET / dan GET /login di file public/index.php line 70).
     *
     * CARA KERJA:
     * Jika user sudah memiliki session login aktif, langsung arahkan ke dashboard rolenya;
     * jika belum, render view auth/login.php (file views/auth/login.php line 4).
     */
    public function showLogin(): void
    {
        // Cegah user yang sudah login melihat form login lagi.
        if ($this->isLoggedIn()) {
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
        // Tampilkan form login dengan $old kosong.
        $this->renderView('auth/login', ['old' => []]);
    }

    /**
     * login()
     * Memproses pengiriman form login (POST /login di file public/index.php line 71).
     *
     * CARA KERJA:
     * 1. Pastikan request adalah POST via requirePost('/login').
     * 2. Ambil email (lowercase & trimmed) serta password mentah (tanpa trim).
     * 3. Validasi wajib isi dan format email.
     * 4. Cari user di DB via UserModel::findByEmail() (file models/UserModel.php line 53)
     *    lalu cocokkan password dengan password_verify().
     * 5. Jika gagal, render ulang form login dengan pesan error umum dan $old['email'].
     * 6. Jika berhasil:
     *    - Regenerasi ID session (session_regenerate_id(true)) untuk mencegah session fixation.
     *    - Simpan user_id, role, nama, email, dan profil_id (via file models/UserModel.php line 149) ke $_SESSION.
     *    - Set flash sambutan dan redirect ke dashboard role terkait via homePathForRole().
     *
     * DAMPAK BILA DIEDIT:
     * - Seluruh controller lain bergantung pada $_SESSION['user_id'], $_SESSION['role'], dan $_SESSION['profil_id'].
     */
    public function login(): void
    {
        // Tolak akses non-POST dan arahkan balik ke /login.
        $this->requirePost('/login');

        // Normalisasi email ke huruf kecil; password tidak di-trim karena spasi bisa menjadi karakter valid.
        $email    = strtolower($this->input('email'));
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $error    = null;
        $user     = null;

        // Validasi 1 & 2: Email dan password tidak boleh kosong, serta format email harus valid.
        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        }

        // Jika lolos validasi format, cek akun di database.
        if ($error === null) {
            // Ambil baris USERS termasuk kolom password hash (file models/UserModel.php line 53).
            $user = $this->userModel->findByEmail($email);
            // Gunakan pesan error identik agar penyerang tidak bisa menebak email mana yang terdaftar.
            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Email atau password salah.';
            }
        }

        // Jika login gagal, tampilkan ulang views/auth/login.php beserta pesan error.
        if ($error !== null) {
            $this->renderView('auth/login', ['error' => $error, 'old' => ['email' => $email]]);
            return;
        }

        // Ganti session ID untuk keamanan pasca-autentikasi (anti session fixation).
        session_regenerate_id(true);
        // Simpan identitas sesi yang dibaca di seluruh controller, helper, navbar, dan sidebar.
        $_SESSION['user_id']   = (int)$user['id_user'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['nama']      = $user['nama'];
        $_SESSION['email']     = $user['email'];
        // Ambil ID tabel anak (id_pelanggan / id_mekanik / id_admin / id_mitra) via UserModel::getProfilId().
        $_SESSION['profil_id'] = $this->userModel->getProfilId((int)$user['id_user'], $user['role']);

        // Tampilkan pesan sambutan di halaman dashboard tujuan dan redirect.
        $this->setFlash('success', 'Selamat datang, ' . $user['nama'] . '!');
        $this->redirect($this->homePathForRole($user['role']));
    }

    /**
     * showRegister()
     * Menampilkan formulir pendaftaran akun (GET /register di file public/index.php line 72).
     * Mengirim $mitraList dari MitraMekanikModel::getMitraAktif() (file models/MitraMekanikModel.php line 80)
     * untuk dropdown pilihan bengkel bila pengguna mendaftar sebagai mekanik.
     */
    public function showRegister(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
        $this->renderView('auth/register', [
            'old'       => [],
            'mitraList' => $this->mitraModel->getMitraAktif(),
        ]);
    }

    /**
     * register()
     * Memproses pendaftaran akun baru untuk role 'pelanggan' atau 'mekanik'
     * (POST /register di file public/index.php line 73).
     *
     * CARA KERJA:
     * 1. Validasi role whitelist (hanya 'pelanggan' atau 'mekanik'; admin/mitra tidak bisa daftar mandiri).
     * 2. Validasi nama, email, panjang password >= 8 karakter, dan kecocokan konfirmasi_password.
     * 3. Validasi field profil sesuai role (pelanggan: no_hp & alamat_utama; mekanik: id_mitra & no_hp opsional).
     * 4. Cek keunikan email via UserModel::findByEmail() (file models/UserModel.php line 53).
     * 5. Hash password dengan PASSWORD_DEFAULT (BCrypt), lalu simpan USERS + profil anak dalam 1 transaksi
     *    melalui UserModel::createWithProfile() (file models/UserModel.php line 188).
     * 6. Bila berhasil, set flash sukses dan redirect ke /login.
     */
    public function register(): void
    {
        $this->requirePost('/register');

        // Baca seluruh field umum dari $_POST (sesuai file views/auth/register.php line 37).
        $role       = $this->input('role');
        $nama       = $this->input('nama');
        $email      = strtolower($this->input('email'));
        $password   = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $konfirmasi = isset($_POST['konfirmasi_password']) && is_string($_POST['konfirmasi_password']) ? $_POST['konfirmasi_password'] : '';

        $errors = [];

        // Batasi pendaftaran publik hanya untuk pelanggan atau mekanik.
        if (!in_array($role, [self::ROLE_PELANGGAN, self::ROLE_MEKANIK], true)) {
            $errors[] = 'Jenis akun tidak valid.';
        }
        if ($nama === '') {
            $errors[] = 'Nama wajib diisi.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($password !== $konfirmasi) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        $dataProfil = [];

        // Cabang validasi khusus pelanggan: no_hp (8-15 digit/+) dan alamat_utama wajib.
        if ($role === self::ROLE_PELANGGAN) {
            $noHp   = $this->input('no_hp');
            $alamat = $this->input('alamat_utama');
            if (!preg_match('/^[0-9+]{8,15}$/', $noHp)) {
                $errors[] = 'No HP harus 8-15 digit angka.';
            }
            if ($alamat === '') {
                $errors[] = 'Alamat utama wajib diisi.';
            }
            $dataProfil = ['no_hp' => $noHp, 'alamat_utama' => $alamat];
        }

        // Cabang validasi khusus mekanik: id_mitra wajib > 0; no_hp opsional namun harus valid jika diisi.
        if ($role === self::ROLE_MEKANIK) {
            $idMitra      = (int)$this->input('id_mitra');
            $noHpMekanik  = $this->input('no_hp');
            $spesialisasi = $this->input('spesialisasi');
            if ($idMitra <= 0) {
                $errors[] = 'Mitra bengkel wajib dipilih.';
            }
            if ($noHpMekanik !== '' && !preg_match('/^[0-9+]{8,15}$/', $noHpMekanik)) {
                $errors[] = 'No HP mekanik harus 8-15 digit angka.';
            }
            $dataProfil = [
                'id_mitra'     => $idMitra,
                'no_hp'        => $noHpMekanik,
                'spesialisasi' => $spesialisasi,
            ];
        }

        // Cek apakah email sudah terdaftar hanya jika belum ada error sebelumnya.
        if (empty($errors)) {
            if ($this->userModel->findByEmail($email)) {
                $errors[] = 'Email sudah terdaftar.';
            }
        }

        // Jika ada error validasi, render ulang form dengan pesan error dan isian lama (tanpa password).
        if (!empty($errors)) {
            $this->renderView('auth/register', [
                'error'     => implode(' ', $errors),
                'mitraList' => $this->mitraModel->getMitraAktif(),
                'old'       => ['role' => $role, 'nama' => $nama, 'email' => $email] + $dataProfil,
            ]);
            return;
        }

        // Siapkan array kredensial USERS dengan password terenkripsi PASSWORD_DEFAULT (BCrypt).
        $dataUser = [
            'nama'     => $nama,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role'     => $role,
        ];

        try {
            // Simpan akun USERS + profil anak dalam 1 transaksi atomik (file models/UserModel.php line 188).
            $this->userModel->createWithProfile($dataUser, $role, $dataProfil);
        } catch (PDOException $e) {
            // Tangkap potensi pelanggaran constraint (email kembar / id_mitra invalid) dan tampilkan pesan ramah.
            $this->renderView('auth/register', [
                'error'     => $this->dbErrorMessage($e, 'Pendaftaran gagal. Silakan coba lagi.'),
                'mitraList' => $this->mitraModel->getMitraAktif(),
                'old'       => ['role' => $role, 'nama' => $nama, 'email' => $email] + $dataProfil,
            ]);
            return;
        }

        // Pendaftaran sukses -> arahkan ke halaman login dengan pesan konfirmasi.
        $this->setFlash('success', 'Pendaftaran berhasil. Silakan login.');
        $this->redirect('/login');
    }

    /**
     * logout()
     * Menghapus seluruh sesi login & cookie session pengguna (GET /logout di file public/index.php line 74).
     *
     * CARA KERJA:
     * Mengosongkan $_SESSION, mengkedaluwarsakan cookie session di browser, menghancurkan session lama,
     * lalu memulai session bersih baru hanya untuk menyimpan flash message 'Anda sudah logout.'.
     */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        // Mulai session baru agar setFlash() di bawah dapat terbaca pada halaman /login setelah redirect.
        session_start();
        $this->setFlash('success', 'Anda sudah logout.');
        $this->redirect('/login');
    }
}
