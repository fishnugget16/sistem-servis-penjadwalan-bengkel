<?php
/**
 * Notifikasi satu kali/flash yang disiapkan controller.
 * Kontrak sementara: $success dan $error berupa string atau kosong.
 * View hanya menampilkan data; penghapusan flash session dilakukan controller.
 */
?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success" role="status">
        <?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
