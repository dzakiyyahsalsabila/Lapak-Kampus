<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Produk Saya';
$active_page = 'my-products';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    verify_csrf();
    $delete_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    if (!$delete_id || $delete_id < 1) {
        flash('danger', 'Produk tidak valid.');
    } else {
        $find = $conn->prepare('SELECT id FROM products WHERE id = ? AND user_id = ?');
        $find->bind_param('ii', $delete_id, $user['id']);
        $find->execute();
        $owned = $find->get_result()->fetch_assoc();
        if (!$owned) {
            flash('danger', 'Produk tidak ditemukan atau bukan milik akun ini.');
        } else {
            $uploaded_filenames = product_image_filenames($delete_id);
            $delete = $conn->prepare('DELETE FROM products WHERE id = ? AND user_id = ?');
            $delete->bind_param('ii', $delete_id, $user['id']);
            $delete->execute();
            if ($delete->affected_rows === 1) {
                remove_product_image_files($uploaded_filenames);
                flash('success', 'Produk berhasil dihapus.');
            } else {
                flash('warning', 'Produk sudah tidak tersedia. Muat ulang daftar produk.');
            }
        }
    }
    header('Location: produk_saya.php');
    exit;
}

$stmt = $conn->prepare('SELECT p.*, c.nama_kategori FROM products p JOIN categories c ON c.id = p.category_id WHERE p.user_id = ? ORDER BY p.id DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$products = $stmt->get_result();
require 'includes/header.php';
?>
<div class="d-flex align-items-center justify-content-between gap-3 mb-4"><div><span class="eyebrow">Kelola jualanmu</span><h1 class="page-heading mt-1">Produk saya</h1></div><a class="btn btn-primary" href="tambah_produk.php"><i class="fa-solid fa-plus me-1"></i> Tambah produk</a></div>
<?php if ($products->num_rows): ?>
    <div class="product-grid">
        <?php while ($product = $products->fetch_assoc()): ?>
            <article class="product-card">
                <a href="detail_produk.php?id=<?= (int) $product['id'] ?>"><img class="product-photo" src="<?= e(product_image($product['foto'], $product['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($product['nama_kategori'])) ?>'" alt="<?= e($product['nama_produk']) ?>"></a>
                <div class="product-info">
                    <span class="product-category"><?= e($product['nama_kategori']) ?></span>
                    <a class="product-name" href="detail_produk.php?id=<?= (int) $product['id'] ?>"><?= e($product['nama_produk']) ?></a>
                    <div class="product-price"><?= rupiah($product['harga']) ?></div>
                    <span class="product-condition mb-3"><?= e($product['kondisi']) ?> <span>· Aktif</span></span>
                    <div class="d-flex gap-2 mt-auto">
                        <a class="btn btn-outline-primary flex-fill" href="edit_produk.php?id=<?= (int) $product['id'] ?>"><i class="fa-solid fa-pen-to-square me-1"></i>Edit</a>
                        <form method="post" data-confirm="Hapus produk ini? Tindakan ini tidak dapat dibatalkan.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <button class="btn btn-outline-danger" type="submit" name="delete_product"><i class="fa-solid fa-trash-can me-1"></i>Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-box-open d-block"></i><strong>Belum ada produk yang dijual</strong><div class="mt-1 mb-3">Tambahkan barang pertama yang ingin kamu jual.</div><a class="btn btn-primary" href="tambah_produk.php">Tambah produk</a></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
