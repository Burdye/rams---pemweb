<?php
// Membuat akun awal Tim Media melalui CLI: php database/seed_media.php "Nama Petugas" email@kampus.ac.id
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan skrip ini dari terminal.\n");
}

require_once __DIR__ . '/../includes/db.php';
global $db;

if ($argc < 3) {
    fwrite(STDERR, "Pemakaian: php database/seed_media.php \"Nama Petugas\" email@kampus.ac.id\n");
    exit(1);
}

$name = trim($argv[1]);
$email = strtolower(trim($argv[2]));
$validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

if ($name === '' || !$validEmail) {
    fwrite(STDERR, "Nama dan email harus valid.\n");
    exit(1);
}

$accountStatement = mysqli_prepare($db, 'SELECT id_pengguna FROM pengguna WHERE surel = ?');
mysqli_stmt_bind_param($accountStatement, 's', $email);
mysqli_stmt_execute($accountStatement);
$accountResult = mysqli_stmt_get_result($accountStatement);
$existingAccount = mysqli_fetch_assoc($accountResult);
mysqli_free_result($accountResult);
mysqli_stmt_close($accountStatement);

if ($existingAccount) {
    fwrite(STDERR, "Email sudah terdaftar.\n");
    exit(1);
}

$password = bin2hex(random_bytes(6));
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$insertStatement = mysqli_prepare(
    $db,
    'INSERT INTO pengguna (nama_lengkap, surel, kata_sandi, peran) VALUES (?, ?, ?, \'media\')'
);
mysqli_stmt_bind_param($insertStatement, 'sss', $name, $email, $passwordHash);
mysqli_stmt_execute($insertStatement);
mysqli_stmt_close($insertStatement);

fwrite(
    STDOUT,
    "Akun Tim Media berhasil dibuat.\n"
        . "Email: {$email}\n"
        . "Kata sandi sementara: {$password}\n"
        . "Ganti kata sandi setelah masuk.\n"
);
