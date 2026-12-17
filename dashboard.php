<?php
// Menampilkan ringkasan pengajuan dan aktivitas pengguna.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_login();

$user = current_user();
$media = is_media();
$userId = (int)$user['id_pengguna'];
$period = get('periode', '7');
$period = in_array($period, ['7', '30', '90'], true) ? $period : '7';
$summaryStatus = get('status_ringkasan', 'semua');
$summaryStatus = in_array($summaryStatus, ['semua', 'terkirim', 'terbit', 'tolak'], true)
    ? $summaryStatus
    : 'semua';
$periodDays = (int)$period;

if ($media) {
    $countResult = mysqli_query($db, 'SELECT status, COUNT(*) AS jumlah FROM pengajuan GROUP BY status');
    $countRows = mysqli_fetch_all($countResult, MYSQLI_ASSOC);
    mysqli_free_result($countResult);
    $counts = array_column($countRows, 'jumlah', 'status');
    $total = array_sum(array_map('intval', $counts));
    $recentResult = mysqli_query(
        $db,
        'SELECT p.id_pengajuan, p.judul, p.kategori, p.status, p.dibuat_pada, u.nama_lengkap
        FROM pengajuan p
        JOIN pengguna u ON u.id_pengguna = p.id_pengguna
        ORDER BY p.dibuat_pada DESC
        LIMIT 6'
    );
    $recent = mysqli_fetch_all($recentResult, MYSQLI_ASSOC);
    mysqli_free_result($recentResult);
    $waiting = (int)($counts['terkirim'] ?? 0);
    $title = 'Dasbor Tim Media';
} else {
    $countStatement = mysqli_prepare(
        $db,
        'SELECT status, COUNT(*) AS jumlah FROM pengajuan WHERE id_pengguna = ? GROUP BY status'
    );
    mysqli_stmt_bind_param($countStatement, 'i', $userId);
    mysqli_stmt_execute($countStatement);
    $countResult = mysqli_stmt_get_result($countStatement);
    $countRows = mysqli_fetch_all($countResult, MYSQLI_ASSOC);
    mysqli_free_result($countResult);
    mysqli_stmt_close($countStatement);
    $counts = array_column($countRows, 'jumlah', 'status');
    $total = array_sum(array_map('intval', $counts));
    $recentStatement = mysqli_prepare(
        $db,
        'SELECT id_pengajuan, judul, kategori, status, dibuat_pada
        FROM pengajuan
        WHERE id_pengguna = ?
        ORDER BY dibuat_pada DESC
        LIMIT 5'
    );
    mysqli_stmt_bind_param($recentStatement, 'i', $userId);
    mysqli_stmt_execute($recentStatement);
    $recentResult = mysqli_stmt_get_result($recentStatement);
    $recent = mysqli_fetch_all($recentResult, MYSQLI_ASSOC);
    mysqli_free_result($recentResult);
    mysqli_stmt_close($recentStatement);
    $waiting = (int)($counts['terkirim'] ?? 0);
    $title = 'Beranda';
}

$weeklySql = $media
    ? 'SELECT DATE(dibuat_pada) AS hari, COUNT(*) AS jumlah
        FROM pengajuan
        WHERE dibuat_pada >= DATE_SUB(CURDATE(), INTERVAL ' . ($periodDays - 1) . ' DAY)
        GROUP BY DATE(dibuat_pada)'
    : 'SELECT DATE(dibuat_pada) AS hari, COUNT(*) AS jumlah
        FROM pengajuan
        WHERE id_pengguna = ?
            AND dibuat_pada >= DATE_SUB(CURDATE(), INTERVAL ' . ($periodDays - 1) . ' DAY)
        GROUP BY DATE(dibuat_pada)';
$weeklyStatement = mysqli_prepare($db, $weeklySql);
if (!$media) {
    mysqli_stmt_bind_param($weeklyStatement, 'i', $userId);
}
mysqli_stmt_execute($weeklyStatement);
$weeklyResult = mysqli_stmt_get_result($weeklyStatement);
$weekly = mysqli_fetch_all($weeklyResult, MYSQLI_ASSOC);
mysqli_free_result($weeklyResult);
mysqli_stmt_close($weeklyStatement);

$periodStart = new DateTimeImmutable('today -' . ($periodDays - 1) . ' days');
$weekLabels = [];
$weekValues = array_fill(0, 7, 0);

for ($i = 0; $i < 7; $i++) {
    $startOffset = (int)ceil($i * $periodDays / 7);
    $weekLabels[] = $periodDays === 7
        ? $periodStart->modify("+$startOffset days")->format('D')
        : $periodStart->modify("+$startOffset days")->format('j M');
}

foreach ($weekly as $row) {
    $rowDate = new DateTimeImmutable($row['hari']);
    $dayOffset = (int)$periodStart->diff($rowDate)->format('%r%a');
    if ($dayOffset >= 0 && $dayOffset < $periodDays) {
        $bucket = min(6, (int)floor($dayOffset * 7 / $periodDays));
        $weekValues[$bucket] += (int)$row['jumlah'];
    }
}

$maxWeek = max(1, max($weekValues));
$statusOptions = [
    'terkirim' => ['label' => 'Terkirim', 'class' => 'dot-yellow'],
    'terbit' => ['label' => 'Terbit', 'class' => 'dot-green'],
    'tolak' => ['label' => 'Ditolak', 'class' => 'dot-rose'],
];
$visibleStatuses = $summaryStatus === 'semua'
    ? $statusOptions
    : [$summaryStatus => $statusOptions[$summaryStatus]];
$distributionTotal = 0;
foreach ($visibleStatuses as $status => $option) {
    $visibleStatuses[$status]['count'] = (int)($counts[$status] ?? 0);
    $distributionTotal += $visibleStatuses[$status]['count'];
}
$sentPercent = $distributionTotal
    ? round(((int)($counts['terkirim'] ?? 0) / $distributionTotal) * 100)
    : 0;
$publishedPercent = $distributionTotal
    ? round(((int)($counts['terbit'] ?? 0) / $distributionTotal) * 100)
    : 0;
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
            <img class="hero-logo" src="assets/images/logo-sistem-informasi.png" alt="">
            <div class="hero-ring ring-one"></div>
            <div class="hero-ring ring-two"></div>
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
                    <p>Pengajuan baru dalam <?= e($period) ?> hari terakhir</p>
                </div>
            </div>
            <form class="dashboard-filter" method="get" data-dashboard-filter-form>
                <input type="hidden" name="status_ringkasan" value="<?= e($summaryStatus) ?>">
                <select class="select-chip" name="periode" aria-label="Rentang aktivitas" data-submit-on-change>
                    <option value="7" <?= $period === '7' ? 'selected' : '' ?>>7 hari</option>
                    <option value="30" <?= $period === '30' ? 'selected' : '' ?>>30 hari</option>
                    <option value="90" <?= $period === '90' ? 'selected' : '' ?>>90 hari</option>
                </select>
            </form>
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
            <span><?= array_sum($weekValues) ?> dalam <?= e($period) ?> hari</span>
        </div>
    </section>

    <section class="panel distribution-panel">
        <div class="panel-heading">
            <div class="panel-title">
                <span class="panel-icon">◈</span>
                <div>
                    <h3>Ringkasan status</h3>
                    <p><?= $summaryStatus === 'semua'
                        ? 'Komposisi semua pengajuan'
                        : 'Komposisi pengajuan ' . strtolower(status_label($summaryStatus)) ?></p>
                </div>
            </div>
            <form class="dashboard-filter" method="get" data-dashboard-filter-form>
                <input type="hidden" name="periode" value="<?= e($period) ?>">
                <select class="select-chip" name="status_ringkasan" aria-label="Filter ringkasan status" data-submit-on-change>
                    <option value="semua" <?= $summaryStatus === 'semua' ? 'selected' : '' ?>>Semua</option>
                    <?php foreach ($statusOptions as $status => $option): ?>
                        <option value="<?= e($status) ?>" <?= $summaryStatus === $status ? 'selected' : '' ?>><?= e($option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="donut-wrap">
            <div
                class="donut"
                style="--a:<?= $sentPercent ?>;--b:<?= $publishedPercent ?>;<?= $distributionTotal ? '' : 'background:#f1efed;' ?>"
            >
                <div>
                    <b><?= $distributionTotal ?></b>
                    <small><?= $summaryStatus === 'semua' ? 'Total' : 'Pengajuan' ?></small>
                </div>
            </div>
            <div class="donut-legend">
                <?php foreach ($visibleStatuses as $option): ?>
                    <span><i class="legend-dot <?= e($option['class']) ?>"></i><?= e($option['label']) ?> <b><?= $option['count'] ?></b></span>
                <?php endforeach; ?>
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
