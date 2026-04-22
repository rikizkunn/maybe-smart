<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | MQTT Broker Configuration
    |--------------------------------------------------------------------------
    |
    | Connection settings for the Mosquitto MQTT broker used by NodeMCU
    | devices in the smart home system.
    |
    */

    'host' => env('MQTT_HOST', '127.0.0.1'),
    'port' => (int) env('MQTT_PORT', 1883),
    'username' => env('MQTT_USERNAME', ''),
    'password' => env('MQTT_PASSWORD', ''),
    'client_id' => env('MQTT_CLIENT_ID', 'laravel-smarthome-' . env('APP_ENV', 'local')),
    'keep_alive' => (int) env('MQTT_KEEP_ALIVE', 60),
    'clean_session' => (bool) env('MQTT_CLEAN_SESSION', true),
    'use_tls' => (bool) env('MQTT_USE_TLS', false),

    /*
    |--------------------------------------------------------------------------
    | MQTT Topics
    |--------------------------------------------------------------------------
    */

    'topics' => [
        'pir' => 'home/pir',
        'temp' => 'home/temp',
        'gate_rfid' => 'home/gate/rfid',
        'gate_status' => 'home/gate/status',
        'gate_set' => 'home/gate/set',
        'lamp_status' => 'home/lamp/+/status',
        'lamp_set' => 'home/lamp/{room}/set',
        'device_heartbeat' => 'home/device/+/heartbeat',
    ],

    /*
    |--------------------------------------------------------------------------
    | Reconnection Settings
    |--------------------------------------------------------------------------
    */

    'reconnect_delay' => (int) env('MQTT_RECONNECT_DELAY', 5),
    'max_reconnect_attempts' => (int) env('MQTT_MAX_RECONNECT', 10),

];
