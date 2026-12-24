<?php
require_once __DIR__.'/../payment_common.php';require_customer();
require_once __DIR__.'/../ipaymu_common.php';
$dest=require __DIR__.'/../payment_destinations.php';
$id=(int)($_GET['id']??0);$r=payq('SELECT * FROM penyewaan WHERE id=? AND user_id=?','ii',$id,current_user_id())->get_result()->fetch_assoc();if(!$r){http_response_code(404);exit('Pesanan tidak ditemukan');}$p=latest($id);
payhead('Pembayaran GameRent');
?>
<style>main h1{overflow-wrap:anywhere}@media(max-width:480px){main h1{font-size:22px;padding:14px}main section{padding:14px}}main section{overflow-wrap:anywhere}main input[type=file]{max-width:100%;min-width:0;box-sizing:border-box}.payment-methods{display:grid;grid-template-columns:repeat(auto-fit,minmax(115px,1fr));gap:10px;margin:12px 0 20px}.payment-methods label{position:relative;cursor:pointer}.payment-methods input{position:absolute;opacity:0;width:1px;height:1px}.payment-methods span{display:block;border:1px solid #d3dfd8;border-radius:12px;padding:14px;text-align:center;font-weight:700}.payment-methods input:checked+span{background:#e2f5e9;border:2px solid #14764c;color:#14764c}.payment-methods input:focus-visible+span{outline:3px solid #14764c}.destination{background:#edf4f0;border-radius:14px;padding:20px;margin:16px 0;overflow-wrap:anywhere}.destination img{display:block;max-width:220px;width:100%;margin:12px auto}.destination strong{font-size:22px}.pay-warning{color:#80520a;background:#fff5dd;padding:12px;border-radius:10px}button:disabled{opacity:.5;cursor:not-allowed}
body main #gr-pay [hidden]{display:none!important}
#gr-pay #timer{font-variant-numeric:tabular-nums;color:#8df2bd}
#gr-pay .gr-note{border-left:4px solid #e6b454;padding:14px;background:#382e1d!important;color:#ffe3ab!important;border-radius:8px;line-height:1.6}
#gr-pay .gr-ok{color:#8df2bd!important;font-weight:700}
#gr-pay #preview{display:block;max-width:100%;max-height:260px;object-fit:contain;border-radius:12px;margin:12px 0}
#gr-pay #proof-info{overflow-wrap:anywhere;line-height:1.6}
#gr-pay .payment-methods input:focus-visible+span{outline:3px solid #92edc0;outline-offset:2px}
@media(max-width:480px){#gr-pay .payment-methods{grid-template-columns:repeat(2,minmax(0,1fr))}#gr-pay .payment-methods span{padding:12px 3px}}
</style><section id="gr-pay"><h2><?=pe($r['kode_sewa'])?></h2><h2>Rp <?=number_format($r['total_harga'],0,',','.')?></h2>
<?php if(($p['status_pembayaran']??'')==='berhasil'): ?> <p class="gr-ok" role="status">Pembayaran berhasil. Lihat perkembangan pesanan di Penyewaan Saya.</p>
<?php elseif(($p['status_pembayaran']??'')==='pending' && !empty($p['bukti_pembayaran'])): ?> <p role="status">Bukti sudah diterima. Tunggu verifikasi admin tanpa mengunggah ulang.</p>
<?php elseif(ipactive($p) && (!deadline($r) || $r['status']!=='menunggu_pembayaran')): ?>
<p>Waktu pembayaran sudah berakhir. Admin perlu memeriksa transaksi iPaymu. Jangan membayar ulang.</p>
<a href="pesan.php">Hubungi admin</a>
<?php elseif(ipactive($p)): ?> <p class="gr-note" role="status"><?=ipurl($p['payment_url']) ? 'Checkout iPaymu Sandbox menunggu konfirmasi. Jangan membayar dua kali.' : 'Checkout belum mendapatkan URL pembayaran. Hubungi admin untuk memeriksa transaksi sebelum mencoba kembali.'?></p><?php if(ipurl($p['payment_url'])): ?><a class="btn" href="<?=pe($p['payment_url'])?>">Lanjutkan checkout</a><?php endif; ?> <a href="pembayaran.php?id=<?=$id?>">Perbarui status</a> · <a href="pesan.php">Hubungi admin</a>
<?php elseif($r['status']!=='menunggu_pembayaran'||!deadline($r)): ?>Pesanan tidak dapat dibayar. Hubungi admin jika sudah transfer.
<?php else: ?>
<p>Batas pembayaran: <?=pe($r['batas_pembayaran'])?> WIB · <strong id="timer"></strong></p>
<?php if(($p['status_pembayaran']??'')==='gagal'): ?><p>Ditolak: <?=pe($p['catatan_admin'])?></p><?php endif; ?>
<?php $gateway = ipcfg(); if (!empty($gateway['enabled']) && !gr_checkout_ready($gateway)): ?>
<p class="pay-warning">iPaymu Sandbox belum siap. Admin perlu memeriksa konfigurasi dan domain HTTPS untuk notifikasi. Pembayaran manual tetap tersedia.</p>
<?php elseif (gr_checkout_ready($gateway)): ?>
<div style="padding:18px;border:1px solid #22c55e;border-radius:12px;margin:16px 0"><h3>Bayar otomatis dengan iPaymu</h3><p>Sandbox — simulasi, bukan uang asli.</p><form method="post" action="bayar_ipaymu.php"><input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="id" value="<?=$id?>"><button>Bayar dengan iPaymu</button></form></div><?php endif; ?><h3>Pembayaran manual</h3><p class="pay-warning" id="pay-warning" role="status"></p>
<form method="post" action="proses_pembayaran.php" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="id" value="<?=$id?>"><h3>1. Pilih metode pembayaran</h3><div class="payment-methods"><?php foreach(['BCA','BRI','Mandiri','BNI','DANA','OVO','GoPay','QRIS'] as $i=>$channel): ?><label><input type="radio" name="channel" value="<?=pe($channel)?>" <?=$i===0?'checked':''?> required><span><?=pe($channel)?></span></label><?php endforeach; ?></div><h3>2. Informasi tujuan pembayaran</h3><div class="destination"><div id="destination-name"></div><strong id="destination-number"></strong><img id="destination-qr" alt="QRIS merchant" hidden style="display:none"><p id="destination-help"></p><button type="button" id="copy-number" hidden>Salin nomor</button></div><h3>3. Upload bukti pembayaran</h3><label>Bukti pembayaran (JPG/PNG, maks. 2 MB)<input type="file" name="bukti" accept="image/jpeg,image/png" required></label><p id="proof-info" role="status"></p>
<img id="preview" alt="Pratinjau bukti pembayaran" hidden>
<button id="submit">Konfirmasi Pembayaran</button></form>
<script>const destinations=<?=json_encode($dest,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?>;const nameEl=document.getElementById('destination-name'),numEl=document.getElementById('destination-number'),qr=document.getElementById('destination-qr'),help=document.getElementById('destination-help'),copy=document.getElementById('copy-number'),warning=document.getElementById('pay-warning');function updateDestination(){const method=document.querySelector('input[name="channel"]:checked').value,d=destinations[method]||{},isQr=method==='QRIS',ready=Boolean(d.nama&&(isQr?d.gambar:d.nomor));nameEl.textContent=ready?method+' · '+d.nama:method+' · Simulasi';numEl.textContent=ready&&!isQr?d.nomor:'';qr.style.display=ready&&isQr?'block':'none';qr.hidden=!(ready&&isQr);if(ready&&isQr)qr.src='../'+d.gambar;else qr.removeAttribute('src');copy.textContent="Salin nomor";copy.hidden=!(ready&&!isQr);warning.textContent=ready?'Transfer sesuai nominal pesanan. Admin akan memverifikasi bukti pembayaran secara manual.':'Mode demo: tujuan pembayaran belum dikonfigurasi. Jangan transfer uang sungguhan.';help.textContent=ready?(isQr?'Scan QRIS menggunakan aplikasi pembayaran, lalu periksa nama merchant dan nominal.':'Transfer ke nomor di atas sesuai total pesanan.'):'Gunakan gambar bukti simulasi untuk pengujian.';}document.querySelectorAll('input[name="channel"]').forEach(el=>el.addEventListener('change',updateDestination));copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(numEl.textContent);copy.textContent='Disalin';}catch(e){help.textContent='Salin nomor secara manual.';}});qr.addEventListener('error',()=>{warning.textContent='Gambar QRIS tidak tersedia. Jangan transfer; hubungi admin.';});updateDestination();const end=<?=strtotime($r['batas_pembayaran'])*1000?>;const proof=document.querySelector('input[name="bukti"]');
const preview=document.getElementById('preview'),info=document.getElementById('proof-info');
let previewUrl='';
proof.addEventListener('change',()=>{
  if(previewUrl) URL.revokeObjectURL(previewUrl);
  previewUrl='';
  preview.hidden=true;
  preview.removeAttribute('src');
  proof.setCustomValidity('');
  info.textContent='';
  const file=proof.files[0];
  if(!file) return;
  if(file.size>2097152 || file.size===0 || !['image/jpeg','image/png'].includes(file.type)){
    info.textContent='Pilih gambar JPG atau PNG berukuran maksimal 2 MB.';
    proof.setCustomValidity(info.textContent);
    return;
  }
  previewUrl=URL.createObjectURL(file);
  preview.src=previewUrl;
  preview.hidden=false;
  info.textContent=file.name+' · '+Math.ceil(file.size/1024)+' KB · Belum dikirim';
});
preview.addEventListener('error',()=>{
  if(!preview.hasAttribute('src')) return;
  preview.hidden=true;
  info.textContent='Gambar tidak bisa dibuka. Pilih file lain.';
  proof.setCustomValidity(info.textContent);
});
function tick(){let s=Math.max(0,Math.ceil((end-Date.now())/1000));document.getElementById('timer').textContent=Math.floor(s/60)+':'+String(s%60).padStart(2,'0');document.querySelectorAll('#gr-pay form button:not([type=button])').forEach(btn=>btn.disabled=s===0);if(!s)document.getElementById('timer').textContent='Waktu pembayaran habis';}tick();setInterval(tick,1000);</script>
<?php endif; ?></section><?php payfoot(); ?>
