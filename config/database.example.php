<?php
/**
 * Salin file ini menjadi config/database.php dan sesuaikan dengan kredensial lokal Anda.
 * Jangan pernah melakukan commit file config/database.php ke repository GitHub.
 */

return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'dbname' => 'invoxa_db',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    // Opsional: biarkan kosong agar APP_BASE_PATH dideteksi otomatis
    'base_url' => '',
];
