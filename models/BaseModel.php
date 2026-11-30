<?php

/**
 * BaseModel — Kelas induk (abstract) untuk semua model database.
 *
 * Menyimpan koneksi PDO dan helper query bersama agar setiap model
 * menggunakan pengamanan prepared statement dan pola pengambilan data yang sama,
 * sehingga tidak perlu ditulis berulang.
 *
 * Koneksi memakai konstanta DB_HOST, DB_NAME, DB_USER, DB_PASS jika sudah
 * didefinisikan (mis. di config.php). Jika belum, dipakai default XAMPP.
 * Satu koneksi dipakai bersama oleh semua model (singleton), sehingga
 * transaksi tetap konsisten walaupun melibatkan beberapa model.
 */
abstract class BaseModel
{
    /** @var PDO Koneksi database yang digunakan oleh model turunan. */
    protected PDO $db;

    /** @var PDO|null Koneksi default bersama agar semua model dapat berbagi transaksi. */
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

            self::$sharedConnection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // rowCount() mengembalikan jumlah baris yang COCOK (bukan hanya yang berubah)
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
        }

        return self::$sharedConnection;
    }

    /**
     * Siapkan dan jalankan query (prepared statement) dengan parameter terikat,
     * lalu kembalikan statement-nya.
     *
     * @param string $sql Query SQL dengan placeholder tanda tanya atau named parameter.
     * @param array $params Nilai parameter sesuai urutan placeholder.
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /**
     * Jalankan query SELECT dan kembalikan seluruh baris hasil query sebagai array.
     *
     * @param string $sql Query SELECT dengan placeholder.
     * @param array $params Nilai parameter sesuai urutan placeholder.
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->execute($sql, $params)->fetchAll();
    }

    /**
     * Jalankan query SELECT dan kembalikan satu baris, atau null bila tidak ada/kosong.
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
     * Ambil ID auto increment yang dibuat oleh INSERT terakhir pada koneksi ini.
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

    /**
     * Rollback / batalkan transaksi hanya jika koneksi memang sedang berada
     * di dalam transaksi aktif.
     */
    public function rollBack(): bool
    {
        return $this->db->inTransaction() ? $this->db->rollBack() : false;
    }
}