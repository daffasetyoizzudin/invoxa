<?php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Alamat email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        // Cek apakah email sudah dipakai
        $cek = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $hash]);
            $userId = (int) $pdo->lastInsertId();

            // Buat baris profil bisnis awal untuk user baru
            $prof = $pdo->prepare('INSERT INTO business_profiles (user_id, owner_name, email) VALUES (?, ?, ?)');
            $prof->execute([$userId, $name, $email]);

            session_regenerate_id(true);
            $_SESSION['user_id']    = $userId;
            $_SESSION['user_name']  = $name;
            $_SESSION['user_email'] = $email;

            set_flash('success', 'Akun berhasil dibuat! Lengkapi Profil Bisnis agar tampil di invoice.');
            redirect('index.php');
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

        <h1 class="auth-title">Buat Akun Baru</h1>
        <p class="auth-sub">Mulai buat dan kelola invoice digital dengan mudah.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label class="label" for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" class="input" value="<?= e($name) ?>" placeholder="Contoh: Raka Pratama" required autofocus>
            </div>
            <div class="form-group">
                <label class="label" for="email">Email</label>
                <input type="email" id="email" name="email" class="input" value="<?= e($email) ?>" placeholder="nama@email.com" required>
            </div>
            <div class="form-group">
                <label class="label" for="password">Password</label>
                <input type="password" id="password" name="password" class="input" minlength="8" placeholder="Minimal 8 karakter" required>
            </div>
            <div class="form-group">
                <label class="label" for="password_confirm">Konfirmasi Password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="input" minlength="8" placeholder="Ulangi password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block mt-2">Daftar &amp; Masuk</button>
        </form>

        <p class="auth-link">
            Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>"><strong>Masuk di sini</strong></a>
        </p>
    </div>
</body>
</html>
