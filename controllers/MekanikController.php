<?php
/**
 * ====================================================================
 *  MekanikController.php  —  TUGAS & PROGRES LAPANGAN MEKANIK
 * ====================================================================
 *  Model yang dipakai : PesananModel, MitraMekanikModel
 *  Role yang boleh    : mekanik
 *
 *  Method & route (ASUMSI):
 *   - index()                 GET  /mekanik/tugas
 *   - detail($id)             GET  /mekanik/tugas/{id}
 *   - updateProgres($id)      POST /mekanik/tugas/{id}/progres
 *
 *  Alur status lapangan (HARUS berurutan, tidak boleh loncat):
 *      'diterima_mitra' -> 'mekanik_menuju' -> 'dikerjakan' -> 'selesai'
 *  Saat 'selesai': catatan_mekanik wajib diisi dan status mekanik
 *  dikembalikan ke 'tersedia'.
 *  (Mekanik ditugaskan oleh mitra di MitraController.php line 140, method assignMekanik.)
 *
 *  Variabel ke View:
 *   - mekanik/tugas  : $tugasList, $mekanik, $success, $error
 *   - mekanik/detail : $pesanan, $statusBerikutnya (string|null), $error
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat model.
require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../models/MitraMekanikModel.php';

class MekanikController extends BaseController
{
    // Penampung objek model.
    private $pesananModel;
    private $mitraMekanikModel;

    // Peta alur status: kunci = status sekarang, nilai = SATU-SATUNYA status berikutnya yang sah.
    // Memakai konstanta status yang didefinisikan di BaseController.php line 60 (blok konstanta).
    private $alurStatus = [
        self::STATUS_DITERIMA   => self::STATUS_MENUJU,
        self::STATUS_MENUJU     => self::STATUS_DIKERJAKAN,
        self::STATUS_DIKERJAKAN => self::STATUS_SELESAI,
    ];

    /**
     * Constructor: batasi akses hanya mekanik + siapkan model.
     */
    public function __construct()
    {
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_MEKANIK);
        $this->pesananModel      = new PesananModel();
        $this->mitraMekanikModel = new MitraMekanikModel();
    }

    /**
     * index(): daftar tugas aktif milik mekanik yang login.
     */
    public function index(): void
    {
        // ID mekanik dari session (diisi saat login: AuthController.php line 70).
        $idMekanik = $this->currentProfilId();

        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('mekanik/tugas', [
            // Tugas dengan status diterima_mitra / mekanik_menuju / dikerjakan.  ↳ models/PesananModel.php -> getTugasAktifMekanik($idMekanik)
            'tugasList' => $this->pesananModel->getTugasAktifMekanik($idMekanik),
            // Data mekanik sendiri (menampilkan status tersedia/bertugas).  ↳ models/MitraMekanikModel.php -> getMekanikById($idMekanik)
            'mekanik'   => $this->mitraMekanikModel->getMekanikById($idMekanik),
        ]);
    }

    /**
     * detail(): halaman satu tugas + form update progres.
     */
    public function detail(int $idPesanan): void
    {
        // Ambil tugas lewat helper private yang sekaligus memastikan tugas ini milik mekanik yang login.
        // ↳ ambilTugasMilikSendiri : lihat MekanikController.php line 172
        $pesanan = $this->ambilTugasMilikSendiri($idPesanan);

        // Tentukan status berikutnya yang sah (null kalau sudah selesai / status di luar alur).
        $statusBerikutnya = $this->alurStatus[$pesanan['status']] ?? null;

        $this->renderView('mekanik/detail', [
            'pesanan'          => $pesanan,
            'statusBerikutnya' => $statusBerikutnya,
        ]);
    }

    /**
     * updateProgres(): maju ke status lapangan berikutnya + simpan catatan.
     * Kalau status baru = 'selesai', status mekanik dikembalikan ke 'tersedia'.
     */
    public function updateProgres(int $idPesanan): void
    {
        // Hanya POST.
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/mekanik/tugas');

        $idMekanik = $this->currentProfilId();
        // Pastikan tugas ada dan milik mekanik ini (kalau tidak, method di bawah sudah redirect).
        $pesanan = $this->ambilTugasMilikSendiri($idPesanan);

        // Status sekarang di database.
        $statusSekarang = $pesanan['status'];
        // Status baru yang dikirim form.
        $statusBaru = $this->input('status_baru');
        // Status berikutnya yang SAH menurut peta alur (null kalau tidak ada lanjutan).
        $statusSah = $this->alurStatus[$statusSekarang] ?? null;

        // Tolak kalau tidak ada lanjutan atau status yang dikirim bukan langkah berikutnya (mencegah loncat status).
        if ($statusSah === null || $statusBaru !== $statusSah) {
            $this->setFlash('error', 'Perubahan status tidak valid. Urutannya: menuju lokasi -> dikerjakan -> selesai.');
            $this->redirect('/mekanik/tugas/' . $idPesanan);
        }

        // Ambil catatan mekanik; kosong dianggap null (artinya "jangan ubah catatan lama").
        $catatan = $this->input('catatan_mekanik');
        $catatan = ($catatan === '') ? null : $catatan;

        // Catatan WAJIB saat menyelesaikan pekerjaan.
        if ($statusBaru === self::STATUS_SELESAI && $catatan === null) {
            $this->setFlash('error', 'Catatan mekanik wajib diisi saat menyelesaikan pekerjaan.');
            $this->redirect('/mekanik/tugas/' . $idPesanan);
        }

        try {
            // Simpan status baru (+ catatan jika ada). Syarat di model: id_mekanik pesanan = $idMekanik.
            // Return: true jika berhasil.
            // ↳ models/PesananModel.php -> updateProgresMekanik($idPesanan, $idMekanik, $statusBaru, $catatan) : bool
            $berhasil = $this->pesananModel->updateProgresMekanik($idPesanan, $idMekanik, $statusBaru, $catatan);
            if (!$berhasil) {
                $this->setFlash('error', 'Gagal memperbarui progres. Silakan coba lagi.');
                $this->redirect('/mekanik/tugas/' . $idPesanan);
            }

            // Kalau pekerjaan selesai, bebaskan mekanik supaya bisa dapat tugas baru.
            if ($statusBaru === self::STATUS_SELESAI) {
                // Status mekanik 'bertugas' -> 'tersedia'. Mitra akan melihatnya lagi di daftar pilihan:
                // MitraController.php line 116 (formAssign).
                // ↳ models/MitraMekanikModel.php -> updateStatusMekanik($idMekanik, $statusBaru, $syaratStatusLama = null) : bool
                $this->mitraMekanikModel->updateStatusMekanik($idMekanik, self::MEKANIK_TERSEDIA);
            }
        } catch (PDOException $e) {
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->setFlash('error', $this->dbErrorMessage($e, 'Gagal memperbarui progres.'));
            $this->redirect('/mekanik/tugas/' . $idPesanan);
        }

        // Pesan sukses menyesuaikan status.
        if ($statusBaru === self::STATUS_SELESAI) {
            $this->setFlash('success', 'Pekerjaan selesai. Status Anda kembali tersedia. Tagihan dapat dibayar pelanggan (PembayaranController.php line 56).');
            $this->redirect('/mekanik/tugas');
        }
        $this->setFlash('success', 'Status diperbarui menjadi: ' . $statusBaru . '.');
        $this->redirect('/mekanik/tugas/' . $idPesanan);
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * ambilTugasMilikSendiri(): mengambil pesanan dan MEMASTIKAN milik mekanik yang login.
     * Kalau tidak ada / bukan miliknya -> redirect ke daftar tugas dengan pesan error.
     * Dipakai oleh detail (line 77) dan updateProgres (line 96).
     *
     * Return: array pesanan (pasti valid kalau method ini selesai tanpa redirect).
     */
    private function ambilTugasMilikSendiri(int $idPesanan): array
    {
        // ↳ models/PesananModel.php -> getDetailPesanan($idPesanan) : array|null
        $pesanan = $this->pesananModel->getDetailPesanan($idPesanan);

        // Tolak kalau tidak ada atau id_mekanik-nya bukan mekanik yang login.
        if (!$pesanan || (int)$pesanan['id_mekanik'] !== $this->currentProfilId()) {
            $this->setFlash('error', 'Tugas tidak ditemukan.');
            $this->redirect('/mekanik/tugas');
        }
        return $pesanan;
    }
}