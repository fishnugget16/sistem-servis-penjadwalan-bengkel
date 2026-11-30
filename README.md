## Model (Layer Data)

Folder `models/` berisi seluruh logika akses database sistem servis penjadwalan bengkel motor. Semua query memakai **PDO + prepared statement** (aman dari SQL injection), dan operasi yang menyentuh lebih dari satu tabel dijalankan dalam **transaksi** sehingga data tidak setengah tersimpan.

### Struktur File

```
models/
├── BaseModel.php        # kelas induk: koneksi PDO + helper dasar
├── UserModel.php        # USERS, PELANGGAN, ADMIN, MEKANIK
├── PelangganModel.php   # PELANGGAN, MOTOR
└── PesananModel.php     # PESANAN, DETAIL_LAYANAN_PESANAN, DETAIL_SPAREPART
```

### Prasyarat Database

1. Import skema database (`db_bengkel_motor`).
2. Jalankan perubahan tabel berikut agar pesanan **hanya sparepart** (tanpa motor dan jadwal) dapat disimpan:

```sql
ALTER TABLE PESANAN
  MODIFY id_motor INT UNSIGNED NULL,
  MODIFY jadwal   DATETIME NULL;
```

### Konfigurasi Koneksi

`BaseModel` membaca konstanta berikut jika sudah didefinisikan (misalnya di `config.php`). Jika belum, dipakai nilai default XAMPP.

| Konstanta | Default |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_NAME` | `db_bengkel_motor` |
| `DB_USER` | `root` |
| `DB_PASS` | *(kosong)* |

Koneksi dibuat sekali dan dipakai bersama oleh semua model, sehingga transaksi tetap konsisten.

### Cara Pemakaian Singkat

```php
require_once 'models/UserModel.php';
require_once 'models/PelangganModel.php';
require_once 'models/PesananModel.php';

$userModel      = new UserModel();
$pelangganModel = new PelangganModel();
$pesananModel   = new PesananModel();
```

Error validasi dilempar sebagai `InvalidArgumentException`, sedangkan pelanggaran aturan bisnis (email ganda, stok kurang, perpindahan status tidak valid, dan sebagainya) sebagai `RuntimeException`. Controller sebaiknya membungkus pemanggilan model dengan `try/catch` dan menampilkan `$e->getMessage()` kepada pengguna.

---

### BaseModel

Kelas abstrak, diwariskan oleh semua model.

| Method | Fungsi |
|---|---|
| `execute($sql, $params)` | Menjalankan query (prepared statement), mengembalikan `PDOStatement` |
| `fetchAll($sql, $params)` | Mengambil semua baris |
| `fetchOne($sql, $params)` | Mengambil satu baris, atau `null` jika tidak ada |
| `lastInsertId()` | ID auto increment dari INSERT terakhir |
| `beginTransaction()` / `commit()` / `rollBack()` | Pengelolaan transaksi |

### UserModel

Autentikasi dan akun pengguna.

| Method | Fungsi |
|---|---|
| `findByEmail($email)` | Data user beserta hash password (untuk login) |
| `authenticate($email, $password)` | Verifikasi login, mengembalikan data user tanpa password atau `null` |
| `emailExists($email)` | Cek email sudah terdaftar |
| `findById($idUser)` | Data user berdasarkan ID |
| `register($data)` | Membuat akun di `USERS` sekaligus profil 1:1 di tabel sesuai role, dalam satu transaksi. Mengembalikan `id_user` |
| `getProfile($idUser)` | User beserta profil sesuai role-nya (role dibaca otomatis) |
| `getProfileByRole($idUser, $role)` | Sama seperti di atas dengan role ditentukan manual |

Data yang dibutuhkan `register()`:

| Role | Field wajib | Field opsional |
|---|---|---|
| Semua | `nama`, `email`, `password`, `role` | |
| `pelanggan` | `no_hp` | `alamat_utama`, `status_member` |
| `admin` | `jabatan`, `shift_kerja` | |
| `mekanik` | `id_mitra`, `no_hp` | `spesialisasi` |

Password disimpan dengan `password_hash()` (bcrypt), minimal 8 karakter.

### PelangganModel

Profil pelanggan dan kendaraan miliknya.

| Method | Fungsi |
|---|---|
| `findById($idPelanggan)` | Data pelanggan |
| `findByUserId($idUser)` | Data pelanggan dari `id_user` (berguna dari session) |
| `updateProfil($idPelanggan, $noHp, $alamatUtama)` | Memperbarui nomor HP dan alamat utama |
| `getMotorByPelanggan($idPelanggan)` | Daftar motor milik pelanggan |
| `getMotorById($idMotor, $idPelanggan = null)` | Satu motor; jika `$idPelanggan` diisi, hanya jika miliknya |
| `addMotor($idPelanggan, $merkTipe, $platNomor)` | Menambah motor, mengembalikan `id_motor` |
| `updateMotor($idMotor, $idPelanggan, $merkTipe, $platNomor)` | Mengubah motor |
| `deleteMotor($idMotor, $idPelanggan)` | Menghapus motor |

Catatan: `updateMotor` dan `deleteMotor` selalu memeriksa kepemilikan sehingga pelanggan tidak dapat mengubah motor milik orang lain. Plat nomor otomatis diubah ke huruf besar dan harus unik.

### PesananModel

Transaksi pesanan, penugasan, dan riwayat.

**Membuat pesanan**

```php
createPesanan(array $data, array $layananIds = [], array $spareparts = []): int
```

| Skenario | `$layananIds` | `$spareparts` | Motor dan jadwal |
|---|---|---|---|
| Hanya Jasa | terisi | kosong | wajib |
| Jasa + Sparepart | terisi | terisi | wajib |
| Hanya Sparepart | kosong | terisi | `NULL` (opsional) |

- `$data`: `id_pelanggan`, `alamat` (wajib); `id_motor`, `jadwal`, `keluhan` (opsional untuk skenario sparepart saja)
- `$spareparts`: contoh `[['id_sparepart' => 2, 'jumlah' => 1]]`
- Harga diambil dari master (`LAYANAN.tarif_dasar`, `SPAREPART.harga`) dan disalin ke tabel detail sebagai harga historis.
- `estimasi_biaya` dihitung otomatis dari seluruh detail.
- Stok sparepart dikunci dan dikurangi otomatis; jika stok kurang, seluruh pesanan dibatalkan (rollback).

**Penugasan dan status**

| Method | Fungsi |
|---|---|
| `assignMitra($idPesanan, $idMitra)` | Menetapkan mitra aktif; status menjadi `diterima_mitra` |
| `assignMekanik($idPesanan, $idMekanik)` | Menugaskan mekanik (harus dari mitra yang menangani dan berstatus `tersedia`); mekanik menjadi `bertugas` |
| `updateStatus($idPesanan, $statusBaru, $catatan = null)` | Mengubah status progres sesuai alur di bawah |

**Pengambilan data**

| Method | Fungsi |
|---|---|
| `getById($idPesanan)` | Detail lengkap beserta daftar layanan dan sparepart |
| `getRiwayatByPelanggan($idPelanggan, $status = null)` | Riwayat pesanan pelanggan |
| `getByMitra($idMitra, $status = null)` | Pesanan yang ditangani mitra |
| `getByMekanik($idMekanik, $status = null)` | Pesanan yang dikerjakan mekanik |
| `getPesananMenunggu()` | Pesanan baru yang belum diambil mitra |
| `getAll($status = null)` | Semua pesanan (untuk admin) |

Setiap hasil memuat kolom `jenis_pesanan` bernilai `jasa`, `jasa_sparepart`, atau `sparepart`.

**Alur status**

```
menunggu → diterima_mitra → mekanik_menuju → dikerjakan → selesai
```

- Setiap tahap sebelum `selesai` dapat berpindah ke `dibatalkan`.
- Pesanan sparepart saja boleh langsung `diterima_mitra → selesai` (tanpa mekanik).
- Status `selesai` dan `dibatalkan` bersifat final.
- Saat `selesai` atau `dibatalkan`, mekanik otomatis kembali `tersedia`.
- Saat `dibatalkan`, stok sparepart dikembalikan.
- Aturan alur terdapat pada konstanta `PesananModel::STATUS_TRANSITIONS`.

### Catatan

- Pembuatan baris `PEMBAYARAN` belum ditangani oleh model-model di atas.
- Seluruh model telah diuji pada MySQL (XAMPP) dengan skenario registrasi, login, CRUD motor, tiga skenario pesanan, alur status, pembatalan, dan riwayat.