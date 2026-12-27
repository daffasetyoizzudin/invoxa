<?php
declare(strict_types=1);

/**
 * Mengembalikan konfigurasi database lokal dari config/database.php.
 *
 * @return array<string, mixed>
 */
function get_db_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = dirname(__DIR__) . '/config/database.php';
    if (!is_file($configPath)) {
        throw new RuntimeException(
            'File konfigurasi config/database.php belum ditemukan. Salin config/database.example.php menjadi config/database.php terlebih dahulu.'
        );
    }

    $loaded = require $configPath;
    if (!is_array($loaded)) {
        throw new RuntimeException('Format config/database.php tidak valid.');
    }

    $config = array_merge([
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'invoxa_db',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'base_url' => '',
    ], $loaded);

    return $config;
}

/**
 * Mengembalikan koneksi PDO singleton dengan prepared statements asli.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = get_db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        (int) $cfg['port'],
        $cfg['dbname'],
        $cfg['charset']
    );

    $pdo = new PDO($dsn, (string) $cfg['username'], (string) $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
