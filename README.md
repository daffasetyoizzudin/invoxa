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


