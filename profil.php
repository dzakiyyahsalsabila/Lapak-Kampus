<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Profil';
$active_page = 'profile';
$stmt = $conn->prepare(
    'SELECT u.id, u.nama, u.username, u.nim, u.email, u.no_whatsapp, u.role, u.password, p.foto
     FROM users u LEFT JOIN user_profile_photos p ON p.user_id = u.id WHERE u.id = ? LIMIT 1'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$product_count_stmt = $conn->prepare('SELECT COUNT(*) AS total FROM products WHERE user_id = ?');
$product_count_stmt->bind_param('i', $user['id']);
$product_count_stmt->execute();
$product_count = (int) $product_count_stmt->get_result()->fetch_assoc()['total'];
$order_count_stmt = $conn->prepare('SELECT COUNT(*) AS total FROM orders WHERE user_id = ?');
$order_count_stmt->bind_param('i', $user['id']);
$order_count_stmt->execute();
$order_count = (int) $order_count_stmt->get_result()->fetch_assoc()['total'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['nama'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $whatsapp = trim((string) ($_POST['no_whatsapp'] ?? ''));
    $current_password = (string) ($_POST['current_password'] ?? '');
    $new_password = (string) ($_POST['new_password'] ?? '');
    if ($name === '' || strlen($name) > 100 || !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || !preg_match('/^\+?[0-9\s()-]{8,20}$/', $whatsapp)) {
        $error = 'Periksa nama, username, email, dan nomor WhatsApp.';
    } elseif ($new_password !== '' && (strlen($new_password) < 8 || !password_verify($current_password, $profile['password'] ?? ''))) {
        $error = 'Untuk mengganti kata sandi, masukkan kata sandi lama yang benar dan kata sandi baru minimal 8 karakter.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE (email = ? OR username = ?) AND id <> ? LIMIT 1');
        $check->bind_param('ssi', $email, $username, $user['id']);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = 'Username atau email tersebut sudah digunakan akun lain.';
        } else {
            $photo = $profile['foto'] ?? null;
            $new_photo = null;
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK || $_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    $error = 'Foto gagal diunggah atau ukurannya melebihi 2 MB.';
                } else {
                    $tmp = $_FILES['foto']['tmp_name'];
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if (!isset($types[$mime]) || @getimagesize($tmp) === false) {
                        $error = 'Foto profil harus JPG, PNG, atau WEBP.';
                    } else {
                        $new_photo = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                        if (!move_uploaded_file($tmp, __DIR__ . '/uploads/' . $new_photo)) {
                            $new_photo = null;
                            $error = 'Foto profil gagal disimpan.';
                        } else {
                            $photo = $new_photo;
                        }
                    }
                }
            }
            if ($error === '') {
                $conn->begin_transaction();
                try {
                    if ($new_password !== '') {
                        $stored_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update = $conn->prepare('UPDATE users SET nama = ?, username = ?, email = ?, no_whatsapp = ?, password = ? WHERE id = ?');
                        $update->bind_param('sssssi', $name, $username, $email, $whatsapp, $stored_password, $user['id']);
                    } else {
                        $update = $conn->prepare('UPDATE users SET nama = ?, username = ?, email = ?, no_whatsapp = ? WHERE id = ?');
                        $update->bind_param('ssssi', $name, $username, $email, $whatsapp, $user['id']);
                    }
                    $update->execute();
                    if ($new_photo !== null) {
                        $save_photo = $conn->prepare('INSERT INTO user_profile_photos (user_id, foto) VALUES (?, ?) ON DUPLICATE KEY UPDATE foto = VALUES(foto)');
                        $save_photo->bind_param('is', $user['id'], $new_photo);
                        $save_photo->execute();
                    }
                    $conn->commit();
                    $_SESSION['nama'] = $name;
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                    if ($new_photo && !empty($profile['foto']) && is_file(__DIR__ . '/uploads/' . basename($profile['foto']))) {
                        unlink(__DIR__ . '/uploads/' . basename($profile['foto']));
                    }
                    flash('success', 'Profil berhasil diperbarui.');
                    header('Location: profil.php');
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    $conn->rollback();
                    if ($new_photo && is_file(__DIR__ . '/uploads/' . $new_photo)) unlink(__DIR__ . '/uploads/' . $new_photo);
                    if ($exception->getCode() === 1062) {
                        $error = 'Username atau email tersebut sudah digunakan akun lain.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }
    }
}

$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$profile_image = !empty($profile['foto']) ? product_image($profile['foto']) : '';
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Akunmu</span><h1 class="page-heading mt-1">Profil</h1></div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="content-card profile-summary-card">
            <div class="profile-banner"><span><i class="fa-solid fa-sparkles"></i> PROFIL MAHASISWA</span></div>
            <div class="profile-summary-body text-center">
                <?php if ($profile_image): ?><img src="<?= e($profile_image) ?>" alt="Foto profil <?= e($profile['nama']) ?>" class="profile-avatar"><?php else: ?><span class="profile-avatar profile-avatar-initial"><?= e(strtoupper(substr($profile['nama'], 0, 1))) ?></span><?php endif; ?>
                <h2 class="h5 fw-bold mb-2"><?= e($profile['nama']) ?></h2>
                <div class="profile-badges"><span class="profile-role"><i class="fa-solid fa-user-graduate me-1"></i><?= e($profile['role'] ?: 'Mahasiswa') ?></span><span class="profile-nim">NIM <?= e($profile['nim']) ?></span></div>
                <div class="profile-stats">
                    <div><strong><?= $product_count ?></strong><span>Produk dijual</span></div>
                    <div><strong><?= $order_count ?></strong><span>Total transaksi</span></div>
                </div>
                <p class="profile-member-note mb-0"><i class="fa-solid fa-shield-heart me-1"></i> Bagian dari komunitas LapakKampus</p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="content-card profile-form-card">
            <div class="profile-section-heading"><span class="profile-section-icon"><i class="fa-solid fa-address-card"></i></span><div><h2 class="h6 fw-bold mb-1">Informasi akun</h2><p class="text-secondary small mb-0">Kelola informasi yang digunakan di LapakKampus.</p></div></div>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-bold" for="nama"><i class="fa-regular fa-user text-primary me-2"></i>Nama lengkap</label><input class="form-control" id="nama" name="nama" value="<?= e($_POST['nama'] ?? $profile['nama']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label fw-bold" for="username"><i class="fa-solid fa-at text-primary me-2"></i>Username</label><input class="form-control" id="username" name="username" maxlength="30" minlength="3" pattern="[A-Za-z0-9._-]{3,30}" value="<?= e($_POST['username'] ?? $profile['username']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label fw-bold" for="nim-display"><i class="fa-solid fa-id-card text-primary me-2"></i>NIM</label><input class="form-control" id="nim-display" value="<?= e($profile['nim']) ?>" disabled></div>
                    <div class="col-md-6"><label class="form-label fw-bold" for="email"><i class="fa-regular fa-envelope text-primary me-2"></i>Email</label><input class="form-control" id="email" name="email" type="email" value="<?= e($_POST['email'] ?? $profile['email']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label fw-bold" for="no_whatsapp"><i class="fa-brands fa-whatsapp text-primary me-2"></i>Nomor WhatsApp</label><input class="form-control" id="no_whatsapp" name="no_whatsapp" value="<?= e($_POST['no_whatsapp'] ?? $profile['no_whatsapp']) ?>" required></div>
                    <div class="col-12">
                        <label class="form-label fw-bold" for="foto"><i class="fa-regular fa-image text-primary me-2"></i>Foto profil</label>
                        <div class="profile-upload-control">
                            <div class="profile-upload-preview <?= $profile_image ? 'visible' : '' ?>" data-image-preview><?php if ($profile_image): ?><img src="<?= e($profile_image) ?>" alt="Pratinjau foto profil"><?php endif; ?></div>
                            <div><label class="btn btn-outline-primary btn-sm mb-1" for="foto"><i class="fa-solid fa-arrow-up-from-bracket me-1"></i>Pilih foto</label><input class="visually-hidden" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input><span class="d-block small text-secondary" data-file-name><?= $profile_image ? 'Foto saat ini' : 'Belum ada foto baru dipilih' ?></span><small class="d-block text-secondary mt-1">JPG, PNG, atau WEBP · Maksimal 2 MB</small></div>
                        </div>
                    </div>
                </div>
                <div class="profile-password-section">
                    <div class="profile-section-heading"><span class="profile-section-icon profile-section-icon-warm"><i class="fa-solid fa-lock"></i></span><div><h3 class="h6 fw-bold mb-1">Ubah kata sandi (opsional)</h3><p class="text-secondary small mb-0">Kosongkan jika tidak ingin mengganti kata sandi.</p></div></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-bold" for="current_password">Kata sandi saat ini</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
                        <div class="col-md-6"><label class="form-label fw-bold" for="new_password">Kata sandi baru</label><input class="form-control" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password"></div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary profile-save-button" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan perubahan</button></div>
            </form>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
