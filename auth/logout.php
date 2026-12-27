<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf_or_abort();
logout_user();

// Mulai sesi baru singkat untuk menampilkan pesan flash di halaman login
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}
set_flash('info', 'Anda telah berhasil keluar dari Invoxa.');
redirect('auth/login.php');
