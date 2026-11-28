<?php
$page_title = $page_title ?? 'LapakKampus';
$active_page = $active_page ?? '';
$logged_in_user = current_user();
$notice = take_flash();
$profile_photo = null;
if ($logged_in_user) {
    $photo_stmt = $conn->prepare('SELECT foto FROM user_profile_photos WHERE user_id = ? LIMIT 1');
    $photo_stmt->bind_param('i', $logged_in_user['id']);
    $photo_stmt->execute();
    $photo_row = $photo_stmt->get_result()->fetch_assoc();
    $profile_photo = $photo_row['foto'] ?? null;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | LapakKampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <div class="sidebar-backdrop" data-sidebar-close></div>
    <aside class="sidebar" id="appSidebar">
        <a class="brand" href="index.php"><span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span><span>Lapak<span>Kampus</span></span></a>
        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="side-nav">
            <a class="<?= $active_page === 'home' ? 'active' : '' ?>" href="index.php"><i class="fa-solid fa-house"></i> Beranda</a>
            <a class="<?= $active_page === 'categories' ? 'active' : '' ?>" href="kategori.php"><i class="fa-solid fa-border-all"></i> Kategori</a>
            <?php if ($logged_in_user && $logged_in_user['role'] === 'Admin'): ?>
                <a class="<?= $active_page === 'admin' ? 'active' : '' ?>" href="admin.php"><i class="fa-solid fa-gauge-high"></i> Dashboard admin</a>
            <?php endif; ?>
            <?php if ($logged_in_user): ?>
                <a class="<?= $active_page === 'my-products' ? 'active' : '' ?>" href="produk_saya.php"><i class="fa-solid fa-box-open"></i> Produk Saya</a>
                <a class="<?= $active_page === 'chat' ? 'active' : '' ?>" href="chat.php"><i class="fa-brands fa-whatsapp"></i> Chat</a>
                <a class="<?= $active_page === 'profile' ? 'active' : '' ?>" href="profil.php"><i class="fa-regular fa-user"></i> Profil</a>
            <?php else: ?>
                <a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Masuk</a>
            <?php endif; ?>
        </nav>
        <?php if ($logged_in_user): ?>
            <div class="sidebar-label sidebar-label-extra">AKUN</div>
            <nav class="side-nav">
                <a class="<?= $active_page === 'cart' ? 'active' : '' ?>" href="keranjang.php"><i class="fa-solid fa-cart-shopping"></i> Keranjang</a>
                <a class="<?= $active_page === 'orders' ? 'active' : '' ?>" href="riwayat_transaksi.php"><i class="fa-solid fa-receipt"></i> Riwayat transaksi</a>
                <a class="<?= $active_page === 'incoming-orders' ? 'active' : '' ?>" href="pesanan_masuk.php"><i class="fa-solid fa-boxes-stacked"></i> Pesanan masuk</a>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="side-nav-button" type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar</button>
                </form>
            </nav>
        <?php endif; ?>
        <div class="cod-card">
            <div class="cod-campus-visual">
                <img src="assets/img/campus-unp.jpg" alt="Gedung Rektorat Universitas Negeri Padang">
                <span class="cod-location-badge"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> UNP · Padang</span>
                <a class="cod-photo-credit" href="https://commons.wikimedia.org/wiki/File:Gedung_Rektorat_Universitas_Negeri_Padang.jpg" target="_blank" rel="noopener noreferrer" aria-label="Foto Gedung Rektorat UNP oleh Adhmi, lisensi Creative Commons Attribution Share Alike 4.0">Foto: Adhmi · CC BY-SA 4.0</a>
            </div>
            <strong>COD di Kampus</strong>
            <span>Transaksi aman, langsung bertemu.</span>
        </div>
        <div class="sidebar-foot">© <?= date('Y') ?> LapakKampus</div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <button type="button" class="menu-toggle" aria-label="Buka menu" data-sidebar-toggle><i class="fa-solid fa-bars"></i></button>
            <a class="topbar-brand" href="index.php" aria-label="LapakKampus"><i class="fa-solid fa-graduation-cap"></i><span>Lapak<span>Kampus</span></span></a>
            <form class="top-search" action="kategori.php" method="get" role="search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari barang..." aria-label="Cari barang">
                <button type="submit">Cari</button>
            </form>
            <div class="topbar-actions">
                <?php if ($logged_in_user): ?>
                    <a class="icon-action" href="riwayat_transaksi.php" aria-label="Notifikasi transaksi" title="Aktivitas transaksi"><i class="fa-regular fa-bell"></i></a>
                    <a class="icon-action" href="keranjang.php" aria-label="Keranjang"><i class="fa-solid fa-bag-shopping"></i></a>
                    <a class="user-chip" href="profil.php">
                        <?php if ($profile_photo): ?>
                            <img class="avatar-photo" src="<?= e(product_image($profile_photo)) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar"><?= e(strtoupper(substr($logged_in_user['nama'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="user-name"><?= e($logged_in_user['nama']) ?></span>
                    </a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm px-3" href="login.php">Masuk</a>
                <?php endif; ?>
            </div>
        </header>
        <section class="page-content">
            <?php if ($notice): ?>
                <div class="alert alert-<?= e($notice['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($notice['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
