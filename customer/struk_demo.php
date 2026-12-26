<?php
require_once __DIR__.'/../payment_common.php';
require_once __DIR__.'/alur_demo.php';
require_login();
$admin=current_user_role()==='admin';
if($admin)require_admin();else require_customer();
header('Cache-Control: private, no-store');
$uid=(int)current_user_id();
$id=(int)($_GET['id']??0);
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post)checkpost();
function moneySim($v){return 'Rp '.number_format($v,0,',','.');}
function simStop($msg){http_response_code(409);exit(pe($msg).' <a href="struk_demo.php">Riwayat simulasi</a>');}
function grQrNotify(int $id,int $state):string{
 try{
  $cfg=require __DIR__.'/../smtp_config.php';
  if(empty($cfg['enabled']))return 'SMTP_NONAKTIF';
  if(empty($cfg['username'])||empty($cfg['password']))return 'SMTP_BELUM_DIISI';
  $v=payq('SELECT u.email,u.nama,s.ref,s.snapshot FROM gr_sim_receipts s JOIN users u ON u.id=s.owner_id WHERE s.rental_id=? AND s.state=?','ii',$id,$state)->get_result()->fetch_assoc();
  if(!$v)return 'STATUS_BERUBAH';
  $email=trim((string)$v['email']);
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/@example\.(com|org|net)$/iD',$email))return 'EMAIL_CUSTOMER_DUMMY_ATAU_INVALID';
  $s=json_decode($v['snapshot'],true,512,JSON_THROW_ON_ERROR);
  $events=[0=>['Bukti QR dikirim ke admin','Bukti kamu menunggu verifikasi admin.'],3=>['Pembayaran QR disetujui','Admin telah menerima bukti. Pesanan siap diserahkan.'],1=>['Penyewaan dimulai','Admin telah mencatat penyerahan barang.'],2=>['Pengembalian selesai','Admin telah menerima pengembalian barang.']];
  [$title,$msg]=$events[$state];
  require_once __DIR__.'/../email_common.php';
  $ok=gr_mail_send($email,$v['nama'],'[Simulasi] '.$title,$msg.' Ini simulasi GameRent tanpa transfer dana.',['Pesanan'=>$s['kode_sewa'],'Struk'=>$v['ref'],'Total simulasi'=>moneySim($s['total_harga'])],'/customer/struk_demo.php?id='.$id);
  return $ok?'DITERIMA_SMTP':'SMTP_GAGAL';
 }catch(Throwable $e){return 'KONFIGURASI_ATAU_DATA_GAGAL';}
}
$tx=false;
try{
if(!grModeDemo())simStop('Simulasi QR hanya tersedia di localhost atau database demo.');
$conn->query("CREATE TABLE IF NOT EXISTS gr_sim_receipts (
 rental_id BIGINT PRIMARY KEY, owner_id BIGINT NOT NULL, ref VARCHAR(32) UNIQUE NOT NULL,
 snapshot LONGTEXT NOT NULL, state TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
 INDEX(owner_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if($post){
 if($id<1)simStop('Pesanan tidak ditemukan.');
 if($admin){
  $step=filter_var($_POST['step']??null,FILTER_VALIDATE_INT);
  if($step===false || !isset(GR_NEXT[$step]))simStop('Tahap tidak valid.');
  if(($_POST['confirmed']??'')!=='yes'||!grConsumeTicket($id,$step,$_POST['ticket']??null))simStop('Buka kembali detail transaksi dan konfirmasi tindakan.');
  if($step===0){
   $check=payq('SELECT s.snapshot,r.total_harga,r.kode_sewa FROM gr_sim_receipts s JOIN penyewaan r ON r.id=s.rental_id AND r.user_id=s.owner_id WHERE s.rental_id=? AND s.state=0','i',$id)->get_result()->fetch_assoc();
   $data=json_decode($check['snapshot']??'',true);
   if(!$check||empty($data['items'])||($data['kode_sewa']??null)!==$check['kode_sewa']||($data['total_harga']??null)!==$check['total_harga'])simStop('Detail struk berbeda dari pesanan. Periksa ulang.');
  }
  if($step===1){
   require_once __DIR__.'/../denda_common.php';
   $conn->begin_transaction();$tx=true;
   $returnRow=payq('SELECT * FROM penyewaan WHERE id=? FOR UPDATE','i',$id)->get_result()->fetch_assoc();
   if(!$returnRow)throw new DomainException();
  }
  $change=payq("UPDATE gr_sim_receipts s JOIN penyewaan r ON r.id=s.rental_id AND r.user_id=s.owner_id SET s.state=? WHERE s.rental_id=? AND s.state=? AND r.status IN ('menunggu_pembayaran','expired')",'iii',GR_NEXT[$step],$id,$step);
  if($change->affected_rows!==1)simStop('Status telah berubah. Buka kembali riwayat simulasi.');
  if($step===1){
   fineCreate($returnRow,time(),0,true);
   $conn->commit();$tx=false;
  }
  $_SESSION['qr_mail_admin']=['id'=>$id,'status'=>grQrNotify($id,GR_NEXT[$step])];
  header('Location: ../admin/penyewaan.php#demo-'.$id,true,303);exit;
 }else{
  $conn->begin_transaction();$tx=true;
  $r=payq('SELECT p.*,u.nama,u.email FROM penyewaan p JOIN users u ON p.user_id=u.id WHERE p.id=? AND p.user_id=? FOR UPDATE','ii',$id,$uid)->get_result()->fetch_assoc();
  if(!$r)throw new DomainException();
  $old=payq('SELECT ref FROM gr_sim_receipts WHERE rental_id=?','i',$id)->get_result()->fetch_assoc();
  if(!$old){
   $p=latest($id);
   if($r['status']!=='menunggu_pembayaran'||!deadline($r)||($p['status_pembayaran']??'')==='berhasil'||!empty($p['paid_at'])||(($p['status_pembayaran']??'')==='pending'&&!empty($p['bukti_pembayaran']))||$r['total_harga']<=0)throw new DomainException();
   $items=payq('SELECT b.nama_barang,d.jumlah,d.harga_satuan,d.subtotal FROM detail_penyewaan d LEFT JOIN barang b ON b.id=d.barang_id WHERE d.penyewaan_id=? ORDER BY d.id','i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);
   if(!$items)throw new DomainException();
   $data=array_intersect_key($r,array_flip(['kode_sewa','nama','mulai_sewa','selesai_sewa','total_harga']));
   $data['items']=$items;
   $ref='SIM-'.strtoupper(bin2hex(random_bytes(8)));
   payq('INSERT INTO gr_sim_receipts(rental_id,owner_id,ref,snapshot,created_at,state) VALUES(?,?,?,?,NOW(),0)','iiss',$id,$uid,$ref,json_encode($data,JSON_THROW_ON_ERROR));
  }
  $conn->commit();$tx=false;
  if(!$old){
   $_SESSION['qr_mail_user']=grQrNotify($id,0);
  }
 }
 header('Location: struk_demo.php?id='.$id,true,303);exit;
}
$sql='SELECT * FROM gr_sim_receipts WHERE '.($admin?'1=1':'owner_id=?');
if($id)$sql.=' AND rental_id=?';
$args=$admin?[]:[$uid];if($id)$args[]=$id;
$rows=payq($sql.' ORDER BY created_at DESC',str_repeat('i',count($args)),...$args)->get_result()->fetch_all(MYSQLI_ASSOC);
}catch(Throwable $e){if($tx)$conn->rollback();simStop($e instanceof DomainException?'Pesanan tidak tersedia atau batas waktu habis.':'Riwayat simulasi tidak dapat dimuat. Periksa izin tabel demo.');}
$states=GR_STATES;
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GameRent · Struk simulasi</title>
<style>
body{background:#091813;color:#ecfff5;font:15px/1.55 system-ui;margin:0}main{max-width:560px;margin:auto;padding:24px 14px}article{background:#112b21;padding:clamp(15px,4vw,30px);border:1px solid #315846;border-radius:20px;margin:16px 0;overflow-wrap:anywhere}h1{font-size:22px}header{text-align:center}strong,a,small{color:#73efb6}strong{font-size:30px}small{letter-spacing:1px}p{border-top:1px dashed #426454;padding-top:12px}button,a.btn{display:inline-block;border:none;background:#66efab;border-radius:10px;padding:12px;color:#092019;font-weight:700;cursor:pointer;text-decoration:none;margin:4px 0}span{float:right} @media print{nav,button,form,.btn{display:none!important}*{color:black!important;background:white!important}article{border:none}}
</style><main>
<nav><a href="<?=$admin?'../admin/pembayaran.php':'penyewaan_saya.php'?>">← <?=$admin?'Pembayaran admin':'Penyewaan Saya'?></a> · <a href="struk_demo.php">Riwayat simulasi</a></nav>
<?php if(!$admin&&isset($_SESSION['qr_mail_user'])): ?><p>Email ke alamat akun customer · <?=pe($_SESSION['qr_mail_user'])?></p><?php unset($_SESSION['qr_mail_user']);endif;?>
<?php if(!$id):?><h1>Riwayat simulasi QR</h1><?php endif;if(!$rows)echo '<p>Belum ada struk yang tersedia.</p>';
foreach($rows as $row):$s=json_decode($row['snapshot'],true);$n=(int)$row['state'];?>
<article><header><small>GAMERENT • SIMULASI QR</small><h1><?=$n===0?'Bukti simulasi terkirim':'✓ Bukti simulasi diterima admin'?></h1><strong><?=moneySim($s['total_harga'])?></strong><br><?=pe($row['created_at'])?> WIB<br><?=pe($row['ref'])?></header>
<p><?=pe($s['nama'])?><br><?=pe($s['kode_sewa'])?><br>Simulasi sewa · <?=pe($states[$n])?></p>
<?php if($id):?><p>Mulai <?=pe($s['mulai_sewa'])?><br>Selesai <?=pe($s['selesai_sewa'])?></p>
<?php foreach($s['items'] as $i):?><p><span><?=moneySim($i['subtotal'])?></span><b><?=pe($i['nama_barang']??'Perangkat')?></b><br><?=(int)$i['jumlah']?> unit · Tarif <?=moneySim($i['harga_satuan'])?></p><?php endforeach;endif;?>
<p>Struk demo GameRent. Tidak ada dana yang ditransfer. Struk ini tidak berlaku untuk pengambilan barang.</p>
<?php if(!$id):?><a class="btn" href="?id=<?=(int)$row['rental_id']?>">Lihat struk</a>
<?php else:?><button onclick="window.print()">Cetak / Simpan PDF</button>
<?php if($admin&&$n===0):?>
<form method="post" action="?id=<?=$id?>">
<input type="hidden" name="csrf" value="<?=pe(csrf())?>">
<input type="hidden" name="ticket" value="<?=pe(grAdminTicket($id,0))?>">
<input type="hidden" name="step" value="0">
<p><label><input type="checkbox" required name="confirmed" value="yes"> Saya sudah mencocokkan nama, kode pesanan, barang dan nominal pada struk demo.</label></p>
<button>Terima pembayaran simulasi</button></form>
<?php elseif($admin):?><a class="btn" href="../admin/penyewaan.php#demo-<?=$id?>">Buka Data Penyewaan</a>
<?php endif;endif;?></article>
<?php endforeach;?></main></html>
