<?php
/**
 * ====================================================================
 *  MitraController.php  —  ORDER MASUK & PENUGASAN MEKANIK
 * ====================================================================
 *  Model yang dipakai : PesananModel, MitraMekanikModel
 *  Role yang boleh    : mitra  (ASUMSI — konfirmasi ke tim DB/Auth)
 *
 *  Method & route (ASUMSI):
 *   - index()                 GET  /mitra/order
 *   - terimaOrder($id)        POST /mitra/order/terima/{id}
 *   - formAssign($id)         GET  /mitra/order/assign/{id}
 *   - assignMekanik($id)      POST /mitra/order/assign/{id}
 *
 *  Alur status pesanan yang disentuh controller ini:
 *      'menunggu'  --terimaOrder()-->  'diterima_mitra'  (+ isi id_mitra)
 *      'diterima_mitra' --assignMekanik()--> (status tetap, id_mekanik terisi,
 *                                            mekanik jadi 'bertugas')
 *  Setelah itu mekanik yang melanjutkan:
 *      MekanikController.php line 96 (updateProgres)
 *
 *  Variabel ke View:
 *   - mitra/order_masuk  : $pesananList (status 'menunggu'),
 *                          $pesananDiterima (sudah diterima mitra ini),
 *                          $mitra, $success, $error
 *   - mitra/form_assign  : $pesanan, $mekanikList (yang 'tersedia'), $error
 *
 *  CATATAN UNTUK DISKUSI TIM:
 *   Order "hanya sparepart" tidak butuh mekanik (id_motor = null), jadi
 *   assignMekanik() menolaknya. Siapa yang menandai order sparepart jadi
 *   'selesai' (pengiriman/pengambilan) belum ada di spesifikasi — mohon
 *   diputuskan tim.
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat model.
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';

class MitraController extends BaseController
{
    // Penampung objek model.
    private $pesananModel;
    private $mitraMekanikModel;

    /**
     * Constructor: batasi akses hanya untuk mitra + siapkan model.
     */
    public function __construct()
    {
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_MITRA);
        $this->pesananModel      = new PesananModel();
        $this->mitraMekanikModel = new MitraMekanikModel();
    }

    /**
     * index(): daftar order masuk (menunggu) + order yang sudah diterima mitra ini.
     */
    public function index(): void
    {
        // ID mitra dari session (diisi saat login: AuthController.php line 70).
        $idMitra = $this->currentProfilId();

        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('mitra/order_masuk', [
            // Semua order yang belum diambil siapa pun.  ↳ models/PesananModel.php -> getByStatus('menunggu')
            'pesananList'     => $this->pesananModel->getByStatus(self::STATUS_MENUNGGU),
            // Order yang sudah diterima mitra INI (supaya bisa dipilihkan mekanik).  ↳ models/PesananModel.php -> getByMitra($idMitra)
            'pesananDiterima' => $this->pesananModel->getByMitra($idMitra),
            // Data mitra (untuk menampilkan status verifikasi).  ↳ models/MitraMekanikModel.php -> getMitraById($idMitra)
            'mitra'           => $this->mitraMekanikModel->getMitraById($idMitra),
        ]);
    }

    /**
     * terimaOrder(): mitra mengambil sebuah order.
     * Status berubah 'menunggu' -> 'diterima_mitra' dan kolom id_mitra diisi.
     */
    public function terimaOrder(int $idPesanan): void
    {
        // Hanya POST.
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/mitra/order');

        $idMitra = $this->currentProfilId();

        // Mitra yang belum diverifikasi / disuspend admin tidak boleh menerima order.
        // (Status diubah admin di AdminKatalogController.php line 87 (verifikasiMitra) dan line 97 (suspendMitra).)
        // ↳ models/MitraMekanikModel.php -> getMitraById($idMitra) : array|null
        $mitra = $this->mitraMekanikModel->getMitraById($idMitra);
        if (!$mitra || $mitra['status'] !== self::MITRA_TERVERIFIKASI) {
            $this->setFlash('error', 'Akun mitra Anda belum terverifikasi atau sedang disuspend.');
            $this->redirect('/mitra/order');
        }

        // Update status + id_mitra. Model memakai syarat "WHERE status = 'menunggu'" sehingga
        // kalau dua mitra klik bersamaan, hanya SATU yang berhasil (yang lain mendapat false).
        // Return: true jika tepat 1 baris berubah, false jika order sudah diambil/tidak ada.
        // ↳ models/PesananModel.php -> terimaOlehMitra($idPesanan, $idMitra) : bool
        $berhasil = $this->pesananModel->terimaOlehMitra($idPesanan, $idMitra);

        if ($berhasil) {
            $this->setFlash('success', 'Order diterima. Silakan tugaskan mekanik.');
        } else {
            $this->setFlash('error', 'Order sudah diambil mitra lain atau tidak tersedia.');
        }
        $this->redirect('/mitra/order');
    }

    /**
     * formAssign(): menampilkan pilihan mekanik 'tersedia' untuk sebuah order.
     */
    public function formAssign(int $idPesanan): void
    {
        $idMitra = $this->currentProfilId();

        // Validasi order boleh ditugaskan (method private di bawah). Return string error atau null.
        // ↳ validasiOrderUntukAssign : lihat MitraController.php line 209
        $pesanan = $this->pesananModel->getById($idPesanan);
        $error = $this->validasiOrderUntukAssign($pesanan, $idMitra);
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/mitra/order');
        }

        // Ambil mekanik milik mitra ini yang statusnya 'tersedia' saja.
        // ↳ models/MitraMekanikModel.php -> getMekanikByMitra($idMitra, $status = null) : array
        $this->renderView('mitra/form_assign', [
            'pesanan'     => $pesanan,
            'mekanikList' => $this->mitraMekanikModel->getMekanikByMitra($idMitra, self::MEKANIK_TERSEDIA),
        ]);
    }

    /**
     * assignMekanik(): memilih mekanik untuk order dan mengubah status mekanik jadi 'bertugas'.
     */
    public function assignMekanik(int $idPesanan): void
    {
        // Hanya POST.
        $this->requirePost('/mitra/order');
        $idMitra = $this->currentProfilId();

        // Cek order valid untuk ditugaskan.
        // ↳ models/PesananModel.php -> getById($idPesanan) : array|null
        $pesanan = $this->pesananModel->getById($idPesanan);
        $error = $this->validasiOrderUntukAssign($pesanan, $idMitra);
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/mitra/order');
        }

        // Ambil ID mekanik yang dipilih dari form.
        $idMekanik = (int)$this->input('id_mekanik');
        // Ambil data mekanik tersebut.
        // ↳ models/MitraMekanikModel.php -> getMekanikById($idMekanik) : array|null
        $mekanik = $this->mitraMekanikModel->getMekanikById($idMekanik);

        // Mekanik harus ada, milik mitra ini (bukan mekanik mitra lain), dan sedang 'tersedia'.
        if (!$mekanik || (int)$mekanik['id_mitra'] !== $idMitra || $mekanik['status'] !== self::MEKANIK_TERSEDIA) {
            $this->setFlash('error', 'Mekanik tidak valid atau sedang bertugas.');
            $this->redirect('/mitra/order/assign/' . $idPesanan);
        }

        try {
            // LANGKAH 1: ubah status mekanik 'tersedia' -> 'bertugas'.
            // Argumen ke-3 = syarat status lama; kalau mekanik keburu diambil orang lain, hasilnya false.
            // Return: true jika berhasil.
            // ↳ models/MitraMekanikModel.php -> updateStatusMekanik($idMekanik, $statusBaru, $syaratStatusLama = null) : bool
            $mekanikBerhasil = $this->mitraMekanikModel->updateStatusMekanik($idMekanik, self::MEKANIK_BERTUGAS, self::MEKANIK_TERSEDIA);
            if (!$mekanikBerhasil) {
                $this->setFlash('error', 'Mekanik baru saja diambil untuk tugas lain.');
                $this->redirect('/mitra/order');
            }

            // LANGKAH 2: isi PESANAN.id_mekanik.
            // ↳ models/PesananModel.php -> setMekanik($idPesanan, $idMekanik) : bool
            $pesananBerhasil = $this->pesananModel->setMekanik($idPesanan, $idMekanik);
            if (!$pesananBerhasil) {
                // Langkah 2 gagal -> kembalikan mekanik ke 'tersedia' (supaya tidak "terkunci" bertugas tanpa pesanan).
                $this->mitraMekanikModel->updateStatusMekanik($idMekanik, self::MEKANIK_TERSEDIA);
                $this->setFlash('error', 'Gagal menugaskan mekanik. Silakan coba lagi.');
                $this->redirect('/mitra/order');
            }
        } catch (PDOException $e) {
            // Error database tak terduga -> pesan ramah; detail masuk log.
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menugaskan mekanik.'));
            $this->redirect('/mitra/order');
        }

        // Sukses. Mekanik akan melihat tugas ini di MekanikController.php line 60 (index).
        $this->setFlash('success', 'Mekanik ' . $mekanik['nama'] . ' berhasil ditugaskan.');
        $this->redirect('/mitra/order');
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * validasiOrderUntukAssign(): memeriksa apakah sebuah order boleh diberi mekanik.
     * Dipakai oleh formAssign (line 116) dan assignMekanik (line 140).
     *
     * Return: string pesan error, atau null kalau boleh.
     */
    private function validasiOrderUntukAssign($pesanan, int $idMitra): ?string
    {
        // Order harus ada.
        if (!$pesanan) {
            return 'Pesanan tidak ditemukan.';
        }
        // Order harus milik mitra ini (sudah diterima olehnya).
        if ((int)$pesanan['id_mitra'] !== $idMitra) {
            return 'Pesanan ini bukan milik bengkel Anda.';
        }
        // Status harus tepat 'diterima_mitra' (belum berjalan).
        if ($pesanan['status'] !== self::STATUS_DITERIMA) {
            return 'Pesanan tidak berada pada status yang bisa ditugaskan.';
        }
        // Order hanya sparepart (tanpa motor) tidak membutuhkan mekanik.
        if ($pesanan['id_motor'] === null) {
            return 'Pesanan hanya sparepart tidak memerlukan mekanik.';
        }
        // Kalau sudah punya mekanik, jangan ditimpa.
        if ($pesanan['id_mekanik'] !== null) {
            return 'Pesanan ini sudah memiliki mekanik.';
        }
        // Lolos semua pemeriksaan.
        return null;
    }
}