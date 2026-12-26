-- Jalankan satu kali pada database GameRent yang digunakan.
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
