<?php

declare(strict_types=1);

// Fungsi umum untuk tampilan, alamat, dan data aplikasi.

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Menghasilkan alamat aplikasi untuk pemasangan di root maupun subdirektori.
function rams_url(string $path): string
{
    $routes = [
        'login.php' => 'masuk.php',
        'register.php' => 'daftar.php',
        'logout.php' => 'keluar.php',
        'dashboard.php' => is_media() ? 'media/dasbor.php' : 'mahasiswa/dasbor.php',
        'submissions.php' => is_media() ? 'media/pengajuan.php' : 'mahasiswa/pengajuan.php',
        'detail.php' => is_media() ? 'media/detail_pengajuan.php' : 'mahasiswa/detail_pengajuan.php',
        'application_form.php' => str_contains($path, '?id=')
            ? 'mahasiswa/ubah_pengajuan.php'
            : 'mahasiswa/tambah_pengajuan.php',
        'history.php' => 'mahasiswa/pengajuan.php?halaman=riwayat',
        'profile.php' => 'index.php?halaman=profil',
        'report.php' => 'media/laporan.php',
        'users.php' => 'media/pengguna.php',
    ];
    $end = strcspn($path, '?#');
    $name = substr($path, 0, $end);
    $destination = $routes[$name] ?? $name;
    $suffix = substr($path, $end);
    $path = $destination . (str_contains($destination, '?') && str_starts_with($suffix, '?') ? '&' . substr($suffix, 1) : $suffix);

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $root = str_replace('\\', '/', dirname(__DIR__));
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $relative = str_starts_with($script, $root . '/') ? substr($script, strlen($root) + 1) : '';
    $suffix = '/' . $relative;
    $base = $relative !== '' && str_ends_with($scriptName, $suffix)
        ? substr($scriptName, 0, -strlen($suffix))
        : rtrim(dirname($scriptName), '/');

    return $base . '/' . $path;
}

function go(string $path): never
{
    header('Location: ' . rams_url($path));
    exit;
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
