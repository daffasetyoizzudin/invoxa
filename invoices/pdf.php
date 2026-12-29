<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$userId = cek_login();
sync_overdue($pdo, $userId);

$id   = (int) ($_GET['id'] ?? 0);
$mode = ($_GET['mode'] ?? 'download') === 'preview' ? 'preview' : 'download';

// Ambil invoice + pelanggan (khusus milik user yang login)
$stmt = $pdo->prepare(
    'SELECT i.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone, c.address AS customer_address
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     WHERE i.id = ? AND i.user_id = ? LIMIT 1'
);
$stmt->execute([$id, $userId]);
$inv = $stmt->fetch();

if (!$inv) {
    die('Invoice tidak ditemukan.');
}

$pStmt = $pdo->prepare('SELECT * FROM business_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$profil = $pStmt->fetch() ?: [];

$iStmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();

$paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?');
$paidStmt->execute([$id]);
$sudahBayar = (float) $paidStmt->fetchColumn();
$sisa       = max(0, (float) $inv['total'] - $sudahBayar);
$dpp        = (float) $inv['subtotal'] - (float) $inv['discount_amount'];

// Embed logo lokal sebagai base64 agar tetap tampil tanpa internet
$logoHtml = '';
if (!empty($profil['logo'])) {
    $logoFile = __DIR__ . '/../uploads/logos/' . basename($profil['logo']);
    if (is_file($logoFile)) {
        $ext  = strtolower(pathinfo($logoFile, PATHINFO_EXTENSION));
        $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/' . $ext;
        $data = base64_encode(file_get_contents($logoFile));
        $logoHtml = '<img src="data:' . $mime . ';base64,' . $data . '" style="max-height:52px;margin-bottom:8px;"><br>';
    }
}

$rows = '';
foreach ($items as $it) {
    $desc = !empty($it['description']) ? '<div style="font-size:9px;color:#64748b;">' . e($it['description']) . '</div>' : '';
    $rows .= '<tr>
        <td><strong>' . e($it['item_name']) . '</strong>' . $desc . '</td>
        <td style="text-align:right;">' . e(rtrim(rtrim($it['quantity'], '0'), '.')) . '</td>
        <td style="text-align:right;">' . e(format_rupiah($it['unit_price'])) . '</td>
        <td style="text-align:right;font-weight:bold;">' . e(format_rupiah($it['subtotal'])) . '</td>
    </tr>';
}

$bizName = $profil['business_name'] ?: ($_SESSION['user_name'] ?? 'Bisnis Anda');

$html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #0f172a; line-height: 1.45; }
    .bar { height: 5px; background: #4f46e5; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; }
    .top td { vertical-align: top; }
    .items { margin-top: 18px; }
    .items th { background: #0f172a; color: #fff; padding: 8px; text-align: left; font-size: 10px; }
    .items td { padding: 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .totals td { padding: 5px 8px; }
    .grand td { border-top: 2px solid #0f172a; font-size: 13px; font-weight: bold; color: #4f46e5; padding-top: 8px; }
    .box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; font-size: 10px; color: #475569; }
</style></head><body>
    <div class="bar"></div>
    <table class="top"><tr>
        <td style="width:58%;">' . $logoHtml . '
            <div style="font-size:16px;font-weight:bold;">' . e($bizName) . '</div>
            <div style="color:#64748b;font-size:10px;">' . e($profil['email'] ?? '') . '</div>
            <div style="color:#64748b;font-size:10px;">' . e($profil['phone'] ?? '') . '</div>
            <div style="color:#64748b;font-size:10px;">' . nl2br(e($profil['address'] ?? '')) . '</div>
        </td>
        <td style="width:42%;text-align:right;">
            <div style="font-size:24px;font-weight:bold;color:#4f46e5;">INVOICE</div>
            <div>No: <strong>' . e($inv['invoice_number']) . '</strong></div>
            <div style="color:#64748b;">Terbit: ' . e(format_tanggal($inv['issue_date'])) . '</div>
            <div style="color:#64748b;">Jatuh Tempo: ' . e(format_tanggal($inv['due_date'])) . '</div>
            <div style="margin-top:6px;font-weight:bold;">Status: ' . e(strtoupper(label_status($inv['status']))) . '</div>
        </td>
    </tr></table>

    <hr style="border:none;border-top:1px solid #e2e8f0;margin:16px 0;">

    <div style="font-size:9px;font-weight:bold;color:#64748b;text-transform:uppercase;">Ditagihkan Kepada</div>
    <div style="font-size:13px;font-weight:bold;">' . e($inv['customer_name']) . '</div>
    <div style="color:#64748b;font-size:10px;">' . e($inv['customer_email'] ?? '') . ' ' . e($inv['customer_phone'] ?? '') . '</div>
    <div style="color:#64748b;font-size:10px;">' . nl2br(e($inv['customer_address'] ?? '')) . '</div>

    <table class="items">
        <thead><tr>
            <th>Item Produk / Jasa</th>
            <th style="width:10%;text-align:right;">Qty</th>
            <th style="width:20%;text-align:right;">Harga Satuan</th>
            <th style="width:20%;text-align:right;">Subtotal</th>
        </tr></thead>
        <tbody>' . $rows . '</tbody>
    </table>

    <table style="margin-top:20px;"><tr>
        <td style="width:52%;vertical-align:top;padding-right:16px;">
            <div class="box">
                <strong>Informasi Pembayaran:</strong><br>' . nl2br(e($profil['payment_info'] ?? '-')) . '<br><br>
                <strong>Catatan:</strong><br>' . nl2br(e($inv['notes'] ?? '-')) . '
            </div>
        </td>
        <td style="width:48%;vertical-align:top;">
            <table class="totals">
                <tr><td>Subtotal</td><td style="text-align:right;">' . e(format_rupiah($inv['subtotal'])) . '</td></tr>
                <tr><td>Diskon (' . (float) $inv['discount_percent'] . '%)</td><td style="text-align:right;color:#b91c1c;">-' . e(format_rupiah($inv['discount_amount'])) . '</td></tr>
                <tr><td>DPP</td><td style="text-align:right;">' . e(format_rupiah($dpp)) . '</td></tr>
                <tr><td>Pajak (' . (float) $inv['tax_percent'] . '%)</td><td style="text-align:right;">' . e(format_rupiah($inv['tax_amount'])) . '</td></tr>
                <tr class="grand"><td>Total</td><td style="text-align:right;">' . e(format_rupiah($inv['total'])) . '</td></tr>
                <tr><td>Sudah Dibayar</td><td style="text-align:right;color:#047857;">' . e(format_rupiah($sudahBayar)) . '</td></tr>
                <tr><td><strong>Sisa Tagihan</strong></td><td style="text-align:right;"><strong>' . e(format_rupiah($sisa)) . '</strong></td></tr>
            </table>
        </td>
    </tr></table>
</body></html>';

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream($inv['invoice_number'] . '.pdf', ['Attachment' => ($mode === 'download')]);
