<?php
/**
 * ============================================================================
 * FILE: controllers/MekanikController.php
 * DESKRIPSI: Controller Portal Mekanik (Dashboard Tugas, Status Ketersediaan, Progres).
 * ============================================================================
 * CARA KERJA:
 * Seluruh method dikunci untuk role 'mekanik' pada __construct().
 * Menangani 4 rute di file public/index.php line 99 s/d file public/index.php line 102:
 * - dashboard()          : tampilkan status ketersediaan mekanik dan tugas aktif yang sedang ditangani.
 * - updateKetersediaan() : ubah status ketersediaan ('tersedia', 'bertugas', 'nonaktif').
 * - detailTugas()        : tampilkan rincian tugas + tombol langkah progres berikutnya ($statusBerikutnya).
 * - updateProgres()      : majukan status secara berurutan (diterima_mitra -> mekanik_menuju -> dikerjakan -> selesai)
 *                          serta wajib isi catatan_mekanik saat menandai selesai.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file controllers/BaseController.php line 45
 * - Memakai Model: file models/PesananModel.php line 46 dan file models/MitraMekanikModel.php line 32
 * - Merender View: file views/mekanik/dashboard.php line 4 dan file views/mekanik/detail_tugas.php line 4
 *
 * DAMPAK BILA DIEDIT:
 * - Peta $alurStatus harus selaras dengan file models/PesananModel.php line 52
 *   dan $labelStatus di file views/mekanik/detail_tugas.php line 4.
 * ============================================================================
 */

// Memuat BaseController (file controllers/BaseController.php line 45).
require_once __DIR__ . '/BaseController.php';
// Memuat PesananModel untuk membaca daftar/detail tugas dan memajukan status pesanan.
require_once __DIR__ . '/../models/PesananModel.php';
// Memuat MitraMekanikModel untuk membaca & mengubah status ketersediaan mekanik.
require_once __DIR__ . '/../models/MitraMekanikModel.php';

/**
 * Kelas MekanikController
 * Mengelola dashboard tugas, ketersediaan kerja, dan update progres servis lapangan.
 */
class MekanikController extends BaseController
{
    private PesananModel $pesananModel;
    private MitraMekanikModel $mitraMekanikModel;

    /**
     * Peta langkah progres berurutan khusus mekanik:
     * diterima_mitra -> mekanik_menuju -> dikerjakan -> selesai.
     * Harus sinkron dengan file models/PesananModel.php line 52.
     */
    private array $alurStatus = [
        self::STATUS_DITERIMA   => self::STATUS_MENUJU,
        self::STATUS_MENUJU     => self::STATUS_DIKERJAKAN,
        self::STATUS_DIKERJAKAN => self::STATUS_SELESAI,
    ];

    /**
     * __construct()
     * Memastikan hanya akun role 'mekanik' yang dapat mengakses controller ini.
     */
    public function __construct(?PDO $pdo = null)
    {
        parent::__construct($pdo);
        $this->requireRole(self::ROLE_MEKANIK);
        $this->pesananModel      = new PesananModel($this->db);
        $this->mitraMekanikModel = new MitraMekanikModel($this->db);
    }

    /**
     * dashboard()
     * Menampilkan status ketersediaan mekanik dan daftar tugas aktif
     * (GET /mekanik/dashboard di file public/index.php line 99).
     */
    public function dashboard(): void
    {
        $idMekanik  = (int) $this->currentProfilId();
        $mekanik    = $this->mitraMekanikModel->getMekanikById($idMekanik);
        $semuaTugas = $this->pesananModel->getByMekanik($idMekanik);

        // Saring hanya tugas yang belum selesai/dibatalkan.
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
     * updateKetersediaan()
     * Mengubah status ketersediaan mekanik ('tersedia', 'bertugas', atau 'nonaktif')
     * (POST /mekanik/status di file public/index.php line 100).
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
     * detailTugas()
     * Menampilkan detail satu tugas milik mekanik beserta tombol status berikutnya
     * (GET /mekanik/tugas di file public/index.php line 101).
     */
    public function detailTugas(?int $idPesanan = null): void
    {
        $idPesanan = $idPesanan ?? $this->queryInt('id');
        if ($idPesanan <= 0) {
            $this->redirect('/mekanik/dashboard');
        }

        // Ambil tugas sekaligus verifikasi bahwa tugas tersebut milik mekanik yang sedang login.
        $pesanan          = $this->ambilTugasMilikSendiri($idPesanan);
        $statusBerikutnya = $this->alurStatus[$pesanan['status']] ?? null;

        $this->renderView('mekanik/detail_tugas', [
            'tugas'            => $pesanan,
            'pesanan'          => $pesanan,
            'statusBerikutnya' => $statusBerikutnya,
        ]);
    }

    /**
     * updateProgres()
     * Memajukan status pengerjaan satu langkah sesuai $alurStatus dan menyimpan catatan_mekanik
     * (POST /mekanik/progres di file public/index.php line 102).
     *
     * CARA KERJA:
     * 1. Memastikan $statusBaru persis sama dengan langkah berikutnya ($this->alurStatus[$statusSekarang]).
     * 2. Jika $statusBaru === 'selesai', catatan_mekanik wajib diisi (tidak boleh kosong).
     * 3. Memanggil PesananModel::updateStatus() (file models/PesananModel.php line 391) yang
     *    otomatis membebaskan status mekanik kembali menjadi 'tersedia' bila status jadi 'selesai'.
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

        // Cegah lompat status (misal langsung dari diterima_mitra ke selesai).
        if ($statusSah === null || $statusBaru !== $statusSah) {
            $this->setFlash('error', 'Perubahan status tidak valid. Urutannya: mekanik_menuju -> dikerjakan -> selesai.');
            $this->redirect('/mekanik/tugas?id=' . $idPesanan);
        }

        $catatan = $this->input('catatan_mekanik');
        $catatan = $catatan === '' ? null : $catatan;

        // Wajib ada laporan catatan hasil pengerjaan saat menandai tugas selesai.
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

    /**
     * ambilTugasMilikSendiri()
     * Mengambil pesanan dan memastikan PESANAN.id_mekanik sama dengan $_SESSION['profil_id'] (anti-IDOR).
     */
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
