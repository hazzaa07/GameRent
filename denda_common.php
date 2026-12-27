<?php
function fineLate(int $due,int $now):int {
    return (int)ceil(max(0,$now-$due)/3600)*10000;
}
function fineCreate(array $r,int $now,int $other,bool $demo):void {
    $late=fineLate(strtotime($r['selesai_sewa']),$now);
    if(!$late&&!$other)return;
    payq('INSERT INTO gr_fines(rental_id,owner_id,due_at,returned_at,late_fee,other_fee,demo) VALUES(?,?,?,?,?,?,?)',
        'iissiii',$r['id'],$r['user_id'],$r['selesai_sewa'],date('Y-m-d H:i:s',$now),$late,$other,(int)$demo);
}
function fineRp($n){return 'Rp '.number_format($n,0,',','.');}
function fineLabel($s){return ['open'=>'Belum dibayar','review'=>'Menunggu verifikasi','rejected'=>'Perlu diperbaiki','paid'=>'Lunas'][$s];}
function fineList($owner=null){
    $q='SELECT rental_id,state,late_fee+other_fee AS total,IF(demo=1 OR method=\'QR\',1,0) AS demo FROM gr_fines';
    $res=($owner===null?payq($q):payq($q.' WHERE owner_id=?','i',$owner))->get_result();
    $list=[];
    while($f=$res->fetch_assoc())$list[$f['rental_id']]=$f;
    return $list;
}
function fineBadge($f,$admin=false){
    if(!$f)return;
    $s=$f['state'];
    $cta=$s==='paid'?'Lihat struk':($admin?($s==='review'?'Periksa bukti':'Detail denda'):(in_array($s,['open','rejected'])?'Bayar denda':'Lihat bukti'));
    $color=$s==='paid'?'#79f4b9':'#ffd18c';
    $url=($admin?'../customer/':'').'denda.php?id='.(int)$f['rental_id'];
    echo '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:17px;margin:16px 0;border-radius:16px;background:#0c211b;border:1px solid #38574b;color:white"><div><small style="color:'.$color.'">Denda '.($f['demo']?'simulasi ':'').'· '.fineLabel($s).'</small><br><b style="font-size:21px">'.fineRp($f['total']).'</b></div><a style="background:#67efab;color:#06291c;font-weight:bold;padding:10px 16px;border-radius:10px;text-decoration:none" href="'.$url.'">'.$cta.' →</a></div>';
}
function fineNext($state,$admin,$action){
    if(!$admin && in_array($state,['open','rejected'],true) && $action==='send')return 'review';
    if($admin && $state==='review' && in_array($action,['accept','reject'],true))return $action==='accept'?'paid':'rejected';
    throw new DomainException('Status berubah. Buka kembali tagihan.');
}
