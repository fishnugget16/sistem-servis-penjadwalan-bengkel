<?php
/**
 * ============================================================================
 * FILE: views/layouts/footer.php
 * DESKRIPSI: Penutup Dokumen HTML, Footer Ringan (legal-band DESIGN.md), & Bootstrap JS.
 * ============================================================================
 * CARA KERJA:
 * Menampilkan strip footer putih tipis berborder hairline (#ebebeb) sesuai konsep
 * footer-light / legal-band pada views/Styles/css/DESIGN.md, memuat Bootstrap 5.3.3
 * JS Bundle, lalu menutup tag </body> dan </html> yang dibuka oleh views/layouts/header.php.
 *
 * KETERGANTUNGAN:
 * - Di-require pada baris terakhir seluruh 19 halaman view di folder views/.
 * ============================================================================
 */
?>
<!-- Strip footer ringan sesuai token legal-band pada DESIGN.md (disembunyikan saat cetak) -->
<footer class="app-footer no-print">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2 px-0">
        <span>&copy; <?= date('Y') ?> <strong>Servisku</strong> &middot; Layanan Servis &amp; Penjadwalan Bengkel Motor</span>
        <span>Terhubung dengan mitra bengkel &amp; mekanik terverifikasi</span>
    </div>
</footer>
<!-- Memuat Bootstrap 5.3.3 JS Bundle (termasuk Popper) dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Menutup tag body dan html yang dibuka oleh views/layouts/header.php -->
</body>
</html>
