<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'active');
if (!in_array($statusFilter, ['active', 'inactive', 'all'], true)) {
    $statusFilter = 'active';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = ['c.user_id = :uid'];
$params = [':uid' => $userId];

if ($statusFilter === 'active') {
    $where[] = 'c.is_active = 1';
} elseif ($statusFilter === 'inactive') {
    $where[] = 'c.is_active = 0';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(c.name LIKE :q1 OR c.email LIKE :q2 OR c.phone LIKE :q3)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

$whereSql = implode(' AND ', $where);

// Total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Fetch customers with invoice count
$sql = "SELECT c.*, COUNT(i.id) AS invoice_count
        FROM customers c
        LEFT JOIN invoices i ON i.customer_id = c.id AND i.user_id = c.user_id
        WHERE {$whereSql}
        GROUP BY c.id
        ORDER BY c.is_active DESC, c.name ASC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();

// Ringkasan cepat tab
$tabStmt = $pdo->prepare(
    'SELECT
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive_count,
        COUNT(*) AS all_count
     FROM customers WHERE user_id = ?'
);
$tabStmt->execute([$userId]);
$counts = $tabStmt->fetch() ?: ['active_count' => 0, 'inactive_count' => 0, 'all_count' => 0];

$pageTitle = 'Pelanggan';
$pageSubtitle = 'Kelola daftar klien dan pelanggan yang ditagih.';
$activeNav = 'customers';
$topbarActions = '<a href="' . e(url('customers/create.php')) . '" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"><i class="bi bi-person-plus"></i><span>Tambah Pelanggan</span></a>';
require APP_ROOT . '/includes/header.php';
?>

<div class="inv-card">
    <div class="inv-card-header">
        <div class="row g-3 align-items-center">
            <div class="col-lg-6">
                <ul class="nav nav-pills nav-sm gap-1">
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small <?= $statusFilter === 'active' ? 'active' : 'text-secondary' ?>"
                           href="<?= e(url('customers/index.php?status=active' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>">
                            Aktif <span class="badge bg-light text-dark ms-1"><?= (int) ($counts['active_count'] ?? 0) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small <?= $statusFilter === 'inactive' ? 'active' : 'text-secondary' ?>"
                           href="<?= e(url('customers/index.php?status=inactive' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>">
                            Nonaktif <span class="badge bg-light text-dark ms-1"><?= (int) ($counts['inactive_count'] ?? 0) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 small <?= $statusFilter === 'all' ? 'active' : 'text-secondary' ?>"
                           href="<?= e(url('customers/index.php?status=all' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>">
                            Semua <span class="badge bg-light text-dark ms-1"><?= (int) ($counts['all_count'] ?? 0) ?></span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-lg-6">
                <form method="get" action="<?= e(url('customers/index.php')) ?>" class="d-flex gap-2 justify-content-lg-end">
                    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                    <div class="input-group input-group-sm" style="max-width: 320px;">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari nama, email, atau telepon...">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Cari</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(url('customers/index.php?status=' . urlencode($statusFilter))) ?>" class="btn btn-sm btn-light border">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <?php if (empty($customers)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-people"></i></div>
            <h2 class="h6 fw-bold mb-1">Belum ada data pelanggan</h2>
            <p class="text-muted small mb-3">
                <?= $search !== '' ? 'Tidak ditemukan pelanggan sesuai kata kunci pencarian Anda.' : 'Tambahkan pelanggan pertama Anda untuk mulai membuat invoice.' ?>
            </p>
            <a href="<?= e(url('customers/create.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-person-plus me-1"></i> Tambah Pelanggan
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-invoxa mb-0">
                <thead>
                    <tr>
                        <th>Nama Pelanggan</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th class="text-center">Invoice</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <?php $invCount = (int) $c['invoice_count']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark"><?= e((string) $c['name']) ?></div>
                                <div class="text-muted small">Dibuat <?= e(format_date_id((string) $c['created_at'])) ?></div>
                            </td>
                            <td>
                                <?php if (!empty($c['email'])): ?>
                                    <div class="small"><i class="bi bi-envelope text-muted me-1"></i><?= e((string) $c['email']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($c['phone'])): ?>
                                    <div class="small"><i class="bi bi-telephone text-muted me-1"></i><?= e((string) $c['phone']) ?></div>
                                <?php endif; ?>
                                <?php if (empty($c['email']) && empty($c['phone'])): ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted" style="max-width: 240px;">
                                <?= !empty($c['address']) ? e((string) $c['address']) : '-' ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border tabular-nums"><?= $invCount ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ((int) $c['is_active'] === 1): ?>
                                    <span class="badge-status badge-status-paid">Aktif</span>
                                <?php else: ?>
                                    <span class="badge-status badge-status-draft">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('customers/edit.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-light border" title="Edit pelanggan">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($invCount === 0): ?>
                                        <form action="<?= e(url('customers/delete.php')) ?>" method="post" class="d-inline"
                                              data-confirm="Hapus permanen pelanggan '<?= e((string) $c['name']) ?>'?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus permanen">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php elseif ((int) $c['is_active'] === 1): ?>
                                        <form action="<?= e(url('customers/delete.php')) ?>" method="post" class="d-inline"
                                              data-confirm="Pelanggan ini sudah memiliki <?= $invCount ?> invoice sehingga tidak bisa dihapus permanen. Nonaktifkan pelanggan?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Nonaktifkan pelanggan">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= e(url('customers/delete.php')) ?>" method="post" class="d-inline"
                                              data-confirm="Aktifkan kembali pelanggan '<?= e((string) $c['name']) ?>'?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan kembali">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
                    Halaman <?= $page ?> dari <?= $totalPages ?> (<?= $totalRows ?> pelanggan)
                </div>
                <nav aria-label="Navigasi halaman pelanggan">
                    <ul class="pagination pagination-sm mb-0">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php
                            $qs = http_build_query([
                                'status' => $statusFilter,
                                'q' => $search,
                                'page' => $p,
                            ]);
                            ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(url('customers/index.php?' . $qs)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
