<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$autoloadPath = APP_ROOT . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    set_flash('danger', 'Library Dompdf belum terpasang. Jalankan composer install terlebih dahulu.');
    redirect('invoices/index.php');
}
require_once $autoloadPath;

use Dompdf\Dompdf;
use Dompdf\Options;

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

sync_overdue_invoices($pdo, $userId);

$invoiceId = (int) ($_GET['id'] ?? 0);
$mode = ($_GET['mode'] ?? 'download') === 'preview' ? 'preview' : 'download';

$stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$invoiceId, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Invoice tidak ditemukan atau bukan milik Anda.');
    redirect('invoices/index.php');
}

$itemStmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
$itemStmt->execute([$invoiceId]);
$items = $itemStmt->fetchAll();

$paySummary = get_invoice_payment_summary($pdo, $invoiceId, (string) $invoice['total']);
$dpp = bcsub((string) $invoice['subtotal'], (string) $invoice['discount_amount'], 2);

// Embed logo bisnis sebagai base64 data URI agar tetap aman tanpa isRemoteEnabled
$logoDataUri = '';
$logoFullPath = resolve_logo_path($invoice['business_logo_snapshot'] ?? null);
if ($logoFullPath !== null && is_readable($logoFullPath)) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($logoFullPath) ?: '';
    if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
        $raw = file_get_contents($logoFullPath);
        if ($raw !== false) {
            $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
        }
    }
}

$statusColor = match ($invoice['status']) {
    'paid' => ['bg' => '#ecfdf5', 'fg' => '#047857', 'bd' => '#a7f3d0'],
    'sent' => ['bg' => '#eff6ff', 'fg' => '#1d4ed8', 'bd' => '#bfdbfe'],
    'overdue' => ['bg' => '#fef2f2', 'fg' => '#b91c1c', 'bd' => '#fecaca'],
    'cancelled' => ['bg' => '#f3f4f6', 'fg' => '#6b7280', 'bd' => '#d1d5db'],
    default => ['bg' => '#f1f5f9', 'fg' => '#475569', 'bd' => '#cbd5e1'],
};

$rowsHtml = '';
foreach ($items as $idx => $item) {
    $bg = ($idx % 2 === 1) ? '#f8fafc' : '#ffffff';
    $descHtml = !empty($item['description'])
        ? '<div class="item-desc">' . e((string) $item['description']) . '</div>'
        : '';
    $rowsHtml .= sprintf(
        '<tr style="background-color:%s;">
            <td><div class="item-name">%s</div>%s</td>
            <td class="text-right">%s</td>
            <td class="text-right">%s</td>
            <td class="text-right bold">%s</td>
        </tr>',
        $bg,
        e((string) $item['item_name']),
        $descHtml,
        e(format_qty($item['quantity'])),
        e(format_rupiah($item['unit_price'])),
        e(format_rupiah($item['subtotal']))
    );
}

$logoHtml = $logoDataUri !== ''
    ? '<img src="' . $logoDataUri . '" alt="Logo" class="logo"><br>'
    : '';

$statusLabel = strtoupper(invoice_status_label((string) $invoice['status']));
if ($paySummary['is_partial'] && in_array($invoice['status'], ['sent', 'overdue'], true)) {
    $statusLabel .= ' • DIBAYAR SEBAGIAN';
}

$paymentBlockHtml = '';
if (!empty($invoice['payment_info_snapshot'])) {
    $paymentBlockHtml .= '<div class="box-title">Informasi Pembayaran</div>'
        . '<div class="box-text">' . nl2br(e((string) $invoice['payment_info_snapshot'])) . '</div>';
}
if (!empty($invoice['notes'])) {
    $paymentBlockHtml .= '<div class="box-title" style="margin-top:12px;">Catatan</div>'
        . '<div class="box-text">' . nl2br(e((string) $invoice['notes'])) . '</div>';
}

$paidRowsHtml = '';
if ($paySummary['payment_count'] > 0) {
    $paidRowsHtml = sprintf(
        '<tr><td class="muted">Sudah Dibayar</td><td class="text-right" style="color:#047857;">%s</td></tr>
         <tr><td class="bold">Sisa Tagihan</td><td class="text-right bold" style="color:%s;">%s</td></tr>',
        e(format_rupiah($paySummary['total_paid'])),
        bccomp($paySummary['remaining'], '0', 2) > 0 ? '#b91c1c' : '#047857',
        e(format_rupiah($paySummary['remaining']))
    );
}

$html = '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 28px 32px 42px 32px; }
    body {
        font-family: "DejaVu Sans", sans-serif;
        font-size: 11px;
        color: #0f172a;
        line-height: 1.45;
    }
    .accent-bar { height: 5px; background-color: #4f46e5; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; }
    .header-tbl td { vertical-align: top; }
    .logo { max-height: 54px; max-width: 170px; margin-bottom: 8px; }
    .biz-name { font-size: 16px; font-weight: bold; color: #0f172a; margin-bottom: 2px; }
    .muted { color: #64748b; }
    .small { font-size: 10px; }
    .inv-title { font-size: 26px; font-weight: bold; color: #4f46e5; letter-spacing: 1px; margin-bottom: 6px; }
    .status-pill {
        display: inline-block;
        padding: 3px 10px;
        font-size: 9px;
        font-weight: bold;
        border-radius: 12px;
        border: 1px solid ' . $statusColor['bd'] . ';
        background-color: ' . $statusColor['bg'] . ';
        color: ' . $statusColor['fg'] . ';
        margin-top: 6px;
    }
    .divider { border-top: 1px solid #e2e8f0; margin: 18px 0; }
    .meta-tbl td { vertical-align: top; }
    .section-label { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #64748b; letter-spacing: 0.6px; margin-bottom: 4px; }
    .cust-name { font-size: 13px; font-weight: bold; color: #0f172a; }
    .items-tbl { margin-top: 18px; }
    .items-tbl th {
        background-color: #0f172a;
        color: #ffffff;
        font-size: 9.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 8px 10px;
        text-align: left;
    }
    .items-tbl td {
        padding: 9px 10px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: top;
    }
    .item-name { font-weight: bold; color: #0f172a; }
    .item-desc { font-size: 9.5px; color: #64748b; margin-top: 2px; }
    .text-right { text-align: right; }
    .bold { font-weight: bold; }
    .bottom-tbl { margin-top: 22px; }
    .bottom-tbl td { vertical-align: top; }
    .info-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 12px;
    }
    .box-title { font-size: 9.5px; font-weight: bold; text-transform: uppercase; color: #0f172a; margin-bottom: 4px; }
    .box-text { font-size: 10px; color: #475569; }
    .totals-tbl td { padding: 5px 8px; }
    .grand-row td {
        border-top: 2px solid #0f172a;
        padding-top: 8px;
        font-size: 13px;
        font-weight: bold;
        color: #4f46e5;
    }
    .footer {
        position: fixed;
        bottom: -24px;
        left: 0;
        right: 0;
        font-size: 9px;
        color: #94a3b8;
        text-align: center;
        border-top: 1px solid #e2e8f0;
        padding-top: 6px;
    }
</style>
</head>
<body>
    <div class="accent-bar"></div>

    <table class="header-tbl">
        <tr>
            <td style="width:58%;">
                ' . $logoHtml . '
                <div class="biz-name">' . e((string) $invoice['business_name_snapshot']) . '</div>
                ' . (!empty($invoice['business_owner_snapshot']) ? '<div class="small muted">a.n. ' . e((string) $invoice['business_owner_snapshot']) . '</div>' : '') . '
                ' . (!empty($invoice['business_email_snapshot']) ? '<div class="small muted">' . e((string) $invoice['business_email_snapshot']) . '</div>' : '') . '
                ' . (!empty($invoice['business_phone_snapshot']) ? '<div class="small muted">' . e((string) $invoice['business_phone_snapshot']) . '</div>' : '') . '
                ' . (!empty($invoice['business_address_snapshot']) ? '<div class="small muted">' . nl2br(e((string) $invoice['business_address_snapshot'])) . '</div>' : '') . '
            </td>
            <td style="width:42%; text-align:right;">
                <div class="inv-title">INVOICE</div>
                <div class="small"><span class="muted">No. Invoice:</span> <strong>' . e((string) $invoice['invoice_number']) . '</strong></div>
                <div class="small"><span class="muted">Tanggal Terbit:</span> ' . e(format_date_id((string) $invoice['issue_date'], true)) . '</div>
                <div class="small"><span class="muted">Jatuh Tempo:</span> ' . e(format_date_id((string) $invoice['due_date'], true)) . '</div>
                <div class="status-pill">' . e($statusLabel) . '</div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table class="meta-tbl">
        <tr>
            <td style="width:60%;">
                <div class="section-label">Ditagihkan Kepada</div>
                <div class="cust-name">' . e((string) $invoice['customer_name_snapshot']) . '</div>
                ' . (!empty($invoice['customer_email_snapshot']) ? '<div class="small muted">' . e((string) $invoice['customer_email_snapshot']) . '</div>' : '') . '
                ' . (!empty($invoice['customer_phone_snapshot']) ? '<div class="small muted">' . e((string) $invoice['customer_phone_snapshot']) . '</div>' : '') . '
                ' . (!empty($invoice['customer_address_snapshot']) ? '<div class="small muted">' . nl2br(e((string) $invoice['customer_address_snapshot'])) . '</div>' : '') . '
            </td>
            <td style="width:40%; text-align:right;">
                <div class="section-label">Total Tagihan</div>
                <div style="font-size:18px; font-weight:bold; color:#0f172a;">' . e(format_rupiah($invoice['total'])) . '</div>
                ' . ($paySummary['payment_count'] > 0
                    ? '<div class="small muted">Sisa: ' . e(format_rupiah($paySummary['remaining'])) . '</div>'
                    : '') . '
            </td>
        </tr>
    </table>

    <table class="items-tbl">
        <thead>
            <tr>
                <th style="width:48%;">Item Produk / Jasa</th>
                <th style="width:12%; text-align:right;">Qty</th>
                <th style="width:20%; text-align:right;">Harga Satuan</th>
                <th style="width:20%; text-align:right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            ' . $rowsHtml . '
        </tbody>
    </table>

    <table class="bottom-tbl">
        <tr>
            <td style="width:52%; padding-right:18px;">
                ' . ($paymentBlockHtml !== '' ? '<div class="info-box">' . $paymentBlockHtml . '</div>' : '') . '
            </td>
            <td style="width:48%;">
                <table class="totals-tbl">
                    <tr>
                        <td class="muted">Subtotal</td>
                        <td class="text-right">' . e(format_rupiah($invoice['subtotal'])) . '</td>
                    </tr>
                    <tr>
                        <td class="muted">Diskon (' . e(format_qty($invoice['discount_percent'])) . '%)</td>
                        <td class="text-right" style="color:#b91c1c;">-' . e(format_rupiah($invoice['discount_amount'])) . '</td>
                    </tr>
                    <tr>
                        <td class="muted">DPP</td>
                        <td class="text-right">' . e(format_rupiah($dpp)) . '</td>
                    </tr>
                    <tr>
                        <td class="muted">Pajak (' . e(format_qty($invoice['tax_percent'])) . '%)</td>
                        <td class="text-right">' . e(format_rupiah($invoice['tax_amount'])) . '</td>
                    </tr>
                    <tr class="grand-row">
                        <td>Total</td>
                        <td class="text-right">' . e(format_rupiah($invoice['total'])) . '</td>
                    </tr>
                    ' . $paidRowsHtml . '
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini dibuat secara digital menggunakan Invoxa &middot; ' . e((string) $invoice['invoice_number']) . '
    </div>
</body>
</html>';

try {
    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $safeFilename = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $invoice['invoice_number']) . '.pdf';
    $dompdf->stream($safeFilename, ['Attachment' => $mode === 'download']);
    exit;
} catch (Throwable $ex) {
    set_flash('danger', 'Gagal membuat file PDF: ' . $ex->getMessage());
    redirect('invoices/detail.php?id=' . $invoiceId);
}
