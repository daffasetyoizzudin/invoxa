<?php
declare(strict_types=1);

$activeNav = $activeNav ?? '';
$sidebarUser = $currentUser ?? ['name' => 'Pengguna', 'email' => ''];
$initials = '';
$parts = preg_split('/\s+/', trim((string) ($sidebarUser['name'] ?? 'U'))) ?: [];
foreach (array_slice($parts, 0, 2) as $p) {
    if ($p !== '') {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'U';
}

$renderNavContent = static function () use ($activeNav, $sidebarUser, $initials): void {
?>
    <a href="<?= e(url('index.php')) ?>" class="app-brand">
        <span class="app-brand-icon"><i class="bi bi-receipt-cutoff"></i></span>
        <span>
            <span class="app-brand-name d-block">Invoxa</span>
            <span class="app-brand-tag d-block">Invoice Manager</span>
        </span>
    </a>

    <div class="sidebar-section-label">Menu Utama</div>
    <nav class="nav flex-column sidebar-nav">
        <a class="nav-link <?= nav_active('dashboard', $activeNav) ?>" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>
        <a class="nav-link <?= nav_active('invoices', $activeNav) ?>" href="<?= e(url('invoices/index.php')) ?>">
            <i class="bi bi-file-earmark-text"></i>
            <span>Invoice</span>
        </a>
        <a class="nav-link <?= nav_active('invoice_create', $activeNav) ?>" href="<?= e(url('invoices/create.php')) ?>">
            <i class="bi bi-plus-circle"></i>
            <span>Buat Invoice</span>
        </a>
        <a class="nav-link <?= nav_active('customers', $activeNav) ?>" href="<?= e(url('customers/index.php')) ?>">
            <i class="bi bi-people"></i>
            <span>Pelanggan</span>
        </a>
    </nav>

    <div class="sidebar-section-label">Pengaturan</div>
    <nav class="nav flex-column sidebar-nav">
        <a class="nav-link <?= nav_active('profile', $activeNav) ?>" href="<?= e(url('settings/profile.php')) ?>">
            <i class="bi bi-building-gear"></i>
            <span>Profil Bisnis</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="sidebar-user-avatar"><?= e($initials) ?></span>
            <div class="overflow-hidden">
                <div class="text-white fw-semibold small text-truncate"><?= e((string) ($sidebarUser['name'] ?? '')) ?></div>
                <div class="text-secondary small text-truncate" style="font-size: 0.72rem;"><?= e((string) ($sidebarUser['email'] ?? '')) ?></div>
            </div>
        </div>
        <form action="<?= e(url('auth/logout.php')) ?>" method="post" data-confirm="Keluar dari akun Invoxa?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2 opacity-75">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
<?php
};
?>

<!-- Sidebar Desktop -->
<aside class="app-sidebar d-none d-lg-flex">
    <?php $renderNavContent(); ?>
</aside>

<!-- Sidebar Mobile (Offcanvas) -->
<div class="offcanvas offcanvas-start app-sidebar-mobile d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25 pb-2">
        <span class="offcanvas-title text-white fw-bold" id="mobileSidebarLabel">Menu</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?php $renderNavContent(); ?>
    </div>
</div>
