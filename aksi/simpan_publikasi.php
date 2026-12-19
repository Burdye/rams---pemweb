<?php

require_once dirname(__DIR__) . '/autentikasi.php';
global $db;
[$action, $uid, $media] = mulai_aksi(['add_publication']);

if (!$media) {
    http_response_code(403);
    exit('Aksi ini hanya tersedia untuk Tim Media.');
}

$id = (int)post('id_pengajuan', '0');
$platform = post('media_publikasi');
$link = post('tautan_publikasi');
$date = post('diterbitkan_pada');
$dateObj = DateTime::createFromFormat('!Y-m-d', $date);
$validPlatform = in_array($platform, ['instagram', 'situs_web', 'facebook', 'lainnya'], true);
$validDate = $dateObj && $dateObj->format('Y-m-d') === $date;

if (!$validPlatform || !valid_http_url($link) || !$validDate) {
    flash('error', 'Media, tautan, atau tanggal publikasi tidak valid.');
    go('detail.php?id=' . $id);
}

$rowStatement = mysqli_prepare($db, 'SELECT status FROM pengajuan WHERE id_pengajuan = ?');
mysqli_stmt_bind_param($rowStatement, 'i', $id);
mysqli_stmt_execute($rowStatement);
$rowResult = mysqli_stmt_get_result($rowStatement);
$row = mysqli_fetch_assoc($rowResult);
mysqli_free_result($rowResult);
mysqli_stmt_close($rowStatement);

if (!$row || $row['status'] !== 'terbit') {
    flash('error', 'Tautan tambahan hanya dapat dicatat untuk prestasi yang sudah terbit.');
    go('detail.php?id=' . $id);
}

$publicationInsert = mysqli_prepare(
    $db,
    'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES (?, ?, ?, ?, ?)'
);
mysqli_stmt_bind_param($publicationInsert, 'iisss', $id, $uid, $platform, $link, $date);
mysqli_stmt_execute($publicationInsert);
mysqli_stmt_close($publicationInsert);
flash('success', 'Tautan publikasi tambahan berhasil dicatat.');
go('detail.php?id=' . $id);
