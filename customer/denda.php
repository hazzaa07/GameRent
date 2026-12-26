<?php
require_once __DIR__.'/../rental_common.php';
require_once __DIR__.'/../denda_common.php';
require_once __DIR__.'/alur_demo.php';
require_login();
$admin=current_user_role()==='admin';
if($admin)require_admin();else require_customer();
header('Cache-Control: private, no-store');
$uid=(int)current_user_id();
$id=(int)($_GET['id']??0);
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post)checkpost();
$back=$admin?'../admin/penyewaan.php':'penyewaan_saya.php';
try{
 if($post)$conn->begin_transaction();
 $f=payq('SELECT f.*,p.kode_sewa,u.nama,u.email FROM gr_fines f JOIN penyewaan p ON p.id=f.rental_id AND p.user_id=f.owner_id JOIN users u ON u.id=f.owner_id WHERE f.rental_id=? AND (f.owner_id=? OR ?=1)'.($post?' FOR UPDATE':''),'iii',$id,$uid,(int)$admin)->get_result()->fetch_assoc();
 if(!$f||($f['demo']&&!grModeDemo()))throw new DomainException('Tagihan tidak tersedia.');
 $demo=(bool)$f['demo'];
 $total=fineRp($f['late_fee']+$f['other_fee']);
 $methods=$demo?['QR'=>'Simulasi QR']:['Tunai'=>'Tunai di lokasi'];
 if(!$demo){
  $dest=require __DIR__.'/../payment_destinations.php';
  foreach($dest as $key=>$d)if(!empty($d['nomor'])&&!empty($d['nama']))$methods[$key]=$key.' · '.$d['nomor'].' · '.$d['nama'];
 }
 if($post){
  if((string)($f['revision'])!==($_POST['revision']??''))throw new DomainException('Halaman sudah berubah. Periksa lagi tagihan.');
  $next=fineNext($f['state'],$admin,$_POST['action']??'');
  $reason='';if(!$admin){
   $m=$_POST['method']??'';
   if(!isset($methods[$m]))throw new DomainException('Pilih metode yang tersedia.');
   $proof=null;
   if(!$demo&&$m!=='Tunai'){
    $file=$_FILES['proof']??[];
    if(($file['error']??1)!==0||$file['size']>2097152||!is_uploaded_file($file['tmp_name']))throw new DomainException('Unggah bukti JPG atau PNG maksimal 2 MB.');
    $img=@getimagesize($file['tmp_name']);
    if(!$img||!in_array($img[2],[2,3],true)||$img[0]*$img[1]>20000000)throw new DomainException('Gambar tidak valid atau terlalu besar.');
    $proof=file_get_contents($file['tmp_name']);
    if(!$proof)throw new DomainException('Gambar gagal dibaca.');
   }
   $ref=($demo?'SIM-':'DEN-').strtoupper(bin2hex(random_bytes(8)));
   payq("UPDATE gr_fines SET state='review',method=?,proof=?,ref=?,submitted=NOW(),reason=NULL,reviewer=NULL,reviewed=NULL,revision=revision+1 WHERE rental_id=?",'sssi',$m,$proof,$ref,$id);
  }else{
   $reason=$next==='rejected'?trim($_POST['reason']??''):'';
   if(($next==='rejected'&&$reason==='')||strlen($reason)>255)throw new DomainException('Isi alasan penolakan singkat.');
   payq('UPDATE gr_fines SET state=?,reason=?,reviewer=?,reviewed=NOW(),revision=revision+1 WHERE rental_id=?','ssii',$next,$reason,$uid,$id);
  }
  $conn->commit();
  try{
   if(!preg_match('/@example[.](com|org|net)$/i',$f['email'])){
    require_once __DIR__.'/../email_common.php';
    gr_mail_send($f['email'],$f['nama'],($demo?'[Simulasi] ':'').'Denda · '.fineLabel($next),$reason ?: 'Status pembayaran denda kamu sudah diperbarui.',['Pesanan'=>$f['kode_sewa'],'Total'=>$total],'/customer/denda.php?id='.$id);
   }
  }catch(Throwable $e){error_log('GameRent: email denda gagal');}
  header('Location: denda.php?id='.$id,true,303);exit;
 }
 $items=rental_items($id);
}catch(Throwable $e){
 if($post)$conn->rollback();
 http_response_code(409);
 exit(pe($e instanceof DomainException?$e->getMessage():'Tagihan gagal diproses. Periksa pemasangan tabel denda.').' <a href="'.$back.'">Kembali ke penyewaan</a>');
}
require __DIR__.'/denda_view.php';
