<?php
/**
 * ============================================================================
 * FILE: models/MitraMekanikModel.php
 * DESKRIPSI: Model Akses Data Bengkel Mitra (MITRA_BENGKEL) dan Mekanik (MEKANIK).
 * ============================================================================
 * CARA KERJA:
 * Mengelola pengambilan daftar mitra bengkel, perubahan status aktif mitra oleh Admin,
 * pengambilan daftar mekanik per mitra (termasuk filter 'tersedia' untuk penugasan),
 * serta pembaruan status ketersediaan mekanik secara atomik.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel DB: MITRA_BENGKEL (file query/database/database.sql line 176),
 *   MEKANIK (file query/database/database.sql line 219), USERS (file query/database/database.sql line 81)
 * - Dipanggil oleh:
 *   - file controllers/AuthController.php line 38 (dropdown mitra aktif saat daftar mekanik)
 *   - file controllers/AdminKatalogController.php line 42 (kelola status mitra)
 *   - file controllers/MitraController.php line 39 (dashboard mitra & pilihan mekanik tersedia)
 *   - file controllers/MekanikController.php line 35 (dashboard & ubah status ketersediaan mekanik)
 *
 * DAMPAK BILA DIEDIT:
 * - Bila STATUS_MITRA atau STATUS_MEKANIK diubah, sesuaikan ENUM pada file query/database/database.sql line 176,
 *   file query/database/database.sql line 219, serta konstanta di file controllers/BaseController.php line 65.
 * ============================================================================
 */

// Memuat kelas induk BaseModel (lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas MitraMekanikModel
 * Menjembatani seluruh kebutuhan data tabel MITRA_BENGKEL dan MEKANIK.
 */
class MitraMekanikModel extends BaseModel
{
    /**
     * Daftar nilai ENUM valid untuk kolom MITRA_BENGKEL.status_aktif (file query/database/database.sql line 176).
     */
    private const STATUS_MITRA = ['aktif', 'nonaktif', 'suspended'];

    /**
     * Daftar nilai ENUM valid untuk kolom MEKANIK.status_ketersediaan (file query/database/database.sql line 219).
     */
    private const STATUS_MEKANIK = ['tersedia', 'bertugas', 'nonaktif'];

    // =========================================================================
    // BAGIAN 1: DATA BENGKEL MITRA (MITRA_BENGKEL)
    // =========================================================================

    /**
     * getAllMitra()
     * Mengambil seluruh bengkel mitra (aktif, nonaktif, suspended) beserta nama & email akun pemiliknya.
     *
     * CARA KERJA:
     * Menggunakan LEFT JOIN ke tabel USERS karena ada mitra yang dibuat tanpa akun login (id_user = NULL,
     * lihat contoh di file query/database/seeder.sql line 90). Menyediakan alias 'status'
     * di samping 'status_aktif' untuk fleksibilitas komponen view.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::kelolaMitra() (lihat di file controllers/AdminKatalogController.php line 83).
     * - Ditampilkan di: file views/admin/kelola_mitra.php line 4.
     *
     * @return array<int, array<string, mixed>> Daftar seluruh mitra bengkel.
     */
    public function getAllMitra(): array
    {
        // Query gabungan MITRA_BENGKEL dengan USERS terurut dari mitra terbaru.
        return $this->fetchAll(
            'SELECT mb.id_mitra, mb.id_admin, mb.id_user, mb.nama_bengkel, mb.area_cakupan,
                    mb.jenis_armada, mb.status_aktif, mb.status_aktif AS status, mb.created_at,
                    u.nama AS nama_pemilik, u.email
               FROM MITRA_BENGKEL mb
               LEFT JOIN USERS u ON u.id_user = mb.id_user
              ORDER BY mb.id_mitra DESC'
        );
    }

    /**
     * getMitraAktif()
     * Mengambil daftar bengkel mitra yang berstatus 'aktif' saja (urut abjad nama_bengkel).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AuthController::showRegister() & AuthController::register()
     *   (lihat di file controllers/AuthController.php line 147 dan file controllers/AuthController.php line 164).
     * - Ditampilkan pada dropdown pilihan bengkel saat registrasi mekanik di file views/auth/register.php line 37.
     *
     * @return array<int, array<string, mixed>> Daftar mitra aktif.
     */
    public function getMitraAktif(): array
    {
        // Filter eksplisit status_aktif = 'aktif' agar mekanik baru tidak bisa mendaftar ke bengkel nonaktif/suspended.
        return $this->fetchAll(
            "SELECT id_mitra, nama_bengkel, area_cakupan, jenis_armada
               FROM MITRA_BENGKEL
              WHERE status_aktif = 'aktif'
              ORDER BY nama_bengkel ASC"
        );
    }

    /**
     * getMitraById()
     * Mengambil detail satu bengkel mitra berdasarkan id_mitra (atau null bila tidak ditemukan).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AdminKatalogController::updateStatusMitra() (lihat di file controllers/AdminKatalogController.php line 96)
     *   - MitraController::dashboard() (lihat di file controllers/MitraController.php line 60)
     *   - MitraController::orderMasuk() (lihat di file controllers/MitraController.php line 93)
     *   - MitraController::terimaOrder() (lihat di file controllers/MitraController.php line 109)
     *
     * @param int $idMitra ID bengkel mitra.
     * @return array<string, mixed>|null Data mitra beserta nama/email pemilik, atau null jika tidak ada.
     */
    public function getMitraById(int $idMitra): ?array
    {
        // Query satu mitra beserta akun login terkait (jika ada).
        return $this->fetchOne(
            'SELECT mb.id_mitra, mb.id_admin, mb.id_user, mb.nama_bengkel, mb.area_cakupan,
                    mb.jenis_armada, mb.status_aktif, mb.status_aktif AS status, mb.created_at,
                    u.nama AS nama_pemilik, u.email
               FROM MITRA_BENGKEL mb
               LEFT JOIN USERS u ON u.id_user = mb.id_user
              WHERE mb.id_mitra = ?',
            [$idMitra]
        );
    }

    /**
     * updateStatusMitra()
     * Mengubah status operasional mitra ('aktif', 'nonaktif', atau 'suspended').
     *
     * KETERGANTUNGAN:
     * - Memanggil: assertAllowedValue() (lihat di line 278).
     * - Dipanggil oleh: AdminKatalogController::updateStatusMitra() (lihat di file controllers/AdminKatalogController.php line 96).
     * - Dampaknya dirasakan langsung di:
     *   - MitraController::terimaOrder() (file controllers/MitraController.php line 109)
     *   - PesananModel::assignMitra() (file models/PesananModel.php line 254)
     *   - getMitraAktif() (line 80)
     *
     * @param int    $idMitra    ID bengkel mitra.
     * @param string $statusBaru Salah satu dari STATUS_MITRA.
     * @return bool True jika baris mitra ditemukan.
     * @throws InvalidArgumentException Jika $statusBaru di luar daftar ENUM.
     */
    public function updateStatusMitra(int $idMitra, string $statusBaru): bool
    {
        // Validasi nilai status baru terhadap daftar STATUS_MITRA (line 38).
        $this->assertAllowedValue($statusBaru, self::STATUS_MITRA, 'Status mitra');

        // Eksekusi pembaruan status_aktif pada tabel MITRA_BENGKEL.
        $statement = $this->execute(
            'UPDATE MITRA_BENGKEL SET status_aktif = ? WHERE id_mitra = ?',
            [$statusBaru, $idMitra]
        );

        // Kembalikan true jika id_mitra ditemukan (rowCount > 0).
        return $statement->rowCount() > 0;
    }

    // =========================================================================
    // BAGIAN 2: DATA MEKANIK (MEKANIK)
    // =========================================================================

    /**
     * getMekanikByMitra()
     * Mengambil daftar mekanik yang bernaung di satu bengkel mitra, dengan filter status opsional.
     *
     * CARA KERJA:
     * Melakukan JOIN MEKANIK dengan USERS untuk mengambil nama lengkap mekanik.
     * Jika $status diisi (misal 'tersedia'), query menambahkan filter "AND m.status_ketersediaan = ?".
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - MitraController::dashboard() (tanpa filter status) (lihat di file controllers/MitraController.php line 60)
     *   - MitraController::formAssign() (filter 'tersedia') (lihat di file controllers/MitraController.php line 148)
     *
     * @param int         $idMitra ID bengkel mitra.
     * @param string|null $status  Filter status ('tersedia'|'bertugas'|'nonaktif') atau null untuk semua.
     * @return array<int, array<string, mixed>> Daftar mekanik urut nama A-Z.
     */
    public function getMekanikByMitra(int $idMitra, ?string $status = null): array
    {
        // Susun query dasar gabungan MEKANIK + USERS; sediakan alias 'status' untuk kompatibilitas view.
        $sql = 'SELECT m.id_mekanik, m.id_user, m.id_mitra, u.nama,
                       m.spesialisasi, m.no_hp,
                       m.status_ketersediaan, m.status_ketersediaan AS status
                  FROM MEKANIK m
                  JOIN USERS u ON u.id_user = m.id_user
                 WHERE m.id_mitra = ?';
        $params = [$idMitra];

        // Jika filter status dikirim, validasi dulu terhadap STATUS_MEKANIK lalu tambahkan ke klausa WHERE.
        if ($status !== null) {
            $this->assertAllowedValue($status, self::STATUS_MEKANIK, 'Status mekanik');
            $sql .= ' AND m.status_ketersediaan = ?';
            $params[] = $status;
        }

        // Urutkan berdasarkan nama mekanik menaik (A-Z).
        $sql .= ' ORDER BY u.nama ASC';

        // Jalankan query dan kembalikan seluruh baris hasilnya.
        return $this->fetchAll($sql, $params);
    }

    /**
     * getMekanikById()
     * Mengambil data lengkap satu mekanik beserta nama akun USERS dan status ketersediaannya.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - MitraController::assignMekanik() (lihat di file controllers/MitraController.php line 173)
     *   - MekanikController::dashboard() (lihat di file controllers/MekanikController.php line 67)
     *
     * @param int $idMekanik ID mekanik dari $_SESSION['profil_id'] atau form assign.
     * @return array<string, mixed>|null Data mekanik atau null jika tidak ada.
     */
    public function getMekanikById(int $idMekanik): ?array
    {
        // Query JOIN MEKANIK dengan USERS untuk mengambil nama lengkap dan status_ketersediaan.
        return $this->fetchOne(
            'SELECT m.id_mekanik, m.id_user, m.id_mitra, u.nama,
                    m.spesialisasi, m.no_hp,
                    m.status_ketersediaan, m.status_ketersediaan AS status
               FROM MEKANIK m
               JOIN USERS u ON u.id_user = m.id_user
              WHERE m.id_mekanik = ?',
            [$idMekanik]
        );
    }

    /**
     * updateStatusMekanik()
     * Memperbarui status ketersediaan mekanik ('tersedia', 'bertugas', atau 'nonaktif') secara atomik.
     *
     * CARA KERJA:
     * Dapat menerima $syaratStatusLama opsional sebagai pengaman kondisi WHERE
     * (misal hanya ubah ke 'bertugas' jika saat ini masih 'tersedia').
     *
     * KETERGANTUNGAN:
     * - Memanggil: assertAllowedValue() (lihat di line 278).
     * - Dipanggil oleh: MekanikController::updateKetersediaan() (lihat di file controllers/MekanikController.php line 96).
     *
     * @param int         $idMekanik        ID mekanik.
     * @param string      $statusBaru       Status target ('tersedia'|'bertugas'|'nonaktif').
     * @param string|null $syaratStatusLama Syarat status sebelumnya (opsional).
     * @return bool True jika kondisi terpenuhi dan baris terupdate.
     */
    public function updateStatusMekanik(
        int $idMekanik,
        string $statusBaru,
        ?string $syaratStatusLama = null
    ): bool {
        // Pastikan status baru valid sesuai ENUM database.
        $this->assertAllowedValue($statusBaru, self::STATUS_MEKANIK, 'Status mekanik');

        // Siapkan query dasar UPDATE MEKANIK.
        $sql = 'UPDATE MEKANIK SET status_ketersediaan = ? WHERE id_mekanik = ?';
        $params = [$statusBaru, $idMekanik];

        // Jika syarat status lama diberikan, validasi juga lalu tambahkan ke klausa WHERE.
        if ($syaratStatusLama !== null) {
            $this->assertAllowedValue($syaratStatusLama, self::STATUS_MEKANIK, 'Status mekanik lama');
            $sql .= ' AND status_ketersediaan = ?';
            $params[] = $syaratStatusLama;
        }

        // Jalankan UPDATE dan kembalikan true jika ada baris yang cocok.
        return $this->execute($sql, $params)->rowCount() > 0;
    }

    // =========================================================================
    // BAGIAN 3: HELPER VALIDASI PRIVAT
    // =========================================================================

    /**
     * assertAllowedValue()
     * Memastikan nilai string termasuk dalam daftar whitelist ENUM yang diizinkan database.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: updateStatusMitra (line 130), getMekanikByMitra (line 166),
     *   dan updateStatusMekanik (line 234).
     */
    private function assertAllowedValue(string $value, array $allowedValues, string $fieldName): void
    {
        // Bandingkan secara ketat (strict true); lempar InvalidArgumentException jika tidak cocok.
        if (!in_array($value, $allowedValues, true)) {
            throw new InvalidArgumentException($fieldName . ' tidak valid.');
        }
    }
}
