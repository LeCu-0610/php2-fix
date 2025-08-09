-- phpMyAdmin SQL Dump (đã chỉnh cho XAMPP / MySQL)
-- Sửa bởi: ChatGPT (dựa trên dump upload của bạn)
-- Mục tiêu: chuẩn hoá COLLATE, thêm AUTO_INCREMENT, loại bỏ GENERATED, giữ nguyên dữ liệu

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------- DROP TABLE (theo thứ tự để tránh lỗi FK) ----------
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products_variants;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS sizes;
DROP TABLE IF EXISTS colors;
DROP TABLE IF EXISTS categories;

-- ---------- TẠO BẢNG categories ----------
CREATE TABLE `categories` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu categories (giữ nguyên ID và dữ liệu gốc)
INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(20, 'Áo ', 'rẻ', '2025-01-16 03:45:33'),
(21, 'danh mục 2a', 'ok', '2025-01-18 15:53:31');

-- ---------- TẠO BẢNG colors ----------
CREATE TABLE `colors` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu colors
INSERT INTO `colors` (`id`, `name`) VALUES
(2, 'Đỏ'),
(3, 'Xanh');

-- ---------- TẠO BẢNG sizes ----------
CREATE TABLE `sizes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu sizes
INSERT INTO `sizes` (`id`, `name`) VALUES
(7, 'XL'),
(12, 'XLX');

-- ---------- TẠO BẢNG users ----------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(15) DEFAULT NULL,
  `role` ENUM('admin','user') DEFAULT 'user',
  `auth_provider` VARCHAR(50) NOT NULL DEFAULT 'local',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu users (giữ nguyên hash & id)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `auth_provider`, `created_at`, `updated_at`) VALUES
(6, 'Hoài Lý', 'hoailxpk03594@gmail.com', '$2y$10$KNuSfH6i1Mkjx560/fUriu4wznx.PunaSxFciu/U8XFYHk2wTmB.u', '123456789', 'admin', 'local', '2025-01-10 01:32:16', '2025-01-16 02:58:25'),
(22, 'Tin Hot', 'hoailx@gmail.com', '$2y$10$Lc1l4i9.ZSF0UB9FH3H/quJbQDS2SuirwskZO2ONvKC4q0QdA2qmi', NULL, 'admin', 'local', '2025-01-12 09:08:59', '2025-01-21 03:49:03'),
(30, 'hoài lý', 'lyxuanhoai18@gmail.com', '$2y$10$08ILKtje.i1hkSOMBUt/X.ANmzVXcoWPSnCnf1lgIl6qyIn.frKwa', '9959835', 'user', 'local', '2025-01-15 15:41:04', '2025-02-05 16:18:30'),
(35, 'Hoài Lý', 'adanuticateton4145@gmail.com', NULL, NULL, 'user', 'google', '2025-02-05 17:29:38', '2025-02-05 17:29:38');

-- ---------- TẠO BẢNG products ----------
CREATE TABLE `products` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `quantity` INT NOT NULL DEFAULT '0',
  `category_id` INT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu products (giữ nguyên)
INSERT INTO `products` (`id`, `name`, `description`, `price`, `image`, `created_at`, `quantity`, `category_id`) VALUES
(38, 'MU Home (2024-2025) Màu đỏ + Cộc tay ', 'Giá Rẻ', 1000000.00, 'uploads/photo-2024-07-03-00-19-17.jpeg', '2025-02-05 15:29:57', 10, 20),
(42, 'MU Away (2024-2025) Màu xanh + Cộc tay', '✪ ĐẶC ĐIỂM SẢN PHẨM ✪ :\r\n\r\n- Logo cao su dán Cực tinh tế và chắc chắn\r\n\r\n- Chất liệu: Vải Thái cao cấp\r\n\r\n- KHÔNG NHĂN – KHÔNG XÙ – KHÔNG PHAI\r\n\r\n- Thấm hút mồ hôi cực tốt', 100000.00, 'uploads/photo-2024-07-25-20-26-21-copy-1.jpg', '2025-02-05 17:44:27', 11, 20),
(43, 'Argentina Home (2024 - 2025) Màu xanh', 'Áo đẹp lắm', 220000.00, 'uploads/photo-2024-07-01-20-38-03.jpeg', '2025-02-05 17:54:13', 22, 21),
(44, 'TBN Home (2024 - 2025) Màu Đỏ + Cộc tay', 'xzx', 1000000.00, 'uploads/photo-2024-07-04-14-22-26.jpg', '2025-02-06 03:25:22', 22, NULL);

-- ---------- TẠO BẢNG product_images ----------
CREATE TABLE `product_images` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `product_id` INT NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `is_main` TINYINT(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu product_images
INSERT INTO `product_images` (`id`, `product_id`, `image_url`, `is_main`) VALUES
(17, 42, 'uploads/photo-2024-07-25-20-26-21-copy-1.jpg', 1),
(18, 43, 'uploads/photo-2024-07-01-20-38-03.jpeg', 1),
(19, 44, 'uploads/photo-2024-07-04-14-22-26.jpg', 1);

-- ---------- TẠO BẢNG products_variants ----------
CREATE TABLE `products_variants` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `product_id` INT NOT NULL,
  `size_id` INT NOT NULL,
  `color_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` INT NOT NULL,
  `sku` VARCHAR(255) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `size_id` (`size_id`),
  KEY `color_id` (`color_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu products_variants
INSERT INTO `products_variants` (`id`, `product_id`, `size_id`, `color_id`, `quantity`, `price`, `sku`, `image`) VALUES
(24, 38, 7, 2, 100, 100000, 'SKU864430', 'uploads/67ad5ff8e16f2-photo-2024-09-03-20-15-40.jpeg'),
(26, 42, 7, 2, 11, 200000, 'SKU164505', 'uploads/67a4f97fd7f52-photo-2024-09-03-20-15-41.jpeg'),
(28, 43, 7, 3, 11, 200000, 'SKU975012', 'uploads/67a4fb6f7b4ab-photo-2024-06-26-13-25-12.jpeg'),
(30, 38, 12, 3, 11, 12345, 'SKU902982', 'uploads/67ad5fec8c225-photo-2024-07-25-20-26-21-copy-1.jpg'),
(44, 44, 7, 2, 11, 1000000, 'SKU827953', 'uploads/photo-2024-09-03-20-15-40.jpeg');

-- ---------- TẠO BẢNG carts ----------
CREATE TABLE `carts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `cart_session` VARCHAR(255) DEFAULT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT '1',
  `price` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu carts
INSERT INTO `carts` (`id`, `user_id`, `cart_session`, `sku`, `quantity`, `price`, `created_at`, `updated_at`) VALUES
(15, NULL, '1g6gvroboe69onbptmkai24i3a', 'SKU864430', 1, 1000000.00, '2025-02-10 17:42:14', '2025-02-10 17:42:14');

-- ---------- TẠO BẢNG orders ----------
CREATE TABLE `orders` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `total_price` DECIMAL(20,2) NOT NULL,
  `payment_status` ENUM('pending','completed','failed') DEFAULT 'pending',
  `payment_method` ENUM('cod','vnpay','momo') NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu orders
INSERT INTO `orders` (`id`, `user_id`, `total_price`, `payment_status`, `payment_method`, `shipping_address`, `created_at`, `updated_at`) VALUES
(43, 6, 1000000.00, 'pending', 'cod', 'VIE', '2025-02-17 16:55:58', '2025-02-17 16:55:58'),
(45, 6, 100000.00, 'pending', 'cod', 'VIE', '2025-02-17 16:56:34', '2025-02-17 16:56:34'),
(46, 6, 200000.00, 'failed', 'cod', 'VIE', '2025-02-17 16:56:45', '2025-02-17 17:04:34'),
(47, 6, 200000.00, 'failed', 'cod', 'VIE', '2025-02-17 16:56:54', '2025-02-17 17:28:20'),
(48, 22, 200000.00, 'pending', 'cod', 'VIE', '2025-02-17 17:29:23', '2025-02-17 17:29:23');

-- ---------- TẠO BẢNG order_items ----------
-- LƯU Ý: bản gốc dùng GENERATED ALWAYS; MariaDB trên XAMPP có thể không hỗ trợ -> đổi thành cột bình thường và chèn giá trị total_price trực tiếp
CREATE TABLE `order_items` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `product_variant_id` INT NOT NULL,
  `price` INT NOT NULL,
  `quantity` INT NOT NULL,
  `total_price` DECIMAL(20,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_variant_id` (`product_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu order_items (thêm giá trị total_price bằng quantity * price)
INSERT INTO `order_items` (`id`, `order_id`, `product_variant_id`, `price`, `quantity`, `total_price`) VALUES
(29, 45, 24, 100000, 1, 100000.00),
(30, 46, 26, 200000, 1, 200000.00),
(31, 47, 28, 200000, 1, 200000.00),
(32, 48, 26, 200000, 1, 200000.00);

-- ---------- TẠO BẢNG password_resets ----------
CREATE TABLE `password_resets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(100) NOT NULL,
  `token` VARCHAR(100) NOT NULL,
  `expires_at` INT NOT NULL DEFAULT '0',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_unique` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu password_resets
INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `created_at`) VALUES
(25, 'demo1@gmail.com', '596db7fb66740bf2e80974598b897025fe6c2330b987e0af7478cf08547313ee', 1737305844, '2025-01-19 15:57:24');

-- ---------- Thiết lập AUTO_INCREMENT bắt đầu (giữ theo giá trị gốc để tương thích) ----------
ALTER TABLE `carts`       MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;
ALTER TABLE `categories`  MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;
ALTER TABLE `colors`      MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
ALTER TABLE `orders`      MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;
ALTER TABLE `order_items` MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;
ALTER TABLE `password_resets` MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;
ALTER TABLE `products`    MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;
ALTER TABLE `products_variants` MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;
ALTER TABLE `product_images` MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;
ALTER TABLE `sizes`       MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
ALTER TABLE `users`       MODIFY `id` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

-- ---------- Thêm ràng buộc khoá ngoại (sau khi mọi bảng đã tồn tại) ----------
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_variant_id`) REFERENCES `products_variants` (`id`) ON DELETE CASCADE;

ALTER TABLE `products`
  ADD CONSTRAINT `fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

ALTER TABLE `products_variants`
  ADD CONSTRAINT `products_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `products_variants_ibfk_2` FOREIGN KEY (`size_id`) REFERENCES `sizes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `products_variants_ibfk_3` FOREIGN KEY (`color_id`) REFERENCES `colors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

COMMIT;
