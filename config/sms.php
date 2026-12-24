<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SMS Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for sending transactional & OTP SMS via HTTP API Gateway.
    |
    */

    'enabled' => env('SMS_ENABLED', true),

    'url' => env('SMS_GATEWAY_URL', 'https://pgapi.smartping.ai/fe/api/v1/send'),

    'username' => env('SMS_USERNAME', 'Sayyad_bandhan.trans'),

    'password' => env('SMS_PASSWORD', 'UJBr9'),

    'sender_id' => env('SMS_SENDER_ID', 'BNDHUB'),

    'unicode' => env('SMS_UNICODE', 'false'),

    'dlt_content_id' => env('SMS_DLT_CONTENT_ID', '1777179066233942075'),
];
