<?php
// Copy this file to config.php only if you are configuring manually.
// The browser installer writes config.php automatically.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'devil_files',
        'user' => 'YOUR_DATABASE_USER',
        'pass' => 'YOUR_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'storage_path' => dirname(__DIR__) . '/devil-private-storage',
    'base_url' => '',
    'max_upload_bytes' => 104857600, // 100 MiB
    'session_name' => 'DEVILSESSID',
];
