<?php
// Menampilkan daftar dan riwayat pengajuan mahasiswa.
require_once dirname(__DIR__) . '/autentikasi.php';
require_once dirname(__DIR__) . '/komponen/kepala.php';
global $db;
require_login();

if (is_media()) {
    $query = http_build_query($_GET);
    go('media/pengajuan.php' . ($query !== '' ? '?' . $query : ''));
}

if (($_GET['halaman'] ?? '') === 'riwayat') {
$userId = (int)current_user()['id_pengguna'];
$historyStatement = mysqli_prepare(
    $db,
    "SELECT a.*, p.media_publikasi, p.tautan_publikasi, p.diterbitkan_pada
    FROM pengajuan a
    LEFT JOIN publikasi p ON p.id_pengajuan = a.id_pengajuan
    WHERE a.id_pengguna = ? AND a.status = 'terbit'
    ORDER BY a.tanggal_kegiatan DESC, p.diterbitkan_pada DESC"
);
mysqli_stmt_bind_param($historyStatement, 'i', $userId);
mysqli_stmt_execute($historyStatement);
$historyResult = mysqli_stmt_get_result($historyStatement);
$rows = mysqli_fetch_all($historyResult, MYSQLI_ASSOC);
mysqli_free_result($historyResult);
mysqli_stmt_close($historyStatement);

$items = [];

foreach ($rows as $row) {
    $id = (int)$row['id_pengajuan'];

    if (!isset($items[$id])) {
        $items[$id] = [
            'record' => $row,
            'publications' => [],
        ];
    }

    if (!empty($row['tautan_publikasi'])) {
        $items[$id]['publications'][] = $row;
    }
}

layout_start('Riwayat Prestasi', 'history.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <a href="<?= e(rams_url('dashboard.php')) ?>">Beranda</a>
            <b>·</b>
            <span>Mahasiswa</span>
            <b>·</b>
            <span>Riwayat Prestasi</span>
        </div>
        <h1>Riwayat Prestasi</h1>
        <p class="page-subtitle">Daftar prestasi yang telah diperiksa dan dinyatakan Terbit.</p>
    </div>
    <a class="button button-primary" href="<?= e(rams_url('application_form.php')) ?>">＋ Pengajuan Baru</a>
</div>

<section class="history-summary panel">
    <div>
        <span class="eyebrow">JUMLAH PRESTASI TERBIT</span>
        <b><?= count($items) ?></b>
        <small>prestasi</small>
    </div>
    <p>Prestasi akan tercantum di sini setelah Tim Media mencatat publikasinya.</p>
</section>

<?php if ($items): ?>
    <div class="history-list">
        <?php foreach ($items as $item): ?>
            <?php $record = $item['record']; ?>
            <article class="history-item panel">
                <div class="history-item-head">
                    <div>
                        <span class="tag tag-neutral">
                            <?= e(ucfirst($record['kategori'])) ?> · <?= e($record['subkategori']) ?>
                        </span>
                        <h2>
                            <a href="<?= e(rams_url('detail.php')) ?>?id=<?= (int)$record['id_pengajuan'] ?>">
                                <?= e($record['judul']) ?>
                            </a>
                        </h2>
                        <p><?= e($record['nama_kegiatan']) ?> · <?= e($record['penyelenggara']) ?></p>
                    </div>
                    <span class="status-badge published"><i></i>Terbit</span>
                </div>

                <div class="history-facts">
                    <div>
                        <small>Capaian</small>
                        <b><?= e($record['capaian']) ?></b>
                    </div>
                    <div>
                        <small>Tanggal kegiatan</small>
                        <b><?= e(format_date($record['tanggal_kegiatan'])) ?></b>
                    </div>
                    <div>
                        <small>Tingkat</small>
                        <b><?= e(ucfirst(str_replace('_', ' ', $record['tingkat_kegiatan']))) ?></b>
                    </div>
                </div>

                <?php if ($item['publications']): ?>
                    <div class="history-publications">
                        <b>Tautan publikasi</b>
                        <div>
                            <?php foreach ($item['publications'] as $publication): ?>
                                <a href="<?= e($publication['tautan_publikasi']) ?>" target="_blank" rel="noopener">
                                    <?= e(ucfirst(str_replace('_', ' ', $publication['media_publikasi']))) ?>
                                    · <?= e(format_date($publication['diterbitkan_pada'])) ?> ↗
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="panel empty-state history-empty">
        <span>▤</span>
        <h4>Belum ada riwayat prestasi</h4>
        <p>Prestasi yang telah dinyatakan Terbit akan muncul di halaman ini.</p>
        <a class="button button-primary button-small" href="<?= e(rams_url('application_form.php')) ?>">
            Pengajuan Baru <span>→</span>
        </a>
    </section>
<?php endif; ?>
<?php layout_end(); ?>

<?php return; } ?>
<?php
$status = get('status');
$category = get('kategori');
$level = get('tingkat');
$from = get('dari');
$to = get('sampai');
$search = get('q');

$where = [];
$types = '';
$params = [];

$where[] = 'p.id_pengguna = ?';
$types .= 'i';
$params[] = current_user()['id_pengguna'];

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
layout_start('Daftar Pengajuan', 'submissions.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <span>RAMS</span>
            <b>·</b>
            <span>Mahasiswa</span>
            <b>·</b>
            <span>Daftar Pengajuan</span>
        </div>
        <h1>Daftar pengajuan</h1>
        <p class="page-subtitle">
            Daftar pengajuan Anda beserta status pemeriksaannya.
        </p>
    </div>
    
        <a class="button button-primary" href="<?= e(rams_url('application_form.php')) ?>">
            <span>＋</span> Pengajuan Baru
        </a>
    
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
                                <a class="table-title" href="<?= e(rams_url('detail.php')) ?>?id=<?= (int)$row['id_pengajuan'] ?>">
                                    <?= e($row['judul']) ?>
                                </a>
                                <small class="table-secondary"><?= e($row['nama_kegiatan']) ?></small>
                            </td>
                            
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
                                <a class="button button-outline button-xs" href="<?= e(rams_url('detail.php')) ?>?id=<?= (int)$row['id_pengajuan'] ?>">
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
