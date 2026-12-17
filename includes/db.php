<?php

declare(strict_types=1);

// Membuka koneksi MySQL dan menyediakan helper query prepared statement.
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

function db_stmt(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $db;
    $stmt = mysqli_prepare($db, $sql);

    if ($types !== '') {
        $refs = [];

        foreach ($params as $key => &$value) {
            $refs[$key] = &$value;
        }

        mysqli_stmt_bind_param($stmt, $types, ...$refs);
    }

    mysqli_stmt_execute($stmt);
    return $stmt;
}

function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_stmt($sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return $rows;
}

function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_stmt($sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_stmt($sql, $types, $params);
    $affectedRows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    return $affectedRows;
}
