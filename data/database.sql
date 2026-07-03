-- =========================================================
-- Academy ERP Master MySQL Database Backup Dump
-- Generated At: 2026-07-03T19:35:57+00:00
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
INSERT INTO `users` VALUES ('usr-owner', 'owner@academyerp.com', 'ownerr', 'Mrs. BAUWA GIHAN CARIYAGGGUYGYOUYG', 'Owner', 'Active', '+94 71 888 2233', 'Sri Lanka', NULL, NULL, '2026-01-02T09:30:00Z', NULL);
INSERT INTO `users` VALUES ('usr-ops', 'ops@academyerp.com', 'opss', 'Chathura Priyadharshana', 'Operations Manager', 'Active', '+94 72 444 5566', 'Sri Lanka', NULL, NULL, '2026-01-05T10:15:00Z', NULL);
INSERT INTO `users` VALUES ('usr-lecturer', 'lecturer@academyerp.com', 'lecturer', 'Prof. Rohan Silva', 'Lecturer', 'Active', '+94 77 555 1212', 'Sri Lanka', NULL, NULL, '2026-01-03T14:20:00Z', NULL);
INSERT INTO `users` VALUES ('usr-finance', 'finance@academyerp.com', 'finance', 'Ruwan Gunawardena', 'Accountant Manager', 'Active', '+94 76 999 8811', 'Sri Lanka', NULL, NULL, '2026-01-06T11:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-mkt-manager', 'manager@academyerp.com', 'manager', 'Amara Wijesinghe', 'Marketing Manager', 'Active', '+94 77 111 2233', 'Sri Lanka', NULL, NULL, '2026-01-12T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-1782239517373', 'chathurapriyadharshana688@gmail.com', 'MRN 110', 'Chathura Priyadharshana', 'Marketers', 'Active', 0781259327, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-06-23T18:31:57+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782239623779', 'chithudehansa@gmail.com', 'MRN 111', 'Chithra Podimanike', 'Marketers', 'Active', 0727257724, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-06-23T18:33:43+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782239953948', 'sspanda907@gmail.com', 'lecture01', 'MR Chathura Priyadharshana', 'Lecturer', 'Active', '', 'Sri Lanka', 'usr-ops', 'Chathura Priyadharshana', '2026-06-23T18:39:13+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782240575425', 'madisonyoung66@hyk.baby', 'CRN 110', 'sadun dilanka', 'Student', 'Active', 0125485693, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T18:49:35+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782240669766', 'Shashi@gmail.com', 'CRN 111', 'Shashini nisansala', 'Student', 'Active', 0757488936, 'Sri Lanka', 'usr-1782239623779', 'Chithra Podimanike', '2026-06-23T18:51:09+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782241124914', 'pgayantha688@gmail.com', 'CRN 112', 'Pasan Gayantha', 'Student', 'Pending Approval', +94720913709, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T18:58:44+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782241133619', 'fffffffffff@gmail.com', 'CRN 113', 'ffffffff', 'Student', 'Pending Approval', 55555555, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T18:58:53+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782247886138', 'isharalakmali@gmail.com', 'CRN 114 (Rejected)', 'Ishara Lakmali', 'Student', 'Rejected', +94760193758, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T20:51:26+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782248174695', 'kaushalauashashikala5@gmail.com', 'CRN 114 (Rejected)', 'Tharidu Shehan', 'Student', 'Rejected', +94705604371, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T20:56:14+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782248196835', 'ureshchathuranga77@gmail.com', 'CRN 115', 'Uresh Chathuranga Chathuranga', 'Student', 'Active', +94777465340, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T20:56:36+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782248288242', 'nadunprashantha@gmail.com', 'CRN 116', 'Nadun Prashantha', 'Student', 'Active', +94779423990, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T20:58:08+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782248329120', 'isharalakmali2004@gmail.com', 'CRN 117', 'Ishara Lakmali', 'Student', 'Active', +94760193899, 'Sri Lanka', 'usr-1782239517373', 'Chathura Priyadharshana', '2026-06-23T20:58:49+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1782493893761', 'sdaruwandammika040@gmail.com', 'CRN 114', 'dammika sadaruwan', 'Student', 'Pending Approval', 0704214739, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-06-26T17:11:33+00:00', NULL);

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

INSERT INTO `courses` VALUES ('crs-1782239457527', 'Crypto Trading Mastery', 'Crypto Trading Mastery
Master the Art of Cryptocurrency Trading from Beginner to Advanced

Course Description

Crypto Trading Mastery is a comprehensive cryptocurrency trading program designed to take students from complete beginners to confident traders. This course provides practical knowledge of the cryptocurrency market, technical analysis, risk management, trading psychology, and professional trading strategies. Students will gain hands-on experience using industry-leading platforms and learn how to analyze the market independently before placing high-probability trades.

By the end of the course, students will have the skills and confidence to develop their own trading plan and manage trades like professional traders.', 'E-Money', 19900, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782239377_6a3ad091d7508.png', '', 'Tuesday 7.30 PM', 5, 'usr-lecturer', 'Prof. Rohan Silva', '["usr-lecturer","usr-1782239953948"]', '2026-06-23T18:30:57+00:00', 0);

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

INSERT INTO `enrollments` VALUES ('enr-1782239517374', 'usr-1782239517373', 'crs-1782239457527', 0, '2026-06-23T18:31:57+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782239623779', 'usr-1782239623779', 'crs-1782239457527', 0, '2026-06-23T18:33:43+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782240575425', 'usr-1782240575425', 'crs-1782239457527', 0, '2026-06-23T18:49:35+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782240669766', 'usr-1782240669766', 'crs-1782239457527', 0, '2026-06-23T18:51:09+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782241124914', 'usr-1782241124914', 'crs-1782239457527', 0, '2026-06-23T18:58:44+00:00', 'Pending', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782241133619', 'usr-1782241133619', 'crs-1782239457527', 0, '2026-06-23T18:58:53+00:00', 'Pending', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782247886138', 'usr-1782247886138', 'crs-1782239457527', 0, '2026-06-23T20:51:26+00:00', 'Rejected', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782248174695', 'usr-1782248174695', 'crs-1782239457527', 0, '2026-06-23T20:56:14+00:00', 'Rejected', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782248196835', 'usr-1782248196835', 'crs-1782239457527', 0, '2026-06-23T20:56:36+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782248288242', 'usr-1782248288242', 'crs-1782239457527', 0, '2026-06-23T20:58:08+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782248329120', 'usr-1782248329120', 'crs-1782239457527', 0, '2026-06-23T20:58:49+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1782493893761', 'usr-1782493893761', 'crs-1782239457527', 0, '2026-06-26T17:11:33+00:00', 'Pending', NULL);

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

INSERT INTO `payments` VALUES ('pay-96372', 'usr-1782239517373', 'Chathura Priyadharshana', 'chathurapriyadharshana688@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 11111111111, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782239514_6a3ad11a77359.png', 'Commercial Bank', 'Approved', '2026-06-23T18:31:57+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-67649', 'usr-1782239623779', 'Chithra Podimanike', 'chithudehansa@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 2222222222, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782239618_6a3ad18270723.png', 'Commercial Bank', 'Approved', '2026-06-23T18:33:43+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-94539', 'usr-1782240575425', 'sadun dilanka', 'madisonyoung66@hyk.baby', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 44444, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782240572_6a3ad53ca561c.png', 'Commercial Bank', 'Approved', '2026-06-23T18:49:35+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-85190', 'usr-1782240669766', 'Shashini nisansala', 'Shashi@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 2222222, 'uploads/Screenshot_20260520-224337_1782240665_6a3ad599a9453.png', 'Commercial Bank', 'Approved', '2026-06-23T18:51:09+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-38442', 'usr-1782241124914', 'Pasan Gayantha', 'pgayantha688@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', NULL, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782241120_6a3ad760a9936.png', 'Commercial Bank', 'Rejected', '2026-06-23T18:58:44+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-63080', 'usr-1782241133619', 'ffffffff', 'fffffffffff@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', NULL, 'uploads/ChatGPT_Image_Jun_23__2026__11_27_54_PM_1782241105_6a3ad75187c54.png', 'Commercial Bank', 'Rejected', '2026-06-23T18:58:53+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-33146', 'usr-1782247886138', 'Ishara Lakmali', 'isharalakmali@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', NULL, 'uploads/AEROUSDT.P_2026-06-24_00-50-58_1782247881_6a3af1c954683.png', 'Commercial Bank', 'Rejected', '2026-06-23T20:51:26+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-47402', 'usr-1782248174695', 'Tharidu Shehan', 'kaushalauashashikala5@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', NULL, 'uploads/AEROUSDT.P_2026-06-24_00-50-58_1782248172_6a3af2ec2dd3b.png', 'Commercial Bank', 'Rejected', '2026-06-23T20:56:14+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-70144', 'usr-1782248196835', 'Uresh Chathuranga Chathuranga', 'ureshchathuranga77@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 45156156156, 'uploads/AEROUSDT.P_2026-06-24_00-50-58_1782248194_6a3af3029c109.png', 'Commercial Bank', 'Approved', '2026-06-23T20:56:36+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-87688', 'usr-1782248288242', 'Nadun Prashantha', 'nadunprashantha@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', '9++6+', 'uploads/AEROUSDT.P_2026-06-24_00-50-58_1782248285_6a3af35d797b9.png', 'Commercial Bank', 'Approved', '2026-06-23T20:58:08+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-77943', 'usr-1782248329120', 'Ishara Lakmali', 'isharalakmali2004@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', 645615, 'uploads/AEROUSDT.P_2026-06-24_00-50-58_1782248326_6a3af386b45f2.png', 'Commercial Bank', 'Approved', '2026-06-23T20:58:49+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-36991', 'usr-1782493893761', 'dammika sadaruwan', 'sdaruwandammika040@gmail.com', 'crs-1782239457527', 'Crypto Trading Mastery', 19900, 'Slip Upload', NULL, 'uploads/4a103b9c-a725-4843-9b7a-0bae339409b7_1782493821_6a3eb27d1b02b.jpg', 'Commercial Bank', 'Pending', '2026-06-26T17:11:33+00:00', NULL, 'Full', NULL);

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

INSERT INTO `wallets` VALUES ('wlt-1', 'Commercial Bank', 1565640, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-2', 'Sampath Bank', 769900, '2026-06-01T08:00:00Z');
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

INSERT INTO `salaries` VALUES ('sal-1782239860354-99', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782239517373', 'Chathura Priyadharshana', 11940, 'Paid', '2026-06-23T18:37:40+00:00', '2026-07-03T19:29:34+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1782239871416-88', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782239623779', 'Chithra Podimanike', 11940, 'Paid', '2026-06-23T18:37:51+00:00', '2026-07-03T19:29:34+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1782240689690-65', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782240575425', 'sadun dilanka', 11940, 'Paid', '2026-06-23T18:51:29+00:00', '2026-07-03T19:29:34+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1782240702570-62', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782240669766', 'Shashini nisansala', 11940, 'Paid', '2026-06-23T18:51:42+00:00', '2026-07-03T19:29:34+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1782248240196-36', 'usr-1782239953948', 'Chathura Priyadharshana', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782248196835', 'Uresh Chathuranga Chathuranga', 11940, 'Pending', '2026-06-23T20:57:20+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1782248376074-54', 'usr-1782239953948', 'Chathura Priyadharshana', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782248288242', 'Nadun Prashantha', 11940, 'Pending', '2026-06-23T20:59:36+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1782248386879-79', 'usr-1782239953948', 'Chathura Priyadharshana', 'crs-1782239457527', 'Crypto Trading Mastery', 'usr-1782248329120', 'Ishara Lakmali', 11940, 'Pending', '2026-06-23T20:59:46+00:00', NULL, NULL);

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

INSERT INTO `transactions` VALUES ('txn-1782239860354-41', 'Income', 19900, 'Course Registration: Chathura Priyadharshana (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T18:37:40+00:00', 'pay-96372');
INSERT INTO `transactions` VALUES ('txn-1782239871416-50', 'Income', 19900, 'Course Registration: Chithra Podimanike (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T18:37:51+00:00', 'pay-67649');
INSERT INTO `transactions` VALUES ('txn-1782240689690-78', 'Income', 19900, 'Course Registration: sadun dilanka (Crypto Trading Mastery)', 'Completed', 'wlt-2', '2026-06-23T18:51:29+00:00', 'pay-94539');
INSERT INTO `transactions` VALUES ('txn-1782240702570-73', 'Income', 19900, 'Course Registration: Shashini nisansala (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T18:51:42+00:00', 'pay-85190');
INSERT INTO `transactions` VALUES ('txn-1782248240196-50', 'Income', 19900, 'Course Registration: Uresh Chathuranga Chathuranga (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T20:57:20+00:00', 'pay-70144');
INSERT INTO `transactions` VALUES ('txn-1782248376074-77', 'Income', 19900, 'Course Registration: Nadun Prashantha (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T20:59:36+00:00', 'pay-87688');
INSERT INTO `transactions` VALUES ('txn-1782248386879-73', 'Income', 19900, 'Course Registration: Ishara Lakmali (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-23T20:59:46+00:00', 'pay-77943');
INSERT INTO `transactions` VALUES ('txn-1782493316354-49', 'Salary', 6000, 'Marketer Payout Settle: Chithra Podimanike (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-06-26T17:01:56+00:00', 'mktpay-1782240702570-65');
INSERT INTO `transactions` VALUES ('txn-1783106974118-62', 'Salary', 11940, 'Lecturer Salary Settle: Prof. Rohan Silva (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-07-03T19:29:34+00:00', 'sal-1782239871416-88');
INSERT INTO `transactions` VALUES ('txn-1783106974174-95', 'Salary', 11940, 'Lecturer Salary Settle: Prof. Rohan Silva (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-07-03T19:29:34+00:00', 'sal-1782239860354-99');
INSERT INTO `transactions` VALUES ('txn-1783106974204-48', 'Salary', 11940, 'Lecturer Salary Settle: Prof. Rohan Silva (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-07-03T19:29:34+00:00', 'sal-1782240689690-65');
INSERT INTO `transactions` VALUES ('txn-1783106974231-31', 'Salary', 11940, 'Lecturer Salary Settle: Prof. Rohan Silva (Crypto Trading Mastery)', 'Completed', 'wlt-1', '2026-07-03T19:29:34+00:00', 'sal-1782240702570-62');

SET FOREIGN_KEY_CHECKS = 1;
