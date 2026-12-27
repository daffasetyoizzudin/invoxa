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
$invoiceId = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? ''));

$stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$invoiceId, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Invoice tidak ditemukan atau bukan milik Anda.');
    redirect('invoices/index.php');
}

try {
    if ($action === 'issue') {
        if ($invoice['status'] !== 'draft') {
            set_flash('warning', 'Hanya invoice berstatus Draft yang dapat diterbitkan.');
            redirect('invoices/detail.php?id=' . $invoiceId);
        }

        // Refresh snapshot profil bisnis & pelanggan saat resmi diterbitkan
        $snapshots = build_invoice_snapshots(
            $pdo,
            $userId,
            (int) $invoice['customer_id'],
            $currentUser,
            (string) ($invoice['payment_info_snapshot'] ?? '')
        );
        $newStatus = ($invoice['due_date'] < date('Y-m-d')) ? 'overdue' : 'sent';

        $upd = $pdo->prepare(
            'UPDATE invoices SET
                status = ?,
                business_name_snapshot = ?, business_owner_snapshot = ?, business_email_snapshot = ?,
                business_phone_snapshot = ?, business_address_snapshot = ?, business_logo_snapshot = ?,
                payment_info_snapshot = ?,
                customer_name_snapshot = ?, customer_email_snapshot = ?, customer_phone_snapshot = ?, customer_address_snapshot = ?
             WHERE id = ? AND user_id = ?'
        );
        $upd->execute([
            $newStatus,
            $snapshots['business_name_snapshot'],
            $snapshots['business_owner_snapshot'],
            $snapshots['business_email_snapshot'],
            $snapshots['business_phone_snapshot'],
            $snapshots['business_address_snapshot'],
            $snapshots['business_logo_snapshot'],
            $snapshots['payment_info_snapshot'],
            $snapshots['customer_name_snapshot'],
            $snapshots['customer_email_snapshot'],
            $snapshots['customer_phone_snapshot'],
            $snapshots['customer_address_snapshot'],
            $invoiceId,
            $userId,
        ]);

        set_flash('success', 'Invoice ' . $invoice['invoice_number'] . ' berhasil diterbitkan dan snapshot telah dikunci.');
        redirect('invoices/detail.php?id=' . $invoiceId);
    }

    if ($action === 'cancel') {
        if (!in_array($invoice['status'], ['draft', 'sent', 'overdue'], true)) {
            set_flash('warning', 'Invoice dengan status ini tidak dapat dibatalkan.');
            redirect('invoices/detail.php?id=' . $invoiceId);
        }

        $payCnt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE invoice_id = ?');
        $payCnt->execute([$invoiceId]);
        if ((int) $payCnt->fetchColumn() > 0) {
            set_flash('danger', 'Invoice yang sudah memiliki catatan pembayaran tidak dapat dibatalkan. Hapus catatan pembayaran terlebih dahulu jika terjadi kesalahan.');
            redirect('invoices/detail.php?id=' . $invoiceId);
        }

        $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE id = ? AND user_id = ?")
            ->execute([$invoiceId, $userId]);
        set_flash('info', 'Invoice ' . $invoice['invoice_number'] . ' telah dibatalkan.');
        redirect('invoices/detail.php?id=' . $invoiceId);
    }

    if ($action === 'duplicate') {
        $newId = duplicate_invoice_as_draft($pdo, $userId, $currentUser, $invoiceId);
        set_flash('success', 'Draft revisi baru berhasil dibuat dari ' . $invoice['invoice_number'] . '. Silakan sesuaikan lalu terbitkan.');
        redirect('invoices/edit.php?id=' . $newId);
    }

    if ($action === 'delete') {
        if ($invoice['status'] !== 'draft') {
            set_flash('danger', 'Hanya invoice berstatus Draft yang dapat dihapus.');
            redirect('invoices/detail.php?id=' . $invoiceId);
        }

        $payCnt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE invoice_id = ?');
        $payCnt->execute([$invoiceId]);
        if ((int) $payCnt->fetchColumn() > 0) {
            set_flash('danger', 'Invoice yang memiliki pembayaran tidak dapat dihapus.');
            redirect('invoices/detail.php?id=' . $invoiceId);
        }

        $pdo->prepare('DELETE FROM invoices WHERE id = ? AND user_id = ?')->execute([$invoiceId, $userId]);
        set_flash('success', 'Draft invoice ' . $invoice['invoice_number'] . ' berhasil dihapus.');
        redirect('invoices/index.php');
    }

    set_flash('danger', 'Aksi status invoice tidak dikenali.');
} catch (Throwable $ex) {
    set_flash('danger', 'Terjadi kesalahan: ' . $ex->getMessage());
}

redirect('invoices/detail.php?id=' . $invoiceId);
