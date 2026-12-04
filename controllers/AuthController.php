<?php
/**
 * ====================================================================
 *  AuthController.php  —  LOGIN, REGISTER, LOGOUT
 * ====================================================================
 *  Model yang dipakai : UserModel  (models/UserModel.php — dibuat tim Model)
 *  Kelas induk        : BaseController.php
 *
 *  Method & route (ASUMSI, samakan dengan router):
 *   - showLogin()      GET  /login
 *   - login()          POST /login
 *   - showRegister()   GET  /register
 *   - register()       POST /register
 *   - logout()         GET/POST /logout
 *
 *  Variabel yang dikirim ke View:
 *   - auth/login    : $old (array: ['email' => ...]), $error, $success
 *   - auth/register : $old (array isian form sebelumnya), $error, $success
 *
 *  Field form yang dibaca:
 *   - login    : email, password
 *   - register : role (pelanggan|mekanik), nama, email, password,
 *                konfirmasi_password,
 *                + pelanggan: no_hp, alamat_utama
 *                + mekanik  : id_mitra
 * ====================================================================
 */

// Muat kelas induk (helper renderView, redirect, session, dll).
require_once __DIR__ . '/BaseController.php';
// Muat model user & mitra (query ke tabel USERS dan MITRA_BENGKEL).
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';

class AuthController extends BaseController
{
    private UserModel $userModel;
    private MitraMekanikModel $mitraModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->userModel  = new UserModel($this->db);
        $this->mitraModel = new MitraMekanikModel($this->db);
    }

    /**
     * showLogin(): menampilkan form login.
     */
    public function showLogin(): void
    {
        // Kalau sudah login, tidak perlu lihat form login lagi.
        if ($this->isLoggedIn()) {
            // Arahkan ke beranda sesuai role.
            // ↳ isLoggedIn  : lihat BaseController.php line 199
            // ↳ homePathForRole : lihat BaseController.php line 276
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
        // Tampilkan views/auth/login.php. $old kosong karena belum ada isian sebelumnya.
        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('auth/login', ['old' => []]);
    }

    /**
     * login(): memproses form login.
     * Alur: validasi input -> cari user by email -> password_verify -> isi session -> redirect.
     */
    public function login(): void
    {
        // Hanya boleh lewat POST; kalau tidak, balik ke /login.
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/login');

        // Ambil email, huruf kecil semua supaya "A@x.com" dan "a@x.com" dianggap sama.
        // ↳ input : lihat BaseController.php line 181
        $email = strtolower($this->input('email'));
        // Password TIDAK di-trim: spasi bisa jadi bagian sah dari password.
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        // Variabel penampung pesan error; null artinya belum ada error.
        $error = null;
        // Variabel penampung data user dari database.
        $user = null;

        // Validasi 1: kedua field wajib diisi.
        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        // Validasi 2: format email harus benar.
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        }

        // Kalau input lolos validasi, lanjut cek ke database.
        if ($error === null) {
            // Cari user berdasarkan email. Return: array satu baris USERS, atau null/false jika tidak ada.
            // ↳ models/UserModel.php -> findByEmail($email)
            $user = $this->userModel->findByEmail($email);
            // password_verify membandingkan password mentah dengan hash di kolom USERS.password.
            // Pesan sengaja disamakan (email salah / password salah) supaya tidak membocorkan email mana yang terdaftar.
            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Email atau password salah.';
            }
        }

        // Kalau ada error, tampilkan ulang form login beserta pesannya.
        if ($error !== null) {
            // Kirim $error dan $old (email saja; password tidak pernah dikirim balik).
            $this->renderView('auth/login', ['error' => $error, 'old' => ['email' => $email]]);
            // Berhenti di sini.
            return;
        }

        // Ganti ID session setelah login berhasil -> mencegah session fixation (serangan pencurian session).
        session_regenerate_id(true);
        // Simpan ID user. Dibaca oleh BaseController.php line 199 (isLoggedIn).
        $_SESSION['user_id'] = (int)$user['id_user'];
        // Simpan role. Dibaca oleh BaseController.php (requireRole).
        $_SESSION['role'] = $user['role'];
        // Simpan nama & email untuk ditampilkan di navbar.
        $_SESSION['nama']  = $user['nama'];
        $_SESSION['email'] = $user['email'];
        // Cari ID profil sesuai role (id_pelanggan / id_mekanik / id_mitra; admin = null).
        // ↳ models/UserModel.php -> getProfilId($idUser, $role) : int|null
        $_SESSION['profil_id'] = $this->userModel->getProfilId((int)$user['id_user'], $user['role']);

        // Siapkan pesan sambutan (tampil di halaman tujuan lewat flash).
        // ↳ setFlash : lihat BaseController.php line 302
        $this->setFlash('success', 'Selamat datang, ' . $user['nama'] . '!');
        // Arahkan ke beranda sesuai role.
        $this->redirect($this->homePathForRole($user['role']));
    }

    /**
     * showRegister(): menampilkan form pendaftaran.
     */
    public function showRegister(): void
    {
        // Sudah login? Tidak perlu daftar lagi.
        if ($this->isLoggedIn()) {
            $this->redirect($this->homePathForRole((string)$this->currentRole()));
        }
        // Tampilkan views/auth/register.php dengan daftar mitra aktif untuk opsi mekanik.
        $this->renderView('auth/register', [
            'old'       => [],
            'mitraList' => $this->mitraModel->getMitraAktif(),
        ]);
    }

    /**
     * register(): memproses pendaftaran akun baru.
     * Alur: validasi -> cek email unik -> hash password -> UserModel buat akun USERS + profil 1:1.
     * Admin TIDAK bisa mendaftar lewat form ini (akun admin dibuat manual lewat database).
     */
    public function register(): void
    {
        // Hanya POST.
        $this->requirePost('/register');

        // Ambil semua isian form.
        $role     = $this->input('role');
        $nama     = $this->input('nama');
        $email    = strtolower($this->input('email'));
        // Password tidak di-trim (alasan sama seperti di login()).
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $konfirmasi = isset($_POST['konfirmasi_password']) && is_string($_POST['konfirmasi_password']) ? $_POST['konfirmasi_password'] : '';

        // Daftar pesan error; kalau kosong di akhir validasi berarti semua beres.
        $errors = [];

        // Role hanya boleh pelanggan atau mekanik (whitelist) -> cegah orang mendaftar jadi admin.
        if (!in_array($role, [self::ROLE_PELANGGAN, self::ROLE_MEKANIK], true)) {
            $errors[] = 'Jenis akun tidak valid.';
        }
        // Nama wajib diisi.
        if ($nama === '') {
            $errors[] = 'Nama wajib diisi.';
        }
        // Format email harus benar.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        // Password minimal 8 karakter.
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        // Konfirmasi harus sama persis dengan password.
        if ($password !== $konfirmasi) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        // Siapkan penampung data profil (isinya beda untuk tiap role).
        $dataProfil = [];

        // Validasi khusus pelanggan.
        if ($role === self::ROLE_PELANGGAN) {
            // Ambil no_hp dan alamat.
            $noHp   = $this->input('no_hp');
            $alamat = $this->input('alamat_utama');
            // No HP: hanya angka atau tanda +, panjang 8-15 karakter.
            if (!preg_match('/^[0-9+]{8,15}$/', $noHp)) {
                $errors[] = 'No HP harus 8-15 digit angka.';
            }
            // Alamat wajib diisi.
            if ($alamat === '') {
                $errors[] = 'Alamat utama wajib diisi.';
            }
            // Susun data untuk tabel PELANGGAN.
            $dataProfil = ['no_hp' => $noHp, 'alamat_utama' => $alamat];
        }

        // Validasi khusus mekanik.
        if ($role === self::ROLE_MEKANIK) {
            // Mekanik harus bernaung di satu mitra bengkel.
            $idMitra      = (int)$this->input('id_mitra');
            $noHpMekanik  = $this->input('no_hp');
            $spesialisasi = $this->input('spesialisasi');
            // ID mitra harus angka positif dan aktif.
            if ($idMitra <= 0) {
                $errors[] = 'Mitra bengkel wajib dipilih.';
            }
            if ($noHpMekanik !== '' && !preg_match('/^[0-9+]{8,15}$/', $noHpMekanik)) {
                $errors[] = 'No HP mekanik harus 8-15 digit angka.';
            }
            // Susun data untuk tabel MEKANIK (status awal diatur default 'tersedia' oleh database/model).
            $dataProfil = [
                'id_mitra'     => $idMitra,
                'no_hp'        => $noHpMekanik,
                'spesialisasi' => $spesialisasi,
            ];
        }

        // Cek email unik hanya kalau format email sudah benar (hemat query).
        if (empty($errors)) {
            // ↳ models/UserModel.php -> findByEmail($email) : array|null
            if ($this->userModel->findByEmail($email)) {
                $errors[] = 'Email sudah terdaftar.';
            }
        }

        // Kalau ada error, tampilkan ulang form dengan isian lama (kecuali password).
        if (!empty($errors)) {
            // Gabungkan semua pesan jadi SATU string $error supaya View cukup menampilkan satu variabel.
            $this->renderView('auth/register', [
                'error'     => implode(' ', $errors),
                'mitraList' => $this->mitraModel->getMitraAktif(),
                // Kirim balik isian lama agar user tidak mengetik ulang dari nol.
                'old'       => ['role' => $role, 'nama' => $nama, 'email' => $email] + $dataProfil,
            ]);
            return;
        }

        // Semua valid -> siapkan data akun untuk tabel USERS.
        $dataUser = [
            'nama'     => $nama,
            'email'    => $email,
            // password_hash membuat hash aman (bcrypt). JANGAN simpan password asli.
            // Hash ini nanti dicocokkan dengan password_verify di method login() (line 70).
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role'     => $role,
        ];

        // try/catch: kalau database menolak (email kembar, mitra tidak ada, dll) tangkap errornya.
        try {
            // Model membuat baris USERS + baris profil (PELANGGAN/MEKANIK) dalam satu transaksi,
            // jadi tidak mungkin ada akun tanpa profil. Return: id_user baru.
            // ↳ models/UserModel.php -> createWithProfile($dataUser, $role, $dataProfil) : int
            $this->userModel->createWithProfile($dataUser, $role, $dataProfil);
        } catch (PDOException $e) {
            // Ubah error database jadi pesan ramah.
            $this->renderView('auth/register', [
                'error'     => $this->dbErrorMessage($e, 'Pendaftaran gagal. Silakan coba lagi.'),
                'mitraList' => $this->mitraModel->getMitraAktif(),
                'old'       => ['role' => $role, 'nama' => $nama, 'email' => $email] + $dataProfil,
            ]);
            return;
        }

        // Berhasil: kirim pesan sukses dan arahkan ke halaman login.
        $this->setFlash('success', 'Pendaftaran berhasil. Silakan login.');
        $this->redirect('/login');
    }

    /**
     * logout(): menghapus session login.
     */
    public function logout(): void
    {
        // Kosongkan semua data session.
        $_SESSION = [];
        // Hapus cookie session di browser (kalau session pakai cookie).
        if (ini_get('session.use_cookies')) {
            // Ambil pengaturan cookie session saat ini.
            $p = session_get_cookie_params();
            // Set cookie dengan waktu kedaluwarsa di masa lalu = terhapus.
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        // Hancurkan session di server.
        session_destroy();
        // Mulai session BARU yang bersih agar flash message di bawah bisa disimpan.
        session_start();
        // Pesan konfirmasi.
        $this->setFlash('success', 'Anda sudah logout.');
        // Kembali ke halaman login.
        $this->redirect('/login');
    }
}