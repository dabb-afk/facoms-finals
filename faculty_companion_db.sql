-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 04, 2026 at 04:28 AM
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
-- Database: `faculty_companion_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `action` enum('Start','End') NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `details` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `department_heads`
--

CREATE TABLE `department_heads` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `leave_type` varchar(100) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 9, 'New Schedule Assigned', 'You were assigned: IT127 (CAPSTONE PROJECT 2) on Saturday 15:00-17:00 in room ID 2.', '/facoms/app/views/faculty/view_schedule.php', 1, '2025-11-01 04:08:55'),
(2, 6, 'New Schedule Assigned', 'You were assigned: IT110 (ADMINISTRATOR) on Saturday 17:00-18:00 in room ID 2.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-01 04:11:04'),
(3, 9, 'New Schedule Assigned', 'You were assigned: CS101 (DATA PREPARATION) on Saturday 13:00-15:00 in room ID 3.', '/facoms/app/views/faculty/view_schedule.php', 1, '2025-11-01 05:46:07'),
(4, 6, 'New Schedule Assigned', 'You were assigned: CS102 (DATA PREPARATION 2) on Monday 07:30-10:30 in room ID 3.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-01 06:11:58'),
(5, 11, 'New Schedule Assigned', 'You were assigned: IT110 (ADMINISTRATOR) on Wednesday 15:27-16:27 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-05 06:27:44'),
(6, 9, 'New Schedule Assigned', 'You were assigned: CS101 (DATA PREPARATION) on Wednesday 16:30-17:30 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-05 06:29:24'),
(7, 11, 'New Schedule Assigned', 'You were assigned: CS101 (asdasd) on Wednesday 15:31-16:31 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-05 06:31:33'),
(8, 9, 'New Schedule Assigned', 'You were assigned: CS102 (DATA PREPARATION) on Thursday 13:00-14:00 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-06 03:56:17'),
(9, 9, 'New Schedule Assigned', 'You were assigned: kingw102 (annex) on Thursday 14:00-16:00 in room ID 15.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-06 04:24:59'),
(10, 9, 'New Schedule Assigned', 'You were assigned: NSTP1 (sfsdfsd) on Friday 10:30-11:30 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-06 06:10:13'),
(11, 3, 'Room Reservation Approval Needed', 'Faculty fac111 FAC1 requested a room reservation for 2025-11-07 (07:30 - 10:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 06:47:46'),
(12, 3, 'Room Reservation Approval Needed', 'Faculty fac111 FAC1 requested a room reservation for 2025-11-07 (11:30 - 15:00).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 06:58:45'),
(13, 3, 'Room Reservation Approval Needed', 'Faculty Gilbert Bajacan requested a room reservation for 2025-11-07 (07:30 - 08:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 07:06:17'),
(14, 3, 'Room Reservation Approval Needed', 'Faculty fac111 FAC1 requested a room reservation for 2025-11-07 (07:30 - 10:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 07:20:48'),
(15, 3, 'Room Reservation Approval Needed', 'Faculty fac111 FAC1 requested a room reservation for 2025-11-07 (07:30 - 10:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 07:21:28'),
(16, 11, 'Reservation Approved', 'Your reservation for room ID 13 on 2025-11-07 has been approved.', '/facoms/app/views/faculty/view_reservations.php', 0, '2025-11-06 07:21:57'),
(17, 11, 'Reservation Declined', 'Your reservation for room ID 3 on 2025-11-07 was declined.', '/facoms/app/views/faculty/find_room.php', 0, '2025-11-06 07:22:32'),
(18, 3, 'Room Reservation Approval Needed', 'Faculty fac111 FAC1 requested a room reservation for 2025-11-07 (07:30 - 08:33).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-06 07:23:40'),
(19, 11, 'Reservation Approved', 'Your reservation for room ID 3 on 2025-11-07 has been approved.', '/facoms/app/views/faculty/view_reservations.php', 0, '2025-11-06 07:25:15'),
(20, 13, 'New Schedule Assigned', 'You were assigned: OJT (Student Internship Rpogram) on Wednesday 17:00-19:00 in room ID 14.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-11-12 08:05:31'),
(21, 3, 'Room Reservation Approval Needed', 'Faculty Gilbert Bajacan requested a room reservation for 2025-11-13 (07:30 - 08:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-11-12 08:13:39'),
(22, 9, 'Reservation Approved', 'Your reservation for room ID 15 on 2025-11-13 has been approved.', '/facoms/app/views/faculty/view_reservations.php', 0, '2025-11-12 08:15:38'),
(23, 3, 'Room Reservation Approval Needed', 'Faculty Gilbert Bajacan requested a room reservation for 2025-12-07 (07:30 - 10:30).', '/facoms/app/views/dh/room_reservations.php', 0, '2025-12-12 01:56:47'),
(24, 15, 'New Schedule Assigned', 'You were assigned: pop123 (Student Internship Rpogramasa) on Friday 10:20-12:30 in room ID 17.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-12 03:21:11'),
(25, 15, 'New Schedule Assigned', 'You were assigned: IT127 (Student Internship Rpogram) on Friday 07:07-10:30 in room ID 21.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-12 04:49:26'),
(26, 17, 'New Schedule Assigned', 'You were assigned: TES555 (TESTING SAMPLE) on Friday 07:33-10:30 in room ID 22.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-12 05:07:52'),
(27, 15, 'New Schedule Assigned', 'You were assigned: DAB211 (TEsting112) on Friday 21:00-23:00 in room ID 22.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 12:57:09'),
(28, 18, 'New Schedule Assigned', 'You were assigned: POP (Testing Scan) on Friday 21:40-00:00 in room ID 23.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 13:35:22'),
(29, 18, 'New Schedule Assigned', 'You were assigned: Test (code2) on Friday 21:50-00:00 in room ID 23.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 13:46:15'),
(30, 18, 'New Schedule Assigned', 'You were assigned: test2 (code2) on Friday 22:10-23:30 in room ID 23.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 13:58:30'),
(31, 18, 'New Schedule Assigned', 'You were assigned: uuu (opo21) on Friday 22:50-23:30 in room ID 24.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 14:45:28'),
(32, 18, 'New Schedule Assigned', 'You were assigned: last (lastone) on Friday 23:00-23:59 in room ID 25.', '/facoms/app/views/faculty/view_schedule.php', 0, '2025-12-26 14:59:09');

-- --------------------------------------------------------

--
-- Table structure for table `qrcodes`
--

CREATE TABLE `qrcodes` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `qr_value` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `report_type` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `status` enum('pending','in_review','resolved','closed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `room_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Waiting','Approved','Declined','Reserved','Cancelled') DEFAULT 'Waiting',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `schedule_id`, `room_id`, `faculty_id`, `date`, `time_start`, `time_end`, `reason`, `status`, `created_at`) VALUES
(12, NULL, 21, 15, '2025-12-12', '10:30:00', '11:00:00', 'Reserved via Find Room', 'Reserved', '2025-12-12 04:51:17'),
(13, NULL, 22, 17, '2025-12-12', '10:30:00', '11:00:00', 'Reserved via Find Room', 'Reserved', '2025-12-12 05:09:08');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `building` varchar(100) DEFAULT NULL,
  `room_number` varchar(50) DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `qr_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `building`, `room_number`, `capacity`, `created_at`, `qr_image`) VALUES
(21, 'ICT', '111', 50, '2025-12-12 04:48:26', 'app/public/assets/uploads/qr/room_21.png'),
(22, 'TES', '123', 50, '2025-12-12 05:06:16', 'app/public/assets/uploads/qr/room_22.png'),
(28, 'ppp', '321', 50, '2025-12-28 13:12:17', 'app/public/assets/uploads/qr/room_28.png');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `academic_period` varchar(100) DEFAULT NULL,
  `course_code` varchar(50) DEFAULT NULL,
  `course_title` varchar(255) DEFAULT NULL,
  `room_id` int(11) NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `day` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `program` varchar(50) DEFAULT NULL,
  `year_level` varchar(50) DEFAULT NULL,
  `section` varchar(50) DEFAULT NULL,
  `faculty_id` int(11) NOT NULL,
  `status` enum('Upcoming','Occupied','Class Done','Cancelled','Missed') DEFAULT 'Upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schedule_overrides`
--

CREATE TABLE `schedule_overrides` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `new_start` time NOT NULL,
  `status_override` varchar(50) DEFAULT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedule_overrides`
--

INSERT INTO `schedule_overrides` (`id`, `schedule_id`, `faculty_id`, `new_start`, `status_override`, `date`, `created_at`) VALUES
(3, 9, 9, '14:00:00', 'Occupied', '2025-11-06', '2025-11-06 06:14:28'),
(4, 10, 9, '10:30:00', 'Cancelled', '2025-11-06', '2025-11-06 06:41:14'),
(5, 10, 9, '10:30:00', 'Cancelled', '2025-11-07', '2025-11-06 07:09:26'),
(6, 12, 15, '10:20:00', 'Occupied', '2025-12-12', '2025-12-12 04:35:01'),
(7, 13, 15, '07:07:00', 'Occupied', '2025-12-12', '2025-12-12 04:50:15'),
(8, 15, 15, '21:00:00', 'Occupied', '2025-12-26', '2025-12-26 12:59:22'),
(9, 18, 18, '22:10:00', 'Occupied', '2025-12-26', '2025-12-26 13:58:48');

-- --------------------------------------------------------

--
-- Table structure for table `super_admin`
--

CREATE TABLE `super_admin` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `super_admin`
--

INSERT INTO `super_admin` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', 'admin123', '2025-10-31 19:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('department_head','faculty','admin','super_admin') NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `password_request` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

(2, 'System', 'Administrator', 'admin@system.com', 'admin', 'admin123', 'admin', NULL, 0, '2025-10-31 19:27:39'),
(3, 'John', 'Doe', 'jdoe@school.com', 'dh1', 'dh123', 'department_head', NULL, 0, '2025-10-31 19:29:59'),
(9, 'Gilbert', 'Bajacan', 'gilbert@isatu.edu.ph', 'gilbert', 'gilbert123', 'faculty', 'photo_69141ee4508ef.jpg', 0, '2025-10-31 20:22:06'),
(15, 'dab', 'labanero', 'laban@gmail.com', 'dab', 'dab123', 'faculty', 'photo_693b778b13fdc.jpg', 0, '2025-12-12 02:01:47'),
(17, 'Daryll', 'Omisol', 'daryl@gmail.com', 'daryl', 'daryl123', 'faculty', 'photo_693ba2a4a9d06.jpg', 0, '2025-12-12 05:05:40'),
(18, 'Test2121', 'Code', 'test@gmail.com', 'test', 'test123', 'faculty', 'photo_694e8ebb95e69.png', 0, '2025-12-26 13:33:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_id` (`schedule_id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `department_heads`
--
ALTER TABLE `department_heads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `qrcodes`
--
ALTER TABLE `qrcodes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `faculty_id` (`faculty_id`),
  ADD KEY `schedule_id` (`schedule_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `schedule_overrides`
--
ALTER TABLE `schedule_overrides`
  ADD PRIMARY KEY (`id`),
  ADD KEY `schedule_id` (`schedule_id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `super_admin`
--
ALTER TABLE `super_admin`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `department_heads`
--
ALTER TABLE `department_heads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `qrcodes`
--
ALTER TABLE `qrcodes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `schedule_overrides`
--
ALTER TABLE `schedule_overrides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `super_admin`
--
ALTER TABLE `super_admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`),
  ADD CONSTRAINT `attendance_logs_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `leaves`
--
ALTER TABLE `leaves`
  ADD CONSTRAINT `leaves_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `qrcodes`
--
ALTER TABLE `qrcodes`
  ADD CONSTRAINT `qrcodes_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schedule_overrides`
--
ALTER TABLE `schedule_overrides`
  ADD CONSTRAINT `schedule_overrides_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`),
  ADD CONSTRAINT `schedule_overrides_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
