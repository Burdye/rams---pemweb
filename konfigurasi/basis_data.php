<?php

declare(strict_types=1);

// Membuka koneksi MySQL untuk digunakan oleh halaman aplikasi.
$dbHost = 'localhost';
$dbUser = 'sites';
$dbName = 'rams_3_a_sgr';

$dbPass = "SN2etEPaTGBj1hT0iFNGe5G0R";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
    mysqli_set_charset($db, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan pada konfigurasi/basis_data.php dan impor basis_data/rams.sql.');
}
