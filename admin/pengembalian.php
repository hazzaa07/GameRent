<?php require_once __DIR__."/layout_admin.php";
require_once '../rental_common.php';require_admin();$id=(int)($_GET['id']??0);
$r=$id>0 ? rq("SELECT * FROM penyewaan WHERE id=? AND status='sedang_disewa'",'i',$id)->get_result()->fetch_assoc() : null;
if(!$r){
    gr_admin_head('Pengembalian Barang',true);
    $rows=rq("SELECT p.id,p.kode_sewa,p.selesai_sewa,u.nama FROM penyewaan p JOIN users u ON u.id=p.user_id WHERE p.status='sedang_disewa' ORDER BY p.selesai_sewa ASC")->get_result();
    echo '<section><h2>Daftar Pengembalian</h2><p>Pilih penyewaan aktif untuk memproses pengembalian barang.</p><h3>'.$rows->num_rows.' penyewaan aktif</h3></section>';
    if($id>0) echo '<section>Transaksi tersebut tidak ditemukan atau sudah tidak aktif. Silakan pilih transaksi lain.</section>';
    if(!$rows->num_rows) echo '<section><h2>Belum ada pengembalian</h2><p>Tidak ada barang yang sedang disewa saat ini.</p><a class="btn" href="penyewaan.php">Lihat Data Penyewaan</a></section>';
    while($row=$rows->fetch_assoc()){
        echo '<section><h2>'.pe($row['kode_sewa']).'</h2><p>Customer: '.pe($row['nama']).'</p><p>Batas pengembalian: '.pe($row['selesai_sewa']).'</p>';
        foreach(rental_items((int)$row['id']) as $item) echo '<p>'.pe($item['nama_barang']).' × '.(int)$item['jumlah'].' unit</p>';
        echo '<a class="btn" href="pengembalian.php?id='.(int)$row['id'].'">Proses Pengembalian</a></section>';
    }
    gr_admin_foot();exit;
}
gr_admin_head('Pengembalian Barang',true);
echo '<p><a href="pengembalian.php">← Kembali ke daftar pengembalian</a></p>';
echo '<section><h2>'.pe($r['kode_sewa']).'</h2><p>Denda keterlambatan Rp10.000 per jam (dibulatkan ke atas). Pengembalian seluruh unit sekaligus.</p><form method="post" action="proses_pengembalian.php"><input type="hidden" name="csrf" value="'.pe(csrf()).'"><input type="hidden" name="id" value="'.$id.'">';foreach(rental_items($id) as $d){$k=(int)$d['id'];echo '<h3>'.pe($d['nama_barang']).' × '.(int)$d['jumlah'].'</h3><label>Kondisi seluruh unit</label><select name="kondisi['.$k.']"><option value="baik">Baik</option><option value="rusak_ringan">Rusak ringan</option><option value="rusak_berat">Rusak berat</option><option value="hilang">Hilang</option></select><label>Total denda kerusakan (Rp)</label><input type="number" min="0" max="9999999999" name="denda['.$k.']" value="0" required><label>Catatan barang</label><textarea name="detail['.$k.']"></textarea>';}echo '<label>Catatan umum</label><textarea name="catatan"></textarea><button>Selesaikan Pengembalian</button></form></section>';gr_admin_foot();
