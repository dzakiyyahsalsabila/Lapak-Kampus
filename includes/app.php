<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'nama' => (string) ($_SESSION['nama'] ?? 'Mahasiswa'),
        'username' => (string) ($_SESSION['username'] ?? ''),
        'nim' => (string) ($_SESSION['nim'] ?? ''),
        'email' => (string) ($_SESSION['email'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? 'Mahasiswa'),
    ];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }

    return $user;
}

function require_admin(): array
{
    $user = require_login();
    global $conn;

    $stmt = $conn->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    if (!$account || $account['role'] !== 'Admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk administrator.');
    }

    $_SESSION['role'] = $account['role'];
    $user['role'] = $account['role'];
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

function find_or_create_category(string $name): int
{
    global $conn;

    $name = trim($name);
    $length = preg_match_all('/./us', $name, $characters);
    if ($length === false || $length < 1 || $length > 50) {
        throw new InvalidArgumentException('Nama kategori harus berisi 1 sampai 50 karakter.');
    }

    $find = static function () use ($name): ?int {
        global $conn;
        $stmt = $conn->prepare('SELECT id FROM categories WHERE nama_kategori = ? LIMIT 1');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $category = $stmt->get_result()->fetch_assoc();
        return $category ? (int) $category['id'] : null;
    };

    $existing_id = $find();
    if ($existing_id !== null) {
        return $existing_id;
    }

    $insert = $conn->prepare('INSERT INTO categories (nama_kategori) VALUES (?)');
    $insert->bind_param('s', $name);
    try {
        $insert->execute();
        return (int) $conn->insert_id;
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() !== 1062) {
            throw $exception;
        }

        $existing_id = $find();
        if ($existing_id !== null) {
            return $existing_id;
        }
        throw $exception;
    }
}

function resolve_product_category(array $post): int
{
    global $conn;

    $choice = $post['category_id'] ?? '';
    if (!is_string($choice) && !is_int($choice)) {
        throw new InvalidArgumentException('Pilih satu kategori produk.');
    }

    if ((string) $choice === 'new') {
        $new_name = $post['new_category_name'] ?? '';
        if (!is_string($new_name)) {
            throw new InvalidArgumentException('Nama kategori baru tidak valid.');
        }
        return find_or_create_category($new_name);
    }

    $category_id = filter_var($choice, FILTER_VALIDATE_INT);
    if (!$category_id || $category_id < 1) {
        throw new InvalidArgumentException('Pilih kategori yang tersedia atau tambahkan kategori baru.');
    }

    $stmt = $conn->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $category_id);
    $stmt->execute();
    $category = $stmt->get_result()->fetch_assoc();
    if (!$category) {
        throw new InvalidArgumentException('Kategori yang dipilih tidak tersedia.');
    }

    return (int) $category['id'];
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function product_fallback_image(?string $category): string
{
    $category = strtolower((string) $category);
    if (strpos($category, 'laptop') !== false) {
        return 'assets/img/products/laptop-lenovo.jpg';
    }
    if (strpos($category, 'buku') !== false) {
        return 'assets/img/products/book-programming.jpg';
    }
    if (strpos($category, 'kipas') !== false) {
        return 'assets/img/products/fan-desk.jpg';
    }
    if (strpos($category, 'fashion') !== false) {
        return 'assets/img/products/jacket-campus.jpg';
    }
    if (strpos($category, 'kos') !== false) {
        return 'assets/img/products/study-lamp.jpg';
    }
    if (strpos($category, 'elektronik') !== false) {
        return 'assets/img/products/keyboard-electronic.jpg';
    }
    return 'assets/img/products/product-other.jpg';
}

function product_image(?string $filename, ?string $category = null): string
{
    if ($filename) {
        $basename = basename($filename);
        if (is_file(__DIR__ . '/../uploads/' . $basename)) {
            return 'uploads/' . rawurlencode($basename);
        }
        if (is_file(__DIR__ . '/../assets/img/products/' . $basename)) {
            return 'assets/img/products/' . rawurlencode($basename);
        }
        if (strtolower(pathinfo($basename, PATHINFO_EXTENSION)) === 'svg') {
            $photo_name = pathinfo($basename, PATHINFO_FILENAME) . '.jpg';
            if (is_file(__DIR__ . '/../assets/img/products/' . $photo_name)) {
                return 'assets/img/products/' . rawurlencode($photo_name);
            }
        }
    }

    return product_fallback_image($category);
}

function product_gallery_images(int $product_id): array
{
    global $conn;
    $stmt = $conn->prepare('SELECT id, foto, urutan FROM product_images WHERE product_id = ? ORDER BY urutan, id');
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function reindex_product_gallery(int $product_id): void
{
    global $conn;
    $images = product_gallery_images($product_id);
    $stmt = $conn->prepare('UPDATE product_images SET urutan = ? WHERE id = ? AND product_id = ?');
    foreach ($images as $index => $image) {
        $new_order = $index + 1;
        if ((int) $image['urutan'] !== $new_order) {
            $stmt->bind_param('iii', $new_order, $image['id'], $product_id);
            $stmt->execute();
        }
    }
}

function product_image_filenames(int $product_id): array
{
    global $conn;
    $filenames = [];
    $cover_stmt = $conn->prepare('SELECT foto FROM products WHERE id = ? LIMIT 1');
    $cover_stmt->bind_param('i', $product_id);
    $cover_stmt->execute();
    $cover = $cover_stmt->get_result()->fetch_assoc();
    if ($cover && $cover['foto'] !== '') {
        $filenames[] = $cover['foto'];
    }

    foreach (product_gallery_images($product_id) as $image) {
        $filenames[] = $image['foto'];
    }

    return $filenames;
}

function remove_product_image_files(array $filenames): void
{
    foreach ($filenames as $filename) {
        $basename = basename((string) $filename);
        $path = __DIR__ . '/../uploads/' . $basename;
        if ($basename !== '' && is_file($path) && !unlink($path)) {
            error_log('Unable to remove uploaded product image: ' . $basename);
        }
    }
}

function save_product_image_uploads(array $upload_field, int $maximum_count = 5, bool $required = false): array
{
    $names = $upload_field['name'] ?? null;
    if (!is_array($names)) {
        if ($required) {
            throw new InvalidArgumentException('Pilih minimal satu foto produk.');
        }
        return [];
    }

    $indexes = [];
    foreach ($names as $index => $name) {
        $upload_error = $upload_field['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($upload_error)) {
            throw new InvalidArgumentException('Data foto produk tidak valid.');
        }
        if ($upload_error !== UPLOAD_ERR_NO_FILE) {
            $indexes[] = $index;
        }
    }

    if (!$indexes) {
        if ($required) {
            throw new InvalidArgumentException('Pilih minimal satu foto produk.');
        }
        return [];
    }
    if ($maximum_count < 1) {
        throw new InvalidArgumentException('Produk sudah mencapai batas maksimal 5 foto.');
    }
    if (count($indexes) > $maximum_count) {
        throw new InvalidArgumentException('Pilih maksimal ' . $maximum_count . ' foto tambahan. Total produk maksimal 5 foto.');
    }

    $valid_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $total_size = 0;
    $validated_files = [];
    foreach ($indexes as $index) {
        $upload_error = $upload_field['error'][$index];
        if ($upload_error !== UPLOAD_ERR_OK) {
            if ($upload_error === UPLOAD_ERR_INI_SIZE || $upload_error === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('Ukuran setiap foto maksimal 2 MB.');
            }
            throw new InvalidArgumentException('Salah satu foto gagal diunggah. Silakan pilih ulang.');
        }

        $size = $upload_field['size'][$index] ?? null;
        $temporary_path = $upload_field['tmp_name'][$index] ?? '';
        if (!is_int($size) || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran setiap foto maksimal 2 MB.');
        }
        $total_size += $size;
        if ($total_size > 7 * 1024 * 1024) {
            throw new InvalidArgumentException('Total ukuran foto maksimal 7 MB.');
        }
        if (!is_string($temporary_path) || !is_file($temporary_path)) {
            throw new InvalidArgumentException('Salah satu foto gagal diunggah. Silakan pilih ulang.');
        }

        $mime = $finfo->file($temporary_path);
        if (!isset($valid_types[$mime]) || @getimagesize($temporary_path) === false) {
            throw new InvalidArgumentException('Format foto harus JPG, PNG, atau WEBP.');
        }
        $validated_files[] = [
            'temporary_path' => $temporary_path,
            'extension' => $valid_types[$mime],
        ];
    }

    $upload_dir = __DIR__ . '/../uploads';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $saved_filenames = [];
    try {
        foreach ($validated_files as $file) {
            $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
            if (!move_uploaded_file($file['temporary_path'], $upload_dir . '/' . $filename)) {
                throw new RuntimeException('Foto gagal disimpan. Periksa izin folder uploads.');
            }
            $saved_filenames[] = $filename;
        }
    } catch (Throwable $exception) {
        remove_product_image_files($saved_filenames);
        throw $exception;
    }

    return $saved_filenames;
}

function insert_product_gallery_images(int $product_id, array $filenames, int $starting_order = 1): void
{
    global $conn;
    if (!$filenames) {
        return;
    }

    $stmt = $conn->prepare('INSERT INTO product_images (product_id, foto, urutan) VALUES (?, ?, ?)');
    foreach ($filenames as $index => $filename) {
        $order = $starting_order + $index;
        $stmt->bind_param('isi', $product_id, $filename, $order);
        $stmt->execute();
    }
}

function category_icon(string $name): string
{
    $name = strtolower($name);
    if (strpos($name, 'laptop') !== false) {
        return 'fa-laptop';
    }
    if (strpos($name, 'buku') !== false) {
        return 'fa-book-open';
    }
    if (strpos($name, 'kipas') !== false) {
        return 'fa-fan';
    }
    if (strpos($name, 'fashion') !== false) {
        return 'fa-shirt';
    }
    if (strpos($name, 'elektronik') !== false) {
        return 'fa-keyboard';
    }
    if (strpos($name, 'kos') !== false) {
        return 'fa-house';
    }
    return 'fa-box';
}

function wa_link(string $number, string $message): string
{
    $number = preg_replace('/\D+/', '', $number);
    if (substr($number, 0, 1) === '0') {
        $number = '62' . substr($number, 1);
    }

    return 'https://wa.me/' . rawurlencode($number) . '?text=' . rawurlencode($message);
}
