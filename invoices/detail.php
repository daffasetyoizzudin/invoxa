<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

sync_overdue_invoices($pdo, $userId);

$invoiceId = (int) ($_GET['id'] ?? 0);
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

$payStmt = $pdo->prepare('SELECT * FROM payments WHERE invoice_id = ? ORDER BY payment_date DESC, id DESC');
$payStmt->execute([$invoiceId]);
$payments = $payStmt->fetchAll();

$paySummary = get_invoice_payment_summary($pdo, $invoiceId, (string) $invoice['total']);
$dpp = bcsub((string) $invoice['subtotal'], (string) $invoice['discount_amount'], 2);

$revisedFrom = null;
if (!empty($invoice['revised_from_id'])) {
    $rfStmt = $pdo->prepare('SELECT id, invoice_number FROM invoices WHERE id = ? AND user_id = ? LIMIT 1');
    $rfStmt->execute([(int) $invoice['revised_from_id'], $userId]);
    $revisedFrom = $rfStmt->fetch() ?: null;
}

$logoFile = resolve_logo_path($invoice['business_logo_snapshot'] ?? null);
$canRecordPayment = in_array($invoice['status'], ['sent', 'overdue'], true) && bccomp($paySummary['remaining'], '0', 2) > 0;
$canCancel = in_array($invoice['status'], ['draft', 'sent', 'overdue'], true) && $paySummary['payment_count'] === 0;
$canEdit = $invoice['status'] === 'draft';
$canDuplicate = in_array($invoice['status'], ['sent', 'overdue', 'cancelled', 'paid'], true);

$pageTitle = 'Detail Invoice ' . $invoice['invoice_number'];
$pageSubtitle = 'Snapshot tersimpan — perubahan profil bisnis atau pelanggan tidak mengubah dokumen ini.';
$activeNav = 'invoices';
$topbarActions = '<a href="' . e(url('invoices/index.php')) . '" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>';
require APP_ROOT . '/includes/header.php';
?>

<!-- Toolbar Aksi -->
<div class="inv-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?= status_badge_html((string) $invoice['status'], $paySummary['is_partial']) ?>
        <?php if ($revisedFrom): ?>
            <span class="small text-muted">
                Revisi dari <a href="<?= e(url('invoices/detail.php?id=' . (int) $revisedFrom['id'])) ?>" class="fw-semibold text-decoration-none"><?= e((string) $revisedFrom['invoice_number']) ?></a>
            </span>
        <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('invoices/generate_pdf.php?id=' . $invoiceId . '&mode=preview')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Preview PDF
        </a>
        <a href="<?= e(url('invoices/generate_pdf.php?id=' . $invoiceId . '&mode=download')) ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-download me-1"></i> Unduh PDF
        </a>

        <?php if ($canEdit): ?>
            <a href="<?= e(url('invoices/edit.php?id=' . $invoiceId)) ?>" class="btn btn-sm btn-light border">
                <i class="bi bi-pencil me-1"></i> Edit Draft
            </a>
            <form action="<?= e(url('invoices/update_status.php')) ?>" method="post" class="d-inline"
                  data-confirm="Terbitkan invoice <?= e((string) $invoice['invoice_number']) ?>? Setelah diterbitkan, invoice tidak dapat diedit langsung.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $invoiceId ?>">
                <input type="hidden" name="action" value="issue">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-send-check me-1"></i> Terbitkan
                </button>
            </form>
        <?php endif; ?>

        <?php if ($canRecordPayment): ?>
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal">
                <i class="bi bi-cash-coin me-1"></i> Catat Pembayaran
            </button>
        <?php endif; ?>

        <?php if ($canDuplicate): ?>
            <form action="<?= e(url('invoices/update_status.php')) ?>" method="post" class="d-inline"
                  data-confirm="Buat draft revisi baru berdasarkan <?= e((string) $invoice['invoice_number']) ?>?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $invoiceId ?>">
                <input type="hidden" name="action" value="duplicate">
                <button type="submit" class="btn btn-sm btn-light border">
                    <i class="bi bi-copy me-1"></i> Duplikasi Revisi
                </button>
            </form>
        <?php endif; ?>

        <?php if ($canCancel): ?>
            <form action="<?= e(url('invoices/update_status.php')) ?>" method="post" class="d-inline"
                  data-confirm="Batalkan invoice <?= e((string) $invoice['invoice_number']) ?>? Invoice yang dibatalkan tidak dihitung sebagai pendapatan.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $invoiceId ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-x-circle me-1"></i> Batalkan
                </button>
            </form>
        <?php endif; ?>

        <?php if ($canEdit && $paySummary['payment_count'] === 0): ?>
            <form action="<?= e(url('invoices/update_status.php')) ?>" method="post" class="d-inline"
                  data-confirm="Hapus permanen draft invoice <?= e((string) $invoice['invoice_number']) ?>?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $invoiceId ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Dokumen Invoice (Snapshot) -->
    <div class="col-lg-8">
        <div class="invoice-paper">
            <div class="row g-3 align-items-start pb-4 border-bottom mb-4">
                <div class="col-sm-7">
                    <?php if ($logoFile !== null): ?>
                        <img src="<?= e(url('uploads/logos/' . basename((string) $invoice['business_logo_snapshot']))) ?>"
                             alt="Logo" class="invoice-logo-preview mb-2">
                    <?php endif; ?>
                    <h2 class="h5 fw-bold mb-1"><?= e((string) $invoice['business_name_snapshot']) ?></h2>
                    <?php if (!empty($invoice['business_owner_snapshot'])): ?>
                        <div class="small text-muted">a.n. <?= e((string) $invoice['business_owner_snapshot']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($invoice['business_email_snapshot'])): ?>
                        <div class="small text-muted"><?= e((string) $invoice['business_email_snapshot']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($invoice['business_phone_snapshot'])): ?>
                        <div class="small text-muted"><?= e((string) $invoice['business_phone_snapshot']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($invoice['business_address_snapshot'])): ?>
                        <div class="small text-muted mt-1"><?= nl2br(e((string) $invoice['business_address_snapshot'])) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-sm-5 text-sm-end">
                    <div class="text-uppercase fw-bold text-primary fs-3 lh-1 mb-2">INVOICE</div>
                    <div class="small text-muted">Nomor: <strong class="text-dark tabular-nums"><?= e((string) $invoice['invoice_number']) ?></strong></div>
                    <div class="small text-muted">Tanggal Terbit: <strong class="text-dark"><?= e(format_date_id((string) $invoice['issue_date'])) ?></strong></div>
                    <div class="small text-muted">Jatuh Tempo: <strong class="<?= $invoice['status'] === 'overdue' ? 'text-danger' : 'text-dark' ?>"><?= e(format_date_id((string) $invoice['due_date'])) ?></strong></div>
                </div>
            </div>

            <div class="mb-4">
                <div class="small text-uppercase text-muted fw-semibold mb-1">Ditagihkan Kepada</div>
                <div class="fw-bold text-dark fs-6"><?= e((string) $invoice['customer_name_snapshot']) ?></div>
                <?php if (!empty($invoice['customer_email_snapshot'])): ?>
                    <div class="small text-muted"><?= e((string) $invoice['customer_email_snapshot']) ?></div>
                <?php endif; ?>
                <?php if (!empty($invoice['customer_phone_snapshot'])): ?>
                    <div class="small text-muted"><?= e((string) $invoice['customer_phone_snapshot']) ?></div>
                <?php endif; ?>
                <?php if (!empty($invoice['customer_address_snapshot'])): ?>
                    <div class="small text-muted"><?= nl2br(e((string) $invoice['customer_address_snapshot'])) ?></div>
                <?php endif; ?>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Item Produk / Jasa</th>
                            <th class="text-end" style="width: 90px;">Qty</th>
                            <th class="text-end" style="width: 150px;">Harga Satuan</th>
                            <th class="text-end" style="width: 150px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e((string) $item['item_name']) ?></div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="small text-muted"><?= e((string) $item['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end tabular-nums"><?= e(format_qty($item['quantity'])) ?></td>
                                <td class="text-end tabular-nums"><?= e(format_rupiah($item['unit_price'])) ?></td>
                                <td class="text-end fw-semibold tabular-nums"><?= e(format_rupiah($item['subtotal'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <?php if (!empty($invoice['payment_info_snapshot'])): ?>
                        <div class="small fw-semibold text-dark mb-1">Informasi Pembayaran</div>
                        <div class="small text-muted mb-3"><?= nl2br(e((string) $invoice['payment_info_snapshot'])) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($invoice['notes'])): ?>
                        <div class="small fw-semibold text-dark mb-1">Catatan</div>
                        <div class="small text-muted"><?= nl2br(e((string) $invoice['notes'])) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Subtotal</td>
                            <td class="text-end tabular-nums"><?= e(format_rupiah($invoice['subtotal'])) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Diskon (<?= e(format_qty($invoice['discount_percent'])) ?>%)</td>
                            <td class="text-end text-danger tabular-nums">-<?= e(format_rupiah($invoice['discount_amount'])) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">DPP</td>
                            <td class="text-end tabular-nums"><?= e(format_rupiah($dpp)) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pajak (<?= e(format_qty($invoice['tax_percent'])) ?>%)</td>
                            <td class="text-end tabular-nums"><?= e(format_rupiah($invoice['tax_amount'])) ?></td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-bold fs-6 pt-2">Total Tagihan</td>
                            <td class="text-end fw-bold fs-5 text-primary pt-2 tabular-nums"><?= e(format_rupiah($invoice['total'])) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Pembayaran -->
    <div class="col-lg-4">
        <div class="inv-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3">Ringkasan Pembayaran</h3>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Total Tagihan</span>
                <span class="fw-semibold tabular-nums"><?= e(format_rupiah($invoice['total'])) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Sudah Dibayar</span>
                <span class="fw-semibold text-success tabular-nums"><?= e(format_rupiah($paySummary['total_paid'])) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-3">
                <span class="text-muted">Sisa Tagihan</span>
                <span class="fw-bold <?= bccomp($paySummary['remaining'], '0', 2) > 0 ? 'text-danger' : 'text-success' ?> tabular-nums">
                    <?= e(format_rupiah($paySummary['remaining'])) ?>
                </span>
            </div>

            <div class="progress mb-2" style="height: 8px;">
                <div class="progress-bar bg-success" role="progressbar" style="width: <?= (int) $paySummary['progress_percent'] ?>%;" aria-valuenow="<?= (int) $paySummary['progress_percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div class="small text-muted mb-3"><?= (int) $paySummary['progress_percent'] ?>% terbayar</div>

            <?php if ($canRecordPayment): ?>
                <button type="button" class="btn btn-success btn-sm w-100" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="bi bi-cash-coin me-1"></i> Catat Pembayaran
                </button>
            <?php elseif ($invoice['status'] === 'draft'): ?>
                <div class="alert alert-light border small text-muted mb-0">
                    Terbitkan invoice terlebih dahulu untuk mencatat pembayaran.
                </div>
            <?php elseif ($invoice['status'] === 'paid'): ?>
                <div class="alert alert-success border-0 small mb-0">
                    <i class="bi bi-check-circle-fill me-1"></i> Invoice ini sudah lunas.
                </div>
            <?php elseif ($invoice['status'] === 'cancelled'): ?>
                <div class="alert alert-secondary border-0 small mb-0">
                    Invoice telah dibatalkan.
                </div>
            <?php endif; ?>
        </div>

        <div class="inv-card">
            <div class="inv-card-header">
                <h3 class="h6 fw-bold mb-0">Riwayat Pembayaran (<?= count($payments) ?>)</h3>
            </div>
            <?php if (empty($payments)): ?>
                <div class="p-4 text-center text-muted small">
                    Belum ada pembayaran tercatat untuk invoice ini.
                </div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($payments as $p): ?>
                        <li class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-bold text-success tabular-nums"><?= e(format_rupiah($p['amount'])) ?></div>
                                    <div class="small text-muted">
                                        <?= e(format_date_id((string) $p['payment_date'])) ?> &middot; <?= e((string) $p['payment_method']) ?>
                                    </div>
                                    <?php if (!empty($p['notes'])): ?>
                                        <div class="small text-muted mt-1"><?= e((string) $p['notes']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <form action="<?= e(url('payments/delete.php')) ?>" method="post"
                                      data-confirm="Hapus catatan pembayaran sebesar <?= e(format_rupiah($p['amount'])) ?>? Sisa tagihan dan status invoice akan dihitung ulang otomatis.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus pembayaran">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($canRecordPayment): ?>
<!-- Modal Catat Pembayaran -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= e(url('payments/create.php')) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="paymentModalLabel">
                    <i class="bi bi-cash-coin text-success me-1"></i> Catat Pembayaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="bg-light rounded-3 p-3 mb-3 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Invoice</span>
                        <strong><?= e((string) $invoice['invoice_number']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="text-muted">Sisa Tagihan</span>
                        <strong class="text-danger tabular-nums"><?= e(format_rupiah($paySummary['remaining'])) ?></strong>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="pay_amount" class="form-label small fw-medium">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" max="<?= e($paySummary['remaining']) ?>"
                           class="form-control tabular-nums" id="pay_amount" name="amount"
                           value="<?= e(rtrim(rtrim($paySummary['remaining'], '0'), '.') ?: $paySummary['remaining']) ?>" required>
                    <div class="form-text">Maksimal <?= e(format_rupiah($paySummary['remaining'])) ?> (pembayaran bertahap diizinkan).</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="pay_date" class="form-label small fw-medium">Tanggal Bayar <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="pay_date" name="payment_date" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="pay_method" class="form-label small fw-medium">Metode <span class="text-danger">*</span></label>
                        <select class="form-select" id="pay_method" name="payment_method" required>
                            <?php foreach (payment_methods() as $method): ?>
                                <option value="<?= e($method) ?>"><?= e($method) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="pay_notes" class="form-label small fw-medium">Catatan (Opsional)</label>
                    <textarea class="form-control" id="pay_notes" name="notes" rows="2" placeholder="Contoh: DP 50% atau pelunasan via transfer BCA"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm px-3">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
