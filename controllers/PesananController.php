<?php
/**
 * ====================================================================
 *  PesananController.php  —  INTI TRANSAKSI (BUAT PESANAN)
 * ====================================================================
 *  Model yang dipakai : PesananModel, KatalogModel, PelangganModel
 *  Role yang boleh    : pelanggan
 *
 *  Method & route (ASUMSI):
 *   - create()        GET  /pesanan/create
 *   - store()         POST /pesanan/store
 *   - detail($id)     GET  /pesanan/detail/{id}
 *
 *  3 SKENARIO ORDER (nilai field form "jenis_order"):
 *   +----------------+----------+--------+-------+---------+------------+
 *   | jenis_order    | id_motor | jadwal | keluhan| layanan | sparepart  |
 *   +----------------+----------+--------+-------+---------+------------+
 *   | jasa           | WAJIB    | WAJIB  | boleh | WAJIB   | diabaikan  |
 *   | jasa_sparepart | WAJIB    | WAJIB  | boleh | WAJIB   | WAJIB      |
 *   | sparepart      | NULL     | NULL   | NULL  | -       | WAJIB      |
 *   +----------------+----------+--------+-------+---------+------------+
 *   id_mekanik SELALU null saat order dibuat (diisi Mitra nanti:
 *   MitraController.php line 140, method assignMekanik).
 *
 *  FORMAT INPUT FORM (koordinasi dengan tim View!):
 *   - jenis_order : 'jasa' | 'jasa_sparepart' | 'sparepart'
 *   - id_motor    : angka
 *   - jadwal      : <input type="datetime-local">  (format 2026-12-01T09:30)
 *   - keluhan     : teks bebas (opsional)
 *   - layanan[]   : array ID layanan            -> name="layanan[]" value="{id_layanan}"
 *   - sparepart[ID] : jumlah per sparepart      -> name="sparepart[{id_sparepart}]" value="2"
 *
 *  Variabel ke View:
 *   - pesanan/form   : $motorList, $layananList, $sparepartList, $old, $error
 *   - pesanan/detail : $pesanan (berisi juga key 'layanan' dan 'sparepart'), $error
 *
 *  PENTING (sesuai catatan tim):
 *   - TIDAK ada query SQL di sini.
 *   - Stok & estimasi_biaya TIDAK dihitung di sini; Trigger database yang
 *     mengurangi stok dan mengisi PESANAN.estimasi_biaya. Controller hanya
 *     mengirim subtotal = jumlah * harga_satuan.
 *   - Kalau stok habis, Trigger melempar error -> ditangkap di store()
 *     lalu diubah jadi pesan yang jelas oleh BaseController.php line 343.
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat tiga model yang dibutuhkan.
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/KatalogModel.php';
require_once __DIR__ . '/../models/PelangganModel.php';

class PesananController extends BaseController
{
    // Penampung objek model.
    private $pesananModel;
    private $katalogModel;
    private $pelangganModel;

    /**
     * Constructor: batasi akses + siapkan model.
     */
    public function __construct()
    {
        // Hanya pelanggan yang boleh membuat pesanan.
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_PELANGGAN);
        $this->pesananModel   = new PesananModel();
        $this->katalogModel   = new KatalogModel();
        $this->pelangganModel = new PelangganModel();
    }

    /**
     * create(): menampilkan form pesanan kosong.
     */
    public function create(): void
    {
        // Pakai helper renderForm (di bawah) supaya tampilan form sama di create() dan saat error di store().
        // ↳ renderForm : lihat PesananController.php line 276
        $this->renderForm();
    }

    /**
     * store(): memproses form pesanan. INI METHOD PALING PENTING di controller.
     * Alur: tentukan skenario -> validasi -> susun data -> panggil model -> tangkap error trigger.
     */
    public function store(): void
    {
        // Hanya POST.
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/pesanan/create');

        // ID pelanggan pemilik pesanan (dari session).
        $idPelanggan = $this->currentProfilId();
        // Jenis order yang dipilih user.
        $jenisOrder = $this->input('jenis_order');

        // Whitelist jenis order; selain 3 ini ditolak.
        if (!in_array($jenisOrder, ['jasa', 'jasa_sparepart', 'sparepart'], true)) {
            $this->renderForm('Jenis order tidak valid.', $_POST);
            return;
        }

        // Dua penanda skenario (lebih mudah dibaca daripada if berulang):
        // $butuhJasa     = true untuk 'jasa' dan 'jasa_sparepart'
        // $butuhSparepart = true untuk 'jasa_sparepart' dan 'sparepart'
        $butuhJasa      = in_array($jenisOrder, ['jasa', 'jasa_sparepart'], true);
        $butuhSparepart = in_array($jenisOrder, ['jasa_sparepart', 'sparepart'], true);

        // Nilai awal = skenario "hanya sparepart": semua field jasa di-NULL-kan.
        $idMotor = null;
        $jadwal  = null;
        $keluhan = null;
        // Array layanan & sparepart yang nanti dikirim ke model.
        $layananList   = [];
        $sparepartList = [];

        // ------------------------------------------------------------
        //  BAGIAN JASA  (skenario 'jasa' dan 'jasa_sparepart')
        // ------------------------------------------------------------
        if ($butuhJasa) {
            // Ambil id_motor dari form.
            $idMotor = (int)$this->input('id_motor');
            // Wajib dipilih.
            if ($idMotor <= 0) {
                $this->renderForm('Motor wajib dipilih untuk order jasa.', $_POST);
                return;
            }
            // Pastikan motor ini MILIK pelanggan yang login (cegah pesan servis untuk motor orang lain).
            // ↳ models/PelangganModel.php -> getMotorById($idMotor, $idPelanggan) : array|null
            if (!$this->pelangganModel->getMotorById($idMotor, $idPelanggan)) {
                $this->renderForm('Motor tidak ditemukan.', $_POST);
                return;
            }

            // Jadwal servis wajib diisi.
            $jadwalInput = $this->input('jadwal');
            // Ubah teks datetime-local (2026-12-01T09:30) jadi objek DateTime; false kalau format salah.
            $jadwalObj = DateTime::createFromFormat('Y-m-d\TH:i', $jadwalInput);
            // Tolak kalau format salah atau waktunya sudah lewat.
            if (!$jadwalObj || $jadwalObj < new DateTime()) {
                $this->renderForm('Jadwal wajib diisi dan harus di masa depan.', $_POST);
                return;
            }
            // Ubah ke format DATETIME MySQL: 2026-12-01 09:30:00.
            $jadwal = $jadwalObj->format('Y-m-d H:i:s');

            // Keluhan boleh kosong; kalau kosong simpan NULL.
            $keluhanInput = $this->input('keluhan');
            $keluhan = ($keluhanInput === '') ? null : $keluhanInput;

            // Baca array layanan dari form (method private di bawah).
            // ↳ bacaLayananInput : lihat PesananController.php line 301
            $idLayananList = $this->bacaLayananInput();
            // Order jasa wajib punya minimal 1 layanan.
            if (empty($idLayananList)) {
                $this->renderForm('Pilih minimal 1 layanan.', $_POST);
                return;
            }
            // Cek tiap layanan benar-benar ada di katalog, lalu susun array untuk model.
            foreach ($idLayananList as $idLayanan) {
                // ↳ models/KatalogModel.php -> getLayananById($idLayanan) : array|null (null jika tidak ada/nonaktif)
                if (!$this->katalogModel->getLayananById($idLayanan)) {
                    $this->renderForm('Ada layanan yang tidak tersedia.', $_POST);
                    return;
                }
                // Format array layanan yang dikirim ke model: [['id_layanan' => 3], ['id_layanan' => 5]].
                $layananList[] = ['id_layanan' => $idLayanan];
            }
        }

        // ------------------------------------------------------------
        //  BAGIAN SPAREPART  (skenario 'jasa_sparepart' dan 'sparepart')
        // ------------------------------------------------------------
        if ($butuhSparepart) {
            // Baca array sparepart dari form: [id_sparepart => jumlah].
            // ↳ bacaSparepartInput : lihat PesananController.php line 321
            $sparepartInput = $this->bacaSparepartInput();
            // Wajib minimal 1 sparepart.
            if (empty($sparepartInput)) {
                $this->renderForm('Pilih minimal 1 sparepart.', $_POST);
                return;
            }
            // Untuk setiap sparepart: ambil HARGA dari database (bukan dari form!) lalu hitung subtotal.
            foreach ($sparepartInput as $idSparepart => $jumlah) {
                // ↳ models/KatalogModel.php -> getSparepartById($idSparepart) : array|null
                $sp = $this->katalogModel->getSparepartById($idSparepart);
                if (!$sp) {
                    $this->renderForm('Ada sparepart yang tidak ditemukan.', $_POST);
                    return;
                }
                // Harga satuan diambil dari katalog supaya user tidak bisa memalsukan harga lewat form.
                $hargaSatuan = (float)$sp['harga_satuan'];
                // RUMUS dari catatan tim: subtotal = jumlah * harga_satuan.
                // (Pengurangan stok & total estimasi_biaya diurus Trigger database, bukan di sini.)
                $sparepartList[] = [
                    'id_sparepart' => $idSparepart,
                    'jumlah'       => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal'     => $jumlah * $hargaSatuan,
                ];
            }
        }

        // ------------------------------------------------------------
        //  SUSUN DATA PESANAN & SIMPAN
        // ------------------------------------------------------------
        // Data baris tabel PESANAN. Untuk skenario 'sparepart', id_motor/jadwal/keluhan = null.
        $dataPesanan = [
            'id_pelanggan' => $idPelanggan,
            'id_motor'     => $idMotor,
            // Mekanik SELALU null di awal; dipilih mitra nanti (MitraController.php line 140).
            'id_mekanik'   => null,
            'keluhan'      => $keluhan,
            'jadwal'       => $jadwal,
            // Status awal; MitraController.php line 62 (index) menampilkan semua yang berstatus ini.
            'status'       => self::STATUS_MENUNGGU,
        ];

        try {
            // Model menyimpan PESANAN + detail layanan + detail sparepart dalam SATU transaksi.
            // Saat detail sparepart masuk, Trigger database akan: (1) mengurangi stok, (2) mengisi estimasi_biaya.
            // Kalau stok kurang, Trigger melempar error (SIGNAL) dan SEMUA insert dibatalkan (rollback).
            // Return: id_pesanan baru.
            // ↳ models/PesananModel.php -> createPesanan($dataPesanan, $layananList, $sparepartList) : int
            $idPesanan = $this->pesananModel->createPesanan($dataPesanan, $layananList, $sparepartList);
        } catch (PDOException $e) {
            // Error dari database (termasuk "stok habis" dari trigger) -> ubah jadi pesan jelas lalu tampilkan di form.
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->renderForm($this->dbErrorMessage($e, 'Pesanan gagal disimpan. Silakan coba lagi.'), $_POST);
            return;
        } catch (Exception $e) {
            // Error non-database lain; catat di log server, tampilkan pesan umum ke user.
            error_log('[PESANAN] ' . $e->getMessage());
            $this->renderForm('Terjadi kesalahan. Silakan coba lagi.', $_POST);
            return;
        }

        // Sukses: pesan + arahkan ke halaman detail pesanan yang baru dibuat.
        $this->setFlash('success', 'Pesanan berhasil dibuat dan menunggu konfirmasi mitra.');
        $this->redirect('/pesanan/detail/' . $idPesanan);
    }

    /**
     * detail(): menampilkan satu pesanan lengkap (layanan, sparepart, status, biaya).
     */
    public function detail(int $idPesanan): void
    {
        // Ambil pesanan beserta daftar layanan & sparepart-nya.
        // ↳ models/PesananModel.php -> getDetailPesanan($idPesanan) : array|null
        //    (array pesanan + key 'layanan' => [...] + key 'sparepart' => [...])
        $pesanan = $this->pesananModel->getDetailPesanan($idPesanan);

        // Tolak kalau tidak ada ATAU bukan milik pelanggan yang login.
        if (!$pesanan || (int)$pesanan['id_pelanggan'] !== $this->currentProfilId()) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pelanggan/dashboard');
        }

        // Tampilkan halaman detail. Tombol bayar di View mengarah ke PembayaranController.php line 56 (tagihan).
        $this->renderView('pesanan/detail', ['pesanan' => $pesanan]);
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * renderForm(): menampilkan form pesanan (kosong atau berisi error + isian lama).
     * Dipakai oleh create() (line 77) dan berkali-kali di store() (line 88).
     *
     * @param string $error pesan error ('' = tidak ada error)
     * @param array  $old   isian form sebelumnya, supaya user tidak mengetik ulang
     */
    private function renderForm(string $error = '', array $old = []): void
    {
        // Data untuk dropdown/checkbox di form.
        $data = [
            // Motor milik pelanggan ini.  ↳ models/PelangganModel.php -> getMotorByPelanggan($idPelanggan)
            'motorList'     => $this->pelangganModel->getMotorByPelanggan($this->currentProfilId()),
            // Daftar layanan aktif.       ↳ models/KatalogModel.php -> getLayananAktif()
            'layananList'   => $this->katalogModel->getLayananAktif(),
            // Daftar sparepart (ada kolom stok untuk info, bukan untuk dihitung di sini).  ↳ models/KatalogModel.php -> getSparepartAktif()
            'sparepartList' => $this->katalogModel->getSparepartAktif(),
            // Isian lama.
            'old'           => $old,
        ];
        // Kirim $error hanya kalau ada isinya (kalau kosong, $error dari flash tetap bisa tampil).
        if ($error !== '') {
            $data['error'] = $error;
        }
        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('pesanan/form', $data);
    }

    /**
     * bacaLayananInput(): mengambil $_POST['layanan'] (array ID) dan membersihkannya.
     * Return: array integer unik, contoh [1, 4, 7]
     */
    private function bacaLayananInput(): array
    {
        // Kalau tidak ada / bukan array, kembalikan array kosong.
        if (!isset($_POST['layanan']) || !is_array($_POST['layanan'])) {
            return [];
        }
        // array_map('intval') ubah semua ke integer, array_filter buang 0/negatif,
        // array_unique buang duplikat, array_values merapikan indeks.
        $ids = array_map('intval', $_POST['layanan']);
        $ids = array_filter($ids, function ($id) {
            return $id > 0;
        });
        return array_values(array_unique($ids));
    }

    /**
     * bacaSparepartInput(): mengambil $_POST['sparepart'] berbentuk [id_sparepart => jumlah].
     * Hanya item dengan jumlah >= 1 yang dipakai.
     * Return: contoh [12 => 2, 15 => 1]
     */
    private function bacaSparepartInput(): array
    {
        // Penampung hasil.
        $hasil = [];
        // Ambil input mentah, pastikan array.
        $mentah = (isset($_POST['sparepart']) && is_array($_POST['sparepart'])) ? $_POST['sparepart'] : [];
        // Telusuri tiap pasangan id => jumlah.
        foreach ($mentah as $idSparepart => $jumlah) {
            // Paksa jadi integer.
            $idSparepart = (int)$idSparepart;
            $jumlah      = (int)$jumlah;
            // Hanya simpan yang valid (id > 0 dan jumlah > 0); jumlah 0 dianggap "tidak dipilih".
            if ($idSparepart > 0 && $jumlah > 0) {
                $hasil[$idSparepart] = $jumlah;
            }
        }
        return $hasil;
    }
}