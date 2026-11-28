<?php
require_once 'includes/app.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}

$notice = take_flash();
$legacy_demo_url = $_SESSION['demo_reset_url'] ?? '';
$legacy_demo_expiry = $_SESSION['demo_reset_expires_at'] ?? 0;
if (
    empty($_SESSION['demo_reset_token'])
    && is_string($legacy_demo_url)
    && is_int($legacy_demo_expiry)
    && $legacy_demo_expiry > time()
) {
    $legacy_query = [];
    parse_str((string) parse_url($legacy_demo_url, PHP_URL_QUERY), $legacy_query);
    $legacy_token = $legacy_query['token'] ?? '';
    if (is_string($legacy_token) && preg_match('/\A[a-f0-9]{64}\z/', $legacy_token) === 1) {
        $_SESSION['demo_reset_token'] = $legacy_token;
    }
}
unset($_SESSION['demo_reset_url'], $_SESSION['demo_reset_expires_at']);
$error = '';
$mail_from = trim((string) (getenv('MAIL_FROM') ?: ''));
$base_url = trim((string) (getenv('APP_BASE_URL') ?: 'http://localhost/lapakkampus'));
$remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
$is_loopback_request = in_array($remote_addr, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
$base_url_parts = parse_url($base_url);
$mail_configuration_error = '';
if (!function_exists('mail')) {
    $mail_configuration_error = 'Fungsi email PHP tidak tersedia di server.';
} elseif (!filter_var($mail_from, FILTER_VALIDATE_EMAIL)) {
    $mail_configuration_error = 'Layanan email belum siap. Atur MAIL_FROM dan SMTP server terlebih dahulu.';
} elseif (
    $base_url_parts === false
    || !isset($base_url_parts['scheme'], $base_url_parts['host'])
    || !in_array(strtolower($base_url_parts['scheme']), ['http', 'https'], true)
) {
    $mail_configuration_error = 'APP_BASE_URL belum diatur dengan alamat website yang valid.';
}
$local_demo_mode = $mail_configuration_error !== '' && $is_loopback_request;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $raw_email = $_POST['email'] ?? '';
    $email = is_string($raw_email) ? trim($raw_email) : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email yang valid.';
    } elseif ($mail_configuration_error !== '' && !$local_demo_mode) {
        $error = 'Permintaan reset tidak dapat diproses saat ini. Silakan coba lagi nanti.';
    } else {
        $account = null;
        $token = '';
        $token_hash = '';
        $should_send = false;
        $has_recent_token = false;
        $conn->begin_transaction();
        try {
            $account_stmt = $conn->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1 FOR UPDATE');
            $account_stmt->bind_param('s', $email);
            $account_stmt->execute();
            $account = $account_stmt->get_result()->fetch_assoc();

            if ($account) {
                $recent_stmt = $conn->prepare(
                    'SELECT id FROM password_reset_tokens
                     WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                     LIMIT 1'
                );
                $recent_stmt->bind_param('i', $account['id']);
                $recent_stmt->execute();

                $has_recent_token = (bool) $recent_stmt->get_result()->fetch_assoc();
                if (!$has_recent_token) {
                    $token = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $token);
                    $delete_old = $conn->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                    $delete_old->bind_param('i', $account['id']);
                    $delete_old->execute();

                    $insert_token = $conn->prepare(
                        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
                    );
                    $insert_token->bind_param('is', $account['id'], $token_hash);
                    $insert_token->execute();
                    $should_send = true;
                }
            }
            $conn->commit();
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }

        if ($should_send) {
            if ($local_demo_mode) {
                $_SESSION['demo_reset_token'] = $token;
                header('Location: reset_password.php');
                exit;
            }

            $reset_url = rtrim($base_url, '/') . '/reset_password.php?token=' . rawurlencode($token);
            $subject = 'Reset kata sandi LapakKampus';
            $message = "Kami menerima permintaan untuk mengatur ulang kata sandi akun LapakKampus Anda.\n\n"
                . "Buka tautan berikut dalam 30 menit untuk membuat kata sandi baru:\n"
                . $reset_url . "\n\n"
                . "Tautan hanya dapat digunakan satu kali. Jika Anda tidak meminta reset, abaikan email ini.";
            $headers = "From: LapakKampus <{$mail_from}>\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "X-Mailer: PHP/" . phpversion();

            if (!mail($account['email'], $subject, $message, $headers)) {
                $remove_token = $conn->prepare('DELETE FROM password_reset_tokens WHERE token_hash = ?');
                $remove_token->bind_param('s', $token_hash);
                $remove_token->execute();
                $error = 'Tautan reset tidak dapat dikirim saat ini. Silakan coba lagi nanti.';
            } else {
                flash('success', 'Jika email terdaftar, tautan reset akan dikirim. Periksa kotak masuk dan folder spam.');
                header('Location: lupa_password.php');
                exit;
            }
        } else {
            if ($local_demo_mode && $account && $has_recent_token) {
                $demo_token = $_SESSION['demo_reset_token'] ?? '';
                if (is_string($demo_token) && preg_match('/\A[a-f0-9]{64}\z/', $demo_token) === 1) {
                    $existing_hash = hash('sha256', $demo_token);
                    $existing_stmt = $conn->prepare(
                        'SELECT id FROM password_reset_tokens
                         WHERE user_id = ? AND token_hash = ? AND expires_at > NOW()
                         LIMIT 1'
                    );
                    $existing_stmt->bind_param('is', $account['id'], $existing_hash);
                    $existing_stmt->execute();
                    if ($existing_stmt->get_result()->fetch_assoc()) {
                        header('Location: reset_password.php');
                        exit;
                    }
                }
            }

            $success_message = $local_demo_mode
                ? 'Jika email cocok dengan akun, permintaan reset akan diproses.'
                : 'Jika email terdaftar, tautan reset akan dikirim. Periksa kotak masuk dan folder spam.';
            flash('success', $success_message);
            header('Location: lupa_password.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi | LapakKampus</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page">
    <main class="auth-form-side" style="width:100%; min-height:100vh">
        <div class="auth-form">
            <a class="brand mb-4" href="index.php"><span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span><span>Lapak<span>Kampus</span></span></a>
            <h2>Lupa kata sandi?</h2>
            <p class="text-secondary mb-4">Masukkan email akun yang terdaftar untuk melanjutkan pengaturan ulang kata sandi.</p>
            <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email akun</label>
                    <input class="form-control" id="email" name="email" type="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>
                <button class="btn btn-primary w-100 py-2 mt-2" type="submit">Kirim tautan reset</button>
            </form>
            <p class="text-center mt-4 mb-0"><a class="small text-secondary text-decoration-none" href="login.php"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke login</a></p>
        </div>
    </main>
</body>
</html>
