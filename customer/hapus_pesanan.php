<?php
ob_start();
require_once __DIR__ . '/../rental_common.php';
require_once __DIR__ . '/../auth.php';
ob_end_clean();
require_customer();
checkpost();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); exit('ID tidak valid.'); }
try {
    $stmt = rq("UPDATE penyewaan p SET disembunyikan_customer = 1
        WHERE p.id = ? AND p.user_id = ? AND p.status = 'expired'
        AND p.disembunyikan_customer = 0
        AND NOT EXISTS (SELECT 1 FROM pembayaran b WHERE b.penyewaan_id = p.id AND b.status_pembayaran = 'berhasil')",
        'ii', $id, (int)current_user_id());
    $_SESSION['hapus_expired_flash'] = $stmt->affected_rows === 1
        ? 'Pesanan expired berhasil dihapus dari riwayat kamu.'
        : 'Pesanan tidak ditemukan atau tidak dapat dihapus.';
    $stmt->close();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $_SESSION['hapus_expired_flash'] = 'Gagal menghapus pesanan. Periksa konfigurasi database.';
}
header('Location: penyewaan_saya.php', true, 303);
exit;
