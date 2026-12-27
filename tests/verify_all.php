<?php
declare(strict_types=1);

/**
 * Invoxa — Automated End-to-End Verification Suite (12 PRD Acceptance Criteria)
 *
 * Prasyarat:
 *   1. Database invoxa_db sudah diimpor (invoxa_db.sql + seed_demo.sql)
 *   2. Server PHP berjalan di http://127.0.0.1:8088 (atau atur env INVOXA_TEST_URL)
 *
 * Jalankan:
 *   php tests/verify_all.php
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/invoice_service.php';

$baseUrl = rtrim(getenv('INVOXA_TEST_URL') ?: 'http://127.0.0.1:8088', '/');
$pdo = get_db();

$passed = 0;
$failed = 0;

function check(string $label, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

final class HttpClient
{
    private string $cookieFile;
    public string $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = $baseUrl;
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'invoxa_ck_') ?: (sys_get_temp_dir() . '/invoxa_' . uniqid() . '.ck');
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    /**
     * @return array{code: int, body: string, headers: string, location: string}
     */
    public function get(string $path, bool $follow = true): array
    {
        return $this->request('GET', $path, null, $follow);
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{code: int, body: string, headers: string, location: string}
     */
    public function post(string $path, array $fields, bool $follow = true, bool $multipart = false): array
    {
        return $this->request('POST', $path, $fields, $follow, $multipart);
    }

    /**
     * @param array<string, mixed>|null $fields
     * @return array{code: int, body: string, headers: string, location: string}
     */
    private function request(string $method, string $path, ?array $fields, bool $follow, bool $multipart = false): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 20,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($multipart) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $fields ?? []);
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields ?? []));
            }
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("cURL error for {$url}: {$err}");
        }

        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headers = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);
        $location = '';
        if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
            $location = trim($m[1]);
        }
        curl_close($ch);

        return [
            'code' => $code,
            'body' => $body,
            'headers' => $headers,
            'location' => $location,
        ];
    }

    public function extractCsrf(string $path): string
    {
        $res = $this->get($path);
        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $m)) {
            return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }
        return '';
    }
}

function assert_no_php_errors(string $body, string $pageLabel): void
{
    $hasError = (bool) preg_match('/\b(Fatal error|Parse error|Warning|Notice|Deprecated)\s*:/i', $body);
    check("No PHP warnings/errors on {$pageLabel}", !$hasError);
}

function assert_no_cdn(string $body, string $pageLabel): void
{
    $hasCdn = (bool) preg_match('/<(script|link)[^>]+(src|href)=["\']https?:\/\//i', $body);
    check("No external CDN refs on {$pageLabel}", !$hasCdn);
}

$runTag = bin2hex(random_bytes(4));
$emailA = "test_a_{$runTag}@invoxa.test";
$emailB = "test_b_{$runTag}@invoxa.test";
$tempLogoSrc = sys_get_temp_dir() . "/invoxa_logo_{$runTag}.png";
$uploadedLogoFiles = [];

try {
    // ------------------------------------------------------------------
    // AC3: Unauthenticated route protection
    // ------------------------------------------------------------------
    $guest = new HttpClient($baseUrl);
    foreach (['index.php', 'customers/index.php', 'invoices/index.php', 'invoices/create.php', 'settings/profile.php'] as $p) {
        $r = $guest->get($p, false);
        check("AC3 unauth redirect {$p}", $r['code'] === 302 && str_contains($r['location'], 'auth/login.php'), "code={$r['code']} loc={$r['location']}");
    }

    // ------------------------------------------------------------------
    // AC1: Registration & unique email enforcement
    // ------------------------------------------------------------------
    $cliA = new HttpClient($baseUrl);
    $csrf = $cliA->extractCsrf('auth/register.php');
    check('AC1 register CSRF present', $csrf !== '');

    $regA = $cliA->post('auth/register.php', [
        'csrf_token' => $csrf,
        'name' => 'Pengguna Uji A',
        'email' => $emailA,
        'password' => 'Rahasia123!',
        'password_confirm' => 'Rahasia123!',
    ]);
    assert_no_php_errors($regA['body'], 'dashboard after register A');
    assert_no_cdn($regA['body'], 'dashboard');

    $uAStmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
    $uAStmt->execute([$emailA]);
    $userA = $uAStmt->fetch();
    check('AC1 user A created with hashed password', $userA !== false && password_verify('Rahasia123!', (string) $userA['password']));
    $userAId = (int) $userA['id'];

    // Duplicate email rejected
    $dupCli = new HttpClient($baseUrl);
    $dupCsrf = $dupCli->extractCsrf('auth/register.php');
    $dupRes = $dupCli->post('auth/register.php', [
        'csrf_token' => $dupCsrf,
        'name' => 'Duplikat A',
        'email' => $emailA,
        'password' => 'Rahasia123!',
        'password_confirm' => 'Rahasia123!',
    ]);
    check('AC1 duplicate email rejected', str_contains($dupRes['body'], 'sudah terdaftar'));

    // Register User B for cross-user isolation tests
    $cliB = new HttpClient($baseUrl);
    $csrfB = $cliB->extractCsrf('auth/register.php');
    $cliB->post('auth/register.php', [
        'csrf_token' => $csrfB,
        'name' => 'Pengguna Uji B',
        'email' => $emailB,
        'password' => 'Rahasia123!',
        'password_confirm' => 'Rahasia123!',
    ]);
    $uBStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $uBStmt->execute([$emailB]);
    $userBId = (int) $uBStmt->fetchColumn();
    check('AC1 user B created', $userBId > 0);

    // ------------------------------------------------------------------
    // AC2: Login, reject invalid password, logout, and Demo user login
    // ------------------------------------------------------------------
    $demoCli = new HttpClient($baseUrl);
    $badCsrf = $demoCli->extractCsrf('auth/login.php');
    $badLogin = $demoCli->post('auth/login.php', [
        'csrf_token' => $badCsrf,
        'email' => 'demo@invoxa.local',
        'password' => 'SalahPassword!',
    ]);
    check('AC2 invalid password rejected', str_contains($badLogin['body'], 'salah'));

    $goodLogin = $demoCli->post('auth/login.php', [
        'csrf_token' => $demoCli->extractCsrf('auth/login.php'),
        'email' => 'demo@invoxa.local',
        'password' => 'DemoInvoxa123!',
    ]);
    check('AC2 demo user login succeeds', str_contains($goodLogin['body'], 'Grafik Pendapatan Bulanan'));
    assert_no_php_errors($goodLogin['body'], 'demo dashboard');

    // ------------------------------------------------------------------
    // AC9 setup: Upload real GD-generated PNG logo for User A
    // ------------------------------------------------------------------
    $im = imagecreatetruecolor(160, 50);
    $bg = imagecolorallocate($im, 79, 70, 229);
    $fg = imagecolorallocate($im, 255, 255, 255);
    imagefilledrectangle($im, 0, 0, 160, 50, $bg);
    imagestring($im, 5, 25, 16, 'STUDIO A', $fg);
    imagepng($im, $tempLogoSrc);
    imagedestroy($im);

    $profCsrf = $cliA->extractCsrf('settings/profile.php');
    $profRes = $cliA->post('settings/profile.php', [
        'csrf_token' => $profCsrf,
        'business_name' => 'Studio Uji Awal',
        'owner_name' => 'Owner A',
        'email' => 'studio.a@example.test',
        'phone' => '0812-1111-2222',
        'address' => 'Jl. Awal No. 1',
        'payment_info' => 'BCA 1111-2222 a.n. Studio Uji Awal',
        'logo' => new CURLFile($tempLogoSrc, 'image/png', 'logo.png'),
    ], true, true);
    assert_no_php_errors($profRes['body'], 'settings/profile.php');
    $profRow = get_business_profile($pdo, $userAId);
    check('AC9 business profile & PNG logo saved', $profRow['business_name'] === 'Studio Uji Awal' && !empty($profRow['logo']));
    if (!empty($profRow['logo'])) {
        $uploadedLogoFiles[] = logo_upload_dir() . '/' . basename((string) $profRow['logo']);
    }

    // ------------------------------------------------------------------
    // AC4: Customer CRUD, search, hard delete unused, deactivate & reactivate used
    // ------------------------------------------------------------------
    $cCsrf = $cliA->extractCsrf('customers/create.php');
    $cliA->post('customers/create.php', [
        'csrf_token' => $cCsrf,
        'name' => 'Klien Utama Alfa',
        'email' => 'alfa@example.test',
        'phone' => '0811-9999-0001',
        'address' => 'Jakarta',
    ]);
    $cliA->post('customers/create.php', [
        'csrf_token' => $cliA->extractCsrf('customers/create.php'),
        'name' => 'Klien Sementara Beta',
        'email' => 'beta@example.test',
        'phone' => '0811-9999-0002',
        'address' => 'Surabaya',
    ]);
    $custA1Stmt = $pdo->prepare('SELECT id FROM customers WHERE user_id = ? AND name = ?');
    $custA1Stmt->execute([$userAId, 'Klien Utama Alfa']);
    $custAlfaId = (int) $custA1Stmt->fetchColumn();

    $custA2Stmt = $pdo->prepare('SELECT id FROM customers WHERE user_id = ? AND name = ?');
    $custA2Stmt->execute([$userAId, 'Klien Sementara Beta']);
    $custBetaId = (int) $custA2Stmt->fetchColumn();

    $searchCust = $cliA->get('customers/index.php?q=Alfa');
    assert_no_php_errors($searchCust['body'], 'customers/index.php');
    check('AC4 customer search finds Alfa & excludes Beta', str_contains($searchCust['body'], 'Klien Utama Alfa') && !str_contains($searchCust['body'], 'Klien Sementara Beta'));

    // Edit Beta
    $cliA->post("customers/edit.php?id={$custBetaId}", [
        'csrf_token' => $cliA->extractCsrf("customers/edit.php?id={$custBetaId}"),
        'id' => $custBetaId,
        'name' => 'Klien Sementara Beta Edit',
        'email' => 'beta@example.test',
        'phone' => '0811-9999-0002',
        'address' => 'Bandung',
    ]);
    $betaName = $pdo->query("SELECT name FROM customers WHERE id = {$custBetaId}")->fetchColumn();
    check('AC4 customer edit persisted', $betaName === 'Klien Sementara Beta Edit');

    // Hard delete unused Beta
    $cliA->post('customers/delete.php', [
        'csrf_token' => $cliA->extractCsrf('customers/index.php'),
        'id' => $custBetaId,
    ]);
    $betaExists = (int) $pdo->query("SELECT COUNT(*) FROM customers WHERE id = {$custBetaId}")->fetchColumn();
    check('AC4 unused customer hard-deleted', $betaExists === 0);

    // ------------------------------------------------------------------
    // AC8: Exact BCMath calculation scenarios & input rejections
    // ------------------------------------------------------------------
    $m1 = calculate_invoice_totals([
        ['item_name' => 'Item 1', 'quantity' => '1.5', 'unit_price' => '1000000'],
        ['item_name' => 'Item 2', 'quantity' => '2', 'unit_price' => '750000'],
    ], '10', '11');
    check('AC8 multi-item + 10% disc + 11% tax', $m1['subtotal'] === '3000000.00' && $m1['discount_amount'] === '300000.00' && $m1['tax_amount'] === '297000.00' && $m1['total'] === '2997000.00');

    $m2 = calculate_invoice_totals([
        ['item_name' => 'Jasa', 'quantity' => '3', 'unit_price' => '333333.33'],
    ], '0', '0');
    check('AC8 0% tax & fractional price', $m2['subtotal'] === '999999.99' && $m2['total'] === '999999.99');

    $badCases = 0;
    foreach ([
        [[], '0', '0'],
        [[['item_name' => 'Bad Qty', 'quantity' => '0', 'unit_price' => '1000']], '0', '0'],
        [[['item_name' => 'Neg Price', 'quantity' => '1', 'unit_price' => '-100']], '0', '0'],
    ] as [$it, $d, $t]) {
        try {
            calculate_invoice_totals($it, $d, $t);
        } catch (InvalidArgumentException) {
            $badCases++;
        }
    }
    check('AC8 invalid calculation inputs rejected', $badCases === 3);

    // Reject due_date < issue_date on HTTP create
    $invBadRes = $cliA->post('invoices/create.php', [
        'csrf_token' => $cliA->extractCsrf('invoices/create.php'),
        'customer_id' => $custAlfaId,
        'issue_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d', strtotime('-5 days')),
        'discount_percent' => '0',
        'tax_percent' => '0',
        'submit_action' => 'draft',
        'items' => [['item_name' => 'Test', 'quantity' => '1', 'unit_price' => '10000']],
    ]);
    check('AC8 due_date < issue_date rejected', str_contains($invBadRes['body'], 'lebih awal'));

    // ------------------------------------------------------------------
    // AC6 & AC7: Create draft, edit draft, issue (lock + snapshot freeze), duplicate revision, cancel
    // ------------------------------------------------------------------
    $invCreateRes = $cliA->post('invoices/create.php', [
        'csrf_token' => $cliA->extractCsrf('invoices/create.php'),
        'customer_id' => $custAlfaId,
        'issue_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d', strtotime('+10 days')),
        'discount_percent' => '10',
        'tax_percent' => '11',
        'payment_info' => 'BCA 1111-2222',
        'notes' => 'Catatan awal',
        'submit_action' => 'draft',
        'items' => [
            ['item_name' => 'Desain UI', 'description' => 'Wireframe + High-fi', 'quantity' => '1.5', 'unit_price' => '1000000'],
            ['item_name' => 'Frontend', 'description' => 'Bootstrap 5', 'quantity' => '2', 'unit_price' => '750000'],
        ],
    ]);
    assert_no_php_errors($invCreateRes['body'], 'invoices/detail.php after create');

    $invA1Stmt = $pdo->prepare('SELECT * FROM invoices WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $invA1Stmt->execute([$userAId]);
    $invA1 = $invA1Stmt->fetch();
    $invA1Id = (int) $invA1['id'];
    check('AC6 unique INV-YYYYMM-XXXX generated', (bool) preg_match('/^INV-\d{6}-\d{4}$/', (string) $invA1['invoice_number']));
    check('AC7 multi-item draft saved with exact total', $invA1['status'] === 'draft' && $invA1['total'] === '2997000.00');

    // Edit draft & issue directly
    $cliA->post("invoices/edit.php?id={$invA1Id}", [
        'csrf_token' => $cliA->extractCsrf("invoices/edit.php?id={$invA1Id}"),
        'customer_id' => $custAlfaId,
        'issue_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d', strtotime('+10 days')),
        'discount_percent' => '0',
        'tax_percent' => '0',
        'payment_info' => 'BCA 1111-2222',
        'notes' => 'Catatan terbit',
        'submit_action' => 'issue',
        'items' => [
            ['item_name' => 'Paket Lengkap', 'description' => '', 'quantity' => '1', 'unit_price' => '2000000'],
        ],
    ]);
    $invIssued = $pdo->query("SELECT * FROM invoices WHERE id = {$invA1Id}")->fetch();
    check('AC7 draft edited & issued', $invIssued['status'] === 'sent' && $invIssued['total'] === '2000000.00');

    // Lock check: edit.php on sent redirects to detail.php
    $lockCheck = $cliA->get("invoices/edit.php?id={$invA1Id}", false);
    check('AC7 issued invoice locked from edit', $lockCheck['code'] === 302 && str_contains($lockCheck['location'], 'invoices/detail.php'));

    // Now edit business profile & customer name — snapshot on invA1 must NOT change!
    $cliA->post('settings/profile.php', [
        'csrf_token' => $cliA->extractCsrf('settings/profile.php'),
        'business_name' => 'Studio Baru Berubah',
        'owner_name' => 'Owner A Baru',
        'email' => 'baru@example.test',
        'phone' => '0899-9999-9999',
        'address' => 'Alamat Baru',
        'payment_info' => 'Mandiri Baru',
    ]);
    $cliA->post("customers/edit.php?id={$custAlfaId}", [
        'csrf_token' => $cliA->extractCsrf("customers/edit.php?id={$custAlfaId}"),
        'id' => $custAlfaId,
        'name' => 'Klien Utama Alfa Baru',
        'email' => 'alfa.baru@example.test',
        'phone' => '0811-0000-0000',
        'address' => 'Medan',
    ]);
    $snapRow = $pdo->query("SELECT business_name_snapshot, customer_name_snapshot FROM invoices WHERE id = {$invA1Id}")->fetch();
    check('AC6 snapshot preserved after profile & customer edits', $snapRow['business_name_snapshot'] === 'Studio Uji Awal' && $snapRow['customer_name_snapshot'] === 'Klien Utama Alfa');

    // Soft-deactivate used customer Alfa -> toggle to 0, then back to 1
    $cliA->post('customers/delete.php', [
        'csrf_token' => $cliA->extractCsrf('customers/index.php'),
        'id' => $custAlfaId,
    ]);
    $alfaAct0 = (int) $pdo->query("SELECT is_active FROM customers WHERE id = {$custAlfaId}")->fetchColumn();
    $cliA->post('customers/delete.php', [
        'csrf_token' => $cliA->extractCsrf('customers/index.php?status=inactive'),
        'id' => $custAlfaId,
    ]);
    $alfaAct1 = (int) $pdo->query("SELECT is_active FROM customers WHERE id = {$custAlfaId}")->fetchColumn();
    check('AC4 used customer soft-deactivated and reactivated', $alfaAct0 === 0 && $alfaAct1 === 1);

    // Duplicate revision
    $cliA->post('invoices/update_status.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}"),
        'id' => $invA1Id,
        'action' => 'duplicate',
    ]);
    $revRow = $pdo->query("SELECT id, status, revised_from_id FROM invoices WHERE user_id = {$userAId} AND revised_from_id = {$invA1Id} LIMIT 1")->fetch();
    check('AC7 duplicate creates draft revision', $revRow !== false && $revRow['status'] === 'draft' && (int) $revRow['revised_from_id'] === $invA1Id);
    $revId = (int) $revRow['id'];

    // Cancel draft revision (no payments)
    $cliA->post('invoices/update_status.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$revId}"),
        'id' => $revId,
        'action' => 'cancel',
    ]);
    $revStatus = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$revId}")->fetchColumn();
    check('AC7 cancel works with 0 payments', $revStatus === 'cancelled');

    // ------------------------------------------------------------------
    // AC9: Dompdf preview & download with GD PNG logo
    // ------------------------------------------------------------------
    $pdfPrev = $cliA->get("invoices/generate_pdf.php?id={$invA1Id}&mode=preview");
    $pdfDown = $cliA->get("invoices/generate_pdf.php?id={$invA1Id}&mode=download");
    check('AC9 PDF preview returns valid %PDF- with logo', $pdfPrev['code'] === 200 && stripos($pdfPrev['headers'], 'application/pdf') !== false && str_starts_with($pdfPrev['body'], '%PDF-') && strlen($pdfPrev['body']) > 5000);
    check('AC9 PDF download returns valid attachment %PDF-', $pdfDown['code'] === 200 && stripos($pdfDown['headers'], 'attachment') !== false && str_starts_with($pdfDown['body'], '%PDF-'));

    // ------------------------------------------------------------------
    // AC10: History search, filter & automatic overdue sync
    // ------------------------------------------------------------------
    // Create an overdue-eligible 'sent' invoice directly with past due_date
    $oldInvId = create_invoice($pdo, $userAId, ['name' => 'Pengguna Uji A', 'email' => $emailA], [
        'customer_id' => $custAlfaId,
        'issue_date' => date('Y-m-d', strtotime('-20 days')),
        'due_date' => date('Y-m-d', strtotime('-20 days')),
        'discount_percent' => '0',
        'tax_percent' => '0',
        'items' => [['item_name' => 'Item Overdue', 'quantity' => '1', 'unit_price' => '500000']],
    ], 'draft');
    // Force sent status with past due_date to verify sync_overdue_invoices
    $pdo->prepare("UPDATE invoices SET status = 'sent', due_date = DATE_SUB(CURDATE(), INTERVAL 5 DAY) WHERE id = ?")->execute([$oldInvId]);
    $histRes = $cliA->get('invoices/index.php?status=overdue');
    assert_no_php_errors($histRes['body'], 'invoices/index.php');
    $oldStatus = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$oldInvId}")->fetchColumn();
    check('AC10 overdue auto-sync updates sent -> overdue', $oldStatus === 'overdue');

    $searchInv = $cliA->get('invoices/index.php?q=' . urlencode((string) $invA1['invoice_number']));
    check('AC10 invoice search matches invoice number', str_contains($searchInv['body'], (string) $invA1['invoice_number']));

    // ------------------------------------------------------------------
    // AC11: Payments (partial, overpay reject, cancel guard, full auto-paid, delete rollback)
    // ------------------------------------------------------------------
    $payCsrf = $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}");
    // Partial payment 800,000 of 2,000,000
    $partRes = $cliA->post('payments/create.php', [
        'csrf_token' => $payCsrf,
        'invoice_id' => $invA1Id,
        'amount' => '800000',
        'payment_date' => date('Y-m-d'),
        'payment_method' => 'Transfer Bank',
        'notes' => 'DP Tahap 1',
    ]);
    check('AC11 partial payment shows Dibayar Sebagian', str_contains($partRes['body'], 'Dibayar Sebagian'));

    // Cancel blocked when payments exist
    $cancelBlock = $cliA->post('invoices/update_status.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}"),
        'id' => $invA1Id,
        'action' => 'cancel',
    ]);
    $stAfterCancelBlock = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$invA1Id}")->fetchColumn();
    check('AC7 cancel blocked when payment exists', $stAfterCancelBlock === 'sent' && str_contains($cancelBlock['body'], 'tidak dapat dibatalkan'));

    // Overpay rejected (try 1,500,000 when remaining is 1,200,000)
    $overRes = $cliA->post('payments/create.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}"),
        'invoice_id' => $invA1Id,
        'amount' => '1500000',
        'payment_date' => date('Y-m-d'),
        'payment_method' => 'Transfer Bank',
        'notes' => 'Overpay test',
    ]);
    check('AC11 overpay rejected', str_contains($overRes['body'], 'melebihi sisa tagihan'));

    // Full remaining payment 1,200,000 -> auto-paid
    $cliA->post('payments/create.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}"),
        'invoice_id' => $invA1Id,
        'amount' => '1200000',
        'payment_date' => date('Y-m-d'),
        'payment_method' => 'QRIS',
        'notes' => 'Pelunasan',
    ]);
    $stPaid = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$invA1Id}")->fetchColumn();
    check('AC11 auto-paid transition on full payment', $stPaid === 'paid');

    // Cross-user isolation checks BEFORE deleting payment
    $bEditCust = $cliB->get("customers/edit.php?id={$custAlfaId}");
    check('AC5 user B blocked from editing user A customer', str_contains($bEditCust['body'], 'tidak ditemukan'));

    $bDetail = $cliB->get("invoices/detail.php?id={$invA1Id}");
    check('AC5 user B blocked from viewing user A invoice', str_contains($bDetail['body'], 'tidak ditemukan'));

    $bPdf = $cliB->get("invoices/generate_pdf.php?id={$invA1Id}&mode=download", false);
    check('AC5 user B blocked from downloading user A PDF', $bPdf['code'] === 302 && str_contains($bPdf['location'], 'invoices/index.php'));

    $payIdToDel = (int) $pdo->query("SELECT id FROM payments WHERE invoice_id = {$invA1Id} ORDER BY id DESC LIMIT 1")->fetchColumn();
    $cliB->post('payments/delete.php', [
        'csrf_token' => $cliB->extractCsrf('invoices/index.php'),
        'payment_id' => $payIdToDel,
        'invoice_id' => $invA1Id,
    ]);
    $stillPaid = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$invA1Id}")->fetchColumn();
    check('AC5 user B cannot delete user A payment', $stillPaid === 'paid');

    // User A deletes payment -> status reverts to 'sent'
    $cliA->post('payments/delete.php', [
        'csrf_token' => $cliA->extractCsrf("invoices/detail.php?id={$invA1Id}"),
        'payment_id' => $payIdToDel,
        'invoice_id' => $invA1Id,
    ]);
    $reverted = (string) $pdo->query("SELECT status FROM invoices WHERE id = {$invA1Id}")->fetchColumn();
    check('AC11 delete payment reverts paid -> sent', $reverted === 'sent');

    // ------------------------------------------------------------------
    // AC12: Dashboard metrics & Chart.js payload match DB for demo user
    // ------------------------------------------------------------------
    $demoDash = $demoCli->get('index.php');
    assert_no_php_errors($demoDash['body'], 'demo index.php');
    assert_no_cdn($demoDash['body'], 'demo index.php');
    $demoUid = (int) $pdo->query("SELECT id FROM users WHERE email = 'demo@invoxa.local'")->fetchColumn();
    $dbTotalPaid = (float) $pdo->query("SELECT COALESCE(SUM(p.amount),0) FROM payments p INNER JOIN invoices i ON i.id = p.invoice_id WHERE i.user_id = {$demoUid} AND i.status <> 'cancelled'")->fetchColumn();

    $chartOk = false;
    if (preg_match('/window\.INVOXA_REVENUE_CHART\s*=\s*(\{.+?\});/s', $demoDash['body'], $cm)) {
        $chartJson = json_decode($cm[1], true);
        if (is_array($chartJson) && count($chartJson['labels'] ?? []) === 6 && count($chartJson['values'] ?? []) === 6) {
            $chartSum = array_sum($chartJson['values']);
            $chartOk = abs($chartSum - $dbTotalPaid) < 0.01;
        }
    }
    check('AC12 dashboard Chart.js sum matches DB payments', $chartOk, "dbTotalPaid={$dbTotalPaid}");

    // Logout test
    $demoCli->post('auth/logout.php', ['csrf_token' => $demoCli->extractCsrf('index.php')], false);
    $afterLogout = $demoCli->get('index.php', false);
    check('AC2 logout clears session & protects dashboard', $afterLogout['code'] === 302 && str_contains($afterLogout['location'], 'auth/login.php'));
} finally {
    // Cleanup test users (hapus invoices dulu karena FK customer menggunakan ON DELETE RESTRICT)
    $delInv = $pdo->prepare('DELETE i FROM invoices i INNER JOIN users u ON u.id = i.user_id WHERE u.email IN (?, ?)');
    $delInv->execute([$emailA, $emailB]);
    $delUser = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?)');
    $delUser->execute([$emailA, $emailB]);

    // Cleanup temp logo files
    if (is_file($tempLogoSrc)) {
        @unlink($tempLogoSrc);
    }
    foreach ($uploadedLogoFiles as $lf) {
        if (is_file($lf)) {
            @unlink($lf);
        }
    }
}

echo "\n====================================\n";
echo "RESULT: {$passed} passed, {$failed} failed\n";
echo "====================================\n";
exit($failed === 0 ? 0 : 1);
