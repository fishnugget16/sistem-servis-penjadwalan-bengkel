<?php
/**
 * ============================================================================
 * FILE: public/index.php
 * DESKRIPSI: Front Controller & Router Tunggal Aplikasi Servisku.
 * ============================================================================
 * CARA KERJA:
 * 1. Menerima seluruh permintaan HTTP yang diteruskan oleh file public/.htaccess line 29.
 * 2. Memuat konfigurasi global (file config/app.php line 34), konfigurasi database
 *    (file config/database.php line 39), dan helper (file helpers/auth_helper.php line 37).
 * 3. Membuka koneksi PDO tunggal melalui getDatabaseConnection().
 * 4. Memparsing URL request menjadi rute bersih (misal '/pesanan/store') dan menggabungkannya
 *    dengan metode HTTP menjadi kunci rute (misal 'POST /pesanan/store').
 * 5. Mencocokkan kunci rute dengan tabel $routes, lalu memuat BaseController dan Controller tujuan,
 *    membuat objek Controller dengan menyuntikkan $pdo, dan memanggil method aksinya.
 *
 * DAMPAK BILA DIEDIT:
 * - Bila menambah/mengubah URL rute di $routes, pastikan juga link/action form pada folder views/
 *   serta parameter $this->redirect(...) / $this->requirePost(...) di Controller ikut diubah!
 * - Bila mengganti nama Controller atau nama method pada $routes, wajib sinkronkan dengan file
 *   dan nama method di folder controllers/.
 * ============================================================================
 */

// Memuat konfigurasi global: memulai session, set timezone WIB, dan definisi BASE_URL & ROOT_PATH.
// (Lihat di file config/app.php line 34).
require_once __DIR__ . '/../config/app.php';

// Memuat konstanta DB_* dan fungsi getDatabaseConnection().
// (Lihat di file config/database.php line 26).
require_once __DIR__ . '/../config/database.php';

// Memuat fungsi helper global (isLoggedIn, requireLogin, requireRole, setFlash, getFlash, redirect, formatRupiah).
// (Lihat di file helpers/auth_helper.php line 37).
require_once __DIR__ . '/../helpers/auth_helper.php';

// Membuka koneksi PDO aktif untuk disuntikkan ke Controller -> Model agar berbagi transaksi database.
// (Lihat di file config/database.php line 39).
$pdo = getDatabaseConnection();

// Mengambil bagian path saja dari REQUEST_URI (membuang query string seperti '?id=5').
// Contoh: '/sistem-servis-penjadwalan-bengkel/public/pesanan/detail?id=5' -> '/sistem-servis-penjadwalan-bengkel/public/pesanan/detail'.
$requestUri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Mengambil path folder publik tempat index.php berada (misal '/sistem-servis-penjadwalan-bengkel/public').
// str_replace menormalkan backslash '\' Windows menjadi '/' dan rtrim membuang '/' di ujung kanan.
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

// Jika $requestUri diawali $scriptDir, potong prefix folder tersebut agar tersisa rute relatifnya saja.
if ($scriptDir !== '' && strpos($requestUri, $scriptDir) === 0) {
    $requestUri = substr($requestUri, strlen($scriptDir));
}
// Menormalkan rute menjadi selalu diawali satu '/' dan tanpa '/' di akhir (misal '/' atau '/login').
$route = '/' . trim($requestUri, '/');

// Mengambil metode HTTP request saat ini ('GET' untuk membaca halaman, 'POST' untuk kirim form/aksi ubah data).
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Daftar Peta Rute Aplikasi (Routing Table)
 * Format: 'METODE /rute' => ['NamaClassController', 'namaMethod']
 * DAMPAK BILA DIEDIT: Setiap perubahan rute di sini harus disinkronkan dengan:
 *   - Method tujuan di controllers/<NamaClassController>.php
 *   - Link/action form di views/
 *   - Parameter redirect() / requirePost() di Controller terkait.
 */
$routes = [
    // --- Rute Autentikasi (lihat di file controllers/AuthController.php line 38) ---
    'GET /'                       => ['AuthController', 'showLogin'],      // -> file controllers/AuthController.php line 61
    'GET /login'                  => ['AuthController', 'showLogin'],      // -> file controllers/AuthController.php line 61
    'POST /login'                 => ['AuthController', 'login'],          // -> file controllers/AuthController.php line 79
    'GET /register'               => ['AuthController', 'showRegister'],   // -> file controllers/AuthController.php line 147
    'POST /register'              => ['AuthController', 'register'],       // -> file controllers/AuthController.php line 164
    'GET /logout'                 => ['AuthController', 'logout'],         // -> file controllers/AuthController.php line 284

    // --- Rute Pelanggan & Kendaraan (lihat di file controllers/PelangganController.php line 36) ---
    'GET /pelanggan/dashboard'     => ['PelangganController', 'dashboard'],   // -> file controllers/PelangganController.php line 57
    'GET /pelanggan/profil'        => ['PelangganController', 'profilMotor'], // -> file controllers/PelangganController.php line 89
    'POST /pelanggan/profil'       => ['PelangganController', 'updateProfil'],// -> file controllers/PelangganController.php line 117
    'POST /pelanggan/motor/store'  => ['PelangganController', 'storeMotor'],  // -> file controllers/PelangganController.php line 146
    'POST /pelanggan/motor/update' => ['PelangganController', 'updateMotor'], // -> file controllers/PelangganController.php line 181
    'POST /pelanggan/motor/delete' => ['PelangganController', 'deleteMotor'], // -> file controllers/PelangganController.php line 216

    // --- Rute Transaksi Pesanan 3 Skenario (lihat di file controllers/PesananController.php line 41) ---
    'GET /pesanan/create'          => ['PesananController', 'create'],        // -> file controllers/PesananController.php line 64
    'POST /pesanan/store'          => ['PesananController', 'store'],         // -> file controllers/PesananController.php line 74
    'GET /pesanan/riwayat'         => ['PesananController', 'riwayat'],       // -> file controllers/PesananController.php line 207
    'GET /pesanan/detail'          => ['PesananController', 'detail'],        // -> file controllers/PesananController.php line 222

    // --- Rute Mitra Bengkel (lihat di file controllers/MitraController.php line 39) ---
    'GET /mitra/dashboard'         => ['MitraController', 'dashboard'],       // -> file controllers/MitraController.php line 60
    'GET /mitra/order-masuk'       => ['MitraController', 'orderMasuk'],      // -> file controllers/MitraController.php line 93
    'POST /mitra/terima-order'     => ['MitraController', 'terimaOrder'],     // -> file controllers/MitraController.php line 109
    'GET /mitra/assign-mekanik'    => ['MitraController', 'formAssign'],      // -> file controllers/MitraController.php line 148
    'POST /mitra/assign-mekanik'   => ['MitraController', 'assignMekanik'],   // -> file controllers/MitraController.php line 173
    'POST /mitra/selesaikan-order' => ['MitraController', 'selesaikanOrder'], // -> file controllers/MitraController.php line 212

    // --- Rute Mekanik Lapangan (lihat di file controllers/MekanikController.php line 35) ---
    'GET /mekanik/dashboard'       => ['MekanikController', 'dashboard'],          // -> file controllers/MekanikController.php line 67
    'POST /mekanik/status'         => ['MekanikController', 'updateKetersediaan'], // -> file controllers/MekanikController.php line 96
    'GET /mekanik/tugas'           => ['MekanikController', 'detailTugas'],        // -> file controllers/MekanikController.php line 120
    'POST /mekanik/progres'        => ['MekanikController', 'updateProgres'],      // -> file controllers/MekanikController.php line 143

    // --- Rute Admin & Katalog Master (lihat di file controllers/AdminKatalogController.php line 42) ---
    'GET /admin/dashboard'         => ['AdminKatalogController', 'dashboard'],         // -> file controllers/AdminKatalogController.php line 66
    'GET /admin/mitra'             => ['AdminKatalogController', 'kelolaMitra'],       // -> file controllers/AdminKatalogController.php line 83
    'POST /admin/mitra/status'     => ['AdminKatalogController', 'updateStatusMitra'], // -> file controllers/AdminKatalogController.php line 96
    'GET /admin/layanan'           => ['AdminKatalogController', 'kelolaLayanan'],     // -> file controllers/AdminKatalogController.php line 148
    'POST /admin/layanan/store'    => ['AdminKatalogController', 'storeLayanan'],      // -> file controllers/AdminKatalogController.php line 169
    'POST /admin/layanan/update'   => ['AdminKatalogController', 'updateLayanan'],     // -> file controllers/AdminKatalogController.php line 200
    'POST /admin/layanan/delete'   => ['AdminKatalogController', 'deleteLayanan'],     // -> file controllers/AdminKatalogController.php line 228
    'GET /admin/sparepart'         => ['AdminKatalogController', 'kelolaSparepart'],   // -> file controllers/AdminKatalogController.php line 255
    'POST /admin/sparepart/store'  => ['AdminKatalogController', 'storeSparepart'],    // -> file controllers/AdminKatalogController.php line 276
    'POST /admin/sparepart/update' => ['AdminKatalogController', 'updateSparepart'],   // -> file controllers/AdminKatalogController.php line 305
    'POST /admin/sparepart/delete' => ['AdminKatalogController', 'deleteSparepart'],   // -> file controllers/AdminKatalogController.php line 331
    'POST /admin/sparepart/restock'=> ['AdminKatalogController', 'restockSparepart'],  // -> file controllers/AdminKatalogController.php line 353

    // --- Rute Pembayaran & Laporan View v_ringkasan_pesanan (lihat di file controllers/PembayaranController.php line 38) ---
    'GET /pembayaran/checkout'    => ['PembayaranController', 'checkout'],     // -> file controllers/PembayaranController.php line 67
    'POST /pembayaran/proses'     => ['PembayaranController', 'prosesBayar'],  // -> file controllers/PembayaranController.php line 98
    'GET /pembayaran/invoice'     => ['PembayaranController', 'invoice'],      // -> file controllers/PembayaranController.php line 142
    'GET /admin/laporan'          => ['PembayaranController', 'laporanAdmin'], // -> file controllers/PembayaranController.php line 166
];

// Membentuk kunci pencarian rute dari metode HTTP dan rute bersih (contoh: 'POST /pesanan/store').
$routeKey = $method . ' ' . $route;

// Mengecek apakah kunci rute terdaftar di dalam peta $routes (line 60).
if (array_key_exists($routeKey, $routes)) {
    // Memecah pasangan [NamaController, NamaMethod] dari entri rute yang cocok.
    [$controllerName, $actionName] = $routes[$routeKey];

    // Menyusun path fisik file Controller di folder controllers/ menggunakan ROOT_PATH (file config/app.php line 54).
    $controllerFile = ROOT_PATH . '/controllers/' . $controllerName . '.php';

    // Memastikan file Controller tersedia di disk sebelum dilakukan require_once.
    if (file_exists($controllerFile)) {
        // Memuat kelas induk BaseController terlebih dahulu agar class turunan dapat mewarisinya.
        // (Lihat di file controllers/BaseController.php line 45).
        require_once ROOT_PATH . '/controllers/BaseController.php';
        // Memuat file class Controller tujuan.
        require_once $controllerFile;

        // Menginstansiasi objek Controller tujuan dan menyuntikkan koneksi $pdo (line 37) ke __construct($pdo).
        $controller = new $controllerName($pdo);

        // Mengeksekusi method aksi tujuan di dalam Controller tersebut.
        $controller->$actionName();
    } else {
        // Mengirim kode HTTP 500 Internal Server Error bila file Controller tidak ditemukan.
        http_response_code(500);
        // Menampilkan pesan error diagnostik nama file Controller yang hilang.
        echo "Error 500: File controller <b>{$controllerName}.php</b> tidak ditemukan di folder controllers/.";
    }
} else {
    // Mengirim kode HTTP 404 Not Found bila kombinasi method + URL tidak terdaftar di $routes.
    http_response_code(404);
    // Menampilkan informasi rute mana yang tidak ditemukan.
    echo "Error 404: Halaman atau rute <b>{$routeKey}</b> tidak ditemukan.";
}
