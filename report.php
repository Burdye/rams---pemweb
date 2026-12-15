<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
require_media();

$from = get('dari');
$to = get('sampai');
$category = get('kategori');
$level = get('tingkat');
$status = get('status');

$where = [];
$types = '';
$params = [];

if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 'p.tanggal_kegiatan >= ?';
    $types .= 's';
    $params[] = $from;
}

if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 'p.tanggal_kegiatan <= ?';
    $types .= 's';
    $params[] = $to;
}

if (in_array($category, ['akademik', 'nonakademik'], true)) {
    $where[] = 'p.kategori = ?';
    $types .= 's';
    $params[] = $category;
}

if (in_array($level, ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'], true)) {
    $where[] = 'p.tingkat_kegiatan = ?';
    $types .= 's';
    $params[] = $level;
}

if (in_array($status, ['terkirim', 'tolak', 'terbit'], true)) {
    $where[] = 'p.status = ?';
    $types .= 's';
    $params[] = $status;
}

$base = ' FROM pengajuan p JOIN pengguna u ON u.id_pengguna = p.id_pengguna'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$rows = db_all(
    'SELECT p.id_pengajuan, p.judul, p.kategori, p.subkategori, p.tingkat_kegiatan, '
    . 'p.tanggal_kegiatan, p.status, u.nama_lengkap'
    . $base
    . ' ORDER BY p.tanggal_kegiatan DESC',
    $types,
    $params
);
$counts = array_column(
    db_all('SELECT p.status, COUNT(*) AS n' . $base . ' GROUP BY p.status', $types, $params),
    'n',
    'status'
);

if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rams-rekap.csv"');

    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'Mahasiswa',
        'Judul prestasi',
        'Kategori',
        'Subkategori',
        'Tingkat',
        'Tanggal',
        'Status',
    ]);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['nama_lengkap'],
            $row['judul'],
            $row['kategori'],
            $row['subkategori'],
            $row['tingkat_kegiatan'],
            $row['tanggal_kegiatan'],
            status_label($row['status']),
        ]);
    }

    fclose($output);
    exit;
}

layout_start('Rekapitulasi', 'report.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <span>RAMS</span>
            <b>·</b>
            <span>Analitik</span>
        </div>
        <h1>Rekapitulasi prestasi</h1>
        <p class="page-subtitle">
            Ringkasan pengajuan berdasarkan kategori, tingkat, status, dan periode.
        </p>
    </div>
    <a class="button button-secondary" href="report.php?<?= e(http_build_query(array_filter([
        'dari' => $from,
        'sampai' => $to,
        'kategori' => $category,
        'tingkat' => $level,
        'status' => $status,
    ]))) ?>&export=csv">
        ↓ Unduh CSV
    </a>
</div>

<section class="panel report-filters">
    <form class="filter-form report-filter-form" method="get">
        <label class="field">
            Dari tanggal
            <input class="input" type="date" name="dari" value="<?= e($from) ?>">
        </label>
        <label class="field">
            Sampai tanggal
            <input class="input" type="date" name="sampai" value="<?= e($to) ?>">
        </label>
        <label class="field">
            Kategori
            <select class="input" name="kategori">
                <option value="">Semua</option>
                <option value="akademik" <?= $category === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                <option value="nonakademik" <?= $category === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
            </select>
        </label>
        <label class="field">
            Tingkat
            <select class="input" name="tingkat">
                <option value="">Semua</option>
                <?php foreach (['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'] as $value): ?>
                    <option value="<?= e($value) ?>" <?= $level === $value ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $value))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            Status
            <select class="input" name="status">
                <option value="">Semua</option>
                <?php foreach (['terkirim', 'tolak', 'terbit'] as $value): ?>
                    <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>>
                        <?= e(status_label($value)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button-primary button-small" type="submit">Terapkan filter</button>
    </form>
</section>

<section class="stats-grid report-stats">
    <article class="stat-card stat-orange">
        <div class="stat-icon">▤</div>
        <div class="stat-label">Total hasil</div>
        <div class="stat-value"><?= count($rows) ?></div>
        <div class="stat-note">sesuai filter</div>
    </article>
    <article class="stat-card stat-yellow">
        <div class="stat-icon">➤</div>
        <div class="stat-label">Terkirim</div>
        <div class="stat-value"><?= (int)($counts['terkirim'] ?? 0) ?></div>
        <div class="stat-note">menunggu keputusan</div>
    </article>
    <article class="stat-card stat-green">
        <div class="stat-icon">✓</div>
        <div class="stat-label">Terbit</div>
        <div class="stat-value"><?= (int)($counts['terbit'] ?? 0) ?></div>
        <div class="stat-note">sudah dipublikasikan</div>
    </article>
    <article class="stat-card stat-rose">
        <div class="stat-icon">×</div>
        <div class="stat-label">Ditolak</div>
        <div class="stat-value"><?= (int)($counts['tolak'] ?? 0) ?></div>
        <div class="stat-note">perlu perbaikan</div>
    </article>
</section>

<section class="panel report-table">
    <div class="panel-heading">
        <div class="panel-title">
            <span class="panel-icon">▥</span>
            <div>
                <h3>Data rekapitulasi</h3>
                <p><?= count($rows) ?> catatan berdasarkan filter yang dipilih.</p>
            </div>
        </div>
    </div>

    <?php if ($rows): ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Prestasi</th>
                        <th>Kategori</th>
                        <th>Tingkat</th>
                        <th>Tanggal acara</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['nama_lengkap']) ?></td>
                            <td>
                                <a class="table-title" href="detail.php?id=<?= (int)$row['id_pengajuan'] ?>">
                                    <?= e($row['judul']) ?>
                                </a>
                            </td>
                            <td>
                                <?= e(ucfirst($row['kategori'])) ?>
                                <small class="table-secondary"><?= e($row['subkategori']) ?></small>
                            </td>
                            <td><?= e(ucfirst(str_replace('_', ' ', $row['tingkat_kegiatan']))) ?></td>
                            <td><?= e(format_date($row['tanggal_kegiatan'])) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_class($row['status'])) ?>">
                                    <i></i><?= e(status_label($row['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span>▥</span>
            <h4>Belum ada hasil</h4>
            <p>Ubah filter periode atau kategori untuk melihat rekapitulasi.</p>
        </div>
    <?php endif; ?>
</section>
<?php layout_end(); ?>
