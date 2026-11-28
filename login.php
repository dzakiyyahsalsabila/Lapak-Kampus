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
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = $conn->prepare('SELECT id, nama, username, nim, email, password, role FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    if ($account && password_verify($password, $account['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $account['id'];
        $_SESSION['nama'] = $account['nama'];
        $_SESSION['username'] = $account['username'];
        $_SESSION['nim'] = $account['nim'];
        $_SESSION['email'] = $account['email'];
        $_SESSION['role'] = $account['role'];
        flash('success', 'Selamat datang kembali, ' . $account['nama'] . '!');
        header('Location: index.php');
        exit;
    }
    $error = 'Username atau kata sandi tidak sesuai.';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | LapakKampus</title>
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
        <h1>Temukan kebutuhan kampus, dari teman sekampus</h1>
        <p>Jual beli praktis, hemat, dan lebih dekat dengan komunitasmu.</p>
        <div class="auth-benefits">
            <span><i class="fa-solid fa-location-dot"></i> COD di Kampus</span>
            <span><i class="fa-solid fa-tag"></i> Harga Mahasiswa</span>
            <span><i class="fa-solid fa-comments"></i> Chat Langsung Penjual</span>
        </div>
    </div></div>
    <div class="auth-form-side"><div class="auth-form">
        <h2>Selamat datang!</h2><p class="text-secondary mb-4">Masuk untuk melanjutkan ke LapakKampus.</p>
        <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" placeholder="Masukkan username" required></div>
            <div class="mb-3"><label class="form-label" for="password">Kata sandi</label>
                <div class="input-group"><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required><button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Tampilkan kata sandi"><i class="fa-regular fa-eye"></i></button></div>
            </div>
            <div class="text-end mb-3"><a class="small form-text-link" href="lupa_password.php">Lupa kata sandi?</a></div>
            <button class="btn btn-primary w-100 py-2 mt-2" type="submit">Masuk</button>
        </form>
        <p class="text-center text-secondary small mt-4 mb-0">Belum punya akun? <a class="form-text-link" href="register.php">Daftar sekarang</a></p>
        <p class="text-center mt-4"><a class="small text-secondary text-decoration-none" href="index.php"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke beranda</a></p>
    </div></div>
    <script src="assets/js/script.js"></script>
</body>
</html>
