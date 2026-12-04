-- Membuat database baru bernama 'db_bengkel_motor' jika belum tersedia di server
CREATE DATABASE IF NOT EXISTS db_bengkel_motor
  -- Menetapkan set karakter UTF-8 4-byte agar mendukung semua simbol dan karakter teks
  CHARACTER SET utf8mb4
  -- Menetapkan aturan pengurutan teks standar Unicode yang tidak membedakan huruf besar/kecil (Case-Insensitive)
  COLLATE utf8mb4_unicode_ci;

-- Memilih 'db_bengkel_motor' sebagai database aktif untuk mengeksekusi seluruh perintah berikutnya
USE db_bengkel_motor;

-- Mematikan sementara pemeriksaan relasi Foreign Key (0 = nonaktif) agar penghapusan tabel lama tidak terblokir
SET FOREIGN_KEY_CHECKS = 0;

-- Menghapus objek View 'v_ringkasan_pesanan' jika sudah ada agar tidak terjadi bentrok saat pembuatan ulang
DROP VIEW IF EXISTS v_ringkasan_pesanan;

-- Menghapus Trigger 'trg_after_insert_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru
DROP TRIGGER IF EXISTS trg_after_insert_detail_sparepart;
-- Menghapus Trigger 'trg_after_update_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru
DROP TRIGGER IF EXISTS trg_after_update_detail_sparepart;
-- Menghapus Trigger 'trg_after_delete_detail_sparepart' jika sudah ada sebelum membuat ulang versi terbaru
DROP TRIGGER IF EXISTS trg_after_delete_detail_sparepart;
-- Menghapus Trigger 'trg_after_insert_detail_layanan' jika sudah ada sebelum membuat ulang versi terbaru
DROP TRIGGER IF EXISTS trg_after_insert_detail_layanan;
-- Menghapus Trigger 'trg_after_delete_detail_layanan' jika sudah ada sebelum membuat ulang versi terbaru
DROP TRIGGER IF EXISTS trg_after_delete_detail_layanan;

-- Menghapus tabel PEMBAYARAN jika sudah ada (dihapus lebih awal karena berstatus tabel anak dari PESANAN)
DROP TABLE IF EXISTS PEMBAYARAN;
-- Menghapus tabel DETAIL_SPAREPART jika sudah ada (tabel junction anak dari PESANAN dan SPAREPART)
DROP TABLE IF EXISTS DETAIL_SPAREPART;
-- Menghapus tabel DETAIL_LAYANAN_PESANAN jika sudah ada (tabel junction anak dari PESANAN dan LAYANAN)
DROP TABLE IF EXISTS DETAIL_LAYANAN_PESANAN;
-- Menghapus tabel PESANAN jika sudah ada (tabel transaksi anak dari PELANGGAN, MOTOR, MITRA, MEKANIK)
DROP TABLE IF EXISTS PESANAN;
-- Menghapus tabel master SPAREPART jika sudah ada
DROP TABLE IF EXISTS SPAREPART;
-- Menghapus tabel master LAYANAN jika sudah ada
DROP TABLE IF EXISTS LAYANAN;
-- Menghapus tabel MOTOR jika sudah ada (tabel anak dari PELANGGAN)
DROP TABLE IF EXISTS MOTOR;
-- Menghapus tabel MEKANIK jika sudah ada (tabel anak dari USERS dan MITRA_BENGKEL)
DROP TABLE IF EXISTS MEKANIK;
-- Menghapus tabel MITRA_BENGKEL jika sudah ada (tabel anak dari ADMIN)
DROP TABLE IF EXISTS MITRA_BENGKEL;
-- Menghapus tabel ADMIN jika sudah ada (tabel anak dari USERS)
DROP TABLE IF EXISTS ADMIN;
-- Menghapus tabel PELANGGAN jika sudah ada (tabel anak dari USERS)
DROP TABLE IF EXISTS PELANGGAN;
-- Menghapus tabel induk USERS jika sudah ada
DROP TABLE IF EXISTS USERS;

-- Mengaktifkan kembali pemeriksaan relasi Foreign Key (1 = aktif) untuk melindungi integritas data
SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================================
-- BAGIAN 1: PEMBUATAN TABEL UTAMA (DATA DEFINITION LANGUAGE / DDL)
-- ============================================================================

-- Memulai pembuatan tabel induk 'USERS' untuk menyimpan kredensial login seluruh pengguna
CREATE TABLE USERS (
  -- Membuat kolom 'id_user' bertipe angka bulat positif besar (8 byte), wajib diisi, dan bertambah otomatis (1, 2, 3...)
  id_user    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'nama' bertipe teks dinamis maksimal 100 karakter dan wajib diisi
  nama       VARCHAR(100) NOT NULL,
  -- Membuat kolom 'email' bertipe teks dinamis maksimal 150 karakter untuk alamat login pengguna
  email      VARCHAR(150) NOT NULL,
  -- Membuat kolom 'password' bertipe teks maksimal 255 karakter untuk menampung hasil enkripsi hash (bcrypt/Argon2)
  password   VARCHAR(255) NOT NULL,
  -- Membuat kolom 'role' yang menerima 4 pilihan nilai baku untuk menentukan profil anak pengguna
  role       ENUM('pelanggan', 'admin', 'mekanik', 'mitra') NOT NULL,
  -- Membuat kolom 'created_at' yang otomatis terisi tanggal dan jam saat baris akun pertama kali dibuat
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Membuat kolom 'updated_at' yang otomatis memperbarui tanggal dan jam setiap kali data akun diubah
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Menetapkan kolom 'id_user' sebagai kunci utama (Primary Key) sekaligus membangun indeks utama tabel
  PRIMARY KEY (id_user),
  -- Membuat batasan unik (Unique Key) 'uk_users_email' agar satu email tidak bisa didaftarkan dua kali
  UNIQUE KEY uk_users_email (email)
-- Menutup definisi tabel USERS dan menetapkan InnoDB sebagai storage engine agar mendukung Foreign Key & transaksi
) ENGINE=InnoDB;

-- Memulai pembuatan tabel anak 'PELANGGAN' yang berelasi 1:1 dengan tabel USERS
CREATE TABLE PELANGGAN (
  -- Membuat kolom 'id_pelanggan' bertipe angka bulat positif (4 byte) yang bertambah otomatis sebagai ID pelanggan
  id_pelanggan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_user' bertipe BIGINT UNSIGNED (wajib sama persis dengan USERS.id_user) sebagai penghubung akun
  id_user       BIGINT UNSIGNED NOT NULL,
  -- Membuat kolom 'no_hp' bertipe teks (bukan angka) maksimal 20 karakter agar angka '0' di depan tidak hilang
  no_hp         VARCHAR(20) NOT NULL,
  -- Membuat kolom 'alamat_utama' bertipe teks panjang (hingga 65.535 karakter) dan boleh kosong (NULL)
  alamat_utama  TEXT NULL,
  -- Membuat kolom 'status_member' dengan 3 pilihan tingkatan dan otomatis bernilai 'reguler' saat pendaftaran awal
  status_member ENUM('reguler', 'silver', 'gold') NOT NULL DEFAULT 'reguler',
  -- Menetapkan kolom 'id_pelanggan' sebagai kunci utama (Primary Key) tabel PELANGGAN
  PRIMARY KEY (id_pelanggan),
  -- Menetapkan indeks unik pada 'id_user' untuk mengunci relasi 1:1 (1 akun USERS hanya boleh punya 1 profil PELANGGAN)
  UNIQUE KEY uk_pelanggan_user (id_user),
  -- Mendefinisikan aturan Foreign Key bernama 'fk_pelanggan_user' pada kolom 'id_user'
  CONSTRAINT fk_pelanggan_user FOREIGN KEY (id_user)
    -- Merujuk ke kolom 'id_user' di tabel USERS; jika akun dihapus/diubah, profil pelanggan otomatis ikut terhapus/berubah
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE
-- Menutup definisi tabel PELANGGAN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel anak 'ADMIN' yang berelasi 1:1 dengan tabel USERS
CREATE TABLE ADMIN (
  -- Membuat kolom 'id_admin' bertipe angka bulat positif yang bertambah otomatis sebagai identitas unik admin
  id_admin    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_user' sebagai kunci asing yang menghubungkan profil admin ke akun induk USERS
  id_user     BIGINT UNSIGNED NOT NULL,
  -- Membuat kolom 'jabatan' dengan 4 pilihan peran internal untuk membedakan hak akses antar admin
  jabatan     ENUM('super_admin', 'admin_mitra', 'cs_operasional', 'keuangan') NOT NULL,
  -- Membuat kolom 'shift_kerja' dengan 3 pilihan jadwal piket operasional admin
  shift_kerja ENUM('pagi', 'siang', 'malam') NOT NULL,
  -- Menetapkan kolom 'id_admin' sebagai kunci utama (Primary Key) tabel ADMIN
  PRIMARY KEY (id_admin),
  -- Menetapkan indeks unik pada 'id_user' untuk menjamin relasi 1:1 murni antara USERS dan ADMIN
  UNIQUE KEY uk_admin_user (id_user),
  -- Mendefinisikan aturan Foreign Key bernama 'fk_admin_user' pada kolom 'id_user'
  CONSTRAINT fk_admin_user FOREIGN KEY (id_user)
    -- Merujuk ke USERS(id_user) dengan perilaku CASCADE saat penghapusan maupun pembaruan ID induk
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE
-- Menutup definisi tabel ADMIN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel 'MITRA_BENGKEL' yang dikelola oleh ADMIN (relasi 1:M)
CREATE TABLE MITRA_BENGKEL (
  -- Membuat kolom 'id_mitra' bertipe angka bulat positif yang bertambah otomatis sebagai identitas unik bengkel
  id_mitra     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_admin' untuk mencatat ID admin yang memverifikasi dan mengelola bengkel mitra ini
  id_admin     INT UNSIGNED NOT NULL,
  -- Membuat kolom 'id_user' opsional agar akun mitra dapat login melalui tabel USERS
  id_user      BIGINT UNSIGNED NULL,
  -- Membuat kolom 'nama_bengkel' bertipe teks maksimal 150 karakter dan wajib diisi
  nama_bengkel VARCHAR(150) NOT NULL,
  -- Membuat kolom 'area_cakupan' bertipe teks maksimal 150 karakter untuk menyimpan wilayah layanan bengkel
  area_cakupan VARCHAR(150) NOT NULL,
  -- Membuat kolom 'jenis_armada' untuk menentukan kategori motor yang dilayani bengkel (default semua jenis)
  jenis_armada ENUM('motor_matic', 'motor_sport', 'semua_jenis') NOT NULL DEFAULT 'semua_jenis',
  -- Membuat kolom 'status_aktif' untuk mengontrol keaktifan operasional bengkel mitra (default aktif)
  status_aktif ENUM('aktif', 'nonaktif', 'suspended') NOT NULL DEFAULT 'aktif',
  -- Membuat kolom 'created_at' yang otomatis merekam waktu pendaftaran bengkel mitra
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Menetapkan kolom 'id_mitra' sebagai kunci utama (Primary Key) tabel MITRA_BENGKEL
  PRIMARY KEY (id_mitra),
  -- Menetapkan indeks unik opsional pada 'id_user' untuk relasi 1:1 akun login mitra
  UNIQUE KEY uk_mitra_user (id_user),
  -- Membuat indeks non-unik 'idx_mitra_admin' agar pencarian daftar bengkel per admin berjalan lebih cepat
  KEY idx_mitra_admin (id_admin),
  -- Mendefinisikan aturan Foreign Key bernama 'fk_mitra_admin' pada kolom 'id_admin'
  CONSTRAINT fk_mitra_admin FOREIGN KEY (id_admin)
    -- Merujuk ke ADMIN(id_admin); RESTRICT melarang penghapusan admin jika masih mengelola bengkel mitra
    REFERENCES ADMIN (id_admin) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- Mendefinisikan aturan Foreign Key bernama 'fk_mitra_user' pada kolom 'id_user'
  CONSTRAINT fk_mitra_user FOREIGN KEY (id_user)
    -- Merujuk ke USERS(id_user); SET NULL menjaga data bengkel tetap ada bila akun login dihapus
    REFERENCES USERS (id_user) ON DELETE SET NULL ON UPDATE CASCADE
-- Menutup definisi tabel MITRA_BENGKEL dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel 'MEKANIK' (relasi 1:1 ke USERS dan 1:M dari MITRA_BENGKEL)
CREATE TABLE MEKANIK (
  -- Membuat kolom 'id_mekanik' bertipe angka bulat positif yang bertambah otomatis sebagai identitas unik teknisi
  id_mekanik          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_user' sebagai kunci asing yang menghubungkan mekanik ke akun login USERS
  id_user             BIGINT UNSIGNED NOT NULL,
  -- Membuat kolom 'id_mitra' sebagai kunci asing yang menunjukkan bengkel mitra tempat mekanik bernaung
  id_mitra            INT UNSIGNED NOT NULL,
  -- Membuat kolom 'spesialisasi' maksimal 100 karakter untuk keahlian teknis khusus (boleh NULL jika umum)
  spesialisasi        VARCHAR(100) NULL,
  -- Membuat kolom 'no_hp' maksimal 20 karakter untuk nomor telepon operasional lapangan mekanik
  no_hp               VARCHAR(20) NOT NULL,
  -- Membuat kolom 'status_ketersediaan' untuk memantau kesiapan kerja mekanik (default 'tersedia')
  status_ketersediaan ENUM('tersedia', 'bertugas', 'nonaktif') NOT NULL DEFAULT 'tersedia',
  -- Menetapkan kolom 'id_mekanik' sebagai kunci utama (Primary Key) tabel MEKANIK
  PRIMARY KEY (id_mekanik),
  -- Menetapkan indeks unik pada 'id_user' untuk menjamin relasi 1:1 murni antara USERS dan MEKANIK
  UNIQUE KEY uk_mekanik_user (id_user),
  -- Membuat indeks 'idx_mekanik_mitra' untuk mempercepat pencarian daftar mekanik di suatu bengkel mitra
  KEY idx_mekanik_mitra (id_mitra),
  -- Mendefinisikan aturan Foreign Key 'fk_mekanik_user' pada kolom 'id_user'
  CONSTRAINT fk_mekanik_user FOREIGN KEY (id_user)
    -- Merujuk ke USERS(id_user); jika akun induk dihapus, data profil mekanik ikut terhapus (CASCADE)
    REFERENCES USERS (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  -- Mendefinisikan aturan Foreign Key 'fk_mekanik_mitra' pada kolom 'id_mitra'
  CONSTRAINT fk_mekanik_mitra FOREIGN KEY (id_mitra)
    -- Merujuk ke MITRA_BENGKEL(id_mitra); RESTRICT mencegah hapus bengkel jika masih ada mekanik di dalamnya
    REFERENCES MITRA_BENGKEL (id_mitra) ON DELETE RESTRICT ON UPDATE CASCADE
-- Menutup definisi tabel MEKANIK dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel 'MOTOR' yang dimiliki oleh PELANGGAN (relasi 1:M)
CREATE TABLE MOTOR (
  -- Membuat kolom 'id_motor' bertipe angka bulat positif yang bertambah otomatis sebagai identitas unit motor
  id_motor     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_pelanggan' sebagai kunci asing untuk mencatat siapa pemilik motor tersebut
  id_pelanggan INT UNSIGNED NOT NULL,
  -- Membuat kolom 'merk_tipe' maksimal 100 karakter untuk menyimpan merek dan model motor
  merk_tipe    VARCHAR(100) NOT NULL,
  -- Membuat kolom 'plat_nomor' maksimal 15 karakter untuk menyimpan nomor polisi kendaraan
  plat_nomor   VARCHAR(15) NOT NULL,
  -- Menetapkan kolom 'id_motor' sebagai kunci utama (Primary Key) tabel MOTOR
  PRIMARY KEY (id_motor),
  -- Membuat batasan unik 'uk_motor_plat' agar nomor plat polisi yang sama tidak terinput ganda
  UNIQUE KEY uk_motor_plat (plat_nomor),
  -- Membuat indeks 'idx_motor_pelanggan' untuk mempercepat pencarian daftar motor milik pelanggan tertentu
  KEY idx_motor_pelanggan (id_pelanggan),
  -- Mendefinisikan aturan Foreign Key 'fk_motor_pelanggan' pada kolom 'id_pelanggan'
  CONSTRAINT fk_motor_pelanggan FOREIGN KEY (id_pelanggan)
    -- Merujuk ke PELANGGAN(id_pelanggan); jika pelanggan dihapus, data motornya ikut terhapus (CASCADE)
    REFERENCES PELANGGAN (id_pelanggan) ON DELETE CASCADE ON UPDATE CASCADE
-- Menutup definisi tabel MOTOR dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel master 'LAYANAN' untuk katalog jenis jasa servis
CREATE TABLE LAYANAN (
  -- Membuat kolom 'id_layanan' bertipe angka bulat positif yang bertambah otomatis sebagai ID layanan
  id_layanan   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'nama_layanan' maksimal 150 karakter untuk menyimpan nama jenis jasa servis
  nama_layanan VARCHAR(150) NOT NULL,
  -- Membuat kolom 'kategori' dengan 3 pengelompokan jenis layanan bengkel
  kategori     ENUM('perawatan_rutin', 'perbaikan_berat', 'emergency_call') NOT NULL,
  -- Membuat kolom 'tarif_dasar' bertipe DECIMAL(12,2) agar perhitungan uang presisi tanpa pembulatan keliru
  tarif_dasar  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Menetapkan kolom 'id_layanan' sebagai kunci utama (Primary Key) tabel LAYANAN
  PRIMARY KEY (id_layanan)
-- Menutup definisi tabel LAYANAN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel master 'SPAREPART' untuk katalog stok dan harga suku cadang
CREATE TABLE SPAREPART (
  -- Membuat kolom 'id_sparepart' bertipe angka bulat positif yang bertambah otomatis sebagai ID barang
  id_sparepart INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'nama' maksimal 150 karakter untuk menyimpan nama suku cadang
  nama         VARCHAR(150) NOT NULL,
  -- Membuat kolom 'stok' bertipe INT bertanda (default 0) untuk menyimpan jumlah fisik barang tersedia
  stok         INT NOT NULL DEFAULT 0,
  -- Membuat kolom 'harga' bertipe DECIMAL(12,2) untuk menyimpan harga jual satuan barang
  harga        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Membuat kolom 'updated_at' yang otomatis mencatat waktu perubahan stok atau harga terakhir
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Menetapkan kolom 'id_sparepart' sebagai kunci utama (Primary Key) tabel SPAREPART
  PRIMARY KEY (id_sparepart),
  -- Menambahkan validasi 'chk_sparepart_stok' agar database menolak transaksi jika stok akan menjadi minus (< 0)
  CONSTRAINT chk_sparepart_stok CHECK (stok >= 0)
-- Menutup definisi tabel SPAREPART dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel transaksi utama 'PESANAN' yang mendukung 3 skenario transaksi
CREATE TABLE PESANAN (
  -- Membuat kolom 'id_pesanan' bertipe angka bulat positif yang bertambah otomatis sebagai nomor transaksi
  id_pesanan      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_pelanggan' (wajib diisi) untuk mencatat pelanggan yang melakukan pemesanan
  id_pelanggan    INT UNSIGNED NOT NULL,
  -- Membuat kolom 'id_motor' (boleh NULL) agar transaksi beli sparepart saja tanpa motor tetap valid
  id_motor        INT UNSIGNED NULL,
  -- Membuat kolom 'id_mitra' (boleh NULL) karena bengkel mitra baru terisi setelah pesanan diterima
  id_mitra        INT UNSIGNED NULL,
  -- Membuat kolom 'id_mekanik' (boleh NULL) karena mekanik kosong saat order baru masuk atau saat beli part saja
  id_mekanik      INT UNSIGNED NULL,
  -- Membuat kolom 'keluhan' (boleh NULL) untuk deskripsi kerusakan motor; kosong jika hanya beli barang
  keluhan         TEXT NULL,
  -- Membuat kolom 'alamat' (wajib diisi) untuk lokasi pengerjaan servis atau tujuan pengiriman sparepart
  alamat          TEXT NOT NULL,
  -- Membuat kolom 'jadwal' (boleh NULL) untuk waktu janji temu servis; kosong jika pembelian langsung (walk-in)
  jadwal          DATETIME NULL,
  -- Membuat kolom 'catatan_mekanik' (boleh NULL) untuk laporan hasil pengerjaan teknis dari mekanik
  catatan_mekanik TEXT NULL,
  -- Membuat kolom 'estimasi_biaya' (default 0.00) yang nilainya diisi otomatis oleh Trigger dari total jasa + part
  estimasi_biaya  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Membuat kolom 'status' dengan 6 tahapan siklus pesanan dari awal masuk ('menunggu') hingga selesai/batal
  status          ENUM('menunggu', 'diterima_mitra', 'mekanik_menuju', 'dikerjakan', 'selesai', 'dibatalkan')
                  NOT NULL DEFAULT 'menunggu',
  -- Membuat kolom 'created_at' yang otomatis mencatat waktu kapan pesanan pertama kali dibuat
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Membuat kolom 'updated_at' yang otomatis memperbarui waktu setiap kali status atau biaya pesanan berubah
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Menetapkan kolom 'id_pesanan' sebagai kunci utama (Primary Key) tabel PESANAN
  PRIMARY KEY (id_pesanan),
  -- Membuat indeks 'idx_pesanan_pelanggan' untuk mempercepat pencarian riwayat order milik pelanggan
  KEY idx_pesanan_pelanggan (id_pelanggan),
  -- Membuat indeks 'idx_pesanan_motor' untuk mempercepat pencarian riwayat servis berdasarkan motor
  KEY idx_pesanan_motor (id_motor),
  -- Membuat indeks 'idx_pesanan_mitra' untuk mempercepat filter daftar pesanan yang masuk ke bengkel mitra
  KEY idx_pesanan_mitra (id_mitra),
  -- Membuat indeks 'idx_pesanan_mekanik' untuk mempercepat filter daftar tugas milik mekanik tertentu
  KEY idx_pesanan_mekanik (id_mekanik),
  -- Mendefinisikan Foreign Key 'fk_pesanan_pelanggan' pada kolom 'id_pelanggan'
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan)
    -- Merujuk ke PELANGGAN(id_pelanggan); RESTRICT mencegah hapus pelanggan yang punya histori order
    REFERENCES PELANGGAN (id_pelanggan) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- Mendefinisikan Foreign Key 'fk_pesanan_motor' pada kolom 'id_motor'
  CONSTRAINT fk_pesanan_motor FOREIGN KEY (id_motor)
    -- Merujuk ke MOTOR(id_motor); RESTRICT mencegah hapus motor yang sudah tercatat di transaksi
    REFERENCES MOTOR (id_motor) ON DELETE RESTRICT ON UPDATE CASCADE,
  -- Mendefinisikan Foreign Key 'fk_pesanan_mitra' pada kolom 'id_mitra'
  CONSTRAINT fk_pesanan_mitra FOREIGN KEY (id_mitra)
    -- Merujuk ke MITRA_BENGKEL(id_mitra); SET NULL menjaga histori pesanan tetap ada walau mitra dihapus
    REFERENCES MITRA_BENGKEL (id_mitra) ON DELETE SET NULL ON UPDATE CASCADE,
  -- Mendefinisikan Foreign Key 'fk_pesanan_mekanik' pada kolom 'id_mekanik'
  CONSTRAINT fk_pesanan_mekanik FOREIGN KEY (id_mekanik)
    -- Merujuk ke MEKANIK(id_mekanik); SET NULL menjaga histori pesanan tetap ada walau mekanik dihapus
    REFERENCES MEKANIK (id_mekanik) ON DELETE SET NULL ON UPDATE CASCADE
-- Menutup definisi tabel PESANAN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel junction 'DETAIL_LAYANAN_PESANAN' (memecah relasi M:N PESANAN <-> LAYANAN)
CREATE TABLE DETAIL_LAYANAN_PESANAN (
  -- Membuat kolom 'id_pesanan' sebagai Foreign Key ke PESANAN sekaligus anggota pertama Composite PK
  id_pesanan    INT UNSIGNED NOT NULL,
  -- Membuat kolom 'id_layanan' sebagai Foreign Key ke LAYANAN sekaligus anggota kedua Composite PK
  id_layanan    INT UNSIGNED NOT NULL,
  -- Membuat kolom 'biaya_layanan' untuk menyimpan salinan (snapshot) tarif jasa saat transaksi berlangsung
  biaya_layanan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Menetapkan gabungan (id_pesanan, id_layanan) sebagai Composite Primary Key agar 1 jasa tidak ganda di 1 order
  PRIMARY KEY (id_pesanan, id_layanan),
  -- Membuat indeks 'idx_dlp_layanan' untuk mempercepat laporan frekuensi layanan yang paling banyak dipesan
  KEY idx_dlp_layanan (id_layanan),
  -- Mendefinisikan Foreign Key 'fk_dlp_pesanan' pada kolom 'id_pesanan'
  CONSTRAINT fk_dlp_pesanan FOREIGN KEY (id_pesanan)
    -- Merujuk ke PESANAN(id_pesanan); CASCADE otomatis menghapus detail jasa jika pesanan induk dihapus
    REFERENCES PESANAN (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
  -- Mendefinisikan Foreign Key 'fk_dlp_layanan' pada kolom 'id_layanan'
  CONSTRAINT fk_dlp_layanan FOREIGN KEY (id_layanan)
    -- Merujuk ke LAYANAN(id_layanan); RESTRICT melarang penghapusan master jasa yang pernah dipesan
    REFERENCES LAYANAN (id_layanan) ON DELETE RESTRICT ON UPDATE CASCADE
-- Menutup definisi tabel DETAIL_LAYANAN_PESANAN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel junction 'DETAIL_SPAREPART' (memecah relasi M:N PESANAN <-> SPAREPART)
CREATE TABLE DETAIL_SPAREPART (
  -- Membuat kolom 'id_pesanan' sebagai Foreign Key ke PESANAN sekaligus anggota pertama Composite PK
  id_pesanan   INT UNSIGNED NOT NULL,
  -- Membuat kolom 'id_sparepart' sebagai Foreign Key ke SPAREPART sekaligus anggota kedua Composite PK
  id_sparepart INT UNSIGNED NOT NULL,
  -- Membuat kolom 'jumlah' (default 1) untuk mencatat banyaknya unit sparepart yang dibeli pada pesanan ini
  jumlah       INT NOT NULL DEFAULT 1,
  -- Membuat kolom 'harga_satuan' untuk menyimpan salinan (snapshot) harga jual satuan saat transaksi terjadi
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Membuat kolom 'subtotal' untuk menyimpan hasil perkalian jumlah * harga_satuan pada item tersebut
  subtotal     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Menetapkan gabungan (id_pesanan, id_sparepart) sebagai Composite Primary Key agar 1 part tidak ganda di 1 order
  PRIMARY KEY (id_pesanan, id_sparepart),
  -- Membuat indeks 'idx_ds_sparepart' untuk mempercepat rekapitulasi penjualan per jenis suku cadang
  KEY idx_ds_sparepart (id_sparepart),
  -- Menambahkan validasi 'chk_ds_jumlah' untuk memastikan kuantitas pembelian minimal 1 unit (> 0)
  CONSTRAINT chk_ds_jumlah CHECK (jumlah > 0),
  -- Mendefinisikan Foreign Key 'fk_ds_pesanan' pada kolom 'id_pesanan'
  CONSTRAINT fk_ds_pesanan FOREIGN KEY (id_pesanan)
    -- Merujuk ke PESANAN(id_pesanan); CASCADE otomatis menghapus detail sparepart jika pesanan induk dihapus
    REFERENCES PESANAN (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
  -- Mendefinisikan Foreign Key 'fk_ds_sparepart' pada kolom 'id_sparepart'
  CONSTRAINT fk_ds_sparepart FOREIGN KEY (id_sparepart)
    -- Merujuk ke SPAREPART(id_sparepart); RESTRICT mencegah hapus barang master yang sudah pernah terjual
    REFERENCES SPAREPART (id_sparepart) ON DELETE RESTRICT ON UPDATE CASCADE
-- Menutup definisi tabel DETAIL_SPAREPART dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;

-- Memulai pembuatan tabel entitas lemah 'PEMBAYARAN' (relasi 1:1 dengan PESANAN)
CREATE TABLE PEMBAYARAN (
  -- Membuat kolom 'id_bayar' bertipe angka bulat positif yang bertambah otomatis sebagai ID bukti pembayaran
  id_bayar    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Membuat kolom 'id_pesanan' (wajib diisi) sebagai penghubung transaksi pembayaran ke PESANAN
  id_pesanan  INT UNSIGNED NOT NULL,
  -- Membuat kolom 'metode' dengan 4 pilihan saluran pembayaran yang tersedia di sistem
  metode      ENUM('tunai', 'transfer_bank', 'qris', 'e_wallet') NOT NULL,
  -- Membuat kolom 'total' bertipe DECIMAL(12,2) untuk menyimpan nominal akhir yang dibayarkan pelanggan
  total       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  -- Membuat kolom 'status' dengan 5 status verifikasi pembayaran (awal dibuat otomatis 'belum_bayar')
  status      ENUM('belum_bayar', 'menunggu_verifikasi', 'lunas', 'gagal', 'refund')
              NOT NULL DEFAULT 'belum_bayar',
  -- Membuat kolom 'waktu_bayar' (boleh NULL selama belum lunas) untuk mencatat waktu pelunasan dikonfirmasi
  waktu_bayar DATETIME NULL,
  -- Menetapkan kolom 'id_bayar' sebagai kunci utama (Primary Key) tabel PEMBAYARAN
  PRIMARY KEY (id_bayar),
  -- Menetapkan indeks unik pada 'id_pesanan' untuk menjamin relasi 1:1 (1 pesanan hanya punya 1 data pembayaran)
  UNIQUE KEY uk_pembayaran_pesanan (id_pesanan),
  -- Mendefinisikan Foreign Key 'fk_pembayaran_pesanan' pada kolom 'id_pesanan'
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan)
    -- Merujuk ke PESANAN(id_pesanan); RESTRICT melarang penghapusan pesanan yang sudah punya catatan tagihan
    REFERENCES PESANAN (id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE
-- Menutup definisi tabel PEMBAYARAN dengan mesin penyimpanan InnoDB
) ENGINE=InnoDB;


-- ============================================================================
-- BAGIAN 2: TRIGGER OTOMATISASI STOK & KALKULASI BIAYA
-- ============================================================================

-- Mengubah tanda akhir perintah SQL dari ';' menjadi '//' agar blok kode Trigger tidak terpotong saat dieksekusi
DELIMITER //

-- Membuat Trigger 'trg_after_insert_detail_sparepart' untuk otomatisasi saat item sparepart ditambahkan
CREATE TRIGGER trg_after_insert_detail_sparepart
-- Menentukan waktu eksekusi Trigger: berjalan tepat SETELAH baris baru berhasil masuk ke DETAIL_SPAREPART
AFTER INSERT ON DETAIL_SPAREPART
-- Menentukan cakupan eksekusi: dijalankan satu kali untuk setiap baris item yang dimasukkan
FOR EACH ROW
-- Memulai blok logika pemrograman di dalam Trigger
BEGIN
  -- Memperbarui tabel master SPAREPART
  UPDATE SPAREPART
  -- Mengurangi nilai kolom 'stok' saat ini sebesar kuantitas barang baru yang dibeli (NEW.jumlah)
  SET stok = stok - NEW.jumlah
  -- Membatasi pengurangan stok hanya pada baris barang yang memiliki ID sama dengan NEW.id_sparepart
  WHERE id_sparepart = NEW.id_sparepart;

  -- Memperbarui tabel induk PESANAN agar total estimasi biaya selalu sinkron
  UPDATE PESANAN
  -- Mengisi kolom 'estimasi_biaya' dengan hasil penjumlahan total biaya jasa ditambah total biaya sparepart
  SET estimasi_biaya = (
    -- Mengambil jumlah seluruh 'biaya_layanan' pada pesanan ini (diubah jadi 0 jika hasilnya NULL)
    SELECT COALESCE(SUM(biaya_layanan), 0)
    -- Mengambil sumber data penjumlahan jasa dari tabel DETAIL_LAYANAN_PESANAN
    FROM DETAIL_LAYANAN_PESANAN
    -- Memfilter penjumlahan jasa khusus untuk nomor pesanan yang baru ditambahkan sparepart (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  -- Menambahkan total biaya jasa di atas dengan total biaya sparepart di bawah ini
  ) + (
    -- Mengambil jumlah seluruh 'subtotal' sparepart pada pesanan ini (diubah jadi 0 jika hasilnya NULL)
    SELECT COALESCE(SUM(subtotal), 0)
    -- Mengambil sumber data penjumlahan sparepart dari tabel DETAIL_SPAREPART
    FROM DETAIL_SPAREPART
    -- Memfilter penjumlahan sparepart khusus untuk nomor pesanan yang sama (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  )
  -- Membatasi pembaruan estimasi_biaya hanya pada baris transaksi milik NEW.id_pesanan
  WHERE id_pesanan = NEW.id_pesanan;
-- Menutup blok logika Trigger 1 dan mengakhirinya dengan delimiter '//'
END//

-- Membuat Trigger 'trg_after_update_detail_sparepart' untuk menyesuaikan stok & biaya saat jumlah item direvisi
CREATE TRIGGER trg_after_update_detail_sparepart
-- Menentukan waktu eksekusi Trigger: berjalan tepat SETELAH data pada DETAIL_SPAREPART diperbarui (UPDATE)
AFTER UPDATE ON DETAIL_SPAREPART
-- Menentukan cakupan eksekusi: dijalankan satu kali untuk setiap baris item yang diubah
FOR EACH ROW
-- Memulai blok logika pemrograman di dalam Trigger
BEGIN
  -- Memperbarui tabel master SPAREPART
  UPDATE SPAREPART
  -- Mengembalikan dulu jumlah pembelian lama (OLD.jumlah), lalu menguranginya dengan jumlah pembelian baru (NEW.jumlah)
  SET stok = stok + OLD.jumlah - NEW.jumlah
  -- Membatasi penyesuaian stok hanya pada baris barang yang memiliki ID sama dengan NEW.id_sparepart
  WHERE id_sparepart = NEW.id_sparepart;

  -- Memperbarui tabel induk PESANAN agar estimasi biaya mengikuti revisi terbaru
  UPDATE PESANAN
  -- Mengisi kolom 'estimasi_biaya' dengan penjumlahan ulang total biaya jasa dan total biaya sparepart
  SET estimasi_biaya = (
    -- Menghitung total biaya jasa terkini pada pesanan tersebut (0 jika tanpa jasa)
    SELECT COALESCE(SUM(biaya_layanan), 0)
    -- Mengambil data dari tabel DETAIL_LAYANAN_PESANAN
    FROM DETAIL_LAYANAN_PESANAN
    -- Memfilter berdasarkan ID pesanan yang sedang diperbarui (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  -- Menjumlahkan hasil total jasa dengan hasil total sparepart
  ) + (
    -- Menghitung total subtotal sparepart terkini setelah revisi jumlah (0 jika kosong)
    SELECT COALESCE(SUM(subtotal), 0)
    -- Mengambil data dari tabel DETAIL_SPAREPART
    FROM DETAIL_SPAREPART
    -- Memfilter berdasarkan ID pesanan yang sedang diperbarui (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  )
  -- Membatasi pembaruan estimasi_biaya hanya pada nomor pesanan yang direvisi (NEW.id_pesanan)
  WHERE id_pesanan = NEW.id_pesanan;
-- Menutup blok logika Trigger 2 dan mengakhirinya dengan delimiter '//'
END//

-- Membuat Trigger 'trg_after_delete_detail_sparepart' untuk mengembalikan stok & mengurangi biaya saat item dihapus
CREATE TRIGGER trg_after_delete_detail_sparepart
-- Menentukan waktu eksekusi Trigger: berjalan tepat SETELAH baris item dihapus (DELETE) dari DETAIL_SPAREPART
AFTER DELETE ON DETAIL_SPAREPART
-- Menentukan cakupan eksekusi: dijalankan satu kali untuk setiap baris item yang dihapus
FOR EACH ROW
-- Memulai blok logika pemrograman di dalam Trigger
BEGIN
  -- Memperbarui tabel master SPAREPART
  UPDATE SPAREPART
  -- Menambahkan kembali jumlah barang yang batal dibeli (OLD.jumlah) ke dalam stok tersedia
  SET stok = stok + OLD.jumlah
  -- Membatasi pengembalian stok hanya pada ID barang yang baru saja dihapus (OLD.id_sparepart)
  WHERE id_sparepart = OLD.id_sparepart;

  -- Memperbarui tabel induk PESANAN setelah item sparepart dihapus
  UPDATE PESANAN
  -- Menghitung ulang sisa estimasi_biaya dari total jasa ditambah sisa sparepart yang masih ada
  SET estimasi_biaya = (
    -- Menghitung total biaya jasa yang tersisa pada pesanan tersebut (0 jika tanpa jasa)
    SELECT COALESCE(SUM(biaya_layanan), 0)
    -- Mengambil data dari tabel DETAIL_LAYANAN_PESANAN
    FROM DETAIL_LAYANAN_PESANAN
    -- Menggunakan OLD.id_pesanan karena variabel NEW tidak tersedia pada operasi DELETE
    WHERE id_pesanan = OLD.id_pesanan
  -- Menjumlahkan total jasa dengan sisa subtotal sparepart
  ) + (
    -- Menghitung total subtotal sparepart yang tersisa setelah penghapusan (0 jika sudah habis)
    SELECT COALESCE(SUM(subtotal), 0)
    -- Mengambil data dari tabel DETAIL_SPAREPART
    FROM DETAIL_SPAREPART
    -- Memfilter berdasarkan ID pesanan dari baris yang dihapus (OLD.id_pesanan)
    WHERE id_pesanan = OLD.id_pesanan
  )
  -- Membatasi pembaruan estimasi_biaya hanya pada nomor pesanan terkait (OLD.id_pesanan)
  WHERE id_pesanan = OLD.id_pesanan;
-- Menutup blok logika Trigger 3 dan mengakhirinya dengan delimiter '//'
END//

-- Membuat Trigger 'trg_after_insert_detail_layanan' untuk menghitung ulang biaya saat jasa baru ditambahkan
CREATE TRIGGER trg_after_insert_detail_layanan
-- Menentukan waktu eksekusi Trigger: berjalan tepat SETELAH layanan baru dimasukkan ke DETAIL_LAYANAN_PESANAN
AFTER INSERT ON DETAIL_LAYANAN_PESANAN
-- Menentukan cakupan eksekusi: dijalankan satu kali untuk setiap baris layanan yang ditambahkan
FOR EACH ROW
-- Memulai blok logika pemrograman di dalam Trigger
BEGIN
  -- Memperbarui tabel induk PESANAN
  UPDATE PESANAN
  -- Mengisi kolom 'estimasi_biaya' dengan total seluruh jasa ditambah total seluruh sparepart
  SET estimasi_biaya = (
    -- Menjumlahkan seluruh 'biaya_layanan' pada pesanan ini termasuk layanan yang baru masuk
    SELECT COALESCE(SUM(biaya_layanan), 0)
    -- Mengambil data dari tabel DETAIL_LAYANAN_PESANAN
    FROM DETAIL_LAYANAN_PESANAN
    -- Memfilter berdasarkan ID pesanan dari layanan yang baru ditambahkan (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  -- Menambahkan total biaya jasa dengan total biaya sparepart
  ) + (
    -- Menjumlahkan seluruh 'subtotal' sparepart pada pesanan ini (bernilai 0 jika belum ada sparepart)
    SELECT COALESCE(SUM(subtotal), 0)
    -- Mengambil data dari tabel DETAIL_SPAREPART
    FROM DETAIL_SPAREPART
    -- Memfilter berdasarkan ID pesanan yang sama (NEW.id_pesanan)
    WHERE id_pesanan = NEW.id_pesanan
  )
  -- Membatasi pembaruan estimasi_biaya hanya pada nomor pesanan terkait (NEW.id_pesanan)
  WHERE id_pesanan = NEW.id_pesanan;
-- Menutup blok logika Trigger 4 dan mengakhirinya dengan delimiter '//'
END//

-- Membuat Trigger 'trg_after_delete_detail_layanan' untuk menghitung ulang biaya saat salah satu jasa dihapus
CREATE TRIGGER trg_after_delete_detail_layanan
-- Menentukan waktu eksekusi Trigger: berjalan tepat SETELAH baris layanan dihapus dari DETAIL_LAYANAN_PESANAN
AFTER DELETE ON DETAIL_LAYANAN_PESANAN
-- Menentukan cakupan eksekusi: dijalankan satu kali untuk setiap baris layanan yang dihapus
FOR EACH ROW
-- Memulai blok logika pemrograman di dalam Trigger
BEGIN
  -- Memperbarui tabel induk PESANAN
  UPDATE PESANAN
  -- Menghitung ulang sisa estimasi_biaya setelah salah satu layanan jasa dihapus
  SET estimasi_biaya = (
    -- Menjumlahkan sisa 'biaya_layanan' yang masih terdaftar pada pesanan tersebut (0 jika habis)
    SELECT COALESCE(SUM(biaya_layanan), 0)
    -- Mengambil data dari tabel DETAIL_LAYANAN_PESANAN
    FROM DETAIL_LAYANAN_PESANAN
    -- Memfilter berdasarkan ID pesanan dari layanan yang dihapus (OLD.id_pesanan)
    WHERE id_pesanan = OLD.id_pesanan
  -- Menambahkan sisa biaya jasa dengan total biaya sparepart
  ) + (
    -- Menjumlahkan seluruh 'subtotal' sparepart pada pesanan tersebut (0 jika tanpa sparepart)
    SELECT COALESCE(SUM(subtotal), 0)
    -- Mengambil data dari tabel DETAIL_SPAREPART
    FROM DETAIL_SPAREPART
    -- Memfilter berdasarkan ID pesanan yang sama (OLD.id_pesanan)
    WHERE id_pesanan = OLD.id_pesanan
  )
  -- Membatasi pembaruan estimasi_biaya hanya pada nomor pesanan terkait (OLD.id_pesanan)
  WHERE id_pesanan = OLD.id_pesanan;
-- Menutup blok logika Trigger 5 dan mengakhirinya dengan delimiter '//'
END//

-- Mengembalikan karakter penutup perintah SQL ke standar titik koma (;)
DELIMITER ;


-- ============================================================================
-- BAGIAN 3: VIEW RINGKASAN PESANAN (KLASIFIKASI OTOMATIS 3 SKENARIO)
-- ============================================================================

-- Membuat tabel virtual (View) bernama 'v_ringkasan_pesanan' agar aplikasi dapat langsung membaca laporan terpadu
CREATE VIEW v_ringkasan_pesanan AS
-- Memulai pemilihan daftar kolom yang akan ditampilkan oleh View
SELECT 
  -- Menampilkan nomor unik transaksi pesanan dari tabel PESANAN
  p.id_pesanan,
  -- Menampilkan nama lengkap pelanggan dari tabel USERS yang terhubung dengan PELANGGAN
  u_plg.nama AS nama_pelanggan,
  -- Menampilkan nomor plat motor; jika bernilai NULL (beli sparepart saja), diganti teks 'Tanpa Unit Motor'
  COALESCE(m.plat_nomor, 'Tanpa Unit Motor') AS plat_nomor,
  -- Menampilkan nama bengkel mitra; jika bernilai NULL (belum diterima mitra), diganti teks 'Belum Ditentukan'
  COALESCE(mb.nama_bengkel, 'Belum Ditentukan') AS nama_bengkel,
  -- Menampilkan nama mekanik; jika bernilai NULL (belum ditugaskan / beli part saja), diganti teks 'Tanpa Mekanik'
  COALESCE(u_mek.nama, 'Tanpa Mekanik') AS nama_mekanik,
  -- Menghitung banyaknya jenis layanan unik (DISTINCT mencegah hitungan ganda akibat hasil JOIN dua tabel detail)
  COUNT(DISTINCT dl.id_layanan) AS jumlah_item_jasa,
  -- Menghitung banyaknya jenis suku cadang unik yang dibeli pada pesanan ini
  COUNT(DISTINCT ds.id_sparepart) AS jumlah_item_sparepart,
  -- Menampilkan akumulasi biaya jasa dari subquery 'jasa_agg' (otomatis 0.00 jika transaksi tanpa jasa)
  COALESCE(jasa_agg.total_jasa, 0.00) AS total_biaya_jasa,
  -- Menampilkan akumulasi biaya sparepart dari subquery 'part_agg' (otomatis 0.00 jika transaksi tanpa sparepart)
  COALESCE(part_agg.total_sparepart, 0.00) AS total_biaya_sparepart,
  -- Menjumlahkan total biaya jasa dan total biaya sparepart menjadi nilai tagihan akhir (grand_total)
  (COALESCE(jasa_agg.total_jasa, 0.00) + COALESCE(part_agg.total_sparepart, 0.00)) AS grand_total,
  -- Memulai logika percabangan CASE untuk memberi label kategori transaksi secara otomatis
  CASE 
    -- Skenario 1: Terdeteksi memiliki item jasa (> 0) DAN memiliki item sparepart (> 0)
    WHEN COUNT(DISTINCT dl.id_layanan) > 0 AND COUNT(DISTINCT ds.id_sparepart) > 0 THEN 'Jasa + Sparepart'
    -- Skenario 2: Terdeteksi memiliki item jasa (> 0) TETAPI tabel sparepart kosong (= 0)
    WHEN COUNT(DISTINCT dl.id_layanan) > 0 AND COUNT(DISTINCT ds.id_sparepart) = 0 THEN 'Hanya Jasa'
    -- Skenario 3: Tabel jasa kosong (= 0) TETAPI terdeteksi memiliki item sparepart (> 0)
    WHEN COUNT(DISTINCT dl.id_layanan) = 0 AND COUNT(DISTINCT ds.id_sparepart) > 0 THEN 'Hanya Sparepart'
    -- Kondisi awal: Pesanan baru dibuat di header tetapi belum ada rincian jasa maupun sparepart yang diinput
    ELSE 'Draft / Belum Ada Item'
  -- Menutup blok logika CASE dan memberi nama alias kolom hasil sebagai 'kategori_transaksi'
  END AS kategori_transaksi,
  -- Menampilkan status progres pengerjaan pesanan saat ini dari tabel PESANAN
  p.status AS status_pesanan,
  -- Menampilkan tanggal & jam jadwal servis (bernilai NULL jika pembelian barang langsung)
  p.jadwal,
  -- Menampilkan stempel waktu kapan transaksi pesanan tersebut dibuat
  p.created_at
-- Menjadikan tabel PESANAN (dengan alias 'p') sebagai sumber data utama
FROM PESANAN p
-- Menggabungkan PESANAN dengan PELANGGAN menggunakan INNER JOIN karena setiap pesanan wajib punya pelanggan
INNER JOIN PELANGGAN pl ON p.id_pelanggan = pl.id_pelanggan
-- Menggabungkan PELANGGAN dengan USERS (alias 'u_plg') untuk mengambil nama pelanggan
INNER JOIN USERS u_plg ON pl.id_user = u_plg.id_user
-- Menggunakan LEFT JOIN ke MOTOR agar pesanan tanpa unit motor (beli sparepart saja) tetap tampil
LEFT JOIN MOTOR m ON p.id_motor = m.id_motor
-- Menggunakan LEFT JOIN ke MITRA_BENGKEL agar pesanan yang belum memiliki mitra tetap tampil
LEFT JOIN MITRA_BENGKEL mb ON p.id_mitra = mb.id_mitra
-- Menggunakan LEFT JOIN ke MEKANIK agar pesanan tanpa penugasan mekanik tetap tampil
LEFT JOIN MEKANIK mek ON p.id_mekanik = mek.id_mekanik
-- Menggunakan LEFT JOIN ke USERS (alias 'u_mek') untuk mengambil nama mekanik apabila mekanik sudah ditugaskan
LEFT JOIN USERS u_mek ON mek.id_user = u_mek.id_user
-- Menggunakan LEFT JOIN ke DETAIL_LAYANAN_PESANAN untuk mengecek keberadaan item jasa
LEFT JOIN DETAIL_LAYANAN_PESANAN dl ON p.id_pesanan = dl.id_pesanan
-- Menggunakan LEFT JOIN ke DETAIL_SPAREPART untuk mengecek keberadaan item sparepart
LEFT JOIN DETAIL_SPAREPART ds ON p.id_pesanan = ds.id_pesanan
-- Memulai LEFT JOIN ke subquery (tabel turunan) untuk menghitung total biaya jasa per pesanan secara terpisah
LEFT JOIN (
  -- Memilih ID pesanan dan menjumlahkan seluruh kolom biaya_layanan
  SELECT id_pesanan, SUM(biaya_layanan) AS total_jasa
  -- Mengambil data mentah dari tabel DETAIL_LAYANAN_PESANAN
  FROM DETAIL_LAYANAN_PESANAN
  -- Mengelompokkan hasil penjumlahan biaya jasa berdasarkan masing-masing ID pesanan
  GROUP BY id_pesanan
-- Menutup subquery dan memberinya nama alias 'jasa_agg' lalu mencocokkannya dengan PESANAN.id_pesanan
) jasa_agg ON p.id_pesanan = jasa_agg.id_pesanan
-- Memulai LEFT JOIN ke subquery kedua untuk menghitung total biaya sparepart per pesanan secara terpisah
LEFT JOIN (
  -- Memilih ID pesanan dan menjumlahkan seluruh kolom subtotal sparepart
  SELECT id_pesanan, SUM(subtotal) AS total_sparepart
  -- Mengambil data mentah dari tabel DETAIL_SPAREPART
  FROM DETAIL_SPAREPART
  -- Mengelompokkan hasil penjumlahan subtotal sparepart berdasarkan masing-masing ID pesanan
  GROUP BY id_pesanan
-- Menutup subquery kedua dan memberinya nama alias 'part_agg' lalu mencocokkannya dengan PESANAN.id_pesanan
) part_agg ON p.id_pesanan = part_agg.id_pesanan
-- Mengelompokkan seluruh hasil SELECT berdasarkan kolom non-agregat agar fungsi COUNT berjalan per satu baris pesanan
GROUP BY 
  p.id_pesanan, u_plg.nama, m.plat_nomor, mb.nama_bengkel, u_mek.nama,
  jasa_agg.total_jasa, part_agg.total_sparepart, p.status, p.jadwal, p.created_at;