<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Cek apakah ada pengguna yang sedang login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

/**
 * ID pengguna yang sedang login (atau null).
 */
function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Ambil data pengguna aktif dari database (sekali per request).
 *
 * @return array<string, mixed>|null
 */
function current_user(?PDO $pdo = null): ?array
{
    static $cached = null;
    if (!is_logged_in()) {
        return null;
    }
    if ($cached !== null && (int) $cached['id'] === current_user_id()) {
        return $cached;
    }

    $pdo = $pdo ?? get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([current_user_id()]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        return null;
    }

    $cached = $user;
    return $cached;
}

/**
 * Simpan session login baru dengan regenerasi session ID.
 *
 * @param array<string, mixed> $user
 */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = (string) $user['name'];
    $_SESSION['user_email'] = (string) $user['email'];
}

/**
 * Hapus session dan cookie autentikasi.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies') && PHP_SAPI !== 'cli') {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Proteksi halaman internal: redirect ke login bila belum autentikasi.
 */
function require_auth(): array
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login.php');
    }

    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Sesi Anda telah berakhir. Silakan login kembali.');
        redirect('auth/login.php');
    }

    return $user;
}

/**
 * Halaman tamu (login/register): redirect ke dashboard jika sudah login.
 */
function require_guest(): void
{
    if (is_logged_in() && current_user() !== null) {
        redirect('index.php');
    }
}
