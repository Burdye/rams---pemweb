<?php
// Menampilkan dan memperbarui profil pengguna.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_login();

$userId = (int)current_user()['id_pengguna'];
$userStatement = mysqli_prepare(
    $db,
    'SELECT id_pengguna, nama_lengkap, nomor_identitas, surel, peran, dibuat_pada FROM pengguna WHERE id_pengguna = ?'
);
mysqli_stmt_bind_param($userStatement, 'i', $userId);
mysqli_stmt_execute($userStatement);
$userResult = mysqli_stmt_get_result($userStatement);
$user = mysqli_fetch_assoc($userResult);
mysqli_free_result($userResult);
mysqli_stmt_close($userStatement);

layout_start('Profil Saya', 'profile.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <a href="dashboard.php">Beranda</a>
            <b>·</b>
            <span>Profil</span>
        </div>
        <h1>Profil saya</h1>
        <p class="page-subtitle">Perbarui nama, NIM, email, atau kata sandi akun Anda.</p>
    </div>
</div>

<div class="profile-grid">
    <section class="panel profile-card">
        <div class="profile-cover"></div>
        <div class="profile-avatar-large"><?= e(initials($user['nama_lengkap'])) ?></div>
        <h2><?= e($user['nama_lengkap']) ?></h2>
        <p><?= $user['peran'] === 'media' ? 'Tim Media' : 'Mahasiswa' ?></p>
        <span class="status-badge published"><i></i>Akun aktif</span>
        <div class="profile-meta">
            <span>Bergabung</span>
            <b><?= e(format_date($user['dibuat_pada'])) ?></b>
        </div>
    </section>

    <form class="panel profile-form" action="action.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_profile">

        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon">♙</span>
                <div>
                    <h3>Informasi akun</h3>
                    <p>Perbarui data akun Anda.</p>
                </div>
            </div>
        </div>

        <div class="form-stack">
            <label class="field">
                Nama lengkap
                <input class="input" name="nama_lengkap" required maxlength="150" value="<?= e($user['nama_lengkap']) ?>">
            </label>

            <?php if ($user['peran'] === 'mahasiswa'): ?>
                <label class="field">
                    NIM
                    <input class="input" name="nomor_identitas" required maxlength="30" value="<?= e($user['nomor_identitas']) ?>">
                </label>
            <?php endif; ?>

            <label class="field">
                Email
                <input class="input" type="email" name="email" required maxlength="150" value="<?= e($user['surel']) ?>">
            </label>
            <label class="field">
                Kata sandi baru <span>(kosongkan jika tidak ingin diubah)</span>
                <input class="input" type="password" name="password" minlength="8" placeholder="Minimal 8 karakter">
            </label>
        </div>

        <div class="form-actions">
            <button class="button button-primary" type="submit">
                Simpan perubahan <span>→</span>
            </button>
        </div>
    </form>
</div>
<?php layout_end(); ?>
