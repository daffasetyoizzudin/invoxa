<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$userId = cek_login();

$stmt = $pdo->prepare('SELECT * FROM business_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$profil = $stmt->fetch() ?: [
    'business_name' => '', 'owner_name' => '', 'email' => '',
    'phone' => '', 'address' => '', 'logo' => null, 'payment_info' => '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = trim($_POST['business_name'] ?? '');
    $ownerName    = trim($_POST['owner_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $paymentInfo  = trim($_POST['payment_info'] ?? '');
    $logoLama     = $profil['logo'];
    $logoBaru     = isset($_POST['hapus_logo']) ? null : $logoLama;

    // Upload logo jika user memilih file baru
    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $izin = ['png', 'jpg', 'jpeg', 'webp'];

        if (!in_array($ext, $izin, true)) {
            $errors[] = 'Format logo harus PNG, JPG, atau WebP.';
        } elseif ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file logo maksimal 2 MB.';
        } else {
            $dir = __DIR__ . '/../uploads/logos/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $logoBaru = 'logo_' . $userId . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], $dir . $logoBaru);
        }
    }

    if (empty($errors)) {
        $sql = 'INSERT INTO business_profiles (user_id, business_name, owner_name, email, phone, address, logo, payment_info)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    business_name = VALUES(business_name),
                    owner_name = VALUES(owner_name),
                    email = VALUES(email),
                    phone = VALUES(phone),
                    address = VALUES(address),
                    logo = VALUES(logo),
                    payment_info = VALUES(payment_info)';
        $pdo->prepare($sql)->execute([
            $userId, $businessName, $ownerName, $email, $phone, $address, $logoBaru, $paymentInfo
        ]);

        // Hapus file logo lama jika diganti atau dihapus
        if ($logoLama && $logoLama !== $logoBaru) {
            $pathLama = __DIR__ . '/../uploads/logos/' . basename($logoLama);
            if (is_file($pathLama)) {
                @unlink($pathLama);
            }
        }

        set_flash('success', 'Profil bisnis berhasil disimpan.');
        redirect('settings/profile.php');
    }
}

$logoAda = !empty($profil['logo']) && is_file(__DIR__ . '/../uploads/logos/' . basename($profil['logo']));

tampil_header('Profil Bisnis', 'profile');
?>

<div class="detail-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Identitas Bisnis &amp; Rekening</h2>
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

            <form method="post" action="" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="label" for="business_name">Nama Bisnis</label>
                        <input type="text" id="business_name" name="business_name" class="input" value="<?= e($profil['business_name']) ?>" placeholder="Studio Karya Digital">
                    </div>
                    <div class="form-group">
                        <label class="label" for="owner_name">Nama Pemilik</label>
                        <input type="text" id="owner_name" name="owner_name" class="input" value="<?= e($profil['owner_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="label" for="email">Email Bisnis</label>
                        <input type="email" id="email" name="email" class="input" value="<?= e($profil['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="label" for="phone">No. Telepon / WA</label>
                        <input type="text" id="phone" name="phone" class="input" value="<?= e($profil['phone']) ?>">
                    </div>
                    <div class="form-group col-full">
                        <label class="label" for="address">Alamat Bisnis</label>
                        <textarea id="address" name="address" class="textarea"><?= e($profil['address']) ?></textarea>
                    </div>
                    <div class="form-group col-full">
                        <label class="label" for="payment_info">Info Pembayaran / Rekening</label>
                        <textarea id="payment_info" name="payment_info" class="textarea" placeholder="Bank BCA: 0000-1234-5678 a.n. Nama Anda"><?= e($profil['payment_info']) ?></textarea>
                    </div>
                    <div class="form-group col-full">
                        <label class="label" for="logo">Logo Bisnis (PNG/JPG/WebP, maks. 2 MB)</label>
                        <input type="file" id="logo" name="logo" class="input" accept=".png,.jpg,.jpeg,.webp">
                        <?php if ($logoAda): ?>
                            <label class="small text-danger mt-1" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                                <input type="checkbox" name="hapus_logo" value="1"> Hapus logo saat ini
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="btn-group mt-2">
                    <button type="submit" class="btn btn-primary">Simpan Profil</button>
                    <a href="<?= e(url('index.php')) ?>" class="btn btn-outline">Kembali</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pratinjau Kop Invoice</h2>
        </div>
        <div class="card-body">
            <?php if ($logoAda): ?>
                <img src="<?= e(url('uploads/logos/' . basename($profil['logo']))) ?>" alt="Logo" class="logo-img">
            <?php endif; ?>
            <div class="fw-bold" style="font-size:15px;">
                <?= e($profil['business_name'] ?: ($_SESSION['user_name'] ?? 'Nama Bisnis')) ?>
            </div>
            <?php if (!empty($profil['owner_name'])): ?>
                <div class="small text-muted">a.n. <?= e($profil['owner_name']) ?></div>
            <?php endif; ?>
            <?php if (!empty($profil['email'])): ?>
                <div class="small text-muted mt-1"><?= e($profil['email']) ?></div>
            <?php endif; ?>
            <?php if (!empty($profil['phone'])): ?>
                <div class="small text-muted"><?= e($profil['phone']) ?></div>
            <?php endif; ?>
            <?php if (!empty($profil['address'])): ?>
                <div class="small text-muted mt-1"><?= nl2br(e($profil['address'])) ?></div>
            <?php endif; ?>
            <div class="summary-box mt-3 small">
                <strong>Info Pembayaran:</strong><br>
                <?= !empty($profil['payment_info']) ? nl2br(e($profil['payment_info'])) : 'Belum diatur.' ?>
            </div>
        </div>
    </div>
</div>

<?php tampil_footer(); ?>
