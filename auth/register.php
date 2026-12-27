<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_guest();

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $errors[] = 'Masukkan alamat email yang valid (maksimal 100 karakter).';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = get_db();

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();
            try {
                $ins = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
                $ins->execute([$name, $email, $hash]);
                $userId = (int) $pdo->lastInsertId();

                $prof = $pdo->prepare(
                    'INSERT INTO business_profiles (user_id, business_name, owner_name, email) VALUES (?, ?, ?, ?)'
                );
                $prof->execute([$userId, '', $name, $email]);

                $pdo->commit();

                login_user([
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                ]);
                set_flash('success', 'Akun berhasil dibuat! Lengkapi Profil Bisnis Anda agar tampil maksimal di invoice PDF.');
                redirect('index.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex instanceof PDOException && (int) ($ex->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'Email tersebut sudah terdaftar.';
                } else {
                    $errors[] = 'Terjadi kesalahan saat membuat akun. Silakan coba lagi.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — Invoxa</title>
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
                <h2 class="h3 fw-bold mb-3">Mulai buat invoice digital pertama Anda.</h2>
                <p class="text-white-50 mb-4">
                    Satu akun pribadi untuk mengelola data pelanggan, invoice, PDF, dan riwayat pembayaran secara aman dan terisolasi.
                </p>
                <div class="d-flex flex-column gap-2 small text-white-50">
                    <div><i class="bi bi-shield-check text-info me-2"></i>Data antar pengguna terisolasi penuh</div>
                    <div><i class="bi bi-file-earmark-pdf text-info me-2"></i>Snapshot otomatis menjaga invoice lama</div>
                    <div><i class="bi bi-graph-up-arrow text-info me-2"></i>Ringkasan pendapatan real-time</div>
                </div>
            </div>
            <div class="small text-white-50 pt-4 border-top border-light border-opacity-10">
                Gratis &amp; siap digunakan secara lokal
            </div>
        </div>

        <div class="col-lg-7 p-4 p-sm-5 d-flex flex-column justify-content-center">
            <div class="d-flex align-items-center gap-2 mb-4 d-lg-none">
                <span class="app-brand-icon"><i class="bi bi-receipt-cutoff"></i></span>
                <span class="fw-bold fs-4">Invoxa</span>
            </div>

            <div class="mb-4">
                <h1 class="h4 fw-bold mb-1">Buat Akun Baru</h1>
                <p class="text-muted small mb-0">Isi data berikut untuk mulai menggunakan Invoxa.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2 small border-0" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('auth/register.php')) ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="name" class="form-label fw-medium small">Nama Lengkap</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= e($name) ?>" maxlength="100" placeholder="Contoh: Raka Pratama" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium small">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" maxlength="100" placeholder="nama@bisnis.com" required>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label for="password" class="form-label fw-medium small">Password</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="password_confirm" class="form-label fw-medium small">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-person-plus me-1"></i> Daftar &amp; Masuk
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Sudah punya akun?
                <a href="<?= e(url('auth/login.php')) ?>" class="text-primary fw-semibold text-decoration-none">Masuk di sini</a>
            </p>
        </div>
    </div>

    <script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
