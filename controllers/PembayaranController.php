<?php
/**
 * ====================================================================
 *  PembayaranController.php  —  TAGIHAN, BAYAR, LAPORAN ADMIN
 * ====================================================================
 *  Model yang dipakai : PembayaranModel, PesananModel
 *  Role yang boleh    : pelanggan (tagihan, prosesBayar), admin (laporanAdmin)
 *
 *  Method & route (ASUMSI):
 *   - tagihan($id)        GET  /pembayaran/tagihan/{id_pesanan}
 *   - prosesBayar($id)    POST /pembayaran/bayar/{id_pesanan}
 *   - laporanAdmin()      GET  /admin/laporan
 *
 *  Variabel ke View:
 *   - pembayaran/tagihan : $pesanan, $pembayaran (null kalau belum bayar),
 *                          $metodeList, $bisaBayar (bool), $error
 *   - admin/laporan      : $laporanList (dari view v_ringkasan_pesanan),
 *                          $filter (array tanggal_dari, tanggal_sampai, status)
 *
 *  Sumber tagihan: PESANAN.estimasi_biaya — angka ini diisi otomatis oleh
 *  Trigger database saat pesanan dibuat (lihat PesananController.php line 88).
 *  Controller TIDAK menghitung ulang; hanya menampilkan dan menyalin nilainya.
 * ====================================================================
 */

// Muat kelas induk.
require_once __DIR__ . '/BaseController.php';
// Muat model.
require_once __DIR__ . '/../models/PembayaranModel.php';
require_once __DIR__ . '/../models/PesananModel.php';

class PembayaranController extends BaseController
{
    // Penampung objek model.
    private $pembayaranModel;
    private $pesananModel;

    // Metode bayar yang diterima (ASUMSI — samakan dengan ENUM kolom PEMBAYARAN.metode_bayar).
    private $metodeList = ['transfer', 'tunai', 'e-wallet', 'qris'];

    /**
     * Constructor: wajib login saja. Pembatasan role dilakukan PER METHOD karena
     * controller ini dipakai dua role (pelanggan dan admin).
     */
    public function __construct()
    {
        // ↳ requireLogin : lihat BaseController.php line 239
        $this->requireLogin();
        $this->pembayaranModel = new PembayaranModel();
        $this->pesananModel    = new PesananModel();
    }

    /**
     * tagihan(): menampilkan rincian tagihan satu pesanan.
     */
    public function tagihan(int $idPesanan): void
    {
        // Hanya pelanggan yang boleh melihat tagihan miliknya.
        // ↳ requireRole : lihat BaseController.php line 256
        $this->requireRole(self::ROLE_PELANGGAN);

        // Ambil pesanan milik pelanggan ini (helper private di bawah; redirect sendiri kalau tidak valid).
        // ↳ ambilPesananMilikSendiri : lihat PembayaranController.php line 182
        $pesanan = $this->ambilPesananMilikSendiri($idPesanan);

        // Cek apakah sudah ada catatan pembayaran untuk pesanan ini.
        // ↳ models/PembayaranModel.php -> getByPesanan($idPesanan) : array|null
        $pembayaran = $this->pembayaranModel->getByPesanan($idPesanan);

        // Boleh bayar kalau memenuhi aturan status DAN belum lunas.
        // ↳ bisaDibayar : lihat PembayaranController.php line 199
        $sudahLunas = $pembayaran && $pembayaran['status'] === self::BAYAR_LUNAS;
        $bisaBayar  = $this->bisaDibayar($pesanan) && !$sudahLunas;

        // ↳ renderView : lihat BaseController.php line 98
        $this->renderView('pembayaran/tagihan', [
            // $pesanan['estimasi_biaya'] = total tagihan (hasil Trigger).
            'pesanan'    => $pesanan,
            'pembayaran' => $pembayaran ?: null,
            'metodeList' => $this->metodeList,
            'bisaBayar'  => $bisaBayar,
        ]);
    }

    /**
     * prosesBayar(): memproses pembayaran. Memilih metode bayar, status jadi 'lunas',
     * waktu_bayar diisi saat ini.
     */
    public function prosesBayar(int $idPesanan): void
    {
        // Hanya pelanggan & hanya POST.
        $this->requireRole(self::ROLE_PELANGGAN);
        // ↳ requirePost : lihat BaseController.php line 166
        $this->requirePost('/pembayaran/tagihan/' . $idPesanan);

        // Pastikan pesanan milik pelanggan ini.
        $pesanan = $this->ambilPesananMilikSendiri($idPesanan);

        // Pastikan pesanan sudah pada tahap yang boleh dibayar.
        if (!$this->bisaDibayar($pesanan)) {
            $this->setFlash('error', 'Pesanan ini belum bisa dibayar.');
            $this->redirect('/pembayaran/tagihan/' . $idPesanan);
        }

        // Cegah bayar dua kali.
        $pembayaranLama = $this->pembayaranModel->getByPesanan($idPesanan);
        if ($pembayaranLama && $pembayaranLama['status'] === self::BAYAR_LUNAS) {
            $this->setFlash('error', 'Pesanan ini sudah lunas.');
            $this->redirect('/pembayaran/tagihan/' . $idPesanan);
        }

        // Ambil metode bayar pilihan user dan cek termasuk daftar yang diterima.
        $metode = $this->input('metode_bayar');
        if (!in_array($metode, $this->metodeList, true)) {
            $this->setFlash('error', 'Pilih metode pembayaran yang valid.');
            $this->redirect('/pembayaran/tagihan/' . $idPesanan);
        }

        // Jumlah bayar DIAMBIL DARI DATABASE (estimasi_biaya), bukan dari form -> user tidak bisa mengubah nominal.
        $jumlahBayar = (float)$pesanan['estimasi_biaya'];
        // Tagihan harus lebih dari nol.
        if ($jumlahBayar <= 0) {
            $this->setFlash('error', 'Tagihan belum tersedia untuk pesanan ini.');
            $this->redirect('/pembayaran/tagihan/' . $idPesanan);
        }

        try {
            // Simpan pembayaran: metode, jumlah, status 'lunas', dan waktu_bayar sekarang.
            // Return: true jika berhasil.
            // ↳ models/PembayaranModel.php -> catatPembayaran(['id_pesanan'=>, 'metode_bayar'=>, 'jumlah'=>, 'status'=>, 'waktu_bayar'=>]) : bool
            $this->pembayaranModel->catatPembayaran([
                'id_pesanan'   => $idPesanan,
                'metode_bayar' => $metode,
                'jumlah'       => $jumlahBayar,
                'status'       => self::BAYAR_LUNAS,
                // Format DATETIME MySQL, zona waktu WIB (diatur di BaseController.php line 36).
                'waktu_bayar'  => date('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            // ↳ dbErrorMessage : lihat BaseController.php line 343
            $this->setFlash('error', $this->dbErrorMessage($e, 'Pembayaran gagal diproses. Silakan coba lagi.'));
            $this->redirect('/pembayaran/tagihan/' . $idPesanan);
        }

        $this->setFlash('success', 'Pembayaran berhasil. Terima kasih!');
        $this->redirect('/pembayaran/tagihan/' . $idPesanan);
    }

    /**
     * laporanAdmin(): laporan ringkasan pesanan untuk admin
     * (data dari VIEW database v_ringkasan_pesanan).
     */
    public function laporanAdmin(): void
    {
        // Hanya admin.
        $this->requireRole(self::ROLE_ADMIN);

        // Filter opsional dari URL (?tanggal_dari=...&tanggal_sampai=...&status=...).
        $filter = [
            'tanggal_dari'   => $this->validTanggal($_GET['tanggal_dari'] ?? ''),
            'tanggal_sampai' => $this->validTanggal($_GET['tanggal_sampai'] ?? ''),
            'status'         => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
        ];

        // Tarik data dari view v_ringkasan_pesanan, sudah difilter.
        // ↳ models/PembayaranModel.php -> getLaporanRingkasan(array $filter) : array
        $laporanList = $this->pembayaranModel->getLaporanRingkasan($filter);

        $this->renderView('admin/laporan', ['laporanList' => $laporanList, 'filter' => $filter]);
    }

    // ================================================================
    //  HELPER PRIVATE
    // ================================================================

    /**
     * ambilPesananMilikSendiri(): ambil pesanan + pastikan milik pelanggan yang login.
     * Dipakai oleh tagihan (line 56) dan prosesBayar (line 89).
     * Kalau tidak valid -> redirect ke dashboard pelanggan
     * (PelangganController.php line 60).
     */
    private function ambilPesananMilikSendiri(int $idPesanan): array
    {
        // ↳ models/PesananModel.php -> getDetailPesanan($idPesanan) : array|null
        $pesanan = $this->pesananModel->getDetailPesanan($idPesanan);
        if (!$pesanan || (int)$pesanan['id_pelanggan'] !== $this->currentProfilId()) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pelanggan/dashboard');
        }
        return $pesanan;
    }

    /**
     * bisaDibayar(): ATURAN BISNIS kapan pesanan boleh dibayar.
     * (ASUMSI — mohon dikonfirmasi tim; ubah di satu tempat ini saja kalau aturannya beda)
     *   - Order jasa (ada motor)     : harus 'selesai'.
     *   - Order sparepart (tanpa motor): cukup 'diterima_mitra' (tidak ada pekerjaan lapangan).
     */
    private function bisaDibayar(array $pesanan): bool
    {
        // Order yang punya motor = order jasa -> tunggu mekanik selesai.
        if ($pesanan['id_motor'] !== null) {
            return $pesanan['status'] === self::STATUS_SELESAI;
        }
        // Order hanya sparepart -> boleh bayar setelah mitra menerima.
        return in_array($pesanan['status'], [self::STATUS_DITERIMA, self::STATUS_SELESAI], true);
    }

    /**
     * validTanggal(): memastikan teks berformat tanggal Y-m-d yang benar.
     * Return: string tanggal valid, atau '' kalau kosong/salah.
     */
    private function validTanggal($nilai): string
    {
        // Harus string tidak kosong.
        if (!is_string($nilai) || $nilai === '') {
            return '';
        }
        // Coba ubah ke objek tanggal.
        $tgl = DateTime::createFromFormat('Y-m-d', $nilai);
        // Valid hanya kalau berhasil DAN tidak "dibulatkan" (misal 2026-02-31 jadi 2026-03-03).
        return ($tgl && $tgl->format('Y-m-d') === $nilai) ? $nilai : '';
    }
}