<?php
return [
    'page_name' => 'Simple admin generator',
    'page_name_short' => 'SAG',
    'prefix' => 'admin',
    'middleware' => ['web'], // you probably want to include 'web' here
    // Absolute path in the host Laravel application. Null uses resources/admin-menu-items.json.
    'menu_json_path' => null,
    'recaptcha' => [
        'enabled' => env('SAG_RECAPTCHA_ENABLED', false),
        'site_key' => env('SAG_RECAPTCHA_SITE_KEY'),
        'secret_key' => env('SAG_RECAPTCHA_SECRET_KEY'),
        'min_score' => env('SAG_RECAPTCHA_MIN_SCORE', 0.5),
        'hostname' => env('SAG_RECAPTCHA_HOSTNAME', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
    ],
];
