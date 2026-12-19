<?php
declare(strict_types=1);

// Menyediakan sesi, autentikasi, validasi, dan helper umum aplikasi.
date_default_timezone_set('Asia/Makassar');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('rams_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']),
        'samesite' => 'Lax',
    ]);
    session_start();
}

global $db;
require_once __DIR__ . '/konfigurasi/basis_data.php';
require_once __DIR__ . '/komponen/helper.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_media(): bool
{
    return (current_user()['peran'] ?? '') === 'media';
}

require_once __DIR__ . '/pemeriksaan/cek_autentikasi.php';

require_once __DIR__ . '/pemeriksaan/cek_media.php';

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman untuk melanjutkan.');
    }
}

// Memproses formulir masuk.
function proses_masuk(): string
{
    global $db;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();

        $email = mb_strtolower(post('email'));
        $accountStatement = mysqli_prepare(
            $db,
            'SELECT id_pengguna, nama_lengkap, nomor_identitas, surel, kata_sandi, peran FROM pengguna WHERE surel = ?'
        );
        mysqli_stmt_bind_param($accountStatement, 's', $email);
        mysqli_stmt_execute($accountStatement);
        $accountResult = mysqli_stmt_get_result($accountStatement);
        $account = mysqli_fetch_assoc($accountResult);
        mysqli_free_result($accountResult);
        mysqli_stmt_close($accountStatement);

        if ($account && password_verify(post('password'), $account['kata_sandi'])) {
            session_regenerate_id(true);
            unset($account['kata_sandi']);
            $_SESSION['user'] = $account;
            go('dashboard.php');
        }

        $error = 'Email atau kata sandi tidak cocok.';
    }

    return $error;
}

// Menyiapkan pemrosesan formulir yang sudah masuk.
function mulai_aksi(array $aksiYangDiharapkan): array
{
    require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Metode tidak diizinkan.');
    }

    verify_csrf();

    $action = post('action');
    $uid = (int)current_user()['id_pengguna'];
    $media = is_media();

    if (!in_array($action, $aksiYangDiharapkan, true)) {
        http_response_code(400);
        exit('Aksi tidak dikenal.');
    }

    return [$action, $uid, $media];
}
