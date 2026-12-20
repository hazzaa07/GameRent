<?php
require_once __DIR__.'/../db_safe.php';
require_once __DIR__.'/../rental_common.php';
require_once __DIR__.'/../auth.php';
require_customer(); rental_expire();
require_once __DIR__.'/modern_layout.php';
$id=(int)current_user_id();
$stats=rq("SELECT COUNT(*) total, COALESCE(SUM(status IN ('diproses','sedang_disewa')),0) aktif, COALESCE(SUM(status='menunggu_pembayaran'),0) pending FROM penyewaan WHERE user_id=? AND (status<>'expired' OR disembunyikan_customer=0)",'i',$id)->get_result()->fetch_assoc();
$products=gr_db_result($conn, "SELECT * FROM barang WHERE status='tersedia' AND stok>0 ORDER BY created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$count=gr_db_result($conn, "SELECT COUNT(*) n FROM barang WHERE status='tersedia' AND stok>0")->fetch_assoc()['n'];
$orders=rq("SELECT * FROM penyewaan WHERE user_id=? AND status IN ('menunggu_pembayaran','diproses','sedang_disewa') ORDER BY id DESC LIMIT 3",'i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);
gr_head('Dashboard'); ?>
<link rel="stylesheet" href="../assets/css/foto-produk.css?v=7">
<style>
body.gr-customer-shell .card.product .gr-foto.gr-rekomendasi {
    height:auto!important;
    aspect-ratio:4/3!important;
    max-height:240px!important;
    padding:16px!important;
}
</style>
<section class="hero"><div><p class="eyebrow">// PLAYER ZONE · LEVEL UP YOUR GAME</p><h2>LEVEL UP.<br><em>GAME ON.</em></h2><p>Halo, <?=gr_e(current_user_name())?>! Temukan perangkat gaming favoritmu.</p><a class="btn" href="katalog.php">Jelajahi katalog</a></div><div class="gaming-art" aria-hidden="true"><svg viewBox="0 0 320 200" fill="none" xmlns="http://www.w3.org/2000/svg"><g stroke="#50efa0" opacity=".35"><circle cx="160" cy="100" r="85" stroke-dasharray="5 9"/><path d="M10 50h40l20-20h40M210 170h40l20-20h40M20 145l25-25m245-75-25 25"/></g><g transform="rotate(-12 160 100)" stroke="#80ffc0" stroke-width="3"><path fill="#183e2e" d="M95 45h130q25 0 35 35l18 62q8 35-23 29l-58-42h-74l-58 42q-31 6-23-29l18-62q10-35 35-35Z"/><path d="M85 83h38m-19-19v38" stroke-width="9" stroke-linecap="round"/><circle cx="145" cy="112" r="13"/><circle cx="180" cy="112" r="13"/><circle cx="220" cy="64" r="5"/><circle cx="238" cy="82" r="5"/><circle cx="202" cy="82" r="5"/><circle cx="220" cy="100" r="5"/><path d="M147 65h26" stroke-linecap="round"/></g><g stroke="#50efa0" stroke-width="2"><path d="M22 20h18M31 11v18M285 180h18m-9-9v18"/></g></svg></div></section>
<div class="grid"><?php foreach(['Barang tersedia'=>$count,'Total penyewaan'=>$stats['total'],'Penyewaan aktif'=>$stats['aktif']] as $label=>$value):?><section class="card stat"><small><?=gr_e($label)?></small><strong><?= (int)$value?></strong></section><?php endforeach;?></div>
<nav class="premium-quick" aria-label="Akses cepat"><a href="explore.php?mode=favorites"><b aria-hidden="true">♡</b> Wishlist saya</a><a href="penyewaan_saya.php"><b aria-hidden="true">↗</b> Lacak penyewaan</a><a href="pesan.php"><b aria-hidden="true">✦</b> Hubungi admin</a></nav>
<section class="card"><div class="between"><h2>Aktivitas penyewaan</h2><a href="penyewaan_saya.php" class="price">Lihat semua</a></div><?php if(!$orders):?><p class="muted">Belum ada penyewaan aktif.</p><?php endif; foreach($orders as $o): $steps=['menunggu_pembayaran'=>'Pembayaran','diproses'=>'Diproses','sedang_disewa'=>'Sedang disewa','selesai'=>'Selesai'];$idx=array_search($o['status'],array_keys($steps),true);?><p><strong><?=gr_e($o['kode_sewa'])?></strong> · <?=gr_money($o['total_harga'])?></p><div class="steps"><?php $i=0;foreach($steps as $s):?><span class="<?=$i++<=$idx?'done':''?>"><?=gr_e($s)?></span><?php endforeach;?></div><?php endforeach;?></section>
<div class="between" style="margin-top:28px"><h2>Rekomendasi gaming</h2><a class="price" href="katalog.php">Lihat katalog</a></div><div class="grid"><?php foreach($products as $p):?><article class="card product"><div class="gr-foto gr-rekomendasi"><img src="<?=gr_e(gr_image($p['gambar']))?>" alt="<?=gr_e($p['nama_barang'])?>"></div><h3><?=gr_e($p['nama_barang'])?></h3><p class="price"><?=gr_money($p['harga_per_jam'])?> / jam</p><p class="muted"><?=gr_money($p['harga_per_hari'])?> / hari · Stok <?= (int)$p['stok']?></p><a class="btn" href="booking.php?id=<?=(int)$p['id']?>">Sewa sekarang</a></article><?php endforeach;?></div><?php gr_location();gr_foot();
