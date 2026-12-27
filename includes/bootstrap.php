<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// Deteksi APP_BASE_PATH berdasarkan kedalaman direktori relatif terhadap APP_ROOT
// (aman terhadap NTFS junction di XAMPP htdocs maupun php -S).
if (!defined('APP_BASE_PATH')) {
    $configuredBase = '';
    $dbCfgFile = APP_ROOT . '/config/database.php';
    if (is_file($dbCfgFile)) {
        $tmpCfg = require $dbCfgFile;
        if (is_array($tmpCfg) && !empty($tmpCfg['base_url'])) {
            $configuredBase = rtrim((string) $tmpCfg['base_url'], '/');
        }
    }

    if ($configuredBase !== '') {
        define('APP_BASE_PATH', $configuredBase);
    } elseif (PHP_SAPI === 'cli' || empty($_SERVER['SCRIPT_FILENAME']) || empty($_SERVER['SCRIPT_NAME'])) {
        define('APP_BASE_PATH', '');
    } else {
        $rootReal = realpath(APP_ROOT) ?: APP_ROOT;
        $scriptReal = realpath($_SERVER['SCRIPT_FILENAME']) ?: $_SERVER['SCRIPT_FILENAME'];
        $dir = dirname($scriptReal);
        $depth = 0;

        while ($depth < 10) {
            if (strcasecmp($dir, $rootReal) === 0) {
                break;
            }
            $parent = dirname($dir);
            if ($parent === $dir) {
                $depth = 0;
                break;
            }
            $dir = $parent;
            $depth++;
        }

        $base = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
        for ($i = 0; $i <= $depth; $i++) {
            $base = dirname($base);
            $base = str_replace('\\', '/', $base);
        }

        $base = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');
        define('APP_BASE_PATH', $base);
    }
}

// Konfigurasi timezone Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Hardening session hanya saat bukan CLI atau belum aktif
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE_PATH === '' ? '/' : APP_BASE_PATH . '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once APP_ROOT . '/includes/db.php';

/**
 * Escaping HTML aman untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Membuat URL internal aplikasi dengan base path dinamis.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return APP_BASE_PATH === '' ? '/' : APP_BASE_PATH . '/';
    }
    return APP_BASE_PATH . '/' . $clean;
}

/**
 * Alias URL untuk aset statis.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Redirect HTTP lalu hentikan eksekusi.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Simpan pesan flash sementara ke session.
 */
function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        $_SESSION['_flash'] = [];
    }
    $_SESSION['_flash'][] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus seluruh pesan flash dari session.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Hasilkan atau kembalikan token CSRF aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Input hidden HTML untuk token CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi token CSRF pada request POST; hentikan dengan HTTP 403 bila tidak valid.
 */
function verify_csrf_or_abort(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>403 Forbidden</title></head>';
        echo '<body style="font-family:sans-serif;padding:2rem;"><h1>403 — Permintaan Tidak Valid</h1>';
        echo '<p>Token keamanan (CSRF) tidak cocok atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.</p>';
        echo '<p><a href="' . e(url('index.php')) . '">Kembali ke Dashboard</a></p></body></html>';
        exit;
    }
}

/**
 * Pembulatan string desimal BCMath (half-up).
 */
function bc_round(string $number, int $precision = 2): string
{
    $number = trim($number);
    if ($number === '' || !preg_match('/^-?\d+(\.\d+)?$/', $number)) {
        $number = '0';
    }
    $scale = max(0, $precision);
    $factor = '0.' . str_repeat('0', $scale) . '5';
    if (str_starts_with($number, '-')) {
        return bcsub($number, $factor, $scale);
    }
    return bcadd($number, $factor, $scale);
}

/**
 * Format angka menjadi format Rupiah Indonesia.
 * Menghilangkan ",00" jika nilai bulat; menampilkan 2 desimal jika ada sen.
 */
function format_rupiah(string|int|float|null $amount, bool $withPrefix = true): string
{
    $str = is_null($amount) ? '0' : (string) $amount;
    $rounded = bc_round($str, 2);
    $negative = str_starts_with($rounded, '-');
    $abs = ltrim($rounded, '-');

    [$intPart, $decPart] = array_pad(explode('.', $abs, 2), 2, '00');
    $decPart = str_pad(substr($decPart, 0, 2), 2, '0');

    $formattedInt = strrev(implode('.', str_split(strrev($intPart), 3)));
    $result = ($decPart === '00') ? $formattedInt : ($formattedInt . ',' . $decPart);

    if ($withPrefix) {
        return ($negative ? '-Rp ' : 'Rp ') . $result;
    }
    return ($negative ? '-' : '') . $result;
}

/**
 * Format angka kuantitas (tanpa nol desimal berlebih).
 */
function format_qty(string|int|float|null $qty): string
{
    $num = bc_round((string) ($qty ?? '0'), 2);
    [$intPart, $decPart] = array_pad(explode('.', $num, 2), 2, '00');
    $intFmt = strrev(implode('.', str_split(strrev($intPart), 3)));
    $decTrim = rtrim($decPart, '0');
    return $decTrim === '' ? $intFmt : ($intFmt . ',' . $decTrim);
}

/**
 * Format tanggal YYYY-MM-DD ke bahasa Indonesia (mis. 27 Des 2026).
 */
function format_date_id(?string $date, bool $longMonth = false): string
{
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }

    $shortMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $longMonths = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $day = (int) date('j', $ts);
    $month = (int) date('n', $ts);
    $year = date('Y', $ts);

    $monthName = $longMonth ? ($longMonths[$month] ?? '') : ($shortMonths[$month] ?? '');
    return sprintf('%d %s %s', $day, $monthName, $year);
}

/**
 * Label bahasa Indonesia untuk status invoice.
 */
function invoice_status_label(string $status): string
{
    return match ($status) {
        'draft' => 'Draft',
        'sent' => 'Terkirim',
        'paid' => 'Lunas',
        'overdue' => 'Jatuh Tempo',
        'cancelled' => 'Dibatalkan',
        default => ucfirst($status),
    };
}

/**
 * Badge HTML untuk status invoice (mendukung indikator "Dibayar Sebagian").
 */
function status_badge_html(string $status, bool $isPartial = false): string
{
    $class = match ($status) {
        'draft' => 'badge-status-draft',
        'sent' => 'badge-status-sent',
        'paid' => 'badge-status-paid',
        'overdue' => 'badge-status-overdue',
        'cancelled' => 'badge-status-cancelled',
        default => 'badge-status-draft',
    };

    $html = '<span class="badge-status ' . $class . '">' . e(invoice_status_label($status)) . '</span>';
    if ($isPartial && in_array($status, ['sent', 'overdue'], true)) {
        $html .= ' <span class="badge-status badge-status-partial">Dibayar Sebagian</span>';
    }
    return $html;
}

/**
 * Ambil profil bisnis milik user; fallback kosong bila belum dilengkapi.
 *
 * @return array<string, mixed>
 */
function get_business_profile(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM business_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if ($row) {
        return $row;
    }

    return [
        'user_id' => $userId,
        'business_name' => '',
        'owner_name' => '',
        'email' => '',
        'phone' => '',
        'address' => '',
        'logo' => null,
        'payment_info' => '',
    ];
}

/**
 * Mengecek apakah profil bisnis sudah memiliki informasi dasar yang memadai.
 *
 * @param array<string, mixed> $profile
 */
function is_business_profile_complete(array $profile): bool
{
    return trim((string) ($profile['business_name'] ?? '')) !== ''
        && trim((string) ($profile['payment_info'] ?? '')) !== '';
}

/**
 * Cek apakah menu sidebar sedang aktif.
 */
function nav_active(string $section, string $activeNav): string
{
    return $section === $activeNav ? 'active' : '';
}

/**
 * Normalisasi input desimal Indonesia/internasional (mis. "1.500.000,50" atau "1500000.50").
 */
function normalize_decimal_input(mixed $raw): ?string
{
    if (!is_string($raw) && !is_numeric($raw)) {
        return null;
    }
    $s = trim((string) $raw);
    if ($s === '') {
        return null;
    }
    // Hapus spasi & prefix Rp
    $s = preg_replace('/[^\d,.\-]/', '', $s) ?? '';
    if ($s === '' || $s === '-') {
        return null;
    }

    $hasComma = str_contains($s, ',');
    $hasDot = str_contains($s, '.');

    if ($hasComma && $hasDot) {
        // Format Indonesia: 1.500.000,50 vs US: 1,500,000.50
        if (strrpos($s, ',') > strrpos($s, '.')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
    } elseif ($hasComma) {
        $parts = explode(',', $s);
        if (count($parts) === 2 && strlen($parts[1]) <= 2) {
            $s = $parts[0] . '.' . $parts[1];
        } else {
            $s = str_replace(',', '', $s);
        }
    }

    if (!preg_match('/^-?\d+(\.\d+)?$/', $s)) {
        return null;
    }

    return $s;
}

/**
 * Daftar metode pembayaran standar.
 *
 * @return array<int, string>
 */
function payment_methods(): array
{
    return ['Transfer Bank', 'QRIS', 'Tunai', 'E-Wallet', 'Lainnya'];
}

/**
 * Path absolut direktori upload logo bisnis.
 */
function logo_upload_dir(): string
{
    return APP_ROOT . '/uploads/logos';
}

/**
 * Validasi nama file logo agar aman dari path traversal.
 */
function resolve_logo_path(?string $filename): ?string
{
    if (empty($filename)) {
        return null;
    }
    $safe = basename($filename);
    $full = logo_upload_dir() . '/' . $safe;
    if (!is_file($full)) {
        return null;
    }
    return $full;
}
