<?php
/**
 * utils/backupExport.php - PHP database backup utility
 */

function escapeSqlVal($val) {
    if ($val === null) return "NULL";
    if (is_bool($val)) return $val ? "1" : "0";
    if (is_numeric($val)) return (string)$val;
    if (is_array($val) || is_object($val)) {
        $str = str_replace(['\\', "'"], ['\\\\', "''"], json_encode($val));
        return "'$str'";
    }
    $escaped = str_replace(['\\', "'"], ['\\\\', "''"], $val);
    return "'$escaped'";
}

function generateMySQLDump($db) {
    $sql = "-- =========================================================\n";
    $sql .= "-- Brillix Academy ERP Master MySQL Database Backup Dump\n";
    $sql .= "-- Generated At: " . date('c') . "\n";
    $sql .= "-- Target System compatibility: MySQL 5.7+ / 8.0+\n";
    $sql .= "-- =========================================================\n\n";
    
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";
    $sql .= "SET NAMES utf8mb4;\n\n";

    // 1. users
    $sql .= "-- Table: users\n";
    $sql .= "DROP TABLE IF EXISTS `users`;\n";
    $sql .= "CREATE TABLE `users` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `email` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `fullName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `role` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Active',\n";
    $sql .= "  `phone` VARCHAR(50) DEFAULT NULL,\n";
    $sql .= "  `country` VARCHAR(100) DEFAULT NULL,\n";
    $sql .= "  `referralCode` VARCHAR(50) DEFAULT NULL,\n";
    $sql .= "  `referredById` VARCHAR(100) DEFAULT NULL,\n";
    $sql .= "  `createdAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `avatarUrl` VARCHAR(255) DEFAULT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['users']) && is_array($db['users'])) {
        foreach ($db['users'] as $u) {
            $sql .= sprintf(
                "INSERT INTO `users` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($u['id']), escapeSqlVal($u['email']), escapeSqlVal($u['fullName']),
                escapeSqlVal($u['role']), escapeSqlVal($u['status']), escapeSqlVal(isset($u['phone']) ? $u['phone'] : null),
                escapeSqlVal(isset($u['country']) ? $u['country'] : null), escapeSqlVal(isset($u['referralCode']) ? $u['referralCode'] : null),
                escapeSqlVal(isset($u['referredById']) ? $u['referredById'] : null), escapeSqlVal($u['createdAt']),
                escapeSqlVal(isset($u['avatarUrl']) ? $u['avatarUrl'] : null)
            );
        }
        $sql .= "\n";
    }

    // 2. courses
    $sql .= "-- Table: courses\n";
    $sql .= "DROP TABLE IF EXISTS `courses`;\n";
    $sql .= "CREATE TABLE `courses` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `title` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `description` TEXT,\n";
    $sql .= "  `category` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n";
    $sql .= "  `thumbnailUrl` VARCHAR(255) DEFAULT NULL,\n";
    $sql .= "  `zoomLink` VARCHAR(255) DEFAULT NULL,\n";
    $sql .= "  `zoomSchedule` VARCHAR(100) DEFAULT NULL,\n";
    $sql .= "  `rating` DECIMAL(3,2) NOT NULL DEFAULT 5.00,\n";
    $sql .= "  `lecturerId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `lecturerName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `publishedAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `lessonsCount` INT NOT NULL DEFAULT 0\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['courses']) && is_array($db['courses'])) {
        foreach ($db['courses'] as $c) {
            $sql .= sprintf(
                "INSERT INTO `courses` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($c['id']), escapeSqlVal($c['title']), escapeSqlVal($c['description']),
                escapeSqlVal($c['category']), escapeSqlVal($c['price']), escapeSqlVal($c['thumbnailUrl']),
                escapeSqlVal(isset($c['zoomLink']) ? $c['zoomLink'] : null), escapeSqlVal(isset($c['zoomSchedule']) ? $c['zoomSchedule'] : null),
                escapeSqlVal($c['rating']), escapeSqlVal($c['lecturerId']), escapeSqlVal($c['lecturerName']),
                escapeSqlVal($c['publishedAt']), escapeSqlVal($c['lessonsCount'])
            );
        }
        $sql .= "\n";
    }

    // 3. lessons
    $sql .= "-- Table: lessons\n";
    $sql .= "DROP TABLE IF EXISTS `lessons`;\n";
    $sql .= "CREATE TABLE `lessons` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `courseId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `title` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `videoUrl` VARCHAR(255) NOT NULL,\n";
    $sql .= "  `duration` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `sort_order` INT NOT NULL DEFAULT 0\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['lessons']) && is_array($db['lessons'])) {
        foreach ($db['lessons'] as $l) {
            $sql .= sprintf(
                "INSERT INTO `lessons` VALUES (%s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($l['id']), escapeSqlVal($l['courseId']), escapeSqlVal($l['title']),
                escapeSqlVal($l['videoUrl']), escapeSqlVal($l['duration']), escapeSqlVal(isset($l['order']) ? $l['order'] : 0)
            );
        }
        $sql .= "\n";
    }

    // 4. resources
    $sql .= "-- Table: resources\n";
    $sql .= "DROP TABLE IF EXISTS `resources`;\n";
    $sql .= "CREATE TABLE `resources` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `courseId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `title` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `url` VARCHAR(255) NOT NULL,\n";
    $sql .= "  `type` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `uploadedAt` VARCHAR(50) NOT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['resources']) && is_array($db['resources'])) {
        foreach ($db['resources'] as $r) {
            $sql .= sprintf(
                "INSERT INTO `resources` VALUES (%s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($r['id']), escapeSqlVal($r['courseId']), escapeSqlVal($r['title']),
                escapeSqlVal($r['url']), escapeSqlVal($r['type']), escapeSqlVal($r['uploadedAt'])
            );
        }
        $sql .= "\n";
    }

    // 5. enrollments
    $sql .= "-- Table: enrollments\n";
    $sql .= "DROP TABLE IF EXISTS `enrollments`;\n";
    $sql .= "CREATE TABLE `enrollments` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `studentId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `courseId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `progress` INT NOT NULL DEFAULT 0,\n";
    $sql .= "  `joinedAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Active',\n";
    $sql .= "  `completedAt` VARCHAR(50) DEFAULT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['enrollments']) && is_array($db['enrollments'])) {
        foreach ($db['enrollments'] as $e) {
            $sql .= sprintf(
                "INSERT INTO `enrollments` VALUES (%s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($e['id']), escapeSqlVal($e['studentId']), escapeSqlVal($e['courseId']),
                escapeSqlVal($e['progress']), escapeSqlVal($e['joinedAt']), escapeSqlVal($e['status']),
                escapeSqlVal(isset($e['completedAt']) ? $e['completedAt'] : null)
            );
        }
        $sql .= "\n";
    }

    // 6. payments
    $sql .= "-- Table: payments\n";
    $sql .= "DROP TABLE IF EXISTS `payments`;\n";
    $sql .= "CREATE TABLE `payments` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `studentId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `studentName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `studentEmail` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `courseId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `courseTitle` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n";
    $sql .= "  `paymentMethod` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `transactionId` VARCHAR(100) DEFAULT NULL,\n";
    $sql .= "  `slipUrl` VARCHAR(255) DEFAULT NULL,\n";
    $sql .= "  `bankName` VARCHAR(100) DEFAULT NULL,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',\n";
    $sql .= "  `createdAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `invoiceUrl` VARCHAR(255) DEFAULT NULL,\n";
    $sql .= "  `paymentType` VARCHAR(50) NOT NULL DEFAULT 'Full',\n";
    $sql .= "  `installments` LONGTEXT DEFAULT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['payments']) && is_array($db['payments'])) {
        foreach ($db['payments'] as $p) {
            $sql .= sprintf(
                "INSERT INTO `payments` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($p['id']), escapeSqlVal($p['studentId']), escapeSqlVal($p['studentName']),
                escapeSqlVal($p['studentEmail']), escapeSqlVal($p['courseId']), escapeSqlVal($p['courseTitle']),
                escapeSqlVal($p['amount']), escapeSqlVal($p['paymentMethod']), escapeSqlVal(isset($p['transactionId']) ? $p['transactionId'] : null),
                escapeSqlVal(isset($p['slipUrl']) ? $p['slipUrl'] : null), escapeSqlVal(isset($p['bankName']) ? $p['bankName'] : null),
                escapeSqlVal($p['status']), escapeSqlVal($p['createdAt']), escapeSqlVal(isset($p['invoiceUrl']) ? $p['invoiceUrl'] : null),
                escapeSqlVal($p['paymentType']), escapeSqlVal(isset($p['installments']) ? $p['installments'] : null)
            );
        }
        $sql .= "\n";
    }

    // 7. referrals
    $sql .= "-- Table: referrals\n";
    $sql .= "DROP TABLE IF EXISTS `referrals`;\n";
    $sql .= "CREATE TABLE `referrals` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `referrerId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `referrerName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `refereeId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `refereeName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `referredAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',\n";
    $sql .= "  `orderValue` DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n";
    $sql .= "  `commissionEarned` DECIMAL(10,2) NOT NULL DEFAULT 0.00\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['referrals']) && is_array($db['referrals'])) {
        foreach ($db['referrals'] as $r) {
            $sql .= sprintf(
                "INSERT INTO `referrals` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($r['id']), escapeSqlVal($r['referrerId']), escapeSqlVal($r['referrerName']),
                escapeSqlVal($r['refereeId']), escapeSqlVal($r['refereeName']), escapeSqlVal($r['referredAt']),
                escapeSqlVal($r['status']), escapeSqlVal($r['orderValue']), escapeSqlVal($r['commissionEarned'])
            );
        }
        $sql .= "\n";
    }

    // 8. commissions
    $sql .= "-- Table: commissions\n";
    $sql .= "DROP TABLE IF EXISTS `commissions`;\n";
    $sql .= "CREATE TABLE `commissions` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `referralId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `userId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `userName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `userRole` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',\n";
    $sql .= "  `createdAt` VARCHAR(50) NOT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['commissions']) && is_array($db['commissions'])) {
        foreach ($db['commissions'] as $com) {
            $sql .= sprintf(
                "INSERT INTO `commissions` VALUES (%s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($com['id']), escapeSqlVal($com['referralId']), escapeSqlVal($com['userId']),
                escapeSqlVal($com['userName']), escapeSqlVal($com['userRole']), escapeSqlVal($com['amount']),
                escapeSqlVal($com['status']), escapeSqlVal($com['createdAt'])
            );
        }
        $sql .= "\n";
    }

    // 9. withdrawals
    $sql .= "-- Table: withdrawals\n";
    $sql .= "DROP TABLE IF EXISTS `withdrawals`;\n";
    $sql .= "CREATE TABLE `withdrawals` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `userId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `userName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `userEmail` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,\n";
    $sql .= "  `bankName` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `accountNumber` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `accountHolder` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `status` VARCHAR(50) NOT NULL DEFAULT 'Pending',\n";
    $sql .= "  `requestedAt` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `processedAt` VARCHAR(50) DEFAULT NULL\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['withdrawals']) && is_array($db['withdrawals'])) {
        foreach ($db['withdrawals'] as $w) {
            $sql .= sprintf(
                "INSERT INTO `withdrawals` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($w['id']), escapeSqlVal($w['userId']), escapeSqlVal($w['userName']),
                escapeSqlVal($w['userEmail']), escapeSqlVal($w['amount']), escapeSqlVal($w['bankName']),
                escapeSqlVal($w['accountNumber']), escapeSqlVal($w['accountHolder']), escapeSqlVal($w['status']),
                escapeSqlVal($w['requestedAt']), escapeSqlVal(isset($w['processedAt']) ? $w['processedAt'] : null)
            );
        }
        $sql .= "\n";
    }

    // 10. attendance
    $sql .= "-- Table: attendance\n";
    $sql .= "DROP TABLE IF EXISTS `attendance`;\n";
    $sql .= "CREATE TABLE `attendance` (\n";
    $sql .= "  `id` VARCHAR(100) NOT NULL PRIMARY KEY,\n";
    $sql .= "  `courseId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `courseTitle` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `studentId` VARCHAR(100) NOT NULL,\n";
    $sql .= "  `studentName` VARCHAR(150) NOT NULL,\n";
    $sql .= "  `sessionTitle` VARCHAR(200) NOT NULL,\n";
    $sql .= "  `date` VARCHAR(50) NOT NULL,\n";
    $sql .= "  `present` TINYINT(1) NOT NULL DEFAULT 0,\n";
    $sql .= "  `joinTime` VARCHAR(50) DEFAULT NULL,\n";
    $sql .= "  `durationMins` INT DEFAULT NULL,\n";
    $sql .= "  `method` VARCHAR(50) NOT NULL DEFAULT 'Manual'\n";
    $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    if (isset($db['attendance']) && is_array($db['attendance'])) {
        foreach ($db['attendance'] as $att) {
            $sql .= sprintf(
                "INSERT INTO `attendance` VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s);\n",
                escapeSqlVal($att['id']), escapeSqlVal($att['courseId']), escapeSqlVal($att['courseTitle']),
                escapeSqlVal($att['studentId']), escapeSqlVal($att['studentName']), escapeSqlVal($att['sessionTitle']),
                escapeSqlVal($att['date']), escapeSqlVal($att['present']), escapeSqlVal(isset($att['joinTime']) ? $att['joinTime'] : null),
                escapeSqlVal(isset($att['durationMins']) ? $att['durationMins'] : null), escapeSqlVal($att['method'])
            );
        }
        $sql .= "\n";
    }

    $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $sql;
}

function outputZipBackup($db) {
    $zip = new ZipArchive();
    $filename = tempnam(sys_get_temp_dir(), 'zip');
    
    if ($zip->open($filename, ZipArchive::CREATE) !== TRUE) {
        throw new Exception("Cannot create ZIP file");
    }

    // 1. JSON Data
    $zip->addFromString('database_backup.json', json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    // 2. MySQL Script
    $zip->addFromString('database_backup.sql', generateMySQLDump($db));

    // 3. README
    $readme = "# Brillix ERP Administrative Backup Archive\n\n";
    $readme .= "## Metadata\n";
    $readme .= "- **Date Generated**: " . date('r') . "\n";
    $readme .= "- **Total Users Accounted**: " . count(isset($db['users']) ? $db['users'] : []) . "\n";
    $readme .= "- **Total Active Syllabuses**: " . count(isset($db['courses']) ? $db['courses'] : []) . "\n";
    $readme .= "- **Enrollment Registrations**: " . count(isset($db['enrollments']) ? $db['enrollments'] : []) . "\n";
    $readme .= "- **Settle Payments Logged**: " . count(isset($db['payments']) ? $db['payments'] : []) . "\n";
    $readme .= "- **Active Audit Trails**: " . count(isset($db['logs']) ? $db['logs'] : []) . "\n\n";
    $readme .= "## Recovery Methods\n";
    $readme .= "1. **JSON Direct**: Restore this archive directly into standard MongoDB or local-storage state models.\n";
    $readme .= "2. **MySQL / SQL Relational Integration**: Import the generated `database_backup.sql` physically into any workbench instance.\n";
    $zip->addFromString('BACKUP_README.md', $readme);

    $zip->close();

    // Headers to download
    $dateStr = date('Y-m-d');
    $timeStr = date('H-i-s');
    header('Content-Type: application/zip');
    header('Content-Length: ' . filesize($filename));
    header('Content-Disposition: attachment; filename="brillix_backup_bundle_' . $dateStr . '_' . $timeStr . '.zip"');
    
    // Clean buffers
    ob_clean();
    flush();
    
    readfile($filename);
    unlink($filename);
    exit;
}
