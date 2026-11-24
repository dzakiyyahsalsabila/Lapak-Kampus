<?php
include 'koneksi.php';

if (isset($_POST['register'])) {
    $nama        = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $nim         = mysqli_real_escape_string($koneksi, $_POST['nim']);
    $email       = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password    = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $no_whatsapp = mysqli_real_escape_string($koneksi, $_POST['no_whatsapp']);
    $role        = 'Mahasiswa';

    $cek_email = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        $error = "Email sudah terdaftar! Gunakan email lain.";
    } else {
        $query = "INSERT INTO users (nama, nim, email, password, no_whatsapp, role) VALUES ('$nama', '$nim', '$email', '$password', '$no_whatsapp', '$role')";
        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Registrasi berhasil! Silakan Login.'); window.location='login.php';</script>";
        } else {
            $error = "Pendaftaran gagal: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - LapakKampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow p-4" style="width: 400px;">
        <h3 class="text-center mb-3 text-primary fw-bold">LapakKampus</h3>
        <p class="text-center text-muted mb-4">Daftar Akun Mahasiswa</p>

        <?php if (isset($error)) { echo "<div class='alert alert-danger'>$error</div>"; } ?>

        <form method="POST">
            <div class="mb-3">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>NIM</label>
                <input type="text" name="nim" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Email Kampus</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>No. WhatsApp</label>
                <input type="text" name="no_whatsapp" class="form-control" placeholder="08xxxxxxxxxx" required>
            </div>
            <button type="submit" name="register" class="btn btn-primary w-100">Daftar Sekarang</button>
        </form>
        <div class="text-center mt-3">
            <small>Sudah punya akun? <a href="login.php">Login di sini</a></small>
        </div>
    </div>
</body>
</html>