-- =========================================================
-- Brillix Academy ERP Master MySQL Database Backup Dump
-- Generated At: 2026-06-18T21:14:37+00:00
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
INSERT INTO `users` VALUES ('usr-marketer', 'marketer@brillix.com', 'kanishka', 'Kanishka Bandara', 'Marketing Team', 'Active', '+94 70 777 8899', 'Sri Lanka', NULL, NULL, '2026-01-10T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-student', 'student@brillix.com', 'student', 'Sahan Gunathilake', 'Marketing Team', 'Active', '+94 75 222 3344', 'Sri Lanka', NULL, NULL, '2026-02-01T10:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-finance', 'finance@brillix.com', 'finance', 'Ruwan Gunawardena', 'Accountant Manager', 'Active', '+94 76 999 8811', 'Sri Lanka', NULL, NULL, '2026-01-06T11:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-mkt-manager', 'manager@brillix.com', 'manager', 'Amara Wijesinghe', 'Marketing Manager', 'Active', '+94 77 111 2233', 'Sri Lanka', NULL, NULL, '2026-01-12T09:00:00Z', NULL);
INSERT INTO `users` VALUES ('usr-1781020809571', 'rohan@gmail.com', 'rohan123', 'Rohan Gunasekara', 'Student', 'Active', +94771234567, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-09T16:00:09+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781023052512', 'uhkjfhdfvh@gmail.com', 'haritha', 'haritha', 'Student', 'Active', 0245568555, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-09T16:37:32+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781193886882', 'johndoe@gmail.com', 'johndoe123', 'John Doe student', 'Student', 'Active', '', 'Sri Lanka', 'usr-admin', 'Super Admin Brillix', '2026-06-11T16:04:46+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781238063375', 'teststudent1@example.com', 'teststudent1', 'Test Student', 'Student', 'Active', +94771234567, 'Sri LankaSri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-12T04:21:03+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781453934631', 'pgayantha688@gmail.com', 'Thilanka', 'Sadun', 'Student', 'Active', +94720913709, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-14T16:18:54+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781455336588', 'pjjugayantha688@gmail.com', 'rdhrdhreurh', 'Pasan Gayantha', 'Student', 'Active', +94720913709, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-14T16:42:16+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781455526730', 'sspanda907@gmail.com', 'rhfhrd', 'chdgft', 'Student', 'Active', 54565445434, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-14T16:45:26+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781477926840', 'subagent@brillix.com', 'subagentmkt', 'Browser Subagent Marketer (Edited)', 'Marketing Team', 'Active', '', 'Sri Lanka', NULL, NULL, '2026-06-14T22:58:46+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781514562749', 'testseq@brillix.com', 'CRN 110', 'Test Sequential Student', 'Student', 'Active', 1234567, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-15T09:09:22+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781514936928', 'sakuraperera@gmail.com', 'CRN 111', 'sakura perera', 'Student', 'Active', 0702589654, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-15T09:15:36+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781515502135', 'chathurapriyadharshana688@gmail.com', 'MRN 112', 'Chathura Priyadharshana', 'Marketing Team', 'Active', 0781259327, 'Sri Lanka', 'usr-marketer', 'Kanishka Bandara', '2026-06-15T09:25:02+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781522435546', 'SADUFHDHF@GMAIL.COM', 'CRN 112', 'SADUN DANUSHKA', 'Student', 'Active', 015485795, 'Sri Lanka', 'usr-1781515502135', 'Chathura Priyadharshana', '2026-06-15T11:20:35+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781522688812', 'SADUFgggHDHF@GMAIL.COM', 'MRN 113', 'ELGJR', 'Marketing Team', 'Active', 015485795, 'Sri Lanka', 'usr-1781515502135', 'Chathura Priyadharshana', '2026-06-15T11:24:48+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781524858845', 'pgayantha6ppp88@gmail.com', 'CRN 113', 'Pasan Gayanthag', 'Student', 'Active', +947209137094, 'Sri Lanka', 'usr-mkt-manager', 'Amara Wijesinghe', '2026-06-15T12:00:58+00:00', NULL);
INSERT INTO `users` VALUES ('usr-1781800275074', 'worksagii00@gmail.com', 'CRN 114', 'Work Sagii', 'Student', 'Active', +94766185627, 'Sri Lanka', 'usr-admin', 'Super Admin Brillix', '2026-06-18T16:31:15+00:00', NULL);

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

INSERT INTO `courses` VALUES ('crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'Master modern multi-tenant cloud application design. Includes secure Node API structure, React 19, responsive styling, and fast database strategies.', 'Software Engineering', 45000, 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000001', 'Every Saturday at 6:00 PM (LKR Time)', 4.8, 'usr-lecturer', 'Prof. Rohan Silva', '2026-01-05T09:00:00Z', 4);
INSERT INTO `courses` VALUES ('crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 'An intensive enterprise-focused syllabus exploring modules integration, human resource frameworks, and secure high-frequency transaction verification.', 'Commerce & Accounting', 65000, 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000002', 'Every Sunday at 3:00 PM (LKR Time)', 4.9, 'usr-lecturer', 'Prof. Rohan Silva', '2026-01-10T10:00:00Z', 3);
INSERT INTO `courses` VALUES ('crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'Unlock high-performance growth loops, programmatic acquisition, referral programs, visual dashboard design, and multi-channel lead tracking.', 'Digital Marketing', 30000, 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=600&auto=format&fit=crop&q=60', 'https://zoom.us/j/94200000003', 'Every Wednesday at 7:30 PM (LKR Time)', 4.6, 'usr-admin', 'Super Admin Brillix', '2026-01-15T10:00:00Z', 3);
INSERT INTO `courses` VALUES ('crs-1780988303359', 'crypto', '', 'Digital Marketing', 19900, 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600', '', '', 5, 'usr-lecturer', 'Prof. Rohan Silva', '2026-06-09T06:58:23+00:00', 0);
INSERT INTO `courses` VALUES ('crs-1781732946137', 'Software Engineering', 'Software Engineering Syllabus', 'Information Systems', 35000, 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600', 'https://zoom.us/j/942abc', 'Saturday 9:00 AM', 5, 'usr-lecturer', 'Prof. Rohan Silva', '2026-06-17T21:49:06+00:00', 0);
INSERT INTO `courses` VALUES ('crs-1781805295401', 'asxsxasxasx', 'hgh', 'Software Engineering', 5555555, 'ghnhgh', 'ghghgh', 'hghghg', 5, 'usr-admin', 'Super Admin Brillix', '2026-06-18T17:54:55+00:00', 0);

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
INSERT INTO `enrollments` VALUES ('enr-1780991039570', 'usr-student', 'crs-1780988303359', 0, '2026-06-09T07:43:59+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781020809571', 'usr-1781020809571', 'crs-mern', 0, '2026-06-09T16:00:09+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781023052512', 'usr-1781023052512', 'crs-1780988303359', 0, '2026-06-09T16:37:32+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781193886886', 'usr-1781193886882', 'crs-mern', 0, '2026-06-11T16:04:46+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781238063379', 'usr-1781238063375', 'crs-mern', 0, '2026-06-12T04:21:03+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781453934632', 'usr-1781453934631', 'crs-1780988303359', 0, '2026-06-14T16:18:54+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781455336588', 'usr-1781455336588', 'crs-1780988303359', 0, '2026-06-14T16:42:16+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781455526730', 'usr-1781455526730', 'crs-1780988303359', 0, '2026-06-14T16:45:26+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781514562760', 'usr-1781514562749', 'crs-mern', 0, '2026-06-15T09:09:22+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781514936928', 'usr-1781514936928', 'crs-1780988303359', 0, '2026-06-15T09:15:36+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781515502135', 'usr-1781515502135', 'crs-1780988303359', 0, '2026-06-15T09:25:02+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781522435546', 'usr-1781522435546', 'crs-1780988303359', 0, '2026-06-15T11:20:35+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781522688813', 'usr-1781522688812', 'crs-mkt', 0, '2026-06-15T11:24:48+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781524858845', 'usr-1781524858845', 'crs-1780988303359', 0, '2026-06-15T12:00:58+00:00', 'Active', NULL);
INSERT INTO `enrollments` VALUES ('enr-1781800275074', 'usr-1781800275074', 'crs-1780988303359', 0, '2026-06-18T16:31:15+00:00', 'Active', NULL);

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
INSERT INTO `payments` VALUES ('pay-1002', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-erp', 'Advanced Business ERP Architectures & Multi-Tenant Systems', 65000, 'Commercial Bank', NULL, NULL, NULL, 'Rejected', '2026-06-01T14:00:00Z', NULL, 'Installment', '[{"id":"inst-1","number":1,"description":"1st Installment","amount":25000,"dueDate":"2026-06-01","status":"Pending Approval","slipUrl":"mock_slip_sampath.jpg"},{"id":"inst-2","number":2,"description":"2nd Installment","amount":20000,"dueDate":"2026-07-01","status":"Unpaid"},{"id":"inst-3","number":3,"description":"3rd Installment","amount":20000,"dueDate":"2026-08-01","status":"Unpaid"}]');
INSERT INTO `payments` VALUES ('pay-50617', 'usr-student', 'Sahan Gunathilake', 'student@brillix.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 50000, 'Commercial Bank', NULL, 'uploads/BrillixLogo_White_.png', 'giha', 'Rejected', '2026-06-09T04:31:11+00:00', NULL, 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-38077', 'usr-1781020809571', 'Rohan Gunasekara', 'rohan@gmail.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Slip Upload', 'edwedwed', '', 'Commercial Bank', 'Approved', '2026-06-09T16:00:09+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-58501', 'usr-1781023052512', 'haritha', 'uhkjfhdfvh@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 1111, '', 'Commercial Bank', 'Approved', '2026-06-09T16:37:32+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-98162', 'usr-1781193886882', 'John Doe student', 'johndoe@gmail.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Slip Upload', 'TXN-SEYLAN-789', '', 'Seylan Bank', 'Approved', '2026-06-11T16:04:46+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-10898', 'usr-1781238063375', 'Test Student', 'teststudent1@example.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Slip Upload', 'TXN-TEST-12345', '', 'Sampath Bank', 'Approved', '2026-06-12T04:21:03+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-40647', 'usr-1781453934631', 'Sadun', 'pgayantha688@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 45963987786678786786, 'uploads/1ZeATVStXH.jpg', 'Sampath Bank', 'Approved', '2026-06-14T16:18:54+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-82577', 'usr-1781455336588', 'Pasan Gayantha', 'pjjugayantha688@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 'fffffhghhhghghg', 'uploads/1ZeATVStXH.jpg', 'Commercial Bank', 'Approved', '2026-06-14T16:42:16+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-89465', 'usr-1781455526730', 'chdgft', 'sspanda907@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 454541, 'uploads/msedge_RhQpdkdWhM.png', 'Commercial Bank', 'Approved', '2026-06-14T16:45:26+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-36518', 'usr-1781514562749', 'Test Sequential Student', 'testseq@brillix.com', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 45000, 'Slip Upload', 5351351351351, '', 'Commercial Bank', 'Approved', '2026-06-15T09:09:22+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-87308', 'usr-1781514936928', 'sakura perera', 'sakuraperera@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 'uhuh545455445', 'uploads/DASHUSDT.P_2026-06-15_14-40-35_1781514925_6a2fc2adcace3.png', 'Commercial Bank', 'Approved', '2026-06-15T09:15:36+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-28101', 'usr-1781515502135', 'Chathura Priyadharshana', 'chathurapriyadharshana688@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 4545454545454, 'uploads/DASHUSDT.P_2026-06-15_14-36-58_1781515499_6a2fc4eb62b93.png', 'Commercial Bank', 'Approved', '2026-06-15T09:25:02+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-99774', 'usr-1781522435546', 'SADUN DANUSHKA', 'SADUFHDHF@GMAIL.COM', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 5555555555555, 'uploads/TAOUSDT.P_2026-06-15_15-24-11_1781522432_6a2fe0003cf6a.png', 'Commercial Bank', 'Approved', '2026-06-15T11:20:35+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-32704', 'usr-1781522688812', 'ELGJR', 'SADUFgggHDHF@GMAIL.COM', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 30000, 'Slip Upload', 5645684684, 'uploads/TAOUSDT.P_2026-06-15_15-24-11_1781522640_6a2fe0d0031a7.png', 'Commercial Bank', 'Approved', '2026-06-15T11:24:48+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-42948', 'usr-1781524858845', 'Pasan Gayanthag', 'pgayantha6ppp88@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', 867786464664, 'uploads/GwldAek8xv_1781524849_6a2fe97168add.png', 'Commercial Bank', 'Approved', '2026-06-15T12:00:58+00:00', '#', 'Full', NULL);
INSERT INTO `payments` VALUES ('pay-83783', 'usr-1781800275074', 'Work Sagii', 'worksagii00@gmail.com', 'crs-1780988303359', 'crypto', 19900, 'Slip Upload', '2qsqdwqdwdwd', 'uploads/DHANASHAKTHI_HOLDINGS_compressed_1781800260_6a341d44dc00b.png', 'Commercial Bank', 'Approved', '2026-06-18T16:31:15+00:00', '#', 'Full', NULL);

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

INSERT INTO `wallets` VALUES ('wlt-1', 'Commercial Bank', 276010, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-2', 'Sampath Bank', 2313500, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-3', 'Petty Cash Wallet', 69000, '2026-06-01T08:00:00Z');
INSERT INTO `wallets` VALUES ('wlt-1781193802320-42', 'Seylan Bank Wallet', 245000, '2026-06-11T16:03:22+00:00');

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

INSERT INTO `salaries` VALUES ('sal-1', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-student', 'Sahan Gunathilake', 27000, 'Paid', '2026-06-01T09:00:00Z', '2026-06-09T17:26:34+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1781026045863-92', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-1781020809571', 'Rohan Gunasekara', 27000, 'Paid', '2026-06-09T17:27:25+00:00', '2026-06-09T17:31:29+00:00', 'wlt-1');
INSERT INTO `salaries` VALUES ('sal-1781193924041-99', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-1781193886882', 'John Doe student', 27000, 'Paid', '2026-06-11T16:05:24+00:00', '2026-06-12T04:28:20+00:00', 'wlt-2');
INSERT INTO `salaries` VALUES ('sal-1781238343660-78', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-1781238063375', 'Test Student', 27000, 'Paid', '2026-06-12T04:25:43+00:00', '2026-06-12T04:28:21+00:00', 'wlt-2');
INSERT INTO `salaries` VALUES ('sal-1781242171896-67', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781023052512', 'haritha', 1000, 'Paid', '2026-06-12T05:29:31+00:00', '2026-06-18T14:17:45+00:00', 'wlt-3');
INSERT INTO `salaries` VALUES ('sal-1781454848773-35', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781453934631', 'Sadun', 11940, 'Pending', '2026-06-14T16:34:08+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781455395329-61', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781455336588', 'Pasan Gayantha', 11940, 'Pending', '2026-06-14T16:43:15+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781455571126-78', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781455526730', 'chdgft', 11940, 'Pending', '2026-06-14T16:46:11+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781515046219-79', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781514936928', 'sakura perera', 11940, 'Pending', '2026-06-15T09:17:26+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781515050041-83', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781514936928', 'sakura perera', 11940, 'Pending', '2026-06-15T09:17:30+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781515545223-57', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781515502135', 'Chathura Priyadharshana', 11940, 'Pending', '2026-06-15T09:25:45+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781520081297-59', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-mern', 'Full Stack Cloud Application Development (MERN & Vite)', 'usr-1781514562749', 'Test Sequential Student', 27000, 'Pending', '2026-06-15T10:41:21+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781522523757-54', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781522435546', 'SADUN DANUSHKA', 11940, 'Pending', '2026-06-15T11:22:03+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781522862656-51', 'usr-admin', 'Super Admin Brillix', 'crs-mkt', 'Enterprise Digital Marketing Operations & Automation', 'usr-1781522688812', 'ELGJR', 18000, 'Pending', '2026-06-15T11:27:42+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781525705414-25', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781524858845', 'Pasan Gayanthag', 11940, 'Pending', '2026-06-15T12:15:05+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781792265276-38', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781023052512', 'haritha', 10940, 'Pending', '2026-06-12T05:29:31+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803766446-21', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:26+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803769967-12', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:29+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803770532-19', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:30+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803770680-41', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:30+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803770837-16', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:30+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803774274-53', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:34+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803778813-22', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:38+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803783734-40', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:43+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803784132-59', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:44+00:00', NULL, NULL);
INSERT INTO `salaries` VALUES ('sal-1781803784298-29', 'usr-lecturer', 'Prof. Rohan Silva', 'crs-1780988303359', 'crypto', 'usr-1781800275074', 'Work Sagii', 11940, 'Pending', '2026-06-18T17:29:44+00:00', NULL, NULL);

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
INSERT INTO `transactions` VALUES ('txn-1781025994377-83', 'Salary', 27000, 'Lecturer Salary Settle: Prof. Rohan Silva (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1', '2026-06-09T17:26:34+00:00', 'sal-1');
INSERT INTO `transactions` VALUES ('txn-1781026045863-11', 'Income', 45000, 'Course Registration: Rohan Gunasekara (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-3', '2026-06-09T17:27:25+00:00', 'pay-38077');
INSERT INTO `transactions` VALUES ('txn-1781026212559-29', 'Transfer', 1473000, 'Fund Transfer from Commercial Bank to Sampath Bank', 'Completed', 'wlt-1', '2026-06-09T17:30:12+00:00', NULL);
INSERT INTO `transactions` VALUES ('txn-1781026289021-80', 'Salary', 27000, 'Lecturer Salary Settle: Prof. Rohan Silva (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1', '2026-06-09T17:31:29+00:00', 'sal-1781026045863-92');
INSERT INTO `transactions` VALUES ('txn-1781193924041-49', 'Income', 45000, 'Course Registration: John Doe student (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1781193802320-42', '2026-06-11T16:05:24+00:00', 'pay-98162');
INSERT INTO `transactions` VALUES ('txn-1781238343660-87', 'Income', 45000, 'Course Registration: Test Student (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-2', '2026-06-12T04:25:43+00:00', 'pay-10898');
INSERT INTO `transactions` VALUES ('txn-1781238500972-78', 'Salary', 27000, 'Lecturer Salary Settle: Prof. Rohan Silva (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-2', '2026-06-12T04:28:20+00:00', 'sal-1781193924041-99');
INSERT INTO `transactions` VALUES ('txn-1781238501101-48', 'Salary', 27000, 'Lecturer Salary Settle: Prof. Rohan Silva (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-2', '2026-06-12T04:28:21+00:00', 'sal-1781238343660-78');
INSERT INTO `transactions` VALUES ('txn-1781239135693-46', 'Salary', 6750, 'Marketer Payout Settle: Kanishka Bandara (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1', '2026-06-12T04:38:55+00:00', 'mktpay-1781238343660-40');
INSERT INTO `transactions` VALUES ('txn-1781242171896-99', 'Income', 19900, 'Course Registration: haritha (crypto)', 'Completed', 'wlt-1781242135481-46', '2026-06-12T05:29:31+00:00', 'pay-58501');
INSERT INTO `transactions` VALUES ('txn-1781454848773-56', 'Income', 19900, 'Course Registration: Sadun (crypto)', 'Completed', 'wlt-1', '2026-06-14T16:34:08+00:00', 'pay-40647');
INSERT INTO `transactions` VALUES ('txn-1781455395329-62', 'Income', 19900, 'Course Registration: Pasan Gayantha (crypto)', 'Completed', 'wlt-1', '2026-06-14T16:43:15+00:00', 'pay-82577');
INSERT INTO `transactions` VALUES ('txn-1781455571126-40', 'Income', 19900, 'Course Registration: chdgft (crypto)', 'Completed', 'wlt-1', '2026-06-14T16:46:11+00:00', 'pay-89465');
INSERT INTO `transactions` VALUES ('txn-1781515046219-54', 'Income', 19900, 'Course Registration: sakura perera (crypto)', 'Completed', 'wlt-1', '2026-06-15T09:17:26+00:00', 'pay-87308');
INSERT INTO `transactions` VALUES ('txn-1781515050040-49', 'Income', 19900, 'Course Registration: sakura perera (crypto)', 'Completed', 'wlt-1', '2026-06-15T09:17:30+00:00', 'pay-87308');
INSERT INTO `transactions` VALUES ('txn-1781515545222-61', 'Income', 19900, 'Course Registration: Chathura Priyadharshana (crypto)', 'Completed', 'wlt-1', '2026-06-15T09:25:45+00:00', 'pay-28101');
INSERT INTO `transactions` VALUES ('txn-1781520081297-71', 'Income', 45000, 'Course Registration: Test Sequential Student (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1', '2026-06-15T10:41:21+00:00', 'pay-36518');
INSERT INTO `transactions` VALUES ('txn-1781520577364-57', 'Salary', 6000, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781515046219-82');
INSERT INTO `transactions` VALUES ('txn-1781520577410-43', 'Salary', 2985, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781242171896-85');
INSERT INTO `transactions` VALUES ('txn-1781520577448-43', 'Salary', 2985, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781454848773-83');
INSERT INTO `transactions` VALUES ('txn-1781520577485-40', 'Salary', 2985, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781455571126-36');
INSERT INTO `transactions` VALUES ('txn-1781520577519-98', 'Salary', 6000, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781515545223-32');
INSERT INTO `transactions` VALUES ('txn-1781520577556-27', 'Salary', 2985, 'Marketer Payout Settle: Kanishka Bandara (crypto)', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781455395329-94');
INSERT INTO `transactions` VALUES ('txn-1781520577591-85', 'Salary', 0, 'Marketer Payout Settle: Kanishka Bandara (Full Stack Cloud Application Development (MERN & Vite))', 'Completed', 'wlt-1', '2026-06-15T10:49:37+00:00', 'mktpay-1781520081297-88');
INSERT INTO `transactions` VALUES ('txn-1781522523757-58', 'Income', 19900, 'Course Registration: SADUN DANUSHKA (crypto)', 'Completed', 'wlt-1', '2026-06-15T11:22:03+00:00', 'pay-99774');
INSERT INTO `transactions` VALUES ('txn-1781522862656-38', 'Income', 30000, 'Course Registration: ELGJR (Enterprise Digital Marketing Operations & Automation)', 'Completed', 'wlt-1', '2026-06-15T11:27:42+00:00', 'pay-32704');
INSERT INTO `transactions` VALUES ('txn-1781525705414-15', 'Income', 19900, 'Course Registration: Pasan Gayanthag (crypto)', 'Completed', 'wlt-1', '2026-06-15T12:15:05+00:00', 'pay-42948');
INSERT INTO `transactions` VALUES ('txn-1781792265276-13', 'Salary', 1000, 'Withdrawal Approved: Prof. Rohan Silva (Lecturer)', 'Completed', 'wlt-3', '2026-06-18T14:17:45+00:00', 'wreq-1781792135922-17');
INSERT INTO `transactions` VALUES ('txn-1781803766446-74', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-1', '2026-06-18T17:29:26+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803769967-61', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-1', '2026-06-18T17:29:29+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803770532-56', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-1', '2026-06-18T17:29:30+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803770680-49', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-1', '2026-06-18T17:29:30+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803770837-18', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-1', '2026-06-18T17:29:30+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803774274-60', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-2', '2026-06-18T17:29:34+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803778813-12', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-2', '2026-06-18T17:29:38+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803783734-22', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-2', '2026-06-18T17:29:43+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803784132-19', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-2', '2026-06-18T17:29:44+00:00', 'pay-83783');
INSERT INTO `transactions` VALUES ('txn-1781803784298-52', 'Income', 19900, 'Course Registration: Work Sagii (crypto)', 'Completed', 'wlt-2', '2026-06-18T17:29:44+00:00', 'pay-83783');

SET FOREIGN_KEY_CHECKS = 1;
