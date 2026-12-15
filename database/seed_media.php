<?php
// Jalankan sekali melalui CLI: php database/seed_media.php "Nama Petugas" email@kampus.ac.id
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Jalankan skrip ini dari terminal.\n"); }
require_once __DIR__ . '/../includes/db.php';
if ($argc < 3) { fwrite(STDERR,"Pemakaian: php database/seed_media.php \"Nama Petugas\" email@kampus.ac.id\n"); exit(1); }
$name = trim($argv[1]); $email = strtolower(trim($argv[2]));
if ($name === '' || !filter_var($email,FILTER_VALIDATE_EMAIL)) { fwrite(STDERR,"Nama dan email harus valid.\n"); exit(1); }
if (db_one('SELECT id_pengguna FROM pengguna WHERE surel=?','s',[$email])) { fwrite(STDERR,"Email sudah terdaftar.\n"); exit(1); }
$password = bin2hex(random_bytes(6));
db_exec('INSERT INTO pengguna (nama_lengkap,surel,kata_sandi,peran) VALUES (?,?,?,\'media\')','sss',[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT,"Akun Tim Media berhasil dibuat.\nEmail: {$email}\nKata sandi sementara: {$password}\nGanti kata sandi setelah masuk.\n");
