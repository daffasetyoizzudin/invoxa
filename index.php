<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];
$businessProfile = get_business_profile($pdo, $userId);

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan aktivitas penagihan dan pembayaran Anda.';
$activeNav = 'dashboard';
require APP_ROOT . '/includes/header.php';
?>

<?php if (!is_business_profile_complete($businessProfile)): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-building-exclamation fs-5"></i>
            <span class="small">Profil bisnis Anda belum lengkap. Lengkapi nama bisnis &amp; informasi rekening agar tampil profesional di setiap invoice.</span>
        </div>
        <a href="<?= e(url('settings/profile.php')) ?>" class="btn btn-sm btn-warning fw-semibold">Lengkapi Profil</a>
    </div>
<?php endif; ?>

<div class="inv-card p-4">
    <h2 class="h6 fw-bold mb-1">Selamat datang, <?= e((string) $currentUser['name']) ?>!</h2>
    <p class="text-muted small mb-0">
        Kerangka autentikasi dan profil bisnis sudah aktif. Data metrik dan grafik pendapatan akan diaktifkan pada Stage 6.
    </p>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
