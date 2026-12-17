<?php
declare(strict_types=1);

// Memproses aksi formulir seperti pengajuan, pemeriksaan, dan pembaruan profil.
require_once __DIR__ . '/includes/app.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

verify_csrf();

$action = post('action');
$uid = (int)current_user()['id_pengguna'];
$media = is_media();
global $db;

switch ($action) {
    case 'save_application': {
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
            $owned = db_one(
                'SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?',
                'ii',
                [$id, $uid]
            );

            if (!$owned) {
                http_response_code(404);
                exit('Pengajuan tidak ditemukan.');
            }

            $history = (bool)db_one(
                'SELECT id_verifikasi FROM riwayat_verifikasi WHERE id_pengajuan = ? LIMIT 1',
                'i',
                [$id]
            );

            if ($owned['status'] === 'terbit' || ($owned['status'] === 'terkirim' && $history)) {
                flash('error', 'Pengajuan ini tidak dapat diubah setelah memiliki riwayat keputusan.');
                go('detail.php?id=' . $id);
            }

            db_exec(
                'UPDATE pengajuan SET kategori = ?, subkategori = ?, judul = ?, nama_kegiatan = ?, penyelenggara = ?, tanggal_kegiatan = ?, lokasi = ?, tingkat_kegiatan = ?, capaian = ?, deskripsi = ?, tautan_bukti = ?, status = \'terkirim\' WHERE id_pengajuan = ? AND id_pengguna = ?',
                'sssssssssssii',
                [
                    $category,
                    $subcategory,
                    $title,
                    $event,
                    $organizer,
                    $date,
                    $location ?: null,
                    $level,
                    $achievement,
                    $description,
                    $proof ?: null,
                    $id,
                    $uid,
                ]
            );

            $message = $owned['status'] === 'tolak'
                ? 'Pengajuan berhasil diperbaiki dan dikirim ulang.'
                : 'Perubahan pengajuan berhasil disimpan.';
            flash('success', $message);
            go('detail.php?id=' . $id);
        }

        db_exec(
            'INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara, tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'terkirim\')',
            'isssssssssss',
            [
                $uid,
                $category,
                $subcategory,
                $title,
                $event,
                $organizer,
                $date,
                $location ?: null,
                $level,
                $achievement,
                $description,
                $proof ?: null,
            ]
        );

        $newId = (int)mysqli_insert_id($db);
        flash('success', 'Pengajuan berhasil dikirim dan menunggu pemeriksaan Tim Media.');
        go('detail.php?id=' . $newId);
    }

    case 'delete_application': {
        if ($media) {
            http_response_code(403);
            exit('Aksi ini hanya tersedia untuk mahasiswa.');
        }

        $id = (int)post('id_pengajuan', '0');
        $row = db_one(
            'SELECT status FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?',
            'ii',
            [$id, $uid]
        );
        $history = db_one(
            'SELECT id_verifikasi FROM riwayat_verifikasi WHERE id_pengajuan = ? LIMIT 1',
            'i',
            [$id]
        );

        if (!$row || $row['status'] !== 'terkirim' || $history) {
            flash('error', 'Pengajuan ini tidak dapat dihapus.');
            go('detail.php?id=' . $id);
        }

        db_exec(
            'DELETE FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?',
            'ii',
            [$id, $uid]
        );
        flash('success', 'Pengajuan berhasil dihapus.');
        go('submissions.php');
    }

    case 'review_application': {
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
            $row = db_one(
                'SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE',
                'i',
                [$id]
            );

            if (!$row || $row['status'] !== 'terkirim') {
                mysqli_rollback($db);
                flash('error', 'Pengajuan ini sudah diproses atau tidak ditemukan.');
                go('submissions.php');
            }

            db_exec(
                'INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan) VALUES (?, ?, ?, ?)',
                'iiss',
                [$id, $uid, $decision, $decision === 'tolak' ? $note : null]
            );

            if ($decision === 'terbit') {
                foreach ($newPublications as [$platform, $link]) {
                    db_exec(
                        'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES (?, ?, ?, ?, ?)',
                        'iisss',
                        [$id, $uid, $platform, $link, $pubDate]
                    );
                }
            }

            db_exec(
                'UPDATE pengajuan SET status = ? WHERE id_pengajuan = ?',
                'si',
                [$decision, $id]
            );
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
    }

    case 'add_publication': {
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

        $row = db_one(
            'SELECT status FROM pengajuan WHERE id_pengajuan = ?',
            'i',
            [$id]
        );

        if (!$row || $row['status'] !== 'terbit') {
            flash('error', 'Tautan tambahan hanya dapat dicatat untuk prestasi yang sudah terbit.');
            go('detail.php?id=' . $id);
        }

        db_exec(
            'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES (?, ?, ?, ?, ?)',
            'iisss',
            [$id, $uid, $platform, $link, $date]
        );
        flash('success', 'Tautan publikasi tambahan berhasil dicatat.');
        go('detail.php?id=' . $id);
    }

    case 'update_profile': {
        $name = post('nama_lengkap');
        $email = mb_strtolower(post('email'));
        $nim = post('nomor_identitas');
        $password = post('password');
        $invalidProfile = mb_strlen($name) < 3
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($password !== '' && mb_strlen($password) < 8)
            || (current_user()['peran'] === 'mahasiswa' && $nim === '');

        if ($invalidProfile) {
            flash('error', 'Periksa kembali data profil dan kata sandi.');
            go('profile.php');
        }

        $taken = db_one(
            'SELECT id_pengguna FROM pengguna WHERE (surel = ? OR (nomor_identitas = ? AND ? <> \'\')) AND id_pengguna <> ?',
            'sssi',
            [$email, $nim, $nim, $uid]
        );

        if ($taken) {
            flash('error', 'Email atau NIM sudah digunakan akun lain.');
            go('profile.php');
        }

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_exec(
                'UPDATE pengguna SET nama_lengkap = ?, nomor_identitas = ?, surel = ?, kata_sandi = ? WHERE id_pengguna = ?',
                'ssssi',
                [$name, $nim ?: null, $email, $hash, $uid]
            );
        } else {
            db_exec(
                'UPDATE pengguna SET nama_lengkap = ?, nomor_identitas = ?, surel = ? WHERE id_pengguna = ?',
                'sssi',
                [$name, $nim ?: null, $email, $uid]
            );
        }

        $_SESSION['user']['nama_lengkap'] = $name;
        $_SESSION['user']['nomor_identitas'] = $nim ?: null;
        $_SESSION['user']['surel'] = $email;

        flash('success', 'Profil berhasil diperbarui.');
        go('profile.php');
    }

    case 'create_media': {
        if (!$media) {
            http_response_code(403);
            exit('Aksi ini hanya tersedia untuk Tim Media.');
        }

        $name = post('nama_lengkap');
        $email = mb_strtolower(post('email'));
        $password = post('password');
        $invalidStaffData = mb_strlen($name) < 3
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($password) < 8;

        if ($invalidStaffData) {
            flash('error', 'Lengkapi nama, email valid, dan kata sandi minimal 8 karakter.');
            go('users.php#buat-akun');
        }

        if (db_one('SELECT id_pengguna FROM pengguna WHERE surel = ?', 's', [$email])) {
            flash('error', 'Email tersebut sudah terdaftar.');
            go('users.php#buat-akun');
        }

        db_exec(
            'INSERT INTO pengguna (nama_lengkap, surel, kata_sandi, peran) VALUES (?, ?, ?, \'media\')',
            'sss',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        flash('success', 'Akun Tim Media berhasil ditambahkan.');
        go('users.php');
    }

    default:
        http_response_code(400);
        exit('Aksi tidak dikenal.');
}
