-- SpareTrack Public Demo - baseline data
-- Transaction and database selection handled by reset-demo.php.

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Bearing', 'Komponen bantalan mesin', '2026-11-21 03:21:52'),
(2, 'Belt', 'Sabuk penggerak mesin', '2026-11-21 03:21:52'),
(3, 'Filter', 'Komponen penyaring', '2026-11-21 03:21:52'),
(4, 'Electrical', 'Komponen kelistrikan', '2026-11-21 03:21:52'),
(5, 'Fasteners', 'Baut, mur, dan pengikat', '2026-11-21 03:21:52');

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`, `notes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Supplier Demo 1', 'Kontak Demo 1', NULL, 'supplier1@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51'),
(2, 'Supplier Demo 2', 'Kontak Demo 2', NULL, 'supplier2@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51'),
(3, 'Supplier Demo 3', 'Kontak Demo 3', NULL, 'supplier3@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51'),
(4, 'Supplier Demo 4', 'Kontak Demo 4', NULL, 'supplier4@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51'),
(5, 'Supplier Demo 5', 'Kontak Demo 5', NULL, 'supplier5@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51'),
(6, 'Supplier Demo 6', 'Kontak Demo 6', NULL, 'supplier6@example.com', 'Alamat Simulasi', NULL, 1, '2026-11-21 04:41:09', '2026-12-08 07:57:51');

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@sparetrack.example', 'LOGIN_DISABLED', 'admin', '2026-11-21 03:31:14'),
(2, 'Guest', 'guest@sparetrack.example', 'LOGIN_DISABLED', 'demo', '2026-12-08 07:21:32');

INSERT INTO `products` (`id`, `sku`, `name`, `category_id`, `supplier_id`, `unit`, `minimum_stock`, `purchase_price`, `rack_location`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'SPR-001', 'Bearing 6204', 1, 2, 'pcs', 15, 38000.00, 'A-06', 'Bearing untuk komponen mesin', 1, '2026-11-21 04:43:35', '2026-12-08 07:40:30'),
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
(14, 'SPR-014', 'Filter Air', 3, 1, 'pcs', 5, 20000.00, 'B-05', '', 0, '2026-11-23 15:25:47', '2026-11-23 15:25:52'),
(17, 'SPR-016', 'Bearing 6204', 1, 5, 'pcs', 10, 15000.00, 'B-05', '', 1, '2026-12-08 07:46:25', '2026-12-08 07:46:25');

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
(11, 85, '2026-12-08 07:47:17'),
(12, 25, '2026-11-23 06:54:21'),
(13, 0, '2026-11-23 07:55:28'),
(14, 0, '2026-11-23 15:25:47'),
(17, 200, '2026-12-08 07:46:44');

INSERT INTO `stock_transactions` (`id`, `transaction_code`, `type`, `transaction_date`, `user_id`, `supplier_id`, `recipient`, `notes`, `created_at`) VALUES
(1, 'OPEN-001', 'IN', '2026-11-21 13:48:13', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 06:48:13'),
(2, 'OPEN-002', 'IN', '2026-11-21 13:50:16', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 06:50:16'),
(3, 'OPEN-003', 'IN', '2026-11-21 13:54:08', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 06:54:08'),
(4, 'OPEN-004', 'IN', '2026-11-21 13:56:49', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 06:56:49'),
(5, 'OPEN-005', 'IN', '2026-11-21 13:59:06', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 06:59:06'),
(6, 'OPEN-006', 'IN', '2026-11-21 14:02:32', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 07:02:32'),
(7, 'OPEN-007-010', 'IN', '2026-11-21 14:05:44', 1, NULL, NULL, 'Simulasi barang masuk', '2026-11-21 07:05:44'),
(8, 'OUT-001', 'OUT', '2026-11-21 14:15:06', 1, NULL, 'Penerima Demo', 'Simulasi barang keluar', '2026-11-21 07:15:06'),
(9, 'IN-20261123075421-E250290AE4', 'IN', '2026-11-23 13:54:21', 1, 1, NULL, 'Simulasi barang masuk', '2026-11-23 06:54:21'),
(10, 'IN-20261123082301-33661DFBE9', 'IN', '2026-11-23 14:23:01', 1, 1, NULL, 'Simulasi barang masuk', '2026-11-23 07:23:01'),
(11, 'OUT-20261123093049-0170F44448B45236', 'OUT', '2026-11-23 15:30:49', 1, NULL, 'Penerima Demo', 'Simulasi barang keluar', '2026-11-23 08:30:49'),
(12, 'IN-20261208084644-2A4BE33147', 'IN', '2026-12-08 14:46:44', 2, 5, NULL, 'Simulasi barang masuk', '2026-12-08 07:46:44'),
(13, 'OUT-20261208084717-13A2FF435425841A', 'OUT', '2026-12-08 14:47:17', 2, NULL, 'Penerima Demo', 'Simulasi barang keluar', '2026-12-08 07:47:17');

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
(17, 11, 8, 5, 27000.00),
(18, 12, 17, 200, 15000.00),
(19, 13, 11, 15, 18000.00);
