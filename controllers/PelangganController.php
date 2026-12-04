<?php
/**
 * ============================================================================
 * FILE: controllers/PelangganController.php
 * DESKRIPSI: Controller Portal Pelanggan (Dashboard, Edit Profil, & CRUD Motor).
 * ============================================================================
 * CARA KERJA:
 * Seluruh method dikunci untuk role 'pelanggan' pada __construct().
 * Menangani 6 rute di file public/index.php line 77 s/d file public/index.php line 82:
 * - dashboard()    : ringkasan profil, jumlah motor, dan daftar pesanan aktif.
 * - profilMotor()  : halaman edit no_hp/alamat_utama dan CRUD unit motor pelanggan.
 * - updateProfil() : simpan pembaruan no_hp dan alamat_utama ke PELANGGAN.
 * - storeMotor()   : tambah motor baru (atau delegasi ke updateMotor jika id_motor > 0).
 * - updateMotor()  : simpan perubahan merk_tipe dan plat_nomor motor milik sendiri.
 * - deleteMotor()  : hapus motor milik sendiri (jika belum dipakai pada pesanan).
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/PelangganModel.php line 33 dan file models/PesananModel.php line 46
 * - Merender View: file views/pelanggan/dashboard.php line 4 dan file views/pelanggan/profil_motor.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Bila nama field POST ('no_hp', 'alamat_utama', 'id_motor', 'merk_tipe', 'plat_nomor')
 *   diubah, wajib ubah juga di file views/pelanggan/profil_motor.php line 35 & file views/pelanggan/profil_motor.php line 49.
 * ============================================================================
 */

// Memuat BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat PelangganModel untuk profil & CRUD motor.
require_once __DIR__ . '/../models/PelangganModel.php';
// Memuat PesananModel untuk daftar pesanan aktif pada dashboard pelanggan.
require_once __DIR__ . '/../models/PesananModel.php';

/**
 * Kelas PelangganController
 * Mengelola dashboard, profil, dan kendaraan milik pelanggan yang login.
 */
class PelangganController extends BaseController
{
    private PelangganModel $pelangganModel;
    private PesananModel $pesananModel;

    /**
     * __construct()
     * Memastikan hanya role 'pelanggan' yang bisa mengakses seluruh aksi controller ini.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_PELANGGAN);
        $this->pelangganModel = new PelangganModel($this->db);
        $this->pesananModel   = new PesananModel($this->db);
    }

    /**
     * dashboard()
     * Menampilkan dashboard pelanggan (GET /pelanggan/dashboard di file public/index.php line 77).
     *
     * CARA KERJA:
     * Mengambil profil, motor, dan riwayat pesanan milik $idPelanggan, lalu menyaring
     * pesanan yang belum 'selesai' atau 'dibatalkan' sebagai $pesananAktifList
     * sebelum dikirim ke file views/pelanggan/dashboard.php line 4.
     */
    public function dashboard(): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $profil      = $this->pelangganModel->findById($idPelanggan);
        $motorList   = $this->pelangganModel->getMotorByPelanggan($idPelanggan);
        $pesananList = $this->pesananModel->getRiwayatByPelanggan($idPelanggan);

        // Saring hanya pesanan yang masih berjalan (bukan selesai dan bukan dibatalkan).
        $pesananAktifList = array_values(array_filter(
            $pesananList,
            static fn(array $p): bool => !in_array($p['status'] ?? '', ['selesai', 'dibatalkan'], true)
        ));

        $this->renderView('pelanggan/dashboard', [
            'pelanggan'        => $profil ?? [],
            'profil'           => $profil ?? [],
            'jumlahMotor'      => count($motorList),
            'motorList'        => $motorList,
            'pesananAktifList' => $pesananAktifList,
            'pesananList'      => $pesananList,
        ]);
    }

    /**
     * profilMotor()
     * Menampilkan halaman profil pelanggan dan kelola daftar motor
     * (GET /pelanggan/profil di file public/index.php line 78).
     * Bila parameter '?edit=ID' dikirim, memverifikasi kepemilikan motor via PelangganModel::getMotorById().
     */
    public function profilMotor(): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $editId      = $this->queryInt('edit');
        $motorEdit   = null;

        if ($editId > 0) {
            // Parameter kedua ($idPelanggan) memastikan pelanggan hanya bisa mengedit motor miliknya sendiri.
            $motorEdit = $this->pelangganModel->getMotorById($editId, $idPelanggan);
            if ($motorEdit === null) {
                $this->setFlash('error', 'Motor tidak ditemukan.');
                $this->redirect('/pelanggan/profil');
            }
        }

        $this->renderView('pelanggan/profil_motor', [
            'profil'    => $this->pelangganModel->findById($idPelanggan) ?? [],
            'motorList' => $this->pelangganModel->getMotorByPelanggan($idPelanggan),
            'motorEdit' => $motorEdit ?? [],
        ]);
    }

    /**
     * updateProfil()
     * Memperbarui no_hp dan alamat_utama pelanggan (POST /pelanggan/profil di file public/index.php line 79).
     */
    public function updateProfil(): void
    {
        $this->requirePost('/pelanggan/profil');

        $noHp   = $this->input('no_hp');
        $alamat = $this->input('alamat_utama');

        if ($alamat === '') {
            $this->setFlash('error', 'Alamat utama wajib diisi.');
            $this->redirect('/pelanggan/profil');
        }

        try {
            // Simpan via PelangganModel::updateProfil() (file models/PelangganModel.php line 98).
            $this->pelangganModel->updateProfil((int) $this->currentProfilId(), $noHp, $alamat);
            $this->setFlash('success', 'Profil berhasil diperbarui.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui profil.'));
        }

        $this->redirect('/pelanggan/profil');
    }

    /**
     * storeMotor()
     * Menambahkan unit motor baru milik pelanggan (POST /pelanggan/motor/store di file public/index.php line 80).
     */
    public function storeMotor(): void
    {
        $this->requirePost('/pelanggan/profil');

        // Jika id_motor terisi, arahkan ke alur pembaruan motor.
        $idMotor = $this->queryInt('id_motor');
        if ($idMotor > 0) {
            $this->updateMotor($idMotor);
            return;
        }

        // Baca dan validasi merk_tipe + format plat nomor via bacaInputMotor() (line 245).
        [$merkTipe, $platNomor, $error] = $this->bacaInputMotor();
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/pelanggan/profil');
        }

        try {
            // Simpan motor baru via PelangganModel::addMotor() (file models/PelangganModel.php line 210).
            $this->pelangganModel->addMotor((int) $this->currentProfilId(), $merkTipe, $platNomor);
            $this->setFlash('success', 'Motor berhasil ditambahkan.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menyimpan motor.'));
        }

        $this->redirect('/pelanggan/profil');
    }

    /**
     * updateMotor()
     * Memperbarui data motor milik pelanggan (POST /pelanggan/motor/update di file public/index.php line 81).
     */
    public function updateMotor(?int $id = null): void
    {
        $this->requirePost('/pelanggan/profil');

        $idMotor     = $id ?? $this->queryInt('id_motor');
        $idPelanggan = (int) $this->currentProfilId();

        // Verifikasi motor ada dan benar milik pelanggan yang sedang login.
        if ($idMotor <= 0 || !$this->pelangganModel->getMotorById($idMotor, $idPelanggan)) {
            $this->setFlash('error', 'Motor tidak ditemukan.');
            $this->redirect('/pelanggan/profil');
        }

        [$merkTipe, $platNomor, $error] = $this->bacaInputMotor();
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/pelanggan/profil?edit=' . $idMotor);
        }

        try {
            $this->pelangganModel->updateMotor($idMotor, $idPelanggan, $merkTipe, $platNomor);
            $this->setFlash('success', 'Data motor berhasil diperbarui.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui motor.'));
        }

        $this->redirect('/pelanggan/profil');
    }

    /**
     * deleteMotor()
     * Menghapus motor milik pelanggan (POST /pelanggan/motor/delete di file public/index.php line 82).
     * Jika motor sudah terhubung dengan transaksi PESANAN, akan ditolak dengan pesan ramah.
     */
    public function deleteMotor(?int $id = null): void
    {
        $this->requirePost('/pelanggan/profil');

        $idMotor     = $id ?? $this->queryInt('id_motor');
        $idPelanggan = (int) $this->currentProfilId();

        if ($idMotor <= 0 || !$this->pelangganModel->getMotorById($idMotor, $idPelanggan)) {
            $this->setFlash('error', 'Motor tidak ditemukan.');
            $this->redirect('/pelanggan/profil');
        }

        try {
            $this->pelangganModel->deleteMotor($idMotor, $idPelanggan);
            $this->setFlash('success', 'Motor berhasil dihapus.');
        } catch (RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal menghapus motor.'));
        }

        $this->redirect('/pelanggan/profil');
    }

    /**
     * bacaInputMotor()
     * Membaca input merk_tipe (atau gabungan 'merk' + 'tipe') dan plat_nomor, lalu memvalidasi
     * pola plat nomor Indonesia (1-2 huruf depan, 1-4 angka tengah, 0-3 huruf belakang).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: storeMotor() (line 146) dan updateMotor() (line 181).
     *
     * @return array{0: string, 1: string, 2: ?string} [merk_tipe, plat_nomor, pesan_error_atau_null]
     */
    private function bacaInputMotor(): array
    {
        $merkTipe = $this->input('merk_tipe');
        if ($merkTipe === '') {
            $merk     = $this->input('merk');
            $tipe     = $this->input('tipe');
            $merkTipe = trim($merk . ' ' . $tipe);
        }

        // Bersihkan spasi ganda dan jadikan huruf kapital.
        $platRaw     = $this->input('plat_nomor');
        $platNomor   = strtoupper(preg_replace('/\s+/', ' ', $platRaw));
        // Hilangkan spasi untuk memeriksa pola kode wilayah + nomor + seri huruf.
        $platCompact = str_replace(' ', '', $platNomor);

        if ($merkTipe === '') {
            return [$merkTipe, $platNomor, 'Merk & tipe motor wajib diisi.'];
        }
        if (!preg_match('/^[A-Z]{1,2}[0-9]{1,4}[A-Z]{0,3}$/', $platCompact)) {
            return [$merkTipe, $platNomor, 'Format plat nomor tidak valid (contoh: B 1234 ABC).'];
        }

        return [$merkTipe, $platNomor, null];
    }
}
