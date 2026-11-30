<?php
/**
 * BaseModel
 * Kelas induk (abstract) untuk semua model.
 * Menyimpan koneksi PDO + helper dasar supaya tidak ditulis berulang.
 *
 * Koneksi memakai konstanta DB_HOST, DB_NAME, DB_USER, DB_PASS jika sudah
 * didefinisikan (mis. di config.php). Jika belum, dipakai default XAMPP.
 * Satu koneksi dipakai bersama oleh semua model (singleton), sehingga
 * transaksi tetap konsisten walaupun melibatkan beberapa model.
 */
abstract class BaseModel
{
    /** @var PDO */
    protected $db;

    /** @var PDO|null koneksi bersama */
    private static $shared = null;


/**
 * Kelas dasar semua model database.
 *
 * Kelas ini menampung koneksi PDO dan helper query bersama agar setiap model
 * menggunakan pengamanan prepared statement dan pola pengambilan data yang sama.
 */
abstract class BaseModel
{
    /** Koneksi database yang digunakan oleh model turunan. */
    protected PDO $db;

    /** Koneksi default bersama agar semua model dapat berbagi transaksi. */
    private static ?PDO $sharedConnection = null;

    /**
     * Gunakan koneksi yang diberikan, atau buat/pakai koneksi default bersama.
     *
     * @param PDO|null $db Koneksi khusus untuk pengujian atau transaksi tertentu.
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? self::connect();
    }

    private static function connect(): PDO
    {
        if (self::$shared === null) {
    /**
     * Buat satu koneksi PDO ke MySQL berdasarkan konstanta konfigurasi.
     *
     * Konstanta DB_HOST, DB_NAME, DB_USER, dan DB_PASS dapat disiapkan lebih
     * dahulu di konfigurasi aplikasi. Nilai fallback ditujukan untuk XAMPP.
     */
    private static function connect(): PDO
    {
        if (self::$sharedConnection === null) {
            $host = defined('DB_HOST') ? DB_HOST : 'localhost';
            $name = defined('DB_NAME') ? DB_NAME : 'db_bengkel_motor';
            $user = defined('DB_USER') ? DB_USER : 'root';
            $pass = defined('DB_PASS') ? DB_PASS : '';

            $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

            self::$shared = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // rowCount() mengembalikan jumlah baris yang COCOK (bukan hanya yang berubah)
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
        }
        return self::$shared;
    }

    /** Jalankan query (prepared statement) dan kembalikan statement-nya. */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Ambil semua baris hasil query. */
            $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

            self::$sharedConnection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
            ]);
        }

        return self::$sharedConnection;
    }

    /**
     * Siapkan dan jalankan query dengan parameter terikat.
     *
     * @param string $sql Query SQL dengan placeholder tanda tanya.
     * @param array $params Nilai parameter sesuai urutan placeholder.
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /**
     * Jalankan query SELECT dan kembalikan seluruh baris sebagai array.
     *
     * @param string $sql Query SELECT dengan placeholder.
     * @param array $params Nilai parameter sesuai urutan placeholder.
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->execute($sql, $params)->fetchAll();
    }

    /** Ambil satu baris, atau null jika tidak ada. */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->execute($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** ID auto increment dari INSERT terakhir. */
    /**
     * Jalankan query SELECT dan kembalikan satu baris, atau null bila kosong.
     *
     * @param string $sql Query SELECT dengan placeholder.
     * @param array $params Nilai parameter sesuai urutan placeholder.
     * @return array<string, mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->execute($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Ambil ID otomatis yang dibuat oleh INSERT terakhir pada koneksi ini.
     */
    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    /** Mulai transaksi database pada koneksi bersama. */
    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    /** Simpan seluruh perubahan dalam transaksi aktif. */
    public function commit(): bool
    {
        return $this->db->commit();
    }

    /** Rollback hanya jika memang sedang ada transaksi aktif. */
    /** Batalkan transaksi hanya jika koneksi sedang berada di dalam transaksi. */
    public function rollBack(): bool
    {
        return $this->db->inTransaction() ? $this->db->rollBack() : false;
    }
}
}
