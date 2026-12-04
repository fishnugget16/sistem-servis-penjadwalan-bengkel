<?php
/**
 * ============================================================================
 * FILE: models/UserModel.php
 * DESKRIPSI: Model manajemen data pengguna, autentikasi, registrasi, & profil.
 * TABEL TERKAIT: USERS (induk) serta PELANGGAN, ADMIN, MEKANIK (profil anak 1:1).
 * ============================================================================
 */

// Memuat kelas induk 'BaseModel' sekali saja agar UserModel mewarisi helper query PDO
// seperti fetchOne(), execute(), beginTransaction(), commit(), rollBack(), dan lastInsertId().
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas UserModel
 * Bertugas menjembatani seluruh kebutuhan data user antara Controller (khususnya AuthController)
 * dan tabel-tabel akun di database 'db_bengkel_motor'.
 */
class UserModel extends BaseModel
{
    // Daftar konstanta whitelist nilai ENUM yang diizinkan pada kolom USERS.role.
    public const ROLES         = ['pelanggan', 'admin', 'mekanik', 'mitra'];
    // Daftar konstanta whitelist nilai ENUM yang diizinkan pada kolom ADMIN.jabatan.
    public const JABATAN_ADMIN = ['super_admin', 'admin_mitra', 'cs_operasional', 'keuangan'];
    // Daftar konstanta whitelist nilai ENUM yang diizinkan pada kolom ADMIN.shift_kerja.
    public const SHIFT_ADMIN   = ['pagi', 'siang', 'malam'];

    // =========================================================================
    // BAGIAN 1: AUTENTIKASI & PENCARIAN AKUN DASAR
    // =========================================================================

    /**
     * findByEmail()
     * Mencari satu baris data akun di tabel USERS berdasarkan alamat email.
     * Digunakan saat proses login untuk mengambil hash password dan saat register untuk cek duplikasi email.
     *
     * @param string $email Alamat email yang diinput pengguna.
     * @return array|null Mengembalikan array asosiatif data user jika ditemukan, atau null jika tidak ada.
     */
    public function findByEmail(string $email): ?array
    {
        // Memanggil helper fetchOne() dari BaseModel untuk mengeksekusi query SELECT terparameterisasi (Prepared Statement).
        return $this->fetchOne(
            // Mengambil kolom identitas & kredensial (termasuk 'password' yang berbentuk hash BCrypt) dari tabel USERS.
            "SELECT id_user, nama, email, password, role, created_at
               FROM USERS
              WHERE email = ?
              LIMIT 1",
            // Membersihkan spasi di awal/akhir (trim) dan menyeragamkan huruf kecil (strtolower) sebelum dicocokkan ke DB.
            [strtolower(trim($email))]
        );
    }

    /**
     * authenticate()
     * Memverifikasi kecocokan kombinasi email dan password teks asli (plain text) dalam satu langkah.
     *
     * @param string $email         Alamat email pengguna.
     * @param string $passwordPlain Password mentah dari form login (jangan di-trim karena spasi bisa sah).
     * @return array|null           Data user tanpa kolom password jika valid, atau null jika email/password salah.
     */
    public function authenticate(string $email, string $passwordPlain): ?array
    {
        // Langkah 1: Ambil baris data akun berdasarkan email dari database.
        $user = $this->findByEmail($email);

        // Langkah 2: Jika akun tidak ditemukan ($user === null) ATAU password mentah tidak cocok dengan hash BCrypt di DB,
        // langsung hentikan proses dan kembalikan null.
        if ($user === null || !password_verify($passwordPlain, $user['password'])) {
            return null;
        }

        // Langkah 3: Hapus key 'password' (hash) dari array sebelum dikembalikan ke Controller demi keamanan memori/session.
        unset($user['password']);

        // Langkah 4: Kembalikan array data user yang sudah terverifikasi.
        return $user;
    }

    /**
     * emailExists()
     * Mengecek secara cepat apakah suatu alamat email sudah terdaftar di tabel USERS.
     *
     * @param string $email Alamat email yang akan diperiksa.
     * @return bool         True jika email sudah dipakai, False jika masih tersedia.
     */
    public function emailExists(string $email): bool
    {
        // Mengeksekusi query ringan "SELECT 1" agar MySQL tidak perlu memuat seluruh kolom baris.
        return $this->fetchOne(
            "SELECT 1 FROM USERS WHERE email = ? LIMIT 1",
            // Normalisasi email agar pengecekan tidak sensitif terhadap huruf kapital atau spasi tepi.
            [strtolower(trim($email))]
        ) !== null;
    }

    /**
     * findById()
     * Mengambil data dasar akun dari tabel USERS berdasarkan primary key id_user (tanpa kolom password).
     *
     * @param int $idUser ID unik akun pada tabel USERS.
     * @return array|null Array data akun jika ditemukan, atau null jika tidak ada.
     */
    public function findById(int $idUser): ?array
    {
        // Menjalankan SELECT pada tabel USERS berdasarkan kolom id_user.
        return $this->fetchOne(
            "SELECT id_user, nama, email, role, created_at FROM USERS WHERE id_user = ?",
            // Mengikat parameter $idUser ke placeholder '?'.
            [$idUser]
        );
    }

    // =========================================================================
    // BAGIAN 2: JEMBATAN KOMPATIBILITAS UNTUK AuthController.php
    // (Menghubungkan pemanggilan method di AuthController ke skema database)
    // =========================================================================

    /**
     * getProfilId()
     * Mengambil ID Primary Key dari tabel profil anak (id_pelanggan, id_mekanik, atau id_admin)
     * berdasarkan id_user dan role-nya. Dipanggil oleh AuthController::login() untuk mengisi $_SESSION['profil_id'].
     *
     * @param int    $idUser ID akun induk dari tabel USERS.
     * @param string $role   Peran akun ('pelanggan', 'mekanik', atau 'admin').
     * @return int|null      ID profil anak bertipe integer jika ditemukan, atau null jika belum punya baris profil.
     */
    public function getProfilId(int $idUser, string $role): ?int
    {
        // Memanggil getProfileByRole() untuk melakukan LEFT JOIN antara USERS dan tabel anak yang sesuai rolenya.
        $profil = $this->getProfileByRole($idUser, $role);

        // Jika baris user atau hasil join tidak ditemukan, kembalikan null.
        if (!$profil) {
            return null;
        }

        // Memilih kolom ID spesifik sesuai role menggunakan ekspresi match() PHP 8+:
        return match ($role) {
            // Jika pelanggan, ambil kolom 'id_pelanggan' dan konversi ke integer.
            'pelanggan' => isset($profil['id_pelanggan']) ? (int) $profil['id_pelanggan'] : null,
            // Jika mekanik, ambil kolom 'id_mekanik' dan konversi ke integer.
            'mekanik'   => isset($profil['id_mekanik'])   ? (int) $profil['id_mekanik']   : null,
            // Jika admin, ambil kolom 'id_admin' dan konversi ke integer.
            'admin'     => isset($profil['id_admin'])     ? (int) $profil['id_admin']     : null,
            // Jika mitra, ambil kolom 'id_mitra' dan konversi ke integer.
            'mitra'     => isset($profil['id_mitra'])     ? (int) $profil['id_mitra']     : null,
            // Jika role di luar daftar di atas, kembalikan null.
            default     => null,
        };
    }

    /**
     * createWithProfile()
     * Menyimpan akun baru ke tabel USERS sekaligus membuat baris profil anaknya (PELANGGAN / MEKANIK / ADMIN)
     * dalam satu transaksi database atomik. Dipanggil langsung oleh AuthController::register().
     *
     * @param array  $dataUser   Array berisi ['nama', 'email', 'password' (sudah di-hash), 'role'].
     * @param string $role       Role akun baru ('pelanggan', 'mekanik', atau 'admin').
     * @param array  $dataProfil Array data khusus tabel anak (misal: no_hp, alamat_utama, atau id_mitra).
     * @return int               ID user (id_user) yang baru saja di-generate oleh AUTO_INCREMENT MySQL.
     * @throws Throwable         Melempar ulang exception setelah rollback jika terjadi kegagalan query/constraint.
     */
    public function createWithProfile(array $dataUser, string $role, array $dataProfil): int
    {
        // Memulai transaksi database (START TRANSACTION) agar INSERT ke USERS dan tabel anak bersifat all-or-nothing.
        $this->beginTransaction();

        try {
            // Langkah 1: Masukkan kredensial akun utama ke tabel induk USERS.
            // Catatan: $dataUser['password'] sudah di-hash dengan password_hash() di AuthController::register().
            $this->execute(
                "INSERT INTO USERS (nama, email, password, role) VALUES (?, ?, ?, ?)",
                [
                    $dataUser['nama'],
                    strtolower(trim($dataUser['email'])),
                    $dataUser['password'],
                    $role,
                ]
            );

            // Langkah 2: Ambil nilai AUTO_INCREMENT id_user yang baru saja tercipta untuk dijadikan Foreign Key.
            $idUser = $this->lastInsertId();

            // Langkah 3: Masukkan data profil ke tabel anak sesuai role yang dipilih saat registrasi.
            if ($role === 'pelanggan') {
                // Menyimpan profil pelanggan baru; status_member diisi default 'reguler' (atau sesuai input jika ada).
                $this->execute(
                    "INSERT INTO PELANGGAN (id_user, no_hp, alamat_utama, status_member) VALUES (?, ?, ?, ?)",
                    [
                        $idUser,
                        trim($dataProfil['no_hp']),
                        // Jika alamat_utama kosong, simpan sebagai NULL agar sesuai definisi kolom TEXT NULL di database.sql.
                        trim($dataProfil['alamat_utama'] ?? '') === '' ? null : trim($dataProfil['alamat_utama']),
                        $dataProfil['status_member'] ?? 'reguler',
                    ]
                );
            } elseif ($role === 'mekanik') {
                // Menyimpan profil mekanik baru; kolom MEKANIK.no_hp wajib NOT NULL di DDL sehingga diberi fallback '-'.
                $this->execute(
                    "INSERT INTO MEKANIK (id_user, id_mitra, spesialisasi, no_hp) VALUES (?, ?, ?, ?)",
                    [
                        $idUser,
                        (int) $dataProfil['id_mitra'],
                        // Jika spesialisasi tidak diisi pada form register, simpan sebagai NULL.
                        trim($dataProfil['spesialisasi'] ?? '') === '' ? null : trim($dataProfil['spesialisasi']),
                        // Mengambil no_hp jika dikirim form, atau '-' agar tidak melanggar constraint NOT NULL di tabel MEKANIK.
                        trim($dataProfil['no_hp'] ?? '') === '' ? '-' : trim($dataProfil['no_hp']),
                    ]
                );
            } elseif ($role === 'admin') {
                // Menyimpan profil admin baru apabila dipanggil dari panel internal pembuatan akun admin.
                $this->execute(
                    "INSERT INTO ADMIN (id_user, jabatan, shift_kerja) VALUES (?, ?, ?)",
                    [
                        $idUser,
                        $dataProfil['jabatan'] ?? 'cs_operasional',
                        $dataProfil['shift_kerja'] ?? 'pagi',
                    ]
                );
            }

            // Langkah 4: Jika seluruh INSERT berhasil tanpa error, permanenkan perubahan ke database.
            $this->commit();

            // Kembalikan id_user baru ke pemanggil.
            return $idUser;
        } catch (Throwable $e) {
            // Jika terjadi kegagalan di salah satu langkah (misal email duplikat atau id_mitra tidak valid),
            // batalkan seluruh perubahan agar tidak ada baris USERS yatim tanpa profil anak.
            $this->rollBack();

            // Teruskan exception agar blok try/catch di AuthController dapat menangkap dan menampilkan pesan ramah.
            throw $e;
        }
    }

    // =========================================================================
    // BAGIAN 3: REGISTRASI MANDIRI DENGAN VALIDASI LENGKAP DI MODEL
    // (Alternatif jika Controller mengirim data mentah langsung ke UserModel::register)
    // =========================================================================

    /**
     * register()
     * Memvalidasi seluruh aturan bisnis pendaftaran, melakukan hashing password mentah,
     * dan menyimpan akun USERS beserta profil 1:1 dalam satu transaksi.
     *
     * @param array $data Data form mentah meliputi nama, email, password (plain text), role, dan field profil.
     * @return int        id_user baru yang berhasil disimpan.
     * @throws InvalidArgumentException Jika ada input wajib kosong, format salah, atau nilai ENUM tidak valid.
     * @throws RuntimeException         Jika email sudah terdaftar di database.
     */
    public function register(array $data): int
    {
        // Mengambil dan merapikan input nama dari array $data.
        $nama     = trim($data['nama'] ?? '');
        // Mengambil, merapikan spasi, dan mengubah email menjadi huruf kecil seluruhnya.
        $email    = strtolower(trim($data['email'] ?? ''));
        // Mengambil password mentah tanpa trim agar spasi yang disengaja pengguna tetap utuh.
        $password = (string) ($data['password'] ?? '');
        // Mengambil nilai role yang diminta.
        $role     = $data['role'] ?? '';

        // Validasi 1: Memastikan keempat field dasar tidak kosong.
        if ($nama === '' || $email === '' || $password === '' || $role === '') {
            throw new InvalidArgumentException('Nama, email, password, dan role wajib diisi.');
        }

        // Validasi 2: Memeriksa kesesuaian format alamat email standar RFC.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        // Validasi 3: Menegakkan panjang minimum password sebanyak 8 karakter.
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }

        // Validasi 4: Memastikan nilai role termasuk dalam daftar whitelist ROLES.
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Role tidak valid.');
        }

        // Validasi 5: Memvalidasi dan menormalisasi kolom profil anak sebelum transaksi dibuka.
        $profil = $this->validateProfil($role, $data);

        // Validasi 6: Mengecek apakah email sudah terdaftar sebelum mengeksekusi INSERT.
        if ($this->emailExists($email)) {
            throw new RuntimeException('Email sudah terdaftar.');
        }

        try {
            // Membuka transaksi database agar penyimpanan ke USERS dan tabel profil bersifat atomik.
            $this->beginTransaction();

            // Menyimpan baris baru ke USERS dengan password yang dienkripsi menggunakan algoritma BCrypt.
            $this->execute(
                "INSERT INTO USERS (nama, email, password, role) VALUES (?, ?, ?, ?)",
                [$nama, $email, password_hash($password, PASSWORD_BCRYPT), $role]
            );

            // Mengambil ID user yang baru saja dibuat untuk dihubungkan ke tabel profil anak.
            $idUser = $this->lastInsertId();

            // Menyisipkan baris profil ke tabel PELANGGAN, ADMIN, atau MEKANIK sesuai rolenya.
            $this->insertProfil($role, $idUser, $profil);

            // Menyimpan permanen seluruh transaksi ke database.
            $this->commit();

            // Mengembalikan ID user baru ke pemanggil.
            return $idUser;
        } catch (PDOException $e) {
            // Membatalkan seluruh perubahan jika terjadi kesalahan level database.
            $this->rollBack();

            // Kode error MySQL 1062 menandakan pelanggaran UNIQUE KEY (misal balapan insert email sama).
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('Email sudah terdaftar.');
            }

            // Melempar ulang PDOException lainnya.
            throw $e;
        } catch (Throwable $e) {
            // Membatalkan transaksi jika terjadi error PHP non-PDO.
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * validateProfil()
     * Memvalidasi field spesifik berdasarkan role dan mengembalikan array bersih siap INSERT.
     *
     * @param string $role Role akun ('pelanggan', 'admin', atau 'mekanik').
     * @param array  $data Input mentah dari form/controller.
     * @return array       Data profil yang sudah tervalidasi.
     * @throws InvalidArgumentException Jika field wajib per role kosong atau tidak sesuai ENUM.
     */
    private function validateProfil(string $role, array $data): array
    {
        // Memeriksa aturan validasi sesuai cabang role:
        switch ($role) {
            case 'pelanggan':
                // Mengambil dan merapikan nomor HP pelanggan.
                $noHp = trim($data['no_hp'] ?? '');
                // Nomor HP wajib diisi sesuai constraint NOT NULL pada tabel PELANGGAN.
                if ($noHp === '') {
                    throw new InvalidArgumentException('Nomor HP wajib diisi.');
                }
                // Mengambil alamat utama (opsional/nullable).
                $alamat = trim($data['alamat_utama'] ?? '');
                // Mengambil tingkatan member; default ke 'reguler' jika tidak ditentukan.
                $member = $data['status_member'] ?? 'reguler';
                // Memastikan nilai status_member cocok dengan ENUM('reguler', 'silver', 'gold').
                if (!in_array($member, ['reguler', 'silver', 'gold'], true)) {
                    throw new InvalidArgumentException('Status member tidak valid.');
                }
                // Mengembalikan struktur data bersih untuk tabel PELANGGAN.
                return [
                    'no_hp'         => $noHp,
                    'alamat_utama'  => $alamat === '' ? null : $alamat,
                    'status_member' => $member,
                ];

            case 'admin':
                // Mengambil jabatan dan shift kerja admin.
                $jabatan = $data['jabatan'] ?? '';
                $shift   = $data['shift_kerja'] ?? '';
                // Memastikan jabatan sesuai dengan ENUM tabel ADMIN.
                if (!in_array($jabatan, self::JABATAN_ADMIN, true)) {
                    throw new InvalidArgumentException('Jabatan admin tidak valid.');
                }
                // Memastikan shift_kerja sesuai dengan ENUM tabel ADMIN.
                if (!in_array($shift, self::SHIFT_ADMIN, true)) {
                    throw new InvalidArgumentException('Shift kerja tidak valid.');
                }
                // Mengembalikan struktur data bersih untuk tabel ADMIN.
                return ['jabatan' => $jabatan, 'shift_kerja' => $shift];

            case 'mekanik':
                // Mengonversi id_mitra menjadi integer positif dan merapikan nomor HP.
                $idMitra = (int) ($data['id_mitra'] ?? 0);
                $noHp    = trim($data['no_hp'] ?? '');
                // Mekanik wajib bernaung pada mitra bengkel yang valid dan memiliki nomor HP.
                if ($idMitra <= 0 || $noHp === '') {
                    throw new InvalidArgumentException('Mitra dan nomor HP mekanik wajib diisi.');
                }
                // Mengambil keahlian khusus mekanik (opsional/nullable).
                $spes = trim($data['spesialisasi'] ?? '');
                // Mengembalikan struktur data bersih untuk tabel MEKANIK.
                return [
                    'id_mitra'     => $idMitra,
                    'no_hp'        => $noHp,
                    'spesialisasi' => $spes === '' ? null : $spes,
                ];
        }

        // Pengaman tambahan jika role tidak cocok dengan satu pun cabang switch.
        throw new InvalidArgumentException('Role tidak valid.');
    }

    /**
     * insertProfil()
     * Mengeksekusi perintah INSERT ke tabel profil anak sesuai role yang diberikan.
     *
     * @param string $role   Role akun ('pelanggan', 'admin', atau 'mekanik').
     * @param int    $idUser Foreign Key id_user yang baru dibuat di tabel USERS.
     * @param array  $p      Array data profil bersih hasil validateProfil().
     * @return void
     */
    private function insertProfil(string $role, int $idUser, array $p): void
    {
        // Memilih tabel target INSERT berdasarkan role:
        switch ($role) {
            case 'pelanggan':
                // Menyisipkan baris profil ke tabel PELANGGAN.
                $this->execute(
                    "INSERT INTO PELANGGAN (id_user, no_hp, alamat_utama, status_member)
                     VALUES (?, ?, ?, ?)",
                    [$idUser, $p['no_hp'], $p['alamat_utama'], $p['status_member']]
                );
                break;

            case 'admin':
                // Menyisipkan baris profil ke tabel ADMIN.
                $this->execute(
                    "INSERT INTO ADMIN (id_user, jabatan, shift_kerja) VALUES (?, ?, ?)",
                    [$idUser, $p['jabatan'], $p['shift_kerja']]
                );
                break;

            case 'mekanik':
                // Menyisipkan baris profil ke tabel MEKANIK.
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
     * Mengambil data lengkap akun (USERS + tabel profil anak) hanya bermodalkan id_user.
     * Role akan dideteksi otomatis terlebih dahulu dari tabel USERS.
     *
     * @param int $idUser ID akun pada tabel USERS.
     * @return array|null Gabungan kolom USERS dan profil anaknya (tanpa password), atau null jika user tidak ada.
     */
    public function getProfile(int $idUser): ?array
    {
        // Mencari baris dasar user untuk mengetahui nilai kolom 'role'-nya.
        $user = $this->findById($idUser);

        // Jika id_user tidak ditemukan di tabel USERS, kembalikan null.
        if ($user === null) {
            return null;
        }

        // Mendelegasikan query JOIN ke getProfileByRole() menggunakan role yang baru ditemukan.
        return $this->getProfileByRole($idUser, $user['role']);
    }

    /**
     * getProfileByRole()
     * Mengambil gabungan data USERS dengan tabel anak spesifik (PELANGGAN / ADMIN / MEKANIK)
     * menggunakan LEFT JOIN agar data akun tetap terbaca meski baris profil anak belum lengkap.
     *
     * @param int    $idUser ID akun pada tabel USERS.
     * @param string $role   Role akun ('pelanggan', 'admin', atau 'mekanik').
     * @return array|null    Data profil gabungan tanpa kolom password, atau null jika tidak ditemukan.
     */
    public function getProfileByRole(int $idUser, string $role): ?array
    {
        // Memilih query JOIN sesuai tabel anak masing-masing role:
        switch ($role) {
            case 'pelanggan':
                // Menggabungkan USERS dengan tabel PELANGGAN untuk mengambil id_pelanggan, no_hp, alamat, dan tier member.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            p.id_pelanggan, p.no_hp, p.alamat_utama, p.status_member
                       FROM USERS u
                       LEFT JOIN PELANGGAN p ON p.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'admin':
                // Menggabungkan USERS dengan tabel ADMIN untuk mengambil id_admin, jabatan, dan shift_kerja.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            a.id_admin, a.jabatan, a.shift_kerja
                       FROM USERS u
                       LEFT JOIN ADMIN a ON a.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'mekanik':
                // Menggabungkan USERS dengan MEKANIK dan MITRA_BENGKEL untuk mengambil id_mekanik, spesialisasi,
                // status ketersediaan, serta nama bengkel tempat mekanik bernaung.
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
                // Menggabungkan USERS dengan MITRA_BENGKEL untuk mengambil id_mitra dan status bengkel.
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            mb.id_mitra, mb.nama_bengkel, mb.area_cakupan, mb.jenis_armada, mb.status_aktif
                       FROM USERS u
                       LEFT JOIN MITRA_BENGKEL mb ON mb.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );
        }

        // Mengembalikan null apabila parameter $role tidak termasuk salah satu dari 3 role resmi.
        return null;
    }
}