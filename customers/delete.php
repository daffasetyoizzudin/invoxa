<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$currentUser = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('customers/index.php');
}

verify_csrf_or_abort();

$pdo = get_db();
$userId = (int) $currentUser['id'];
$customerId = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, name, is_active FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$customerId, $userId]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('danger', 'Data pelanggan tidak ditemukan atau bukan milik Anda.');
    redirect('customers/index.php');
}

$cntStmt = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE customer_id = ? AND user_id = ?');
$cntStmt->execute([$customerId, $userId]);
$invoiceCount = (int) $cntStmt->fetchColumn();

if ($invoiceCount === 0) {
    $del = $pdo->prepare('DELETE FROM customers WHERE id = ? AND user_id = ?');
    $del->execute([$customerId, $userId]);
    set_flash('success', 'Pelanggan "' . $customer['name'] . '" berhasil dihapus permanen.');
} else {
    $newActive = ((int) $customer['is_active'] === 1) ? 0 : 1;
    $upd = $pdo->prepare('UPDATE customers SET is_active = ? WHERE id = ? AND user_id = ?');
    $upd->execute([$newActive, $customerId, $userId]);

    if ($newActive === 0) {
        set_flash('info', 'Pelanggan "' . $customer['name'] . '" dinonaktifkan karena sudah memiliki ' . $invoiceCount . ' invoice terkait.');
    } else {
        set_flash('success', 'Pelanggan "' . $customer['name'] . '" berhasil diaktifkan kembali.');
    }
}

redirect('customers/index.php');
