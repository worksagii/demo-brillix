-- =========================================================
-- Brillix Academy ERP Master MySQL Database Backup Dump
-- Generated At: 2026-06-23T14:22:05+00:00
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

INSERT INTO `users` VALUES ('usr-admin', 'admin@brillix.com', 'admin', 'Super Admin Brillix', 'Super Admin', 'Active', '+94 77 123 4567', 'Sri Lanka', NULL, NULL, '2026-01-01T08:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-owner', 'owner@brillix.com', 'ownerr', 'Mrs. BAUWA GIHAN CARIYAGGGUYGYOUYG', 'Owner', 'Active', '+94 71 888 2233', 'Sri Lanka', NULL, NULL, '2026-01-02T09:30:00Z', NULL);
INSERT INTO `users` VALUES ('usr-ops', 'ops@brillix.com', 'opss', 'Nisansala Pererar', 'Operations Manager', 'Active', '+94 72 444 5566', 'Sri Lanka', NULL, NULL, '2026-01-05T10:15:00Z', NULL);
INSERT INTO `users` VALUES ('usr-lecturer', 'lecturer@brillix.com', 'lecturer', 'Prof. Rohan Silva', 'Lecturer', 'Active', '+94 77 555 1212', 'Sri Lanka', NULL, NULL, '2026-01-03T14:20:00Z', NULL);
INSERT INTO `users` VALUES ('usr-finance', 'finance@brillix.com', 'finance', 'Ruwan Gunawardena', 'Accountant Manager', 'Active', '+94 76 999 8811', 'Sri Lanka', NULL, NULL, '2026-01-06T11:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-mkt-manager', 'manager@brillix.com', 'manager', 'Amara Wijesinghe', 'Marketing Manager', 'Active', '+94 77 111 2233', 'Sri Lanka', NULL, NULL, '2026-01-12T09:00:00Z', NULL);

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


-- Table: wallets
DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `createdAt` VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wallets` VALUES ('wlt-1', 'Commercial Bank', 1500000, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-2', 'Sampath Bank', 750000, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-3', 'Petty Cash Wallet', 25000, '2026-06-01T08:00:00Z');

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


SET FOREIGN_KEY_CHECKS = 1;
