<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$user = current_user();
$media = is_media();

if ($media) {
    $counts = array_column(
        db_all('SELECT status, COUNT(*) AS jumlah FROM pengajuan GROUP BY status'),
        'jumlah',
        'status'
    );
    $total = array_sum(array_map('intval', $counts));
    $recent = db_all(
        'SELECT p.id_pengajuan, p.judul, p.kategori, p.status, p.dibuat_pada, u.nama_lengkap
        FROM pengajuan p
        JOIN pengguna u ON u.id_pengguna = p.id_pengguna
        ORDER BY p.dibuat_pada DESC
        LIMIT 6'
    );
    $waiting = (int)($counts['terkirim'] ?? 0);
    $title = 'Dasbor Tim Media';
} else {
    $counts = array_column(
        db_all(
            'SELECT status, COUNT(*) AS jumlah FROM pengajuan WHERE id_pengguna = ? GROUP BY status',
            'i',
            [$user['id_pengguna']]
        ),
        'jumlah',
        'status'
    );
    $total = array_sum(array_map('intval', $counts));
    $recent = db_all(
        'SELECT id_pengajuan, judul, kategori, status, dibuat_pada
        FROM pengajuan
        WHERE id_pengguna = ?
        ORDER BY dibuat_pada DESC
        LIMIT 5',
        'i',
        [$user['id_pengguna']]
    );
    $waiting = (int)($counts['terkirim'] ?? 0);
    $title = 'Beranda';
}

$weeklySql = $media
    ? 'SELECT DATE(dibuat_pada) AS hari, COUNT(*) AS jumlah
        FROM pengajuan
        WHERE dibuat_pada >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(dibuat_pada)'
    : 'SELECT DATE(dibuat_pada) AS hari, COUNT(*) AS jumlah
        FROM pengajuan
        WHERE id_pengguna = ?
            AND dibuat_pada >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(dibuat_pada)';
$weeklyTypes = $media ? '' : 'i';
$weeklyParams = $media ? [] : [$user['id_pengguna']];
$weekly = db_all($weeklySql, $weeklyTypes, $weeklyParams);

$weekMap = [];
foreach ($weekly as $row) {
    $weekMap[$row['hari']] = (int)$row['jumlah'];
}

$weekLabels = [];
$weekValues = [];

for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $weekLabels[] = date('D', strtotime($day));
    $weekValues[] = $weekMap[$day] ?? 0;
}

$maxWeek = max(1, max($weekValues));
layout_start($title, 'dashboard.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <span>RAMS</span>
            <b>·</b>
            <span><?= $media ? 'Tim Media' : 'Mahasiswa' ?></span>
        </div>
        <h1><?= $media ? 'Ringkasan Pengajuan' : 'Dasbor Mahasiswa' ?></h1>
        <p class="page-subtitle">
            <?= $media
                ? 'Ringkasan pengajuan prestasi dan status pemeriksaan.'
                : 'Ringkasan data dan status pengajuan prestasi Anda.' ?>
        </p>
    </div>
    <div class="date-pill">
        <span class="calendar-icon"><?= nav_icon('calendar') ?></span>
        <?= e(format_date(date('Y-m-d'))) ?>
    </div>
</div>

<div class="hero-grid">
    <section class="hero-banner">
        <div class="hero-text">
            <span class="eyebrow">SISTEM INFORMASI PRESTASI MAHASISWA</span>
            <h2><?= $media ? 'Pemeriksaan dan publikasi prestasi.' : 'Pendataan prestasi mahasiswa.' ?></h2>
            <p>
                <?= $media
                    ? 'Periksa pengajuan mahasiswa dan catat informasi publikasinya.'
                    : 'Ajukan prestasi akademik atau nonakademik kepada Tim Media.' ?>
            </p>
            <a class="button button-white" href="<?= $media ? 'submissions.php?status=terkirim' : 'application_form.php' ?>">
                <?= $media ? 'Tinjau pengajuan' : 'Pengajuan Baru' ?>
                <span>→</span>
            </a>
        </div>
        <div class="hero-art">
            <div class="hero-sun"></div>
            <div class="hero-ring ring-one"></div>
            <div class="hero-ring ring-two"></div>
            <div class="hero-award">✓</div>
            <div class="hero-sticker">RAMS<br><small>2026</small></div>
        </div>
        <span class="hero-number">0<?= $media ? '2' : '1' ?></span>
    </section>

    <aside class="focus-card">
        <div class="focus-head">
            <div>
                <span class="eyebrow">STATUS PEMERIKSAAN</span>
                <h3><?= $waiting ? 'Menunggu pemeriksaan' : 'Tidak ada pengajuan tertunda' ?></h3>
            </div>
            <span class="focus-icon"><?= $waiting ? '↗' : '✓' ?></span>
        </div>
        <div class="focus-count">
            <?= $waiting ?>
            <small> pengajuan menunggu pemeriksaan</small>
        </div>
        <p>
            <?= $media
                ? 'Terdapat pengajuan yang menunggu pemeriksaan Tim Media.'
                : ($waiting
                    ? 'Pengajuan Anda sedang menunggu pemeriksaan Tim Media.'
                    : 'Tidak ada pengajuan yang menunggu pemeriksaan.') ?>
        </p>
        <div class="focus-divider"></div>
        <div class="focus-foot">
            <span class="focus-dot"></span>
            <span><?= $media ? 'Antrean pemeriksaan' : 'Status pengajuan terbaru' ?></span>
            <a href="<?= $media ? 'submissions.php?status=terkirim' : 'submissions.php' ?>">
                Lihat <b>→</b>
            </a>
        </div>
    </aside>
</div>

<section class="stats-grid">
    <article class="stat-card stat-orange">
        <div class="stat-icon">▤</div>
        <div class="stat-label">Total pengajuan</div>
        <div class="stat-value"><?= $total ?></div>
        <div class="stat-note">semua waktu</div>
        <span class="stat-spark">↗</span>
    </article>
    <article class="stat-card stat-yellow">
        <div class="stat-icon">➤</div>
        <div class="stat-label">Terkirim</div>
        <div class="stat-value"><?= (int)($counts['terkirim'] ?? 0) ?></div>
        <div class="stat-note"><?= $media ? 'menunggu pemeriksaan' : 'menunggu pemeriksaan' ?></div>
        <span class="stat-spark">◌</span>
    </article>
    <article class="stat-card stat-green">
        <div class="stat-icon">✓</div>
        <div class="stat-label">Terbit</div>
        <div class="stat-value"><?= (int)($counts['terbit'] ?? 0) ?></div>
        <div class="stat-note">sudah dipublikasikan</div>
        <span class="stat-spark">✓</span>
    </article>
    <article class="stat-card stat-rose">
        <div class="stat-icon">×</div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value"><?= (int)($counts['tolak'] ?? 0) ?></div>
        <div class="stat-note">butuh perbaikan</div>
        <span class="stat-spark">↻</span>
    </article>
</section>

<div class="analytics-grid">
    <section class="panel activity-panel">
        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon">◷</span>
                <div>
                    <h3>Aktivitas pengajuan</h3>
                    <p>Pengajuan baru dalam 7 hari terakhir</p>
                </div>
            </div>
            <span class="select-chip">7 hari <b>⌄</b></span>
        </div>
        <div class="chart-area">
            <div class="chart-y">
                <span><?= $maxWeek ?></span>
                <span><?= ceil($maxWeek / 2) ?></span>
                <span>0</span>
            </div>
            <div class="chart-columns">
                <?php foreach ($weekValues as $index => $value): ?>
                    <div class="chart-column">
                        <span
                            class="chart-bar <?= $value ? 'has-value' : '' ?>"
                            style="height:<?= max(8, round(($value / $maxWeek) * 90)) ?>%"
                            title="<?= $value ?> pengajuan"
                        ></span>
                        <small><?= e($weekLabels[$index]) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="chart-foot">
            <span><i class="legend-dot"></i> Jumlah pengajuan</span>
            <span><?= array_sum($weekValues) ?> dalam 7 hari</span>
        </div>
    </section>

    <section class="panel distribution-panel">
        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon">◈</span>
                <div>
                    <h3>Ringkasan status</h3>
                    <p>Komposisi semua pengajuan</p>
                </div>
            </div>
            <span class="select-chip">Semua <b>⌄</b></span>
        </div>
        <div class="donut-wrap">
            <div
                class="donut"
                style="--a:<?= $total ? round(((int)($counts['terkirim'] ?? 0) / $total) * 100) : 0 ?>;--b:<?= $total ? round(((int)($counts['terbit'] ?? 0) / $total) * 100) : 0 ?>"
            >
                <div>
                    <b><?= $total ?></b>
                    <small>Total</small>
                </div>
            </div>
            <div class="donut-legend">
                <span><i class="legend-dot dot-yellow"></i>Terkirim <b><?= (int)($counts['terkirim'] ?? 0) ?></b></span>
                <span><i class="legend-dot dot-green"></i>Terbit <b><?= (int)($counts['terbit'] ?? 0) ?></b></span>
                <span><i class="legend-dot dot-rose"></i>Ditolak <b><?= (int)($counts['tolak'] ?? 0) ?></b></span>
            </div>
        </div>
        <div class="distribution-foot">Data diperbarui otomatis setiap ada perubahan.</div>
    </section>
</div>

<section class="panel recent-panel">
    <div class="panel-heading">
        <div class="panel-title">
            <span class="panel-icon">▤</span>
            <div>
                <h3>Pengajuan terbaru</h3>
                <p>
                    <?= $media
                        ? 'Daftar pengajuan yang baru diterima.'
                        : 'Lihat status pemeriksaan prestasi yang telah Anda masukkan.' ?>
                </p>
            </div>
        </div>
        <a class="text-link" href="submissions.php">Lihat semua <b>→</b></a>
    </div>

    <?php if ($recent): ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Prestasi</th>
                        <?php if ($media): ?>
                            <th>Mahasiswa</th>
                        <?php endif; ?>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $item): ?>
                        <tr>
                            <td>
                                <a class="table-title" href="detail.php?id=<?= (int)$item['id_pengajuan'] ?>">
                                    <?= e($item['judul']) ?>
                                </a>
                            </td>
                            <?php if ($media): ?>
                                <td><?= e($item['nama_lengkap']) ?></td>
                            <?php endif; ?>
                            <td><span class="tag tag-neutral"><?= e(ucfirst($item['kategori'])) ?></span></td>
                            <td><?= e(format_date($item['dibuat_pada'])) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_class($item['status'])) ?>">
                                    <i></i><?= e(status_label($item['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <a class="table-action" href="detail.php?id=<?= (int)$item['id_pengajuan'] ?>">
                                    Detail <b>↗</b>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span>✓</span>
            <h4>Belum ada pengajuan</h4>
            <p>
                <?= $media
                    ? 'Pengajuan yang masuk akan muncul di sini.'
                    : 'Belum ada pengajuan. Gunakan tombol Pengajuan Baru untuk mengisi formulir.' ?>
            </p>
            <?php if (!$media): ?>
                <a class="button button-primary button-small" href="application_form.php">
                    Pengajuan Baru <span>→</span>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<div class="streak-banner">
    <div class="streak-icon"><?= nav_icon('info') ?></div>
    <div>
        <h3>Informasi sistem</h3>
        <p>Gunakan menu Pengajuan untuk melihat data dan status pemeriksaan.</p>
    </div>
    <a class="button button-primary button-small" href="<?= $media ? 'report.php' : 'submissions.php' ?>">
        <?= $media ? 'Buka rekapitulasi' : 'Daftar Pengajuan' ?> <span>→</span>
    </a>
</div>

<footer class="dashboard-footer">
    <p>© <?= date('Y') ?> Universitas Pendidikan Ganesha</p>
    <p>RAMS · Sistem Informasi Prestasi Mahasiswa</p>
</footer>
<?php layout_end(); ?>
