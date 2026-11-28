<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Riwayat Transaksi';
$active_page = 'orders';
$payment_methods = [
    'COD Kampus' => 'COD Kampus',
    'QRIS' => 'QRIS · Yoga',
    'DANA' => 'DANA · Yona',
];
$payment_method_sellers = ['QRIS' => 'yoga', 'DANA' => 'yona'];
$editable_statuses = ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Pending'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    if (!$order_id || $order_id < 1) {
        flash('danger', 'Transaksi tidak valid.');
    } elseif (isset($_POST['delete_order'])) {
        $conn->begin_transaction();
        try {
            $owned_stmt = $conn->prepare('SELECT id FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
            $owned_stmt->bind_param('ii', $order_id, $user['id']);
            $owned_stmt->execute();
            if (!$owned_stmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('Transaksi tidak ditemukan atau bukan milik akun ini.');
            }

            $delete_items = $conn->prepare('DELETE FROM order_items WHERE order_id = ?');
            $delete_items->bind_param('i', $order_id);
            $delete_items->execute();
            $delete_order = $conn->prepare('DELETE FROM orders WHERE id = ? AND user_id = ?');
            $delete_order->bind_param('ii', $order_id, $user['id']);
            $delete_order->execute();
            if ($delete_order->affected_rows !== 1) {
                throw new RuntimeException('Transaksi tidak dapat dihapus. Muat ulang halaman dan coba lagi.');
            }
            $conn->commit();
            flash('success', 'Transaksi berhasil dihapus.');
        } catch (RuntimeException $exception) {
            $conn->rollback();
            flash('danger', $exception->getMessage());
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
    } else {
        $current_stmt = $conn->prepare('SELECT status_pesanan FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $current_stmt->bind_param('ii', $order_id, $user['id']);
        $current_stmt->execute();
        $current = $current_stmt->get_result()->fetch_assoc();

        if (!$current) {
            flash('danger', 'Transaksi tidak ditemukan atau bukan milik akun ini.');
        } elseif (!in_array($current['status_pesanan'], $editable_statuses, true)) {
            flash('warning', 'Transaksi ini sudah diproses dan tidak dapat diubah.');
        } elseif (isset($_POST['cancel_order'])) {
            $cancel = $conn->prepare('UPDATE orders SET status_pesanan = ? WHERE id = ? AND user_id = ? AND status_pesanan = ?');
            $cancelled_status = 'Dibatalkan';
            $cancel->bind_param('siis', $cancelled_status, $order_id, $user['id'], $current['status_pesanan']);
            $cancel->execute();
            flash($cancel->affected_rows === 1 ? 'success' : 'warning', $cancel->affected_rows === 1 ? 'Pesanan berhasil dibatalkan.' : 'Status transaksi berubah. Muat ulang halaman.');
        } elseif (isset($_POST['update_order'])) {
            $method = (string) ($_POST['metode_pembayaran'] ?? '');
            $method_allowed = $method === 'COD Kampus';
            if (isset($payment_method_sellers[$method])) {
                $seller_check = $conn->prepare(
                    'SELECT COUNT(*) AS item_count,
                            SUM(CASE WHEN seller.username = ? THEN 1 ELSE 0 END) AS matching_item_count
                     FROM order_items oi
                     LEFT JOIN products p ON p.id = oi.product_id
                     LEFT JOIN users seller ON seller.id = p.user_id
                     WHERE oi.order_id = ?'
                );
                $required_seller = $payment_method_sellers[$method];
                $seller_check->bind_param('si', $required_seller, $order_id);
                $seller_check->execute();
                $seller_items = $seller_check->get_result()->fetch_assoc();
                $method_allowed = (int) $seller_items['item_count'] > 0
                    && (int) $seller_items['item_count'] === (int) $seller_items['matching_item_count'];
            }

            if (!isset($payment_methods[$method]) || !$method_allowed) {
                flash('danger', 'Pilih metode pembayaran yang tersedia.');
            } else {
                $next_status = $method === 'COD Kampus' ? 'Menunggu Konfirmasi' : 'Menunggu Pembayaran';
                $update = $conn->prepare('UPDATE orders SET metode_pembayaran = ?, status_pesanan = ? WHERE id = ? AND user_id = ? AND status_pesanan = ?');
                $update->bind_param('ssiis', $method, $next_status, $order_id, $user['id'], $current['status_pesanan']);
                $update->execute();
                flash('success', 'Transaksi berhasil diperbarui.');
            }
        } else {
            flash('danger', 'Aksi transaksi tidak dikenali.');
        }
    }

    header('Location: riwayat_transaksi.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT o.id, o.metode_pembayaran, o.total_harga, o.status_pesanan, o.created_at,
            (SELECT COUNT(DISTINCT p.user_id)
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = o.id) AS seller_count,
            (SELECT MIN(seller.username)
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             JOIN users seller ON seller.id = p.user_id
             WHERE oi.order_id = o.id) AS seller_username
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.id DESC'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$orders = $stmt->get_result();
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Pesananmu</span><h1 class="page-heading mt-1">Riwayat transaksi</h1></div>
<?php if ($orders->num_rows): ?>
    <div class="content-card table-responsive"><table class="table transaction-table mb-0">
        <thead><tr><th>Transaksi</th><th>Tanggal</th><th>Metode</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody><?php while ($order = $orders->fetch_assoc()): ?>
            <?php
            $can_edit = in_array($order['status_pesanan'], $editable_statuses, true);
            $available_order_methods = ['COD Kampus' => $payment_methods['COD Kampus']];
            if ((int) $order['seller_count'] === 1 && $order['seller_username'] === 'yoga') {
                $available_order_methods['QRIS'] = $payment_methods['QRIS'];
            } elseif ((int) $order['seller_count'] === 1 && $order['seller_username'] === 'yona') {
                $available_order_methods['DANA'] = $payment_methods['DANA'];
            }
            ?>
            <tr>
                <td><a class="fw-bold text-decoration-none" href="pembayaran_berhasil.php?id=<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                <td><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></td>
                <td><?= e($order['metode_pembayaran']) ?></td>
                <td><?= rupiah($order['total_harga']) ?></td>
                <td><span class="badge order-status <?= $order['status_pesanan'] === 'Berhasil' ? 'text-bg-success' : ($order['status_pesanan'] === 'Gagal' ? 'text-bg-danger' : ($order['status_pesanan'] === 'Dibatalkan' ? 'text-bg-secondary' : 'text-bg-warning')) ?>"><?= e($order['status_pesanan']) ?></span></td>
                <td>
                    <div class="transaction-actions">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-order-<?= (int) $order['id'] ?>" aria-label="Edit transaksi #<?= (int) $order['id'] ?>"><i class="fa-solid fa-pen-to-square me-1"></i>Edit</button>
                        <form method="post" data-confirm="Hapus transaksi #<?= (int) $order['id'] ?>? Item transaksi terkait juga akan dihapus.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" name="delete_order" value="1"><i class="fa-solid fa-trash-can me-1"></i>Hapus</button>
                        </form>
                    </div>
                    <div class="modal fade" id="edit-order-<?= (int) $order['id'] ?>" tabindex="-1" aria-labelledby="edit-order-label-<?= (int) $order['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form method="post">
                                    <div class="modal-header">
                                        <h2 class="modal-title fs-5" id="edit-order-label-<?= (int) $order['id'] ?>">Edit transaksi #<?= (int) $order['id'] ?></h2>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                        <?php if ($can_edit): ?>
                                            <label class="form-label fw-bold" for="payment-<?= (int) $order['id'] ?>">Metode pembayaran</label>
                                            <select class="form-select" id="payment-<?= (int) $order['id'] ?>" name="metode_pembayaran" required>
                                                <?php foreach ($available_order_methods as $method => $label): ?>
                                                    <option value="<?= e($method) ?>" <?= $order['metode_pembayaran'] === $method ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                                <?php if (!isset($available_order_methods[$order['metode_pembayaran']])): ?>
                                                    <option value="<?= e($order['metode_pembayaran']) ?>" selected><?= e($order['metode_pembayaran']) ?> · Metode lama</option>
                                                <?php endif; ?>
                                            </select>
                                            <p class="form-text mb-0 mt-2">Pesanan dapat dibatalkan selama masih menunggu konfirmasi atau pembayaran.</p>
                                        <?php else: ?>
                                            <p class="mb-0 text-secondary">Transaksi yang sudah diproses tidak dapat diubah. Kamu masih dapat menghapusnya dari riwayat.</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                                        <?php if ($can_edit): ?>
                                            <button class="btn btn-outline-danger me-auto" type="submit" name="cancel_order" value="1" formnovalidate data-confirm="Batalkan pesanan #<?= (int) $order['id'] ?>?">Batalkan pesanan</button>
                                            <button class="btn btn-primary" type="submit" name="update_order" value="1">Simpan perubahan</button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?></tbody>
    </table></div>
<?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-receipt d-block"></i><strong>Belum ada transaksi</strong><div class="mt-1 mb-3">Pesanan yang sudah dibuat akan tercatat di sini.</div><a class="btn btn-primary" href="kategori.php">Cari produk</a></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
