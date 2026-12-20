<?php
// Mode produksi: pesan teknis tidak ditampilkan ke browser.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Jakarta');

function gr_public_error(Throwable $e): string {
    if (in_array(get_class($e), [Exception::class, RuntimeException::class], true)) {
        return $e->getMessage();
    }
    error_log('GameRent: '.get_class($e).' kode '.(int)$e->getCode());
    return 'Proses gagal. Hubungi admin untuk pemeriksaan.';
}
