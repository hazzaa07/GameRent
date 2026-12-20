# GameRent

Aplikasi penyewaan perangkat gaming berbasis PHP dan MariaDB. Paket demonstrasi V10 ini menyediakan katalog delapan perangkat, pemesanan, riwayat penyewaan serta panel pengelolaan untuk admin.

## Menjalankan demo di Windows

1. Siapkan XAMPP dengan PHP, MariaDB dan Apache. Aktifkan Apache dan MySQL. Pengujian paket menggunakan PHP 8.4 dan MariaDB 11.8. Gunakan mysqli dengan mysqlnd, mbstring, ctype dan fileinfo. Integrasi layanan luar memerlukan cURL dan OpenSSL.
2. Gunakan direktori baru bernama `gamerent` di dalam `htdocs`. Jangan menimpa instalasi aktif. Jika nama folder berbeda, sesuaikan kedua jalur ErrorDocument di `.htaccess`.
3. Di phpMyAdmin, buat database kosong `gamerent_demo` dengan kolasi utf8mb4_unicode_ci. Jika sudah ada, gunakan nama baru dan sesuaikan konfigurasi.
4. Klik dua kali `database/BUAT_AKUN.cmd` atau jalankan `php database/siapkan.php` di terminal dari folder proyek. Simpan dua password acak dari terminal secara privat. Skrip tidak mengakses jaringan dan tidak menimpa file yang sudah ada.
5. Pilih database baru di phpMyAdmin dan impor **hanya** `database/instalasi_privat.sql`. File ini sudah memuat seluruh skema V10, katalog dan dua akun. Hapus SQL privat dari direktori web setelah impor. File sumber `database_demo.sql` hanya berisi skema dan katalog.
6. Pada folder utama, buat lima salinan konfigurasi dengan perintah CMD berikut. Jalankan hanya di salinan baru. Isi konfigurasi database sesuai akun lokal.

```bat
copy /-Y database.local.php.example database.local.php
copy /-Y smtp_config.php.example smtp_config.php
copy /-Y ipaymu_config.php.example ipaymu_config.php
copy /-Y lokasi_config.php.example lokasi_config.php
copy /-Y payment_destinations.php.example payment_destinations.php
```

7. Buka [halaman login lokal](http://localhost/gamerent/login.php). Gunakan akun admin dan customer pada dua profil browser berbeda.

## Uji demonstrasi

| Pemeriksaan | Hasil yang diharapkan |
| --- | --- |
| Login customer | Dashboard pelanggan tampil. Foto delapan produk termuat di katalog. |
| Login admin | Dashboard admin, data barang dan analitik dapat dibuka. |
| Akses lintas peran | Pengguna kembali ke dashboard sesuai perannya. |
| Penyewaan | Pilih waktu yang tersedia. Periksa jumlah dan total sebelum menyimpan. |
| Sesi | Setelah 30 menit tanpa aktivitas, permintaan halaman terproteksi meminta login lagi. |

## Batas penggunaan

- Data produk dan tarif ditujukan untuk demo. Tidak ada data pelanggan, bukti pembayaran atau transaksi asli dalam skema.
- SMTP dan iPaymu dinonaktifkan pada konfigurasi awal. Nomor rekening kosong. Jangan melakukan pembayaran riil. Uji layanan tersebut secara terpisah setelah konfigurasi tersedia.
- Simpan rahasia hanya pada konfigurasi lokal yang diabaikan Git. Jangan tambahkan ekspor database, file bukti, log, password atau tangkapan layar kredensial.
- Gunakan paket hosting terpisah untuk demo di domain. Jangan menaruh direktori Git, SQL, atau skrip pembuat akun di folder publik server. Pastikan HTTPS aktif.
- PHPMailer disertakan bersama lisensinya di `PHPMailer/LICENSE`.
