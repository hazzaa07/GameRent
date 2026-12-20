<?php
ob_start(); require_once __DIR__.'/../payment_common.php'; ob_end_clean(); require_customer();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$uid=(int)current_user_id();
if(!$id||$id<1){http_response_code(400);exit('ID transaksi tidak valid.');}
$r=payq("SELECT p.*,u.nama FROM penyewaan p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.user_id=? AND u.role='customer' AND u.status='aktif'",'ii',$id,$uid)->get_result()->fetch_assoc();
if(!$r){http_response_code(404);exit('Transaksi tidak ditemukan.');}
$payments=payq("SELECT reference_id,metode_pembayaran,channel_pembayaran,jumlah_bayar,paid_at FROM pembayaran WHERE penyewaan_id=? AND status_pembayaran='berhasil' ORDER BY id",'i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);
if(!$payments){http_response_code(403);exit('Invoice tersedia setelah pembayaran berhasil.');}
$items=payq('SELECT b.nama_barang,d.jumlah,d.harga_satuan,d.subtotal FROM detail_penyewaan d LEFT JOIN barang b ON b.id=d.barang_id WHERE d.penyewaan_id=? ORDER BY d.id','i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);
function invrp($v){return 'Rp '.number_format((float)$v,2,',','.');}
$paid=array_sum(array_column($payments,'jumlah_bayar'));
payhead('Invoice Penyewaan');
?>
<style>main section,main h1{overflow-wrap:anywhere}@media(max-width:480px){main h1{padding:14px;font-size:22px}main section{padding:14px}}table{width:100%;border-collapse:collapse}td,th{padding:10px;text-align:left;border-bottom:1px solid #ddd} .money{text-align:right} @media print{body,section{background:white!important;color:black!important}main{max-width:none;padding:0}main>a,.actions{display:none!important}section{break-inside:avoid}}</style>
<section><h2>GameRent</h2><p>Bukti pembayaran penyewaan</p><h3><?=pe($r['kode_sewa'])?></h3><p>Customer: <?=pe($r['nama'])?></p><p>Mulai: <?=pe($r['mulai_sewa'])?><br>Selesai: <?=pe($r['selesai_sewa'])?><br>Durasi: <?=pe($r['jenis_durasi'])?><br>Status penyewaan: <?=pe($r['status'])?></p><div style="overflow:auto"><table><thead><tr><th>Barang</th><th>Unit</th><th>Harga satuan</th><th>Subtotal</th></tr></thead><tbody><?php foreach($items as $i):?><tr><td><?=pe($i['nama_barang']??'Barang')?></td><td><?=(int)$i['jumlah']?></td><td><?=invrp($i['harga_satuan'])?></td><td><?=invrp($i['subtotal'])?></td></tr><?php endforeach;?></tbody></table></div><p>Total sewa: <?=invrp($r['total_harga'])?></p><h2>Pembayaran berhasil: <?=invrp($paid)?></h2><p>Denda tercatat: <?=invrp($r['total_denda'])?> (bukan bukti pelunasan denda)</p></section>
<section><h3>Detail pembayaran</h3><?php foreach($payments as $p):?><p><?=pe($p['reference_id'])?> · <?=pe($p['metode_pembayaran'])?> <?=pe($p['channel_pembayaran'])?><br><?=pe($p['paid_at'])?> · <?=invrp($p['jumlah_bayar'])?></p><?php endforeach;?><small>Mode demo GameRent: dokumen ini bukan bukti transfer bank sungguhan.</small></section><div class="actions"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<?php payfoot(); ?>
