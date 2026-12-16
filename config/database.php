<?php
/**
 * Konfigurasi koneksi database MySQL.
 * Ubah nilai di bawah ini apabila konfigurasi MySQL Anda berbeda.
 */
return [
    'host'     => getenv('BCC_DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('BCC_DB_PORT') ?: '3306',
    'database' => getenv('BCC_DB_NAME') ?: 'best_copy_center',
    'username' => getenv('BCC_DB_USER') ?: 'root',
    'password' => getenv('BCC_DB_PASS') !== false ? getenv('BCC_DB_PASS') : '',
    'charset'  => 'utf8mb4',
];
