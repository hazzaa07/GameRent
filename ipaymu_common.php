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
function ipapi($endpoint,$body){
 $c=ipcfg(); if(!$c['enabled'] || !ctype_digit($c['va']) || strpos($c['api_key'],'ISI_')===0) throw new RuntimeException('Konfigurasi iPaymu belum lengkap.');
 $json=json_encode($body,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
 $sig=hash_hmac('sha256','POST:'.$c['va'].':'.hash('sha256',$json).':'.$c['api_key'],$c['api_key']);
 $h=curl_init('https://sandbox.ipaymu.com/api/v2/'.$endpoint);
 curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Content-Type: application/json','va: '.$c['va'],'signature: '.$sig,'timestamp: '.date('YmdHis')]]);
 $raw=curl_exec($h);$code=curl_getinfo($h,CURLINFO_HTTP_CODE);$errno=curl_errno($h);curl_close($h);
 $a=json_decode((string)$raw,true);if($code!==200 || (int)($a['Status']??0)!==200 || !is_array($a['Data']??null)) { error_log('GameRent iPaymu API: HTTP '.$code.'; cURL errno '.$errno.'; API Status '.(int)($a['Status']??0)); throw new RuntimeException('API iPaymu gagal. Hubungi admin untuk pengecekan.'); }return $a['Data'];
}
function ipactive($p){return ($p['metode_pembayaran']??'')==='iPaymu Sandbox' && ($p['status_pembayaran']??'')==='pending';}
function ipurl($url){return is_string($url)&&parse_url($url,PHP_URL_SCHEME)==='https'&&parse_url($url,PHP_URL_HOST)==='sandbox.ipaymu.com';}
