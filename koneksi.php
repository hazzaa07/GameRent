<?php
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/classes/Database.php';

// Paket demo tidak boleh tersambung ke database utama secara otomatis.
if (!is_file(__DIR__.'/database.local.php')) {
    http_response_code(503);
    exit('Konfigurasi database demo belum tersedia. Ikuti petunjuk instalasi.');
}
// Default XAMPP sesuai proyek lama. Untuk hosting atau database demo,
// salin database.local.php.example menjadi database.local.php lalu isi sendiri.
$config = [
    'host' => 'localhost', 'username' => 'root', 'password' => '', 'database' => 'gamerent_demo'
];
if (is_file(__DIR__.'/database.local.php')) {
    $local = require __DIR__.'/database.local.php';
    if (is_array($local)) $config = array_replace($config, $local);
}
try {
    $conn = Database::connect($config);
} catch (Throwable $e) {
    error_log('GameRent: koneksi database gagal.');
    http_response_code(503);
    exit('Layanan database sedang tidak tersedia. Hubungi admin.');
}
unset($config, $local);
