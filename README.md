# GameRent

Aplikasi penyewaan perangkat gaming berbasis PHP dan MariaDB. Paket demonstrasi ini menyediakan katalog delapan perangkat, pemesanan, riwayat penyewaan serta panel pengelolaan untuk admin.

## Menjalankan demo di Windows

1. Siapkan XAMPP dengan PHP, MariaDB dan Apache. Aktifkan Apache dan MySQL. Pengujian paket menggunakan PHP 8.4 dan MariaDB 11.8. Gunakan mysqli dengan mysqlnd, mbstring, ctype dan fileinfo. Integrasi layanan luar memerlukan cURL dan OpenSSL.
2. Gunakan direktori baru bernama `gamerent` di dalam `htdocs`. Jangan menimpa instalasi aktif. Jika nama folder berbeda, sesuaikan kedua jalur ErrorDocument di `.htaccess`.
3. Di phpMyAdmin, buat database kosong `gamerent_demo` dengan kolasi utf8mb4_unicode_ci. Jika sudah ada, gunakan nama baru dan sesuaikan konfigurasi.
4. Klik dua kali `database/BUAT_AKUN.cmd` atau jalankan `php database/siapkan.php` di terminal dari folder proyek. Simpan dua password acak dari terminal secara privat. Skrip tidak mengakses jaringan dan tidak menimpa file yang sudah ada.
5. Pilih database baru di phpMyAdmin dan impor **hanya** `database/instalasi_privat.sql`. File ini sudah memuat seluruh skema 16 tabel, katalog dan dua akun. Hapus SQL privat dari direktori web setelah impor. File sumber `database_demo.sql` hanya berisi skema dan katalog.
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

## Simulasi QR dan verifikasi admin

Mode demo tersedia di [GameRent](https://gamerent.diansrirahayu.my.id/) dan XAMPP lokal. Salin `ipaymu_config.php.example` menjadi `ipaymu_config.php` dan biarkan `enabled` bernilai `false`. Simulasi memerlukan `demo_mode` aktif dan nama host yang cocok dengan `app_config.php`. Gunakan data uji.

1. Customer membuat pesanan dan memilih simulasi QR di halaman pembayaran. QR berisi ringkasan pesanan untuk latihan. Tidak ada transfer uang.
2. Setelah bukti dikirim, status simulasi menunggu verifikasi. Buka **Data Pembayaran** sebagai admin dan periksa struk sebelum menyetujui.
3. Di **Data Penyewaan**, admin memilih **Serahkan barang (demo)** saat penyerahan. Status kemudian menjadi **Sedang disewa**. Catat pengembalian untuk menyelesaikan simulasi.
4. Customer dapat membuka riwayat struk dan mencetaknya sebagai PDF. Notifikasi ditujukan ke email customer jika SMTP dikonfigurasi dan alamat penerima aktif.

Untuk instalasi lama, pastikan tabel `gr_sim_receipts` sudah ada. Jika belum, jalankan blok CREATE TABLE untuk tabel tersebut dari `database/database_demo.sql`. Impor `database/tambah_denda.sql` untuk menambahkan `gr_fines` tanpa menimpa data lama. Lewati impor jika tabel sudah tersedia. Jangan impor ulang seluruh database. Tabel ini terpisah dari pembayaran asli. Simulasi lokal tidak membuktikan keberhasilan transaksi iPaymu maupun callback.

## Pembayaran denda dan laporan

1. Saat admin menerima pengembalian, setiap jam keterlambatan yang sudah dimulai dikenai Rp10.000. Untuk sewa reguler, admin dapat mencatat biaya kerusakan atau kehilangan. Riwayat lama tidak ditagih ulang.
2. Customer membuka **Penyewaan Saya → Selesai → Bayar denda**. Di situs demo, pilih **Tunai** atau **QR Simulasi**. QR memuat kode sewa dan nominal tanpa transfer dana. Tekan tombol pengajuan untuk mengirim bukti ke admin.
3. Di **Data Penyewaan → Verifikasi denda**, admin memeriksa bukti. Jika ditolak, penyewa dapat membaca alasan dan mengajukan ulang. Setelah disetujui, penyewa bisa mencetak struk. SMTP melewati alamat contoh di example.com.
4. **Laporan Transaksi** dan **Analitik Pendapatan** mencatat denda lunas menurut waktu persetujuan admin (WIB). Denda simulasi ditampilkan terpisah. Gunakan CSV denda untuk melihat rincian atau Excel untuk ringkasan. Denda QR dan denda dari sewa simulasi tidak masuk total penerimaan reguler.

## Batas penggunaan

- Data produk dan tarif ditujukan untuk demo. Tidak ada data pelanggan, bukti pembayaran atau transaksi asli dalam skema.
- SMTP dan iPaymu dinonaktifkan pada konfigurasi awal. Nomor rekening kosong. Jangan melakukan pembayaran riil. Uji layanan tersebut secara terpisah setelah konfigurasi tersedia.
- Simpan rahasia hanya pada konfigurasi lokal yang diabaikan Git. Jangan tambahkan ekspor database, file bukti, log, password atau tangkapan layar kredensial.
- Gunakan paket hosting terpisah untuk demo di domain. Jangan menaruh direktori Git, SQL, atau skrip pembuat akun di folder publik server. Pastikan HTTPS aktif.
- PHPMailer disertakan bersama lisensinya di `PHPMailer/LICENSE`.

## Konfigurasi situs demo

- Untuk XAMPP, gunakan folder langsung di bawah `htdocs`. Tautan email mengikuti nama folder lokal.
- Untuk hosting di root domain, gunakan `app_config.php` dan ubah kedua jalur ErrorDocument di `.htaccess` menjadi `/halaman_error.php?kode=403` dan `/halaman_error.php?kode=404`. Simpan konfigurasi server secara privat.
- Periksa `proof_dir` sebelum memperbarui instalasi lama. Gunakan nama direktori bukti yang sudah ada di luar folder publik agar bukti lama tetap terbaca.
