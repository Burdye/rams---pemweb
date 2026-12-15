<?php
require_once __DIR__ . '/includes/app.php';

if (current_user()) {
    go('dashboard.php');
}

$notice = take_flash();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = mb_strtolower(post('email'));
    $account = db_one(
        'SELECT id_pengguna, nama_lengkap, nomor_identitas, surel, kata_sandi, peran FROM pengguna WHERE surel = ?',
        's',
        [$email]
    );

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
            <a class="brand brand-light" href="login.php">
                <img class="brand-logo" src="assets/images/logo-sistem-informasi.png" alt="Logo Sistem Informasi Universitas Pendidikan Ganesha">
                <span>
                    <b>RAMS</b>
                    <small>Sistem Informasi Prestasi<br>Mahasiswa</small>
                </span>
            </a>
            <div class="auth-aside-copy">
                <span class="eyebrow">SISTEM INFORMASI PRESTASI MAHASISWA</span>
                <h1>Sistem Informasi Prestasi Mahasiswa</h1>
                <p>Masuk untuk mengelola pengajuan dan memantau status pemeriksaan prestasi.</p>
                <div class="auth-glow"></div>
            </div>
            <div class="auth-aside-foot">Sistem Informasi Prestasi Mahasiswa</div>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
                <h2>Masuk</h2>
                <p class="muted">Masukkan email dan kata sandi untuk melanjutkan.</p>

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

                <form method="post" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <label>
                        Email
                        <span class="input-wrap">
                            <span>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="m3 7 9 7 9-7"/>
                                </svg>
                            </span>
                            <input type="email" name="email" placeholder="nama@kampus.ac.id" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                        </span>
                    </label>

                    <label>
                        Kata sandi
                        <span class="input-wrap">
                            <span>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="5" y="10" width="14" height="11" rx="2"/>
                                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                                    <path d="M12 14v3"/>
                                </svg>
                            </span>
                            <input type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                            <button type="button" class="password-toggle" data-password-toggle>lihat</button>
                        </span>
                    </label>

                    <div class="form-inline">
                        <label class="check-label">
                            <input type="checkbox" name="remember">
                            Ingat saya
                        </label>
                        <span class="hint">Gunakan akun terdaftar untuk masuk</span>
                    </div>

                    <button class="button button-primary button-wide" type="submit">
                        Masuk <span>→</span>
                    </button>
                </form>

                <div class="auth-foot">
                    Belum memiliki akun? <a href="register.php">Daftar akun mahasiswa</a>
                </div>
                <div class="auth-foot auth-note">Akun Tim Media dibuat oleh pengelola RAMS.</div>
            </div>
        </main>
    </div>
    <script src="assets/js/app.js" defer></script>
</body>
</html>
