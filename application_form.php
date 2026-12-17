<?php
// Menampilkan formulir untuk membuat atau memperbaiki pengajuan.
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
global $db;
require_login();

if (is_media()) {
    go('submissions.php');
}

$id = (int)get('id', '0');
$record = null;
$mode = $id ? 'edit' : 'new';

if ($id) {
    $userId = (int)current_user()['id_pengguna'];
    $recordStatement = mysqli_prepare($db, 'SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?');
    mysqli_stmt_bind_param($recordStatement, 'ii', $id, $userId);
    mysqli_stmt_execute($recordStatement);
    $recordResult = mysqli_stmt_get_result($recordStatement);
    $record = mysqli_fetch_assoc($recordResult);
    mysqli_free_result($recordResult);
    mysqli_stmt_close($recordStatement);

    if (!$record) {
        http_response_code(404);
        exit('Pengajuan tidak ditemukan.');
    }

    $historyStatement = mysqli_prepare(
        $db,
        'SELECT id_verifikasi FROM riwayat_verifikasi WHERE id_pengajuan = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($historyStatement, 'i', $id);
    mysqli_stmt_execute($historyStatement);
    $historyResult = mysqli_stmt_get_result($historyStatement);
    $hasHistory = mysqli_fetch_assoc($historyResult) !== null;
    mysqli_free_result($historyResult);
    mysqli_stmt_close($historyStatement);

    if ($record['status'] === 'terbit' || ($record['status'] === 'terkirim' && $hasHistory)) {
        flash('error', 'Pengajuan ini sudah memiliki riwayat pemeriksaan dan tidak dapat diubah.');
        go('detail.php?id=' . $id);
    }
}

$subs = category_subcategories();
layout_start($mode === 'edit' ? 'Perbaiki Pengajuan' : 'Pengajuan Baru', 'application_form.php');
?>
<div class="dashboard-top">
    <div>
        <div class="breadcrumb">
            <a href="dashboard.php">Beranda</a>
            <b>·</b>
            <span><?= $mode === 'edit' ? 'Perbaiki Pengajuan' : 'Pengajuan Baru' ?></span>
        </div>
        <h1><?= $mode === 'edit' ? 'Perbaiki pengajuan' : 'Pengajuan prestasi' ?></h1>
        <p class="page-subtitle">
            <?= $mode === 'edit'
                ? 'Perbaiki data prestasi yang ditolak, kemudian kirim ulang.'
                : 'Masukkan data prestasi yang akan diajukan kepada Tim Media.' ?>
        </p>
    </div>
    <a class="text-link" href="submissions.php">← Kembali ke riwayat prestasi</a>
</div>

<form class="panel application-panel" method="post" action="action.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_application">
    <input type="hidden" name="id_pengajuan" value="<?= (int)($record['id_pengajuan'] ?? 0) ?>">

    <div class="panel-heading form-panel-heading">
        <div class="panel-title">
            <span class="panel-icon panel-icon-orange">✓</span>
            <div>
                <h3>Informasi prestasi</h3>
                <p>Tanda <b>*</b> menunjukkan kolom wajib diisi.</p>
            </div>
        </div>
    </div>

    <div class="form-grid">
        <label class="field field-full">
            <span class="field-label">Judul prestasi <em>*</em></span>
            <input class="input" name="judul" required maxlength="255" placeholder="Contoh: Juara 1 Kompetisi Karya Tulis Ilmiah" value="<?= e($record['judul'] ?? '') ?>">
        </label>

        <label class="field">
            <span class="field-label">Kategori <em>*</em></span>
            <select class="input" name="kategori" id="category" required>
                <option value="">Pilih kategori</option>
                <option value="akademik" <?= ($record['kategori'] ?? '') === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                <option value="nonakademik" <?= ($record['kategori'] ?? '') === 'nonakademik' ? 'selected' : '' ?>>Nonakademik</option>
            </select>
        </label>
        <label class="field">
            <span class="field-label">Subkategori <em>*</em></span>
            <select class="input" name="subkategori" id="subcategory" required data-current="<?= e($record['subkategori'] ?? '') ?>">
                <option value="">Pilih subkategori</option>
            </select>
        </label>
        <label class="field">
            <span class="field-label">Nama kegiatan <em>*</em></span>
            <input class="input" name="nama_kegiatan" required maxlength="255" placeholder="Nama acara atau kompetisi" value="<?= e($record['nama_kegiatan'] ?? '') ?>">
        </label>
        <label class="field">
            <span class="field-label">Penyelenggara <em>*</em></span>
            <input class="input" name="penyelenggara" required maxlength="150" placeholder="Institusi atau penyelenggara" value="<?= e($record['penyelenggara'] ?? '') ?>">
        </label>
        <label class="field">
            <span class="field-label">Tanggal kegiatan <em>*</em></span>
            <input class="input" type="date" name="tanggal_kegiatan" required value="<?= e($record['tanggal_kegiatan'] ?? '') ?>">
        </label>
        <label class="field">
            <span class="field-label">Tingkat kegiatan <em>*</em></span>
            <select class="input" name="tingkat_kegiatan" required>
                <option value="">Pilih tingkat</option>
                <?php
                $levels = [
                    'institusi' => 'Institusi',
                    'kabupaten_kota' => 'Kabupaten / Kota',
                    'provinsi' => 'Provinsi',
                    'nasional' => 'Nasional',
                    'internasional' => 'Internasional',
                ];
                foreach ($levels as $value => $label):
                    ?>
                    <option value="<?= e($value) ?>" <?= ($record['tingkat_kegiatan'] ?? '') === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            Lokasi <span>(opsional)</span>
            <input class="input" name="lokasi" maxlength="150" placeholder="Kota, negara" value="<?= e($record['lokasi'] ?? '') ?>">
        </label>
        <label class="field">
            <span class="field-label">Capaian <em>*</em></span>
            <input class="input" name="capaian" required maxlength="150" placeholder="Contoh: Juara 1 / Finalis" value="<?= e($record['capaian'] ?? '') ?>">
        </label>
        <label class="field">
            <span class="field-label">Tautan bukti pendukung <em>*</em></span>
            <div class="input-with-icon">
                <span>↗</span>
                <input class="input" type="url" name="tautan_bukti" required maxlength="500" placeholder="https://..." value="<?= e($record['tautan_bukti'] ?? '') ?>">
            </div>
            <small>Tautan publik ke sertifikat, berita, atau dokumentasi.</small>
        </label>
        <label class="field field-full">
            <span class="field-label">Deskripsi / keterangan <em>*</em></span>
            <textarea class="input" name="deskripsi" rows="5" required placeholder="Jelaskan peran, proses, dan hasil yang dicapai..."><?= e($record['deskripsi'] ?? '') ?></textarea>
            <small>Jelaskan prestasi dengan ringkas dan jelas.</small>
        </label>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="submissions.php">Batal</a>
        <button class="button button-primary" type="submit">
            <?= $mode === 'edit' ? 'Kirim ulang pengajuan' : 'Kirim pengajuan' ?>
            <span>→</span>
        </button>
    </div>
</form>
<?php layout_end(); ?>
