<?php
/**
 * Form login publik.
 * Controller diharapkan menampilkan halaman ini dan membaca POST email/password.
 */
$pageTitle = 'Masuk';
require __DIR__ . '/../layouts/header.php';
?>
<main class="container py-5" style="max-width: 32rem">
    <?php require __DIR__ . '/../layouts/alert.php'; ?>
    <h1 class="h3 mb-4">Masuk ke akun</h1>
    <!-- Mengarah ke rute POST /login pada public/index.php -->
    <form action="<?= BASE_URL ?>/login" method="POST">
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <!-- name=email harus sama dengan key $_POST['email'] di controller. -->
            <input class="form-control" id="email" name="email" type="email" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Kata sandi</label>
            <!-- name=password harus sama dengan key $_POST['password'] di controller. -->
            <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Masuk</button>
    </form>
    <p class="mt-3">Belum punya akun? <a href="<?= BASE_URL ?>/register">Daftar</a></p>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>