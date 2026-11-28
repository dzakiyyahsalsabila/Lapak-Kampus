<?php
require_once 'includes/app.php';
$user = require_login();
$page_title = 'Tambah Produk';
$active_page = 'my-products';
$category_stmt = $conn->prepare('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori');
$category_stmt->execute();
$categories = $category_stmt->get_result();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['nama_produk'] ?? ''));
    $category_choice = $_POST['category_id'] ?? '';
    $new_category_input = $_POST['new_category_name'] ?? '';
    $new_category_name = is_string($new_category_input) ? trim($new_category_input) : '';
    $price = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
    $condition = $_POST['kondisi'] ?? '';
    $description = trim((string) ($_POST['deskripsi'] ?? ''));
    $allowed_conditions = ['Baru', 'Bekas'];

    if ($name === '' || strlen($name) > 150 || $category_choice === '' || ($category_choice === 'new' && $new_category_name === '') || !$price || $price < 1 || !in_array($condition, $allowed_conditions, true) || $description === '') {
        $error = 'Lengkapi semua informasi produk dengan benar.';
    } else {
        $uploaded_filenames = [];
        $transaction_started = false;
        try {
            $category_id = resolve_product_category($_POST);
            $uploaded_filenames = save_product_image_uploads($_FILES['foto'] ?? [], 5, true);
            $cover_filename = $uploaded_filenames[0];
            $conn->begin_transaction();
            $transaction_started = true;
            $stmt = $conn->prepare('INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iississ', $user['id'], $category_id, $name, $description, $price, $condition, $cover_filename);
            $stmt->execute();
            $product_id = (int) $conn->insert_id;
            insert_product_gallery_images($product_id, array_slice($uploaded_filenames, 1));
            $conn->commit();
            $transaction_started = false;
            flash('success', 'Produk berhasil ditambahkan.');
            header('Location: produk_saya.php');
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($transaction_started) {
                $conn->rollback();
            }
            remove_product_image_files($uploaded_filenames);
            throw $exception;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            if ($transaction_started) {
                $conn->rollback();
            }
            remove_product_image_files($uploaded_filenames);
            $error = $exception->getMessage();
        }
    }
}
$posted_category_choice = $_POST['category_id'] ?? '';
$selected_category_id = is_string($posted_category_choice) || is_int($posted_category_choice)
    ? (string) $posted_category_choice
    : '';
$new_category_input = $_POST['new_category_name'] ?? '';
$new_category_name = is_string($new_category_input) ? $new_category_input : '';
require 'includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Mulai berjualan</span><h1 class="page-heading mt-1">Tambah produk</h1></div>
<div class="content-card">
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-bold" for="nama_produk">Nama produk</label><input class="form-control" id="nama_produk" name="nama_produk" maxlength="150" value="<?= e($_POST['nama_produk'] ?? '') ?>" required></div>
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
            <div class="col-md-6"><label class="form-label fw-bold" for="harga">Harga (Rp)</label><input class="form-control" id="harga" name="harga" type="number" min="1" step="1" value="<?= e($_POST['harga'] ?? '') ?>" required></div>
            <div class="col-md-6"><label class="form-label fw-bold" for="kondisi">Kondisi</label><select class="form-select" id="kondisi" name="kondisi" required><option value="Bekas">Bekas</option><option value="Baru" <?= ($_POST['kondisi'] ?? '') === 'Baru' ? 'selected' : '' ?>>Baru</option></select></div>
            <div class="col-12"><label class="form-label fw-bold" for="deskripsi">Deskripsi</label><textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required><?= e($_POST['deskripsi'] ?? '') ?></textarea></div>
            <div class="col-12">
                <label class="form-label fw-bold" for="foto">Foto produk</label>
                <div data-photo-field>
                    <div class="upload-zone" data-upload-zone>
                        <input class="visually-hidden" id="foto" name="foto[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input data-photo-actions data-max-files="5" data-max-total-size="7340032" multiple required>
                        <label class="upload-prompt" for="foto"><span class="upload-icon"><i class="fa-solid fa-plus"></i></span><strong data-file-name>Tambah foto produk (bisa pilih beberapa)</strong><small>JPG, PNG, atau WEBP · Maksimal 5 foto, 2 MB per foto, total 7 MB</small></label>
                        <div class="edit-photo-preview-box" data-image-preview></div>
                    </div>
                </div>
                <div class="form-text">Foto pertama menjadi foto utama; semua foto tampil di detail produk.</div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-light border" href="produk_saya.php">Batal</a><button class="btn btn-primary" type="submit">Simpan produk</button></div>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
