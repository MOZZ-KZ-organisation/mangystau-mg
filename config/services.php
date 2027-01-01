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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // SMS_DRIVER=log работает только не на боевом сервере
    'sms' => [
        'driver' => env('SMS_DRIVER'),
        // Только для SMS_DRIVER=stub, до подключения провайдера
        'stub_code' => env('SMS_STUB_CODE'),
        'stub_users' => env('SMS_STUB_USERS'),
        'consent_version' => env('CONSENT_VERSION', '1'),
    ],

    // Выдуманные расчётные листы и документы, пока системы заказчика не подключены
    'demo_data' => env('DEMO_DATA', false),

    // Передача данных в ERP. Без адреса https:// и даты начала обмен выключен
    'erp' => [
        'url' => env('ERP_URL'),
        'token' => env('ERP_TOKEN'),
        // С какого дня передавать, например 2027-02-01
        'since' => env('ERP_SINCE'),
    ],

    // Путь к JSON-ключу сервисного аккаунта. В репозиторий файл не добавлять
    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
    ],

];
