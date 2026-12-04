<?php
/**
 * ====================================================================
 *  PelangganController.php  —  DASHBOARD, PROFIL, CRUD MOTOR
 * ====================================================================
 *  Model yang dipakai : PelangganModel, PesananModel
 *  Role yang boleh    : pelanggan
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PelangganModel.php';
require_once __DIR__ . '/../models/PesananModel.php';

class PelangganController extends BaseController
{
    private PelangganModel $pelangganModel;
    private PesananModel $pesananModel;

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_PELANGGAN);
        $this->pelangganModel = new PelangganModel($this->db);
        $this->pesananModel   = new PesananModel($this->db);
    }

    /**
     * dashboard(): halaman utama pelanggan (ringkasan profil, motor, dan pesanan aktif).
     */
    public function dashboard(): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $profil      = $this->pelangganModel->findById($idPelanggan);
        $motorList   = $this->pelangganModel->getMotorByPelanggan($idPelanggan);
        $pesananList = $this->pesananModel->getRiwayatByPelanggan($idPelanggan);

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
     * profilMotor(): halaman edit profil pelanggan + kelola daftar motor.
     */
    public function profilMotor(): void
    {
        $idPelanggan = (int) $this->currentProfilId();
        $editId      = $this->queryInt('edit');
        $motorEdit   = null;

        if ($editId > 0) {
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
     * updateProfil(): ubah no_hp dan alamat_utama pelanggan.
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
     * storeMotor(): menyimpan unit motor baru (atau update jika id_motor terisi).
     */
    public function storeMotor(): void
    {
        $this->requirePost('/pelanggan/profil');

        $idMotor = $this->queryInt('id_motor');
        if ($idMotor > 0) {
            $this->updateMotor($idMotor);
            return;
        }

        [$merkTipe, $platNomor, $error] = $this->bacaInputMotor();
        if ($error !== null) {
            $this->setFlash('error', $error);
            $this->redirect('/pelanggan/profil');
        }

        try {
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
     * updateMotor(): menyimpan perubahan unit motor milik pelanggan.
     */
    public function updateMotor(?int $id = null): void
    {
        $this->requirePost('/pelanggan/profil');

        $idMotor     = $id ?? $this->queryInt('id_motor');
        $idPelanggan = (int) $this->currentProfilId();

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
     * deleteMotor(): menghapus unit motor milik pelanggan.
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
     * bacaInputMotor(): membaca field merk_tipe dan plat_nomor (sesuai kolom DB MOTOR).
     *
     * @return array{0: string, 1: string, 2: ?string}
     */
    private function bacaInputMotor(): array
    {
        $merkTipe = $this->input('merk_tipe');
        if ($merkTipe === '') {
            $merk     = $this->input('merk');
            $tipe     = $this->input('tipe');
            $merkTipe = trim($merk . ' ' . $tipe);
        }

        $platRaw   = $this->input('plat_nomor');
        $platNomor = strtoupper(preg_replace('/\s+/', ' ', $platRaw));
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
