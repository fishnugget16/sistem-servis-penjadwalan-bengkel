<?php
/**
 * Pendaftaran akun pelanggan.
 * Controller membaca nama, email, no_hp, password, dan password_confirmation.
 */
$pageTitle = 'Daftar';
require __DIR__ . '/../layouts/header.php';
?>
<main class="container py-5" style="max-width: 36rem">
    <?php require __DIR__ . '/../layouts/alert.php'; ?>
    <h1 class="h3 mb-4">Buat akun pelanggan</h1>
    <form action="?page=register" method="POST">
        <div class="mb-3">
            <label class="form-label" for="nama">Nama lengkap</label>
            <!-- name=nama menjadi key $_POST['nama']. -->
            <input class="form-control" id="nama" name="nama" type="text" autocomplete="name" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <!-- name=email menjadi key $_POST['email']. -->
            <input class="form-control" id="email" name="email" type="email" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="no_hp">Nomor HP</label>
            <!-- name=no_hp menjadi key $_POST['no_hp']. -->
            <input class="form-control" id="no_hp" name="no_hp" type="tel" autocomplete="tel" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Kata sandi</label>
            <!-- name=password menjadi key $_POST['password']. -->
            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
            <!-- name=password_confirmation menjadi key $_POST['password_confirmation']. -->
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary" type="submit">Daftar</button>
    </form>
    <p class="mt-3">Sudah punya akun? <a href="?page=login">Masuk</a></p>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
