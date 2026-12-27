<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];
$businessProfile = get_business_profile($pdo, $userId);

$invoiceId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$invoiceId, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Invoice tidak ditemukan atau bukan milik Anda.');
    redirect('invoices/index.php');
}

if ($invoice['status'] !== 'draft') {
    set_flash('warning', 'Invoice yang sudah diterbitkan tidak dapat diedit langsung. Gunakan fitur Duplikasi Revisi jika perlu perubahan.');
    redirect('invoices/detail.php?id=' . $invoiceId);
}

$custStmt = $pdo->prepare(
    'SELECT * FROM customers
     WHERE user_id = ? AND (is_active = 1 OR id = ?)
     ORDER BY is_active DESC, name ASC'
);
$custStmt->execute([$userId, (int) $invoice['customer_id']]);
$customers = $custStmt->fetchAll();

$itemStmt = $pdo->prepare('SELECT item_name, description, quantity, unit_price FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
$itemStmt->execute([$invoiceId]);
$existingItems = $itemStmt->fetchAll();

$errors = [];
$formData = [
    'customer_id' => (int) $invoice['customer_id'],
    'issue_date' => (string) $invoice['issue_date'],
    'due_date' => (string) $invoice['due_date'],
    'discount_percent' => rtrim(rtrim((string) $invoice['discount_percent'], '0'), '.') ?: '0',
    'tax_percent' => rtrim(rtrim((string) $invoice['tax_percent'], '0'), '.') ?: '0',
    'payment_info' => (string) ($invoice['payment_info_snapshot'] ?? ''),
    'notes' => (string) ($invoice['notes'] ?? ''),
    'items' => array_map(static function (array $it): array {
        return [
            'item_name' => (string) $it['item_name'],
            'description' => (string) ($it['description'] ?? ''),
            'quantity' => rtrim(rtrim((string) $it['quantity'], '0'), '.') ?: '0',
            'unit_price' => rtrim(rtrim((string) $it['unit_price'], '0'), '.') ?: '0',
        ];
    }, $existingItems),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $postedItems = parse_posted_items($_POST['items'] ?? []);
    $formData = [
        'customer_id' => (int) ($_POST['customer_id'] ?? 0),
        'issue_date' => trim((string) ($_POST['issue_date'] ?? '')),
        'due_date' => trim((string) ($_POST['due_date'] ?? '')),
        'discount_percent' => trim((string) ($_POST['discount_percent'] ?? '0')),
        'tax_percent' => trim((string) ($_POST['tax_percent'] ?? '0')),
        'payment_info' => (string) ($_POST['payment_info'] ?? ''),
        'notes' => (string) ($_POST['notes'] ?? ''),
        'items' => $postedItems,
    ];

    $submitAction = ($_POST['submit_action'] ?? 'draft') === 'issue' ? 'sent' : 'draft';

    try {
        update_draft_invoice($pdo, $userId, $currentUser, $invoiceId, $formData, $submitAction);
        if ($submitAction === 'sent') {
            set_flash('success', 'Invoice ' . $invoice['invoice_number'] . ' berhasil diperbarui dan diterbitkan!');
        } else {
            set_flash('success', 'Perubahan draft ' . $invoice['invoice_number'] . ' berhasil disimpan.');
        }
        redirect('invoices/detail.php?id=' . $invoiceId);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    } catch (Throwable $ex) {
        $errors[] = 'Gagal memperbarui invoice. Silakan periksa input Anda dan coba lagi.';
    }
}

$isEdit = true;
$invoiceNumber = (string) $invoice['invoice_number'];
$formAction = url('invoices/edit.php?id=' . $invoiceId);

$pageTitle = 'Edit Draft Invoice';
$pageSubtitle = 'Mengubah draft ' . $invoice['invoice_number'] . '. Snapshot akan diperbarui otomatis saat disimpan.';
$activeNav = 'invoices';
$extraScripts = [asset('js/invoice-form.js')];
require APP_ROOT . '/includes/header.php';
require APP_ROOT . '/includes/invoice_form_fields.php';
require APP_ROOT . '/includes/footer.php';
