<?php
/**
 * Menu samping ditentukan oleh role pada session.
 */
$sidebarRole = strtoupper((string) ($_SESSION['role'] ?? ''));
$sidebarMenus = [
    'PELANGGAN' => [
        ['Ringkasan', BASE_URL . '/pelanggan/dashboard'],
        ['Profil & Motor', BASE_URL . '/pelanggan/profil'],
        ['Buat Pesanan', BASE_URL . '/pesanan/create'],
        ['Riwayat Pesanan', BASE_URL . '/pesanan/riwayat'],
    ],
    'MITRA' => [
        ['Ringkasan', BASE_URL . '/mitra/dashboard'],
        ['Pesanan Masuk', BASE_URL . '/mitra/order-masuk'],
    ],
    'MITRA_BENGKEL' => [
        ['Ringkasan', BASE_URL . '/mitra/dashboard'],
        ['Pesanan Masuk', BASE_URL . '/mitra/order-masuk'],
    ],
    'MEKANIK' => [
        ['Ringkasan & Tugas', BASE_URL . '/mekanik/dashboard'],
    ],
    'ADMIN' => [
        ['Ringkasan', BASE_URL . '/admin/dashboard'],
        ['Kelola Mitra', BASE_URL . '/admin/mitra'],
        ['Kelola Layanan', BASE_URL . '/admin/layanan'],
        ['Kelola Sparepart', BASE_URL . '/admin/sparepart'],
        ['Laporan Transaksi', BASE_URL . '/admin/laporan'],
    ],
];
$menusForRole = $sidebarMenus[$sidebarRole] ?? [];
?>
<aside class="col-md-3 col-lg-2 bg-light min-vh-100 p-3">
    <nav aria-label="Navigasi utama">
        <ul class="nav nav-pills flex-column gap-1">
            <?php foreach ($menusForRole as [$menuLabel, $menuUrl]): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($menuLabel, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <?php if ($sidebarRole === ''): ?>
                <li class="text-muted small">Role session belum tersedia.</li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
