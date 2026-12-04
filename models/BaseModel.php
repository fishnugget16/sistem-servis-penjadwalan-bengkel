<?php
/**
 * ============================================================================
 * FILE: models/BaseModel.php
 * DESKRIPSI: Kelas Induk Abstrak (Abstract Parent Class) untuk Seluruh Model Database.
 * ============================================================================
 * CARA KERJA:
 * Kelas ini menyediakan fondasi akses database PDO yang seragam bagi seluruh
 * 6 class Model turunan (UserModel, PelangganModel, KatalogModel, MitraMekanikModel,
 * PesananModel, PembayaranModel).
 * 1. Saat model diinstansiasi dari Controller, koneksi $pdo yang berasal dari
 *    Front Controller (file public/index.php line 37) disuntikkan ke __construct($db).
 * 2. Jika model dipanggil tanpa parameter $db, BaseModel otomatis membuat koneksi
 *    tunggal bersama (Singleton via static $sharedConnection) menggunakan konstanta
 *    DB_* dari file config/database.php line 26.
 * 3. Membungkus PDO::prepare() + execute() + fetch()/fetchAll() serta manajemen transaksi
 *    (beginTransaction, commit, rollBack) agar tidak ada SQL raw atau duplikasi kode di model anak.
 *
 * KETERGANTUNGAN:
 * - Diwarisi (extends BaseModel) oleh seluruh model di folder models/:
 *   - file models/UserModel.php line 36
 *   - file models/PelangganModel.php line 33
 *   - file models/KatalogModel.php line 32
 *   - file models/MitraMekanikModel.php line 32
 *   - file models/PesananModel.php line 46
 *   - file models/PembayaranModel.php line 37
 *
 * DAMPAK BILA DIEDIT:
 * - Bila signature/visibilitas method helper (execute, fetchAll, fetchOne, lastInsertId,
 *   beginTransaction, commit, rollBack) diubah, seluruh 6 model anak di atas akan terdampak.
 * - Bila opsi PDO di connect() diubah, samakan juga dengan file config/database.php line 39.
 * ============================================================================
 */

// Kata kunci 'abstract' mencegah BaseModel di-new langsung; wajib diturunkan oleh class Model spesifik.
abstract class BaseModel
{
    /**
     * Menyimpan objek koneksi PDO aktif yang dipakai oleh method query di model ini dan seluruh turunannya.
     * Bertipe protected agar class anak bisa mengaksesnya jika butuh fitur PDO tingkat lanjut.
     */
    protected PDO $db;

    /**
     * Koneksi PDO statis bersama (pola Singleton) sebagai fallback bila model dibuat tanpa argumen $db.
     * Memastikan beberapa model berbeda tetap memakai satu transaksi MySQL yang sama.
     */
    private static ?PDO $sharedConnection = null;

    /**
     * __construct()
     * Konstruktor model: menerima koneksi PDO opsional dari Controller, atau fallback ke connect().
     *
     * KETERGANTUNGAN:
     * - Dipanggil otomatis saat Controller membuat objek model (misal di file controllers/AuthController.php line 49,
     *   file controllers/PesananController.php line 51, dll).
     * - Memanggil self::connect() (lihat di line 68) jika $db bernilai null.
     *
     * @param PDO|null $db Objek PDO aktif yang disuntikkan oleh Controller (dari $this->db).
     */
    public function __construct(?PDO $db = null)
    {
        // Operator null coalescing (??): gunakan $db jika ada, jika null buat/ambil koneksi bersama via self::connect().
        $this->db = $db ?? self::connect();
    }

    /**
     * connect()
     * Membuat satu instance PDO ke MySQL (jika belum pernah dibuat) menggunakan konstanta DB_*.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: __construct() (lihat di line 51) ketika $db tidak diberikan.
     * - Membaca konstanta DB_HOST, DB_NAME, DB_USER, DB_PASS dari file config/database.php line 26.
     * - Konfigurasi PDO identik dengan getDatabaseConnection() (lihat di file config/database.php line 39).
     *
     * DAMPAK BILA DIEDIT:
     * - Jika nilai fallback DB_NAME diubah, sesuaikan juga file config/database.php line 29
     *   dan file query/database/database.sql line 81.
     *
     * @return PDO Objek koneksi PDO statis bersama.
     */
    private static function connect(): PDO
    {
        // Cek apakah koneksi statis belum diinisialisasi agar koneksi baru tidak dibuat berulang kali.
        if (self::$sharedConnection === null) {
            // Gunakan konstanta dari config/database.php jika sudah dimuat; jika belum, pakai nilai default XAMPP lokal.
            $host = defined('DB_HOST') ? DB_HOST : 'localhost';
            $name = defined('DB_NAME') ? DB_NAME : 'db_bengkel_motor';
            $user = defined('DB_USER') ? DB_USER : 'root';
            $pass = defined('DB_PASS') ? DB_PASS : '';

            // Rangkai string Data Source Name (DSN) MySQL dengan charset utf8mb4.
            $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

            // Inisialisasi PDO dan simpan ke properti statis $sharedConnection.
            self::$sharedConnection = new PDO($dsn, $user, $pass, [
                // Lempar PDOException setiap ada kegagalan SQL / constraint / Trigger.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Kembalikan setiap baris hasil query dalam bentuk array asosiatif [kolom => nilai].
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Matikan emulasi prepared statement agar parameter di-bind asli oleh MySQL (anti-SQL Injection).
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Pastikan rowCount() pada UPDATE menghitung baris yang cocok di WHERE, bukan hanya yang nilainya berubah.
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
        }

        // Kembalikan koneksi PDO bersama yang sudah aktif.
        return self::$sharedConnection;
    }

    /**
     * execute()
     * Menyiapkan (prepare) dan mengeksekusi query SQL berparameter (Prepared Statement).
     *
     * CARA KERJA:
     * Memisahkan template query SQL dari data input pengguna ($params) sehingga input tidak
     * pernah dianggap sebagai perintah SQL (mencegah serangan SQL Injection).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: fetchAll() (line 140), fetchOne() (line 158),
     *   serta langsung oleh operasi INSERT/UPDATE/DELETE di seluruh 6 model anak.
     *
     * @param string $sql    Query SQL dengan placeholder '?' atau ':nama'.
     * @param array  $params Array nilai parameter sesuai urutan placeholder.
     * @return PDOStatement  Objek statement yang sudah selesai dieksekusi (bisa dicek rowCount()-nya).
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        // Meminta MySQL mengompilasi struktur query terlebih dahulu melalui prepare().
        $statement = $this->db->prepare($sql);
        // Mengirim nilai parameter secara terpisah dan menjalankan query-nya.
        $statement->execute($params);

        // Mengembalikan PDOStatement agar pemanggil bisa memanggil fetch(), fetchAll(), atau rowCount().
        return $statement;
    }

    /**
     * fetchAll()
     * Menjalankan query SELECT dan mengembalikan seluruh baris hasil sebagai array dua dimensi.
     *
     * KETERGANTUNGAN:
     * - Memanggil: execute() (lihat di line 113).
     * - Dipanggil oleh hampir seluruh method getAll* / getBy* pada model anak.
     *
     * @param string $sql    Query SELECT dengan placeholder.
     * @param array  $params Parameter binding untuk placeholder.
     * @return array<int, array<string, mixed>> Daftar baris hasil (array kosong [] jika tidak ada data).
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        // Jalankan execute() lalu ambil semua baris hasil sekaligus dalam bentuk array asosiatif.
        return $this->execute($sql, $params)->fetchAll();
    }

    /**
     * fetchOne()
     * Menjalankan query SELECT dan mengambil maksimal 1 baris pertama, atau null jika data tidak ditemukan.
     *
     * KETERGANTUNGAN:
     * - Memanggil: execute() (lihat di line 113).
     * - Dipanggil oleh method findBy* / get*ById / validasi eksistensi di seluruh model anak.
     *
     * @param string $sql    Query SELECT dengan placeholder.
     * @param array  $params Parameter binding untuk placeholder.
     * @return array<string, mixed>|null Array 1 baris data, atau null jika query tidak menghasilkan baris.
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        // Jalankan execute() lalu ambil 1 baris via fetch(). PDO mengembalikan false jika tidak ada hasil.
        $row = $this->execute($sql, $params)->fetch();

        // Konversi nilai false dari PDO menjadi null agar type-hint ?array konsisten dan mudah dicek di model/controller.
        return $row === false ? null : $row;
    }

    /**
     * lastInsertId()
     * Mengambil nilai PRIMARY KEY AUTO_INCREMENT terakhir yang dihasilkan oleh perintah INSERT pada koneksi ini.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: UserModel (file models/UserModel.php line 188),
     *   PelangganModel (file models/PelangganModel.php line 210),
     *   KatalogModel (file models/KatalogModel.php line 96, file models/KatalogModel.php line 246),
     *   PesananModel (file models/PesananModel.php line 75),
     *   PembayaranModel (file models/PembayaranModel.php line 83).
     *
     * @return int ID auto increment bertipe integer.
     */
    protected function lastInsertId(): int
    {
        // PDO::lastInsertId() mengembalikan string angka, sehingga di-cast ke (int).
        return (int) $this->db->lastInsertId();
    }

    /**
     * beginTransaction()
     * Memulai blok transaksi database ACID (all-or-nothing) pada koneksi aktif.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: UserModel::createWithProfile/register, PesananModel::createPesanan/assignMekanik/updateStatus,
     *   PembayaranModel::prosesPelunasan.
     * - Wajib dipasangkan dengan commit() (line 216) di akhir blok try
     *   dan rollBack() (line 228) di blok catch.
     *
     * @return bool True jika transaksi berhasil dimulai.
     */
    public function beginTransaction(): bool
    {
        // Memulai transaksi SQL (mematikan autocommit sampai commit/rollBack dipanggil).
        return $this->db->beginTransaction();
    }

    /**
     * commit()
     * Menyimpan secara permanen seluruh perubahan SQL yang dilakukan sejak beginTransaction() (line 198).
     *
     * @return bool True jika commit berhasil.
     */
    public function commit(): bool
    {
        // Menutup transaksi dan melepaskan semua row lock (FOR UPDATE) yang ditahan transaksi ini.
        return $this->db->commit();
    }

    /**
     * rollBack()
     * Membatalkan seluruh perubahan SQL pada transaksi aktif secara aman.
     *
     * CARA KERJA:
     * Mengecek $this->db->inTransaction() terlebih dahulu agar tidak memicu PDOException baru
     * apabila error terjadi sebelum transaksi sempat dimulai atau setelah transaksi ter-commit.
     *
     * @return bool True jika rollback dijalankan, false jika sedang tidak ada transaksi aktif.
     */
    public function rollBack(): bool
    {
        // Hanya panggil PDO::rollBack() bila inTransaction() bernilai true.
        return $this->db->inTransaction() ? $this->db->rollBack() : false;
    }
}
