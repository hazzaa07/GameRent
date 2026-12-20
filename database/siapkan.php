<?php
// Buat SQL instalasi di laptop, tanpa koneksi database atau internet.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
umask(0077);
$schema = file_get_contents(__DIR__.'/database_demo.sql');
if (!$schema) { fwrite(STDERR, "Skema database tidak terbaca.\n"); exit(1); }
$target = __DIR__.'/instalasi_privat.sql';
$akun = [];
foreach (['admin' => 'Admin Demo', 'customer' => 'Penyewa Demo'] as $role => $nama) {
    $email = $role.'@example.com';
    $telepon = $role === 'admin' ? '080000000001' : '080000000002';
    $password = bin2hex(random_bytes(12));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $schema .= "\nINSERT INTO users (nama,email,password,no_telepon,alamat,role,status) VALUES ('$nama','$email','$hash','$telepon','Alamat demo','$role','aktif');\n";
    $akun[] = "$role  $email  $password";
}
$file = @fopen($target,'xb');
if (!$file) {
    fwrite(STDERR, "File instalasi_privat.sql sudah ada atau folder tidak bisa ditulis. Tidak ada file yang ditimpa.\n");
    exit(1);
}
$ok = fwrite($file,$schema) === strlen($schema);
if (!fclose($file) || !$ok) { unlink($target); fwrite(STDERR, "Gagal menyimpan SQL.\n"); exit(1); }
echo "Berhasil. Simpan login ini di tempat aman sebelum menutup CMD.\n",implode("\n",$akun),"\nImpor hanya instalasi_privat.sql ke database baru yang kosong.\n";
