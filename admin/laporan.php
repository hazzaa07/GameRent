<?php require_once __DIR__."/layout_admin.php";
ob_start();require_once __DIR__.'/../payment_common.php';ob_end_clean();require_admin();
function validdate(string $s): bool {$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);return $d&&$d->format('Y-m-d')===$s;}
$a=$_GET['mulai']??date('Y-m-01');$b=$_GET['akhir']??date('Y-m-d');if(!is_string($a)||!is_string($b)||!validdate($a)||!validdate($b)||$a>$b){http_response_code(400);exit('Rentang tanggal tidak valid.');}
$end=(new DateTimeImmutable($b))->modify('+1 day')->format('Y-m-d');
$rows=payq("SELECT p.kode_sewa,u.nama,p.status,p.total_harga,p.total_denda,p.created_at,COALESCE(x.bayar,0) bayar FROM penyewaan p JOIN users u ON u.id=p.user_id LEFT JOIN (SELECT penyewaan_id,SUM(jumlah_bayar) bayar FROM pembayaran WHERE status_pembayaran='berhasil' GROUP BY penyewaan_id) x ON x.penyewaan_id=p.id WHERE p.created_at>=? AND p.created_at<? ORDER BY p.created_at DESC",'ss',$a,$end)->get_result()->fetch_all(MYSQLI_ASSOC);
$income=payq("SELECT COALESCE(SUM(jumlah_bayar),0) total FROM pembayaran WHERE status_pembayaran='berhasil' AND paid_at>=? AND paid_at<?",'ss',$a,$end)->get_result()->fetch_assoc()['total'];
$returns=payq('SELECT COUNT(*) selesai,COALESCE(SUM(total_denda),0) denda FROM pengembalian WHERE tanggal_kembali>=? AND tanggal_kembali<?','ss',$a,$end)->get_result()->fetch_assoc();
$top=payq("SELECT b.nama_barang,SUM(d.jumlah) jumlah FROM detail_penyewaan d JOIN barang b ON b.id=d.barang_id JOIN penyewaan p ON p.id=d.penyewaan_id WHERE p.created_at>=? AND p.created_at<? AND p.status IN ('diproses','sedang_disewa','selesai') GROUP BY b.id,b.nama_barang ORDER BY jumlah DESC,b.id LIMIT 1",'ss',$a,$end)->get_result()->fetch_assoc();
function rp(int|float|string $n): string {return 'Rp '.number_format((float)$n,0,',','.');}
if(($_GET['export']??'')==='xlsx'){
    require_once __DIR__.'/../classes/ReportWorkbook.php';
    if(count($rows)>10000){http_response_code(422);exit('Pilih rentang lebih pendek, maksimal 10.000 booking per ekspor Excel.');}
    $data=[['Kode sewa','Customer','Status','Total harga (Rp)','Denda tercatat (Rp)','Bayar berhasil saat ini (Rp)','Tanggal booking']];
    foreach($rows as $r)$data[]=[(string)$r['kode_sewa'],(string)$r['nama'],(string)$r['status'],(float)$r['total_harga'],(float)$r['total_denda'],(float)$r['bayar'],(string)$r['created_at']];
    $summary=[['Laporan GameRent','Nilai'],['Tanggal mulai',$a],['Tanggal akhir',$b],['Penerimaan pembayaran berhasil (Rp)',(float)$income],['Pengembalian selesai',(int)$returns['selesai']],['Denda tercatat (Rp)',(float)$returns['denda']],['Barang terlaris',$top['nama_barang']??'—'],['Catatan','Penerimaan menurut tanggal bayar. Riwayat booking menurut tanggal booking. Denda belum tentu dibayar.']];
    $xlsx=ReportWorkbook::build($summary,$data);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="gamerent-'.$a.'-'.$b.'.xlsx"');
    header('Cache-Control: no-store');
    header('Content-Length: '.strlen($xlsx));echo $xlsx;exit;
}
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gamerent-'.$a.'-'.$b.'.csv"');
    header('Cache-Control: no-store');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    $columns = [
        'kode_sewa'=>'Kode sewa', 'nama'=>'Customer', 'status'=>'Status',
        'total_harga'=>'Total harga', 'total_denda'=>'Denda tercatat',
        'bayar'=>'Pembayaran berhasil saat ini', 'created_at'=>'Tanggal booking'
    ];
    fputcsv($f, array_values($columns), ',', '"', '');
    foreach ($rows as $row) {
        $values = [];
        foreach ($columns as $key=>$label) {
            $v = (string)$row[$key];
            $values[] = preg_match('/^\s*[=+@-]/u', $v) ? "'".$v : $v;
        }
        fputcsv($f, $values, ',', '"', '');
    }
    fclose($f);
    exit;
}
gr_admin_head('Laporan Transaksi',true);
?>
<style>.metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}.metrics section{margin:0}table{border-collapse:collapse;width:100%;font-size:13px}td,th{text-align:left;padding:12px;border-bottom:1px solid #94a3b844} @media print{body,section{background:white!important;color:black!important}form,.actions,main>a{display:none!important}main{max-width:none;padding:0}}

@media screen {
  main, .gr-report { min-width:0; }
  .gr-report { max-width:100%; box-sizing:border-box; }
  .gr-report .actions { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
  .gr-laporan-scroll { width:100%; max-width:100%; overflow-x:auto; contain:inline-size; overscroll-behavior-x:contain; }
  body main .gr-report .gr-laporan-scroll > table {
    table-layout:auto !important; width:max-content !important; min-width:100% !important;
  }
  body main .gr-report .gr-laporan-scroll table tr > :is(td,th) {
    white-space:nowrap !important; word-break:normal !important;
    overflow-wrap:normal !important; max-width:none !important;
  }
}
@media screen and (max-width:768px) {
  .gr-report .actions > * { flex:1 1 150px; text-align:center; box-sizing:border-box; }
  form[method="get"] { display:flex; flex-wrap:wrap; gap:10px; }
  form[method="get"] > * { flex:1 1 180px; min-width:0; }
  form[method="get"] input { width:100%; min-width:0; box-sizing:border-box; }
}
@media print {
  .gr-laporan-scroll table { table-layout:fixed; font-size:9pt; }
  .gr-laporan-scroll :is(td,th) { padding:3px; overflow-wrap:anywhere; white-space:normal; }
}
</style>
<section><form method="get"><label>Tanggal mulai<input type="date" name="mulai" value="<?=pe($a)?>" required></label><label>Tanggal akhir<input type="date" name="akhir" value="<?=pe($b)?>" required></label><button>Tampilkan Laporan</button></form></section>
<div class="metrics"><section>Pembayaran berhasil<h2><?=rp($income)?></h2><small>Berdasarkan tanggal bayar; bukan laba bersih.</small></section><section>Pengembalian selesai<h2><?=(int)$returns['selesai']?></h2></section><section>Denda tercatat<h2><?=rp($returns['denda'])?></h2><small>Belum tentu dibayar.</small></section><section>Barang terlaris<h2><?=pe($top['nama_barang']??'—')?></h2><small>Berdasarkan jumlah unit booking aktif/selesai.</small></section></div>
<section class="gr-report"><h2>Riwayat booking (<?=count($rows)?>)</h2><p>Filter berdasarkan tanggal booking. Nominal bayar dan status menunjukkan keadaan saat ini.</p><div class="actions"><a class="btn" href="?<?=pe(http_build_query(['mulai'=>$a,'akhir'=>$b,'export'=>'csv']))?>">Export CSV</a> <a class="btn" href="?<?=pe(http_build_query(['mulai'=>$a,'akhir'=>$b,'export'=>'xlsx']))?>">Unduh Excel (.xlsx)</a> <button type="button" onclick="window.print()">Cetak Laporan</button></div><div class="gr-laporan-scroll" tabindex="0" role="region" aria-label="Riwayat booking, geser untuk melihat semua kolom"><table><thead><tr><th>Kode</th><th>Customer</th><th>Status</th><th>Harga</th><th>Denda</th><th>Bayar berhasil</th><th>Booking</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=pe($r['kode_sewa'])?></td><td><?=pe($r['nama'])?></td><td><?=pe($r['status'])?></td><td><?=rp($r['total_harga'])?></td><td><?=rp($r['total_denda'])?></td><td><?=rp($r['bayar'])?></td><td><?=pe($r['created_at'])?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php gr_admin_foot(); ?>
