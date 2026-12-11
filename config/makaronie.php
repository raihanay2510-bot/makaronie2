<?php

return [
    // Alamat situs untuk tautan reset password (harus sama dengan APP_URL)
    'frontend_url' => env('FRONTEND_URL', env('APP_URL', 'http://127.0.0.1:8000')),

    // Hanya untuk pengujian lokal
    'dev_show_reset_link' => env('DEV_SHOW_RESET_LINK', false),
];