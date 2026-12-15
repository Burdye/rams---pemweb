<?php
declare(strict_types=1);

function nav_icon(string $name): string
{
    $icons = [
        'home' => '<path d="m3 10 9-7 9 7"/><path d="M5 9v11h14V9"/><path d="M9 20v-6h6v6"/>',
        'add' => '<path d="M12 5v14M5 12h14"/>',
        'list' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h9M8 13h9M8 17h6"/><path d="M6 9h.01M6 13h.01M6 17h.01"/>',
        'history' => '<circle cx="12" cy="8" r="5"/><path d="m8.5 12-1.5 9 5-3 5 3-1.5-9"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'report' => '<path d="M4 20V11M10 20V5M16 20v-7M22 20H2"/>',
        'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 7M17 14a5.5 5.5 0 0 1 4.5 5.5"/>',
        'logout' => '<path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5"/><path d="M14 16l4-4-4-4M8 12h10"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1A7 7 0 0 1 7 13l-1.8-.3V9.9L7 9.6a7 7 0 0 1 .7-1.8L6.3 6.7l1.4-2.4 1.7.7a8 8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 .7 1.8l1.8.3v2.8l-1.8.3a7 7 0 0 1-.7 1.8Z"/>',
        'bell' => '<path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];

    $paths = $icons[$name] ?? $icons['list'];

    return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
        . $paths
        . '</svg>';
}

function layout_start(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();

    $mediaLinks = [
        ['dashboard.php', 'Ikhtisar', 'dashboard'],
        ['submissions.php', 'Pengajuan', 'list'],
        ['report.php', 'Rekapitulasi', 'report'],
        ['users.php', 'Pengguna', 'people'],
    ];
    $studentLinks = [
        ['dashboard.php', 'Beranda', 'home'],
        ['application_form.php', 'Pengajuan Baru', 'add'],
        ['submissions.php', 'Daftar Pengajuan', 'list'],
        ['history.php', 'Riwayat Prestasi', 'history'],
        ['profile.php', 'Profil Saya', 'user'],
    ];
    $links = is_media() ? $mediaLinks : $studentLinks;
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f4f3f1">
        <title><?= e($title) ?> · RAMS</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/style.css">
        <link rel="stylesheet" href="assets/css/brand.css">
        <link rel="stylesheet" href="assets/css/gold-theme.css">
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="dashboard.php">
                <img class="brand-logo" src="assets/images/logo-sistem-informasi.png" alt="Logo Sistem Informasi Universitas Pendidikan Ganesha">
                <span>
                    <b>RAMS</b>
                    <small>Sistem Informasi Prestasi<br>Mahasiswa</small>
                </span>
            </a>

            <div class="nav-caption">MENU <?= is_media() ? 'MEDIA' : 'MAHASISWA' ?></div>
            <nav class="side-nav">
                <?php foreach ($links as [$href, $label, $icon]): ?>
                    <a class="nav-link <?= $active === $href ? 'active' : '' ?>" href="<?= e($href) ?>">
                        <span class="nav-icon"><?= nav_icon($icon) ?></span>
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-spacer"></div>
            <div class="sidebar-promo">
                <div class="promo-orbit"></div>
                <span class="eyebrow">SISTEM INFORMASI</span>
                <h3>Sistem Informasi Prestasi</h3>
                <p>Pendataan dan pemantauan prestasi mahasiswa.</p>
                <span class="promo-arrow">↗</span>
            </div>

            <a class="nav-link logout-link" href="logout.php">
                <span class="nav-icon"><?= nav_icon('logout') ?></span>
                Keluar
            </a>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Buka menu" data-menu-toggle>☰</button>
                <div class="top-brand">
                    <span>RAMS</span>
                    <i></i>
                    Sistem Informasi Prestasi Mahasiswa
                </div>

                <div class="top-actions">
                    <button type="button" class="icon-button" aria-label="Notifikasi">
                        <?= nav_icon('bell') ?>
                        <span class="notification-dot"></span>
                    </button>
                    <span class="top-divider"></span>

                    <div class="user-menu-wrap">
                        <button
                            class="top-user user-menu-toggle"
                            type="button"
                            data-user-menu-toggle
                            aria-haspopup="menu"
                            aria-expanded="false"
                        >
                            <span class="avatar avatar-small"><?= e(initials($user['nama_lengkap'] ?? 'RAMS')) ?></span>
                            <span>
                                <b><?= e($user['nama_lengkap'] ?? '') ?></b>
                                <small><?= is_media() ? 'Tim Media' : 'Mahasiswa' ?></small>
                            </span>
                            <span class="chevron">⌄</span>
                        </button>

                        <div class="user-menu-panel" data-user-menu role="menu" hidden>
                            <div class="user-menu-heading">
                                <span class="avatar avatar-small"><?= e(initials($user['nama_lengkap'] ?? 'RAMS')) ?></span>
                                <span>
                                    <b><?= e($user['nama_lengkap'] ?? '') ?></b>
                                    <small><?= is_media() ? 'Tim Media' : 'Mahasiswa' ?></small>
                                </span>
                            </div>
                            <a class="user-menu-link" role="menuitem" href="profile.php">
                                <span><?= nav_icon('user') ?></span>
                                Profil dan keamanan
                            </a>
                            <a class="user-menu-link" role="menuitem" href="settings.php">
                                <span><?= nav_icon('settings') ?></span>
                                Pengaturan
                            </a>
                            <div class="menu-version">
                                <span>Versi aplikasi</span>
                                <b>RAMS 1.0.0</b>
                            </div>
                            <a class="user-menu-link user-menu-logout" role="menuitem" href="logout.php">
                                <span><?= nav_icon('logout') ?></span>
                                Keluar
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <section class="page-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="status">
                        <span><?= $flash['type'] === 'success' ? '✓' : '!' ?></span>
                        <?= e($flash['message']) ?>
                        <button type="button" data-dismiss aria-label="Tutup">×</button>
                    </div>
                <?php endif; ?>
    <?php
}

function layout_end(): void
{
    ?>
            </section>
        </main>
    </div>
    <script src="assets/js/app.js" defer></script>
    </body>
    </html>
    <?php
}
