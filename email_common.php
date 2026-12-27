<?php
// Email failures must never undo a successful rental transaction.
function gr_mail_send($email, $name, $subject, $message, array $details = [], $path = '/login.php') {
    try {
        $cfg = require __DIR__.'/smtp_config.php';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
        if (!$cfg['enabled']) return false;
        $autoload = __DIR__.'/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;
        else foreach (['Exception','PHPMailer','SMTP'] as $class) require_once __DIR__.'/PHPMailer/src/'.$class.'.php';
        $m = new \PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP();
        $m->SMTPDebug = 0;
        $m->Debugoutput = 'error_log';

        $m->Host = $cfg['host'];
        $m->Port = (int)$cfg['port'];
        $m->SMTPAuth = true; $m->Username = $cfg['username']; $m->Password = $cfg['password'];
        $m->SMTPSecure = $cfg['encryption'] === 'ssl' ? 'ssl' : 'tls';
        $m->Timeout = 8; $m->CharSet = 'UTF-8';
        $m->setFrom($cfg['username'], $cfg['from_name']); $m->addAddress($email, $name);
        $e = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
        $rows = ''; $plain = '';
        foreach ($details as $k => $v) { $rows .= '<tr><td style="padding:10px;color:#b6cfc1">'.$e($k).'</td><td style="padding:10px;color:#fff">'.$e($v).'</td></tr>'; $plain .= "$k: $v\n"; }
        $url = (require __DIR__.'/app_config.php')['base_url'].'/'.ltrim($path,'/');
        $m->isHTML(true); $m->Subject = $subject.' | GameRent';
        $m->Body = '<div style="background:#0c1813;padding:24px;font-family:Arial,sans-serif;color:#fff"><div style="max-width:600px;margin:auto;background:#152d23;border-radius:14px;padding:24px"><h1 style="color:#79e6ab">GameRent.</h1><small>LEVEL UP YOUR GAMING EXPERIENCE</small><h2>'.$e($subject).'</h2><p>Halo, '.$e($name).'!</p><p>'.$e($message).'</p><table style="width:100%;background:#0c1813;border-radius:8px">'.$rows.'</table><p style="margin:28px 0"><a style="background:#22c55e;color:#081b10;padding:12px 20px;border-radius:8px;text-decoration:none" href="'.$e($url).'">Buka GameRent</a></p><p style="color:#b6cfc1">Ready to play? Game on!</p><small>Email otomatis GameRent.</small></div></div>';
        $m->AltBody = "Halo, $name!\n$subject\n$message\n$plain\n$url";
        return $m->send();
   } catch (Throwable $ex) {error_log('GameRent SMTP: pengiriman gagal.'); return false;
}
}
function gr_mail_rental(mysqli $conn, int $id, string $event) {
    try {
        require_once __DIR__.'/db_safe.php';
        $r = gr_db_result($conn, 'SELECT p.*,u.nama,u.email FROM penyewaan p JOIN users u ON u.id=p.user_id WHERE p.id=?','i',$id)->fetch_assoc();
        if (!$r) return false;
        $events = [
            'booking'=>['Booking berhasil','Pesanan berhasil dibuat. Silakan lakukan pembayaran sebelum batas waktu.'],
            'upload'=>['Bukti pembayaran diterima','Admin akan memverifikasi bukti pembayaran kamu.'],
            'paid'=>['Pembayaran berhasil','Pembayaran pesananmu sudah dikonfirmasi.'],
            'rejected'=>['Pembayaran ditolak','Silakan buka detail penyewaan untuk informasi lebih lanjut.'],
            'start'=>['Penyewaan dimulai','Barang telah diserahkan. Selamat bermain!'],
            'return'=>['Pengembalian selesai','Pengembalian telah dicatat. Terima kasih telah menyewa.'],
            'cancel'=>['Pesanan ditutup','Pesanan telah dibatalkan atau melewati batas pembayaran.'],
        ];
        if (!isset($events[$event])) return false;
        $details = ['Kode sewa'=>$r['kode_sewa'],'Mulai'=>$r['mulai_sewa'],'Selesai'=>$r['selesai_sewa'],'Total'=>'Rp '.number_format((float)$r['total_harga'],0,',','.'),'Status'=>str_replace('_',' ',$r['status'])];
        if ($event==='return') $details['Denda']='Rp '.number_format((float)$r['total_denda'],0,',','.');
        if ($event==='booking') $details['Batas pembayaran']=$r['batas_pembayaran'];
        return gr_mail_send($r['email']??'', $r['nama'], $events[$event][0], $events[$event][1], $details, '/customer/penyewaan_saya.php');
    } catch (Throwable $ex) { error_log('GameRent: notifikasi penyewaan gagal.'); return false; }
}
