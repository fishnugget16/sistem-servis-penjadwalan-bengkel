<?php
// Line 1: Tag pembuka wajib untuk menandai awal skrip PHP.

/**
 * Konfigurasi Database Terpusat (db_bengkel_motor)
 *
 * Konstanta di bawah ini otomatis dibaca oleh method BaseModel::connect()
 * (Lihat di file models/BaseModel.php line 42-45).
 */

// Line 10: Mendefinisikan alamat server database (default XAMPP/Laragon adalah localhost).
define('DB_HOST', 'localhost');

// Line 13: Mendefinisikan nama database utama proyek Servisku.
define('DB_NAME', 'db_bengkel_motor');

// Line 16: Mendefinisikan username database MySQL (default lokal adalah 'root').
define('DB_USER', 'root');

// Line 19: Mendefinisikan password database MySQL (default XAMPP kosong '').
define('DB_PASS', '');

/**
 * Fungsi pembantu untuk mengambil instansiasi koneksi PDO secara langsung
 * apabila dibutuhkan di luar class Model (misalnya saat inisialisasi di Router).
 *
 * Dipanggil di: public/index.php line 23.
 *
 * @return PDO Objek koneksi database aktif dengan mode Exception.
 */
function getDatabaseConnection(): PDO
{
    // Line 33: Menyusun string DSN (Data Source Name) dengan encoding utf8mb4 agar mendukung karakter lengkap.
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    // Line 36: Membuat objek PDO baru dan mengembalikannya ke pemanggil.
    return new PDO($dsn, DB_USER, DB_PASS, [
        // Line 38: Memaksa PDO melempar PDOException jika terjadi error SQL atau error dari Trigger (misal stok habis).
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Line 40: Mengatur agar hasil query SELECT otomatis berbentuk array asosiatif (nama_kolom => nilai).
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Line 42: Mematikan emulasi prepared statement agar keamanan anti-SQL Injection ditangani asli oleh MySQL.
        PDO::ATTR_EMULATE_PREPARES   => false,
        // rowCount() mengembalikan jumlah baris yang cocok (bukan hanya yang berubah).
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,
    ]);
}