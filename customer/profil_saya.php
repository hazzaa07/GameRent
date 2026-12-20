<?php
ob_start(); require_once __DIR__.'/../payment_common.php'; ob_end_clean();
require_customer();
$id=(int)current_user_id();
function profil($id){return payq("SELECT * FROM users WHERE id=? AND role='customer' AND status='aktif'",'i',$id)->get_result()->fetch_assoc();}
$u=profil($id); if(!$u){http_response_code(403);exit('Akun tidak aktif.');}
$error='';
require_once __DIR__.'/../classes/AccountSecurity.php';
$mode=$_GET['mode']??'';
if(!in_array($mode,['edit','password'],true)) $mode='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 checkpost();
 try{
 $conn->begin_transaction();
 $u=payq("SELECT * FROM users WHERE id=? AND role='customer' AND status='aktif' FOR UPDATE",'i',$id)->get_result()->fetch_assoc();
 $mode=($_POST['aksi']??'')==='password'?'password':'edit';
  if(!$u || !hash_equals(AccountSecurity::stamp(array_merge($u,['generation'=>payq('SELECT generation FROM gr_account_security WHERE user_id=?','i',$id)->get_result()->fetch_assoc()['generation']??0])),(string)($_SESSION['gr_auth_stamp']??'')))throw new RuntimeException('Sesi berubah. Silakan login kembali.');
  if(($_POST['aksi']??'')==='profil'){
   $nama=trim($_POST['nama']??'');$email=trim($_POST['email']??'');$tel=trim($_POST['no_telepon']??'');$alamat=trim($_POST['alamat']??'');
   if($nama===''||strlen($nama)>100||strlen($email)>100||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||!preg_match('/^\+?[0-9]{8,19}$/D',$tel)||strlen($alamat)>10000)throw new RuntimeException('Periksa kembali nama, email, nomor telepon dan alamat.');
   if($email===''||$alamat==='')throw new RuntimeException('Email dan alamat wajib diisi.');
   if($email!==$u['email']){
      $current=$_POST['email_password']??'';
      if(!is_string($current)||!password_verify($current,$u['password']))throw new RuntimeException('Masukkan password saat ini untuk mengubah email.');
      (new AccountSecurity($conn))->revoke($id);
   }
   payq('UPDATE users SET nama=?,email=?,no_telepon=?,alamat=? WHERE id=?','ssssi',$nama,$email,$tel,$alamat,$id);$_SESSION['nama']=$nama;$_SESSION['email']=$email;$_SESSION['no_telepon']=$tel;
  }elseif(($_POST['aksi']??'')==='password'){
   $lama=$_POST['lama']??'';$baru=$_POST['baru']??'';
   if(!is_string($lama)||!is_string($baru)||!password_verify($lama,$u['password']))throw new RuntimeException('Password lama salah.');
   if(strlen($baru)<8||strlen($baru)>72||strpos($baru,chr(0))!==false||$baru!==($_POST['konfirmasi']??''))throw new RuntimeException('Password baru harus 8–72 byte dan konfirmasi harus sama.');
   payq('UPDATE users SET password=? WHERE id=?','si',password_hash($baru,PASSWORD_DEFAULT),$id);(new AccountSecurity($conn))->revoke($id);session_regenerate_id(true);
  }else throw new RuntimeException('Aksi tidak valid.');
  $new=payq('SELECT u.password,COALESCE(s.generation,0) generation FROM users u LEFT JOIN gr_account_security s ON s.user_id=u.id WHERE u.id=?','i',$id)->get_result()->fetch_assoc();
  $conn->commit();
  $_SESSION['gr_auth_stamp']=AccountSecurity::stamp($new);
  $_SESSION['profil_flash']='Perubahan berhasil disimpan.';header('Location: profil_saya.php');exit;
 }catch(mysqli_sql_exception $e){$conn->rollback();$error=$e->getCode()===1062?'Email atau nomor telepon sudah digunakan.':'Gagal menyimpan data.';error_log($e->getMessage());}catch(RuntimeException $e){$conn->rollback();$error=$e->getMessage();}catch(Throwable $e){$conn->rollback();$error='Gagal menyimpan profil.';}
}
$stats=payq("SELECT COUNT(*) total,COALESCE(SUM(status IN ('diproses','sedang_disewa')),0) aktif,COALESCE(SUM(status='selesai'),0) selesai FROM penyewaan WHERE user_id=?",'i',$id)->get_result()->fetch_assoc();
if($mode==='' && (trim((string)$u['nama'])==='' || trim((string)$u['email'])==='' || trim((string)$u['no_telepon'])==='' || trim((string)$u['alamat'])==='')) $mode='edit';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profil Saya | GameRent</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><style>*{box-sizing:border-box}body{margin:0;background:#f1f6f4;color:#14251f;font:14px Poppins,Arial,sans-serif}a{text-decoration:none;color:#18734e} .gr-side{position:fixed;inset:0 auto 0 0;width:210px;background:#102820;padding:26px 16px;color:#fff;overflow:auto}.gr-brand{font-size:24px;font-weight:700;color:#79e2ac;margin:0 8px 34px}.gr-side small{color:#9bb6a9;margin:8px;font-size:10px;letter-spacing:1px}.gr-side a{display:block;color:#e0eee7;padding:12px;margin:5px 0;border-radius:9px}.gr-side a:hover,.gr-side a.active{background:#24533f;color:white}.gr-main{margin-left:210px;padding:30px;max-width:1600px}.gr-top{margin-bottom:24px}.gr-top h1{margin:0;font-size:25px}.gr-top p{color:#64776e;margin:5px 0}.gr-hero{background:linear-gradient(115deg,#102820,#176344);color:white;border-radius:20px;padding:30px;display:flex;align-items:center;gap:22px;margin-bottom:22px}.gr-hero small{color:#a8e8c8;letter-spacing:1px}.gr-hero h2{margin:6px 0;font-size:26px}.gr-hero p{margin:0;color:#d5eee1}.gr-avatar{width:76px;height:76px;flex:none;display:grid;place-items:center;border-radius:22px;background:#ffffff22;font-size:32px;font-weight:700}.gr-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:22px}.gr-card,.gr-stats>div{background:white;border:1px solid #dce6e0;border-radius:16px;padding:22px;box-shadow:0 4px 16px #123b2510}.gr-stats strong{display:block;font-size:26px;margin-top:8px}.gr-stats small,.profile-info small{color:#64776e}.gr-card h2{margin:0 0 8px;font-size:20px}.gr-card p{color:#64776e}.profile-info{display:grid;grid-template-columns:1fr 1fr;gap:0 24px}.profile-info div{padding:18px 0;border-bottom:1px solid #e2eae5;overflow-wrap:anywhere}.profile-info small{display:block;margin-bottom:6px}.profile-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px}.gr-btn,button{display:inline-block;background:#16784e;color:white;border:0;border-radius:9px;padding:12px 18px;font:inherit;font-weight:600;cursor:pointer}.gr-outline{background:white;color:#16784e;border:1px solid #16784e}.gr-card label{display:block;margin:14px 0;color:#34483e}.gr-card input,.gr-card textarea{display:block;width:100%;border:1px solid #cbd9d1;border-radius:9px;padding:12px;margin-top:6px;font:inherit}.gr-alert{padding:14px;border-radius:10px;background:#e0f5e8;margin-bottom:16px}.gr-error{background:#fee2e2;color:#991b1b}button:disabled{opacity:.5}a:focus-visible,button:focus-visible,input:focus-visible,textarea:focus-visible{outline:3px solid #59bd8c;outline-offset:2px}@media(max-width:760px){.gr-side{position:static;width:auto;padding:12px;display:flex;flex-wrap:wrap;gap:4px}.gr-brand{width:100%;margin:0 8px 8px}.gr-side small{display:none}.gr-side a{padding:8px;margin:0}.gr-main{margin:0;padding:16px}.gr-hero{padding:20px}.gr-stats{gap:8px}.gr-stats>div{padding:12px}.profile-info{grid-template-columns:1fr}}</style><link rel="stylesheet" href="../assets/css/fixed-sidebar.css?v=5"></head><body class="gr-customer-shell"><?php require __DIR__.'/sidebar.php'; ?><main class="gr-main"><header class="gr-top"><h1>Profil Saya</h1><p>GameRent / Akun customer</p></header><?php if($error): ?><div class="gr-alert gr-error" role="alert"><?=pe($error)?></div><?php endif; ?><?php if(isset($_SESSION['profil_flash'])): ?><div class="gr-alert" role="status"><?=pe($_SESSION['profil_flash'])?></div><?php unset($_SESSION['profil_flash']); endif; ?>
<div class="gr-hero"><div class="gr-avatar"><?=pe(strtoupper(mb_substr($u['nama'],0,1)))?></div><div><small>YOUR GAMING ACCOUNT</small><h2><?=pe($u['nama'])?></h2><p>Customer GameRent · Akun aktif</p></div></div><div class="gr-stats"><?php foreach(['total'=>'Total penyewaan','aktif'=>'Penyewaan aktif','selesai'=>'Selesai'] as $key=>$label): ?><div><small><?=pe($label)?></small><strong><?=(int)$stats[$key]?></strong></div><?php endforeach; ?></div><?php if($mode===''): ?>
<section class="gr-card"><h2>Informasi Akun</h2><div class="profile-info">
<?php foreach(['nama'=>'Nama lengkap','email'=>'Email','no_telepon'=>'Nomor telepon','alamat'=>'Alamat','status'=>'Status akun'] as $key=>$label): ?>
<div><small><?=pe($label)?></small><strong><?=pe((string)($u[$key]??''))?></strong></div>
<?php endforeach; ?></div><div class="profile-actions"><a class="gr-btn" href="?mode=edit">Edit Profil</a><a class="gr-btn gr-outline" href="?mode=password">Ganti Password</a></div></section>
<?php elseif($mode==='edit'): ?>
<section class="gr-card"><h2>Informasi pribadi</h2><form method="post"><input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="aksi" value="profil">
<label>Nama lengkap<input name="nama" maxlength="100" required value="<?=pe($u['nama'])?>"></label><label>Email<input type="email" name="email" required maxlength="100" value="<?=pe($u['email'])?>"></label><label>Password saat ini (jika mengubah email)<input type="password" name="email_password" autocomplete="current-password"></label><label>Nomor telepon<input name="no_telepon" maxlength="20" required value="<?=pe($u['no_telepon'])?>"></label><label>Alamat<textarea name="alamat" required rows="3"><?=pe($u['alamat'])?></textarea></label><button>Simpan Perubahan</button> <a href="profil_saya.php">Batal</a></form></section>
<?php elseif($mode==='password'): ?>
<section class="gr-card"><h2>Ganti Password</h2><form method="post"><input type="hidden" name="csrf" value="<?=pe(csrf())?>"><input type="hidden" name="aksi" value="password"><label>Password lama<input type="password" name="lama" autocomplete="current-password" required></label><label>Password baru<input type="password" name="baru" autocomplete="new-password" minlength="8" required></label><label>Konfirmasi password baru<input type="password" name="konfirmasi" autocomplete="new-password" minlength="8" required></label><button>Ganti Password</button> <a href="profil_saya.php">Batal</a></form></section>
<?php endif; ?>
</main></body></html>