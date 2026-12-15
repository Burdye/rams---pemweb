<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

layout_start('Pengaturan', '');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <a href="dashboard.php">Beranda</a>
            <b>·</b>
            <span>Pengaturan</span>
        </div>
        <h1>Pengaturan</h1>
        <p class="page-subtitle">Informasi akun dan aplikasi RAMS.</p>
    </div>
</div>

<div class="settings-grid">
    <section class="panel settings-card">
        <div class="settings-symbol">♙</div>
        <div>
            <span class="eyebrow">AKUN</span>
            <h2>Profil dan keamanan</h2>
            <p>Perbarui nama, email, NIM, atau kata sandi akun Anda.</p>
        </div>
        <a class="button button-secondary button-small" href="profile.php">
            Buka profil <span>→</span>
        </a>
    </section>

    <section class="panel settings-card">
        <div class="settings-symbol">ⓘ</div>
        <div>
            <span class="eyebrow">INFORMASI APLIKASI</span>
            <h2>Sistem Informasi Prestasi Mahasiswa</h2>
            <p>RAMS digunakan untuk mengelola pengajuan prestasi mahasiswa dan pencatatan publikasi.</p>
            <dl class="app-info-list">
                <div>
                    <dt>Versi aplikasi</dt>
                    <dd>1.0.0</dd>
                </div>
                <div>
                    <dt>Hak akses</dt>
                    <dd><?= is_media() ? 'Tim Media' : 'Mahasiswa' ?></dd>
                </div>
            </dl>
        </div>
    </section>
</div>
<?php layout_end(); ?>
