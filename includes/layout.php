<?php
declare(strict_types=1);

function layout_start(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();
    $links = is_media()
        ? [['dashboard.php','Ikhtisar','⌂'],['submissions.php','Pengajuan','▤'],['report.php','Rekapitulasi','▥'],['users.php','Pengguna','♙']]
        : [['dashboard.php','Beranda','⌂'],['application_form.php','Ajukan Prestasi','＋'],['submissions.php','Pengajuan Saya','▤'],['profile.php','Profil Saya','♙']];
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f4f3f1"><title><?= e($title) ?> · RAMS</title>
        <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/style.css">
        <link rel="stylesheet" href="assets/css/brand.css">
        <link rel="stylesheet" href="assets/css/gold-theme.css">
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="dashboard.php"><img class="brand-logo" src="assets/images/logo-sistem-informasi.png" alt="Logo Sistem Informasi Universitas Pendidikan Ganesha"><span><b>RAMS</b><small>Recognition & Achievement<br>Management System</small></span></a>
            <div class="profile-mini"><span class="avatar"><?= e(initials($user['nama_lengkap'] ?? 'RAMS')) ?></span><span><b><?= e($user['nama_lengkap'] ?? '') ?></b><small><?= is_media() ? 'Tim Media' : 'Mahasiswa' ?></small></span><i class="online-dot"></i></div>
            <div class="nav-caption">MENU <?= is_media() ? 'MEDIA' : 'MAHASISWA' ?></div>
            <nav class="side-nav">
                <?php foreach ($links as [$href,$label,$icon]): ?>
                <a class="nav-link <?= $active === $href ? 'active' : '' ?>" href="<?= e($href) ?>"><span class="nav-icon"><?= e($icon) ?></span><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-spacer"></div>
            <div class="sidebar-promo"><div class="promo-orbit"></div><span class="eyebrow">RAMS · PRESTASI</span><h3>Setiap pencapaian punya cerita.</h3><p>Catat, pantau, dan rayakan langkah hebatmu.</p><span class="promo-arrow">↗</span></div>
            <a class="nav-link logout-link" href="logout.php"><span class="nav-icon">↪</span>Keluar</a>
        </aside>
        <main class="main-area">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Buka menu" data-menu-toggle>☰</button>
                <div class="top-brand"><span>RAMS</span><i></i> Recognition and Achievement Management System</div>
                <div class="top-actions"><button type="button" class="icon-button" aria-label="Notifikasi">♧<span class="notification-dot"></span></button><span class="top-divider"></span><div class="top-user"><span class="avatar avatar-small"><?= e(initials($user['nama_lengkap'] ?? 'RAMS')) ?></span><span><b><?= e($user['nama_lengkap'] ?? '') ?></b><small><?= is_media() ? 'Tim Media' : 'Mahasiswa' ?></small></span><span class="chevron">⌄</span></div></div>
            </header>
            <section class="page-content">
                <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><span><?= $flash['type'] === 'success' ? '✓' : '!' ?></span><?= e($flash['message']) ?><button type="button" data-dismiss aria-label="Tutup">×</button></div><?php endif; ?>
    <?php
}
function layout_end(): void
{
    ?>
            </section>
        </main>
    </div>
    <script src="assets/js/app.js" defer></script>
    </body></html>
    <?php
}
