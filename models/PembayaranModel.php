<?php
/**
 * ============================================================================
 * FILE: models/PembayaranModel.php
 * DESKRIPSI: Model Tagihan, Pelunasan Pembayaran, Metrik Admin, & Laporan View.
 * ============================================================================
 * CARA KERJA:
 * 1. Mengelola pencatatan dan pelunasan transaksi pembayaran pada tabel PEMBAYARAN
 *    dengan prinsip keamanan: nominal 'total' SELALU dibaca dari kolom resmi
 *    PESANAN.estimasi_biaya di server, bukan dari input browser!
 * 2. Menyediakan metrik ringkasan untuk Dashboard Admin.
 * 3. Membaca laporan transaksi terpadu langsung dari SQL View 'v_ringkasan_pesanan'
 *    (file query/database/database.sql line 651) dengan dukungan filter
 *    rentang tanggal, status pesanan, dan kategori transaksi.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel/View DB: PEMBAYARAN (file query/database/database.sql line 465),
 *   PESANAN (file query/database/database.sql line 338),
 *   v_ringkasan_pesanan (file query/database/database.sql line 651)
 * - Dipanggil oleh:
 *   - file controllers/PembayaranController.php line 38
 *   - file controllers/AdminKatalogController.php line 66
 *
 * DAMPAK BILA DIEDIT:
 * - Bila konstanta METODE_PEMBAYARAN, STATUS_PEMBAYARAN, STATUS_PESANAN, atau KATEGORI_VIEW_MAP diubah,
 *   wajib sinkronkan dengan ENUM di file query/database/database.sql line 465,
 *   label di file query/database/database.sql line 651,
 *   serta form di file views/pembayaran/checkout.php line 4 & file views/admin/laporan_transaksi.php line 4.
 * ============================================================================
 */

// Memuat kelas induk BaseModel (lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas PembayaranModel
 * Menangani transaksi pembayaran pelanggan dan pelaporan admin.
 */
class PembayaranModel extends BaseModel
{
    /** Nilai ENUM valid PEMBAYARAN.metode di file query/database/database.sql line 465. */
    private const METODE_PEMBAYARAN = ['tunai', 'transfer_bank', 'qris', 'e_wallet'];

    /** Nilai ENUM valid PEMBAYARAN.status di file query/database/database.sql line 465. */
    private const STATUS_PEMBAYARAN = [
        'belum_bayar',
        'menunggu_verifikasi',
        'lunas',
        'gagal',
        'refund',
    ];

    /** Nilai ENUM valid PESANAN.status untuk filter laporan. */
    private const STATUS_PESANAN = [
        'menunggu',
        'diterima_mitra',
        'mekanik_menuju',
        'dikerjakan',
        'selesai',
        'dibatalkan',
    ];

    /**
     * Peta nilai input filter kategori -> nilai teks persis kolom kategori_transaksi pada View
     * v_ringkasan_pesanan (file query/database/database.sql line 651).
     */
    private const KATEGORI_VIEW_MAP = [
        'jasa'                   => 'Hanya Jasa',
        'jasa_sparepart'         => 'Jasa + Sparepart',
        'sparepart'              => 'Hanya Sparepart',
        'Hanya Jasa'             => 'Hanya Jasa',
        'Jasa + Sparepart'       => 'Jasa + Sparepart',
        'Hanya Sparepart'        => 'Hanya Sparepart',
        'Draft / Belum Ada Item' => 'Draft / Belum Ada Item',
    ];

    // =========================================================================
    // BAGIAN 1: PEMBUATAN TAGIHAN & PELUNASAN
    // =========================================================================

    /**
     * buatTagihan()
     * Membuat catatan tagihan awal (status 'belum_bayar') dengan menyalin nominal langsung dari PESANAN.estimasi_biaya.
     *
     * CARA KERJA:
     * Menggunakan pola "INSERT INTO PEMBAYARAN ... SELECT ... FROM PESANAN" sehingga nominal tagihan
     * tidak bisa dimanipulasi dari input pengguna.
     */
    public function buatTagihan(int $idPesanan, string $metode): int
    {
        // Validasi metode pembayaran terhadap METODE_PEMBAYARAN (line 42).
        $this->assertMetode($metode);

        // Sisipkan tagihan dengan mengambil estimasi_biaya resmi dari baris PESANAN terkait.
        $statement = $this->execute(
            "INSERT INTO PEMBAYARAN (id_pesanan, metode, total, status)
             SELECT id_pesanan, ?, estimasi_biaya, 'belum_bayar'
               FROM PESANAN
              WHERE id_pesanan = ?",
            [$metode, $idPesanan]
        );

        // Jika tidak ada tepat 1 baris yang masuk, berarti id_pesanan tidak ditemukan.
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Pesanan tidak ditemukan; tagihan tidak dapat dibuat.');
        }

        return $this->lastInsertId();
    }

    /**
     * catatPembayaran()
     * Menyimpan catatan pembayaran dari array data form (mendukung alias 'metode_bayar'/'metode' dan 'transfer'/'e-wallet').
     * Nominal tetap diambil dari PESANAN.estimasi_biaya dan waktu_bayar otomatis diisi jika status 'lunas'.
     */
    public function catatPembayaran(array $data): bool
    {
        // Validasi id_pesanan harus integer positif.
        $idPesanan = filter_var($data['id_pesanan'] ?? null, FILTER_VALIDATE_INT);
        if ($idPesanan === false || $idPesanan < 1) {
            throw new InvalidArgumentException('ID pesanan harus bilangan bulat positif.');
        }

        // Ambil metode pembayaran (mendukung key 'metode_bayar' ataupun 'metode').
        $metodeMasuk = $data['metode_bayar'] ?? $data['metode'] ?? null;
        if (!is_string($metodeMasuk)) {
            throw new InvalidArgumentException('Metode pembayaran wajib diisi.');
        }

        // Terjemahkan alias lama dan validasi ENUM.
        $metode = $this->normalizeMetode($metodeMasuk);
        // Ambil status pembayaran (default 'belum_bayar') lalu cek whitelist STATUS_PEMBAYARAN.
        $status = $data['status'] ?? 'belum_bayar';
        if (!is_string($status) || !in_array($status, self::STATUS_PEMBAYARAN, true)) {
            throw new InvalidArgumentException('Status pembayaran tidak valid.');
        }

        // Simpan tagihan sambil mengisi waktu_bayar hanya jika status awal adalah 'lunas'.
        $statement = $this->execute(
            'INSERT INTO PEMBAYARAN (id_pesanan, metode, total, status, waktu_bayar)
             SELECT id_pesanan, ?, estimasi_biaya, ?,
                    CASE WHEN ? = \'lunas\' THEN CURRENT_TIMESTAMP ELSE NULL END
               FROM PESANAN
              WHERE id_pesanan = ?',
            [$metode, $status, $status, $idPesanan]
        );

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Pesanan tidak ditemukan; pembayaran tidak dapat dicatat.');
        }

        return true;
    }

    /**
     * konfirmasiPelunasan()
     * Mengubah tagihan berstatus 'belum_bayar' atau 'menunggu_verifikasi' menjadi 'lunas' secara atomik.
     *
     * @return bool True jika ada baris yang berubah menjadi lunas.
     */
    public function konfirmasiPelunasan(int $idPesanan): bool
    {
        // Klausa AND status IN (...) mencegah tagihan yang sudah lunas/refund/gagal dikonfirmasi ulang.
        return $this->execute(
            "UPDATE PEMBAYARAN
                SET status = 'lunas', waktu_bayar = CURRENT_TIMESTAMP
              WHERE id_pesanan = ?
                AND status IN ('belum_bayar', 'menunggu_verifikasi')",
            [$idPesanan]
        )->rowCount() > 0;
    }

    /**
     * prosesPelunasan()
     * Memproses pembayaran pelanggan dari halaman checkout menjadi 'lunas' dalam satu transaksi atomik.
     *
     * CARA KERJA:
     * 1. Normalisasi & validasi metode pembayaran via normalizeMetode() (line 401).
     * 2. Mulai transaksi lalu kunci baris PESANAN (FOR UPDATE); pastikan pesanan ada dan estimasi_biaya > 0.
     * 3. Kunci baris PEMBAYARAN milik pesanan tersebut (FOR UPDATE):
     *    - Jika belum ada baris PEMBAYARAN -> INSERT baru berstatus 'lunas' dengan total dari estimasi_biaya.
     *    - Jika sudah ada dan berstatus belum_bayar/menunggu_verifikasi/gagal -> UPDATE menjadi 'lunas'.
     *    - Jika sudah 'lunas' atau 'refund' -> lempar RuntimeException agar tidak terjadi pembayaran ganda.
     * 4. Commit transaksi (atau rollBack bila terjadi kegagalan).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: PembayaranController::prosesBayar() (lihat di file controllers/PembayaranController.php line 98).
     *
     * @param int    $idPesanan   ID pesanan yang dibayar.
     * @param string $metodeMasuk Metode pilihan user dari file views/pembayaran/checkout.php line 51.
     * @return bool True bila pelunasan berhasil disimpan.
     */
    public function prosesPelunasan(int $idPesanan, string $metodeMasuk): bool
    {
        // Normalisasi alias dan validasi metode pembayaran.
        $metode = $this->normalizeMetode($metodeMasuk);

        try {
            // Mulai transaksi atomik.
            $this->beginTransaction();

            // Kunci baris PESANAN untuk mengambil estimasi_biaya resmi yang terkunci.
            $pesanan = $this->fetchOne(
                'SELECT id_pesanan, estimasi_biaya FROM PESANAN WHERE id_pesanan = ? FOR UPDATE',
                [$idPesanan]
            );
            if ($pesanan === null) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }
            if ((float) $pesanan['estimasi_biaya'] <= 0) {
                throw new RuntimeException('Tagihan belum tersedia untuk pesanan ini.');
            }

            // Kunci baris PEMBAYARAN untuk mencegah dua klik checkout paralel memproses pembayaran dua kali.
            $existing = $this->fetchOne(
                'SELECT id_bayar, status FROM PEMBAYARAN WHERE id_pesanan = ? FOR UPDATE',
                [$idPesanan]
            );

            if ($existing === null) {
                // Belum pernah dibuat catatan tagihan -> INSERT langsung berstatus 'lunas'.
                $this->execute(
                    "INSERT INTO PEMBAYARAN (id_pesanan, metode, total, status, waktu_bayar)
                     VALUES (?, ?, ?, 'lunas', CURRENT_TIMESTAMP)",
                    [$idPesanan, $metode, $pesanan['estimasi_biaya']]
                );
            } elseif (in_array($existing['status'], ['belum_bayar', 'menunggu_verifikasi', 'gagal'], true)) {
                // Sudah ada tagihan belum lunas / gagal -> perbarui metode, total resmi, dan set 'lunas'.
                $this->execute(
                    "UPDATE PEMBAYARAN
                        SET metode = ?, total = ?, status = 'lunas', waktu_bayar = CURRENT_TIMESTAMP
                      WHERE id_bayar = ?",
                    [$metode, $pesanan['estimasi_biaya'], (int) $existing['id_bayar']]
                );
            } else {
                // Status sudah 'lunas' atau 'refund' -> tolak pembayaran ulang.
                throw new RuntimeException('Pesanan ini sudah lunas atau sedang dalam proses refund.');
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // BAGIAN 2: METRIK ADMIN, LOOKUP PEMBAYARAN, & LAPORAN VIEW
    // =========================================================================

    /**
     * getAdminDashboardMetrik()
     * Menghitung 4 angka ringkasan untuk ditampilkan sebagai kartu statistik di Dashboard Admin.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::dashboard() (lihat di file controllers/AdminKatalogController.php line 66).
     * - Ditampilkan di: file views/admin/dashboard.php line 4.
     *
     * @return array<string, int> Pasangan [Label Kartu => Jumlah].
     */
    public function getAdminDashboardMetrik(): array
    {
        // Ambil keempat hitungan agregat dalam satu round-trip query ke MySQL.
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM USERS) AS total_akun,
                (SELECT COUNT(*) FROM MITRA_BENGKEL WHERE status_aktif = 'aktif') AS mitra_aktif,
                (SELECT COUNT(*) FROM PESANAN) AS total_pesanan,
                (SELECT COUNT(*) FROM PEMBAYARAN WHERE status = 'lunas') AS transaksi_lunas"
        );

        // Key array langsung dipakai sebagai label kartu di views/admin/dashboard.php.
        return [
            'Total Akun'      => (int) ($row['total_akun'] ?? 0),
            'Mitra Aktif'     => (int) ($row['mitra_aktif'] ?? 0),
            'Total Pesanan'   => (int) ($row['total_pesanan'] ?? 0),
            'Transaksi Lunas' => (int) ($row['transaksi_lunas'] ?? 0),
        ];
    }

    /**
     * getByPesanan()
     * Mengambil satu baris catatan PEMBAYARAN milik pesanan tertentu (atau null jika belum ada).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: PembayaranController::checkout() & PembayaranController::invoice()
     *   (lihat di file controllers/PembayaranController.php line 67 dan file controllers/PembayaranController.php line 142).
     * - Data hasilnya dikirim ke file views/pembayaran/invoice.php line 4.
     */
    public function getByPesanan(int $idPesanan): ?array
    {
        return $this->fetchOne(
            'SELECT id_bayar, id_pesanan, metode, total, status, waktu_bayar
               FROM PEMBAYARAN
              WHERE id_pesanan = ?',
            [$idPesanan]
        );
    }

    /**
     * getLaporanRingkasan()
     * Mengambil data laporan transaksi dari SQL View 'v_ringkasan_pesanan' dengan filter opsional.
     *
     * CARA KERJA:
     * 1. Memvalidasi format tanggal_dari & tanggal_sampai ('Y-m-d') lewat normalizeDate() (line 417).
     * 2. Menyusun kondisi WHERE:
     *    - tanggal_dari   -> created_at >= 'YYYY-MM-DD 00:00:00'
     *    - tanggal_sampai -> created_at < DATE_ADD('YYYY-MM-DD', INTERVAL 1 DAY) (mencakup sampai 23:59:59 hari itu)
     *    - status         -> status_pesanan = ? (divalidasi terhadap STATUS_PESANAN)
     *    - kategori_transaksi -> kategori_transaksi = ? (dipetakan via KATEGORI_VIEW_MAP)
     * 3. Menjalankan SELECT * FROM v_ringkasan_pesanan urut terbaru.
     *
     * KETERGANTUNGAN:
     * - Membaca View: file query/database/database.sql line 651
     * - Dipanggil oleh: PembayaranController::laporanAdmin() (lihat di file controllers/PembayaranController.php line 166).
     * - Ditampilkan di: file views/admin/laporan_transaksi.php line 4.
     *
     * @param array<string, mixed> $filter Filter dari query string GET di laporan admin.
     * @return array<int, array<string, mixed>> Daftar baris laporan dari v_ringkasan_pesanan.
     */
    public function getLaporanRingkasan(array $filter = []): array
    {
        $conditions = [];
        $params = [];
        // Validasi format tanggal awal dan akhir (atau '' bila tidak diisi).
        $tanggalDari = $this->normalizeDate($filter['tanggal_dari'] ?? '');
        $tanggalSampai = $this->normalizeDate($filter['tanggal_sampai'] ?? '');
        $status = $filter['status'] ?? '';

        if ($tanggalDari !== '') {
            $conditions[] = 'created_at >= ?';
            $params[] = $tanggalDari . ' 00:00:00';
        }

        if ($tanggalSampai !== '') {
            // Memakai '< hari_berikutnya' agar seluruh jam di hari $tanggalSampai ikut terbaca dan indeks tetap terpakai.
            $conditions[] = 'created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $tanggalSampai;
        }

        // Tolak rentang tanggal terbalik (tanggal awal > tanggal akhir).
        if ($tanggalDari !== '' && $tanggalSampai !== '' && $tanggalDari > $tanggalSampai) {
            throw new InvalidArgumentException('Tanggal awal laporan tidak boleh melewati tanggal akhir.');
        }

        if (!is_string($status)) {
            throw new InvalidArgumentException('Status filter laporan harus berupa teks.');
        }
        $status = trim($status);
        if ($status !== '') {
            if (!in_array($status, self::STATUS_PESANAN, true)) {
                throw new InvalidArgumentException('Status pesanan untuk laporan tidak valid.');
            }
            $conditions[] = 'status_pesanan = ?';
            $params[] = $status;
        }

        $kategori = $filter['kategori_transaksi'] ?? '';
        if (!is_string($kategori)) {
            throw new InvalidArgumentException('Kategori transaksi untuk laporan harus berupa teks.');
        }
        $kategori = trim($kategori);
        if ($kategori !== '') {
            // Petakan nilai slug/label ke teks persis yang dihasilkan oleh View v_ringkasan_pesanan.
            if (!isset(self::KATEGORI_VIEW_MAP[$kategori])) {
                throw new InvalidArgumentException('Kategori transaksi untuk laporan tidak valid.');
            }
            $conditions[] = 'kategori_transaksi = ?';
            $params[] = self::KATEGORI_VIEW_MAP[$kategori];
        }

        // Bangun query terhadap View v_ringkasan_pesanan.
        $sql = 'SELECT *
                  FROM v_ringkasan_pesanan';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY created_at DESC, id_pesanan DESC';

        return $this->fetchAll($sql, $params);
    }

    // =========================================================================
    // BAGIAN 3: HELPER VALIDASI PRIVAT
    // =========================================================================

    /**
     * assertMetode()
     * Memastikan nilai metode sesuai dengan daftar ENUM METODE_PEMBAYARAN (line 42).
     */
    private function assertMetode(string $metode): void
    {
        if (!in_array($metode, self::METODE_PEMBAYARAN, true)) {
            throw new InvalidArgumentException('Metode pembayaran tidak valid.');
        }
    }

    /**
     * normalizeMetode()
     * Mengonversi alias lama ('transfer', 'e-wallet') menjadi nilai ENUM resmi lalu memvalidasinya.
     */
    private function normalizeMetode(string $metode): string
    {
        $aliases = [
            'transfer' => 'transfer_bank',
            'e-wallet' => 'e_wallet',
        ];
        $normalized = $aliases[$metode] ?? $metode;
        $this->assertMetode($normalized);

        return $normalized;
    }

    /**
     * normalizeDate()
     * Memvalidasi string tanggal berformat ketat 'Y-m-d' (menolak tanggal mustahil seperti 2026-02-31).
     */
    private function normalizeDate($value): string
    {
        if ($value === '' || $value === null) {
            return '';
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException('Tanggal laporan harus berupa teks Y-m-d.');
        }

        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('Format tanggal laporan harus Y-m-d.');
        }

        return $value;
    }
}
