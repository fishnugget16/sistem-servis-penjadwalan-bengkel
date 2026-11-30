<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * PesananModel
 * Tabel: PESANAN, DETAIL_LAYANAN_PESANAN, DETAIL_SPAREPART
 * (membaca juga: LAYANAN, SPAREPART, MOTOR, MITRA_BENGKEL, MEKANIK, PELANGGAN, USERS, PEMBAYARAN)
 *
 * PRASYARAT DATABASE (jalankan sekali di phpMyAdmin):
 *   ALTER TABLE PESANAN
 *     MODIFY id_motor INT UNSIGNED NULL,
 *     MODIFY jadwal   DATETIME NULL;
 * Tanpa ini, pesanan "Hanya Sparepart" (tanpa motor & jadwal) akan ditolak database.
 */
class PesananModel extends BaseModel
{
    /** Alur status yang diizinkan: status_sekarang => [status_berikutnya yang boleh] */
    public const STATUS_TRANSITIONS = [
        'menunggu'       => ['diterima_mitra', 'dibatalkan'],
        // diterima_mitra -> selesai hanya untuk pesanan sparepart saja (tanpa mekanik)
        'diterima_mitra' => ['mekanik_menuju', 'selesai', 'dibatalkan'],
        'mekanik_menuju' => ['dikerjakan', 'dibatalkan'],
        'dikerjakan'     => ['selesai'],
        'selesai'        => [],
        'dibatalkan'     => [],
    ];

    // ---------------------------------------------------------
    // MEMBUAT PESANAN (3 skenario)
    // ---------------------------------------------------------

    /**
     * Buat pesanan beserta detailnya dalam satu transaksi.
     *
     * Skenario ditentukan otomatis dari isi parameter:
     *  1. Hanya Jasa       : $layananIds terisi, $spareparts kosong
     *  2. Jasa + Sparepart : keduanya terisi
     *  3. Hanya Sparepart  : $layananIds kosong, $spareparts terisi
     *                        (id_motor, jadwal, keluhan boleh NULL)
     *
     * @param array $data       id_pelanggan, alamat (wajib);
     *                          id_motor, jadwal, keluhan (opsional untuk skenario 3)
     * @param int[] $layananIds contoh: [1, 3]
     * @param array $spareparts contoh: [['id_sparepart' => 2, 'jumlah' => 1], ...]
     * @return int id_pesanan baru
     */
    public function createPesanan(array $data, array $layananIds = [], array $spareparts = []): int
    {
        $idPelanggan = (int) ($data['id_pelanggan'] ?? 0);
        $idMotor     = !empty($data['id_motor']) ? (int) $data['id_motor'] : null;
        $alamat      = trim((string) ($data['alamat'] ?? ''));
        $keluhan     = trim((string) ($data['keluhan'] ?? ''));
        $keluhan     = $keluhan === '' ? null : $keluhan;
        $jadwal      = $this->normalizeJadwal($data['jadwal'] ?? null);

        $layananIds = array_values(array_unique(array_filter(array_map('intval', $layananIds))));
        $items      = $this->mergeSparepart($spareparts);

        // ---- validasi input (sebelum transaksi) ----
        if ($idPelanggan <= 0) {
            throw new InvalidArgumentException('Pelanggan wajib diisi.');
        }
        if ($alamat === '') {
            throw new InvalidArgumentException('Alamat wajib diisi.');
        }
        if (empty($layananIds) && empty($items)) {
            throw new InvalidArgumentException('Pilih minimal satu layanan atau satu sparepart.');
        }
        if (!empty($layananIds) && ($idMotor === null || $jadwal === null)) {
            throw new InvalidArgumentException('Pesanan jasa wajib memilih motor dan jadwal.');
        }

        try {
            $this->beginTransaction();

            if ($this->fetchOne("SELECT 1 FROM PELANGGAN WHERE id_pelanggan = ?", [$idPelanggan]) === null) {
                throw new RuntimeException('Pelanggan tidak ditemukan.');
            }
            if ($idMotor !== null) {
                $motor = $this->fetchOne(
                    "SELECT 1 FROM MOTOR WHERE id_motor = ? AND id_pelanggan = ?",
                    [$idMotor, $idPelanggan]
                );
                if ($motor === null) {
                    throw new RuntimeException('Motor tidak ditemukan atau bukan milik pelanggan ini.');
                }
            }

            $total = 0.0;

            // ---- siapkan baris layanan (harga diambil dari master LAYANAN) ----
            $layananRows = [];
            foreach ($layananIds as $idLayanan) {
                $l = $this->fetchOne(
                    "SELECT tarif_dasar FROM LAYANAN WHERE id_layanan = ?",
                    [$idLayanan]
                );
                if ($l === null) {
                    throw new RuntimeException("Layanan #{$idLayanan} tidak ditemukan.");
                }
                $biaya = round((float) $l['tarif_dasar'], 2);
                $layananRows[] = [$idLayanan, $biaya];
                $total += $biaya;
            }

            // ---- siapkan baris sparepart (kunci baris stok dengan FOR UPDATE) ----
            $sparepartRows = [];
            ksort($items); // urutan konsisten supaya tidak deadlock
            foreach ($items as $idSp => $qty) {
                $s = $this->fetchOne(
                    "SELECT nama, stok, harga FROM SPAREPART WHERE id_sparepart = ? FOR UPDATE",
                    [$idSp]
                );
                if ($s === null) {
                    throw new RuntimeException("Sparepart #{$idSp} tidak ditemukan.");
                }
                if ((int) $s['stok'] < $qty) {
                    throw new RuntimeException(
                        "Stok {$s['nama']} tidak cukup (tersisa {$s['stok']}, diminta {$qty})."
                    );
                }
                $harga    = round((float) $s['harga'], 2);
                $subtotal = round($harga * $qty, 2);
                $sparepartRows[] = [$idSp, $qty, $harga, $subtotal];
                $total += $subtotal;
            }

            $total = round($total, 2);

            // ---- simpan PESANAN ----
            $this->execute(
                "INSERT INTO PESANAN
                    (id_pelanggan, id_motor, id_mitra, id_mekanik, keluhan, alamat,
                     jadwal, catatan_mekanik, estimasi_biaya, status)
                 VALUES (?, ?, NULL, NULL, ?, ?, ?, NULL, ?, 'menunggu')",
                [$idPelanggan, $idMotor, $keluhan, $alamat, $jadwal, number_format($total, 2, '.', '')]
            );
            $idPesanan = $this->lastInsertId();

            // ---- simpan detail layanan ----
            foreach ($layananRows as [$idLayanan, $biaya]) {
                $this->execute(
                    "INSERT INTO DETAIL_LAYANAN_PESANAN (id_pesanan, id_layanan, biaya_layanan)
                     VALUES (?, ?, ?)",
                    [$idPesanan, $idLayanan, number_format($biaya, 2, '.', '')]
                );
            }

            // ---- simpan detail sparepart + kurangi stok ----
            foreach ($sparepartRows as [$idSp, $qty, $harga, $subtotal]) {
                $this->execute(
                    "INSERT INTO DETAIL_SPAREPART (id_pesanan, id_sparepart, jumlah, harga_satuan, subtotal)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $idPesanan, $idSp, $qty,
                        number_format($harga, 2, '.', ''),
                        number_format($subtotal, 2, '.', ''),
                    ]
                );
                $this->execute(
                    "UPDATE SPAREPART SET stok = stok - ? WHERE id_sparepart = ?",
                    [$qty, $idSp]
                );
            }

            $this->commit();
            return $idPesanan;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // PENUGASAN MITRA & MEKANIK
    // ---------------------------------------------------------

    /**
     * Tetapkan mitra untuk pesanan yang masih 'menunggu'.
     * Status otomatis menjadi 'diterima_mitra'.
     * @return bool false jika pesanan tidak ada / sudah tidak berstatus 'menunggu'
     */
    public function assignMitra(int $idPesanan, int $idMitra): bool
    {
        $mitra = $this->fetchOne(
            "SELECT status_aktif FROM MITRA_BENGKEL WHERE id_mitra = ?",
            [$idMitra]
        );
        if ($mitra === null) {
            throw new RuntimeException('Mitra tidak ditemukan.');
        }
        if ($mitra['status_aktif'] !== 'aktif') {
            throw new RuntimeException('Mitra sedang tidak aktif.');
        }

        $stmt = $this->execute(
            "UPDATE PESANAN SET id_mitra = ?, status = 'diterima_mitra'
              WHERE id_pesanan = ? AND status = 'menunggu'",
            [$idMitra, $idPesanan]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Tugaskan mekanik ke pesanan. Syarat:
     *  - pesanan sudah diterima mitra (status 'diterima_mitra' / 'mekanik_menuju')
     *  - pesanan memuat minimal satu layanan (pesanan sparepart saja tidak butuh mekanik)
     *  - mekanik berasal dari mitra yang menangani pesanan & berstatus 'tersedia'
     * Status mekanik menjadi 'bertugas'. Status pesanan TIDAK berubah
     * (ubah lewat updateStatus()).
     */
    public function assignMekanik(int $idPesanan, int $idMekanik): bool
    {
        try {
            $this->beginTransaction();

            $p = $this->fetchOne(
                "SELECT status, id_mitra, id_mekanik FROM PESANAN WHERE id_pesanan = ? FOR UPDATE",
                [$idPesanan]
            );
            if ($p === null) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }
            if ($p['id_mitra'] === null) {
                throw new RuntimeException('Pesanan belum diterima oleh mitra.');
            }
            if (!in_array($p['status'], ['diterima_mitra', 'mekanik_menuju'], true)) {
                throw new RuntimeException('Mekanik tidak dapat ditugaskan pada status pesanan saat ini.');
            }

            // sudah ditugaskan ke mekanik yang sama -> tidak ada yang perlu dilakukan
            if ($p['id_mekanik'] !== null && (int) $p['id_mekanik'] === $idMekanik) {
                $this->commit();
                return true;
            }

            $jml = $this->fetchOne(
                "SELECT COUNT(*) AS n FROM DETAIL_LAYANAN_PESANAN WHERE id_pesanan = ?",
                [$idPesanan]
            );
            if ((int) $jml['n'] === 0) {
                throw new RuntimeException('Pesanan sparepart saja tidak memerlukan mekanik.');
            }

            $k = $this->fetchOne(
                "SELECT id_mitra, status_ketersediaan FROM MEKANIK WHERE id_mekanik = ? FOR UPDATE",
                [$idMekanik]
            );
            if ($k === null) {
                throw new RuntimeException('Mekanik tidak ditemukan.');
            }
            if ((int) $k['id_mitra'] !== (int) $p['id_mitra']) {
                throw new RuntimeException('Mekanik bukan berasal dari mitra yang menangani pesanan ini.');
            }
            if ($k['status_ketersediaan'] !== 'tersedia') {
                throw new RuntimeException('Mekanik sedang tidak tersedia.');
            }

            // bebaskan mekanik sebelumnya (jika pesanan dialihkan ke mekanik lain)
            if ($p['id_mekanik'] !== null) {
                $this->execute(
                    "UPDATE MEKANIK SET status_ketersediaan = 'tersedia' WHERE id_mekanik = ?",
                    [(int) $p['id_mekanik']]
                );
            }

            $this->execute(
                "UPDATE PESANAN SET id_mekanik = ? WHERE id_pesanan = ?",
                [$idMekanik, $idPesanan]
            );
            $this->execute(
                "UPDATE MEKANIK SET status_ketersediaan = 'bertugas' WHERE id_mekanik = ?",
                [$idMekanik]
            );

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // UPDATE STATUS PROGRES
    // ---------------------------------------------------------

    /**
     * Ubah status pesanan mengikuti STATUS_TRANSITIONS.
     * Efek samping otomatis:
     *  - 'selesai' / 'dibatalkan' -> mekanik dibebaskan (kembali 'tersedia')
     *  - 'dibatalkan'             -> stok sparepart dikembalikan
     *
     * @param string|null $catatanMekanik jika diisi, menimpa catatan_mekanik
     */
    public function updateStatus(int $idPesanan, string $statusBaru, ?string $catatanMekanik = null): bool
    {
        if (!array_key_exists($statusBaru, self::STATUS_TRANSITIONS)) {
            throw new InvalidArgumentException('Status tidak dikenal.');
        }
        if ($catatanMekanik !== null) {
            $catatanMekanik = trim($catatanMekanik);
            if ($catatanMekanik === '') {
                $catatanMekanik = null;
            }
        }

        try {
            $this->beginTransaction();

            $p = $this->fetchOne(
                "SELECT status, id_mekanik FROM PESANAN WHERE id_pesanan = ? FOR UPDATE",
                [$idPesanan]
            );
            if ($p === null) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            $lama = $p['status'];
            if (!in_array($statusBaru, self::STATUS_TRANSITIONS[$lama], true)) {
                throw new RuntimeException("Status tidak dapat diubah dari '{$lama}' ke '{$statusBaru}'.");
            }

            if (in_array($statusBaru, ['mekanik_menuju', 'dikerjakan'], true) && $p['id_mekanik'] === null) {
                throw new RuntimeException('Tugaskan mekanik terlebih dahulu.');
            }

            // diterima_mitra -> selesai hanya boleh untuk pesanan tanpa layanan (sparepart saja)
            if ($lama === 'diterima_mitra' && $statusBaru === 'selesai') {
                $jml = $this->fetchOne(
                    "SELECT COUNT(*) AS n FROM DETAIL_LAYANAN_PESANAN WHERE id_pesanan = ?",
                    [$idPesanan]
                );
                if ((int) $jml['n'] > 0) {
                    throw new RuntimeException('Pesanan jasa harus melalui tahap pengerjaan mekanik.');
                }
            }

            $this->execute(
                "UPDATE PESANAN
                    SET status = ?, catatan_mekanik = COALESCE(?, catatan_mekanik)
                  WHERE id_pesanan = ?",
                [$statusBaru, $catatanMekanik, $idPesanan]
            );

            if (in_array($statusBaru, ['selesai', 'dibatalkan'], true) && $p['id_mekanik'] !== null) {
                $this->execute(
                    "UPDATE MEKANIK SET status_ketersediaan = 'tersedia'
                      WHERE id_mekanik = ? AND status_ketersediaan = 'bertugas'",
                    [(int) $p['id_mekanik']]
                );
            }

            if ($statusBaru === 'dibatalkan') {
                $this->execute(
                    "UPDATE SPAREPART s
                       JOIN DETAIL_SPAREPART d ON d.id_sparepart = s.id_sparepart
                        SET s.stok = s.stok + d.jumlah
                      WHERE d.id_pesanan = ?",
                    [$idPesanan]
                );
            }

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // PENGAMBILAN DATA / RIWAYAT
    // ---------------------------------------------------------

    /** Detail lengkap satu pesanan (termasuk daftar layanan & sparepart). */
    public function getById(int $idPesanan): ?array
    {
        $row = $this->fetchOne($this->baseSelect() . " WHERE p.id_pesanan = ?", [$idPesanan]);
        if ($row === null) {
            return null;
        }
        $row = $this->decorate($row);

        $row['layanan'] = $this->fetchAll(
            "SELECT l.id_layanan, l.nama_layanan, l.kategori, d.biaya_layanan
               FROM DETAIL_LAYANAN_PESANAN d
               JOIN LAYANAN l ON l.id_layanan = d.id_layanan
              WHERE d.id_pesanan = ?",
            [$idPesanan]
        );
        $row['sparepart'] = $this->fetchAll(
            "SELECT s.id_sparepart, s.nama, d.jumlah, d.harga_satuan, d.subtotal
               FROM DETAIL_SPAREPART d
               JOIN SPAREPART s ON s.id_sparepart = d.id_sparepart
              WHERE d.id_pesanan = ?",
            [$idPesanan]
        );
        return $row;
    }

    /** Riwayat pesanan milik satu pelanggan (terbaru dulu). */
    public function getRiwayatByPelanggan(int $idPelanggan, ?string $status = null): array
    {
        return $this->listWhere("p.id_pelanggan = ?", [$idPelanggan], $status);
    }

    /** Pesanan yang ditangani satu mitra. */
    public function getByMitra(int $idMitra, ?string $status = null): array
    {
        return $this->listWhere("p.id_mitra = ?", [$idMitra], $status);
    }

    /** Pesanan yang dikerjakan satu mekanik. */
    public function getByMekanik(int $idMekanik, ?string $status = null): array
    {
        return $this->listWhere("p.id_mekanik = ?", [$idMekanik], $status);
    }

    /** Pesanan baru yang belum diambil mitra manapun (untuk admin/mitra). */
    public function getPesananMenunggu(): array
    {
        return $this->listWhere("p.status = 'menunggu'", [], null);
    }

    /** Semua pesanan (untuk admin), bisa difilter status. */
    public function getAll(?string $status = null): array
    {
        return $this->listWhere("1 = 1", [], $status);
    }

    // ---------------------------------------------------------
    // HELPER PRIVAT
    // ---------------------------------------------------------

    private function baseSelect(): string
    {
        return "SELECT p.*,
                       up.nama AS nama_pelanggan,
                       m.merk_tipe, m.plat_nomor,
                       mb.nama_bengkel,
                       um.nama AS nama_mekanik,
                       pb.status AS status_pembayaran,
                       (SELECT COUNT(*) FROM DETAIL_LAYANAN_PESANAN dl
                         WHERE dl.id_pesanan = p.id_pesanan) AS jumlah_layanan,
                       (SELECT COUNT(*) FROM DETAIL_SPAREPART ds
                         WHERE ds.id_pesanan = p.id_pesanan) AS jumlah_sparepart
                  FROM PESANAN p
                  JOIN PELANGGAN pl ON pl.id_pelanggan = p.id_pelanggan
                  JOIN USERS up ON up.id_user = pl.id_user
                  LEFT JOIN MOTOR m ON m.id_motor = p.id_motor
                  LEFT JOIN MITRA_BENGKEL mb ON mb.id_mitra = p.id_mitra
                  LEFT JOIN MEKANIK k ON k.id_mekanik = p.id_mekanik
                  LEFT JOIN USERS um ON um.id_user = k.id_user
                  LEFT JOIN PEMBAYARAN pb ON pb.id_pesanan = p.id_pesanan";
    }

    private function listWhere(string $where, array $params, ?string $status): array
    {
        $sql = $this->baseSelect() . " WHERE {$where}";
        if ($status !== null) {
            if (!array_key_exists($status, self::STATUS_TRANSITIONS)) {
                throw new InvalidArgumentException('Status filter tidak dikenal.');
            }
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY p.id_pesanan DESC";

        return array_map([$this, 'decorate'], $this->fetchAll($sql, $params));
    }

    /** Tambahkan kolom jenis_pesanan: 'jasa' | 'jasa_sparepart' | 'sparepart'. */
    private function decorate(array $row): array
    {
        $jasa = (int) $row['jumlah_layanan'] > 0;
        $part = (int) $row['jumlah_sparepart'] > 0;

        if ($jasa && $part) {
            $row['jenis_pesanan'] = 'jasa_sparepart';
        } elseif ($jasa) {
            $row['jenis_pesanan'] = 'jasa';
        } else {
            $row['jenis_pesanan'] = 'sparepart';
        }
        return $row;
    }

    /** Gabungkan sparepart duplikat & validasi: hasil [id_sparepart => jumlah]. */
    private function mergeSparepart(array $spareparts): array
    {
        $items = [];
        foreach ($spareparts as $s) {
            $id  = (int) ($s['id_sparepart'] ?? 0);
            $qty = (int) ($s['jumlah'] ?? 0);
            if ($id <= 0 || $qty <= 0) {
                throw new InvalidArgumentException('Data sparepart tidak valid (id dan jumlah harus > 0).');
            }
            $items[$id] = ($items[$id] ?? 0) + $qty;
        }
        return $items;
    }

    /** Ubah input jadwal (mis. dari <input type="datetime-local">) ke format MySQL. */
    private function normalizeJadwal($jadwal): ?string
    {
        if ($jadwal === null || trim((string) $jadwal) === '') {
            return null;
        }
        $ts = strtotime((string) $jadwal);
        if ($ts === false) {
            throw new InvalidArgumentException('Format jadwal tidak valid.');
        }
        return date('Y-m-d H:i:s', $ts);
    }
}