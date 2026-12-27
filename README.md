# Invoxa — Invoice Management System for Freelancers & UMKM

Aplikasi berbasis web untuk membantu freelancer dan pelaku UMKM membuat serta mengelola invoice secara digital. Dilengkapi perhitungan subtotal/diskon/pajak/total otomatis dengan akurasi `BCMath`, ekspor PDF A4 (Dompdf) dengan embed logo bisnis, pencatatan pembayaran bertahap, deteksi jatuh tempo otomatis, snapshot dokumen historis, serta dashboard analitik pendapatan bulanan (Chart.js).

> Versi: **v1.0.0 (MVP)** — Seluruh tahap pengembangan Stage 0–7 selesai dan terverifikasi. Lihat [docs/progress.md](docs/progress.md) dan [PRD_Invoxa.md](PRD_Invoxa.md).

## Fitur Utama (MVP + Grafik)

1. **Autentikasi & Keamanan** — Registrasi, login, logout (`password_hash` / `password_verify`), session hardening, proteksi CSRF pada seluruh form mutasi, dan isolasi penuh data antar pengguna (`user_id`).
2. **Dashboard Analitik** — Kartu KPI real-time (total invoice, lunas, belum lunas, jatuh tempo, total nilai lunas, total pembayaran masuk, pelanggan aktif), **grafik pendapatan bulanan 6 bulan terakhir (Chart.js)**, daftar tagihan jatuh tempo, dan daftar invoice terbaru.
3. **Manajemen Pelanggan (CRUD)** — Tambah, edit, cari (nama/email/telepon), filter tab (aktif/nonaktif/semua), pagination, hapus permanen jika belum memiliki invoice, atau nonaktifkan/aktifkan kembali jika sudah terikat invoice.
4. **Generator Invoice Multi-Item** — Nomor otomatis unik global `INV-YYYYMM-XXXX` (aman transaksi `FOR UPDATE`), tambah/hapus baris produk/jasa dinamis, tombol cepat pajak `0%` & `11%`, serta **Modal Live Preview** sebelum menyimpan.
5. **Perhitungan Otomatis Presisi** — Kalkulasi real-time di browser (JavaScript) dan validasi/hitung ulang wajib di server menggunakan `BCMath` (`DECIMAL(15,2)`).
6. **Siklus Hidup & Snapshot Historis** — Hanya `draft` yang dapat diedit langsung; invoice `sent`/`overdue` terkunci (tersedia **Duplikasi Revisi** dan **Batalkan** jika belum ada pembayaran). Perubahan profil bisnis atau pelanggan tidak mengubah invoice yang sudah diterbitkan.
7. **Preview & Unduh PDF (Dompdf)** — Template PDF A4 formal minimalis berbasis data snapshot database, mendukung embed logo PNG/JPG/WebP via base64 (`isRemoteEnabled = false`), mode inline preview dan download.
8. **Riwayat Invoice** — Tab status (`draft`, `sent`, `overdue`, `paid`, `cancelled`), pencarian nomor invoice/nama pelanggan, filter rentang tanggal terbit, pagination, dan deteksi otomatis `overdue`.
9. **Pembayaran Bertahap** — Catat beberapa pembayaran per invoice (`sent`/`overdue`), proteksi tolak overpay, indikator **"Dibayar Sebagian"**, otomatis menjadi `paid` saat lunas, dan hapus pembayaran salah dengan rollback status otomatis.
10. **Profil Bisnis** — Nama bisnis, pemilik, email, telepon, alamat, informasi rekening pembayaran, dan upload/hapus logo (maks. 2 MB, PNG/JPG/WebP, divalidasi `finfo`).

## Teknologi & Aset Offline

- **Backend**: PHP 8.2 Native + PDO (`ATTR_EMULATE_PREPARES => false`, transaksi DB, `bcmath`)
- **Database**: MySQL / MariaDB 10.4+ (`invoxa_db`)
- **PDF Engine**: Dompdf `^3.0` (via Composer)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons 1.11, Chart.js 4.4 — **100% dibundel lokal di `assets/vendor/`** (jalan offline saat presentasi tanpa CDN).

## Prasyarat

- XAMPP (Apache, PHP >= 8.1 dengan ekstensi `pdo_mysql`, `bcmath`, `gd`, `mbstring`, `fileinfo`) dan MariaDB/MySQL.
- Composer.
- Git.

> **Penting:** Pastikan `extension=gd` aktif di `C:\xampp\php\php.ini` (hapus tanda `;` di depan barisnya) agar logo PNG/JPG/WebP tampil mulus pada PDF Dompdf.

## Panduan Instalasi Lokal

### 1. Siapkan Kode & Dependency
Clone repository ke `C:\xampp\htdocs\invoxa` (atau buat NTFS junction ke `C:\xampp\htdocs\invoxa`), lalu pasang Dompdf:

```bash
composer install
```

### 2. Konfigurasi Database Lokal
Salin template konfigurasi menjadi file lokal (tidak di-commit ke Git):

```bash
copy config\database.example.php config\database.php
```

Sesuaikan `host`, `port`, `dbname` (`invoxa_db`), `username`, dan `password` sesuai MySQL lokal Anda.

### 3. Impor Skema Database & Data Demo (Opsional)
Jalankan MySQL dari XAMPP, lalu impor melalui phpMyAdmin atau CLI:

```powershell
# 1. Buat skema 6 tabel utama
Get-Content database\invoxa_db.sql -Raw | & "C:\xampp\mysql\bin\mysql.exe" -u root

# 2. (Opsional) Muat data demo fiktif untuk presentasi
Get-Content database\seed_demo.sql -Raw | & "C:\xampp\mysql\bin\mysql.exe" -u root
```

**Akun Demo (`database/seed_demo.sql` — 100% data fiktif):**
- Email: `demo@invoxa.local`
- Password: `DemoInvoxa123!`

### 4. Jalankan Aplikasi
- **Via XAMPP Apache:** Buka `http://localhost/invoxa`
- **Via PHP Built-in Server:**
  ```bash
  php -S 127.0.0.1:8088
  ```
  lalu buka `http://127.0.0.1:8088` (base path dideteksi otomatis).

## Pengujian Otomatis

Tersedia skrip pengujian end-to-end yang memverifikasi seluruh **12 Acceptance Criteria PRD** (HTTP cURL + database + render PDF dengan logo GD + nol peringatan PHP + nol link CDN):

```bash
# Terminal 1
php -S 127.0.0.1:8088

# Terminal 2
php tests/verify_all.php
```

Skrip pengujian menggunakan akun uji sementara terisolasi dan membersihkannya kembali setelah selesai, sehingga data demo tidak terganggu.

## Struktur Folder

```text
invoxa/
├── assets/
│   ├── css/app.css
│   ├── js/app.js, invoice-form.js
│   └── vendor/                # Bootstrap 5, Icons, Chart.js (offline)
├── auth/                      # login.php, register.php, logout.php
├── config/
│   └── database.example.php   # Template konfigurasi DB (lokal diabaikan Git)
├── customers/                 # index.php, create.php, edit.php, delete.php
├── database/
│   ├── invoxa_db.sql          # Skema 6 tabel + snapshot + indeks
│   └── seed_demo.sql          # Data demo fiktif 6 bulan (idempoten)
├── docs/
│   └── progress.md            # Log progres Stage 0–7
├── includes/                  # bootstrap.php, db.php, auth.php, invoice_service.php, layout
├── invoices/                  # index, create, edit, detail, update_status, generate_pdf
├── payments/                  # create.php, delete.php
├── settings/
│   └── profile.php            # Pengaturan profil bisnis & upload logo
├── tests/
│   └── verify_all.php         # Pengujian otomatis 12 Acceptance Criteria
├── uploads/logos/             # File logo bisnis (diabaikan Git)
├── composer.json
├── index.php                  # Dashboard & grafik pendapatan
├── PRD_Invoxa.md
└── README.md
```
