<?php
require_once 'includes/app.php';

$page_title = 'Kategori Produk';
$active_page = 'categories';
$category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0;
$query = trim((string) ($_GET['q'] ?? ''));
$sort = $_GET['sort'] ?? 'newest';
$sort_sql = [
    'newest' => 'p.id DESC',
    'price_asc' => 'p.harga ASC, p.id DESC',
    'price_desc' => 'p.harga DESC, p.id DESC',
][$sort] ?? 'p.id DESC';
$min_input = filter_input(INPUT_GET, 'min_price', FILTER_VALIDATE_INT);
$max_input = filter_input(INPUT_GET, 'max_price', FILTER_VALIDATE_INT);
$min_price = $min_input !== false && $min_input !== null && $min_input > 0 ? $min_input : 0;
$max_price = $max_input !== false && $max_input !== null && $max_input > 0 ? $max_input : 0;

$category_list_stmt = $conn->prepare('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori');
$category_list_stmt->execute();
$categories = $category_list_stmt->get_result();
$selected_name = 'Semua Produk';
if ($category_id > 0) {
    $category_stmt = $conn->prepare('SELECT nama_kategori FROM categories WHERE id = ?');
    $category_stmt->bind_param('i', $category_id);
    $category_stmt->execute();
    $category_row = $category_stmt->get_result()->fetch_assoc();
    if (!$category_row) {
        http_response_code(404);
        exit('Kategori tidak ditemukan.');
    }
    $selected_name = $category_row['nama_kategori'];
}

$sql = "SELECT p.id, p.nama_produk, p.harga, p.foto, p.kondisi, c.nama_kategori, u.nama AS penjual, u.no_whatsapp
        FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.user_id
        WHERE (? = 0 OR p.category_id = ?)
          AND (? = '' OR p.nama_produk LIKE ? OR p.deskripsi LIKE ?)
          AND (? = 0 OR p.harga >= ?)
          AND (? = 0 OR p.harga <= ?)
        ORDER BY " . $sort_sql;
$stmt = $conn->prepare($sql);
$search = '%' . $query . '%';
$min_value = (float) $min_price;
$max_value = (float) $max_price;
$stmt->bind_param('iisssdddd', $category_id, $category_id, $query, $search, $search, $min_value, $min_value, $max_value, $max_value);
$stmt->execute();
$products = $stmt->get_result();
$category_art = product_fallback_image($selected_name);

require 'includes/header.php';
?>
<section class="category-hero">
    <div class="category-hero-copy">
        <span class="eyebrow">Jelajahi lapak</span>
        <h1><?= e($selected_name) ?></h1>
        <p>Barang pilihan mahasiswa, dengan harga yang bersahabat.</p>
        <?php if (current_user()): ?><a href="tambah_produk.php" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Jual barang</a><?php endif; ?>
    </div>
    <img src="<?= e($category_art) ?>" alt="Foto produk kategori <?= e($selected_name) ?>" onerror="this.onerror=null;this.src='assets/img/products/product-other.jpg'">
</section>

<nav class="filter-row category-filters" aria-label="Filter kategori">
    <?php
    $category_params = $_GET;
    unset($category_params['category_id']);
    $all_url = 'kategori.php' . ($category_params ? '?' . http_build_query($category_params) : '');
    ?>
    <a class="filter-pill <?= $category_id === 0 ? 'active' : '' ?>" href="<?= e($all_url) ?>">Semua</a>
    <?php while ($category = $categories->fetch_assoc()): ?>
        <?php $category_params['category_id'] = (int) $category['id']; ?>
        <a class="filter-pill <?= $category_id === (int) $category['id'] ? 'active' : '' ?>" href="kategori.php?<?= e(http_build_query($category_params)) ?>">
            <i class="fa-solid <?= e(category_icon($category['nama_kategori'])) ?> me-1"></i><?= e($category['nama_kategori']) ?>
        </a>
    <?php endwhile; ?>
</nav>

<form method="get" class="catalog-filter content-card">
    <?php if ($category_id): ?><input type="hidden" name="category_id" value="<?= $category_id ?>"><?php endif; ?>
    <div class="catalog-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="q" value="<?= e($query) ?>" placeholder="Cari nama atau deskripsi produk..." aria-label="Cari produk">
    </div>
    <div class="price-range">
        <label class="visually-hidden" for="min_price">Harga minimum</label>
        <input class="form-control" id="min_price" name="min_price" type="number" min="0" value="<?= $min_price ?: '' ?>" placeholder="Harga min.">
        <span>—</span>
        <label class="visually-hidden" for="max_price">Harga maksimum</label>
        <input class="form-control" id="max_price" name="max_price" type="number" min="0" value="<?= $max_price ?: '' ?>" placeholder="Harga maks.">
    </div>
    <label class="visually-hidden" for="sort">Urutkan produk</label>
    <select class="form-select sort-select" id="sort" name="sort">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga termurah</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga termahal</option>
    </select>
    <button class="btn btn-primary" type="submit">Terapkan</button>
</form>

<div class="section-heading catalog-heading">
    <h2>Produk <?= e($selected_name === 'Semua Produk' ? 'terbaru' : 'kategori ' . $selected_name) ?></h2>
    <span class="result-count"><?= (int) $products->num_rows ?> produk</span>
</div>
<?php if ($products->num_rows > 0): ?>
    <div class="product-grid">
        <?php while ($product = $products->fetch_assoc()): ?>
            <?php require 'includes/product_card.php'; ?>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-magnifying-glass d-block"></i><strong>Produk tidak ditemukan</strong><div class="mt-1">Coba kata kunci, rentang harga, atau kategori lain.</div></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
