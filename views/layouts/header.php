<?php
/**
 * ============================================================================
 * FILE: views/layouts/header.php
 * DESKRIPSI: Pembuka Dokumen HTML Bersama (Head, Meta, Font Inter, Bootstrap & app.css).
 * ============================================================================
 * CARA KERJA:
 * Dimuat oleh setiap halaman di folder views/ pada bagian paling atas untuk
 * membuka <!doctype html>, <html lang="id">, <head> (memuat font Inter sesuai
 * pedoman views/Styles/css/DESIGN.md, Bootstrap 5.3.3, serta public/assets/css/app.css),
 * dan <body class="app-body">.
 * Penutup footer, Bootstrap JS, </body>, dan </html> ada di views/layouts/footer.php.
 *
 * KETERGANTUNGAN:
 * - Di-require oleh seluruh 19 halaman view di views/auth/, views/admin/,
 *   views/mitra/, views/mekanik/, views/pelanggan/, dan views/pembayaran/.
 * - Menggunakan konstanta BASE_URL (config/app.php) untuk memuat public/assets/css/app.css.
 * - Membaca variabel opsional $pageTitle yang diset oleh masing-masing view.
 * ============================================================================
 */
// Jika $pageTitle belum ditetapkan oleh halaman pemanggil, gunakan judul default.
$pageTitle = $pageTitle ?? 'Servisku — Sistem Servis Bengkel';
?>
<!doctype html>
<html lang="id">
<head>
    <!-- Menetapkan encoding UTF-8 agar seluruh karakter Bahasa Indonesia tampil benar -->
    <meta charset="utf-8">
    <!-- Menjaga skala tampilan responsif di layar HP, tablet, maupun desktop -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Menampilkan judul tab browser; htmlspecialchars() mencegah XSS jika judul dinamis -->
    <title><?= htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Memuat font Inter (substitusi open-source terdekat Airbnb Cereal VF sesuai views/Styles/css/DESIGN.md) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Memuat CSS Bootstrap 5.3.3 dari CDN sebagai kerangka grid & komponen dasar -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Memuat tema desain Servisku berbasis views/Styles/css/DESIGN.md -->
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<!-- Pembuka body dengan kelas tata letak flex-column penuh; ditutup oleh views/layouts/footer.php -->
<body class="app-body">
