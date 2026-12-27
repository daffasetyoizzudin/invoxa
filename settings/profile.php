<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$currentUser = require_auth();
$pdo = get_db();
$userId = (int) $currentUser['id'];

$profile = get_business_profile($pdo, $userId);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $businessName = trim((string) ($_POST['business_name'] ?? ''));
    $ownerName = trim((string) ($_POST['owner_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $paymentInfo = trim((string) ($_POST['payment_info'] ?? ''));
    $removeLogo = isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1';

    if (mb_strlen($businessName) > 150) {
        $errors[] = 'Nama bisnis maksimal 150 karakter.';
    }
    if (mb_strlen($ownerName) > 100) {
        $errors[] = 'Nama pemilik maksimal 100 karakter.';
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
        $errors[] = 'Format email bisnis tidak valid (maksimal 100 karakter).';
    }
    if (mb_strlen($phone) > 25) {
        $errors[] = 'Nomor telepon maksimal 25 karakter.';
    }

    $currentLogo = $profile['logo'] ?? null;
    $newLogoFilename = $currentLogo;
    $uploadedNewPath = null;

    if ($removeLogo) {
        $newLogoFilename = null;
    }

    // Validasi upload logo jika ada file dipilih
    if (isset($_FILES['logo']) && is_array($_FILES['logo']) && (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['logo'];
        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($errCode !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah file logo. Silakan coba lagi.';
        } elseif ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file logo maksimal 2 MB.';
        } else {
            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath) ?: '';
            $allowedMimes = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
            ];

            if (!isset($allowedMimes[$mime])) {
                $errors[] = 'Format logo harus PNG, JPG, atau WebP.';
            } else {
                $dir = logo_upload_dir();
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $ext = $allowedMimes[$mime];
                $newLogoFilename = sprintf('logo_u%d_%s.%s', $userId, bin2hex(random_bytes(8)), $ext);
                $uploadedNewPath = $dir . '/' . $newLogoFilename;

                if (!move_uploaded_file($tmpPath, $uploadedNewPath)) {
                    $errors[] = 'Tidak dapat menyimpan file logo ke server.';
                    $newLogoFilename = $currentLogo;
                    $uploadedNewPath = null;
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO business_profiles (user_id, business_name, owner_name, email, phone, address, logo, payment_info)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    business_name = VALUES(business_name),
                    owner_name = VALUES(owner_name),
                    email = VALUES(email),
                    phone = VALUES(phone),
                    address = VALUES(address),
                    logo = VALUES(logo),
                    payment_info = VALUES(payment_info)'
            );
            $stmt->execute([
                $userId,
                $businessName,
                $ownerName,
                $email,
                $phone,
                $address !== '' ? $address : null,
                $newLogoFilename,
                $paymentInfo !== '' ? $paymentInfo : null,
            ]);

            // Hapus file logo lama jika diganti atau dihapus
            if (!empty($currentLogo) && $currentLogo !== $newLogoFilename) {
                $oldPath = resolve_logo_path((string) $currentLogo);
                if ($oldPath !== null) {
                    @unlink($oldPath);
                }
            }

            set_flash('success', 'Profil bisnis berhasil disimpan. Perubahan akan otomatis digunakan pada invoice baru.');
            redirect('settings/profile.php');
        } catch (Throwable $ex) {
            if ($uploadedNewPath !== null && is_file($uploadedNewPath)) {
                @unlink($uploadedNewPath);
            }
            $errors[] = 'Terjadi kesalahan saat menyimpan profil bisnis.';
        }
    } else {
        // Kembalikan nilai input user agar tidak perlu ketik ulang
        $profile['business_name'] = $businessName;
        $profile['owner_name'] = $ownerName;
        $profile['email'] = $email;
        $profile['phone'] = $phone;
        $profile['address'] = $address;
        $profile['payment_info'] = $paymentInfo;
    }
}

$logoFile = resolve_logo_path($profile['logo'] ?? null);

$pageTitle = 'Profil Bisnis';
$pageSubtitle = 'Identitas bisnis dan informasi rekening yang tampil pada invoice & PDF.';
$activeNav = 'profile';
require APP_ROOT . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="inv-card">
            <div class="inv-card-header d-flex align-items-center justify-content-between">
                <div>
                    <h2 class="h6 fw-bold mb-0">Informasi Identitas Bisnis</h2>
                    <small class="text-muted">Perubahan profil tidak mengubah invoice yang sudah diterbitkan (menggunakan snapshot).</small>
                </div>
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

                <form action="<?= e(url('settings/profile.php')) ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="business_name" class="form-label fw-medium small">Nama Bisnis / Usaha</label>
                            <input type="text" class="form-control" id="business_name" name="business_name"
                                   value="<?= e((string) ($profile['business_name'] ?? '')) ?>" maxlength="150"
                                   placeholder="Contoh: Studio Karya Digital">
                        </div>
                        <div class="col-md-6">
                            <label for="owner_name" class="form-label fw-medium small">Nama Pemilik</label>
                            <input type="text" class="form-control" id="owner_name" name="owner_name"
                                   value="<?= e((string) ($profile['owner_name'] ?? '')) ?>" maxlength="100"
                                   placeholder="Contoh: Raka Pratama">
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium small">Email Bisnis</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e((string) ($profile['email'] ?? '')) ?>" maxlength="100"
                                   placeholder="halo@bisnisanda.com">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-medium small">Nomor Telepon / WhatsApp</label>
                            <input type="text" class="form-control" id="phone" name="phone"
                                   value="<?= e((string) ($profile['phone'] ?? '')) ?>" maxlength="25"
                                   placeholder="0812-3456-7890">
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label fw-medium small">Alamat Lengkap</label>
                            <textarea class="form-control" id="address" name="address" rows="2"
                                      placeholder="Jl. Merdeka No. 10, Bandung, Jawa Barat"><?= e((string) ($profile['address'] ?? '')) ?></textarea>
                        </div>

                        <div class="col-12">
                            <label for="payment_info" class="form-label fw-medium small">Informasi Pembayaran / Rekening</label>
                            <textarea class="form-control" id="payment_info" name="payment_info" rows="3"
                                      placeholder="Bank BCA: 1234-5678-90 a.n. Nama Anda&#10;Bank Mandiri: 0987-6543-21 a.n. Nama Anda"><?= e((string) ($profile['payment_info'] ?? '')) ?></textarea>
                            <div class="form-text">Akan otomatis terisi saat Anda membuat invoice baru.</div>
                        </div>

                        <div class="col-12">
                            <label for="logo" class="form-label fw-medium small">Logo Bisnis (PNG, JPG, WebP — maks. 2 MB)</label>
                            <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
                            <?php if ($logoFile !== null): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" value="1" id="remove_logo" name="remove_logo">
                                    <label class="form-check-label small text-danger" for="remove_logo">
                                        Hapus logo saat ini
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= e(url('index.php')) ?>" class="btn btn-light border">Kembali</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Profil Bisnis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="inv-card p-4">
            <h2 class="h6 fw-bold mb-3">Pratinjau Kop Invoice</h2>
            <div class="border rounded-3 p-3 bg-light">
                <?php if ($logoFile !== null): ?>
                    <div class="mb-2">
                        <img src="<?= e(url('uploads/logos/' . basename((string) $profile['logo']))) ?>"
                             alt="Logo Bisnis" class="invoice-logo-preview">
                    </div>
                <?php else: ?>
                    <div class="mb-2 d-inline-flex align-items-center justify-content-center bg-white border rounded-2 text-muted small px-3 py-2">
                        <i class="bi bi-image me-1"></i> Belum ada logo
                    </div>
                <?php endif; ?>

                <div class="fw-bold text-dark">
                    <?= e(trim((string) ($profile['business_name'] ?? '')) !== '' ? (string) $profile['business_name'] : (string) $currentUser['name']) ?>
                </div>
                <?php if (trim((string) ($profile['owner_name'] ?? '')) !== ''): ?>
                    <div class="small text-muted">a.n. <?= e((string) $profile['owner_name']) ?></div>
                <?php endif; ?>
                <?php if (trim((string) ($profile['email'] ?? '')) !== ''): ?>
                    <div class="small text-muted mt-1"><i class="bi bi-envelope me-1"></i><?= e((string) $profile['email']) ?></div>
                <?php endif; ?>
                <?php if (trim((string) ($profile['phone'] ?? '')) !== ''): ?>
                    <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= e((string) $profile['phone']) ?></div>
                <?php endif; ?>
                <?php if (trim((string) ($profile['address'] ?? '')) !== ''): ?>
                    <div class="small text-muted mt-1"><?= nl2br(e((string) $profile['address'])) ?></div>
                <?php endif; ?>

                <hr class="my-3">
                <div class="small fw-semibold text-dark mb-1">Info Pembayaran</div>
                <div class="small text-muted">
                    <?= trim((string) ($profile['payment_info'] ?? '')) !== '' ? nl2br(e((string) $profile['payment_info'])) : 'Belum diatur.' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
