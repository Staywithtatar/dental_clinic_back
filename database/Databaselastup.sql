-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 25, 2025 at 03:11 PM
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
-- Database: `dental_clinic`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

CREATE TABLE `appointment` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `dentist_id` int(11) DEFAULT NULL COMMENT 'ทันตแพทย์ที่รับเคส',
  `appointment_date` date NOT NULL,
  `appointment_time` time DEFAULT NULL,
  `status` enum('pending','assigned','confirmed','in_progress','completed','cancelled','no_show') DEFAULT 'pending',
  `notes` text DEFAULT NULL COMMENT 'หมายเหตุจากผู้ป่วย',
  `assigned_by` int(11) DEFAULT NULL COMMENT 'หัวหน้าแพทย์ที่มอบหมายงาน',
  `assigned_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL COMMENT 'เวลาที่ทันตแพทย์ยืนยันรับเคส',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointment`
--

INSERT INTO `appointment` (`id`, `patient_id`, `service_id`, `dentist_id`, `appointment_date`, `appointment_time`, `status`, `notes`, `assigned_by`, `assigned_at`, `confirmed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, '2025-10-15', '10:00:00', 'confirmed', 'ต้องการตรวจสุขภาพฟันทั่วไป', 1, '2025-10-06 20:12:13', NULL, '2025-10-06 20:12:13', '2025-10-06 20:12:13'),
(2, 2, 2, 2, '2025-10-16', '14:00:00', 'assigned', 'ฟันผุต้องการอุดฟัน', 1, '2025-10-06 20:12:13', NULL, '2025-10-06 20:12:13', '2025-10-06 20:12:13'),
(3, 3, 3, NULL, '2025-10-17', '09:00:00', 'pending', 'หินปูนเยอะต้องการขูดหินปูน', NULL, NULL, NULL, '2025-10-06 20:12:13', '2025-10-06 20:12:13'),
(4, 4, 5, 3, '2025-10-18', '13:00:00', 'confirmed', 'ปรึกษาเรื่องรากฟันเทียม', 1, '2025-10-06 20:12:13', NULL, '2025-10-06 20:12:13', '2025-10-06 20:12:13'),
(11, 1, 1, 1, '2025-10-26', '10:00:00', 'assigned', 'test', NULL, NULL, NULL, '2025-10-24 21:09:53', '2025-10-24 21:20:33'),
(12, 5, 1, 1, '2025-10-25', NULL, 'assigned', '', NULL, NULL, NULL, '2025-10-24 21:10:06', '2025-10-25 12:56:41');

-- --------------------------------------------------------

--
-- Table structure for table `dentist`
--

CREATE TABLE `dentist` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `license_number` varchar(50) NOT NULL COMMENT 'เลขใบประกอบวิชาชีพ',
  `specialization` varchar(100) DEFAULT NULL COMMENT 'ความเชี่ยวชาญพิเศษ',
  `status` enum('active','inactive','on_leave') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dentist`
--

INSERT INTO `dentist` (`id`, `name`, `email`, `phone`, `license_number`, `specialization`, `status`, `created_at`) VALUES
(1, 'ทพ.สมชาย ใจดี', 'somchai@clinic.com', '0898765432', 'D-23456', 'ทันตกรรมทั่วไป', 'active', '2025-10-06 20:12:13'),
(2, 'ทพญ.นภา สวยงาม', 'napa@clinic.com', '0887654321', 'D-34567', 'จัดฟัน', 'active', '2025-10-06 20:12:13'),
(3, 'ทพ.ไมค์ รักงาน', 'mike@clinic.com', '0876543210', 'D-45678', 'รากฟันเทียม', 'active', '2025-10-06 20:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `head_dentist`
--

CREATE TABLE `head_dentist` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `license_number` varchar(50) NOT NULL COMMENT 'เลขใบประกอบวิชาชีพ',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `head_dentist`
--

INSERT INTO `head_dentist` (`id`, `name`, `email`, `phone`, `license_number`, `created_at`) VALUES
(1, 'ทพญ.สุดา จันทร์เจ้า', 'suda.head@clinic.com', '0812345678', 'D-12345', '2025-10-06 20:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('new_appointment','assignment','confirmation','reminder','cancellation') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `related_appointment_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

CREATE TABLE `patient` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `address` text DEFAULT NULL,
  `medical_history` text DEFAULT NULL COMMENT 'ประวัติการแพ้ยา/โรคประจำตัว',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patient`
--

INSERT INTO `patient` (`id`, `name`, `email`, `phone`, `date_of_birth`, `gender`, `address`, `medical_history`, `created_at`) VALUES
(1, 'คุณสมชาย ใจดี', 'somchai.patient@email.com', '0811111111', '1990-05-15', 'male', '123 ถ.สุขุมวิท กรุงเทพฯ', NULL, '2025-10-06 20:12:13'),
(2, 'คุณสมหญิง สวยงาม', 'somying@email.com', '0822222222', '1995-08-20', 'female', '456 ถ.รัชดา กรุงเทพฯ', NULL, '2025-10-06 20:12:13'),
(3, 'คุณณัฐพล มีสุข', 'nattapon@email.com', '0833333333', '1988-12-10', 'male', '789 ถ.พระราม 9 กรุงเทพฯ', NULL, '2025-10-06 20:12:13'),
(4, 'คุณวิภา เก่งงาน', 'wipa@email.com', '0844444444', '1992-03-25', 'female', '321 ถ.ลาดพร้าว กรุงเทพฯ', NULL, '2025-10-06 20:12:13'),
(5, 'กรวรรณ ซอมกอง', 'ryansatc@gmail.com', '0888888889', NULL, NULL, NULL, NULL, '2025-10-06 21:53:13'),
(6, 'Test User', 'test@test.com', '081-234-5678', NULL, NULL, NULL, NULL, '2025-10-24 19:53:01'),
(7, 'Head Dentist', 'head@clinic.com', '081-234-5678', NULL, NULL, NULL, NULL, '2025-10-24 19:54:02');

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `id` int(11) NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL COMMENT 'ระยะเวลาโดยประมาณ (นาที)',
  `price` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`id`, `service_name`, `description`, `duration_minutes`, `price`, `is_active`, `created_at`) VALUES
(1, 'ตรวจสุขภาพฟัน', 'ตรวจสภาพฟันและสุขภาพช่องปากทั่วไป', 30, 300.00, 1, '2025-10-06 20:12:13'),
(2, 'อุดฟัน', 'อุดฟันผุ ฟันแตก', 45, 500.00, 1, '2025-10-06 20:12:13'),
(3, 'ขูดหินปูน', 'ทำความสะอาดหินปูนและคราบพลัค', 45, 800.00, 1, '2025-10-06 20:12:13'),
(4, 'ถอนฟัน', 'ถอนฟันที่ชำรุดหรือไม่สามารถรักษาได้', 30, 600.00, 1, '2025-10-06 20:12:13'),
(5, 'รากฟันเทียม', 'ฝังรากฟันเทียมทดแทนฟันที่หลุด', 120, 25000.00, 1, '2025-10-06 20:12:13'),
(6, 'จัดฟัน', 'จัดฟันด้วยเครื่องมือจัดฟัน', 60, 3000.00, 1, '2025-10-06 20:12:13'),
(7, 'ฟอกสีฟัน', 'ทำให้ฟันขาวสะอาด', 60, 3500.00, 1, '2025-10-06 20:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `treatment_history`
--

CREATE TABLE `treatment_history` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `treatment_date` date NOT NULL,
  `diagnosis` text NOT NULL COMMENT 'การวินิจฉัย',
  `treatment_provided` text NOT NULL COMMENT 'การรักษาที่ทำ',
  `medications` text DEFAULT NULL COMMENT 'ยาที่สั่ง',
  `next_appointment_notes` text DEFAULT NULL COMMENT 'คำแนะนำสำหรับการนัดครั้งต่อไป',
  `cost` decimal(10,2) DEFAULT NULL COMMENT 'ค่าใช้จ่ายจริง',
  `notes` text DEFAULT NULL COMMENT 'หมายเหตุเพิ่มเติม',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `treatment_history`
--

INSERT INTO `treatment_history` (`id`, `appointment_id`, `dentist_id`, `patient_id`, `service_id`, `treatment_date`, `diagnosis`, `treatment_provided`, `medications`, `next_appointment_notes`, `cost`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, '2025-10-10', 'พบฟันผุเล็กน้อย ตำแหน่งฟันกราม', 'ตรวจสุขภาพฟันทั่วไป แนะนำการดูแลฟัน', 'ไม่มี', NULL, 300.00, NULL, '2025-10-06 20:12:13', '2025-10-06 20:12:13');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'ควรใช้ password_hash() ใน PHP',
  `email` varchar(100) NOT NULL,
  `role` enum('head_dentist','dentist','patient') NOT NULL,
  `ref_id` int(11) NOT NULL COMMENT 'อ้างอิงไปยัง ID ในตารางตาม role',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `password`, `email`, `role`, `ref_id`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'head01', '$2y$10$W.qIhFmHewf4yLfvVW1FZuIn8hC4aXVTjDp4BiaP.r/4J9WP/4azy', 'suda.head@clinic.com', 'head_dentist', 1, 1, '2025-10-25 12:56:29', '2025-10-06 20:12:13'),
(2, 'dentist01', '$2y$10$W.qIhFmHewf4yLfvVW1FZuIn8hC4aXVTjDp4BiaP.r/4J9WP/4azy', 'somchai@clinic.com', 'dentist', 1, 1, '2025-10-24 20:51:25', '2025-10-06 20:12:13'),
(3, 'dentist02', '$2y$10$example_hash_3', 'napa@clinic.com', 'dentist', 2, 1, NULL, '2025-10-06 20:12:13'),
(4, 'dentist03', '$2y$10$example_hash_4', 'mike@clinic.com', 'dentist', 3, 1, NULL, '2025-10-06 20:12:13'),
(5, 'patient01', '$2y$10$example_hash_5', 'somchai.patient@email.com', 'patient', 1, 1, NULL, '2025-10-06 20:12:13'),
(6, 'patient02', '$2y$10$example_hash_6', 'somying@email.com', 'patient', 2, 1, NULL, '2025-10-06 20:12:13'),
(7, 'patient03', '$2y$10$example_hash_7', 'nattapon@email.com', 'patient', 3, 1, NULL, '2025-10-06 20:12:13'),
(8, 'patient04', '$2y$10$example_hash_8', 'wipa@email.com', 'patient', 4, 1, NULL, '2025-10-06 20:12:13'),
(9, 'ryansatc', '$2y$10$W.qIhFmHewf4yLfvVW1FZuIn8hC4aXVTjDp4BiaP.r/4J9WP/4azy', 'ryansatc@gmail.com', 'patient', 5, 1, '2025-10-24 21:08:22', '2025-10-06 21:53:13'),
(10, 'testuser', '$2y$10$.adx8TnIT2mdueSdhFn/C.EBo5iKNFw0Kylp//PucXwVHYTZYcrgC', 'test@test.com', 'patient', 6, 1, '2025-10-24 20:21:19', '2025-10-24 19:53:01'),
(11, 'headadmin', '$2y$10$c7PSg5vqJhlpvSIUz4f3Q.rzQVrUar.wGVjglj89x1N/RGXVxFswe', 'head@clinic.com', 'patient', 7, 1, NULL, '2025-10-24 19:54:02');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_appointment_full`
-- (See below for the actual view)
--
CREATE TABLE `v_appointment_full` (
`appointment_id` int(11)
,`appointment_date` date
,`appointment_time` time
,`status` enum('pending','assigned','confirmed','in_progress','completed','cancelled','no_show')
,`patient_name` varchar(100)
,`patient_phone` varchar(20)
,`service_name` varchar(100)
,`duration_minutes` int(11)
,`price` decimal(10,2)
,`dentist_name` varchar(100)
,`specialization` varchar(100)
,`assigned_by_name` varchar(100)
,`created_at` timestamp
,`confirmed_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_dentist_performance`
-- (See below for the actual view)
--
CREATE TABLE `v_dentist_performance` (
`dentist_id` int(11)
,`dentist_name` varchar(100)
,`total_treatments` bigint(21)
,`total_appointments` bigint(21)
,`total_revenue` decimal(32,2)
,`avg_treatment_cost` decimal(14,6)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_treatment_history_full`
-- (See below for the actual view)
--
CREATE TABLE `v_treatment_history_full` (
`treatment_id` int(11)
,`treatment_date` date
,`patient_name` varchar(100)
,`dentist_name` varchar(100)
,`service_name` varchar(100)
,`diagnosis` text
,`treatment_provided` text
,`cost` decimal(10,2)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Structure for view `v_appointment_full`
--
DROP TABLE IF EXISTS `v_appointment_full`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_appointment_full`  AS SELECT `a`.`id` AS `appointment_id`, `a`.`appointment_date` AS `appointment_date`, `a`.`appointment_time` AS `appointment_time`, `a`.`status` AS `status`, `p`.`name` AS `patient_name`, `p`.`phone` AS `patient_phone`, `s`.`service_name` AS `service_name`, `s`.`duration_minutes` AS `duration_minutes`, `s`.`price` AS `price`, `d`.`name` AS `dentist_name`, `d`.`specialization` AS `specialization`, `h`.`name` AS `assigned_by_name`, `a`.`created_at` AS `created_at`, `a`.`confirmed_at` AS `confirmed_at` FROM ((((`appointment` `a` join `patient` `p` on(`a`.`patient_id` = `p`.`id`)) join `service` `s` on(`a`.`service_id` = `s`.`id`)) left join `dentist` `d` on(`a`.`dentist_id` = `d`.`id`)) left join `head_dentist` `h` on(`a`.`assigned_by` = `h`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_dentist_performance`
--
DROP TABLE IF EXISTS `v_dentist_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_dentist_performance`  AS SELECT `d`.`id` AS `dentist_id`, `d`.`name` AS `dentist_name`, count(distinct `th`.`id`) AS `total_treatments`, count(distinct `a`.`id`) AS `total_appointments`, sum(`th`.`cost`) AS `total_revenue`, avg(`th`.`cost`) AS `avg_treatment_cost` FROM ((`dentist` `d` left join `treatment_history` `th` on(`d`.`id` = `th`.`dentist_id`)) left join `appointment` `a` on(`d`.`id` = `a`.`dentist_id`)) GROUP BY `d`.`id`, `d`.`name` ;

-- --------------------------------------------------------

--
-- Structure for view `v_treatment_history_full`
--
DROP TABLE IF EXISTS `v_treatment_history_full`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_treatment_history_full`  AS SELECT `th`.`id` AS `treatment_id`, `th`.`treatment_date` AS `treatment_date`, `p`.`name` AS `patient_name`, `d`.`name` AS `dentist_name`, `s`.`service_name` AS `service_name`, `th`.`diagnosis` AS `diagnosis`, `th`.`treatment_provided` AS `treatment_provided`, `th`.`cost` AS `cost`, `th`.`created_at` AS `created_at` FROM (((`treatment_history` `th` join `patient` `p` on(`th`.`patient_id` = `p`.`id`)) join `dentist` `d` on(`th`.`dentist_id` = `d`.`id`)) join `service` `s` on(`th`.`service_id` = `s`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `dentist_id` (`dentist_id`),
  ADD KEY `assigned_by` (`assigned_by`),
  ADD KEY `appointment_date` (`appointment_date`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `dentist`
--
ALTER TABLE `dentist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `license_number` (`license_number`);

--
-- Indexes for table `head_dentist`
--
ALTER TABLE `head_dentist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `license_number` (`license_number`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `fk_notification_appointment` (`related_appointment_id`);

--
-- Indexes for table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `phone` (`phone`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `treatment_history`
--
ALTER TABLE `treatment_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `dentist_id` (`dentist_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `treatment_date` (`treatment_date`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role` (`role`),
  ADD KEY `ref_id` (`ref_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointment`
--
ALTER TABLE `appointment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `dentist`
--
ALTER TABLE `dentist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `head_dentist`
--
ALTER TABLE `head_dentist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `patient`
--
ALTER TABLE `patient`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `treatment_history`
--
ALTER TABLE `treatment_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointment`
--
ALTER TABLE `appointment`
  ADD CONSTRAINT `fk_appointment_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `head_dentist` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_appointment_dentist` FOREIGN KEY (`dentist_id`) REFERENCES `dentist` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_appointment_patient` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appointment_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`);

--
-- Constraints for table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `fk_notification_appointment` FOREIGN KEY (`related_appointment_id`) REFERENCES `appointment` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `treatment_history`
--
ALTER TABLE `treatment_history`
  ADD CONSTRAINT `fk_treatment_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_treatment_dentist` FOREIGN KEY (`dentist_id`) REFERENCES `dentist` (`id`),
  ADD CONSTRAINT `fk_treatment_patient` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`id`),
  ADD CONSTRAINT `fk_treatment_service` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
