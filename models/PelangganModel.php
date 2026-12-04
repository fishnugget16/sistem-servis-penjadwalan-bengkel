<?php
/**
 * ============================================================================
 * FILE: models/PelangganModel.php
 * DESKRIPSI: Model Akses Data Profil Pelanggan & Unit Sepeda Motor (CRUD).
 * ============================================================================
 * CARA KERJA:
 * Mengelola pembacaan/pembaruan profil pelanggan pada tabel PELANGGAN (di-JOIN
 * dengan USERS untuk nama & email) serta operasi CRUD daftar kendaraan milik
 * pelanggan pada tabel MOTOR dengan perlindungan kepemilikan ($idPelanggan).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel DB: PELANGGAN (file query/database/database.sql line 118),
 *   USERS (file query/database/database.sql line 81), MOTOR (file query/database/database.sql line 257)
 * - Dipanggil oleh:
 *   - file controllers/PelangganController.php line 36
 *   - file controllers/PesananController.php line 41
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama kolom hasil SELECT (nama, email, no_hp, alamat_utama, merk_tipe, plat_nomor)
 *   atau signature method diubah, cek pemakainya di file controllers/PelangganController.php line 36,
 *   file controllers/PesananController.php line 41, file views/pelanggan/dashboard.php line 4,
 *   file views/pelanggan/profil_motor.php line 4, dan file views/pelanggan/order_form.php line 4.
 * ============================================================================
 */

// Memuat kelas induk BaseModel untuk helper fetchOne, fetchAll, execute, lastInsertId.
// (Lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas PelangganModel
 * Menangani seluruh query database untuk tabel PELANGGAN dan MOTOR.
 */
class PelangganModel extends BaseModel
{
    // ---------------------------------------------------------
    // BAGIAN 1: PROFIL PELANGGAN
    // ---------------------------------------------------------

    /**
     * findById()
     * Mengambil data lengkap profil satu pelanggan berdasarkan Primary Key id_pelanggan.
     *
     * CARA KERJA:
     * Melakukan INNER JOIN antara tabel PELANGGAN dan USERS agar mendapatkan nama & email
     * sekaligus no_hp, alamat_utama, dan status_member dalam 1 query.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - PelangganController::dashboard() (lihat di file controllers/PelangganController.php line 57)
     *   - PelangganController::profilMotor() (lihat di file controllers/PelangganController.php line 89)
     *   - PesananController::store() (lihat di file controllers/PesananController.php line 74)
     *   - PesananController::renderForm() (lihat di file controllers/PesananController.php line 246)
     *
     * @param int $idPelanggan ID profil pelanggan dari $_SESSION['profil_id'].
     * @return array|null Data gabungan PELANGGAN + USERS, atau null jika tidak ada.
     */
    public function findById(int $idPelanggan): ?array
    {
        // Memanggil fetchOne() (file models/BaseModel.php line 158) dengan filter p.id_pelanggan.
        return $this->fetchOne(
            "SELECT p.id_pelanggan, p.id_user, u.nama, u.email,
                    p.no_hp, p.alamat_utama, p.status_member
               FROM PELANGGAN p
               JOIN USERS u ON u.id_user = p.id_user
              WHERE p.id_pelanggan = ?",
            [$idPelanggan]
        );
    }

    /**
     * findByUserId()
     * Mengambil data profil pelanggan berdasarkan id_user (kunci asing ke tabel USERS).
     *
     * CARA KERJA:
     * Berguna apabila suatu modul hanya memegang id_user (misal dari $_SESSION['user_id'])
     * dan belum memiliki id_pelanggan.
     *
     * @param int $idUser ID akun dari tabel USERS.
     * @return array|null Data gabungan PELANGGAN + USERS, atau null jika tidak ada.
     */
    public function findByUserId(int $idUser): ?array
    {
        // Memanggil fetchOne() (file models/BaseModel.php line 158) dengan filter p.id_user.
        return $this->fetchOne(
            "SELECT p.id_pelanggan, p.id_user, u.nama, u.email,
                    p.no_hp, p.alamat_utama, p.status_member
               FROM PELANGGAN p
               JOIN USERS u ON u.id_user = p.id_user
              WHERE p.id_user = ?",
            [$idUser]
        );
    }

    /**
     * updateProfil()
     * Memperbarui nomor HP dan alamat utama milik pelanggan pada tabel PELANGGAN.
     *
     * CARA KERJA:
     * 1. Merapikan $noHp dan memvalidasi panjang 8-20 karakter angka/+/spasi/strip.
     * 2. Menormalisasi $alamatUtama (jika string kosong '', ubah menjadi null).
     * 3. Menjalankan UPDATE pada PELANGGAN dan mengembalikan status rowCount() > 0.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: PelangganController::updateProfil() (lihat di file controllers/PelangganController.php line 117).
     * - Data form berasal dari: file views/pelanggan/profil_motor.php line 35.
     *
     * DAMPAK BILA DIEDIT:
     * - Jika aturan regex nomor HP di sini diubah, sinkronkan pula pola validasi no_hp di
     *   file controllers/AuthController.php line 164.
     *
     * @param int         $idPelanggan ID profil pelanggan yang sedang login.
     * @param string      $noHp        Nomor HP baru.
     * @param string|null $alamatUtama Alamat utama baru.
     * @return bool True jika baris pelanggan ditemukan dan terupdate.
     * @throws InvalidArgumentException Jika format $noHp tidak valid.
     */
    public function updateProfil(int $idPelanggan, string $noHp, ?string $alamatUtama): bool
    {
        // Hapus spasi berlebih di awal dan akhir nomor HP.
        $noHp = trim($noHp);
        // Validasi format nomor HP: hanya boleh digit 0-9, +, -, spasi dengan panjang 8 sampai 20 karakter.
        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
            throw new InvalidArgumentException('Format nomor HP tidak valid.');
        }
        // Jika $alamatUtama dikirim, rapikan spasinya; jika null tetap null.
        $alamatUtama = $alamatUtama !== null ? trim($alamatUtama) : null;
        // Jika hasil trim adalah string kosong, ubah jadi null agar sesuai kolom nullable di DB.
        if ($alamatUtama === '') {
            $alamatUtama = null;
        }

        // Eksekusi UPDATE ke tabel PELANGGAN (file query/database/database.sql line 118).
        $stmt = $this->execute(
            "UPDATE PELANGGAN SET no_hp = ?, alamat_utama = ? WHERE id_pelanggan = ?",
            [$noHp, $alamatUtama, $idPelanggan]
        );
        // Berkat MYSQL_ATTR_FOUND_ROWS=true, rowCount() > 0 tetap true meski nilai yang disubmit sama dengan sebelumnya.
        return $stmt->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // BAGIAN 2: CRUD MOTOR PELANGGAN
    // ---------------------------------------------------------

    /**
     * getMotorByPelanggan()
     * Mengambil seluruh daftar unit motor yang dimiliki oleh seorang pelanggan (diurutkan terbaru dulu).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - PelangganController::dashboard() (lihat di file controllers/PelangganController.php line 57)
     *   - PelangganController::profilMotor() (lihat di file controllers/PelangganController.php line 89)
     *   - PesananController::renderForm() (lihat di file controllers/PesananController.php line 246)
     *
     * @param int $idPelanggan ID pemilik motor.
     * @return array Daftar baris dari tabel MOTOR.
     */
    public function getMotorByPelanggan(int $idPelanggan): array
    {
        // Ambil id_motor, id_pelanggan, merk_tipe, plat_nomor terurut dari motor terbaru (id_motor DESC).
        return $this->fetchAll(
            "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor
               FROM MOTOR
              WHERE id_pelanggan = ?
              ORDER BY id_motor DESC",
            [$idPelanggan]
        );
    }

    /**
     * getMotorById()
     * Mengambil satu baris motor berdasarkan id_motor, dengan filter kepemilikan $idPelanggan opsional.
     *
     * CARA KERJA:
     * Bila $idPelanggan diisi, query menambahkan "AND id_pelanggan = ?" untuk mencegah
     * kerentanan IDOR (pelanggan mengintip/mengedit/memesan memakai motor milik pelanggan lain).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - PelangganController::profilMotor() (lihat di file controllers/PelangganController.php line 89)
     *   - PelangganController::updateMotor() (lihat di file controllers/PelangganController.php line 181)
     *   - PelangganController::deleteMotor() (lihat di file controllers/PelangganController.php line 216)
     *   - PesananController::store() (lihat di file controllers/PesananController.php line 74)
     *
     * @param int      $idMotor     ID motor yang dicari.
     * @param int|null $idPelanggan ID pelanggan pemilik (isi untuk verifikasi kepemilikan).
     * @return array|null Baris data motor, atau null jika tidak ditemukan / bukan miliknya.
     */
    public function getMotorById(int $idMotor, ?int $idPelanggan = null): ?array
    {
        // Jika $idPelanggan tidak dibatasi, cari hanya berdasarkan id_motor.
        if ($idPelanggan === null) {
            return $this->fetchOne(
                "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor FROM MOTOR WHERE id_motor = ?",
                [$idMotor]
            );
        }
        // Jika $idPelanggan diberikan, pastikan motor benar-benar milik pelanggan tersebut.
        return $this->fetchOne(
            "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor
               FROM MOTOR WHERE id_motor = ? AND id_pelanggan = ?",
            [$idMotor, $idPelanggan]
        );
    }

    /**
     * addMotor()
     * Menambahkan unit motor baru untuk pelanggan dan mengembalikan id_motor yang tercipta.
     *
     * CARA KERJA:
     * 1. Menormalisasi & memvalidasi merk_tipe dan plat_nomor via validateMotor() (lihat di line 318).
     * 2. Mengeksekusi INSERT INTO MOTOR dan mengembalikan lastInsertId().
     * 3. Jika terjadi PDOException (misal plat nomor duplikat), diterjemahkan ke RuntimeException ramah via translateMotorError().
     *
     * KETERGANTUNGAN:
     * - Memanggil: validateMotor() (line 318), translateMotorError() (line 343).
     * - Dipanggil oleh: PelangganController::storeMotor() (lihat di file controllers/PelangganController.php line 146).
     *
     * @param int    $idPelanggan ID pemilik motor.
     * @param string $merkTipe    Merek dan tipe motor.
     * @param string $platNomor   Nomor polisi motor.
     * @return int id_motor baru.
     */
    public function addMotor(int $idPelanggan, string $merkTipe, string $platNomor): int
    {
        // Validasi dan rapikan input sebelum dikirim ke database.
        [$merkTipe, $platNomor] = $this->validateMotor($merkTipe, $platNomor);

        try {
            // Sisipkan data motor baru ke tabel MOTOR (file query/database/database.sql line 257).
            $this->execute(
                "INSERT INTO MOTOR (id_pelanggan, merk_tipe, plat_nomor) VALUES (?, ?, ?)",
                [$idPelanggan, $merkTipe, $platNomor]
            );
            // Kembalikan ID motor yang baru dibuat oleh AUTO_INCREMENT.
            return $this->lastInsertId();
        } catch (PDOException $e) {
            // Terjemahkan kode error MySQL 1062 (plat duplikat) menjadi RuntimeException berpesan jelas.
            $this->translateMotorError($e);
            // Jika bukan error yang dikenal translateMotorError(), lempar ulang PDOException asli.
            throw $e;
        }
    }

    /**
     * updateMotor()
     * Memperbarui merk_tipe dan plat_nomor unit motor milik pelanggan.
     *
     * KETERGANTUNGAN:
     * - Memanggil: validateMotor() (line 318), translateMotorError() (line 343).
     * - Dipanggil oleh: PelangganController::updateMotor() (lihat di file controllers/PelangganController.php line 181).
     *
     * @param int    $idMotor     ID motor yang diubah.
     * @param int    $idPelanggan ID pemilik (pengaman WHERE agar tidak mengubah motor orang lain).
     * @param string $merkTipe    Merek/tipe baru.
     * @param string $platNomor   Plat nomor baru.
     * @return bool True jika motor ditemukan milik pelanggan tersebut dan terupdate.
     */
    public function updateMotor(int $idMotor, int $idPelanggan, string $merkTipe, string $platNomor): bool
    {
        // Validasi dan rapikan huruf kapital plat nomor.
        [$merkTipe, $platNomor] = $this->validateMotor($merkTipe, $platNomor);

        try {
            // Jalankan UPDATE dengan syarat ganda id_motor DAN id_pelanggan.
            $stmt = $this->execute(
                "UPDATE MOTOR SET merk_tipe = ?, plat_nomor = ?
                  WHERE id_motor = ? AND id_pelanggan = ?",
                [$merkTipe, $platNomor, $idMotor, $idPelanggan]
            );
            // Kembalikan true bila ada baris yang cocok.
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Tangkap potensi bentrok plat nomor unik (error 1062).
            $this->translateMotorError($e);
            throw $e;
        }
    }

    /**
     * deleteMotor()
     * Menghapus unit motor milik pelanggan jika belum pernah dipakai pada transaksi PESANAN.
     *
     * KETERGANTUNGAN:
     * - Memanggil: translateMotorError() (lihat di line 343).
     * - Dipanggil oleh: PelangganController::deleteMotor() (lihat di file controllers/PelangganController.php line 216).
     * - Terkait FK fk_pesanan_motor ON DELETE RESTRICT di file query/database/database.sql line 338.
     *
     * @param int $idMotor     ID motor yang akan dihapus.
     * @param int $idPelanggan ID pemilik motor.
     * @return bool True jika berhasil dihapus, false jika motor tidak ada / bukan miliknya.
     */
    public function deleteMotor(int $idMotor, int $idPelanggan): bool
    {
        try {
            // Eksekusi DELETE dengan filter kepemilikan id_pelanggan.
            $stmt = $this->execute(
                "DELETE FROM MOTOR WHERE id_motor = ? AND id_pelanggan = ?",
                [$idMotor, $idPelanggan]
            );
            // Kembalikan true jika 1 baris terhapus.
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Jika motor sudah dipakai di tabel PESANAN, error MySQL 1451 diterjemahkan menjadi pesan ramah.
            $this->translateMotorError($e);
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // BAGIAN 3: HELPER PRIVAT
    // ---------------------------------------------------------

    /**
     * validateMotor()
     * Membersihkan input merk_tipe dan menyeragamkan format plat_nomor (kapital & spasi tunggal).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: addMotor() (line 210) dan updateMotor() (line 249).
     *
     * @return array{0: string, 1: string} Pasangan [merk_tipe_bersih, plat_nomor_bersih].
     * @throws InvalidArgumentException Jika merk_tipe atau plat_nomor kosong.
     */
    private function validateMotor(string $merkTipe, string $platNomor): array
    {
        // Buang spasi tepi pada merek & tipe motor.
        $merkTipe  = trim($merkTipe);
        // Rapikan plat nomor: buang spasi tepi, ubah spasi beruntun jadi 1 spasi, lalu jadikan huruf KAPITAL semua.
        $platNomor = strtoupper(preg_replace('/\s+/', ' ', trim($platNomor)));

        // Pastikan kedua nilai tidak kosong setelah dirapikan.
        if ($merkTipe === '' || $platNomor === '') {
            throw new InvalidArgumentException('Merk/tipe dan plat nomor wajib diisi.');
        }
        // Kembalikan pasangan nilai bersih.
        return [$merkTipe, $platNomor];
    }

    /**
     * translateMotorError()
     * Menerjemahkan kode error MySQL spesifik pada tabel MOTOR menjadi RuntimeException berpesan manusiawi.
     *
     * CARA KERJA:
     * - Error 1062 (Duplicate Entry) -> 'Plat nomor sudah terdaftar.' (dari UNIQUE KEY uk_motor_plat).
     * - Error 1451 (FK Restrict Delete) -> 'Motor tidak bisa dihapus karena sudah dipakai pada pesanan.'
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: addMotor() (line 210), updateMotor() (line 249),
     *   dan deleteMotor() (line 284).
     */
    private function translateMotorError(PDOException $e): void
    {
        // Ambil kode error driver MySQL dari $e->errorInfo[1].
        $code = (int) ($e->errorInfo[1] ?? 0);
        // Kode 1062: pelanggaran UNIQUE KEY uk_motor_plat di file query/database/database.sql line 257.
        if ($code === 1062) {
            throw new RuntimeException('Plat nomor sudah terdaftar.');
        }
        // Kode 1451: pelanggaran FK fk_pesanan_motor ON DELETE RESTRICT di file query/database/database.sql line 338.
        if ($code === 1451) {
            throw new RuntimeException('Motor tidak bisa dihapus karena sudah dipakai pada pesanan.');
        }
    }
}
