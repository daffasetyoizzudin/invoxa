<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

$customerId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$customerId, $userId]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('danger', 'Data pelanggan tidak ditemukan atau bukan milik Anda.');
    redirect('customers/index.php');
}

$errors = [];
$data = [
    'name' => (string) $customer['name'],
    'email' => (string) ($customer['email'] ?? ''),
    'phone' => (string) ($customer['phone'] ?? ''),
    'address' => (string) ($customer['address'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $data['name'] = trim((string) ($_POST['name'] ?? ''));
    $data['email'] = trim((string) ($_POST['email'] ?? ''));
    $data['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $data['address'] = trim((string) ($_POST['address'] ?? ''));

    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $errors[] = 'Nama pelanggan wajib diisi (maksimal 100 karakter).';
    }
    if ($data['email'] !== '' && (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 100)) {
        $errors[] = 'Format email pelanggan tidak valid (maksimal 100 karakter).';
    }
    if (mb_strlen($data['phone']) > 25) {
        $errors[] = 'Nomor telepon maksimal 25 karakter.';
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE customers
             SET name = ?, email = ?, phone = ?, address = ?
             WHERE id = ? AND user_id = ?'
        );
        $upd->execute([
            $data['name'],
            $data['email'] !== '' ? $data['email'] : null,
            $data['phone'] !== '' ? $data['phone'] : null,
            $data['address'] !== '' ? $data['address'] : null,
            $customerId,
            $userId,
        ]);

        set_flash('success', 'Data pelanggan "' . $data['name'] . '" berhasil diperbarui.');
        redirect('customers/index.php');
    }
}

$pageTitle = 'Edit Pelanggan';
$pageSubtitle = 'Perbarui informasi pelanggan (invoice yang sudah terbit tetap memakai snapshot lama).';
$activeNav = 'customers';
require APP_ROOT . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="inv-card">
            <div class="inv-card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Edit Data Pelanggan</h2>
                <?php if ((int) $customer['is_active'] === 1): ?>
                    <span class="badge-status badge-status-paid">Aktif</span>
                <?php else: ?>
                    <span class="badge-status badge-status-draft">Nonaktif</span>
                <?php endif; ?>
            </div>
            <div class="p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= e(url('customers/edit.php?id=' . $customerId)) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $customerId ?>">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="name" class="form-label fw-medium small">Nama Pelanggan / Perusahaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= e($data['name']) ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium small">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($data['email']) ?>" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-medium small">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($data['phone']) ?>" maxlength="25">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label fw-medium small">Alamat</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= e($data['address']) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
