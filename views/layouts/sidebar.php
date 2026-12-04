<?php
/**
 * ============================================================================
 * FILE: views/layouts/sidebar.php
 * DESKRIPSI: Menu Navigasi Samping (Sidebar) Dinamis Berdasarkan Role Session.
 * ============================================================================
 * CARA KERJA:
 * Membaca $_SESSION['role'] untuk memilih daftar menu ($sidebarMenus), sekaligus
 * mendeteksi path URL aktif ($currentPath) agar item menu yang sedang dibuka
 * otomatis mendapat kelas .active (pill lembut beraksen Rausch sesuai DESIGN.md).
 *
 * KETERGANTUNGAN:
 * - Di-require di dalam <div class="row"> pada semua halaman terautentikasi.
 * - Menggunakan BASE_URL (config/app.php) dan gaya .app-sidebar/.app-nav-link (public/assets/css/app.css).
 * - Seluruh URL di $sidebarMenus wajib terdaftar di public/index.php.
 * ============================================================================
 */
// Konversi role dari session ke huruf besar agar cocok dengan key $sidebarMenus.
$sidebarRole = strtoupper((string) ($_SESSION['role'] ?? ''));
// Ambil path URL saat ini untuk menandai menu aktif di sidebar.
$currentPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
// Daftar tautan menu [Label, URL] per role pengguna.
$sidebarMenus = [
    // Menu portal Pelanggan (PelangganController & PesananController).
    'PELANGGAN' => [
        ['Ringkasan', BASE_URL . '/pelanggan/dashboard'],
        ['Profil & Motor', BASE_URL . '/pelanggan/profil'],
        ['Buat Pesanan', BASE_URL . '/pesanan/create'],
        ['Riwayat Pesanan', BASE_URL . '/pesanan/riwayat'],
    ],
    // Menu portal Mitra Bengkel (MitraController).
    'MITRA' => [
        ['Ringkasan', BASE_URL . '/mitra/dashboard'],
        ['Pesanan Masuk', BASE_URL . '/mitra/order-masuk'],
    ],
    // Alias key apabila ada sesi lama menggunakan 'MITRA_BENGKEL'.
    'MITRA_BENGKEL' => [
        ['Ringkasan', BASE_URL . '/mitra/dashboard'],
        ['Pesanan Masuk', BASE_URL . '/mitra/order-masuk'],
    ],
    // Menu portal Mekanik (MekanikController).
    'MEKANIK' => [
        ['Ringkasan & Tugas', BASE_URL . '/mekanik/dashboard'],
    ],
    // Menu portal Admin (AdminKatalogController & PembayaranController::laporanAdmin).
    'ADMIN' => [
        ['Ringkasan', BASE_URL . '/admin/dashboard'],
        ['Kelola Mitra', BASE_URL . '/admin/mitra'],
        ['Kelola Layanan', BASE_URL . '/admin/layanan'],
        ['Kelola Sparepart', BASE_URL . '/admin/sparepart'],
        ['Laporan Transaksi', BASE_URL . '/admin/laporan'],
    ],
];
// Ambil daftar menu untuk role aktif; kosong [] jika role tidak ada di peta.
$menusForRole = $sidebarMenus[$sidebarRole] ?? [];
// Peta ikon SVG ringan per label menu agar navigasi tampil rapi tanpa tergantung icon font eksternal.
$menuIcons = [
    'Ringkasan'         => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
    'Ringkasan & Tugas' => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
    'Profil & Motor'    => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    'Buat Pesanan'      => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>',
    'Riwayat Pesanan'   => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    'Pesanan Masuk'     => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>',
    'Kelola Mitra'      => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
    'Kelola Layanan'    => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
    'Kelola Sparepart'  => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>',
    'Laporan Transaksi' => '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
];
$defaultIcon = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/></svg>';
?>
<!-- Panel navigasi samping kiri putih dengan border hairline kanan (di mobile berubah menjadi strip horizontal pill) -->
<aside class="col-md-3 col-lg-2 app-sidebar">
    <div class="app-sidebar-label d-none d-md-block">Menu Navigasi</div>
    <nav aria-label="Navigasi utama">
        <ul class="nav flex-column gap-1">
            <!-- Iterasi setiap pasangan [label, url] dan tandai item yang path-nya cocok sebagai .active -->
            <?php foreach ($menusForRole as [$menuLabel, $menuUrl]): ?>
                <?php
                $menuPath = (string) parse_url($menuUrl, PHP_URL_PATH);
                $isActive = $menuPath !== '' && $currentPath === $menuPath;
                ?>
                <li class="nav-item">
                    <a class="app-nav-link <?= $isActive ? 'active' : '' ?>" href="<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <span class="app-nav-icon" aria-hidden="true"><?= $menuIcons[$menuLabel] ?? $defaultIcon ?></span>
                        <span><?= htmlspecialchars($menuLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
            <!-- Peringatan fallback bila halaman dimuat tanpa session role -->
            <?php if ($sidebarRole === ''): ?>
                <li class="text-muted small px-3">Role session belum tersedia.</li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
