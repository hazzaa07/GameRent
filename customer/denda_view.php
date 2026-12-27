<?php
if(!isset($f,$methods,$items,$admin))exit;
$s=$f['state'];$paid=$s==='paid';$review=$s==='review';
$late=max(0,strtotime($f['returned_at'])-strtotime($f['due_at']));
function fineDate($v){return date('d/m/Y · H:i:s',strtotime($v)).' WIB';}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Denda | GameRent</title>
<link rel="stylesheet" href="denda.css?v=28"></head><body><main>
<header><b>GameRent<span>.</span></b><a href="<?=$back?>">← Kembali ke penyewaan</a></header>
<div class="hero"><small><?= $demo?'SIMULASI • TANPA TRANSFER DANA':'GAMERENT • PENGEMBALIAN' ?></small>
<h1><?=$paid?'Struk pembayaran denda':'Rincian denda'?></h1>
<div class="line"><strong><?=$total?></strong><mark class="<?=$paid?'ok':''?>"><?=$paid?'✓ ':''?><?=fineLabel($s)?></mark></div>
</div>
<div class="layout"><section>
<h2>Detail pengembalian</h2>
<b><?=pe($f['kode_sewa'])?></b><p><?=pe($f['nama'])?></p>
<?php foreach($items as $item):?><div class="line"><b><?=pe($item['nama_barang'])?></b><span>× <?=(int)$item['jumlah']?></span></div><?php endforeach;?>
<hr>
<div class="time">Batas pengembalian<b><?=fineDate($f['due_at'])?></b></div>
<div class="time">Barang diterima<b><?=fineDate($f['returned_at'])?></b></div>
<p><?= $late?'Terlambat '.intdiv($late,3600).' jam '.intdiv($late%3600,60).' menit '.($late%60).' detik':'Kembali tepat waktu' ?></p>
<hr>
<div class="line"><span><?=ceil($late/3600)?> jam × Rp 10.000</span><b><?=fineRp($f['late_fee'])?></b></div>
<p>Setiap bagian jam keterlambatan dihitung satu jam.</p>
<?php if($f['other_fee']):?><div class="line">Kerusakan / kehilangan<b><?=fineRp($f['other_fee'])?></b></div><?php endif;?>
<div class="line sum">Total denda<b><?=$total?></b></div>
</section><section>
<h2><?=$paid?'Pembayaran diterima':($review?'Bukti pembayaran':($admin?'Status tagihan':'Bayar denda'))?></h2>
<?php if($f['ref']):?>
<p>Referensi pengajuan</p><b><?=pe($f['ref'])?></b>
<p><?=pe($f['method'])?> · <?=fineDate($f['submitted'])?></p>
<?php if($f['proof']):?><img alt="Bukti transfer denda" src="data:image/<?=str_starts_with($f['proof'],"\x89PNG")?'png':'jpeg'?>;base64,<?=base64_encode($f['proof'])?>"><?php endif;?>
<?php endif;?>
<?php if($s==='rejected'):?><aside>Alasan penolakan<br><?=pe($f['reason'])?></aside><?php endif;?>
<?php if($paid):?><div class="stamp">✓ Lunas <?=$demo?'· Simulasi':''?></div><p>Dikonfirmasi admin pada <?=fineDate($f['reviewed'])?>.</p><button onclick="window.print()">Cetak / Simpan PDF</button>
<?php elseif(($admin&&$review)||(!$admin&&!$review)):?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="revision" value="<?=(int)$f['revision']?>">
<?php if($admin):?>
<aside><?=$demo?'Periksa nominal dan referensi simulasi.':($f['method']==='Tunai'?'Terima hanya setelah uang tunai diterima.':'Cocokkan bukti dengan dana yang masuk ke rekening.')?></aside>
<button name="action" value="accept" onclick="return confirm('Konfirmasi penerimaan denda <?=$total?>?')">Terima pembayaran</button>
<details><summary>Tolak pengajuan</summary><label>Alasan penolakan<input name="reason" maxlength="120" placeholder="Contoh: Bukti kurang jelas"></label><button class="reject" name="action" value="reject">Kirim penolakan</button></details>
<?php else:
$qrFirst=$allowQr && ($f['method']==='QR'||(!$f['method']&&$f['demo']));
?>
<fieldset class="choices"><legend>Metode pembayaran</legend>
<?php foreach($methods as $key=>$title):?>
<label><input type="radio" name="method" value="<?=$key?>" <?=($qrFirst===($key==='QR'))?'checked':''?>><?=$title?></label>
<?php endforeach;?></fieldset>
<div id="cash" <?=$qrFirst?'hidden':''?>><p><?=$f['demo']?'Simulasikan penyerahan tunai ke admin. Tidak ada uang yang berpindah.':'Serahkan uang tunai ke admin di lokasi, lalu ajukan verifikasi.'?></p></div>
<?php if($allowQr):?>
<div id="qrPanel" <?=$qrFirst?'':'hidden'?>>
<div id="scan" data-qr="<?=pe('GAMERENT DEMO | DENDA | '.$f['kode_sewa'].' | '.$total.' | BUKAN QRIS')?>"><canvas aria-label="QR ringkasan denda"></canvas></div>
<b>QR Simulasi · <?=$total?></b>
<p>Pindai dengan kamera untuk membaca rincian. QR ini tidak menerima uang. Kirim bukti agar admin bisa memeriksanya.</p>
</div>
<script src="denda-qr.js"></script>
<?php endif;?>
<button id="send" name="action" value="send"><?=$qrFirst?'Kirim bukti simulasi':'Ajukan verifikasi tunai'?> →</button>
<script>
function showMethod(){
 const qr=document.querySelector('input[name="method"]:checked').value==='QR';
 document.getElementById('cash').hidden=qr;
 const panel=document.getElementById('qrPanel');
 if(panel)panel.hidden=!qr;
 document.getElementById('send').textContent=qr?'Kirim bukti simulasi →':'Ajukan verifikasi tunai →';
}
document.querySelectorAll('input[name="method"]').forEach(el=>el.onchange=showMethod);
showMethod();
</script>
<?php endif;?></form>
<?php elseif($review):?><p>Pengajuan sudah masuk ke admin. Silakan tunggu konfirmasi dan jangan membayar ulang.</p><a href="?id=<?=$id?>">Perbarui status ↻</a>
<?php else:?><p>Menunggu pengajuan dari penyewa.</p><?php endif;?>
</section></div></main></body></html>
