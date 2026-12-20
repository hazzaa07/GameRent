<?php
require_once __DIR__.'/ipaymu_common.php';
header('Content-Type: application/json');
try{
 if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Method');
 $raw=file_get_contents('php://input');$b=json_decode($raw,true);if(!is_array($b))parse_str($raw,$b);
 $ref=(string)($b['reference_id']??'');$trx=(string)($b['trx_id']??'');
 if(!preg_match('/^IPSB-[a-f0-9]{32}$/D',$ref)||!ctype_digit($trx))throw new RuntimeException('Invalid reference');
 // Callback is only a trigger: independently authenticate transaction via signed merchant API.
 $p=payq('SELECT * FROM pembayaran WHERE reference_id=? AND metode_pembayaran=?','ss',$ref,'iPaymu Sandbox')->get_result()->fetch_assoc();if(!$p)throw new RuntimeException('Unknown reference');
 $d=ipapi('transaction',['transactionId'=>$trx]);
 if((string)($d['TransactionId']??'')!==$trx||empty($p['transaction_id'])||strcasecmp((string)($d['SessionId']??''),$p['transaction_id'])!==0)throw new RuntimeException('Session mismatch');
 if(!empty($d['ReferenceId'])&&$d['ReferenceId']!==$ref)throw new RuntimeException('Reference mismatch');
 $status=(int)($d['Status']??999);if(!in_array($status,[1,6,-2,2,5],true)){echo '{"ok":true}';exit;}
 $conn->begin_transaction();$r=payq('SELECT * FROM penyewaan WHERE id=? FOR UPDATE','i',$p['penyewaan_id'])->get_result()->fetch_assoc();$p=payq('SELECT * FROM pembayaran WHERE id=? FOR UPDATE','i',$p['id'])->get_result()->fetch_assoc();
 if(!ipactive($p) || !empty($p['paid_at'])){$conn->commit();echo '{"ok":true}';exit;}
 if(in_array($status,[1,6],true)){
 if(!$r||$r['status']!=='menunggu_pembayaran'||(float)($d['Amount']??-1)!==(float)$p['jumlah_bayar']||(float)$r['total_harga']!==(float)$p['jumlah_bayar'])throw new RuntimeException('Amount or rental mismatch');
 if (!gr_rental_open($r)) {
     // Dana terkonfirmasi setelah jadwal. Jangan memulai sewa atau meminta pembayaran lagi.
     payq("UPDATE pembayaran SET paid_at=COALESCE(paid_at,NOW()),catatan_admin=? WHERE id=?",
         'si','Dana dikonfirmasi iPaymu setelah jadwal. Periksa penyelesaian dengan customer.', $p['id']);
     $conn->commit();
     echo '{"ok":true}';
     exit;
 }
 payq("UPDATE pembayaran SET status_pembayaran='berhasil',paid_at=NOW(),verified_at=NOW() WHERE id=?",'i',$p['id']);payq("UPDATE penyewaan SET status='diproses' WHERE id=?",'i',$r['id']);$conn->commit();
 try{require_once __DIR__.'/email_common.php';gr_mail_rental($conn,(int)$r['id'],'paid');}catch(Throwable $e){error_log('iPaymu email failed');}
 }else{payq("UPDATE pembayaran SET status_pembayaran='gagal' WHERE id=?",'i',$p['id']);$conn->commit();}
 echo '{"ok":true}';
}catch(Throwable $e){$conn->rollback();error_log('iPaymu callback rejected: '.$e->getMessage());http_response_code(400);echo '{"ok":false}';}
