<?php
require_once __DIR__ . '/auth.php';
gr_end_session();
header('Location: ' . gr_auth_url('login.php'));
exit;
