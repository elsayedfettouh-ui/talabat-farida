<?php

use App\Models\Admin;
use App\Models\Customer;
use App\Models\MerchantUser;

/*
 * Three account types, each with its own guard and table (D-038, D-053):
 * the super admin on /admin, merchants and their staff on /merchant, and
 * buyers in the store. Merchant accounts reset a forgotten password with a link by
 * email, valid 60 minutes (docs/14-egypt.md, part 3, D-224).
 */
return [

    'defaults' => [
        'guard' => 'customer',
        'passwords' => 'merchant_users',
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
        'merchant' => [
            'driver' => 'session',
            'provider' => 'merchant_users',
        ],
        'customer' => [
            'driver' => 'session',
            'provider' => 'customers',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
        'merchant_users' => [
            'driver' => 'eloquent',
            'model' => MerchantUser::class,
        ],
        'customers' => [
            'driver' => 'eloquent',
            'model' => Customer::class,
        ],
    ],

    // Unused (D-085); kept because Laravel expects a default broker.
    'passwords' => [
        'merchant_users' => [
            'provider' => 'merchant_users',
            'table' => 'merchant_password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    // A super admin made by AdminSeeder on local and staging (docs/12-accounts.md, part 6).
    'seed_admin' => [
        'name' => env('SEED_ADMIN_NAME', 'المدير'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

];
