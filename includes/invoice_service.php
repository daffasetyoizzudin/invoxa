<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Validasi dan hitung seluruh nilai invoice secara akurat menggunakan BCMath.
 * Mengikuti rumus PRD FR-05:
 *   Subtotal = sum(qty * unit_price)
 *   Diskon   = Subtotal * (discount_percent / 100)
 *   DPP      = Subtotal - Diskon
 *   Pajak    = DPP * (tax_percent / 100)
 *   Total    = DPP + Pajak
 *
 * @param array<int, array<string, mixed>> $rawItems
 * @return array{
 *     items: array<int, array{item_name: string, description: ?string, quantity: string, unit_price: string, subtotal: string}>,
 *     subtotal: string,
 *     discount_percent: string,
 *     discount_amount: string,
 *     dpp: string,
 *     tax_percent: string,
 *     tax_amount: string,
 *     total: string
 * }
 */
function calculate_invoice_totals(array $rawItems, mixed $rawDiscountPercent, mixed $rawTaxPercent): array
{
    $discountPercentNorm = normalize_decimal_input($rawDiscountPercent);
    if ($discountPercentNorm === null) {
        $discountPercentNorm = '0';
    }
    $taxPercentNorm = normalize_decimal_input($rawTaxPercent);
    if ($taxPercentNorm === null) {
        $taxPercentNorm = '0';
    }

    if (bccomp($discountPercentNorm, '0', 4) < 0 || bccomp($discountPercentNorm, '100', 4) > 0) {
        throw new InvalidArgumentException('Persentase diskon harus berada di antara 0% sampai 100%.');
    }
    if (bccomp($taxPercentNorm, '0', 4) < 0 || bccomp($taxPercentNorm, '100', 4) > 0) {
        throw new InvalidArgumentException('Tarif pajak harus berada di antara 0% sampai 100%.');
    }

    $discountPercent = bc_round($discountPercentNorm, 2);
    $taxPercent = bc_round($taxPercentNorm, 2);

    $items = [];
    $subtotal = '0.00';

    foreach ($rawItems as $idx => $row) {
        $itemName = trim((string) ($row['item_name'] ?? ''));
        $description = trim((string) ($row['description'] ?? ''));
        $qtyRaw = normalize_decimal_input($row['quantity'] ?? null);
        $priceRaw = normalize_decimal_input($row['unit_price'] ?? null);

        // Lewati baris yang benar-benar kosong
        if ($itemName === '' && $description === '' && ($qtyRaw === null || $qtyRaw === '') && ($priceRaw === null || $priceRaw === '')) {
            continue;
        }

        $lineNum = $idx + 1;
        if ($itemName === '' || mb_strlen($itemName) > 150) {
            throw new InvalidArgumentException("Nama item baris ke-{$lineNum} wajib diisi (maksimal 150 karakter).");
        }
        if ($qtyRaw === null || bccomp($qtyRaw, '0', 4) <= 0) {
            throw new InvalidArgumentException("Kuantitas pada item \"{$itemName}\" harus lebih besar dari nol.");
        }
        if ($priceRaw === null || bccomp($priceRaw, '0', 4) < 0) {
            throw new InvalidArgumentException("Harga satuan pada item \"{$itemName}\" tidak boleh negatif.");
        }

        $qty = bc_round($qtyRaw, 2);
        $unitPrice = bc_round($priceRaw, 2);
        $lineSubtotal = bc_round(bcmul($qty, $unitPrice, 6), 2);

        $subtotal = bcadd($subtotal, $lineSubtotal, 2);
        $items[] = [
            'item_name' => $itemName,
            'description' => $description !== '' ? $description : null,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'subtotal' => $lineSubtotal,
        ];
    }

    if (empty($items)) {
        throw new InvalidArgumentException('Invoice minimal harus memiliki satu item produk/jasa.');
    }

    $discountAmount = bc_round(bcdiv(bcmul($subtotal, $discountPercent, 6), '100', 6), 2);
    $dpp = bcsub($subtotal, $discountAmount, 2);
    if (bccomp($dpp, '0', 2) < 0) {
        $dpp = '0.00';
    }

    $taxAmount = bc_round(bcdiv(bcmul($dpp, $taxPercent, 6), '100', 6), 2);
    $total = bcadd($dpp, $taxAmount, 2);

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'discount_percent' => $discountPercent,
        'discount_amount' => $discountAmount,
        'dpp' => $dpp,
        'tax_percent' => $taxPercent,
        'tax_amount' => $taxAmount,
        'total' => $total,
    ];
}

/**
 * Validasi format tanggal YYYY-MM-DD.
 */
function validate_iso_date(string $date, string $label): string
{
    $date = trim($date);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        throw new InvalidArgumentException("{$label} tidak valid.");
    }
    return $date;
}

/**
 * Bangun nomor invoice unik global INV-YYYYMM-XXXX.
 * Harus dipanggil di dalam transaksi DB aktif.
 */
function generate_invoice_number(PDO $pdo, string $issueDate): string
{
    $ym = date('Ym', strtotime($issueDate) ?: time());
    $prefix = 'INV-' . $ym . '-';

    $stmt = $pdo->prepare(
        'SELECT invoice_number
         FROM invoices
         WHERE invoice_number LIKE ?
         ORDER BY LENGTH(invoice_number) DESC, invoice_number DESC
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($last) && str_starts_with($last, $prefix)) {
        $suffix = substr($last, strlen($prefix));
        if (ctype_digit($suffix)) {
            $nextSeq = ((int) $suffix) + 1;
        }
    }

    return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
}

/**
 * Bentuk snapshot profil bisnis dan pelanggan agar dokumen historis tetap konsisten.
 *
 * @param array<string, mixed> $user
 * @return array<string, string|null>
 */
function build_invoice_snapshots(PDO $pdo, int $userId, int $customerId, array $user, ?string $paymentInfoOverride = null): array
{
    $profile = get_business_profile($pdo, $userId);

    $custStmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
    $custStmt->execute([$customerId, $userId]);
    $customer = $custStmt->fetch();
    if (!$customer) {
        throw new InvalidArgumentException('Pelanggan tidak ditemukan atau bukan milik Anda.');
    }

    $bizName = trim((string) ($profile['business_name'] ?? ''));
    if ($bizName === '') {
        $bizName = (string) ($user['name'] ?? 'Pengirim');
    }
    $bizEmail = trim((string) ($profile['email'] ?? ''));
    if ($bizEmail === '') {
        $bizEmail = (string) ($user['email'] ?? '');
    }
    $paymentInfo = $paymentInfoOverride !== null
        ? trim($paymentInfoOverride)
        : trim((string) ($profile['payment_info'] ?? ''));

    return [
        'business_name_snapshot' => $bizName,
        'business_owner_snapshot' => trim((string) ($profile['owner_name'] ?? '')),
        'business_email_snapshot' => $bizEmail,
        'business_phone_snapshot' => trim((string) ($profile['phone'] ?? '')),
        'business_address_snapshot' => trim((string) ($profile['address'] ?? '')) !== '' ? trim((string) $profile['address']) : null,
        'business_logo_snapshot' => !empty($profile['logo']) ? basename((string) $profile['logo']) : null,
        'payment_info_snapshot' => $paymentInfo !== '' ? $paymentInfo : null,
        'customer_name_snapshot' => (string) $customer['name'],
        'customer_email_snapshot' => !empty($customer['email']) ? (string) $customer['email'] : null,
        'customer_phone_snapshot' => !empty($customer['phone']) ? (string) $customer['phone'] : null,
        'customer_address_snapshot' => !empty($customer['address']) ? (string) $customer['address'] : null,
    ];
}

/**
 * Normalisasi array input item dari form POST (items[name][], dst. atau array asosiatif).
 *
 * @param mixed $rawPostItems
 * @return array<int, array<string, mixed>>
 */
function parse_posted_items(mixed $rawPostItems): array
{
    if (!is_array($rawPostItems)) {
        return [];
    }

    $normalized = [];
    // Format list of rows: items[0][item_name]
    if (isset($rawPostItems[0]) && is_array($rawPostItems[0])) {
        foreach ($rawPostItems as $row) {
            if (is_array($row)) {
                $normalized[] = $row;
            }
        }
        return $normalized;
    }

    // Fallback format per kolom: items[item_name][0]
    $names = $rawPostItems['item_name'] ?? [];
    if (is_array($names)) {
        foreach ($names as $i => $name) {
            $normalized[] = [
                'item_name' => $name,
                'description' => $rawPostItems['description'][$i] ?? '',
                'quantity' => $rawPostItems['quantity'][$i] ?? '',
                'unit_price' => $rawPostItems['unit_price'][$i] ?? '',
            ];
        }
    }

    return $normalized;
}

/**
 * Buat invoice baru beserta seluruh itemnya dalam satu transaksi DB.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $input
 */
function create_invoice(PDO $pdo, int $userId, array $user, array $input, string $targetStatus = 'draft', ?int $revisedFromId = null): int
{
    if (!in_array($targetStatus, ['draft', 'sent'], true)) {
        $targetStatus = 'draft';
    }

    $customerId = (int) ($input['customer_id'] ?? 0);
    if ($customerId <= 0) {
        throw new InvalidArgumentException('Silakan pilih pelanggan terlebih dahulu.');
    }

    $issueDate = validate_iso_date((string) ($input['issue_date'] ?? ''), 'Tanggal penerbitan');
    $dueDate = validate_iso_date((string) ($input['due_date'] ?? ''), 'Tanggal jatuh tempo');
    if ($dueDate < $issueDate) {
        throw new InvalidArgumentException('Tanggal jatuh tempo tidak boleh lebih awal dari tanggal penerbitan.');
    }

    $rawItems = is_array($input['items'] ?? null) ? $input['items'] : [];
    $calc = calculate_invoice_totals($rawItems, $input['discount_percent'] ?? '0', $input['tax_percent'] ?? '0');

    $notes = trim((string) ($input['notes'] ?? ''));
    $paymentInfoOverride = array_key_exists('payment_info', $input) ? (string) $input['payment_info'] : null;

    // Jika diterbitkan langsung dan tanggal jatuh tempo sudah lewat hari ini -> overdue
    $finalStatus = $targetStatus;
    if ($finalStatus === 'sent' && $dueDate < date('Y-m-d')) {
        $finalStatus = 'overdue';
    }

    $maxRetries = 5;
    for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
        $pdo->beginTransaction();
        try {
            // Pastikan pelanggan milik user & aktif
            $custCheck = $pdo->prepare('SELECT id, is_active FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
            $custCheck->execute([$customerId, $userId]);
            $custRow = $custCheck->fetch();
            if (!$custRow) {
                throw new InvalidArgumentException('Pelanggan tidak ditemukan atau bukan milik Anda.');
            }
            if ((int) $custRow['is_active'] !== 1 && $revisedFromId === null) {
                throw new InvalidArgumentException('Pelanggan yang dipilih sedang nonaktif. Aktifkan kembali atau pilih pelanggan lain.');
            }

            $snapshots = build_invoice_snapshots($pdo, $userId, $customerId, $user, $paymentInfoOverride);
            $invoiceNumber = generate_invoice_number($pdo, $issueDate);

            $ins = $pdo->prepare(
                'INSERT INTO invoices (
                    user_id, customer_id, invoice_number, issue_date, due_date,
                    subtotal, discount_percent, discount_amount, tax_percent, tax_amount, total,
                    status, notes,
                    business_name_snapshot, business_owner_snapshot, business_email_snapshot,
                    business_phone_snapshot, business_address_snapshot, business_logo_snapshot,
                    payment_info_snapshot,
                    customer_name_snapshot, customer_email_snapshot, customer_phone_snapshot, customer_address_snapshot,
                    revised_from_id
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?,
                    ?, ?, ?,
                    ?, ?, ?,
                    ?,
                    ?, ?, ?, ?,
                    ?
                )'
            );
            $ins->execute([
                $userId,
                $customerId,
                $invoiceNumber,
                $issueDate,
                $dueDate,
                $calc['subtotal'],
                $calc['discount_percent'],
                $calc['discount_amount'],
                $calc['tax_percent'],
                $calc['tax_amount'],
                $calc['total'],
                $finalStatus,
                $notes !== '' ? $notes : null,
                $snapshots['business_name_snapshot'],
                $snapshots['business_owner_snapshot'],
                $snapshots['business_email_snapshot'],
                $snapshots['business_phone_snapshot'],
                $snapshots['business_address_snapshot'],
                $snapshots['business_logo_snapshot'],
                $snapshots['payment_info_snapshot'],
                $snapshots['customer_name_snapshot'],
                $snapshots['customer_email_snapshot'],
                $snapshots['customer_phone_snapshot'],
                $snapshots['customer_address_snapshot'],
                $revisedFromId,
            ]);

            $invoiceId = (int) $pdo->lastInsertId();

            $itemIns = $pdo->prepare(
                'INSERT INTO invoice_items (invoice_id, item_name, description, quantity, unit_price, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($calc['items'] as $item) {
                $itemIns->execute([
                    $invoiceId,
                    $item['item_name'],
                    $item['description'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['subtotal'],
                ]);
            }

            $pdo->commit();
            return $invoiceId;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($ex->errorInfo[1] ?? 0) === 1062 && $attempt < $maxRetries) {
                continue;
            }
            throw $ex;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    throw new RuntimeException('Gagal menghasilkan nomor invoice unik. Silakan coba lagi.');
}

/**
 * Perbarui invoice yang masih berstatus 'draft' beserta snapshot & itemnya.
 *
 * @param array<string, mixed> $user
 * @param array<string, mixed> $input
 */
function update_draft_invoice(PDO $pdo, int $userId, array $user, int $invoiceId, array $input, string $targetStatus = 'draft'): void
{
    if (!in_array($targetStatus, ['draft', 'sent'], true)) {
        $targetStatus = 'draft';
    }

    $customerId = (int) ($input['customer_id'] ?? 0);
    if ($customerId <= 0) {
        throw new InvalidArgumentException('Silakan pilih pelanggan terlebih dahulu.');
    }

    $issueDate = validate_iso_date((string) ($input['issue_date'] ?? ''), 'Tanggal penerbitan');
    $dueDate = validate_iso_date((string) ($input['due_date'] ?? ''), 'Tanggal jatuh tempo');
    if ($dueDate < $issueDate) {
        throw new InvalidArgumentException('Tanggal jatuh tempo tidak boleh lebih awal dari tanggal penerbitan.');
    }

    $rawItems = is_array($input['items'] ?? null) ? $input['items'] : [];
    $calc = calculate_invoice_totals($rawItems, $input['discount_percent'] ?? '0', $input['tax_percent'] ?? '0');

    $notes = trim((string) ($input['notes'] ?? ''));
    $paymentInfoOverride = array_key_exists('payment_info', $input) ? (string) $input['payment_info'] : null;

    $finalStatus = $targetStatus;
    if ($finalStatus === 'sent' && $dueDate < date('Y-m-d')) {
        $finalStatus = 'overdue';
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id, status, customer_id FROM invoices WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
        $lock->execute([$invoiceId, $userId]);
        $existing = $lock->fetch();

        if (!$existing) {
            throw new InvalidArgumentException('Invoice tidak ditemukan atau bukan milik Anda.');
        }
        if ($existing['status'] !== 'draft') {
            throw new InvalidArgumentException('Hanya invoice berstatus Draft yang dapat diedit langsung.');
        }

        // Pastikan pelanggan milik user (boleh nonaktif bila tetap pelanggan yang sama dengan draft sebelumnya)
        $custCheck = $pdo->prepare('SELECT id, is_active FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
        $custCheck->execute([$customerId, $userId]);
        $custRow = $custCheck->fetch();
        if (!$custRow) {
            throw new InvalidArgumentException('Pelanggan tidak ditemukan atau bukan milik Anda.');
        }
        if ((int) $custRow['is_active'] !== 1 && (int) $existing['customer_id'] !== $customerId) {
            throw new InvalidArgumentException('Pelanggan yang dipilih sedang nonaktif.');
        }

        $snapshots = build_invoice_snapshots($pdo, $userId, $customerId, $user, $paymentInfoOverride);

        $upd = $pdo->prepare(
            'UPDATE invoices SET
                customer_id = ?, issue_date = ?, due_date = ?,
                subtotal = ?, discount_percent = ?, discount_amount = ?,
                tax_percent = ?, tax_amount = ?, total = ?,
                status = ?, notes = ?,
                business_name_snapshot = ?, business_owner_snapshot = ?, business_email_snapshot = ?,
                business_phone_snapshot = ?, business_address_snapshot = ?, business_logo_snapshot = ?,
                payment_info_snapshot = ?,
                customer_name_snapshot = ?, customer_email_snapshot = ?, customer_phone_snapshot = ?, customer_address_snapshot = ?
             WHERE id = ? AND user_id = ?'
        );
        $upd->execute([
            $customerId,
            $issueDate,
            $dueDate,
            $calc['subtotal'],
            $calc['discount_percent'],
            $calc['discount_amount'],
            $calc['tax_percent'],
            $calc['tax_amount'],
            $calc['total'],
            $finalStatus,
            $notes !== '' ? $notes : null,
            $snapshots['business_name_snapshot'],
            $snapshots['business_owner_snapshot'],
            $snapshots['business_email_snapshot'],
            $snapshots['business_phone_snapshot'],
            $snapshots['business_address_snapshot'],
            $snapshots['business_logo_snapshot'],
            $snapshots['payment_info_snapshot'],
            $snapshots['customer_name_snapshot'],
            $snapshots['customer_email_snapshot'],
            $snapshots['customer_phone_snapshot'],
            $snapshots['customer_address_snapshot'],
            $invoiceId,
            $userId,
        ]);

        $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?')->execute([$invoiceId]);

        $itemIns = $pdo->prepare(
            'INSERT INTO invoice_items (invoice_id, item_name, description, quantity, unit_price, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($calc['items'] as $item) {
            $itemIns->execute([
                $invoiceId,
                $item['item_name'],
                $item['description'],
                $item['quantity'],
                $item['unit_price'],
                $item['subtotal'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/**
 * Duplikasi invoice terkunci (sent/overdue/dll.) menjadi draft revisi baru.
 *
 * @param array<string, mixed> $user
 */
function duplicate_invoice_as_draft(PDO $pdo, int $userId, array $user, int $sourceInvoiceId): int
{
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$sourceInvoiceId, $userId]);
    $src = $stmt->fetch();

    if (!$src) {
        throw new InvalidArgumentException('Invoice asal tidak ditemukan atau bukan milik Anda.');
    }

    $itemStmt = $pdo->prepare('SELECT item_name, description, quantity, unit_price FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
    $itemStmt->execute([$sourceInvoiceId]);
    $items = $itemStmt->fetchAll();

    $today = date('Y-m-d');
    $dueDefault = date('Y-m-d', strtotime('+14 days'));

    return create_invoice($pdo, $userId, $user, [
        'customer_id' => (int) $src['customer_id'],
        'issue_date' => $today,
        'due_date' => $dueDefault,
        'discount_percent' => (string) $src['discount_percent'],
        'tax_percent' => (string) $src['tax_percent'],
        'notes' => (string) ($src['notes'] ?? ''),
        'payment_info' => (string) ($src['payment_info_snapshot'] ?? ''),
        'items' => $items,
    ], 'draft', $sourceInvoiceId);
}

/**
 * Deteksi otomatis invoice 'sent' yang melewati tanggal jatuh tempo menjadi 'overdue'.
 */
function sync_overdue_invoices(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare(
        "UPDATE invoices
         SET status = 'overdue'
         WHERE user_id = ?
           AND status = 'sent'
           AND due_date < CURDATE()"
    );
    $stmt->execute([$userId]);
}

/**
 * Ambil ringkasan pembayaran suatu invoice.
 *
 * @return array{total_paid: string, remaining: string, is_partial: bool, progress_percent: int, payment_count: int}
 */
function get_invoice_payment_summary(PDO $pdo, int $invoiceId, string|float|int $total): array
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS paid FROM payments WHERE invoice_id = ?');
    $stmt->execute([$invoiceId]);
    $row = $stmt->fetch() ?: ['cnt' => 0, 'paid' => '0.00'];

    $totalDec = bc_round((string) $total, 2);
    $paidDec = bc_round((string) $row['paid'], 2);
    $remaining = bcsub($totalDec, $paidDec, 2);
    if (bccomp($remaining, '0', 2) < 0) {
        $remaining = '0.00';
    }

    $isPartial = bccomp($paidDec, '0', 2) > 0 && bccomp($remaining, '0', 2) > 0;
    $progress = 0;
    if (bccomp($totalDec, '0', 2) > 0) {
        $pct = bcmul(bcdiv($paidDec, $totalDec, 6), '100', 2);
        $progress = (int) min(100, max(0, (int) round((float) $pct)));
    }

    return [
        'total_paid' => $paidDec,
        'remaining' => $remaining,
        'is_partial' => $isPartial,
        'progress_percent' => $progress,
        'payment_count' => (int) $row['cnt'],
    ];
}
