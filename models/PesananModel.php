<?php
/**
 * ============================================================================
 * FILE: models/PesananModel.php
 * DESKRIPSI: Model Inti Transaksi Pesanan (3 Skenario), Penugasan, & Status Progres.
 * ============================================================================
 * CARA KERJA:
 * Mengatur seluruh siklus hidup transaksi pesanan di aplikasi Servisku:
 * 1. Pembuatan pesanan 3 skenario atomik (Hanya Jasa, Jasa + Sparepart, Hanya Sparepart)
 *    dengan penguncian baris stok (SELECT ... FOR UPDATE) dan kalkulasi biaya server-side.
 * 2. Penugasan bengkel mitra (assignMitra) dan penugasan mekanik (assignMekanik) dengan
 *    otomatisasi perubahan status ketersediaan mekanik ('tersedia' <-> 'bertugas').
 * 3. Transisi status pesanan tervalidasi (STATUS_TRANSITIONS) beserta efek samping
 *    pembebasan mekanik saat selesai/batal dan pengembalian stok sparepart saat dibatalkan.
 * 4. Pengambilan daftar & detail pesanan (melengkapi kolom turunan 'jenis_pesanan').
 *
 * KETERGANTUNGAN:
 * - Mewarisi: file models/BaseModel.php line 35
 * - Tabel DB: PESANAN (file query/database/database.sql line 338),
 *   DETAIL_LAYANAN_PESANAN (file query/database/database.sql line 405),
 *   DETAIL_SPAREPART (file query/database/database.sql line 432),
 *   plus JOIN ke LAYANAN, SPAREPART, MOTOR, MITRA_BENGKEL, MEKANIK, PELANGGAN, USERS, PEMBAYARAN.
 * - Trigger DB terkait:
 *   file query/database/database.sql line 507 dan file query/database/database.sql line 598
 *   otomatis memotong SPAREPART.stok dan menghitung ulang PESANAN.estimasi_biaya saat INSERT detail.
 * - Dipanggil oleh 5 Controller:
 *   - file controllers/PelangganController.php line 36
 *   - file controllers/PesananController.php line 41
 *   - file controllers/MitraController.php line 39
 *   - file controllers/MekanikController.php line 35
 *   - file controllers/PembayaranController.php line 38
 *
 * DAMPAK BILA DIEDIT:
 * - Bila STATUS_TRANSITIONS diubah, cek juga $alurStatus di file controllers/MekanikController.php line 35,
 *   file controllers/MitraController.php line 243, dan file controllers/PembayaranController.php line 213.
 * - Bila nama alias pada baseSelect() atau decorate() diubah (seperti nama_pelanggan,
 *   nama_mekanik, status_pembayaran, jenis_pesanan, jumlah_layanan), banyak View di
 *   views/pelanggan/, views/mitra/, dan views/mekanik/ akan ikut terdampak.
 * ============================================================================
 */

// Memuat kelas induk BaseModel (lihat di file models/BaseModel.php line 35).
require_once __DIR__ . '/BaseModel.php';

/**
 * Kelas PesananModel
 * Mengelola seluruh transaksi pesanan, detail item, penugasan, dan progres pengerjaan.
 */
class PesananModel extends BaseModel
{
    /**
     * Peta transisi status pesanan yang diizinkan (state machine):
     *   status_sekarang => [daftar_status_berikutnya_yang_sah].
     * Catatan: Transisi 'diterima_mitra' -> 'selesai' hanya sah untuk skenario Hanya Sparepart
     * (order tanpa layanan jasa yang tidak butuh mekanik).
     *
     * DAMPAK BILA DIEDIT: Harus selaras dengan ENUM PESANAN.status (file query/database/database.sql line 338),
     * konstanta status di file controllers/BaseController.php line 58,
     * dan alur di file controllers/MekanikController.php line 35.
     */
    public const STATUS_TRANSITIONS = [
        'menunggu'       => ['diterima_mitra', 'dibatalkan'],
        'diterima_mitra' => ['mekanik_menuju', 'selesai', 'dibatalkan'],
        'mekanik_menuju' => ['dikerjakan', 'dibatalkan'],
        'dikerjakan'     => ['selesai'],
        'selesai'        => [],
        'dibatalkan'     => [],
    ];

    // ---------------------------------------------------------
    // BAGIAN 1: MEMBUAT PESANAN (3 SKENARIO)
    // ---------------------------------------------------------

    /**
     * createPesanan()
     * Membuat header PESANAN dan seluruh baris detail layanan/sparepart dalam satu transaksi atomik.
     *
     * CARA KERJA:
     * 1. Menormalisasi input ($idPelanggan, $idMotor, $alamat, $keluhan, $jadwal),
     *    menghapus duplikat $layananIds, dan menggabungkan item sparepart kembar via mergeSparepart() (line 663).
     * 2. Validasi aturan skenario sebelum membuka transaksi:
     *    - Wajib memilih minimal 1 layanan atau 1 sparepart.
     *    - Jika ada layanan jasa (Skenario 1 atau 2), id_motor dan jadwal wajib terisi.
     *    - Jika hanya sparepart (Skenario 3), id_motor, jadwal, dan keluhan boleh NULL.
     * 3. Memulai transaksi database (beginTransaction).
     * 4. Memastikan PELANGGAN ada, dan jika $idMotor != null, memastikan MOTOR milik pelanggan tersebut.
     * 5. Mengambil tarif_dasar resmi dari tabel LAYANAN (menolak harga dari sisi klien/form).
     * 6. Mengurutkan ID sparepart (ksort) lalu mengunci baris SPAREPART dengan FOR UPDATE untuk mencegah
     *    deadlock dan race condition kehabisan stok saat dua pelanggan memesan barang yang sama bersamaan.
     * 7. Menyimpan header PESANAN dengan status awal 'menunggu'.
     * 8. Menyimpan DETAIL_LAYANAN_PESANAN & DETAIL_SPAREPART — pada tahap ini Trigger
     *    file query/database/database.sql line 598 dan file query/database/database.sql line 507
     *    otomatis mengurangi SPAREPART.stok dan menghitung ulang PESANAN.estimasi_biaya!
     * 9. Commit transaksi dan kembalikan id_pesanan baru; bila gagal, rollBack seluruhnya.
     *
     * KETERGANTUNGAN:
     * - Memanggil: normalizeJadwal() (line 683), mergeSparepart() (line 663).
     * - Dipanggil oleh: PesananController::store() (lihat di file controllers/PesananController.php line 74).
     * - Mengandalkan Trigger DB: file query/database/database.sql line 507 & file query/database/database.sql line 598.
     *
     * DAMPAK BILA DIEDIT:
     * - Bila struktur parameter $data / $layananIds / $spareparts diubah, wajib update pemanggilannya di
     *   file controllers/PesananController.php line 74.
     * - Jangan menambahkan UPDATE SPAREPART pengurang stok manual di sini selama Trigger
     *   file query/database/database.sql line 507 masih aktif, karena stok akan terpotong dua kali!
     *
     * @param array $data       ['id_pelanggan', 'alamat', opsional 'id_motor', 'jadwal', 'keluhan'].
     * @param int[] $layananIds Array ID layanan, misal [1, 3].
     * @param array $spareparts Array item sparepart, misal [['id_sparepart' => 2, 'jumlah' => 1]].
     * @return int ID pesanan baru.
     */
    public function createPesanan(array $data, array $layananIds = [], array $spareparts = []): int
    {
        // Ekstrak dan normalisasi nilai input dari array $data.
        $idPelanggan = (int) ($data['id_pelanggan'] ?? 0);
        $idMotor     = !empty($data['id_motor']) ? (int) $data['id_motor'] : null;
        $alamat      = trim((string) ($data['alamat'] ?? ''));
        $keluhan     = trim((string) ($data['keluhan'] ?? ''));
        $keluhan     = $keluhan === '' ? null : $keluhan;
        // Konversi format jadwal (misal dari input datetime-local) ke 'Y-m-d H:i:s' MySQL.
        $jadwal      = $this->normalizeJadwal($data['jadwal'] ?? null);

        // Bersihkan daftar id_layanan: ubah ke int, buang <= 0/kosong, buang duplikat, re-index array.
        $layananIds = array_values(array_unique(array_filter(array_map('intval', $layananIds))));
        // Gabungkan item sparepart duplikat menjadi peta [id_sparepart => total_jumlah].
        $items      = $this->mergeSparepart($spareparts);

        // ---- Validasi input dasar sebelum membuka transaksi database ----
        if ($idPelanggan <= 0) {
            throw new InvalidArgumentException('Pelanggan wajib diisi.');
        }
        if ($alamat === '') {
            throw new InvalidArgumentException('Alamat wajib diisi.');
        }
        if (empty($layananIds) && empty($items)) {
            throw new InvalidArgumentException('Pilih minimal satu layanan atau satu sparepart.');
        }
        // Skenario 1 & 2 (memuat jasa) wajib mencantumkan motor dan jadwal kunjungan mekanik.
        if (!empty($layananIds) && ($idMotor === null || $jadwal === null)) {
            throw new InvalidArgumentException('Pesanan jasa wajib memilih motor dan jadwal.');
        }

        try {
            // Buka transaksi atomik agar header + detail + potong stok sukses bersama atau batal bersama.
            $this->beginTransaction();

            // Pastikan ID pelanggan benar-benar ada di database.
            if ($this->fetchOne("SELECT 1 FROM PELANGGAN WHERE id_pelanggan = ?", [$idPelanggan]) === null) {
                throw new RuntimeException('Pelanggan tidak ditemukan.');
            }
            // Jika motor dipilih, verifikasi bahwa motor tersebut benar milik pelanggan pemesan.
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

            // ---- Langkah A: Ambil harga resmi tiap layanan dari tabel LAYANAN ----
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

            // ---- Langkah B: Kunci baris SPAREPART (FOR UPDATE) & cek kecukupan stok ----
            $sparepartRows = [];
            // Urutkan berdasarkan ID sparepart agar transaksi paralel mengunci baris dengan urutan sama (cegah deadlock).
            ksort($items);
            foreach ($items as $idSp => $qty) {
                // FOR UPDATE menahan transaksi lain membaca/mengubah stok baris ini sampai commit/rollBack.
                $s = $this->fetchOne(
                    "SELECT nama, stok, harga FROM SPAREPART WHERE id_sparepart = ? FOR UPDATE",
                    [$idSp]
                );
                if ($s === null) {
                    throw new RuntimeException("Sparepart #{$idSp} tidak ditemukan.");
                }
                // Tolak pesanan sebelum INSERT apabila stok fisik kurang dari kuantitas diminta.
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

            // ---- Langkah C: Simpan baris induk PESANAN dengan status awal 'menunggu' ----
            $this->execute(
                "INSERT INTO PESANAN
                    (id_pelanggan, id_motor, id_mitra, id_mekanik, keluhan, alamat,
                     jadwal, catatan_mekanik, estimasi_biaya, status)
                 VALUES (?, ?, NULL, NULL, ?, ?, ?, NULL, ?, 'menunggu')",
                [$idPelanggan, $idMotor, $keluhan, $alamat, $jadwal, number_format($total, 2, '.', '')]
            );
            // Ambil id_pesanan baru untuk dipakai pada tabel detail.
            $idPesanan = $this->lastInsertId();

            // ---- Langkah D: Simpan DETAIL_LAYANAN_PESANAN (memicu Trigger hitung estimasi_biaya) ----
            foreach ($layananRows as [$idLayanan, $biaya]) {
                $this->execute(
                    "INSERT INTO DETAIL_LAYANAN_PESANAN (id_pesanan, id_layanan, biaya_layanan)
                     VALUES (?, ?, ?)",
                    [$idPesanan, $idLayanan, number_format($biaya, 2, '.', '')]
                );
            }

            // ---- Langkah E: Simpan DETAIL_SPAREPART (Trigger otomatis kurangi stok & perbarui estimasi_biaya) ----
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
            }

            // Permanenkan pesanan dan lepaskan kunci FOR UPDATE.
            $this->commit();
            return $idPesanan;
        } catch (Throwable $e) {
            // Batalkan seluruh INSERT jika terjadi error validasi stok/DB.
            $this->rollBack();
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // BAGIAN 2: PENUGASAN MITRA & MEKANIK
    // ---------------------------------------------------------

    /**
     * assignMitra()
     * Menetapkan bengkel mitra untuk pesanan yang masih berstatus 'menunggu' dan mengubah statusnya
     * menjadi 'diterima_mitra'.
     *
     * CARA KERJA:
     * 1. Memastikan mitra ada dan status_aktif === 'aktif'.
     * 2. UPDATE PESANAN dengan syarat atomik "WHERE id_pesanan = ? AND status = 'menunggu'",
     *    sehingga bila dua mitra menekan "Terima Order" di detik yang sama, hanya mitra pertama yang berhasil.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: MitraController::terimaOrder() (lihat di file controllers/MitraController.php line 109).
     *
     * @return bool False jika pesanan tidak ada atau sudah lebih dulu diambil mitra lain.
     */
    public function assignMitra(int $idPesanan, int $idMitra): bool
    {
        // Cek status keaktifan bengkel mitra terlebih dahulu.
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

        // Klaim order secara atomik (hanya berhasil jika status masih 'menunggu').
        $stmt = $this->execute(
            "UPDATE PESANAN SET id_mitra = ?, status = 'diterima_mitra'
              WHERE id_pesanan = ? AND status = 'menunggu'",
            [$idMitra, $idPesanan]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * assignMekanik()
     * Menugaskan mekanik ke pesanan jasa/jasa+sparepart secara atomik dalam transaksi.
     *
     * CARA KERJA & ATURAN BISNIS:
     * 1. Mengunci baris PESANAN (FOR UPDATE) dan memeriksa:
     *    - Pesanan ada, sudah memiliki id_mitra, dan berstatus 'diterima_mitra' atau 'mekanik_menuju'.
     *    - Jika mekanik yang dipilih sama dengan id_mekanik sekarang, langsung commit & return true.
     * 2. Memastikan pesanan memiliki minimal 1 layanan jasa (pesanan sparepart saja tidak butuh mekanik).
     * 3. Mengunci baris MEKANIK (FOR UPDATE) dan memeriksa:
     *    - Mekanik ada, berasal dari mitra yang sama, dan berstatus 'tersedia'.
     * 4. Jika sebelumnya ada mekanik lama (pengalihan tugas), ubah status mekanik lama kembali 'tersedia'.
     * 5. Set PESANAN.id_mekanik = $idMekanik dan ubah MEKANIK.status_ketersediaan menjadi 'bertugas'.
     *    (Status PESANAN tidak berubah di sini; diubah oleh mekanik lewat updateStatus()).
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh: MitraController::assignMekanik() (lihat di file controllers/MitraController.php line 173).
     */
    public function assignMekanik(int $idPesanan, int $idMekanik): bool
    {
        try {
            // Buka transaksi agar penguncian PESANAN & MEKANIK serta update keduanya berjalan atomik.
            $this->beginTransaction();

            // Kunci baris pesanan agar status/mitra/mekanik tidak berubah di tengah proses.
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

            // Jika sudah ditugaskan ke mekanik yang sama (misal double submit), anggap sukses tanpa ubah DB.
            if ($p['id_mekanik'] !== null && (int) $p['id_mekanik'] === $idMekanik) {
                $this->commit();
                return true;
            }

            // Pastikan pesanan memang memiliki item layanan jasa (bukan skenario Hanya Sparepart).
            $jml = $this->fetchOne(
                "SELECT COUNT(*) AS n FROM DETAIL_LAYANAN_PESANAN WHERE id_pesanan = ?",
                [$idPesanan]
            );
            if ((int) $jml['n'] === 0) {
                throw new RuntimeException('Pesanan sparepart saja tidak memerlukan mekanik.');
            }

            // Kunci baris mekanik target untuk memastikan ia masih 'tersedia' saat ditugaskan.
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

            // Jika pesanan dialihkan dari mekanik sebelumnya, bebaskan mekanik lama ke 'tersedia'.
            if ($p['id_mekanik'] !== null) {
                $this->execute(
                    "UPDATE MEKANIK SET status_ketersediaan = 'tersedia' WHERE id_mekanik = ?",
                    [(int) $p['id_mekanik']]
                );
            }

            // Pasang mekanik baru ke pesanan dan tandai mekanik tersebut sedang 'bertugas'.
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
    // BAGIAN 3: UPDATE STATUS PROGRES PESANAN
    // ---------------------------------------------------------

    /**
     * updateStatus()
     * Memajukan atau membatalkan status pesanan sesuai aturan STATUS_TRANSITIONS (line 52).
     *
     * CARA KERJA & EFEK SAMPING OTOMATIS:
     * 1. Validasi $statusBaru ada di STATUS_TRANSITIONS dan transisi dari status lama -> baru diizinkan.
     * 2. Transisi ke 'mekanik_menuju' / 'dikerjakan' wajib sudah memiliki id_mekanik.
     * 3. Transisi langsung 'diterima_mitra' -> 'selesai' ditolak jika ada item jasa (harus dikerjakan mekanik dulu).
     * 4. Memperbarui status dan catatan_mekanik (dengan COALESCE agar catatan lama tidak terhapus bila null).
     * 5. Efek samping 'selesai' / 'dibatalkan': membebaskan mekanik kembali menjadi 'tersedia'.
     * 6. Efek samping 'dibatalkan': mengembalikan stok SPAREPART sejumlah DETAIL_SPAREPART pesanan ini.
     *
     * KETERGANTUNGAN:
     * - Dipanggil oleh:
     *   - MitraController::selesaikanOrder() (file controllers/MitraController.php line 212)
     *   - MekanikController::updateProgres() (file controllers/MekanikController.php line 143)
     *
     * @param int         $idPesanan      ID pesanan target.
     * @param string      $statusBaru     Status tujuan.
     * @param string|null $catatanMekanik Catatan pengerjaan (jika null, catatan lama dipertahankan).
     */
    public function updateStatus(int $idPesanan, string $statusBaru, ?string $catatanMekanik = null): bool
    {
        // Validasi statusBaru harus terdaftar di konstanta STATUS_TRANSITIONS.
        if (!array_key_exists($statusBaru, self::STATUS_TRANSITIONS)) {
            throw new InvalidArgumentException('Status tidak dikenal.');
        }
        // Normalisasi catatan mekanik: trim spasi dan ubah string kosong jadi null agar COALESCE mempertahankan catatan lama.
        if ($catatanMekanik !== null) {
            $catatanMekanik = trim($catatanMekanik);
            if ($catatanMekanik === '') {
                $catatanMekanik = null;
            }
        }

        try {
            $this->beginTransaction();

            // Kunci baris pesanan untuk memeriksa status terkini secara konsisten.
            $p = $this->fetchOne(
                "SELECT status, id_mekanik FROM PESANAN WHERE id_pesanan = ? FOR UPDATE",
                [$idPesanan]
            );
            if ($p === null) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            $lama = $p['status'];
            // Pastikan transisi dari $lama ke $statusBaru diizinkan oleh state machine.
            if (!in_array($statusBaru, self::STATUS_TRANSITIONS[$lama], true)) {
                throw new RuntimeException("Status tidak dapat diubah dari '{$lama}' ke '{$statusBaru}'.");
            }

            // Tidak boleh berangkat/mengerjakan jika belum ada mekanik ditugaskan.
            if (in_array($statusBaru, ['mekanik_menuju', 'dikerjakan'], true) && $p['id_mekanik'] === null) {
                throw new RuntimeException('Tugaskan mekanik terlebih dahulu.');
            }

            // Transisi langsung diterima_mitra -> selesai hanya boleh untuk pesanan Hanya Sparepart (0 layanan).
            if ($lama === 'diterima_mitra' && $statusBaru === 'selesai') {
                $jml = $this->fetchOne(
                    "SELECT COUNT(*) AS n FROM DETAIL_LAYANAN_PESANAN WHERE id_pesanan = ?",
                    [$idPesanan]
                );
                if ((int) $jml['n'] > 0) {
                    throw new RuntimeException('Pesanan jasa harus melalui tahap pengerjaan mekanik.');
                }
            }

            // Perbarui status dan catatan_mekanik (COALESCE mempertahankan nilai lama jika parameter null).
            $this->execute(
                "UPDATE PESANAN
                    SET status = ?, catatan_mekanik = COALESCE(?, catatan_mekanik)
                  WHERE id_pesanan = ?",
                [$statusBaru, $catatanMekanik, $idPesanan]
            );

            // Efek samping 1: Jika pesanan selesai atau dibatalkan, bebaskan mekanik yang bertugas menjadi 'tersedia'.
            if (in_array($statusBaru, ['selesai', 'dibatalkan'], true) && $p['id_mekanik'] !== null) {
                $this->execute(
                    "UPDATE MEKANIK SET status_ketersediaan = 'tersedia'
                      WHERE id_mekanik = ? AND status_ketersediaan = 'bertugas'",
                    [(int) $p['id_mekanik']]
                );
            }

            // Efek samping 2: Jika pesanan dibatalkan, kembalikan stok seluruh sparepart yang sempat terpotong Trigger.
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
    // BAGIAN 4: PENGAMBILAN DATA / RIWAYAT PESANAN
    // ---------------------------------------------------------

    /**
     * getById()
     * Mengambil detail lengkap satu pesanan beserta array item 'layanan' dan 'sparepart'.
     *
     * KETERGANTUNGAN:
     * - Memanggil: baseSelect() (line 594) dan decorate() (line 643).
     * - Dipanggil oleh:
     *   - PesananController::detail() (file controllers/PesananController.php line 222)
     *   - MitraController::formAssign(), assignMekanik(), selesaikanOrder()
     *   - MekanikController::ambilTugasMilikSendiri() (file controllers/MekanikController.php line 202)
     *   - PembayaranController::ambilPesananMilikSendiri() (file controllers/PembayaranController.php line 199)
     */
    public function getById(int $idPesanan): ?array
    {
        // Ambil header pesanan beserta kolom JOIN (nama pelanggan, motor, bengkel, mekanik, status pembayaran).
        $row = $this->fetchOne($this->baseSelect() . " WHERE p.id_pesanan = ?", [$idPesanan]);
        if ($row === null) {
            return null;
        }
        // Tambahkan properti turunan 'jenis_pesanan' ('jasa' | 'jasa_sparepart' | 'sparepart').
        $row = $this->decorate($row);

        // Ambil daftar item jasa layanan untuk pesanan ini.
        $row['layanan'] = $this->fetchAll(
            "SELECT l.id_layanan, l.nama_layanan, l.kategori, d.biaya_layanan
               FROM DETAIL_LAYANAN_PESANAN d
               JOIN LAYANAN l ON l.id_layanan = d.id_layanan
              WHERE d.id_pesanan = ?",
            [$idPesanan]
        );
        // Ambil daftar item suku cadang untuk pesanan ini.
        $row['sparepart'] = $this->fetchAll(
            "SELECT s.id_sparepart, s.nama, d.jumlah, d.harga_satuan, d.subtotal
               FROM DETAIL_SPAREPART d
               JOIN SPAREPART s ON s.id_sparepart = d.id_sparepart
              WHERE d.id_pesanan = ?",
            [$idPesanan]
        );
        return $row;
    }

    /**
     * getRiwayatByPelanggan()
     * Mengambil seluruh daftar pesanan milik satu pelanggan (urut terbaru dulu).
     * Dipanggil di: file controllers/PelangganController.php line 57 & file controllers/PesananController.php line 207.
     */
    public function getRiwayatByPelanggan(int $idPelanggan, ?string $status = null): array
    {
        return $this->listWhere("p.id_pelanggan = ?", [$idPelanggan], $status);
    }

    /**
     * getByMitra()
     * Mengambil seluruh daftar pesanan yang ditangani oleh satu bengkel mitra.
     * Dipanggil di: file controllers/MitraController.php line 60 & file controllers/MitraController.php line 93.
     */
    public function getByMitra(int $idMitra, ?string $status = null): array
    {
        return $this->listWhere("p.id_mitra = ?", [$idMitra], $status);
    }

    /**
     * getByMekanik()
     * Mengambil seluruh daftar pesanan yang ditugaskan kepada satu mekanik.
     * Dipanggil di: file controllers/MekanikController.php line 67.
     */
    public function getByMekanik(int $idMekanik, ?string $status = null): array
    {
        return $this->listWhere("p.id_mekanik = ?", [$idMekanik], $status);
    }

    /**
     * getPesananMenunggu()
     * Mengambil seluruh order baru berstatus 'menunggu' yang belum diklaim mitra mana pun.
     * Dipanggil di: file controllers/MitraController.php line 60 & file controllers/MitraController.php line 93.
     */
    public function getPesananMenunggu(): array
    {
        return $this->listWhere("p.status = 'menunggu'", [], null);
    }

    /**
     * getAll()
     * Mengambil seluruh pesanan di sistem (opsional filter status).
     */
    public function getAll(?string $status = null): array
    {
        return $this->listWhere("1 = 1", [], $status);
    }

    // ---------------------------------------------------------
    // BAGIAN 5: HELPER PRIVAT
    // ---------------------------------------------------------

    /**
     * baseSelect()
     * Menyusun kerangka SELECT gabungan PESANAN dengan data pelanggan, motor, mitra, mekanik,
     * status pembayaran, serta hitungan jumlah_layanan & jumlah_sparepart.
     */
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

    /**
     * listWhere()
     * Mengeksekusi query baseSelect() (line 594) dengan klausa WHERE dinamis dan filter status opsional,
     * lalu memetakan setiap baris melalui decorate() (line 643).
     */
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
        // Urutkan dari transaksi terbaru (id_pesanan terbesar).
        $sql .= " ORDER BY p.id_pesanan DESC";

        // Terapkan decorate() pada setiap baris hasil agar memiliki key 'jenis_pesanan'.
        return array_map([$this, 'decorate'], $this->fetchAll($sql, $params));
    }

    /**
     * decorate()
     * Menambahkan kolom komputasi 'jenis_pesanan' berdasarkan jumlah item jasa & sparepart:
     * 'jasa_sparepart', 'jasa', atau 'sparepart'.
     */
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

    /**
     * mergeSparepart()
     * Memvalidasi dan menggabungkan item sparepart duplikat menjadi [id_sparepart => total_jumlah]
     * agar tidak melanggar Composite PK (id_pesanan, id_sparepart) di DETAIL_SPAREPART.
     */
    private function mergeSparepart(array $spareparts): array
    {
        $items = [];
        foreach ($spareparts as $s) {
            $id  = (int) ($s['id_sparepart'] ?? 0);
            $qty = (int) ($s['jumlah'] ?? 0);
            if ($id <= 0 || $qty <= 0) {
                throw new InvalidArgumentException('Data sparepart tidak valid (id dan jumlah harus > 0).');
            }
            // Akumulasi jumlah jika id_sparepart yang sama dikirim lebih dari sekali.
            $items[$id] = ($items[$id] ?? 0) + $qty;
        }
        return $items;
    }

    /**
     * normalizeJadwal()
     * Mengonversi input tanggal/jam jadwal (misal '2026-12-05T10:00' dari HTML datetime-local)
     * menjadi format MySQL DATETIME 'Y-m-d H:i:s', atau null jika kosong.
     */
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
