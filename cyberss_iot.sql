-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 31, 2026 at 09:39 AM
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
-- Database: `cyberss_iot`
--

-- --------------------------------------------------------

--
-- Table structure for table `alert_logs`
--

CREATE TABLE `alert_logs` (
  `id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alert_logs`
--

INSERT INTO `alert_logs` (`id`, `device_id`, `message`, `created_at`) VALUES
(1, 6, 'สัญญาณกลับมาออนไลน์ (Back Online)', '2026-03-09 10:20:41'),
(2, 6, 'อุปกรณ์ขาดการติดต่อ (Offline)', '2026-03-09 10:22:16'),
(3, 6, 'สัญญาณกลับมาออนไลน์ (Back Online)', '2026-03-09 10:23:41'),
(4, 6, 'อุปกรณ์ขาดการติดต่อ (Offline)', '2026-03-09 10:23:55'),
(5, 3, 'สัญญาณกลับมาออนไลน์ (Back Online)', '2026-03-09 10:24:32'),
(6, 5, 'อุปกรณ์ขาดการติดต่อ (Offline)', '2026-03-10 01:51:47'),
(7, 5, 'สัญญาณกลับมาออนไลน์ (Back Online)', '2026-03-10 01:52:48');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#3b82f6'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `color`) VALUES
(1, 'Power Meter', '#3b82f6'),
(2, 'HVAC / Air Con', '#f59e0b'),
(3, 'Water Sensor', '#06b6d4');

-- --------------------------------------------------------

--
-- Table structure for table `current_meter`
--

CREATE TABLE `current_meter` (
  `id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `v1` float DEFAULT NULL,
  `v2` float DEFAULT NULL,
  `v3` float DEFAULT NULL,
  `a1` float DEFAULT NULL,
  `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL DEFAULT 1,
  `name` varchar(150) NOT NULL,
  `location` varchar(255) DEFAULT 'ไม่ระบุ',
  `floor_id` int(11) DEFAULT NULL,
  `map_x` float DEFAULT NULL,
  `map_y` float DEFAULT NULL,
  `image` varchar(255) DEFAULT 'default.png',
  `ip_address` varchar(50) NOT NULL,
  `port` int(11) DEFAULT 502,
  `slave_id` int(11) DEFAULT 1,
  `status` varchar(20) DEFAULT 'Offline',
  `mode` varchar(10) NOT NULL DEFAULT 'mock',
  `alert_min` float DEFAULT 0,
  `alert_max` float DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`id`, `category_id`, `name`, `location`, `floor_id`, `map_x`, `map_y`, `image`, `ip_address`, `port`, `slave_id`, `status`, `mode`, `alert_min`, `alert_max`, `is_active`, `created_at`, `last_seen`) VALUES
(1, 1, 'Main Meter (MDB)', 'ไม่ระบุ', 1, 54.0136, 13.2231, 'default.png', '192.168.1.254', 502, 1, 'Offline', 'real', 0, 0, 1, '2026-03-06 03:00:00', NULL),
(2, 2, 'Chiller Plant A', 'ไม่ระบุ', NULL, NULL, NULL, 'default.png', '192.168.1.255', 502, 1, 'Offline', 'real', 0, 0, 1, '2026-03-06 03:00:00', NULL),
(3, 1, 'meter mpr-45s', 'ไม่ระบุ', NULL, NULL, NULL, 'dev_1772772564_828.jpg', '192.168.2.254', 502, 1, 'Online', 'mock', 0, 0, 1, '2026-03-06 03:51:23', '2026-03-24 03:52:31'),
(5, 1, 'เทสมิเตอร์', 'ชั้น 2', 1, 50, 50, 'https://cdn-icons-png.flaticon.com/512/1548/1548050.png', '192.168.50.254', 502, 1, 'Online', 'mock', 0, 0, 1, '2026-03-09 09:02:24', '2026-03-24 03:52:31'),
(6, 2, 'aaa', 'AAAjj', 1, 79.6386, 10.4887, 'https://cdn-icons-png.flaticon.com/512/15271/15271114.png', '192.168.75.60', 502, 20, 'Offline', 'real', 0, 0, 1, '2026-03-09 10:20:23', '2026-03-09 10:23:42');

-- --------------------------------------------------------

--
-- Table structure for table `device_data_history`
--

CREATE TABLE `device_data_history` (
  `id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `value` float NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `device_data_history`
--

INSERT INTO `device_data_history` (`id`, `device_id`, `value`, `created_at`) VALUES
(1, 5, 220, '2026-03-10 02:29:55'),
(2, 3, 230, '2026-03-10 02:30:17'),
(3, 5, 222, '2026-03-10 02:31:27'),
(4, 5, 221, '2026-03-10 02:32:27'),
(5, 5, 218, '2026-03-10 02:33:29'),
(6, 5, 230, '2026-03-10 02:34:31'),
(7, 5, 226, '2026-03-10 02:35:40'),
(8, 5, 221, '2026-03-10 02:36:40'),
(9, 5, 229, '2026-03-10 02:37:40'),
(10, 5, 221, '2026-03-10 02:38:40'),
(11, 5, 219, '2026-03-10 02:39:40'),
(12, 5, 226, '2026-03-10 02:40:40'),
(13, 5, 230, '2026-03-10 02:41:41'),
(14, 5, 227, '2026-03-10 02:57:10'),
(15, 5, 223, '2026-03-10 03:44:07'),
(16, 5, 227, '2026-03-10 03:53:40'),
(17, 5, 229, '2026-03-10 04:09:42'),
(18, 5, 225, '2026-03-10 04:19:22'),
(19, 5, 220, '2026-03-23 02:24:20');

-- --------------------------------------------------------

--
-- Table structure for table `floors`
--

CREATE TABLE `floors` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `floor_plan_data` longtext DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `floors`
--

INSERT INTO `floors` (`id`, `name`, `floor_plan_data`, `sort_order`) VALUES
(1, 'ชั้น 1 (Main Floor)', '{\"version\":\"5.3.0\",\"objects\":[{\"type\":\"rect\",\"version\":\"5.3.0\",\"originX\":\"left\",\"originY\":\"top\",\"left\":623.45,\"top\":169.06,\"width\":200,\"height\":150,\"fill\":\"transparent\",\"stroke\":\"#334155\",\"strokeWidth\":4,\"strokeDashArray\":null,\"strokeLineCap\":\"butt\",\"strokeDashOffset\":0,\"strokeLineJoin\":\"miter\",\"strokeUniform\":false,\"strokeMiterLimit\":4,\"scaleX\":2.08,\"scaleY\":2.08,\"angle\":0,\"flipX\":false,\"flipY\":false,\"opacity\":1,\"shadow\":null,\"visible\":true,\"backgroundColor\":\"\",\"fillRule\":\"nonzero\",\"paintFirst\":\"fill\",\"globalCompositeOperation\":\"source-over\",\"skewX\":0,\"skewY\":0,\"rx\":0,\"ry\":0},{\"type\":\"path\",\"version\":\"5.3.0\",\"originX\":\"left\",\"originY\":\"top\",\"left\":568.06,\"top\":79.72,\"width\":0.04,\"height\":0,\"fill\":null,\"stroke\":\"rgba(0,0,0,1)\",\"strokeWidth\":20,\"strokeDashArray\":null,\"strokeLineCap\":\"round\",\"strokeDashOffset\":0,\"strokeLineJoin\":\"round\",\"strokeUniform\":false,\"strokeMiterLimit\":10,\"scaleX\":1,\"scaleY\":1,\"angle\":0,\"flipX\":false,\"flipY\":false,\"opacity\":1,\"shadow\":null,\"visible\":true,\"backgroundColor\":\"\",\"fillRule\":\"nonzero\",\"paintFirst\":\"fill\",\"globalCompositeOperation\":\"destination-out\",\"skewX\":0,\"skewY\":0,\"path\":[[\"M\",578.059255756579,89.71609015213815],[\"L\",578.0992557565789,89.71609015213815]]},{\"type\":\"path\",\"version\":\"5.3.0\",\"originX\":\"left\",\"originY\":\"top\",\"left\":591.22,\"top\":157.61,\"width\":120.04,\"height\":9.49,\"fill\":null,\"stroke\":\"rgba(0,0,0,1)\",\"strokeWidth\":20,\"strokeDashArray\":null,\"strokeLineCap\":\"round\",\"strokeDashOffset\":0,\"strokeLineJoin\":\"round\",\"strokeUniform\":false,\"strokeMiterLimit\":10,\"scaleX\":1,\"scaleY\":1,\"angle\":0,\"flipX\":false,\"flipY\":false,\"opacity\":1,\"shadow\":null,\"visible\":true,\"backgroundColor\":\"\",\"fillRule\":\"nonzero\",\"paintFirst\":\"fill\",\"globalCompositeOperation\":\"destination-out\",\"skewX\":0,\"skewY\":0,\"path\":[[\"M\",601.2171504934211,170.78872173108553],[\"Q\",601.237150493421,170.76872173108552,602.2897820723683,170.76872173108552],[\"Q\",603.3424136513157,170.76872173108552,605.4476768092104,170.24240594161182],[\"Q\",607.5529399671052,169.71609015213815,609.1318873355262,169.18977436266448],[\"Q\",610.7108347039473,168.66345857319078,612.2897820723683,168.66345857319078],[\"Q\",613.8687294407895,168.66345857319078,614.9213610197369,168.66345857319078],[\"Q\",615.9739925986842,168.66345857319078,617.0266241776316,168.66345857319078],[\"Q\",618.079255756579,168.66345857319078,618.6055715460526,168.66345857319078],[\"Q\",619.1318873355262,168.66345857319078,620.1845189144736,168.66345857319078],[\"Q\",621.237150493421,168.66345857319078,622.2897820723683,168.66345857319078],[\"Q\",623.3424136513157,168.66345857319078,623.8687294407894,168.66345857319078],[\"Q\",624.3950452302631,168.66345857319078,624.9213610197369,168.66345857319078],[\"Q\",625.4476768092105,168.66345857319078,626.5003083881579,168.66345857319078],[\"Q\",627.5529399671052,168.66345857319078,628.6055715460526,168.66345857319078],[\"Q\",629.658203125,168.66345857319078,630.7108347039473,168.66345857319078],[\"Q\",631.7634662828947,168.66345857319078,632.8160978618421,168.66345857319078],[\"Q\",633.8687294407895,168.66345857319078,634.9213610197369,168.13714278371708],[\"Q\",635.9739925986842,167.6108269942434,636.5003083881579,167.6108269942434],[\"Q\",637.0266241776316,167.6108269942434,637.5529399671052,167.6108269942434],[\"Q\",638.079255756579,167.6108269942434,638.6055715460526,167.6108269942434],[\"Q\",639.1318873355262,167.6108269942434,639.658203125,167.6108269942434],[\"Q\",640.1845189144736,167.6108269942434,640.7108347039473,167.6108269942434],[\"Q\",641.237150493421,167.6108269942434,642.2897820723683,167.6108269942434],[\"Q\",643.3424136513157,167.6108269942434,644.9213610197368,167.6108269942434],[\"Q\",646.5003083881578,167.6108269942434,648.079255756579,167.6108269942434],[\"Q\",649.658203125,167.6108269942434,651.7634662828948,167.6108269942434],[\"Q\",653.8687294407895,167.6108269942434,655.9739925986842,167.6108269942434],[\"Q\",658.079255756579,167.6108269942434,660.1845189144738,167.6108269942434],[\"Q\",662.2897820723684,167.6108269942434,664.3950452302631,168.13714278371708],[\"Q\",666.5003083881578,168.66345857319078,667.5529399671052,168.66345857319078],[\"Q\",668.6055715460526,168.66345857319078,669.1318873355262,168.66345857319078],[\"Q\",669.658203125,168.66345857319078,670.1845189144736,168.66345857319078],[\"Q\",670.7108347039473,168.66345857319078,671.237150493421,169.18977436266448],[\"Q\",671.7634662828947,169.71609015213815,672.2897820723683,169.71609015213815],[\"Q\",672.8160978618421,169.71609015213815,673.3424136513158,169.71609015213815],[\"Q\",673.8687294407895,169.71609015213815,674.3950452302631,169.71609015213815],[\"Q\",674.9213610197368,169.71609015213815,675.9739925986842,169.71609015213815],[\"Q\",677.0266241776316,169.71609015213815,677.5529399671052,169.71609015213815],[\"Q\",678.079255756579,169.71609015213815,679.1318873355262,170.24240594161182],[\"Q\",680.1845189144736,170.76872173108552,681.237150493421,170.76872173108552],[\"Q\",682.2897820723684,170.76872173108552,683.3424136513158,170.76872173108552],[\"Q\",684.3950452302631,170.76872173108552,684.9213610197369,170.76872173108552],[\"Q\",685.4476768092105,170.76872173108552,686.5003083881579,171.29503752055922],[\"Q\",687.5529399671052,171.8213533100329,688.6055715460526,171.8213533100329],[\"Q\",689.658203125,171.8213533100329,690.1845189144736,171.8213533100329],[\"Q\",690.7108347039473,171.8213533100329,691.7634662828947,171.8213533100329],[\"Q\",692.8160978618421,171.8213533100329,693.3424136513158,171.8213533100329],[\"Q\",693.8687294407895,171.8213533100329,694.3950452302631,172.34766909950656],[\"Q\",694.9213610197368,172.87398488898026,695.4476768092104,172.87398488898026],[\"Q\",695.9739925986842,172.87398488898026,696.5003083881579,172.87398488898026],[\"Q\",697.0266241776316,172.87398488898026,697.5529399671052,172.87398488898026],[\"Q\",698.079255756579,172.87398488898026,699.1318873355262,172.87398488898026],[\"Q\",700.1845189144736,172.87398488898026,700.7108347039473,172.87398488898026],[\"Q\",701.237150493421,172.87398488898026,702.2897820723683,172.87398488898026],[\"Q\",703.3424136513157,172.87398488898026,704.3950452302631,173.40030067845396],[\"Q\",705.4476768092105,173.92661646792763,707.0266241776316,173.92661646792763],[\"Q\",708.6055715460526,173.92661646792763,710.7108347039473,174.979248046875],[\"Q\",712.8160978618421,176.03187962582237,713.8687294407894,176.03187962582237],[\"Q\",714.9213610197368,176.03187962582237,716.5003083881579,176.03187962582237],[\"Q\",718.079255756579,176.03187962582237,719.658203125,176.55819541529604],[\"L\",721.257150493421,177.10451120476975]]}]}', 0),
(2, '2', '{\"version\":\"5.3.0\",\"objects\":[]}', 1),
(3, '3', NULL, 2);

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `log_type` varchar(20) NOT NULL DEFAULT 'INFO',
  `device_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('floor_plan_image', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Operator','Viewer') NOT NULL DEFAULT 'Admin',
  `profile_pic` varchar(255) DEFAULT 'default_avatar.png',
  `telegram_token` varchar(255) DEFAULT NULL,
  `telegram_chat_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `profile_pic`, `telegram_token`, `telegram_chat_id`, `created_at`) VALUES
(1, 'adming', 'admin', 'Admin', 'user_1_1772768482.png', '8738827547:AAHpMvEWeAWywYn0qe8KuHhkjm4NAiw6KA0', '6979743598', '2026-03-06 03:00:00'),
(2, 'Oliver', 'admin', 'Viewer', 'default_avatar.png', NULL, NULL, '2026-03-10 02:54:34'),
(3, 'Charlie', 'admin', 'Operator', 'default_avatar.png', NULL, NULL, '2026-03-10 02:55:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alert_logs`
--
ALTER TABLE `alert_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `current_meter`
--
ALTER TABLE `current_meter`
  ADD PRIMARY KEY (`id`),
  ADD KEY `device_id` (`device_id`);

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `device_data_history`
--
ALTER TABLE `device_data_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `floors`
--
ALTER TABLE `floors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alert_logs`
--
ALTER TABLE `alert_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `current_meter`
--
ALTER TABLE `current_meter`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `device_data_history`
--
ALTER TABLE `device_data_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `floors`
--
ALTER TABLE `floors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
