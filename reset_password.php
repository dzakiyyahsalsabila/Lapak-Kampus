<?php
require_once 'includes/app.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');
$is_loopback_request = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_token = $_POST['token'] ?? '';
} elseif (array_key_exists('token', $_GET)) {
    $raw_token = $_GET['token'];
} else {
    $session_demo_token = $_SESSION['demo_reset_token'] ?? '';
    $raw_token = $is_loopback_request && is_string($session_demo_token) ? $session_demo_token : '';
}
$token = is_string($raw_token) ? $raw_token : '';
$token_is_well_formed = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
$error = '';
$valid_token = false;

if ($token_is_well_formed) {
    $token_hash = hash('sha256', $token);
    $token_stmt = $conn->prepare('SELECT id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1');
    $token_stmt->bind_param('s', $token_hash);
    $token_stmt->execute();
    $valid_token = (bool) $token_stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $raw_password = $_POST['password'] ?? '';
    $raw_confirmation = $_POST['konfirmasi_password'] ?? '';
    $password = is_string($raw_password) ? $raw_password : '';
    $confirmation = is_string($raw_confirmation) ? $raw_confirmation : '';
    if (!$valid_token) {
        $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi harus memiliki minimal 6 karakter.';
    } elseif ($password !== $confirmation) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $token_hash = hash('sha256', $token);
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $conn->begin_transaction();
        try {
            $lock = $conn->prepare(
                'SELECT user_id FROM password_reset_tokens
                 WHERE token_hash = ? AND expires_at > NOW()
                 LIMIT 1 FOR UPDATE'
            );
            $lock->bind_param('s', $token_hash);
            $lock->execute();
            $reset = $lock->get_result()->fetch_assoc();
            if (!$reset) {
                throw new RuntimeException('Tautan reset sudah digunakan atau kedaluwarsa. Minta tautan baru.');
            }

            $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update->bind_param('si', $new_hash, $reset['user_id']);
            $update->execute();
            if ($update->affected_rows !== 1) {
                throw new RuntimeException('Kata sandi tidak dapat diperbarui. Minta tautan reset baru.');
            }

            $delete_tokens = $conn->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
            $delete_tokens->bind_param('i', $reset['user_id']);
            $delete_tokens->execute();
            $conn->commit();
            unset($_SESSION['demo_reset_token']);
            flash('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
            header('Location: login.php');
            exit;
        } catch (RuntimeException $exception) {
            $conn->rollback();
            $error = $exception->getMessage();
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
    }
}

if (!$valid_token && $error === '') {
    $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Atur Ulang Kata Sandi | LapakKampus</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page">
    <main class="auth-form-side" style="width:100%; min-height:100vh">
        <div class="auth-form">
            <a class="brand mb-4" href="index.php"><span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span><span>Lapak<span>Kampus</span></span></a>
            <h2>Atur ulang kata sandi</h2>
            <p class="text-secondary mb-4">Buat kata sandi baru dengan minimal 6 karakter.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?php if ($valid_token): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="password">Kata sandi baru</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="konfirmasi_password">Konfirmasi kata sandi</label>
                        <input class="form-control" id="konfirmasi_password" name="konfirmasi_password" type="password" autocomplete="new-password" minlength="6" required>
                    </div>
                    <button class="btn btn-primary w-100 py-2 mt-2" type="submit">Simpan kata sandi baru</button>
                </form>
            <?php endif; ?>
            <p class="text-center mt-4 mb-0"><a class="small text-secondary text-decoration-none" href="login.php"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke login</a></p>
        </div>
    </main>
</body>
</html>
