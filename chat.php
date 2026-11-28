<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Chat';
$active_page = 'chat';
$stmt = $conn->prepare(
    'SELECT p.id, p.nama_produk, p.harga, p.foto, c.nama_kategori,
            u.nama AS penjual, u.no_whatsapp, profile.foto AS foto_profil
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.user_id
     LEFT JOIN user_profile_photos profile ON profile.user_id = u.id
     WHERE p.user_id <> ? ORDER BY p.id DESC LIMIT 30'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$products = $stmt->get_result();
require 'includes/header.php';
?>
<div class="page-intro mb-4"><span class="eyebrow">Percakapan dengan penjual</span><h1 class="page-heading mt-1">Chat</h1><p>Pilih produk untuk menghubungi penjual secara langsung.</p></div>
<div class="chat-notice"><span><i class="fa-brands fa-whatsapp"></i></span><div><strong>Chat melalui WhatsApp</strong><small>Percakapan dibuka di WhatsApp dengan pesan produk yang sudah disiapkan.</small></div></div>
<?php if ($products->num_rows): ?>
    <div class="chat-grid">
        <?php while ($product = $products->fetch_assoc()): ?>
            <article class="chat-card">
                <?php if (!empty($product['foto_profil'])): ?>
                    <img class="chat-avatar-image" src="<?= e(product_image($product['foto_profil'])) ?>" alt="Foto <?= e($product['penjual']) ?>">
                <?php else: ?>
                    <span class="chat-avatar"><?= e(strtoupper(substr($product['penjual'], 0, 1))) ?></span>
                <?php endif; ?>
                <img class="chat-product-image" src="<?= e(product_image($product['foto'], $product['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($product['nama_kategori'])) ?>'" alt="<?= e($product['nama_produk']) ?>">
                <div class="chat-card-copy">
                    <strong><?= e($product['penjual']) ?></strong>
                    <small><?= e($product['nama_produk']) ?> · <?= rupiah($product['harga']) ?></small>
                </div>
                <a class="btn btn-wa btn-sm" target="_blank" rel="noopener noreferrer" href="<?= e(wa_link($product['no_whatsapp'], 'Halo ' . $product['penjual'] . ', saya tertarik dengan ' . $product['nama_produk'] . ' di LapakKampus.')) ?>"><i class="fa-brands fa-whatsapp me-1"></i> Chat</a>
            </article>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state"><i class="fa-brands fa-whatsapp d-block"></i><strong>Belum ada penjual untuk dihubungi</strong></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
