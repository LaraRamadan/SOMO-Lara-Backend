-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 02:20 PM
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
-- Database: `somo_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `activity_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recorded_date` date NOT NULL,
  `sleep_hours` decimal(4,2) DEFAULT NULL,
  `steps_count` int(10) UNSIGNED DEFAULT NULL,
  `activity_minutes` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`activity_id`, `user_id`, `recorded_date`, `sleep_hours`, `steps_count`, `activity_minutes`, `created_at`) VALUES
(1, 9, '2026-10-11', 7.50, 6000, 30, '2026-12-10 21:21:05');

-- --------------------------------------------------------

--
-- Table structure for table `ai_analysis_results`
--

CREATE TABLE `ai_analysis_results` (
  `analysis_id` int(11) NOT NULL,
  `routine_id` int(11) NOT NULL,
  `risk_status` enum('stable','risk_detected','insufficient_data') NOT NULL DEFAULT 'stable',
  `assessment_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `recommendation_summary` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `time_slot` time NOT NULL,
  `status` enum('pending','approved','rejected','completed','canceled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `patient_id`, `doctor_id`, `appointment_date`, `time_slot`, `status`, `created_at`) VALUES
(1, 9, 2, '2026-12-12', '22:31:00', 'approved', '2026-12-11 14:31:58'),
(2, 8, 10, '2026-12-26', '13:12:00', 'approved', '2026-12-11 15:12:10'),
(3, 8, 3, '2027-01-04', '16:38:00', 'approved', '2026-12-11 18:38:06'),
(4, 9, 10, '2026-12-18', '04:20:00', 'approved', '2026-12-12 19:20:59'),
(5, 9, 10, '2027-01-09', '13:28:00', 'approved', '2026-12-12 19:28:08'),
(6, 9, 10, '2026-12-24', '20:01:00', 'approved', '2026-12-17 13:01:49'),
(7, 9, 10, '2027-01-02', '21:08:00', 'pending', '2026-12-17 13:08:24');

-- --------------------------------------------------------

--
-- Table structure for table `daily_routines`
--

CREATE TABLE `daily_routines` (
  `routine_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `entry_date` datetime DEFAULT current_timestamp(),
  `activity_level` varchar(50) DEFAULT NULL,
  `sleep_hours` decimal(4,1) DEFAULT NULL,
  `blood_pressure` varchar(20) DEFAULT NULL,
  `blood_sugar` decimal(5,2) DEFAULT NULL,
  `symptoms` text DEFAULT NULL,
  `medications_taken` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `notification_type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `appointment_id`, `notification_type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 9, 5, 'appointment_created', 'Appointment request submitted', 'Your appointment request has been submitted successfully.', 0, '2026-12-12 19:28:08'),
(2, 10, 5, 'new_appointment_request', 'New appointment request', 'You have received a new appointment request.', 0, '2026-12-12 19:28:08'),
(3, 9, 4, 'appointment_status', 'Appointment Approved', 'Your appointment has been approved.', 0, '2026-12-14 19:55:42'),
(4, 8, 3, 'appointment_status', 'Appointment Approved', 'Your appointment has been approved.', 0, '2026-12-16 18:16:06'),
(5, 8, 2, 'appointment_status', 'Appointment Approved', 'Your appointment has been approved.', 0, '2026-12-16 18:21:08'),
(6, 9, 5, 'appointment_status', 'Appointment Approved', 'Your appointment has been approved.', 1, '2026-12-16 18:24:41'),
(7, 9, 6, 'appointment_created_by_secretary', 'Appointment Created', 'An appointment has been created for you by the secretary.', 1, '2026-12-17 13:01:49'),
(8, 10, 6, 'new_appointment_request', 'New Appointment Request', 'A new appointment has been created by the secretary.', 0, '2026-12-17 13:01:49'),
(9, 9, 6, 'appointment_status', 'Appointment Approved', 'Your appointment has been approved.', 1, '2026-12-17 13:04:09'),
(10, 9, 7, 'appointment_created', 'Appointment request submitted', 'Your appointment request has been submitted successfully.', 0, '2026-12-17 13:08:24'),
(11, 10, 7, 'new_appointment_request', 'New appointment request', 'You have received a new appointment request.', 0, '2026-12-17 13:08:24');

-- --------------------------------------------------------

--
-- Table structure for table `patient_profiles`
--

CREATE TABLE `patient_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('male','female') NOT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `chronic_diseases` text DEFAULT NULL,
  `is_senior_mode` tinyint(1) DEFAULT 0,
  `address` varchar(255) NOT NULL,
  `updated_at` varchar(255) NOT NULL,
  `created_at` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient_profiles`
--

INSERT INTO `patient_profiles` (`profile_id`, `user_id`, `date_of_birth`, `gender`, `height`, `weight`, `allergies`, `chronic_diseases`, `is_senior_mode`, `address`, `updated_at`, `created_at`) VALUES
(1, 8, '1994-10-20', 'female', 170.00, 70.00, 'no', 'no', 0, 'lkdvsva', '', ''),
(2, 9, '1997-06-20', 'female', 190.00, 86.00, 'lactoze', 'nothing', 0, 'wswagwg', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `risk_indicators`
--

CREATE TABLE `risk_indicators` (
  `risk_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `risk_score` decimal(5,4) NOT NULL,
  `risk_level` enum('low','medium','high') NOT NULL,
  `prediction_horizon` varchar(50) NOT NULL,
  `main_factors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`main_factors`)),
  `model_version` varchar(100) NOT NULL,
  `generated_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `user_name` varchar(150) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('patient','doctor','secretary','admin') NOT NULL DEFAULT 'patient',
  `national_id` varchar(10) NOT NULL,
  `phone_number` varchar(30) NOT NULL,
  `created_at` varchar(255) NOT NULL,
  `updated_at` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `user_name`, `full_name`, `email`, `password_hash`, `role`, `national_id`, `phone_number`, `created_at`, `updated_at`) VALUES
(1, 'mohammed', 'mohammed rr', 'Mohamed@gmail.com', '12345', 'patient', '0214569', '07958263', '', ''),
(2, 'tala ', 'Tala Ramadan', 'Teto@gmail.com', '8596321', 'doctor', '03214', '079635512', '', ''),
(3, 'may', 'may raft', 'may@gmail.com', '$2y$10$je6NKQSz1fTN3PK1WDp7yuKQz89T3o8K8e/lyxbhUAqUBL9iP4Cdi', 'doctor', '6523000', '079852230', '', ''),
(4, 'rama', 'rama raft', 'rama@gmail.com', '$2y$10$IsiLHjZVTj6kzePC6Gpwcekmws/M.Iz3oV7aZug9whYUUG8lu7IyK', 'secretary', '852147', '07985231', '', ''),
(5, 'lara', 'lara lolo', 'lara@gmail.com', '$2y$10$23C7FIxaV50JJQwAMkHZf.s1vLC0vDtIaWoNt1BODxcKDxIdRTbuq', 'patient', '123456', '0796325', '', ''),
(6, 'لارا', 'لارا رمضان', 'lararamadan@gmail.com', '$2y$10$.k5Zs7UgvCWM/o8IgXRzTeaN77wTCzfYSfleZNRM8BpYOESStdQMK', 'patient', '1223456', '0796325', '', ''),
(7, 'Hassan', 'Hassan Ramadan', 'hassan@gimail.com', '$2y$10$vyNfq8D5IXphOloPemUT/Ob/poBGRWribOvullC/tXgdRXhJppmou', 'patient', '7458962', '0798632510', '', ''),
(8, 'dana', 'Dana dd', 'dd@gmail.com', '$2y$10$rBCbQ1NndHKCKR95SSRb0u0tD5Eqrgy.EEZ5UXHbRQYOZ68uXnj6.', 'patient', '0123654', '985632', '', ''),
(9, 'laraRamadan', 'Lara Ramadan', 'lloloo@gmail.com', '$2y$10$VEznGFsIzhkDW4LOVXER.ejBDGJbhprChpfhwz/lcklQz8nJIPkgO', 'patient', '1234567894', '0122152', '', ''),
(10, 'ali', 'ali kul', 'alikul@gmail.com', '$2y$10$BcAsBl9M71hWTg9dcdWMSOobdJTNS2BX3ey62I6BAi6V930IBczb.', 'doctor', '1236547896', '07965832', '', ''),
(11, 'rana', 'rana mm', 'rana@gmail.com', '$2y$10$PfNfqXv/cwLrf23SmtzSeuIaNLC4rlphKNRze4jv1q8uPV9PDZdzK', 'secretary', '7458962214', '0796325', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `vital_readings`
--

CREATE TABLE `vital_readings` (
  `reading_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `blood_pressure_systolic` smallint(5) UNSIGNED DEFAULT NULL,
  `blood_pressure_diastolic` smallint(5) UNSIGNED DEFAULT NULL,
  `blood_sugar` decimal(6,2) DEFAULT NULL,
  `heart_rate` smallint(5) UNSIGNED DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `measured_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vital_readings`
--

INSERT INTO `vital_readings` (`reading_id`, `user_id`, `blood_pressure_systolic`, `blood_pressure_diastolic`, `blood_sugar`, `heart_rate`, `weight`, `measured_at`, `created_at`) VALUES
(1, 9, 120, 80, 100.00, 75, 70.00, '2026-12-10 22:08:45', '2026-12-10 21:08:45'),
(2, 9, 120, 80, 110.00, 75, 70.00, '2026-12-12 18:12:34', '2026-12-12 17:12:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`activity_id`),
  ADD UNIQUE KEY `uq_activity_user_date` (`user_id`,`recorded_date`),
  ADD KEY `idx_activity_logs_user_id` (`user_id`),
  ADD KEY `idx_activity_logs_recorded_date` (`recorded_date`);

--
-- Indexes for table `ai_analysis_results`
--
ALTER TABLE `ai_analysis_results`
  ADD PRIMARY KEY (`analysis_id`),
  ADD UNIQUE KEY `routine_id` (`routine_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD UNIQUE KEY `unique_doctor_slot` (`doctor_id`,`appointment_date`,`time_slot`),
  ADD UNIQUE KEY `unique_patient_slot` (`patient_id`,`appointment_date`,`time_slot`);

--
-- Indexes for table `daily_routines`
--
ALTER TABLE `daily_routines`
  ADD PRIMARY KEY (`routine_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notifications_user_id` (`user_id`),
  ADD KEY `idx_notifications_appointment_id` (`appointment_id`),
  ADD KEY `idx_notifications_is_read` (`is_read`);

--
-- Indexes for table `patient_profiles`
--
ALTER TABLE `patient_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `risk_indicators`
--
ALTER TABLE `risk_indicators`
  ADD PRIMARY KEY (`risk_id`),
  ADD KEY `idx_risk_indicators_user_id` (`user_id`),
  ADD KEY `idx_risk_indicators_generated_at` (`generated_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `unique_email` (`email`) USING BTREE;

--
-- Indexes for table `vital_readings`
--
ALTER TABLE `vital_readings`
  ADD PRIMARY KEY (`reading_id`),
  ADD KEY `idx_vital_readings_user_id` (`user_id`),
  ADD KEY `idx_vital_readings_measured_at` (`measured_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `activity_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_analysis_results`
--
ALTER TABLE `ai_analysis_results`
  MODIFY `analysis_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `patient_profiles`
--
ALTER TABLE `patient_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `risk_indicators`
--
ALTER TABLE `risk_indicators`
  MODIFY `risk_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `vital_readings`
--
ALTER TABLE `vital_readings`
  MODIFY `reading_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ai_analysis_results`
--
ALTER TABLE `ai_analysis_results`
  ADD CONSTRAINT `ai_analysis_results_ibfk_1` FOREIGN KEY (`routine_id`) REFERENCES `daily_routines` (`routine_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `daily_routines`
--
ALTER TABLE `daily_routines`
  ADD CONSTRAINT `daily_routines_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `patient_profiles`
--
ALTER TABLE `patient_profiles`
  ADD CONSTRAINT `patient_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `risk_indicators`
--
ALTER TABLE `risk_indicators`
  ADD CONSTRAINT `fk_risk_indicators_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `vital_readings`
--
ALTER TABLE `vital_readings`
  ADD CONSTRAINT `fk_vital_readings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
