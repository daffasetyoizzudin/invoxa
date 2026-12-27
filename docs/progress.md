# Catatan Progres Pengembangan — Invoxa

Dokumen ini mencatat progres pengerjaan **Invoxa** per tahap sesuai PRD Bagian 14.

---

## Stage 0 — Project Setup & Planning

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Menyiapkan repository GitHub, environment lokal (XAMPP, PHP GD, Composer/Dompdf, MariaDB `invoxa_db`), aset frontend offline, struktur dasar, serta tracking Milestone & Issue Stage 0–7.
- Pekerjaan yang selesai:
  - [x] Mengaktifkan `extension=gd` di `C:\xampp\php\php.ini`
  - [x] Membuat NTFS junction `C:\xampp\htdocs\invoxa` -> `c:\Users\LOQ\Downloads\pwd`
  - [x] Membuat database kosong `invoxa_db` (`utf8mb4_unicode_ci`)
  - [x] Menginisialisasi Git (`main`), `.gitignore`, `composer.json`, `config/database.example.php`, `uploads/logos/`
  - [x] Mengunduh aset offline Bootstrap 5.3, Bootstrap Icons, dan Chart.js ke `assets/vendor/`
  - [x] Memasang Dompdf via Composer
  - [x] Membuat `README.md`, `docs/progress.md`, dan halaman health check `index.php`
- File atau modul yang berubah: `.gitignore`, `composer.json`, `composer.lock`, `config/database.example.php`, `uploads/logos/.gitkeep`, `uploads/logos/.htaccess`, `assets/vendor/*`, `README.md`, `docs/progress.md`, `index.php`
- Pengujian yang dilakukan: Verifikasi `php -m` (`gd`), junction `C:\xampp\htdocs\invoxa`, `SHOW DATABASES`, ukuran & header file aset offline, `php -l index.php`, dan `composer install`.
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `docs: add project PRD and initial setup`
- Status: Done

---

## Stage 1 — Database Design & Connection

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membuat skema 6 tabel utama (`users`, `business_profiles`, `customers`, `invoices`, `invoice_items`, `payments`) dengan foreign key, indeks, kolom snapshot historis, dan koneksi PDO aman.
- Pekerjaan yang selesai:
  - [x] Membuat `database/invoxa_db.sql` (InnoDB, `utf8mb4_unicode_ci`, 6 tabel + snapshot + `is_active` + `revised_from_id`)
  - [x] Menambahkan foreign key dan indeks pencarian
  - [x] Mengimpor skema ke MariaDB `invoxa_db`
  - [x] Membuat `config/database.php` (lokal, gitignored) dan `includes/db.php` (PDO singleton, `ATTR_EMULATE_PREPARES => false`)
  - [x] Memverifikasi koneksi PDO dan struktur tabel
- File atau modul yang berubah: `database/invoxa_db.sql`, `includes/db.php`, `docs/progress.md`
- Pengujian yang dilakukan: Import SQL via CLI MariaDB, `php -l includes/db.php`, serta pengecekan `SHOW TABLES` dan `FOREIGN KEY` melalui `includes/db.php`.
- Hasil pengujian: Lulus (6 tabel dan semua constraint aktif).
- Kendala: -
- Solusi: -
- Commit terkait: `feat(database): create initial schema and PDO connection`
- Status: Done
