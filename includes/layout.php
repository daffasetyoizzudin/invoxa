<?php
// Layout utama aplikasi (HTML5 Semantik + CSS murni tanpa Bootstrap)

function tampil_header($judul, $menuAktif = '', $tombolKanan = '')
{
    global $pdo;
    $namaBisnis = 'Invoxa Workspace';
    if (isset($pdo)) {
        $row = $pdo->query('SELECT business_name, owner_name FROM business_profiles ORDER BY id ASC LIMIT 1')->fetch();
        if ($row) {
            $namaBisnis = $row['business_name'] ?: ($row['owner_name'] ?: 'Invoxa Workspace');
        }
    }
    $inisial = strtoupper(substr(trim($namaBisnis), 0, 1)) ?: 'I';

    $aktif = function ($kode) use ($menuAktif) {
        return $kode === $menuAktif ? ' active' : '';
    };
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> — Invoxa</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-layout">
    <!-- Overlay gelap untuk sidebar mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- Sidebar Navigasi -->
    <aside class="sidebar" id="sidebar">
        <a href="<?= e(url('pages/dashboard.php')) ?>" class="brand">
            <span class="brand-logo">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
            </span>
            <span>
                <strong class="brand-name">Invoxa</strong>
                <small class="brand-tag">Invoice Manager</small>
            </span>
        </a>

        <div class="nav-label">Menu Utama</div>
        <nav class="nav-menu">
            <a href="<?= e(url('pages/dashboard.php')) ?>" class="nav-link<?= $aktif('dashboard') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="<?= e(url('pages/invoices.php')) ?>" class="nav-link<?= $aktif('invoices') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span>Riwayat Invoice</span>
            </a>
            <a href="<?= e(url('pages/invoice_create.php')) ?>" class="nav-link<?= $aktif('invoice_create') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                <span>Buat Invoice</span>
            </a>
            <a href="<?= e(url('pages/customers.php')) ?>" class="nav-link<?= $aktif('customers') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Pelanggan</span>
            </a>
        </nav>

        <div class="nav-label">Pengaturan</div>
        <nav class="nav-menu">
            <a href="<?= e(url('pages/profile.php')) ?>" class="nav-link<?= $aktif('profile') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 9h1m4 0h1M9 13h1m4 0h1"/></svg>
                <span>Profil Bisnis</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-avatar"><?= e($inisial) ?></span>
                <div class="user-text">
                    <div class="user-name"><?= e($namaBisnis) ?></div>
                    <div class="user-email">Workspace Lokal</div>
                </div>
            </div>
            <a href="<?= e(url('index.php')) ?>" class="btn btn-logout">
                &larr; Halaman Utama
            </a>
        </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="btn-menu" id="btn-menu" aria-label="Buka menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <h1 class="page-title"><?= e($judul) ?></h1>
            </div>
            <div class="topbar-right">
                <?php if ($tombolKanan !== ''): ?>
                    <?= $tombolKanan ?>
                <?php else: ?>
                    <a href="<?= e(url('pages/invoice_create.php')) ?>" class="btn btn-primary btn-sm">+ Buat Invoice</a>
                <?php endif; ?>
            </div>
        </header>

        <main class="content">
            <?php tampil_flash(); ?>
    <?php
}

function tampil_footer($scripts = [])
{
    ?>
        </main>
        <footer class="footer">
            <span>&copy; <?= date('Y') ?> <strong>Invoxa</strong> — Invoice Management System untuk Freelancer &amp; UMKM</span>
            <span>Mata uang: IDR (Rp)</span>
        </footer>
    </div>
</div>

<script src="<?= e(url('assets/js/invoice.js')) ?>"></script>
<?php foreach ($scripts as $src): ?>
    <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
