<?php
// Menampilkan daftar pengajuan sesuai peran pengguna.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_login();

$media = is_media();
$status = get('status');
$category = get('kategori');
$level = get('tingkat');
$from = get('dari');
$to = get('sampai');
$search = get('q');

$where = [];
$types = '';
$params = [];

if (!$media) {
    $where[] = 'p.id_pengguna = ?';
    $types .= 'i';
    $params[] = current_user()['id_pengguna'];
}

if (in_array($status, ['terkirim', 'tolak', 'terbit'], true)) {
    $where[] = 'p.status = ?';
    $types .= 's';
    $params[] = $status;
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

if ($search !== '') {
    $where[] = '(p.judul LIKE ? OR p.nama_kegiatan LIKE ? OR u.nama_lengkap LIKE ?)';
    $types .= 'sss';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql = 'SELECT p.*, u.nama_lengkap FROM pengajuan p '
    . 'JOIN pengguna u ON u.id_pengguna = p.id_pengguna'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY p.dibuat_pada DESC';

$statement = mysqli_prepare($db, $sql);
if ($types !== '') {
    $boundParams = [];
    foreach ($params as $index => &$value) {
        $boundParams[$index] = &$value;
    }
    mysqli_stmt_bind_param($statement, $types, ...$boundParams);
}
mysqli_stmt_execute($statement);
$result = mysqli_stmt_get_result($statement);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_free_result($result);
mysqli_stmt_close($statement);
layout_start($media ? 'Daftar Pengajuan' : 'Daftar Pengajuan', 'submissions.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <span>RAMS</span>
            <b>·</b>
            <span><?= $media ? 'Tim Media' : 'Mahasiswa' ?></span>
            <b>·</b>
            <span><?= $media ? 'Pengajuan' : 'Daftar Pengajuan' ?></span>
        </div>
        <h1><?= $media ? 'Daftar pengajuan' : 'Daftar pengajuan' ?></h1>
        <p class="page-subtitle">
            <?= $media
                ? 'Daftar pengajuan prestasi mahasiswa.'
                : 'Daftar pengajuan Anda beserta status pemeriksaannya.' ?>
        </p>
    </div>
    <?php if (!$media): ?>
        <a class="button button-primary" href="application_form.php">
            <span>＋</span> Pengajuan Baru
        </a>
    <?php endif; ?>
</div>

<section class="panel list-panel">
    <div class="filter-toolbar">
        <form class="filter-form" method="get">
            <label class="search-field">
                <span>⌕</span>
                <input type="search" name="q" placeholder="Cari judul atau nama..." value="<?= e($search) ?>">
            </label>
            <select name="status" class="filter-select">
                <option value="">Semua status</option>
                <?php foreach (['terkirim', 'tolak', 'terbit'] as $value): ?>
                    <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>>
                        <?= e(status_label($value)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="kategori" class="filter-select">
                <option value="">Semua kategori</option>
                <option value="akademik" <?= $category === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                <option value="nonakademik" <?= $category === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
            </select>
            <select name="tingkat" class="filter-select">
                <option value="">Semua tingkat</option>
                <?php foreach (['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'] as $value): ?>
                    <option value="<?= e($value) ?>" <?= $level === $value ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $value))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input class="filter-select filter-date" type="date" name="dari" aria-label="Tanggal acara dari" value="<?= e($from) ?>">
            <input class="filter-select filter-date" type="date" name="sampai" aria-label="Tanggal acara sampai" value="<?= e($to) ?>">
            <button class="button button-secondary button-small" type="submit">Terapkan</button>
        </form>
        <div class="result-count"><b><?= count($rows) ?></b> pengajuan</div>
    </div>

    <?php if ($rows): ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Prestasi</th>
                        <?php if ($media): ?>
                            <th>Mahasiswa</th>
                            <th>Bukti pendukung</th>
                        <?php endif; ?>
                        <th>Kategori / tingkat</th>
                        <th>Tanggal acara</th>
                        <th>Dikirim</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <a class="table-title" href="detail.php?id=<?= (int)$row['id_pengajuan'] ?>">
                                    <?= e($row['judul']) ?>
                                </a>
                                <small class="table-secondary"><?= e($row['nama_kegiatan']) ?></small>
                            </td>
                            <?php if ($media): ?>
                                <td><?= e($row['nama_lengkap']) ?></td>
                                <td>
                                    <?php if ($row['tautan_bukti']): ?>
                                        <a class="table-action" href="<?= e($row['tautan_bukti']) ?>" target="_blank" rel="noopener">
                                            Buka bukti ↗
                                        </a>
                                    <?php else: ?>
                                        <span class="table-secondary">—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="tag tag-neutral"><?= e(ucfirst($row['kategori'])) ?></span>
                                <small class="table-secondary">
                                    <?= e(str_replace('_', ' ', ucfirst($row['tingkat_kegiatan']))) ?>
                                </small>
                            </td>
                            <td><?= e(format_date($row['tanggal_kegiatan'])) ?></td>
                            <td><?= e(format_date($row['dibuat_pada'])) ?></td>
                            <td>
                                <span class="status-badge <?= e(status_class($row['status'])) ?>">
                                    <i></i><?= e(status_label($row['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <a class="button button-outline button-xs" href="detail.php?id=<?= (int)$row['id_pengajuan'] ?>">
                                    Lihat <span>↗</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span>⌕</span>
            <h4>Tidak ada pengajuan ditemukan</h4>
            <p>Ubah kata kunci atau filter, lalu coba kembali.</p>
        </div>
    <?php endif; ?>
</section>
<?php layout_end(); ?>
