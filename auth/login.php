<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_guest();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors[] = 'Password wajib diisi.';
    }

    if (empty($errors)) {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password'])) {
            $errors[] = 'Email atau password yang Anda masukkan salah.';
        } else {
            login_user($user);
            set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            redirect('index.php');
        }
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Invoxa</title>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-page">
    <div class="auth-card row g-0">
        <div class="col-lg-5 auth-hero d-none d-lg-flex">
            <div>
                <div class="d-flex align-items-center gap-2 mb-5">
                    <span class="app-brand-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <div>
                        <div class="fw-bold fs-4 lh-1 text-white">Invoxa</div>
                        <small class="text-white-50">Invoice Management System</small>
                    </div>
                </div>
                <h2 class="h3 fw-bold mb-3">Kelola tagihan lebih cepat, rapi, dan profesional.</h2>
                <p class="text-white-50 mb-4">
                    Buat invoice multi-item, hitung diskon dan pajak otomatis, unduh PDF siap kirim, dan pantau pembayaran pelanggan dalam satu dashboard.
                </p>
                <div class="d-flex flex-column gap-2 small text-white-50">
                    <div><i class="bi bi-check2-circle text-info me-2"></i>Kalkulasi otomatis presisi Rupiah</div>
                    <div><i class="bi bi-check2-circle text-info me-2"></i>Ekspor invoice PDF A4 dengan logo bisnis</div>
                    <div><i class="bi bi-check2-circle text-info me-2"></i>Pelacakan pembayaran bertahap &amp; jatuh tempo</div>
                </div>
            </div>
            <div class="small text-white-50 pt-4 border-top border-light border-opacity-10">
                Untuk Freelancer &amp; UMKM Indonesia
            </div>
        </div>

        <div class="col-lg-7 p-4 p-sm-5 d-flex flex-column justify-content-center">
            <div class="d-flex align-items-center gap-2 mb-4 d-lg-none">
                <span class="app-brand-icon"><i class="bi bi-receipt-cutoff"></i></span>
                <span class="fw-bold fs-4">Invoxa</span>
            </div>

            <div class="mb-4">
                <h1 class="h4 fw-bold mb-1">Masuk ke Akun Anda</h1>
                <p class="text-muted small mb-0">Masukkan email dan password yang sudah terdaftar.</p>
            </div>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small border-0" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2 small border-0" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('auth/login.php')) ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label fw-medium small">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@bisnis.com" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-medium small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Belum punya akun?
                <a href="<?= e(url('auth/register.php')) ?>" class="text-primary fw-semibold text-decoration-none">Daftar sekarang</a>
            </p>
        </div>
    </div>

    <script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
