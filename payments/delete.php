<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$currentUser = require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('invoices/index.php');
}

verify_csrf_or_abort();

$pdo = get_db();
$userId = (int) $currentUser['id'];
$paymentId = (int) ($_POST['payment_id'] ?? 0);
$invoiceId = (int) ($_POST['invoice_id'] ?? 0);

if ($paymentId <= 0 || $invoiceId <= 0) {
    set_flash('danger', 'Data pembayaran tidak valid.');
    redirect('invoices/index.php');
}

$pdo->beginTransaction();
try {
    // Pastikan invoice milik user & kunci barisnya
    $lock = $pdo->prepare('SELECT id, invoice_number, total, status, due_date FROM invoices WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
    $lock->execute([$invoiceId, $userId]);
    $invoice = $lock->fetch();

    if (!$invoice) {
        $pdo->rollBack();
        set_flash('danger', 'Invoice tidak ditemukan atau bukan milik Anda.');
        redirect('invoices/index.php');
    }

    $payCheck = $pdo->prepare('SELECT id, amount FROM payments WHERE id = ? AND invoice_id = ? LIMIT 1');
    $payCheck->execute([$paymentId, $invoiceId]);
    $payment = $payCheck->fetch();

    if (!$payment) {
        $pdo->rollBack();
        set_flash('danger', 'Catatan pembayaran tidak ditemukan.');
        redirect('invoices/detail.php?id=' . $invoiceId);
    }

    $pdo->prepare('DELETE FROM payments WHERE id = ? AND invoice_id = ?')->execute([$paymentId, $invoiceId]);

    $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?');
    $paidStmt->execute([$invoiceId]);
    $newPaidTotal = bc_round((string) $paidStmt->fetchColumn(), 2);
    $totalInvoice = bc_round((string) $invoice['total'], 2);

    $msgExtra = '';
    if ($invoice['status'] === 'paid' && bccomp($newPaidTotal, $totalInvoice, 2) < 0) {
        $revertedStatus = ($invoice['due_date'] < date('Y-m-d')) ? 'overdue' : 'sent';
        $pdo->prepare('UPDATE invoices SET status = ? WHERE id = ? AND user_id = ?')
            ->execute([$revertedStatus, $invoiceId, $userId]);
        $msgExtra = ' Status invoice dikembalikan menjadi ' . invoice_status_label($revertedStatus) . '.';
    }

    $pdo->commit();
    set_flash('info', 'Catatan pembayaran sebesar ' . format_rupiah($payment['amount']) . ' telah dihapus.' . $msgExtra);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal menghapus pembayaran: ' . $ex->getMessage());
}

redirect('invoices/detail.php?id=' . $invoiceId);
