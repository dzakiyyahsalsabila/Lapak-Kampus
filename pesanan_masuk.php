<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Pesanan Masuk';
$active_page = 'incoming-orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $order_item_id = filter_input(INPUT_POST, 'order_item_id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');

    if (!$order_item_id || $order_item_id < 1) {
        flash('danger', 'Pesanan tidak valid.');
    } elseif (!in_array($action, ['update_order_status', 'delete_order_item'], true)) {
        flash('danger', 'Aksi pesanan tidak dikenali.');
    } else {
        $conn->begin_transaction();
        try {
            $item_stmt = $conn->prepare(
                'SELECT oi.order_id, oi.nama_produk, oi.jumlah, oi.harga,
                        o.metode_pembayaran, o.status_pesanan
                 FROM order_items oi
                 JOIN orders o ON o.id = oi.order_id
                 JOIN products p ON p.id = oi.product_id
                 WHERE oi.id = ? AND p.user_id = ?
                 FOR UPDATE'
            );
            $item_stmt->bind_param('ii', $order_item_id, $user['id']);
            $item_stmt->execute();
            $item = $item_stmt->get_result()->fetch_assoc();

            if (!$item) {
                throw new RuntimeException('Pesanan tidak ditemukan atau bukan milik produkmu.');
            }

            $order_id = (int) $item['order_id'];
            if ($action === 'update_order_status') {
                $new_status = (string) ($_POST['status_pesanan'] ?? '');
                $editable_order_statuses = $item['metode_pembayaran'] === 'COD Kampus'
                    ? ['Menunggu Konfirmasi', 'Berhasil', 'Gagal']
                    : (in_array($item['metode_pembayaran'], ['QRIS', 'DANA'], true)
                        ? ['Menunggu Pembayaran', 'Berhasil', 'Gagal']
                        : []);
                if (
                    !in_array($item['status_pesanan'], $editable_order_statuses, true)
                    || !in_array($new_status, ['Berhasil', 'Gagal'], true)
                ) {
                    throw new RuntimeException('Status hanya dapat diubah untuk pesanan COD, QRIS, atau DANA yang masih diproses atau sudah berstatus berhasil/gagal.');
                }

                if ($item['status_pesanan'] !== $new_status) {
                    $update = $conn->prepare(
                        'UPDATE orders
                         SET status_pesanan = ?
                         WHERE id = ? AND metode_pembayaran = ? AND status_pesanan = ?'
                    );
                    $current_status = $item['status_pesanan'];
                    $update->bind_param('siss', $new_status, $order_id, $item['metode_pembayaran'], $current_status);
                    $update->execute();
                    if ($update->affected_rows !== 1) {
                        throw new RuntimeException('Status pesanan berubah. Muat ulang halaman dan coba lagi.');
                    }
                }

                $conn->commit();
                flash(
                    $new_status === 'Berhasil' ? 'success' : 'warning',
                    'Status pesanan berhasil diperbarui menjadi ' . $new_status . '.'
                );
            } else {
                $delete = $conn->prepare('DELETE FROM order_items WHERE id = ? AND order_id = ?');
                $delete->bind_param('ii', $order_item_id, $order_id);
                $delete->execute();
                if ($delete->affected_rows !== 1) {
                    throw new RuntimeException('Item pesanan sudah tidak tersedia. Muat ulang halaman dan coba lagi.');
                }

                $total_stmt = $conn->prepare(
                    'SELECT COUNT(*) AS jumlah_item, COALESCE(SUM(jumlah * harga), 0) AS total_harga
                     FROM order_items
                     WHERE order_id = ?'
                );
                $total_stmt->bind_param('i', $order_id);
                $total_stmt->execute();
                $remaining = $total_stmt->get_result()->fetch_assoc();

                if ((int) $remaining['jumlah_item'] === 0) {
                    $delete_order = $conn->prepare('DELETE FROM orders WHERE id = ?');
                    $delete_order->bind_param('i', $order_id);
                    $delete_order->execute();
                } else {
                    $update_total = $conn->prepare('UPDATE orders SET total_harga = ? WHERE id = ?');
                    $update_total->bind_param('di', $remaining['total_harga'], $order_id);
                    $update_total->execute();
                }

                $conn->commit();
                flash('success', 'Item produkmu berhasil dihapus dari pesanan.');
            }
        } catch (RuntimeException $exception) {
            $conn->rollback();
            flash('danger', $exception->getMessage());
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
    }

    header('Location: pesanan_masuk.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT oi.id AS order_item_id, oi.nama_produk, oi.jumlah, oi.harga, o.id AS order_id, o.metode_pembayaran,
            o.status_pesanan, o.created_at, buyer.nama AS pembeli, buyer.no_whatsapp
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     JOIN products p ON p.id = oi.product_id
     JOIN users buyer ON buyer.id = o.user_id
     WHERE p.user_id = ?
     ORDER BY o.id DESC'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$orders = $stmt->get_result();
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Kelola penjualan</span><h1 class="page-heading mt-1">Pesanan masuk</h1></div>
<?php if ($orders->num_rows): ?>
    <div class="content-card table-responsive"><table class="table mb-0">
        <thead><tr><th>Pesanan</th><th>Produk</th><th>Pembeli</th><th>Jumlah</th><th>Pembayaran</th><th>Status</th><th>Kontak</th><th>Aksi</th></tr></thead>
        <tbody><?php while ($order = $orders->fetch_assoc()): ?>
            <?php
            $is_qr_payment = in_array($order['metode_pembayaran'], ['QRIS', 'DANA'], true);
            $editable_order_statuses = $order['metode_pembayaran'] === 'COD Kampus'
                ? ['Menunggu Konfirmasi', 'Berhasil', 'Gagal']
                : ($is_qr_payment ? ['Menunggu Pembayaran', 'Berhasil', 'Gagal'] : []);
            $can_edit_status = in_array($order['status_pesanan'], $editable_order_statuses, true);
            $status_class = $order['status_pesanan'] === 'Berhasil'
                ? 'text-bg-success'
                : (in_array($order['status_pesanan'], ['Gagal', 'Dibatalkan'], true)
                    ? ($order['status_pesanan'] === 'Gagal' ? 'text-bg-danger' : 'text-bg-secondary')
                    : 'text-bg-warning');
            ?>
            <tr>
                <td><strong>#<?= (int) $order['order_id'] ?></strong><small class="d-block text-secondary"><?= e(date('d M Y', strtotime($order['created_at']))) ?></small></td>
                <td><?= e($order['nama_produk']) ?><small class="d-block text-secondary"><?= rupiah($order['harga']) ?> / unit</small></td>
                <td><?= e($order['pembeli']) ?></td><td><?= (int) $order['jumlah'] ?></td>
                <td><?= e($order['metode_pembayaran']) ?></td>
                <td><span class="badge order-status <?= e($status_class) ?>"><?= e($order['status_pesanan']) ?></span></td>
                <td><a class="btn btn-wa btn-sm" target="_blank" rel="noopener noreferrer" href="<?= e(wa_link($order['no_whatsapp'], 'Halo ' . $order['pembeli'] . ', saya penjual produk ' . $order['nama_produk'] . ' dari pesanan #' . $order['order_id'] . '.')) ?>"><i class="fa-brands fa-whatsapp me-1"></i> Hubungi</a></td>
                <td>
                    <div class="transaction-actions">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-order-item-<?= (int) $order['order_item_id'] ?>" aria-label="Edit status pesanan #<?= (int) $order['order_id'] ?>">
                            <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                        </button>
                        <form method="post" data-confirm="<?= e('Hapus ' . $order['nama_produk'] . ' dari pesanan #' . $order['order_id'] . '? Total pesanan akan disesuaikan.') ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_item_id" value="<?= (int) $order['order_item_id'] ?>">
                            <input type="hidden" name="action" value="delete_order_item">
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-solid fa-trash-can me-1"></i>Hapus</button>
                        </form>
                    </div>
                    <div class="modal fade" id="edit-order-item-<?= (int) $order['order_item_id'] ?>" tabindex="-1" aria-labelledby="edit-order-item-label-<?= (int) $order['order_item_id'] ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form method="post">
                                    <div class="modal-header">
                                        <h2 class="modal-title fs-5" id="edit-order-item-label-<?= (int) $order['order_item_id'] ?>">Edit pesanan #<?= (int) $order['order_id'] ?></h2>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="order_item_id" value="<?= (int) $order['order_item_id'] ?>">
                                        <input type="hidden" name="action" value="update_order_status">
                                        <p class="mb-2">Status saat ini: <span class="badge order-status <?= e($status_class) ?>"><?= e($order['status_pesanan']) ?></span></p>
                                        <?php if ($can_edit_status): ?>
                                            <label class="form-label fw-bold" for="status-<?= (int) $order['order_item_id'] ?>">Ubah status</label>
                                            <select class="form-select" id="status-<?= (int) $order['order_item_id'] ?>" name="status_pesanan" required>
                                                <option value="Berhasil" <?= $order['status_pesanan'] === 'Berhasil' ? 'selected' : '' ?>>Berhasil</option>
                                                <option value="Gagal" <?= $order['status_pesanan'] === 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                                            </select>
                                            <p class="form-text mb-0 mt-2"><?= $is_qr_payment
                                                ? 'Pilih Berhasil setelah pembayaran diverifikasi, atau Gagal jika pembayaran tidak berhasil.'
                                                : 'Pilih Berhasil setelah pembayaran diterima, atau Gagal jika transaksi COD tidak terlaksana.' ?></p>
                                        <?php else: ?>
                                            <p class="mb-0 text-secondary">Status pesanan ini sudah tidak dapat diubah.</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                                        <?php if ($can_edit_status): ?>
                                            <button class="btn btn-primary" type="submit">Simpan perubahan</button>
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
    <div class="empty-state"><i class="fa-solid fa-boxes-stacked d-block"></i><strong>Belum ada pesanan masuk</strong><div class="mt-1 mb-3">Pesanan untuk produk yang kamu jual akan muncul di sini.</div><a class="btn btn-primary" href="produk_saya.php">Kelola produk</a></div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
