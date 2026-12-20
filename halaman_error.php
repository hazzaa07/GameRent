<?php
$code = (int)($_SERVER['REDIRECT_STATUS'] ?? $_GET['kode'] ?? 404) === 403 ? 403 : 404;
http_response_code($code);
header('Cache-Control: no-store');
$title = $code === 403 ? 'Akses terbatas' : 'Halaman tidak ditemukan';
$home = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/').'/index.php';
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $code ?> · <?= $title ?> | GameRent</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:20px;background:radial-gradient(ellipse at top,#183b2c,transparent 60%),#091510;color:#f4fff9;font:16px/1.55 "Segoe UI",Arial,sans-serif}
main{width:min(100%,490px);padding:clamp(24px,5vw,48px);border:1px solid #335744;border-radius:24px;background:#12271f;text-align:center}
strong{font-size:21px;font-style:italic}span,b{color:#62ecaa}b{display:block;margin:28px 0 12px;line-height:1;font-size:clamp(64px,16vw,100px);letter-spacing:-.05em}h1{font-size:clamp(22px,5vw,28px);margin:0}p{color:#bdd4c7;margin:12px 0 28px}a{display:inline-block;background:#62ecaa;color:#09281a;font-weight:700;border-radius:12px;padding:12px 24px;text-decoration:none}
</style></head><body><main><strong>Game<span>Rent.</span></strong>
<b><?= $code ?></b><h1><?= $title ?></h1>
<p><?= $code===403 ? 'Kamu tidak punya izin untuk membuka halaman ini. Hubungi admin jika kamu perlu akses.' : 'Periksa kembali alamatnya atau buka beranda untuk melanjutkan.' ?></p>
<a href="<?= htmlspecialchars($home,ENT_QUOTES,'UTF-8') ?>">Kembali ke beranda</a></main></body></html>
