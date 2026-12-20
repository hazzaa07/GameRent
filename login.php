<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__.'/classes/AuthService.php';

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard_admin.php");
    } else {
        header("Location: customer/dashboard_cs.php");
    }
    exit;
}

$error = isset($_GET['expired']) ? "Sesi Anda telah berakhir. Silakan login kembali." : "";
$email = "";

// Proses login menggunakan repository dan service PBO.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    FormToken::verify('login');
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        $service = new AuthService(new UserRepository(new Database($conn)));
        $message = $service->login($email, $password);
        if ($message === null) {
            header('Location: '.($_SESSION['role'] === 'admin' ? 'admin/dashboard_admin.php' : 'customer/dashboard_cs.php'));
            exit;
        }
        $error = $message;
    } catch (Throwable $e) {
        error_log('GameRent: proses login gagal.');
        $error = 'Login belum tersedia. Silakan coba kembali.';
    }
}
?>

<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login | GameRent</title>
<style>
*{box-sizing:border-box}body{margin:0;font:15px/1.6 system-ui,Segoe UI,sans-serif;background:#0b1411;color:#f1f5f9;min-height:100vh;display:grid;place-items:center;padding:28px}a{color:#6ee7a5;text-decoration:none;font-weight:700}a:hover{text-decoration:underline}.shell{width:min(1080px,100%);display:grid;grid-template-columns:1fr 1fr;background:#142820;border:1px solid #294337;border-radius:28px;overflow:hidden;box-shadow:0 24px 80px #163d2520;min-height:650px}.hero{background:radial-gradient(ellipse at 80% 75%,#237d53,transparent 65%),linear-gradient(145deg,#0c241b,#123c2b);color:white;padding:48px;display:flex;flex-direction:column;position:relative;overflow:hidden}.brand{font-size:26px;font-weight:850;letter-spacing:-1px;color:#83efb4}.hero h1{font-size:clamp(36px,5vw,60px);line-height:1.05;letter-spacing:-2px;margin:28px 0 16px}.hero p{color:#c4e4d3;max-width:350px}.eyebrow{font-size:11px;letter-spacing:2px;font-weight:800;color:#8de9b7;margin-top:45px}.art{width:100%;max-width:360px;align-self:center;margin:auto 0;filter:drop-shadow(0 18px 20px #001b15aa)}.foot{font-size:12px;color:#b5d6c5}.panel{padding:56px;display:flex;flex-direction:column;justify-content:center}.panel h2{font-size:34px;line-height:1.2;letter-spacing:-1px;margin:16px 0 8px}.muted{color:#a4b8ae;margin:0 0 28px}.tag{color:#6ee7a5;font-size:12px;font-weight:800;letter-spacing:1.5px}label{display:block;font-weight:700;margin:18px 0 7px}input{width:100%;border:1px solid #365747;background:#0e1e17;border-radius:12px;padding:15px;font:inherit;color:#f1f5f9;outline:none}input:focus{border-color:#168653;box-shadow:0 0 0 3px #16865320}.password{position:relative}.password input{padding-right:88px}.toggle{position:absolute;right:8px;top:8px;background:none;border:0;padding:8px;color:#6ee7a5;font-weight:700;cursor:pointer}.submit{width:100%;border:0;background:#22c55e;color:#082316;font:inherit;font-weight:800;padding:15px;border-radius:12px;margin-top:26px;cursor:pointer;transition:.2s}.submit:hover{background:#34d399;transform:translateY(-1px)}.register{text-align:center;margin:24px 0;color:#a4b8ae}.back{font-size:13px;text-align:center}.error{background:#fff0ef;color:#a32929;padding:12px;border-radius:10px}.hero svg{display:block}@media(max-width:760px){body{padding:14px}.shell{grid-template-columns:1fr;min-height:0}.hero{padding:25px}.hero h1{font-size:34px;margin:12px 0}.eyebrow{margin-top:20px}.art,.foot{display:none}.hero p{margin:0}.panel{padding:28px}.panel h2{font-size:28px}}
 .accent{color:#6ee7a5}.hero{background:radial-gradient(ellipse at 80% 75%,#1b573d,transparent 65%),linear-gradient(145deg,#0c241b,#123c2b)}.art-stage{display:grid;place-items:center;min-height:220px;margin:auto 0;position:relative}.product-art{width:85%;max-width:310px;height:220px;object-fit:contain;filter:drop-shadow(0 20px 20px #001b15aa)}.panel{background:#12251d}input{color-scheme:dark;background:#0b1712;border-color:#365747}input:-webkit-autofill,input:-webkit-autofill:hover,input:-webkit-autofill:focus{-webkit-box-shadow:0 0 0 1000px #0b1712 inset;-webkit-text-fill-color:#f1f5f9;caret-color:#f1f5f9}input::placeholder{color:#91a79b}.toggle:focus-visible,a:focus-visible,button:focus-visible{outline:2px solid #6ee7a5;outline-offset:3px}@media(max-width:760px){.art-stage{display:none}.brand img{max-width:190px!important}}</style></head><body><main class="shell"><aside class="hero"><a class="brand" href="index.php"><img src="assets/images/gamerent-logo.webp?v=4" alt="GameRent — Rental Gaming Equipment" style="display:block;width:100%;max-width:230px;height:auto;object-fit:contain;" /></a><div class="eyebrow">LEVEL UP YOUR GAME</div><h1>Play more.<br><span class="accent">Pay less.</span></h1><p>Perangkat gaming favoritmu, siap disewa untuk pengalaman bermain berikutnya.</p><div class="art-stage"><img class="product-art" src="assets/images/login-controller.webp" alt="Controller gaming DualSense"></div><div class="foot">GameRent • Rental Gaming Equipment</div></aside><section class="panel"><span class="tag">CUSTOMER & ADMIN ACCESS</span><h2>Selamat datang kembali.</h2><p class="muted">Masuk ke akunmu untuk melanjutkan.</p><?php if ($error !== ""): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= FormToken::create('login') ?>"><label for="email">Email</label><input id="email" type="email" name="email" autocomplete="username" inputmode="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required><label for="password">Password</label><div class="password"><input id="password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan password" required><button class="toggle" type="button" aria-controls="password" aria-pressed="false">Lihat</button></div><button class="submit" type="submit">Masuk ke GameRent →</button></form><a class="back" href="lupa_password.php">Lupa password?</a><p class="register">Belum punya akun? <a href="register.php">Daftar sekarang</a></p><a class="back" href="index.php">← Kembali ke halaman utama</a></section></main><script>const b=document.querySelector('.toggle'),p=document.querySelector('#password');b.addEventListener('click',()=>{const show=p.type==='password';p.type=show?'text':'password';b.textContent=show?'Tutup':'Lihat';b.setAttribute('aria-pressed',String(show));});</script></body></html>