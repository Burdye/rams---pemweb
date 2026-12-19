<?php

// Keputusan pemeriksaan mencakup penolakan dan penerbitan.
require_once dirname(__DIR__) . '/autentikasi.php';
global $db;
[$action, $uid, $media] = mulai_aksi(['review_application']);

if (!$media) {
    http_response_code(403);
    exit('Aksi ini hanya tersedia untuk Tim Media.');
}

$id = (int)post('id_pengajuan', '0');
$decision = post('keputusan');
$note = post('catatan');

if (!in_array($decision, ['tolak', 'terbit'], true)) {
    flash('error', 'Pilih keputusan pemeriksaan.');
    go('detail.php?id=' . $id);
}

$platforms = $_POST['media_publikasi'] ?? [];
$links = $_POST['tautan_publikasi'] ?? [];
$pubDate = post('diterbitkan_pada');
$newPublications = [];

if ($decision === 'terbit') {
    foreach ((array)$links as $index => $link) {
        $link = trim((string)$link);
        $platform = trim((string)($platforms[$index] ?? ''));

        if ($link === '' && $platform === '') {
            continue;
        }

        $validPlatform = in_array($platform, ['instagram', 'situs_web', 'facebook', 'lainnya'], true);

        if (!$validPlatform || !valid_http_url($link)) {
            flash('error', 'Setiap tautan publikasi harus memiliki media dan URL http/https yang valid.');
            go('detail.php?id=' . $id);
        }

        $newPublications[] = [$platform, $link];
    }

    $dateObj = DateTime::createFromFormat('!Y-m-d', $pubDate);

    if (!$newPublications || !$dateObj || $dateObj->format('Y-m-d') !== $pubDate) {
        flash('error', 'Untuk menerbitkan prestasi, masukkan minimal satu tautan dan tanggal publikasi yang valid.');
        go('detail.php?id=' . $id);
    }
} elseif ($note === '') {
    flash('error', 'Alasan penolakan wajib diisi.');
    go('detail.php?id=' . $id);
}

try {
    mysqli_begin_transaction($db);
    $rowStatement = mysqli_prepare(
        $db,
        'SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE'
    );
    mysqli_stmt_bind_param($rowStatement, 'i', $id);
    mysqli_stmt_execute($rowStatement);
    $rowResult = mysqli_stmt_get_result($rowStatement);
    $row = mysqli_fetch_assoc($rowResult);
    mysqli_free_result($rowResult);
    mysqli_stmt_close($rowStatement);

    if (!$row || $row['status'] !== 'terkirim') {
        mysqli_rollback($db);
        flash('error', 'Pengajuan ini sudah diproses atau tidak ditemukan.');
        go('submissions.php');
    }

    $reviewNote = $decision === 'tolak' ? $note : null;
    $historyInsert = mysqli_prepare(
        $db,
        'INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($historyInsert, 'iiss', $id, $uid, $decision, $reviewNote);
    mysqli_stmt_execute($historyInsert);
    mysqli_stmt_close($historyInsert);

    if ($decision === 'terbit') {
        foreach ($newPublications as [$platform, $link]) {
            $publicationInsert = mysqli_prepare(
                $db,
                'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($publicationInsert, 'iisss', $id, $uid, $platform, $link, $pubDate);
            mysqli_stmt_execute($publicationInsert);
            mysqli_stmt_close($publicationInsert);
        }
    }

    $statusUpdate = mysqli_prepare($db, 'UPDATE pengajuan SET status = ? WHERE id_pengajuan = ?');
    mysqli_stmt_bind_param($statusUpdate, 'si', $decision, $id);
    mysqli_stmt_execute($statusUpdate);
    mysqli_stmt_close($statusUpdate);
    mysqli_commit($db);
} catch (Throwable $e) {
    mysqli_rollback($db);
    throw $e;
}

$message = $decision === 'tolak'
    ? 'Alasan penolakan berhasil dicatat.'
    : 'Keputusan terbit dan tautan publikasi berhasil disimpan.';
flash('success', $message);
go('detail.php?id=' . $id);
