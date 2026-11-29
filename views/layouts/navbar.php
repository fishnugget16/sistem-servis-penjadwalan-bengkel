<?php
/**
 * Navigasi atas untuk halaman yang sudah masuk.
 * Kontrak session sementara: $_SESSION['user'] berisi nama/email dan
 * $_SESSION['role'] berisi role; controller/auth harus menyepakatinya.
 */
$currentUser = $_SESSION['user'] ?? [];
$currentRole = $_SESSION['role'] ?? '';
?>
<!-- Navbar menampilkan identitas akun aktif tanpa mengakses model. -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="?page=dashboard">Servis Bengkel</a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span>
                <?= htmlspecialchars((string) ($currentUser['nama'] ?? $currentUser['name'] ?? 'Pengguna'), ENT_QUOTES, 'UTF-8') ?>
                (<?= htmlspecialchars((string) $currentRole, ENT_QUOTES, 'UTF-8') ?>)
            </span>
            <!-- Endpoint logout sementara, sesuaikan dengan route controller. -->
            <a class="btn btn-outline-light btn-sm" href="?page=logout">Keluar</a>
        </div>
    </div>
</nav>
