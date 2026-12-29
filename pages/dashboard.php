<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = get_owner_id($pdo);
sync_overdue($pdo, $userId);

// Cek kelengkapan profil bisnis
$pStmt = $pdo->prepare('SELECT * FROM business_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$profil = $pStmt->fetch() ?: [];

// 1. Ringkasan jumlah & nilai invoice
$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_invoice,
        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS jml_lunas,
        SUM(CASE WHEN status IN ('sent', 'overdue') THEN 1 ELSE 0 END) AS jml_belum_lunas,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) AS jml_overdue,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END), 0) AS nilai_lunas
     FROM invoices WHERE user_id = ?"
);
$stmt->execute([$userId]);
$kpi = $stmt->fetch();

// 2. Total pembayaran masuk (bukan invoice dibatalkan)
$bayarStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.amount), 0)
     FROM payments p
     JOIN invoices i ON i.id = p.invoice_id
     WHERE i.user_id = ? AND i.status != 'cancelled'"
);
$bayarStmt->execute([$userId]);
$totalMasuk = (float) $bayarStmt->fetchColumn();

// 3. Jumlah pelanggan aktif
$custStmt = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE user_id = ? AND is_active = 1');
$custStmt->execute([$userId]);
$jmlPelanggan = (int) $custStmt->fetchColumn();

// 4. Data grafik pendapatan 6 bulan terakhir (basis pembayaran masuk)
$namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$labelBulan = [];
$dataBulan  = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i month");
    $ym = date('Y-m', $ts);
    $labelBulan[$ym] = $namaBulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    $dataBulan[$ym]  = 0;
}

$mulai = date('Y-m-01', strtotime('first day of -5 month'));
$grafikStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') AS ym, SUM(p.amount) AS total
     FROM payments p
     JOIN invoices i ON i.id = p.invoice_id
     WHERE i.user_id = ? AND i.status != 'cancelled' AND p.payment_date >= ?
     GROUP BY ym"
);
$grafikStmt->execute([$userId, $mulai]);
foreach ($grafikStmt->fetchAll() as $row) {
    if (isset($dataBulan[$row['ym']])) {
        $dataBulan[$row['ym']] = (float) $row['total'];
    }
}

// 5. Daftar invoice jatuh tempo (maks 5)
$odStmt = $pdo->prepare(
    "SELECT i.id, i.invoice_number, i.due_date, i.total, c.name AS customer_name,
            COALESCE((SELECT SUM(amount) FROM payments WHERE invoice_id = i.id), 0) AS sudah_bayar
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     WHERE i.user_id = ? AND i.status = 'overdue'
     ORDER BY i.due_date ASC LIMIT 5"
);
$odStmt->execute([$userId]);
$overdueList = $odStmt->fetchAll();

// 6. Daftar 7 invoice terbaru
$recStmt = $pdo->prepare(
    "SELECT i.*, c.name AS customer_name,
            COALESCE((SELECT SUM(amount) FROM payments WHERE invoice_id = i.id), 0) AS sudah_bayar
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     WHERE i.user_id = ?
     ORDER BY i.issue_date DESC, i.id DESC LIMIT 7"
);
$recStmt->execute([$userId]);
$terbaru = $recStmt->fetchAll();

tampil_header('Dashboard', 'dashboard');
?>

<?php if (empty($profil['business_name'])): ?>
    <div class="alert alert-warning">
        Profil bisnis Anda belum lengkap. <a href="<?= e(url('pages/profile.php')) ?>"><strong>Lengkapi Profil Bisnis</strong></a> agar nama dan rekening Anda tampil pada invoice PDF.
    </div>
<?php endif; ?>

<!-- 4 Kartu Ringkasan KPI -->
<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Invoice</div>
        <div class="stat-value"><?= (int) $kpi['total_invoice'] ?></div>
        <div class="stat-sub">Seluruh invoice tercatat</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Invoice Lunas</div>
        <div class="stat-value text-success"><?= (int) $kpi['jml_lunas'] ?></div>
        <div class="stat-sub"><?= e(format_rupiah($kpi['nilai_lunas'])) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Belum Lunas</div>
        <div class="stat-value text-warning"><?= (int) $kpi['jml_belum_lunas'] ?></div>
        <div class="stat-sub <?= (int) $kpi['jml_overdue'] > 0 ? 'text-danger fw-bold' : '' ?>">
            <?= (int) $kpi['jml_overdue'] ?> jatuh tempo
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pembayaran Masuk</div>
        <div class="stat-value" style="font-size:19px;"><?= e(format_rupiah($totalMasuk)) ?></div>
        <div class="stat-sub"><?= $jmlPelanggan ?> pelanggan aktif</div>
    </div>
</section>

<!-- Grafik Pendapatan & Tagihan Jatuh Tempo -->
<section class="dash-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Grafik Pendapatan Bulanan (6 Bulan Terakhir)</h2>
        </div>
        <div class="card-body">
            <div style="position:relative; height:250px;">
                <canvas id="grafikPendapatan"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Jatuh Tempo</h2>
            <a href="<?= e(url('pages/invoices.php?status=overdue')) ?>" class="small">Lihat semua</a>
        </div>
        <?php if (empty($overdueList)): ?>
            <div class="empty-state">Tidak ada tagihan jatuh tempo.</div>
        <?php else: ?>
            <?php foreach ($overdueList as $od): ?>
                <?php $sisa = max(0, $od['total'] - $od['sudah_bayar']); ?>
                <div class="overdue-item">
                    <div>
                        <a href="<?= e(url('pages/invoice_detail.php?id=' . (int) $od['id'])) ?>" class="fw-bold small"><?= e($od['invoice_number']) ?></a>
                        <div class="small"><?= e($od['customer_name']) ?></div>
                        <div class="small text-danger">JT: <?= e(format_tanggal($od['due_date'])) ?></div>
                    </div>
                    <div class="text-danger fw-bold small"><?= e(format_rupiah($sisa)) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Tabel Invoice Terbaru -->
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Invoice Terbaru</h2>
        <a href="<?= e(url('pages/invoices.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
    <?php if (empty($terbaru)): ?>
        <div class="empty-state">
            <p class="mb-2">Belum ada invoice dibuat.</p>
            <a href="<?= e(url('pages/invoice_create.php')) ?>" class="btn btn-primary btn-sm">+ Buat Invoice Pertama</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan</th>
                        <th>Terbit</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-right">Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($terbaru as $inv): ?>
                        <?php $parsial = ($inv['sudah_bayar'] > 0 && $inv['sudah_bayar'] < $inv['total']); ?>
                        <tr>
                            <td><a href="<?= e(url('pages/invoice_detail.php?id=' . (int) $inv['id'])) ?>" class="fw-bold"><?= e($inv['invoice_number']) ?></a></td>
                            <td><?= e($inv['customer_name']) ?></td>
                            <td class="small text-muted"><?= e(format_tanggal($inv['issue_date'])) ?></td>
                            <td class="small <?= $inv['status'] === 'overdue' ? 'text-danger fw-bold' : 'text-muted' ?>"><?= e(format_tanggal($inv['due_date'])) ?></td>
                            <td class="text-right fw-bold"><?= e(format_rupiah($inv['total'])) ?></td>
                            <td class="text-center"><?= badge_status($inv['status'], $parsial) ?></td>
                            <td class="text-right">
                                <a href="<?= e(url('pages/invoice_detail.php?id=' . (int) $inv['id'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
window.DATA_GRAFIK = <?= json_encode([
    'labels' => array_values($labelBulan),
    'values' => array_values($dataBulan),
]) ?>;

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('grafikPendapatan');
    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: window.DATA_GRAFIK.labels,
            datasets: [{
                label: 'Pembayaran Diterima',
                data: window.DATA_GRAFIK.values,
                backgroundColor: '#4f46e5',
                borderRadius: 6,
                maxBarThickness: 46
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'Rp ' + Math.round(ctx.parsed.y).toLocaleString('id-ID')
                    }
                }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>

<?php tampil_footer([url('assets/vendor/chartjs/chart.umd.min.js')]); ?>
