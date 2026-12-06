<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Card payments (docs/07-payments-shipping.md, part 16). Values only in .env (D-141).
    'moyasar' => [
        'publishable_key' => env('MOYASAR_PUBLISHABLE_KEY'),
        'secret_key' => env('MOYASAR_SECRET_KEY'),
        'webhook_secret' => env('MOYASAR_WEBHOOK_SECRET'),
        // The store's name on the Apple Pay sheet, English letters only; empty means cards only.
        // English letters only (a Moyasar rule), D-152.
        'apple_pay_label' => env('MOYASAR_APPLE_PAY_LABEL', 'Talabat Farida'),
        'url' => 'https://api.moyasar.com/v1',
    ],

    // Text messages: "log" writes them to the log, "taqnyat" sends them (part 9).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    'taqnyat' => [
        'token' => env('TAQNYAT_TOKEN'),
        'sender' => env('TAQNYAT_SENDER'),
        'url' => 'https://api.taqnyat.sa/v1',
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
