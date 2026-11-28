<article class="product-card">
    <a href="detail_produk.php?id=<?= (int) $product['id'] ?>">
        <img class="product-photo" src="<?= e(product_image($product['foto'], $product['nama_kategori'] ?? null)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($product['nama_kategori'] ?? null)) ?>'" alt="<?= e($product['nama_produk']) ?>">
    </a>
    <div class="product-info">
        <span class="product-category"><?= e($product['nama_kategori'] ?? '') ?></span>
        <a class="product-name" href="detail_produk.php?id=<?= (int) $product['id'] ?>"><?= e($product['nama_produk']) ?></a>
        <div class="product-price"><?= rupiah($product['harga']) ?></div>
        <span class="product-condition"><?= e($product['kondisi'] ?? 'Bekas') ?> <span>· Tersedia</span></span>
        <div class="product-actions">
            <?php if (!empty($product['no_whatsapp'])): ?>
                <a class="btn btn-wa flex-fill" target="_blank" rel="noopener noreferrer" href="<?= e(wa_link($product['no_whatsapp'], 'Halo, saya tertarik dengan ' . $product['nama_produk'] . ' di LapakKampus.')) ?>"><i class="fa-brands fa-whatsapp me-1"></i> Chat WA</a>
            <?php endif; ?>
            <a class="btn btn-outline-primary" href="detail_produk.php?id=<?= (int) $product['id'] ?>">Detail</a>
        </div>
    </div>
</article>
