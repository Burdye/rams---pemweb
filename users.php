<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
require_media();

$staff = db_all(
    "SELECT id_pengguna, nama_lengkap, surel, dibuat_pada
    FROM pengguna
    WHERE peran = 'media'
    ORDER BY nama_lengkap"
);

$students = db_all(
    "SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.dibuat_pada,
        COUNT(p.id_pengajuan) AS jumlah_pengajuan
    FROM pengguna u
    LEFT JOIN pengajuan p ON p.id_pengguna = u.id_pengguna
    WHERE u.peran = 'mahasiswa'
    GROUP BY u.id_pengguna
    ORDER BY u.nama_lengkap"
);

layout_start('Pengguna', 'users.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <span>RAMS</span>
            <b>·</b>
            <span>Administrasi</span>
        </div>
        <h1>Kelola pengguna</h1>
        <p class="page-subtitle">Daftar akun mahasiswa dan Tim Media yang terdaftar pada sistem.</p>
    </div>
    <a class="button button-primary" href="#buat-akun">＋ Tambah Tim Media</a>
</div>

<div class="stats-grid user-stats">
    <article class="stat-card stat-orange">
        <div class="stat-icon">♙</div>
        <div class="stat-label">Total pengguna</div>
        <div class="stat-value"><?= (int)db_one('SELECT COUNT(*) AS n FROM pengguna')['n'] ?></div>
        <div class="stat-note">mahasiswa dan Tim Media</div>
    </article>
    <article class="stat-card stat-yellow">
        <div class="stat-icon">✓</div>
        <div class="stat-label">Tim Media</div>
        <div class="stat-value"><?= count($staff) ?></div>
        <div class="stat-note">pengelola pemeriksaan</div>
    </article>
    <article class="stat-card stat-green">
        <div class="stat-icon">♙</div>
        <div class="stat-label">Mahasiswa</div>
        <div class="stat-value"><?= (int)db_one("SELECT COUNT(*) AS n FROM pengguna WHERE peran = 'mahasiswa'")['n'] ?></div>
        <div class="stat-note">akun mahasiswa terdaftar</div>
    </article>
</div>

<div class="user-management-grid">
    <section class="panel">
        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon">♙</span>
                <div>
                    <h3>Akun Tim Media</h3>
                    <p>Akun petugas untuk pemeriksaan dan publikasi.</p>
                </div>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Bergabung</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $person): ?>
                        <tr>
                            <td>
                                <span class="user-name-cell">
                                    <span class="avatar avatar-tiny"><?= e(initials($person['nama_lengkap'])) ?></span>
                                    <?= e($person['nama_lengkap']) ?>
                                </span>
                            </td>
                            <td><?= e($person['surel']) ?></td>
                            <td><?= e(format_date($person['dibuat_pada'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <form class="panel create-staff" id="buat-akun" action="action.php" method="post">
        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon panel-icon-orange">＋</span>
                <div>
                    <h3>Tambah akun Tim Media</h3>
                    <p>Akun ini memiliki akses untuk memeriksa pengajuan dan mengelola publikasi.</p>
                </div>
            </div>
        </div>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_media">
        <div class="form-stack">
            <label class="field">
                Nama lengkap
                <input class="input" name="nama_lengkap" required maxlength="150" placeholder="Nama petugas">
            </label>
            <label class="field">
                Email
                <input class="input" type="email" name="email" required maxlength="150" placeholder="media@kampus.ac.id">
            </label>
            <label class="field">
                Kata sandi awal
                <input class="input" type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter">
            </label>
        </div>
        <button class="button button-primary button-wide" type="submit">
            Buat akun <span>→</span>
        </button>
    </form>
</div>

<section class="panel student-directory">
    <div class="panel-heading">
        <div class="panel-title">
            <span class="panel-icon">♙</span>
            <div>
                <h3>Mahasiswa terdaftar</h3>
                <p>Daftar akun mahasiswa dan jumlah prestasi yang telah dikirim.</p>
            </div>
        </div>
        <span class="result-count"><b><?= count($students) ?></b> mahasiswa</span>
    </div>

    <?php if ($students): ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>NIM</th>
                        <th>Email</th>
                        <th>Pengajuan</th>
                        <th>Bergabung</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $person): ?>
                        <tr>
                            <td>
                                <span class="user-name-cell">
                                    <span class="avatar avatar-tiny"><?= e(initials($person['nama_lengkap'])) ?></span>
                                    <?= e($person['nama_lengkap']) ?>
                                </span>
                            </td>
                            <td><?= e($person['nomor_identitas']) ?></td>
                            <td><?= e($person['surel']) ?></td>
                            <td><?= (int)$person['jumlah_pengajuan'] ?></td>
                            <td><?= e(format_date($person['dibuat_pada'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-inline">Belum ada akun mahasiswa yang terdaftar.</div>
    <?php endif; ?>
</section>
<?php layout_end(); ?>
