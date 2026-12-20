<?php
require_once __DIR__.'/layout_admin.php';
require_once __DIR__.'/../rental_common.php';
require_admin();
rental_expire();
$mode=$_GET['periode']??'hari';
if(!in_array($mode,['hari','bulan','tahun'],true))$mode='hari';
$today=new DateTimeImmutable('today');
$spec=[
 'hari'=>[$today->modify('-29 days'),'+1 day','Y-m-d','d/m','%Y-%m-%d',30,'30 hari'],
 'bulan'=>[$today->modify('first day of this month')->modify('-11 months'),'+1 month','Y-m','m/Y','%Y-%m',12,'12 bulan'],
 'tahun'=>[$today->setDate((int)$today->format('Y')-4,1,1),'+1 year','Y','Y','%Y',5,'5 tahun']
];
[$start,$step,$key,$label,$sqlFormat,$count,$period]=$spec[$mode];
$end=$today->modify('+1 day');
$rows=rq("SELECT DATE_FORMAT(paid_at,?) periode,SUM(jumlah_bayar) total FROM pembayaran WHERE status_pembayaran='berhasil' AND paid_at>=? AND paid_at<? GROUP BY periode ORDER BY periode",'sss',$sqlFormat,$start->format('Y-m-d'),$end->format('Y-m-d'))->get_result()->fetch_all(MYSQLI_ASSOC);
$values=array_column($rows,'total','periode');
$bars=[];$cursor=$start;
for($i=0;$i<$count;$i++,$cursor=$cursor->modify($step))$bars[]=['label'=>$cursor->format($label),'total'=>(float)($values[$cursor->format($key)]??0)];
$total=array_sum(array_column($bars,'total'));$max=max(1,max(array_column($bars,'total')));
function rp_analytics($n){return 'Rp '.number_format($n,0,',','.');}
gr_admin_head('Analitik Pendapatan',true);
?>
<style>
.period{display:flex;gap:8px;flex-wrap:wrap;margin:15px 0}.period a{border:1px solid #385d49;padding:9px 14px;border-radius:10px;color:#bde8cf;text-decoration:none}.period a[aria-current]{background:#64e5a7;color:#0c291b;font-weight:bold}.chart-scroll{overflow-x:auto;padding:12px 0}.chart-bars{display:grid;grid-template-columns:repeat(<?=count($bars)?>,minmax(38px,1fr));gap:6px;min-width:<?=count($bars)*44?>px}.bar-col{display:grid;grid-template-rows:180px auto;align-items:end;text-align:center;color:#c3d5ca;font-size:11px}.bar-track{height:100%;background:#10251b;border-radius:8px 8px 0 0;display:flex;align-items:flex-end;justify-content:center;border-bottom:1px solid #385443}.bar-value{width:65%;background:linear-gradient(#77f2b3,#218657);border-radius:5px 5px 0 0}.bar-col small{padding:8px 0}.data-values{max-height:300px;overflow:auto}.data-values div{display:flex;justify-content:space-between;padding:8px;border-bottom:1px solid #344f3f}
</style>
<section><h2>Pembayaran berhasil · <?=pe($period)?></h2>
<nav class="period" aria-label="Periode pendapatan"><?php foreach(['hari'=>'Harian','bulan'=>'Bulanan','tahun'=>'Tahunan'] as $k=>$v):?><a href="?periode=<?=$k?>" <?=$k===$mode?'aria-current="page"':''?>><?=pe($v)?></a><?php endforeach;?></nav>
<p>Total penerimaan pembayaran</p><h2><?=rp_analytics($total)?></h2>
<small><?=pe($start->format('d/m/Y'))?> – <?=pe($today->format('d/m/Y'))?> · berdasarkan tanggal bayar berhasil, sebelum pengurangan biaya.</small>
<div class="chart-scroll"><div class="chart-bars"><?php foreach($bars as $x):?><div class="bar-col" title="<?=pe($x['label'].' · '.rp_analytics($x['total']))?>"><div class="bar-track"><span class="bar-value" style="height:<?=100*$x['total']/$max?>%"></span></div><small><?=pe($x['label'])?></small></div><?php endforeach;?></div></div>
<?php if(!$total):?><p>Belum ada pembayaran berhasil pada periode ini.</p><?php endif;?>
<details><summary>Lihat nilai per periode</summary><div class="data-values"><?php foreach($bars as $x):?><div><span><?=pe($x['label'])?></span><strong><?=rp_analytics($x['total'])?></strong></div><?php endforeach;?></div></details>
</section><section><h2>Barang terlaris (unit pesanan selesai)</h2>
<?php $rs=rq("SELECT b.nama_barang,COALESCE(SUM(CASE WHEN p.status='selesai' THEN d.jumlah ELSE 0 END),0) n FROM barang b LEFT JOIN detail_penyewaan d ON d.barang_id=b.id LEFT JOIN penyewaan p ON p.id=d.penyewaan_id GROUP BY b.id,b.nama_barang ORDER BY n DESC")->get_result();while($r=$rs->fetch_assoc())echo '<p>'.pe($r['nama_barang']).' · '.(int)$r['n'].' unit</p>';?>
</section><?php gr_admin_foot();?>
