<?php
require_once '../rental_common.php';require_customer();checkpost();try{$conn->begin_transaction();$id=(int)($_POST['id']??0);$r=rental_lock($id);if((int)$r['user_id']!==(int)current_user_id()||$r['status']!=='menunggu_pembayaran')throw new RuntimeException('Pesanan tidak dapat dibatalkan.');$p=latest($id);if(rental_paid($id)||($p&&$p['status_pembayaran']==='pending'&&(!empty($p['bukti_pembayaran'])||($p['metode_pembayaran']??'')==='iPaymu Sandbox')))throw new RuntimeException('Hubungi admin untuk pembatalan pembayaran.');rq("UPDATE penyewaan SET status=IF(batas_pembayaran<=NOW(),'expired','dibatalkan') WHERE id=?",'i',$id);$conn->commit();
try {
require_once __DIR__.'/../email_common.php';
gr_mail_rental($conn, $id, 'cancel');
} catch (Throwable $mailError) { error_log('GameRent: notifikasi cancel gagal.'); }
header('Location: penyewaan_saya.php');exit;}catch(Throwable $e){rental_error($e,false);}
