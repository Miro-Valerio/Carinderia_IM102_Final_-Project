-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 18, 2026 at 04:13 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `carenderia_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `inventory_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(20) NOT NULL,
  `stock_status` enum('available','low','out_of_stock') DEFAULT 'available',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`inventory_id`, `item_name`, `quantity`, `unit`, `stock_status`, `updated_at`) VALUES
(11, 'Rice', 50.00, 'kg', 'available', '2026-05-16 22:04:16'),
(12, 'Chicken', 50.00, 'kg', 'available', '2026-05-16 22:05:21'),
(13, 'Softdrinks', 3.00, 'case', 'available', '2026-05-16 22:19:31');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `menu_id` int(11) NOT NULL,
  `inventory_id` int(11) DEFAULT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` enum('meal','drinks','snacks','desserts') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`menu_id`, `inventory_id`, `item_name`, `category`, `price`, `stock_quantity`, `created_at`) VALUES
(11, NULL, 'Plain Rice', 'meal', 20.00, 97, '2026-05-16 22:21:25'),
(12, 12, 'Fried Chicken', 'meal', 50.00, 46, '2026-05-16 22:22:22'),
(13, 13, 'Softdrinks', 'drinks', 30.00, 27, '2026-05-16 22:22:52'),
(14, 11, 'Java Rice', 'meal', 20.00, 50, '2026-05-18 10:04:49');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT 'Walk-in',
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `order_status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `customer_name`, `total_amount`, `order_status`, `created_at`, `updated_at`) VALUES
(6, 7, 'Miro', 150.00, 'cancelled', '2026-05-16 19:21:29', '2026-05-16 22:07:43'),
(7, 7, 'Walk-in', 200.00, 'cancelled', '2026-05-16 21:03:14', '2026-05-16 22:07:46'),
(8, 1, 'Bayawak', 100.00, 'pending', '2026-05-16 22:25:41', '2026-05-16 22:25:41'),
(9, 1, 'Hook', 150.00, 'completed', '2026-05-16 22:26:29', '2026-05-16 22:26:31'),
(10, 10, 'Miro', 100.00, 'completed', '2026-05-18 10:01:22', '2026-05-18 10:01:28');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `menu_id`, `quantity`, `subtotal`) VALUES
(18, 8, 11, 1, 20.00),
(19, 8, 12, 1, 50.00),
(20, 8, 13, 1, 30.00),
(21, 9, 11, 1, 20.00),
(22, 9, 12, 2, 100.00),
(23, 9, 13, 1, 30.00),
(24, 10, 11, 1, 20.00),
(25, 10, 12, 1, 50.00),
(26, 10, 13, 1, 30.00);

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','gcash','maya') DEFAULT 'cash',
  `payment_status` enum('paid','unpaid','refunded') DEFAULT 'unpaid',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `order_id`, `payment_amount`, `payment_method`, `payment_status`, `created_at`) VALUES
(6, 6, 150.00, 'gcash', 'refunded', '2026-05-16 19:21:29'),
(7, 7, 200.00, 'cash', 'paid', '2026-05-16 21:03:14'),
(8, 8, 100.00, 'cash', 'unpaid', '2026-05-16 22:25:41'),
(9, 9, 150.00, 'cash', 'paid', '2026-05-16 22:26:29'),
(10, 10, 100.00, 'gcash', 'paid', '2026-05-18 10:01:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `created_at` datetime DEFAULT current_timestamp(),
  `profile_photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `fullname`, `username`, `password_hash`, `role`, `created_at`, `profile_photo`) VALUES
(1, 'miro millan', 'Miro', '$2y$10$9qftapKTBOypxXmCO1mIiuwrAAamRWTCKAtxl26KlM40IuWjlDCpi', 'admin', '2026-05-16 19:00:31', 'profile_1_6a09c269bb78d.jpg'),
(7, 'Gene Olasiman', 'gene', '$2y$10$Az/d7krDJGKrJWxFhsU.xuildc9ErOk8aWzpHV6t8k1YIWy9oVq3i', 'staff', '2026-05-16 19:14:45', 'profile_7_6a09c3d3c1c5c.jpg'),
(8, 'miro millan', 'mirs', '$2y$10$8PDuvoXCmC0GHlResRvXl.iiua1tMKn3oY02gUEE3kOwXaWBlmuMi', 'staff', '2026-05-18 09:38:30', NULL),
(9, 'millan', 'millan', '$2y$10$QPoADfWEleIptW9J1e/duenwpyObGQNjyvK3NojWTgNRBC1CfGsVa', 'staff', '2026-05-18 09:39:39', NULL),
(10, 'zita miro', 'zita', '$2y$10$cArdylyir6U6tTOPp3Ktt.n80be0PyXPC7Cjx32WfVpTB7fGx/Vgi', 'staff', '2026-05-18 09:59:01', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`inventory_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`menu_id`),
  ADD KEY `inventory_id` (`inventory_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_stock` (`stock_quantity`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_status` (`order_status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `inventory_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `menu_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `menu_ibfk_1` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`inventory_id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`menu_id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
