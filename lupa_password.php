<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/koneksi.php';
require_once __DIR__.'/classes/AccountSecurity.php';
require_once __DIR__.'/email_common.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
if(isset($_SESSION['user_id'])) {header('Location: index.php');exit;}
$msg='';$ok=false;
$mode=($_GET['mode']??'')==='reset'?'reset':'request';
if($_SERVER['REQUEST_METHOD']==='POST'){
    FormToken::verify('recovery_'.$mode);
    $email=is_string($_POST['email']??null)?strtolower(trim($_POST['email'])):'';
    $security=new AccountSecurity($conn);
    $ip=$_SERVER['REMOTE_ADDR']??'unknown';
    try{
        $allowed=$security->rate($mode.'_ip',$ip,$mode==='request'?6:20);
        if($allowed) $allowed=$security->rate($mode.'_email',$email,$mode==='request'?2:8);
        $valid=strlen($email)<=100 && filter_var($email,FILTER_VALIDATE_EMAIL);
        if($mode==='request'){
            if($allowed && $valid && ($user=$security->issue($email))){
                gr_mail_send($user['email'],$user['nama'],'Kode pemulihan password','Salin kode ke halaman pemulihan. Berlaku 15 menit dan hanya sekali pakai. Abaikan jika kamu tidak meminta pemulihan.',['Kode'=>$user['code']],'/lupa_password.php?mode=reset');
            }
            $msg='Jika email terdaftar sebagai customer aktif dan pengiriman tersedia, kode akan dikirim. Periksa kotak masuk atau spam. Tunggu 15 menit sebelum meminta kode lagi.';
            $ok=true;
        }else{
            $code=is_string($_POST['code']??null)?strtolower(trim($_POST['code'])):'';
            $pw=$_POST['password']??null;
            if(!is_string($pw)||strlen($pw)<8||strlen($pw)>72||str_contains($pw,chr(0))||$pw!==($_POST['confirm']??null)){
                $msg='Password harus 8–72 byte dan konfirmasi harus sama.';
            }elseif($allowed && $valid && preg_match('/^[a-f0-9]{32}$/D',$code) && ($user=$security->reset($email,$code,$pw))){
                gr_mail_send($user['email'],$user['nama'],'Password berhasil diubah','Password GameRent telah diperbarui. Jika kamu tidak melakukannya, segera hubungi admin.');
                $ok=true;$msg='Password berhasil diubah. Silakan masuk kembali.';
                FormToken::renew('recovery_reset');
            }else{$msg='Kode tidak valid, sudah digunakan, kedaluwarsa, atau batas percobaan tercapai.';}
        }
    }catch(Throwable $e){error_log('GameRent: pemulihan tidak tersedia.');$msg='Pemulihan belum tersedia. Hubungi admin.';}
}
function esc_recovery($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pemulihan akun | GameRent</title>
<style>
*{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at top,#214738,#0b1712 64%);color:#f0fff7;font:16px/1.55 "Segoe UI",Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}main{width:min(100%,480px);background:#13271f;border:1px solid #355547;border-radius:22px;padding:clamp(20px,5vw,36px)}img{width:160px;max-width:100%}h1{font-size:26px;margin:24px 0 8px}p{color:#c1d6cb;margin:0 0 20px}label{display:block;margin:15px 0;font-size:14px;font-weight:600}input{width:100%;display:block;margin-top:6px;padding:13px;background:#0d1e16;color:white;border:1px solid #426454;border-radius:10px;font:inherit}button{width:100%;background:#6aebad;color:#092819;padding:13px;border:0;border-radius:10px;font:700 16px "Segoe UI";cursor:pointer;margin:8px 0 20px}a{color:#98edc0;display:block;margin-top:12px}a:focus-visible,input:focus-visible,button:focus-visible{outline:2px solid #82ffc1;outline-offset:3px}.notice{border:1px solid #557461;background:#1c3a2b;border-radius:10px;padding:12px;margin:12px 0;color:#effff5}.error{background:#442b27;border-color:#875c4f}
</style></head><body><main>
<img src="assets/images/gamerent-logo.webp" alt="GameRent">
<h1><?= $mode==='reset'?'Buat password baru':'Lupa password?' ?></h1>
<p><?= $mode==='reset'?'Gunakan kode pemulihan yang dikirim ke email kamu.':'Masukkan email akun customer untuk meminta kode pemulihan.' ?></p>
<?php if($msg):?><div role="status" class="notice <?=$ok?'':'error'?>"><?=esc_recovery($msg)?></div><?php endif;?>
<?php if(!($mode==='reset'&&$ok)):?>
<form method="post"><input type="hidden" name="csrf" value="<?=esc_recovery(FormToken::create('recovery_'.$mode))?>">
<label>Email<input type="email" name="email" maxlength="100" autocomplete="email" required></label>
<?php if($mode==='reset'):?><label>Kode dari email<input name="code" minlength="32" maxlength="32" autocomplete="one-time-code" required></label>
<label>Password baru<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
<label>Ulangi password baru<input type="password" name="confirm" minlength="8" maxlength="72" autocomplete="new-password" required></label><?php endif;?>
<button><?=$mode==='reset'?'Simpan password':'Kirim kode pemulihan'?></button></form>
<a href="lupa_password.php<?=$mode==='request'?'?mode=reset':''?>"><?=$mode==='request'?'Sudah punya kode?':'Minta kode pemulihan'?></a>
<?php endif;?>
<a href="login.php">← Kembali ke login</a></main></body></html>
