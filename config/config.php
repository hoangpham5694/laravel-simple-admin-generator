<?php

use HoangPhamDev\SimpleAdminGenerator\Services\CaptchaHostnames;

$defaultHostname = parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST);

return [
    'page_name' => 'Simple admin generator',
    'page_name_short' => 'SAG',
    'prefix' => 'admin',
    'middleware' => ['web'], // you probably want to include 'web' here
    // Absolute path in the host Laravel application. Null uses resources/admin-menu-items.json.
    'menu_json_path' => null,
    'login_captcha_enabled' => env('SAG_LOGIN_CAPTCHA_ENABLE', env('SAG_LOGIN_CAPCHA_ENABLE', false)),
    'login_captcha_provider' => env('SAG_LOGIN_CAPTCHA_PROVIDER'),
    'turnstile' => [
        'site_key' => env('SAG_TURNSTILE_SITE_KEY'),
        'theme' => env('SAG_TURNSTILE_THEME', 'auto'),
        'appearance' => env('SAG_TURNSTILE_APPEARANCE'),
        'secret_key' => env('SAG_TURNSTILE_SECRET_KEY'),
        'hostname' => CaptchaHostnames::parse(
            env('SAG_TURNSTILE_HOSTNAMES', env('SAG_TURNSTILE_HOSTNAME', $defaultHostname))
        ),
    ],
    'recaptcha' => [
        'site_key' => env('SAG_RECAPTCHA_SITE_KEY'),
        'secret_key' => env('SAG_RECAPTCHA_SECRET_KEY'),
        'min_score' => env('SAG_RECAPTCHA_MIN_SCORE', 0.5),
        'hostname' => CaptchaHostnames::parse(
            env('SAG_RECAPTCHA_HOSTNAMES', env('SAG_RECAPTCHA_HOSTNAME', $defaultHostname))
        ),
    ],
    'search' => [
        'enabled' => false,
        'providers' => [],
        'min_length' => 2,
        'max_length' => 200,
        'limit_per_provider' => 10,
        'suggestions' => [
            'enabled' => true,
            'debounce_ms' => 300,
            'limit_per_provider' => 3,
            'max_results' => 10,
        ],
    ],
];
