<?php
// Periode WIB, batas akhir eksklusif. Tidak menjumlahkan pengembalian.total_denda.
function grRevenue(string $from,string $until,string $format):array {
    $sql="SELECT DATE_FORMAT(t,?) periode,SUM(sewa) sewa,SUM(telat) telat,
          SUM(lain) lain,SUM(sim) sim FROM (
        SELECT paid_at t,jumlah_bayar sewa,0 telat,0 lain,0 sim
        FROM pembayaran WHERE status_pembayaran='berhasil'
        AND COALESCE(metode_pembayaran,'') NOT LIKE '%Sandbox%'
        AND paid_at>=? AND paid_at<?
        UNION ALL
        SELECT reviewed,0,IF(demo=0 AND COALESCE(method,'')<>'QR',late_fee,0),IF(demo=0 AND COALESCE(method,'')<>'QR',other_fee,0),
               IF(demo=1 OR method='QR',late_fee+other_fee,0)
        FROM gr_fines WHERE state='paid' AND reviewed>=? AND reviewed<?
    ) q GROUP BY periode ORDER BY periode";
    $result=payq($sql,'sssss',$format,$from,$until,$from,$until)->get_result();
    $zero=['sewa'=>0,'telat'=>0,'lain'=>0,'sim'=>0,'total'=>0];
    $sum=$zero;$series=[];
    while($row=$result->fetch_assoc()){
        $v=$zero;
        foreach(['sewa','telat','lain','sim'] as $k)$v[$k]=(float)$row[$k];
        $v['total']=$v['sewa']+$v['telat']+$v['lain'];
        foreach($v as $k=>$amount)$sum[$k]+=$amount;
        $series[$row['periode']]=$v;
    }
    return [$sum,$series,$zero];
}
function grMoney($n){return 'Rp '.number_format($n,0,',','.');}
function grCards($v){
?>
<style>
.gr-cash{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));gap:10px;margin:18px 0}
.gr-cash>div{padding:16px;border:1px solid #44745e;border-radius:15px;overflow-wrap:anywhere}
.gr-cash b{display:block;font-size:1.2rem;margin-top:7px}
.gr-cash>div:first-child{background:#154934;color:#8effc6}
.gr-cash>div:last-child{border-style:dashed}
@media print{.gr-cash>div{color:black!important;background:white!important}}
</style>
<div class="gr-cash"><?php foreach(['total'=>'Total penerimaan','sewa'=>'Sewa','telat'=>'Keterlambatan','lain'=>'Kerusakan / hilang','sim'=>'Denda simulasi · terpisah'] as $k=>$label):?>
<div><?=pe($label)?><b><?=grMoney($v[$k])?></b></div><?php endforeach;?></div>
<p>Sewa mengikuti tanggal pembayaran berhasil. Denda mengikuti tanggal persetujuan admin. Total tidak mencakup simulasi QR dan iPaymu Sandbox.</p>
<?php }
