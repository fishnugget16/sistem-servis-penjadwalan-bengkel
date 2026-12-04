<?php
/**
 * ============================================================================
 * FILE: controllers/MitraController.php
 * DESKRIPSI: Controller Portal Mitra Bengkel (Dashboard, Terima Order, Assign Mekanik).
 * ============================================================================
 * CARA KERJA:
 * Seluruh aksi dikunci untuk role 'mitra' pada __construct().
 * Menangani 6 rute di file public/index.php line 91 s/d file public/index.php line 96:
 * - dashboard()       : ringkasan jumlah order masuk/berjalan/selesai serta status ketersediaan mekanik.
 * - orderMasuk()      : daftar pesanan berstatus 'menunggu' (global) + pesanan yang sudah diterima mitra ini.
 * - terimaOrder()     : mengklaim pesanan 'menunggu' menjadi milik mitra ini ('diterima_mitra').
 * - formAssign()      : menampilkan pilihan mekanik 'tersedia' milik mitra untuk pesanan jasa.
 * - assignMekanik()   : menugaskan mekanik ke pesanan (status mekanik otomatis jadi 'bertugas').
 * - selesaikanOrder() : menyelesaikan langsung pesanan Hanya Sparepart (tanpa layanan jasa/mekanik).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/PesananModel.php line 46 dan file models/MitraMekanikModel.php line 32
 * - Merender View:
 *   - file views/mitra/dashboard.php line 4
 *   - file views/mitra/order_masuk.php line 4
 *   - file views/mitra/assign_mekanik.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Bila kondisi validasi di validasiOrderUntukAssign() diubah, periksa juga aturan serupa di
 *   file models/PesananModel.php line 292 dan tampilan tombol di file views/mitra/order_masuk.php line 4.
 * ============================================================================
 */

// Memuat BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat PesananModel untuk daftar order menunggu/mitra, assignMitra, assignMekanik, dan updateStatus.
require_once __DIR__ . '/../models/PesananModel.php';
// Memuat MitraMekanikModel untuk detail bengkel mitra dan daftar mekaniknya.
require_once __DIR__ . '/../models/MitraMekanikModel.php';

/**
 * Kelas MitraController
 * Mengelola operasional order masuk dan penugasan mekanik oleh pengelola bengkel mitra.
 */
class MitraController extends BaseController
{
    private PesananModel $pesananModel;
    private MitraMekanikModel $mitraMekanikModel;

    /**
     * __construct()
     * Memastikan hanya akun ber-role 'mitra' yang dapat mengakses portal bengkel mitra.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_MITRA);
        $this->pesananModel      = new PesananModel($this->db);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
    }

    /**
     * dashboard()
     * Menampilkan statistik order dan status seluruh mekanik di bengkel mitra ini
     * (GET /mitra/dashboard di file public/index.php line 91).
     */
    public function dashboard(): void
    {
        $idMitra         = (int) $this->currentProfilId();
        $pesananMenunggu = $this->pesananModel->getPesananMenunggu();
        $pesananMitra    = $this->pesananModel->getByMitra($idMitra);

        // Hitung jumlah order selesai dan yang sedang berjalan (selain selesai/dibatalkan).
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
     * orderMasuk()
     * Menampilkan dua daftar: order baru berstatus 'menunggu' dan order yang sudah diterima mitra ini
     * (GET /mitra/order-masuk di file public/index.php line 92).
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
     * terimaOrder()
     * Mengklaim pesanan berstatus 'menunggu' menjadi milik bengkel mitra ini
     * (POST /mitra/terima-order di file public/index.php line 93).
     *
     * CARA KERJA:
     * Memastikan status_aktif bengkel mitra adalah 'aktif', lalu memanggil PesananModel::assignMitra()
     * (file models/PesananModel.php line 254) yang melakukan UPDATE atomik WHERE status = 'menunggu'.
     */
    public function terimaOrder(?int $idPesanan = null): void
    {
        $this->requirePost('/mitra/order-masuk');

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $idMitra   = (int) $this->currentProfilId();

        // Tolak jika akun mitra berstatus 'nonaktif' atau 'suspended'.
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
     * formAssign()
     * Menampilkan halaman pemilihan mekanik yang sedang 'tersedia' untuk ditugaskan ke sebuah pesanan
     * (GET /mitra/assign-mekanik di file public/index.php line 94).
     */
    public function formAssign(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        $idMitra   = (int) $this->currentProfilId();

        $pesanan = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;
        // Validasi kepemilikan, status, keberadaan item jasa, dan belum punya mekanik.
        $error   = $this->validasiOrderUntukAssign($pesanan, $idMitra);
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/mitra/order-masuk');
        }

        $this->renderView('mitra/assign_mekanik', [
            'pesanan'     => $pesanan,
            // Hanya mekanik milik bengkel ini yang statusnya 'tersedia' yang ditampilkan di dropdown.
            'mekanikList' => $this->mitraMekanikModel->getMekanikByMitra($idMitra, self::MEKANIK_TERSEDIA),
        ]);
    }

    /**
     * assignMekanik()
     * Memproses penugasan mekanik ke pesanan (POST /mitra/assign-mekanik di file public/index.php line 95).
     * Memanggil PesananModel::assignMekanik() (file models/PesananModel.php line 292)
     * yang mengubah status mekanik menjadi 'bertugas'.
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
     * selesaikanOrder()
     * Menyelesaikan order khusus Skenario 3 (Hanya Sparepart, tanpa layanan jasa/mekanik)
     * (POST /mitra/selesaikan-order di file public/index.php line 96).
     * PesananModel::updateStatus() menolak transisi ini jika pesanan ternyata memiliki item layanan.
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

    /**
     * validasiOrderUntukAssign()
     * Memeriksa 5 syarat kelayakan sebelum pesanan dapat ditugaskan ke seorang mekanik:
     * ada, milik mitra ini, status diterima_mitra/mekanik_menuju, memiliki layanan jasa, dan belum ber-mekanik.
     */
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
