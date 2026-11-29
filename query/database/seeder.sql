-- ============================================================================
-- SEEDER DATABASE: SERVISKU (db_bengkel_motor)
-- Berisi data awal untuk pengujian seluruh role & 3 skenario transaksi
-- Password default untuk semua akun uji coba: "123456"
-- ============================================================================

USE `db_bengkel_motor`;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `PEMBAYARAN`;
TRUNCATE TABLE `DETAIL_SPAREPART`;
TRUNCATE TABLE `DETAIL_LAYANAN_PESANAN`;
TRUNCATE TABLE `PESANAN`;
TRUNCATE TABLE `MOTOR`;
TRUNCATE TABLE `SPAREPART`;
TRUNCATE TABLE `LAYANAN`;
TRUNCATE TABLE `MEKANIK`;
TRUNCATE TABLE `MITRA_BENGKEL`;
TRUNCATE TABLE `ADMIN`;
TRUNCATE TABLE `PELANGGAN`;
TRUNCATE TABLE `USERS`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. MASTER AKUN PENGGUNA (USERS)
-- Hash BCrypt di bawah ini adalah hasil dari password_hash('123456', PASSWORD_DEFAULT)
-- ============================================================================
INSERT INTO `USERS` (`id_user`, `nama`, `email`, `password`, `role`) VALUES
(1, 'Admin Servisku', 'admin@servisku.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Budi Santoso', 'budi@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pelanggan'),
(3, 'Siti Aminah', 'siti@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pelanggan'),
(4, 'Rizky Pratama', 'rizky.mekanik@servisku.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mekanik'),
(5, 'Dedi Kurniawan', 'dedi.mekanik@servisku.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mekanik');

-- ============================================================================
-- 2. PROFIL ANAK (ADMIN & PELANGGAN)
-- ============================================================================
INSERT INTO `ADMIN` (`id_admin`, `id_user`, `jabatan`) VALUES
(1, 1, 'Super Admin Operasional');

INSERT INTO `PELANGGAN` (`id_pelanggan`, `id_user`, `no_hp`, `alamat_utama`) VALUES
(1, 2, '081234567890', 'Jl. Merdeka No. 12, Kel. Sukasari, Tangerang'),
(2, 3, '085698765432', 'Perum Alam Sutera Blok C4 No. 8, Tangerang Selatan');

-- ============================================================================
-- 3. MITRA BENGKEL & MEKANIK
-- ============================================================================
INSERT INTO `MITRA_BENGKEL` (`id_mitra`, `nama_bengkel`, `alamat_bengkel`, `no_telp_bengkel`, `status`) VALUES
(1, 'Bengkel Maju Jaya Motor', 'Jl. Raya Serpong KM 7, Tangerang Selatan', '0215551234', 'aktif'),
(2, 'Bengkel Kilat Express', 'Jl. Sudirman No. 45, Kota Tangerang', '0215559876', 'aktif'),
(3, 'Bengkel Baru Sejahtera', 'Jl. Daan Mogot KM 18, Tangerang', '0215554321', 'nonaktif');

INSERT INTO `MEKANIK` (`id_mekanik`, `id_user`, `id_mitra`, `no_hp`, `spesialisasi`, `status_ketersediaan`) VALUES
(1, 4, 1, '081311112222', 'Mesin Matic & Injeksi', 'tersedia'),
(2, 5, 2, '081333334444', 'Kelistrikan & Darurat Jalan', 'tersedia');

-- ============================================================================
-- 4. UNIT KENDARAAN PELANGGAN (MOTOR)
-- ============================================================================
INSERT INTO `MOTOR` (`id_motor`, `id_pelanggan`, `merk_tipe`, `plat_nomor`) VALUES
(1, 1, 'Honda Vario 160', 'B 4321 XYZ'),
(2, 1, 'Yamaha NMAX 155', 'B 9876 ABC'),
(3, 2, 'Honda Beat Street', 'B 1122 DEF');

-- ============================================================================
-- 5. KATALOG JASA SERVIS (LAYANAN) & SUKU CADANG (SPAREPART)
-- ============================================================================
INSERT INTO `LAYANAN` (`id_layanan`, `nama_layanan`, `kategori`, `tarif_dasar`) VALUES
(1, 'Servis Ringan & Tune Up', 'servis_rutin', 75000.00),
(2, 'Ganti Oli & Cek Rem', 'servis_rutin', 25000.00),
(3, 'Antar BBM Darurat (Pertamax 2L)', 'darurat_bbm', 45000.00),
(4, 'Tambal Ban Tubeless Panggilan', 'darurat_ban', 35000.00),
(5, 'Jumper Aki / Cek Kelistrikan', 'darurat_mesin', 50000.00);

INSERT INTO `SPAREPART` (`id_sparepart`, `nama_sparepart`, `harga`, `stok`) VALUES
(1, 'Oli MPX2 0.8L Matic', 55000.00, 20),
(2, 'Kampas Rem Depan Vario/Beat', 65000.00, 15),
(3, 'Busi NGK Iridium', 95000.00, 10),
(4, 'Aki Kering GTZ5S', 210000.00, 5),
(5, 'Filter Udara NMAX', 70000.00, 2); -- Stok rendah (2 pcs) untuk uji coba error stok habis

-- ============================================================================
-- 6. CONTOH TRANSAKSI UNTUK 3 SKENARIO PESANAN
-- Catatan: Trigger database akan otomatis menghitung PESANAN.estimasi_biaya
-- dan mengurangi SPAREPART.stok saat detail dimasukkan.
-- ============================================================================

-- SKENARIO 1: HANYA JASA (Order selesai & lunas)
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `lokasi_layanan`, `keluhan`, `jadwal`, `status`, `catatan_mekanik`) VALUES
(1, 1, 1, 1, 1, 'Jl. Merdeka No. 12, Tangerang', 'Tarikan gas berat dan suara mesin kasar', '2026-11-28 09:00:00', 'selesai', 'Throttle body sudah dibersihkan, setelan klep aman.');

INSERT INTO `DETAIL_LAYANAN_PESANAN` (`id_pesanan`, `id_layanan`, `harga_deal`) VALUES
(1, 1, 75000.00);

INSERT INTO `PEMBAYARAN` (`id_bayar`, `id_pesanan`, `metode`, `total_bayar`, `status`, `waktu_bayar`) VALUES
(1, 1, 'qris', 75000.00, 'lunas', '2026-11-28 10:15:00');


-- SKENARIO 2: JASA + SPAREPART (Order selesai & lunas)
-- Stok Oli MPX2 (id_sparepart = 1) akan otomatis berkurang dari 20 menjadi 19
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `lokasi_layanan`, `keluhan`, `jadwal`, `status`, `catatan_mekanik`) VALUES
(2, 2, 3, 2, 2, 'Perum Alam Sutera Blok C4 No. 8', 'Ganti oli rutin dan cek rem depan berdecit', '2026-11-29 10:00:00', 'selesai', 'Oli diganti baru, kampas rem masih tebal hanya dibersihkan.');

INSERT INTO `DETAIL_LAYANAN_PESANAN` (`id_pesanan`, `id_layanan`, `harga_deal`) VALUES
(2, 2, 25000.00);

INSERT INTO `DETAIL_SPAREPART` (`id_pesanan`, `id_sparepart`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(2, 1, 1, 55000.00, 55000.00);

INSERT INTO `PEMBAYARAN` (`id_bayar`, `id_pesanan`, `metode`, `total_bayar`, `status`, `waktu_bayar`) VALUES
(2, 2, 'transfer_bank', 80000.00, 'lunas', '2026-11-29 11:05:00');


-- SKENARIO 3: HANYA SPAREPART (Tanpa motor, tanpa mekanik, tanpa jadwal, status menunggu)
-- Stok Kampas Rem (id_sparepart = 2) akan otomatis berkurang dari 15 menjadi 13
INSERT INTO `PESANAN` (`id_pesanan`, `id_pelanggan`, `id_motor`, `id_mitra`, `id_mekanik`, `lokasi_layanan`, `keluhan`, `jadwal`, `status`, `catatan_mekanik`) VALUES
(3, 1, NULL, NULL, NULL, 'Jl. Merdeka No. 12, Tangerang', NULL, NULL, 'menunggu', NULL);

INSERT INTO `DETAIL_SPAREPART` (`id_pesanan`, `id_sparepart`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(3, 2, 2, 65000.00, 130000.00);