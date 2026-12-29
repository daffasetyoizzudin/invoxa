<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = cek_login();

// Ambil daftar pelanggan aktif milik user
$cStmt = $pdo->prepare('SELECT * FROM customers WHERE user_id = ? AND is_active = 1 ORDER BY name ASC');
$cStmt->execute([$userId]);
$customers = $cStmt->fetchAll();

// Ambil nama bisnis untuk tampilan modal preview
$pStmt = $pdo->prepare('SELECT business_name FROM business_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$namaBisnis = $pStmt->fetchColumn() ?: ($_SESSION['user_name'] ?? 'Bisnis Anda');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId  = (int) ($_POST['customer_id'] ?? 0);
    $issueDate   = trim($_POST['issue_date'] ?? '');
    $dueDate     = trim($_POST['due_date'] ?? '');
    $diskPersen  = max(0, min(100, (float) ($_POST['discount_percent'] ?? 0)));
    $pajakPersen = max(0, min(100, (float) ($_POST['tax_percent'] ?? 0)));
    $notes       = trim($_POST['notes'] ?? '');
    $aksi        = ($_POST['aksi'] ?? 'draft') === 'terbitkan' ? 'sent' : 'draft';
    $rawItems    = $_POST['items'] ?? [];

    // Validasi dasar
    if ($customerId <= 0) {
        $errors[] = 'Silakan pilih pelanggan.';
    }
    if ($issueDate === '' || $dueDate === '' || $dueDate < $issueDate) {
        $errors[] = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal terbit.';
    }

    // Validasi item dan hitung ulang subtotal di server (jangan percaya angka browser!)
    $items    = [];
    $subtotal = 0;
    foreach ($rawItems as $row) {
        $nama  = trim($row['item_name'] ?? '');
        $desc  = trim($row['description'] ?? '');
        $qty   = (float) ($row['quantity'] ?? 0);
        $harga = (float) ($row['unit_price'] ?? 0);

        if ($nama === '') {
            continue;
        }
        if ($qty <= 0 || $harga < 0) {
            $errors[] = 'Kuantitas harus > 0 dan harga satuan tidak boleh negatif.';
            break;
        }
        $lineSub = round($qty * $harga, 2);
        $subtotal += $lineSub;
        $items[] = [
            'item_name'   => $nama,
            'description' => $desc,
            'quantity'    => $qty,
            'unit_price'  => $harga,
            'subtotal'    => $lineSub,
        ];
    }

    if (empty($items)) {
        $errors[] = 'Invoice minimal harus memiliki 1 item produk/jasa.';
    }

    // Pastikan pelanggan benar-benar milik user ini
    $cekCust = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
    $cekCust->execute([$customerId, $userId]);
    if (!$cekCust->fetch()) {
        $errors[] = 'Pelanggan tidak ditemukan.';
    }

    if (empty($errors)) {
        // Rumus perhitungan sesuai PRD
        $diskNominal  = round($subtotal * ($diskPersen / 100), 2);
        $dpp          = $subtotal - $diskNominal;
        $pajakNominal = round($dpp * ($pajakPersen / 100), 2);
        $total        = round($dpp + $pajakNominal, 2);

        if ($aksi === 'sent' && $dueDate < date('Y-m-d')) {
            $aksi = 'overdue';
        }

        // Simpan invoice + seluruh item dalam 1 transaksi database
        $pdo->beginTransaction();
        try {
            // Buat nomor invoice otomatis unik: INV-YYYYMM-XXXX
            $prefix = 'INV-' . date('Ym', strtotime($issueDate)) . '-';
            $lastStmt = $pdo->prepare('SELECT invoice_number FROM invoices WHERE invoice_number LIKE ? ORDER BY invoice_number DESC LIMIT 1');
            $lastStmt->execute([$prefix . '%']);
            $lastNo = $lastStmt->fetchColumn();
            $urut = $lastNo ? ((int) substr($lastNo, -4)) + 1 : 1;
            $invoiceNumber = $prefix . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);

            $ins = $pdo->prepare(
                'INSERT INTO invoices
                 (user_id, customer_id, invoice_number, issue_date, due_date, subtotal, discount_percent, discount_amount, tax_percent, tax_amount, total, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $userId, $customerId, $invoiceNumber, $issueDate, $dueDate,
                $subtotal, $diskPersen, $diskNominal, $pajakPersen, $pajakNominal,
                $total, $aksi, $notes
            ]);
            $invoiceId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare(
                'INSERT INTO invoice_items (invoice_id, item_name, description, quantity, unit_price, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $it) {
                $insItem->execute([
                    $invoiceId, $it['item_name'], $it['description'],
                    $it['quantity'], $it['unit_price'], $it['subtotal']
                ]);
            }

            $pdo->commit();
            set_flash('success', "Invoice $invoiceNumber berhasil disimpan!");
            redirect('invoices/detail.php?id=' . $invoiceId);
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan invoice: ' . $ex->getMessage();
        }
    }
}

tampil_header('Buat Invoice Baru', 'invoice_create');
?>

<?php if (empty($customers)): ?>
    <div class="alert alert-info">
        Anda belum punya pelanggan aktif. <a href="<?= e(url('customers/form.php')) ?>"><strong>Tambah pelanggan dulu</strong></a> sebelum membuat invoice.
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Invoice</h2>
            <span class="badge badge-draft">Nomor dibuat otomatis (INV-YYYYMM-XXXX)</span>
        </div>
        <div class="card-body">
            <div class="form-grid-3">
                <div class="form-group">
                    <label class="label" for="customer_id">Pelanggan *</label>
                    <select id="customer_id" name="customer_id" class="select" required>
                        <option value="">— Pilih Pelanggan —</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="label" for="issue_date">Tanggal Terbit *</label>
                    <input type="date" id="issue_date" name="issue_date" class="input" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label class="label" for="due_date">Jatuh Tempo *</label>
                    <input type="date" id="due_date" name="due_date" class="input" value="<?= e(date('Y-m-d', strtotime('+14 days'))) ?>" required>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Item Produk / Jasa</h2>
            <button type="button" id="btn-tambah-item" class="btn btn-outline-primary btn-sm">+ Tambah Item</button>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Item &amp; Deskripsi</th>
                        <th class="text-right" style="width:100px;">Qty</th>
                        <th class="text-right" style="width:160px;">Harga Satuan (Rp)</th>
                        <th class="text-right" style="width:140px;">Subtotal</th>
                        <th class="text-center" style="width:52px;"></th>
                    </tr>
                </thead>
                <tbody id="items-body">
                    <tr class="item-row">
                        <td>
                            <input type="text" class="input item-name mb-2" name="items[0][item_name]" maxlength="150" placeholder="Nama produk / jasa" required>
                            <input type="text" class="input item-desc" name="items[0][description]" placeholder="Deskripsi singkat (opsional)">
                        </td>
                        <td><input type="number" step="0.01" min="0.01" class="input text-right item-qty" name="items[0][quantity]" value="1" required></td>
                        <td><input type="number" step="0.01" min="0" class="input text-right item-price" name="items[0][unit_price]" placeholder="0" required></td>
                        <td class="text-right fw-bold item-sub">Rp 0</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-hapus-item" disabled>&times;</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Catatan</h2></div>
            <div class="card-body">
                <textarea id="notes" name="notes" class="textarea" rows="4" placeholder="Terima kasih atas kerja samanya.">Terima kasih atas kepercayaan Anda. Mohon selesaikan pembayaran sebelum tanggal jatuh tempo.</textarea>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Diskon, Pajak &amp; Total</h2></div>
            <div class="card-body">
                <div class="form-grid mb-2">
                    <div class="form-group">
                        <label class="label" for="discount_percent">Diskon (%)</label>
                        <input type="number" step="0.01" min="0" max="100" id="discount_percent" name="discount_percent" class="input text-right" value="0">
                    </div>
                    <div class="form-group">
                        <label class="label" for="tax_percent">Pajak (%)</label>
                        <input type="number" step="0.01" min="0" max="100" id="tax_percent" name="tax_percent" class="input text-right" value="0">
                        <div class="btn-group mt-1">
                            <button type="button" class="btn btn-outline btn-sm" data-pajak="0">0%</button>
                            <button type="button" class="btn btn-outline btn-sm" data-pajak="11">11%</button>
                        </div>
                    </div>
                </div>

                <div class="summary-box mb-3">
                    <div class="summary-row"><span>Subtotal</span><strong id="ringkas-subtotal">Rp 0</strong></div>
                    <div class="summary-row"><span id="ringkas-diskon-lbl">Diskon (0%)</span><span id="ringkas-diskon" class="text-danger">-Rp 0</span></div>
                    <div class="summary-row"><span>DPP</span><span id="ringkas-dpp">Rp 0</span></div>
                    <div class="summary-row"><span id="ringkas-pajak-lbl">Pajak (0%)</span><span id="ringkas-pajak">Rp 0</span></div>
                    <div class="summary-row summary-total"><span>Total</span><span id="ringkas-total">Rp 0</span></div>
                </div>

                <div class="btn-group" style="flex-direction:column; align-items:stretch;">
                    <button type="button" id="btn-preview" class="btn btn-outline-primary">Preview Invoice</button>
                    <div class="btn-group">
                        <button type="submit" name="aksi" value="draft" class="btn btn-outline" style="flex:1;">Simpan Draft</button>
                        <button type="submit" name="aksi" value="terbitkan" class="btn btn-primary" style="flex:1;">Simpan &amp; Terbitkan</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal Live Preview -->
<div class="modal-overlay" id="preview-modal">
    <div class="modal-box">
        <div class="modal-head">
            <strong>Preview Invoice</strong>
            <button type="button" class="btn btn-outline btn-sm" id="btn-tutup-modal">Tutup</button>
        </div>
        <div class="modal-body" id="preview-isi"></div>
    </div>
</div>

<script>
window.NAMA_BISNIS = <?= json_encode($namaBisnis) ?>;
</script>

<?php tampil_footer(); ?>
