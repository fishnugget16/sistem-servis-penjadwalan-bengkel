<?php
/**
 * ====================================================================
 *  PesananController.php  —  TRANSAKSI 3 SKENARIO, RIWAYAT & DETAIL
 * ====================================================================
 *  Model yang dipakai : PesananModel, KatalogModel, PelangganModel
 *  Role yang boleh    : pelanggan
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/KatalogModel.php';
require_once __DIR__ . '/../models/PelangganModel.php';

class PesananController extends BaseController
{
    private PesananModel $pesananModel;
    private KatalogModel $katalogModel;
    private PelangganModel $pelangganModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_PELANGGAN);
        $this->pesananModel   = new PesananModel($this->db);
        $this->katalogModel   = new KatalogModel($this->db);
        $this->pelangganModel = new PelangganModel($this->db);
    }

    /**
     * create(): menampilkan form pesanan 3 skenario.
     */
    public function create(): void
    {
        $this->renderForm();
    }

    /**
     * store(): memproses form pesanan 3 skenario (jasa, jasa_sparepart, sparepart).
     */
    public function store(): void
    {
        $this->requirePost('/pesanan/create');

        $idPelanggan = (int) $this->currentProfilId();
        $jenisOrder  = $this->input('jenis_order');
        if ($jenisOrder === '') {
            $jenisOrder = $this->input('kategori_transaksi');
        }

        if (!in_array($jenisOrder, ['jasa', 'jasa_sparepart', 'sparepart'], true)) {
            $this->renderForm('Jenis transaksi tidak valid.', $_POST);
            return;
        }

        $butuhJasa      = in_array($jenisOrder, ['jasa', 'jasa_sparepart'], true);
        $butuhSparepart = in_array($jenisOrder, ['jasa_sparepart', 'sparepart'], true);

        $alamat = $this->input('alamat');
        if ($alamat === '') {
            $profil = $this->pelangganModel->findById($idPelanggan);
            $alamat = trim((string) ($profil['alamat_utama'] ?? ''));
        }
        if ($alamat === '') {
            $this->renderForm('Alamat layanan/pengiriman wajib diisi.', $_POST);
            return;
        }

        $idMotor       = null;
        $jadwal        = null;
        $keluhan       = null;
        $layananIds    = [];
        $sparepartList = [];

        if ($butuhJasa) {
            $idMotor = (int) $this->input('id_motor');
            if ($idMotor <= 0 || !$this->pelangganModel->getMotorById($idMotor, $idPelanggan)) {
                $this->renderForm('Motor wajib dipilih dan harus milik Anda.', $_POST);
                return;
            }

            $jadwalInput = $this->input('jadwal');
            $jadwalObj   = DateTime::createFromFormat('Y-m-d\TH:i', $jadwalInput);
            if (!$jadwalObj || $jadwalObj < new DateTime()) {
                $this->renderForm('Jadwal servis wajib diisi dan harus di masa depan.', $_POST);
                return;
            }
            $jadwal = $jadwalObj->format('Y-m-d H:i:s');

            $keluhanInput = $this->input('keluhan');
            $keluhan      = $keluhanInput === '' ? null : $keluhanInput;

            $layananIds = $this->bacaLayananInput();
            if (empty($layananIds)) {
                $this->renderForm('Pilih minimal 1 layanan jasa.', $_POST);
                return;
            }
            foreach ($layananIds as $idLayanan) {
                if (!$this->katalogModel->getLayananById($idLayanan)) {
                    $this->renderForm('Ada layanan yang tidak tersedia.', $_POST);
                    return;
                }
            }
        }

        if ($butuhSparepart) {
            $sparepartInput = $this->bacaSparepartInput();
            if (empty($sparepartInput)) {
                $this->renderForm('Pilih minimal 1 sparepart dengan jumlah minimal 1.', $_POST);
                return;
            }
            foreach ($sparepartInput as $idSparepart => $jumlah) {
                $sp = $this->katalogModel->getSparepartById($idSparepart);
                if (!$sp) {
                    $this->renderForm('Ada sparepart yang tidak ditemukan.', $_POST);
                    return;
                }
                $sparepartList[] = [
                    'id_sparepart' => $idSparepart,
                    'jumlah'       => $jumlah,
                ];
            }
        }

        $dataPesanan = [
            'id_pelanggan' => $idPelanggan,
            'id_motor'     => $idMotor,
            'keluhan'      => $keluhan,
            'alamat'       => $alamat,
            'jadwal'       => $jadwal,
        ];

        try {
            $idPesanan = $this->pesananModel->createPesanan($dataPesanan, $layananIds, $sparepartList);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->renderForm($e->getMessage(), $_POST);
            return;
        } catch (PDOException $e) {
            $this->renderForm($this->dbErrorMessage($e, 'Pesanan gagal disimpan. Silakan coba lagi.'), $_POST);
            return;
        }

        $this->setFlash('success', 'Pesanan #' . $idPesanan . ' berhasil dibuat dan menunggu konfirmasi mitra.');
        $this->redirect('/pesanan/detail?id=' . $idPesanan);
    }

    /**
     * riwayat(): daftar seluruh pesanan milik pelanggan yang login.
     */
    public function riwayat(): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $pesananList = $this->pesananModel->getRiwayatByPelanggan($idPelanggan);

        $this->renderView('pelanggan/riwayat_pesanan', [
            'pesananList' => $pesananList,
        ]);
    }

    /**
     * detail(): menampilkan rincian satu pesanan milik pelanggan.
     */
    public function detail(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        $pesanan   = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;

        if (!$pesanan || (int) $pesanan['id_pelanggan'] !== (int) $this->currentProfilId()) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pesanan/riwayat');
        }

        $this->renderView('pelanggan/detail_pesanan', [
            'pesanan'        => $pesanan,
            'jasaItems'      => $pesanan['layanan'] ?? [],
            'sparepartItems' => $pesanan['sparepart'] ?? [],
            'catatanMekanik' => $pesanan['catatan_mekanik'] ?? '',
        ]);
    }

    private function renderForm(string $error = '', array $old = []): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $profil      = $this->pelangganModel->findById($idPelanggan) ?? [];

        $data = [
            'motorList'     => $this->pelangganModel->getMotorByPelanggan($idPelanggan),
            'layananList'   => $this->katalogModel->getAllLayanan(),
            'sparepartList' => $this->katalogModel->getAllSparepart(),
            'profil'        => $profil,
            'old'           => $old,
            'oldInput'      => $old,
        ];

        if ($error !== '') {
            $data['error'] = $error;
        }

        $this->renderView('pelanggan/order_form', $data);
    }

    /** @return int[] */
    private function bacaLayananInput(): array
    {
        if (isset($_POST['layanan']) && is_array($_POST['layanan'])) {
            $ids = array_map('intval', $_POST['layanan']);
            $ids = array_filter($ids, static fn(int $id): bool => $id > 0);
            return array_values(array_unique($ids));
        }

        $single = (int) $this->input('id_layanan');
        return $single > 0 ? [$single] : [];
    }

    /** @return array<int, int> [id_sparepart => jumlah] */
    private function bacaSparepartInput(): array
    {
        $hasil = [];
        if (isset($_POST['sparepart']) && is_array($_POST['sparepart'])) {
            foreach ($_POST['sparepart'] as $idSparepart => $jumlah) {
                $id  = (int) $idSparepart;
                $qty = (int) $jumlah;
                if ($id > 0 && $qty > 0) {
                    $hasil[$id] = $qty;
                }
            }
            return $hasil;
        }

        $singleId  = (int) $this->input('id_sparepart');
        $singleQty = (int) $this->input('jumlah_sparepart');
        if ($singleId > 0 && $singleQty > 0) {
            $hasil[$singleId] = $singleQty;
        }

        return $hasil;
    }
}
