<?php
require_once 'includes/app.php';
$user = require_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Transaksi tidak ditemukan.');
}
$stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $id, $user['id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order) {
    http_response_code(404);
    exit('Transaksi tidak ditemukan.');
}
$is_cod = $order['metode_pembayaran'] === 'COD Kampus';
$is_qr_payment_pending = in_array($order['metode_pembayaran'], ['QRIS', 'DANA'], true)
    && $order['status_pesanan'] === 'Menunggu Pembayaran';
$qr_seller_username = $order['metode_pembayaran'] === 'QRIS'
    ? 'yoga'
    : ($order['metode_pembayaran'] === 'DANA' ? 'yona' : '');
$qr_image = $order['metode_pembayaran'] === 'QRIS'
    ? 'assets/img/qris-yoga.jpeg'
    : 'assets/img/dana-yona.jpeg';
$qr_title = $order['metode_pembayaran'] === 'QRIS' ? 'QRIS Yoga' : 'QR DANA Yona';
$qr_instructions = $order['metode_pembayaran'] === 'QRIS'
    ? 'Pindai QRIS dengan aplikasi pembayaran dan masukkan nominal '
    : 'Pindai QR Profil melalui aplikasi DANA saja, lalu kirim nominal ';
$show_seller_qr = false;
if ($is_qr_payment_pending) {
    $qris_items_stmt = $conn->prepare(
        'SELECT COUNT(*) AS item_count,
                SUM(CASE WHEN seller.username = ? THEN 1 ELSE 0 END) AS matching_item_count
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         LEFT JOIN users seller ON seller.id = p.user_id
         WHERE oi.order_id = ?'
    );
    $qris_items_stmt->bind_param('si', $qr_seller_username, $order['id']);
    $qris_items_stmt->execute();
    $qris_items = $qris_items_stmt->get_result()->fetch_assoc();
    $show_seller_qr = (int) $qris_items['item_count'] > 0
        && (int) $qris_items['item_count'] === (int) $qris_items['matching_item_count'];
}
$page_title = $is_cod ? 'Pesanan diterima' : ($is_qr_payment_pending ? 'Menunggu pembayaran' : 'Pembayaran berhasil');
$active_page = 'orders';
require 'includes/header.php';
?>
<div class="success-panel">
    <div class="success-check"><i class="fa-solid <?= $is_cod ? 'fa-handshake' : ($is_qr_payment_pending ? 'fa-qrcode' : 'fa-check') ?>"></i></div>
    <div class="success-copy">
        <span class="eyebrow"><?= $is_cod || $is_qr_payment_pending ? 'Pesanan telah dicatat' : 'Transaksi selesai' ?></span>
        <h1><?= $is_cod ? 'Pesanan diterima!' : ($is_qr_payment_pending ? 'Menunggu pembayaran' : 'Pembayaran berhasil!') ?></h1>
        <p><?= $is_cod
            ? 'Pesananmu menunggu konfirmasi. Selesaikan pembayaran langsung saat bertemu penjual di kampus.'
            : ($is_qr_payment_pending
                ? ($show_seller_qr
                    ? $qr_instructions . rupiah($order['total_harga']) . '. Status pesanan menunggu verifikasi pembayaran.'
                    : 'Kode pembayaran untuk pesanan ini tidak tersedia. Hubungi administrator sebelum melakukan pembayaran.')
                : 'Terima kasih sudah berbelanja di LapakKampus.') ?></p>
        <div class="success-order">
            <small>Nomor transaksi #<?= (int) $order['id'] ?></small>
            <strong><?= e($order['metode_pembayaran']) ?> · <?= rupiah($order['total_harga']) ?></strong>
            <small>Status: <?= e($order['status_pesanan']) ?></small>
        </div>
        <?php if ($show_seller_qr): ?>
            <div class="mt-4">
                <img class="img-fluid rounded-3 border" src="<?= e($qr_image) ?>" alt="<?= e($qr_title) ?> untuk pembayaran pesanan" style="width: 260px">
                <p class="small text-secondary mt-2 mb-0"><?= e($qr_instructions) ?><?= rupiah($order['total_harga']) ?>. Pesanan berstatus menunggu sampai pembayaran diverifikasi.</p>
            </div>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-primary" href="index.php">Kembali ke beranda</a><a class="btn btn-outline-primary" href="riwayat_transaksi.php">Riwayat transaksi</a></div>
    </div>
    <img class="success-illustration" src="assets/img/student-success.svg" alt="Mahasiswa tersenyum dan mengacungkan jempol">
</div>
<?php require 'includes/footer.php'; ?>
