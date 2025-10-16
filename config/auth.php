<?php

return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    // -------------------------------------------------
    // Guards
    // -------------------------------------------------
    'guards' => [
        'web' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        'admin' => [
            'driver'   => 'session',
            'provider' => 'users',   // admin/waiter/cashier aynı users tablosunu kullanıyor
        ],

        'waiter' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        'cashier' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        // 🔴 DÜZELTME: customer artık 'customers' provider'ına bakıyor
        'customer' => [
            'driver'   => 'session',
            'provider' => 'customers',
        ],
        'kitchen' => ['driver' => 'session', 'provider' => 'users'],
    ],

    // -------------------------------------------------
    // Providers
    // -------------------------------------------------
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],

        // 🔴 EKLENDİ: Müşteri modeli
        'customers' => [
            'driver' => 'eloquent',
            'model'  => App\Models\Customer::class,
        ],
    ],

    // -------------------------------------------------
    // Password Reset
    // -------------------------------------------------
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ],

        // (Opsiyonel) müşteri "şifremi unuttum" için broker
        'customers' => [
            'provider' => 'customers',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
