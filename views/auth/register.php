<?php
/**
 * Pendaftaran akun pelanggan atau mekanik.
 * Variabel controller: $old, $mitraList (daftar mitra aktif untuk mekanik).
 */
$pageTitle    = 'Daftar';
$old          = $old ?? [];
$selectedRole = $old['role'] ?? 'pelanggan';
require __DIR__ . '/../layouts/header.php';
?>
<main class="container py-5" style="max-width: 36rem">
    <?php require __DIR__ . '/../layouts/alert.php'; ?>
    <h1 class="h3 mb-4">Buat akun baru</h1>
    <form action="<?= BASE_URL ?>/register" method="POST">
        <div class="mb-3">
            <label class="form-label" for="role">Daftar sebagai</label>
            <select class="form-select" id="role" name="role" required>
                <option value="pelanggan" <?= $selectedRole === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                <option value="mekanik" <?= $selectedRole === 'mekanik' ? 'selected' : '' ?>>Mekanik</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="nama">Nama lengkap</label>
            <input class="form-control" id="nama" name="nama" type="text" autocomplete="name" value="<?= htmlspecialchars((string) ($old['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="no_hp">Nomor HP</label>
            <input class="form-control" id="no_hp" name="no_hp" type="tel" autocomplete="tel" value="<?= htmlspecialchars((string) ($old['no_hp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <fieldset id="pelangganFields" class="mb-3">
            <label class="form-label" for="alamat_utama">Alamat utama</label>
            <textarea class="form-control" id="alamat_utama" name="alamat_utama"><?= htmlspecialchars((string) ($old['alamat_utama'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </fieldset>

        <fieldset id="mekanikFields" class="mb-3">
            <div class="mb-3">
                <label class="form-label" for="id_mitra">Mitra bengkel</label>
                <select class="form-select" id="id_mitra" name="id_mitra">
                    <option value="">-- Pilih bengkel mitra --</option>
                    <?php foreach (($mitraList ?? []) as $mitra): ?>
                        <option value="<?= (int) $mitra['id_mitra'] ?>" <?= (int) ($old['id_mitra'] ?? 0) === (int) $mitra['id_mitra'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $mitra['nama_bengkel'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $mitra['area_cakupan'], ENT_QUOTES, 'UTF-8') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="spesialisasi">Spesialisasi (opsional)</label>
                <input class="form-control" id="spesialisasi" name="spesialisasi" type="text" value="<?= htmlspecialchars((string) ($old['spesialisasi'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </fieldset>

        <div class="mb-3">
            <label class="form-label" for="password">Kata sandi (minimal 8 karakter)</label>
            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="konfirmasi_password">Ulangi kata sandi</label>
            <input class="form-control" id="konfirmasi_password" name="konfirmasi_password" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Daftar</button>
    </form>
    <p class="mt-3">Sudah punya akun? <a href="<?= BASE_URL ?>/login">Masuk</a></p>
</main>
<script>
const roleSelect = document.getElementById('role');
const pelangganFields = document.getElementById('pelangganFields');
const mekanikFields = document.getElementById('mekanikFields');
function toggleRoleFields() {
    const isMekanik = roleSelect.value === 'mekanik';
    pelangganFields.hidden = isMekanik;
    pelangganFields.disabled = isMekanik;
    mekanikFields.hidden = !isMekanik;
    mekanikFields.disabled = !isMekanik;
}
roleSelect.addEventListener('change', toggleRoleFields);
toggleRoleFields();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
