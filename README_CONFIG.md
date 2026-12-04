# Dokumentasi Lapisan Perekat (Glue Layer) — Proyek Servisku

Dokumentasi ini menjelaskan arsitektur, alur eksekusi, dan keterkaitan antar-file pada lapisan perekat (*glue code*) yang menghubungkan database (`db_bengkel_motor`), lapisan bisnis (`models/` & `controllers/`), serta antarmuka pengguna (`views/`).

---

## 1. Struktur Direktori Proyek

```text
servisku/
├── config/
│   ├── app.php                  # Konfigurasi global (session, timezone, BASE_URL, ROOT_PATH)
│   └── database.php             # Konstanta koneksi DB & fungsi getDatabaseConnection()
├── controllers/                 # 8 file Controller (Request Handler)
├── helpers/
│   └── auth_helper.php          # Helper autentikasi, proteksi role, flash message, & format rupiah
├── models/                      # 7 file Model (termasuk BaseModel.php)
├── public/
│   ├── .htaccess                # Aturan URL Rewriting Apache ke index.php
│   ├── index.php                # Front Controller & Routing Table utama
│   └── assets/                  # File statis (CSS, JS, gambar)
├── query/
│   └── database/
│       ├── db_bengkel_motor.sql # DDL struktur 12 tabel, 5 trigger otomatis, & view laporan
│       └── seeder.sql           # Data dummy awal untuk pengujian seluruh role
└── views/                       # Komponen layout & antarmuka per role