<?php

function require_media(): void
{
    require_login();

    if (!is_media()) {
        http_response_code(403);
        exit('Halaman ini hanya dapat diakses Tim Media.');
    }
}
