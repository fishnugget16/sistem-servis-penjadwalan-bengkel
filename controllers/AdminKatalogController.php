<?php
/**
 * ============================================================================
 * FILE: controllers/AdminKatalogController.php
 * DESKRIPSI: Controller Panel Admin (Dashboard Metrik, Kelola Mitra, CRUD Layanan & Sparepart).
 * ============================================================================
 * CARA KERJA:
 * Seluruh endpoint di controller ini dikunci hanya untuk role 'admin' pada __construct().
 * Menangani 12 rute admin di file public/index.php line 105 s/d
 * file public/index.php line 116:
 * - Dashboard metrik platform (via PembayaranModel::getAdminDashboardMetrik)
 * - Aktivasi/Nonaktif/Suspend mitra bengkel (via MitraMekanikModel)
 * - CRUD master LAYANAN dan master SPAREPART + Restock stok (via KatalogModel)
 * (Catatan: Laporan transaksi admin berada di file controllers/PembayaranController.php line 166).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/MitraMekanikModel.php line 32,
 *   file models/KatalogModel.php line 32, file models/PembayaranModel.php line 37
 * - Merender View:
 *   - file views/admin/dashboard.php line 4
 *   - file views/admin/kelola_mitra.php line 4
 *   - file views/admin/kelola_layanan.php line 4
 *   - file views/admin/kelola_sparepart.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama input form (status_baru, nama_layanan, kategori, tarif_dasar, nama, harga, stok, jumlah_tambah)
 *   diubah, wajib sinkronkan dengan form di views/admin/*.php!
 * ============================================================================
 */

// Memuat kelas induk BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat model untuk pengelolaan mitra bengkel.
require_once __DIR__ . '/../models/MitraMekanikModel.php';
// Memuat model untuk CRUD katalog layanan dan sparepart.
require_once __DIR__ . '/../models/KatalogModel.php';
// Memuat model pembayaran untuk mengambil metrik ringkasan dashboard admin.
require_once __DIR__ . '/../models/PembayaranModel.php';

/**
 * Kelas AdminKatalogController
 * Mengelola seluruh operasi administrasi mitra dan katalog master.
 */
class AdminKatalogController extends BaseController
{
    private MitraMekanikModel $mitraMekanikModel;
    private KatalogModel $katalogModel;
    private PembayaranModel $pembayaranModel;

    /**
     * __construct()
     * Memanggil requireRole('admin') sehingga non-admin otomatis ditolak sebelum masuk ke method mana pun.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        // Paksa otorisasi khusus admin (file controllers/BaseController.php line 286).
        $this->requireRole(self::ROLE_ADMIN);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
        $this->katalogModel      = new KatalogModel($this->db);
        $this->pembayaranModel   = new PembayaranModel($this->db);
    }

    /**
     * dashboard()
     * Menampilkan ringkasan metrik platform (GET /admin/dashboard di file public/index.php line 105).
     * Mengambil data via PembayaranModel::getAdminDashboardMetrik() (file models/PembayaranModel.php line 254)
     * dan merender file views/admin/dashboard.php line 4.
     */
    public function dashboard(): void
    {
        $this->renderView('admin/dashboard', [
            'metrik' => $this->pembayaranModel->getAdminDashboardMetrik(),
        ]);
    }

    // =========================================================================
    // BAGIAN 1: KELOLA MITRA BENGKEL
    // =========================================================================

    /**
     * kelolaMitra()
     * Menampilkan tabel seluruh mitra bengkel (GET /admin/mitra di file public/index.php line 106).
     * Mengambil data via MitraMekanikModel::getAllMitra() (file models/MitraMekanikModel.php line 52)
     * dan merender file views/admin/kelola_mitra.php line 4.
     */
    public function kelolaMitra(): void
    {
        $this->renderView('admin/kelola_mitra', [
            'mitraList' => $this->mitraMekanikModel->getAllMitra(),
        ]);
    }

    /**
     * updateStatusMitra()
     * Mengubah status_aktif mitra menjadi 'aktif', 'nonaktif', atau 'suspended'
     * (POST /admin/mitra/status di file public/index.php line 107).
     *
     * CARA KERJA:
     * 1. Membaca id_mitra dan status_baru (mendukung alias field 'aksi' seperti 'verifikasi'/'suspend').
     * 2. Memastikan mitra ada di DB via MitraMekanikModel::getMitraById() (file models/MitraMekanikModel.php line 102).
     * 3. Memanggil MitraMekanikModel::updateStatusMitra() (file models/MitraMekanikModel.php line 130).
     * 4. Set flash message dan redirect balik ke /admin/mitra.
     */
    public function updateStatusMitra(): void
    {
        $this->requirePost('/admin/mitra');

        $idMitra = $this->queryInt('id_mitra');
        $aksi    = $this->input('status_baru');
        if ($aksi === '') {
            $aksi = $this->input('aksi');
        }

        // Petakan alias aksi form menjadi nilai ENUM resmi MITRA_BENGKEL.status_aktif.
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

    // =========================================================================
    // BAGIAN 2: CRUD MASTER LAYANAN JASA
    // =========================================================================

    /**
     * kelolaLayanan()
     * Menampilkan daftar layanan sekaligus form tambah/edit layanan (GET /admin/layanan di file public/index.php line 108).
     * Jika query '?edit=ID' dikirim, muat data layanan target via KatalogModel::getLayananById() ke $layananEdit.
     */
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

    /**
     * storeLayanan()
     * Menyimpan layanan baru, atau mendelegasikan ke updateLayanan() bila hidden field id_layanan > 0
     * (POST /admin/layanan/store di file public/index.php line 109).
     */
    public function storeLayanan(): void
    {
        $this->requirePost('/admin/layanan');

        // Jika id_layanan terisi, arahkan ke alur update (pengaman jika form mengarah ke /store).
        $idLayanan = $this->queryInt('id_layanan');
        if ($idLayanan > 0) {
            $this->updateLayanan($idLayanan);
            return;
        }

        $data = $this->bacaInputLayanan();

        try {
            // Simpan via KatalogModel::createLayanan() (file models/KatalogModel.php line 96).
            $this->katalogModel->createLayanan($data);
            $this->setFlash('success', 'Layanan berhasil ditambahkan.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menyimpan layanan.'));
        }

        $this->redirect('/admin/layanan');
    }

    /**
     * updateLayanan()
     * Memperbarui data layanan (POST /admin/layanan/update di file public/index.php line 110).
     */
    public function updateLayanan(?int $id = null): void
    {
        $this->requirePost('/admin/layanan');

        $id   = $id ?? $this->queryInt('id_layanan');
        $data = $this->bacaInputLayanan();

        try {
            // Update via KatalogModel::updateLayanan() (file models/KatalogModel.php line 134).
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

    /**
     * deleteLayanan()
     * Menghapus layanan (POST /admin/layanan/delete di file public/index.php line 111).
     * Jika layanan sudah dipakai pada pesanan, PDOException 1451 diterjemahkan oleh dbErrorMessage().
     */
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

    // =========================================================================
    // BAGIAN 3: CRUD MASTER SPAREPART & RESTOCK STOK
    // =========================================================================

    /**
     * kelolaSparepart()
     * Menampilkan daftar sparepart, form tambah/ubah, dan form restock per item
     * (GET /admin/sparepart di file public/index.php line 112).
     */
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

    /**
     * storeSparepart()
     * Menyimpan sparepart baru (atau delegasi ke updateSparepart jika id_sparepart > 0)
     * (POST /admin/sparepart/store di file public/index.php line 113).
     */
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

    /**
     * updateSparepart()
     * Memperbarui nama dan harga sparepart (POST /admin/sparepart/update di file public/index.php line 114).
     */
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

    /**
     * deleteSparepart()
     * Menghapus sparepart (POST /admin/sparepart/delete di file public/index.php line 115).
     */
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

    /**
     * restockSparepart()
     * Menambahkan stok sparepart (1 s/d 10.000 unit sekali aksi) secara atomik
     * (POST /admin/sparepart/restock di file public/index.php line 116).
     */
    public function restockSparepart(?int $id = null): void
    {
        $this->requirePost('/admin/sparepart');

        $id = $id ?? $this->queryInt('id_sparepart');
        // Baca field jumlah_tambah (atau alias jumlah_restock) dari file views/admin/kelola_sparepart.php line 60.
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

    // =========================================================================
    // BAGIAN 4: HELPER PEMBACA INPUT FORM
    // =========================================================================

    /**
     * bacaInputLayanan()
     * Membaca field form layanan (nama_layanan, kategori, tarif_dasar/harga) untuk storeLayanan & updateLayanan.
     */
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

    /**
     * bacaInputSparepart()
     * Membaca field form sparepart (nama/nama_sparepart, harga/harga_satuan, dan opsional stok awal).
     */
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

        // Stok awal hanya dibaca saat tambah baru ($denganStok === true), tidak saat edit harga/nama.
        if ($denganStok) {
            $data['stok'] = $this->input('stok', '0');
        }

        return $data;
    }
}
