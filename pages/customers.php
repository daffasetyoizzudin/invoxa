<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = get_owner_id($pdo);

// Proses hapus permanen atau nonaktifkan pelanggan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_id'])) {
    $id = (int) $_POST['hapus_id'];

    $cek = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
    $cek->execute([$id, $userId]);
    $cust = $cek->fetch();

    if ($cust) {
        $jmlInvStmt = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE customer_id = ? AND user_id = ?');
        $jmlInvStmt->execute([$id, $userId]);
        $jmlInv = (int) $jmlInvStmt->fetchColumn();

        if ($jmlInv === 0) {
            $pdo->prepare('DELETE FROM customers WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
            set_flash('success', 'Pelanggan "' . $cust['name'] . '" berhasil dihapus permanen.');
        } else {
            $statusBaru = $cust['is_active'] ? 0 : 1;
            $pdo->prepare('UPDATE customers SET is_active = ? WHERE id = ? AND user_id = ?')
                ->execute([$statusBaru, $id, $userId]);
            $pesan = $statusBaru === 0
                ? 'Pelanggan dinonaktifkan karena sudah memiliki ' . $jmlInv . ' invoice.'
                : 'Pelanggan "' . $cust['name'] . '" berhasil diaktifkan kembali.';
            set_flash('info', $pesan);
        }
    }
    redirect('pages/customers.php');
}

// Ambil filter & pencarian dari URL (GET)
$cari   = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'aktif';

$where  = 'c.user_id = ?';
$params = [$userId];

if ($status === 'aktif') {
    $where .= ' AND c.is_active = 1';
} elseif ($status === 'nonaktif') {
    $where .= ' AND c.is_active = 0';
}

if ($cari !== '') {
    $where .= ' AND (c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
    $like = "%$cari%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM invoices i WHERE i.customer_id = c.id) AS jml_invoice
        FROM customers c
        WHERE $where
        ORDER BY c.is_active DESC, c.name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$tombolTambah = '<a href="' . e(url('pages/customer_form.php')) . '" class="btn btn-primary btn-sm">+ Tambah Pelanggan</a>';
tampil_header('Pelanggan', 'customers', $tombolTambah);
?>

<div class="card">
    <div class="card-header">
        <div class="tabs">
            <a href="<?= e(url('pages/customers.php?status=aktif')) ?>" class="tab <?= $status === 'aktif' ? 'active' : '' ?>">Aktif</a>
            <a href="<?= e(url('pages/customers.php?status=nonaktif')) ?>" class="tab <?= $status === 'nonaktif' ? 'active' : '' ?>">Nonaktif</a>
            <a href="<?= e(url('pages/customers.php?status=semua')) ?>" class="tab <?= $status === 'semua' ? 'active' : '' ?>">Semua</a>
        </div>

        <form method="get" action="" class="inline-form">
            <input type="hidden" name="status" value="<?= e($status) ?>">
            <input type="text" name="q" class="input" style="width:220px;" value="<?= e($cari) ?>" placeholder="Cari nama, email, HP...">
            <button type="submit" class="btn btn-outline-primary btn-sm">Cari</button>
            <?php if ($cari !== ''): ?>
                <a href="<?= e(url('pages/customers.php?status=' . $status)) ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($customers)): ?>
        <div class="empty-state">
            <p class="mb-2">Belum ada data pelanggan.</p>
            <a href="<?= e(url('pages/customer_form.php')) ?>" class="btn btn-primary btn-sm">+ Tambah Pelanggan</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email / Telepon</th>
                        <th>Alamat</th>
                        <th class="text-center">Invoice</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong>
                                <div class="small text-muted">Dibuat <?= e(format_tanggal($c['created_at'])) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($c['email'] ?: '-') ?></div>
                                <div class="text-muted"><?= e($c['phone'] ?: '-') ?></div>
                            </td>
                            <td class="small text-muted"><?= e($c['address'] ?: '-') ?></td>
                            <td class="text-center fw-bold"><?= (int) $c['jml_invoice'] ?></td>
                            <td class="text-center">
                                <?php if ($c['is_active']): ?>
                                    <span class="badge badge-paid">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-draft">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <div class="btn-group" style="justify-content:flex-end;">
                                    <a href="<?= e(url('pages/customer_form.php?id=' . (int) $c['id'])) ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <?php
                                    if ((int) $c['jml_invoice'] === 0) {
                                        $btnLabel = 'Hapus';
                                        $konfirm  = 'Hapus permanen pelanggan ini?';
                                    } elseif ($c['is_active']) {
                                        $btnLabel = 'Nonaktifkan';
                                        $konfirm  = 'Pelanggan sudah punya invoice sehingga tidak dihapus permanen. Nonaktifkan?';
                                    } else {
                                        $btnLabel = 'Aktifkan';
                                        $konfirm  = 'Aktifkan kembali pelanggan ini?';
                                    }
                                    ?>
                                    <form method="post" action="" data-confirm="<?= e($konfirm) ?>">
                                        <input type="hidden" name="hapus_id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><?= $btnLabel ?></button>
                                    </form>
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
