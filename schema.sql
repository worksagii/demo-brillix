-- =========================================================
-- Brillix Academy ERP Master MySQL Database Schema DDL
-- Generated At: 2026-06-08T21:19:00Z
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

SET FOREIGN_KEY_CHECKS = 1;
