-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 07 ديسمبر 2025 الساعة 22:27
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sbul_transport_system`
--

-- --------------------------------------------------------

--
-- بنية الجدول `api_logs`
--

CREATE TABLE `api_logs` (
  `id` int(11) NOT NULL,
  `endpoint` varchar(255) NOT NULL,
  `request_method` varchar(10) NOT NULL,
  `response_time` decimal(10,3) NOT NULL,
  `status_code` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('mosque','area') NOT NULL,
  `address` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `locations`
--

INSERT INTO `locations` (`id`, `name`, `type`, `address`, `latitude`, `longitude`, `capacity`, `created_at`) VALUES
(1, 'جامع الملك فهد', 'mosque', 'الرياض، حي العليا', 24.71360000, 46.67530000, 5000, '2025-11-02 14:37:22'),
(2, 'جامع الأمير محمد بن عبدالعزيز', 'mosque', 'الرياض، حي الملز', 24.68770000, 46.72190000, 3000, '2025-11-02 14:37:22'),
(3, 'جامع الشيخ صالح الأالعربي', 'mosque', 'الرياض، حي الشفا', 24.64080000, 46.77280000, 2000, '2025-11-02 14:37:22'),
(4, 'منطقة العليا', 'area', 'الرياض، حي العليا', 24.71360000, 46.67530000, NULL, '2025-11-02 14:37:22'),
(5, 'منطقة الملز', 'area', 'الرياض، حي الملز', 24.68770000, 46.72190000, NULL, '2025-11-02 14:37:22'),
(6, 'منطقة الشفا', 'area', 'الرياض، حي الشفا', 24.64080000, 46.77280000, NULL, '2025-11-02 14:37:22');

-- --------------------------------------------------------

--
-- بنية الجدول `location_tracking`
--

CREATE TABLE `location_tracking` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('driver','prayer') NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `speed` decimal(5,2) DEFAULT 0.00,
  `accuracy` decimal(5,2) DEFAULT 0.00,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `location_tracking`
--

INSERT INTO `location_tracking` (`id`, `trip_id`, `user_id`, `user_type`, `latitude`, `longitude`, `speed`, `accuracy`, `timestamp`) VALUES
(1, 1, 2, 'driver', 24.71360000, 46.67530000, 30.00, 5.00, '2025-11-01 08:05:00'),
(2, 1, 3, 'prayer', 24.71360000, 46.67530000, 0.00, 5.00, '2025-11-01 08:05:00'),
(3, 2, 2, 'driver', 24.68770000, 46.72190000, 25.00, 4.50, '2025-11-01 09:40:00'),
(4, 1, 2, 'driver', 24.71360000, 46.67530000, 30.00, 5.00, '2025-11-01 08:05:00'),
(5, 1, 3, 'prayer', 24.71360000, 46.67530000, 0.00, 5.00, '2025-11-01 08:05:00'),
(6, 2, 2, 'driver', 24.68770000, 46.72190000, 25.00, 4.50, '2025-11-01 09:40:00'),
(7, 1, 2, 'driver', 24.71360000, 46.67530000, 30.00, 5.00, '2025-11-01 08:05:00'),
(8, 1, 3, 'prayer', 24.71360000, 46.67530000, 0.00, 5.00, '2025-11-01 08:05:00'),
(9, 2, 2, 'driver', 24.68770000, 46.72190000, 25.00, 4.50, '2025-11-01 09:40:00'),
(10, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:04:15'),
(11, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:04:54'),
(12, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:05:03'),
(13, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:05:04'),
(14, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:05:07'),
(15, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:06:16'),
(16, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:06:16'),
(17, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:06:28'),
(18, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:08:20'),
(19, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:08:21'),
(20, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:08:51'),
(21, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:09:21'),
(22, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:09:51'),
(23, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:10:21'),
(24, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:10:22'),
(25, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:10:52'),
(26, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:11:22'),
(27, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:11:52'),
(28, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:12:22'),
(29, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:12:52'),
(30, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:13:22'),
(31, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:13:52'),
(32, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:14:29'),
(33, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:14:52'),
(34, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:15:23'),
(35, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:16:15'),
(36, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:17:15'),
(37, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:18:15'),
(38, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:18:32'),
(39, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:18:34'),
(40, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:18:44'),
(41, 2, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:18:59'),
(42, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:19:14'),
(43, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:19:44'),
(44, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:20:14'),
(45, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:20:44'),
(46, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:21:15'),
(47, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:21:44'),
(48, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:22:14'),
(49, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:22:45'),
(50, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:23:15'),
(51, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:23:44'),
(52, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:24:14'),
(53, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:24:45'),
(54, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:25:14'),
(55, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:25:45'),
(56, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:26:14'),
(57, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:26:44'),
(58, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:27:14'),
(59, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:28:15'),
(60, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:29:10'),
(61, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:29:14'),
(62, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:29:33'),
(63, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:29:58'),
(64, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:29:59'),
(65, 2, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:30:01'),
(66, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:30:18'),
(67, 2, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:30:21'),
(68, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:30:48'),
(69, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:31:18'),
(70, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:31:48'),
(71, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:32:03'),
(72, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:33:49'),
(73, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:33:50'),
(74, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:34:21'),
(75, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:34:50'),
(76, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:35:20'),
(77, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:35:50'),
(78, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:36:21'),
(79, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:36:50'),
(80, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:37:21'),
(81, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:38:16'),
(82, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:38:34'),
(83, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:38:37'),
(84, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:39:07'),
(85, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:39:37'),
(86, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:40:08'),
(87, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:40:37'),
(88, 6, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 18:41:07'),
(89, 2, 2, 'driver', 12.86260250, 44.99067360, 0.00, 999.99, '2025-12-02 19:12:23');

-- --------------------------------------------------------

--
-- بنية الجدول `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `action_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `notifications`
--

INSERT INTO `notifications` (`id`, `related_id`, `user_id`, `title`, `message`, `type`, `is_read`, `read_at`, `action_url`, `created_at`) VALUES
(1, NULL, 3, 'تم إكمال الرحلة', 'تم إكمال رحلة النقل بنجاح. شكراً لاستخدام خدمة سُبل', 'success', 0, NULL, '', '2025-12-02 16:11:18'),
(2, NULL, 3, 'تحديث حالة الطلب', 'تم اعتماد طلبك وسيتم تعيين سائق قريباً', 'success', 0, NULL, 'request-details.php?id=3', '2025-12-02 18:00:04'),
(3, NULL, 3, 'تحديث حالة الطلب', 'تم رفض طلبك. يرجى المحاولة مرة أخرى', 'warning', 0, NULL, 'request-details.php?id=6', '2025-12-02 18:00:13');

-- --------------------------------------------------------

--
-- بنية الجدول `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pickup_address` text NOT NULL,
  `pickup_latitude` decimal(10,8) DEFAULT NULL,
  `pickup_longitude` decimal(11,8) DEFAULT NULL,
  `mosque_id` int(11) NOT NULL,
  `mosque_latitude` decimal(10,8) DEFAULT NULL,
  `mosque_longitude` decimal(11,8) DEFAULT NULL,
  `trip_type` enum('one_way','round_trip') NOT NULL,
  `requested_time` datetime NOT NULL,
  `return_time` datetime DEFAULT NULL,
  `passengers_count` int(11) DEFAULT 1,
  `special_notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
  `driver_id` int(11) DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `requests`
--

INSERT INTO `requests` (`id`, `user_id`, `pickup_address`, `pickup_latitude`, `pickup_longitude`, `mosque_id`, `mosque_latitude`, `mosque_longitude`, `trip_type`, `requested_time`, `return_time`, `passengers_count`, `special_notes`, `status`, `driver_id`, `admin_id`, `admin_notes`, `approved_at`, `created_at`, `updated_at`) VALUES
(1, 3, 'شارع العليا، الرياض', 24.71360000, 46.67530000, 1, 24.71360000, 46.67530000, 'one_way', '2025-11-01 08:00:00', NULL, 2, 'لا يوجد ملاحظات', 'approved', 2, 1, NULL, NULL, '2025-11-02 15:38:06', '2025-12-02 18:10:54'),
(2, 3, 'حي الملز، الرياض', 24.68770000, 46.72190000, 2, 24.68770000, 46.72190000, 'round_trip', '2025-11-01 09:30:00', '2025-11-01 12:30:00', 3, 'مع مرافق', 'completed', 2, 1, NULL, NULL, '2025-11-02 15:38:06', '2025-12-02 18:11:05'),
(3, 3, 'حي الشفا، الرياض', 24.64080000, 46.77280000, 3, 24.64080000, 46.77280000, 'one_way', '2025-11-02 07:45:00', NULL, 1, 'مقعد أمامي', 'approved', 2, 1, '', '2025-12-02 18:00:04', '2025-11-02 15:38:06', '2025-12-02 18:11:15'),
(4, 3, 'شارع العليا، الرياض', 24.71360000, 46.67530000, 1, 24.71360000, 46.67530000, 'one_way', '2025-11-01 08:00:00', NULL, 2, 'لا يوجد ملاحظات', 'approved', 2, 1, NULL, NULL, '2025-11-02 15:39:22', '2025-12-02 18:11:27'),
(5, 3, 'حي الملز، الرياض', 24.68770000, 46.72190000, 2, 24.68770000, 46.72190000, 'round_trip', '2025-11-01 09:30:00', '2025-11-01 12:30:00', 3, 'مع مرافق', 'approved', 2, 1, NULL, NULL, '2025-11-02 15:39:22', '2025-12-02 18:11:36'),
(6, 3, 'حي الشفا، الرياض', 24.64080000, 46.77280000, 3, 24.64080000, 46.77280000, 'one_way', '2025-11-02 07:45:00', NULL, 1, 'مقعد أمامي', 'rejected', 2, 1, '', '2025-12-02 18:00:13', '2025-11-02 15:39:22', '2025-12-02 18:11:49'),
(7, 3, 'شارع العليا، الرياض', 24.71360000, 46.67530000, 1, 24.71360000, 46.67530000, 'one_way', '2025-11-01 08:00:00', NULL, 2, 'لا يوجد ملاحظات', 'approved', 2, 1, NULL, NULL, '2025-11-02 15:41:44', '2025-12-02 18:12:17'),
(8, 3, 'حي الملز، الرياض', 24.68770000, 46.72190000, 2, 24.68770000, 46.72190000, 'round_trip', '2025-11-01 09:30:00', '2025-11-01 12:30:00', 3, 'مع مرافق', 'approved', 2, 1, NULL, NULL, '2025-11-02 15:41:44', '2025-12-02 18:12:34'),
(9, 3, 'حي الشفا، الرياض', 24.64080000, 46.77280000, 3, 24.64080000, 46.77280000, 'one_way', '2025-11-02 07:45:00', NULL, 1, 'مقعد أمامي', 'pending', 2, NULL, NULL, NULL, '2025-11-02 15:41:44', '2025-12-02 18:12:49'),
(10, 3, 'd', 12.85432433, 44.94108373, 3, NULL, NULL, '', '2025-12-16 19:12:00', NULL, 1, 'ff', 'assigned', 2, 1, NULL, NULL, '2025-12-02 02:14:07', '2025-12-02 18:13:04'),
(11, 3, 'c', 12.86169311, 44.98341647, 3, NULL, NULL, 'round_trip', '2025-12-20 07:14:00', NULL, 1, 'xx', 'in_progress', 2, 1, NULL, NULL, '2025-12-02 02:14:33', '2025-12-02 18:13:19');

-- --------------------------------------------------------

--
-- بنية الجدول `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'site_name', 'نظام سُبل', 'اسم الموقع', '2025-11-02 14:37:22'),
(2, 'site_description', 'نظام إدارة نقل المصلين للمساجد', 'وصف الموقع', '2025-11-02 14:37:22'),
(3, 'max_passengers_per_trip', '4', 'الحد الأقصى لعدد الركاب في الرحلة الواحدة', '2025-11-02 14:37:22'),
(4, 'default_trip_radius_km', '50', 'نطاق الخدمة الافتراضي بالكيلومتر', '2025-11-02 14:37:22'),
(5, 'enable_gps_tracking', 'true', 'تفعيل تتبع GPS', '2025-11-02 14:37:22'),
(6, 'map_center_lat', '24.7136', 'خط العرض المركزي للخريطة', '2025-11-02 14:37:22'),
(7, 'map_center_lng', '46.6753', 'خط الطول المركزي للخريطة', '2025-11-02 14:37:22'),
(8, 'api_google_maps_key', '', 'مفتاح Google Maps API', '2025-11-02 14:37:22');

-- --------------------------------------------------------

--
-- بنية الجدول `trips`
--

CREATE TABLE `trips` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `status` enum('assigned','accepted','in_progress','completed','cancelled') DEFAULT 'assigned',
  `start_time` datetime DEFAULT NULL,
  `pickup_time` datetime DEFAULT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `return_time` datetime DEFAULT NULL,
  `completed_time` datetime DEFAULT NULL,
  `distance_km` decimal(8,2) DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT NULL,
  `driver_location_lat` decimal(10,8) DEFAULT NULL,
  `driver_location_lng` decimal(11,8) DEFAULT NULL,
  `driver_notes` text DEFAULT NULL,
  `driver_rating` tinyint(3) UNSIGNED DEFAULT NULL COMMENT '1-5',
  `prayer_rating` tinyint(3) UNSIGNED DEFAULT NULL COMMENT '1-5',
  `fare` decimal(8,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `trips`
--

INSERT INTO `trips` (`id`, `request_id`, `driver_id`, `status`, `start_time`, `pickup_time`, `arrival_time`, `return_time`, `completed_time`, `distance_km`, `duration_minutes`, `driver_location_lat`, `driver_location_lng`, `driver_notes`, `driver_rating`, `prayer_rating`, `fare`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'completed', '2025-11-01 08:00:00', '2025-11-01 08:05:00', '2025-11-01 08:20:00', NULL, '2025-11-01 08:25:00', 15.50, 25, 24.71360000, 46.67530000, 'وصلت في الوقت المحدد', 5, 5, 50.00, '2025-11-02 15:38:06', '2025-11-02 15:38:06'),
(2, 2, 2, 'completed', '2025-11-01 09:30:00', '2025-11-01 09:35:00', NULL, NULL, '2025-12-02 19:11:18', 20.00, 35, 12.86260250, 44.99067360, 'جارٍ التوصيل', NULL, NULL, 80.00, '2025-11-02 15:38:06', '2025-12-02 16:11:18'),
(3, 1, 2, 'completed', '2025-11-01 08:00:00', '2025-11-01 08:05:00', '2025-11-01 08:20:00', NULL, '2025-11-01 08:25:00', 15.50, 25, 24.71360000, 46.67530000, 'وصلت في الوقت المحدد', 5, 5, 50.00, '2025-11-02 15:39:22', '2025-11-02 15:39:22'),
(4, 2, 2, 'in_progress', '2025-11-01 09:30:00', '2025-11-01 09:35:00', NULL, NULL, NULL, 20.00, 35, 24.68770000, 46.72190000, 'جارٍ التوصيل', NULL, NULL, 80.00, '2025-11-02 15:39:22', '2025-11-02 15:39:22'),
(5, 1, 2, 'completed', '2025-11-01 08:00:00', '2025-11-01 08:05:00', '2025-11-01 08:20:00', NULL, '2025-11-01 08:25:00', 15.50, 25, 24.71360000, 46.67530000, 'وصلت في الوقت المحدد', 5, 5, 50.00, '2025-11-02 15:41:44', '2025-11-02 15:41:44'),
(6, 2, 2, 'in_progress', '2025-11-01 09:30:00', '2025-11-01 09:35:00', NULL, NULL, NULL, 20.00, 35, 12.86260250, 44.99067360, 'جارٍ التوصيل', NULL, NULL, 80.00, '2025-11-02 15:41:44', '2025-12-02 15:04:15');

-- --------------------------------------------------------

--
-- بنية الجدول `trip_ratings`
--

CREATE TABLE `trip_ratings` (
  `id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `trip_ratings`
--

INSERT INTO `trip_ratings` (`id`, `trip_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 2, 5, 'رحلة ممتازة، السائق محترف', '2025-11-02 15:41:44'),
(2, 1, 3, 4, 'المصلي متعاون ومرتب', '2025-11-02 15:41:44'),
(3, 2, 2, 3, 'الرحلة كانت عادية', '2025-11-02 15:41:44'),
(4, 2, 3, 4, '', '2025-12-02 16:47:52');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('prayer','driver','admin') NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `full_name`, `phone`, `address`, `profile_image`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@sbul.sa', '$2y$10$zxIhg9B6VoLIQqFrYUqI2eis.fFDbXKIKqIYEmQNkSzmmGYvvUeui', 'admin', 'مدير النظام', '+966501234567', 'الرياض، المملكة العربية السعودية', NULL, 'active', '2025-12-02 18:02:40', '2025-11-02 14:37:21', '2025-12-02 18:02:40'),
(2, 'driver1', 'driver1@sbul.sa', '$2y$10$zxIhg9B6VoLIQqFrYUqI2eis.fFDbXKIKqIYEmQNkSzmmGYvvUeui', 'driver', 'أحمد محمد السائق', '+966507654321', 'الرياض، حي العليا', NULL, 'active', '2025-12-02 16:13:28', '2025-11-02 14:37:22', '2025-12-02 16:13:28'),
(3, 'prayer1', 'prayer1@sbul.sa', '$2y$10$zxIhg9B6VoLIQqFrYUqI2eis.fFDbXKIKqIYEmQNkSzmmGYvvUeui', 'prayer', 'عبدالله أحمد المصلي', '+966503456789', 'الرياض، حي الملز', NULL, 'active', '2025-12-02 18:13:41', '2025-11-02 14:37:22', '2025-12-02 18:13:41'),
(4, 'محمد', 'mohammed123@gmail.com', '$2y$10$OJeM6DQpg1ezAzUcIRaXxu6W2bTL2Wg4NFhnV012V4m1BmQaQAkLG', 'prayer', 'محمد احمد', '588888', NULL, NULL, 'active', NULL, '2025-12-02 01:45:57', '2025-12-02 01:47:28');

-- --------------------------------------------------------

--
-- بنية الجدول `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('active','inactive','expired') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_logs`
--
ALTER TABLE `api_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_location` (`latitude`,`longitude`);

--
-- Indexes for table `location_tracking`
--
ALTER TABLE `location_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_trip_id` (`trip_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_timestamp` (`timestamp`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mosque_id` (`mosque_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_requested_time` (`requested_time`),
  ADD KEY `idx_admin_id` (`admin_id`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_setting_key` (`setting_key`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `idx_driver_id` (`driver_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_start_time` (`start_time`);

--
-- Indexes for table `trip_ratings`
--
ALTER TABLE `trip_ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trip_id` (`trip_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_last_activity` (`last_activity`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_logs`
--
ALTER TABLE `api_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `location_tracking`
--
ALTER TABLE `location_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `trip_ratings`
--
ALTER TABLE `trip_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `location_tracking`
--
ALTER TABLE `location_tracking`
  ADD CONSTRAINT `location_tracking_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `location_tracking_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`mosque_id`) REFERENCES `locations` (`id`),
  ADD CONSTRAINT `requests_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `system_logs`
--
ALTER TABLE `system_logs`
  ADD CONSTRAINT `system_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trips_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `trip_ratings`
--
ALTER TABLE `trip_ratings`
  ADD CONSTRAINT `trip_ratings_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`),
  ADD CONSTRAINT `trip_ratings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
