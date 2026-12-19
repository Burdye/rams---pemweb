<?php
// Menangani pendaftaran akun mahasiswa.
require_once __DIR__ . '/autentikasi.php';
global $db;

if (current_user()) {
    go('dashboard.php');
}

$error = '';

require __DIR__ . '/proses_daftar.php';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · RAMS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(rams_url('aset/css/gaya.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-frame">
        <aside class="auth-aside">
            <img class="auth-geometric-art" src="<?= e(rams_url('aset/gambar/auth-geometric-art.svg')) ?>" alt="" aria-hidden="true">
            <div class="auth-gallery-heading">
                <span>CAPAIAN MAHASISWA</span>
                <p>Prestasi mahasiswa Universitas Pendidikan Ganesha.</p>
            </div>
            <div class="auth-achievement-gallery">
                <figure class="auth-achievement auth-achievement-one">
                    <img src="<?= e(rams_url('aset/gambar/auth-achievement-finalist.jpg')) ?>" alt="Poster capaian mahasiswa sebagai Top 30 Finalis IYEEA 2026">
                </figure>
                <figure class="auth-achievement auth-achievement-two">
                    <img src="<?= e(rams_url('aset/gambar/auth-achievement-research.jpg')) ?>" alt="Poster capaian mahasiswa dengan Gold Medal dan Best Presentation pada YESC 2026">
                </figure>
            </div>
        </aside>

        <main class="auth-main">
            <a class="auth-form-brand" href="<?= e(rams_url('login.php')) ?>" aria-label="RAMS">
                <img src="<?= e(rams_url('aset/gambar/logo-sistem-informasi.png')) ?>" alt="">
                <span>RAMS</span>
            </a>
            <div class="auth-card">
                <nav class="auth-mode-toggle" aria-label="Pilih halaman autentikasi">
                    <a href="<?= e(rams_url('login.php')) ?>">Masuk</a>
                    <a class="is-active" href="<?= e(rams_url('register.php')) ?>" aria-current="page">Daftar</a>
                </nav>
                <div class="auth-intro">
                    <h1>Buat akun mahasiswa</h1>
                    <p>Daftar untuk mulai mencatat dan memantau prestasi mahasiswa.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span>!</span>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="auth-form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <label>
                        Nama lengkap
                        <input class="input" name="nama_lengkap" placeholder="Nama sesuai identitas" required value="<?= e($_POST['nama_lengkap'] ?? '') ?>">
                    </label>
                    <label>
                        NIM
                        <input class="input" name="nomor_identitas" placeholder="Nomor induk mahasiswa" required value="<?= e($_POST['nomor_identitas'] ?? '') ?>">
                    </label>
                    <label>
                        Email kampus
                        <input class="input" type="email" name="email" placeholder="nama@kampus.ac.id" required value="<?= e($_POST['email'] ?? '') ?>">
                    </label>
                    <label>
                        Kata sandi
                        <span class="input-wrap">
                            <input type="password" name="password" placeholder="Minimal 8 karakter" required minlength="8">
                            <button type="button" class="password-toggle" data-password-toggle>lihat</button>
                        </span>
                    </label>

                    <button class="button button-primary button-wide" type="submit">Daftar</button>
                </form>
            </div>

            <footer class="auth-copyright">© Universitas Pendidikan Ganesha</footer>
        </main>
    </div>
    <script src="<?= e(rams_url('aset/js/skrip.js')) ?>" defer></script>
</body>
</html>
