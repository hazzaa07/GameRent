<?php
require_once __DIR__.'/../auth.php';
require_customer();
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../classes/RentalQuote.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
FormToken::verify('booking');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
try {
    $db = new Database($conn);
    $db->statement('SET time_zone = ?', 's', '+07:00')->close();
    $quote = (new RentalQuote($db))->calculate($_POST);
    echo json_encode($quote, JSON_THROW_ON_ERROR);
} catch (DomainException $e) {
    echo json_encode(['error'=>$e->getMessage()]);
} catch (Throwable $e) {
    error_log('GameRent estimasi: '.get_class($e));
    http_response_code(503);
    echo '{"error":"Estimasi belum tersedia. Coba lagi."}';
}
