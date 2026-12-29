<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = get_owner_id($pdo);
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = ($id > 0);

$data = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];

// Jika mode edit, ambil data pelanggan milik user yang sedang login
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        set_flash('danger', 'Pelanggan tidak ditemukan.');
        redirect('customers/index.php');
    }
    $data = $row;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['name']    = trim($_POST['name'] ?? '');
    $data['email']   = trim($_POST['email'] ?? '');
    $data['phone']   = trim($_POST['phone'] ?? '');
    $data['address'] = trim($_POST['address'] ?? '');

    if ($data['name'] === '') {
        $errors[] = 'Nama pelanggan wajib diisi.';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    if (empty($errors)) {
        if ($isEdit) {
            $sql = 'UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ? AND user_id = ?';
            $pdo->prepare($sql)->execute([$data['name'], $data['email'], $data['phone'], $data['address'], $id, $userId]);
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
        } else {
            $sql = 'INSERT INTO customers (user_id, name, email, phone, address, is_active) VALUES (?, ?, ?, ?, ?, 1)';
            $pdo->prepare($sql)->execute([$userId, $data['name'], $data['email'], $data['phone'], $data['address']]);
            set_flash('success', 'Pelanggan baru berhasil ditambahkan.');
        }
        redirect('customers/index.php');
    }
}

$judul = $isEdit ? 'Edit Pelanggan' : 'Tambah Pelanggan';
tampil_header($judul, 'customers');
?>

<div class="card" style="max-width:680px;">
    <div class="card-header">
        <h2 class="card-title"><?= e($judul) ?></h2>
    </div>
    <div class="card-body">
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
            <div class="form-grid">
                <div class="form-group col-full">
                    <label class="label" for="name">Nama Pelanggan / Perusahaan *</label>
                    <input type="text" id="name" name="name" class="input" value="<?= e($data['name']) ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label class="label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="input" value="<?= e($data['email']) ?>">
                </div>
                <div class="form-group">
                    <label class="label" for="phone">No. Telepon / WA</label>
                    <input type="text" id="phone" name="phone" class="input" value="<?= e($data['phone']) ?>">
                </div>
                <div class="form-group col-full">
                    <label class="label" for="address">Alamat</label>
                    <textarea id="address" name="address" class="textarea"><?= e($data['address']) ?></textarea>
                </div>
            </div>
            <div class="btn-group mt-2">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' ?></button>
                <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php tampil_footer(); ?>
