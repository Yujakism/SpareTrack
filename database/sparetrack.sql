-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 23 Nov 2026 pada 17.27
-- Versi server: 10.11.19-MariaDB
-- Versi PHP: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `sparetrack_db`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `proses_barang_keluar` (IN `p_kode` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `p_sku` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `p_jumlah` INT, IN `p_username` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci, IN `p_penerima` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, IN `p_keperluan` VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)   BEGIN
    DECLARE v_produk INT UNSIGNED DEFAULT NULL;
    DECLARE v_stok INT UNSIGNED DEFAULT NULL;
    DECLARE v_user INT UNSIGNED DEFAULT NULL;
    DECLARE v_harga DECIMAL(15,2) DEFAULT 0;
    DECLARE v_transaksi BIGINT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_jumlah IS NULL OR p_jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Jumlah harus lebih dari 0';
    END IF;

    IF p_penerima IS NULL
       OR CHAR_LENGTH(TRIM(p_penerima)) = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Penerima wajib diisi';
    END IF;

    IF p_keperluan IS NULL
       OR CHAR_LENGTH(TRIM(p_keperluan)) = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Keperluan wajib diisi';
    END IF;

    START TRANSACTION;

    SELECT id, COALESCE(purchase_price, 0)
    INTO v_produk, v_harga
    FROM products
    WHERE sku = p_sku
      AND is_active = 1
    LIMIT 1
    FOR UPDATE;

    IF v_produk IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Barang tidak ditemukan';
    END IF;

    SELECT quantity
    INTO v_stok
    FROM stock_balances
    WHERE product_id = v_produk
    FOR UPDATE;

    IF v_stok IS NULL OR v_stok < p_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok tidak mencukupi';
    END IF;

    SELECT id
    INTO v_user
    FROM users
    WHERE username = p_username
    LIMIT 1;

    IF v_user IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Petugas tidak ditemukan';
    END IF;

    UPDATE stock_balances
    SET quantity = quantity - p_jumlah
    WHERE product_id = v_produk
      AND quantity >= p_jumlah;

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Gagal mengurangi stok';
    END IF;

    INSERT INTO stock_transactions (
        transaction_code,
        type,
        user_id,
        recipient,
        notes
    )
    VALUES (
        p_kode,
        'OUT',
        v_user,
        TRIM(p_penerima),
        TRIM(p_keperluan)
    );

    SET v_transaksi = LAST_INSERT_ID();

    INSERT INTO stock_transaction_items (
        transaction_id,
        product_id,
        quantity,
        unit_price
    )
    VALUES (
        v_transaksi,
        v_produk,
        p_jumlah,
        v_harga
    );

    COMMIT;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Bearing', 'Komponen bantalan mesin', '2026-11-21 03:21:52'),
(2, 'Belt', 'Sabuk penggerak mesin', '2026-11-21 03:21:52'),
(3, 'Filter', 'Komponen penyaring', '2026-11-21 03:21:52'),
(4, 'Electrical', 'Komponen kelistrikan', '2026-11-21 03:21:52'),
(5, 'Fasteners', 'Baut, mur, dan pengikat', '2026-11-21 03:21:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `equipment_assets`
--

CREATE TABLE `equipment_assets` (
  `id` int(10) UNSIGNED NOT NULL,
  `asset_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `serial_number` varchar(100) DEFAULT NULL,
  `rack_location` varchar(100) DEFAULT NULL,
  `condition_status` enum('GOOD','NEEDS_REPAIR','BROKEN') NOT NULL DEFAULT 'GOOD',
  `availability_status` enum('AVAILABLE','BORROWED','UNAVAILABLE') NOT NULL DEFAULT 'AVAILABLE',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `equipment_loans`
--

CREATE TABLE `equipment_loans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `loan_code` varchar(50) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `borrower_name` varchar(150) NOT NULL,
  `loaned_by_user_id` int(10) UNSIGNED NOT NULL,
  `borrowed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `due_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `returned_to_user_id` int(10) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'pcs',
  `minimum_stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `purchase_price` decimal(15,2) DEFAULT NULL,
  `rack_location` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category_id`, `supplier_id`, `unit`, `minimum_stock`, `purchase_price`, `rack_location`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'SPR-001', 'Bearing 6204', 1, 2, 'pcs', 10, 38000.00, 'A-01', 'Bearing untuk komponen mesin', 1, '2026-11-21 04:43:35', '2026-11-21 04:43:35'),
(2, 'SPR-002', 'V-Belt A42', 2, 1, 'pcs', 5, 45000.00, 'A-02', 'Sabuk penggerak mesin', 1, '2026-11-21 04:43:35', '2026-11-21 04:43:35'),
(3, 'SPR-003', 'Sekring 10A', 4, 3, 'pcs', 20, 5000.00, 'B-01', 'Sekring pengaman listrik 10 ampere', 1, '2026-11-21 04:43:35', '2026-11-21 04:43:35'),
(4, 'SPR-004', 'Filter Oli Mesin', 3, 1, 'pcs', 10, 25000.00, 'B-02', 'Filter oli untuk mesin industri', 1, '2026-11-21 06:43:09', '2026-11-21 06:43:09'),
(5, 'SPR-005', 'Baut M10', 5, 1, 'pcs', 100, 2500.00, 'C-01', 'Baut ukuran M10', 1, '2026-11-21 06:43:09', '2026-11-21 06:43:09'),
(6, 'SPR-006', 'Bearing 6205', 1, 2, 'pcs', 15, 42000.00, 'A-03', 'Bearing untuk mesin industri', 1, '2026-11-21 06:43:09', '2026-11-21 06:43:09'),
(7, 'SPR-007', 'Filter Udara Kompresor', 3, 1, 'pcs', 8, 58000.00, 'B-03', 'Filter udara untuk kompresor', 1, '2026-11-21 06:45:06', '2026-11-21 06:45:06'),
(8, 'SPR-008', 'Relay 24V DC', 4, 3, 'pcs', 12, 27000.00, 'B-04', 'Relay listrik 24 volt DC', 1, '2026-11-21 06:45:06', '2026-11-21 06:45:06'),
(9, 'SPR-009', 'V-Belt B52', 2, 1, 'pcs', 6, 55000.00, 'A-04', 'Sabuk penggerak tipe B52', 1, '2026-11-21 06:45:06', '2026-11-21 06:45:06'),
(10, 'SPR-010', 'Mur M10', 5, 1, 'pcs', 100, 800.00, 'C-02', 'Mur pengikat ukuran M10', 1, '2026-11-21 06:45:06', '2026-11-21 06:45:06'),
(11, 'SPR-011', 'Filter Air', 3, 1, 'pcs', 510, 18000.00, 'B-06', '', 1, '2026-11-23 06:28:35', '2026-11-23 15:30:45'),
(12, 'SPR-012', 'Filter Solar', 3, 1, 'pcs', 20, 18000.00, 'C-06', '', 1, '2026-11-23 06:29:51', '2026-11-23 06:29:51'),
(13, 'SPR-013', 'Van Belt', 2, 2, 'pcs', 10, 20000.00, '', '', 0, '2026-11-23 07:55:28', '2026-11-23 07:55:34'),
(14, 'SPR-014', 'Filter Air', 3, 1, 'pcs', 5, 20000.00, 'B-05', '', 0, '2026-11-23 15:25:47', '2026-11-23 15:25:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `product_edit_logs`
--

CREATE TABLE `product_edit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `edited_by` bigint(20) UNSIGNED NOT NULL,
  `old_values` longtext NOT NULL,
  `new_values` longtext NOT NULL,
  `edited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `product_edit_logs`
--

INSERT INTO `product_edit_logs` (`id`, `product_id`, `edited_by`, `old_values`, `new_values`, `edited_at`) VALUES
(1, 11, 1, '{\"name\":\"Filter Solar\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":5,\"rack_location\":\"B-05\",\"description\":\"\"}', '{\"name\":\"Mur M10\",\"category_id\":5,\"supplier_id\":1,\"minimum_stock\":5,\"rack_location\":\"B-06\",\"description\":\"\"}', '2026-11-23 07:09:52'),
(2, 11, 1, '{\"name\":\"Mur M10\",\"category_id\":5,\"supplier_id\":1,\"minimum_stock\":5,\"rack_location\":\"B-06\",\"description\":\"\"}', '{\"name\":\"Filter Solar\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '2026-11-23 07:22:36'),
(3, 13, 1, '{\"sku\":\"SPR-013\",\"name\":\"Van Belt\",\"is_active\":1}', '{\"sku\":\"SPR-013\",\"name\":\"Van Belt\",\"is_active\":0}', '2026-11-23 07:55:34'),
(4, 11, 1, '{\"name\":\"Filter Solar\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '{\"name\":\"Filter Air\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '2026-11-23 15:24:50'),
(5, 14, 1, '{\"sku\":\"SPR-014\",\"name\":\"Filter Air\",\"is_active\":1}', '{\"sku\":\"SPR-014\",\"name\":\"Filter Air\",\"is_active\":0}', '2026-11-23 15:25:52'),
(6, 11, 1, '{\"name\":\"Filter Air\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '{\"name\":\"Filter Solar\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '2026-11-23 15:26:23'),
(7, 11, 1, '{\"name\":\"Filter Solar\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '{\"name\":\"Filter Air\",\"category_id\":3,\"supplier_id\":1,\"minimum_stock\":510,\"rack_location\":\"B-06\",\"description\":\"\"}', '2026-11-23 15:30:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock_balances`
--

CREATE TABLE `stock_balances` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `stock_balances`
--

INSERT INTO `stock_balances` (`product_id`, `quantity`, `updated_at`) VALUES
(1, 105, '2026-11-21 07:15:06'),
(2, 35, '2026-11-21 06:50:16'),
(3, 200, '2026-11-21 06:54:08'),
(4, 50, '2026-11-21 06:56:49'),
(5, 500, '2026-11-21 06:59:06'),
(6, 80, '2026-11-21 07:02:32'),
(7, 25, '2026-11-21 07:05:44'),
(8, 35, '2026-11-23 08:30:49'),
(9, 30, '2026-11-21 07:05:44'),
(10, 600, '2026-11-21 07:05:44'),
(11, 100, '2026-11-23 07:23:01'),
(12, 25, '2026-11-23 06:54:21'),
(13, 0, '2026-11-23 07:55:28'),
(14, 0, '2026-11-23 15:25:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_code` varchar(50) NOT NULL,
  `type` enum('IN','OUT') NOT NULL,
  `transaction_date` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(10) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED DEFAULT NULL,
  `recipient` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `stock_transactions`
--

INSERT INTO `stock_transactions` (`id`, `transaction_code`, `type`, `transaction_date`, `user_id`, `supplier_id`, `recipient`, `notes`, `created_at`) VALUES
(1, 'OPEN-001', 'IN', '2026-11-21 13:48:13', 1, NULL, NULL, 'Pencatatan stok awal gudang', '2026-11-21 06:48:13'),
(2, 'OPEN-002', 'IN', '2026-11-21 13:50:16', 1, NULL, NULL, 'Stok awal V-Belt A42', '2026-11-21 06:50:16'),
(3, 'OPEN-003', 'IN', '2026-11-21 13:54:08', 1, NULL, NULL, 'Stok awal Sekring 10A', '2026-11-21 06:54:08'),
(4, 'OPEN-004', 'IN', '2026-11-21 13:56:49', 1, NULL, NULL, 'Stok awal Filter Oli Mesin', '2026-11-21 06:56:49'),
(5, 'OPEN-005', 'IN', '2026-11-21 13:59:06', 1, NULL, NULL, 'Stok awal Baut M10', '2026-11-21 06:59:06'),
(6, 'OPEN-006', 'IN', '2026-11-21 14:02:32', 1, NULL, NULL, 'Stok awal Bearing 6205', '2026-11-21 07:02:32'),
(7, 'OPEN-007-010', 'IN', '2026-11-21 14:05:44', 1, NULL, NULL, 'Stok awal SPR-007 sampai SPR-010', '2026-11-21 07:05:44'),
(8, 'OUT-001', 'OUT', '2026-11-21 14:15:06', 1, NULL, 'Tim Maintenance', 'Penggunaan sparepart', '2026-11-21 07:15:06'),
(9, 'IN-20261123075421-E250290AE4', 'IN', '2026-11-23 13:54:21', 1, 1, NULL, 'Pembelian pada supplier', '2026-11-23 06:54:21'),
(10, 'IN-20261123082301-33661DFBE9', 'IN', '2026-11-23 14:23:01', 1, 1, NULL, NULL, '2026-11-23 07:23:01'),
(11, 'OUT-20261123093049-0170F44448B45236', 'OUT', '2026-11-23 15:30:49', 1, NULL, 'Yuzak Mahendra', 'Pembeli', '2026-11-23 08:30:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock_transaction_items`
--

CREATE TABLE `stock_transaction_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `stock_transaction_items`
--

INSERT INTO `stock_transaction_items` (`id`, `transaction_id`, `product_id`, `quantity`, `unit_price`) VALUES
(1, 1, 1, 120, 38000.00),
(2, 2, 2, 35, 45000.00),
(3, 3, 3, 200, 5000.00),
(4, 4, 4, 50, 25000.00),
(5, 5, 5, 500, 2500.00),
(6, 6, 6, 80, 42000.00),
(7, 7, 7, 25, 58000.00),
(8, 7, 8, 40, 27000.00),
(9, 7, 9, 30, 55000.00),
(10, 7, 10, 600, 800.00),
(14, 8, 1, 15, 38000.00),
(15, 9, 12, 25, 18000.00),
(16, 10, 11, 100, 18000.00),
(17, 11, 8, 5, 27000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`, `notes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'PT Sumber Teknik (Demo)', NULL, NULL, NULL, NULL, 'Supplier baut, mur, dan komponen mekanik', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09'),
(2, 'CV Bearing Jaya (Demo)', NULL, NULL, NULL, NULL, 'Pemasok bearing dan komponen mesin', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09'),
(3, 'PT Elektrik Prima (Demo)', NULL, NULL, NULL, NULL, 'Supplier komponen kelistrikan dan sekring', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09'),
(4, 'PT Sumber Teknik (Demo)', NULL, NULL, NULL, NULL, 'Supplier baut, mur, dan komponen mekanik', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09'),
(5, 'CV Bearing Jaya (Demo)', NULL, NULL, NULL, NULL, 'Pemasok bearing dan komponen mesin', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09'),
(6, 'PT Elektrik Prima (Demo)', NULL, NULL, NULL, NULL, 'Supplier komponen kelistrikan dan sekring', 1, '2026-11-21 04:41:09', '2026-11-21 04:41:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@sparetrack.local', '$2y$10$6ow8M4030r1lxj6m74Zdwe5As37h3StJZ5h5pGucseoFcdqvNCCCG', 'admin', '2026-11-21 03:31:14');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `equipment_assets`
--
ALTER TABLE `equipment_assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_equipment_asset_code` (`asset_code`),
  ADD UNIQUE KEY `uq_equipment_serial_number` (`serial_number`),
  ADD KEY `fk_equipment_category` (`category_id`);

--
-- Indeks untuk tabel `equipment_loans`
--
ALTER TABLE `equipment_loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_equipment_loan_code` (`loan_code`),
  ADD KEY `idx_loans_equipment_returned` (`equipment_id`,`returned_at`),
  ADD KEY `fk_loans_issuer` (`loaned_by_user_id`),
  ADD KEY `fk_loans_receiver` (`returned_to_user_id`);

--
-- Indeks untuk tabel `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_sku` (`sku`),
  ADD KEY `idx_products_name` (`name`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_supplier` (`supplier_id`);

--
-- Indeks untuk tabel `product_edit_logs`
--
ALTER TABLE `product_edit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_edited_by` (`edited_by`),
  ADD KEY `idx_edited_at` (`edited_at`);

--
-- Indeks untuk tabel `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD PRIMARY KEY (`product_id`);

--
-- Indeks untuk tabel `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_stock_transactions_code` (`transaction_code`),
  ADD KEY `idx_stock_transactions_date` (`transaction_date`),
  ADD KEY `idx_stock_transactions_type_date` (`type`,`transaction_date`),
  ADD KEY `idx_stock_transactions_user` (`user_id`),
  ADD KEY `fk_stock_transactions_supplier` (`supplier_id`);

--
-- Indeks untuk tabel `stock_transaction_items`
--
ALTER TABLE `stock_transaction_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transaction_product` (`transaction_id`,`product_id`),
  ADD KEY `idx_stock_items_product` (`product_id`);

--
-- Indeks untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_suppliers_name` (`name`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `equipment_assets`
--
ALTER TABLE `equipment_assets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `equipment_loans`
--
ALTER TABLE `equipment_loans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `product_edit_logs`
--
ALTER TABLE `product_edit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `stock_transaction_items`
--
ALTER TABLE `stock_transaction_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `equipment_assets`
--
ALTER TABLE `equipment_assets`
  ADD CONSTRAINT `fk_equipment_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `equipment_loans`
--
ALTER TABLE `equipment_loans`
  ADD CONSTRAINT `fk_loans_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment_assets` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_loans_issuer` FOREIGN KEY (`loaned_by_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_loans_receiver` FOREIGN KEY (`returned_to_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD CONSTRAINT `fk_stock_balances_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `fk_stock_transactions_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stock_transaction_items`
--
ALTER TABLE `stock_transaction_items`
  ADD CONSTRAINT `fk_stock_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_items_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `stock_transactions` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
git --version