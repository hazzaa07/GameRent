<?php
// Konfigurasi publik untuk demonstrasi. Jangan simpan kredensial di sini.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
    && preg_match('~^(localhost|127[.]0[.]0[.]1|\[::1\])(:[0-9]{1,5})?$~iD', $_SERVER['HTTP_HOST'] ?? '', $parts);
return [
    'base_url' => $local
        ? 'http://'.strtolower($parts[0]).'/'.rawurlencode(basename(__DIR__))
        : 'https://gamerent.diansrirahayu.my.id',
    'demo_mode' => true,
    'proof_dir' => $local ? 'gamerent_private_proofs' : 'gamerent_demo_private_proofs',
];
