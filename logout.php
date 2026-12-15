<?php
require_once __DIR__ . '/includes/app.php';

$_SESSION = [];
session_destroy();

go('login.php');
