<?php
require_once __DIR__ . '/includes/app.php';
if (current_user()) go('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post('nama_lengkap'); $nim = post('nomor_identitas'); $email = mb_strtolower(post('email')); $password = post('password');
    if (mb_strlen($name) < 3 || $nim === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 8) {
        $error = 'Lengkapi data yang valid. Kata sandi minimal 8 karakter.';
    } elseif (db_one('SELECT id_pengguna FROM pengguna WHERE surel = ? OR nomor_identitas = ?', 'ss', [$email, $nim])) {
        $error = 'Email atau NIM sudah terdaftar.';
    } else {
        db_exec('INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, \'mahasiswa\')', 'ssss', [$name, $nim, $email, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Akun berhasil dibuat. Silakan masuk untuk melanjutkan.');
        go('login.php');
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Daftar · RAMS</title><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/brand.css"></head><body class="auth-body"><div class="auth-frame"><aside class="auth-aside"><a class="brand brand-light" href="login.php"><img class="brand-logo" src="https://cdn.undiksha.ac.id/wp-content/uploads/2021/12/27081301/logo-undiksha.png" alt="Logo Universitas Pendidikan Ganesha"><span><b>RAMS</b><small>Recognition & Achievement<br>Management System</small></span></a><div class="auth-aside-copy"><span class="eyebrow">MULAI CATAT PRESTASIMU</span><h1>Langkah kecil layak dirayakan.</h1><p>Buat akun mahasiswa dan simpan semua pencapaianmu dengan rapi.</p><div class="auth-glow"></div></div><div class="auth-aside-foot">Satu tempat untuk perjalanan hebatmu</div></aside><main class="auth-main"><div class="auth-card"><span class="auth-symbol">✦</span><div class="eyebrow">AKUN MAHASISWA</div><h2>Buat akun RAMS</h2><p class="muted">Isi informasi di bawah untuk mulai.</p><?php if ($error): ?><div class="alert alert-error"><span>!</span><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Nama lengkap<input class="input" name="nama_lengkap" placeholder="Nama sesuai identitas" required value="<?= e($_POST['nama_lengkap'] ?? '') ?>"></label><label>NIM<input class="input" name="nomor_identitas" placeholder="Nomor induk mahasiswa" required value="<?= e($_POST['nomor_identitas'] ?? '') ?>"></label><label>Email kampus<input class="input" type="email" name="email" placeholder="nama@kampus.ac.id" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Kata sandi<span class="input-wrap"><input type="password" name="password" placeholder="Minimal 8 karakter" required minlength="8"><button type="button" class="password-toggle" data-password-toggle>lihat</button></span></label><button class="button button-primary button-wide" type="submit">Buat akun <span>→</span></button></form><div class="auth-foot">Sudah punya akun? <a href="login.php">Masuk</a></div></div></main></div><script src="assets/js/app.js" defer></script></body></html>
