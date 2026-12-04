<?php
/**
 * ============================================================================
 * FILE: config/database.php
 * DESKRIPSI: Konfigurasi Kredensial & Pembuat Koneksi Database PDO (MySQL).
 * ============================================================================
 * CARA KERJA:
 * File ini menyimpan 4 konstanta koneksi MySQL (DB_HOST, DB_NAME, DB_USER, DB_PASS)
 * serta menyediakan fungsi getDatabaseConnection() untuk membuat objek PDO aktif.
 *
 * KETERGANTUNGAN:
 * - Dimuat oleh: file public/index.php line 29
 * - Konstanta DB_* juga dibaca oleh BaseModel::connect() (lihat di file models/BaseModel.php line 68)
 *   sebagai fallback apabila model diinstansiasi tanpa menyuntikkan objek $pdo.
 * - Nama database DB_NAME ('db_bengkel_motor') merujuk ke skema pada file query/database/database.sql line 81.
 *
 * DAMPAK BILA DIEDIT:
 * - Bila DB_NAME diubah di sini, nama database di file query/database/database.sql line 81
 *   dan file query/database/seeder.sql line 63 serta fallback di file models/BaseModel.php line 68
 *   wajib ikut disesuaikan.
 * - Bila opsi PDO di getDatabaseConnection() diubah (misal ATTR_ERRMODE atau MYSQL_ATTR_FOUND_ROWS),
 *   sinkronkan pula opsi PDO di file models/BaseModel.php line 68 agar perilaku query & rowCount() tetap sama.
 * ============================================================================
 */

// Alamat host server database MySQL (default pengembangan lokal XAMPP/Laragon adalah 'localhost').
define('DB_HOST', 'localhost');

// Nama skema database utama aplikasi Servisku sesuai file DDL query/database/database.sql.
define('DB_NAME', 'db_bengkel_motor');

// Username akun MySQL yang digunakan aplikasi (default XAMPP adalah 'root').
define('DB_USER', 'root');

// Password akun MySQL (default instalasi XAMPP lokal adalah string kosong '').
define('DB_PASS', '');

/**
 * getDatabaseConnection()
 * Membuat dan mengembalikan objek koneksi PDO baru ke database MySQL.
 *
 * CARA KERJA:
 * 1. Merangkai string DSN (Data Source Name) dengan host, nama database, dan charset utf8mb4.
 * 2. Menginstansiasi objek PDO dengan 4 atribut keamanan & konsistensi query.
 *
 * KETERGANTUNGAN:
 * - Dipanggil oleh: file public/index.php line 37 untuk membuat $pdo yang lalu disuntikkan ke Controller.
 * - Duplikat pola koneksi fallback ada di: BaseModel::connect() (lihat di file models/BaseModel.php line 68).
 *
 * DAMPAK BILA DIEDIT:
 * - Jika PDO::ATTR_ERRMODE tidak lagi ERRMODE_EXCEPTION, blok try/catch PDOException di seluruh
 *   Controller (seperti dbErrorMessage di file controllers/BaseController.php line 365) tidak akan terpicu.
 * - Jika PDO::MYSQL_ATTR_FOUND_ROWS dihapus, method update*() di Model yang memakai rowCount() > 0
 *   akan mengembalikan false saat data yang disubmit sama persis dengan data lama di database.
 *
 * @return PDO Objek koneksi database aktif.
 */
function getDatabaseConnection(): PDO
{
    // Menyusun string DSN MySQL menggunakan konstanta DB_HOST (line 26) dan DB_NAME (line 29).
    // Charset utf8mb4 memastikan dukungan karakter penuh (termasuk emoji atau karakter khusus UTF-8).
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    // Membuat instance PDO menggunakan kredensial DB_USER (line 32) dan DB_PASS (line 35).
    return new PDO($dsn, DB_USER, DB_PASS, [
        // Memaksa PDO melempar PDOException bila terjadi error SQL atau error dari Trigger database (SQLSTATE 45000).
        // Ditangkap oleh BaseController::dbErrorMessage() (lihat di file controllers/BaseController.php line 365).
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Mengatur hasil fetch() / fetchAll() agar otomatis berupa array asosiatif [nama_kolom => nilai].
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Mematikan emulasi prepared statement sehingga binding parameter dikirim terpisah oleh driver MySQL (anti-SQL Injection).
        PDO::ATTR_EMULATE_PREPARES   => false,
        // Memastikan rowCount() pada perintah UPDATE menghitung jumlah baris yang COCOK dengan klausa WHERE,
        // bukan hanya baris yang nilainya berubah (krusial untuk pengecekan ID ada/tidak di Model).
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,
    ]);
}
