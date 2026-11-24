<?php
require_once 'koneksi.php';

$active_page = (isset($_GET['view']) &&$_GET['view'] === 'kategori') || isset($_GET['cat']) ? 'kategori' : 'beranda';$cat_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$q = trim($_GET['q'] ?? '');

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");

$sql = "SELECT p.*, c.nama_kategori, u.nama AS penjual, u.no_wa
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN users u ON p.user_id = u.id
        WHERE 1=1";

if ($cat_id > 0) {$sql .= " AND p.category_id = $cat_id";
}
if ($q !== '') {
    $q_safe = mysqli_real_escape_string($conn, $q);$sql .= " AND (p.nama_produk LIKE '%$q_safe%' OR p.deskripsi LIKE '%$q_safe\%' OR c.nama_kategori LIKE '\%$q_safe%')";
}
$sql .= " ORDER BY p.id DESC";
$products = mysqli_query($conn,$sql);

include 'layout_header.php';
?>

<?php if ($active_page === 'beranda' &&$q === ''): ?>
<div class="hero-banner mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h2 class="fw-bold text-primary mb-1">Lapak<span class="text-info">Kampus</span></h2>
        <p class="fs-5 fw-semibold mb-1">Marketplace Barang Bekas Mahasiswa</p>
        <span class="badge bg-primary px-3 py-2 rounded-pill">Jual • Beli • Hemat!</span>
    </div>
    <div class="d-flex gap-2">
        <a href="tambah_produk.php" class="btn btn-primary fw-semibold">
            <i class="fa-solid fa-plus me-1"></i> Jual Barang
        </a>
        <a href="index.php?view=kategori" class="btn btn-outline-primary fw-semibold bg-white">
            Jelajahi Kategori
        </a>
    </div>
</div>
<?php endif; ?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h5 class="fw-bold mb-0">
        <?= $cat_id > 0 ? 'Kategori Produk' : ($q !== '' ? 'Hasil Pencarian: "' . htmlspecialchars($q) . '"' : 'Kategori') ?>
    </h5>
    <a href="index.php" class="text-decoration-none small fw-semibold">Lihat Semua →</a>
</div>

<div class="row g-2 mb-4">
    <div class="col-4 col-md-2">
        <a href="index.php?view=kategori" class="category-card <?= $cat_id === 0 ? 'active' : '' ?>">
            <i class="fa-solid fa-layer-group fa-lg mb-2 text-primary"></i>
            <div class="small fw-semibold">Semua</div>
        </a>
    </div>
    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
    <div class="col-4 col-md-2">
        <a href="index.php?cat=<?= $cat['id'] ?>" class="category-card <?= $cat_id === (int)$cat['id'] ? 'active' : '' ?>">
            <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> fa-lg mb-2 text-primary"></i>
            <div class="small fw-semibold"><?= htmlspecialchars($cat['nama_kategori']) ?></div>
        </a>
    </div>
    <?php endwhile; ?>
</div>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h5 class="fw-bold mb-0"><?= $cat_id > 0 ? 'Daftar Produk' : 'Produk Terbaru' ?></h5>
    <a href="index.php" class="text-decoration-none small fw-semibold">Lihat Semua →</a>
</div>

<div class="row g-3">
    <?php if (mysqli_num_rows($products) === 0): ?>
        <div class="col-12">
            <div class="alert alert-info">Belum ada produk yang cocok dengan filter atau pencarian ini.</div>
        </div>
    <?php endif; ?>

    <?php while ($p = mysqli_fetch_assoc($products)):$img_path = (!empty($p['gambar']) && file_exists("uploads/" . $p['gambar']))
            ? "uploads/" . htmlspecialchars($p['gambar'])
            : "https://via.placeholder.com/400x250?text=LapakKampus";
        $wa_msg = urlencode("Halo " . $p['penjual'] . ", saya tertarik dengan produk *" . $p['nama_produk'] . "* di LapakKampus.");
    ?>
    <div class="col-sm-6 col-lg-3">
        <div class="product-card">
            <img src="<?= $img_path ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
            <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between">
                <div>
                    <div class="fw-bold text-truncate"><?= htmlspecialchars($p['nama_produk']) ?></div>
                    <div class="product-price mb-3"><?= rupiah($p['harga']) ?></div>
                </div>
                <div class="d-flex gap-2">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_wa']) ?>?text=<?=$wa_msg ?>" target="_blank" class="btn btn-wa flex-fill">
                        <i class="fa-brands fa-whatsapp"></i> Chat WA
                    </a>
                    <a href="detail_produk.php?id=<?= $p['id'] ?>" class="btn btn-outline-primary btn-sm d-flex align-items-center px-2">
                        Detail →
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php include 'layout_footer.php'; ?>