<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$error = "";
$sukses = "";

if (isset($_POST['submit'])) {
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $kategori    = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga       = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $deskripsi   = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $user_id     = $_SESSION['user_id']; // ID user yang sedang login

    // Proses Upload Foto
    $nama_file   = $_FILES['foto']['name'];
    $ukuran_file = $_FILES['foto']['size'];
    $tmp_file    = $_FILES['foto']['tmp_name'];
    $ekstensi    = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $ekstensi_valid = ['jpg', 'jpeg', 'png'];

    if (in_array($ekstensi, $ekstensi_valid)) {
        if ($ukuran_file <= 2 * 1024 * 1024) { // Maksimal 2MB
            $nama_file_baru = uniqid() . '.' . $ekstensi;
            
            // Pastikan folder 'uploads' sudah ada
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            if (move_uploaded_file($tmp_file, 'uploads/' . $nama_file_baru)) {
                $query = "INSERT INTO products (user_id, nama_produk, kategori, harga, deskripsi, foto) 
                          VALUES ('$user_id', '$nama_produk', '$kategori', '$harga', '$deskripsi', '$nama_file_baru')";
                
                if (mysqli_query($koneksi, $query)) {
                    $sukses = "Produk berhasil ditambahkan!";
                    header("refresh:2;url=index.php");
                } else {
                    $error = "Gagal menyimpan ke database: " . mysqli_error($koneksi);
                }
            } else {
                $error = "Gagal mengupload gambar.";
            }
        } else {
            $error = "Ukuran gambar terlalu besar! Maksimal 2MB.";
        }
    } else {
        $error = "Format file tidak didukung! Gunakan JPG, JPEG, atau PNG.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Produk - LapakKampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar {
            min-height: 100vh;
            background: #ffffff;
            border-right: 1px solid #dee2e6;
            position: fixed;
            width: 250px;
            top: 0;
            left: 0;
            padding-top: 20px;
            z-index: 100;
        }
        .sidebar .brand {
            font-size: 1.25rem;
            font-weight: bold;
            color: #0d6efd;
            padding: 0 20px 20px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar .nav-link {
            color: #495057;
            padding: 12px 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #0d6efd;
            background-color: #f1f8ff;
            border-right: 4px solid #0d6efd;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
        }
        .top-navbar {
            background: #ffffff;
            padding: 12px 30px;
            border-bottom: 1px solid #dee2e6;
            margin-left: 250px;
            position: sticky;
            top: 0;
            z-index: 99;
        }
    </style>
</head>
<body>

    <!-- SIDEBAR KIRI -->
    <div class="sidebar d-none d-md-block shadow-sm">
        <div class="brand">
            <i class="fa-solid fa-graduation-cap"></i> LapakKampus
        </div>
        <ul class="nav flex-column mt-2">
            <li class="nav-item">
                <a class="nav-link" href="index.php"><i class="fa-solid fa-house"></i> Beranda</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fa-solid fa-tags"></i> Kategori</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="tambah_produk.php"><i class="fa-solid fa-box"></i> Produk Saya</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fa-solid fa-comments"></i> Chat</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fa-solid fa-user"></i> Profil</a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </li>
        </ul>
    </div>

    <!-- NAVBAR ATAS -->
    <div class="top-navbar d-flex justify-content-between align-items-center shadow-sm">
        <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-plus-circle text-primary"></i> Tambah Produk</h5>
        <div class="d-flex align-items-center gap-2">
            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center fw-bold" style="width: 35px; height: 35px;">
                <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
            </div>
            <span class="fw-semibold text-dark"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
        </div>
    </div>

    <!-- KONTEN UTAMA -->
    <div class="main-content">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    
                    <?php if ($error) { ?>
                        <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
                    <?php } ?>
                    <?php if ($sukses) { ?>
                        <div class="alert alert-success" role="alert"><?php echo $sukses; ?> Mengalihkan ke beranda...</div>
                    <?php } ?>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_produk" placeholder="Contoh: Laptop Asus X441U" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select" name="kategori" required>
                                <option value="" selected disabled>Pilih kategori</option>
                                <option value="Laptop">Laptop</option>
                                <option value="Buku">Buku</option>
                                <option value="Kipas Angin">Kipas Angin</option>
                                <option value="Perlengkapan Kos">Perlengkapan Kos</option>
                                <option value="Fashion">Fashion</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="harga" placeholder="Contoh: 3500000" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Deskripsi Produk <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="deskripsi" rows="4" placeholder="Jelaskan kondisi barang, kelengkapan, dll..." required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Foto Produk (PNG, JPG, Max 2MB) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="foto" accept=".jpg, .jpeg, .png" required>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-light border px-4">Batal</a>
                            <button type="submit" name="submit" class="btn btn-primary px-4 fw-semibold">Simpan Produk</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>