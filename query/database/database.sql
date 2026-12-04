-- ============================================================================
-- FILE: query/database/database.sql
-- DESKRIPSI: Skema Lengkap Database 'db_bengkel_motor' (DDL, Trigger, View).
-- ============================================================================
-- CARA KERJA:
-- 1. Membuat database 'db_bengkel_motor' dengan encoding utf8mb4.
-- 2. Menghapus objek lama (View, Trigger, dan 12 Tabel) secara aman.
-- 3. Membuat 12 tabel relasional InnoDB (akun, profil, master, transaksi, bayar).
-- 4. Membuat 5 Trigger otomatis untuk sinkronisasi stok SPAREPART dan PESANAN.estimasi_biaya.
-- 5. Membuat View 'v_ringkasan_pesanan' untuk laporan admin dan klasifikasi 3 skenario.
--
-- KETERGANTUNGAN & DAMPAK BILA DIEDIT:
-- - Nama database 'db_bengkel_motor' dipakai oleh file config/database.php line 29
--   dan fallback file models/BaseModel.php line 68.
-- - Nilai ENUM dan nama kolom pada setiap tabel terikat langsung dengan query & validasi
--   di seluruh file models/* dan controllers/* (dirinci di header tiap tabel di bawah).
-- - File pengisi data awal ada di file query/database/seeder.sql line 63.
-- ============================================================================

-- Membuat database baru bernama 'db_bengkel_motor' jika belum tersedia di server MySQL/MariaDB.
CREATE DATABASE IF NOT EXISTS db_bengkel_motor
  -- Menetapkan set karakter UTF-8 4-byte agar mendukung seluruh karakter teks & simbol.
  CHARACTER SET utf8mb4
  -- Menetapkan aturan pengurutan teks standar Unicode yang tidak membedakan huruf besar/kecil (Case-Insensitive).
  COLLATE utf8mb4_unicode_ci;

-- Memilih 'db_bengkel_motor' sebagai database aktif untuk mengeksekusi seluruh perintah berikutnya.
USE db_bengkel_motor;

-- Mematikan sementara pemeriksaan relasi Foreign Key (0 = nonaktif) agar penghapusan tabel lama tidak terblokir urutan ketergantungan.
SET FOREIGN_KEY_CHECKS = 0;

-- Menghapus objek View 'v_ringkasan_pesanan' jika sudah ada agar tidak terjadi bentrok saat pembuatan ulang.
DROP VIEW IF EXISTS v_ringkasan_pesanan;

-- Menghapus Trigger 'trg_after_insert_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru.
DROP TRIGGER IF EXISTS trg_after_insert_detail_sparepart;
-- Menghapus Trigger 'trg_after_update_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru.
DROP TRIGGER IF EXISTS trg_after_update_detail_sparepart;
-- Menghapus Trigger 'trg_after_delete_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru.
DROP TRIGGER IF EXISTS trg_after_delete_detail_sparepart;
-- Menghapus Trigger 'trg_after_insert_detail_layanan' jika sudah ada sebelum membuat ulang versi terbaru.
DROP TRIGGER IF EXISTS trg_after_insert_detail_layanan;
-- Menghapus Trigger 'trg_after_delete_detail_layanan' jika sudah ada sebelum membuat ulang versi terbaru.
DROP TRIGGER IF EXISTS trg_after_delete_detail_layanan;

-- Menghapus tabel PEMBAYARAN jika sudah ada (dihapus lebih awal karena berstatus tabel anak dari PESANAN).
DROP TABLE IF EXISTS PEMBAYARAN;
-- Menghapus tabel DETAIL_SPAREPART jika sudah ada (tabel junction anak dari PESANAN dan SPAREPART).
DROP TABLE IF EXISTS DETAIL_SPAREPART;
-- Menghapus tabel DETAIL_LAYANAN_PESANAN jika sudah ada (tabel junction anak dari PESANAN dan LAYANAN).
DROP TABLE IF EXISTS DETAIL_LAYANAN_PESANAN;
-- Menghapus tabel PESANAN jika sudah ada (tabel transaksi anak dari PELANGGAN, MOTOR, MITRA_BENGKEL, MEKANIK).
DROP TABLE IF EXISTS PESANAN;
-- Menghapus tabel master SPAREPART jika sudah ada.
DROP TABLE IF EXISTS SPAREPART;
-- Menghapus tabel master LAYANAN jika sudah ada.
DROP TABLE IF EXISTS LAYANAN;
-- Menghapus tabel MOTOR jika sudah ada (tabel anak dari PELANGGAN).
DROP TABLE IF EXISTS MOTOR;
-- Menghapus tabel MEKANIK jika sudah ada (tabel anak dari USERS dan MITRA_BENGKEL).
DROP TABLE IF EXISTS MEKANIK;
-- Menghapus tabel MITRA_BENGKEL jika sudah ada (tabel anak dari ADMIN dan USERS).
DROP TABLE IF EXISTS MITRA_BENGKEL;
-- Menghapus tabel ADMIN jika sudah ada (tabel anak dari USERS).
DROP TABLE IF EXISTS ADMIN;
-- Menghapus tabel PELANGGAN jika sudah ada (tabel anak dari USERS).
DROP TABLE IF EXISTS PELANGGAN;
-- Menghapus tabel induk USERS jika sudah ada.
DROP TABLE IF EXISTS USERS;

-- Mengaktifkan kembali pemeriksaan relasi Foreign Key (1 = aktif) untuk melindungi integritas data selama pembuatan tabel.
SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================================
-- BAGIAN 1: PEMBUATAN TABEL UTAMA (DATA DEFINITION LANGUAGE / DDL)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- TABEL 1: USERS
-- FUNGSI: Menyimpan kredensial login terpusat untuk semua role (pelanggan, admin, mekanik, mitra).
-- KETERGANTUNGAN:
--   - Dibaca/ditulis oleh: UserModel (lihat di file models/UserModel.php line 36)
--   - Di-JOIN oleh: PelangganModel (file models/PelangganModel.php line 43),
--     MitraMekanikModel (file models/MitraMekanikModel.php line 52),
--     PesananModel (file models/PesananModel.php line 594),
--     PembayaranModel (file models/PembayaranModel.php line 254)
-- DAMPAK BILA DIEDIT:
--   - Jika kolom/ENUM 'role' diubah, perbarui UserModel::ROLES (file models/UserModel.php line 41),
--     BaseController::ROLE_* (file controllers/BaseController.php line 52),
--     UserModel::getProfilId() (file models/UserModel.php line 149),
--     dan UserModel::getProfileByRole() (file models/UserModel.php line 481).
-- ----------------------------------------------------------------------------
CREATE TABLE USERS (
  -- Kolom primary key id_user bertipe angka bulat positif besar (8 byte), wajib diisi, auto increment.
  id_user    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Nama lengkap pengguna maksimal 100 karakter; disimpan ke $_SESSION['nama'] saat login (file controllers/AuthController.php line 79).
  nama       VARCHAR(100) NOT NULL,
  -- Email unik untuk login; selalu dinormalisasi lowercase di UserModel & AuthController.
  email      VARCHAR(150) NOT NULL,
  -- Hash password (BCrypt/PASSWORD_DEFAULT); diverifikasi dengan password_verify() di file controllers/AuthController.php line 79.
  password   VARCHAR(255) NOT NULL,
  -- Role akun (4 nilai baku); menentukan tabel profil anak mana yang berelasi 1:1 dan menu di file views/layouts/sidebar.php line 4.
  role       ENUM('pelanggan', 'admin', 'mekanik', 'mitra') NOT NULL,
  -- Stempel waktu pembuatan akun otomatis diisi saat INSERT.
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Stempel waktu pembaruan akun otomatis diperbarui MySQL setiap kali UPDATE.
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Menetapkan id_user sebagai Primary Key tabel USERS.
  PRIMARY KEY (id_user),
  -- Menjamin keunikan email (pelanggaran memicu MySQL error 1062 yang ditangani UserModel & BaseController).
  UNIQUE KEY uk_users_email (email)
-- Engine InnoDB wajib agar mendukung Foreign Key dan transaksi ACID.
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 2: PELANGGAN
-- FUNGSI: Menyimpan profil spesifik pengguna dengan role 'pelanggan' (relasi 1:1 ke USERS).
-- KETERGANTUNGAN:
--   - Ditulis saat register di: file models/UserModel.php line 188 dan file models/UserModel.php line 425
--   - Dibaca/diubah oleh: file models/PelangganModel.php line 33
--   - Dicek keberadaannya saat buat order di: file models/PesananModel.php line 75
-- DAMPAK BILA DIEDIT:
--   - Bila kolom no_hp, alamat_utama, atau status_member diubah, perbarui file models/PelangganModel.php line 98,
--     file models/UserModel.php line 370, dan file views/pelanggan/profil_motor.php line 35.
-- ----------------------------------------------------------------------------
CREATE TABLE PELANGGAN (
  -- Primary key profil pelanggan (disimpan di $_SESSION['profil_id'] saat pelanggan login).
  id_pelanggan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Foreign key 1:1 ke USERS.id_user.
  id_user       BIGINT UNSIGNED NOT NULL,
  -- Nomor HP pelanggan (disimpan sebagai teks agar angka '0' depan dan '+' tidak hilang).
  no_hp         VARCHAR(20) NOT NULL,
  -- Alamat utama pelanggan (nullable; digunakan sebagai default alamat order di file controllers/PesananController.php line 74).
  alamat_utama  TEXT NULL,
  -- Tingkatan member pelanggan (default 'reguler').
  status_member ENUM('reguler', 'silver', 'gold') NOT NULL DEFAULT 'reguler',
  -- Menetapkan id_pelanggan sebagai Primary Key.
  PRIMARY KEY (id_pelanggan),
  -- Unique key untuk memastikan 1 akun USERS hanya punya tepat 1 baris PELANGGAN.
  UNIQUE KEY uk_pelanggan_user (id_user),
  -- Relasi FK ke USERS dengan CASCADE agar jika akun USERS dihapus, profil pelanggan ikut terhapus.
  CONSTRAINT fk_pelanggan_user FOREIGN KEY (id_user)
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 3: ADMIN
-- FUNGSI: Menyimpan profil administrator platform (relasi 1:1 ke USERS).
-- KETERGANTUNGAN:
--   - Dibaca oleh: file models/UserModel.php line 481
--   - Ditulis oleh: file models/UserModel.php line 188 dan file models/UserModel.php line 425
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM jabatan/shift_kerja diubah, sesuaikan konstanta JABATAN_ADMIN dan SHIFT_ADMIN di file models/UserModel.php line 43.
-- ----------------------------------------------------------------------------
CREATE TABLE ADMIN (
  -- Primary key profil admin (disimpan di $_SESSION['profil_id'] saat admin login).
  id_admin    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Foreign key 1:1 ke USERS.id_user.
  id_user     BIGINT UNSIGNED NOT NULL,
  -- Jabatan internal admin.
  jabatan     ENUM('super_admin', 'admin_mitra', 'cs_operasional', 'keuangan') NOT NULL,
  -- Jadwal shift kerja admin.
  shift_kerja ENUM('pagi', 'siang', 'malam') NOT NULL,
  -- Menetapkan id_admin sebagai Primary Key.
  PRIMARY KEY (id_admin),
  -- Unique key untuk relasi 1:1 ke USERS.
  UNIQUE KEY uk_admin_user (id_user),
  -- FK ke USERS dengan CASCADE delete/update.
  CONSTRAINT fk_admin_user FOREIGN KEY (id_user)
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 4: MITRA_BENGKEL
-- FUNGSI: Menyimpan data bengkel mitra yang menerima order & menaungi mekanik.
-- KETERGANTUNGAN:
--   - Dibaca/diubah oleh: file models/MitraMekanikModel.php line 32
--   - Dikelola statusnya oleh admin di: file controllers/AdminKatalogController.php line 96
--   - Diperiksa status_aktif = 'aktif' saat terima order di: file models/PesananModel.php line 254
--   - Dihitung jumlah aktifnya untuk dashboard admin di: file models/PembayaranModel.php line 254
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM status_aktif diubah, wajib sesuaikan file models/MitraMekanikModel.php line 38,
--     file controllers/BaseController.php line 69, dan file views/admin/kelola_mitra.php line 4.
-- ----------------------------------------------------------------------------
CREATE TABLE MITRA_BENGKEL (
  -- Primary key bengkel mitra (disimpan di $_SESSION['profil_id'] saat akun mitra login).
  id_mitra     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- ID admin yang memverifikasi/mengelola bengkel mitra ini.
  id_admin     INT UNSIGNED NOT NULL,
  -- Foreign key opsional ke USERS.id_user agar mitra dapat login ke portal mitra.
  id_user      BIGINT UNSIGNED NULL,
  -- Nama bengkel mitra (maksimal 150 karakter).
  nama_bengkel VARCHAR(150) NOT NULL,
  -- Wilayah layanan bengkel mitra (ditampilkan juga pada dropdown register mekanik di file views/auth/register.php line 37).
  area_cakupan VARCHAR(150) NOT NULL,
  -- Kategori jenis armada motor yang dilayani bengkel.
  jenis_armada ENUM('motor_matic', 'motor_sport', 'semua_jenis') NOT NULL DEFAULT 'semua_jenis',
  -- Status operasional mitra ('aktif' diperlukan untuk tampil di dropdown register mekanik & menerima order).
  status_aktif ENUM('aktif', 'nonaktif', 'suspended') NOT NULL DEFAULT 'aktif',
  -- Stempel waktu pendaftaran bengkel mitra.
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Primary key tabel MITRA_BENGKEL.
  PRIMARY KEY (id_mitra),
  -- Unique key opsional agar satu akun USERS hanya mewakili paling banyak satu MITRA_BENGKEL.
  UNIQUE KEY uk_mitra_user (id_user),
  -- Indeks pencarian bengkel berdasarkan admin pengelola.
  KEY idx_mitra_admin (id_admin),
  -- FK ke ADMIN; RESTRICT melarang penghapusan admin yang masih membawahi bengkel.
  CONSTRAINT fk_mitra_admin FOREIGN KEY (id_admin)
    REFERENCES ADMIN (id_admin) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- FK ke USERS; SET NULL menjaga data bengkel & histori transaksi tetap utuh bila akun login dihapus.
  CONSTRAINT fk_mitra_user FOREIGN KEY (id_user)
    REFERENCES USERS (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 5: MEKANIK
-- FUNGSI: Menyimpan profil mekanik lapangan (1:1 ke USERS, N:1 ke MITRA_BENGKEL).
-- KETERGANTUNGAN:
--   - Dibaca/diubah oleh: file models/MitraMekanikModel.php line 166 & file models/MitraMekanikModel.php line 234
--   - Diubah otomatis jadi 'bertugas' saat assign di: file models/PesananModel.php line 292
--   - Diubah otomatis kembali jadi 'tersedia' saat selesai/batal di: file models/PesananModel.php line 391
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM status_ketersediaan diubah, sesuaikan file models/MitraMekanikModel.php line 43,
--     file controllers/BaseController.php line 65, dan tombol status di file views/mekanik/dashboard.php line 4.
-- ----------------------------------------------------------------------------
CREATE TABLE MEKANIK (
  -- Primary key mekanik (disimpan di $_SESSION['profil_id'] saat mekanik login).
  id_mekanik          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Foreign key 1:1 ke USERS.id_user.
  id_user             BIGINT UNSIGNED NOT NULL,
  -- Foreign key ke MITRA_BENGKEL tempat mekanik bernaung.
  id_mitra            INT UNSIGNED NOT NULL,
  -- Keahlian khusus mekanik (nullable).
  spesialisasi        VARCHAR(100) NULL,
  -- Nomor HP operasional mekanik (wajib diisi; UserModel::createWithProfile memberi fallback '-' bila kosong).
  no_hp               VARCHAR(20) NOT NULL,
  -- Status kesiapan kerja mekanik saat ini.
  status_ketersediaan ENUM('tersedia', 'bertugas', 'nonaktif') NOT NULL DEFAULT 'tersedia',
  -- Primary key tabel MEKANIK.
  PRIMARY KEY (id_mekanik),
  -- Unique key untuk menjamin relasi 1:1 ke USERS.
  UNIQUE KEY uk_mekanik_user (id_user),
  -- Indeks untuk mempercepat filter mekanik per bengkel mitra.
  KEY idx_mekanik_mitra (id_mitra),
  -- FK ke USERS dengan CASCADE delete/update.
  CONSTRAINT fk_mekanik_user FOREIGN KEY (id_user)
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  -- FK ke MITRA_BENGKEL; RESTRICT mencegah hapus bengkel jika masih memiliki mekanik.
  CONSTRAINT fk_mekanik_mitra FOREIGN KEY (id_mitra)
    REFERENCES MITRA_BENGKEL (id_mitra) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 6: MOTOR
-- FUNGSI: Menyimpan daftar unit sepeda motor milik pelanggan (relasi 1:M dari PELANGGAN).
-- KETERGANTUNGAN:
--   - CRUD oleh: file models/PelangganModel.php line 149 s/d file models/PelangganModel.php line 284
--   - Dikelola lewat: file controllers/PelangganController.php line 146 dan file views/pelanggan/profil_motor.php line 49
-- DAMPAK BILA DIEDIT:
--   - Unique key uk_motor_plat memicu MySQL error 1062 dan FK pesanan memicu error 1451 yang
--     keduanya diterjemahkan di file models/PelangganModel.php line 343.
-- ----------------------------------------------------------------------------
CREATE TABLE MOTOR (
  -- Primary key unit motor.
  id_motor     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Pemilik motor (FK ke PELANGGAN.id_pelanggan).
  id_pelanggan INT UNSIGNED NOT NULL,
  -- Merek dan tipe motor (contoh: 'Honda Vario 160').
  merk_tipe    VARCHAR(100) NOT NULL,
  -- Nomor polisi motor (unik secara global di tabel MOTOR).
  plat_nomor   VARCHAR(15) NOT NULL,
  -- Primary key tabel MOTOR.
  PRIMARY KEY (id_motor),
  -- Menjamin tidak ada dua motor terdaftar dengan plat_nomor yang sama.
  UNIQUE KEY uk_motor_plat (plat_nomor),
  -- Indeks pencarian motor berdasarkan id_pelanggan.
  KEY idx_motor_pelanggan (id_pelanggan),
  -- FK ke PELANGGAN dengan CASCADE delete/update.
  CONSTRAINT fk_motor_pelanggan FOREIGN KEY (id_pelanggan)
    REFERENCES PELANGGAN (id_pelanggan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 7: LAYANAN
-- FUNGSI: Katalog master jenis jasa servis beserta kategori dan tarif dasarnya.
-- KETERGANTUNGAN:
--   - CRUD oleh: file models/KatalogModel.php line 52 s/d file models/KatalogModel.php line 174
--   - Dikelola admin di: file controllers/AdminKatalogController.php line 148 & file views/admin/kelola_layanan.php line 44
--   - Dibaca saat buat pesanan di: file models/PesananModel.php line 75
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM kategori diubah, wajib ubah file models/KatalogModel.php line 38 dan file views/admin/kelola_layanan.php line 4.
-- ----------------------------------------------------------------------------
CREATE TABLE LAYANAN (
  -- Primary key layanan jasa.
  id_layanan   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Nama layanan jasa (maksimal 150 karakter, divalidasi oleh file models/KatalogModel.php line 366).
  nama_layanan VARCHAR(150) NOT NULL,
  -- Kategori jenis layanan (3 pilihan baku).
  kategori     ENUM('perawatan_rutin', 'perbaikan_berat', 'emergency_call') NOT NULL,
  -- Tarif dasar layanan bertipe DECIMAL(12,2) agar perhitungan uang akurat.
  tarif_dasar  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Primary key tabel LAYANAN.
  PRIMARY KEY (id_layanan)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 8: SPAREPART
-- FUNGSI: Katalog master suku cadang beserta stok fisik dan harga jual satuan.
-- KETERGANTUNGAN:
--   - CRUD & restock oleh: file models/KatalogModel.php line 202 s/d file models/KatalogModel.php line 328
--   - Dikunci (FOR UPDATE) saat order di: file models/PesananModel.php line 75
--   - Dikurangi/dikembalikan otomatis oleh Trigger line 507, line 542, line 570
--   - Dikembalikan stoknya saat pembatalan order di: file models/PesananModel.php line 391
-- DAMPAK BILA DIEDIT:
--   - Constraint chk_sparepart_stok (stok >= 0) akan melempar error DB bila Trigger mencoba mengurangi stok melebihi jumlah tersedia.
-- ----------------------------------------------------------------------------
CREATE TABLE SPAREPART (
  -- Primary key suku cadang.
  id_sparepart INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Nama suku cadang maksimal 150 karakter.
  nama         VARCHAR(150) NOT NULL,
  -- Jumlah stok fisik tersedia (bertipe INT bertanda, dijaga >= 0 oleh CHECK constraint).
  stok         INT NOT NULL DEFAULT 0,
  -- Harga jual satuan bertipe DECIMAL(12,2).
  harga        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Waktu terakhir stok atau harga berubah.
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Primary key tabel SPAREPART.
  PRIMARY KEY (id_sparepart),
  -- Validasi level database: stok tidak pernah boleh minus (< 0).
  CONSTRAINT chk_sparepart_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 9: PESANAN
-- FUNGSI: Tabel transaksi utama yang menampung 3 skenario order:
--   1. Hanya Jasa (id_motor & jadwal wajib, DETAIL_LAYANAN_PESANAN terisi)
--   2. Jasa + Sparepart (id_motor & jadwal wajib, kedua tabel detail terisi)
--   3. Hanya Sparepart (id_motor, jadwal, keluhan, id_mekanik boleh NULL)
-- KETERGANTUNGAN:
--   - Dikelola penuh oleh: file models/PesananModel.php line 46
--   - Kolom estimasi_biaya dihitung ulang otomatis oleh 5 Trigger di Bagian 2 (line 507 s/d line 621)
--   - Dibaca untuk nominal tagihan di: file models/PembayaranModel.php line 175
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM status diubah, wajib perbarui file models/PesananModel.php line 52,
--     file models/PembayaranModel.php line 54, file controllers/BaseController.php line 58,
--     file controllers/MekanikController.php line 35, dan file views/admin/laporan_transaksi.php line 4.
-- ----------------------------------------------------------------------------
CREATE TABLE PESANAN (
  -- Primary key transaksi pesanan.
  id_pesanan      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- ID pelanggan pemesan (wajib).
  id_pelanggan    INT UNSIGNED NOT NULL,
  -- ID motor yang diservis (NULL untuk skenario Hanya Sparepart).
  id_motor        INT UNSIGNED NULL,
  -- ID mitra bengkel yang mengambil order (NULL selama status 'menunggu').
  id_mitra        INT UNSIGNED NULL,
  -- ID mekanik yang ditugaskan (NULL sebelum assign atau pada order Hanya Sparepart).
  id_mekanik      INT UNSIGNED NULL,
  -- Deskripsi keluhan motor dari pelanggan (opsional / NULL).
  keluhan         TEXT NULL,
  -- Alamat pengerjaan servis atau tujuan pengiriman sparepart (wajib).
  alamat          TEXT NOT NULL,
  -- Jadwal janji servis (NULL untuk order Hanya Sparepart).
  jadwal          DATETIME NULL,
  -- Catatan laporan hasil kerja mekanik (diisi di file controllers/MekanikController.php line 143).
  catatan_mekanik TEXT NULL,
  -- Total estimasi biaya (jasa + sparepart); disinkronkan oleh Trigger setiap detail berubah.
  estimasi_biaya  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Status siklus pesanan.
  status          ENUM('menunggu', 'diterima_mitra', 'mekanik_menuju', 'dikerjakan', 'selesai', 'dibatalkan')
                  NOT NULL DEFAULT 'menunggu',
  -- Stempel waktu pembuatan pesanan.
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Stempel waktu pembaruan terakhir pesanan.
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Primary key tabel PESANAN.
  PRIMARY KEY (id_pesanan),
  -- Indeks riwayat pesanan pelanggan.
  KEY idx_pesanan_pelanggan (id_pelanggan),
  -- Indeks riwayat servis per motor.
  KEY idx_pesanan_motor (id_motor),
  -- Indeks pesanan yang ditangani mitra.
  KEY idx_pesanan_mitra (id_mitra),
  -- Indeks tugas mekanik.
  KEY idx_pesanan_mekanik (id_mekanik),
  -- FK ke PELANGGAN (RESTRICT mencegah hapus pelanggan yang pernah memesan).
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan)
    REFERENCES PELANGGAN (id_pelanggan) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- FK ke MOTOR (RESTRICT mencegah hapus motor yang pernah dipakai pada pesanan; error 1451 ditangani PelangganModel).
  CONSTRAINT fk_pesanan_motor FOREIGN KEY (id_motor)
    REFERENCES MOTOR (id_motor) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- FK ke MITRA_BENGKEL (SET NULL menjaga histori order jika mitra dihapus).
  CONSTRAINT fk_pesanan_mitra FOREIGN KEY (id_mitra)
    REFERENCES MITRA_BENGKEL (id_mitra) ON DELETE SET NULL ON UPDATE CASCADE,
  -- FK ke MEKANIK (SET NULL menjaga histori order jika mekanik dihapus).
  CONSTRAINT fk_pesanan_mekanik FOREIGN KEY (id_mekanik)
    REFERENCES MEKANIK (id_mekanik) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 10: DETAIL_LAYANAN_PESANAN
-- FUNGSI: Tabel junction M:N antara PESANAN dan LAYANAN, menyimpan snapshot tarif jasa.
-- KETERGANTUNGAN:
--   - Di-INSERT oleh: file models/PesananModel.php line 75
--   - Dibaca oleh: file models/PesananModel.php line 500, file models/PesananModel.php line 594, dan View line 651
--   - Memiliki Trigger line 598 dan line 621 untuk hitung ulang PESANAN.estimasi_biaya.
-- ----------------------------------------------------------------------------
CREATE TABLE DETAIL_LAYANAN_PESANAN (
  -- FK ke PESANAN.id_pesanan.
  id_pesanan    INT UNSIGNED NOT NULL,
  -- FK ke LAYANAN.id_layanan.
  id_layanan    INT UNSIGNED NOT NULL,
  -- Snapshot tarif dasar jasa saat pesanan dibuat (tidak berubah meski master tarif diedit di masa depan).
  biaya_layanan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Composite Primary Key agar layanan yang sama tidak tercatat ganda dalam satu pesanan.
  PRIMARY KEY (id_pesanan, id_layanan),
  -- Indeks frekuensi layanan.
  KEY idx_dlp_layanan (id_layanan),
  -- FK ke PESANAN dengan CASCADE delete.
  CONSTRAINT fk_dlp_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES PESANAN (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
  -- FK ke LAYANAN dengan RESTRICT (mencegah hapus layanan yang pernah dipesan; ditangani AdminKatalogController).
  CONSTRAINT fk_dlp_layanan FOREIGN KEY (id_layanan)
    REFERENCES LAYANAN (id_layanan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 11: DETAIL_SPAREPART
-- FUNGSI: Tabel junction M:N antara PESANAN dan SPAREPART, menyimpan qty & snapshot harga.
-- KETERGANTUNGAN:
--   - Di-INSERT oleh: file models/PesananModel.php line 75
--   - Dibaca saat pembatalan order untuk pengembalian stok di: file models/PesananModel.php line 391
--   - Memiliki 3 Trigger (line 507, line 542, line 570) untuk potong/kembalikan stok & hitung ulang estimasi_biaya.
-- ----------------------------------------------------------------------------
CREATE TABLE DETAIL_SPAREPART (
  -- FK ke PESANAN.id_pesanan.
  id_pesanan   INT UNSIGNED NOT NULL,
  -- FK ke SPAREPART.id_sparepart.
  id_sparepart INT UNSIGNED NOT NULL,
  -- Jumlah unit sparepart yang dibeli pada pesanan ini.
  jumlah       INT NOT NULL DEFAULT 1,
  -- Snapshot harga jual satuan pada saat pesanan dibuat.
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Hasil perkalian jumlah * harga_satuan.
  subtotal     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Composite Primary Key agar 1 item sparepart hanya muncul 1 baris per pesanan (digabung oleh file models/PesananModel.php line 663).
  PRIMARY KEY (id_pesanan, id_sparepart),
  -- Indeks penjualan per sparepart.
  KEY idx_ds_sparepart (id_sparepart),
  -- Validasi jumlah minimal 1 unit (> 0).
  CONSTRAINT chk_ds_jumlah CHECK (jumlah > 0),
  -- FK ke PESANAN dengan CASCADE delete.
  CONSTRAINT fk_ds_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES PESANAN (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
  -- FK ke SPAREPART dengan RESTRICT (mencegah hapus master sparepart yang pernah terjual).
  CONSTRAINT fk_ds_sparepart FOREIGN KEY (id_sparepart)
    REFERENCES SPAREPART (id_sparepart) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- TABEL 12: PEMBAYARAN
-- FUNGSI: Menyimpan catatan tagihan dan status pelunasan (relasi 1:1 ke PESANAN).
-- KETERGANTUNGAN:
--   - Dibaca/ditulis oleh: file models/PembayaranModel.php line 37
--   - Di-JOIN oleh: file models/PesananModel.php line 594 untuk menampilkan status_pembayaran di riwayat & detail pesanan.
-- DAMPAK BILA DIEDIT:
--   - Bila ENUM metode atau status diubah, wajib sesuaikan file models/PembayaranModel.php line 42,
--     file models/PembayaranModel.php line 45, file controllers/PembayaranController.php line 38,
--     dan file views/pembayaran/checkout.php line 4.
-- ----------------------------------------------------------------------------
CREATE TABLE PEMBAYARAN (
  -- Primary key bukti pembayaran.
  id_bayar    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- FK ke PESANAN.id_pesanan (unik: 1 pesanan maksimal 1 baris pembayaran).
  id_pesanan  INT UNSIGNED NOT NULL,
  -- Metode pembayaran yang dipilih pelanggan.
  metode      ENUM('tunai', 'transfer_bank', 'qris', 'e_wallet') NOT NULL,
  -- Nominal tagihan akhir (selalu disalin dari PESANAN.estimasi_biaya oleh server, bukan input user).
  total       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Status pembayaran saat ini.
  status      ENUM('belum_bayar', 'menunggu_verifikasi', 'lunas', 'gagal', 'refund')
              NOT NULL DEFAULT 'belum_bayar',
  -- Stempel waktu kapan pembayaran dikonfirmasi lunas (NULL selama belum lunas).
  waktu_bayar DATETIME NULL,
  -- Primary key tabel PEMBAYARAN.
  PRIMARY KEY (id_bayar),
  -- Unique key menjamin relasi 1:1 antara PESANAN dan PEMBAYARAN.
  UNIQUE KEY uk_pembayaran_pesanan (id_pesanan),
  -- FK ke PESANAN dengan RESTRICT.
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES PESANAN (id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;


-- ============================================================================
-- BAGIAN 2: TRIGGER OTOMATISASI STOK & KALKULASI BIAYA
-- ============================================================================

-- Mengubah delimiter sementara menjadi '//' agar tanda ';' di dalam blok BEGIN...END Trigger tidak dianggap akhir perintah.
DELIMITER //

-- ----------------------------------------------------------------------------
-- TRIGGER 1: trg_after_insert_detail_sparepart
-- CARA KERJA: Berjalan otomatis setiap ada baris baru masuk ke DETAIL_SPAREPART
-- (baik dari file models/PesananModel.php line 75 maupun file query/database/seeder.sql line 153):
--   1. Mengurangi SPAREPART.stok sebanyak NEW.jumlah.
--   2. Menghitung ulang PESANAN.estimasi_biaya = SUM(biaya_layanan) + SUM(subtotal).
-- DAMPAK BILA DIEDIT:
--   - Jika logika potong stok di Trigger ini dihapus, file models/PesananModel.php line 75
--     tidak lagi mengurangi stok secara otomatis (karena PHP sengaja menyerahkan pengurangan stok ke Trigger ini).
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_insert_detail_sparepart
AFTER INSERT ON DETAIL_SPAREPART
FOR EACH ROW
BEGIN
  -- Mengurangi stok sparepart sesuai kuantitas item yang baru dibeli.
  UPDATE SPAREPART
  SET stok = stok - NEW.jumlah
  WHERE id_sparepart = NEW.id_sparepart;

  -- Menyinkronkan kolom estimasi_biaya pada PESANAN induk agar selalu sama dengan total jasa + sparepart.
  UPDATE PESANAN
  SET estimasi_biaya = (
    -- Total biaya layanan pada pesanan ini (0 jika tidak ada item layanan).
    SELECT COALESCE(SUM(biaya_layanan), 0)
    FROM DETAIL_LAYANAN_PESANAN
    WHERE id_pesanan = NEW.id_pesanan
  ) + (
    -- Total subtotal sparepart pada pesanan ini (0 jika tidak ada item sparepart).
    SELECT COALESCE(SUM(subtotal), 0)
    FROM DETAIL_SPAREPART
    WHERE id_pesanan = NEW.id_pesanan
  )
  WHERE id_pesanan = NEW.id_pesanan;
END//

-- ----------------------------------------------------------------------------
-- TRIGGER 2: trg_after_update_detail_sparepart
-- CARA KERJA: Menyesuaikan selisih stok (stok + OLD.jumlah - NEW.jumlah) dan menghitung ulang
-- PESANAN.estimasi_biaya apabila jumlah pada DETAIL_SPAREPART diubah (UPDATE).
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_update_detail_sparepart
AFTER UPDATE ON DETAIL_SPAREPART
FOR EACH ROW
BEGIN
  -- Mengembalikan jumlah lama (OLD.jumlah) lalu memotong jumlah baru (NEW.jumlah) pada SPAREPART.
  UPDATE SPAREPART
  SET stok = stok + OLD.jumlah - NEW.jumlah
  WHERE id_sparepart = NEW.id_sparepart;

  -- Menghitung ulang PESANAN.estimasi_biaya setelah revisi detail sparepart.
  UPDATE PESANAN
  SET estimasi_biaya = (
    SELECT COALESCE(SUM(biaya_layanan), 0)
    FROM DETAIL_LAYANAN_PESANAN
    WHERE id_pesanan = NEW.id_pesanan
  ) + (
    SELECT COALESCE(SUM(subtotal), 0)
    FROM DETAIL_SPAREPART
    WHERE id_pesanan = NEW.id_pesanan
  )
  WHERE id_pesanan = NEW.id_pesanan;
END//

-- ----------------------------------------------------------------------------
-- TRIGGER 3: trg_after_delete_detail_sparepart
-- CARA KERJA: Mengembalikan stok sebanyak OLD.jumlah dan menghitung ulang PESANAN.estimasi_biaya
-- apabila baris DETAIL_SPAREPART dihapus (DELETE).
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_delete_detail_sparepart
AFTER DELETE ON DETAIL_SPAREPART
FOR EACH ROW
BEGIN
  -- Menambahkan kembali OLD.jumlah ke stok SPAREPART.
  UPDATE SPAREPART
  SET stok = stok + OLD.jumlah
  WHERE id_sparepart = OLD.id_sparepart;

  -- Menghitung ulang PESANAN.estimasi_biaya menggunakan OLD.id_pesanan.
  UPDATE PESANAN
  SET estimasi_biaya = (
    SELECT COALESCE(SUM(biaya_layanan), 0)
    FROM DETAIL_LAYANAN_PESANAN
    WHERE id_pesanan = OLD.id_pesanan
  ) + (
    SELECT COALESCE(SUM(subtotal), 0)
    FROM DETAIL_SPAREPART
    WHERE id_pesanan = OLD.id_pesanan
  )
  WHERE id_pesanan = OLD.id_pesanan;
END//

-- ----------------------------------------------------------------------------
-- TRIGGER 4: trg_after_insert_detail_layanan
-- CARA KERJA: Menghitung ulang PESANAN.estimasi_biaya setiap kali baris baru masuk ke DETAIL_LAYANAN_PESANAN
-- (misal oleh file models/PesananModel.php line 75 atau file query/database/seeder.sql line 141).
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_insert_detail_layanan
AFTER INSERT ON DETAIL_LAYANAN_PESANAN
FOR EACH ROW
BEGIN
  -- Memperbarui PESANAN.estimasi_biaya agar mencakup layanan yang baru ditambahkan.
  UPDATE PESANAN
  SET estimasi_biaya = (
    SELECT COALESCE(SUM(biaya_layanan), 0)
    FROM DETAIL_LAYANAN_PESANAN
    WHERE id_pesanan = NEW.id_pesanan
  ) + (
    SELECT COALESCE(SUM(subtotal), 0)
    FROM DETAIL_SPAREPART
    WHERE id_pesanan = NEW.id_pesanan
  )
  WHERE id_pesanan = NEW.id_pesanan;
END//

-- ----------------------------------------------------------------------------
-- TRIGGER 5: trg_after_delete_detail_layanan
-- CARA KERJA: Menghitung ulang PESANAN.estimasi_biaya setiap kali baris DETAIL_LAYANAN_PESANAN dihapus.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_delete_detail_layanan
AFTER DELETE ON DETAIL_LAYANAN_PESANAN
FOR EACH ROW
BEGIN
  -- Menghitung ulang sisa biaya jasa + sparepart setelah penghapusan item jasa.
  UPDATE PESANAN
  SET estimasi_biaya = (
    SELECT COALESCE(SUM(biaya_layanan), 0)
    FROM DETAIL_LAYANAN_PESANAN
    WHERE id_pesanan = OLD.id_pesanan
  ) + (
    SELECT COALESCE(SUM(subtotal), 0)
    FROM DETAIL_SPAREPART
    WHERE id_pesanan = OLD.id_pesanan
  )
  WHERE id_pesanan = OLD.id_pesanan;
END//

-- Mengembalikan delimiter SQL ke ';' standar.
DELIMITER ;


-- ============================================================================
-- BAGIAN 3: VIEW RINGKASAN PESANAN (KLASIFIKASI OTOMATIS 3 SKENARIO)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- VIEW: v_ringkasan_pesanan
-- CARA KERJA:
-- Menggabungkan PESANAN dengan nama pelanggan, plat motor, nama bengkel, nama mekanik,
-- agregat total biaya jasa (subquery jasa_agg), agregat total sparepart (subquery part_agg),
-- grand_total, serta mengklasifikasikan kategori_transaksi menjadi 4 label:
--   'Jasa + Sparepart', 'Hanya Jasa', 'Hanya Sparepart', atau 'Draft / Belum Ada Item'.
--
-- KETERGANTUNGAN:
--   - Dibaca langsung (SELECT * FROM v_ringkasan_pesanan) oleh:
--     PembayaranModel::getLaporanRingkasan() (lihat di file models/PembayaranModel.php line 303)
--   - Ditampilkan ke tabel UI di: file views/admin/laporan_transaksi.php line 4
--
-- DAMPAK BILA DIEDIT:
--   - Bila nama kolom alias (kategori_transaksi, status_pesanan, nama_pelanggan, nama_bengkel,
--     total_biaya_jasa, total_biaya_sparepart, grand_total, created_at) atau teks label kategori diubah,
--     WAJIB perbarui file models/PembayaranModel.php line 66,
--     file models/PembayaranModel.php line 303, dan file views/admin/laporan_transaksi.php line 4!
-- ----------------------------------------------------------------------------
CREATE VIEW v_ringkasan_pesanan AS
SELECT 
  -- ID transaksi pesanan.
  p.id_pesanan,
  -- Nama lengkap pelanggan pemilik pesanan.
  u_plg.nama AS nama_pelanggan,
  -- Nomor plat motor; jika NULL (skenario Hanya Sparepart) tampilkan 'Tanpa Unit Motor'.
  COALESCE(m.plat_nomor, 'Tanpa Unit Motor') AS plat_nomor,
  -- Nama bengkel mitra; jika NULL (belum diterima mitra) tampilkan 'Belum Ditentukan'.
  COALESCE(mb.nama_bengkel, 'Belum Ditentukan') AS nama_bengkel,
  -- Nama mekanik; jika NULL (belum ditugaskan / Hanya Sparepart) tampilkan 'Tanpa Mekanik'.
  COALESCE(u_mek.nama, 'Tanpa Mekanik') AS nama_mekanik,
  -- Jumlah item jasa unik (DISTINCT penting karena JOIN 2 tabel detail membuat perkalian baris).
  COUNT(DISTINCT dl.id_layanan) AS jumlah_item_jasa,
  -- Jumlah item sparepart unik pada pesanan ini.
  COUNT(DISTINCT ds.id_sparepart) AS jumlah_item_sparepart,
  -- Total biaya jasa dari subquery agregasi terpisah (menghindari duplikasi penjumlahan akibat JOIN).
  COALESCE(jasa_agg.total_jasa, 0.00) AS total_biaya_jasa,
  -- Total biaya sparepart dari subquery agregasi terpisah.
  COALESCE(part_agg.total_sparepart, 0.00) AS total_biaya_sparepart,
  -- Penjumlahan total jasa + total sparepart menjadi grand_total tagihan.
  (COALESCE(jasa_agg.total_jasa, 0.00) + COALESCE(part_agg.total_sparepart, 0.00)) AS grand_total,
  -- Klasifikasi otomatis skenario transaksi berdasarkan keberadaan detail jasa & detail sparepart:
  CASE 
    WHEN COUNT(DISTINCT dl.id_layanan) > 0 AND COUNT(DISTINCT ds.id_sparepart) > 0 THEN 'Jasa + Sparepart'
    WHEN COUNT(DISTINCT dl.id_layanan) > 0 AND COUNT(DISTINCT ds.id_sparepart) = 0 THEN 'Hanya Jasa'
    WHEN COUNT(DISTINCT dl.id_layanan) = 0 AND COUNT(DISTINCT ds.id_sparepart) > 0 THEN 'Hanya Sparepart'
    ELSE 'Draft / Belum Ada Item'
  END AS kategori_transaksi,
  -- Status progres pesanan saat ini (difilter di file models/PembayaranModel.php line 303).
  p.status AS status_pesanan,
  -- Jadwal servis (NULL untuk Hanya Sparepart).
  p.jadwal,
  -- Waktu pembuatan pesanan (dipakai filter tanggal_dari / tanggal_sampai).
  p.created_at
FROM PESANAN p
INNER JOIN PELANGGAN pl ON p.id_pelanggan = pl.id_pelanggan
INNER JOIN USERS u_plg ON pl.id_user = u_plg.id_user
LEFT JOIN MOTOR m ON p.id_motor = m.id_motor
LEFT JOIN MITRA_BENGKEL mb ON p.id_mitra = mb.id_mitra
LEFT JOIN MEKANIK mek ON p.id_mekanik = mek.id_mekanik
LEFT JOIN USERS u_mek ON mek.id_user = u_mek.id_user
LEFT JOIN DETAIL_LAYANAN_PESANAN dl ON p.id_pesanan = dl.id_pesanan
LEFT JOIN DETAIL_SPAREPART ds ON p.id_pesanan = ds.id_pesanan
-- Subquery agregasi biaya jasa per id_pesanan agar angka tidak tergandakan oleh JOIN DETAIL_SPAREPART.
LEFT JOIN (
  SELECT id_pesanan, SUM(biaya_layanan) AS total_jasa
  FROM DETAIL_LAYANAN_PESANAN
  GROUP BY id_pesanan
) jasa_agg ON p.id_pesanan = jasa_agg.id_pesanan
-- Subquery agregasi subtotal sparepart per id_pesanan agar angka tidak tergandakan oleh JOIN DETAIL_LAYANAN_PESANAN.
LEFT JOIN (
  SELECT id_pesanan, SUM(subtotal) AS total_sparepart
  FROM DETAIL_SPAREPART
  GROUP BY id_pesanan
) part_agg ON p.id_pesanan = part_agg.id_pesanan
GROUP BY 
  p.id_pesanan, u_plg.nama, m.plat_nomor, mb.nama_bengkel, u_mek.nama,
  jasa_agg.total_jasa, part_agg.total_sparepart, p.status, p.jadwal, p.created_at;
