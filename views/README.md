# Panduan folder `views/`

Folder ini berisi template presentasi saja. Template tidak memanggil Model dan
tidak menjalankan SQL; Controller menyiapkan data, memvalidasi permintaan, lalu
memasukkan variabel yang disebutkan pada komentar awal setiap file.

## Kontrak sementara untuk Controller

- Halaman menggunakan `?page=...` sebagai contoh route pada tautan dan `action`.
  Ganti route tersebut agar sesuai dengan router yang dipilih tim.
- Form memakai `method="POST"` kecuali filter laporan yang memakai `GET`.
  `name` pada setiap input adalah nama key yang perlu dibaca controller dari
  `$_POST` atau `$_GET`; semua nama dijelaskan dekat elemen form.
- View mengharapkan Controller mengirim `$success` dan/atau `$error` untuk
  notifikasi. Layout `alert.php` tidak menghapus session flash.
- Layout `navbar.php` dan `sidebar.php` mengharapkan session sudah dimulai oleh
  entry point/controller, dengan `$_SESSION['user']` berupa array dan
  `$_SESSION['role']` bernilai `ADMIN`, `MITRA_BENGKEL`, `MEKANIK`, atau
  `PELANGGAN`.
- Data untuk tabel/dropdown disiapkan Controller sebagai array dengan nama
  variabel dan key yang dicatat di docblock halaman. Nilai ditampilkan dengan
  escaping HTML; Controller tetap wajib melakukan otorisasi, validasi, dan
  penghitungan harga/stok.
- Nilai aksi dan status pada tombol hanya permintaan dari browser, bukan
  otorisasi. Controller harus memeriksa role, kepemilikan data, transisi status,
  ketersediaan stok, dan validitas pembayaran sebelum mengubah data.
- Tidak ada route/controller dalam workspace saat scaffold dibuat. Karena itu
  nama route, session, variabel, dan field ini adalah kontrak usulan yang perlu
  dikonfirmasi bersama tim Controller sebelum integrasi.

## Peta template dan tanggung jawab

| File | Isi dan data yang ditampilkan/dikirim |
| --- | --- |
| `layouts/header.php` | Membuka dokumen HTML, memuat Bootstrap, dan menampilkan `$pageTitle`. |
| `layouts/navbar.php` | Menampilkan nama/email akun session, role, dan tautan logout. |
| `layouts/sidebar.php` | Memetakan menu berdasarkan `$_SESSION['role']`. |
| `layouts/alert.php` | Menampilkan `$success` dan `$error` dengan escaping. |
| `layouts/footer.php` | Memuat Bootstrap JS serta menutup dokumen HTML. |
| `auth/login.php` | Login; POST `email`, `password`. |
| `auth/register.php` | Daftar pelanggan; POST `nama`, `email`, `no_hp`, `password`, `password_confirmation`. |
| `pelanggan/dashboard.php` | Ringkasan `$pelanggan`, `$jumlahMotor`, `$pesananAktifList`. |
| `pelanggan/profil_motor.php` | Profil (`no_hp`, `alamat_utama`) dan CRUD motor (`aksi`, `id_motor`, `merek`, `model`, `nomor_polisi`, `tahun`). |
| `pelanggan/order_form.php` | Tiga kategori pesanan; POST `kategori_transaksi`, `id_motor`, `keluhan`, `jadwal`, `id_layanan`, `id_sparepart`, `jumlah_sparepart`. JavaScript menonaktifkan field yang tak relevan. |
| `pelanggan/riwayat_pesanan.php` | Histori `$pesananList` beserta tautan status/detail. |
| `pelanggan/detail_pesanan.php` | Nota `$pesanan`, `$jasaItems`, `$sparepartItems`, `$catatanMekanik`. |
| `mitra/dashboard.php` | Metrik `$statistik` dan daftar status `$mekanikList`. |
| `mitra/order_masuk.php` | Daftar `$pesananList`; POST `id_pesanan`, `aksi=terima`. |
| `mitra/assign_mekanik.php` | Penugasan; POST `id_pesanan`, `id_mekanik`, dropdown `$mekanikList`. |
| `mekanik/dashboard.php` | POST perubahan `status`; daftar `$tugasHariIni`. |
| `mekanik/detail_tugas.php` | Detail `$tugas`; POST `id_pesanan`, `status`, `catatan_mekanik`. |
| `admin/dashboard.php` | Kartu metrik dari associative array `$metrik`. |
| `admin/kelola_mitra.php` | Daftar `$mitraList`; POST `id_mitra`, `aksi` verifikasi/suspend. |
| `admin/kelola_layanan.php` | CRUD `$layananList`; POST `aksi`, `id_layanan`, `nama_layanan`, `deskripsi`, `harga`. |
| `admin/kelola_sparepart.php` | Katalog/stok `$sparepartList`; POST form katalog atau `aksi=restock`, `jumlah_restock`. |
| `admin/laporan_transaksi.php` | Tabel `$transaksiList` dari view database `v_ringkasan_pesanan`; GET `kategori_transaksi`. Query dijalankan oleh Controller, bukan template. |
| `pembayaran/checkout.php` | Tagihan `$pesanan`; POST `id_pesanan`, `metode_pembayaran`. |
| `pembayaran/invoice.php` | Bukti bayar `$invoice`, termasuk `waktu_bayar`; Controller hanya merender invoice lunas. |

## Cara membaca include layout

Halaman publik memuat `header.php`, `alert.php`, lalu `footer.php`. Halaman
setelah login memuat `header.php`, `navbar.php`, `sidebar.php`, dan
`alert.php` di area konten, lalu `footer.php`. Path `require` dihitung dari
`__DIR__`, sehingga include tetap menuju file yang benar saat template dirender
oleh Controller dari direktori lain. Controller harus menetapkan `$pageTitle`
dan variabel data sebelum memanggil template.

Implementasi bersama yang dipanggil melalui `require` dapat ditelusuri di:

- Pembuka HTML dan pemuatan CSS: [layouts/header.php](layouts/header.php), baris 1.
- Navigasi identitas session: [layouts/navbar.php](layouts/navbar.php), baris 1.
- Pemetaan menu berdasarkan role: [layouts/sidebar.php](layouts/sidebar.php), baris 1.
- Notifikasi flash: [layouts/alert.php](layouts/alert.php), baris 1.
- Penutup HTML dan pemuatan JavaScript Bootstrap: [layouts/footer.php](layouts/footer.php), baris 1.
- Toggle skenario transaksi: fungsi `updateOrderFields()` di [pelanggan/order_form.php](pelanggan/order_form.php), baris 84; fungsi dipanggil saat perubahan pilihan di baris 92 dan saat halaman dimuat di baris 93.

Catatan komentar pada tiap template menjelaskan tujuan blok, nama variabel
Controller, input form yang dibaca Controller, serta pemanggilan layout terkait.
