<?php
// Menampilkan detail pengajuan dan riwayat pemeriksaannya.
require_once dirname(__DIR__) . '/autentikasi.php';
require_once dirname(__DIR__) . '/komponen/kepala.php';
global $db;
require_login();

if (is_media()) {
    $query = http_build_query($_GET);
    go('media/detail_pengajuan.php' . ($query !== '' ? '?' . $query : ''));
}

$id = (int)get('id', '0');
$detailStatement = mysqli_prepare(
    $db,
    'SELECT p.*, u.nama_lengkap, u.nomor_identitas, u.surel
    FROM pengajuan p
    JOIN pengguna u ON u.id_pengguna = p.id_pengguna
    WHERE p.id_pengajuan = ?'
);
mysqli_stmt_bind_param($detailStatement, 'i', $id);
mysqli_stmt_execute($detailStatement);
$detailResult = mysqli_stmt_get_result($detailStatement);
$row = mysqli_fetch_assoc($detailResult);
mysqli_free_result($detailResult);
mysqli_stmt_close($detailStatement);

$isOwner = $row && (int)$row['id_pengguna'] === (int)current_user()['id_pengguna'];

if (!$row || (!is_media() && !$isOwner)) {
    http_response_code(404);
    exit('Pengajuan tidak ditemukan.');
}

$historyStatement = mysqli_prepare(
    $db,
    'SELECT r.*, u.nama_lengkap
    FROM riwayat_verifikasi r
    JOIN pengguna u ON u.id_pengguna = r.id_pemeriksa
    WHERE r.id_pengajuan = ?
    ORDER BY r.diperiksa_pada DESC'
);
mysqli_stmt_bind_param($historyStatement, 'i', $id);
mysqli_stmt_execute($historyStatement);
$historyResult = mysqli_stmt_get_result($historyStatement);
$history = mysqli_fetch_all($historyResult, MYSQLI_ASSOC);
mysqli_free_result($historyResult);
mysqli_stmt_close($historyStatement);

$publicationStatement = mysqli_prepare(
    $db,
    'SELECT p.*, u.nama_lengkap
    FROM publikasi p
    JOIN pengguna u ON u.id_pengguna = p.id_penerbit
    WHERE p.id_pengajuan = ?
    ORDER BY p.diterbitkan_pada DESC'
);
mysqli_stmt_bind_param($publicationStatement, 'i', $id);
mysqli_stmt_execute($publicationStatement);
$publicationResult = mysqli_stmt_get_result($publicationStatement);
$publications = mysqli_fetch_all($publicationResult, MYSQLI_ASSOC);
mysqli_free_result($publicationResult);
mysqli_stmt_close($publicationStatement);
$canEdit = $row['status'] !== 'terbit'
    && ($row['status'] === 'tolak' || !$history);

layout_start('Detail Pengajuan', 'submissions.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <a href="<?= e(rams_url('dashboard.php')) ?>">Beranda</a>
            <b>·</b>
            <a href="<?= e(rams_url('submissions.php')) ?>">Pengajuan</a>
            <b>·</b>
            <span>Detail</span>
        </div>
        <h1>Detail prestasi</h1>
        <p class="page-subtitle">Informasi lengkap pengajuan dan riwayat pemeriksaannya.</p>
    </div>
    <a class="button button-secondary" href="<?= e(rams_url('submissions.php')) ?>">← Kembali</a>
</div>

<div class="detail-grid">
    <div class="detail-main">
        <section class="panel detail-card">
            <div class="detail-title-row">
                <div>
                    <span class="eyebrow">
                        <?= e(strtoupper($row['kategori'])) ?>
                        · <?= e(str_replace('_', ' ', strtoupper($row['tingkat_kegiatan']))) ?>
                    </span>
                    <h2><?= e($row['judul']) ?></h2>
                    <p class="muted">Diajukan <?= e(format_date($row['dibuat_pada'], true)) ?></p>
                </div>
                <span class="status-badge <?= e(status_class($row['status'])) ?>">
                    <i></i><?= e(status_label($row['status'])) ?>
                </span>
            </div>

            <div class="detail-summary">
                <div>
                    <small>Capaian</small>
                    <b><?= e($row['capaian']) ?></b>
                </div>
                <div>
                    <small>Kegiatan</small>
                    <b><?= e($row['nama_kegiatan']) ?></b>
                </div>
                <div>
                    <small>Tanggal</small>
                    <b><?= e(format_date($row['tanggal_kegiatan'])) ?></b>
                </div>
                <div>
                    <small>Penyelenggara</small>
                    <b><?= e($row['penyelenggara']) ?></b>
                </div>
                <div>
                    <small>Subkategori</small>
                    <b><?= e($row['subkategori']) ?></b>
                </div>
                <div>
                    <small>Lokasi</small>
                    <b><?= e($row['lokasi'] ?: '—') ?></b>
                </div>
            </div>

            <div class="detail-description">
                <h3>Keterangan</h3>
                <p><?= nl2br(e($row['deskripsi'])) ?></p>
                <?php if ($row['tautan_bukti']): ?>
                    <a class="external-link" href="<?= e($row['tautan_bukti']) ?>" target="_blank" rel="noopener">
                        <span>Buka tautan bukti ↗</span>
                        <small class="external-link-url"><?= e($row['tautan_bukti']) ?></small>
                    </a>
                <?php endif; ?>
            </div>

        </section>

        <section class="panel timeline-panel">
            <div class="panel-heading">
                <div class="panel-title">
                    <span class="panel-icon">◷</span>
                    <div>
                        <h3>Riwayat pemeriksaan</h3>
                        <p>Catatan keputusan Tim Media.</p>
                    </div>
                </div>
            </div>

            <?php if ($history): ?>
                <div class="timeline">
                    <?php foreach ($history as $event): ?>
                        <article class="timeline-item">
                            <span class="timeline-marker <?= e(status_class($event['keputusan'])) ?>"></span>
                            <div class="timeline-copy">
                                <div>
                                    <b><?= e(status_label($event['keputusan'])) ?></b>
                                    <small><?= e(format_date($event['diperiksa_pada'], true)) ?></small>
                                </div>
                                <p>
                                    Dicatat oleh <?= e($event['nama_lengkap']) ?>
                                    <?php if ($event['catatan']): ?>
                                        · <?= e($event['catatan']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-inline">Belum ada keputusan. Pengajuan masih menunggu pemeriksaan.</div>
            <?php endif; ?>
        </section>

        <?php if ($publications): ?>
            <section class="panel publication-panel">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-icon">↗</span>
                        <div>
                            <h3>Publikasi</h3>
                            <p>Tautan publikasi prestasi ini.</p>
                        </div>
                    </div>
                </div>

                <?php if ($publications): ?>
                    <div class="publication-list">
                        <?php foreach ($publications as $publication): ?>
                            <div class="publication-row">
                                <span class="publication-symbol">↗</span>
                                <div>
                                    <b><?= e(ucfirst(str_replace('_', ' ', $publication['media_publikasi']))) ?></b>
                                    <small>
                                        <?= e($publication['nama_lengkap']) ?>
                                        · <?= e(format_date($publication['diterbitkan_pada'])) ?>
                                    </small>
                                </div>
                                <a href="<?= e($publication['tautan_publikasi']) ?>" target="_blank" rel="noopener">
                                    Buka tautan ↗
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </section>
        <?php endif; ?>
    </div>

    <aside class="detail-side">
        
            <section class="panel status-side">
                <span class="eyebrow">STATUS SAAT INI</span>
                <div class="status-side-main">
                    <span class="status-badge <?= e(status_class($row['status'])) ?>">
                        <i></i><?= e(status_label($row['status'])) ?>
                    </span>
                    <p>
                        <?= $row['status'] === 'terkirim'
                            ? 'Menunggu pemeriksaan Tim Media.'
                            : ($row['status'] === 'tolak'
                                ? 'Perbaiki informasi lalu kirim ulang.'
                                : 'Tautan publikasi sudah tercatat.') ?>
                    </p>
                </div>

                <?php if ($canEdit): ?>
                    <a class="button button-primary button-wide" href="<?= e(rams_url('mahasiswa/ubah_pengajuan.php?id=' . $id)) ?>">
                        Perbaiki pengajuan <span>→</span>
                    </a>
                <?php endif; ?>

                <?php if ($row['status'] === 'terkirim' && !$history): ?>
                    <form
                        action="<?= e(rams_url('aksi/hapus_pengajuan.php')) ?>"
                        method="post"
                        data-confirm="Hapus pengajuan ini? Tindakan ini tidak dapat dibatalkan."
                    >
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_application">
                        <input type="hidden" name="id_pengajuan" value="<?= $id ?>">
                        <button class="button button-quiet button-wide" type="submit">Hapus pengajuan</button>
                    </form>
                <?php endif; ?>
            </section>

        <section class="side-note">
            <span>✓</span>
            <div>
                <b>Ingat</b>
                <p>Pastikan data prestasi dan tautan publikasi sesuai dengan dokumen pendukung.</p>
            </div>
        </section>
    </aside>
</div>
<?php layout_end(); ?>
