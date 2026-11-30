<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * UserModel
 * Tabel: USERS, PELANGGAN, ADMIN, MEKANIK
 */
class UserModel extends BaseModel
{
    public const ROLES         = ['pelanggan', 'admin', 'mekanik'];
    public const JABATAN_ADMIN = ['super_admin', 'admin_mitra', 'cs_operasional', 'keuangan'];
    public const SHIFT_ADMIN   = ['pagi', 'siang', 'malam'];

    // ---------------------------------------------------------
    // AUTENTIKASI
    // ---------------------------------------------------------

    /** Cari user berdasarkan email (termasuk hash password, untuk proses login). */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            "SELECT id_user, nama, email, password, role, created_at
               FROM USERS
              WHERE email = ?
              LIMIT 1",
            [strtolower(trim($email))]
        );
    }

    /**
     * Helper login: kembalikan data user (tanpa password) jika email & password benar,
     * atau null jika salah.
     */
    public function authenticate(string $email, string $passwordPlain): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null || !password_verify($passwordPlain, $user['password'])) {
            return null;
        }
        unset($user['password']);
        return $user;
    }

    public function emailExists(string $email): bool
    {
        return $this->fetchOne(
            "SELECT 1 FROM USERS WHERE email = ? LIMIT 1",
            [strtolower(trim($email))]
        ) !== null;
    }

    public function findById(int $idUser): ?array
    {
        return $this->fetchOne(
            "SELECT id_user, nama, email, role, created_at FROM USERS WHERE id_user = ?",
            [$idUser]
        );
    }

    // ---------------------------------------------------------
    // REGISTRASI (USERS + profil 1:1 sesuai role)
    // ---------------------------------------------------------

    /**
     * Daftarkan akun baru sekaligus membuat baris profil di tabel anak.
     *
     * Data wajib semua role : nama, email, password (teks asli), role
     * - pelanggan : no_hp, [alamat_utama], [status_member]
     * - admin     : jabatan, shift_kerja
     * - mekanik   : id_mitra, no_hp, [spesialisasi]
     *
     * @return int id_user yang baru dibuat
     * @throws InvalidArgumentException jika data tidak valid
     * @throws RuntimeException jika email sudah terdaftar
     */
    public function register(array $data): int
    {
        $nama     = trim($data['nama'] ?? '');
        $email    = strtolower(trim($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $role     = $data['role'] ?? '';

        if ($nama === '' || $email === '' || $password === '') {
            throw new InvalidArgumentException('Nama, email, dan password wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Role tidak valid.');
        }

        // Validasi data profil sebelum transaksi dimulai
        $profil = $this->validateProfil($role, $data);

        if ($this->emailExists($email)) {
            throw new RuntimeException('Email sudah terdaftar.');
        }

        try {
            $this->beginTransaction();

            $this->execute(
                "INSERT INTO USERS (nama, email, password, role) VALUES (?, ?, ?, ?)",
                [$nama, $email, password_hash($password, PASSWORD_BCRYPT), $role]
            );
            $idUser = $this->lastInsertId();

            $this->insertProfil($role, $idUser, $profil);

            $this->commit();
            return $idUser;
        } catch (PDOException $e) {
            $this->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('Email sudah terdaftar.');
            }
            throw $e;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /** Validasi & rapikan data profil sesuai role. */
    private function validateProfil(string $role, array $data): array
    {
        switch ($role) {
            case 'pelanggan':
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
        throw new InvalidArgumentException('Role tidak valid.');
    }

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

    // ---------------------------------------------------------
    // DETAIL PROFIL BERDASARKAN ROLE
    // ---------------------------------------------------------

    /**
     * Ambil data user + profil sesuai role-nya (tanpa password).
     * Role dibaca otomatis dari tabel USERS.
     */
    public function getProfile(int $idUser): ?array
    {
        $user = $this->findById($idUser);
        if ($user === null) {
            return null;
        }
        return $this->getProfileByRole($idUser, $user['role']);
    }

    public function getProfileByRole(int $idUser, string $role): ?array
    {
        switch ($role) {
            case 'pelanggan':
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            p.id_pelanggan, p.no_hp, p.alamat_utama, p.status_member
                       FROM USERS u
                       LEFT JOIN PELANGGAN p ON p.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'admin':
                return $this->fetchOne(
                    "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
                            a.id_admin, a.jabatan, a.shift_kerja
                       FROM USERS u
                       LEFT JOIN ADMIN a ON a.id_user = u.id_user
                      WHERE u.id_user = ?",
                    [$idUser]
                );

            case 'mekanik':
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
        }
        return null;
    }
}