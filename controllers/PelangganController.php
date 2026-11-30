<?php
/**
 * ====================================================================
 *  PelangganController.php  —  DASHBOARD, PROFIL, CRUD MOTOR
 * ====================================================================
 *  Model yang dipakai : PelangganModel, PesananModel
 *  Role yang boleh    : pelanggan
 *
 *  Method & route (ASUMSI):
 *   - dashboard()          GET  /pelanggan/dashboard
 *   - updateProfil()       POST /pelanggan/profil
 *   - formMotor($id=null)  GET  /pelanggan/motor/form        (tambah)
 *                          GET  /pelanggan/motor/edit/{id}   (ubah)
 *   - storeMotor()         POST /pelanggan/motor/store
 *   - updateMotor($id)     POST /pelanggan/motor/update/{id}
 *   - deleteMotor($id)     POST /pelanggan/motor/delete/{id}
 *
 *  Variabel ke View:
 *   - pelanggan/dashboard  : $profil, $motorList, $pesananList, $success, $error
 *   - pelanggan/form_motor : $motor (array|null), $mode ('tambah'|'ubah'), $error
 *
 *  Field form motor: plat_nomor, merk, tipe, tahun
 *  (ASUMSI nama kolom tabel MOTOR — cocokkan dengan tim DB).
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat model profil pelanggan + motor.
require_once __DIR__ . '/../models/PelangganModel.php';
// Muat model pesanan (dipakai untuk riwayat pesanan di dashboard).
require_once __DIR__ . '/../models/PesananModel.php';

class PelangganController extends BaseController
{
    // Penampung objek model.
    private $pelangganModel;
    private $pesananModel;

    /**
     * Constructor: jalan setiap kali controller ini dibuat.
     */
    public function __construct()
    {
        // Pasang "satpam": hanya role pelanggan yang boleh lewat.
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_PELANGGAN);
        // Buat objek model.
        $this->pelangganModel = new PelangganModel();
        $this->pesananModel   = new PesananModel();
    }

    // ================================================================
    //  DASHBOARD & PROFIL
    // ================================================================

    /**
     * dashboard(): halaman utama pelanggan (profil + daftar motor + riwayat pesanan).
     */
    public function dashboard(): void
    {
        // Ambil ID pelanggan dari session (diisi saat login: AuthController.php line 70).
        // ↳ currentProfilId : lihat BaseController.php line 230
        $idPelanggan = $this->currentProfilId();

        // Kirim semua data yang dibutuhkan View. Query ada di model, bukan di sini.
        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('pelanggan/dashboard', [
            // Data profil: no_hp, alamat_utama, nama, email.  ↳ models/PelangganModel.php -> getProfil($idPelanggan)
            'profil'      => $this->pelangganModel->getProfil($idPelanggan),
            // Semua motor milik pelanggan ini.  ↳ models/PelangganModel.php -> getMotorByPelanggan($idPelanggan)
            'motorList'   => $this->pelangganModel->getMotorByPelanggan($idPelanggan),
            // Riwayat pesanan milik pelanggan ini (terbaru di atas).  ↳ models/PesananModel.php -> getByPelanggan($idPelanggan)
            'pesananList' => $this->pesananModel->getByPelanggan($idPelanggan),
        ]);
    }

    /**
     * updateProfil(): ubah no_hp dan alamat_utama.
     */
    public function updateProfil(): void
    {
        // Hanya POST; kalau bukan, balik ke dashboard.
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/pelanggan/dashboard');

        // Ambil isian form.
        $noHp   = $this->input('no_hp');
        $alamat = $this->input('alamat_utama');

        // Validasi no HP: 8-15 karakter angka / tanda +.
        if (!preg_match('/^[0-9+]{8,15}$/', $noHp)) {
            // Simpan error ke flash lalu kembali ke dashboard (View menampilkan $error).
            $this->setFlash('error', 'No HP harus 8-15 digit angka.');
            $this->redirect('/pelanggan/dashboard');
        }
        // Validasi alamat wajib diisi.
        if ($alamat === '') {
            $this->setFlash('error', 'Alamat utama wajib diisi.');
            $this->redirect('/pelanggan/dashboard');
        }

        // Simpan perubahan lewat model. Return: true kalau berhasil.
        // ↳ models/PelangganModel.php -> updateProfil($idPelanggan, ['no_hp'=>..., 'alamat_utama'=>...]) : bool
        $this->pelangganModel->updateProfil($this->currentProfilId(), [
            'no_hp'        => $noHp,
            'alamat_utama' => $alamat,
        ]);

        // Beri tahu user dan kembali ke dashboard.
        $this->setFlash('success', 'Profil berhasil diperbarui.');
        $this->redirect('/pelanggan/dashboard');
    }

    // ================================================================
    //  CRUD MOTOR
    // ================================================================

    /**
     * formMotor(): menampilkan form tambah (tanpa $id) atau ubah (dengan $id) motor.
     */
    public function formMotor(?int $id = null): void
    {
        // Default: mode tambah, belum ada data motor.
        $motor = null;
        $mode  = 'tambah';

        // Kalau ada $id berarti mode ubah.
        if ($id !== null) {
            // Ambil motor, TAPI hanya kalau milik pelanggan yang login (cegah akses motor orang lain).
            // ↳ models/PelangganModel.php -> getMotorById($idMotor, $idPelanggan) : array|null
            $motor = $this->pelangganModel->getMotorById($id, $this->currentProfilId());
            // Kalau tidak ditemukan / bukan miliknya, tolak.
            if (!$motor) {
                $this->setFlash('error', 'Motor tidak ditemukan.');
                $this->redirect('/pelanggan/dashboard');
            }
            // Ganti mode jadi ubah.
            $mode = 'ubah';
        }

        // Tampilkan form.
        $this->renderView('pelanggan/form_motor', ['motor' => $motor, 'mode' => $mode]);
    }

    /**
     * storeMotor(): menyimpan motor baru.
     */
    public function storeMotor(): void
    {
        // Hanya POST.
        $this->requirePost('/pelanggan/dashboard');

        // Baca & validasi input (method private di bagian bawah file ini).
        // ↳ bacaInputMotor : lihat PelangganController.php line 280
        [$data, $error] = $this->bacaInputMotor();

        // Validasi UNIK plat nomor: cek ke database apakah plat sudah dipakai.
        // ↳ models/PelangganModel.php -> platExists($plat, $kecualiIdMotor = null) : bool
        if ($error === null && $this->pelangganModel->platExists($data['plat_nomor'])) {
            $error = 'Plat nomor ' . $data['plat_nomor'] . ' sudah terdaftar.';
        }

        // Kalau ada error, tampilkan form lagi dengan isian yang tadi.
        if ($error !== null) {
            $this->renderView('pelanggan/form_motor', ['motor' => $data, 'mode' => 'tambah', 'error' => $error]);
            return;
        }

        // Tambahkan pemilik motor = pelanggan yang login.
        $data['id_pelanggan'] = $this->currentProfilId();

        try {
            // Simpan lewat model. Return: id_motor baru.
            // ↳ models/PelangganModel.php -> createMotor($data) : int
            $this->pelangganModel->createMotor($data);
        } catch (PDOException $e) {
            // Pengaman kedua: kalau dua orang submit plat sama bersamaan, UNIQUE di database yang menolak.
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->renderView('pelanggan/form_motor', [
                'motor' => $data,
                'mode'  => 'tambah',
                'error' => $this->dbErrorMessage($e, 'Gagal menyimpan motor.'),
            ]);
            return;
        }

        // Berhasil.
        $this->setFlash('success', 'Motor berhasil ditambahkan.');
        $this->redirect('/pelanggan/dashboard');
    }

    /**
     * updateMotor(): menyimpan perubahan motor.
     */
    public function updateMotor(int $id): void
    {
        // Hanya POST.
        $this->requirePost('/pelanggan/dashboard');
        // Pastikan motor ini memang milik pelanggan yang login.
        $idPelanggan = $this->currentProfilId();
        if (!$this->pelangganModel->getMotorById($id, $idPelanggan)) {
            $this->setFlash('error', 'Motor tidak ditemukan.');
            $this->redirect('/pelanggan/dashboard');
        }

        // Baca & validasi input.
        [$data, $error] = $this->bacaInputMotor();

        // Cek plat unik, tapi ABAIKAN motor ini sendiri (argumen kedua) supaya plat lama tidak dianggap kembar.
        if ($error === null && $this->pelangganModel->platExists($data['plat_nomor'], $id)) {
            $error = 'Plat nomor ' . $data['plat_nomor'] . ' sudah dipakai motor lain.';
        }

        // Ada error -> tampilkan form ubah lagi. id_motor disertakan supaya form tahu motor mana.
        if ($error !== null) {
            $data['id_motor'] = $id;
            $this->renderView('pelanggan/form_motor', ['motor' => $data, 'mode' => 'ubah', 'error' => $error]);
            return;
        }

        try {
            // Simpan perubahan. Return: bool.
            // ↳ models/PelangganModel.php -> updateMotor($idMotor, $idPelanggan, $data) : bool
            $this->pelangganModel->updateMotor($id, $idPelanggan, $data);
        } catch (PDOException $e) {
            $data['id_motor'] = $id;
            $this->renderView('pelanggan/form_motor', [
                'motor' => $data,
                'mode'  => 'ubah',
                'error' => $this->dbErrorMessage($e, 'Gagal memperbarui motor.'),
            ]);
            return;
        }

        $this->setFlash('success', 'Data motor berhasil diperbarui.');
        $this->redirect('/pelanggan/dashboard');
    }

    /**
     * deleteMotor(): menghapus motor.
     * Kalau motor sudah pernah dipakai di pesanan, database menolak (foreign key) -> pesan ramah.
     */
    public function deleteMotor(int $id): void
    {
        // Hanya POST (hapus tidak boleh lewat link biasa).
        $this->requirePost('/pelanggan/dashboard');
        $idPelanggan = $this->currentProfilId();

        // Pastikan milik sendiri.
        if (!$this->pelangganModel->getMotorById($id, $idPelanggan)) {
            $this->setFlash('error', 'Motor tidak ditemukan.');
            $this->redirect('/pelanggan/dashboard');
        }

        try {
            // ↳ models/PelangganModel.php -> deleteMotor($idMotor, $idPelanggan) : bool
            $this->pelangganModel->deleteMotor($id, $idPelanggan);
            $this->setFlash('success', 'Motor berhasil dihapus.');
        } catch (PDOException $e) {
            // Biasanya karena motor masih tercatat di tabel PESANAN (kode 1451).
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus motor.'));
        }

        $this->redirect('/pelanggan/dashboard');
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * bacaInputMotor(): membaca + membersihkan + memvalidasi isian form motor.
     * Dipakai oleh storeMotor (line 149) dan updateMotor (line 196).
     *
     * Return: array 2 elemen [$data, $error]
     *   $data  = data bersih siap disimpan
     *   $error = string pesan error, atau null kalau valid
     */
    private function bacaInputMotor(): array
    {
        // Ambil plat, ubah ke HURUF BESAR, lalu buang SEMUA spasi.
        // Alasannya: "b 1234 abc" dan "B1234ABC" harus dianggap plat yang sama saat cek unik.
        $plat = preg_replace('/\s+/', '', strtoupper($this->input('plat_nomor')));
        // Ambil merk, tipe, tahun.
        $merk  = $this->input('merk');
        $tipe  = $this->input('tipe');
        $tahun = (int)$this->input('tahun');

        // Susun data (dikembalikan ke form juga kalau terjadi error).
        $data = ['plat_nomor' => $plat, 'merk' => $merk, 'tipe' => $tipe, 'tahun' => $tahun];

        // Format plat Indonesia: 1-2 huruf, 1-4 angka, 0-3 huruf (contoh B1234ABC, AB123C).
        if (!preg_match('/^[A-Z]{1,2}[0-9]{1,4}[A-Z]{0,3}$/', $plat)) {
            return [$data, 'Format plat nomor tidak valid (contoh: B 1234 ABC).'];
        }
        // Merk wajib diisi.
        if ($merk === '') {
            return [$data, 'Merk motor wajib diisi.'];
        }
        // Tipe wajib diisi.
        if ($tipe === '') {
            return [$data, 'Tipe motor wajib diisi.'];
        }
        // Tahun masuk akal: 1980 sampai tahun depan.
        if ($tahun < 1980 || $tahun > ((int)date('Y') + 1)) {
            return [$data, 'Tahun motor tidak valid.'];
        }

        // Semua valid -> error = null.
        return [$data, null];
    }
}