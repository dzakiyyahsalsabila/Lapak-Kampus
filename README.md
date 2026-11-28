# LapakKampus

Marketplace barang bekas mahasiswa berbasis PHP Native dan MySQL.

## Menjalankan di XAMPP

1. Letakkan folder proyek di `C:\xampp\htdocs\lapakkampus`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, pilih **Import**, lalu impor [database.sql](./database.sql). Skrip membuat database `lapakkampus`, tabel, kategori, dan contoh produk.
4. Buka `http://localhost/lapakkampus/`.
5. Untuk mencoba akun contoh, gunakan username `yona` dengan kata sandi `131125`. Kamu juga dapat membuat akun sendiri melalui halaman daftar.

Konfigurasi koneksi bawaan cocok untuk instalasi XAMPP standar (`localhost`, pengguna `root`, tanpa kata sandi). Sesuaikan nilai pada [koneksi.php](./koneksi.php) bila konfigurasi MySQL berbeda.

Untuk database lama, impor [database_product_images_migration.sql](./database_product_images_migration.sql) agar galeri foto produk aktif. Reset kata sandi memerlukan email keluar yang berfungsi. Impor juga [database_password_reset_migration.sql](./database_password_reset_migration.sql) untuk database lama. Untuk simulasi lokal tanpa SMTP, buka aplikasi dari `localhost` dan masukkan email akun yang terdaftar; formulir kata sandi baru akan langsung dibuka. Simulasi hanya tersedia dari perangkat lokal. Untuk penggunaan email sungguhan, atur `MAIL_FROM` ke alamat pengirim yang valid dan `APP_BASE_URL` ke URL aplikasi (misalnya `http://localhost/lapakkampus`); pada deployment gunakan URL HTTPS publik. Jika memakai Apache XAMPP, environment dapat diatur di konfigurasi Apache, misalnya:

```apache
SetEnv MAIL_FROM "no-reply@example.com"
SetEnv APP_BASE_URL "http://localhost/lapakkampus"
```

Pastikan PHP `mail()` dikonfigurasi untuk mengirim melalui SMTP/relay yang tersedia, lalu restart Apache. Di luar localhost, permintaan reset tidak diproses jika pengiriman email belum siap.

Jika database sudah dibuat sebelum kolom username ditambahkan, impor [database_username_migration.sql](./database_username_migration.sql) satu kali melalui phpMyAdmin. Pengguna lama mendapat username `user<ID>`; akun contoh diatur menjadi `yona`.

## Fitur

- Pendaftaran dengan username unik; masuk menggunakan username dan kata sandi. Email serta NIM tetap disimpan sebagai informasi akun.
- Pencarian, filter kategori, urutan harga, serta detail produk.
- Tambah, ubah, dan hapus produk milik akun sendiri, dengan galeri hingga 5 foto per produk.
- Keranjang tersimpan per pengguna dan checkout dengan COD kampus; produk Yoga mendukung QRIS, sedangkan produk Yona mendukung QR pembayaran DANA. Pembayaran QR tercatat menunggu verifikasi.
- Login menyediakan reset kata sandi satu kali melalui tautan email yang kedaluwarsa setelah 30 menit.
- Riwayat transaksi, profil, dan chat penjual melalui WhatsApp.
- Kategori produk dipilih satu per produk dari daftar kategori admin, atau penjual dapat menambahkan kategori baru dari formulir; kategori baru kemudian tersedia sebagai opsi dan pada filter katalog.
- Riwayat transaksi menyediakan ubah metode pembayaran/batalkan pesanan yang masih menunggu, serta hapus transaksi milik akun dengan item terkait.
- Profil menampilkan statistik produk/transaksi dan pratinjau unggah foto; tampilan menggunakan aksen gradasi biru-indigo-cyan.
- Dashboard admin menyediakan ringkasan aktivitas serta pengelolaan pengguna, produk, transaksi, dan kategori. Akses admin selalu diverifikasi kembali ke database.
- Upload foto JPG/PNG/WEBP dengan batas 2 MB dan tampilan responsif.
- Foto produk contoh berupa foto stok Pexels yang disimpan lokal, dengan sumber dan lisensi dicatat di [PHOTO_SOURCES.md](./assets/img/products/PHOTO_SOURCES.md). Foto pengguna tetap diutamakan; fallback foto mengikuti kategori.

## Mengaktifkan akun admin

1. Buat akun seperti biasa melalui halaman **Daftar**.
2. Di phpMyAdmin, pilih database `lapakkampus`, buka tab **SQL**, lalu jalankan perintah berikut dengan email akun yang akan dijadikan admin:

   ```sql
   UPDATE users SET role = 'Admin' WHERE email = 'email-kampus-anda@example.com';
   ```

3. Keluar lalu masuk kembali. Menu **Dashboard admin** akan muncul di sidebar.

Akun baru tetap dibuat sebagai `Mahasiswa`; pendaftaran publik tidak dapat memilih peran admin. Akun administrator tidak dapat dihapus atau diturunkan perannya dari panel admin untuk mencegah akses admin terkunci. Admin dapat mengelola akun mahasiswa, seluruh produk, transaksi, dan kategori.
