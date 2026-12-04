<?php
/**
 * Navigasi atas untuk halaman yang sudah masuk.
 */
$currentUser = $_SESSION['user'] ?? [];
$currentNama = $_SESSION['nama'] ?? $currentUser['nama'] ?? $currentUser['name'] ?? 'Pengguna';
$currentRole = $_SESSION['role'] ?? '';
$homePaths   = [
    'pelanggan' => '/pelanggan/dashboard',
    'mitra'     => '/mitra/dashboard',
    'mekanik'   => '/mekanik/dashboard',
    'admin'     => '/admin/dashboard',
];
$brandPath = $homePaths[strtolower((string) $currentRole)] ?? '/login';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= BASE_URL . $brandPath ?>">Servis Bengkel</a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span>
                <?= htmlspecialchars((string) $currentNama, ENT_QUOTES, 'UTF-8') ?>
                (<?= htmlspecialchars((string) $currentRole, ENT_QUOTES, 'UTF-8') ?>)
            </span>
            <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/logout">Keluar</a>
        </div>
    </div>
</nav>
