# Invoxa — Invoice Management System for Freelancers & UMKM

Aplikasi berbasis web untuk membantu freelancer dan pelaku UMKM membuat serta mengelola invoice digital, menghitung subtotal/diskon/pajak/total secara otomatis, menghasilkan dokumen PDF formal (Dompdf), mencatat pembayaran bertahap, dan memantau ringkasan pendapatan melalui dashboard.

> Status: **Stage 0 — Project Setup & Planning** (lihat [docs/progress.md](docs/progress.md) dan [PRD_Invoxa.md](PRD_Invoxa.md)).

## Teknologi Utama

- **Backend**: PHP 8.2 Native (PDO prepared statements, transaksi DB, `bcmath`)
- **Database**: MySQL / MariaDB (`invoxa_db`)
- **PDF Engine**: Dompdf (`^3.0` via Composer)
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons, Chart.js 4.4 (dibundel lokal di `assets/vendor/` agar 100% jalan offline)
- **Server Lokal**: XAMPP (Apache + MySQL) atau `php -S`

## Setup Lokal Cepat

1. Pastikan Apache & MySQL aktif di XAMPP Control Panel (serta `extension=gd` aktif di `php.ini`).
2. Clone repository ke folder `htdocs` (atau buat NTFS junction ke `C:\xampp\htdocs\invoxa`).
3. Instal dependency PHP:
   ```bash
   composer install
   ```
4. Salin `config/database.example.php` menjadi `config/database.php` dan sesuaikan kredensial MySQL Anda.
5. Buat database `invoxa_db` dan impor skema dari `database/invoxa_db.sql` (tersedia mulai Stage 1).
6. Buka `http://localhost/invoxa` di browser.

## Struktur Folder

```text
invoxa/
├── assets/
│   ├── css/
│   ├── js/
│   └── vendor/          # Bootstrap 5, Bootstrap Icons, Chart.js (offline)
├── config/
│   └── database.example.php
├── database/            # Skema SQL & data demo (Stage 1 & 7)
├── docs/
│   └── progress.md      # Catatan progres pengembangan per tahap
├── includes/            # Helper, auth, layout, service
├── uploads/
│   └── logos/           # Upload logo bisnis (gitignored)
├── PRD_Invoxa.md
├── composer.json
├── index.php
└── README.md
```
