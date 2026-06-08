-- =========================================================
-- Brillix Academy ERP Master MySQL Database Backup Dump
-- Generated At: 2026-06-08T19:30:42+00:00
-- Target System compatibility: MySQL 5.7+ / 8.0+
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL,
  `fullName` VARCHAR(150) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Active',
  `phone` VARCHAR(50) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT NULL,
  `referralCode` VARCHAR(50) DEFAULT NULL,
  `referredById` VARCHAR(100) DEFAULT NULL,
  `createdAt` VARCHAR(50) NOT NULL,
  `avatarUrl` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES ('usr-admin', 'admin@brillix.com', 'Super Admin Brillix', 'Super Admin', 'Active', '+94 77 123 4567', 'Sri Lanka', 'ADM-BRX-MAIN', NULL, '2026-01-01T08:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-owner', 'owner@brillix.com', 'Mrs. Sanduni Jayasuriya', 'Owner', 'Active', '+94 71 888 2233', 'Sri Lanka', NULL, NULL, '2026-01-02T09:30:00Z', NULL);
INSERT INTO `users` VALUES ('usr-ops', 'ops@brillix.com', 'Nisansala Perera', 'Operations Manager', 'Active', '+94 72 444 5566', 'Sri Lanka', NULL, NULL, '2026-01-05T10:15:00Z', NULL);
INSERT INTO `users` VALUES ('usr-lecturer', 'lecturer@brillix.com', 'Prof. Rohan Silva', 'Lecturer', 'Active', '+94 77 555 1212', 'Sri Lanka', NULL, NULL, '2026-01-03T14:20:00Z', NULL);
INSERT INTO `users` VALUES ('usr-marketer', 'marketer@brillix.com', 'Kanishka Bandara', 'Marketing Team', 'Active', '+94 70 777 8899', 'Sri Lanka', 'MKT-KANISHKA1', NULL, '2026-01-10T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-student', 'student@brillix.com', 'Sahan Gunathilake', 'Student', 'Active', '+94 75 222 3344', 'Sri Lanka', 'STU-SAHAN100', 'usr-marketer', '2026-02-01T10:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-1780936577926', 'bla@gmail.com', 'bla', 'Lecturer', 'Active', '', 'Sri Lanka', NULL, NULL, '2026-06-08T16:36:17+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1780942241653', '12@gmail.com', '12@brillix.com', 'Student', 'Active', 045528545, 'Sri Lanka', 'STU-12@BR826', NULL, '2026-06-08T18:10:41+00:00', NULL);

-- Table: courses
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT,
  `category` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `thumbnailUrl` VARCHAR(255) DEFAULT NULL,
  `zoomLink` VARCHAR(255) DEFAULT NULL,
  `zoomSchedule` VARCHAR(100) DEFAULT NULL,
  `rating` DECIMAL(3,2) NOT NULL DEFAULT 5.00,
  `lecturerId` VARCHAR(100) NOT NULL,
  `lecturerName` VARCHAR(150) NOT NULL,
  `publishedAt` VARCHAR(50) NOT NULL,
  `lessonsCount` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courses` VALUES ('crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'Master modern multi-tenant cloud application design. Includes secure Node API structure, React 19, responsive styling, and fast database strategies.', 'Software Engineering', 45000, 'uploads/Captaxsaxaure.PNG', 'https://zoom.us/j/94200000001', 'Every Saturday at 6:00 PM (LKR Time)', 4.8, 'usr-lecturer', 'Prof. Rohan Silva', '2026-01-05T09:00:00Z', 4);
INSERT INTO `courses` VALUES ('crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 'An intensive enterprise-focused syllabus exploring modules integration, human resource frameworks, and secure high-frequency transaction verification.', 'Information Systems', 65000, 'uploads/coder-at-work-stockcake.jpg', 'https://zoom.us/j/94200000002', 'Every Sunday at 3:00 PM (LKR Time)', 4.9, 'usr-lecturer', 'Prof. Rohan Silva', '2026-01-10T10:00:00Z', 3);
INSERT INTO `courses` VALUES ('crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'Unlock high-performance growth loops, programmatic acquisition, referral programs, visual dashboard design, and multi-channel lead tracking.', 'Digital Marketing', 30000, 'uploads/Captasasasasasaure.PNG', 'https://zoom.us/j/94200000003', 'Every Wednesday at 7:30 PM (LKR Time)', 4.6, 'usr-admin', 'Super Admin Brillix', '2026-01-15T10:00:00Z', 3);
INSERT INTO `courses` VALUES ('crs-1780696347937', 'c rypto master ', 'sfef', 'Information Systems', 500000, 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600', 'esfdesd', 'sefserf', 5, 'usr-lecturer', 'Prof. Rohan Silva', '2026-06-05T21:52:27+00:00', 0);

-- Table: lessons
DROP TABLE IF EXISTS `lessons`;
CREATE TABLE `lessons` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `courseId` VARCHAR(100) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `videoUrl` VARCHAR(255) NOT NULL,
  `duration` VARCHAR(50) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lessons` VALUES ('les-1', 'crs-mern', 'Introduction to Multi-tenant Architecture', 'https://www.w3schools.com/html/mov_bbb.mp4', '18:45', 1);
INSERT INTO `lessons` VALUES ('les-2', 'crs-mern', 'React 19 State Managers & Performance Hooks', 'https://www.w3schools.com/html/movie.mp4', '25:10', 2);
INSERT INTO `lessons` VALUES ('les-3', 'crs-mern', 'Express Server Route Guard Configuration', 'https://www.w3schools.com/html/mov_bbb.mp4', '30:15', 3);
INSERT INTO `lessons` VALUES ('les-4', 'crs-mern', 'Durable JSON File-based Persistence Solutions', 'https://www.w3schools.com/html/movie.mp4', '42:00', 4);
INSERT INTO `lessons` VALUES ('les-5', 'crs-erp', 'Enterprise Database Partitioning & Schemas', 'https://www.w3schools.com/html/mov_bbb.mp4', '22:30', 1);
INSERT INTO `lessons` VALUES ('les-6', 'crs-erp', 'Reconciliation Systems for Commercial Banking Slips', 'https://www.w3schools.com/html/movie.mp4', '35:40', 2);
INSERT INTO `lessons` VALUES ('les-7', 'crs-erp', 'Audit Log Integrity Protocols', 'https://www.w3schools.com/html/mov_bbb.mp4', '28:15', 3);

-- Table: resources
DROP TABLE IF EXISTS `resources`;
CREATE TABLE `resources` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `courseId` VARCHAR(100) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `uploadedAt` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `resources` VALUES ('res-1', 'crs-mern', 'MERN Stack Enterprise Starter Template', '#', 'ZIP', '2026-01-05T09:30:00Z');
INSERT INTO `resources` VALUES ('res-2', 'crs-mern', 'Database Architecture Cheat-Sheet', '#', 'PDF', '2026-01-06T11:00:00Z');
INSERT INTO `resources` VALUES ('res-3', 'crs-erp', 'ERP Schema Flowchart & SQL Guide', '#', 'PDF', '2026-01-10T11:30:00Z');

-- Table: enrollments
DROP TABLE IF EXISTS `enrollments`;
CREATE TABLE `enrollments` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(100) NOT NULL,
  `courseId` VARCHAR(100) NOT NULL,
  `progress` INT NOT NULL DEFAULT 0,
  `joinedAt` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Active',
  `completedAt` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `enrollments` VALUES ('enr-1', 'usr-student', 'crs-mern', 50, '2026-02-02T10:00:00Z', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1780700535825', 'usr-student', 'crs-erp', 0, '2026-06-05T23:02:15+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1780700548289', 'usr-admin', 'crs-1780696347937', 0, '2026-06-05T23:02:28+00:00', 'Active', NULL);

-- Table: payments
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `studentId` VARCHAR(100) NOT NULL,
  `studentName` VARCHAR(150) NOT NULL,
  `studentEmail` VARCHAR(150) NOT NULL,
  `courseId` VARCHAR(100) NOT NULL,
  `courseTitle` VARCHAR(200) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paymentMethod` VARCHAR(100) NOT NULL,
  `transactionId` VARCHAR(100) DEFAULT NULL,
  `slipUrl` VARCHAR(255) DEFAULT NULL,
  `bankName` VARCHAR(100) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  `createdAt` VARCHAR(50) NOT NULL,
  `invoiceUrl` VARCHAR(255) DEFAULT NULL,
  `paymentType` VARCHAR(50) NOT NULL DEFAULT 'Full',
  `installments` LONGTEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payments` VALUES ('pay-1001', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Sampath Bank', 'TXN10029910', NULL, NULL, 'Approved', '2026-02-02T09:50:00Z', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-1002', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 65000, 'Commercial Bank', 'dscdcdc', NULL, NULL, 'Approved', '2026-06-01T14:00:00Z', '#', 'Installment', '[{"id":"inst-1","number":1,"description":"1st Installment","amount":25000,"dueDate":"2026-06-01","status":"Pending Approval","slipUrl":"mock_slip_sampath.jpg"},{"id":"inst-2","number":2,"description":"2nd Installment","amount":20000,"dueDate":"2026-07-01","status":"Unpaid"},{"id":"inst-3","number":3,"description":"3rd Installment","amount":20000,"dueDate":"2026-08-01","status":"Unpaid"}]');
INSERT INTO `payments` VALUES ('pay-43831', 'usr-admin', 'Super Admin Brillix', 'admin@brillix.com', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 54000, 'Sampath Bank', NULL, 'fdfvsdv', 'adwawd', 'Pending', '2026-06-05T21:42:35+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-81113', 'usr-admin', 'Super Admin Brillix', 'admin@brillix.com', 'crs-1780696347937', 'c rypto master ', 50000, 'Sampath Bank', 'dsfds', 'jkiljlk', 'adwawd', 'Approved', '2026-06-05T21:53:05+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-37053', 'usr-admin', 'Super Admin Brillix', 'admin@brillix.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 5000, 'Commercial Bank', NULL, 'uploads/Captasasasasasaure.PNG', 'gaya', 'Pending', '2026-06-08T19:03:30+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-85204', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 45000, 'Sampath Bank', 'dscdcdc', 'test_slip_owner.jpg', 'Commercial Bank', 'Approved', '2026-06-08T19:19:00+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-48189', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 65000, 'Sampath Bank', NULL, 'test_slip_ops.jpg', 'Commercial Bank', 'Rejected', '2026-06-08T19:20:48+00:00', NULL, 'Full', NULL);

-- Table: referrals
DROP TABLE IF EXISTS `referrals`;
CREATE TABLE `referrals` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `referrerId` VARCHAR(100) NOT NULL,
  `referrerName` VARCHAR(150) NOT NULL,
  `refereeId` VARCHAR(100) NOT NULL,
  `refereeName` VARCHAR(150) NOT NULL,
  `referredAt` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  `orderValue` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `commissionEarned` DECIMAL(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `referrals` VALUES ('ref-1', 'usr-marketer', 'Kanishka Bandara', 'usr-student', 'Sahan Gunathilake', '2026-02-01T10:00:00Z', 'Matured', 45000, 6750);
INSERT INTO `referrals` VALUES ('ref-1780700535826', 'usr-marketer', 'Kanishka Bandara', 'usr-student', 'Sahan Gunathilake', '2026-06-05T23:02:15+00:00', 'Matured', 65000, 9750);
INSERT INTO `referrals` VALUES ('ref-1780947005446', 'usr-marketer', 'Kanishka Bandara', 'usr-student', 'Sahan Gunathilake', '2026-06-08T19:30:05+00:00', 'Matured', 45000, 6750);

-- Table: commissions
DROP TABLE IF EXISTS `commissions`;
CREATE TABLE `commissions` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `referralId` VARCHAR(100) NOT NULL,
  `userId` VARCHAR(100) NOT NULL,
  `userName` VARCHAR(150) NOT NULL,
  `userRole` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  `createdAt` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `commissions` VALUES ('comm-1', 'ref-1', 'usr-marketer', 'Kanishka Bandara', 'Marketing Team', 6750, 'Paid', '2026-02-02T09:50:00Z');
INSERT INTO `commissions` VALUES ('comm-1780700535826', 'ref-1780700535826', 'usr-marketer', 'Kanishka Bandara', 'Marketing Team', 9750, 'Paid', '2026-06-05T23:02:15+00:00');
INSERT INTO `commissions` VALUES ('comm-1780947005446', 'ref-1780947005446', 'usr-marketer', 'Kanishka Bandara', 'Marketing Team', 6750, 'Paid', '2026-06-08T19:30:05+00:00');

-- Table: withdrawals
DROP TABLE IF EXISTS `withdrawals`;
CREATE TABLE `withdrawals` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `userId` VARCHAR(100) NOT NULL,
  `userName` VARCHAR(150) NOT NULL,
  `userEmail` VARCHAR(150) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `bankName` VARCHAR(100) NOT NULL,
  `accountNumber` VARCHAR(100) NOT NULL,
  `accountHolder` VARCHAR(150) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  `requestedAt` VARCHAR(50) NOT NULL,
  `processedAt` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `withdrawals` VALUES ('wth-1', 'usr-marketer', 'Kanishka Bandara', 'marketer@brillix.com', 5000, 'Commercial Bank', 10029988112, 'K. R. Bandara', 'Approved', '2026-06-02T10:00:00Z', '2026-06-08T19:30:42+00:00');

-- Table: attendance
DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `courseId` VARCHAR(100) NOT NULL,
  `courseTitle` VARCHAR(200) NOT NULL,
  `studentId` VARCHAR(100) NOT NULL,
  `studentName` VARCHAR(150) NOT NULL,
  `sessionTitle` VARCHAR(200) NOT NULL,
  `date` VARCHAR(50) NOT NULL,
  `present` TINYINT(1) NOT NULL DEFAULT 0,
  `joinTime` VARCHAR(50) DEFAULT NULL,
  `durationMins` INT DEFAULT NULL,
  `method` VARCHAR(50) NOT NULL DEFAULT 'Manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attendance` VALUES ('att-1', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-student', 'Sahan Gunathilake', 'Vite Project Setups', '2026-05-20', 1, '18:02 PM', 118, 'Zoom');
INSERT INTO `attendance` VALUES ('att-2', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-student', 'Sahan Gunathilake', 'Advanced Tailwind V4 Integration', '2026-05-27', 1, '18:05 PM', 95, 'Zoom');

SET FOREIGN_KEY_CHECKS = 1;
