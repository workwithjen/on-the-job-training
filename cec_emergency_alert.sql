-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2025 at 05:46 PM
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
-- Database: `cec_emergency_alert`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbladmin`
--

CREATE TABLE `tbladmin` (
  `admin_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Super Admin','Admin') DEFAULT 'Admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbladmin`
--

INSERT INTO `tbladmin` (`admin_id`, `full_name`, `email`, `password`, `role`, `created_at`) VALUES
(2, 'Main Admin', 'admin@EmergencyAlert.com', '$2y$10$1enFEDUhCnldZ87v7Ds5Y.e7TUMbifbOfDRlSX8wD2bMR9GqCZ5ke', '', '2025-10-18 08:02:18');

-- --------------------------------------------------------

--
-- Table structure for table `tblalerts`
--

CREATE TABLE `tblalerts` (
  `alert_id` int(11) NOT NULL,
  `alert_title` varchar(255) NOT NULL,
  `alert_message` text NOT NULL,
  `alert_type` varchar(50) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblalerts`
--

INSERT INTO `tblalerts` (`alert_id`, `alert_title`, `alert_message`, `alert_type`, `created_at`) VALUES
(39, 'Earthquake Alert', 'Attention! There is an earthquake. Please stay safe and follow safety protocols.', 'Earthquake', '2025-10-22 20:14:54'),
(40, 'Typhoon Alert', 'Alert! A typhoon is approaching. Stay indoors and keep emergency supplies ready.', 'Typhoon', '2025-10-22 20:15:03');

-- --------------------------------------------------------

--
-- Table structure for table `tblalerts_reads`
--

CREATE TABLE `tblalerts_reads` (
  `id` int(11) NOT NULL,
  `alert_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblalerts_reads`
--

INSERT INTO `tblalerts_reads` (`id`, `alert_id`, `user_id`, `read_at`) VALUES
(1, 11, 0, '2025-10-19 12:42:02'),
(2, 14, 0, '2025-10-19 12:42:02'),
(3, 15, 0, '2025-10-19 12:42:02'),
(4, 16, 0, '2025-10-19 12:47:32'),
(5, 17, 0, '2025-10-19 12:47:47'),
(6, 18, 0, '2025-10-19 12:49:36'),
(7, 19, 0, '2025-10-19 12:50:12'),
(8, 20, 0, '2025-10-19 12:50:21'),
(9, 21, 0, '2025-10-21 01:16:32'),
(10, 22, 0, '2025-10-21 01:56:03'),
(11, 23, 0, '2025-10-21 02:26:36'),
(12, 24, 0, '2025-10-21 03:50:31'),
(13, 25, 0, '2025-10-21 04:05:50'),
(14, 30, 0, '2025-10-21 07:32:06'),
(15, 31, 0, '2025-10-21 07:34:38'),
(16, 34, 0, '2025-10-21 08:37:28'),
(17, 35, 0, '2025-10-21 08:48:10'),
(18, 36, 0, '2025-10-21 08:58:22'),
(19, 37, 0, '2025-10-22 12:01:36'),
(20, 38, 0, '2025-10-22 12:01:46'),
(21, 39, 0, '2025-10-22 12:14:57'),
(22, 40, 0, '2025-10-22 12:15:09');

-- --------------------------------------------------------

--
-- Table structure for table `tblusers`
--

CREATE TABLE `tblusers` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email_address` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `contact_person_number` varchar(20) DEFAULT NULL,
  `contact_person_email` varchar(255) DEFAULT NULL,
  `role` enum('User','Admin') DEFAULT 'User',
  `alert_preference` enum('Email','SMS','Both') DEFAULT 'Email',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblusers`
--

INSERT INTO `tblusers` (`id`, `full_name`, `email_address`, `password`, `contact_number`, `contact_person`, `contact_person_number`, `contact_person_email`, `role`, `alert_preference`, `created_at`) VALUES
(21, 'Jcel Monisit', 'jcelmonisit@gmail.ocm', '$2y$10$1qmBQJUGzt/3PJ/b7DSefeoJ4wThojrP4EYL22mI1LHnk0xIWjXja', '09064250427', 'July Monisit', '09055135179', 'ronalddlacruz@gmail.com', '', 'Both', '2025-10-22 12:00:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbladmin`
--
ALTER TABLE `tbladmin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tblalerts`
--
ALTER TABLE `tblalerts`
  ADD PRIMARY KEY (`alert_id`);

--
-- Indexes for table `tblalerts_reads`
--
ALTER TABLE `tblalerts_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_read` (`alert_id`,`user_id`);

--
-- Indexes for table `tblusers`
--
ALTER TABLE `tblusers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email_address` (`email_address`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tbladmin`
--
ALTER TABLE `tbladmin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tblalerts`
--
ALTER TABLE `tblalerts`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `tblalerts_reads`
--
ALTER TABLE `tblalerts_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `tblusers`
--
ALTER TABLE `tblusers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
