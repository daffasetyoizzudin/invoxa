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

---

## Stage 2 — UI Layout, Authentication & Business Profile

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membangun kerangka layout SaaS responsif (Slate/Indigo, 100% aset offline), autentikasi aman (register, login, logout), proteksi CSRF & session hardening, serta pengaturan Profil Bisnis + upload logo.
- Pekerjaan yang selesai:
  - [x] Membuat `includes/bootstrap.php` (dynamic `APP_BASE_PATH`, CSRF, flash, Rupiah/tanggal ID, `bc_round`)
  - [x] Membuat `includes/auth.php` (`password_hash`/`verify`, session regeneration, route guard)
  - [x] Membuat `includes/header.php`, `includes/sidebar.php`, `includes/footer.php`, `assets/css/app.css`, `assets/js/app.js`
  - [x] Membuat `auth/register.php`, `auth/login.php`, `auth/logout.php`
  - [x] Membuat `settings/profile.php` dengan upload/hapus logo PNG/JPG/WebP (validasi `finfo`, maks 2 MB)
  - [x] Memperbarui `index.php` sebagai dashboard terproteksi
- File atau modul yang berubah: `includes/bootstrap.php`, `includes/auth.php`, `includes/header.php`, `includes/sidebar.php`, `includes/footer.php`, `assets/css/app.css`, `assets/js/app.js`, `auth/*`, `settings/profile.php`, `index.php`, `docs/progress.md`
- Pengujian yang dilakukan: `php -l` pada seluruh file PHP Stage 2 dan uji `APP_BASE_PATH` / CSRF / helper `format_rupiah` & `bc_round`.
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `feat(auth): implement UI layout, authentication, and business profile`
- Status: Done

---

## Stage 3 — Customer Management

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membangun modul CRUD pelanggan lengkap dengan pencarian, filter status aktif/nonaktif, pagination, isolasi kepemilikan data, serta hapus permanen/nonaktif aman.
- Pekerjaan yang selesai:
  - [x] Membuat `customers/index.php` (pencarian, tab filter aktif/nonaktif/semua, pagination, jumlah invoice per pelanggan)
  - [x] Membuat `customers/create.php` dan `customers/edit.php`
  - [x] Membuat `customers/delete.php` (POST+CSRF: hapus permanen jika 0 invoice, toggle `is_active` jika >= 1 invoice)
- File atau modul yang berubah: `customers/index.php`, `customers/create.php`, `customers/edit.php`, `customers/delete.php`, `docs/progress.md`
- Pengujian yang dilakukan: `php -l` pada seluruh file PHP modul pelanggan.
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `feat(customers): implement customer CRUD, search, and safe deactivation`
- Status: Done

---

## Stage 4 — Invoice Generator & Calculation Engine

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membangun generator invoice multi-item dengan perhitungan akurat BCMath di server, penomoran otomatis unik `INV-YYYYMM-XXXX`, modal live preview, snapshot historis, dan siklus hidup draft/terbit/revisi/batal.
- Pekerjaan yang selesai:
  - [x] Membuat `includes/invoice_service.php` (kalkulasi BCMath, penomoran `FOR UPDATE` + retry, transaksi DB, snapshot, duplikasi revisi, sinkronisasi `overdue`)
  - [x] Membuat `assets/js/invoice-form.js` (tambah/hapus baris dinamis, kalkulasi real-time Rupiah, tombol cepat pajak 0%/11%, modal live preview)
  - [x] Membuat `includes/invoice_form_fields.php`, `invoices/create.php`, `invoices/edit.php` (khusus draft), dan `invoices/update_status.php`
- File atau modul yang berubah: `includes/invoice_service.php`, `includes/invoice_form_fields.php`, `assets/js/invoice-form.js`, `invoices/create.php`, `invoices/edit.php`, `invoices/update_status.php`, `docs/progress.md`
- Pengujian yang dilakukan: `php -l` seluruh file PHP Stage 4 dan uji CLI kalkulasi BCMath (0%, 11%, diskon + pajak, kuantitas pecahan, penolakan nilai negatif/kosong).
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `feat(invoices): implement invoice generator, bcmath calculation, and revision workflow`
- Status: Done

---

## Stage 5 — PDF Generator & Invoice History

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membangun riwayat invoice dengan pencarian/filter/pagination, halaman detail berbasis snapshot historis, dan generator PDF A4 menggunakan Dompdf dengan embed logo base64.
- Pekerjaan yang selesai:
  - [x] Membuat `invoices/index.php` (tab status, pencarian nomor/pelanggan, filter rentang tanggal, pagination, badge "Dibayar Sebagian", tombol Preview & Unduh PDF)
  - [x] Membuat `invoices/detail.php` (tampilan snapshot dokumen, toolbar aksi kontekstual, tautan revisi, panel ringkasan pembayaran)
  - [x] Membuat `invoices/generate_pdf.php` (Dompdf A4 formal minimalis, `isRemoteEnabled => false`, embed logo PNG/JPG/WebP via base64 data URI, mode preview & download)
- File atau modul yang berubah: `invoices/index.php`, `invoices/detail.php`, `invoices/generate_pdf.php`, `docs/progress.md`
- Pengujian yang dilakukan: `php -l` seluruh file PHP Stage 5 serta uji render PDF Dompdf dengan logo PNG yang dihasilkan ekstensi GD.
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `feat(pdf): implement Dompdf invoice generator and invoice history`
- Status: Done

---

## Stage 6 — Payment Management & Dashboard

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Membangun pencatatan pembayaran bertahap/lunas dengan proteksi overpay & rollback hapus pembayaran, serta dashboard analitik real-time dengan grafik pendapatan bulanan Chart.js.
- Pekerjaan yang selesai:
  - [x] Membuat `payments/create.php` (POST+CSRF, `FOR UPDATE`, tolak overpay, otomatis ubah status menjadi `paid` saat lunas)
  - [x] Membuat `payments/delete.php` (POST+CSRF, hitung ulang sisa dan kembalikan status `paid` ke `sent`/`overdue`)
  - [x] Menghubungkan modal pembayaran dan daftar riwayat pembayaran pada `invoices/detail.php`
  - [x] Membangun `index.php` Dashboard lengkap: KPI cards aktual DB, grafik pendapatan bulanan Chart.js (6 bulan terakhir, offline bundle), daftar jatuh tempo, dan daftar invoice terbaru
- File atau modul yang berubah: `payments/create.php`, `payments/delete.php`, `index.php`, `docs/progress.md`
- Pengujian yang dilakukan: `php -l` seluruh file PHP Stage 6. Pengujian alur penuh pembayaran & dashboard akan diverifikasi di Stage 7 melalui `tests/verify_all.php`.
- Hasil pengujian: Lulus.
- Kendala: -
- Solusi: -
- Commit terkait: `feat(payments): add payment tracking, rollback, and analytics dashboard`
- Status: Done

---

## Stage 7 — Demo Seed, Testing, Bug Fixing & Finalization

- Tanggal mulai: 2026-12-27
- Tanggal selesai: 2026-12-27
- Target: Menyiapkan data demo fiktif 6 bulan, memverifikasi seluruh 12 Acceptance Criteria PRD secara otomatis, memperbaiki bug yang ditemukan, memperbarui dokumentasi, dan merilis `v1.0.0`.
- Pekerjaan yang selesai:
  - [x] Membuat `database/seed_demo.sql` idempoten (1 akun demo `demo@invoxa.local`, profil bisnis lengkap, 6 pelanggan fiktif termasuk 1 nonaktif, 10 invoice lintas 5 status & pembayaran bertahap, serta data pembayaran 6 bulan terakhir)
  - [x] Membuat `tests/verify_all.php` untuk menguji AC1–AC12 end-to-end via cURL + verifikasi DB + PDF logo GD + pemeriksaan nol PHP warning/error dan nol link CDN
  - [x] Memperbaiki urutan hapus `invoices` sebelum `users` di `seed_demo.sql` dan blok cleanup `tests/verify_all.php` (karena FK `customers` menggunakan `ON DELETE RESTRICT`)
  - [x] Memverifikasi `php -l` pada seluruh file PHP (di luar `vendor/`) dan akses junction `C:\xampp\htdocs\invoxa`
  - [x] Memperbarui `README.md` final dengan panduan instalasi lengkap, akun demo, dan cara menjalankan pengujian otomatis
- File atau modul yang berubah: `database/seed_demo.sql`, `tests/verify_all.php`, `README.md`, `docs/progress.md`
- Pengujian yang dilakukan: Import ulang `invoxa_db.sql` + `seed_demo.sql` (2x untuk verifikasi idempotensi), eksekusi `php tests/verify_all.php` terhadap `php -S 127.0.0.1:8088`, dan `php -l` seluruh file PHP.
- Hasil pengujian: Lulus 100% (51/51 pemeriksaan lulus, 0 gagal).
- Kendala: Cleanup `DELETE FROM users` gagal oleh FK `fk_invoices_customer` (`ON DELETE RESTRICT`).
- Solusi: Menghapus baris `invoices` milik user target terlebih dahulu sebelum menghapus `users` pada `seed_demo.sql` dan blok `finally` di `tests/verify_all.php`.
- Commit terkait: `test: add demo seed, full MVP verification suite, and final documentation`
- Status: Done

---

## Refactor — Versi Simple PWD (Pure CSS, Tanpa Bootstrap)

- Tanggal: 2026-12-29
- Tujuan: Menyederhanakan kode agar jauh lebih ringkas, mudah dibaca, dan mudah dijelaskan saat presentasi UAS Pemrograman Web Dasar, sekaligus mengganti Bootstrap dengan **100% CSS murni** (Variabel CSS, Flexbox, CSS Grid, Media Queries).
- Perubahan utama:
  - [x] Mengurangi jumlah file aplikasi PHP dari 28 file menjadi 14 file pendek yang lurus (`config/database.php`, `includes/auth.php`, `includes/layout.php`, `auth/*`, `customers/{index,form}.php`, `invoices/{index,create,detail,pdf}.php`, `settings/profile.php`, `index.php`)
  - [x] Menghapus Bootstrap & Bootstrap Icons dan mengganti seluruh tampilan dengan `assets/css/style.css` murni + ikon SVG inline minimalis + Vanilla JS (`assets/js/invoice.js`)
  - [x] Menyederhanakan skema `database/invoxa_db.sql` menjadi 6 tabel persis PRD dan memperbarui `database/seed_demo.sql`
  - [x] Menghapus abstraksi berlebih (`BCMath`, `FOR UPDATE`, `invoice_service.php` 584 baris, `verify_all.php` 600 baris) sambil tetap menjaga fitur MVP penuh dan keamanan inti (`password_hash`/`verify`, PDO prepared statements `?`, `htmlspecialchars`, cek `user_id`)
- Hasil verifikasi: `php -l` lulus (15 file), uji live cURL di `http://localhost:8080/invoxa` lulus **18/18 PASS**, 0 error PHP, 0 referensi Bootstrap, 0 link CDN.
- Commit terkait: `refactor: simplify codebase for PWD course and replace Bootstrap with pure CSS`

---

## Refactor — Hapus Login & Tambah Landing Page

- Tanggal: 2026-12-29
- Perubahan:
  - [x] Menghapus folder `auth/` (`login.php`, `register.php`, `logout.php`) dan `includes/auth.php`
  - [x] Membuat `includes/helpers.php` dengan `get_owner_id($pdo)` (otomatis memakai 1 workspace lokal tanpa login)
  - [x] Membuat **Landing Page** HTML5 semantik + CSS murni di `index.php` dan memindahkan Dashboard ke `dashboard.php`
  - [x] Memperbarui `includes/layout.php`, `assets/css/style.css`, dan seluruh halaman fitur agar mengarah ke `dashboard.php` dan `index.php`
- Hasil verifikasi: `php -l` lulus (13 file), 0 referensi auth lama, uji E2E live di `http://localhost:8080/invoxa` lulus **19/19 PASS**.
- Commit terkait: `refactor: remove login system and add landing page entry`

---

## Rapikan Struktur — Pisahkan Halaman Utama ke Folder `pages/`

- Tanggal: 2026-12-29
- Perubahan:
  - [x] Menghapus file logo sisa yang tidak dipakai (`uploads/logos/logo_u2_1073344347bb8255.png`, ~1.9 MB)
  - [x] Memindahkan `PRD_Invoxa.md` ke `docs/PRD_Invoxa.md`
  - [x] Mengelompokkan seluruh halaman utama aplikasi ke folder `pages/` (`dashboard.php`, `customers.php`, `customer_form.php`, `invoices.php`, `invoice_create.php`, `invoice_detail.php`, `invoice_pdf.php`, `profile.php`) dan menghapus folder lama `customers/`, `invoices/`, `settings/`
  - [x] Memperbarui semua link, `redirect()`, dan `require_once`
- Hasil verifikasi: `php -l` lulus (13 file), 0 stale path, uji E2E live di `http://localhost:8080/invoxa` lulus **15/15 PASS**.
- Commit terkait: `refactor: clean unused files and organize main pages into pages/ folder`
