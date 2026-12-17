<?php
// Menampilkan dan mengelola akun pengguna untuk Tim Media.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_media();

$staffResult = mysqli_query(
    $db,
    "SELECT id_pengguna, nama_lengkap, surel, dibuat_pada
    FROM pengguna
    WHERE peran = 'media'
    ORDER BY nama_lengkap"
);
$staff = mysqli_fetch_all($staffResult, MYSQLI_ASSOC);
mysqli_free_result($staffResult);

$studentsResult = mysqli_query(
    $db,
    "SELECT u.id_pengguna, u.nama_lengkap, u.nomor_identitas, u.surel, u.dibuat_pada,
        COUNT(p.id_pengajuan) AS jumlah_pengajuan
    FROM pengguna u
    LEFT JOIN pengajuan p ON p.id_pengguna = u.id_pengguna
    WHERE u.peran = 'mahasiswa'
    GROUP BY u.id_pengguna
    ORDER BY u.nama_lengkap"
);
$students = mysqli_fetch_all($studentsResult, MYSQLI_ASSOC);
mysqli_free_result($studentsResult);

$totalUsersResult = mysqli_query($db, 'SELECT COUNT(*) AS n FROM pengguna');
$totalUsers = (int)mysqli_fetch_assoc($totalUsersResult)['n'];
mysqli_free_result($totalUsersResult);

$studentCountResult = mysqli_query($db, "SELECT COUNT(*) AS n FROM pengguna WHERE peran = 'mahasiswa'");
$studentCount = (int)mysqli_fetch_assoc($studentCountResult)['n'];
mysqli_free_result($studentCountResult);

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
    <button class="button button-primary" type="button" data-open-create-staff aria-haspopup="dialog" aria-controls="buat-akun">＋ Tambah Tim Media</button>
</div>

<div class="stats-grid user-stats">
    <article class="stat-card stat-orange">
        <div class="stat-icon">♙</div>
        <div class="stat-label">Total pengguna</div>
        <div class="stat-value"><?= $totalUsers ?></div>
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
        <div class="stat-value"><?= $studentCount ?></div>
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

    <dialog class="create-staff-dialog" id="buat-akun" aria-labelledby="create-staff-title" data-create-staff-dialog>
        <div class="create-staff-dialog-head">
            <div class="panel-title">
                <span class="panel-icon panel-icon-orange" aria-hidden="true">＋</span>
                <div>
                    <h2 id="create-staff-title">Tambah akun Tim Media</h2>
                    <p>Akun ini memiliki akses untuk memeriksa pengajuan dan mengelola publikasi.</p>
                </div>
            </div>
            <button class="create-staff-dialog-close" type="button" data-close-create-staff aria-label="Tutup dialog">×</button>
        </div>
        <form class="create-staff-form" action="action.php" method="post">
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
    </dialog>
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
