<?php
// Menangani pendaftaran akun mahasiswa.
require_once __DIR__ . '/includes/app.php';
global $db;

if (current_user()) {
    go('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = post('nama_lengkap');
    $nim = post('nomor_identitas');
    $email = mb_strtolower(post('email'));
    $password = post('password');

    $invalidData = mb_strlen($name) < 3
        || $nim === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($password) < 8;

    if ($invalidData) {
        $error = 'Lengkapi data yang valid. Kata sandi minimal 8 karakter.';
    } else {
        $accountStatement = mysqli_prepare(
            $db,
            'SELECT id_pengguna FROM pengguna WHERE surel = ? OR nomor_identitas = ?'
        );
        mysqli_stmt_bind_param($accountStatement, 'ss', $email, $nim);
        mysqli_stmt_execute($accountStatement);
        $accountResult = mysqli_stmt_get_result($accountStatement);
        $accountExists = mysqli_fetch_assoc($accountResult) !== null;
        mysqli_free_result($accountResult);
        mysqli_stmt_close($accountStatement);

        if ($accountExists) {
            $error = 'Email atau NIM sudah terdaftar.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertStatement = mysqli_prepare(
                $db,
                'INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, \'mahasiswa\')'
            );
            mysqli_stmt_bind_param($insertStatement, 'ssss', $name, $nim, $email, $passwordHash);
            mysqli_stmt_execute($insertStatement);
            mysqli_stmt_close($insertStatement);

            flash('success', 'Akun berhasil dibuat. Silakan masuk untuk melanjutkan.');
            go('login.php');
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · RAMS</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/brand.css">
    <link rel="stylesheet" href="assets/css/gold-theme.css">
</head>
<body class="auth-body">
    <div class="auth-frame">
        <aside class="auth-aside">
            <img class="auth-geometric-art" src="assets/images/auth-geometric-art.svg" alt="" aria-hidden="true">
            <div class="auth-gallery-heading">
                <span>CAPAIAN MAHASISWA</span>
                <p>Prestasi mahasiswa Universitas Pendidikan Ganesha.</p>
            </div>
            <div class="auth-achievement-gallery">
                <figure class="auth-achievement auth-achievement-one">
                    <img src="assets/images/auth-achievement-finalist.jpg" alt="Poster capaian mahasiswa sebagai Top 30 Finalis IYEEA 2026">
                </figure>
                <figure class="auth-achievement auth-achievement-two">
                    <img src="assets/images/auth-achievement-research.jpg" alt="Poster capaian mahasiswa dengan Gold Medal dan Best Presentation pada YESC 2026">
                </figure>
            </div>
        </aside>

        <main class="auth-main">
            <a class="auth-form-brand" href="login.php" aria-label="RAMS">
                <img src="assets/images/logo-sistem-informasi.png" alt="">
                <span>RAMS</span>
            </a>
            <div class="auth-card">
                <nav class="auth-mode-toggle" aria-label="Pilih halaman autentikasi">
                    <a href="login.php">Masuk</a>
                    <a class="is-active" href="register.php" aria-current="page">Daftar</a>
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
    <script src="assets/js/app.js" defer></script>
</body>
</html>
