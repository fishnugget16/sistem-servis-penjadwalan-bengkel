<?php
/**
 * ====================================================================
 *  MitraController.php  —  DASHBOARD, ORDER MASUK & PENUGASAN MEKANIK
 * ====================================================================
 *  Model yang dipakai : PesananModel, MitraMekanikModel
 *  Role yang boleh    : mitra
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';

class MitraController extends BaseController
{
    private PesananModel $pesananModel;
    private MitraMekanikModel $mitraMekanikModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_MITRA);
        $this->pesananModel      = new PesananModel($this->db);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
    }

    /**
     * dashboard(): ringkasan operasional bengkel mitra.
     */
    public function dashboard(): void
    {
        $idMitra         = (int) $this->currentProfilId();
        $pesananMenunggu = $this->pesananModel->getPesananMenunggu();
        $pesananMitra    = $this->pesananModel->getByMitra($idMitra);

        $berjalan = 0;
        $selesai  = 0;
        foreach ($pesananMitra as $p) {
            if ($p['status'] === self::STATUS_SELESAI) {
                $selesai++;
            } elseif ($p['status'] !== 'dibatalkan') {
                $berjalan++;
            }
        }

        $this->renderView('mitra/dashboard', [
            'mitra'       => $this->mitraMekanikModel->getMitraById($idMitra),
            'mekanikList' => $this->mitraMekanikModel->getMekanikByMitra($idMitra),
            'statistik'   => [
                'order_masuk' => count($pesananMenunggu),
                'berjalan'    => $berjalan,
                'selesai'     => $selesai,
            ],
        ]);
    }

    /**
     * orderMasuk(): daftar order menunggu + order yang sudah diterima mitra ini.
     */
    public function orderMasuk(): void
    {
        $idMitra = (int) $this->currentProfilId();

        $this->renderView('mitra/order_masuk', [
            'pesananList'     => $this->pesananModel->getPesananMenunggu(),
            'pesananDiterima' => $this->pesananModel->getByMitra($idMitra),
            'mitra'           => $this->mitraMekanikModel->getMitraById($idMitra),
        ]);
    }

    /**
     * terimaOrder(): mitra mengambil order berstatus 'menunggu'.
     */
    public function terimaOrder(?int $idPesanan = null): void
    {
        $this->requirePost('/mitra/order-masuk');

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $idMitra   = (int) $this->currentProfilId();

        $mitra = $this->mitraMekanikModel->getMitraById($idMitra);
        if (!$mitra || $mitra['status_aktif'] !== self::MITRA_AKTIF) {
            $this->setFlash('error', 'Akun mitra Anda belum aktif atau sedang disuspend.');
            $this->redirect('/mitra/order-masuk');
        }

        try {
            $berhasil = $this->pesananModel->assignMitra($idPesanan, $idMitra);
            if ($berhasil) {
                $this->setFlash('success', 'Order #' . $idPesanan . ' berhasil diterima.');
            } else {
                $this->setFlash('error', 'Order sudah diambil mitra lain atau tidak tersedia.');
            }
        } catch (RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menerima order.'));
        }

        $this->redirect('/mitra/order-masuk');
    }

    /**
     * formAssign(): menampilkan pilihan mekanik 'tersedia' untuk sebuah order.
     */
    public function formAssign(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        $idMitra   = (int) $this->currentProfilId();

        $pesanan = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;
        $error   = $this->validasiOrderUntukAssign($pesanan, $idMitra);
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/mitra/order-masuk');
        }

        $this->renderView('mitra/assign_mekanik', [
            'pesanan'     => $pesanan,
            'mekanikList' => $this->mitraMekanikModel->getMekanikByMitra($idMitra, self::MEKANIK_TERSEDIA),
        ]);
    }

    /**
     * assignMekanik(): menugaskan mekanik untuk order jasa/jasa+sparepart.
     */
    public function assignMekanik(?int $idPesanan = null): void
    {
        $this->requirePost('/mitra/order-masuk');

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $idMekanik = (int) $this->input('id_mekanik');

        if ($idPesanan <= 0 || $idMekanik <= 0) {
            $this->setFlash('error', 'Pesanan dan mekanik wajib dipilih.');
            $this->redirect('/mitra/order-masuk');
        }

        $pesanan = $this->pesananModel->getById($idPesanan);
        $error   = $this->validasiOrderUntukAssign($pesanan, (int) $this->currentProfilId());
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/mitra/order-masuk');
        }

        try {
            $this->pesananModel->assignMekanik($idPesanan, $idMekanik);
            $mekanik = $this->mitraMekanikModel->getMekanikById($idMekanik);
            $this->setFlash('success', 'Mekanik ' . ($mekanik['nama'] ?? '') . ' berhasil ditugaskan.');
        } catch (RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/mitra/assign-mekanik?id=' . $idPesanan);
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menugaskan mekanik.'));
        }

        $this->redirect('/mitra/order-masuk');
    }

    /**
     * selesaikanOrder(): menyelesaikan order khusus sparepart (tanpa layanan jasa).
     */
    public function selesaikanOrder(?int $idPesanan = null): void
    {
        $this->requirePost('/mitra/order-masuk');

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $idMitra   = (int) $this->currentProfilId();
        $pesanan   = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;

        if (!$pesanan || (int) $pesanan['id_mitra'] !== $idMitra) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/mitra/order-masuk');
        }

        try {
            $this->pesananModel->updateStatus($idPesanan, self::STATUS_SELESAI);
            $this->setFlash('success', 'Pesanan sparepart #' . $idPesanan . ' telah ditandai selesai.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menyelesaikan pesanan.'));
        }

        $this->redirect('/mitra/order-masuk');
    }

    private function validasiOrderUntukAssign(?array $pesanan, int $idMitra): ?string
    {
        if (!$pesanan) {
            return 'Pesanan tidak ditemukan.';
        }
        if ((int) $pesanan['id_mitra'] !== $idMitra) {
            return 'Pesanan ini bukan milik bengkel Anda.';
        }
        if (!in_array($pesanan['status'], [self::STATUS_DITERIMA, self::STATUS_MENUJU], true)) {
            return 'Pesanan tidak berada pada status yang bisa ditugaskan.';
        }
        if ((int) ($pesanan['jumlah_layanan'] ?? 0) === 0) {
            return 'Pesanan hanya sparepart tidak memerlukan mekanik.';
        }
        if ($pesanan['id_mekanik'] !== null) {
            return 'Pesanan ini sudah memiliki mekanik.';
        }
        return null;
    }
}
