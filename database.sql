-- =========================================================
-- Academy ERP Master MySQL Database Backup Dump
-- Generated At: 2026-07-18T10:13:07+00:00
-- Target System compatibility: MySQL 5.7+ / 8.0+
-- =========================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `fullName` VARCHAR(150) NOT NULL,
  `role` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Active',
  `phone` VARCHAR(50) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT NULL,
  `registeredById` VARCHAR(100) DEFAULT NULL,
  `registeredByName` VARCHAR(150) DEFAULT NULL,
  `createdAt` VARCHAR(50) NOT NULL,
  `avatarUrl` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES ('usr-admin', 'admin@academyerp.com', 'admin', 'Super Admin Academy', 'Super Admin', 'Active', '+94 77 123 4567', 'Sri Lanka', NULL, NULL, '2026-01-01T08:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-owner', 'owner@academyerp.com', 'owner', 'Mrs. Sanduni Jayasuriya', 'Owner', 'Active', '+94 71 888 2233', 'Sri Lanka', NULL, NULL, '2026-01-02T09:30:00Z', NULL);
INSERT INTO `users` VALUES ('usr-ops', 'ops@academyerp.com', 'ops', 'Nisansala Perera', 'Operations Manager', 'Active', '+94 72 444 5566', 'Sri Lanka', NULL, NULL, '2026-01-05T10:15:00Z', NULL);
INSERT INTO `users` VALUES ('usr-lecturer', 'lecturer@academyerp.com', 'lecturer', 'Prof. Rohan Silva', 'Lecturer', 'Active', '+94 77 555 1212', 'Sri Lanka', NULL, NULL, '2026-01-03T14:20:00Z', NULL);
INSERT INTO `users` VALUES ('usr-marketer', 'marketer@academyerp.com', 'marketer', 'Kanishka Bandara', 'Marketers', 'Active', '+94 70 777 8899', 'Sri Lanka', NULL, NULL, '2026-01-10T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-student', 'student@academyerp.com', 'student', 'Sahan Gunathilake', 'Student', 'Active', '+94 75 222 3344', 'Sri Lanka', NULL, NULL, '2026-02-01T10:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-finance', 'finance@academyerp.com', 'finance', 'Ruwan Gunawardena', 'Accountant Manager', 'Active', '+94 76 999 8811', 'Sri Lanka', NULL, NULL, '2026-01-06T11:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-mkt-manager', 'manager@academyerp.com', 'manager', 'Amara Wijesinghe', 'Marketing Manager', 'Active', '+94 77 111 2233', 'Sri Lanka', NULL, NULL, '2026-01-12T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-1783259503558', 'sspanda907@gmail.com', 'chathura2211', 'Chathura Priyadharshana', 'Marketers', 'Active', '', 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-07-05T13:51:43+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1784366639450', 'gihankawshalya6140@gmail.com', 'CRN 110', 'K G G K Perera', 'Student', 'Active', 0766185627, 'Sri Lanka', 'usr-1783259503558', 'Chathura Priyadharshana', '2026-07-18T09:23:59+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1784367272504', 'worksagii00@gmail.com', 'CRN 111', 'gihan kawshalya', 'Student', 'Active', +94766185627, 'Sri Lanka', 'usr-1783259503558', 'Chathura Priyadharshana', '2026-07-18T09:34:32+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1784367829754', 'slpakaya47@gmail.com', 'CRN 112', 'fahir', 'Student', 'Active', 762585458, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-07-18T09:43:49+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1784368676427', 'saloonthushaofficial@gmail.com', 'CRN 113', 'K G G K Perera', 'Student', 'Active', +94716185627, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-07-18T09:57:56+00:00', NULL);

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
  `lecturerIds` TEXT DEFAULT NULL,
  `publishedAt` VARCHAR(50) NOT NULL,
  `lessonsCount` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courses` VALUES ('crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'Master modern multi-tenant cloud application design. Includes secure Node API structure, React 19, responsive styling, and fast database strategies.', 'Software Engineering', 45000, 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000001', 'Every Saturday at 6:00 PM (LKR Time)', 4.8, 'usr-lecturer', 'Prof. Rohan Silva', '["usr-lecturer"]', '2026-01-05T09:00:00Z', 4);
INSERT INTO `courses` VALUES ('crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 'An intensive enterprise-focused syllabus exploring modules integration, human resource frameworks, and secure high-frequency transaction verification.', 'Information Systems', 65000, 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000002', 'Every Sunday at 3:00 PM (LKR Time)', 4.9, 'usr-lecturer', 'Prof. Rohan Silva', '["usr-lecturer"]', '2026-01-10T10:00:00Z', 3);
INSERT INTO `courses` VALUES ('crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'Unlock high-performance growth loops, programmatic acquisition, referral programs, visual dashboard design, and multi-channel lead tracking.', 'Digital Marketing', 30000, 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000003', 'Every Wednesday at 7:30 PM (LKR Time)', 4.6, 'usr-admin', 'Super Admin Academy', '["usr-admin"]', '2026-01-15T10:00:00Z', 3);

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
INSERT INTO `enrollments` VALUES ('enr-1784367272504', 'usr-1784367272504', 'crs-erp', 0, '2026-07-18T09:34:32+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1784367829754', 'usr-1784367829754', 'crs-mkt', 0, '2026-07-18T09:43:49+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1784368676428', 'usr-1784368676427', 'crs-mkt', 0, '2026-07-18T09:57:56+00:00', 'Active', NULL);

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

INSERT INTO `payments` VALUES ('pay-1001', 'usr-student', 'Sahan Gunathilake', 'student@academyerp.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Sampath Bank', 'TXN10029910', NULL, NULL, 'Approved', '2026-02-02T09:50:00Z', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-1002', 'usr-student', 'Sahan Gunathilake', 'student@academyerp.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 65000, 'Commercial Bank', NULL, NULL, NULL, 'Pending', '2026-06-01T14:00:00Z', NULL, 'Installment', '[{"id":"inst-1","number":1,"description":"1st Installment","amount":25000,"dueDate":"2026-06-01","status":"Pending Approval","slipUrl":"mock_slip_sampath.jpg"},{"id":"inst-2","number":2,"description":"2nd Installment","amount":20000,"dueDate":"2026-07-01","status":"Unpaid"},{"id":"inst-3","number":3,"description":"3rd Installment","amount":20000,"dueDate":"2026-08-01","status":"Unpaid"}]');
INSERT INTO `payments` VALUES ('pay-43139', 'usr-1784366639450', 'K G G K Perera', 'gihankawshalya6140@gmail.com', 'srv-tg-vip:One Month', 'VIP Trading Signals & Market Operations (One Month)', 9900, 'Slip Upload', '5151555rfgdb', 'uploads/WhatsApp_Image_2026-07-10_at_23.21.21_1784366546_6a5b45d268c99.jpeg', 'Commercial Bank', 'Approved', '2026-07-18T09:23:59+00:00', '#', 'Package02', NULL);
INSERT INTO `payments` VALUES ('pay-51432', 'usr-1784367272504', 'gihan kawshalya', 'worksagii00@gmail.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 5000, 'Slip Upload', 5151555, 'uploads/WhatsApp_Image_2026-07-10_at_23.21.21_1784367231_6a5b487f16b31.jpeg', 'Commercial Bank', 'Approved', '2026-07-18T09:34:32+00:00', '#', 'Package01', NULL);
INSERT INTO `payments` VALUES ('pay-18328', 'usr-1784367829754', 'fahir', 'slpakaya47@gmail.com', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 19900, 'Slip Upload', 454454545, 'uploads/coder-at-work-stockcake_1784367825_6a5b4ad14d386.jpg', 'Commercial Bank', 'Approved', '2026-07-18T09:43:49+00:00', '#', 'Package03', NULL);
INSERT INTO `payments` VALUES ('pay-82145', 'usr-1784368676427', 'K G G K Perera', 'saloonthushaofficial@gmail.com', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 5000, 'Slip Upload', 5151555, 'uploads/WhatsApp_Image_2026-07-10_at_23.21.21_1784368655_6a5b4e0fbb95b.jpeg', 'Commercial Bank', 'Approved', '2026-07-18T09:57:56+00:00', '#', 'Package01', NULL);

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

-- Table: wallets
DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `createdAt` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wallets` VALUES ('wlt-1', 'Commercial Bank', 1480000, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-2', 'Sampath Bank', 747900, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-3', 'Petty Cash Wallet', 34900, '2026-06-01T08:00:00Z');

-- Table: salaries
DROP TABLE IF EXISTS `salaries`;
CREATE TABLE `salaries` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `lecturerId` VARCHAR(100) NOT NULL,
  `lecturerName` VARCHAR(150) NOT NULL,
  `courseId` VARCHAR(100) DEFAULT NULL,
  `courseTitle` VARCHAR(200) DEFAULT NULL,
  `studentId` VARCHAR(100) DEFAULT NULL,
  `studentName` VARCHAR(150) DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `status` VARCHAR(50) NOT NULL,
  `createdAt` VARCHAR(50) NOT NULL,
  `paidAt` VARCHAR(50) DEFAULT NULL,
  `walletId` VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `salaries` VALUES ('sal-1', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-student', 'Sahan Gunathilake', 27000, 'Paid', '2026-06-01T09:00:00Z', '2026-07-03T20:13:00+00:00', 'wlt-2');
INSERT INTO `salaries` VALUES ('sal-1784368774851-11', 'usr-admin', 'Super Admin Academy', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'usr-1784367829754', 'fahir', 11940, 'Pending', '2026-07-18T09:59:34+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1784368981683-45', 'usr-admin', 'Super Admin Academy', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'usr-1784368676427', 'K G G K Perera', 3000, 'Pending', '2026-07-18T10:03:01+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1784369485748-56', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 'usr-1784367272504', 'gihan kawshalya', 3000, 'Pending', '2026-07-18T10:11:25+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1784369587739-83', 'usr-lecturer', 'Prof. Rohan Silva', 'srv-tg-vip:One Month', 'VIP Trading Signals & Market Operations (One Month)', 'usr-1784366639450', 'K G G K Perera', 5940, 'Pending', '2026-07-18T10:13:07+00:00', NULL, NULL);

-- Table: expenses
DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `category` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `walletId` VARCHAR(100) NOT NULL,
  `createdAt` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `expenses` VALUES ('exp-1', 'Marketing', 15000, 'Facebook Lead Generation Ads Campaign', 'wlt-1', '2026-06-02T10:00:00Z');
INSERT INTO `expenses` VALUES ('exp-2', 'Operations', 4500, 'Zoom Enterprise Monthly Licensing', 'wlt-3', '2026-06-03T11:00:00Z');
INSERT INTO `expenses` VALUES ('exp-1783848806224-43', 'Course Development', 25000, 'mice buy', 'wlt-1', '2026-07-12T09:33:26+00:00');

-- Table: transactions
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `type` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL,
  `walletId` VARCHAR(100) NOT NULL,
  `createdAt` VARCHAR(50) NOT NULL,
  `referenceId` VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transactions` VALUES ('txn-1', 'Income', 45000, 'Course Registration: Sahan Gunathilake (MERN)', 'Completed', 'wlt-1', '2026-06-01T09:00:00Z', 'pay-1001');
INSERT INTO `transactions` VALUES ('txn-2', 'Expense', 15000, 'Facebook Lead Generation Ads Campaign', 'Completed', 'wlt-1', '2026-06-02T10:00:00Z', 'exp-1');
INSERT INTO `transactions` VALUES ('txn-3', 'Expense', 4500, 'Zoom Enterprise Monthly Licensing', 'Completed', 'wlt-3', '2026-06-03T11:00:00Z', 'exp-2');
INSERT INTO `transactions` VALUES ('txn-1783109580694-36', 'Salary', 27000, 'Lecturer Salary Settle: Prof. Rohan Silva (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-2', '2026-07-03T20:13:00+00:00', 'sal-1');
INSERT INTO `transactions` VALUES ('txn-1783848806225-95', 'Expense', 25000, 'Expense (Course Development): mice buy', 'Completed', 'wlt-1', '2026-07-12T09:33:26+00:00', 'exp-1783848806224-43');
INSERT INTO `transactions` VALUES ('txn-1784368774851-66', 'Income', 19900, 'Course Registration: fahir (Enterprise Digital Marketing Operations & Automation)', 'Completed', 'wlt-2', '2026-07-18T09:59:34+00:00', 'pay-18328');
INSERT INTO `transactions` VALUES ('txn-1784368981683-13', 'Income', 5000, 'Course Registration: K G G K Perera (Enterprise Digital Marketing Operations & Automation)', 'Completed', 'wlt-2', '2026-07-18T10:03:01+00:00', 'pay-82145');
INSERT INTO `transactions` VALUES ('txn-1784369485748-62', 'Income', 5000, 'Course Registration: gihan kawshalya (Advanced Business ERP Architectures & Multi-Tenant Systems)', 'Completed', 'wlt-1', '2026-07-18T10:11:25+00:00', 'pay-51432');
INSERT INTO `transactions` VALUES ('txn-1784369587739-63', 'Income', 9900, 'Course Registration: K G G K Perera (VIP Trading Signals & Market Operations (One Month))', 'Completed', 'wlt-3', '2026-07-18T10:13:07+00:00', 'pay-43139');

SET FOREIGN_KEY_CHECKS = 1;
