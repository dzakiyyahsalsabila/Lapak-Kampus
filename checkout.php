<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Checkout';
$active_page = 'cart';
$payment_methods = [
    'COD Kampus' => 'COD · Bayar di Kampus',
    'QRIS' => 'QRIS · Yoga',
    'DANA' => 'DANA · Yona',
];
$payment_icons = [
    'COD Kampus' => 'fa-location-dot',
    'QRIS' => 'fa-qrcode',
    'DANA' => 'fa-wallet',
];
$error = '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!isset($_POST['checkout_selection']) && !isset($_POST['place_order']))) {
    flash('info', 'Pilih barang dari keranjang sebelum checkout.');
    header('Location: keranjang.php');
    exit;
}

verify_csrf();
$raw_selected_ids = $_POST['selected_cart_ids'] ?? null;
$selected_cart_ids = [];
if (is_array($raw_selected_ids)) {
    foreach ($raw_selected_ids as $raw_id) {
        $cart_id = is_scalar($raw_id) ? filter_var($raw_id, FILTER_VALIDATE_INT) : false;
        if (!$cart_id || $cart_id < 1 || isset($selected_cart_ids[$cart_id])) {
            $selected_cart_ids = [];
            break;
        }
        $selected_cart_ids[$cart_id] = (int) $cart_id;
    }
}
$selected_cart_ids = array_values($selected_cart_ids);
if (!$selected_cart_ids) {
    flash('warning', 'Pilih minimal satu barang yang ingin di-checkout.');
    header('Location: keranjang.php');
    exit;
}

$fetch_selected_items = static function (bool $for_update = false) use ($conn, $user, $selected_cart_ids): array {
    $placeholders = implode(',', array_fill(0, count($selected_cart_ids), '?'));
    $sql = 'SELECT c.id AS cart_id, c.product_id, c.jumlah, p.nama_produk, p.harga, p.foto, p.kondisi, p.user_id,
                   seller.username AS seller_username, cat.nama_kategori
            FROM cart c
            JOIN products p ON p.id = c.product_id
            JOIN users seller ON seller.id = p.user_id
            JOIN categories cat ON cat.id = p.category_id
            WHERE c.user_id = ? AND c.id IN (' . $placeholders . ')
            ORDER BY c.id';
    if ($for_update) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $conn->prepare($sql);
    $bind_types = str_repeat('i', count($selected_cart_ids) + 1);
    $bind_values = array_merge([$user['id']], $selected_cart_ids);
    $bind_arguments = [$bind_types];
    foreach ($bind_values as $index => $value) {
        $bind_arguments[] = &$bind_values[$index];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_arguments);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
};

$items = $fetch_selected_items();
if (count($items) !== count($selected_cart_ids)) {
    flash('warning', 'Sebagian barang pilihan sudah tidak ada di keranjang. Silakan pilih ulang.');
    header('Location: keranjang.php');
    exit;
}

$total = 0;
foreach ($items as &$item) {
    $item['subtotal'] = (float) $item['harga'] * (int) $item['jumlah'];
    $total += $item['subtotal'];
}
unset($item);
$single_seller = count($items) > 0;
$seller_username = null;
foreach ($items as $item) {
    $item_seller = strtolower((string) $item['seller_username']);
    if ($seller_username === null) {
        $seller_username = $item_seller;
    } elseif ($seller_username !== $item_seller) {
        $single_seller = false;
    }
}
$qr_payment_method = null;
if ($single_seller && $seller_username === 'yoga') {
    $qr_payment_method = 'QRIS';
} elseif ($single_seller && $seller_username === 'yona') {
    $qr_payment_method = 'DANA';
}
$available_payment_methods = ['COD Kampus' => $payment_methods['COD Kampus']];
if ($qr_payment_method !== null) {
    $available_payment_methods[$qr_payment_method] = $payment_methods[$qr_payment_method];
}

if (isset($_POST['place_order'])) {
    $method = (string) ($_POST['metode_pembayaran'] ?? '');
    if ($method !== 'COD Kampus' && $method !== $qr_payment_method) {
        $error = 'Metode pembayaran QR hanya tersedia untuk produk yang dijual oleh Yoga atau Yona secara terpisah.';
    } elseif (!isset($available_payment_methods[$method])) {
        $error = 'Pilih metode pembayaran yang tersedia.';
    } else {
        $conn->begin_transaction();
        try {
            $locked_items = $fetch_selected_items(true);
            if (count($locked_items) !== count($selected_cart_ids)) {
                throw new RuntimeException('Sebagian barang pilihan sudah tidak tersedia. Silakan pilih ulang.');
            }
            $order_total = 0;
            $locked_seller_username = null;
            $locked_items_have_one_seller = true;
            foreach ($locked_items as $locked_item) {
                if ((int) $locked_item['user_id'] === $user['id']) {
                    throw new RuntimeException('Keranjang tidak boleh berisi produk milik akun sendiri.');
                }
                $item_seller = strtolower((string) $locked_item['seller_username']);
                if ($locked_seller_username === null) {
                    $locked_seller_username = $item_seller;
                } elseif ($locked_seller_username !== $item_seller) {
                    $locked_items_have_one_seller = false;
                }
                $order_total += (float) $locked_item['harga'] * (int) $locked_item['jumlah'];
            }
            $locked_qr_method = null;
            if ($locked_items_have_one_seller && $locked_seller_username === 'yoga') {
                $locked_qr_method = 'QRIS';
            } elseif ($locked_items_have_one_seller && $locked_seller_username === 'yona') {
                $locked_qr_method = 'DANA';
            }
            if ($method !== 'COD Kampus' && $method !== $locked_qr_method) {
                throw new RuntimeException('Metode pembayaran QR tidak sesuai dengan penjual barang yang dipilih.');
            }
            $status = $method === 'COD Kampus' ? 'Menunggu Konfirmasi' : 'Menunggu Pembayaran';
            $order = $conn->prepare('INSERT INTO orders (user_id, metode_pembayaran, total_harga, status_pesanan) VALUES (?, ?, ?, ?)');
            $order->bind_param('isds', $user['id'], $method, $order_total, $status);
            $order->execute();
            $order_id = $conn->insert_id;
            $detail = $conn->prepare('INSERT INTO order_items (order_id, product_id, nama_produk, jumlah, harga) VALUES (?, ?, ?, ?, ?)');
            foreach ($locked_items as $locked_item) {
                $product_id = (int) $locked_item['product_id'];
                $quantity = (int) $locked_item['jumlah'];
                $price = (float) $locked_item['harga'];
                $detail->bind_param('iisid', $order_id, $product_id, $locked_item['nama_produk'], $quantity, $price);
                $detail->execute();
            }
            $remove_selected = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
            foreach ($selected_cart_ids as $cart_id) {
                $remove_selected->bind_param('ii', $cart_id, $user['id']);
                $remove_selected->execute();
                if ($remove_selected->affected_rows !== 1) {
                    throw new RuntimeException('Barang pilihan berubah. Silakan periksa kembali keranjangmu.');
                }
            }
            $conn->commit();
            header('Location: pembayaran_berhasil.php?id=' . $order_id);
            exit;
        } catch (RuntimeException $exception) {
            $conn->rollback();
            $error = $exception->getMessage();
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
    }
}
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Satu langkah lagi</span><h1 class="page-heading mt-1">Checkout</h1></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="row g-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php foreach ($selected_cart_ids as $cart_id): ?>
        <input type="hidden" name="selected_cart_ids[]" value="<?= (int) $cart_id ?>">
    <?php endforeach; ?>
    <div class="col-lg-7">
        <div class="content-card">
            <h2 class="h6 fw-bold mb-3">Pilih metode pembayaran</h2>
            <?php foreach ($available_payment_methods as $method => $label): ?>
                <label class="payment-option" data-payment-option>
                    <input class="form-check-input" type="radio" name="metode_pembayaran" value="<?= e($method) ?>" <?= ($_POST['metode_pembayaran'] ?? '') === $method ? 'checked' : '' ?> required>
                    <span class="payment-mark <?= $method === 'COD Kampus' ? 'payment-mark-green' : '' ?>"><i class="fa-solid <?= e($payment_icons[$method]) ?>"></i></span>
                    <span class="payment-copy"><strong><?= e($label) ?></strong><small><?= $method === 'COD Kampus'
                        ? 'Bayar langsung saat bertemu penjual di kampus.'
                        : ($method === 'QRIS' ? 'Bayar dengan QRIS milik Yoga.' : 'Bayar melalui aplikasi DANA milik Yona.') ?></small></span>
                    <i class="fa-solid fa-circle-check payment-selected"></i>
                </label>
            <?php endforeach; ?>
            <?php if ($qr_payment_method === null): ?>
                <div class="alert alert-info mt-3 mb-0">Pembayaran QR hanya tersedia jika semua barang berasal dari akun Yoga atau Yona. Untuk keranjang campuran atau penjual lain, pilih COD atau pisahkan checkout.</div>
            <?php endif; ?>
            <?php if ($qr_payment_method !== null): ?>
                <?php
                $qr_image = $qr_payment_method === 'QRIS' ? 'assets/img/qris-yoga.jpeg' : 'assets/img/dana-yona.jpeg';
                $qr_title = $qr_payment_method === 'QRIS' ? 'QRIS Yoga' : 'QR DANA Yona';
                $qr_instruction = $qr_payment_method === 'QRIS'
                    ? 'Pindai QRIS dengan aplikasi pembayaran dan masukkan total pembayaran '
                    : 'Pindai QR Profil ini melalui aplikasi DANA saja, lalu kirim total pembayaran ';
                ?>
                <div class="alert alert-light border mt-3 mb-0" data-qr-payment hidden>
                    <div class="d-flex align-items-center gap-3">
                        <img class="border rounded-3 bg-white p-2 flex-shrink-0" src="<?= e($qr_image) ?>" alt="<?= e($qr_title) ?>" style="width: 180px; height: auto">
                        <div><strong><?= e($qr_title) ?></strong><p class="mb-0"><?= e($qr_instruction) ?><?= rupiah($total) ?>. Status pesanan menunggu verifikasi pembayaran.</p></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="content-card">
            <h2 class="h6 fw-bold mb-3">Ringkasan pesanan</h2>
            <?php foreach ($items as $item): ?>
                <div class="checkout-item"><img src="<?= e(product_image($item['foto'], $item['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($item['nama_kategori'])) ?>'" alt="<?= e($item['nama_produk']) ?>"><div class="flex-grow-1"><strong class="small"><?= e($item['nama_produk']) ?></strong><small class="d-block text-secondary"><?= (int) $item['jumlah'] ?> × <?= rupiah($item['harga']) ?></small></div><strong class="small"><?= rupiah($item['subtotal']) ?></strong></div>
            <?php endforeach; ?>
            <div class="border-top pt-3 d-flex justify-content-between"><strong>Total pembayaran</strong><strong class="text-primary"><?= rupiah($total) ?></strong></div>
            <button class="btn btn-primary w-100 mt-3" type="submit" name="place_order" value="1">Buat pesanan</button>
            <a class="d-block text-center small text-decoration-none mt-3" href="keranjang.php">Kembali ke keranjang</a>
        </div>
    </div>
</form>
<?php require 'includes/footer.php'; ?>
