<?php
require_once 'includes/app.php';

$page_title = 'Beranda';
$active_page = 'home';
$category_stmt = $conn->prepare('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori');
$category_stmt->execute();
$categories = $category_stmt->get_result();
$stmt = $conn->prepare(
    'SELECT p.id, p.nama_produk, p.harga, p.foto, p.kondisi, c.nama_kategori, u.nama AS penjual, u.no_whatsapp
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.user_id
     ORDER BY p.id DESC LIMIT 8'
);
$stmt->execute();
$products = $stmt->get_result();

require 'includes/header.php';
?>
<section class="hero-banner">
    <div class="hero-copy">
        <span class="eyebrow">Marketplace barang bekas mahasiswa</span>
        <h1>LapakKampus</h1>
        <p>Jual, beli, hemat! Temukan kebutuhan kuliah dari teman sekampus.</p>
        <div class="hero-highlights">
            <span><i class="fa-solid fa-location-dot"></i> COD di Kampus</span>
            <span><i class="fa-solid fa-tags"></i> Harga mahasiswa</span>
            <span><i class="fa-solid fa-comments"></i> Chat langsung</span>
        </div>
        <a class="btn btn-primary px-4" href="kategori.php">Jelajahi barang <i class="fa-solid fa-arrow-right ms-2"></i></a>
        <a class="btn btn-outline-primary bg-white ms-2" href="<?= current_user() ? 'tambah_produk.php' : 'login.php' ?>">Jual barang</a>
    </div>
    <div class="hero-art"><img src="assets/img/products/hero-laptop.jpg" alt="Laptop di meja belajar mahasiswa"></div>
</section>

<div class="section-heading">
    <h2>Kategori pilihan</h2>
    <a href="kategori.php">Lihat semua <i class="fa-solid fa-arrow-right ms-1"></i></a>
</div>
<div class="category-grid">
    <?php while ($category = $categories->fetch_assoc()): ?>
        <a class="category-card" href="kategori.php?category_id=<?= (int) $category['id'] ?>">
            <span class="category-icon"><i class="fa-solid <?= e(category_icon($category['nama_kategori'])) ?>"></i></span>
            <span><?= e($category['nama_kategori']) ?></span>
        </a>
    <?php endwhile; ?>
</div>

<div class="section-heading">
    <h2>Produk terbaru</h2>
    <a href="kategori.php">Lihat semua <i class="fa-solid fa-arrow-right ms-1"></i></a>
</div>
<?php if ($products->num_rows > 0): ?>
    <div class="product-grid">
        <?php while ($product = $products->fetch_assoc()): ?>
            <?php require 'includes/product_card.php'; ?>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-box-open d-block"></i><strong>Belum ada produk</strong><div class="mt-1">Produk baru akan muncul di sini setelah mahasiswa mulai berjualan.</div></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
