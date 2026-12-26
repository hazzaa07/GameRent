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
require_once __DIR__.'/pendapatan.php';
[$rev,$series,$zero]=grRevenue($start->format('Y-m-d'),$end->format('Y-m-d'),$sqlFormat);
$sim=($_GET['jenis']??'')==='sim';
$parts=$sim?['sim'=>['Denda simulasi','#c8a7ff']]:['sewa'=>['Sewa','#5de4a0'],'telat'=>['Terlambat','#ffc667'],'lain'=>['Rusak / hilang','#74bcff']];
$bars=[];$cursor=$start;$max=1;
for($i=0;$i<$count;$i++,$cursor=$cursor->modify($step)){
 $x=$series[$cursor->format($key)]??$zero;
 $x['label']=$cursor->format($label);
 $x['shown']=$x[$sim?'sim':'total'];
 $max=max($max,$x['shown']);$bars[]=$x;
}




function rp_analytics($n){return 'Rp '.number_format($n,0,',','.');}
gr_admin_head('Analitik Pendapatan',true);
?>
<style>
.period{display:flex;gap:8px;flex-wrap:wrap;margin:15px 0}.period a{border:1px solid #385d49;padding:9px 14px;border-radius:10px;color:#bde8cf;text-decoration:none}.period a[aria-current]{background:#64e5a7;color:#0c291b;font-weight:bold}.chart-scroll{overflow-x:auto;padding:12px 0}.chart-bars{display:grid;grid-template-columns:repeat(<?=count($bars)?>,minmax(38px,1fr));gap:6px;min-width:<?=count($bars)*44?>px}.bar-col{display:grid;grid-template-rows:180px auto;align-items:end;text-align:center;color:#c3d5ca;font-size:11px}.bar-track{height:100%;background:#10251b;border-radius:8px 8px 0 0;display:flex;align-items:flex-end;justify-content:center;border-bottom:1px solid #385443}.bar-value{width:65%;background:linear-gradient(#77f2b3,#218657);border-radius:5px 5px 0 0}.bar-col small{padding:8px 0}.data-values{max-height:300px;overflow:auto}.data-values div{display:flex;justify-content:space-between;padding:8px;border-bottom:1px solid #344f3f}
</style>
<section><h2>Pendapatan · <?=pe($period)?></h2><?php grCards($rev);?>
<nav class="period" aria-label="Periode pendapatan"><?php foreach(['hari'=>'Harian','bulan'=>'Bulanan','tahun'=>'Tahunan'] as $k=>$v):?><a href="?periode=<?=$k?>&amp;jenis=<?=$sim?"sim":"reguler"?>" <?=$k===$mode?'aria-current="page"':''?>><?=pe($v)?></a><?php endforeach;?></nav>
<nav class="period" aria-label="Jenis grafik"><a href="?periode=<?=$mode?>" <?=$sim?'':'aria-current="page"'?>>Reguler</a><a href="?periode=<?=$mode?>&amp;jenis=sim" <?=$sim?'aria-current="page"':''?>>Denda simulasi</a></nav>
<p><?=pe($start->format('d/m/Y'))?> – <?=pe($today->format('d/m/Y'))?> · WIB</p>
<?php foreach($parts as [$name,$color]):?><span style="margin-right:16px"><b style="color:<?=$color?>">●</b> <?=$name?></span><?php endforeach;?>
<div class="chart-scroll"><div class="chart-bars">
<?php foreach($bars as $x):?><div class="bar-col" title="<?=pe($x['label'].' · '.grMoney($x['shown']))?>">
<div class="bar-track" style="flex-direction:column-reverse;align-items:center;justify-content:flex-start">
<?php foreach($parts as $k=>[$name,$color]):?><span style="width:70%;height:<?=100*$x[$k]/$max?>%;background:<?=$color?>" title="<?=pe($name.' · '.grMoney($x[$k]))?>"></span><?php endforeach;?></div>
<small><?=pe($x['label'])?></small></div><?php endforeach;?></div></div>
<?php if(!$rev[$sim?'sim':'total']):?><p>Tidak ada penerimaan untuk pilihan ini.</p><?php endif;?>
<details><summary>Rincian per periode</summary><div class="data-values">
<?php foreach($bars as $x):?><div style="flex-wrap:wrap;gap:10px"><b><?=pe($x['label'])?></b><?php foreach($parts as $k=>[$name]):?><span><?=$name?> <?=grMoney($x[$k])?></span><?php endforeach;?><strong><?=grMoney($x['shown'])?></strong></div><?php endforeach;?></div></details>
</section><section><h2>Barang terlaris (unit pesanan selesai)</h2>
<?php $rs=rq("SELECT b.nama_barang,COALESCE(SUM(CASE WHEN p.status='selesai' THEN d.jumlah ELSE 0 END),0) n FROM barang b LEFT JOIN detail_penyewaan d ON d.barang_id=b.id LEFT JOIN penyewaan p ON p.id=d.penyewaan_id GROUP BY b.id,b.nama_barang ORDER BY n DESC")->get_result();while($r=$rs->fetch_assoc())echo '<p>'.pe($r['nama_barang']).' · '.(int)$r['n'].' unit</p>';?>
</section><?php gr_admin_foot();?>