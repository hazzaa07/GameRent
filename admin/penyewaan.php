<?php require_once __DIR__."/layout_admin.php";
require_once __DIR__.'/../rental_common.php';require_admin();rental_expire();gr_admin_head('Data Penyewaan',true);
if(($_GET['serah']??'')==='ok')echo '<section>Barang berhasil diserahkan.</section>';elseif(($_GET['serah']??'')==='sudah')echo '<section>Barang sudah diserahkan sebelumnya.</section>';
require_once __DIR__.'/../customer/alur_demo.php';
require_once __DIR__.'/../denda_common.php';
$fines=fineList();
$pending=array_filter($fines,fn($f)=>$f['state']==='review');
echo '<section><h2>Verifikasi denda · '.count($pending).'</h2>';
if(!$pending)echo 'Tidak ada bukti yang menunggu pemeriksaan.';
foreach($pending as $f){echo 'Pesanan #'.(int)$f['rental_id'];fineBadge($f,true);}
echo '</section>';
$demoRows=grDemoRows();
$rows=rq('SELECT p.*,u.nama FROM penyewaan p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC')->get_result();
while($r=$rows->fetch_assoc()){
if(isset($demoRows[$r['id']])){
 $n=$demoRows[$r['id']]['state'];
 $rid=(int)$r['id'];
 $info=json_decode($demoRows[$rid]['snapshot'],true);
 ?>
 <section id="demo-<?=$rid?>">
 <?php if(($_SESSION['qr_mail_admin']['id']??0)===$rid):?><p role="status">Email ke customer · <b><?=pe($_SESSION['qr_mail_admin']['status'])?></b></p><?php unset($_SESSION['qr_mail_admin']);endif;?>
 <h2><?=pe($r['kode_sewa'])?></h2>
 <p><?=pe($r['nama'])?> · Demo · <b><?=pe(GR_STATES[$n])?></b></p>
 <?php foreach($info['items'] as $item):?><p><?=pe($item['nama_barang']??'Barang')?> × <?=(int)$item['jumlah']?></p><?php endforeach;?>
 <p>Rp <?=number_format($info['total_harga'],0,',','.')?></p>
 <a class="btn" href="../customer/struk_demo.php?id=<?=$rid?>"><?=$n===0?'Periksa struk pembayaran':'Lihat struk simulasi'?></a>
 <?php fineBadge($fines[$rid]??null,true); if($n===3||$n===1):?>
 <form method="post" action="../customer/struk_demo.php?id=<?=$rid?>">
 <input type="hidden" name="csrf" value="<?=pe(csrf())?>">
 <input type="hidden" name="step" value="<?=$n?>">
 <input type="hidden" name="ticket" value="<?=pe(grAdminTicket($rid,$n))?>">
 <div style="margin-top:12px"><button class="btn" type="submit" name="confirmed" value="yes"><?=pe(GR_ACTION[$n])?></button></div></form>
 <?php endif;?></section>
 <?php
 continue;
}
echo '<section><h2>'.pe($r['kode_sewa']).'</h2><p>'.pe($r['nama']).' · '.pe($r['status']).'</p><p>'.pe($r['mulai_sewa']).' — '.pe($r['selesai_sewa']).'</p>';fineBadge($fines[$r['id']]??null,true);foreach(rental_items($r['id']) as $d)echo '<p>'.pe($d['nama_barang']).' × '.(int)$d['jumlah'].'</p>';echo '<p>Total: Rp '.number_format((float)$r['total_harga'],0,',','.').' | Denda: Rp '.number_format((float)$r['total_denda'],0,',','.').'</p>';if($r['status']==='diproses'){if(!rental_paid($r['id']))echo '<p>Pembayaran belum berhasil atau nominal tidak sesuai.</p>';elseif(strtotime($r['mulai_sewa'])>time())echo '<p>Menunggu jadwal mulai sewa.</p>';elseif(strtotime($r['selesai_sewa'])<=time())echo '<p>Jadwal sudah berakhir. Hubungi pelanggan untuk meninjau pesanan.</p>';else rental_form('proses_penyerahan.php',$r['id'],'Serahkan Barang');}elseif($r['status']==='menunggu_pembayaran'&&rental_paid($r['id']))echo '<p>Pembayaran tercatat berhasil, tetapi status sewa belum sinkron. Periksa transaksi sebelum penyerahan.</p>';if($r['status']==='sedang_disewa')echo '<a class="btn" href="pengembalian.php?id='.(int)$r['id'].'">Proses Pengembalian</a>';echo ' <a href="pesan.php?customer='.(int)$r['user_id'].'">Hubungi Customer</a></section>'; }gr_admin_foot();
