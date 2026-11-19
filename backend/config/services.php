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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Checkout Pro de Mercado Pago (pago opcional de un turno). Sin token no se
    // ofrece el botón. MP_SANDBOX=true usa el checkout de prueba.
    'mercadopago' => [
        'access_token' => env('MP_ACCESS_TOKEN'),
        'sandbox' => env('MP_SANDBOX', true),
    ],

    // Cuenta única con rol administradora, sembrada por AdministradoraSeeder
    // (ver docs/roles-y-permisos.md).
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Cuentas con rol Profesional, sembradas por ProfesionalSeeder (ampliación
    // multi-profesional). El email/contraseña de cada una se configuran por
    // variable de entorno, mismo motivo que 'admin': deben ser reales y
    // configurables para que la recuperación de contraseña (RF-18) funcione.
    'profesionales' => [
        'cynthia' => [
            'email' => env('PROFESIONAL_CYNTHIA_EMAIL'),
            'password' => env('PROFESIONAL_CYNTHIA_PASSWORD'),
        ],
        'doris' => [
            'email' => env('PROFESIONAL_DORIS_EMAIL'),
            'password' => env('PROFESIONAL_DORIS_PASSWORD'),
        ],
        'lelia' => [
            'email' => env('PROFESIONAL_LELIA_EMAIL'),
            'password' => env('PROFESIONAL_LELIA_PASSWORD'),
        ],
    ],

];
