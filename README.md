# Invoxa — Invoice Management System for Freelancers & UMKM

Aplikasi web sederhana untuk membantu freelancer dan pelaku UMKM membuat serta mengelola invoice digital. Dibuka dari **Landing Page** (`index.php`) lalu langsung masuk ke **Dashboard** (`pages/dashboard.php`), dibangun dengan **PHP Native + PDO**, **MySQL/MariaDB**, **HTML5 Semantik**, **CSS Murni (Flexbox, Grid, Media Queries — tanpa Bootstrap)**, **JavaScript Murni**, **Chart.js** (offline), dan **Dompdf**.

## Fitur Utama

1. **Landing Page** (`index.php`) — Halaman pengenalan modern dengan navigasi semantik, hero + mockup invoice, 4 kartu fitur, cara kerja 3 langkah, dan tombol langsung masuk ke aplikasi.
2. **Dashboard & Grafik** (`pages/dashboard.php`) — Kartu KPI, grafik pendapatan bulanan 6 bulan terakhir (Chart.js lokal), daftar jatuh tempo, dan 7 invoice terbaru.
3. **Manajemen Pelanggan** (`pages/customers.php` & `pages/customer_form.php`) — Tambah, edit, cari, filter (Aktif/Nonaktif/Semua), hapus permanen jika 0 invoice atau nonaktifkan jika sudah ada invoice.
4. **Buat Invoice Multi-Item** (`pages/invoice_create.php`) — Nomor otomatis `INV-YYYYMM-XXXX`, tambah/hapus item dinamis, hitung otomatis subtotal/diskon/DPP/pajak/total di browser (JS) dan hitung ulang di server (PHP), modal live preview.
5. **Riwayat & Filter Invoice** (`pages/invoices.php`) — Tab status (`draft`, `sent`, `overdue`, `paid`, `cancelled`), pencarian, filter tanggal, dan deteksi jatuh tempo otomatis.
6. **Detail & Pembayaran** (`pages/invoice_detail.php`) — Terbitkan, batalkan, hapus draft, catat pembayaran sebagian/lunas, tolak nominal melebihi sisa, otomatis menjadi `paid`, dan hapus pembayaran salah dengan pengembalian status.
7. **Cetak PDF (Dompdf)** (`pages/invoice_pdf.php`) — Preview inline dan unduh PDF A4 rapi lengkap dengan logo bisnis (jika diupload).
8. **Profil Bisnis** (`pages/profile.php`) — Pengaturan nama usaha, kontak, alamat, rekening bank, dan upload/hapus logo.

## Cara Menjalankan Lokal (XAMPP)

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel (pastikan `extension=gd` aktif di `php.ini`).
2. Jalankan `composer install` untuk memasang Dompdf.
3. Salin `config/database.example.php` menjadi `config/database.php`, sesuaikan `BASE_URL` dan kredensial MySQL Anda.
4. Impor `database/invoxa_db.sql` lalu (opsional) `database/seed_demo.sql` ke MySQL.
5. Buka di browser: `http://localhost:8080/invoxa` lalu klik **Masuk Aplikasi**.

## Struktur Folder (Bersih & Terpisah)

```text
invoxa/
├── index.php                   # Landing Page (halaman utama saat dibuka)
├── pages/                      # ⭐ SELURUH HALAMAN UTAMA APLIKASI
│   ├── dashboard.php           # Dashboard & grafik pendapatan
│   ├── customers.php           # Daftar, cari, filter & hapus/nonaktifkan pelanggan
│   ├── customer_form.php       # Form tambah & edit pelanggan
│   ├── invoices.php            # Riwayat & filter invoice
│   ├── invoice_create.php      # Form buat invoice + transaksi DB
│   ├── invoice_detail.php      # Detail, ubah status & catat pembayaran
│   ├── invoice_pdf.php         # Export PDF A4 dengan Dompdf
│   └── profile.php             # Profil bisnis & upload logo
├── includes/                   # File bantu & layout bersama
│   ├── helpers.php             # Session flash, pemilik default, Rupiah/tgl, anti-XSS
│   └── layout.php              # Header, sidebar & footer (HTML5 semantik)
├── assets/                     # Tampilan & interaksi front-end
│   ├── css/style.css           # CSS murni (tanpa Bootstrap)
│   ├── js/invoice.js           # Vanilla JS (menu HP, item dinamis, live hitung)
│   └── vendor/chartjs/         # Chart.js lokal (offline)
├── config/
│   └── database.example.php    # Template koneksi PDO + BASE_URL
├── database/
│   ├── invoxa_db.sql           # Skema 6 tabel persis PRD
│   └── seed_demo.sql           # Data demo fiktif 6 bulan
├── docs/                       # Dokumentasi (PRD, progress)
├── uploads/logos/              # File logo yang diupload user
└── README.md
```
