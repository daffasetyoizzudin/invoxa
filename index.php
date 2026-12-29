<?php
require_once __DIR__ . '/includes/helpers.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoxa — Invoice Management System untuk Freelancer &amp; UMKM</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="lp-body">

    <!-- Navigasi Atas -->
    <header class="lp-header">
        <div class="lp-container lp-nav">
            <a href="<?= e(url('index.php')) ?>" class="lp-brand">
                <span class="brand-logo">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                </span>
                <span class="lp-brand-name">Invoxa</span>
            </a>

            <nav class="lp-links">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="<?= e(url('pages/dashboard.php')) ?>" class="btn btn-primary btn-sm">Masuk Aplikasi &rarr;</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- Bagian Hero -->
        <section class="lp-hero">
            <div class="lp-container lp-hero-grid">
                <div>
                    <span class="lp-pill">Untuk Freelancer &amp; UMKM Indonesia</span>
                    <h1 class="lp-title">Buat &amp; Kelola Invoice Digital Lebih Cepat, Rapi, dan Akurat.</h1>
                    <p class="lp-desc">
                        Tinggalkan cara manual di Word dan spreadsheet. Hitung diskon serta pajak otomatis, cetak dokumen PDF A4 profesional, dan pantau pembayaran pelanggan langsung dalam satu aplikasi web.
                    </p>
                    <div class="btn-group">
                        <a href="<?= e(url('pages/dashboard.php')) ?>" class="btn btn-primary btn-lg">Buka Dashboard &rarr;</a>
                        <a href="<?= e(url('pages/invoice_create.php')) ?>" class="btn btn-outline btn-lg">+ Buat Invoice</a>
                    </div>
                </div>

                <!-- Ilustrasi Kartu Invoice -->
                <div class="lp-mockup">
                    <div class="lp-mock-top">
                        <div>
                            <div class="lp-mock-brand">Studio Karya Digital</div>
                            <div class="small text-muted">Kepada: PT Kopi Nusantara</div>
                        </div>
                        <div class="text-right">
                            <span class="badge badge-paid">Lunas</span>
                            <div class="small fw-bold mt-1">INV-202612-0001</div>
                        </div>
                    </div>
                    <div class="lp-mock-row">
                        <span>Desain UI Website</span>
                        <strong>Rp 1.500.000</strong>
                    </div>
                    <div class="lp-mock-row">
                        <span>Pengembangan Front-End</span>
                        <strong>Rp 1.500.000</strong>
                    </div>
                    <div class="lp-mock-row small text-muted">
                        <span>Diskon 10% &bull; Pajak 11%</span>
                        <span>DPP Rp 2.700.000</span>
                    </div>
                    <div class="lp-mock-total">
                        <span>Total Tagihan</span>
                        <span>Rp 2.997.000</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bagian Fitur -->
        <section id="fitur" class="lp-section">
            <div class="lp-container">
                <div class="lp-sec-head">
                    <h2>Fitur Utama Invoxa</h2>
                    <p class="text-muted">Dirancang ringkas agar proses penagihan bisnis Anda selesai dalam hitungan menit.</p>
                </div>

                <div class="lp-feature-grid">
                    <article class="lp-feature-card">
                        <div class="lp-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="12" y2="14"/></svg>
                        </div>
                        <h3>Invoice Multi-Item &amp; Otomatis</h3>
                        <p>Tambahkan banyak item produk/jasa dengan nomor unik otomatis, kalkulasi diskon &amp; pajak real-time, serta modal live preview.</p>
                    </article>

                    <article class="lp-feature-card">
                        <div class="lp-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        </div>
                        <h3>Cetak PDF A4 (Dompdf)</h3>
                        <p>Pratinjau langsung di browser atau unduh sebagai dokumen PDF rapi lengkap dengan logo bisnis dan info rekening Anda.</p>
                    </article>

                    <article class="lp-feature-card">
                        <div class="lp-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </div>
                        <h3>Pembayaran Bertahap</h3>
                        <p>Catat DP maupun pelunasan, hitung sisa tagihan otomatis, deteksi jatuh tempo, dan rollback status jika ada salah catat.</p>
                    </article>

                    <article class="lp-feature-card">
                        <div class="lp-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                        <h3>Dashboard &amp; Grafik</h3>
                        <p>Pantau jumlah invoice lunas, belum lunas, jatuh tempo, dan grafik pendapatan bulanan 6 bulan terakhir dengan Chart.js.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- Bagian Cara Kerja -->
        <section id="cara-kerja" class="lp-section lp-section-alt">
            <div class="lp-container">
                <div class="lp-sec-head">
                    <h2>Cara Kerja Sederhana</h2>
                    <p class="text-muted">Hanya 3 langkah untuk mulai menagih pelanggan secara profesional.</p>
                </div>

                <div class="lp-steps-grid">
                    <div class="lp-step">
                        <span class="lp-step-num">1</span>
                        <h3>Tambah Data Pelanggan</h3>
                        <p>Simpan nama, email, telepon, dan alamat klien agar bisa dipakai ulang tanpa mengetik lagi.</p>
                    </div>
                    <div class="lp-step">
                        <span class="lp-step-num">2</span>
                        <h3>Buat &amp; Cetak Invoice</h3>
                        <p>Masukkan item, atur diskon atau pajak, lihat preview langsung, terbitkan, lalu unduh PDF A4.</p>
                    </div>
                    <div class="lp-step">
                        <span class="lp-step-num">3</span>
                        <h3>Catat Pembayaran</h3>
                        <p>Catat pembayaran sebagian atau penuh. Status otomatis menjadi Lunas dan grafik langsung terbarui.</p>
                    </div>
                </div>

                <div class="lp-cta">
                    <h2>Siap Mengelola Tagihan Bisnis Anda?</h2>
                    <p class="text-muted mb-3">Langsung masuk ke dashboard tanpa perlu login — semua data tersimpan di MySQL lokal.</p>
                    <a href="<?= e(url('pages/dashboard.php')) ?>" class="btn btn-primary btn-lg">Masuk ke Dashboard &rarr;</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="lp-footer">
        <div class="lp-container lp-footer-inner">
            <span>&copy; <?= date('Y') ?> <strong>Invoxa</strong> — Invoice Management System</span>
            <span>PHP Native &bull; MySQL &bull; Pure CSS &bull; Vanilla JS &bull; Dompdf &bull; Chart.js</span>
        </div>
    </footer>

</body>
</html>
