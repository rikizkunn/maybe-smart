<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Configuration
    |--------------------------------------------------------------------------
    */

    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot SDK Configuration
    |--------------------------------------------------------------------------
    | Required by irazasyed/telegram-bot-sdk
    */

    'bots' => [
        'smarthome' => [
            'token' => env('TELEGRAM_BOT_TOKEN', ''),
            'webhook_url' => env('TELEGRAM_WEBHOOK_URL', ''),
        ],
    ],

    'default' => 'smarthome',

    'async_requests' => false,
    'http_client_handler' => null,
    'resolve_command_dependencies' => true,
    'commands' => [],

];
