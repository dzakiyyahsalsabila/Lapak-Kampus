CREATE DATABASE IF NOT EXISTS lapakkampus
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE lapakkampus;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL,
    nim VARCHAR(30) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    no_whatsapp VARCHAR(20) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'Mahasiswa',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_nim (nim),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token_hash (token_hash),
    KEY idx_password_reset_user_created (user_id, created_at),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kategori VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (nama_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    kondisi ENUM('Baru','Bekas') NOT NULL DEFAULT 'Bekas',
    foto VARCHAR(255) NOT NULL,
    status_cod TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_user (user_id),
    KEY idx_products_category (category_id),
    KEY idx_products_created (created_at),
    CONSTRAINT fk_products_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    foto VARCHAR(255) NOT NULL,
    urutan SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_images_order (product_id, urutan),
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    jumlah INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cart_user_product (user_id, product_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    metode_pembayaran VARCHAR(50) NOT NULL,
    total_harga DECIMAL(12,2) NOT NULL,
    status_pesanan VARCHAR(50) NOT NULL DEFAULT 'Menunggu Pembayaran',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user (user_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    nama_produk VARCHAR(150) NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_profile_photos (
    user_id INT UNSIGNED NOT NULL,
    foto VARCHAR(255) NOT NULL,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_profile_photo_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (id, nama_kategori) VALUES
    (1, 'Laptop'),
    (2, 'Buku & Alat Kuliah'),
    (3, 'Kipas Angin'),
    (4, 'Perlengkapan Kos'),
    (5, 'Fashion'),
    (6, 'Elektronik');

UPDATE categories SET nama_kategori = 'Laptop' WHERE id = 1;

UPDATE users
SET nama = 'Yona',
    username = 'yona',
    nim = 'YONA2026',
    email = 'yona@lapakkampus.local',
    password = '$2y$10$1QDLR55ps8jmvf6mNsQwueZiJrI6GH4iSEe7nNdLcVf7srVhW9K/G'
WHERE email = 'demo@lapakkampus.local';

INSERT IGNORE INTO users (nama, username, nim, email, password, no_whatsapp, role)
VALUES (
    'Yona',
    'yona',
    'YONA2026',
    'yona@lapakkampus.local',
    '$2y$10$1QDLR55ps8jmvf6mNsQwueZiJrI6GH4iSEe7nNdLcVf7srVhW9K/G',
    '6281234567890',
    'Mahasiswa'
);

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Laptop Lenovo ThinkPad', 'Laptop untuk kebutuhan kuliah. Kondisi bekas terawat, cocok untuk belajar dan mengerjakan tugas.', 3250000, 'Bekas', 'laptop-lenovo.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Laptop'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Laptop Lenovo ThinkPad');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Buku Pengantar Pemrograman', 'Buku pengantar pemrograman, isi masih lengkap dan rapi.', 65000, 'Bekas', 'book-programming.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Buku & Alat Kuliah'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Buku Pengantar Pemrograman');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Kipas Angin Meja', 'Kipas angin meja untuk kamar kos, berfungsi normal.', 90000, 'Bekas', 'fan-desk.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Kipas Angin'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Kipas Angin Meja');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Lampu Belajar LED', 'Lampu belajar hemat energi, cocok untuk meja belajar di kos.', 45000, 'Bekas', 'study-lamp.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Perlengkapan Kos'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Lampu Belajar LED');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Jaket Kampus', 'Jaket kasual kondisi baik, nyaman digunakan sehari-hari.', 80000, 'Bekas', 'jacket-campus.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Fashion'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Jaket Kampus');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'ASUS VivoBook 14', 'Laptop ringan untuk tugas kuliah dan aktivitas harian. Kondisi bekas terawat.', 4250000, 'Bekas', 'laptop-asus.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Laptop'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'ASUS VivoBook 14');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Acer Aspire 3', 'Laptop untuk belajar dan mengerjakan tugas, kondisi bekas masih baik.', 3800000, 'Bekas', 'laptop-acer.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Laptop'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Acer Aspire 3');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'HP Pavilion 14', 'Laptop ringkas untuk kuliah dan kerja harian, kondisi bekas terawat.', 4600000, 'Bekas', 'laptop-hp.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Laptop'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'HP Pavilion 14');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Keyboard Mechanical', 'Keyboard mekanik untuk mengetik dan belajar, semua tombol berfungsi.', 175000, 'Bekas', 'keyboard-electronic.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Elektronik'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Keyboard Mechanical');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Headset Kuliah', 'Headset ringan untuk kelas online dan mendengarkan materi.', 95000, 'Bekas', 'headphones-electronic.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Elektronik'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Headset Kuliah');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Tas Ransel Kampus', 'Tas ransel untuk membawa laptop dan perlengkapan kuliah, kondisi masih bagus.', 130000, 'Bekas', 'backpack-campus.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Fashion'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Tas Ransel Kampus');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Novel Bekas Favorit', 'Novel bekas dengan halaman lengkap dan kondisi sampul yang masih rapi.', 35000, 'Bekas', 'novel.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Buku & Alat Kuliah'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Novel Bekas Favorit');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Kipas Angin Berdiri', 'Kipas angin berdiri untuk kamar kos, kecepatan angin dapat diatur.', 160000, 'Bekas', 'fan-standing.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Kipas Angin'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Kipas Angin Berdiri');

INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga, kondisi, foto)
SELECT u.id, c.id, 'Setrika Praktis', 'Setrika untuk kebutuhan di kos, berfungsi normal dan siap digunakan.', 70000, 'Bekas', 'iron-room.jpg'
FROM users u JOIN categories c ON c.nama_kategori = 'Perlengkapan Kos'
WHERE u.email = 'yona@lapakkampus.local'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.user_id = u.id AND p.nama_produk = 'Setrika Praktis');

UPDATE products p JOIN users u ON u.id = p.user_id
SET p.foto = CASE p.nama_produk
    WHEN 'Laptop Lenovo ThinkPad' THEN 'laptop-lenovo.jpg'
    WHEN 'Buku Pengantar Pemrograman' THEN 'book-programming.jpg'
    WHEN 'Kipas Angin Meja' THEN 'fan-desk.jpg'
    WHEN 'Lampu Belajar LED' THEN 'study-lamp.jpg'
    WHEN 'Jaket Kampus' THEN 'jacket-campus.jpg'
    WHEN 'ASUS VivoBook 14' THEN 'laptop-asus.jpg'
    WHEN 'Acer Aspire 3' THEN 'laptop-acer.jpg'
    WHEN 'HP Pavilion 14' THEN 'laptop-hp.jpg'
    WHEN 'Keyboard Mechanical' THEN 'keyboard-electronic.jpg'
    WHEN 'Headset Kuliah' THEN 'headphones-electronic.jpg'
    WHEN 'Tas Ransel Kampus' THEN 'backpack-campus.jpg'
    WHEN 'Novel Bekas Favorit' THEN 'novel.jpg'
    WHEN 'Kipas Angin Berdiri' THEN 'fan-standing.jpg'
    WHEN 'Setrika Praktis' THEN 'iron-room.jpg'
END
WHERE u.email = 'yona@lapakkampus.local'
  AND p.nama_produk IN (
      'Laptop Lenovo ThinkPad', 'Buku Pengantar Pemrograman', 'Kipas Angin Meja',
      'Lampu Belajar LED', 'Jaket Kampus', 'ASUS VivoBook 14', 'Acer Aspire 3',
      'HP Pavilion 14', 'Keyboard Mechanical', 'Headset Kuliah', 'Tas Ransel Kampus',
      'Novel Bekas Favorit', 'Kipas Angin Berdiri', 'Setrika Praktis'
  );
