<?php
/**
 * Pembuka dokumen HTML bersama.
 * Kontrak controller: boleh mengirim $pageTitle; bila tidak, judul umum digunakan.
 * Include ini membuka <html>, <head>, dan <body>; tutupannya ada di footer.php.
 */
$pageTitle = $pageTitle ?? 'Sistem Servis Bengkel';
?>
<!doctype html>
<html lang="id">
<head>
    <!-- Charset dan viewport menjaga teks Indonesia serta tampilan responsif. -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Judul diambil dari controller dan di-escape agar aman untuk HTML. -->
    <title><?= htmlspecialchars((string) $pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Bootstrap menjadi kerangka gaya yang dipakai oleh semua template. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
