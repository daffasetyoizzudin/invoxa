<?php
declare(strict_types=1);

$checks = [
    'PHP >= 8.1' => PHP_VERSION_ID >= 80100,
    'Ekstensi PDO MySQL' => extension_loaded('pdo_mysql'),
    'Ekstensi BCMath' => extension_loaded('bcmath'),
    'Ekstensi GD (Logo PDF)' => extension_loaded('gd'),
    'Dompdf (vendor/autoload.php)' => is_file(__DIR__ . '/vendor/autoload.php'),
    'Aset Offline Bootstrap 5' => is_file(__DIR__ . '/assets/vendor/bootstrap/css/bootstrap.min.css'),
    'Aset Offline Chart.js' => is_file(__DIR__ . '/assets/vendor/chartjs/chart.umd.min.js'),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoxa — Setup Stage 0</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <div class="container py-5" style="max-width: 720px;">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-receipt-cutoff fs-4"></i>
                    </div>
                    <div>
                        <h1 class="h4 fw-bold mb-0">Invoxa</h1>
                        <p class="text-muted small mb-0">Invoice Management System — Stage 0 Setup Check</p>
                    </div>
                </div>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($checks as $label => $ok): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($ok): ?>
                                <span class="badge bg-success-subtle text-success rounded-pill px-3">OK</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3">Belum</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="small text-muted mb-0">PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>
</body>
</html>
