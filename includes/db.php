<?php

declare(strict_types=1);

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '@Ya24Mi05Ka26';
$dbName = 'rams';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan pada includes/db.php dan impor database/rams.sql.');
}

function db_stmt(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $db;
    $stmt = $db->prepare($sql);

    if ($types !== '') {
        $refs = [];

        foreach ($params as $key => &$value) {
            $refs[$key] = &$value;
        }

        $stmt->bind_param($types, ...$refs);
    }

    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, string $types = '', array $params = []): array
{
    $result = db_stmt($sql, $types, $params)->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $result = db_stmt($sql, $types, $params)->get_result();
    $row = $result->fetch_assoc();

    return $row ?: null;
}

function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_stmt($sql, $types, $params);

    return $stmt->affected_rows;
}
