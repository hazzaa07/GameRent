<?php require_once __DIR__."/layout_admin.php";
ob_start(); require_once __DIR__.'/../payment_common.php'; ob_end_clean(); require_admin();
if(!payq("SELECT id FROM users WHERE id=? AND role='admin' AND status='aktif'",'i',(int)current_user_id())->get_result()->fetch_assoc()){http_response_code(403);exit('Akses ditolak.');}
require_once __DIR__.'/../classes/AccountSecurity.php';
require_once __DIR__.'/../rental_common.php';
rental_expire();
if($_SERVER['REQUEST_METHOD']==='POST'){
    checkpost();
    $id=filter_var($_POST['customer_id']??null,FILTER_VALIDATE_INT);
    $status=$_POST['status']??'';
    try{
        if(!$id||!in_array($status,['aktif','nonaktif'],true))throw new RuntimeException('Permintaan tidak valid.');
        $conn->begin_transaction();
        $u=payq("SELECT id,status FROM users WHERE id=? AND role='customer' FOR UPDATE",'i',$id)->get_result()->fetch_assoc();
        if(!$u)throw new RuntimeException('Customer tidak ditemukan.');
        if($u['status']!==$status){
            // Data transaksi tetap tersimpan. Selesaikan pesanan dan pembayaran sebelum menutup akses.
            if($status==='nonaktif' && payq("SELECT id FROM penyewaan WHERE user_id=? AND status IN ('menunggu_pembayaran','diproses','sedang_disewa') LIMIT 1",'i',$id)->get_result()->num_rows){
                throw new RuntimeException('Customer masih memiliki pesanan aktif. Selesaikan pesanan dan pembayaran terlebih dahulu.');
            }
            payq("UPDATE users SET status=? WHERE id=? AND role='customer'",'si',$status,$id);
            (new AccountSecurity($conn))->revoke($id);
            payq("INSERT INTO gr_admin_activity(admin_id,target_id,action) VALUES(?,?,?)",'iis',(int)current_user_id(),$id,'customer_'.$status);
        }
        $conn->commit();$_SESSION['customer_flash']='Status customer berhasil diperbarui.';
    }catch(Throwable $e){$conn->rollback();$_SESSION['customer_flash']=get_class($e)===RuntimeException::class?$e->getMessage():'Gagal memperbarui status.';}
    header('Location: customer.php',true,303);exit;
}
$q=trim(is_string($_GET['q']??null)?$_GET['q']:''); $like='%'.$q.'%';
$rows=payq("SELECT u.id,u.nama,u.email,u.no_telepon,u.alamat,u.status,COUNT(p.id) total FROM users u LEFT JOIN penyewaan p ON p.user_id=u.id WHERE u.role='customer' AND (u.nama LIKE ? OR u.email LIKE ? OR u.no_telepon LIKE ?) GROUP BY u.id,u.nama,u.email,u.no_telepon,u.alamat,u.status ORDER BY u.nama",'sss',$like,$like,$like)->get_result()->fetch_all(MYSQLI_ASSOC);
$stats=payq("SELECT COUNT(*) total,COALESCE(SUM(status='aktif'),0) aktif FROM users WHERE role='customer'")->get_result()->fetch_assoc();
$activity=payq("SELECT a.action,a.created_at,COALESCE(ad.nama,'Admin') admin_nama,COALESCE(u.nama,'Customer') target_nama FROM gr_admin_activity a LEFT JOIN users ad ON ad.id=a.admin_id LEFT JOIN users u ON u.id=a.target_id ORDER BY a.id DESC LIMIT 20")->get_result();
gr_admin_head('Data Customer',true);
?>
<style>.metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px}.metrics section{margin:0}details{margin-top:12px}summary{cursor:pointer} .customer{overflow-wrap:anywhere}</style>
<?php if(isset($_SESSION['customer_flash'])):?><section role="status"><?=pe($_SESSION['customer_flash'])?></section><?php unset($_SESSION['customer_flash']); endif; ?>
<div class="metrics"><section>Total customer<h2><?= (int)$stats['total'] ?></h2></section><section>Akun aktif<h2><?= (int)$stats['aktif'] ?></h2></section><section>Nonaktif<h2><?= (int)$stats['total']-(int)$stats['aktif'] ?></h2></section></div>
<section><form method="get"><label>Cari nama, email atau nomor telepon<input name="q" value="<?=pe($q)?>"></label><button>Cari</button> <a href="customer.php">Reset</a></form></section>
<?php if(!$rows):?><section>Tidak ada customer ditemukan.</section><?php endif; foreach($rows as $r):?>
<section class="customer"><h2><?=pe($r['nama'])?></h2><p>Status: <?=pe($r['status'])?> · <?= (int)$r['total']?> transaksi</p><details><summary>Lihat detail customer</summary><p>Email: <?=pe($r['email']??'—')?></p><p>Telepon: <?=pe($r['no_telepon'])?></p><p>Alamat: <?=nl2br(pe($r['alamat']??'—'))?></p></details><p><a class="btn" href="pesan.php?customer_id=<?=(int)$r['id']?>">Hubungi Customer</a></p>
<form method="post" action="customer.php" data-gr-confirm="<?= $r['status']==='aktif'?'Nonaktifkan akun customer ini?':'Aktifkan kembali akun customer ini?' ?>">
<input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="customer_id" value="<?=(int)$r['id']?>">
<input type="hidden" name="status" value="<?=$r['status']==='aktif'?'nonaktif':'aktif'?>">
<button type="submit"><?=$r['status']==='aktif'?'Nonaktifkan akun':'Aktifkan akun'?></button>
</form></section>
<?php endforeach; ?>
<section><h2>Aktivitas pengelolaan akun</h2><?php if(!$activity->num_rows):?><p>Belum ada perubahan status.</p><?php endif;foreach($activity as $a):?><p><?=pe($a['admin_nama'])?> · <?= $a['action']==='customer_aktif'?'Mengaktifkan':'Menonaktifkan' ?> <?=pe($a['target_nama'])?> <small><?=pe($a['created_at'])?></small></p><?php endforeach;?></section>
<?php gr_admin_foot(); ?>
