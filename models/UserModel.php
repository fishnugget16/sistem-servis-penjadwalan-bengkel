<?php
/**
 * ============================================================================
 * FILE: models/UserModel.php
 * DESKRIPSI: Model Manajemen Data Pengguna, Autentikasi, Registrasi, & Profil 1:1.
 * ============================================================================
 * CARA KERJA:
 * Menjembatani seluruh kebutuhan data akun antara Controller (khususnya AuthController)
 * dan tabel USERS (induk) beserta tabel profil anak 1:1 (PELANGGAN, ADMIN, MEKANIK,
 * dan MITRA_BENGKEL untuk pengambilan profil saat login).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel DB: USERS (file query/database/database.sql line 81),
 *   PELANGGAN (file query/database/database.sql line 118),
 *   ADMIN (file query/database/database.sql line 149),
 *   MEKANIK (file query/database/database.sql line 219),
 *   MITRA_BENGKEL (file query/database/database.sql line 176)
 * - Dipanggil oleh: file controllers/AuthController.php line 38
 *   (method login() dan register() memakai findByEmail, getProfilId, createWithProfile).
 *
 * DAMPAK BILA DIEDIT:
 * - Bila konstanta ROLES / JABATAN_ADMIN / SHIFT_ADMIN diubah, wajib sinkronkan dengan
 *   ENUM di file query/database/database.sql line 81 & file query/database/database.sql line 149
 *   serta konstanta role di file controllers/BaseController.php line 52.
 * - Bila struktur return getProfilId() atau findByEmail() diubah, periksa
 *   file controllers/AuthController.php line 79 dan file controllers/AuthController.php line 164.
 * ============================================================================
 */

// Memuat kelas induk BaseModel agar mewarisi fetchOne, execute, beginTransaction, commit, rollBack, lastInsertId.
// (Lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas UserModel
 * Mengelola akun pengguna dan relasi 1:1 ke tabel profil anak.
 */
class UserModel extends BaseModel
{
    /** Whitelist role sesuai ENUM USERS.role di file query/database/database.sql line 81. */
    public const ROLES         = ['pelanggan', 'admin', 'mekanik', 'mitra'];
    /** Whitelist jabatan sesuai ENUM ADMIN.jabatan di file query/database/database.sql line 149. */
    public const JABATAN_ADMIN = ['super_admin', 'admin_mitra', 'cs_operasional', 'keuangan'];
    /** Whitelist shift sesuai ENUM ADMIN.shift_kerja di file query/database/database.sql line 149. */
    public const SHIFT_ADMIN   = ['pagi', 'siang', 'malam'];

    // =========================================================================
    // BAGIAN 1: AUTENTIKASI & PENCARIAN AKUN DASAR
    // =========================================================================

    /**
     * findByEmail()
     * Mencari satu baris data akun di tabel USERS berdasarkan alamat email (case-insensitive & trimmed).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AuthController::login() (file controllers/AuthController.php line 79) untuk mengambil hash password & cek login.
     *   - AuthController::register() (file controllers/AuthController.php line 164) untuk cek email sudah terdaftar.
     *   - authenticate() di file ini (lihat di line 83).
     *
     * DAMPAK BILA DIEDIT:
     * - Kolom 'password', 'id_user', 'nama', 'email', dan 'role' wajib tetap ada di SELECT
     *   karena dibaca langsung oleh AuthController::login() (file controllers/AuthController.php line 79).
     *
     * @param string $email Alamat email pengguna.
     * @return array|null Data akun USERS termasuk hash password, atau null jika tidak ada.
     */
    public function findByEmail(string $email): ?array
    {
        // Memanggil fetchOne() (file models/BaseModel.php line 158) untuk query SELECT terparameterisasi.
        return $this->fetchOne(
            "SELECT id_user, nama, email, password, role, created_at
               FROM USERS
              WHERE email = ?
              LIMIT 1",
            // Hapus spasi tepi dan ubah ke huruf kecil agar pencarian email konsisten.
            [strtolower(trim($email))]
        );
    }

    /**
     * authenticate()
     * Memverifikasi kecocokan email dan password teks asli dalam satu langkah, lalu membuang hash password.
     *
     * KETERGANTUNGAN:
     * - Memanggil: findByEmail() (lihat di line 53).
     * - Catatan: AuthController::login() saat ini memanggil findByEmail() + password_verify() secara langsung,
     *   namun authenticate() tersedia bila modul lain butuh verifikasi 1-panggilan yang aman.
     *
     * @param string $email         Alamat email pengguna.
     * @param string $passwordPlain Password mentah (tanpa trim).
     * @return array|null Data user tanpa key 'password' jika valid, atau null jika salah.
     */
    public function authenticate(string $email, string $passwordPlain): ?array
    {
        // Ambil data akun termasuk kolom password hash via findByEmail() (line 53).
        $user = $this->findByEmail($email);

        // Jika akun tidak ada ATAU hash BCrypt tidak cocok dengan password mentah, kembalikan null.
        if ($user === null || !password_verify($passwordPlain, $user['password'])) {
            return null;
        }

        // Hapus hash password dari array hasil demi keamanan agar tidak bocor ke session/memori.
        unset($user['password']);

        // Kembalikan data akun terverifikasi.
        return $user;
    }

    /**
     * emailExists()
     * Mengecek cepat apakah alamat email sudah terdaftar di tabel USERS.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: register() di file ini (lihat di line 285).
     */
    public function emailExists(string $email): bool
    {
        // SELECT 1 sangat ringan karena tidak membaca isi kolom lain, hanya memeriksa keberadaan baris.
        return $this->fetchOne(
            "SELECT 1 FROM USERS WHERE email = ? LIMIT 1",
            [strtolower(trim($email))]
        ) !== null;
    }

    /**
     * findById()
     * Mengambil data dasar akun USERS berdasarkan id_user (tanpa kolom password).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: getProfile() di file ini (lihat di line 461).
     */
    public function findById(int $idUser): ?array
    {
        // Ambil kolom publik akun berdasarkan Primary Key id_user.
        return $this->fetchOne(
            "SELECT id_user, nama, email, role, created_at FROM USERS WHERE id_user = ?",
            [$idUser]
        );
    }

    // =========================================================================
    // BAGIAN 2: JEMBATAN KOMPATIBILITAS UNTUK AuthController.php
    // =========================================================================

    /**
     * getProfilId()
     * Mengambil Primary Key dari tabel profil anak (id_pelanggan, id_mekanik, id_admin, atau id_mitra)
     * berdasarkan id_user dan role-nya untuk disimpan di $_SESSION['profil_id'].
     *
     * KETERGANTUNGAN:
     * - Memanggil: getProfileByRole() (lihat di line 481).
     * - Dipanggil oleh: AuthController::login() (lihat di file controllers/AuthController.php line 79).
     * - Nilai $_SESSION['profil_id'] yang dihasilkan dibaca oleh BaseController::currentProfilId()
     *   (lihat di file controllers/BaseController.php line 262) di hampir seluruh Controller!
     *
     * DAMPAK BILA DIEDIT:
     * - Jika mapping role -> kolom ID di ekspresi match() diubah atau ada role baru yang tidak ditangani,
     *   $this->currentProfilId() di Controller role tersebut akan bernilai null/0 dan semua fitur dashboardnya gagal!
     *
     * @param int    $idUser ID akun dari tabel USERS.
     * @param string $role   Role akun ('pelanggan'|'mekanik'|'admin'|'mitra').
     * @return int|null ID profil anak, atau null jika belum ada.
     */
    public function getProfilId(int $idUser, string $role): ?int
    {
        // Ambil gabungan data USERS + tabel profil anak via getProfileByRole() (line 481).
        $profil = $this->getProfileByRole($idUser, $role);

        // Jika akun/profil tidak ditemukan, kembalikan null.
        if (!$profil) {
            return null;
        }

        // Pilih nama kolom Primary Key sesuai role menggunakan match() PHP 8+.
        return match ($role) {
            'pelanggan' => isset($profil['id_pelanggan']) ? (int) $profil['id_pelanggan'] : null,
            'mekanik'   => isset($profil['id_mekanik'])   ? (int) $profil['id_mekanik']   : null,
            'admin'     => isset($profil['id_admin'])     ? (int) $profil['id_admin']     : null,
            'mitra'     => isset($profil['id_mitra'])     ? (int) $profil['id_mitra']     : null,
            default     => null,
        };
    }

    /**
     * createWithProfile()
     * Menyimpan akun baru ke tabel USERS sekaligus membuat baris profil anaknya (PELANGGAN / MEKANIK / ADMIN)
     * dalam satu transaksi atomik (all-or-nothing).
     *
     * CARA KERJA:
     * 1. Membuka transaksi via beginTransaction() (file models/BaseModel.php line 198).
     * 2. INSERT ke tabel induk USERS dengan password yang sudah di-hash oleh Controller.
     * 3. Mengambil id_user baru via lastInsertId() (file models/BaseModel.php line 179).
     * 4. INSERT ke tabel anak (PELANGGAN / MEKANIK / ADMIN) sesuai $role.
     * 5. Commit transaksi; bila ada error apa pun di tengah jalan, rollBack() agar tidak ada akun yatim.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AuthController::register() (lihat di file controllers/AuthController.php line 164).
     * - Menulis ke: file query/database/database.sql line 81, file query/database/database.sql line 118,
     *   file query/database/database.sql line 219, file query/database/database.sql line 149.
     *
     * DAMPAK BILA DIEDIT:
     * - Bila key di $dataUser atau $dataProfil diubah, wajib samakan dengan array yang dikirim oleh
     *   AuthController::register() (lihat di file controllers/AuthController.php line 164).
     *
     * @param array  $dataUser   ['nama', 'email', 'password' (hash), 'role'].
     * @param string $role       'pelanggan' | 'mekanik' | 'admin'.
     * @param array  $dataProfil Data spesifik tabel anak.
     * @return int id_user baru.
     */
    public function createWithProfile(array $dataUser, string $role, array $dataProfil): int
    {
        // Mulai transaksi database agar INSERT ke USERS dan tabel profil tidak pernah setengah jadi.
        $this->beginTransaction();

        try {
            // Langkah 1: Sisipkan kredensial akun utama ke tabel USERS.
            $this->execute(
                "INSERT INTO USERS (nama, email, password, role) VALUES (?, ?, ?, ?)",
                [
                    $dataUser['nama'],
                    strtolower(trim($dataUser['email'])),
                    $dataUser['password'],
                    $role,
                ]
            );

            // Langkah 2: Ambil id_user yang baru digenerate MySQL untuk dijadikan Foreign Key di tabel anak.
            $idUser = $this->lastInsertId();

            // Langkah 3: Sisipkan baris profil 1:1 sesuai cabang role.
            if ($role === 'pelanggan') {
                // Simpan ke PELANGGAN; alamat kosong diubah menjadi NULL sesuai skema database.
                $this->execute(
                    "INSERT INTO PELANGGAN (id_user, no_hp, alamat_utama, status_member) VALUES (?, ?, ?, ?)",
                    [
                        $idUser,
                        trim($dataProfil['no_hp']),
                        trim($dataProfil['alamat_utama'] ?? '') === '' ? null : trim($dataProfil['alamat_utama']),
                        $dataProfil['status_member'] ?? 'reguler',
                    ]
                );
            } elseif ($role === 'mekanik') {
                // Simpan ke MEKANIK; kolom no_hp bersifat NOT NULL di DDL sehingga diberi fallback '-' bila kosong.
                $this->execute(
                    "INSERT INTO MEKANIK (id_user, id_mitra, spesialisasi, no_hp) VALUES (?, ?, ?, ?)",
                    [
                        $idUser,
                        (int) $dataProfil['id_mitra'],
                        trim($dataProfil['spesialisasi'] ?? '') === '' ? null : trim($dataProfil['spesialisasi']),
                        trim($dataProfil['no_hp'] ?? '') === '' ? '-' : trim($dataProfil['no_hp']),
                    ]
                );
            } elseif ($role === 'admin') {
                // Simpan ke ADMIN dengan default jabatan & shift_kerja bila tidak dispesifikkan.
                $this->execute(
                    "INSERT INTO ADMIN (id_user, jabatan, shift_kerja) VALUES (?, ?, ?)",
                    [
                        $idUser,
                        $dataProfil['jabatan'] ?? 'cs_operasional',
                        $dataProfil['shift_kerja'] ?? 'pagi',
                    ]
                );
            }

            // Langkah 4: Permanenkan seluruh perubahan jika tidak ada error.
            $this->commit();

            return $idUser;
        } catch (Throwable $e) {
            // Batalkan semua INSERT di atas bila salah satu query gagal (misal email duplikat atau id_mitra tidak ada).
            $this->rollBack();
            // Teruskan exception ke AuthController::register() agar ditangani dengan dbErrorMessage().
            throw $e;
        }
    }

    // =========================================================================
    // BAGIAN 3: REGISTRASI MANDIRI DENGAN VALIDASI LENGKAP DI MODEL
    // =========================================================================

    /**
     * register()
     * Jalur alternatif registrasi mandiri: memvalidasi input mentah, hashing password BCrypt,
     * dan menyimpan USERS + profil anak dalam satu transaksi.
     *
     * KETERGANTUNGAN:
     * - Memanggil: validateProfil() (line 370), emailExists() (line 113),
     *   insertProfil() (line 425).
     *
     * @param array $data Data form mentah meliputi nama, email, password (plain), role, dan field profil.
     * @return int id_user baru.
     */
    public function register(array $data): int
    {
        // Normalisasi nama, email (lowercase), ambil password mentah (tanpa trim), dan role.
        $nama     = trim($data['nama'] ?? '');
        $email    = strtolower(trim($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role     = $data['role'] ?? '';

        // Validasi 1: Field dasar wajib terisi.
        if ($nama === '' || $email === '' || $password === '' || $role === '') {
            throw new InvalidArgumentException('Nama, email, password, dan role wajib diisi.');
        }

        // Validasi 2: Format email RFC harus valid.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        // Validasi 3: Panjang minimal password 8 karakter.
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }

        // Validasi 4: Role harus ada di konstanta ROLES (line 41).
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Role tidak valid.');
        }

        // Validasi 5: Validasi kolom profil anak sesuai role-nya.
        $profil = $this->validateProfil($role, $data);

        // Validasi 6: Cek duplikasi email sebelum membuka transaksi.
        if ($this->emailExists($email)) {
            throw new RuntimeException('Email sudah terdaftar.');
        }

        try {
            // Mulai transaksi atomik USERS + profil anak.
            $this->beginTransaction();

            // Simpan akun ke USERS dengan password yang langsung di-hash BCrypt.
            $this->execute(
                "INSERT INTO USERS (nama, email, password, role) VALUES (?, ?, ?, ?)",
                [$nama, $email, password_hash($password, PASSWORD_BCRYPT), $role]
            );

            // Ambil id_user baru untuk FK profil.
            $idUser = $this->lastInsertId();

            // Sisipkan profil ke tabel anak yang sesuai.
            $this->insertProfil($role, $idUser, $profil);

            // Commit transaksi.
            $this->commit();

            return $idUser;
        } catch (PDOException $e) {
            // Rollback bila terjadi error SQL.
            $this->rollBack();

            // Error MySQL 1062 (Duplicate Key) jika dua request paralel mendaftarkan email yang sama.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('Email sudah terdaftar.');
            }

            throw $e;
        } catch (Throwable $e) {
            // Rollback bila terjadi error non-PDO.
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * validateProfil()
     * Memvalidasi & menormalisasi kolom profil khusus berdasarkan role untuk method register() (line 285).
     */
    private function validateProfil(string $role, array $data): array
    {
        switch ($role) {
            case 'pelanggan':
                // Pelanggan wajib memiliki no_hp; alamat opsional; status_member sesuai ENUM.
                $noHp = trim($data['no_hp'] ?? '');
                if ($noHp === '') {
                    throw new InvalidArgumentException('Nomor HP wajib diisi.');
                }
                $alamat = trim($data['alamat_utama'] ?? '');
                $member = $data['status_member'] ?? 'reguler';
                if (!in_array($member, ['reguler', 'silver', 'gold'], true)) {
                    throw new InvalidArgumentException('Status member tidak valid.');
                }
                return [
                    'no_hp'         => $noHp,
                    'alamat_utama'  => $alamat === '' ? null : $alamat,
                    'status_member' => $member,
                ];

            case 'admin':
                // Admin wajib memiliki jabatan & shift_kerja sesuai konstanta JABATAN_ADMIN & SHIFT_ADMIN.
                $jabatan = $data['jabatan'] ?? '';
                $shift   = $data['shift_kerja'] ?? '';
                if (!in_array($jabatan, self::JABATAN_ADMIN, true)) {
                    throw new InvalidArgumentException('Jabatan admin tidak valid.');
                }
                if (!in_array($shift, self::SHIFT_ADMIN, true)) {
                    throw new InvalidArgumentException('Shift kerja tidak valid.');
                }
                return ['jabatan' => $jabatan, 'shift_kerja' => $shift];

            case 'mekanik':
                // Mekanik wajib memilih bengkel mitra (id_mitra > 0) dan mengisi no_hp.
                $idMitra = (int) ($data['id_mitra'] ?? 0);
                $noHp    = trim($data['no_hp'] ?? '');
                if ($idMitra <= 0 || $noHp === '') {
                    throw new InvalidArgumentException('Mitra dan nomor HP mekanik wajib diisi.');
                }
                $spes = trim($data['spesialisasi'] ?? '');
                return [
                    'id_mitra'     => $idMitra,
                    'no_hp'        => $noHp,
                    'spesialisasi' => $spes === '' ? null : $spes,
                ];
        }

        // Tolak jika role bukan pelanggan/admin/mekanik.
        throw new InvalidArgumentException('Role tidak valid.');
    }

    /**
     * insertProfil()
     * Mengeksekusi INSERT ke tabel profil anak (PELANGGAN / ADMIN / MEKANIK) untuk method register() (line 285).
     */
    private function insertProfil(string $role, int $idUser, array $p): void
    {
        switch ($role) {
            case 'pelanggan':
                $this->execute(
                    "INSERT INTO PELANGGAN (id_user, no_hp, alamat_utama, status_member)
                     VALUES (?, ?, ?, ?)",
                    [$idUser, $p['no_hp'], $p['alamat_utama'], $p['status_member']]
                );
                break;

            case 'admin':
                $this->execute(
                    "INSERT INTO ADMIN (id_user, jabatan, shift_kerja) VALUES (?, ?, ?)",
                    [$idUser, $p['jabatan'], $p['shift_kerja']]
                );
                break;

            case 'mekanik':
                $this->execute(
                    "INSERT INTO MEKANIK (id_user, id_mitra, spesialisasi, no_hp)
                     VALUES (?, ?, ?, ?)",
                    [$idUser, $p['id_mitra'], $p['spesialisasi'], $p['no_hp']]
                );
                break;
        }
    }

    // =========================================================================
    // BAGIAN 4: PENGAMBILAN DETAIL PROFIL LENGKAP BERDASARKAN ROLE
    // =========================================================================

    /**
     * getProfile()
     * Mengambil data lengkap akun (USERS + profil anak) dengan mendeteksi role otomatis dari id_user.
     *
     * KETERGANTUNGAN:
     * - Memanggil: findById() (line 129) dan getProfileByRole() (line 481).
     */
    public function getProfile(int $idUser): ?array
    {
        // Cari akun di USERS terlebih dahulu untuk mengetahui role-nya.
        $user = $this->findById($idUser);

        if ($user === null) {
            return null;
        }

        // Delegasikan query LEFT JOIN ke getProfileByRole().
        return $this->getProfileByRole($idUser, $user['role']);
    }

    /**
     * getProfileByRole()
     * Mengambil gabungan data USERS dengan tabel profil anak spesifik menggunakan LEFT JOIN.
     *
     * CARA KERJA:
     * Memakai LEFT JOIN agar baris USERS tetap terbaca meski baris profil di tabel anak
     * belum dibuat/terhapus (misal kasus mitra dengan id_user).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: getProfilId() (line 149) dan getProfile() (line 461).
     *
     * @param int    $idUser ID akun USERS.
     * @param string $role   Role akun ('pelanggan'|'admin'|'mekanik'|'mitra').
     * @return array|null Gabungan kolom USERS + tabel anak (tanpa password), atau null jika role tidak dikenal.
     */
    public function getProfileByRole(int $idUser, string $role): ?array
    {
        switch ($role) {
            case 'pelanggan':
                // Ambil kolom akun + id_pelanggan, no_hp, alamat_utama, status_member.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            p.id_pelanggan, p.no_hp, p.alamat_utama, p.status_member
                       FROM USERS u
                       LEFT JOIN PELANGGAN p ON p.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'admin':
                // Ambil kolom akun + id_admin, jabatan, shift_kerja.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            a.id_admin, a.jabatan, a.shift_kerja
                       FROM USERS u
                       LEFT JOIN ADMIN a ON a.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'mekanik':
                // Ambil kolom akun + id_mekanik, id_mitra, spesialisasi, status_ketersediaan + nama_bengkel.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            k.id_mekanik, k.id_mitra, k.spesialisasi, k.no_hp,
                            k.status_ketersediaan, mb.nama_bengkel
                       FROM USERS u
                       LEFT JOIN MEKANIK k ON k.id_user = u.id_user
                       LEFT JOIN MITRA_BENGKEL mb ON mb.id_mitra = k.id_mitra
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'mitra':
                // Ambil kolom akun + id_mitra, nama_bengkel, area_cakupan, jenis_armada, status_aktif.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            mb.id_mitra, mb.nama_bengkel, mb.area_cakupan, mb.jenis_armada, mb.status_aktif
                       FROM USERS u
                       LEFT JOIN MITRA_BENGKEL mb ON mb.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );
        }

        // Kembalikan null apabila $role tidak cocok dengan keempat cabang di atas.
        return null;
    }
}
