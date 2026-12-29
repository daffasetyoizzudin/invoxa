# Invoxa — Invoice Management System for Freelancers & UMKM

Aplikasi web sederhana untuk membantu freelancer dan pelaku UMKM membuat serta mengelola invoice digital. Dibangun dengan **PHP Native + PDO**, **MySQL/MariaDB**, **HTML5 Semantik**, **CSS Murni (Flexbox, Grid, Media Queries — tanpa Bootstrap)**, **JavaScript Murni**, **Chart.js** (offline), dan **Dompdf** untuk cetak PDF.

## Fitur Utama

1. **Login, Register & Logout** — Password di-hash dengan `password_hash()` dan dicek dengan `password_verify()`, setiap user hanya melihat datanya sendiri.
2. **Dashboard & Grafik** — Menampilkan total invoice, lunas, belum lunas, jatuh tempo, total pembayaran masuk, pelanggan aktif, serta grafik pendapatan bulanan 6 bulan terakhir (Chart.js lokal).
3. **Manajemen Pelanggan** — Tambah, edit, cari, filter (Aktif/Nonaktif/Semua). Pelanggan yang belum punya invoice dihapus permanen; yang sudah punya invoice otomatis dinonaktifkan.
4. **Buat Invoice Multi-Item** — Nomor otomatis `INV-YYYYMM-XXXX`, tambah/hapus item dinamis, hitung otomatis subtotal/diskon/DPP/pajak/total di browser (JS) dan hitung ulang di server (PHP), modal preview sebelum disimpan.
5. **Riwayat & Filter Invoice** — Tab status (`draft`, `sent`, `overdue`, `paid`, `cancelled`), pencarian nomor/pelanggan, filter tanggal, dan deteksi jatuh tempo otomatis.
6. **Cetak PDF (Dompdf)** — Preview inline dan unduh file PDF A4 rapi lengkap dengan logo bisnis (jika diupload).
7. **Pembayaran Bertahap** — Catat pembayaran sebagian/lunas, tolak nominal melebihi sisa, otomatis menjadi `paid` saat lunas, dan hapus pembayaran salah dengan pengembalian status.
8. **Profil Bisnis** — Pengaturan nama usaha, kontak, alamat, rekening bank, dan upload/hapus logo.

## Cara Menjalankan Lokal (XAMPP)

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel (pastikan `extension=gd` aktif di `php.ini`).
2. Jalankan `composer install` untuk memasang Dompdf.
3. Salin `config/database.example.php` menjadi `config/database.php`, sesuaikan `BASE_URL` dan kredensial MySQL Anda.
4. Impor `database/invoxa_db.sql` lalu (opsional) `database/seed_demo.sql` ke MySQL.
5. Buka di browser: `http://localhost:8080/invoxa` (sesuaikan port Apache XAMPP Anda).

**Akun Demo (data fiktif):**
- Email: `demo@invoxa.local`
- Password: `DemoInvoxa123!`

## Struktur Folder

```text
invoxa/
├── assets/
│   ├── css/style.css           # CSS murni (Flexbox, Grid, Media Queries)
│   ├── js/invoice.js           # Vanilla JS (sidebar mobile, item dinamis, hitung live, preview)
│   └── vendor/chartjs/         # Chart.js lokal (offline)
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   └── database.example.php    # Template koneksi PDO + BASE_URL
├── customers/
│   ├── index.php               # Daftar, cari, filter & hapus/nonaktifkan
│   └── form.php                # Tambah & edit pelanggan
├── database/
│   ├── invoxa_db.sql           # 6 tabel persis PRD
│   └── seed_demo.sql           # Data demo fiktif 6 bulan
├── includes/
│   ├── auth.php                # Session, cek login, helper Rupiah/tanggal/XSS
│   └── layout.php              # Header, sidebar, footer (HTML5 semantik)
├── invoices/
│   ├── index.php               # Riwayat & filter invoice
│   ├── create.php              # Form buat invoice + transaksi DB
│   ├── detail.php              # Detail, ubah status, & catat pembayaran
│   └── pdf.php                 # Export PDF A4 dengan Dompdf
├── settings/
│   └── profile.php             # Profil bisnis & upload logo
├── uploads/logos/
├── index.php                   # Dashboard
└── README.md
```
