-- Instalasi GameRent V10. Pilih database KOSONG terlebih dahulu.
SET NAMES utf8mb4;
SET time_zone = '+07:00';
CREATE TABLE `barang` (
  `id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_per_jam` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_per_hari` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','nonaktif') NOT NULL DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `biaya_jam` decimal(12,2) DEFAULT NULL,
  `biaya_hari` decimal(12,2) DEFAULT NULL,
  `markup` decimal(5,2) NOT NULL DEFAULT 80.00,
  `spesifikasi` text DEFAULT NULL,
  `game_library` text DEFAULT NULL,
  `kelengkapan` text DEFAULT NULL,
  `controller_id` int(11) DEFAULT NULL,
  `game_rekomendasi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chat_pesan` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `pengirim_id` int(11) NOT NULL,
  `pengirim_role` enum('admin','customer') NOT NULL,
  `pesan` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `dibaca_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `detail_pengembalian` (
  `id` int(11) NOT NULL,
  `pengembalian_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `jumlah_kembali` int(11) NOT NULL,
  `kondisi_barang` enum('baik','rusak_ringan','rusak_berat','hilang') NOT NULL DEFAULT 'baik',
  `denda` decimal(12,2) NOT NULL DEFAULT 0.00,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detail_penyewaan` (
  `id` int(11) NOT NULL,
  `penyewaan_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gr_favorit` (
  `user_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gr_ulasan` (
  `user_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `komentar` varchar(500) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `penyewaan_id` int(11) NOT NULL,
  `reference_id` varchar(100) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `metode_pembayaran` varchar(50) DEFAULT NULL,
  `channel_pembayaran` varchar(100) DEFAULT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('pending','berhasil','gagal','expired','refund') NOT NULL DEFAULT 'pending',
  `payment_url` text DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `uploaded_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pengembalian` (
  `id` int(11) NOT NULL,
  `penyewaan_id` int(11) NOT NULL,
  `tanggal_kembali` datetime NOT NULL,
  `total_denda` decimal(12,2) NOT NULL DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penyewaan` (
  `id` int(11) NOT NULL,
  `kode_sewa` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `mulai_sewa` datetime NOT NULL,
  `selesai_sewa` datetime NOT NULL,
  `jenis_durasi` enum('jam','hari') NOT NULL,
  `total_harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_denda` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('menunggu_pembayaran','diproses','sedang_disewa','selesai','dibatalkan','expired') NOT NULL DEFAULT 'menunggu_pembayaran',
  `batas_pembayaran` datetime DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `disembunyikan_customer` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `barang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_barang_kategori` (`kategori_id`),
  ADD KEY `idx_barang_status` (`status`),
  ADD KEY `idx_barang_nama` (`nama_barang`);

ALTER TABLE `chat_pesan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat` (`customer_id`,`id`),
  ADD KEY `idx_unread` (`customer_id`,`pengirim_role`,`dibaca_at`),
  ADD KEY `pengirim_id` (`pengirim_id`);

ALTER TABLE `detail_pengembalian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_detail_pengembalian` (`pengembalian_id`),
  ADD KEY `idx_detail_pengembalian_barang` (`barang_id`);

ALTER TABLE `detail_penyewaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_detail_penyewaan` (`penyewaan_id`),
  ADD KEY `idx_detail_barang` (`barang_id`);

ALTER TABLE `gr_favorit`
  ADD PRIMARY KEY (`user_id`,`barang_id`),
  ADD KEY `barang_id` (`barang_id`);

ALTER TABLE `gr_ulasan`
  ADD PRIMARY KEY (`user_id`,`barang_id`),
  ADD KEY `barang_id` (`barang_id`);

ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_id` (`reference_id`),
  ADD KEY `idx_pembayaran_penyewaan` (`penyewaan_id`),
  ADD KEY `idx_pembayaran_status` (`status_pembayaran`),
  ADD KEY `idx_pembayaran_transaction` (`transaction_id`);

ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `penyewaan_id` (`penyewaan_id`),
  ADD KEY `idx_pengembalian_tanggal` (`tanggal_kembali`);

ALTER TABLE `penyewaan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_sewa` (`kode_sewa`),
  ADD KEY `idx_penyewaan_user` (`user_id`),
  ADD KEY `idx_penyewaan_status` (`status`),
  ADD KEY `idx_penyewaan_periode` (`mulai_sewa`,`selesai_sewa`),
  ADD KEY `idx_penyewaan_batas` (`batas_pembayaran`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_telepon` (`no_telepon`),
  ADD UNIQUE KEY `unique_email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

ALTER TABLE `barang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `chat_pesan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `detail_pengembalian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `detail_penyewaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pengembalian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `penyewaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON UPDATE CASCADE;

ALTER TABLE `chat_pesan`
  ADD CONSTRAINT `chat_pesan_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `chat_pesan_ibfk_2` FOREIGN KEY (`pengirim_id`) REFERENCES `users` (`id`);

ALTER TABLE `detail_pengembalian`
  ADD CONSTRAINT `fk_detail_pengembalian` FOREIGN KEY (`pengembalian_id`) REFERENCES `pengembalian` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pengembalian_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON UPDATE CASCADE;

ALTER TABLE `detail_penyewaan`
  ADD CONSTRAINT `fk_detail_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_penyewaan` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `gr_favorit`
  ADD CONSTRAINT `gr_favorit_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gr_favorit_ibfk_2` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE;

ALTER TABLE `gr_ulasan`
  ADD CONSTRAINT `gr_ulasan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gr_ulasan_ibfk_2` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE;

ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_penyewaan` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`) ON UPDATE CASCADE;

ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_penyewaan` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`) ON UPDATE CASCADE;

ALTER TABLE `penyewaan`
  ADD CONSTRAINT `fk_penyewaan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;


INSERT INTO kategori (id,nama_kategori,deskripsi) VALUES (1,'Konsol','Konsol game'),(2,'Controller','Pengendali'),(3,'Monitor','Layar'),(4,'Aksesoris','Perangkat tambahan');
INSERT INTO barang (id,kategori_id,nama_barang,deskripsi,harga_per_jam,harga_per_hari,stok,gambar,status) VALUES
(1,1,'PlayStation 5','Paket konsol PS5 dengan satu DualSense.',15000,165000,5,'ps5.jpg','tersedia'),
(2,1,'PlayStation 4 Slim','Paket konsol PS4 dengan satu DualShock 4.',10000,110000,5,'ps4.jpg','tersedia'),
(10,1,'PlayStation 3','Paket konsol PS3 dengan satu DualShock 3.',5000,55000,5,'7416c60fe47bb62dee0a9d358e330228.jpg','tersedia'),
(4,2,'Controller DualShock 3','Controller untuk PlayStation 3.',2000,10000,5,'dualshock3.jpg','tersedia'),
(6,2,'Controller DualSense','Controller untuk PlayStation 5.',5000,50000,10,'controller.jpg','tersedia'),
(7,3,'Monitor Gaming 24 Inch','Monitor gaming 24 inci.',10000,200000,4,'monitor.jpg','tersedia'),
(8,4,'Headset Gaming','Headset untuk bermain game.',3000,25000,3,'headset.jpg','tersedia'),
(9,4,'Gaming Keyboard','Keyboard untuk bermain game.',4000,25000,3,'keyboard.jpg','tersedia');
UPDATE barang SET controller_id=6 WHERE id=1;
UPDATE barang SET controller_id=4 WHERE id=10;

CREATE TABLE IF NOT EXISTS gr_account_security (
    user_id INT NOT NULL PRIMARY KEY,
    generation BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reset_hash CHAR(64) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    CONSTRAINT gr_security_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS gr_recovery_limits (
    scope_key CHAR(64) NOT NULL PRIMARY KEY,
    bucket BIGINT UNSIGNED NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS gr_admin_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    target_id INT NOT NULL,
    action VARCHAR(40) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY gr_activity_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Struk simulasi tanpa data pengguna
CREATE TABLE IF NOT EXISTS gr_sim_receipts (
 rental_id BIGINT PRIMARY KEY, owner_id BIGINT NOT NULL, ref VARCHAR(32) UNIQUE NOT NULL,
 snapshot LONGTEXT NOT NULL, state TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
 INDEX(owner_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gr_fines (
 rental_id BIGINT PRIMARY KEY,
 owner_id BIGINT NOT NULL,
 due_at DATETIME NOT NULL,
 returned_at DATETIME NOT NULL,
 late_fee BIGINT UNSIGNED NOT NULL,
 other_fee BIGINT UNSIGNED NOT NULL,
 demo TINYINT NOT NULL,
 state ENUM('open','review','rejected','paid') NOT NULL DEFAULT 'open',
 method VARCHAR(64) NULL,
 proof MEDIUMBLOB NULL,
 ref VARCHAR(32) UNIQUE,
 submitted DATETIME NULL,
 reviewer BIGINT NULL,
 reviewed DATETIME NULL,
 reason VARCHAR(255) NULL,
 revision INT NOT NULL DEFAULT 0,
 INDEX(owner_id,state), INDEX(state,submitted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
