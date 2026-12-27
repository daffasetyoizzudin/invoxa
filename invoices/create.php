<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];
$businessProfile = get_business_profile($pdo, $userId);

$custStmt = $pdo->prepare('SELECT * FROM customers WHERE user_id = ? AND is_active = 1 ORDER BY name ASC');
$custStmt->execute([$userId]);
$customers = $custStmt->fetchAll();

$errors = [];
$formData = [
    'customer_id' => (int) ($_GET['customer_id'] ?? 0),
    'issue_date' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+14 days')),
    'discount_percent' => '0',
    'tax_percent' => '0',
    'payment_info' => (string) ($businessProfile['payment_info'] ?? ''),
    'notes' => 'Terima kasih atas kepercayaan Anda. Pembayaran harap diselesaikan sebelum tanggal jatuh tempo.',
    'items' => [
        ['item_name' => '', 'description' => '', 'quantity' => '1', 'unit_price' => ''],
    ],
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
        $newId = create_invoice($pdo, $userId, $currentUser, $formData, $submitAction);
        if ($submitAction === 'sent') {
            set_flash('success', 'Invoice berhasil dibuat dan diterbitkan!');
        } else {
            set_flash('success', 'Invoice berhasil disimpan sebagai Draft.');
        }
        redirect('invoices/detail.php?id=' . $newId);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    } catch (Throwable $ex) {
        $errors[] = 'Gagal menyimpan invoice. Silakan periksa input Anda dan coba lagi.';
    }
}

$isEdit = false;
$invoiceNumber = null;
$formAction = url('invoices/create.php');

$pageTitle = 'Buat Invoice Baru';
$pageSubtitle = 'Susun item produk/jasa, hitung otomatis diskon & pajak, lalu preview sebelum terbit.';
$activeNav = 'invoice_create';
$extraScripts = [asset('js/invoice-form.js')];
require APP_ROOT . '/includes/header.php';
require APP_ROOT . '/includes/invoice_form_fields.php';
require APP_ROOT . '/includes/footer.php';
