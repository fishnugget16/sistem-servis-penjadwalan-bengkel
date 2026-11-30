<?php
/**
 * ====================================================================
 *  AdminKatalogController.php  —  VERIFIKASI MITRA & MASTER KATALOG
 * ====================================================================
 *  Model yang dipakai : MitraMekanikModel, KatalogModel
 *  Role yang boleh    : admin
 *
 *  Method & route (ASUMSI):
 *   - index()                  GET  /admin/katalog
 *   - verifikasiMitra($id)     POST /admin/mitra/verifikasi/{id}
 *   - suspendMitra($id)        POST /admin/mitra/suspend/{id}
 *   - formLayanan($id=null)    GET  /admin/layanan/form  atau /admin/layanan/edit/{id}
 *   - storeLayanan()           POST /admin/layanan/store
 *   - updateLayanan($id)       POST /admin/layanan/update/{id}
 *   - deleteLayanan($id)       POST /admin/layanan/delete/{id}
 *   - formSparepart($id=null)  GET  /admin/sparepart/form atau /admin/sparepart/edit/{id}
 *   - storeSparepart()         POST /admin/sparepart/store
 *   - updateSparepart($id)     POST /admin/sparepart/update/{id}
 *   - deleteSparepart($id)     POST /admin/sparepart/delete/{id}
 *   - restockSparepart($id)    POST /admin/sparepart/restock/{id}
 *
 *  Variabel ke View:
 *   - admin/katalog       : $mitraList, $layananList, $sparepartList, $success, $error
 *   - admin/form_layanan  : $layanan (array|null), $mode, $error
 *   - admin/form_sparepart: $sparepart (array|null), $mode, $error
 *
 *  Field form:
 *   - layanan   : nama_layanan, harga, deskripsi
 *   - sparepart : nama_sparepart, harga_satuan, stok (hanya saat tambah)
 *   - restock   : jumlah_tambah
 *  (ASUMSI nama kolom — cocokkan dengan tim DB.)
 *
 *  Catatan: stok sparepart TIDAK diubah lewat form ubah biasa; satu-satunya
 *  jalan menambah stok adalah restockSparepart(), supaya tidak bentrok dengan
 *  pengurangan stok otomatis oleh Trigger saat ada pesanan.
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat model.
require_once __DIR__ . '/../models/MitraMekanikModel.php';
require_once __DIR__ . '/../models/KatalogModel.php';

class AdminKatalogController extends BaseController
{
    // Penampung objek model.
    private $mitraMekanikModel;
    private $katalogModel;

    /**
     * Constructor: hanya admin.
     */
    public function __construct()
    {
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_ADMIN);
        $this->mitraMekanikModel = new MitraMekanikModel();
        $this->katalogModel      = new KatalogModel();
    }

    /**
     * index(): halaman utama admin (daftar mitra, layanan, sparepart).
     */
    public function index(): void
    {
        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('admin/katalog', [
            // Semua mitra beserta status verifikasinya.  ↳ models/MitraMekanikModel.php -> getAllMitra()
            'mitraList'     => $this->mitraMekanikModel->getAllMitra(),
            // Semua layanan (aktif & nonaktif).          ↳ models/KatalogModel.php -> getAllLayanan()
            'layananList'   => $this->katalogModel->getAllLayanan(),
            // Semua sparepart beserta stok.              ↳ models/KatalogModel.php -> getAllSparepart()
            'sparepartList' => $this->katalogModel->getAllSparepart(),
        ]);
    }

    // ================================================================
    //  VERIFIKASI / SUSPEND MITRA
    // ================================================================

    /**
     * verifikasiMitra(): menyetujui mitra (boleh menerima order).
     * Efeknya dicek di MitraController.php line 82 (terimaOrder).
     */
    public function verifikasiMitra(int $idMitra): void
    {
        // Pakai helper private agar kode verifikasi & suspend tidak diulang.
        // ↳ ubahStatusMitra : lihat AdminKatalogController.php line 328
        $this->ubahStatusMitra($idMitra, self::MITRA_TERVERIFIKASI, 'Mitra berhasil diverifikasi.');
    }

    /**
     * suspendMitra(): menonaktifkan mitra (tidak bisa menerima order baru).
     */
    public function suspendMitra(int $idMitra): void
    {
        $this->ubahStatusMitra($idMitra, self::MITRA_SUSPEND, 'Mitra berhasil disuspend.');
    }

    // ================================================================
    //  CRUD MASTER LAYANAN
    // ================================================================

    /**
     * formLayanan(): form tambah (tanpa $id) / ubah (dengan $id) layanan.
     */
    public function formLayanan(?int $id = null): void
    {
        // Default mode tambah.
        $layanan = null;
        $mode = 'tambah';
        // Kalau ada $id, mode ubah: ambil datanya.
        if ($id !== null) {
            // ↳ models/KatalogModel.php -> getLayananById($id) : array|null
            $layanan = $this->katalogModel->getLayananById($id);
            if (!$layanan) {
                $this->setFlash('error', 'Layanan tidak ditemukan.');
                $this->redirect('/admin/katalog');
            }
            $mode = 'ubah';
        }
        $this->renderView('admin/form_layanan', ['layanan' => $layanan, 'mode' => $mode]);
    }

    /**
     * storeLayanan(): menambah layanan baru.
     */
    public function storeLayanan(): void
    {
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/admin/katalog');
        // Baca & validasi (helper private).
        // ↳ bacaInputLayanan : lihat AdminKatalogController.php line 353
        [$data, $error] = $this->bacaInputLayanan();
        // Error -> tampilkan form lagi.
        if ($error !== null) {
            $this->renderView('admin/form_layanan', ['layanan' => $data, 'mode' => 'tambah', 'error' => $error]);
            return;
        }
        try {
            // ↳ models/KatalogModel.php -> createLayanan($data) : int (id baru)
            $this->katalogModel->createLayanan($data);
        } catch (PDOException $e) {
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->renderView('admin/form_layanan', [
                'layanan' => $data, 'mode' => 'tambah',
                'error'   => $this->dbErrorMessage($e, 'Gagal menyimpan layanan.'),
            ]);
            return;
        }
        $this->setFlash('success', 'Layanan berhasil ditambahkan.');
        $this->redirect('/admin/katalog');
    }

    /**
     * updateLayanan(): menyimpan perubahan layanan.
     */
    public function updateLayanan(int $id): void
    {
        $this->requirePost('/admin/katalog');
        [$data, $error] = $this->bacaInputLayanan();
        // Sertakan id supaya form ubah tahu data mana yang sedang diedit.
        $data['id_layanan'] = $id;
        if ($error !== null) {
            $this->renderView('admin/form_layanan', ['layanan' => $data, 'mode' => 'ubah', 'error' => $error]);
            return;
        }
        try {
            // ↳ models/KatalogModel.php -> updateLayanan($id, $data) : bool
            $this->katalogModel->updateLayanan($id, $data);
        } catch (PDOException $e) {
            $this->renderView('admin/form_layanan', [
                'layanan' => $data, 'mode' => 'ubah',
                'error'   => $this->dbErrorMessage($e, 'Gagal memperbarui layanan.'),
            ]);
            return;
        }
        $this->setFlash('success', 'Layanan berhasil diperbarui.');
        $this->redirect('/admin/katalog');
    }

    /**
     * deleteLayanan(): menghapus layanan. Kalau sudah pernah dipakai pesanan,
     * database menolak -> pesan ramah (hasil dbErrorMessage kode 1451).
     */
    public function deleteLayanan(int $id): void
    {
        $this->requirePost('/admin/katalog');
        try {
            // ↳ models/KatalogModel.php -> deleteLayanan($id) : bool
            $this->katalogModel->deleteLayanan($id);
            $this->setFlash('success', 'Layanan berhasil dihapus.');
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus layanan.'));
        }
        $this->redirect('/admin/katalog');
    }

    // ================================================================
    //  CRUD MASTER SPAREPART + RESTOCK
    // ================================================================

    /**
     * formSparepart(): form tambah / ubah sparepart.
     */
    public function formSparepart(?int $id = null): void
    {
        $sparepart = null;
        $mode = 'tambah';
        if ($id !== null) {
            // ↳ models/KatalogModel.php -> getSparepartById($id) : array|null
            $sparepart = $this->katalogModel->getSparepartById($id);
            if (!$sparepart) {
                $this->setFlash('error', 'Sparepart tidak ditemukan.');
                $this->redirect('/admin/katalog');
            }
            $mode = 'ubah';
        }
        $this->renderView('admin/form_sparepart', ['sparepart' => $sparepart, 'mode' => $mode]);
    }

    /**
     * storeSparepart(): menambah sparepart baru (termasuk stok awal).
     */
    public function storeSparepart(): void
    {
        $this->requirePost('/admin/katalog');
        // Parameter true = mode tambah -> field stok ikut dibaca & divalidasi.
        // ↳ bacaInputSparepart : lihat AdminKatalogController.php line 378
        [$data, $error] = $this->bacaInputSparepart(true);
        if ($error !== null) {
            $this->renderView('admin/form_sparepart', ['sparepart' => $data, 'mode' => 'tambah', 'error' => $error]);
            return;
        }
        try {
            // ↳ models/KatalogModel.php -> createSparepart($data) : int
            $this->katalogModel->createSparepart($data);
        } catch (PDOException $e) {
            $this->renderView('admin/form_sparepart', [
                'sparepart' => $data, 'mode' => 'tambah',
                'error'     => $this->dbErrorMessage($e, 'Gagal menyimpan sparepart.'),
            ]);
            return;
        }
        $this->setFlash('success', 'Sparepart berhasil ditambahkan.');
        $this->redirect('/admin/katalog');
    }

    /**
     * updateSparepart(): ubah nama & harga sparepart (stok TIDAK ikut diubah di sini).
     */
    public function updateSparepart(int $id): void
    {
        $this->requirePost('/admin/katalog');
        // Parameter false = mode ubah -> field stok diabaikan.
        [$data, $error] = $this->bacaInputSparepart(false);
        $data['id_sparepart'] = $id;
        if ($error !== null) {
            $this->renderView('admin/form_sparepart', ['sparepart' => $data, 'mode' => 'ubah', 'error' => $error]);
            return;
        }
        try {
            // ↳ models/KatalogModel.php -> updateSparepart($id, $data) : bool
            $this->katalogModel->updateSparepart($id, $data);
        } catch (PDOException $e) {
            $this->renderView('admin/form_sparepart', [
                'sparepart' => $data, 'mode' => 'ubah',
                'error'     => $this->dbErrorMessage($e, 'Gagal memperbarui sparepart.'),
            ]);
            return;
        }
        $this->setFlash('success', 'Sparepart berhasil diperbarui.');
        $this->redirect('/admin/katalog');
    }

    /**
     * deleteSparepart(): hapus sparepart (ditolak database kalau sudah pernah dipesan).
     */
    public function deleteSparepart(int $id): void
    {
        $this->requirePost('/admin/katalog');
        try {
            // ↳ models/KatalogModel.php -> deleteSparepart($id) : bool
            $this->katalogModel->deleteSparepart($id);
            $this->setFlash('success', 'Sparepart berhasil dihapus.');
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus sparepart.'));
        }
        $this->redirect('/admin/katalog');
    }

    /**
     * restockSparepart(): MENAMBAH stok sparepart sebanyak jumlah_tambah.
     * Ini fitur restock yang diminta; stok dikurangi otomatis oleh Trigger saat ada pesanan,
     * (lihat PesananController.php line 88, method store).
     */
    public function restockSparepart(int $id): void
    {
        $this->requirePost('/admin/katalog');
        // Ambil jumlah tambahan sebagai integer.
        $jumlah = (int)$this->input('jumlah_tambah');
        // Batas wajar 1 - 10000 per sekali restock (cegah salah ketik 99999999).
        if ($jumlah < 1 || $jumlah > 10000) {
            $this->setFlash('error', 'Jumlah restock harus antara 1 dan 10.000.');
            $this->redirect('/admin/katalog');
        }
        try {
            // Model menjalankan "stok = stok + jumlah" (penambahan atomik di database, bukan baca-hitung-tulis di PHP).
            // ↳ models/KatalogModel.php -> restockSparepart($idSparepart, $jumlahTambah) : bool
            $this->katalogModel->restockSparepart($id, $jumlah);
            $this->setFlash('success', 'Stok berhasil ditambah sebanyak ' . $jumlah . '.');
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menambah stok.'));
        }
        $this->redirect('/admin/katalog');
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * ubahStatusMitra(): kode bersama untuk verifikasiMitra (line 87)
     * dan suspendMitra (line 97).
     */
    private function ubahStatusMitra(int $idMitra, string $statusBaru, string $pesanSukses): void
    {
        // Hanya POST.
        $this->requirePost('/admin/katalog');
        // Pastikan mitra ada.
        // ↳ models/MitraMekanikModel.php -> getMitraById($idMitra) : array|null
        if (!$this->mitraMekanikModel->getMitraById($idMitra)) {
            $this->setFlash('error', 'Mitra tidak ditemukan.');
            $this->redirect('/admin/katalog');
        }
        try {
            // Ubah kolom status mitra.
            // ↳ models/MitraMekanikModel.php -> updateStatusMitra($idMitra, $statusBaru) : bool
            $this->mitraMekanikModel->updateStatusMitra($idMitra, $statusBaru);
            $this->setFlash('success', $pesanSukses);
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal mengubah status mitra.'));
        }
        $this->redirect('/admin/katalog');
    }

    /**
     * bacaInputLayanan(): baca + validasi form layanan.
     * Return: [$data, $error] ($error = null kalau valid).
     */
    private function bacaInputLayanan(): array
    {
        // Ambil isian.
        $nama      = $this->input('nama_layanan');
        $hargaMentah = $this->input('harga');
        $deskripsi = $this->input('deskripsi');
        // Susun data (harga diubah ke angka desimal).
        $data = ['nama_layanan' => $nama, 'harga' => (float)$hargaMentah, 'deskripsi' => $deskripsi];

        // Nama wajib & maksimal 100 karakter.
        if ($nama === '' || mb_strlen($nama) > 100) {
            return [$data, 'Nama layanan wajib diisi (maksimal 100 karakter).'];
        }
        // Harga harus angka dan lebih dari 0.
        if (!is_numeric($hargaMentah) || (float)$hargaMentah <= 0) {
            return [$data, 'Harga harus berupa angka lebih dari 0.'];
        }
        return [$data, null];
    }

    /**
     * bacaInputSparepart(): baca + validasi form sparepart.
     * @param bool $denganStok true saat TAMBAH (stok awal dibaca), false saat UBAH.
     * Return: [$data, $error].
     */
    private function bacaInputSparepart(bool $denganStok): array
    {
        $nama        = $this->input('nama_sparepart');
        $hargaMentah = $this->input('harga_satuan');
        // Data dasar.
        $data = ['nama_sparepart' => $nama, 'harga_satuan' => (float)$hargaMentah];

        if ($nama === '' || mb_strlen($nama) > 100) {
            return [$data, 'Nama sparepart wajib diisi (maksimal 100 karakter).'];
        }
        if (!is_numeric($hargaMentah) || (float)$hargaMentah <= 0) {
            return [$data, 'Harga satuan harus berupa angka lebih dari 0.'];
        }
        // Stok awal hanya diperiksa saat mode tambah.
        if ($denganStok) {
            $stokMentah = $this->input('stok', '0');
            $data['stok'] = (int)$stokMentah;
            // Stok awal tidak boleh negatif dan harus bilangan bulat.
            if (!ctype_digit($stokMentah)) {
                return [$data, 'Stok awal harus bilangan bulat 0 atau lebih.'];
            }
        }
        return [$data, null];
    }
}