<?php
// Line 1: Tag pembuka skrip PHP — titik masuk tunggal (Front Controller) aplikasi Servisku.

/**
 * Front Controller & Router Utama
 *
 * Seluruh permintaan HTTP dari browser diarahkan ke file ini oleh public/.htaccess (line 10).
 * Tugas file ini adalah memuat konfigurasi, membuka koneksi database, mencocokkan URL
 * dengan daftar rute (routes), lalu memanggil Controller & method yang sesuai.
 */

// Line 12: Memuat konfigurasi global aplikasi (session_start, timezone, & konstanta BASE_URL).
require_once __DIR__ . '/../config/app.php';

// Line 15: Memuat konfigurasi database & fungsi getDatabaseConnection().
require_once __DIR__ . '/../config/database.php';

// Line 18: Memuat kumpulan fungsi bantuan (isLoggedIn, requireRole, redirect, formatRupiah).
require_once __DIR__ . '/../helpers/auth_helper.php';

// Line 21: Mengambil objek koneksi PDO (memanggil fungsi getDatabaseConnection() di config/database.php line 30).
$pdo = getDatabaseConnection();

// Line 24: Mengambil path URL lengkap yang diminta pengguna (contoh: '/servisku/public/pesanan/store').
$requestUri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Line 27: Mengambil nama folder dasar tempat index.php berada (contoh: '/servisku/public').
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

// Line 30: Memotong bagian folder dasar di awal URL sehingga tersisa rute bersihnya saja (contoh: '/pesanan/store').
if ($scriptDir !== '' && strpos($requestUri, $scriptDir) === 0) {
    $requestUri = substr($requestUri, strlen($scriptDir));
}
$route = '/' . trim($requestUri, '/');

// Line 33: Mengambil metode HTTP yang digunakan pengguna ('GET' untuk buka halaman, 'POST' untuk kirim form).
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Daftar Peta Rute Aplikasi (Routing Table)
 * Format: 'METODE /rute' => ['NamaFileController', 'namaMethod']
 */
$routes = [
    // --- Rute Autentikasi (AuthController.php) ---
    'GET /'                       => ['AuthController', 'showLogin'],
    'GET /login'                  => ['AuthController', 'showLogin'],
    'POST /login'                 => ['AuthController', 'login'],
    'GET /register'               => ['AuthController', 'showRegister'],
    'POST /register'              => ['AuthController', 'register'],
    'GET /logout'                 => ['AuthController', 'logout'],

    // --- Rute Pelanggan & Kendaraan (PelangganController.php) ---
    'GET /pelanggan/dashboard'     => ['PelangganController', 'dashboard'],
    'GET /pelanggan/profil'        => ['PelangganController', 'profilMotor'],
    'POST /pelanggan/profil'       => ['PelangganController', 'updateProfil'],
    'POST /pelanggan/motor/store'  => ['PelangganController', 'storeMotor'],
    'POST /pelanggan/motor/update' => ['PelangganController', 'updateMotor'],
    'POST /pelanggan/motor/delete' => ['PelangganController', 'deleteMotor'],

    // --- Rute Transaksi Pesanan 3 Skenario (PesananController.php) ---
    'GET /pesanan/create'          => ['PesananController', 'create'],
    'POST /pesanan/store'          => ['PesananController', 'store'],
    'GET /pesanan/riwayat'         => ['PesananController', 'riwayat'],
    'GET /pesanan/detail'          => ['PesananController', 'detail'],

    // --- Rute Mitra Bengkel (MitraController.php) ---
    'GET /mitra/dashboard'         => ['MitraController', 'dashboard'],
    'GET /mitra/order-masuk'       => ['MitraController', 'orderMasuk'],
    'POST /mitra/terima-order'     => ['MitraController', 'terimaOrder'],
    'GET /mitra/assign-mekanik'    => ['MitraController', 'formAssign'],
    'POST /mitra/assign-mekanik'   => ['MitraController', 'assignMekanik'],
    'POST /mitra/selesaikan-order' => ['MitraController', 'selesaikanOrder'],

    // --- Rute Mekanik Lapangan (MekanikController.php) ---
    'GET /mekanik/dashboard'       => ['MekanikController', 'dashboard'],
    'POST /mekanik/status'         => ['MekanikController', 'updateKetersediaan'],
    'GET /mekanik/tugas'           => ['MekanikController', 'detailTugas'],
    'POST /mekanik/progres'        => ['MekanikController', 'updateProgres'],

    // --- Rute Admin & Katalog Master (AdminKatalogController.php) ---
    'GET /admin/dashboard'         => ['AdminKatalogController', 'dashboard'],
    'GET /admin/mitra'             => ['AdminKatalogController', 'kelolaMitra'],
    'POST /admin/mitra/status'     => ['AdminKatalogController', 'updateStatusMitra'],
    'GET /admin/layanan'           => ['AdminKatalogController', 'kelolaLayanan'],
    'POST /admin/layanan/store'    => ['AdminKatalogController', 'storeLayanan'],
    'POST /admin/layanan/update'   => ['AdminKatalogController', 'updateLayanan'],
    'POST /admin/layanan/delete'   => ['AdminKatalogController', 'deleteLayanan'],
    'GET /admin/sparepart'         => ['AdminKatalogController', 'kelolaSparepart'],
    'POST /admin/sparepart/store'  => ['AdminKatalogController', 'storeSparepart'],
    'POST /admin/sparepart/update' => ['AdminKatalogController', 'updateSparepart'],
    'POST /admin/sparepart/delete' => ['AdminKatalogController', 'deleteSparepart'],
    'POST /admin/sparepart/restock'=> ['AdminKatalogController', 'restockSparepart'],

    // --- Rute Pembayaran & Laporan View v_ringkasan_pesanan (PembayaranController.php) ---
    'GET /pembayaran/checkout'    => ['PembayaranController', 'checkout'],
    'POST /pembayaran/proses'     => ['PembayaranController', 'prosesBayar'],
    'GET /pembayaran/invoice'     => ['PembayaranController', 'invoice'],
    'GET /admin/laporan'          => ['PembayaranController', 'laporanAdmin'],
];

// Line 87: Membentuk kunci pencarian rute dari metode HTTP dan path URL (contoh: 'POST /pesanan/store').
$routeKey = $method . ' ' . $route;

// Line 90: Mengecek apakah kunci rute terdaftar di dalam array $routes (line 39-84).
if (array_key_exists($routeKey, $routes)) {
    // Line 92: Memecah nama class Controller dan nama method tujuan dari array $routes.
    [$controllerName, $actionName] = $routes[$routeKey];

    // Line 95: Menyusun lokasi fisik file Controller di dalam folder controllers/.
    $controllerFile = ROOT_PATH . '/controllers/' . $controllerName . '.php';

    // Line 98: Memastikan file Controller benar-benar ada sebelum dimuat.
    if (file_exists($controllerFile)) {
        // Line 100: Memuat kelas induk BaseController terlebih dahulu agar bisa diwarisi.
        require_once ROOT_PATH . '/controllers/BaseController.php';
        // Line 102: Memuat file Controller tujuan.
        require_once $controllerFile;

        // Line 105: Membuat objek baru dari Controller tujuan sambil menyuntikkan koneksi $pdo (dari line 21).
        $controller = new $controllerName($pdo);

        // Line 108: Menjalankan method tujuan di dalam Controller tersebut.
        $controller->$actionName();
    } else {
        // Line 111: Tampilkan pesan error jika file Controller belum dibuat oleh tim.
        http_response_code(500);
        echo "Error 500: File controller <b>{$controllerName}.php</b> tidak ditemukan di folder controllers/.";
    }
} else {
    // Line 117: Jika URL tidak cocok dengan rute mana pun di $routes, tampilkan status 404 Not Found.
    http_response_code(404);
    echo "Error 404: Halaman atau rute <b>{$routeKey}</b> tidak ditemukan.";
}