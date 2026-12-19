<?php

require_once dirname(__DIR__) . '/autentikasi.php';
global $db;
[$action, $uid, $media] = mulai_aksi(['save_application']);

$subcategories = category_subcategories();

if ($media) {
    http_response_code(403);
    exit('Aksi ini hanya tersedia untuk mahasiswa.');
}

$id = (int)post('id_pengajuan', '0');
$title = post('judul');
$category = post('kategori');
$subcategory = post('subkategori');
$event = post('nama_kegiatan');
$organizer = post('penyelenggara');
$date = post('tanggal_kegiatan');
$location = post('lokasi');
$level = post('tingkat_kegiatan');
$achievement = post('capaian');
$description = post('deskripsi');
$proof = post('tautan_bukti');

$levels = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];
$dateObj = DateTime::createFromFormat('!Y-m-d', $date);
$validDate = $dateObj && $dateObj->format('Y-m-d') === $date;
$validCategory = isset($subcategories[$category])
    && in_array($subcategory, $subcategories[$category], true);
$validLevel = in_array($level, $levels, true);
$validProof = $proof !== '' && valid_http_url($proof);

if (
    !$title
    || !$event
    || !$organizer
    || !$validDate
    || !$achievement
    || !$description
    || !$validCategory
    || !$validLevel
    || !$validProof
) {
    flash('error', 'Data tidak valid. Isi semua kolom wajib dengan kategori, tanggal, dan tautan bukti yang valid.');
    go($id ? 'application_form.php?id=' . $id : 'application_form.php');
}

if ($id) {
    $ownedStatement = mysqli_prepare(
        $db,
        'SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?'
    );
    mysqli_stmt_bind_param($ownedStatement, 'ii', $id, $uid);
    mysqli_stmt_execute($ownedStatement);
    $ownedResult = mysqli_stmt_get_result($ownedStatement);
    $owned = mysqli_fetch_assoc($ownedResult);
    mysqli_free_result($ownedResult);
    mysqli_stmt_close($ownedStatement);

    if (!$owned) {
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
    $history = mysqli_fetch_assoc($historyResult) !== null;
    mysqli_free_result($historyResult);
    mysqli_stmt_close($historyStatement);

    if ($owned['status'] === 'terbit' || ($owned['status'] === 'terkirim' && $history)) {
        flash('error', 'Pengajuan ini tidak dapat diubah setelah memiliki riwayat keputusan.');
        go('detail.php?id=' . $id);
    }

    $locationValue = $location ?: null;
    $proofValue = $proof ?: null;
    $updateStatement = mysqli_prepare(
        $db,
        'UPDATE pengajuan SET kategori = ?, subkategori = ?, judul = ?, nama_kegiatan = ?, penyelenggara = ?, tanggal_kegiatan = ?, lokasi = ?, tingkat_kegiatan = ?, capaian = ?, deskripsi = ?, tautan_bukti = ?, status = \'terkirim\' WHERE id_pengajuan = ? AND id_pengguna = ?'
    );
    mysqli_stmt_bind_param(
        $updateStatement,
        'sssssssssssii',
        $category,
        $subcategory,
        $title,
        $event,
        $organizer,
        $date,
        $locationValue,
        $level,
        $achievement,
        $description,
        $proofValue,
        $id,
        $uid
    );
    mysqli_stmt_execute($updateStatement);
    mysqli_stmt_close($updateStatement);

    $message = $owned['status'] === 'tolak'
        ? 'Pengajuan berhasil diperbaiki dan dikirim ulang.'
        : 'Perubahan pengajuan berhasil disimpan.';
    flash('success', $message);
    go('detail.php?id=' . $id);
}

$locationValue = $location ?: null;
$proofValue = $proof ?: null;
$insertStatement = mysqli_prepare(
    $db,
    'INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara, tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'terkirim\')'
);
mysqli_stmt_bind_param(
    $insertStatement,
    'isssssssssss',
    $uid,
    $category,
    $subcategory,
    $title,
    $event,
    $organizer,
    $date,
    $locationValue,
    $level,
    $achievement,
    $description,
    $proofValue
);
mysqli_stmt_execute($insertStatement);
mysqli_stmt_close($insertStatement);

$newId = (int)mysqli_insert_id($db);
flash('success', 'Pengajuan berhasil dikirim dan menunggu pemeriksaan Tim Media.');
go('detail.php?id=' . $newId);
