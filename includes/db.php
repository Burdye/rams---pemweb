<?php

declare(strict_types=1);

// Membuka koneksi MySQL untuk digunakan oleh halaman aplikasi.
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbName = 'rams';
$envPath = dirname(__DIR__) . '/.env';

if (!is_file($envPath)) {
    http_response_code(500);
    exit('File .env tidak ditemukan. Salin .env.example menjadi .env dan isi DB_PASSWORD.');
}

$env = parse_ini_file($envPath, false, INI_SCANNER_RAW);
if (!is_array($env) || !isset($env['DB_PASSWORD'])) {
    http_response_code(500);
    exit('DB_PASSWORD belum diatur di file .env.');
}
$dbPass = $env['DB_PASSWORD'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
    mysqli_set_charset($db, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan pada includes/db.php dan impor database/rams.sql.');
}

