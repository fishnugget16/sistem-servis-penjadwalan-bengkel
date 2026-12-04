<?php
/**
 * ====================================================================
 *  AdminKatalogController.php  —  DASHBOARD, MITRA, LAYANAN & SPAREPART
 * ====================================================================
 *  Model yang dipakai : MitraMekanikModel, KatalogModel, PembayaranModel
 *  Role yang boleh    : admin
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';
require_once __DIR__ . '/../models/KatalogModel.php';
require_once __DIR__ . '/../models/PembayaranModel.php';

class AdminKatalogController extends BaseController
{
    private MitraMekanikModel $mitraMekanikModel;
    private KatalogModel $katalogModel;
    private PembayaranModel $pembayaranModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_ADMIN);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
        $this->katalogModel      = new KatalogModel($this->db);
        $this->pembayaranModel   = new PembayaranModel($this->db);
    }

    /**
     * dashboard(): halaman ringkasan metrik admin.
     */
    public function dashboard(): void
    {
        $this->renderView('admin/dashboard', [
            'metrik' => $this->pembayaranModel->getAdminDashboardMetrik(),
        ]);
    }

    // ================================================================
    //  KELOLA MITRA
    // ================================================================

    public function kelolaMitra(): void
    {
        $this->renderView('admin/kelola_mitra', [
            'mitraList' => $this->mitraMekanikModel->getAllMitra(),
        ]);
    }

    public function updateStatusMitra(): void
    {
        $this->requirePost('/admin/mitra');

        $idMitra = $this->queryInt('id_mitra');
        $aksi    = $this->input('status_baru');
        if ($aksi === '') {
            $aksi = $this->input('aksi');
        }

        $statusMap = [
            'verifikasi' => self::MITRA_AKTIF,
            'aktif'      => self::MITRA_AKTIF,
            'nonaktif'   => self::MITRA_NONAKTIF,
            'suspend'    => self::MITRA_SUSPEND,
            'suspended'  => self::MITRA_SUSPEND,
        ];
        $statusBaru = $statusMap[$aksi] ?? $aksi;

        if ($idMitra <= 0 || !$this->mitraMekanikModel->getMitraById($idMitra)) {
            $this->setFlash('error', 'Mitra tidak ditemukan.');
            $this->redirect('/admin/mitra');
        }

        try {
            $this->mitraMekanikModel->updateStatusMitra($idMitra, $statusBaru);
            $this->setFlash('success', 'Status mitra berhasil diubah menjadi ' . $statusBaru . '.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal mengubah status mitra.'));
        }

        $this->redirect('/admin/mitra');
    }

    // ================================================================
    //  CRUD MASTER LAYANAN
    // ================================================================

    public function kelolaLayanan(): void
    {
        $editId      = $this->queryInt('edit');
        $layananEdit = $editId > 0 ? $this->katalogModel->getLayananById($editId) : null;

        if ($editId > 0 && $layananEdit === null) {
            $this->setFlash('error', 'Layanan tidak ditemukan.');
            $this->redirect('/admin/layanan');
        }

        $this->renderView('admin/kelola_layanan', [
            'layananList' => $this->katalogModel->getAllLayanan(),
            'layananEdit' => $layananEdit ?? [],
        ]);
    }

    public function storeLayanan(): void
    {
        $this->requirePost('/admin/layanan');

        $idLayanan = $this->queryInt('id_layanan');
        if ($idLayanan > 0) {
            $this->updateLayanan($idLayanan);
            return;
        }

        $data = $this->bacaInputLayanan();

        try {
            $this->katalogModel->createLayanan($data);
            $this->setFlash('success', 'Layanan berhasil ditambahkan.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menyimpan layanan.'));
        }

        $this->redirect('/admin/layanan');
    }

    public function updateLayanan(?int $id = null): void
    {
        $this->requirePost('/admin/layanan');

        $id   = $id ?? $this->queryInt('id_layanan');
        $data = $this->bacaInputLayanan();

        try {
            $updated = $this->katalogModel->updateLayanan($id, $data);
            if ($updated) {
                $this->setFlash('success', 'Layanan berhasil diperbarui.');
            } else {
                $this->setFlash('error', 'Layanan tidak ditemukan.');
            }
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui layanan.'));
        }

        $this->redirect('/admin/layanan');
    }

    public function deleteLayanan(?int $id = null): void
    {
        $this->requirePost('/admin/layanan');
        $id = $id ?? $this->queryInt('id_layanan');

        try {
            if ($this->katalogModel->deleteLayanan($id)) {
                $this->setFlash('success', 'Layanan berhasil dihapus.');
            } else {
                $this->setFlash('error', 'Layanan tidak ditemukan.');
            }
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus layanan.'));
        }

        $this->redirect('/admin/layanan');
    }

    // ================================================================
    //  CRUD MASTER SPAREPART + RESTOCK
    // ================================================================

    public function kelolaSparepart(): void
    {
        $editId        = $this->queryInt('edit');
        $sparepartEdit = $editId > 0 ? $this->katalogModel->getSparepartById($editId) : null;

        if ($editId > 0 && $sparepartEdit === null) {
            $this->setFlash('error', 'Sparepart tidak ditemukan.');
            $this->redirect('/admin/sparepart');
        }

        $this->renderView('admin/kelola_sparepart', [
            'sparepartList' => $this->katalogModel->getAllSparepart(),
            'sparepartEdit' => $sparepartEdit ?? [],
        ]);
    }

    public function storeSparepart(): void
    {
        $this->requirePost('/admin/sparepart');

        $idSparepart = $this->queryInt('id_sparepart');
        if ($idSparepart > 0) {
            $this->updateSparepart($idSparepart);
            return;
        }

        $data = $this->bacaInputSparepart(true);

        try {
            $this->katalogModel->createSparepart($data);
            $this->setFlash('success', 'Sparepart berhasil ditambahkan.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menyimpan sparepart.'));
        }

        $this->redirect('/admin/sparepart');
    }

    public function updateSparepart(?int $id = null): void
    {
        $this->requirePost('/admin/sparepart');

        $id   = $id ?? $this->queryInt('id_sparepart');
        $data = $this->bacaInputSparepart(false);

        try {
            if ($this->katalogModel->updateSparepart($id, $data)) {
                $this->setFlash('success', 'Sparepart berhasil diperbarui.');
            } else {
                $this->setFlash('error', 'Sparepart tidak ditemukan.');
            }
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui sparepart.'));
        }

        $this->redirect('/admin/sparepart');
    }

    public function deleteSparepart(?int $id = null): void
    {
        $this->requirePost('/admin/sparepart');
        $id = $id ?? $this->queryInt('id_sparepart');

        try {
            if ($this->katalogModel->deleteSparepart($id)) {
                $this->setFlash('success', 'Sparepart berhasil dihapus.');
            } else {
                $this->setFlash('error', 'Sparepart tidak ditemukan.');
            }
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus sparepart.'));
        }

        $this->redirect('/admin/sparepart');
    }

    public function restockSparepart(?int $id = null): void
    {
        $this->requirePost('/admin/sparepart');

        $id = $id ?? $this->queryInt('id_sparepart');
        $jumlahRaw = $this->input('jumlah_tambah');
        if ($jumlahRaw === '') {
            $jumlahRaw = $this->input('jumlah_restock');
        }
        $jumlah = (int) $jumlahRaw;

        if ($jumlah < 1 || $jumlah > 10000) {
            $this->setFlash('error', 'Jumlah restock harus antara 1 dan 10.000.');
            $this->redirect('/admin/sparepart');
        }

        try {
            if ($this->katalogModel->restockSparepart($id, $jumlah)) {
                $this->setFlash('success', 'Stok berhasil ditambah sebanyak ' . $jumlah . '.');
            } else {
                $this->setFlash('error', 'Sparepart tidak ditemukan atau stok melebihi batas.');
            }
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menambah stok.'));
        }

        $this->redirect('/admin/sparepart');
    }

    private function bacaInputLayanan(): array
    {
        $tarif = $this->input('tarif_dasar');
        if ($tarif === '') {
            $tarif = $this->input('harga');
        }

        return [
            'nama_layanan' => $this->input('nama_layanan'),
            'kategori'     => $this->input('kategori', 'perawatan_rutin'),
            'tarif_dasar'  => $tarif,
        ];
    }

    private function bacaInputSparepart(bool $denganStok): array
    {
        $nama = $this->input('nama');
        if ($nama === '') {
            $nama = $this->input('nama_sparepart');
        }

        $harga = $this->input('harga');
        if ($harga === '') {
            $harga = $this->input('harga_satuan');
        }

        $data = [
            'nama'  => $nama,
            'harga' => $harga,
        ];

        if ($denganStok) {
            $data['stok'] = $this->input('stok', '0');
        }

        return $data;
    }
}
