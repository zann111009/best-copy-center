-- ============================================================
--  BEST COPY CENTER - TEFA MPLB SMKN 1 CIAMIS
--  Database Schema + Data Awal
--  MySQL / MariaDB (XAMPP)
--  Import melalui phpMyAdmin atau:
--  mysql -u root -p < best_copy_center.sql
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `best_copy_center`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `best_copy_center`;

DROP TABLE IF EXISTS `stock_movements`;
DROP TABLE IF EXISTS `transaction_details`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `remember_tokens`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ------------------------------------------------------------
-- 1. USERS
-- ------------------------------------------------------------
CREATE TABLE `users` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `username`   VARCHAR(50)  NOT NULL,
    `password`   VARCHAR(255) NOT NULL,
    `role`       ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. CATEGORIES
-- ------------------------------------------------------------
CREATE TABLE `categories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(60) NOT NULL,
    `description` VARCHAR(500) NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. PRODUCTS
-- ------------------------------------------------------------
CREATE TABLE `products` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `description` TEXT NULL,
    `price`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `min_price`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `max_price`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `stock`       INT NOT NULL DEFAULT 0,
    `image`       VARCHAR(255) NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_category` (`category_id`),
    KEY `idx_products_status` (`status`),
    KEY `idx_products_name` (`name`),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. TRANSACTIONS
-- ------------------------------------------------------------
CREATE TABLE `transactions` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invoice_number`  VARCHAR(40) NOT NULL,
    `user_id`         INT UNSIGNED NOT NULL,
    `customer_name`   VARCHAR(100) NULL,
    `total_amount`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `paid_amount`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `change_amount`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_method`  VARCHAR(20) NOT NULL DEFAULT 'Tunai',
    `status`          ENUM('selesai','piutang','dibatalkan') NOT NULL DEFAULT 'selesai',
    `idempotency_key` VARCHAR(80) NULL,
    `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transactions_invoice` (`invoice_number`),
    UNIQUE KEY `uq_transactions_idempotency` (`idempotency_key`),
    KEY `idx_transactions_user` (`user_id`),
    KEY `idx_transactions_status` (`status`),
    KEY `idx_transactions_created` (`created_at`),
    CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. TRANSACTION DETAILS
-- ------------------------------------------------------------
CREATE TABLE `transaction_details` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `transaction_id` INT UNSIGNED NOT NULL,
    `product_id`     INT UNSIGNED NULL,
    `product_name`   VARCHAR(120) NOT NULL,
    `category_name`  VARCHAR(60) NULL,
    `price`          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `quantity`       INT NOT NULL DEFAULT 1,
    `subtotal`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (`id`),
    KEY `idx_details_transaction` (`transaction_id`),
    KEY `idx_details_product` (`product_id`),
    KEY `idx_details_name` (`product_name`),
    CONSTRAINT `fk_details_transaction` FOREIGN KEY (`transaction_id`)
        REFERENCES `transactions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_details_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. STOCK MOVEMENTS
-- ------------------------------------------------------------
CREATE TABLE `stock_movements` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id`    INT UNSIGNED NULL,
    `user_id`       INT UNSIGNED NULL,
    `movement_type` ENUM('in','out','adjustment') NOT NULL,
    `quantity`      INT NOT NULL,
    `description`   VARCHAR(255) NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_movements_product` (`product_id`),
    KEY `idx_movements_user` (`user_id`),
    KEY `idx_movements_created` (`created_at`),
    CONSTRAINT `fk_movements_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_movements_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. REMEMBER ME TOKENS
-- ------------------------------------------------------------
CREATE TABLE `remember_tokens` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `selector`   CHAR(18) NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_remember_selector` (`selector`),
    KEY `idx_remember_user` (`user_id`),
    KEY `idx_remember_expires` (`expires_at`),
    CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  DATA AWAL
-- ============================================================

-- Akun demo:
-- admin / admin123
-- kasir / kasir123
INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `is_active`, `created_at`) VALUES
(1, 'Administrator TEFA', 'admin', '$2y$12$RT.7./ljhIWa/MIacBNVZ.xp.q3NKLqDqSGe3.mPUlSe2xSV13A5u', 'admin', 1, '2026-11-30 08:00:00'),
(2, 'Kasir TEFA', 'kasir', '$2y$12$XdosKMvKi6Hg6kkPOGoLOOtzVVeLYFzTkAcohd.410uizBnCxV8Te', 'kasir', 1, '2026-11-30 08:00:00');

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Barang', 'Produk fisik seperti alat tulis, kertas, dan perlengkapan sekolah.', '2026-11-30 08:00:00'),
(2, 'Jasa', 'Layanan cetak, fotokopi, laminating, jilid, dan layanan percetakan lainnya.', '2026-11-30 08:00:00'),
(3, 'Dessert', 'Makanan dan minuman ringan yang dijual di Best Copy Center.', '2026-11-30 08:00:00');

INSERT INTO `products`
(`id`, `category_id`, `name`, `description`, `price`, `min_price`, `max_price`, `stock`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Buku Big Boss Campus', 'Buku tulis 100 lembar dengan sampul motif campus, cocok untuk kebutuhan sekolah.', 3000.00, 0.00, 0.00, 20, 'images/products/buku-big-boss.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(2, 1, 'Pulpen Joyko', 'Pulpen tinta hitam 0.5 mm, nyaman digunakan untuk menulis sehari-hari.', 2000.00, 0.00, 0.00, 20, 'images/products/pulpen-joyko.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(3, 1, 'Pensil 2B', 'Pensil grafit 2B untuk menulis dan menggambar, dijual per batang.', 1000.00, 0.00, 0.00, 20, 'images/products/pensil-2b.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(4, 1, 'Penghapus Faber Castell', 'Penghapus karet berkualitas, bersih tanpa meninggalkan bekas.', 2000.00, 0.00, 0.00, 20, 'images/products/penghapus-faber.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(5, 2, 'Print Full Warna', 'Cetak dokumen full color per lembar. Kualitas tajam dan warna cerah.', 2000.00, 0.00, 0.00, 20, 'images/products/print-full-warna.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(6, 1, 'Kertas A4', 'Kertas HVS A4 80 gram, dijual per rim untuk kebutuhan cetak dan fotokopi.', 1000.00, 0.00, 0.00, 20, 'images/products/kertas-a4.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(7, 2, 'Laminating', 'Layanan laminating dokumen. Harga menyesuaikan ukuran dokumen (A4 - A3).', 3500.00, 3500.00, 5000.00, 20, 'images/products/laminating.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(8, 1, 'Penggaris', 'Penggaris plastik 30 cm dengan skala sentimeter dan inci.', 5000.00, 0.00, 0.00, 20, 'images/products/penggaris.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(9, 2, 'Print Hitam Putih', 'Cetak dokumen hitam putih per lembar, hemat dan cepat.', 500.00, 0.00, 0.00, 20, 'images/products/print-hitam-putih.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(10, 3, 'Donat Meses', 'Donat empuk dengan topping meses cokelat, dibuat fresh setiap hari.', 5000.00, 0.00, 0.00, 20, 'images/products/donat-meses.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(11, 1, 'Map Plastik', 'Map plastik bening untuk menyimpan dokumen agar tetap rapi.', 1500.00, 0.00, 0.00, 20, 'images/products/map-plastik.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00'),
(12, 2, 'Jilid Makalah', 'Layanan jilid makalah dengan cover plastik. Harga sesuai jumlah halaman.', 5000.00, 5000.00, 10000.00, 20, 'images/products/jilid-makalah.png', 'active', '2026-11-30 08:00:00', '2026-11-30 08:00:00');

-- Transaksi demo (total Rp 16.000, 9 transaksi, sesuai referensi desain)
INSERT INTO `transactions`
(`id`, `invoice_number`, `user_id`, `customer_name`, `total_amount`, `paid_amount`, `change_amount`, `payment_method`, `status`, `idempotency_key`, `created_at`) VALUES
(1, 'BCC-20261203-0001', 2, NULL, 2000.00, 2000.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-03 10:15:00'),
(2, 'BCC-20261203-0002', 2, NULL, 2500.00, 5000.00, 2500.00, 'Tunai', 'selesai', NULL, '2026-12-03 10:22:00'),
(3, 'BCC-20261202-0001', 2, NULL, 2000.00, 2000.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 09:10:00'),
(4, 'BCC-20261202-0002', 2, NULL, 1000.00, 1000.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 09:45:00'),
(5, 'BCC-20261202-0003', 2, NULL, 1000.00, 1000.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 10:15:00'),
(6, 'BCC-20261202-0004', 2, NULL, 2500.00, 2500.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 11:02:00'),
(7, 'BCC-20261202-0005', 2, NULL, 2000.00, 2000.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 13:30:00'),
(8, 'BCC-20261202-0006', 2, NULL, 1500.00, 1500.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-02 14:12:00'),
(9, 'BCC-20261201-0001', 2, NULL, 1500.00, 1500.00, 0.00, 'Tunai', 'selesai', NULL, '2026-12-01 15:40:00');

INSERT INTO `transaction_details`
(`id`, `transaction_id`, `product_id`, `product_name`, `category_name`, `price`, `quantity`, `subtotal`) VALUES
(1, 1, 5, 'Print Full Warna', 'Jasa', 2000.00, 1, 2000.00),
(2, 2, 7, 'Laminating', 'Jasa', 2500.00, 1, 2500.00),
(3, 3, 5, 'Print Full Warna', 'Jasa', 2000.00, 1, 2000.00),
(4, 4, 9, 'Print Hitam Putih', 'Jasa', 500.00, 2, 1000.00),
(5, 5, 9, 'Print Hitam Putih', 'Jasa', 500.00, 2, 1000.00),
(6, 6, 7, 'Laminating', 'Jasa', 2500.00, 1, 2500.00),
(7, 7, 5, 'Print Full Warna', 'Jasa', 2000.00, 1, 2000.00),
(8, 8, 9, 'Print Hitam Putih', 'Jasa', 500.00, 3, 1500.00),
(9, 9, 9, 'Print Hitam Putih', 'Jasa', 500.00, 3, 1500.00);

-- Pergerakan stok awal
INSERT INTO `stock_movements` (`product_id`, `user_id`, `movement_type`, `quantity`, `description`, `created_at`) VALUES
(1, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(2, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(3, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(4, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(5, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(6, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(7, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(8, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(9, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(10, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(11, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00'),
(12, 1, 'in', 20, 'Stok awal produk (data demo)', '2026-11-30 08:00:00');

-- Menyesuaikan AUTO_INCREMENT setelah data eksplisit
ALTER TABLE `users` AUTO_INCREMENT = 3;
ALTER TABLE `categories` AUTO_INCREMENT = 4;
ALTER TABLE `products` AUTO_INCREMENT = 13;
ALTER TABLE `transactions` AUTO_INCREMENT = 10;
ALTER TABLE `transaction_details` AUTO_INCREMENT = 10;
ALTER TABLE `stock_movements` AUTO_INCREMENT = 13;

-- ============================================================
--  SELESAI
-- ============================================================
