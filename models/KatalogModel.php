<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Akses master katalog jasa servis dan suku cadang.
 *
 * Tabel: LAYANAN dan SPAREPART.
 */
class KatalogModel extends BaseModel
{
    /** Kategori yang sesuai dengan ENUM kolom LAYANAN.kategori. */
    private const KATEGORI_LAYANAN = [
        'perawatan_rutin',
        'perbaikan_berat',
        'emergency_call',
    ];

    /**
     * Ambil seluruh layanan dengan nama kolom sesuai skema database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllLayanan(): array
    {
        return $this->fetchAll(
            'SELECT id_layanan, nama_layanan, kategori, tarif_dasar
               FROM LAYANAN
              ORDER BY nama_layanan ASC'
        );
    }

    /**
     * Cari layanan berdasarkan ID.
     *
     * @return array<string, mixed>|null
     */
    public function getLayananById(int $idLayanan): ?array
    {
        return $this->fetchOne(
            'SELECT id_layanan, nama_layanan, kategori, tarif_dasar
               FROM LAYANAN
              WHERE id_layanan = ?',
            [$idLayanan]
        );
    }

    /**
     * Tambahkan layanan baru dan kembalikan ID otomatisnya.
     *
     * Data wajib: nama_layanan dan tarif_dasar. kategori bersifat opsional;
     * bila tidak dikirim, layanan baru dikelompokkan sebagai perawatan_rutin,
     * kategori default yang dipilih untuk formulir lama yang belum memilikinya.
     *
     * tarif_dasar juga menerima nama lama "harga" agar formulir terdahulu tetap
     * dapat digunakan. Kolom deskripsi tidak disimpan karena tidak ada di skema.
     *
     * @param array<string, mixed> $data Data layanan dari formulir.
     * @return int ID layanan yang baru dibuat.
     * @throws InvalidArgumentException bila data tidak sesuai skema.
     */
    public function createLayanan(array $data): int
    {
        $nama = $this->requiredText($data, 'nama_layanan', 150);
        $tarif = $this->moneyValue($data['tarif_dasar'] ?? $data['harga'] ?? null, 'Tarif dasar');
        $kategori = $data['kategori'] ?? 'perawatan_rutin';
        $this->assertKategori((string) $kategori);

        $this->execute(
            'INSERT INTO LAYANAN (nama_layanan, kategori, tarif_dasar) VALUES (?, ?, ?)',
            [$nama, $kategori, $tarif]
        );

        return $this->lastInsertId();
    }

    /**
     * Perbarui nama, tarif, dan kategori layanan.
     *
     * Jika kategori tidak disertakan, kategori lama tidak diubah. Tarif lama
     * bernama "harga" tetap diterima sebagai alias untuk tarif_dasar.
     *
     * @param array<string, mixed> $data Data kolom layanan yang akan disimpan.
     * @return bool false jika ID layanan tidak ditemukan.
     * @throws InvalidArgumentException bila data tidak sesuai skema.
     */
    public function updateLayanan(int $idLayanan, array $data): bool
    {
        $nama = $this->requiredText($data, 'nama_layanan', 150);
        $tarif = $this->moneyValue($data['tarif_dasar'] ?? $data['harga'] ?? null, 'Tarif dasar');
        $kategori = $data['kategori'] ?? null;

        if ($kategori !== null) {
            $this->assertKategori((string) $kategori);
        }

        $statement = $this->execute(
            'UPDATE LAYANAN
                SET nama_layanan = ?, tarif_dasar = ?,
                    kategori = COALESCE(?, kategori)
              WHERE id_layanan = ?',
            [$nama, $tarif, $kategori, $idLayanan]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Hapus layanan; constraint database akan menolak jika layanan telah dipakai.
     */
    public function deleteLayanan(int $idLayanan): bool
    {
        return $this->execute(
            'DELETE FROM LAYANAN WHERE id_layanan = ?',
            [$idLayanan]
        )->rowCount() > 0;
    }

    /**
     * Ambil seluruh suku cadang berikut harga dan stok fisik.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllSparepart(): array
    {
        return $this->fetchAll(
            'SELECT id_sparepart, nama, stok, harga, updated_at
               FROM SPAREPART
              ORDER BY nama ASC'
        );
    }

    /**
     * Cari suku cadang berdasarkan ID.
     *
     * @return array<string, mixed>|null
     */
    public function getSparepartById(int $idSparepart): ?array
    {
        return $this->fetchOne(
            'SELECT id_sparepart, nama, stok, harga, updated_at
               FROM SPAREPART
              WHERE id_sparepart = ?',
            [$idSparepart]
        );
    }

    /**
     * Tambahkan suku cadang baru, termasuk harga dan stok awal opsional.
     *
     * Skema memberi nilai awal stok 0. Alias nama_sparepart dan harga_satuan
     * diterima agar cocok dengan formulir versi sebelumnya.
     *
     * @param array<string, mixed> $data Data suku cadang dari formulir.
     * @return int ID suku cadang yang baru dibuat.
     * @throws InvalidArgumentException bila data tidak sesuai skema.
     */
    public function createSparepart(array $data): int
    {
        $nama = $this->requiredText($data, 'nama', 150, 'nama_sparepart');
        $harga = $this->moneyValue($data['harga'] ?? $data['harga_satuan'] ?? null, 'Harga');
        $stok = $data['stok'] ?? 0;

        if (!is_numeric($stok) || (string) (int) $stok !== (string) $stok || (int) $stok < 0) {
            throw new InvalidArgumentException('Stok awal harus bilangan bulat 0 atau lebih.');
        }

        $this->execute(
            'INSERT INTO SPAREPART (nama, stok, harga) VALUES (?, ?, ?)',
            [$nama, (int) $stok, $harga]
        );

        return $this->lastInsertId();
    }

    /**
     * Perbarui nama dan harga tanpa mengubah jumlah stok.
     *
     * @param array<string, mixed> $data Data suku cadang dari formulir.
     * @return bool false jika ID tidak ditemukan.
     * @throws InvalidArgumentException bila data tidak sesuai skema.
     */
    public function updateSparepart(int $idSparepart, array $data): bool
    {
        $nama = $this->requiredText($data, 'nama', 150, 'nama_sparepart');
        $harga = $this->moneyValue($data['harga'] ?? $data['harga_satuan'] ?? null, 'Harga');

        return $this->execute(
            'UPDATE SPAREPART SET nama = ?, harga = ? WHERE id_sparepart = ?',
            [$nama, $harga, $idSparepart]
        )->rowCount() > 0;
    }

    /**
     * Hapus suku cadang; constraint database melindungi riwayat transaksi.
     */
    public function deleteSparepart(int $idSparepart): bool
    {
        return $this->execute(
            'DELETE FROM SPAREPART WHERE id_sparepart = ?',
            [$idSparepart]
        )->rowCount() > 0;
    }

    /**
     * Tambahkan stok secara atomik agar restock bersamaan tidak saling menimpa.
     *
     * @param int $jumlahTambah Harus lebih besar dari nol.
     * @return bool false bila barang tidak ditemukan atau stok akan melewati INT.
     * @throws InvalidArgumentException bila jumlah bukan bilangan positif.
     */
    public function restockSparepart(int $idSparepart, int $jumlahTambah): bool
    {
        if ($jumlahTambah < 1 || $jumlahTambah > 2147483647) {
            throw new InvalidArgumentException('Jumlah restock harus bilangan bulat positif.');
        }

        return $this->execute(
            'UPDATE SPAREPART
                SET stok = stok + ?
              WHERE id_sparepart = ? AND stok <= 2147483647 - ?',
            [$jumlahTambah, $idSparepart, $jumlahTambah]
        )->rowCount() > 0;
    }

    /**
     * Ambil teks wajib, rapikan spasi, dan batasi panjang sesuai kolom database.
     *
     * @param array<string, mixed> $data Sumber nilai yang akan diperiksa.
     */
    private function requiredText(
        array $data,
        string $key,
        int $maxLength,
        ?string $legacyKey = null
    ): string {
        $value = $data[$key] ?? ($legacyKey !== null ? ($data[$legacyKey] ?? null) : null);

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($key . ' wajib diisi.');
        }

        $value = trim($value);
        $characters = [];
        $characterCount = preg_match_all('/./us', $value, $characters);
        if ($characterCount === false) {
            throw new InvalidArgumentException($key . ' harus menggunakan teks UTF-8 yang valid.');
        }
        if ($characterCount > $maxLength) {
            throw new InvalidArgumentException($key . ' melebihi batas ' . $maxLength . ' karakter.');
        }

        return $value;
    }

    /**
     * Validasi nilai uang sebagai angka nonnegatif dalam presisi DECIMAL(12,2).
     */
    private function moneyValue($value, string $fieldName): string
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException($fieldName . ' harus angka nonnegatif dengan maksimal 2 desimal.');
        }

        $value = (string) $value;
        if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw new InvalidArgumentException($fieldName . ' harus angka nonnegatif dengan maksimal 2 desimal.');
        }

        $whole = ltrim($matches[1], '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return $whole . '.' . $fraction;
    }

    /** Pastikan kategori layanan adalah salah satu nilai ENUM database. */
    private function assertKategori(string $kategori): void
    {
        if (!in_array($kategori, self::KATEGORI_LAYANAN, true)) {
            throw new InvalidArgumentException('Kategori layanan tidak valid.');
        }
    }
}
