<?php
// Menampilkan riwayat prestasi yang sudah diterbitkan.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_login();

if (is_media()) {
    go('submissions.php');
}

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
            <a href="dashboard.php">Beranda</a>
            <b>·</b>
            <span>Mahasiswa</span>
            <b>·</b>
            <span>Riwayat Prestasi</span>
        </div>
        <h1>Riwayat Prestasi</h1>
        <p class="page-subtitle">Daftar prestasi yang telah diperiksa dan dinyatakan Terbit.</p>
    </div>
    <a class="button button-primary" href="application_form.php">＋ Pengajuan Baru</a>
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
                            <a href="detail.php?id=<?= (int)$record['id_pengajuan'] ?>">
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
        <a class="button button-primary button-small" href="application_form.php">
            Pengajuan Baru <span>→</span>
        </a>
    </section>
<?php endif; ?>
<?php layout_end(); ?>
