<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Akses tagihan, pembayaran, dan laporan transaksi.
 *
 * Tabel: PEMBAYARAN dan PESANAN.
 * Laporan dibaca langsung dari view v_ringkasan_pesanan.
 */
class PembayaranModel extends BaseModel
{
    /** Metode pembayaran menurut ENUM pada database.sql. */
    private const METODE_PEMBAYARAN = ['tunai', 'transfer_bank', 'qris', 'e_wallet'];

    /** Status pembayaran yang tersedia pada ENUM PEMBAYARAN.status. */
    private const STATUS_PEMBAYARAN = [
        'belum_bayar',
        'menunggu_verifikasi',
        'lunas',
        'gagal',
        'refund',
    ];

    /** Status pesanan yang dapat dipakai sebagai filter laporan. */
    private const STATUS_PESANAN = [
        'menunggu',
        'diterima_mitra',
        'mekanik_menuju',
        'dikerjakan',
        'selesai',
        'dibatalkan',
    ];

    /** Kategori transaksi pada view v_ringkasan_pesanan, plus alias slug form. */
    private const KATEGORI_VIEW_MAP = [
        'jasa'                 => 'Hanya Jasa',
        'jasa_sparepart'       => 'Jasa + Sparepart',
        'sparepart'            => 'Hanya Sparepart',
        'Hanya Jasa'           => 'Hanya Jasa',
        'Jasa + Sparepart'     => 'Jasa + Sparepart',
        'Hanya Sparepart'      => 'Hanya Sparepart',
        'Draft / Belum Ada Item' => 'Draft / Belum Ada Item',
    ];

    /**
     * Buat catatan tagihan dengan nominal yang selalu dibaca dari PESANAN.
     *
     * INSERT ... SELECT mencegah nominal pembayaran diambil dari input pengguna.
     * Tagihan baru memakai status database "belum_bayar"; constraint unik pada
     * id_pesanan menjaga satu tagihan untuk satu pesanan.
     *
     * @return int ID pembayaran yang baru dibuat.
     * @throws InvalidArgumentException bila metode tidak didukung.
     * @throws RuntimeException bila pesanan tidak ada.
     */
    public function buatTagihan(int $idPesanan, string $metode): int
    {
        $this->assertMetode($metode);

        $statement = $this->execute(
            "INSERT INTO PEMBAYARAN (id_pesanan, metode, total, status)
             SELECT id_pesanan, ?, estimasi_biaya, 'belum_bayar'
               FROM PESANAN
              WHERE id_pesanan = ?",
            [$metode, $idPesanan]
        );

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Pesanan tidak ditemukan; tagihan tidak dapat dibuat.');
        }

        return $this->lastInsertId();
    }

    /**
     * Simpan pembayaran dari bentuk data yang digunakan controller lama.
     *
     * Nominal dari array sengaja diabaikan: kolom total selalu mengambil
     * PESANAN.estimasi_biaya. Jika status awal lunas, waktu_bayar diisi oleh
     * waktu database saat INSERT. Alias metode transfer/e-wallet dinormalisasi
     * ke nilai ENUM yang benar di database.sql.
     *
     * @param array<string, mixed> $data Minimal berisi id_pesanan dan metode_bayar.
     * @return bool true jika tepat satu catatan pembayaran berhasil dibuat.
     * @throws InvalidArgumentException bila data atau status tidak valid.
     * @throws RuntimeException bila pesanan tidak ditemukan.
     */
    public function catatPembayaran(array $data): bool
    {
        $idPesanan = filter_var($data['id_pesanan'] ?? null, FILTER_VALIDATE_INT);
        if ($idPesanan === false || $idPesanan < 1) {
            throw new InvalidArgumentException('ID pesanan harus bilangan bulat positif.');
        }

        $metodeMasuk = $data['metode_bayar'] ?? $data['metode'] ?? null;
        if (!is_string($metodeMasuk)) {
            throw new InvalidArgumentException('Metode pembayaran wajib diisi.');
        }

        $metode = $this->normalizeMetode($metodeMasuk);
        $status = $data['status'] ?? 'belum_bayar';
        if (!is_string($status) || !in_array($status, self::STATUS_PEMBAYARAN, true)) {
            throw new InvalidArgumentException('Status pembayaran tidak valid.');
        }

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
     * Konfirmasi tagihan yang belum lunas dan rekam waktu konfirmasi database.
     *
     * Status gagal/refund dan tagihan yang sudah lunas tidak dapat dikonfirmasi
     * lewat metode ini. Pengecekan status menjadi bagian dari UPDATE sehingga
     * dua permintaan bersamaan tidak dapat mengonfirmasi catatan yang sama.
     *
     * @return bool true bila status berubah dari belum bayar/menunggu verifikasi.
     */
    public function konfirmasiPelunasan(int $idPesanan): bool
    {
        return $this->execute(
            "UPDATE PEMBAYARAN
                SET status = 'lunas', waktu_bayar = CURRENT_TIMESTAMP
              WHERE id_pesanan = ?
                AND status IN ('belum_bayar', 'menunggu_verifikasi')",
            [$idPesanan]
        )->rowCount() > 0;
    }

    /**
     * Proses pembayaran pelanggan dalam satu operasi atomik: membuat catatan lunas
     * jika belum ada, atau memperbarui tagihan yang belum lunas / gagal menjadi lunas.
     * Nominal selalu diambil dari PESANAN.estimasi_biaya.
     *
     * @throws InvalidArgumentException bila metode tidak valid.
     * @throws RuntimeException bila pesanan tidak ada atau sudah lunas/refund.
     */
    public function prosesPelunasan(int $idPesanan, string $metodeMasuk): bool
    {
        $metode = $this->normalizeMetode($metodeMasuk);

        try {
            $this->beginTransaction();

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

            $existing = $this->fetchOne(
                'SELECT id_bayar, status FROM PEMBAYARAN WHERE id_pesanan = ? FOR UPDATE',
                [$idPesanan]
            );

            if ($existing === null) {
                $this->execute(
                    "INSERT INTO PEMBAYARAN (id_pesanan, metode, total, status, waktu_bayar)
                     VALUES (?, ?, ?, 'lunas', CURRENT_TIMESTAMP)",
                    [$idPesanan, $metode, $pesanan['estimasi_biaya']]
                );
            } elseif (in_array($existing['status'], ['belum_bayar', 'menunggu_verifikasi', 'gagal'], true)) {
                $this->execute(
                    "UPDATE PEMBAYARAN
                        SET metode = ?, total = ?, status = 'lunas', waktu_bayar = CURRENT_TIMESTAMP
                      WHERE id_bayar = ?",
                    [$metode, $pesanan['estimasi_biaya'], (int) $existing['id_bayar']]
                );
            } else {
                throw new RuntimeException('Pesanan ini sudah lunas atau sedang dalam proses refund.');
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Ringkasan angka metrik untuk dashboard admin.
     *
     * @return array<string, int|float>
     */
    public function getAdminDashboardMetrik(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM USERS) AS total_akun,
                (SELECT COUNT(*) FROM MITRA_BENGKEL WHERE status_aktif = 'aktif') AS mitra_aktif,
                (SELECT COUNT(*) FROM PESANAN) AS total_pesanan,
                (SELECT COUNT(*) FROM PEMBAYARAN WHERE status = 'lunas') AS transaksi_lunas"
        );

        return [
            'Total Akun'      => (int) ($row['total_akun'] ?? 0),
            'Mitra Aktif'     => (int) ($row['mitra_aktif'] ?? 0),
            'Total Pesanan'   => (int) ($row['total_pesanan'] ?? 0),
            'Transaksi Lunas' => (int) ($row['transaksi_lunas'] ?? 0),
        ];
    }

    /**
     * Ambil catatan pembayaran milik sebuah pesanan.
     *
     * @return array<string, mixed>|null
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
     * Ambil laporan dari view database dan terapkan filter opsional.
     *
     * Filter yang didukung: tanggal_dari, tanggal_sampai (format Y-m-d), dan
     * status pesanan. Kolom-kolom laporan tidak dirakit ulang dari tabel karena
     * view v_ringkasan_pesanan sudah menghitung total dan klasifikasi transaksi.
     *
     * @param array<string, mixed> $filter Filter laporan dari controller.
     * @return array<int, array<string, mixed>>
     * @throws InvalidArgumentException bila tanggal/status berisi nilai invalid.
     */
    public function getLaporanRingkasan(array $filter = []): array
    {
        $conditions = [];
        $params = [];
        $tanggalDari = $this->normalizeDate($filter['tanggal_dari'] ?? '');
        $tanggalSampai = $this->normalizeDate($filter['tanggal_sampai'] ?? '');
        $status = $filter['status'] ?? '';

        if ($tanggalDari !== '') {
            $conditions[] = 'created_at >= ?';
            $params[] = $tanggalDari . ' 00:00:00';
        }

        if ($tanggalSampai !== '') {
            $conditions[] = 'created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $tanggalSampai;
        }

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
            if (!isset(self::KATEGORI_VIEW_MAP[$kategori])) {
                throw new InvalidArgumentException('Kategori transaksi untuk laporan tidak valid.');
            }
            $conditions[] = 'kategori_transaksi = ?';
            $params[] = self::KATEGORI_VIEW_MAP[$kategori];
        }

        $sql = 'SELECT *
                  FROM v_ringkasan_pesanan';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY created_at DESC, id_pesanan DESC';

        return $this->fetchAll($sql, $params);
    }

    /**
     * Pastikan metode sesuai ENUM, setelah menerjemahkan alias formulir lama.
     */
    private function assertMetode(string $metode): void
    {
        if (!in_array($metode, self::METODE_PEMBAYARAN, true)) {
            throw new InvalidArgumentException('Metode pembayaran tidak valid.');
        }
    }

    /**
     * Terjemahkan nilai formulir lama ke ejaan metode yang disimpan database.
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
     * Validasi tanggal Y-m-d tanpa menerima tanggal kalender yang tidak mungkin.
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
