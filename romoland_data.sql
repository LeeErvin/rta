-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 06, 2025 at 01:59 PM
-- Server version: 10.11.13-MariaDB-cll-lve
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `romoland_data`
--

-- --------------------------------------------------------

--
-- Table structure for table `calendar`
--

CREATE TABLE `calendar` (
  `monthstart` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `calendar`
--

INSERT INTO `calendar` (`monthstart`) VALUES
('2025-07-01'),
('2025-08-01'),
('2025-09-01'),
('2025-10-01'),
('2025-11-01'),
('2025-12-01'),
('2026-01-01'),
('2026-02-01'),
('2026-03-01'),
('2026-04-01'),
('2026-05-01'),
('2026-06-01'),
('2026-07-01'),
('2026-08-01');

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` varchar(20) DEFAULT NULL,
  `users_id_createdby` int(11) DEFAULT NULL,
  `recurrence_type` enum('none','monthly date','monthly 1st day of week','monthly 2nd day of week','monthly 3rd day of week','monthly 4th day of week','monthly 5th day of week','monthly last day of week') DEFAULT NULL,
  `recurrence_end` date DEFAULT NULL,
  `recurrence_weekday` enum('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `title`, `description`, `file_path`, `event_date`, `event_time`, `users_id_createdby`, `recurrence_type`, `recurrence_end`, `recurrence_weekday`) VALUES
(9, 'Board Meeting', 'Monthly Board Meeting', NULL, '2025-08-12', '17:00', 4, 'monthly 2nd day of week', '0000-00-00', 'Tuesday');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sorting` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `is_active`, `sorting`) VALUES
(1, 'Just a test Category', 1, 2000),
(2, 'President\'s Message', 1, 1000),
(6, 'Meet the Board', 1, 100);

-- --------------------------------------------------------

--
-- Table structure for table `newsletters`
--

CREATE TABLE `newsletters` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `file_path` varchar(512) NOT NULL,
  `start_date` date NOT NULL,
  `visibility` enum('ALL','ADMINS') DEFAULT 'ALL'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `newsletters`
--

INSERT INTO `newsletters` (`id`, `category_id`, `file_path`, `start_date`, `visibility`) VALUES
(3, 2, '1754342507_PicoBoo_Manual_v104s.pdf', '2025-08-04', 'ALL'),
(4, 1, '1754365118_ErvinFoundADuck.pdf', '2025-08-04', 'ALL'),
(5, 6, '1754454626_ErvinFoundADuck.pdf', '2025-08-01', 'ALL'),
(6, 1, '1754455236_ErvinFoundADuck Blank.pdf', '2025-08-06', 'ALL');

-- --------------------------------------------------------

--
-- Table structure for table `schoolsites`
--

CREATE TABLE `schoolsites` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `sorting` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `schoolsites`
--

INSERT INTO `schoolsites` (`id`, `name`, `sorting`, `is_active`) VALUES
(1, 'Boulder Ridge Elementary School', 100, 1),
(2, 'Granite Hills TK - 8th School', 300, 1),
(3, 'Mesa View Elementary School', 500, 1),
(4, 'Ethan A. Chase Middle School', 200, 1),
(5, 'Romoland Elementary School', 600, 1),
(6, 'Harvest Valley Elementary School', 400, 1),
(7, 'Multiple Sites', 999, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `private_email` varchar(255) NOT NULL,
  `work_email` varchar(255) NOT NULL,
  `firstname` varchar(255) NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `schoolsite` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_member` tinyint(1) DEFAULT 0,
  `is_admin` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `private_email`, `work_email`, `firstname`, `lastname`, `schoolsite`, `password_hash`, `is_member`, `is_admin`) VALUES
(3, 'testmember@example.com', 'testmember@romoland.edu', 'firstnamemember', 'lastnamemember', 'Ethan A. Chase Middle School', '$2y$10$5..EWhXhIv/6mNBFp91qY.yAmQE/qyoWyMQ0o9L5lsZtT7UTh6de.', 1, 0),
(4, 'admin@example.com', 'admin@romoland.edu', 'firstnameadmin', 'lastnameadmin', 'Boulder Ridge Elementary School', '$2y$10$xYiyzuhSkEZfZvxC7bwBcOcvETI2YC2PY8ITRG2u0MT4cBMOVboCi', 1, 1),
(5, 'viewer@example.com', 'viewer@romoland.edu', 'firstnameviewer', 'lastnameviewer', 'Multiple Sites', '$2y$10$ZTVJsR9Ndt7bfZqf0J95GeD1Z4cwLrzv9xNgSDqwihpMYxGTUjZUS', 0, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `users_id_createdby` (`users_id_createdby`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `newsletters`
--
ALTER TABLE `newsletters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `schoolsites`
--
ALTER TABLE `schoolsites`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `private_email` (`private_email`),
  ADD UNIQUE KEY `work_email` (`work_email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `newsletters`
--
ALTER TABLE `newsletters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `schoolsites`
--
ALTER TABLE `schoolsites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `calendar_events_ibfk_1` FOREIGN KEY (`users_id_createdby`) REFERENCES `users` (`id`);

--
-- Constraints for table `newsletters`
--
ALTER TABLE `newsletters`
  ADD CONSTRAINT `newsletters_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
