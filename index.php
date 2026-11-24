<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Ambil data produk beserta informasi penjual dari tabel users
$query = "SELECT products.*, users.nama AS nama_penjual, users.nim FROM products JOIN users ON products.user_id = users.id ORDER BY products.id DESC";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Beranda - LapakKampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        /* Sidebar Styling */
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
        /* Main Content Wrapper */
        .main-content {
            margin-left: 250px;
            padding: 20px 30px;
        }
        /* Top Navbar */
        .top-navbar {
            background: #ffffff;
            padding: 12px 30px;
            border-bottom: 1px solid #dee2e6;
            margin-left: 250px;
            position: sticky;
            top: 0;
            z-index: 99;
        }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .main-content, .top-navbar { margin-left: 0; }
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
                <a class="nav-link active" href="index.php"><i class="fa-solid fa-house"></i> Beranda</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fa-solid fa-tags"></i> Kategori</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fa-solid fa-box"></i> Produk Saya</a>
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
        
        <!-- Banner COD di Kampus di Sidebar Bawah -->
        <div class="p-3 m-3 bg-light rounded border text-center">
            <i class="fa-solid fa-handshake text-primary fs-3 mb-2"></i>
            <h6 class="fw-bold mb-1">COD di Kampus</h6>
            <p class="text-muted small mb-0">Transaksi aman langsung bertemu di area kampus.</p>
        </div>
    </div>

    <!-- NAVBAR ATAS -->
    <div class="top-navbar d-flex justify-content-between align-items-center shadow-sm">
        <div class="input-group" style="max-width: 350px;">
            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" class="form-control bg-light border-start-0" placeholder="Cari barang...">
        </div>
        <div class="d-flex align-items-center gap-3">
            <i class="fa-regular fa-bell fs-5 text-secondary" style="cursor: pointer;"></i>
            <div class="d-flex align-items-center gap-2">
                <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center fw-bold" style="width: 35px; height: 35px;">
                    <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                </div>
                <span class="fw-semibold text-dark d-none d-sm-inline"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
            </div>
        </div>
    </div>

    <!-- KONTEN UTAMA -->
    <div class="main-content">
        
        <!-- HERO BANNER -->
        <div class="card bg-primary text-white border-0 shadow-sm p-4 mb-4 rounded-4 position-relative overflow-hidden">
            <div style="max-width: 600px; z-index: 2;">
                <h1 class="fw-bold display-6">LapakKampus</h1>
                <p class="lead mb-3">Marketplace Barang Bekas Mahasiswa[cite: 6]. Jual • Beli • Hemat![cite: 6]</p>
                <a href="tambah_produk.php" class="btn btn-light text-primary fw-bold px-4 py-2 rounded-pill shadow-sm">+ Jual Barang Sekarang</a>
            </div>
        </div>

        <!-- SECTION KATEGORI -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark m-0">Kategori</h5>
            <a href="#" class="text-decoration-none text-primary small fw-semibold">Lihat Semua &rarr;</a>
        </div>
        <div class="row g-3 mb-4 text-center">
            <?php 
            $kategori_list = [
                ['nama' => 'Laptop', 'icon' => 'fa-laptop'],
                ['nama' => 'Buku', 'icon' => 'fa-book'],
                ['nama' => 'Kipas Angin', 'icon' => 'fa-fan'],
                ['nama' => 'Perlengkapan Kos', 'icon' => 'fa-bed'],
                ['nama' => 'Fashion', 'icon' => 'fa-shirt']
            ];
            foreach($kategori_list as $kat) {
            ?>
                <div class="col">
                    <div class="card border-0 shadow-sm py-3 h-150 bg-white rounded-3 hover-shadow" style="cursor: pointer;">
                        <div class="text-primary fs-3 mb-2"><i class="fa-solid <?php echo $kat['icon']; ?>"></i></div>
                        <span class="small fw-semibold text-secondary"><?php echo $kat['nama']; ?></span>
                    </div>
                </div>
            <?php } ?>
        </div>

        <!-- SECTION PRODUK TERBARU -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark m-0">Produk Terbaru</h5>
            <a href="#" class="text-decoration-none text-primary small fw-semibold">Lihat Semua &rarr;</a>
        </div>

        <div class="row">
            <?php if (mysqli_num_rows($result) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 shadow-sm border-0 rounded-3 overflow-hidden">
                            <img src="uploads/<?php echo htmlspecialchars($row['foto']); ?>" class="card-img-top" alt="Foto Produk" style="height: 180px; object-fit: cover;">
                            <div class="card-body d-flex flex-column p-3">
                                <span class="badge bg-light text-primary border align-self-start mb-2"><?php echo htmlspecialchars($row['kategori']); ?></span>
                                <h6 class="card-title fw-bold text-dark mb-1"><?php echo htmlspecialchars($row['nama_produk']); ?></h6>
                                <h6 class="text-primary fw-bold mb-2">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></h6>
                                <p class="card-text text-muted small flex-grow-1" style="font-size: 0.85rem;"><?php echo htmlspecialchars(substr($row['deskripsi'], 0, 60)); ?>...</p>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <small class="text-muted" style="font-size: 0.75rem;">Penjual: <?php echo htmlspecialchars($row['nama_penjual']); ?></small>
                                    <div class="d-flex gap-1">
                                        <a href="https://wa.me/?text=Halo,%20saya%20tertarik%20dengan%20produk%20<?php echo urlencode($row['nama_produk']); ?>" target="_blank" class="btn btn-success btn-sm px-2 py-1" style="font-size: 0.75rem;"><i class="fa-brands fa-whatsapp"></i> Chat WA</a>
                                        <a href="#" class="btn btn-outline-primary btn-sm px-2 py-1" style="font-size: 0.75rem;">Detail</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="col-12 text-center py-5 bg-white rounded-3 shadow-sm">
                    <i class="fa-solid fa-box-open text-muted display-4 mb-3"></i>
                    <p class="text-muted fs-5">Belum ada produk yang dijual saat ini.</p>
                    <a href="tambah_produk.php" class="btn btn-primary btn-sm px-4">Tambah Produk Sekarang</a>
                </div>
            <?php } ?>
        </div>

    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>