# INVOXA --- Product Requirements Document (PRD)

**Produk:** Invoxa --- Invoice Management System for Freelancers & UMKM\
**Versi dokumen:** 1.0\
**Status:** Draft untuk pengembangan proyek kuliah\
**Teknologi utama:** PHP Native, MySQL, XAMPP, HTML, CSS, JavaScript\
**Repository:** GitHub (dibuat oleh tim/pengembang)

------------------------------------------------------------------------

## 1. Ringkasan Produk

Invoxa adalah aplikasi berbasis web yang membantu freelancer dan pelaku
Usaha Mikro, Kecil, dan Menengah (UMKM) membuat serta mengelola invoice
secara digital. Aplikasi menyediakan pengelolaan data pelanggan,
pembuatan invoice, perhitungan subtotal/diskon/pajak/total secara
otomatis, pembuatan dokumen PDF, pencatatan pembayaran, dan riwayat
transaksi.

Tujuan Invoxa adalah membuat proses penagihan lebih cepat, mengurangi
kesalahan perhitungan, serta menyimpan informasi pelanggan dan transaksi
secara terorganisir.

## 2. Latar Belakang Masalah

Freelancer dan UMKM masih dapat mengandalkan dokumen Word, spreadsheet,
atau pesan singkat untuk membuat tagihan. Cara tersebut dapat
menimbulkan beberapa kendala:

1.  Format invoice harus dibuat berulang kali.
2.  Perhitungan kuantitas, harga, diskon, pajak, dan total berisiko
    salah.
3.  Data pelanggan tersebar di berbagai dokumen atau aplikasi.
4.  Riwayat tagihan dan status pembayaran sulit dipantau.
5.  Dokumen transaksi tidak tersimpan dalam satu sistem terpusat.

Invoxa dirancang untuk menyatukan proses tersebut dalam satu aplikasi
web.

## 3. Tujuan Produk

-   Mempermudah pembuatan invoice.
-   Menyimpan dan mengelola data pelanggan.
-   Menghitung subtotal, diskon, pajak, dan total secara otomatis.
-   Menghasilkan invoice yang dapat diunduh atau dicetak sebagai PDF.
-   Mencatat status dan riwayat pembayaran.
-   Menampilkan ringkasan aktivitas invoice pada dashboard.

## 4. Target Pengguna

  -----------------------------------------------------------------------
  Pengguna                            Kebutuhan utama
  ----------------------------------- -----------------------------------
  Freelancer                          Membuat tagihan untuk pekerjaan
                                      desain, pemrograman, fotografi,
                                      penulisan, dan jasa lainnya.

  Pelaku UMKM                         Membuat tagihan untuk penjualan
                                      produk atau layanan.

  Pemilik usaha kecil                 Mengelola pelanggan, invoice, dan
                                      status pembayaran.
  -----------------------------------------------------------------------

Contoh penggunaan: - Freelancer desain membuat invoice untuk klien
setelah menyelesaikan desain logo. - Pemilik usaha membuat invoice untuk
pelanggan yang membeli beberapa produk. - Penyedia jasa fotografi
membuat tagihan berdasarkan paket layanan.

## 5. Ruang Lingkup Produk

### 5.1 Fitur MVP (wajib untuk versi pertama)

1.  Registrasi, login, dan logout.
2.  Dashboard ringkasan.
3.  Pengelolaan data pelanggan (CRUD).
4.  Pembuatan dan pengelolaan invoice.
5.  Penambahan beberapa item produk/jasa dalam satu invoice.
6.  Perhitungan subtotal, diskon, pajak, dan total.
7.  Preview dan unduh/cetak invoice PDF.
8.  Riwayat invoice dengan pencarian dan filter dasar.
9.  Pembaruan status pembayaran.
10. Pengaturan profil bisnis.

### 5.2 Fitur di luar MVP (opsional/pengembangan berikutnya)

-   Beberapa template invoice.
-   Grafik pendapatan yang lebih lengkap.
-   Ekspor laporan ke Excel/CSV.
-   Pengiriman invoice melalui email.
-   Katalog produk dan jasa.
-   Pengingat jatuh tempo otomatis.
-   Integrasi payment gateway.

Fitur opsional tidak perlu dikerjakan sebelum seluruh fitur MVP berjalan
dengan baik.

## 6. Kebutuhan Fungsional

### FR-01 --- Autentikasi

-   Pengguna dapat membuat akun dengan nama, email, dan password.
-   Pengguna dapat login dan logout.
-   Password harus disimpan dalam bentuk hash, bukan teks biasa.
-   Halaman internal hanya dapat diakses oleh pengguna yang sudah login.
-   Setiap pengguna hanya dapat melihat dan mengubah data miliknya
    sendiri.

### FR-02 --- Dashboard

Dashboard menampilkan data yang dihitung dari database, antara lain: -
Jumlah seluruh invoice. - Jumlah invoice yang sudah dibayar. - Jumlah
invoice yang belum lunas. - Total nilai invoice yang sudah dibayar. -
Jumlah pelanggan. - Daftar invoice terbaru. - Grafik pendapatan bulanan
(dapat menjadi bagian MVP jika waktu memungkinkan).

### FR-03 --- Manajemen Pelanggan

Pengguna dapat: - Menambahkan pelanggan. - Melihat daftar dan detail
pelanggan. - Mengubah data pelanggan. - Menghapus pelanggan yang belum
memiliki keterkaitan transaksi, atau menonaktifkannya jika sudah
digunakan. - Mencari pelanggan berdasarkan nama.

Data pelanggan: - Nama. - Email. - Nomor telepon. - Alamat. - Waktu data
dibuat.

### FR-04 --- Pembuatan Invoice

Pengguna dapat membuat invoice dengan informasi: - Nomor invoice yang
unik dan dibuat otomatis. - Pelanggan. - Tanggal penerbitan. - Tanggal
jatuh tempo. - Satu atau lebih item produk/jasa. - Kuantitas dan harga
satuan setiap item. - Diskon (opsional). - Pajak (opsional). - Catatan
tambahan. - Informasi pembayaran dari profil bisnis.

Pengguna dapat melihat preview sebelum menerbitkan atau menyimpan
invoice.

### FR-05 --- Perhitungan Otomatis

Rumus perhitungan:

**Subtotal**

``` text
Subtotal = jumlah seluruh (kuantitas x harga satuan)
```

**Diskon**

``` text
Diskon = subtotal x (persentase diskon / 100)
```

**Dasar pengenaan pajak**

``` text
DPP = subtotal - diskon
```

**Pajak**

``` text
Pajak = DPP x (tarif pajak / 100)
```

**Total**

``` text
Total = DPP + pajak
```

Ketentuan: - Tarif pajak dan diskon dapat diatur sesuai kebutuhan
transaksi. - Tarif pajak 0% harus dapat dipilih. - Tarif 11% pada contoh
atau data uji hanya simulasi, bukan ketentuan pajak universal. -
JavaScript dapat menampilkan estimasi perhitungan secara langsung. - PHP
harus menghitung dan memvalidasi ulang nilai akhir di server sebelum
disimpan. - Gunakan tipe `DECIMAL` untuk nilai uang, bukan `FLOAT`.

### FR-06 --- PDF Invoice

Pengguna dapat melihat dan mengunduh invoice sebagai PDF. Dokumen
sekurang-kurangnya memuat: - Identitas bisnis/pengirim. - Identitas
pelanggan. - Nomor invoice. - Tanggal penerbitan dan jatuh tempo. -
Daftar item, kuantitas, dan harga. - Subtotal, diskon, pajak, dan
total. - Catatan dan informasi pembayaran.

Library yang direkomendasikan: **Dompdf**.

### FR-07 --- Riwayat Invoice

Pengguna dapat: - Melihat semua invoice miliknya. - Membuka detail
invoice. - Mencari berdasarkan nomor invoice atau nama pelanggan. -
Memfilter berdasarkan tanggal dan status. - Mengunduh ulang PDF. -
Memperbarui status pembayaran sesuai hak dan aturan sistem.

Status invoice yang disarankan: - `draft`: masih disusun. - `sent`:
sudah diterbitkan/dikirim. - `paid`: sudah lunas. - `overdue`: belum
lunas dan melewati jatuh tempo. - `cancelled`: dibatalkan.

Status `overdue` dapat ditentukan berdasarkan tanggal jatuh tempo selama
invoice belum lunas atau dibatalkan.

### FR-08 --- Pembayaran

Untuk mendukung pembayaran bertahap: - Satu invoice dapat memiliki
beberapa catatan pembayaran. - Sistem menghitung total pembayaran yang
sudah diterima. - Sistem menghitung sisa tagihan. - Status menjadi
`paid` ketika jumlah pembayaran telah melunasi total tagihan. - Jumlah
pembayaran tidak boleh melebihi sisa tagihan, kecuali kebijakan bisnis
secara khusus mengizinkannya.

### FR-09 --- Profil Bisnis

Pengguna dapat mengatur: - Nama bisnis. - Nama pemilik. - Email. - Nomor
telepon. - Alamat. - Logo. - Informasi rekening atau metode pembayaran.

Informasi tersebut dapat ditampilkan pada invoice.

## 7. Aturan Bisnis

1.  Pengguna harus login untuk mengakses fitur internal.
2.  Setiap data utama harus memiliki relasi ke pemilik akun.
3.  Nomor invoice harus unik.
4.  Invoice minimal memiliki satu item.
5.  Kuantitas harus lebih besar dari nol.
6.  Harga satuan, diskon, pajak, dan nominal pembayaran tidak boleh
    negatif.
7.  Perhitungan final harus dilakukan atau diverifikasi di sisi server.
8.  Invoice yang sudah diterbitkan tidak boleh diubah sembarangan;
    perubahan harus mengikuti mekanisme revisi atau pembatalan.
9.  Invoice yang dibatalkan tidak dihitung sebagai pendapatan.
10. Status `paid` hanya diberikan jika seluruh tagihan telah dibayar.
11. Invoice yang melewati jatuh tempo dan belum lunas dapat ditandai
    `overdue`.
12. Data invoice lama sebaiknya menyimpan snapshot informasi bisnis dan
    pelanggan agar perubahan profil tidak mengubah dokumen historis.
13. Penyimpanan invoice dan seluruh itemnya harus dilakukan dalam satu
    transaksi database agar tidak ada data invoice yang tersimpan
    sebagian.

## 8. Kebutuhan Nonfungsional

### Keamanan

-   Gunakan `password_hash()` dan `password_verify()`.
-   Gunakan prepared statements (PDO atau MySQLi) untuk query database.
-   Validasi input pada frontend dan backend.
-   Terapkan pemeriksaan kepemilikan data pada setiap operasi baca,
    ubah, dan hapus.
-   Gunakan session dengan konfigurasi yang aman.
-   Terapkan proteksi CSRF pada form yang mengubah data.
-   Jangan menyimpan password atau kredensial database di repository
    GitHub.

### Kinerja

-   Gunakan query yang efisien.
-   Tambahkan indeks pada kolom yang sering dicari atau digunakan untuk
    relasi.
-   Batasi jumlah data yang ditampilkan per halaman jika diperlukan.

### Kemudahan penggunaan

-   Navigasi konsisten.
-   Form mudah dipahami.
-   Pesan kesalahan dan keberhasilan jelas.
-   Tampilan responsif pada desktop dan perangkat mobile.

### Keandalan

-   Gunakan transaksi database saat menyimpan invoice dan item.
-   Validasi konsistensi nilai invoice.
-   Sediakan prosedur backup database.
-   Tangani kegagalan proses PDF dan penyimpanan dengan pesan yang
    jelas.

## 9. Rancangan Database

Nama database: `invoxa_db`

### 9.1 Tabel `users`

  Kolom        Tipe data              Keterangan
  ------------ ---------------------- ------------------
  id           INT, PK, AI            ID pengguna
  name         VARCHAR(100)           Nama
  email        VARCHAR(100), UNIQUE   Email login
  password     VARCHAR(255)           Password hash
  created_at   DATETIME               Waktu registrasi

### 9.2 Tabel `business_profiles`

  Kolom           Tipe data      Keterangan
  --------------- -------------- ----------------------
  id              INT, PK, AI    ID profil
  user_id         INT, FK        Pemilik profil
  business_name   VARCHAR(150)   Nama bisnis
  owner_name      VARCHAR(100)   Nama pemilik
  email           VARCHAR(100)   Email bisnis
  phone           VARCHAR(25)    Nomor telepon
  address         TEXT           Alamat
  logo            VARCHAR(255)   Path logo
  payment_info    TEXT           Informasi pembayaran

### 9.3 Tabel `customers`

  Kolom        Tipe data      Keterangan
  ------------ -------------- ----------------
  id           INT, PK, AI    ID pelanggan
  user_id      INT, FK        Pemilik data
  name         VARCHAR(100)   Nama pelanggan
  email        VARCHAR(100)   Email
  phone        VARCHAR(25)    Nomor telepon
  address      TEXT           Alamat
  created_at   DATETIME       Waktu dibuat

### 9.4 Tabel `invoices`

  Kolom              Tipe data             Keterangan
  ------------------ --------------------- ---------------------
  id                 INT, PK, AI           ID invoice
  user_id            INT, FK               Pemilik invoice
  customer_id        INT, FK               Pelanggan
  invoice_number     VARCHAR(50), UNIQUE   Nomor invoice
  issue_date         DATE                  Tanggal terbit
  due_date           DATE                  Tanggal jatuh tempo
  subtotal           DECIMAL(15,2)         Subtotal
  discount_percent   DECIMAL(5,2)          Persentase diskon
  discount_amount    DECIMAL(15,2)         Nominal diskon
  tax_percent        DECIMAL(5,2)          Tarif pajak
  tax_amount         DECIMAL(15,2)         Nominal pajak
  total              DECIMAL(15,2)         Total tagihan
  status             VARCHAR(20)           Status invoice
  notes              TEXT                  Catatan
  created_at         DATETIME              Waktu dibuat

### 9.5 Tabel `invoice_items`

  Kolom         Tipe data       Keterangan
  ------------- --------------- -----------------
  id            INT, PK, AI     ID item
  invoice_id    INT, FK         Invoice terkait
  item_name     VARCHAR(150)    Nama item
  description   TEXT            Deskripsi
  quantity      DECIMAL(10,2)   Kuantitas
  unit_price    DECIMAL(15,2)   Harga satuan
  subtotal      DECIMAL(15,2)   Total item

### 9.6 Tabel `payments`

  Kolom            Tipe data       Keterangan
  ---------------- --------------- --------------------
  id               INT, PK, AI     ID pembayaran
  invoice_id       INT, FK         Invoice terkait
  amount           DECIMAL(15,2)   Nominal pembayaran
  payment_date     DATE            Tanggal pembayaran
  payment_method   VARCHAR(50)     Metode pembayaran
  notes            TEXT            Catatan

### 9.7 Relasi ERD

``` mermaid
erDiagram
    USERS ||--o| BUSINESS_PROFILES : has
    USERS ||--o{ CUSTOMERS : owns
    USERS ||--o{ INVOICES : creates
    CUSTOMERS ||--o{ INVOICES : receives
    INVOICES ||--|{ INVOICE_ITEMS : contains
    INVOICES ||--o{ PAYMENTS : receives

    USERS {
        int id PK
        varchar name
        varchar email
        varchar password
    }
    BUSINESS_PROFILES {
        int id PK
        int user_id FK
        varchar business_name
    }
    CUSTOMERS {
        int id PK
        int user_id FK
        varchar name
    }
    INVOICES {
        int id PK
        int user_id FK
        int customer_id FK
        varchar invoice_number
        decimal total
        varchar status
    }
    INVOICE_ITEMS {
        int id PK
        int invoice_id FK
        varchar item_name
        decimal quantity
        decimal unit_price
    }
    PAYMENTS {
        int id PK
        int invoice_id FK
        decimal amount
        date payment_date
    }
```

**Catatan database:** untuk implementasi yang lebih aman, pastikan
relasi pelanggan dan invoice juga memvalidasi `user_id` pemiliknya.
Snapshot data bisnis dan pelanggan dapat disimpan pada invoice atau
tabel detail snapshot agar dokumen lama tetap konsisten.

## 10. Teknologi yang Digunakan

  Teknologi        Kegunaan
  ---------------- -----------------------------------------
  HTML5            Struktur halaman
  CSS3             Tampilan
  JavaScript       Interaksi dan kalkulasi awal di browser
  Bootstrap 5      Komponen UI responsif (opsional)
  PHP Native       Backend dan logika aplikasi
  MySQL            Database relasional
  XAMPP            Server lokal untuk pengembangan
  phpMyAdmin       Administrasi database
  Dompdf           Pembuatan PDF
  Chart.js         Grafik dashboard (opsional)
  Git dan GitHub   Version control dan dokumentasi progres

Untuk proyek kuliah ini, PHP Native direkomendasikan agar konsep routing
sederhana, session, CRUD, query database, validasi, dan business logic
dapat dipelajari secara langsung. Gunakan PDO atau MySQLi dengan
prepared statements.

## 11. Arsitektur Sistem

``` mermaid
flowchart TD
    A[Pengguna / Browser] --> B[Frontend HTML CSS JavaScript]
    B --> C[PHP Backend]
    C --> D[Autentikasi dan Session]
    C --> E[Manajemen Pelanggan]
    C --> F[Manajemen Invoice]
    C --> G[Manajemen Pembayaran]
    F --> H[Logika Perhitungan]
    D --> I[(MySQL)]
    E --> I
    F --> I
    G --> I
    F --> J[Dompdf]
    J --> K[Dokumen PDF]
```

## 12. Struktur Folder yang Disarankan

``` text
invoxa/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── header.php
│   ├── sidebar.php
│   ├── footer.php
│   └── functions.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── customers/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   └── delete.php
├── invoices/
│   ├── index.php
│   ├── create.php
│   ├── detail.php
│   ├── edit.php
│   ├── update_status.php
│   └── generate_pdf.php
├── payments/
│   └── create.php
├── settings/
│   └── profile.php
├── database/
│   └── invoxa_db.sql
├── .gitignore
├── README.md
└── index.php
```

Struktur dapat berkembang mengikuti implementasi. Jangan membuat semua
file sekaligus; buat folder dan file saat tahap terkait mulai
dikerjakan.

## 13. User Flow

``` mermaid
flowchart TD
    A([Mulai]) --> B[Login / Registrasi]
    B --> C[Dashboard]
    C --> D[Kelola Pelanggan]
    D --> E[Pilih atau Tambah Pelanggan]
    E --> F[Buat Invoice]
    F --> G[Tambah Item Produk/Jasa]
    G --> H[Hitung Subtotal, Diskon, Pajak, Total]
    H --> I[Preview Invoice]
    I --> J[Simpan / Terbitkan Invoice]
    J --> K[Generate PDF]
    K --> L[Riwayat Invoice]
    L --> M[Catat Pembayaran]
    M --> N[Perbarui Status]
    N --> O[Dashboard Diperbarui]
```

## 14. Tahapan Pengembangan dan GitHub Tracking

Pengembangan dilakukan secara bertahap. Setiap tahap harus memiliki
target, hasil yang dapat diperiksa, pengujian, dan catatan progres di
GitHub. Dengan demikian, riwayat kontribusi dan perkembangan proyek
dapat dilihat melalui commit, issue, pull request, milestone, dan
release.

### Tahap 0 --- Project Setup & Planning

**Tujuan:** menyiapkan repository dan fondasi proyek.

Pekerjaan: - Membuat repository GitHub bernama `invoxa`. - Membuat
README awal. - Menambahkan file PRD. - Menentukan struktur folder
awal. - Membuat file `.gitignore`. - Menyiapkan XAMPP dan project
lokal. - Menyiapkan database kosong `invoxa_db`.

Output: - Repository GitHub tersedia. - PRD dan README tersedia. -
Project dapat dibuka dari localhost. - Database berhasil dibuat.

Contoh commit:

``` bash
git add .
git commit -m "docs: add project PRD and initial setup"
git push origin main
```

### Tahap 1 --- Database Design & Connection

**Tujuan:** membangun struktur database dan menghubungkannya ke PHP.

Pekerjaan: - Membuat enam tabel utama. - Menentukan primary key dan
foreign key. - Menentukan tipe data dan constraint. - Membuat file
koneksi database. - Menguji koneksi PHP ke MySQL.

Output: - File SQL tersedia di repository. - Database dapat diimpor
melalui phpMyAdmin. - PHP berhasil terhubung ke MySQL.

Contoh commit:

``` bash
git add .
git commit -m "feat(database): create initial schema and connection"
git push origin main
```

### Tahap 2 --- UI Layout & Authentication

**Tujuan:** membuat kerangka antarmuka dan autentikasi pengguna.

Pekerjaan: - Membuat layout utama. - Membuat halaman login dan
registrasi. - Membuat proses autentikasi PHP. - Membuat session dan
logout. - Membatasi akses halaman internal. - Menguji validasi form dan
password hashing.

Output: - Pengguna dapat registrasi, login, dan logout. - Halaman
internal terlindungi. - Tampilan dasar aplikasi konsisten.

Contoh commit:

``` bash
git add .
git commit -m "feat(auth): implement registration and login"
git push origin main
```

### Tahap 3 --- Customer Management

**Tujuan:** membuat pengelolaan data pelanggan.

Pekerjaan: - Membuat halaman daftar pelanggan. - Membuat form tambah
pelanggan. - Membuat fitur edit dan hapus. - Membuat pencarian
pelanggan. - Memastikan setiap pengguna hanya mengakses pelanggan
miliknya.

Output: - CRUD pelanggan berjalan. - Data tersimpan di MySQL. - Validasi
dan pembatasan akses berjalan.

Contoh commit:

``` bash
git add .
git commit -m "feat(customers): implement customer management"
git push origin main
```

### Tahap 4 --- Invoice Generator & Calculation

**Tujuan:** membangun fitur inti aplikasi.

Pekerjaan: - Membuat nomor invoice otomatis dan unik. - Membuat form
invoice. - Menghubungkan invoice dengan pelanggan. - Menambahkan
beberapa item produk/jasa. - Menghitung subtotal, diskon, pajak, dan
total. - Memvalidasi perhitungan di PHP. - Menyimpan invoice dan item
dalam transaksi database.

Output: - Invoice dapat dibuat dan disimpan. - Perhitungan sesuai dengan
rumus. - Satu invoice dapat memiliki beberapa item. - Nomor invoice
tidak duplikat.

Contoh commit:

``` bash
git add .
git commit -m "feat(invoices): implement invoice generator and calculation"
git push origin main
```

### Tahap 5 --- PDF Generator & Invoice History

**Tujuan:** menghasilkan dokumen invoice dan menampilkan riwayat.

Pekerjaan: - Memasang Dompdf melalui Composer. - Membuat template PDF. -
Membuat preview invoice. - Membuat fitur unduh/cetak PDF. - Membuat
daftar dan detail invoice. - Menambahkan pencarian dan filter.

Output: - PDF dapat dihasilkan dan dibuka. - Riwayat invoice tampil dari
database. - Pengguna dapat mengunduh ulang invoice.

Contoh commit:

``` bash
git add .
git commit -m "feat(pdf): generate invoice PDF and history"
git push origin main
```

### Tahap 6 --- Payment Management & Dashboard

**Tujuan:** mencatat pembayaran dan menampilkan ringkasan bisnis.

Pekerjaan: - Membuat pencatatan pembayaran. - Mendukung pembayaran
bertahap. - Menghitung sisa tagihan. - Memperbarui status invoice. -
Membuat kartu ringkasan dashboard. - Menambahkan grafik jika waktu
memungkinkan.

Output: - Pembayaran tersimpan. - Status invoice sesuai jumlah
pembayaran. - Dashboard mengambil data aktual dari database.

Contoh commit:

``` bash
git add .
git commit -m "feat(payments): add payment tracking and dashboard"
git push origin main
```

### Tahap 7 --- Testing, Bug Fixing & Finalization

**Tujuan:** memastikan fitur utama berjalan dan proyek siap
didemonstrasikan.

Pekerjaan: - Menguji seluruh alur dari registrasi sampai pembayaran. -
Menguji validasi input. - Menguji akses data antar pengguna. - Menguji
perhitungan dengan beberapa skenario. - Menguji pembuatan PDF. -
Memperbaiki bug. - Memperbarui README dan dokumentasi instalasi. -
Menyiapkan data demo yang tidak menggunakan data pribadi nyata.

Output: - Fitur MVP lolos pengujian. - Dokumentasi instalasi tersedia. -
Repository memiliki versi final yang dapat ditandai.

Contoh commit:

``` bash
git add .
git commit -m "test: complete MVP testing and final fixes"
git push origin main
```

### 14.1 Cara Mencatat Progres di GitHub

Gunakan fitur GitHub berikut agar progres proyek tercatat dengan rapi:

  -----------------------------------------------------------------------
  Fitur GitHub                        Fungsi
  ----------------------------------- -----------------------------------
  Repository                          Tempat menyimpan seluruh source
                                      code dan dokumentasi.

  Commit                              Mencatat perubahan kode atau
                                      dokumen dari waktu ke waktu.

  Issues                              Mencatat tugas, bug, dan pekerjaan
                                      yang harus diselesaikan.

  Milestones                          Mengelompokkan issue berdasarkan
                                      tahap pengembangan.

  Projects                            Papan kerja untuk memantau status
                                      tugas.

  Pull Requests                       Mencatat usulan perubahan sebelum
                                      digabungkan ke branch utama.

  Releases / Tags                     Menandai versi proyek yang sudah
                                      selesai pada titik tertentu.
  -----------------------------------------------------------------------

**Contoh status pada GitHub Projects:** - `Backlog` --- pekerjaan belum
dimulai. - `To Do` --- pekerjaan siap dikerjakan. - `In Progress` ---
sedang dikerjakan. - `Review` --- menunggu pemeriksaan atau pengujian. -
`Done` --- selesai dan sudah diverifikasi.

**Contoh issue:**

``` text
[STAGE 1] Membuat struktur tabel customers

Deskripsi:
Membuat tabel customers dengan relasi ke tabel users.

Checklist:
- [ ] Membuat tabel customers
- [ ] Menambahkan primary key
- [ ] Menambahkan foreign key user_id
- [ ] Menambahkan constraint yang diperlukan
- [ ] Menguji insert, update, dan delete
```

Buat satu milestone untuk setiap tahap, misalnya: -
`Stage 0 - Project Setup` - `Stage 1 - Database` -
`Stage 2 - Authentication` - `Stage 3 - Customer Management` -
`Stage 4 - Invoice Generator` - `Stage 5 - PDF & History` -
`Stage 6 - Payments & Dashboard` - `Stage 7 - Testing & Finalization`

Selesaikan issue setelah pekerjaan benar-benar selesai dan diuji. Jangan
menandai tugas `Done` hanya karena file sudah dibuat.

### 14.2 Strategi Branch Git

Untuk proyek individu, gunakan alur sederhana: - `main`: versi yang
stabil dan dapat dijalankan. - `feature/nama-fitur`: pengembangan fitur
tertentu. - `fix/nama-bug`: perbaikan bug.

Contoh:

``` bash
git switch -c feature/customer-management

# Kerjakan fitur pelanggan

git add .
git commit -m "feat(customers): add customer CRUD"
git push -u origin feature/customer-management
```

Setelah fitur diuji, gabungkan melalui Pull Request ke `main`. Untuk
perubahan dokumentasi kecil, commit langsung ke `main` masih dapat
diterima jika proyek dikerjakan sendiri. Hindari melakukan seluruh
pekerjaan dalam satu commit besar di akhir.

### 14.3 Format Commit

Gunakan pola:

``` text
type(scope): short description
```

Contoh tipe: - `feat`: menambahkan fitur. - `fix`: memperbaiki bug. -
`docs`: memperbarui dokumentasi. - `style`: perubahan format/tampilan
tanpa perubahan logika. - `refactor`: merapikan kode tanpa mengubah
perilaku. - `test`: menambah atau memperbarui pengujian. - `chore`:
konfigurasi atau pekerjaan pemeliharaan.

Contoh:

``` bash
git commit -m "feat(auth): add user registration"
git commit -m "feat(customers): add customer search"
git commit -m "fix(invoice): correct tax calculation"
git commit -m "docs: update installation guide"
```

Commit harus menggambarkan perubahan yang benar-benar dilakukan. Jangan
membuat commit palsu atau mengubah tanggal commit hanya untuk terlihat
memiliki progres.

### 14.4 Catatan Progres per Tahap

Simpan catatan ringkas dalam `docs/progress.md` atau pada issue dan
milestone GitHub.

Template catatan:

``` markdown
## Stage [Nomor] — [Nama Tahap]

- Tanggal mulai:
- Tanggal selesai:
- Target:
- Pekerjaan yang selesai:
  - [x] ...
  - [ ] ...
- File atau modul yang berubah:
- Pengujian yang dilakukan:
- Hasil pengujian:
- Kendala:
- Solusi:
- Commit terkait:
- Status: In Progress / Review / Done
```

Dengan cara ini, riwayat pengembangan dapat ditelusuri melalui GitHub
dan ringkasan hasil tiap tahap juga terdokumentasi.

## 15. Acceptance Criteria

  -----------------------------------------------------------------------
  No.                     Pengujian               Kriteria keberhasilan
  ----------------------- ----------------------- -----------------------
  1                       Registrasi              Akun tersimpan dan
                                                  email unik terjaga.

  2                       Login                   Pengguna dapat masuk
                                                  dengan kredensial
                                                  benar.

  3                       Proteksi halaman        Pengguna belum login
                                                  tidak dapat membuka
                                                  halaman internal.

  4                       Data pelanggan          CRUD berjalan dan data
                                                  tersimpan di MySQL.

  5                       Isolasi data            Pengguna tidak dapat
                                                  mengakses data pengguna
                                                  lain.

  6                       Pembuatan invoice       Invoice tersimpan
                                                  dengan nomor unik.

  7                       Banyak item             Invoice dapat memuat
                                                  lebih dari satu item.

  8                       Kalkulasi               Subtotal, diskon,
                                                  pajak, dan total sesuai
                                                  perhitungan.

  9                       PDF                     PDF dapat diunduh
                                                  dengan isi yang benar.

  10                      Riwayat                 Invoice dapat dicari
                                                  dan difilter.

  11                      Pembayaran              Pembayaran dan sisa
                                                  tagihan tercatat dengan
                                                  benar.

  12                      Dashboard               Ringkasan sesuai data
                                                  transaksi aktual.
  -----------------------------------------------------------------------

## 16. Risiko dan Mitigasi

  -----------------------------------------------------------------------
  Risiko                              Mitigasi
  ----------------------------------- -----------------------------------
  Perhitungan invoice tidak konsisten Validasi ulang perhitungan di PHP
                                      dan uji dengan beberapa skenario.

  Data pengguna tertukar              Selalu filter query berdasarkan ID
                                      pengguna yang sedang login.

  Nomor invoice duplikat              Gunakan constraint UNIQUE dan
                                      mekanisme pembentukan nomor yang
                                      aman.

  Penyimpanan invoice tidak lengkap   Gunakan transaksi database.

  PDF berbeda dari data invoice       Ambil data PDF dari invoice yang
                                      tersimpan, bukan dari input
                                      browser.

  Scope terlalu besar                 Prioritaskan MVP dan tunda fitur
                                      opsional.

  Source code atau kredensial bocor   Gunakan `.gitignore` dan file
                                      konfigurasi lokal yang tidak
                                      di-commit.
  -----------------------------------------------------------------------

## 17. Setup Lokal untuk Pengembang

Prasyarat: - XAMPP dengan Apache, PHP, dan MySQL. - Composer. - Git. -
Browser. - Akun GitHub.

Langkah awal: 1. Clone repository ke folder `htdocs` XAMPP. 2. Jalankan
Apache dan MySQL dari XAMPP Control Panel. 3. Buka phpMyAdmin. 4. Buat
database `invoxa_db` atau impor file SQL dari folder `database`. 5.
Salin konfigurasi contoh menjadi konfigurasi lokal. 6. Sesuaikan host,
nama database, username, dan password MySQL. 7. Instal dependency PHP
menggunakan Composer jika file `composer.json` tersedia. 8. Buka
aplikasi melalui `http://localhost/invoxa`.

**Penting:** jangan commit password database, secret, file konfigurasi
lokal, atau data pelanggan sungguhan. Sediakan file contoh seperti
`.env.example` atau `config/database.example.php` tanpa kredensial asli.

## 18. Kriteria Penyelesaian Proyek

Versi MVP Invoxa dianggap selesai apabila: - Semua fitur wajib pada
ruang lingkup MVP berjalan. - Database dapat dibuat dari file SQL yang
ada di repository. - Aplikasi dapat dijalankan mengikuti petunjuk
README. - Perhitungan invoice telah diuji. - PDF berhasil dihasilkan. -
Data antar pengguna terlindungi. - Tidak ada bug kritis yang menghalangi
alur utama. - Riwayat pengembangan dapat ditelusuri melalui commit,
issue, dan milestone GitHub.

------------------------------------------------------------------------

## Catatan Pengembangan

Dokumen PRD ini merupakan acuan awal. Jika ada perubahan kebutuhan
selama pengerjaan, perbarui dokumen dan catat perubahan penting melalui
commit atau issue GitHub. Kerjakan proyek per tahap, uji setiap fitur
sebelum melanjutkan, dan pastikan setiap tahap memiliki hasil yang bisa
ditunjukkan saat presentasi.
