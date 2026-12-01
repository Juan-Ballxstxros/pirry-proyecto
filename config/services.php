<?php

return [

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

    // Microservicio de notificaciones (carpeta pirry-notificaciones). Si estas dos
    // variables están vacías, Laravel envía los correos directamente con Gmail.
    'notificaciones' => [
        'url' => env('NOTIFICACIONES_URL'),
        'token' => env('NOTIFICACIONES_TOKEN'),
    ],

    // Pasarela de pagos PayPal. PayPal cobra en USD: cop_por_usd es la tasa de cambio.
    'paypal' => [
        'env' => env('PAYPAL_ENV', 'sandbox'), // sandbox | live
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'cop_por_usd' => env('PAYPAL_COP_POR_USD', 4000),
    ],

    // Pasarela Wompi (ya no se usa; se deja por si se activa más adelante).
    'wompi' => [
        'env' => env('WOMPI_ENV', 'sandbox'), // sandbox | production
        'public_key' => env('WOMPI_PUBLIC_KEY'),
        'private_key' => env('WOMPI_PRIVATE_KEY'),
        'integrity_secret' => env('WOMPI_INTEGRITY_SECRET'),
        'events_secret' => env('WOMPI_EVENTS_SECRET'),
    ],

    'gmail' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_REFRESH_TOKEN'),
        'from_email' => env('GOOGLE_GMAIL_FROM'),
    ],

];


