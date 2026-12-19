<?php

function require_login(): void
{
    if (!current_user()) {
        go('login.php');
    }
}
