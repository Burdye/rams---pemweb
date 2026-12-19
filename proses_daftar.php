<?php
global $db;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = post('nama_lengkap');
    $nim = post('nomor_identitas');
    $email = mb_strtolower(post('email'));
    $password = post('password');

    $invalidData = mb_strlen($name) < 3
        || $nim === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($password) < 8;

    if ($invalidData) {
        $error = 'Lengkapi data yang valid. Kata sandi minimal 8 karakter.';
    } else {
        $accountStatement = mysqli_prepare(
            $db,
            'SELECT id_pengguna FROM pengguna WHERE surel = ? OR nomor_identitas = ?'
        );
        mysqli_stmt_bind_param($accountStatement, 'ss', $email, $nim);
        mysqli_stmt_execute($accountStatement);
        $accountResult = mysqli_stmt_get_result($accountStatement);
        $accountExists = mysqli_fetch_assoc($accountResult) !== null;
        mysqli_free_result($accountResult);
        mysqli_stmt_close($accountStatement);

        if ($accountExists) {
            $error = 'Email atau NIM sudah terdaftar.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertStatement = mysqli_prepare(
                $db,
                'INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, \'mahasiswa\')'
            );
            mysqli_stmt_bind_param($insertStatement, 'ssss', $name, $nim, $email, $passwordHash);
            mysqli_stmt_execute($insertStatement);
            mysqli_stmt_close($insertStatement);

            flash('success', 'Akun berhasil dibuat. Silakan masuk untuk melanjutkan.');
            go('login.php');
        }
    }
}
