<?php
/**
 * ============================================================================
 * FILE: controllers/PesananController.php
 * DESKRIPSI: Controller Pemesanan 3 Skenario, Riwayat, & Detail Pesanan Pelanggan.
 * ============================================================================
 * CARA KERJA:
 * Seluruh method dikunci untuk role 'pelanggan' pada __construct().
 * Menangani 4 rute di file public/index.php line 85 s/d file public/index.php line 88:
 * - create()  : menampilkan form pesanan 3 skenario (file views/pelanggan/order_form.php line 4).
 * - store()   : memvalidasi skenario ('jasa' | 'jasa_sparepart' | 'sparepart'), mengecek kepemilikan motor,
 *               jadwal masa depan, ketersediaan layanan & sparepart, lalu memanggil PesananModel::createPesanan().
 * - riwayat() : menampilkan seluruh daftar pesanan pelanggan (file views/pelanggan/riwayat_pesanan.php line 4).
 * - detail()  : menampilkan nota & pelacakan satu pesanan (file views/pelanggan/detail_pesanan.php line 4).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/PesananModel.php line 46, file models/KatalogModel.php line 32,
 *   file models/PelangganModel.php line 33
 * - Merender View: file views/pelanggan/order_form.php line 4,
 *   file views/pelanggan/riwayat_pesanan.php line 4, file views/pelanggan/detail_pesanan.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama input form ('jenis_order', 'alamat', 'id_motor', 'jadwal', 'keluhan', 'layanan[]', 'sparepart[id]')
 *   diubah, wajib ubah juga atribut name="" di file views/pelanggan/order_form.php line 43.
 * - Bila nama variabel view ($motorList, $layananList, $sparepartList, $profil, $pesanan, $jasaItems,
 *   $sparepartItems, $catatanMekanik) diubah, wajib sinkronkan dengan views/pelanggan/*.php!
 * ============================================================================
 */

// Memuat kelas induk BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat PesananModel untuk membuat pesanan 3 skenario dan membaca riwayat/detail pesanan.
require_once __DIR__ . '/../models/PesananModel.php';
// Memuat KatalogModel untuk memuat daftar layanan & sparepart pada form dan memvalidasi ID-nya.
require_once __DIR__ . '/../models/KatalogModel.php';
// Memuat PelangganModel untuk mengambil alamat default pelanggan serta memvalidasi motor miliknya.
require_once __DIR__ . '/../models/PelangganModel.php';

/**
 * Kelas PesananController
 * Mengelola pemesanan layanan/sparepart, riwayat, dan detail nota pesanan pelanggan.
 */
class PesananController extends BaseController
{
    private PesananModel $pesananModel;
    private KatalogModel $katalogModel;
    private PelangganModel $pelangganModel;

    /**
     * __construct()
     * Memastikan hanya role 'pelanggan' yang bisa mengakses fitur pembuatan & pelacakan pesanan ini.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_PELANGGAN);
        $this->pesananModel   = new PesananModel($this->db);
        $this->katalogModel   = new KatalogModel($this->db);
        $this->pelangganModel = new PelangganModel($this->db);
    }

    /**
     * create()
     * Menampilkan formulir pesanan 3 skenario (GET /pesanan/create di file public/index.php line 85).
     * Mendelegasikan pengambilan katalog dan rendering ke renderForm() (line 246).
     */
    public function create(): void
    {
        $this->renderForm();
    }

    /**
     * store()
     * Memvalidasi dan menyimpan pesanan baru sesuai skenario yang dipilih pelanggan
     * (POST /pesanan/store di file public/index.php line 86).
     *
     * CARA KERJA:
     * 1. Membaca jenis_order ('jasa', 'jasa_sparepart', atau 'sparepart').
     * 2. Membaca alamat; bila kosong, fallback ke alamat_utama pada profil pelanggan.
     * 3. Jika skenario membutuhkan jasa ($butuhJasa):
     *    - Wajib memilih id_motor milik sendiri (dicek via PelangganModel::getMotorById).
     *    - Wajib mengisi jadwal format 'Y-m-d\TH:i' dan harus di masa depan (>= waktu sekarang).
     *    - Wajib memilih minimal 1 layanan jasa yang valid dari KatalogModel::getLayananById.
     * 4. Jika skenario membutuhkan sparepart ($butuhSparepart):
     *    - Wajib mengisi minimal 1 item sparepart dengan jumlah >= 1 yang terdaftar di KatalogModel::getSparepartById.
     * 5. Mengirim seluruh data ke PesananModel::createPesanan() (file models/PesananModel.php line 75).
     *    Bila stok kurang / error Trigger, tampilkan error di form tanpa kehilangan isian user ($_POST).
     * 6. Bila sukses, redirect ke /pesanan/detail?id=$idPesanan.
     */
    public function store(): void
    {
        $this->requirePost('/pesanan/create');

        $idPelanggan = (int) $this->currentProfilId();
        $jenisOrder  = $this->input('jenis_order');
        if ($jenisOrder === '') {
            $jenisOrder = $this->input('kategori_transaksi');
        }

        // Validasi whitelist 3 skenario transaksi.
        if (!in_array($jenisOrder, ['jasa', 'jasa_sparepart', 'sparepart'], true)) {
            $this->renderForm('Jenis transaksi tidak valid.', $_POST);
            return;
        }

        // Tentukan bagian mana yang wajib diisi berdasarkan skenario terpilih.
        $butuhJasa      = in_array($jenisOrder, ['jasa', 'jasa_sparepart'], true);
        $butuhSparepart = in_array($jenisOrder, ['jasa_sparepart', 'sparepart'], true);

        // Ambil alamat dari form; jika kosong, ambil alamat_utama dari profil pelanggan.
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

        // Skenario 1 & 2 (butuh jasa): motor, jadwal masa depan, dan layanan wajib valid.
        if ($butuhJasa) {
            $idMotor = (int) $this->input('id_motor');
            if ($idMotor <= 0 || !$this->pelangganModel->getMotorById($idMotor, $idPelanggan)) {
                $this->renderForm('Motor wajib dipilih dan harus milik Anda.', $_POST);
                return;
            }

            // Parsing format datetime-local HTML5 ('YYYY-MM-DDTHH:MM') dan tolak tanggal lampau.
            $jadwalInput = $this->input('jadwal');
            $jadwalObj   = DateTime::createFromFormat('Y-m-d\TH:i', $jadwalInput);
            if (!$jadwalObj || $jadwalObj < new DateTime()) {
                $this->renderForm('Jadwal servis wajib diisi dan harus di masa depan.', $_POST);
                return;
            }
            $jadwal = $jadwalObj->format('Y-m-d H:i:s');

            $keluhanInput = $this->input('keluhan');
            $keluhan      = $keluhanInput === '' ? null : $keluhanInput;

            // Baca checkbox layanan[] via bacaLayananInput() (line 272).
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

        // Skenario 2 & 3 (butuh sparepart): minimal 1 item sparepart dengan qty > 0.
        if ($butuhSparepart) {
            // Baca input sparepart[id] => jumlah via bacaSparepartInput() (line 290).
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
            // Simpan transaksi secara atomik ke PESANAN + DETAIL_* (file models/PesananModel.php line 75).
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
     * riwayat()
     * Menampilkan daftar seluruh riwayat pesanan milik pelanggan yang sedang login
     * (GET /pesanan/riwayat di file public/index.php line 87).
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
     * detail()
     * Menampilkan detail lengkap satu pesanan milik pelanggan (item jasa, sparepart, catatan mekanik,
     * dan tombol Bayar Sekarang / Lihat Invoice) (GET /pesanan/detail di file public/index.php line 88).
     */
    public function detail(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        $pesanan   = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;

        // Pastikan pesanan ditemukan dan memang milik pelanggan yang login (anti-IDOR).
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

    /**
     * renderForm()
     * Memuat daftar motor milik pelanggan, seluruh layanan, seluruh sparepart, dan profil pelanggan,
     * lalu merender file views/pelanggan/order_form.php line 4.
     */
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

    /**
     * bacaLayananInput()
     * Membaca array checkbox $_POST['layanan'] (atau input tunggal id_layanan) menjadi array int[] unik > 0.
     *
     * @return int[]
     */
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

    /**
     * bacaSparepartInput()
     * Membaca array input kuantitas $_POST['sparepart'][id_sparepart] => jumlah (atau pasangan tunggal),
     * menyaring hanya item dengan id > 0 dan jumlah > 0.
     *
     * @return array<int, int>
     */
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
