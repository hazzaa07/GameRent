<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
require_once __DIR__.'/db_safe.php';
function cq($sql, $types = '', ...$args) {
    global $conn;
    return gr_db_stmt($conn, $sql, $types, ...$args);
}
function ce($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function chat_user($admin){if($admin)require_admin();else require_customer();$id=(int)current_user_id();$u=cq('SELECT id FROM users WHERE id=? AND role=? AND status=\'aktif\'','is',$id,$admin?'admin':'customer')->get_result()->fetch_assoc();if(!$u){http_response_code(403);exit('Akses ditolak');}return $id;}
function chat_target($admin,$id){$target=$admin?(int)($_GET['customer']??0):$id;if($target<1||!cq("SELECT id FROM users WHERE id=? AND role='customer'",'i',$target)->get_result()->fetch_assoc()){http_response_code(404);exit('Customer tidak ditemukan');}return $target;}
function chat_token(){return $_SESSION['chat_csrf']??=bin2hex(random_bytes(32));}
function chat_api($admin,$send){$id=chat_user($admin);$target=chat_target($admin,$id);$role=$admin?'admin':'customer';$other=$admin?'customer':'admin';header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(chat_token(),(string)($_POST['csrf']??''))){http_response_code(403);echo json_encode(['error'=>'Permintaan tidak valid']);return;}session_write_close();if($send){$msg=trim((string)($_POST['pesan']??''));if($msg===''||mb_strlen($msg)>2000){http_response_code(422);echo json_encode(['error'=>'Pesan harus 1–2000 karakter']);return;}cq('INSERT INTO chat_pesan(customer_id,pengirim_id,pengirim_role,pesan) VALUES(?,?,?,?)','iiss',$target,$id,$role,$msg);echo json_encode(['ok'=>true]);return;}$rows=cq('SELECT id,pengirim_role,pesan,created_at,dibaca_at FROM chat_pesan WHERE customer_id=? ORDER BY id DESC LIMIT 200','i',$target)->get_result()->fetch_all(MYSQLI_ASSOC);if($rows){cq('UPDATE chat_pesan SET dibaca_at=NOW() WHERE customer_id=? AND pengirim_role=? AND dibaca_at IS NULL AND id<=?','isi',$target,$other,(int)$rows[0]['id']);}echo json_encode(array_reverse($rows),JSON_INVALID_UTF8_SUBSTITUTE);}
