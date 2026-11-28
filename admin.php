<?php
require_once 'includes/app.php';
$admin = require_admin();
$request_method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

$tabs = ['overview', 'users', 'products', 'orders', 'categories'];
$tab = (string) ($_GET['tab'] ?? 'overview');
if ($request_method === 'POST') {
    verify_csrf();
    $tab = (string) ($_POST['tab'] ?? 'overview');
}
if (!in_array($tab, $tabs, true)) {
    $tab = 'overview';
}

function admin_redirect(string $tab): void
{
    header('Location: admin.php?tab=' . rawurlencode($tab));
    exit;
}

function admin_remove_upload(?string $filename): void
{
    $basename = basename((string) $filename);
    $path = __DIR__ . '/uploads/' . $basename;
    if ($basename !== '' && is_file($path)) {
        unlink($path);
    }
}

if ($request_method === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'delete_product') {
            $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                flash('danger', 'Produk tidak ditemukan.');
                admin_redirect('products');
            }
            $photo_stmt = $conn->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
            $photo_stmt->bind_param('i', $id);
            $photo_stmt->execute();
            $product = $photo_stmt->get_result()->fetch_assoc();
            if (!$product) {
                flash('warning', 'Produk tersebut sudah tidak tersedia.');
            } else {
                $product_filenames = product_image_filenames($id);
                $delete = $conn->prepare('DELETE FROM products WHERE id = ?');
                $delete->bind_param('i', $id);
                $delete->execute();
                if ($delete->affected_rows === 1) {
                    remove_product_image_files($product_filenames);
                    flash('success', 'Produk berhasil dihapus.');
                } else {
                    flash('warning', 'Produk tersebut sudah tidak tersedia.');
                }
            }
            admin_redirect('products');
        }

        if ($action === 'update_order') {
            $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            $method = trim((string) ($_POST['metode_pembayaran'] ?? ''));
            $status = trim((string) ($_POST['status_pesanan'] ?? ''));
            $methods = ['COD Kampus', 'QRIS', 'DANA'];
            $statuses = ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Berhasil', 'Gagal', 'Dibatalkan', 'Pending'];
            if (!$id || $id < 1 || !in_array($method, $methods, true) || !in_array($status, $statuses, true)) {
                flash('danger', 'Metode pembayaran atau status transaksi tidak valid.');
            } else {
                $update = $conn->prepare('UPDATE orders SET metode_pembayaran = ?, status_pesanan = ? WHERE id = ?');
                $update->bind_param('ssi', $method, $status, $id);
                $update->execute();
                flash('success', 'Transaksi berhasil diperbarui.');
            }
            admin_redirect('orders');
        }

        if ($action === 'delete_order') {
            $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                flash('danger', 'Transaksi tidak ditemukan.');
                admin_redirect('orders');
            }
            $conn->begin_transaction();
            try {
                $delete_items = $conn->prepare('DELETE FROM order_items WHERE order_id = ?');
                $delete_items->bind_param('i', $id);
                $delete_items->execute();
                $delete_order = $conn->prepare('DELETE FROM orders WHERE id = ?');
                $delete_order->bind_param('i', $id);
                $delete_order->execute();
                $deleted = $delete_order->affected_rows;
                $conn->commit();
            } catch (Throwable $exception) {
                $conn->rollback();
                throw $exception;
            }
            flash($deleted ? 'success' : 'warning', $deleted ? 'Transaksi dan item terkait berhasil dihapus.' : 'Transaksi tersebut sudah tidak tersedia.');
            admin_redirect('orders');
        }

        if ($action === 'save_user_role') {
            $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
            $role = (string) ($_POST['role'] ?? '');
            if (!$id || $id < 1 || !in_array($role, ['Mahasiswa', 'Admin'], true)) {
                flash('danger', 'Data pengguna atau peran tidak valid.');
                admin_redirect('users');
            }
            $target_stmt = $conn->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $target_stmt->bind_param('i', $id);
            $target_stmt->execute();
            $target = $target_stmt->get_result()->fetch_assoc();
            if (!$target) {
                flash('warning', 'Pengguna tersebut sudah tidak tersedia.');
            } elseif ($target['role'] === 'Admin' && $role !== 'Admin') {
                flash('warning', 'Peran administrator tidak dapat diturunkan dari panel ini agar akses admin tidak terkunci.');
            } else {
                $update = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
                $update->bind_param('si', $role, $id);
                $update->execute();
                flash('success', 'Peran pengguna berhasil diperbarui.');
            }
            admin_redirect('users');
        }

        if ($action === 'delete_user') {
            $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1 || $id === $admin['id']) {
                flash('warning', 'Akun ini tidak dapat dihapus.');
                admin_redirect('users');
            }
            $target_stmt = $conn->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $target_stmt->bind_param('i', $id);
            $target_stmt->execute();
            $target = $target_stmt->get_result()->fetch_assoc();
            if (!$target) {
                flash('warning', 'Pengguna tersebut sudah tidak tersedia.');
                admin_redirect('users');
            }
            if ($target['role'] === 'Admin') {
                flash('warning', 'Akun administrator tidak dapat dihapus dari panel ini.');
                admin_redirect('users');
            }

            $product_photos_stmt = $conn->prepare(
                'SELECT p.foto FROM products p WHERE p.user_id = ?
                 UNION ALL
                 SELECT pi.foto FROM product_images pi JOIN products p ON p.id = pi.product_id
                 WHERE p.user_id = ?'
            );
            $product_photos_stmt->bind_param('ii', $id, $id);
            $product_photos_stmt->execute();
            $product_photos = $product_photos_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $profile_photo_stmt = $conn->prepare('SELECT foto FROM user_profile_photos WHERE user_id = ? LIMIT 1');
            $profile_photo_stmt->bind_param('i', $id);
            $profile_photo_stmt->execute();
            $profile_photo = $profile_photo_stmt->get_result()->fetch_assoc();

            $delete = $conn->prepare('DELETE FROM users WHERE id = ? AND role <> ?');
            $admin_role = 'Admin';
            $delete->bind_param('is', $id, $admin_role);
            $delete->execute();
            if ($delete->affected_rows !== 1) {
                flash('warning', 'Akun tersebut berubah atau sudah tidak tersedia. Muat ulang daftar pengguna.');
                admin_redirect('users');
            }
            foreach ($product_photos as $photo) {
                admin_remove_upload($photo['foto']);
            }
            if ($profile_photo) {
                admin_remove_upload($profile_photo['foto']);
            }
            flash('success', 'Akun pengguna dan data terkait berhasil dihapus.');
            admin_redirect('users');
        }

        if ($action === 'create_category') {
            $name = trim((string) ($_POST['nama_kategori'] ?? ''));
            find_or_create_category($name);
            flash('success', 'Kategori berhasil disimpan dan tersedia di katalog.');
            admin_redirect('categories');
        }

        if ($action === 'rename_category') {
            $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            $name = trim((string) ($_POST['nama_kategori'] ?? ''));
            $length = preg_match_all('/./us', $name, $characters);
            if (!$id || $id < 1 || $length === false || $length < 1 || $length > 50) {
                flash('danger', 'Nama kategori harus berisi 1 sampai 50 karakter.');
            } else {
                $update = $conn->prepare('UPDATE categories SET nama_kategori = ? WHERE id = ?');
                $update->bind_param('si', $name, $id);
                $update->execute();
                flash('success', 'Nama kategori berhasil diperbarui.');
            }
            admin_redirect('categories');
        }

        if ($action === 'delete_category') {
            $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                flash('danger', 'Kategori tidak ditemukan.');
                admin_redirect('categories');
            }
            $usage_stmt = $conn->prepare('SELECT COUNT(*) AS total FROM products WHERE category_id = ?');
            $usage_stmt->bind_param('i', $id);
            $usage_stmt->execute();
            $usage = $usage_stmt->get_result()->fetch_assoc();
            if ((int) $usage['total'] > 0) {
                flash('warning', 'Kategori masih digunakan produk. Pindahkan produk ke kategori lain sebelum menghapusnya.');
            } else {
                $delete = $conn->prepare('DELETE FROM categories WHERE id = ?');
                $delete->bind_param('i', $id);
                $delete->execute();
                flash($delete->affected_rows ? 'success' : 'warning', $delete->affected_rows ? 'Kategori berhasil dihapus.' : 'Kategori tersebut sudah tidak tersedia.');
            }
            admin_redirect('categories');
        }

        flash('warning', 'Aksi tidak dikenali.');
        admin_redirect($tab);
    } catch (InvalidArgumentException $exception) {
        flash('danger', $exception->getMessage());
        admin_redirect($tab);
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() === 1062 && $action === 'rename_category') {
            flash('warning', 'Nama kategori tersebut sudah digunakan.');
            admin_redirect('categories');
        }
        if ($exception->getCode() === 1451 && $action === 'delete_category') {
            flash('warning', 'Kategori masih digunakan produk dan tidak dapat dihapus.');
            admin_redirect('categories');
        }
        throw $exception;
    }
}

$stats_stmt = $conn->prepare(
    "SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM products) AS total_products,
        (SELECT COUNT(*) FROM categories) AS total_categories,
        (SELECT COUNT(*) FROM orders) AS total_orders,
        (SELECT COUNT(*) FROM orders WHERE status_pesanan IN ('Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Pending')) AS pending_orders,
        (SELECT COALESCE(SUM(total_harga), 0) FROM orders WHERE status_pesanan = 'Berhasil') AS total_revenue"
);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$page_title = 'Dashboard Admin';
$active_page = 'admin';
require 'includes/header.php';
?>
<section class="admin-hero mb-4">
    <div>
        <span class="eyebrow text-white-50">PUSAT KONTROL LAPAKKAMPUS</span>
        <h1 class="mt-2 mb-2">Halo, <?= e($admin['nama']) ?> <span aria-hidden="true">👋</span></h1>
        <p class="mb-0">Pantau aktivitas marketplace dan kelola data dalam satu tempat.</p>
    </div>
    <div class="admin-hero-icon"><i class="fa-solid fa-chart-line"></i></div>
</section>

<div class="row g-3 mb-4">
    <?php
    $stat_cards = [
        ['Pengguna', $stats['total_users'], 'fa-users', 'admin-stat-blue'],
        ['Produk', $stats['total_products'], 'fa-box-open', 'admin-stat-violet'],
        ['Transaksi', $stats['total_orders'], 'fa-receipt', 'admin-stat-orange'],
        ['Perlu perhatian', $stats['pending_orders'], 'fa-hourglass-half', 'admin-stat-pink'],
        ['Kategori', $stats['total_categories'], 'fa-layer-group', 'admin-stat-teal'],
        ['Nilai transaksi', rupiah($stats['total_revenue']), 'fa-wallet', 'admin-stat-green'],
    ];
    foreach ($stat_cards as [$label, $value, $icon, $class]): ?>
        <div class="col-6 col-xl-2">
            <div class="admin-stat-card <?= e($class) ?>">
                <span class="admin-stat-icon"><i class="fa-solid <?= e($icon) ?>"></i></span>
                <span class="admin-stat-label"><?= e($label) ?></span>
                <strong><?= e($value) ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-tabs mb-4" role="tablist" aria-label="Menu admin">
    <?php
    $tab_labels = [
        'overview' => ['Ringkasan', 'fa-chart-pie'],
        'users' => ['Pengguna', 'fa-users'],
        'products' => ['Produk', 'fa-box-open'],
        'orders' => ['Transaksi', 'fa-receipt'],
        'categories' => ['Kategori', 'fa-tags'],
    ];
    foreach ($tab_labels as $key => [$label, $icon]): ?>
        <a class="<?= $tab === $key ? 'active' : '' ?>" href="admin.php?tab=<?= e($key) ?>"><i class="fa-solid <?= e($icon) ?> me-2"></i><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'overview'): ?>
    <?php
    $recent_orders_stmt = $conn->prepare('SELECT o.id, o.total_harga, o.status_pesanan, o.metode_pembayaran, o.created_at, u.nama AS pembeli FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 8');
    $recent_orders_stmt->execute();
    $recent_orders = $recent_orders_stmt->get_result();
    $recent_products_stmt = $conn->prepare('SELECT p.id, p.nama_produk, p.harga, p.created_at, u.nama AS penjual, c.nama_kategori FROM products p JOIN users u ON u.id = p.user_id JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC LIMIT 6');
    $recent_products_stmt->execute();
    $recent_products = $recent_products_stmt->get_result();
    ?>
    <div class="row g-4">
        <div class="col-xl-7">
            <section class="admin-panel">
                <div class="admin-panel-heading"><span class="admin-panel-icon"><i class="fa-solid fa-receipt"></i></span><div><h2>Transaksi terbaru</h2><p>Aktivitas pesanan terbaru di marketplace</p></div><a class="btn btn-sm btn-outline-primary ms-auto" href="admin.php?tab=orders">Lihat semua</a></div>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0"><thead><tr><th>Transaksi</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead><tbody>
                    <?php if ($recent_orders->num_rows === 0): ?><tr><td class="text-center text-secondary py-4" colspan="4">Belum ada transaksi.</td></tr><?php endif; ?>
                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                        <tr><td><strong>#<?= (int) $order['id'] ?></strong><small><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></small></td><td><?= e($order['pembeli']) ?></td><td><?= e(rupiah($order['total_harga'])) ?></td><td><span class="badge rounded-pill text-bg-<?= $order['status_pesanan'] === 'Berhasil' ? 'success' : ($order['status_pesanan'] === 'Gagal' ? 'danger' : ($order['status_pesanan'] === 'Dibatalkan' ? 'secondary' : 'warning')) ?>"><?= e($order['status_pesanan']) ?></span></td></tr>
                    <?php endwhile; ?>
                    </tbody></table>
                </div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="admin-panel">
                <div class="admin-panel-heading"><span class="admin-panel-icon admin-panel-icon-violet"><i class="fa-solid fa-box-open"></i></span><div><h2>Produk terbaru</h2><p>Barang yang baru dipasang mahasiswa</p></div><a class="btn btn-sm btn-outline-primary ms-auto" href="admin.php?tab=products">Lihat semua</a></div>
                <div class="admin-recent-products">
                    <?php if ($recent_products->num_rows === 0): ?><p class="text-secondary text-center py-4 mb-0">Belum ada produk.</p><?php endif; ?>
                    <?php while ($product = $recent_products->fetch_assoc()): ?>
                        <div class="admin-recent-product"><span class="admin-recent-product-icon"><i class="fa-solid <?= e(category_icon($product['nama_kategori'])) ?>"></i></span><div><strong><?= e($product['nama_produk']) ?></strong><small><?= e($product['penjual']) ?> · <?= e($product['nama_kategori']) ?></small></div><span class="admin-recent-price"><?= e(rupiah($product['harga'])) ?></span></div>
                    <?php endwhile; ?>
                </div>
            </section>
        </div>
    </div>
<?php elseif ($tab === 'users'): ?>
    <?php
    $users_stmt = $conn->prepare('SELECT id, nama, username, nim, email, role, created_at FROM users ORDER BY id DESC LIMIT 100');
    $users_stmt->execute();
    $users = $users_stmt->get_result();
    ?>
    <section class="admin-panel">
        <div class="admin-panel-heading"><span class="admin-panel-icon"><i class="fa-solid fa-users"></i></span><div><h2>Kelola pengguna</h2><p>Atur peran dan akun mahasiswa. Maksimal 100 akun terbaru ditampilkan.</p></div></div>
        <div class="table-responsive"><table class="table admin-table align-middle mb-0"><thead><tr><th>Pengguna</th><th>NIM</th><th>Terdaftar</th><th>Peran</th><th>Aksi</th></tr></thead><tbody>
        <?php while ($item = $users->fetch_assoc()): ?>
            <tr>
                <td><strong><?= e($item['nama']) ?></strong><small>@<?= e($item['username']) ?> · <?= e($item['email']) ?></small></td>
                <td><?= e($item['nim']) ?></td><td><?= e(date('d M Y', strtotime($item['created_at']))) ?></td>
                <td colspan="2"><div class="d-flex flex-wrap gap-2 align-items-center">
                    <form method="post" class="d-flex gap-2">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="save_user_role"><input type="hidden" name="user_id" value="<?= (int) $item['id'] ?>">
                        <select class="form-select form-select-sm admin-role-select" name="role" aria-label="Peran <?= e($item['nama']) ?>" <?= $item['role'] === 'Admin' ? 'disabled' : '' ?>><option value="Mahasiswa" <?= $item['role'] === 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option><option value="Admin" <?= $item['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option></select>
                        <?php if ($item['role'] === 'Admin'): ?><span class="badge text-bg-primary align-content-center">Admin</span><?php else: ?><button class="btn btn-sm btn-outline-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan</button><?php endif; ?>
                    </form>
                    <?php if ($item['role'] !== 'Admin' && (int) $item['id'] !== $admin['id']): ?>
                        <form method="post" onsubmit="return confirm(<?= e(json_encode('Hapus akun ' . $item['nama'] . ' beserta produk dan transaksinya?', JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="users"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= (int) $item['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-regular fa-trash-can me-1"></i>Hapus</button>
                        </form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endwhile; ?>
        </tbody></table></div>
    </section>
<?php elseif ($tab === 'products'): ?>
    <?php
    $products_stmt = $conn->prepare('SELECT p.id, p.nama_produk, p.harga, p.kondisi, p.foto, p.created_at, u.nama AS penjual, c.nama_kategori FROM products p JOIN users u ON u.id = p.user_id JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC LIMIT 100');
    $products_stmt->execute();
    $products = $products_stmt->get_result();
    ?>
    <section class="admin-panel">
        <div class="admin-panel-heading"><span class="admin-panel-icon admin-panel-icon-violet"><i class="fa-solid fa-box-open"></i></span><div><h2>Kelola produk</h2><p>Edit atau hapus produk dari seluruh penjual. Maksimal 100 produk terbaru ditampilkan.</p></div></div>
        <div class="table-responsive"><table class="table admin-table align-middle mb-0"><thead><tr><th>Produk</th><th>Penjual</th><th>Kondisi</th><th>Harga</th><th>Aksi</th></tr></thead><tbody>
        <?php while ($item = $products->fetch_assoc()): ?>
            <tr><td><div class="admin-product-cell"><img src="<?= e(product_image($item['foto'], $item['nama_kategori'])) ?>" alt=""><div><strong><?= e($item['nama_produk']) ?></strong><small><?= e($item['nama_kategori']) ?></small></div></div></td><td><?= e($item['penjual']) ?></td><td><span class="badge rounded-pill text-bg-light border"><?= e($item['kondisi']) ?></span></td><td><strong><?= e(rupiah($item['harga'])) ?></strong></td><td><div class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-primary" href="edit_produk.php?id=<?= (int) $item['id'] ?>"><i class="fa-regular fa-pen-to-square me-1"></i>Edit</a>
                <form method="post" onsubmit="return confirm(<?= e(json_encode('Hapus produk ' . $item['nama_produk'] . '?', JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="products"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-regular fa-trash-can me-1"></i>Hapus</button></form>
            </div></td></tr>
        <?php endwhile; ?>
        </tbody></table></div>
    </section>
<?php elseif ($tab === 'orders'): ?>
    <?php
    $orders_stmt = $conn->prepare('SELECT o.id, o.metode_pembayaran, o.total_harga, o.status_pesanan, o.created_at, u.nama AS pembeli, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS jumlah_item FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 100');
    $orders_stmt->execute();
    $orders = $orders_stmt->get_result();
    $payment_methods = ['COD Kampus', 'QRIS', 'DANA'];
    $order_statuses = ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Berhasil', 'Gagal', 'Dibatalkan', 'Pending'];
    ?>
    <section class="admin-panel">
        <div class="admin-panel-heading"><span class="admin-panel-icon admin-panel-icon-orange"><i class="fa-solid fa-receipt"></i></span><div><h2>Kelola transaksi</h2><p>Perbarui metode/status atau hapus transaksi beserta itemnya. Maksimal 100 transaksi terbaru ditampilkan.</p></div></div>
        <div class="table-responsive"><table class="table admin-table align-middle mb-0"><thead><tr><th>Transaksi</th><th>Pembeli</th><th>Item</th><th>Total</th><th>Pengaturan & aksi</th></tr></thead><tbody>
        <?php while ($item = $orders->fetch_assoc()): ?>
            <tr><td><strong>#<?= (int) $item['id'] ?></strong><small><?= e(date('d M Y, H:i', strtotime($item['created_at']))) ?></small></td><td><?= e($item['pembeli']) ?></td><td><?= (int) $item['jumlah_item'] ?> item</td><td><strong><?= e(rupiah($item['total_harga'])) ?></strong></td><td>
                <form method="post" class="admin-order-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="orders"><input type="hidden" name="action" value="update_order"><input type="hidden" name="order_id" value="<?= (int) $item['id'] ?>">
                    <select class="form-select form-select-sm" name="metode_pembayaran" aria-label="Metode transaksi #<?= (int) $item['id'] ?>"><?php foreach ($payment_methods as $method): ?><option value="<?= e($method) ?>" <?= $item['metode_pembayaran'] === $method ? 'selected' : '' ?>><?= e($method) ?></option><?php endforeach; ?><?php if (!in_array($item['metode_pembayaran'], $payment_methods, true)): ?><option value="<?= e($item['metode_pembayaran']) ?>" selected><?= e($item['metode_pembayaran']) ?></option><?php endif; ?></select>
                    <select class="form-select form-select-sm" name="status_pesanan" aria-label="Status transaksi #<?= (int) $item['id'] ?>"><?php foreach ($order_statuses as $status): ?><option value="<?= e($status) ?>" <?= $item['status_pesanan'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?><?php if (!in_array($item['status_pesanan'], $order_statuses, true)): ?><option value="<?= e($item['status_pesanan']) ?>" selected><?= e($item['status_pesanan']) ?></option><?php endif; ?></select>
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fa-regular fa-floppy-disk me-1"></i>Simpan</button>
                </form>
                <form method="post" class="mt-2" onsubmit="return confirm('Hapus transaksi #<?= (int) $item['id'] ?> beserta itemnya?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="orders"><input type="hidden" name="action" value="delete_order"><input type="hidden" name="order_id" value="<?= (int) $item['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="fa-regular fa-trash-can me-1"></i>Hapus transaksi</button></form>
            </td></tr>
        <?php endwhile; ?>
        </tbody></table></div>
    </section>
<?php elseif ($tab === 'categories'): ?>
    <?php
    $categories_stmt = $conn->prepare('SELECT c.id, c.nama_kategori, COUNT(p.id) AS jumlah_produk FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id, c.nama_kategori ORDER BY c.nama_kategori');
    $categories_stmt->execute();
    $categories = $categories_stmt->get_result();
    ?>
    <section class="admin-panel">
        <div class="admin-panel-heading"><span class="admin-panel-icon admin-panel-icon-teal"><i class="fa-solid fa-tags"></i></span><div><h2>Kelola kategori</h2><p>Tambah, ubah nama, atau hapus kategori yang tidak digunakan.</p></div></div>
        <form method="post" class="admin-category-create"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="categories"><input type="hidden" name="action" value="create_category"><label class="visually-hidden" for="new-category">Nama kategori baru</label><input class="form-control" id="new-category" name="nama_kategori" maxlength="50" placeholder="Contoh: Alat Musik" required><button class="btn btn-primary" type="submit"><i class="fa-solid fa-plus me-1"></i>Tambah kategori</button></form>
        <div class="admin-category-list">
            <?php while ($item = $categories->fetch_assoc()): ?>
                <div class="admin-category-row"><span class="admin-category-icon"><i class="fa-solid <?= e(category_icon($item['nama_kategori'])) ?>"></i></span><form method="post" class="admin-category-edit"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="categories"><input type="hidden" name="action" value="rename_category"><input type="hidden" name="category_id" value="<?= (int) $item['id'] ?>"><label class="visually-hidden" for="category-<?= (int) $item['id'] ?>">Nama kategori</label><input class="form-control form-control-sm" id="category-<?= (int) $item['id'] ?>" name="nama_kategori" maxlength="50" value="<?= e($item['nama_kategori']) ?>" required><span class="admin-category-count"><?= (int) $item['jumlah_produk'] ?> produk</span><button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Simpan kategori"><i class="fa-regular fa-floppy-disk"></i></button></form><form method="post" onsubmit="return confirm(<?= e(json_encode('Hapus kategori ' . $item['nama_kategori'] . '?', JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tab" value="categories"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="category_id" value="<?= (int) $item['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus kategori"><i class="fa-regular fa-trash-can"></i></button></form></div>
            <?php endwhile; ?>
        </div>
    </section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
