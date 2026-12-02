-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 11:40 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `autotrack`
--

-- --------------------------------------------------------

--
-- Table structure for table `service_records`
--

CREATE TABLE `service_records` (
  `record_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `service_type_id` int(11) NOT NULL,
  `performed_by` int(11) NOT NULL,
  `service_date` date NOT NULL,
  `mileage` int(10) UNSIGNED NOT NULL,
  `cost` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `next_due_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_records`
--

INSERT INTO `service_records` (`record_id`, `vehicle_id`, `service_type_id`, `performed_by`, `service_date`, `mileage`, `cost`, `notes`, `next_due_date`) VALUES
(1, 1, 1, 2, '2026-09-10', 44500, 1500.00, 'Used synthetic oil', '2027-03-10'),
(2, 1, 2, 2, '2026-10-02', 44900, 800.00, NULL, '2027-04-02'),
(3, 2, 3, 2, '2026-08-20', 27500, 3200.50, 'Front pads replaced', '2027-08-20'),
(4, 3, 1, 1, '2026-11-01', 61800, 1800.00, NULL, '2027-05-01'),
(5, 1, 4, 2, '2026-11-23', 10000, 350.00, 'get checked asap', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_types`
--

CREATE TABLE `service_types` (
  `service_type_id` int(11) NOT NULL,
  `type_name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `interval_months` tinyint(3) UNSIGNED NOT NULL DEFAULT 6
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_types`
--

INSERT INTO `service_types` (`service_type_id`, `type_name`, `description`, `interval_months`) VALUES
(1, 'Oil Change', 'Engine oil and filter replacement', 6),
(2, 'Tire Rotation', 'Rotate and balance all four tires', 6),
(3, 'Brake Service', 'Brake pad and rotor inspection or replacement', 12),
(4, 'Battery Check', 'Battery test and terminal cleaning', 12);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff','client') NOT NULL DEFAULT 'client',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Admin User', 'admin', 'admin@autotrack.test', 'temporary', 'admin', '2026-11-20 12:10:52'),
(2, 'Staff Mechanic', 'staff1', 'staff1@autotrack.test', 'temporary', 'staff', '2026-11-20 12:10:52'),
(3, 'Raphael Cassano', 'pzronin1', 'raphaelcassano369@gmail.com', '$2y$10$4qq7LObFe38RgNmjvKpoSOZ4cUpWovLFbgR3hiI0Ma0HQ/gZsvopy', 'staff', '2026-11-23 08:50:57'),
(4, 'Infinite Legacy', 'infinity123', 'infinity123@gmail.com', '$2y$10$D9SHKfwmtwyo/J4ypF23I.OPreaCZZLtsydNbbWTtlNT3IEe/xjZG', 'client', '2026-11-23 10:19:43'),
(5, 'raphael', 'raphaelcassano', 'raphaelcassano@yahoo.com', '$2y$10$7QDjHdH4cClfrBYpO80kaOaig86uYKc4mBglgAXFcHb2MWedjMiYe', 'client', '2026-11-28 04:10:27'),
(6, '123333', '123', '123@yahoo.com', '$2y$10$RXxBmSpGL5xsonHfTdIftOtFK5i5QdPVmbzrL0BLV/N4hBczWCKfO', 'client', '2026-12-02 10:12:02');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `plate_number` varchar(15) NOT NULL,
  `owner_name` varchar(100) NOT NULL,
  `owner_user_id` int(11) DEFAULT NULL,
  `make` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` year(4) NOT NULL,
  `current_mileage` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `plate_number`, `owner_name`, `owner_user_id`, `make`, `model`, `year`, `current_mileage`, `image_path`, `created_by`, `created_at`) VALUES
(1, 'ABC 1234', 'Juan Dela Cruz', NULL, 'Toyota', 'Vios', '2018', 45000, NULL, 1, '2026-11-20 12:10:52'),
(2, 'XYZ 5678', 'Maria Santos', NULL, 'Honda', 'Civic', '2020', 28000, NULL, 1, '2026-11-20 12:10:52'),
(3, 'DEF 9012', 'Pedro Reyes', NULL, 'Toyota', 'Hilux', '2019', 62000, NULL, 2, '2026-11-20 12:10:52'),
(5, 'ABC 1235', 'Vary Buencosa', NULL, 'Toyota', 'Hilux', '2019', 89000, 'vehicle_6b0ff1001ecad1.34795836.jpg', 1, '2026-11-20 12:18:38');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_requests`
--

CREATE TABLE `vehicle_requests` (
  `request_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `plate_number` varchar(15) NOT NULL,
  `make` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` year(4) NOT NULL,
  `current_mileage` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `notes` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `review_note` varchar(255) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `service_records`
--
ALTER TABLE `service_records`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `service_type_id` (`service_type_id`),
  ADD KEY `performed_by` (`performed_by`);

--
-- Indexes for table `service_types`
--
ALTER TABLE `service_types`
  ADD PRIMARY KEY (`service_type_id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD UNIQUE KEY `plate_number` (`plate_number`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_vehicles_owner_user` (`owner_user_id`);

--
-- Indexes for table `vehicle_requests`
--
ALTER TABLE `vehicle_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `service_records`
--
ALTER TABLE `service_records`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `service_types`
--
ALTER TABLE `service_types`
  MODIFY `service_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `vehicle_requests`
--
ALTER TABLE `vehicle_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `service_records`
--
ALTER TABLE `service_records`
  ADD CONSTRAINT `service_records_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_records_ibfk_2` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`service_type_id`),
  ADD CONSTRAINT `service_records_ibfk_3` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `fk_vehicles_owner_user` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `vehicle_requests`
--
ALTER TABLE `vehicle_requests`
  ADD CONSTRAINT `vehicle_requests_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehicle_requests_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vehicle_requests_ibfk_3` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
