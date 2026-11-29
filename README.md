# Dokumentasi Teknis Database — Servisku (`db_bengkel_motor`)

Dokumen ini merupakan panduan teknis resmi untuk struktur basis data relasional aplikasi **Servisku** (Layanan Bengkel Motor Panggilan & Penjualan Suku Cadang). Dokumentasi ini disusun untuk memudahkan tim *Backend*, *Frontend*, dan *Quality Assurance* dalam memahami arsitektur tabel, relasi antar entitas, aturan bisnis otomatis (*Triggers* & *Views*), serta standar *query* saat proses pengembangan berlangsung.

---

## 1. Spesifikasi Lingkungan & Standar Teknis

* **Nama Database:** `db_bengkel_motor`
* **DBMS yang Didukung:** MySQL 8.0+ / MariaDB 10.3+ (Kompatibel dengan phpMyAdmin, Laragon, XAMPP, dan Docker)
* **Storage Engine:** `InnoDB` (Wajib untuk mendukung transaksi ACID, *Row-Level Locking*, dan *Foreign Key Constraints*)
* **Character Set & Collation:** `utf8mb4` / `utf8mb4_unicode_ci` (Mendukung seluruh karakter Unicode, simbol teknis, dan pencarian *case-insensitive*)
* **Standar Normalisasi:** Bentuk Normal Ketiga (*Third Normal Form / 3NF*) untuk menghindari redundansi data dan anomali pembaruan.

---

## 2. Arsitektur Konseptual & Pola Relasi

Skema database ini dirancang dengan empat pola arsitektur utama:

### A. Pola *Super-Type / Sub-Type* (Autentikasi Terpusat)
Seluruh aktor sistem (`Pelanggan`, `Admin`, `Mekanik`) melakukan *login* melalui satu tabel induk yaitu `USERS`. Kolom `role` pada tabel `USERS` bertindak sebagai penentu ke tabel profil anak mana akun tersebut terhubung secara **1:1 (One-to-One)** melalui batasan `UNIQUE KEY` pada `id_user`:
* `USERS` (1) $\leftrightarrow$ (1) `PELANGGAN`
* `USERS` (1) $\leftrightarrow$ (1) `ADMIN`
* `USERS` (1) $\leftrightarrow$ (1) `MEKANIK`

### B. Pola *Catalog & Master Data*
Data referensi dipisahkan dari data transaksi agar perubahan harga atau stok di masa depan tidak merusak catatan riwayat transaksi lama:
* `MOTOR`: Daftar kendaraan milik pelanggan (`PELANGGAN` 1 : M `MOTOR`).
* `LAYANAN`: Katalog jasa servis beserta tarif dasar standar.
* `SPAREPART`: Katalog suku cadang beserta jumlah stok fisik dan harga jual satuan.

### C. Pola Transaksi Fleksibel (3 Skenario Bisnis dalam 1 Struktur)
Tabel `PESANAN` berfungsi sebagai *header* transaksi yang dirancang agar mampu menampung **tiga skenario bisnis sekaligus** tanpa perlu membuat tabel terpisah maupun kolom penanda redundan:

| Skenario Transaksi | Kolom Opsional di `PESANAN` | Isi `DETAIL_LAYANAN_PESANAN` | Isi `DETAIL_SPAREPART` |
| :--- | :--- | :--- | :--- |
| **1. Hanya Jasa** *(Servis rutin tanpa ganti part)* | `id_motor` wajib diisi, `jadwal` umumnya diisi | **Terisi** ($\ge 1$ baris) | **Kosong** ($0$ baris) |
| **2. Jasa + Sparepart** *(Servis sekaligus ganti part)* | `id_motor` wajib diisi, `jadwal` umumnya diisi | **Terisi** ($\ge 1$ baris) | **Terisi** ($\ge 1$ baris) |
| **3. Hanya Sparepart** *(Beli suku cadang saja)* | `id_motor`, `id_mekanik`, `keluhan`, `jadwal` boleh `NULL` | **Kosong** ($0$ baris) | **Terisi** ($\ge 1$ baris) |

### D. Resolusi *Many-to-Many* & *Weak Entity*
* Relasi *Many-to-Many* (M:N) antara `PESANAN` dengan `LAYANAN` dan `SPAREPART` dipecah menggunakan dua tabel penghubung (*Junction Tables*): `DETAIL_LAYANAN_PESANAN` dan `DETAIL_SPAREPART`. Keduanya menggunakan **Composite Primary Key** untuk mencegah duplikasi item yang sama dalam satu pesanan.
* `PEMBAYARAN` merupakan *Weak Entity* yang bergantung penuh pada `PESANAN` dengan relasi **1:1** (`UNIQUE KEY` pada `id_pesanan`).

---

## 3. Kamus Data (Data Dictionary) — 12 Tabel Utama

### 1. `USERS`
Menyimpan kredensial autentikasi tunggal untuk semua pengguna.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_user` | `BIGINT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik pengguna (kapasitas hingga ~18 quintillion). |
| `nama` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap pengguna. |
| `email` | `VARCHAR(150)` | `NOT NULL`, `UNIQUE` | Alamat email untuk login (indeks `uk_users_email`). |
| `password` | `VARCHAR(255)` | `NOT NULL` | Wajib diisi hasil *hash* (`bcrypt` / `Argon2`), dilarang *plain text*. |
| `role` | `ENUM(...)` | `NOT NULL` | Nilai: `'pelanggan'`, `'admin'`, `'mekanik'`. |
| `created_at` | `DATETIME` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pembuatan akun otomatis. |
| `updated_at` | `DATETIME` | `ON UPDATE CURRENT_TIMESTAMP` | Waktu pembaruan data akun terakhir otomatis. |

### 2. `PELANGGAN`
Menyimpan profil spesifik konsumen.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_pelanggan` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik pelanggan. |
| `id_user` | `BIGINT UNSIGNED` | `FK`, `UNIQUE`, `NOT NULL` | Merujuk ke `USERS.id_user` (`ON DELETE CASCADE`). |
| `no_hp` | `VARCHAR(20)` | `NOT NULL` | Nomor telepon/WhatsApp aktif (tipe string agar angka `0` depan aman). |
| `alamat_utama` | `TEXT` | `NULL` | Alamat domisili default pelanggan. |
| `status_member` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'reguler'` | Tingkatan member: `'reguler'`, `'silver'`, `'gold'`. |

### 3. `ADMIN`
Menyimpan profil staf pengelola internal sistem.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_admin` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik admin. |
| `id_user` | `BIGINT UNSIGNED` | `FK`, `UNIQUE`, `NOT NULL` | Merujuk ke `USERS.id_user` (`ON DELETE CASCADE`). |
| `jabatan` | `ENUM(...)` | `NOT NULL` | Nilai: `'super_admin'`, `'admin_mitra'`, `'cs_operasional'`, `'keuangan'`. |
| `shift_kerja` | `ENUM(...)` | `NOT NULL` | Nilai: `'pagi'`, `'siang'`, `'malam'`. |

### 4. `MITRA_BENGKEL`
Menyimpan data bengkel rekanan penyedia jasa dan suku cadang.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_mitra` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik bengkel mitra. |
| `id_admin` | `INT UNSIGNED` | `FK`, `NOT NULL` | Admin verifikator/pengelola (`ON DELETE RESTRICT`). |
| `nama_bengkel` | `VARCHAR(150)` | `NOT NULL` | Nama resmi bengkel mitra. |
| `area_cakupan` | `VARCHAR(150)` | `NOT NULL` | Wilayah cakupan layanan *home service*. |
| `jenis_armada` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'semua_jenis'` | Nilai: `'motor_matic'`, `'motor_sport'`, `'semua_jenis'`. |
| `status_aktif` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'aktif'` | Nilai: `'aktif'`, `'nonaktif'`, `'suspended'`. |
| `created_at` | `DATETIME` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pendaftaran bengkel mitra. |

### 5. `MEKANIK`
Menyimpan profil teknisi lapangan yang bernaung di bawah mitra bengkel.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_mekanik` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik mekanik. |
| `id_user` | `BIGINT UNSIGNED` | `FK`, `UNIQUE`, `NOT NULL` | Akun login mekanik (`ON DELETE CASCADE`). |
| `id_mitra` | `INT UNSIGNED` | `FK`, `NOT NULL` | Bengkel tempat mekanik bekerja (`ON DELETE RESTRICT`). |
| `spesialisasi` | `VARCHAR(100)` | `NULL` | Keahlian khusus (misal: `"Injeksi & CVT"`). |
| `no_hp` | `VARCHAR(20)` | `NOT NULL` | Nomor telepon lapangan mekanik. |
| `status_ketersediaan` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'tersedia'` | Nilai: `'tersedia'`, `'bertugas'`, `'nonaktif'`. |

### 6. `MOTOR`
Menyimpan unit kendaraan milik pelanggan (1 pelanggan dapat memiliki banyak motor).

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_motor` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik kendaraan. |
| `id_pelanggan` | `INT UNSIGNED` | `FK`, `NOT NULL` | Pemilik motor (`ON DELETE CASCADE`). |
| `merk_tipe` | `VARCHAR(100)` | `NOT NULL` | Merek dan tipe kendaraan (misal: `"Honda Vario 160"`). |
| `plat_nomor` | `VARCHAR(15)` | `NOT NULL`, `UNIQUE` | Nomor polisi kendaraan (indeks unik `uk_motor_plat`). |

### 7. `LAYANAN`
Master katalog jenis layanan jasa servis.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_layanan` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik layanan jasa. |
| `nama_layanan` | `VARCHAR(150)` | `NOT NULL` | Nama jasa servis. |
| `kategori` | `ENUM(...)` | `NOT NULL` | Nilai: `'perawatan_rutin'`, `'perbaikan_berat'`, `'emergency_call'`. |
| `tarif_dasar` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | Harga dasar standar dalam format desimal presisi. |

### 8. `SPAREPART`
Master katalog suku cadang dan manajemen stok fisik.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_sparepart` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID unik suku cadang. |
| `nama` | `VARCHAR(150)` | `NOT NULL` | Nama suku cadang. |
| `stok` | `INT` | `NOT NULL`, `DEFAULT 0`, `CHECK (stok >= 0)` | Jumlah stok tersedia; dilindungi `CHECK` agar tidak pernah minus. |
| `harga` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | Harga jual satuan saat ini. |
| `updated_at` | `DATETIME` | `ON UPDATE CURRENT_TIMESTAMP` | Waktu terakhir stok atau harga diperbarui. |

### 9. `PESANAN`
Tabel *header* transaksi utama.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_pesanan` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Nomor transaksi pesanan. |
| `id_pelanggan` | `INT UNSIGNED` | `FK`, `NOT NULL` | Pelanggan pembuat pesanan (`ON DELETE RESTRICT`). |
| `id_motor` | `INT UNSIGNED` | `FK`, `NULL` | Unit motor yang diservis (`NULL` jika hanya beli sparepart). |
| `id_mitra` | `INT UNSIGNED` | `FK`, `NULL` | Bengkel mitra penerima order (`ON DELETE SET NULL`). |
| `id_mekanik` | `INT UNSIGNED` | `FK`, `NULL` | Mekanik yang ditugaskan (`ON DELETE SET NULL`). |
| `keluhan` | `TEXT` | `NULL` | Deskripsi keluhan motor (`NULL` jika beli barang langsung). |
| `alamat` | `TEXT` | `NOT NULL` | Lokasi pengerjaan servis atau alamat pengiriman sparepart. |
| `jadwal` | `DATETIME` | `NULL` | Waktu janji servis (`NULL` jika transaksi *walk-in* tanpa booking). |
| `catatan_mekanik` | `TEXT` | `NULL` | Laporan hasil diagnosa dan pengerjaan dari mekanik. |
| `estimasi_biaya` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | **Diisi otomatis oleh Trigger** dari total jasa + sparepart. |
| `status` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'menunggu'` | Siklus: `'menunggu'`, `'diterima_mitra'`, `'mekanik_menuju'`, `'dikerjakan'`, `'selesai'`, `'dibatalkan'`. |
| `created_at` | `DATETIME` | `DEFAULT CURRENT_TIMESTAMP` | Waktu order masuk ke sistem. |
| `updated_at` | `DATETIME` | `ON UPDATE CURRENT_TIMESTAMP` | Waktu terakhir status atau biaya pesanan berubah. |

### 10. `DETAIL_LAYANAN_PESANAN`
Tabel *junction* rincian jasa per pesanan.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_pesanan` | `INT UNSIGNED` | `PK`, `FK`, `NOT NULL` | Merujuk ke `PESANAN.id_pesanan` (`ON DELETE CASCADE`). |
| `id_layanan` | `INT UNSIGNED` | `PK`, `FK`, `NOT NULL` | Merujuk ke `LAYANAN.id_layanan` (`ON DELETE RESTRICT`). |
| `biaya_layanan` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | *Snapshot* tarif jasa saat transaksi agar riwayat nota aman jika tarif naik. |

### 11. `DETAIL_SPAREPART`
Tabel *junction* rincian suku cadang per pesanan.

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_pesanan` | `INT UNSIGNED` | `PK`, `FK`, `NOT NULL` | Merujuk ke `PESANAN.id_pesanan` (`ON DELETE CASCADE`). |
| `id_sparepart` | `INT UNSIGNED` | `PK`, `FK`, `NOT NULL` | Merujuk ke `SPAREPART.id_sparepart` (`ON DELETE RESTRICT`). |
| `jumlah` | `INT` | `NOT NULL`, `DEFAULT 1`, `CHECK (jumlah > 0)` | Kuantitas unit yang dibeli (minimal 1). |
| `harga_satuan` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | *Snapshot* harga satuan saat transaksi berlangsung. |
| `subtotal` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | Hasil perkalian `jumlah * harga_satuan`. |

### 12. `PEMBAYARAN`
Tabel pelunasan tagihan (*Weak Entity* 1:1 dengan `PESANAN`).

| Kolom | Tipe Data | Constraint | Keterangan Teknis |
| :--- | :--- | :--- | :--- |
| `id_bayar` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | ID bukti pembayaran. |
| `id_pesanan` | `INT UNSIGNED` | `FK`, `UNIQUE`, `NOT NULL` | Merujuk ke `PESANAN.id_pesanan` (`ON DELETE RESTRICT`). |
| `metode` | `ENUM(...)` | `NOT NULL` | Nilai: `'tunai'`, `'transfer_bank'`, `'qris'`, `'e_wallet'`. |
| `total` | `DECIMAL(12,2)` | `NOT NULL`, `DEFAULT 0.00` | Nominal tagihan akhir yang dibayarkan. |
| `status` | `ENUM(...)` | `NOT NULL`, `DEFAULT 'belum_bayar'` | Nilai: `'belum_bayar'`, `'menunggu_verifikasi'`, `'lunas'`, `'gagal'`, `'refund'`. |
| `waktu_bayar` | `DATETIME` | `NULL` | Waktu pelunasan dikonfirmasi (`NULL` selama belum `'lunas'`). |

---

## 4. Otomatisasi Database (*Triggers* & *View*)

### A. Daftar 5 *Trigger* Otomatis
*Backend developer* **tidak perlu** menulis *query* `UPDATE SPAREPART SET stok = ...` atau menghitung ulang `estimasi_biaya` secara manual saat memanipulasi item pesanan, karena kelima *trigger* berikut sudah menanganinya secara atomik di level database:

1. **`trg_after_insert_detail_sparepart`** (`AFTER INSERT ON DETAIL_SPAREPART`)
   * Memotong `SPAREPART.stok` sebesar `NEW.jumlah`.
   * Menghitung ulang `PESANAN.estimasi_biaya` (`Total Jasa + Total Sparepart`).
   * *Proteksi Stok:* Jika `NEW.jumlah` melebihi stok tersedia, `CHECK (stok >= 0)` pada tabel `SPAREPART` otomatis membatalkan (`ROLLBACK`) transaksi `INSERT`.
2. **`trg_after_update_detail_sparepart`** (`AFTER UPDATE ON DETAIL_SPAREPART`)
   * Menyesuaikan selisih stok dengan rumus: `stok = stok + OLD.jumlah - NEW.jumlah`.
   * Memperbarui ulang `PESANAN.estimasi_biaya`.
3. **`trg_after_delete_detail_sparepart`** (`AFTER DELETE ON DETAIL_SPAREPART`)
   * Mengembalikan stok ke master `SPAREPART` sebesar `OLD.jumlah`.
   * Mengurangi `PESANAN.estimasi_biaya`.
4. **`trg_after_insert_detail_layanan`** (`AFTER INSERT ON DETAIL_LAYANAN_PESANAN`)
   * Menjumlahkan ulang `PESANAN.estimasi_biaya` saat layanan jasa baru ditambahkan.
5. **`trg_after_delete_detail_layanan`** (`AFTER DELETE ON DETAIL_LAYANAN_PESANAN`)
   * Menghitung ulang `PESANAN.estimasi_biaya` saat layanan jasa dihapus dari pesanan.

### B. *Database View* (`v_ringkasan_pesanan`)
View virtual ini menggabungkan `PESANAN` dengan `USERS`, `MOTOR`, `MITRA_BENGKEL`, `MEKANIK`, `DETAIL_LAYANAN_PESANAN`, dan `DETAIL_SPAREPART` menggunakan `LEFT JOIN` dan `COALESCE`.

* **Kegunaan Utama:** Menghasilkan kolom `kategori_transaksi` secara otomatis (`'Jasa + Sparepart'`, `'Hanya Jasa'`, `'Hanya Sparepart'`, atau `'Draft / Belum Ada Item'`) serta rincian `total_biaya_jasa`, `total_biaya_sparepart`, dan `grand_total` tanpa risiko penggandaan angka (*Cartesian product*).
* **Cara Pemanggilan:**
  ```sql
  SELECT * FROM v_ringkasan_pesanan WHERE status_pesanan = 'menunggu';