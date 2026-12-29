<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = get_owner_id($pdo);
sync_overdue($pdo, $userId);

$cari   = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'semua';
$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');

$where  = 'i.user_id = ?';
$params = [$userId];

if (in_array($status, ['draft', 'sent', 'overdue', 'paid', 'cancelled'], true)) {
    $where .= ' AND i.status = ?';
    $params[] = $status;
}
if ($cari !== '') {
    $where .= ' AND (i.invoice_number LIKE ? OR c.name LIKE ?)';
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($dari !== '') {
    $where .= ' AND i.issue_date >= ?';
    $params[] = $dari;
}
if ($sampai !== '') {
    $where .= ' AND i.issue_date <= ?';
    $params[] = $sampai;
}

$sql = "SELECT i.*, c.name AS customer_name,
               COALESCE((SELECT SUM(amount) FROM payments WHERE invoice_id = i.id), 0) AS sudah_bayar
        FROM invoices i
        JOIN customers c ON c.id = i.customer_id
        WHERE $where
        ORDER BY i.issue_date DESC, i.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

tampil_header('Riwayat Invoice', 'invoices');
?>

<div class="card">
    <div class="card-header" style="flex-direction:column; align-items:stretch;">
        <div class="tabs mb-2">
            <?php
            $tabs = ['semua' => 'Semua', 'draft' => 'Draft', 'sent' => 'Terkirim', 'overdue' => 'Jatuh Tempo', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'];
            foreach ($tabs as $kode => $lbl):
            ?>
                <a href="<?= e(url('pages/invoices.php?status=' . $kode)) ?>" class="tab <?= $status === $kode ? 'active' : '' ?>"><?= $lbl ?></a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="" class="inline-form">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <div style="flex:1; min-width:180px;">
                <label class="label small">Cari Nomor / Pelanggan</label>
                <input type="text" name="q" class="input" value="<?= e($cari) ?>" placeholder="INV-... atau nama klien">
            </div>
            <div>
                <label class="label small">Dari Tanggal</label>
                <input type="date" name="dari" class="input" value="<?= e($dari) ?>">
            </div>
            <div>
                <label class="label small">Sampai Tanggal</label>
                <input type="date" name="sampai" class="input" value="<?= e($sampai) ?>">
            </div>
            <button type="submit" class="btn btn-outline-primary">Filter</button>
            <a href="<?= e(url('pages/invoices.php')) ?>" class="btn btn-outline">Reset</a>
        </form>
    </div>

    <?php if (empty($invoices)): ?>
        <div class="empty-state">
            <p class="mb-2">Tidak ada invoice ditemukan.</p>
            <a href="<?= e(url('pages/invoice_create.php')) ?>" class="btn btn-primary btn-sm">+ Buat Invoice</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan</th>
                        <th>Terbit / JT</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Terbayar / Sisa</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <?php
                        $sisa    = max(0, $inv['total'] - $inv['sudah_bayar']);
                        $parsial = ($inv['sudah_bayar'] > 0 && $sisa > 0);
                        ?>
                        <tr>
                            <td><a href="<?= e(url('pages/invoice_detail.php?id=' . (int) $inv['id'])) ?>" class="fw-bold"><?= e($inv['invoice_number']) ?></a></td>
                            <td><?= e($inv['customer_name']) ?></td>
                            <td class="small">
                                <div>Terbit: <?= e(format_tanggal($inv['issue_date'])) ?></div>
                                <div class="<?= $inv['status'] === 'overdue' ? 'text-danger fw-bold' : 'text-muted' ?>">JT: <?= e(format_tanggal($inv['due_date'])) ?></div>
                            </td>
                            <td class="text-right fw-bold"><?= e(format_rupiah($inv['total'])) ?></td>
                            <td class="text-right small">
                                <div class="text-success"><?= e(format_rupiah($inv['sudah_bayar'])) ?></div>
                                <div class="text-muted">Sisa: <?= e(format_rupiah($sisa)) ?></div>
                            </td>
                            <td class="text-center"><?= badge_status($inv['status'], $parsial) ?></td>
                            <td class="text-right">
                                <div class="btn-group" style="justify-content:flex-end;">
                                    <a href="<?= e(url('pages/invoice_detail.php?id=' . (int) $inv['id'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                                    <a href="<?= e(url('pages/invoice_pdf.php?id=' . (int) $inv['id'] . '&mode=preview')) ?>" target="_blank" class="btn btn-outline-primary btn-sm">PDF</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php tampil_footer(); ?>
