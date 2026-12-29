<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MikroTik RouterOS v7 REST API Configuration
    |--------------------------------------------------------------------------
    |
    | Aktifkan MIKROTIK_ENABLED=true di file .env setelah MikroTik RouterOS v7
    | siap menerima koneksi REST API (/rest/...).
    |
    */
    'enabled' => filter_var(env('MIKROTIK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // http (www, port 80) atau https (www-ssl, port 443)
    'scheme' => env('MIKROTIK_SCHEME', 'http'),

    // IP atau hostname router MikroTik, misal: 192.168.88.1
    'host' => env('MIKROTIK_HOST', '192.168.88.1'),

    // Port REST API (80 untuk http, 443 untuk https, atau port custom www/www-ssl)
    'port' => (int) env('MIKROTIK_PORT', 80),

    // Akun API khusus di RouterOS (/user add name=laravel-api ...)
    'username' => env('MIKROTIK_USERNAME', 'laravel-api'),
    'password' => env('MIKROTIK_PASSWORD', ''),

    // Nonaktifkan verifikasi SSL jika menggunakan self-signed certificate di LAN
    'verify_ssl' => filter_var(env('MIKROTIK_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),

    // Timeout HTTP request ke RouterOS dalam detik
    'timeout' => (int) env('MIKROTIK_TIMEOUT', 8),

    // Nama Hotspot Server di MikroTik (misal: hotspot1 atau all)
    'hotspot_server' => env('MIKROTIK_HOTSPOT_SERVER', 'all'),

    // Prefix nama Hotspot User Profile yang dibuat otomatis di MikroTik
    'profile_prefix' => env('MIKROTIK_PROFILE_PREFIX', 'ichibot-'),

    // Nama SSID WiFi untuk ditampilkan di halaman login & splash screen
    'wifi_ssid' => env('MIKROTIK_WIFI_SSID', 'MS Robotics WiFi'),
];
