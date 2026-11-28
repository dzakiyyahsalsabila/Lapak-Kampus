<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Keranjang';
$active_page = 'cart';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['remove_item'])) {
        $cart_id = filter_var($_POST['remove_item'], FILTER_VALIDATE_INT);
        if ($cart_id) {
            $delete = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
            $delete->bind_param('ii', $cart_id, $user['id']);
            $delete->execute();
            flash('success', 'Produk dihapus dari keranjang.');
        }
    } elseif (isset($_POST['update_cart'])) {
        $quantities = $_POST['jumlah'] ?? [];
        if (!is_array($quantities)) {
            flash('danger', 'Jumlah produk tidak valid.');
        } else {
            $validated = [];
            foreach ($quantities as $cart_id => $quantity) {
                $cart_id = filter_var($cart_id, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                if (!$cart_id || !$quantity || $quantity < 1 || $quantity > 99) {
                    $validated = [];
                    break;
                }
                $validated[] = [$cart_id, $quantity];
            }
            if (!$validated && $quantities) {
                flash('danger', 'Jumlah produk harus antara 1 dan 99.');
            } else {
                $update = $conn->prepare('UPDATE cart SET jumlah = ? WHERE id = ? AND user_id = ?');
                foreach ($validated as [$cart_id, $quantity]) {
                    $update->bind_param('iii', $quantity, $cart_id, $user['id']);
                    $update->execute();
                }
                flash('success', 'Keranjang berhasil diperbarui.');
            }
        }
    }
    header('Location: keranjang.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT c.id AS cart_id, c.jumlah, p.id, p.nama_produk, p.harga, p.foto, p.kondisi, cat.nama_kategori, u.nama AS penjual
     FROM cart c JOIN products p ON p.id = c.product_id JOIN users u ON u.id = p.user_id
     JOIN categories cat ON cat.id = p.category_id
     WHERE c.user_id = ? ORDER BY c.id DESC'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$items = $stmt->get_result();
$rows = [];
$total = 0;
while ($row = $items->fetch_assoc()) {
    $row['subtotal'] = (float) $row['harga'] * (int) $row['jumlah'];
    $total += $row['subtotal'];
    $rows[] = $row;
}
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Belanja pilihanmu</span><h1 class="page-heading mt-1">Keranjang belanja</h1></div>
<?php if ($rows): ?>
    <form method="post" class="content-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th><label class="d-inline-flex align-items-center gap-2 text-nowrap"><input class="form-check-input" type="checkbox" data-cart-select-all aria-label="Pilih semua barang">Semua</label></th><th>Produk</th><th>Harga</th><th style="width:120px">Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $item): ?>
                    <tr>
                        <td><input class="form-check-input" type="checkbox" name="selected_cart_ids[]" value="<?= (int) $item['cart_id'] ?>" data-cart-selection data-cart-subtotal="<?= e((string) $item['subtotal']) ?>" checked aria-label="Pilih <?= e($item['nama_produk']) ?> untuk checkout"></td>
                        <td><div class="cart-product"><img src="<?= e(product_image($item['foto'], $item['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($item['nama_kategori'])) ?>'" alt="<?= e($item['nama_produk']) ?>"><div><a class="fw-bold text-decoration-none" href="detail_produk.php?id=<?= (int) $item['id'] ?>"><?= e($item['nama_produk']) ?></a><small class="d-block text-secondary"><?= e($item['kondisi']) ?> · <?= e($item['penjual']) ?></small></div></div></td>
                        <td><?= rupiah($item['harga']) ?></td>
                        <td><div class="quantity-stepper"><button type="button" aria-label="Kurangi jumlah" data-quantity-step="-1">−</button><input class="form-control form-control-sm" type="number" name="jumlah[<?= (int) $item['cart_id'] ?>]" min="1" max="99" value="<?= (int) $item['jumlah'] ?>" aria-label="Jumlah <?= e($item['nama_produk']) ?>"><button type="button" aria-label="Tambah jumlah" data-quantity-step="1">+</button></div></td>
                        <td class="fw-bold"><?= rupiah($item['subtotal']) ?></td>
                        <td><button class="btn btn-sm btn-outline-danger" type="submit" name="remove_item" value="<?= (int) $item['cart_id'] ?>" formnovalidate><i class="fa-solid fa-trash-can me-1"></i>Hapus</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-top pt-3 mt-2">
            <div class="d-flex gap-2"><a class="btn btn-light border" href="kategori.php">Lanjut belanja</a><button class="btn btn-outline-primary" type="submit" name="update_cart" value="1"><i class="fa-solid fa-arrows-rotate me-1"></i>Simpan jumlah</button></div>
            <div class="text-end"><span class="text-secondary small d-block">Total pilihan (<span data-cart-selected-count><?= count($rows) ?></span> barang)</span><strong class="fs-5 text-primary" data-cart-selected-total><?= rupiah($total) ?></strong><button class="btn btn-primary ms-3" type="submit" name="checkout_selection" value="1" formaction="checkout.php" formmethod="post" data-cart-checkout>Checkout</button></div>
        </div>
    </form>
<?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-cart-shopping d-block"></i><strong>Keranjangmu masih kosong</strong><div class="mt-1 mb-3">Temukan barang menarik dari teman kampusmu.</div><a class="btn btn-primary" href="kategori.php">Mulai belanja</a></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
