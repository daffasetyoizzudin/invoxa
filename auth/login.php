<?php
require_once __DIR__ . '/../includes/auth.php';

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int) $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            redirect('index.php');
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Invoxa</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-logo">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </span>
            <div>
                <strong style="font-size:20px;display:block;line-height:1.1;">Invoxa</strong>
                <small class="text-muted">Invoice Management System</small>
            </div>
        </div>

        <h1 class="auth-title">Masuk ke Akun</h1>
        <p class="auth-sub">Kelola pelanggan, invoice, PDF, dan pembayaran Anda.</p>

        <?php tampil_flash(); ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label class="label" for="email">Email</label>
                <input type="email" id="email" name="email" class="input" value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus>
            </div>
            <div class="form-group">
                <label class="label" for="password">Password</label>
                <input type="password" id="password" name="password" class="input" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block mt-2">Masuk</button>
        </form>

        <p class="auth-link">
            Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>"><strong>Daftar sekarang</strong></a>
        </p>
    </div>
</body>
</html>
