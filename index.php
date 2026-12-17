<?php
// Mengarahkan pengguna ke halaman masuk atau dashboard.
require_once __DIR__ . '/includes/app.php';

go(current_user() ? 'dashboard.php' : 'login.php');
