-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 06, 2026 at 03:30 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `online_electronic_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity`
--

CREATE TABLE `admin_activity` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_activity`
--


-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Audio', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(2, 'Accessories', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(3, 'Desktops', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(4, 'Gaming', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(5, 'Laptops', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(6, 'Mobile', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(7, 'Peripherals', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(8, 'Smart Home', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(9, 'Smart Watches', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06'),
(10, 'Tablets', NULL, 'active', '2026-09-29 15:27:06', '2026-09-29 15:27:06');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_name` varchar(100) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
  `transaction_uuid` varchar(100) DEFAULT NULL,
  `transaction_code` varchar(100) DEFAULT NULL,
  `stock_reserved` tinyint(1) NOT NULL DEFAULT 0,
  `shipping_address` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `status` enum('pending','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (`quantity` * `price`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `supplier_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model_number` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `supplier_id`, `category_id`, `name`, `brand`, `model_number`, `description`, `price`, `stock`, `image`, `status`, `created_at`, `updated_at`) VALUES
(11, 1, 1, 'Sony WH-1000XM5 Wireless Headphones', 'Sony', 'WH1000XM5', 'Premium wireless noise cancelling headphones with high quality sound.', 39999.00, 15, 'Images/products/wh1000xm5.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:30:30'),
(12, 1, 2, 'Logitech MX Master 3S Mouse', 'Logitech', 'MX-MASTER-3S', 'Wireless ergonomic mouse suitable for office and professional use.', 12999.00, 20, 'Images/products/mx-master-3s.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:30:55'),
(13, 1, 5, 'Dell Inspiron 15 Laptop', 'Dell', 'INSPIRON-15', 'Powerful laptop suitable for study, office work and daily tasks.', 85000.00, 10, 'Images/products/inspiron-15.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:31:30'),
(14, 1, 4, 'ASUS ROG Gaming Laptop', 'ASUS', 'ROG-STRIX-G16', 'High performance gaming laptop with powerful processor and graphics.', 175000.00, 8, 'Images/products/rog-strix-g16.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20'),
(15, 1, 5, 'Lenovo IdeaPad 5', 'Lenovo', 'IDEAPAD-5', 'Reliable laptop designed for students and everyday productivity.', 78000.00, 12, 'Images/products/ideapad-5.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20'),
(16, 1, 6, 'Samsung Galaxy S25', 'Samsung', 'GALAXY-S25', 'Modern smartphone with advanced camera and high performance.', 125000.00, 10, 'Images/products/galaxy-s25.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20'),
(17, 1, 2, 'Logitech G502 Gaming Mouse', 'Logitech', 'G502-HERO', 'Gaming mouse with programmable buttons and accurate tracking.', 8999.00, 25, 'Images/products/g502-hero.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:35:26'),
(18, 1, 8, 'Amazon Echo Dot', 'Amazon', 'ECHO-DOT-5', 'Compact smart speaker with voice assistant functionality.', 6999.00, 18, 'Images/products/echo-dot-5.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20'),
(19, 1, 9, 'Apple Watch Series 10', 'Apple', 'WATCH-S10', 'Smartwatch with fitness tracking and smart connectivity features.', 85000.00, 7, 'Images/products/watch-s10.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20'),
(20, 1, 10, 'Samsung Galaxy Tab S10', 'Samsung', 'GALAXY-TAB-S10', 'High performance tablet suitable for entertainment and productivity.', 95000.00, 9, 'Images/products/galaxy-tab-s10.jpg', 'active', '2026-09-29 15:21:20', '2026-09-29 15:21:20');

-- --------------------------------------------------------

--
-- Table structure for table `product_views`
--

CREATE TABLE `product_views` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review_text` text NOT NULL,
  `sentiment` enum('positive','negative','neutral') DEFAULT NULL,
  `sentiment_score` decimal(10,4) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `sale_amount` decimal(12,2) NOT NULL,
  `sale_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `user_id`, `company_name`, `contact_person`, `phone`, `email`, `address`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 'ElectroDeals Demo Supplier', 'Sample Supplier', '0000000000', 'supplier@example.test', 'Kathmandu', 'active', NOW(), NOW());

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `role` enum('admin','supplier','customer') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive','blocked','pending','rejected') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(2, 'Sample Supplier', 'supplier@example.test', 'login-disabled', 'supplier', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_activity`
--
ALTER TABLE `admin_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_admin` (`admin_id`),
  ADD KEY `idx_activity_date` (`created_at`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_customer_product` (`customer_id`,`product_id`),
  ADD KEY `fk_cart_product` (`product_id`),
  ADD KEY `idx_cart_customer` (`customer_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD UNIQUE KEY `transaction_uuid` (`transaction_uuid`),
  ADD KEY `idx_order_customer` (`customer_id`),
  ADD KEY `idx_order_status` (`status`),
  ADD KEY `idx_order_date` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_item_order` (`order_id`),
  ADD KEY `idx_order_item_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_category` (`category_id`),
  ADD KEY `idx_product_supplier` (`supplier_id`),
  ADD KEY `idx_product_status` (`status`),
  ADD KEY `idx_product_name` (`name`);

--
-- Indexes for table `product_views`
--
ALTER TABLE `product_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_view_customer` (`customer_id`),
  ADD KEY `idx_view_product` (`product_id`),
  ADD KEY `idx_view_date` (`viewed_at`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_review_customer` (`customer_id`),
  ADD KEY `idx_review_product` (`product_id`),
  ADD KEY `idx_review_sentiment` (`sentiment`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD UNIQUE KEY `uq_sales_order_product` (`order_id`,`product_id`),
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sales_product` (`product_id`),
  ADD KEY `idx_sales_date` (`sale_date`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_supplier_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_activity`
--
ALTER TABLE `admin_activity`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `product_views`
--
ALTER TABLE `product_views`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_activity`
--
ALTER TABLE `admin_activity`
  ADD CONSTRAINT `fk_activity_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_product_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);

--
-- Constraints for table `product_views`
--
ALTER TABLE `product_views`
  ADD CONSTRAINT `fk_view_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_view_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_review_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sale_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sale_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `fk_supplier_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Additional categories and illustrative products for the local storefront demo.
INSERT INTO categories (name, description, status)
SELECT 'Home Appliances', 'Kitchen appliances and countertop essentials.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Home Appliances');

INSERT INTO products (supplier_id, category_id, name, brand, model_number, description, price, stock, image, status)
SELECT s.id, c.id, sample.name, 'ElectroDeals Demo', sample.model, sample.description,
       sample.price, sample.stock, sample.image, 'active'
FROM (
    SELECT 'Home Appliances' AS category, 'Kitchen Essentials Set' AS name, 'ED-DEMO-KITCHEN' AS model,
           'Sample listing with an air fryer, electric kettle and blender.' AS description,
           15999.00 AS price, 8 AS stock, 'Images/home-appliances.png' AS image
    UNION ALL
    SELECT 'Accessories', 'USB-C Travel Charging Kit', 'ED-DEMO-CHARGE',
           'Sample listing with a USB-C wall charger, braided cable and pocket power bank.',
           2999.00, 20, 'Images/charging-kit.png'
    UNION ALL
    SELECT 'Peripherals', 'Keyboard, Mouse and Webcam Set', 'ED-DEMO-DESK',
           'Sample listing with a compact keyboard, wireless mouse and webcam.',
           4499.00, 12, 'Images/peripherals.png'
    UNION ALL
    SELECT 'Smart Home', 'Smart Home Starter Set', 'ED-DEMO-SMART',
           'Sample listing with a smart speaker, smart plug and indoor camera.',
           7999.00, 10, 'Images/smart-home.png'
) sample
JOIN categories c ON c.name = sample.category AND c.status = 'active'
JOIN suppliers s ON s.id = (SELECT MIN(id) FROM suppliers WHERE status = 'active')
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.model_number = sample.model);

CREATE TABLE IF NOT EXISTS password_resets (
    user_id INT UNSIGNED PRIMARY KEY,
    code_hash CHAR(64) UNIQUE,
    issued TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX IF NOT EXISTS idx_views_customer_date_product ON product_views(customer_id, viewed_at, product_id);
CREATE INDEX IF NOT EXISTS idx_orders_status_date ON orders(status, created_at);

CREATE TABLE IF NOT EXISTS order_returns (
    order_id INT UNSIGNED PRIMARY KEY,
    reason VARCHAR(600) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('requested','approved','rejected','received','refunded') NOT NULL DEFAULT 'requested',
    decision_note VARCHAR(500) DEFAULT NULL,
    refund_reference VARCHAR(120) UNIQUE,
    restocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- Give each request its own key and keep previous full-order requests.
SET @return_upgrade = IF(EXISTS(SELECT 1 FROM information_schema.columns
 WHERE table_schema=DATABASE() AND table_name='order_returns' AND column_name='id'),
 'SELECT 1', 'ALTER TABLE order_returns ADD INDEX idx_return_order(order_id), DROP PRIMARY KEY, ADD id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY FIRST, ADD request_key CHAR(32) UNIQUE');
PREPARE upgrade_returns FROM @return_upgrade;
EXECUTE upgrade_returns;
DEALLOCATE PREPARE upgrade_returns;

CREATE TABLE IF NOT EXISTS return_items (
    return_id INT UNSIGNED NOT NULL,
    order_item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (return_id, order_item_id),
    FOREIGN KEY (return_id) REFERENCES order_returns(id),
    FOREIGN KEY (order_item_id) REFERENCES order_items(id)
) ENGINE=InnoDB;

INSERT INTO return_items(return_id, order_item_id, quantity)
SELECT r.id, i.id, i.quantity FROM order_returns r JOIN order_items i ON i.order_id=r.order_id
WHERE r.request_key IS NULL AND NOT EXISTS (SELECT 1 FROM return_items t WHERE t.return_id=r.id);
