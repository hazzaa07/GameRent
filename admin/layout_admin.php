<?php
function gr_admin_head($title,$admin=true){echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</title><link rel="stylesheet" href="../assets/css/admin-dark.css?v=1"></head><body class="gr-admin">';require __DIR__.'/sidebar_admin.php';echo '<main class="gr-main"><header class="gr-heading"><small>GameRent / Administrator</small><h1>'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</h1></header>';}
function gr_admin_foot(){echo '</main></body></html>';}
function gr_admin_error($e){global $conn;$conn->rollback();http_response_code(400);gr_admin_head('Proses gagal');echo '<section>'.pe(gr_public_error($e)).'</section>';gr_admin_foot();exit;}
