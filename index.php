<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/invoice_service.php';

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];
$businessProfile = get_business_profile($pdo, $userId);

// Sinkronisasi otomatis status jatuh tempo
sync_overdue_invoices($pdo, $userId);

// 1. Statistik Ringkasan Invoice
$kpiStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_invoices,
        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN status IN ('sent', 'overdue') THEN 1 ELSE 0 END) AS unpaid_count,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_count,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END), 0) AS paid_total_value
     FROM invoices
     WHERE user_id = ?"
);
$kpiStmt->execute([$userId]);
$kpi = $kpiStmt->fetch() ?: [
    'total_invoices' => 0,
    'paid_count' => 0,
    'unpaid_count' => 0,
    'overdue_count' => 0,
    'draft_count' => 0,
    'paid_total_value' => '0.00',
];

// 2. Total Pembayaran Aktual Diterima (non-cancelled)
$revStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.amount), 0)
     FROM payments p
     INNER JOIN invoices i ON i.id = p.invoice_id
     WHERE i.user_id = ? AND i.status <> 'cancelled'"
);
$revStmt->execute([$userId]);
$totalReceived = (string) $revStmt->fetchColumn();

// 3. Jumlah Pelanggan Aktif & Total
$custStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_customers,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_customers
     FROM customers
     WHERE user_id = ?"
);
$custStmt->execute([$userId]);
$custStats = $custStmt->fetch() ?: ['total_customers' => 0, 'active_customers' => 0];

// 4. Data Grafik Pendapatan Bulanan (6 bulan terakhir, termasuk bulan ini)
$shortMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$monthBuckets = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -{$i} month");
    $key = date('Y-m', $ts);
    $label = ($shortMonths[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    $monthBuckets[$key] = [
        'label' => $label,
        'amount' => 0.0,
    ];
}
$firstMonthDate = date('Y-m-01', strtotime('first day of -5 month'));

$chartStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') AS ym, COALESCE(SUM(p.amount), 0) AS sum_amount
     FROM payments p
     INNER JOIN invoices i ON i.id = p.invoice_id
     WHERE i.user_id = ?
       AND i.status <> 'cancelled'
       AND p.payment_date >= ?
     GROUP BY ym
     ORDER BY ym ASC"
);
$chartStmt->execute([$userId, $firstMonthDate]);
foreach ($chartStmt->fetchAll() as $row) {
    $ym = (string) $row['ym'];
    if (isset($monthBuckets[$ym])) {
        $monthBuckets[$ym]['amount'] = (float) $row['sum_amount'];
    }
}

$chartLabels = array_column(array_values($monthBuckets), 'label');
$chartValues = array_column(array_values($monthBuckets), 'amount');

// 5. Invoice Terbaru (7 baris)
$recentStmt = $pdo->prepare(
    "SELECT i.*, COALESCE(p.paid_sum, 0) AS total_paid
     FROM invoices i
     LEFT JOIN (
         SELECT invoice_id, SUM(amount) AS paid_sum FROM payments GROUP BY invoice_id
     ) p ON p.invoice_id = i.id
     WHERE i.user_id = ?
     ORDER BY i.issue_date DESC, i.id DESC
     LIMIT 7"
);
$recentStmt->execute([$userId]);
$recentInvoices = $recentStmt->fetchAll();

// 6. Invoice Jatuh Tempo (Overdue)
$overdueStmt = $pdo->prepare(
    "SELECT i.id, i.invoice_number, i.customer_name_snapshot, i.due_date, i.total,
            COALESCE(p.paid_sum, 0) AS total_paid
     FROM invoices i
     LEFT JOIN (
         SELECT invoice_id, SUM(amount) AS paid_sum FROM payments GROUP BY invoice_id
     ) p ON p.invoice_id = i.id
     WHERE i.user_id = ? AND i.status = 'overdue'
     ORDER BY i.due_date ASC
     LIMIT 5"
);
$overdueStmt->execute([$userId]);
$overdueList = $overdueStmt->fetchAll();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan aktivitas invoice, pelanggan, dan pembayaran Anda.';
$activeNav = 'dashboard';
$extraScripts = [asset('vendor/chartjs/chart.umd.min.js')];
require APP_ROOT . '/includes/header.php';
?>

<?php if (!is_business_profile_complete($businessProfile)): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-building-exclamation fs-5"></i>
            <span class="small">Profil bisnis Anda belum lengkap. Lengkapi nama bisnis &amp; informasi rekening agar tampil profesional di setiap invoice PDF.</span>
        </div>
        <a href="<?= e(url('settings/profile.php')) ?>" class="btn btn-sm btn-warning fw-semibold">Lengkapi Profil</a>
    </div>
<?php endif; ?>

<!-- Kartu Ringkasan KPI -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="stat-label mb-1">Total Invoice</div>
                <div class="stat-value tabular-nums"><?= (int) $kpi['total_invoices'] ?></div>
                <div class="small text-muted mt-1"><?= (int) $kpi['draft_count'] ?> draft</div>
            </div>
            <span class="stat-icon bg-primary-soft"><i class="bi bi-file-earmark-text"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="stat-label mb-1">Invoice Lunas</div>
                <div class="stat-value text-success tabular-nums"><?= (int) $kpi['paid_count'] ?></div>
                <div class="small text-muted mt-1 tabular-nums"><?= e(format_rupiah($kpi['paid_total_value'])) ?></div>
            </div>
            <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="stat-label mb-1">Belum Lunas</div>
                <div class="stat-value text-warning tabular-nums"><?= (int) $kpi['unpaid_count'] ?></div>
                <div class="small mt-1 <?= (int) $kpi['overdue_count'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
                    <?= (int) $kpi['overdue_count'] ?> jatuh tempo
                </div>
            </div>
            <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-clock-history"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="stat-label mb-1">Pembayaran Masuk</div>
                <div class="stat-value tabular-nums" style="font-size: 1.25rem;"><?= e(format_rupiah($totalReceived)) ?></div>
                <div class="small text-muted mt-1"><?= (int) $custStats['active_customers'] ?> pelanggan aktif</div>
            </div>
            <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
</div>

<!-- Grafik Pendapatan & Peringatan Overdue -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="inv-card h-100">
            <div class="inv-card-header d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">Grafik Pendapatan Bulanan</h2>
                    <small class="text-muted">Berdasarkan pembayaran aktual diterima (6 bulan terakhir, tidak termasuk invoice dibatalkan).</small>
                </div>
            </div>
            <div class="p-4">
                <div style="position: relative; height: 260px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="inv-card h-100 d-flex flex-column">
            <div class="inv-card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-exclamation-triangle text-danger me-1"></i> Jatuh Tempo
                </h2>
                <a href="<?= e(url('invoices/index.php?status=overdue')) ?>" class="small text-decoration-none">Lihat semua</a>
            </div>

            <?php if (empty($overdueList)): ?>
                <div class="p-4 text-center my-auto">
                    <div class="text-success fs-1 mb-2"><i class="bi bi-shield-check"></i></div>
                    <div class="fw-semibold small">Tidak ada tagihan jatuh tempo</div>
                    <div class="text-muted small">Semua invoice Anda terkendali.</div>
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($overdueList as $od): ?>
                        <?php
                        $odRem = bcsub(bc_round((string) $od['total'], 2), bc_round((string) $od['total_paid'], 2), 2);
                        ?>
                        <li class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <a href="<?= e(url('invoices/detail.php?id=' . (int) $od['id'])) ?>" class="fw-semibold text-primary text-decoration-none small d-block">
                                        <?= e((string) $od['invoice_number']) ?>
                                    </a>
                                    <div class="small text-dark text-truncate"><?= e((string) $od['customer_name_snapshot']) ?></div>
                                    <div class="small text-danger">JT: <?= e(format_date_id((string) $od['due_date'])) ?></div>
                                </div>
                                <div class="text-end small fw-bold text-danger tabular-nums flex-shrink-0">
                                    <?= e(format_rupiah($odRem)) ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Daftar Invoice Terbaru -->
<div class="inv-card">
    <div class="inv-card-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h6 fw-bold mb-0">Invoice Terbaru</h2>
            <small class="text-muted">Daftar tagihan yang paling terakhir diterbitkan atau disusun.</small>
        </div>
        <a href="<?= e(url('invoices/index.php')) ?>" class="btn btn-sm btn-light border">Lihat Semua</a>
    </div>

    <?php if (empty($recentInvoices)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-receipt"></i></div>
            <h3 class="h6 fw-bold mb-1">Belum ada invoice</h3>
            <p class="text-muted small mb-3">Mulai buat invoice pertama Anda untuk melihat ringkasan transaksi di sini.</p>
            <a href="<?= e(url('invoices/create.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Buat Invoice Pertama
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-invoxa mb-0">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan</th>
                        <th>Tanggal Terbit</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentInvoices as $inv): ?>
                        <?php
                        $totalDec = bc_round((string) $inv['total'], 2);
                        $paidDec = bc_round((string) $inv['total_paid'], 2);
                        $remDec = bcsub($totalDec, $paidDec, 2);
                        $isPartial = bccomp($paidDec, '0', 2) > 0 && bccomp($remDec, '0', 2) > 0;
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('invoices/detail.php?id=' . (int) $inv['id'])) ?>" class="fw-bold text-primary text-decoration-none tabular-nums">
                                    <?= e((string) $inv['invoice_number']) ?>
                                </a>
                            </td>
                            <td><?= e((string) $inv['customer_name_snapshot']) ?></td>
                            <td class="small text-muted"><?= e(format_date_id((string) $inv['issue_date'])) ?></td>
                            <td class="small <?= $inv['status'] === 'overdue' ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                <?= e(format_date_id((string) $inv['due_date'])) ?>
                            </td>
                            <td class="text-end fw-semibold tabular-nums"><?= e(format_rupiah($totalDec)) ?></td>
                            <td class="text-center"><?= status_badge_html((string) $inv['status'], $isPartial) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('invoices/detail.php?id=' . (int) $inv['id'])) ?>" class="btn btn-sm btn-light border">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
window.INVOXA_REVENUE_CHART = <?= json_encode([
    'labels' => $chartLabels,
    'values' => $chartValues,
], JSON_UNESCAPED_UNICODE) ?>;

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('revenueChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const payload = window.INVOXA_REVENUE_CHART || { labels: [], values: [] };
    const formatIdr = (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID');

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: payload.labels,
            datasets: [{
                label: 'Pembayaran Diterima',
                data: payload.values,
                backgroundColor: 'rgba(79, 70, 229, 0.85)',
                hoverBackgroundColor: 'rgba(67, 56, 202, 1)',
                borderRadius: 8,
                maxBarThickness: 48,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => formatIdr(ctx.parsed.y || 0),
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => {
                            if (value >= 1000000) return 'Rp ' + (value / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                            if (value >= 1000) return 'Rp ' + (value / 1000).toLocaleString('id-ID') + ' rb';
                            return 'Rp ' + value;
                        },
                    },
                    grid: { color: '#f1f5f9' },
                },
                x: {
                    grid: { display: false },
                },
            },
        },
    });
});
</script>

<?php require APP_ROOT . '/includes/footer.php'; ?>
