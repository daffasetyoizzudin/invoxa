<?php
// File bantu utama: koneksi DB, session flash message, format Rupiah/tanggal, & pemilik workspace
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Buat link internal otomatis dengan awalan BASE_URL
function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Redirect halaman
function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

// Cegah XSS: bungkus semua teks output dari user/database dengan e()
function e($teks)
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

// Ambil ID pemilik workspace (tanpa sistem login, pakai 1 akun default)
function get_owner_id($pdo)
{
    $id = $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
    if ($id) {
        return (int) $id;
    }

    // Jika database masih kosong, buat 1 pemilik default otomatis
    $hash = password_hash('default-local-only', PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)')
        ->execute(['Pemilik Bisnis', 'owner@invoxa.local', $hash]);
    $newId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO business_profiles (user_id, business_name, owner_name, email) VALUES (?, ?, ?, ?)')
        ->execute([$newId, 'Bisnis Saya', 'Pemilik Bisnis', 'owner@invoxa.local']);

    return $newId;
}

// Simpan pesan notifikasi sementara ke session
function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

// Ambil dan tampilkan notifikasi sekali pakai
function tampil_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $tipe  = e($_SESSION['flash']['tipe']);
    $pesan = e($_SESSION['flash']['pesan']);
    unset($_SESSION['flash']);
    echo "<div class=\"alert alert-{$tipe}\" role=\"alert\">{$pesan}</div>";
}

// Format angka menjadi Rupiah Indonesia (contoh: Rp 1.500.000)
function format_rupiah($angka)
{
    $nilai = (float) $angka;
    $bulat = ($nilai == floor($nilai));
    $hasil = $bulat
        ? number_format($nilai, 0, ',', '.')
        : number_format($nilai, 2, ',', '.');
    return 'Rp ' . $hasil;
}

// Format tanggal YYYY-MM-DD ke bahasa Indonesia (contoh: 27 Des 2026)
function format_tanggal($tgl)
{
    if (empty($tgl)) {
        return '-';
    }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($tgl);
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

// Label bahasa Indonesia untuk status invoice
function label_status($status)
{
    $map = [
        'draft'     => 'Draft',
        'sent'      => 'Terkirim',
        'paid'      => 'Lunas',
        'overdue'   => 'Jatuh Tempo',
        'cancelled' => 'Dibatalkan',
    ];
    return $map[$status] ?? ucfirst($status);
}

// Tampilan badge warna untuk status invoice
function badge_status($status, $dibayar_sebagian = false)
{
    $label = e(label_status($status));
    $html  = "<span class=\"badge badge-" . e($status) . "\">{$label}</span>";
    if ($dibayar_sebagian && ($status === 'sent' || $status === 'overdue')) {
        $html .= ' <span class="badge badge-partial">Dibayar Sebagian</span>';
    }
    return $html;
}

// Ubah otomatis invoice 'sent' yang melewati jatuh tempo menjadi 'overdue'
function sync_overdue($pdo, $userId)
{
    $stmt = $pdo->prepare(
        "UPDATE invoices SET status = 'overdue'
         WHERE user_id = ? AND status = 'sent' AND due_date < CURDATE()"
    );
    $stmt->execute([$userId]);
}
