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
