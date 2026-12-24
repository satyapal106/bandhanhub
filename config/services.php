<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'razorpay' => [
        'key'            => env('RAZORPAY_KEY'),
        'secret'         => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url'       => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'ssl_verify'     => env('RAZORPAY_SSL_VERIFY', false),
    ],

    'paytm' => [
        'environment'  => env('PAYTM_ENVIRONMENT', 'staging'),
        'mid'          => env('PAYTM_MID', ''),
        'merchant_key' => env('PAYTM_MERCHANT_KEY', ''),
        'website'      => env('PAYTM_WEBSITE', 'WEBSTAGING'),
        'callback_url' => env('PAYTM_CALLBACK_URL', null),
        'base_url'     => env('PAYTM_BASE_URL', null),
        'ssl_verify'   => env('PAYTM_SSL_VERIFY', false),
    ],
];
