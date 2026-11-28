<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'lapakkampus';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $koneksi = mysqli_connect($host, $user, $pass, $db);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database lapakkampus sudah diimpor.');
}

mysqli_set_charset($koneksi, 'utf8mb4');
$conn = $koneksi;