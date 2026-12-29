<?php
// Contoh konfigurasi database — salin menjadi config/database.php
define('BASE_URL', '/invoxa'); // Ubah ke '' jika pakai php -S

$host = '127.0.0.1';
$db   = 'invoxa_db';
$user = 'root';
$pass = '';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
