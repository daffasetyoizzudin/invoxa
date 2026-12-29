<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = cek_login();
sync_overdue($pdo, $userId);

$id = (int) ($_GET['id'] ?? 0);

// Ambil invoice beserta data pelanggan dan profil bisnis
$stmt = $pdo->prepare(
    'SELECT i.*, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone, c.address AS customer_address
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     WHERE i.id = ? AND i.user_id = ? LIMIT 1'
);
$stmt->execute([$id, $userId]);
$inv = $stmt->fetch();

if (!$inv) {
    set_flash('danger', 'Invoice tidak ditemukan.');
    redirect('invoices/index.php');
}

// Proses semua aksi POST (terbitkan, batalkan, hapus draft, bayar, hapus bayar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'terbitkan' && $inv['status'] === 'draft') {
        $statusBaru = ($inv['due_date'] < date('Y-m-d')) ? 'overdue' : 'sent';
        $pdo->prepare('UPDATE invoices SET status = ? WHERE id = ? AND user_id = ?')->execute([$statusBaru, $id, $userId]);
        set_flash('success', 'Invoice berhasil diterbitkan.');
    } elseif ($aksi === 'batalkan') {
        $jmlBayarStmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE invoice_id = ?');
        $jmlBayarStmt->execute([$id]);
        if ((int) $jmlBayarStmt->fetchColumn() > 0) {
            set_flash('danger', 'Invoice yang sudah ada pembayaran tidak bisa dibatalkan.');
        } else {
            $pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
            set_flash('info', 'Invoice berhasil dibatalkan.');
        }
    } elseif ($aksi === 'hapus_draft' && $inv['status'] === 'draft') {
        $pdo->prepare('DELETE FROM invoices WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        set_flash('success', 'Draft invoice berhasil dihapus.');
        redirect('invoices/index.php');
    } elseif ($aksi === 'bayar' && in_array($inv['status'], ['sent', 'overdue'], true)) {
        $nominal = round((float) ($_POST['amount'] ?? 0), 2);
        $tgl     = trim($_POST['payment_date'] ?? date('Y-m-d'));
        $metode  = trim($_POST['payment_method'] ?? 'Transfer Bank');
        $catatan = trim($_POST['notes'] ?? '');

        $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?');
        $paidStmt->execute([$id]);
        $sudahBayar = (float) $paidStmt->fetchColumn();
        $sisa = round((float) $inv['total'] - $sudahBayar, 2);

        if ($nominal <= 0) {
            set_flash('danger', 'Nominal pembayaran harus lebih dari 0.');
        } elseif ($nominal > $sisa) {
            set_flash('danger', 'Nominal pembayaran melebihi sisa tagihan (' . format_rupiah($sisa) . ').');
        } else {
            $pdo->prepare('INSERT INTO payments (invoice_id, amount, payment_date, payment_method, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $nominal, $tgl, $metode, $catatan]);

            if ($sudahBayar + $nominal >= (float) $inv['total']) {
                $pdo->prepare("UPDATE invoices SET status = 'paid' WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
                set_flash('success', 'Pembayaran dicatat. Invoice sekarang LUNAS!');
            } else {
                set_flash('success', 'Pembayaran bertahap ' . format_rupiah($nominal) . ' berhasil dicatat.');
            }
        }
    } elseif ($aksi === 'hapus_bayar') {
        $payId = (int) ($_POST['payment_id'] ?? 0);
        $pdo->prepare('DELETE FROM payments WHERE id = ? AND invoice_id = ?')->execute([$payId, $id]);

        $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?');
        $paidStmt->execute([$id]);
        $sudahBayarBaru = (float) $paidStmt->fetchColumn();

        if ($inv['status'] === 'paid' && $sudahBayarBaru < (float) $inv['total']) {
            $statusKembali = ($inv['due_date'] < date('Y-m-d')) ? 'overdue' : 'sent';
            $pdo->prepare('UPDATE invoices SET status = ? WHERE id = ? AND user_id = ?')->execute([$statusKembali, $id, $userId]);
        }
        set_flash('info', 'Catatan pembayaran dihapus dan sisa tagihan diperbarui.');
    }

    redirect('invoices/detail.php?id=' . $id);
}

// Ambil profil bisnis, item invoice, dan riwayat pembayaran
$pStmt = $pdo->prepare('SELECT * FROM business_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$profil = $pStmt->fetch() ?: [];

$iStmt = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();

$payStmt = $pdo->prepare('SELECT * FROM payments WHERE invoice_id = ? ORDER BY payment_date DESC, id DESC');
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$sudahBayar = array_sum(array_column($payments, 'amount'));
$sisa       = max(0, (float) $inv['total'] - $sudahBayar);
$persen     = ((float) $inv['total'] > 0) ? min(100, round(($sudahBayar / (float) $inv['total']) * 100)) : 0;
$parsial    = ($sudahBayar > 0 && $sisa > 0);
$dpp        = (float) $inv['subtotal'] - (float) $inv['discount_amount'];
$logoAda    = !empty($profil['logo']) && is_file(__DIR__ . '/../uploads/logos/' . basename($profil['logo']));

$tombolKembali = '<a href="' . e(url('invoices/index.php')) . '" class="btn btn-outline btn-sm">&larr; Kembali</a>';
tampil_header('Detail Invoice ' . $inv['invoice_number'], 'invoices', $tombolKembali);
?>

<!-- Toolbar Aksi -->
<div class="card">
    <div class="card-body" style="padding:14px 20px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; align-items:center;">
        <div><?= badge_status($inv['status'], $parsial) ?></div>
        <div class="btn-group">
            <a href="<?= e(url('invoices/pdf.php?id=' . $id . '&mode=preview')) ?>" target="_blank" class="btn btn-outline btn-sm">Preview PDF</a>
            <a href="<?= e(url('invoices/pdf.php?id=' . $id . '&mode=download')) ?>" class="btn btn-outline-primary btn-sm">Unduh PDF</a>

            <?php if ($inv['status'] === 'draft'): ?>
                <form method="post" action="" data-confirm="Terbitkan invoice ini?">
                    <input type="hidden" name="aksi" value="terbitkan">
                    <button type="submit" class="btn btn-primary btn-sm">Terbitkan</button>
                </form>
                <form method="post" action="" data-confirm="Hapus permanen draft invoice ini?">
                    <input type="hidden" name="aksi" value="hapus_draft">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Draft</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($inv['status'], ['draft', 'sent', 'overdue'], true) && empty($payments)): ?>
                <form method="post" action="" data-confirm="Batalkan invoice ini?">
                    <input type="hidden" name="aksi" value="batalkan">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="detail-grid">
    <!-- Dokumen Invoice -->
    <div class="invoice-paper">
        <div class="inv-head">
            <div>
                <?php if ($logoAda): ?>
                    <img src="<?= e(url('uploads/logos/' . basename($profil['logo']))) ?>" alt="Logo" class="logo-img">
                <?php endif; ?>
                <strong style="font-size:17px; display:block;"><?= e($profil['business_name'] ?: ($_SESSION['user_name'] ?? 'Bisnis Anda')) ?></strong>
                <?php if (!empty($profil['email'])): ?><div class="small text-muted"><?= e($profil['email']) ?></div><?php endif; ?>
                <?php if (!empty($profil['phone'])): ?><div class="small text-muted"><?= e($profil['phone']) ?></div><?php endif; ?>
                <?php if (!empty($profil['address'])): ?><div class="small text-muted"><?= nl2br(e($profil['address'])) ?></div><?php endif; ?>
            </div>
            <div class="text-right">
                <div style="font-size:24px; font-weight:700; color:#4f46e5;">INVOICE</div>
                <div class="small">No: <strong><?= e($inv['invoice_number']) ?></strong></div>
                <div class="small text-muted">Terbit: <?= e(format_tanggal($inv['issue_date'])) ?></div>
                <div class="small <?= $inv['status'] === 'overdue' ? 'text-danger fw-bold' : 'text-muted' ?>">Jatuh Tempo: <?= e(format_tanggal($inv['due_date'])) ?></div>
            </div>
        </div>

        <div class="mb-3">
            <div class="stat-label">Ditagihkan Kepada</div>
            <strong style="font-size:15px;"><?= e($inv['customer_name']) ?></strong>
            <?php if (!empty($inv['customer_email'])): ?><div class="small text-muted"><?= e($inv['customer_email']) ?></div><?php endif; ?>
            <?php if (!empty($inv['customer_phone'])): ?><div class="small text-muted"><?= e($inv['customer_phone']) ?></div><?php endif; ?>
            <?php if (!empty($inv['customer_address'])): ?><div class="small text-muted"><?= nl2br(e($inv['customer_address'])) ?></div><?php endif; ?>
        </div>

        <div class="table-wrap mb-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <strong><?= e($it['item_name']) ?></strong>
                                <?php if (!empty($it['description'])): ?><div class="small text-muted"><?= e($it['description']) ?></div><?php endif; ?>
                            </td>
                            <td class="text-right"><?= e(rtrim(rtrim($it['quantity'], '0'), '.')) ?></td>
                            <td class="text-right"><?= e(format_rupiah($it['unit_price'])) ?></td>
                            <td class="text-right fw-bold"><?= e(format_rupiah($it['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="form-grid">
            <div>
                <?php if (!empty($profil['payment_info'])): ?>
                    <div class="small fw-bold">Informasi Pembayaran</div>
                    <div class="small text-muted mb-2"><?= nl2br(e($profil['payment_info'])) ?></div>
                <?php endif; ?>
                <?php if (!empty($inv['notes'])): ?>
                    <div class="small fw-bold">Catatan</div>
                    <div class="small text-muted"><?= nl2br(e($inv['notes'])) ?></div>
                <?php endif; ?>
            </div>
            <div class="summary-box">
                <div class="summary-row"><span>Subtotal</span><span><?= e(format_rupiah($inv['subtotal'])) ?></span></div>
                <div class="summary-row"><span>Diskon (<?= (float) $inv['discount_percent'] ?>%)</span><span class="text-danger">-<?= e(format_rupiah($inv['discount_amount'])) ?></span></div>
                <div class="summary-row"><span>DPP</span><span><?= e(format_rupiah($dpp)) ?></span></div>
                <div class="summary-row"><span>Pajak (<?= (float) $inv['tax_percent'] ?>%)</span><span><?= e(format_rupiah($inv['tax_amount'])) ?></span></div>
                <div class="summary-row summary-total"><span>Total</span><span><?= e(format_rupiah($inv['total'])) ?></span></div>
            </div>
        </div>
    </div>

    <!-- Panel Pembayaran -->
    <div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Ringkasan Pembayaran</h3></div>
            <div class="card-body">
                <div class="summary-row"><span>Total Tagihan</span><strong><?= e(format_rupiah($inv['total'])) ?></strong></div>
                <div class="summary-row"><span>Sudah Dibayar</span><strong class="text-success"><?= e(format_rupiah($sudahBayar)) ?></strong></div>
                <div class="summary-row"><span>Sisa Tagihan</span><strong class="<?= $sisa > 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_rupiah($sisa)) ?></strong></div>
                <div class="progress"><div class="progress-bar" style="width:<?= $persen ?>%;"></div></div>
                <div class="small text-muted mb-3"><?= $persen ?>% terbayar</div>

                <?php if (in_array($inv['status'], ['sent', 'overdue'], true) && $sisa > 0): ?>
                    <form method="post" action="">
                        <input type="hidden" name="aksi" value="bayar">
                        <div class="form-group">
                            <label class="label small" for="amount">Nominal Bayar (Rp)</label>
                            <input type="number" step="0.01" min="1" max="<?= $sisa ?>" id="amount" name="amount" class="input" value="<?= $sisa ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="label small" for="payment_date">Tanggal Bayar</label>
                            <input type="date" id="payment_date" name="payment_date" class="input" value="<?= e(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="label small" for="payment_method">Metode</label>
                            <select id="payment_method" name="payment_method" class="select">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Tunai">Tunai</option>
                                <option value="E-Wallet">E-Wallet</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="label small" for="pay_notes">Catatan</label>
                            <input type="text" id="pay_notes" name="notes" class="input" placeholder="DP / Pelunasan">
                        </div>
                        <button type="submit" class="btn btn-success btn-block">Simpan Pembayaran</button>
                    </form>
                <?php elseif ($inv['status'] === 'paid'): ?>
                    <div class="alert alert-success mb-0">Invoice ini sudah lunas.</div>
                <?php elseif ($inv['status'] === 'draft'): ?>
                    <div class="alert alert-info mb-0">Terbitkan invoice terlebih dahulu untuk mencatat pembayaran.</div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">Invoice telah dibatalkan.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Riwayat Pembayaran (<?= count($payments) ?>)</h3></div>
            <?php if (empty($payments)): ?>
                <div class="empty-state small">Belum ada pembayaran.</div>
            <?php else: ?>
                <?php foreach ($payments as $p): ?>
                    <div class="overdue-item">
                        <div>
                            <strong class="text-success"><?= e(format_rupiah($p['amount'])) ?></strong>
                            <div class="small text-muted"><?= e(format_tanggal($p['payment_date'])) ?> &bull; <?= e($p['payment_method']) ?></div>
                            <?php if (!empty($p['notes'])): ?><div class="small text-muted"><?= e($p['notes']) ?></div><?php endif; ?>
                        </div>
                        <form method="post" action="" data-confirm="Hapus catatan pembayaran ini?">
                            <input type="hidden" name="aksi" value="hapus_bayar">
                            <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php tampil_footer(); ?>
