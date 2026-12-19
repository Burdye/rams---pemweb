<?php
// Mengakhiri sesi pengguna dan mengarahkan kembali ke halaman masuk.
require_once __DIR__ . '/autentikasi.php';

$_SESSION = [];
session_destroy();

go('login.php');
