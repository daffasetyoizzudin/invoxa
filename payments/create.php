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
$invoiceId = (int) ($_POST['invoice_id'] ?? 0);

if ($invoiceId <= 0) {
    set_flash('danger', 'Invoice tidak valid.');
    redirect('invoices/index.php');
}

$amountNorm = normalize_decimal_input($_POST['amount'] ?? null);
$paymentDate = trim((string) ($_POST['payment_date'] ?? ''));
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));

$allowedMethods = payment_methods();
if (!in_array($paymentMethod, $allowedMethods, true)) {
    set_flash('danger', 'Metode pembayaran tidak valid.');
    redirect('invoices/detail.php?id=' . $invoiceId);
}

try {
    $paymentDate = validate_iso_date($paymentDate, 'Tanggal pembayaran');
} catch (InvalidArgumentException $ex) {
    set_flash('danger', $ex->getMessage());
    redirect('invoices/detail.php?id=' . $invoiceId);
}

if ($amountNorm === null || bccomp($amountNorm, '0', 4) <= 0) {
    set_flash('danger', 'Nominal pembayaran harus lebih besar dari nol.');
    redirect('invoices/detail.php?id=' . $invoiceId);
}
$amount = bc_round($amountNorm, 2);

$pdo->beginTransaction();
try {
    $lock = $pdo->prepare('SELECT id, invoice_number, total, status FROM invoices WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
    $lock->execute([$invoiceId, $userId]);
    $invoice = $lock->fetch();

    if (!$invoice) {
        $pdo->rollBack();
        set_flash('danger', 'Invoice tidak ditemukan atau bukan milik Anda.');
        redirect('invoices/index.php');
    }

    if (!in_array($invoice['status'], ['sent', 'overdue'], true)) {
        $pdo->rollBack();
        set_flash('warning', 'Pembayaran hanya dapat dicatat untuk invoice berstatus Terkirim atau Jatuh Tempo.');
        redirect('invoices/detail.php?id=' . $invoiceId);
    }

    $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?');
    $paidStmt->execute([$invoiceId]);
    $totalPaid = bc_round((string) $paidStmt->fetchColumn(), 2);
    $totalInvoice = bc_round((string) $invoice['total'], 2);
    $remaining = bcsub($totalInvoice, $totalPaid, 2);

    if (bccomp($amount, $remaining, 2) > 0) {
        $pdo->rollBack();
        set_flash('danger', 'Nominal pembayaran (' . format_rupiah($amount) . ') melebihi sisa tagihan (' . format_rupiah($remaining) . ').');
        redirect('invoices/detail.php?id=' . $invoiceId);
    }

    $ins = $pdo->prepare(
        'INSERT INTO payments (invoice_id, amount, payment_date, payment_method, notes)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $invoiceId,
        $amount,
        $paymentDate,
        $paymentMethod,
        $notes !== '' ? $notes : null,
    ]);

    $newPaidTotal = bcadd($totalPaid, $amount, 2);
    if (bccomp($newPaidTotal, $totalInvoice, 2) >= 0) {
        $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE id = ? AND user_id = ?")
            ->execute([$invoiceId, $userId]);
        $flashMsg = 'Pembayaran ' . format_rupiah($amount) . ' dicatat. Invoice ' . $invoice['invoice_number'] . ' sekarang LUNAS!';
    } else {
        $newRemaining = bcsub($totalInvoice, $newPaidTotal, 2);
        $flashMsg = 'Pembayaran bertahap ' . format_rupiah($amount) . ' berhasil dicatat. Sisa tagihan: ' . format_rupiah($newRemaining) . '.';
    }

    $pdo->commit();
    set_flash('success', $flashMsg);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal mencatat pembayaran: ' . $ex->getMessage());
}

redirect('invoices/detail.php?id=' . $invoiceId);
