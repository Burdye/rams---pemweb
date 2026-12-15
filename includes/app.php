<?php
declare(strict_types=1);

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

require_once __DIR__ . '/db.php';

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return $path === '' ? 'index.php' : $path;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_media(): bool
{
    return (current_user()['peran'] ?? '') === 'media';
}

function require_login(): void
{
    if (!current_user()) {
        go('login.php');
    }
}

function require_media(): void
{
    require_login();

    if (!is_media()) {
        http_response_code(403);
        exit('Halaman ini hanya dapat diakses Tim Media.');
    }
}

function go(string $path): never
{
    header('Location: ' . $path);
    exit;
}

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

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

function status_label(string $status): string
{
    $labels = [
        'terkirim' => 'Terkirim',
        'tolak' => 'Ditolak',
        'terbit' => 'Terbit',
    ];

    return $labels[$status] ?? ucfirst($status);
}

function status_class(string $status): string
{
    $classes = [
        'terkirim' => 'pending',
        'tolak' => 'rejected',
        'terbit' => 'published',
    ];

    return $classes[$status] ?? 'pending';
}

function category_subcategories(): array
{
    return [
        'akademik' => ['Kompetisi pemrograman', 'Karya tulis ilmiah', 'Olimpiade', 'Desain UI/UX', 'Penghargaan makalah terbaik', 'Inovasi'],
        'nonakademik' => ['Olahraga', 'Seni dan budaya', 'Kewirausahaan', 'Kepemimpinan', 'Minat dan bakat'],
    ];
}
function valid_http_url(string $value): bool
{
    $isValidUrl = filter_var($value, FILTER_VALIDATE_URL) !== false;
    $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));

    return $isValidUrl && in_array($scheme, ['http', 'https'], true);
}

function format_date(?string $value, bool $time = false): string
{
    if (!$value) {
        return '—';
    }

    $stamp = strtotime($value);

    if (!$stamp) {
        return e($value);
    }

    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $label = date('j', $stamp) . ' ' . $months[(int)date('n', $stamp)] . ' ' . date('Y', $stamp);

    return $time ? $label . ', ' . date('H:i', $stamp) : $label;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? 'R', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
