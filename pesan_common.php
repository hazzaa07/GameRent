<?php
require_once __DIR__.'/db_safe.php';
require_once __DIR__.'/auth.php';
require_once __DIR__.'/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
function cq($sql,$types='',...$args){global $conn;return gr_db_stmt($conn,$sql,$types,...$args);}
function ce($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function chat_user($admin){if($admin)require_admin();else require_customer();$id=(int)current_user_id();$u=cq('SELECT id FROM users WHERE id=? AND role=? AND status=\'aktif\'','is',$id,$admin?'admin':'customer')->get_result()->fetch_assoc();if(!$u){http_response_code(403);exit('Akses ditolak');}return $id;}
function chat_target($admin,$id){$target=$admin?(int)($_GET['customer']??0):$id;if($target<1||!cq("SELECT id FROM users WHERE id=? AND role='customer'",'i',$target)->get_result()->fetch_assoc()){http_response_code(404);exit('Customer tidak ditemukan');}return $target;}
function chat_token(){return $_SESSION['chat_csrf']??=bin2hex(random_bytes(32));}
