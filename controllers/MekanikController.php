<?php
/**
 * ====================================================================
 *  MekanikController.php  —  DASHBOARD, STATUS & PROGRES TUGAS MEKANIK
 * ====================================================================
 *  Model yang dipakai : PesananModel, MitraMekanikModel
 *  Role yang boleh    : mekanik
 * ====================================================================
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';

class MekanikController extends BaseController
{
    private PesananModel $pesananModel;
    private MitraMekanikModel $mitraMekanikModel;

    private array $alurStatus = [
        self::STATUS_DITERIMA   => self::STATUS_MENUJU,
        self::STATUS_MENUJU     => self::STATUS_DIKERJAKAN,
        self::STATUS_DIKERJAKAN => self::STATUS_SELESAI,
    ];

    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_MEKANIK);
        $this->pesananModel      = new PesananModel($this->db);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
    }

    /**
     * dashboard(): daftar tugas dan status ketersediaan mekanik.
     */
    public function dashboard(): void
    {
        $idMekanik  = (int) $this->currentProfilId();
        $mekanik    = $this->mitraMekanikModel->getMekanikById($idMekanik);
        $semuaTugas = $this->pesananModel->getByMekanik($idMekanik);

        $tugasAktif = array_values(array_filter(
            $semuaTugas,
            static fn(array $t): bool => in_array(
                $t['status'] ?? '',
                ['diterima_mitra', 'mekanik_menuju', 'dikerjakan'],
                true
            )
        ));

        $this->renderView('mekanik/dashboard', [
            'statusMekanik' => $mekanik['status_ketersediaan'] ?? '',
            'tugasHariIni'  => $tugasAktif,
            'tugasList'     => $tugasAktif,
            'mekanik'       => $mekanik ?? [],
        ]);
    }

    /**
     * updateKetersediaan(): ubah status ketersediaan mekanik ('tersedia', 'bertugas', 'nonaktif').
     */
    public function updateKetersediaan(): void
    {
        $this->requirePost('/mekanik/dashboard');

        $idMekanik = (int) $this->currentProfilId();
        $status    = $this->input('status');

        try {
            $this->mitraMekanikModel->updateStatusMekanik($idMekanik, $status);
            $this->setFlash('success', 'Status ketersediaan diperbarui menjadi: ' . $status . '.');
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui status ketersediaan.'));
        }

        $this->redirect('/mekanik/dashboard');
    }

    /**
     * detailTugas(): detail satu tugas + form update progres.
     */
    public function detailTugas(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        if ($idPesanan <= 0) {
            $this->redirect('/mekanik/dashboard');
        }

        $pesanan          = $this->ambilTugasMilikSendiri($idPesanan);
        $statusBerikutnya = $this->alurStatus[$pesanan['status']] ?? null;

        $this->renderView('mekanik/detail_tugas', [
            'tugas'            => $pesanan,
            'pesanan'          => $pesanan,
            'statusBerikutnya' => $statusBerikutnya,
        ]);
    }

    /**
     * updateProgres(): maju ke status lapangan berikutnya + simpan catatan.
     */
    public function updateProgres(?int $idPesanan = null): void
    {
        $this->requirePost('/mekanik/dashboard');

        $idPesanan = $idPesanan ?? $this->queryInt('id_pesanan');
        $pesanan   = $this->ambilTugasMilikSendiri($idPesanan);

        $statusSekarang = $pesanan['status'];
        $statusBaru     = $this->input('status_baru');
        if ($statusBaru === '') {
            $statusBaru = $this->input('status');
        }
        $statusSah = $this->alurStatus[$statusSekarang] ?? null;

        if ($statusSah === null || $statusBaru !== $statusSah) {
            $this->setFlash('error', 'Perubahan status tidak valid. Urutannya: mekanik_menuju -> dikerjakan -> selesai.');
            $this->redirect('/mekanik/tugas?id=' . $idPesanan);
        }

        $catatan = $this->input('catatan_mekanik');
        $catatan = $catatan === '' ? null : $catatan;

        if ($statusBaru === self::STATUS_SELESAI && $catatan === null) {
            $this->setFlash('error', 'Catatan mekanik wajib diisi saat menyelesaikan pekerjaan.');
            $this->redirect('/mekanik/tugas?id=' . $idPesanan);
        }

        try {
            $this->pesananModel->updateStatus($idPesanan, $statusBaru, $catatan);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/mekanik/tugas?id=' . $idPesanan);
        } catch (PDOException $e) {
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui progres.'));
            $this->redirect('/mekanik/tugas?id=' . $idPesanan);
        }

        if ($statusBaru === self::STATUS_SELESAI) {
            $this->setFlash('success', 'Pekerjaan selesai. Status Anda kembali tersedia.');
            $this->redirect('/mekanik/dashboard');
        }

        $this->setFlash('success', 'Status pesanan diperbarui menjadi: ' . $statusBaru . '.');
        $this->redirect('/mekanik/tugas?id=' . $idPesanan);
    }

    private function ambilTugasMilikSendiri(int $idPesanan): array
    {
        $pesanan = $idPesanan > 0 ? $this->pesananModel->getById($idPesanan) : null;

        if (!$pesanan || (int) $pesanan['id_mekanik'] !== (int) $this->currentProfilId()) {
            $this->setFlash('error', 'Tugas tidak ditemukan.');
            $this->redirect('/mekanik/dashboard');
        }

        return $pesanan;
    }
}
