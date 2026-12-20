<?php
ob_start();
require_once __DIR__.'/payment_common.php';
ob_end_clean();
function rq($sql,$types='',...$args){return payq($sql,$types,...$args);}
function rental_expire(){rq("UPDATE penyewaan p SET status='expired' WHERE status='menunggu_pembayaran' AND (batas_pembayaran<=NOW() OR selesai_sewa<=NOW()) AND NOT EXISTS (SELECT 1 FROM pembayaran b WHERE b.penyewaan_id=p.id AND (b.status_pembayaran='berhasil' OR (b.status_pembayaran='pending' AND (b.bukti_pembayaran IS NOT NULL OR b.metode_pembayaran='iPaymu Sandbox'))))");}
function rental_lock($id){$r=rq('SELECT * FROM penyewaan WHERE id=? FOR UPDATE','i',$id)->get_result()->fetch_assoc();if(!$r)throw new RuntimeException('Pesanan tidak ditemukan.');return $r;}
function rental_items($id){return rq('SELECT d.*,b.nama_barang FROM detail_penyewaan d JOIN barang b ON b.id=d.barang_id WHERE d.penyewaan_id=? ORDER BY d.barang_id,d.id','i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);}
function rental_form($action,$id,$label){echo '<form method="post" action="'.pe($action).'"><input type="hidden" name="csrf" value="'.pe(csrf()).'"><input type="hidden" name="id" value="'.(int)$id.'"><button>'.pe($label).'</button></form>';}
function rental_error($e,$admin){global $conn;$conn->rollback();http_response_code(400);payhead('Proses gagal',$admin);echo '<section>'.pe(gr_public_error($e)).'</section>';payfoot();exit;}
function rental_paid($id){return (bool)rq("SELECT id FROM pembayaran WHERE penyewaan_id=? AND status_pembayaran='berhasil' AND jumlah_bayar=(SELECT total_harga FROM penyewaan WHERE id=pembayaran.penyewaan_id) LIMIT 1",'i',$id)->get_result()->fetch_assoc();}
