<?php
/**
 * ====================================================================
 *  PembayaranController.php  —  CHECKOUT, BAYAR, INVOICE & LAPORAN
 * ====================================================================
 *  Model yang dipakai : PembayaranModel, PesananModel
 *  Role yang boleh    : pelanggan (checkout, prosesBayar, invoice),
 *                       admin (laporanAdmin)
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PembayaranModel.php';
require_once __DIR__ . '/../models/PesananModel.php';

class PembayaranController extends BaseController
{
    private PembayaranModel $pembayaranModel;
    private PesananModel $pesananModel;

    private array $metodeList = [
        'qris'          => 'QRIS',
        'transfer_bank' => 'Transfer Bank',
        'e_wallet'      => 'E-Wallet',
        'tunai'         => 'Tunai',
    ];

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireLogin();
        $this->pembayaranModel = new PembayaranModel($this->db);
        $this->pesananModel    = new PesananModel($this->db);
    }

    /**
     * checkout(): menampilkan rincian tagihan & formulir metode pembayaran.
     */
    public function checkout(?int $idPesanan = null): void
    {
        $this->requireRole(self::ROLE_PELANGGAN);

        $idPesanan  = $idPesanan ?? $this->queryInt('id');
        $pesanan    = $this->ambilPesananMilikSendiri($idPesanan);
        $pembayaran = $this->pembayaranModel->getByPesanan($idPesanan);

        $sudahLunas = $pembayaran && $pembayaran['status'] === self::BAYAR_LUNAS;
        if ($sudahLunas) {
            $this->redirect('/pembayaran/invoice?id=' . $idPesanan);
        }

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
     * prosesBayar(): memproses pembayaran pesanan menjadi lunas.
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
     * invoice(): menampilkan bukti pembayaran lunas untuk pesanan pelanggan.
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
     * laporanAdmin(): laporan ringkasan pesanan dari view v_ringkasan_pesanan.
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

    private function ambilPesananMilikSendiri(int $idPesanan): array
    {
        $pesanan = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;
        if (!$pesanan || (int) $pesanan['id_pelanggan'] !== (int) $this->currentProfilId()) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pesanan/riwayat');
        }
        return $pesanan;
    }

    private function bisaDibayar(array $pesanan): bool
    {
        if ((int) ($pesanan['jumlah_layanan'] ?? 0) > 0) {
            return $pesanan['status'] === self::STATUS_SELESAI;
        }
        return in_array($pesanan['status'], [self::STATUS_DITERIMA, self::STATUS_SELESAI], true);
    }

    private function validTanggal($nilai): string
    {
        if (!is_string($nilai) || $nilai === '') {
            return '';
        }
        $tgl = DateTime::createFromFormat('Y-m-d', $nilai);
        return ($tgl && $tgl->format('Y-m-d') === $nilai) ? $nilai : '';
    }
}
