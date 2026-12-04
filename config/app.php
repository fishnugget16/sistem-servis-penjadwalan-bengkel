<?php
// Line 1: Tag pembuka skrip PHP.

/**
 * Konfigurasi Global Aplikasi Servisku
 *
 * File ini dimuat pertama kali oleh Front Controller
 * (Lihat di file public/index.php line 13).
 */

// Line 10: Mengecek apakah sesi PHP belum aktif; jika belum, jalankan session_start() untuk menyimpan data login user.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Line 15: Mengatur zona waktu default ke Waktu Indonesia Barat (WIB) agar timestamp pesanan & pembayaran akurat.
date_default_timezone_set('Asia/Jakarta');

// Line 18: Mendefinisikan URL dasar aplikasi (sesuaikan nama folder jika berbeda di htdocs/www).
// Digunakan oleh helper redirect() dan pemanggilan file CSS/JS di views/layouts/header.php.
define('BASE_URL', 'http://localhost/sistem-servis-penjadwalan-bengkel/public');

// Line 22: Mendefinisikan path absolut folder root proyek di sistem file server.
// Memudahkan proses require/include file antar-folder tanpa pusing menghitung '../'.
define('ROOT_PATH', dirname(__DIR__));