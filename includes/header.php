<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? 'dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$topbarActions = $topbarActions ?? '';
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Invoxa</title>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php require APP_ROOT . '/includes/sidebar.php'; ?>

    <div class="app-main">
        <header class="app-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Buka menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="h5 fw-bold mb-0 text-truncate"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?>
                        <div class="text-muted small text-truncate"><?= e($pageSubtitle) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <?php if ($topbarActions !== ''): ?>
                    <?= $topbarActions ?>
                <?php else: ?>
                    <a href="<?= e(url('invoices/create.php')) ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-lg"></i>
                        <span class="d-none d-sm-inline">Buat Invoice</span>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <main class="app-content">
            <?php if (!empty($flashes)): ?>
                <div class="mb-3">
                    <?php foreach ($flashes as $flash): ?>
                        <?php
                        $fType = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
                        $fIcon = match ($fType) {
                            'success' => 'bi-check-circle-fill',
                            'danger' => 'bi-exclamation-octagon-fill',
                            'warning' => 'bi-exclamation-triangle-fill',
                            default => 'bi-info-circle-fill',
                        };
                        ?>
                        <div class="alert alert-<?= e($fType) ?> alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm mb-2"
                             role="alert"
                             <?= $fType === 'success' ? 'data-autohide="true"' : '' ?>>
                            <i class="bi <?= e($fIcon) ?>"></i>
                            <div><?= e((string) $flash['message']) ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
