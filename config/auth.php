<?php

use App\Models\Admin;
use App\Models\Pelanggan;

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'pelanggan'),
        'passwords' => 'pelanggan',
    ],

    'guards' => [
        'pelanggan' => [
            'driver' => 'session',
            'provider' => 'pelanggan',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'admin',
        ],
    ],

    'providers' => [
        'pelanggan' => [
            'driver' => 'eloquent',
            'model' => Pelanggan::class,
        ],
        'admin' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
    ],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
