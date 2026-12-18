<?php
/**
 * Template konfigurasi backend CPS.
 * Salin file ini menjadi `config.cps.php` (di luar Git, disarankan 1 folder di atas webroot)
 * lalu isi nilai kredensial & secret asli Anda di server.
 */
return [
    'DB_HOST'    => 'localhost',
    'DB_NAME'    => 'nama_database',
    'DB_USER'    => 'user_database',
    'DB_PASS'    => 'password_database',
    'DB_CHARSET' => 'utf8mb4',

    // Generate hash PIN di PHP CLI:
    // php -r "echo password_hash('PIN_ANDA', PASSWORD_DEFAULT), PHP_EOL;"
    'ADMIN_PIN_HASH' => '',

    // Generate secret token min 32 byte hex di PHP CLI:
    // php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    'TOKEN_SECRET'  => '',
    'TOKEN_TTL_SEC' => 43200, // 12 jam

    // Secret untuk endpoint bot_cek_tagihan (WA bot)
    'BOT_SECRET' => '',

    // Daftar origin frontend resmi yang diizinkan mengakses CORS
    'ALLOWED_ORIGINS' => [
        'https://domain-frontend-resmi.example',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ],
];
