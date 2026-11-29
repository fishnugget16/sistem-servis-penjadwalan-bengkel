<?php
/**
 * Menu samping ditentukan oleh role pada session, bukan query atau model.
 * Controller perlu mengisi $_SESSION['role'] dengan ADMIN, MITRA_BENGKEL,
 * MEKANIK, atau PELANGGAN sesuai role akun.
 */
$sidebarRole = strtoupper((string) ($_SESSION['role'] ?? ''));
$sidebarMenus = [
    'PELANGGAN' => [
        ['Ringkasan', '?page=pelanggan.dashboard'],
        ['Profil & Motor', '?page=pelanggan.profil_motor'],
        ['Buat Pesanan', '?page=pelanggan.order_form'],
        ['Riwayat Pesanan', '?page=pelanggan.riwayat_pesanan'],
    ],
    'MITRA_BENGKEL' => [
        ['Ringkasan', '?page=mitra.dashboard'],
        ['Pesanan Masuk', '?page=mitra.order_masuk'],
        ['Tugaskan Mekanik', '?page=mitra.assign_mekanik'],
    ],
    'MEKANIK' => [
        ['Ringkasan', '?page=mekanik.dashboard'],
    ],
    'ADMIN' => [
        ['Ringkasan', '?page=admin.dashboard'],
        ['Kelola Mitra', '?page=admin.kelola_mitra'],
        ['Kelola Layanan', '?page=admin.kelola_layanan'],
        ['Kelola Sparepart', '?page=admin.kelola_sparepart'],
        ['Laporan Transaksi', '?page=admin.laporan_transaksi'],
    ],
];
$menusForRole = $sidebarMenus[$sidebarRole] ?? [];
?>
<!-- Tautan menu merupakan kontrak route sementara untuk koordinasi controller. -->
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
