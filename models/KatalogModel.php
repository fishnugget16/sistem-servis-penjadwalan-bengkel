<?php
/**
 * ============================================================================
 * FILE: models/KatalogModel.php
 * DESKRIPSI: Model Akses Master Katalog Jasa Servis (LAYANAN) & Suku Cadang (SPAREPART).
 * ============================================================================
 * CARA KERJA:
 * Menyediakan operasi baca dan CRUD untuk tabel master LAYANAN dan SPAREPART,
 * termasuk validasi teks UTF-8, validasi nominal DECIMAL(12,2), validasi kategori ENUM,
 * serta restock stok sparepart secara atomik di level SQL.
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel DB: LAYANAN (file query/database/database.sql line 287),
 *   SPAREPART (file query/database/database.sql line 310)
 * - Dipanggil oleh:
 *   - file controllers/AdminKatalogController.php line 42 (kelola layanan, sparepart, restock)
 *   - file controllers/PesananController.php line 41 (tampilkan katalog & validasi item order)
 *
 * DAMPAK BILA DIEDIT:
 * - Bila konstanta KATEGORI_LAYANAN diubah, sesuaikan ENUM di file query/database/database.sql line 287
 *   dan dropdown di file views/admin/kelola_layanan.php line 4.
 * - Bila nama kolom pada query SELECT diubah, cek pemakainya di file views/admin/kelola_layanan.php line 4,
 *   file views/admin/kelola_sparepart.php line 4, dan file views/pelanggan/order_form.php line 4.
 * ============================================================================
 */

// Memuat kelas induk BaseModel (lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas KatalogModel
 * Mengelola seluruh query dan validasi katalog LAYANAN dan SPAREPART.
 */
class KatalogModel extends BaseModel
{
    /**
     * Daftar kategori valid sesuai definisi ENUM kolom LAYANAN.kategori di file query/database/database.sql line 287.
     * DAMPAK BILA DIEDIT: Harus sama persis dengan opsi di file views/admin/kelola_layanan.php line 4.
     */
    private const KATEGORI_LAYANAN = [
        'perawatan_rutin',
        'perbaikan_berat',
        'emergency_call',
    ];

    // =========================================================================
    // BAGIAN 1: KATALOG LAYANAN JASA (TABEL LAYANAN)
    // =========================================================================

    /**
     * getAllLayanan()
     * Mengambil seluruh daftar layanan jasa diurutkan berdasarkan abjad nama_layanan (A-Z).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AdminKatalogController::kelolaLayanan() (lihat di file controllers/AdminKatalogController.php line 148)
     *   - PesananController::renderForm() (lihat di file controllers/PesananController.php line 246)
     *
     * @return array<int, array<string, mixed>> Daftar seluruh layanan.
     */
    public function getAllLayanan(): array
    {
        // Mengambil kolom lengkap LAYANAN terurut menaik berdasarkan nama_layanan.
        return $this->fetchAll(
            'SELECT id_layanan, nama_layanan, kategori, tarif_dasar
               FROM LAYANAN
              ORDER BY nama_layanan ASC'
        );
    }

    /**
     * getLayananById()
     * Mencari satu layanan jasa berdasarkan Primary Key id_layanan.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AdminKatalogController::kelolaLayanan() (lihat di file controllers/AdminKatalogController.php line 148)
     *   - PesananController::store() (lihat di file controllers/PesananController.php line 74)
     *
     * @param int $idLayanan ID layanan yang dicari.
     * @return array<string, mixed>|null Baris data layanan, atau null jika tidak ditemukan.
     */
    public function getLayananById(int $idLayanan): ?array
    {
        // Menjalankan SELECT terparameterisasi berdasarkan id_layanan.
        return $this->fetchOne(
            'SELECT id_layanan, nama_layanan, kategori, tarif_dasar
               FROM LAYANAN
              WHERE id_layanan = ?',
            [$idLayanan]
        );
    }

    /**
     * createLayanan()
     * Memvalidasi dan menambahkan layanan jasa baru ke tabel LAYANAN lalu mengembalikan ID-nya.
     *
     * CARA KERJA:
     * 1. Validasi nama_layanan (wajib, maks 150 karakter) melalui requiredText() (line 366).
     * 2. Validasi tarif_dasar (menerima alias lama 'harga') melalui moneyValue() (line 406).
     * 3. Mengambil kategori (default 'perawatan_rutin') lalu cek ENUM via assertKategori() (line 439).
     * 4. Menjalankan INSERT INTO LAYANAN dan mengembalikan lastInsertId().
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::storeLayanan() (lihat di file controllers/AdminKatalogController.php line 169).
     *
     * @param array<string, mixed> $data Input dari bacaInputLayanan() di Controller.
     * @return int id_layanan yang baru dibuat.
     * @throws InvalidArgumentException Bila data tidak memenuhi aturan validasi.
     */
    public function createLayanan(array $data): int
    {
        // Validasi nama layanan wajib diisi dan panjang maksimal 150 karakter UTF-8.
        $nama = $this->requiredText($data, 'nama_layanan', 150);
        // Validasi nominal tarif_dasar (fallback ke key 'harga' untuk kompatibilitas form lama).
        $tarif = $this->moneyValue($data['tarif_dasar'] ?? $data['harga'] ?? null, 'Tarif dasar');
        // Gunakan kategori dari form, atau default 'perawatan_rutin' jika tidak dikirim.
        $kategori = $data['kategori'] ?? 'perawatan_rutin';
        // Pastikan nilai kategori termasuk ENUM yang sah.
        $this->assertKategori((string) $kategori);

        // Simpan layanan baru ke tabel LAYANAN.
        $this->execute(
            'INSERT INTO LAYANAN (nama_layanan, kategori, tarif_dasar) VALUES (?, ?, ?)',
            [$nama, $kategori, $tarif]
        );

        // Kembalikan ID layanan baru dari AUTO_INCREMENT.
        return $this->lastInsertId();
    }

    /**
     * updateLayanan()
     * Memperbarui nama, tarif_dasar, dan kategori layanan jasa berdasarkan id_layanan.
     *
     * CARA KERJA:
     * Jika $data['kategori'] tidak disertakan (null), SQL COALESCE(?, kategori) menjaga
     * nilai kategori lama tetap utuh tanpa tertimpa NULL.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::updateLayanan() (lihat di file controllers/AdminKatalogController.php line 200).
     *
     * @param int                  $idLayanan ID layanan yang akan diubah.
     * @param array<string, mixed> $data      Data input baru.
     * @return bool False jika id_layanan tidak ditemukan di tabel LAYANAN.
     */
    public function updateLayanan(int $idLayanan, array $data): bool
    {
        // Validasi nama_layanan dan tarif_dasar (alias 'harga' tetap didukung).
        $nama = $this->requiredText($data, 'nama_layanan', 150);
        $tarif = $this->moneyValue($data['tarif_dasar'] ?? $data['harga'] ?? null, 'Tarif dasar');
        $kategori = $data['kategori'] ?? null;

        // Jika kategori dikirim, validasi nilainya terhadap whitelist KATEGORI_LAYANAN.
        if ($kategori !== null) {
            $this->assertKategori((string) $kategori);
        }

        // Eksekusi UPDATE; COALESCE(?, kategori) memakai nilai baru jika non-null, atau mempertahankan kolom lama jika null.
        $statement = $this->execute(
            'UPDATE LAYANAN
                SET nama_layanan = ?, tarif_dasar = ?,
                    kategori = COALESCE(?, kategori)
              WHERE id_layanan = ?',
            [$nama, $tarif, $kategori, $idLayanan]
        );

        // True jika baris dengan id_layanan tersebut ditemukan.
        return $statement->rowCount() > 0;
    }

    /**
     * deleteLayanan()
     * Menghapus satu layanan dari katalog master LAYANAN.
     *
     * CARA KERJA:
     * Jika layanan pernah dipesan (ada di DETAIL_LAYANAN_PESANAN), constraint FK fk_dlp_layanan
     * (ON DELETE RESTRICT di file query/database/database.sql line 405) akan menolak
     * dengan PDOException error 1451 yang kemudian ditangkap oleh AdminKatalogController::deleteLayanan().
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::deleteLayanan() (lihat di file controllers/AdminKatalogController.php line 228).
     *
     * @param int $idLayanan ID layanan yang akan dihapus.
     * @return bool True jika terhapus, false jika ID tidak ditemukan.
     */
    public function deleteLayanan(int $idLayanan): bool
    {
        // Jalankan DELETE dan periksa apakah ada baris yang terhapus.
        return $this->execute(
            'DELETE FROM LAYANAN WHERE id_layanan = ?',
            [$idLayanan]
        )->rowCount() > 0;
    }

    // =========================================================================
    // BAGIAN 2: KATALOG SUKU CADANG (TABEL SPAREPART)
    // =========================================================================

    /**
     * getAllSparepart()
     * Mengambil seluruh daftar suku cadang beserta stok fisik dan harganya (urut nama A-Z).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AdminKatalogController::kelolaSparepart() (lihat di file controllers/AdminKatalogController.php line 255)
     *   - PesananController::renderForm() (lihat di file controllers/PesananController.php line 246)
     *
     * @return array<int, array<string, mixed>> Daftar seluruh sparepart.
     */
    public function getAllSparepart(): array
    {
        // Mengambil kolom id_sparepart, nama, stok, harga, updated_at terurut abjad.
        return $this->fetchAll(
            'SELECT id_sparepart, nama, stok, harga, updated_at
               FROM SPAREPART
              ORDER BY nama ASC'
        );
    }

    /**
     * getSparepartById()
     * Mencari satu suku cadang berdasarkan Primary Key id_sparepart.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - AdminKatalogController::kelolaSparepart() (lihat di file controllers/AdminKatalogController.php line 255)
     *   - PesananController::store() (lihat di file controllers/PesananController.php line 74)
     *
     * @param int $idSparepart ID sparepart yang dicari.
     * @return array<string, mixed>|null Baris data sparepart, atau null jika tidak ditemukan.
     */
    public function getSparepartById(int $idSparepart): ?array
    {
        // Menjalankan SELECT terparameterisasi berdasarkan id_sparepart.
        return $this->fetchOne(
            'SELECT id_sparepart, nama, stok, harga, updated_at
               FROM SPAREPART
              WHERE id_sparepart = ?',
            [$idSparepart]
        );
    }

    /**
     * createSparepart()
     * Memvalidasi dan menambahkan item suku cadang baru ke tabel SPAREPART.
     *
     * CARA KERJA:
     * 1. Validasi nama (juga menerima alias 'nama_sparepart') maks 150 karakter.
     * 2. Validasi harga (juga menerima alias 'harga_satuan') format DECIMAL(12,2).
     * 3. Validasi stok awal harus bilangan bulat >= 0.
     * 4. INSERT INTO SPAREPART dan kembalikan ID baru.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::storeSparepart() (lihat di file controllers/AdminKatalogController.php line 276).
     *
     * @param array<string, mixed> $data Input dari bacaInputSparepart(true).
     * @return int id_sparepart baru.
     */
    public function createSparepart(array $data): int
    {
        // Validasi nama sparepart (mendukung key lama 'nama_sparepart').
        $nama = $this->requiredText($data, 'nama', 150, 'nama_sparepart');
        // Validasi harga jual satuan (mendukung key lama 'harga_satuan').
        $harga = $this->moneyValue($data['harga'] ?? $data['harga_satuan'] ?? null, 'Harga');
        // Ambil stok awal, default 0 jika tidak dikirim.
        $stok = $data['stok'] ?? 0;

        // Pastikan stok berupa angka bulat murni (bukan desimal/teks) dan bernilai >= 0.
        if (!is_numeric($stok) || (string) (int) $stok !== (string) $stok || (int) $stok < 0) {
            throw new InvalidArgumentException('Stok awal harus bilangan bulat 0 atau lebih.');
        }

        // Sisipkan data sparepart baru ke tabel SPAREPART.
        $this->execute(
            'INSERT INTO SPAREPART (nama, stok, harga) VALUES (?, ?, ?)',
            [$nama, (int) $stok, $harga]
        );

        // Kembalikan ID sparepart baru.
        return $this->lastInsertId();
    }

    /**
     * updateSparepart()
     * Memperbarui nama dan harga suku cadang tanpa menyentuh jumlah stok fisik.
     * (Penambahan stok dipisahkan ke restockSparepart() agar aman dari race condition).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::updateSparepart() (lihat di file controllers/AdminKatalogController.php line 305).
     *
     * @param int                  $idSparepart ID sparepart yang diubah.
     * @param array<string, mixed> $data        Input nama dan harga baru.
     * @return bool False jika id_sparepart tidak ditemukan.
     */
    public function updateSparepart(int $idSparepart, array $data): bool
    {
        // Validasi nama dan harga baru.
        $nama = $this->requiredText($data, 'nama', 150, 'nama_sparepart');
        $harga = $this->moneyValue($data['harga'] ?? $data['harga_satuan'] ?? null, 'Harga');

        // Jalankan UPDATE tanpa mengubah kolom stok.
        return $this->execute(
            'UPDATE SPAREPART SET nama = ?, harga = ? WHERE id_sparepart = ?',
            [$nama, $harga, $idSparepart]
        )->rowCount() > 0;
    }

    /**
     * deleteSparepart()
     * Menghapus item sparepart dari master; constraint database menolak jika sudah pernah terjual.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::deleteSparepart() (lihat di file controllers/AdminKatalogController.php line 331).
     * - Terkait FK fk_ds_sparepart ON DELETE RESTRICT di file query/database/database.sql line 432.
     */
    public function deleteSparepart(int $idSparepart): bool
    {
        // Jalankan DELETE dan kembalikan true jika ada baris yang terhapus.
        return $this->execute(
            'DELETE FROM SPAREPART WHERE id_sparepart = ?',
            [$idSparepart]
        )->rowCount() > 0;
    }

    /**
     * restockSparepart()
     * Menambahkan stok sparepart secara atomik langsung di MySQL (stok = stok + ?)
     * sehingga dua proses restock atau transaksi yang bersamaan tidak saling menimpa angka stok.
     *
     * CARA KERJA:
     * 1. Memastikan $jumlahTambah berada di rentang 1 s/d batas atas INT bertanda (2.147.483.647).
     * 2. Menjalankan "SET stok = stok + ?" dengan syarat "AND stok <= 2147483647 - ?"
     *    untuk mencegah integer overflow di MySQL.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: AdminKatalogController::restockSparepart() (lihat di file controllers/AdminKatalogController.php line 353).
     * - Form input berasal dari: file views/admin/kelola_sparepart.php line 60.
     *
     * @param int $idSparepart  ID sparepart yang ditambah stoknya.
     * @param int $jumlahTambah Jumlah unit tambahan (wajib >= 1).
     * @return bool False jika ID tidak ada atau penambahan akan melebihi batas maksimum INT.
     */
    public function restockSparepart(int $idSparepart, int $jumlahTambah): bool
    {
        // Validasi rentang positif dalam batas 32-bit signed INT.
        if ($jumlahTambah < 1 || $jumlahTambah > 2147483647) {
            throw new InvalidArgumentException('Jumlah restock harus bilangan bulat positif.');
        }

        // Penjumlahan atomik langsung di SQL + penjaga overflow di klausa WHERE.
        return $this->execute(
            'UPDATE SPAREPART
                SET stok = stok + ?
              WHERE id_sparepart = ? AND stok <= 2147483647 - ?',
            [$jumlahTambah, $idSparepart, $jumlahTambah]
        )->rowCount() > 0;
    }

    // =========================================================================
    // BAGIAN 3: HELPER VALIDASI PRIVAT
    // =========================================================================

    /**
     * requiredText()
     * Mengambil string wajib dari array $data (dengan fallback $legacyKey), merapikan spasi,
     * memvalidasi encoding UTF-8, dan mengecek batas panjang karakter sesuai kolom VARCHAR database.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: createLayanan, updateLayanan, createSparepart, updateSparepart di file ini.
     */
    private function requiredText(
        array $data,
        string $key,
        int $maxLength,
        ?string $legacyKey = null
    ): string {
        // Ambil nilai utama dari $key, atau fallback ke $legacyKey jika disediakan.
        $value = $data[$key] ?? ($legacyKey !== null ? ($data[$legacyKey] ?? null) : null);

        // Pastikan bertipe string dan tidak kosong setelah di-trim.
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($key . ' wajib diisi.');
        }

        // Rapikan spasi di awal dan akhir teks.
        $value = trim($value);
        $characters = [];
        // Hitung jumlah karakter Unicode (UTF-8) menggunakan regex modifier /u agar huruf multibyte dihitung 1 karakter.
        $characterCount = preg_match_all('/./us', $value, $characters);
        // Jika preg_match_all mengembalikan false, string mengandung byte UTF-8 rusak.
        if ($characterCount === false) {
            throw new InvalidArgumentException($key . ' harus menggunakan teks UTF-8 yang valid.');
        }
        // Pastikan panjang karakter tidak melebihi batas VARCHAR kolom di MySQL.
        if ($characterCount > $maxLength) {
            throw new InvalidArgumentException($key . ' melebihi batas ' . $maxLength . ' karakter.');
        }

        // Kembalikan teks bersih siap simpan.
        return $value;
    }

    /**
     * moneyValue()
     * Memvalidasi nilai nominal uang nonnegatif agar sesuai tipe DECIMAL(12,2) pada MySQL
     * (maksimal 10 digit sebelum koma dan 2 digit setelah koma).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: createLayanan, updateLayanan, createSparepart, updateSparepart di file ini.
     *
     * @return string Angka terformat pasti 2 angka di belakang titik (contoh: '75000.00').
     */
    private function moneyValue($value, string $fieldName): string
    {
        // Nilai harus skalar (string/int/float), bukan array/object/null.
        if (!is_scalar($value)) {
            throw new InvalidArgumentException($fieldName . ' harus angka nonnegatif dengan maksimal 2 desimal.');
        }

        // Konversi ke string lalu cocokkan dengan pola maksimal 10 digit bulat dan opsional .1 atau .2 desimal.
        $value = (string) $value;
        if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw new InvalidArgumentException($fieldName . ' harus angka nonnegatif dengan maksimal 2 desimal.');
        }

        // Hilangkan nol berlebih di depan angka bulat (kecuali jika nilainya memang '0').
        $whole = ltrim($matches[1], '0');
        $whole = $whole === '' ? '0' : $whole;
        // Lengkapi bagian desimal dengan trailing zero hingga tepat 2 digit (misal '5' -> '50', '' -> '00').
        $fraction = str_pad($matches[2] ?? '', 2, '0');

        // Gabungkan menjadi string DECIMAL(12,2) yang siap dikirim ke MySQL.
        return $whole . '.' . $fraction;
    }

    /**
     * assertKategori()
     * Memastikan string kategori layanan cocok secara ketat dengan konstanta KATEGORI_LAYANAN (line 38).
     */
    private function assertKategori(string $kategori): void
    {
        // Tolak nilai di luar daftar ENUM database.
        if (!in_array($kategori, self::KATEGORI_LAYANAN, true)) {
            throw new InvalidArgumentException('Kategori layanan tidak valid.');
        }
    }
}
