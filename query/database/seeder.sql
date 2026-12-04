-- ============================================================================
-- FILE: query/database/seeder.sql
-- DESKRIPSI: Data Awal (Seeder) Database 'db_bengkel_motor' untuk Pengujian.
-- ============================================================================
-- CARA KERJA:
-- 1. Mengosongkan seluruh 12 tabel secara aman (urutan anak ke induk dengan FOREIGN_KEY_CHECKS=0)
--    serta mereset counter AUTO_INCREMENT kembali ke 1.
-- 2. Memasukkan akun uji coba untuk semua role (admin, pelanggan, mekanik, mitra) dengan
--    password seragam "12345678" (hash BCrypt $2y$10$...).
-- 3. Memasukkan profil anak, mitra bengkel, mekanik, motor pelanggan, katalog layanan & sparepart.
-- 4. Memasukkan 3 contoh pesanan mewakili 3 skenario transaksi sekaligus memicu Trigger
--    otomatis dari file query/database/database.sql line 507.
--
-- KETERGANTUNGAN:
-- - Wajib dijalankan SETELAH skema pada file query/database/database.sql line 81 dibuat.
-- - Akun uji coba dipakai untuk login di file controllers/AuthController.php line 79.
--
-- DAMPAK BILA DIEDIT:
-- - Jika menambah/mengubah ID (id_user, id_mitra, id_pelanggan, id_layanan, id_sparepart),
--   pastikan FK pada bagian bawah seeder ikut disesuaikan agar tidak gagal Foreign Key!
-- - Jika tabel baru ditambahkan di file query/database/database.sql line 81, tambahkan pula
--   perintah DELETE & ALTER TABLE AUTO_INCREMENT di awal file ini.
-- ============================================================================

-- Mengaktifkan database target db_bengkel_motor (file query/database/database.sql line 81).
USE `db_bengkel_motor`;

-- Mematikan sementara pengecekan Foreign Key agar pengosongan tabel dapat berjalan mulus.
SET FOREIGN_KEY_CHECKS = 0;

-- Mengosongkan tabel mulai dari entitas anak terdalam menuju entitas induk.
DELETE FROM `PEMBAYARAN`;
DELETE FROM `DETAIL_SPAREPART`;
DELETE FROM `DETAIL_LAYANAN_PESANAN`;
DELETE FROM `PESANAN`;
DELETE FROM `MOTOR`;
DELETE FROM `SPAREPART`;
DELETE FROM `LAYANAN`;
DELETE FROM `MEKANIK`;
DELETE FROM `MITRA_BENGKEL`;
DELETE FROM `ADMIN`;
DELETE FROM `PELANGGAN`;
DELETE FROM `USERS`;

-- Mereset nilai awal AUTO_INCREMENT setiap tabel kembali ke 1 agar ID contoh data selalu konsisten.
ALTER TABLE `PEMBAYARAN` AUTO_INCREMENT = 1;
ALTER TABLE `DETAIL_SPAREPART` AUTO_INCREMENT = 1;
ALTER TABLE `DETAIL_LAYANAN_PESANAN` AUTO_INCREMENT = 1;
ALTER TABLE `PESANAN` AUTO_INCREMENT = 1;
ALTER TABLE `MOTOR` AUTO_INCREMENT = 1;
ALTER TABLE `SPAREPART` AUTO_INCREMENT = 1;
ALTER TABLE `LAYANAN` AUTO_INCREMENT = 1;
ALTER TABLE `MEKANIK` AUTO_INCREMENT = 1;
ALTER TABLE `MITRA_BENGKEL` AUTO_INCREMENT = 1;
ALTER TABLE `ADMIN` AUTO_INCREMENT = 1;
ALTER TABLE `PELANGGAN` AUTO_INCREMENT = 1;
ALTER TABLE `USERS` AUTO_INCREMENT = 1;

-- Mengaktifkan kembali pengecekan Foreign Key sebelum memasukkan data baru.
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. MASTER AKUN PENGGUNA (USERS)
-- Hash BCrypt di bawah ini terverifikasi cocok dengan password teks asli: "12345678"
-- saat diuji menggunakan password_verify() di file controllers/AuthController.php line 79.
-- ============================================================================
INSERT INTO `USERS` (`id_user`, `nama`, `email`, `password`, `role`) VALUES
(1, 'Admin Servisku', 'admin@servisku.id', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'admin'),
(2, 'Budi Santoso', 'budi@gmail.com', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'pelanggan'),
(3, 'Siti Aminah', 'siti@gmail.com', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'pelanggan'),
(4, 'Rizky Pratama', 'rizky.mekanik@servisku.id', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'mekanik'),
(5, 'Dedi Kurniawan', 'dedi.mekanik@servisku.id', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'mekanik'),
(6, 'Pengelola Maju Jaya', 'mitra1@servisku.id', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'mitra'),
(7, 'Pengelola Kilat Express', 'mitra2@servisku.id', '$2y$10$HZarVLs7bZJ6/iz3.0KhRODRwVt.lYePMB5VRBAJAb4ir1r4Vfeu6', 'mitra');

-- ============================================================================
-- 2. PROFIL ANAK (ADMIN & PELANGGAN)
-- Merujuk ke tabel file query/database/database.sql line 149 dan file query/database/database.sql line 118.
-- ============================================================================
-- Menghubungkan id_user = 1 menjadi super_admin (id_admin = 1).
INSERT INTO `ADMIN` (`id_admin`, `id_user`, `jabatan`, `shift_kerja`) VALUES
(1, 1, 'super_admin', 'pagi');

-- Menghubungkan id_user = 2 (Budi) dan 3 (Siti) ke profil pelanggan masing-masing.
INSERT INTO `PELANGGAN` (`id_pelanggan`, `id_user`, `no_hp`, `alamat_utama`, `status_member`) VALUES
(1, 2, '081234567890', 'Jl. Merdeka No. 12, Kel. Sukasari, Tangerang', 'reguler'),
(2, 3, '085698765432', 'Perum Alam Sutera Blok C4 No. 8, Tangerang Selatan', 'silver');

-- ============================================================================
-- 3. MITRA BENGKEL & MEKANIK
-- Merujuk ke tabel file query/database/database.sql line 176 dan file query/database/database.sql line 219.
-- ============================================================================
-- Mitra 1 & 2 berstatus 'aktif' (muncul di file views/auth/register.php line 37); Mitra 3 'nonaktif' untuk uji toggle admin.
INSERT INTO `MITRA_BENGKEL` (`id_mitra`, `id_admin`, `id_user`, `nama_bengkel`, `area_cakupan`, `jenis_armada`, `status_aktif`) VALUES
(1, 1, 6, 'Bengkel Maju Jaya Motor', 'Tangerang Selatan & Serpong', 'semua_jenis', 'aktif'),
(2, 1, 7, 'Bengkel Kilat Express', 'Kota Tangerang', 'motor_matic', 'aktif'),
(3, 1, NULL, 'Bengkel Baru Sejahtera', 'Daan Mogot & Jakarta Barat', 'semua_jenis', 'nonaktif');

-- Mekanik 1 bernaung di Mitra 1, Mekanik 2 di Mitra 2; keduanya berstatus awal 'tersedia'.
INSERT INTO `MEKANIK` (`id_mekanik`, `id_user`, `id_mitra`, `spesialisasi`, `no_hp`, `status_ketersediaan`) VALUES
(1, 4, 1, 'Mesin Matic & Injeksi', '081311112222', 'tersedia'),
(2, 5, 2, 'Kelistrikan & Darurat Jalan', '081333334444', 'tersedia');

-- ============================================================================
-- 4. UNIT KENDARAAN PELANGGAN (MOTOR)
-- Merujuk ke tabel file query/database/database.sql line 257.
-- ============================================================================
-- Budi (id_pelanggan = 1) memiliki 2 motor; Siti (id_pelanggan = 2) memiliki 1 motor.
INSERT INTO `MOTOR` (`id_motor`, `id_pelanggan`, `merk_tipe`, `plat_nomor`) VALUES
(1, 1, 'Honda Vario 160', 'B 4321 XYZ'),
(2, 1, 'Yamaha NMAX 155', 'B 9876 ABC'),
(3, 2, 'Honda Beat Street', 'B 1122 DEF');

-- ============================================================================
-- 5. KATALOG JASA SERVIS (LAYANAN) & SUKU CADANG (SPAREPART)
-- Merujuk ke tabel file query/database/database.sql line 287 dan file query/database/database.sql line 310.
-- ============================================================================
-- 5 layanan mencakup semua kategori ENUM ('perawatan_rutin', 'perbaikan_berat', 'emergency_call').
INSERT INTO `LAYANAN` (`id_layanan`, `nama_layanan`, `kategori`, `tarif_dasar`) VALUES
(1, 'Servis Ringan & Tune Up', 'perawatan_rutin', 75000.00),
(2, 'Ganti Oli & Cek Rem', 'perawatan_rutin', 25000.00),
(3, 'Turun Mesin Ringan / Overhaul', 'perbaikan_berat', 250000.00),
(4, 'Tambal Ban Tubeless Panggilan', 'emergency_call', 35000.00),
(5, 'Jumper Aki / Cek Kelistrikan', 'emergency_call', 50000.00);

-- 5 sparepart awal; stok Filter Udara = 2 sengaja diset < 5 untuk menguji badge stok menipis (merah) di view.
INSERT INTO `SPAREPART` (`id_sparepart`, `nama`, `stok`, `harga`) VALUES
(1, 'Oli MPX2 0.8L Matic', 20, 55000.00),
(2, 'Kampas Rem Depan Vario/Beat', 15, 65000.00),
(3, 'Busi NGK Iridium', 10, 95000.00),
(4, 'Aki Kering GTZ5S', 5, 210000.00),
(5, 'Filter Udara NMAX', 2, 70000.00);

-- ============================================================================
-- 6. CONTOH TRANSAKSI UNTUK 3 SKENARIO PESANAN
-- Catatan: Saat detail dimasukkan, Trigger di file query/database/database.sql line 507
-- dan file query/database/database.sql line 598 otomatis menghitung
-- PESANAN.estimasi_biaya serta mengurangi SPAREPART.stok.
-- ============================================================================

-- SKENARIO 1: HANYA JASA (Order selesai & lunas)
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `keluhan`, `alamat`, `jadwal`, `catatan_mekanik`, `status`) VALUES
(1, 1, 1, 1, 1, 'Tarikan gas berat dan suara mesin kasar', 'Jl. Merdeka No. 12, Tangerang', '2026-11-28 09:00:00', 'Throttle body sudah dibersihkan, setelan klep aman.', 'selesai');

-- Memicu trg_after_insert_detail_layanan (file query/database/database.sql line 598) -> PESANAN.estimasi_biaya = 75000.00.
INSERT INTO `DETAIL_LAYANAN_PESANAN` (`id_pesanan`, `id_layanan`, `biaya_layanan`) VALUES
(1, 1, 75000.00);

-- Pembayaran lunas untuk pesanan #1 (dapat dilihat di invoice pelanggan Budi).
INSERT INTO `PEMBAYARAN` (`id_bayar`, `id_pesanan`, `metode`, `total`, `status`, `waktu_bayar`) VALUES
(1, 1, 'qris', 75000.00, 'lunas', '2026-11-28 10:15:00');

-- SKENARIO 2: JASA + SPAREPART (Order selesai & lunas)
-- Stok Oli MPX2 (id_sparepart = 1) otomatis berkurang dari 20 menjadi 19 oleh trigger trg_after_insert_detail_sparepart.
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `keluhan`, `alamat`, `jadwal`, `catatan_mekanik`, `status`) VALUES
(2, 2, 3, 2, 2, 'Ganti oli rutin dan cek rem depan berdecit', 'Perum Alam Sutera Blok C4 No. 8', '2026-11-29 10:00:00', 'Oli diganti baru, kampas rem masih tebal hanya dibersihkan.', 'selesai');

-- Memicu trg_after_insert_detail_layanan -> estimasi_biaya = 25000.00.
INSERT INTO `DETAIL_LAYANAN_PESANAN` (`id_pesanan`, `id_layanan`, `biaya_layanan`) VALUES
(2, 2, 25000.00);

-- Memicu trg_after_insert_detail_sparepart -> stok id=1 jadi 19, estimasi_biaya = 25000 + 55000 = 80000.00.
INSERT INTO `DETAIL_SPAREPART` (`id_pesanan`, `id_sparepart`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(2, 1, 1, 55000.00, 55000.00);

-- Pembayaran lunas untuk pesanan #2.
INSERT INTO `PEMBAYARAN` (`id_bayar`, `id_pesanan`, `metode`, `total`, `status`, `waktu_bayar`) VALUES
(2, 2, 'transfer_bank', 80000.00, 'lunas', '2026-11-29 11:05:00');

-- SKENARIO 3: HANYA SPAREPART (Tanpa motor, tanpa mekanik, tanpa jadwal, status menunggu)
-- Stok Kampas Rem (id_sparepart = 2) otomatis berkurang dari 15 menjadi 13 oleh trigger trg_after_insert_detail_sparepart.
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `keluhan`, `alamat`, `jadwal`, `catatan_mekanik`, `status`) VALUES
(3, 1, NULL, NULL, NULL, NULL, 'Jl. Merdeka No. 12, Tangerang', NULL, NULL, 'menunggu');

-- Memicu trg_after_insert_detail_sparepart -> stok id=2 jadi 13, estimasi_biaya = 130000.00.
INSERT INTO `DETAIL_SPAREPART` (`id_pesanan`, `id_sparepart`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(3, 2, 2, 65000.00, 130000.00);
