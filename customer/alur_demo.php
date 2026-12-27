<?php
// GR08 used 1 for handed over and 2 for returned. Preserve those receipts.
const GR_STATES=[0=>'Menunggu verifikasi admin',3=>'Diproses · Siap diserahkan',1=>'Sedang disewa',2=>'Selesai'];
const GR_NEXT=[0=>3,3=>1,1=>2];
const GR_ACTION=[0=>'Terima pembayaran simulasi',3=>'Serahkan barang (demo)',1=>'Terima pengembalian (demo)'];
function grModeDemo():bool{
    static $active;
    if(isset($active))return $active;
    $site=require __DIR__.'/../app_config.php';
    $host=strtolower(preg_replace('/:[0-9]{1,5}$/D','',$_SERVER['HTTP_HOST']??''));
    $expected=strtolower((string)parse_url($site['base_url'],PHP_URL_HOST));
    if(empty($site['demo_mode']) || $expected==='' || $host!==$expected)return $active=false;
    $file=__DIR__.'/../ipaymu_config.php';
    if(!is_file($file))return $active=false;
    $gateway=require $file;
    return $active=is_array($gateway) && ($gateway['enabled']??null)===false;
}
function grDemoRows($owner=null){
    try{
        if(!grModeDemo())return [];
        $sql="SELECT s.* FROM gr_sim_receipts s JOIN penyewaan r ON r.id=s.rental_id AND s.owner_id=r.user_id WHERE r.status IN ('menunggu_pembayaran','expired')";
        if($owner!==null)$sql.=' AND s.owner_id=?';
        $sql.=' ORDER BY s.created_at DESC';
        $res=($owner===null?payq($sql):payq($sql,'i',$owner))->get_result();
        $out=[];
        while($row=$res->fetch_assoc()){
            $row['state']=(int)$row['state'];
            $out[(int)$row['rental_id']]=$row;
        }
        return $out;
    }catch(Throwable $e){
        if((int)$e->getCode()!==1146)error_log('GameRent: gagal membaca struk demo.');
        return [];
    }
}

// Each action requires the corresponding screen to have been opened in this admin session.
function grAdminTicket($id,$step){
 require_admin();
 $key=current_user_id().':'.$id.':'.$step;
 foreach($_SESSION['grReview']??[] as $k=>$v)if($v[1]<time())unset($_SESSION['grReview'][$k]);
 $_SESSION['grReview'][$key]??=[bin2hex(random_bytes(24)),time()+1800];
 return $_SESSION['grReview'][$key][0];
}
function grConsumeTicket($id,$step,$token){
 require_admin();
 $key=current_user_id().':'.$id.':'.$step;
 $ticket=$_SESSION['grReview'][$key]??null;
 if(!$ticket||$ticket[1]<time()||!is_string($token)||!hash_equals($ticket[0],$token))return false;
 unset($_SESSION['grReview'][$key]);
 return true;
}
