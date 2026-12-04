# Servisku — Sistem Layanan Servis Motor Panggilan & Darurat Jalan

**Servisku** adalah aplikasi web untuk pemesanan jasa servis motor ke rumah (*home service*), layanan darurat di jalan (seperti antar BBM darurat, tambal ban, atau jumper aki), serta pembelian suku cadang (*sparepart*). Aplikasi ini menghubungkan **Pelanggan**, **Mitra Bengkel / Admin**, dan **Mekanik** dalam satu alur pemesanan dan penjadwalan yang terintegrasi.

---

## Fitur Utama

* **3 Skenario Pemesanan Fleksibel**
  * **Hanya Jasa:** Pemesanan layanan servis rutin, perbaikan berat, atau panggilan darurat di lokasi pelanggan.
  * **Jasa + Sparepart:** Pengerjaan servis sekaligus penggantian suku cadang dengan kalkulasi total biaya otomatis.
  * **Hanya Sparepart:** Pembelian suku cadang langsung tanpa perlu menjadwalkan mekanik atau unit motor.
* **Manajemen Pengguna & Hak Akses (3 Peran)**
  * **Pelanggan:** Mengelola data motor pribadi, membuat pesanan servis/sparepart, memantau status pengerjaan, dan melihat riwayat transaksi serta tagihan.
  * **Mekanik:** Melihat daftar tugas servis yang masuk, memperbarui status perjalanan dan pengerjaan di lapangan, serta mencatat hasil servis.
  * **Admin:** Mengelola data mitra bengkel, katalog layanan jasa, stok suku cadang, memverifikasi pesanan masuk, menugaskan mekanik, serta memantau pembayaran.
* **Otomatisasi Biaya & Stok**
  * Total estimasi biaya pesanan dihitung otomatis setiap kali item layanan atau suku cadang ditambahkan, diubah, maupun dihapus.
  * Stok suku cadang berkurang otomatis saat dipesan dan kembali bertambah jika item pesanan dibatalkan.

---

## Alur Singkat Penggunaan

1. **Pendaftaran & Masuk:** Pengguna mendaftar sebagai Pelanggan atau Mekanik (atau masuk menggunakan akun yang tersedia).
2. **Pembuatan Pesanan:** Pelanggan memilih motor, keluhan, lokasi pengerjaan, jadwal, serta layanan atau suku cadang yang dibutuhkan.
3. **Penugasan Mekanik:** Admin menerima pesanan masuk dan menunjuk mekanik yang sedang tersedia dari mitra bengkel aktif.
4. **Pengerjaan & Penyelesaian:** Mekanik memperbarui status dari menuju lokasi, dikerjakan, hingga selesai disertai catatan pengerjaan, lalu transaksi diselesaikan pada tahap pembayaran.

---

## Kebutuhan Sistem & Cara Menjalankan Lokal

### Kebutuhan Lingkungan
* Web Server & PHP 8.0 ke atas (misalnya **XAMPP** / **Laragon**) dengan ekstensi `pdo_mysql` aktif.
* Database **MySQL** / **MariaDB** serta **phpMyAdmin**.

### Langkah Instalasi
1. **Salin Folder Proyek**
   Letakkan folder proyek ke dalam direktori web server lokal (misalnya `C:\xampp\htdocs\sistem-servis-penjadwalan-bengkel`).
2. **Siapkan Database**
   * Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Impor file `query/database/database.sql` untuk membuat database `db_bengkel_motor` beserta seluruh tabel, *trigger*, dan *view*.
   * Impor file `query/database/seeder.sql` untuk mengisi data awal akun uji coba, katalog layanan, suku cadang, dan contoh transaksi.
3. **Sesuaikan Konfigurasi**
   * Periksa `config/database.php` dan pastikan host, nama database (`db_bengkel_motor`), username, dan password MySQL sesuai dengan pengaturan lokal Anda.
   * Periksa `config/app.php` dan pastikan `BASE_URL` mengarah ke folder `public` proyek Anda (contoh: `http://localhost/sistem-servis-penjadwalan-bengkel/public`).
4. **Jalankan Aplikasi**
   Buka browser dan akses `http://localhost/sistem-servis-penjadwalan-bengkel/public`.

---

## Akun Uji Coba Bawaan (`seeder.sql`)

Seluruh akun uji coba di bawah ini menggunakan kata sandi default: **`12345678`**

| Peran | Nama | Email |
| :--- | :--- | :--- |
| **Admin** | Admin Servisku | `admin@servisku.id` |
| **Pelanggan** | Budi Santoso | `budi@gmail.com` |
| **Pelanggan** | Siti Aminah | `siti@gmail.com` |
| **Mekanik** | Rizky Pratama | `rizky.mekanik@servisku.id` |
| **Mekanik** | Dedi Kurniawan | `dedi.mekanik@servisku.id` |

---

## Struktur Direktori Proyek

```text
sistem-servis-penjadwalan-bengkel/
├── config/           # Pengaturan koneksi database dan konstanta aplikasi (BASE_URL)
├── controllers/      # Pengatur alur permintaan pengguna (Auth, Pelanggan, Mekanik, Admin, dll.)
├── helpers/          # Fungsi bantuan autentikasi dan sesi
├── models/           # Pengelolaan query dan transaksi data ke database
├── public/           # Titik masuk utama aplikasi (index.php, .htaccess, dan aset CSS/JS)
├── query/database/   # Skrip struktur database (database.sql) dan data awal (seeder.sql)
└── views/            # Antarmuka halaman web untuk setiap peran pengguna
```

---

## Tim Development (06)

<table>
  <tr>
    <td align="center">
      <a href="https://github.com/fishnugget16">
        <img src="https://github.com/fishnugget16.png?size=100" width="80px;" alt="Federico Josephan"/><br />
        <sub><b>Federico Josephan</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/Nacht-Ctrl">
        <img src="https://github.com/Nacht-Ctrl.png?size=100" width="80px;" alt="Raditya Yudhistira Halim"/><br />
        <sub><b>Raditya Yudhistira Halim</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/Yukowski-hue">
        <img src="https://github.com/Yukowski-hue.png?size=100" width="80px;" alt="Gershon Yukowski"/><br />
        <sub><b>Gershon Yukowski</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/richard422025024-afk">
        <img src="https://github.com/richard422025024-afk.png?size=100" width="80px;" alt="Richard Daniel Tambunan"/><br />
        <sub><b>Richard Daniel Tambunan</b></sub>
      </a>
    </td>
    <td align="center">
      <a href="https://github.com/KevinUkrida">
        <img src="https://github.com/KevinUkrida.png?size=100" width="80px;" alt="Kevin Sutanto"/><br />
        <sub><b>Kevin Sutanto</b></sub>
      </a>
    </td>
  </tr>
</table>