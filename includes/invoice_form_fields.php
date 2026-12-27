<?php
declare(strict_types=1);
/**
 * Form bersama untuk pembuatan & pengeditan draft invoice.
 * Variabel yang dibutuhkan dari pemanggil:
 * - $formAction, $formData, $customers, $businessProfile, $currentUser, $errors
 * - $isEdit (bool), $invoiceNumber (string|null)
 */
$logoPath = resolve_logo_path($businessProfile['logo'] ?? null);
$bizJson = [
    'name' => trim((string) ($businessProfile['business_name'] ?? '')) !== ''
        ? (string) $businessProfile['business_name']
        : (string) $currentUser['name'],
    'owner' => (string) ($businessProfile['owner_name'] ?? ''),
    'email' => trim((string) ($businessProfile['email'] ?? '')) !== ''
        ? (string) $businessProfile['email']
        : (string) $currentUser['email'],
    'phone' => (string) ($businessProfile['phone'] ?? ''),
    'address' => (string) ($businessProfile['address'] ?? ''),
    'logoUrl' => $logoPath !== null ? url('uploads/logos/' . basename((string) $businessProfile['logo'])) : '',
];
$itemsToRender = !empty($formData['items']) ? $formData['items'] : [
    ['item_name' => '', 'description' => '', 'quantity' => '1', 'unit_price' => ''],
];
?>

<?php if (!is_business_profile_complete($businessProfile)): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-building-exclamation fs-5"></i>
            <span class="small">Profil bisnis Anda belum lengkap. Anda tetap dapat membuat invoice (menggunakan nama &amp; email akun sebagai fallback), atau lengkapi dulu agar tampil lebih profesional.</span>
        </div>
        <a href="<?= e(url('settings/profile.php')) ?>" class="btn btn-sm btn-warning fw-semibold">Atur Profil Bisnis</a>
    </div>
<?php endif; ?>

<?php if (empty($customers)): ?>
    <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-person-exclamation fs-5"></i>
            <span class="small">Anda belum memiliki pelanggan aktif. Tambahkan pelanggan terlebih dahulu untuk menyimpan invoice.</span>
        </div>
        <a href="<?= e(url('customers/create.php')) ?>" class="btn btn-sm btn-primary">Tambah Pelanggan</a>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm small mb-4">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon me-1"></i>Periksa kembali data berikut:</div>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= e($formAction) ?>" method="post" id="invoice-form">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Informasi Dasar -->
        <div class="col-12">
            <div class="inv-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0">Informasi Invoice</h2>
                    <span class="badge bg-primary-soft px-3 py-2 rounded-pill small">
                        No: <?= e($invoiceNumber ?? 'INV-YYYYMM-XXXX (Otomatis)') ?>
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-lg-6">
                        <label for="customer_id" class="form-label fw-medium small">Pelanggan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <select class="form-select" id="customer_id" name="customer_id" required>
                                <option value="">— Pilih Pelanggan —</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"
                                            data-name="<?= e((string) $c['name']) ?>"
                                            data-email="<?= e((string) ($c['email'] ?? '')) ?>"
                                            data-phone="<?= e((string) ($c['phone'] ?? '')) ?>"
                                            data-address="<?= e((string) ($c['address'] ?? '')) ?>"
                                            <?= (int) $formData['customer_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                                        <?= e((string) $c['name']) ?><?= (int) $c['is_active'] === 0 ? ' (Nonaktif)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <a href="<?= e(url('customers/create.php')) ?>" class="btn btn-outline-secondary" title="Tambah pelanggan baru">
                                <i class="bi bi-person-plus"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="issue_date" class="form-label fw-medium small">Tanggal Terbit <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="issue_date" name="issue_date" value="<?= e((string) $formData['issue_date']) ?>" required>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="due_date" class="form-label fw-medium small">Jatuh Tempo <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="due_date" name="due_date" value="<?= e((string) $formData['due_date']) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Item -->
        <div class="col-12">
            <div class="inv-card">
                <div class="inv-card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Item Produk / Jasa</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-item-btn">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Item
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-invoxa mb-0">
                        <thead>
                            <tr>
                                <th>Nama Item &amp; Deskripsi</th>
                                <th class="text-end" style="width: 110px;">Qty</th>
                                <th class="text-end" style="width: 170px;">Harga Satuan (Rp)</th>
                                <th class="text-end" style="width: 160px;">Subtotal</th>
                                <th style="width: 48px;"></th>
                            </tr>
                        </thead>
                        <tbody id="invoice-items-body">
                            <?php foreach ($itemsToRender as $idx => $item): ?>
                                <tr class="item-row">
                                    <td>
                                        <input type="text" class="form-control form-control-sm item-name mb-1"
                                               name="items[<?= $idx ?>][item_name]" data-name="item_name" maxlength="150"
                                               placeholder="Nama produk / jasa" required
                                               value="<?= e((string) ($item['item_name'] ?? '')) ?>">
                                        <input type="text" class="form-control form-control-sm text-muted item-desc"
                                               name="items[<?= $idx ?>][description]" data-name="description"
                                               placeholder="Deskripsi singkat (opsional)"
                                               value="<?= e((string) ($item['description'] ?? '')) ?>">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end tabular-nums item-qty"
                                               name="items[<?= $idx ?>][quantity]" data-name="quantity" required
                                               value="<?= e((string) ($item['quantity'] ?? '1')) ?>">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end tabular-nums item-price"
                                               name="items[<?= $idx ?>][unit_price]" data-name="unit_price" required placeholder="0"
                                               value="<?= e((string) ($item['unit_price'] ?? '')) ?>">
                                    </td>
                                    <td class="text-end fw-semibold tabular-nums item-subtotal">Rp 0</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn" title="Hapus baris">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Catatan & Ringkasan -->
        <div class="col-lg-7">
            <div class="inv-card p-4 h-100">
                <h2 class="h6 fw-bold mb-3">Catatan &amp; Informasi Pembayaran</h2>
                <div class="mb-3">
                    <label for="payment_info" class="form-label fw-medium small">Informasi Pembayaran / Rekening</label>
                    <textarea class="form-control" id="payment_info" name="payment_info" rows="3"
                              placeholder="Bank BCA: 0000-1234-5678 a.n. Nama Bisnis"><?= e((string) $formData['payment_info']) ?></textarea>
                </div>
                <div>
                    <label for="notes" class="form-label fw-medium small">Catatan Tambahan</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"
                              placeholder="Terima kasih atas kepercayaan Anda. Pembayaran harap dilakukan sebelum tanggal jatuh tempo."><?= e((string) $formData['notes']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="inv-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <h2 class="h6 fw-bold mb-3">Diskon, Pajak &amp; Total</h2>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="discount_percent" class="form-label fw-medium small">Diskon (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm text-end tabular-nums"
                                   id="discount_percent" name="discount_percent" value="<?= e((string) $formData['discount_percent']) ?>">
                        </div>
                        <div class="col-6">
                            <label for="tax_percent" class="form-label fw-medium small">Pajak (%)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" min="0" max="100" class="form-control text-end tabular-nums"
                                       id="tax_percent" name="tax_percent" value="<?= e((string) $formData['tax_percent']) ?>">
                                <button class="btn btn-outline-secondary" type="button" data-tax-preset="0">0%</button>
                                <button class="btn btn-outline-secondary" type="button" data-tax-preset="11">11%</button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-light rounded-3 p-3">
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-medium tabular-nums" id="summary-subtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted" id="summary-discount-label">Diskon (0%)</span>
                            <span class="text-danger tabular-nums" id="summary-discount">-Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">DPP</span>
                            <span class="fw-medium tabular-nums" id="summary-dpp">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted" id="summary-tax-label">Pajak (0%)</span>
                            <span class="tabular-nums" id="summary-tax">Rp 0</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Total Tagihan</span>
                            <span class="fs-5 fw-bold text-primary tabular-nums" id="summary-total">Rp 0</span>
                        </div>
                    </div>
                    <div class="form-text mt-2">
                        <i class="bi bi-shield-check me-1"></i>Nilai akhir dihitung ulang dan divalidasi oleh server saat disimpan.
                    </div>
                </div>

                <div class="d-flex flex-column gap-2 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-primary" id="preview-invoice-btn">
                        <i class="bi bi-eye me-1"></i> Preview Invoice
                    </button>
                    <div class="d-flex gap-2">
                        <button type="submit" name="submit_action" value="draft" class="btn btn-light border flex-fill">
                            <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Draft' : 'Simpan Draft' ?>
                        </button>
                        <button type="submit" name="submit_action" value="issue" class="btn btn-primary flex-fill">
                            <i class="bi bi-send-check me-1"></i> Simpan &amp; Terbitkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal Live Preview -->
<div class="modal fade" id="preview-modal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true"
     data-invoice-number="<?= e($invoiceNumber ?? 'INV-YYYYMM-XXXX (Otomatis)') ?>">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="previewModalLabel">
                    <i class="bi bi-eye me-1 text-primary"></i> Preview Invoice
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-light" id="preview-modal-body"></div>
            <div class="modal-footer">
                <span class="small text-muted me-auto">Preview berdasarkan input saat ini (estimasi sebelum disimpan).</span>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup Preview</button>
            </div>
        </div>
    </div>
</div>

<script>
window.INVOXA_BUSINESS = <?= json_encode($bizJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
