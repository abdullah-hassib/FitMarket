<?php

return [
    // Safe for a university demo: outgoing mail goes to Laravel's local log by default.
    // Set MAIL_MAILER=smtp and provide SMTP credentials only for authorized real delivery.
    'default' => env('MAIL_MAILER', 'log'),
    'mailers' => [
        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 10,
        ],
    ],
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@fitmarket.test'),
        'name' => env('MAIL_FROM_NAME', 'FitMarket'),
    ],
];
