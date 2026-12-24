<?php
require_once __DIR__.'/payment_common.php';
function ipcfg(){
    $file=__DIR__.'/ipaymu_config.php';
    return is_file($file) ? require $file : ['enabled'=>false];
}
// Cek konfigurasi lokal sebelum membuat baris pending. Persetujuan domain tetap di iPaymu.
function gr_checkout_ready(array $config): bool {
    $site = (string)($config['base_url'] ?? '');
    $notify = (string)($config['notify_base_url'] ?? $site);
    return gr_valid_payment_base($site) && gr_valid_payment_base($notify)
        && !empty($config['enabled']) && ctype_digit((string)($config['va'] ?? ''))
        && trim((string)($config['api_key'] ?? '')) !== ''
        && !str_starts_with((string)$config['api_key'], 'ISI_');
}
function gr_valid_payment_base(string $base): bool {
    $url = rtrim($base, '/');
    $host = strtolower(rtrim((string)parse_url($url, PHP_URL_HOST), '.'));
    return filter_var($url, FILTER_VALIDATE_URL)
        && parse_url($url, PHP_URL_SCHEME) === 'https'
        && !array_intersect(['user','pass','query','fragment'], array_keys(parse_url($url)))
        && str_contains($host, '.') && !str_ends_with($host, '.localhost')
        && !str_ends_with($host, '.local') && !str_ends_with($host, '.trycloudflare.com')
        && !filter_var(trim($host, '[]'), FILTER_VALIDATE_IP);
}
// Hanya label yang ditentukan di sini boleh masuk log, tanpa isi respons.
function gr_ip_reason(array $reply): string {
    $parts = [];
    foreach (['Message','message','Errors','errors','Error','error','Data','data'] as $field) {
        if (isset($reply[$field])) {
            $parts[] = (string)json_encode($reply[$field], JSON_INVALID_UTF8_SUBSTITUTE);
        }
    }
    $text = strtolower(implode(' ', $parts));
    $tags = [];
    foreach (['product','qty','price','amount','description','returnUrl','cancelUrl',
              'notifyUrl','referenceId','buyerName','buyerEmail','buyerPhone','expired',
              'feeDirection','domain','whitelist','signature','timestamp','merchant',
              'required','invalid','minimum','maximum','duplicate','blocked','sandbox',
              'unauthorized','url','email','phone','wajib','tidak valid','terdaftar'] as $label) {
        if (str_contains($text, strtolower($label))) $tags[] = $label;
    }
    return $tags ? implode(',', $tags) : 'tidak_dikenali';
}

function gr_ip_body(array $c, int $id, string $kode, int $amount, string $ref): array {
    $base = rtrim($c['base_url'], '/');
    $back = $base.'/customer/pembayaran.php?id='.$id;
    return [
        'product'=>['GameRent '.$kode], 'qty'=>['1'], 'price'=>[(string)$amount],
        'description'=>['Sewa gaming - simulasi'], 'returnUrl'=>$back, 'cancelUrl'=>$back,
        'notifyUrl'=>rtrim($c['notify_base_url'] ?? $base, '/').'/ipaymu_callback.php',
        'referenceId'=>$ref, 'expired'=>1, 'feeDirection'=>'BUYER'
    ];
}

function ipapi($endpoint,$body){
 $c=ipcfg(); if(!$c['enabled'] || !ctype_digit($c['va']) || strpos($c['api_key'],'ISI_')===0) throw new RuntimeException('Konfigurasi iPaymu belum lengkap.');
 $json=json_encode($body,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
 $sig=hash_hmac('sha256','POST:'.$c['va'].':'.hash('sha256',$json).':'.$c['api_key'],$c['api_key']);
 $h=curl_init('https://sandbox.ipaymu.com/api/v2/'.$endpoint);
 curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Content-Type: application/json','va: '.$c['va'],'signature: '.$sig,'timestamp: '.date('YmdHis')]]);
 $raw=curl_exec($h);$code=curl_getinfo($h,CURLINFO_HTTP_CODE);$errno=curl_errno($h);curl_close($h);
 $a = is_string($raw) ? json_decode($raw,true) : null;
 if ($code !== 200 || (int)($a['Status'] ?? 0) !== 200 || !is_array($a['Data'] ?? null)) {
     $hint = $errno ? 'koneksi' : (is_array($a) ? gr_ip_reason($a) : 'respons_bukan_json');
     $op = in_array($endpoint, ['payment','balance','transaction'], true) ? $endpoint : 'lain';
     error_log(sprintf('GameRent iPaymu API: HTTP %d; cURL errno %d; API Status %d; operasi=%s; petunjuk=%s',
         $code, $errno, (int)($a['Status'] ?? 0), $op, $hint));
     throw new RuntimeException('API iPaymu gagal. Hubungi admin untuk pengecekan.');
 }
 return $a['Data'];
}
function ipactive($p){return ($p['metode_pembayaran']??'')==='iPaymu Sandbox' && ($p['status_pembayaran']??'')==='pending';}
function ipurl($url){return is_string($url)&&parse_url($url,PHP_URL_SCHEME)==='https'&&parse_url($url,PHP_URL_HOST)==='sandbox.ipaymu.com';}
