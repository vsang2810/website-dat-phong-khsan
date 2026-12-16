<?php
if (is_file(__DIR__ . '/database.prod.php') && str_starts_with(__DIR__, '/var/www/')) {
    return require __DIR__ . '/database.prod.php';
}
// Cập nhật thông tin này theo cấu hình MySQL trên máy của bạn.
return [
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => 'ks_nhom6',
    'username' => 'root',
    'password' => '',
];
