<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

// Deteksi otomatis invoice yang lewat jatuh tempo
sync_overdue_invoices($pdo, $userId);

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'draft', 'sent', 'overdue', 'paid', 'cancelled'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = '';
}
if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = ['i.user_id = :uid'];
$params = [':uid' => $userId];

if ($statusFilter !== 'all') {
    $where[] = 'i.status = :status';
    $params[':status'] = $statusFilter;
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(i.invoice_number LIKE :q1 OR i.customer_name_snapshot LIKE :q2)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
if ($dateFrom !== '') {
    $where[] = 'i.issue_date >= :dfrom';
    $params[':dfrom'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'i.issue_date <= :dto';
    $params[':dto'] = $dateTo;
}

$whereSql = implode(' AND ', $where);

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM invoices i WHERE {$whereSql}");
$cntStmt->execute($params);
$totalRows = (int) $cntStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT i.*,
               COALESCE(p.paid_sum, 0) AS total_paid
        FROM invoices i
        LEFT JOIN (
            SELECT invoice_id, SUM(amount) AS paid_sum
            FROM payments
            GROUP BY invoice_id
        ) p ON p.invoice_id = i.id
        WHERE {$whereSql}
        ORDER BY i.issue_date DESC, i.id DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$invoices = $stmt->fetchAll();

// Ringkasan jumlah per status
$statStmt = $pdo->prepare(
    "SELECT status, COUNT(*) AS cnt FROM invoices WHERE user_id = ? GROUP BY status"
);
$statStmt->execute([$userId]);
$statusCounts = ['draft' => 0, 'sent' => 0, 'overdue' => 0, 'paid' => 0, 'cancelled' => 0];
$allCount = 0;
foreach ($statStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['cnt'];
    $allCount += (int) $row['cnt'];
}

$hasActiveFilter = ($search !== '' || $statusFilter !== 'all' || $dateFrom !== '' || $dateTo !== '');

$pageTitle = 'Riwayat Invoice';
$pageSubtitle = 'Pantau, cari, filter, dan unduh seluruh dokumen invoice Anda.';
$activeNav = 'invoices';
$topbarActions = '<a href="' . e(url('invoices/create.php')) . '" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"><i class="bi bi-plus-lg"></i><span>Buat Invoice</span></a>';
require APP_ROOT . '/includes/header.php';
?>

<div class="inv-card">
    <div class="inv-card-header">
        <div class="d-flex flex-wrap gap-1 mb-3">
            <?php
            $tabs = [
                'all' => ['Semua', $allCount],
                'draft' => ['Draft', $statusCounts['draft']],
                'sent' => ['Terkirim', $statusCounts['sent']],
                'overdue' => ['Jatuh Tempo', $statusCounts['overdue']],
                'paid' => ['Lunas', $statusCounts['paid']],
                'cancelled' => ['Dibatalkan', $statusCounts['cancelled']],
            ];
            foreach ($tabs as $key => [$label, $cnt]):
                $tabQs = http_build_query(array_filter([
                    'status' => $key,
                    'q' => $search,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ], static fn ($v) => $v !== ''));
            ?>
                <a href="<?= e(url('invoices/index.php?' . $tabQs)) ?>"
                   class="btn btn-sm <?= $statusFilter === $key ? 'btn-primary' : 'btn-light border text-secondary' ?>">
                    <?= e($label) ?>
                    <span class="badge <?= $statusFilter === $key ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark' ?> ms-1"><?= $cnt ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= e(url('invoices/index.php')) ?>" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Cari Invoice / Pelanggan</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Nomor INV-... atau nama pelanggan">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Dari Tanggal</label>
                <input type="date" class="form-control form-control-sm" name="date_from" value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
                <input type="date" class="form-control form-control-sm" name="date_to" value="<?= e($dateTo) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-outline-primary flex-fill">Filter</button>
                <?php if ($hasActiveFilter): ?>
                    <a href="<?= e(url('invoices/index.php')) ?>" class="btn btn-sm btn-light border">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (empty($invoices)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-file-earmark-text"></i></div>
            <h2 class="h6 fw-bold mb-1">Tidak ada invoice ditemukan</h2>
            <p class="text-muted small mb-3">
                <?= $hasActiveFilter ? 'Coba ubah kata kunci pencarian atau rentang tanggal filter.' : 'Buat invoice pertama Anda untuk mulai mencatat tagihan pelanggan.' ?>
            </p>
            <a href="<?= e(url('invoices/create.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Buat Invoice
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-invoxa mb-0">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Terbayar / Sisa</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <?php
                        $totalDec = bc_round((string) $inv['total'], 2);
                        $paidDec = bc_round((string) $inv['total_paid'], 2);
                        $remaining = bcsub($totalDec, $paidDec, 2);
                        if (bccomp($remaining, '0', 2) < 0) {
                            $remaining = '0.00';
                        }
                        $isPartial = bccomp($paidDec, '0', 2) > 0 && bccomp($remaining, '0', 2) > 0;
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('invoices/detail.php?id=' . (int) $inv['id'])) ?>" class="fw-bold text-primary text-decoration-none tabular-nums">
                                    <?= e((string) $inv['invoice_number']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-medium text-dark"><?= e((string) $inv['customer_name_snapshot']) ?></div>
                            </td>
                            <td class="small">
                                <div>Terbit: <?= e(format_date_id((string) $inv['issue_date'])) ?></div>
                                <div class="<?= $inv['status'] === 'overdue' ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                    JT: <?= e(format_date_id((string) $inv['due_date'])) ?>
                                </div>
                            </td>
                            <td class="text-end fw-semibold tabular-nums"><?= e(format_rupiah($totalDec)) ?></td>
                            <td class="text-end small tabular-nums">
                                <div class="text-success"><?= e(format_rupiah($paidDec)) ?></div>
                                <div class="text-muted">Sisa: <?= e(format_rupiah($remaining)) ?></div>
                            </td>
                            <td class="text-center">
                                <?= status_badge_html((string) $inv['status'], $isPartial) ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('invoices/detail.php?id=' . (int) $inv['id'])) ?>" class="btn btn-sm btn-light border" title="Lihat Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(url('invoices/generate_pdf.php?id=' . (int) $inv['id'] . '&mode=preview')) ?>" target="_blank" class="btn btn-sm btn-light border" title="Preview PDF">
                                        <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    </a>
                                    <a href="<?= e(url('invoices/generate_pdf.php?id=' . (int) $inv['id'] . '&mode=download')) ?>" class="btn btn-sm btn-light border" title="Unduh PDF">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalRows ?> invoice)
                </div>
                <nav aria-label="Navigasi halaman invoice">
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php
                            $qs = http_build_query([
                                'status' => $statusFilter,
                                'q' => $search,
                                'date_from' => $dateFrom,
                                'date_to' => $dateTo,
                                'page' => $p,
                            ]);
                            ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(url('invoices/index.php?' . $qs)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
