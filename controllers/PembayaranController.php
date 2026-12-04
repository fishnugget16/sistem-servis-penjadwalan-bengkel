<?php
/**
 * ============================================================================
 * FILE: controllers/PembayaranController.php
 * DESKRIPSI: Controller Pembayaran (Checkout, Proses Bayar, Invoice) & Laporan Admin.
 * ============================================================================
 * CARA KERJA:
 * Constructor hanya memanggil requireLogin(), lalu masing-masing method mengunci role spesifik:
 * - Pelanggan (checkout, prosesBayar, invoice):
 *   Membayar pesanan yang sudah siap dibayar (bisaDibayar) via PembayaranModel::prosesPelunasan()
 *   dan melihat bukti pembayaran lunas (invoice).
 * - Admin (laporanAdmin):
 *   Membaca laporan terpadu dari SQL View v_ringkasan_pesanan lewat PembayaranModel::getLaporanRingkasan()
 *   dengan filter tanggal, status, dan kategori transaksi.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/PembayaranModel.php line 37 dan file models/PesananModel.php line 46
 * - Merender View:
 *   - file views/pembayaran/checkout.php line 4
 *   - file views/pembayaran/invoice.php line 4
 *   - file views/admin/laporan_transaksi.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Logika kelayakan bayar di bisaDibayar() (line 213) wajib selalu sinkron dengan
 *   logika $bisaBayar di file views/pelanggan/detail_pesanan.php line 4!
 * ============================================================================
 */

// Memuat BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat PembayaranModel untuk checkout/pelunasan/invoice dan query laporan View v_ringkasan_pesanan.
require_once __DIR__ . '/../models/PembayaranModel.php';
// Memuat PesananModel untuk membaca detail dan kepemilikan pesanan.
require_once __DIR__ . '/../models/PesananModel.php';

/**
 * Kelas PembayaranController
 * Mengelola checkout, pelunasan, invoice pelanggan, dan laporan transaksi admin.
 */
class PembayaranController extends BaseController
{
    private PembayaranModel $pembayaranModel;
    private PesananModel $pesananModel;

    /** Daftar pilihan metode pembayaran (key cocok dengan ENUM PEMBAYARAN.metode). */
    private array $metodeList = [
        'qris'          => 'QRIS',
        'transfer_bank' => 'Transfer Bank',
        'e_wallet'      => 'E-Wallet',
        'tunai'         => 'Tunai',
    ];

    /**
     * __construct()
     * Memaksa login lebih dulu; pembatasan role ('pelanggan' vs 'admin') diterapkan per method.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireLogin();
        $this->pembayaranModel = new PembayaranModel($this->db);
        $this->pesananModel    = new PesananModel($this->db);
    }

    /**
     * checkout()
     * Menampilkan halaman checkout tagihan (GET /pembayaran/checkout di file public/index.php line 119).
     * Jika tagihan sudah 'lunas', langsung arahkan ke halaman invoice.
     */
    public function checkout(?int $idPesanan = null): void
    {
        $this->requireRole(self::ROLE_PELANGGAN);

        $idPesanan  = $idPesanan ?? $this->queryInt('id');
        $pesanan    = $this->ambilPesananMilikSendiri($idPesanan);
        $pembayaran = $this->pembayaranModel->getByPesanan($idPesanan);

        // Jika sudah lunas, tidak boleh checkout ulang -> alihkan ke invoice.
        $sudahLunas = $pembayaran && $pembayaran['status'] === self::BAYAR_LUNAS;
        if ($sudahLunas) {
            $this->redirect('/pembayaran/invoice?id=' . $idPesanan);
        }

        // Cek apakah status pesanan sudah memenuhi syarat untuk dibayar.
        $bisaBayar = $this->bisaDibayar($pesanan);

        $this->renderView('pembayaran/checkout', [
            'pesanan'              => $pesanan,
            'pembayaran'           => $pembayaran,
            'metodeList'           => $this->metodeList,
            'metodePembayaranList' => $this->metodeList,
            'bisaBayar'            => $bisaBayar,
        ]);
    }

    /**
     * prosesBayar()
     * Memproses pelunasan pembayaran pelanggan (POST /pembayaran/proses di file public/index.php line 120).
     *
     * CARA KERJA:
     * 1. Cek kepemilikan pesanan dan kelayakan bayar via bisaDibayar().
     * 2. Membaca metode_bayar (atau alias metode_pembayaran).
     * 3. Memanggil PembayaranModel::prosesPelunasan() (file models/PembayaranModel.php line 175)
     *    yang mengambil nominal tagihan langsung dari PESANAN.estimasi_biaya di server.
     * 4. Jika berhasil, redirect ke /pembayaran/invoice?id=$idPesanan.
     */
    public function prosesBayar(?int $idPesanan = null): void
    {
        $this->requireRole(self::ROLE_PELANGGAN);

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $this->requirePost('/pembayaran/checkout?id=' . $idPesanan);

        $pesanan = $this->ambilPesananMilikSendiri($idPesanan);

        if (!$this->bisaDibayar($pesanan)) {
            $this->setFlash('error', 'Pesanan ini belum selesai diproses sehingga belum bisa dibayar.');
            $this->redirect('/pembayaran/checkout?id=' . $idPesanan);
        }

        $metode = $this->input('metode_bayar');
        if ($metode === '') {
            $metode = $this->input('metode_pembayaran');
        }

        try {
            $this->pembayaranModel->prosesPelunasan($idPesanan, $metode);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/pembayaran/checkout?id=' . $idPesanan);
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Pembayaran gagal diproses. Silakan coba lagi.'));
            $this->redirect('/pembayaran/checkout?id=' . $idPesanan);
        }

        $this->setFlash('success', 'Pembayaran berhasil. Terima kasih!');
        $this->redirect('/pembayaran/invoice?id=' . $idPesanan);
    }

    /**
     * invoice()
     * Menampilkan bukti pembayaran lunas (GET /pembayaran/invoice di file public/index.php line 121).
     * Menolak akses jika pesanan belum memiliki catatan PEMBAYARAN berstatus 'lunas'.
     */
    public function invoice(?int $idPesanan = null): void
    {
        $this->requireRole(self::ROLE_PELANGGAN);

        $idPesanan  = $idPesanan ?? $this->queryInt('id');
        $pesanan    = $this->ambilPesananMilikSendiri($idPesanan);
        $pembayaran = $this->pembayaranModel->getByPesanan($idPesanan);

        if (!$pembayaran || $pembayaran['status'] !== self::BAYAR_LUNAS) {
            $this->setFlash('error', 'Invoice hanya tersedia untuk pesanan yang sudah lunas.');
            $this->redirect('/pembayaran/checkout?id=' . $idPesanan);
        }

        $this->renderView('pembayaran/invoice', [
            'pesanan' => $pesanan,
            'invoice' => $pembayaran,
        ]);
    }

    /**
     * laporanAdmin()
     * Menampilkan laporan ringkasan transaksi dari SQL View v_ringkasan_pesanan untuk Admin
     * (GET /admin/laporan di file public/index.php line 122).
     * Meneruskan filter tanggal_dari, tanggal_sampai, status, dan kategori_transaksi ke
     * PembayaranModel::getLaporanRingkasan() (file models/PembayaranModel.php line 303).
     */
    public function laporanAdmin(): void
    {
        $this->requireRole(self::ROLE_ADMIN);

        $filter = [
            'tanggal_dari'       => $this->validTanggal($_GET['tanggal_dari'] ?? ''),
            'tanggal_sampai'     => $this->validTanggal($_GET['tanggal_sampai'] ?? ''),
            'status'             => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
            'kategori_transaksi' => isset($_GET['kategori_transaksi']) && is_string($_GET['kategori_transaksi']) ? trim($_GET['kategori_transaksi']) : '',
        ];

        $laporanList = [];
        try {
            $laporanList = $this->pembayaranModel->getLaporanRingkasan($filter);
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        }

        $this->renderView('admin/laporan_transaksi', [
            'laporanList'      => $laporanList,
            'transaksiList'    => $laporanList,
            'filter'           => $filter,
            'kategoriTerpilih' => $filter['kategori_transaksi'],
        ]);
    }

    /**
     * ambilPesananMilikSendiri()
     * Mengambil pesanan dan memastikan PESANAN.id_pelanggan sama dengan $_SESSION['profil_id'] (anti-IDOR).
     */
    private function ambilPesananMilikSendiri(int $idPesanan): array
    {
        $pesanan = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;
        if (!$pesanan || (int) $pesanan['id_pelanggan'] !== (int) $this->currentProfilId()) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pesanan/riwayat');
        }
        return $pesanan;
    }

    /**
     * bisaDibayar()
     * Menentukan apakah pesanan sudah siap dibayar:
     * - Pesanan jasa / jasa+sparepart (jumlah_layanan > 0): harus sudah berstatus 'selesai'.
     * - Pesanan Hanya Sparepart (jumlah_layanan === 0): boleh dibayar sejak 'diterima_mitra' atau 'selesai'.
     *
     * DAMPAK BILA DIEDIT: Wajib samakan dengan ekspresi $bisaBayar di file views/pelanggan/detail_pesanan.php line 4.
     */
    private function bisaDibayar(array $pesanan): bool
    {
        if ((int) ($pesanan['jumlah_layanan'] ?? 0) > 0) {
            return $pesanan['status'] === self::STATUS_SELESAI;
        }
        return in_array($pesanan['status'], [self::STATUS_DITERIMA, self::STATUS_SELESAI], true);
    }

    /**
     * validTanggal()
     * Memvalidasi parameter query tanggal GET berformat 'Y-m-d'; kembalikan '' jika tidak valid.
     */
    private function validTanggal($nilai): string
    {
        if (!is_string($nilai) || $nilai === '') {
            return '';
        }
        $tgl = DateTime::createFromFormat('Y-m-d', $nilai);
        return ($tgl && $tgl->format('Y-m-d') === $nilai) ? $nilai : '';
    }
}
