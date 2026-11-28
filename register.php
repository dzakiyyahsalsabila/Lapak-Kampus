<?php
require_once 'includes/app.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}
$notice = take_flash();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['nama'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $nim = trim((string) ($_POST['nim'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $whatsapp = trim((string) ($_POST['no_whatsapp'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['konfirmasi_password'] ?? '');
    if ($name === '' || strlen($name) > 100 || !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username) || $nim === '' || strlen($nim) > 30 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || !preg_match('/^\+?[0-9\s()-]{8,20}$/', $whatsapp)) {
        $error = 'Periksa nama, username (3-30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung), NIM, email, dan nomor WhatsApp.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi harus memiliki minimal 6 karakter.';
    } elseif ($password !== $confirmation) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ? OR nim = ? LIMIT 1');
        $check->bind_param('sss', $username, $email, $nim);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $error = 'Username, email, atau NIM sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Mahasiswa';
            $insert = $conn->prepare('INSERT INTO users (nama, username, nim, email, password, no_whatsapp, role) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $insert->bind_param('sssssss', $name, $username, $nim, $email, $hash, $whatsapp, $role);
            try {
                $insert->execute();
                flash('success', 'Pendaftaran berhasil. Silakan masuk dengan akunmu.');
                header('Location: login.php');
                exit;
            } catch (mysqli_sql_exception $exception) {
                if ($exception->getCode() === 1062) {
                    $error = 'Username, email, atau NIM sudah terdaftar.';
                } else {
                    throw $exception;
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | LapakKampus</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-art"><div class="auth-art-inner">
        <a class="brand" href="index.php"><span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span><span>Lapak<span>Kampus</span></span></a>
        <div class="auth-product-showcase" aria-label="Pilihan barang mahasiswa">
            <figure class="auth-product-card auth-product-card-feature">
                <img src="assets/img/products/hero-laptop.jpg" alt="Laptop untuk belajar dan mengerjakan tugas">
                <figcaption><i class="fa-solid fa-laptop me-2"></i>Teman produktif untuk kuliah</figcaption>
            </figure>
            <figure class="auth-product-card">
                <img src="assets/img/products/book-programming.jpg" alt="Buku pemrograman bekas">
                <figcaption><i class="fa-solid fa-book-open me-2"></i>Buku</figcaption>
            </figure>
            <figure class="auth-product-card">
                <img src="assets/img/products/jacket-campus.jpg" alt="Jaket kampus">
                <figcaption><i class="fa-solid fa-shirt me-2"></i>Fashion</figcaption>
            </figure>
            <figure class="auth-product-card">
                <img src="assets/img/products/fan-standing.jpg" alt="Kipas angin untuk kamar kos">
                <figcaption><i class="fa-solid fa-fan me-2"></i>Kebutuhan kos</figcaption>
            </figure>
            <figure class="auth-product-card">
                <img src="assets/img/products/keyboard-electronic.jpg" alt="Keyboard untuk belajar dan bekerja">
                <figcaption><i class="fa-solid fa-keyboard me-2"></i>Elektronik</figcaption>
            </figure>
        </div>
        <h1>Mulai jual dan temukan barang di kampusmu</h1>
        <p>Satu akun untuk berbelanja dan berjualan dengan mudah.</p>
        <div class="auth-benefits">
            <span><i class="fa-solid fa-location-dot"></i> COD di Kampus</span>
            <span><i class="fa-solid fa-tag"></i> Harga Mahasiswa</span>
            <span><i class="fa-solid fa-comments"></i> Chat Langsung Penjual</span>
        </div>
    </div></div>
    <div class="auth-form-side"><div class="auth-form">
        <h2>Buat akun</h2><p class="text-secondary mb-4">Daftar sebagai mahasiswa LapakKampus.</p>
        <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label" for="nama">Nama lengkap</label><input class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($_POST['nama'] ?? '') ?>" autocomplete="name" required></div>
            <div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" maxlength="30" minlength="3" pattern="[A-Za-z0-9._-]{3,30}" value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username" placeholder="Contoh: namakamu" aria-describedby="username-help" required><div class="form-text" id="username-help">3-30 karakter: huruf, angka, titik, _ atau -.</div></div>
            <div class="mb-3"><label class="form-label" for="nim">NIM</label><input class="form-control" id="nim" name="nim" maxlength="30" value="<?= e($_POST['nim'] ?? '') ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="100" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required></div>
            <div class="mb-3"><label class="form-label" for="no_whatsapp">Nomor WhatsApp</label><input class="form-control" id="no_whatsapp" name="no_whatsapp" type="tel" value="<?= e($_POST['no_whatsapp'] ?? '') ?>" placeholder="08xxxxxxxxxx" required></div>
            <div class="mb-3"><label class="form-label" for="password">Kata sandi (minimal 6 karakter)</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="6" required></div>
            <div class="mb-3"><label class="form-label" for="konfirmasi_password">Konfirmasi kata sandi</label><input class="form-control" id="konfirmasi_password" name="konfirmasi_password" type="password" autocomplete="new-password" minlength="6" required></div>
            <button class="btn btn-primary w-100 py-2 mt-2" type="submit">Daftar</button>
        </form>
        <p class="text-center text-secondary small mt-4 mb-0">Sudah punya akun? <a class="form-text-link" href="login.php">Masuk di sini</a></p>
    </div></div>
    <script src="assets/js/script.js"></script>
</body>
</html>
