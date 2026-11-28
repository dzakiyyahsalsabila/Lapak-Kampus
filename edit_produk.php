<?php
require_once 'includes/app.php';
$user = require_login();
$is_admin = $user['role'] === 'Admin';
if ($is_admin) {
    $user = require_admin();
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$stmt = $conn->prepare('SELECT p.*, c.nama_kategori FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND (p.user_id = ? OR ? = 1) LIMIT 1');
$stmt->bind_param('iii', $id, $user['id'], $is_admin);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan atau bukan milik akun ini.');
}
$gallery_images = product_gallery_images((int) $product['id']);
$current_photo_count = count($gallery_images) + ($product['foto'] !== '' ? 1 : 0);
$remaining_photo_slots = max(0, 5 - $current_photo_count);

$page_title = 'Edit Produk';
$active_page = $is_admin ? 'admin' : 'my-products';
$category_stmt = $conn->prepare('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori');
$category_stmt->execute();
$categories = $category_stmt->get_result();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $edit_redirect = 'edit_produk.php?id=' . $id;
    if (isset($_POST['delete_all_product_images'])) {
        $conn->begin_transaction();
        try {
            $lock_product = $conn->prepare('SELECT foto FROM products WHERE id = ? AND (user_id = ? OR ? = 1) LIMIT 1 FOR UPDATE');
            $lock_product->bind_param('iii', $id, $user['id'], $is_admin);
            $lock_product->execute();
            $locked_product = $lock_product->get_result()->fetch_assoc();
            if (!$locked_product) {
                $conn->rollback();
                flash('warning', 'Produk sudah tidak tersedia.');
            } else {
                $filenames = product_image_filenames($id);
                $clear_cover = $conn->prepare('UPDATE products SET foto = \'\' WHERE id = ? AND (user_id = ? OR ? = 1)');
                $clear_cover->bind_param('iii', $id, $user['id'], $is_admin);
                $clear_cover->execute();
                $delete_images = $conn->prepare('DELETE FROM product_images WHERE product_id = ?');
                $delete_images->bind_param('i', $id);
                $delete_images->execute();
                $conn->commit();
                remove_product_image_files($filenames);
                flash('success', 'Semua foto produk berhasil dihapus.');
            }
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
        header('Location: ' . $edit_redirect);
        exit;
    }

    if (isset($_POST['delete_cover_photo'])) {
        $deleted_cover = null;
        $conn->begin_transaction();
        try {
            $lock_product = $conn->prepare('SELECT foto FROM products WHERE id = ? AND (user_id = ? OR ? = 1) LIMIT 1 FOR UPDATE');
            $lock_product->bind_param('iii', $id, $user['id'], $is_admin);
            $lock_product->execute();
            $locked_product = $lock_product->get_result()->fetch_assoc();
            if (!$locked_product) {
                $conn->rollback();
                flash('warning', 'Produk sudah tidak tersedia.');
            } elseif ($locked_product['foto'] === '') {
                $conn->rollback();
                flash('warning', 'Produk tidak memiliki foto utama.');
            } else {
                $first_gallery_image = $conn->prepare(
                    'SELECT id, foto FROM product_images WHERE product_id = ? ORDER BY urutan, id LIMIT 1 FOR UPDATE'
                );
                $first_gallery_image->bind_param('i', $id);
                $first_gallery_image->execute();
                $replacement = $first_gallery_image->get_result()->fetch_assoc();
                $new_cover = $replacement ? $replacement['foto'] : '';
                $update_cover = $conn->prepare('UPDATE products SET foto = ? WHERE id = ? AND (user_id = ? OR ? = 1)');
                $update_cover->bind_param('siii', $new_cover, $id, $user['id'], $is_admin);
                $update_cover->execute();
                if ($replacement) {
                    $delete_replacement = $conn->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?');
                    $delete_replacement->bind_param('ii', $replacement['id'], $id);
                    $delete_replacement->execute();
                    reindex_product_gallery($id);
                }
                $conn->commit();
                $deleted_cover = $locked_product['foto'];
                remove_product_image_files([$deleted_cover]);
                flash('success', $replacement ? 'Foto utama dihapus dan diganti dengan foto berikutnya.' : 'Foto utama berhasil dihapus.');
            }
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            throw $exception;
        }
        header('Location: ' . $edit_redirect);
        exit;
    }

    if (isset($_POST['delete_gallery_image'])) {
        $gallery_image_id = filter_input(INPUT_POST, 'delete_gallery_image', FILTER_VALIDATE_INT);
        if (!$gallery_image_id || $gallery_image_id < 1) {
            flash('danger', 'Foto produk tidak valid.');
        } else {
            $conn->begin_transaction();
            try {
                $lock_product = $conn->prepare('SELECT id FROM products WHERE id = ? AND (user_id = ? OR ? = 1) LIMIT 1 FOR UPDATE');
                $lock_product->bind_param('iii', $id, $user['id'], $is_admin);
                $lock_product->execute();
                $locked_product = $lock_product->get_result()->fetch_assoc();
                $image_stmt = $conn->prepare('SELECT foto FROM product_images WHERE id = ? AND product_id = ? LIMIT 1 FOR UPDATE');
                $image_stmt->bind_param('ii', $gallery_image_id, $id);
                $image_stmt->execute();
                $gallery_image = $image_stmt->get_result()->fetch_assoc();

                if (!$locked_product || !$gallery_image) {
                    $conn->rollback();
                    flash('warning', 'Foto tersebut sudah tidak tersedia.');
                } else {
                    $delete_image = $conn->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?');
                    $delete_image->bind_param('ii', $gallery_image_id, $id);
                    $delete_image->execute();
                    reindex_product_gallery($id);
                    $conn->commit();
                    remove_product_image_files([$gallery_image['foto']]);
                    flash('success', 'Foto produk berhasil dihapus.');
                }
            } catch (mysqli_sql_exception $exception) {
                $conn->rollback();
                throw $exception;
            }
        }
        header('Location: ' . $edit_redirect);
        exit;
    }

    if (isset($_POST['promote_gallery_image'])) {
        $gallery_image_id = filter_input(INPUT_POST, 'promote_gallery_image', FILTER_VALIDATE_INT);
        if (!$gallery_image_id || $gallery_image_id < 1) {
            flash('danger', 'Foto produk tidak valid.');
        } else {
            $conn->begin_transaction();
            try {
                $lock_product = $conn->prepare('SELECT foto FROM products WHERE id = ? AND (user_id = ? OR ? = 1) LIMIT 1 FOR UPDATE');
                $lock_product->bind_param('iii', $id, $user['id'], $is_admin);
                $lock_product->execute();
                $locked_product = $lock_product->get_result()->fetch_assoc();
                $image_stmt = $conn->prepare('SELECT foto FROM product_images WHERE id = ? AND product_id = ? LIMIT 1 FOR UPDATE');
                $image_stmt->bind_param('ii', $gallery_image_id, $id);
                $image_stmt->execute();
                $gallery_image = $image_stmt->get_result()->fetch_assoc();

                if (!$locked_product || !$gallery_image) {
                    $conn->rollback();
                    flash('warning', 'Foto tersebut sudah tidak tersedia.');
                } else {
                    $update_cover = $conn->prepare('UPDATE products SET foto = ? WHERE id = ? AND (user_id = ? OR ? = 1)');
                    $update_cover->bind_param('siii', $gallery_image['foto'], $id, $user['id'], $is_admin);
                    $update_cover->execute();
                    $update_gallery = $conn->prepare('UPDATE product_images SET foto = ? WHERE id = ? AND product_id = ?');
                    $update_gallery->bind_param('sii', $locked_product['foto'], $gallery_image_id, $id);
                    $update_gallery->execute();
                    $conn->commit();
                    flash('success', 'Foto utama produk berhasil diganti.');
                }
            } catch (mysqli_sql_exception $exception) {
                $conn->rollback();
                throw $exception;
            }
        }
        header('Location: ' . $edit_redirect);
        exit;
    }

    $name = trim((string) ($_POST['nama_produk'] ?? ''));
    $category_choice = $_POST['category_id'] ?? '';
    $new_category_input = $_POST['new_category_name'] ?? '';
    $new_category_name = is_string($new_category_input) ? trim($new_category_input) : '';
    $price = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
    $condition = $_POST['kondisi'] ?? '';
    $description = trim((string) ($_POST['deskripsi'] ?? ''));
    if ($name === '' || strlen($name) > 150 || $category_choice === '' || ($category_choice === 'new' && $new_category_name === '') || !$price || $price < 1 || !in_array($condition, ['Baru', 'Bekas'], true) || $description === '') {
        $error = 'Lengkapi semua informasi produk dengan benar.';
    } else {
        $new_cover_filename = null;
        $new_gallery_filenames = [];
        $transaction_started = false;
        try {
            $category_id = resolve_product_category($_POST);
            $filename = $product['foto'];
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK || $_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    $error = 'Gambar gagal diunggah atau ukurannya melebihi 2 MB.';
                } else {
                    $tmp = $_FILES['foto']['tmp_name'];
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                    $valid_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if (!isset($valid_types[$mime]) || @getimagesize($tmp) === false) {
                        $error = 'Format gambar harus JPG, PNG, atau WEBP.';
                    } else {
                        $new_cover_filename = bin2hex(random_bytes(16)) . '.' . $valid_types[$mime];
                        $upload_dir = __DIR__ . '/uploads';
                        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
                            $new_cover_filename = null;
                            $error = 'Folder upload tidak dapat dibuat.';
                        } elseif (!move_uploaded_file($tmp, $upload_dir . '/' . $new_cover_filename)) {
                            $new_cover_filename = null;
                            $error = 'Gambar gagal disimpan. Periksa izin folder uploads.';
                        } else {
                            $filename = $new_cover_filename;
                        }
                    }
                }
            }
            if ($error === '') {
                $new_gallery_filenames = save_product_image_uploads(
                    $_FILES['foto_tambahan'] ?? [],
                    $remaining_photo_slots
                );
                if ($filename === '' && $new_gallery_filenames) {
                    $filename = array_shift($new_gallery_filenames);
                }
            }
            if ($error === '') {
                $conn->begin_transaction();
                $transaction_started = true;
                $update = $conn->prepare('UPDATE products SET category_id = ?, nama_produk = ?, deskripsi = ?, harga = ?, kondisi = ?, foto = ? WHERE id = ? AND (user_id = ? OR ? = 1)');
                $update->bind_param('ississiii', $category_id, $name, $description, $price, $condition, $filename, $id, $user['id'], $is_admin);
                $update->execute();
                insert_product_gallery_images($id, $new_gallery_filenames, count($gallery_images) + 1);
                $conn->commit();
                $transaction_started = false;
                if ($new_cover_filename && $product['foto'] && is_file(__DIR__ . '/uploads/' . basename($product['foto']))) {
                    unlink(__DIR__ . '/uploads/' . basename($product['foto']));
                }
                flash('success', 'Produk berhasil diperbarui.');
                header('Location: ' . ($is_admin ? 'admin.php?tab=products' : 'produk_saya.php'));
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            if ($transaction_started) {
                $conn->rollback();
            }
            remove_product_image_files(array_merge([$new_cover_filename], $new_gallery_filenames));
            throw $exception;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            if ($transaction_started) {
                $conn->rollback();
            }
            remove_product_image_files(array_merge([$new_cover_filename], $new_gallery_filenames));
            $error = $exception->getMessage();
        }
    }
}
$posted_category_choice = $_POST['category_id'] ?? (string) $product['category_id'];
$selected_category_id = is_string($posted_category_choice) || is_int($posted_category_choice)
    ? (string) $posted_category_choice
    : '';
$new_category_input = $_POST['new_category_name'] ?? '';
$new_category_name = is_string($new_category_input) ? $new_category_input : '';
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Kelola lapak</span><h1 class="page-heading mt-1">Edit produk</h1></div>
<div class="content-card">
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-bold" for="nama_produk">Nama produk</label><input class="form-control" id="nama_produk" name="nama_produk" maxlength="150" value="<?= e($_POST['nama_produk'] ?? $product['nama_produk']) ?>" required></div>
            <div class="col-md-6" data-category-field>
                <label class="form-label fw-bold" for="category_id">Kategori</label>
                <select class="form-select" id="category_id" name="category_id" data-category-select required>
                    <option value="">Pilih kategori</option>
                    <?php while ($category = $categories->fetch_assoc()): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $selected_category_id === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['nama_kategori']) ?></option>
                    <?php endwhile; ?>
                    <option value="new" <?= $selected_category_id === 'new' ? 'selected' : '' ?>>+ Tambah kategori baru</option>
                </select>
                <div data-new-category-field <?= $selected_category_id === 'new' ? '' : 'hidden' ?>>
                    <label class="form-label mt-2" for="new_category_name">Nama kategori baru</label>
                    <input class="form-control" id="new_category_name" name="new_category_name" maxlength="50" value="<?= e($new_category_name) ?>" data-new-category-input <?= $selected_category_id === 'new' ? 'required' : 'disabled' ?>>
                </div>
                <div class="form-text">Pilih satu kategori yang tersedia atau tambahkan kategori baru (maksimal 50 karakter).</div>
            </div>
            <div class="col-md-6"><label class="form-label fw-bold" for="harga">Harga (Rp)</label><input class="form-control" id="harga" name="harga" type="number" min="1" value="<?= e($_POST['harga'] ?? (string) (int) $product['harga']) ?>" required></div>
            <div class="col-md-6"><label class="form-label fw-bold" for="kondisi">Kondisi</label><select class="form-select" id="kondisi" name="kondisi" required><option value="Bekas" <?= ($_POST['kondisi'] ?? $product['kondisi']) === 'Bekas' ? 'selected' : '' ?>>Bekas</option><option value="Baru" <?= ($_POST['kondisi'] ?? $product['kondisi']) === 'Baru' ? 'selected' : '' ?>>Baru</option></select></div>
            <div class="col-12"><label class="form-label fw-bold" for="deskripsi">Deskripsi</label><textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required><?= e($_POST['deskripsi'] ?? $product['deskripsi']) ?></textarea></div>
            <div class="col-12">
                <div data-photo-field>
                    <label class="form-label fw-bold" for="foto">Ganti foto utama (opsional)</label>
                    <div class="d-flex align-items-center gap-3">
                        <img class="edit-photo-preview" src="<?= e(product_image($product['foto'], $product['nama_kategori'])) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_image($product['nama_kategori'])) ?>'" alt="Foto utama <?= e($product['nama_produk']) ?>">
                        <input class="form-control" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input>
                        <div class="edit-photo-preview-box" data-image-preview></div>
                        <?php if ($product['foto'] !== ''): ?>
                            <button class="btn btn-outline-danger btn-sm" type="submit" name="delete_cover_photo" value="1" formnovalidate data-confirm="Hapus foto utama? Jika ada foto lain, foto berikutnya akan menjadi foto utama.">Hapus foto utama</button>
                        <?php endif; ?>
                    </div>
                    <div class="form-text">JPG, PNG, atau WEBP; maksimal 2 MB.</div>
                </div>
            </div>
            <div class="col-12">
                <?php if ($gallery_images): ?>
                    <div class="mb-3">
                        <span class="form-label fw-bold d-block">Foto produk saat ini</span>
                        <div class="existing-product-photos">
                            <?php foreach ($gallery_images as $gallery_image): ?>
                                <div class="existing-product-photo-card">
                                    <img src="<?= e(product_image($gallery_image['foto'], $product['nama_kategori'])) ?>" alt="Foto tambahan <?= e($product['nama_produk']) ?>">
                                    <button class="btn btn-outline-primary btn-sm" type="submit" name="promote_gallery_image" value="<?= (int) $gallery_image['id'] ?>" formnovalidate>Jadikan utama</button>
                                    <button class="btn btn-outline-danger btn-sm" type="submit" name="delete_gallery_image" value="<?= (int) $gallery_image['id'] ?>" formnovalidate data-confirm="Hapus foto ini dari produk?">Hapus</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($current_photo_count > 0): ?>
                    <button class="btn btn-outline-danger btn-sm mb-3" type="submit" name="delete_all_product_images" value="1" formnovalidate data-confirm="Hapus semua foto produk? Produk akan menggunakan foto bawaan kategori.">Hapus semua foto</button>
                <?php endif; ?>
                <div data-photo-field>
                    <span class="form-label fw-bold d-block">Tambah foto lainnya (opsional)</span>
                    <input class="visually-hidden" id="foto_tambahan" name="foto_tambahan[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input data-photo-actions data-max-files="<?= $remaining_photo_slots ?>" data-max-total-size="7340032" multiple>
                    <?php if ($remaining_photo_slots > 0): ?>
                        <label class="btn btn-outline-primary btn-sm" for="foto_tambahan"><i class="fa-solid fa-plus me-1"></i>Tambah foto</label>
                    <?php else: ?>
                        <span class="btn btn-outline-primary btn-sm disabled"><i class="fa-solid fa-plus me-1"></i>Batas foto tercapai</span>
                    <?php endif; ?>
                    <div class="edit-photo-preview-box mt-2" data-image-preview></div>
                    <div class="form-text">Maksimal 5 foto per produk, 2 MB per foto, total unggahan 7 MB. Sisa slot: <?= $remaining_photo_slots ?>.</div>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-light border" href="produk_saya.php">Batal</a><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
