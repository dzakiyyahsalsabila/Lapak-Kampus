<?php
require_once 'includes/app.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$stmt = $conn->prepare(
    'SELECT p.*, c.nama_kategori, u.nama AS penjual, u.no_whatsapp
     FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.user_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}
$gallery_images = product_gallery_images((int) $product['id']);
$product_photos = array_merge([['foto' => $product['foto']]], $gallery_images);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    verify_csrf();
    $user = require_login();
    if ((int) $product['user_id'] === $user['id']) {
        flash('warning', 'Kamu tidak dapat memasukkan produk sendiri ke keranjang.');
        header('Location: detail_produk.php?id=' . $id);
        exit;
    }
    $cart_stmt = $conn->prepare('SELECT id, jumlah FROM cart WHERE user_id = ? AND product_id = ? LIMIT 1');
    $cart_stmt->bind_param('ii', $user['id'], $id);
    $cart_stmt->execute();
    $cart_item = $cart_stmt->get_result()->fetch_assoc();
    if ($cart_item) {
        $update_stmt = $conn->prepare('UPDATE cart SET jumlah = jumlah + 1 WHERE id = ? AND user_id = ?');
        $update_stmt->bind_param('ii', $cart_item['id'], $user['id']);
        $update_stmt->execute();
    } else {
        $insert_stmt = $conn->prepare('INSERT INTO cart (user_id, product_id, jumlah) VALUES (?, ?, 1)');
        $insert_stmt->bind_param('ii', $user['id'], $id);
        $insert_stmt->execute();
    }
    flash('success', 'Produk berhasil ditambahkan ke keranjang.');
    header('Location: keranjang.php');
    exit;
}

$page_title = $product['nama_produk'];
require 'includes/header.php';
?>
<div class="mb-3"><a class="text-decoration-none small fw-bold text-primary" href="kategori.php"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke produk</a></div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="detail-gallery" data-product-gallery>
            <img class="detail-image" data-gallery-main src="<?= e(product_image($product_photos[0]['foto'], $product['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($product['nama_kategori'])) ?>'" alt="<?= e($product['nama_produk']) ?>">
            <span class="detail-photo-note"><i class="fa-regular fa-image me-1"></i> Foto <span data-gallery-counter>1/<?= count($product_photos) ?></span></span>
            <?php if (count($product_photos) > 1): ?>
                <div class="detail-gallery-thumbnails" aria-label="Galeri foto produk">
                    <?php foreach ($product_photos as $photo_index => $photo): ?>
                        <?php $photo_src = product_image($photo['foto'], $product['nama_kategori']); ?>
                        <button class="detail-gallery-thumbnail<?= $photo_index === 0 ? ' active' : '' ?>" type="button" data-gallery-image="<?= e($photo_src) ?>" data-gallery-alt="<?= e($product['nama_produk'] . ' - foto ' . ($photo_index + 1)) ?>" data-gallery-index="<?= $photo_index + 1 ?>" aria-label="Tampilkan foto <?= $photo_index + 1 ?>" aria-pressed="<?= $photo_index === 0 ? 'true' : 'false' ?>">
                            <img src="<?= e($photo_src) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="content-card h-100">
            <span class="badge text-bg-light border"><?= e($product['nama_kategori']) ?></span>
            <h1 class="h3 fw-bold mt-3"><?= e($product['nama_produk']) ?></h1>
            <div class="product-price fs-4"><?= rupiah($product['harga']) ?></div>
            <span class="product-condition mb-3"><?= e($product['kondisi']) ?> <span>· Tersedia</span></span>
            <div class="row g-3 border-top border-bottom py-3 my-3 small">
                <div class="col-6"><span class="text-secondary d-block mb-1">Kondisi</span><strong><?= e($product['kondisi']) ?></strong></div>
                <div class="col-6"><span class="text-secondary d-block mb-1">Penjual</span><strong><?= e($product['penjual']) ?></strong></div>
                <div class="col-6"><span class="text-secondary d-block mb-1">Lokasi</span><strong>Lingkungan kampus</strong></div>
                <div class="col-6"><span class="text-secondary d-block mb-1">Diposting</span><strong><?= e(date('d M Y', strtotime($product['created_at']))) ?></strong></div>
            </div>
            <h2 class="h6 fw-bold">Deskripsi</h2>
            <p class="text-secondary" style="white-space: pre-line"><?= e($product['deskripsi']) ?></p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <?php if (!empty($product['no_whatsapp'])): ?>
                    <a class="btn btn-wa" target="_blank" rel="noopener noreferrer" href="<?= e(wa_link($product['no_whatsapp'], 'Halo ' . $product['penjual'] . ', saya tertarik dengan ' . $product['nama_produk'] . ' di LapakKampus.')) ?>"><i class="fa-brands fa-whatsapp me-1"></i> Chat via WhatsApp</a>
                <?php endif; ?>
                <?php if (!current_user() || (int) $product['user_id'] !== current_user()['id']): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="btn btn-primary" type="submit" name="add_to_cart"><i class="fa-solid fa-cart-plus me-1"></i> Tambah ke keranjang</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
