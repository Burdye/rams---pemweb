<?php

declare(strict_types=1);

// Membuka koneksi MySQL untuk digunakan oleh halaman aplikasi.
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '@Ya24Mi05Ka26';
$dbName = 'rams';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
    mysqli_set_charset($db, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan pada includes/db.php dan impor database/rams.sql.');
}

