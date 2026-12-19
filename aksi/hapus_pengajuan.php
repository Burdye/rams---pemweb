<?php

require_once dirname(__DIR__) . '/autentikasi.php';
global $db;
[$action, $uid, $media] = mulai_aksi(['delete_application']);

if ($media) {
    http_response_code(403);
    exit('Aksi ini hanya tersedia untuk mahasiswa.');
}

$id = (int)post('id_pengajuan', '0');
$rowStatement = mysqli_prepare(
    $db,
    'SELECT status FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?'
);
mysqli_stmt_bind_param($rowStatement, 'ii', $id, $uid);
mysqli_stmt_execute($rowStatement);
$rowResult = mysqli_stmt_get_result($rowStatement);
$row = mysqli_fetch_assoc($rowResult);
mysqli_free_result($rowResult);
mysqli_stmt_close($rowStatement);

$historyStatement = mysqli_prepare(
    $db,
    'SELECT id_verifikasi FROM riwayat_verifikasi WHERE id_pengajuan = ? LIMIT 1'
);
mysqli_stmt_bind_param($historyStatement, 'i', $id);
mysqli_stmt_execute($historyStatement);
$historyResult = mysqli_stmt_get_result($historyStatement);
$history = mysqli_fetch_assoc($historyResult);
mysqli_free_result($historyResult);
mysqli_stmt_close($historyStatement);

if (!$row || $row['status'] !== 'terkirim' || $history) {
    flash('error', 'Pengajuan ini tidak dapat dihapus.');
    go('detail.php?id=' . $id);
}

$deleteStatement = mysqli_prepare(
    $db,
    'DELETE FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?'
);
mysqli_stmt_bind_param($deleteStatement, 'ii', $id, $uid);
mysqli_stmt_execute($deleteStatement);
mysqli_stmt_close($deleteStatement);
flash('success', 'Pengajuan berhasil dihapus.');
go('submissions.php');
