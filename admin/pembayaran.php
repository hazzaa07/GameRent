<?php if(is_file(__DIR__.'/../relay_ui.php'))require_once __DIR__.'/../relay_ui.php'; require_once __DIR__."/layout_admin.php";
require_once '../payment_common.php';require_admin();
$rows=payq('SELECT b.*,p.kode_sewa,p.selesai_sewa,p.status AS status_sewa,u.nama FROM pembayaran b JOIN penyewaan p ON p.id=b.penyewaan_id JOIN users u ON u.id=p.user_id WHERE b.bukti_pembayaran IS NOT NULL ORDER BY b.id DESC')->get_result();gr_admin_head('Data Pembayaran',true);require_once __DIR__.'/../customer/alur_demo.php';if(grModeDemo()){echo '<a class="btn btn-outline-success" href="../customer/struk_demo.php">Riwayat struk simulasi QR</a>';
require_once __DIR__.'/../customer/alur_demo.php';
$demoRows=grDemoRows();
echo '<section><h2>Bukti QR simulasi</h2>';
foreach($demoRows as $rid=>$sim){
 $info=json_decode($sim['snapshot'],true); $state=$sim['state'];
 if($state===2)continue;
 echo '<article style="padding:16px 0;border-bottom:1px solid #476456"><b>'.pe($info['kode_sewa']).' · '.pe($info['nama']).' · Rp '.number_format($info['total_harga'],0,',','.').'</b><p>'.pe(GR_STATES[$state]).'</p><a class="btn" href="../customer/struk_demo.php?id='.$rid.'">'.($state===0?'Periksa struk pembayaran':'Lihat struk'). '</a></article>';
}
echo '</section>';
}
$gateway=payq("SELECT b.id,b.reference_id,b.transaction_id,b.payment_url,b.jumlah_bayar,b.paid_at,b.catatan_admin,
    r.kode_sewa,r.batas_pembayaran,r.selesai_sewa FROM pembayaran b JOIN penyewaan r ON r.id=b.penyewaan_id
    WHERE b.metode_pembayaran='iPaymu Sandbox' AND b.status_pembayaran='pending' ORDER BY b.id DESC")->get_result();
if ($gateway->num_rows): ?>
<section style="overflow-wrap:anywhere"><h2>iPaymu Sandbox · Perlu dipantau (<?= $gateway->num_rows ?>)</h2>
<p>Cocokkan referensi dan nominal di dashboard iPaymu. Jangan meminta pembayaran ulang atau melepas stok sebelum status dana dipastikan.</p>
<?php foreach ($gateway as $g):
    $reason = $g['paid_at'] ? 'Dana masuk setelah jadwal. Hubungi customer untuk penyelesaian.'
        : ((!$g['transaction_id'] || !$g['payment_url']) ? 'Data checkout belum lengkap. Periksa referensi di iPaymu.'
        : (deadline($g) ? 'Menunggu konfirmasi iPaymu.' : 'Tenggat terlewati. Periksa status akhir di iPaymu.'));
?>
<article style="border-top:1px solid #73948866;padding:12px 0">
<strong><?=pe($g['kode_sewa'])?> · Rp <?=number_format($g['jumlah_bayar'],0,',','.')?></strong>
<p><?=pe($reason)?></p><small>Referensi <?=pe($g['reference_id'])?></small><?php if(function_exists('relayButton')&&empty($g['paid_at'])&&!empty($g['transaction_id']))relayButton($g['id']); ?></article>
<?php endforeach; ?></section><?php endif; ?> 
<h2>Bukti pembayaran manual</h2>
<?php
foreach($rows as $p): ?><section><h3><?=pe($p['kode_sewa'])?> · <?=pe($p['nama'])?></h3><p><?=pe($p['channel_pembayaran'])?> · Rp <?=number_format($p['jumlah_bayar'],0,',','.')?> · <?=pe($p['status_pembayaran'])?></p><a href="bukti.php?id=<?=$p['id']?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a><?php if($p['status_pembayaran']==='pending'&&$p['status_sewa']==='menunggu_pembayaran'): ?><form action="proses_verifikasi.php" method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$p['id']?>"><label>Catatan admin (wajib jika ditolak)<textarea name="catatan"></textarea></label><?php if(gr_rental_open($p)): ?><button name="aksi" value="terima">Terima pembayaran</button><?php else: ?><p>Jadwal berakhir. Periksa dana dan hubungi customer sebelum menolak bukti.</p><?php endif; ?> <button name="aksi" value="tolak" style="background:#b91c1c">Tolak</button></form><?php endif;?></section><?php endforeach;gr_admin_foot();
