<?php

declare(strict_types=1);

return [

    'name' => env('APP_NAME', 'LENTERA'),

    'timezone' => 'Asia/Makassar',

    'locale' => env('APP_LOCALE', 'id'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'id'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'),

    /*
    |--------------------------------------------------------------------------
    | Default User Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration defines the default user credentials that will be
    | used in local development environments. It is particularly useful
    | for quickly logging into the application without needing
    | to create a user manually.
    |
    */

    'default_user' => [
        'name' => env('DEFAULT_USER_NAME', 'Superadmin'),
        'email' => env('DEFAULT_USER_EMAIL', 'admin@lentera.com'),
        'password' => env('DEFAULT_USER_PASSWORD', 'password'),
    ],
];
