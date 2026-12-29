# Invoxa — Invoice Management System for Freelancers & UMKM

Aplikasi web sederhana untuk membantu freelancer dan pelaku UMKM membuat serta mengelola invoice digital. Dibuka dari **Landing Page** lalu langsung masuk ke **Dashboard** (tanpa sistem login), dibangun dengan **PHP Native + PDO**, **MySQL/MariaDB**, **HTML5 Semantik**, **CSS Murni (Flexbox, Grid, Media Queries — tanpa Bootstrap)**, **JavaScript Murni**, **Chart.js** (offline), dan **Dompdf**.

## Fitur Utama

1. **Landing Page** (`index.php`) — Halaman pengenalan modern dengan navigasi semantik, hero + ilustrasi kartu invoice, daftar fitur, cara kerja 3 langkah, dan tombol langsung masuk ke aplikasi.
2. **Dashboard & Grafik** (`dashboard.php`) — Kartu KPI (total invoice, lunas, belum lunas, jatuh tempo, total pembayaran masuk, pelanggan aktif), grafik pendapatan bulanan 6 bulan terakhir (Chart.js lokal), dan daftar invoice terbaru.
3. **Manajemen Pelanggan** (`customers/`) — Tambah, edit, cari, filter (Aktif/Nonaktif/Semua). Pelanggan tanpa invoice dihapus permanen; yang sudah punya invoice otomatis dinonaktifkan.
4. **Buat Invoice Multi-Item** (`invoices/create.php`) — Nomor otomatis `INV-YYYYMM-XXXX`, tambah/hapus item dinamis, hitung otomatis subtotal/diskon/DPP/pajak/total di browser (JS) dan hitung ulang di server (PHP), modal preview sebelum disimpan.
5. **Riwayat & Filter Invoice** (`invoices/index.php`) — Tab status (`draft`, `sent`, `overdue`, `paid`, `cancelled`), pencarian nomor/pelanggan, filter tanggal, dan deteksi jatuh tempo otomatis.
6. **Cetak PDF (Dompdf)** (`invoices/pdf.php`) — Preview inline dan unduh file PDF A4 rapi lengkap dengan logo bisnis (jika diupload).
7. **Pembayaran Bertahap** (`invoices/detail.php`) — Catat pembayaran sebagian/lunas, tolak nominal melebihi sisa, otomatis menjadi `paid` saat lunas, dan hapus pembayaran salah dengan pengembalian status.
8. **Profil Bisnis** (`settings/profile.php`) — Pengaturan nama usaha, kontak, alamat, rekening bank, dan upload/hapus logo.

## Cara Menjalankan Lokal (XAMPP)

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel (pastikan `extension=gd` aktif di `php.ini`).
2. Jalankan `composer install` untuk memasang Dompdf.
3. Salin `config/database.example.php` menjadi `config/database.php`, sesuaikan `BASE_URL` dan kredensial MySQL Anda.
4. Impor `database/invoxa_db.sql` lalu (opsional) `database/seed_demo.sql` ke MySQL.
5. Buka di browser: `http://localhost:8080/invoxa` lalu klik **Masuk Aplikasi**.

## Struktur Folder

```text
invoxa/
├── assets/
│   ├── css/style.css           # CSS murni (Landing Page + Dashboard, Flexbox, Grid, Media Queries)
│   ├── js/invoice.js           # Vanilla JS (sidebar mobile, item dinamis, hitung live, preview)
│   └── vendor/chartjs/         # Chart.js lokal (offline)
├── config/
│   └── database.example.php    # Template koneksi PDO + BASE_URL
├── customers/
│   ├── index.php               # Daftar, cari, filter & hapus/nonaktifkan
│   └── form.php                # Tambah & edit pelanggan
├── database/
│   ├── invoxa_db.sql           # 6 tabel persis PRD
│   └── seed_demo.sql           # Data demo fiktif 6 bulan
├── includes/
│   ├── helpers.php             # Session flash, pemilik default, Rupiah/tanggal, anti-XSS
│   └── layout.php              # Header, sidebar, footer (HTML5 semantik)
├── invoices/
│   ├── index.php               # Riwayat & filter invoice
│   ├── create.php              # Form buat invoice + transaksi DB
│   ├── detail.php              # Detail, ubah status, & catat pembayaran
│   └── pdf.php                 # Export PDF A4 dengan Dompdf
├── settings/
│   └── profile.php             # Profil bisnis & upload logo
├── uploads/logos/
├── index.php                   # Landing Page
├── dashboard.php               # Dashboard & grafik pendapatan
└── README.md
```
