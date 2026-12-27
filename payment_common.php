<?php
require_once __DIR__.'/db_safe.php';
require_once __DIR__.'/auth.php';
require_once __DIR__.'/koneksi.php';
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
gr_db_stmt($conn, "SET time_zone = ?", "s", "+07:00")->close();
function payq($sql,$types='',...$args){global $conn;return gr_db_stmt($conn,$sql,$types,...$args);}
function pe($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function csrf(){return $_SESSION['pay_csrf'] ??= bin2hex(random_bytes(32));}
function checkpost(){if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(csrf(),(string)($_POST['csrf']??''))) {http_response_code(403);exit('Permintaan tidak valid');}}
function latest($id){return payq('SELECT * FROM pembayaran WHERE penyewaan_id=? ORDER BY id DESC LIMIT 1','i',$id)->get_result()->fetch_assoc();}
function gr_rental_open(array $r): bool {
    return strtotime((string)($r['selesai_sewa'] ?? '')) > time();
}
function deadline($r){
    return gr_rental_open($r) && strtotime((string)($r['batas_pembayaran'] ?? '')) > time();
}
function payhead($title,$admin=false){$bg='#f1f6f4';$fg='#172033';$card='#fff';echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.pe($title).'</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"><style>body{font:14px Poppins,Arial;background:'.$bg.';color:'.$fg.';margin:0}main{max-width:1050px;margin:auto;padding:28px}h1{background:linear-gradient(120deg,#102820,#176344);color:white;padding:28px;border-radius:18px}section{box-shadow:0 5px 20px #123b2510}section{background:'.$card.';border:1px solid #94a3b844;border-radius:14px;padding:24px;margin:18px 0}a{color:#16a34a}button,.btn{display:inline-block;background:#16a34a;color:white;border:0;border-radius:8px;padding:12px 18px;text-decoration:none;cursor:pointer}input,select,textarea{box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px;border:1px solid #94a3b8;border-radius:8px}label{display:block}small{opacity:.8}</style>'; if(!$admin){echo '<link rel="stylesheet" href="../assets/css/fixed-sidebar.css?v=3"><body class="gr-customer-shell">';require __DIR__.'/customer/sidebar.php';}else{echo '<body>';}echo '<main><a href="'.($admin?'dashboard_admin.php':'penyewaan_saya.php').'">← GameRent</a><h1>'.pe($title).'</h1>';}
function payfoot(){echo '</main></body></html>';}
function proofdir(){
    $site = require __DIR__.'/app_config.php';
    return dirname(__DIR__).DIRECTORY_SEPARATOR.$site['proof_dir'];
}
