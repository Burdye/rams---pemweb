<?php
// Menangani proses masuk pengguna.
require_once __DIR__ . '/includes/app.php';
global $db;

if (current_user()) {
    go('dashboard.php');
}

$notice = take_flash();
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
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · RAMS</title>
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
                    <a class="is-active" href="login.php" aria-current="page">Masuk</a>
                    <a href="register.php">Daftar</a>
                </nav>
                <div class="auth-intro">
                    <h1>Masuk ke RAMS</h1>
                    <p>Gunakan akun Anda untuk mengajukan dan memantau prestasi mahasiswa.</p>
                </div>

                <?php if ($notice): ?>
                    <div class="alert alert-<?= e($notice['type']) ?>">
                        <span>✓</span>
                        <?= e($notice['message']) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span>!</span>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="auth-form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label>
                        Email
                        <span class="input-wrap">
                            <input type="email" name="email" placeholder="nama@kampus.ac.id" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                        </span>
                    </label>
                    <label>
                        Kata sandi
                        <span class="input-wrap">
                            <input type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                            <button type="button" class="password-toggle" data-password-toggle>lihat</button>
                        </span>
                    </label>

                    <div class="auth-form-meta">
                        <label class="check-label">
                            <input type="checkbox" name="remember">
                            Ingat saya
                        </label>
                    </div>

                    <button class="button button-primary button-wide" type="submit">Masuk</button>
                </form>
            </div>

            <footer class="auth-copyright">© Universitas Pendidikan Ganesha</footer>
        </main>
    </div>
    <script src="assets/js/app.js" defer></script>
</body>
</html>
