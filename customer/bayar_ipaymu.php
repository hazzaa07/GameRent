<?php
require_once __DIR__.'/../ipaymu_common.php';
require_customer();
checkpost();
$id = (int)($_POST['id'] ?? 0);
$stage = 'pesanan';
$reserved = false;
$inTx = false;
$notice = 'Checkout belum dapat dimulai. Hubungi admin.';
try {
    $conn->begin_transaction();
    $inTx = true;
    $r = payq('SELECT * FROM penyewaan WHERE id=? AND user_id=? FOR UPDATE', 'ii', $id, current_user_id())->get_result()->fetch_assoc();
    if (!$r || $r['status'] !== 'menunggu_pembayaran' || !deadline($r)) {
        $notice = 'Pesanan tidak dapat dibayar.';
        throw new RuntimeException();
    }
    $stage = 'cek_pembayaran_lama';
    $p = latest($id);
    if (ipactive($p)) {
        if (ipurl($p['payment_url'] ?? null)) {
            $conn->commit();
            $inTx = false;
            header('Location: '.$p['payment_url']);
            exit;
        }
        $notice = 'Checkout sebelumnya belum terkonfirmasi. Jangan membayar ulang. Hubungi admin.';
        throw new RuntimeException();
    }
    if ($p && ($p['status_pembayaran'] === 'berhasil' || ($p['status_pembayaran'] === 'pending' && !empty($p['bukti_pembayaran'])))) {
        $notice = 'Pembayaran sudah diajukan.';
        throw new RuntimeException();
    }
    $stage = 'konfigurasi';
    $c = ipcfg();
    if (empty($c['enabled']) || !ctype_digit((string)($c['va'] ?? '')) ||
        !is_string($c['api_key'] ?? null) || trim($c['api_key']) === '' ||
        strpos($c['api_key'], 'ISI_') === 0 || empty($c['base_url'])) {
        throw new RuntimeException();
    }
    if (!gr_checkout_ready($c)) {
        $notice = 'Alamat notifikasi Sandbox belum siap. Belum ada checkout baru.';
        throw new RuntimeException();
    }
    $stage = 'curl_web';
    if (!function_exists('curl_init') || !function_exists('curl_exec')) throw new RuntimeException();
    $stage = 'nominal';
    $amount = (int)$r['total_harga'];
    if ($amount <= 0 || (float)$r['total_harga'] !== (float)$amount) throw new RuntimeException();
    $stage = 'simpan_pending';
    $ref = 'IPSB-'.bin2hex(random_bytes(16));
    payq("INSERT INTO pembayaran(penyewaan_id,reference_id,metode_pembayaran,channel_pembayaran,jumlah_bayar,status_pembayaran) VALUES(?,?,'iPaymu Sandbox','iPaymu',?,'pending')", 'isi', $id, $ref, $amount);
    $pid = $conn->insert_id;
    $conn->commit();
    $inTx = false;
    $reserved = true;
    $stage = 'permintaan_api';
    $base = rtrim($c['base_url'], '/');
    $back = $base.'/customer/pembayaran.php?id='.$id;
    $d = ipapi('payment', [
        'product'=>['GameRent '.$r['kode_sewa']], 'qty'=>[1], 'price'=>[$amount],
        'description'=>['Sewa gaming - simulasi'], 'returnUrl'=>$back, 'cancelUrl'=>$back,
        'notifyUrl'=>rtrim($c['notify_base_url'] ?? $base, '/').'/ipaymu_callback.php', 'referenceId'=>$ref, 'expired'=>1, 'feeDirection'=>'BUYER'
    ]);
    $stage = 'url_kosong';
    $url = $d['Url'] ?? $d['URL'] ?? $d['url'] ?? null;
    if (!is_string($url) || $url === '') throw new RuntimeException();
    $stage = 'url_ditolak';
    if (!ipurl($url) || !filter_var($url, FILTER_VALIDATE_URL) || isset(parse_url($url)['user'])
        || (parse_url($url, PHP_URL_PORT) ?? 443) !== 443) throw new RuntimeException();
    $stage = 'id_sesi_tidak_valid';
    $session = $d['SessionID'] ?? $d['SessionId'] ?? $d['sessionId'] ?? null;
    if (!is_string($session) || trim($session) === '') throw new RuntimeException();
    $stage = 'simpan_url_dan_sesi';
    $stmt = payq("UPDATE pembayaran SET payment_url=?,transaction_id=? WHERE id=? AND reference_id=? AND status_pembayaran='pending'", 'ssis', $url, $session, $pid, $ref);
    if ($stmt->affected_rows !== 1) throw new RuntimeException();
    $stage = 'redirect';
    if (headers_sent()) throw new RuntimeException();
    header('Location: '.$url, true, 303);
    exit;
} catch (Throwable $e) {
    if ($inTx) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
    }
    error_log(sprintf('GameRent iPaymu GR-IP-DIAG pesanan=%d tahap=%s jenis=%s kode=%d file=%s baris=%d',
        $id, $stage, get_class($e), $e->getCode(), basename($e->getFile()), $e->getLine()));
    http_response_code(400);
    payhead('iPaymu');
    echo '<section>'.pe($reserved ? 'Checkout belum dapat dipastikan. Jangan membayar ulang. Hubungi admin.' : $notice).'</section>';
    payfoot();
}
