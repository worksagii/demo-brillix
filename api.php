<?php
/**
 * api.php - AJAX endpoints router and request processor
 */

require_once __DIR__ . '/utils/rate_limit.php';
checkRateLimit(true);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils/backupExport.php';

header('Content-Type: application/json');

// Check Request Input
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Resolve raw JSON input
$input = [];
$rawBody = file_get_contents('php://input');
if (!empty($rawBody)) {
    $input = json_decode($rawBody, true);
    if (!is_array($input)) {
        $input = [];
    }
}

// Helpers
function sendResponse($data, $statusCode = 200) {
    $activeRole = getActiveRole();
    if ($activeRole !== 'Super Admin') {
        // Collect Super Admin user IDs from db
        $superAdminIds = [];
        $rawDb = readDB();
        if (isset($rawDb['users'])) {
            foreach ($rawDb['users'] as $u) {
                if (isset($u['role']) && $u['role'] === 'Super Admin') {
                    $superAdminIds[$u['id']] = true;
                }
            }
        }
        
        // Define recursion helper
        $filterSuperAdmin = function($val) use (&$filterSuperAdmin, $superAdminIds, $rawDb) {
            if (!is_array($val)) {
                return $val;
            }
            
            // Check if this single item is Super Admin related
            $isSuperAdminRecord = function($item) use ($superAdminIds) {
                if (!is_array($item)) return false;
                if (isset($item['role']) && $item['role'] === 'Super Admin') return true;
                if (isset($item['id']) && isset($superAdminIds[$item['id']])) return true;
                if (isset($item['userId']) && isset($superAdminIds[$item['userId']])) return true;
                if (isset($item['lecturerId']) && isset($superAdminIds[$item['lecturerId']])) return true;
                if (isset($item['studentId']) && isset($superAdminIds[$item['studentId']])) return true;
                if (isset($item['marketerId']) && isset($superAdminIds[$item['marketerId']])) return true;
                return false;
            };

            // Check if sequential list
            $isList = false;
            if (!empty($val)) {
                $keys = array_keys($val);
                $isList = ($keys === range(0, count($val) - 1));
            }

            if ($isList) {
                $filteredList = [];
                foreach ($val as $item) {
                    if ($isSuperAdminRecord($item)) {
                        continue;
                    }
                    $filteredList[] = $filterSuperAdmin($item);
                }
                return $filteredList;
            } else {
                if ($isSuperAdminRecord($val)) {
                    return null;
                }
                // Mask names
                $academyDisplayName = isset($rawDb['settings']['academyName']) ? $rawDb['settings']['academyName'] : "Academy ERP";
                if (isset($val['lecturerId']) && isset($superAdminIds[$val['lecturerId']])) {
                    $val['lecturerName'] = $academyDisplayName;
                }
                if (isset($val['registeredById']) && isset($superAdminIds[$val['registeredById']])) {
                    $val['registeredByName'] = $academyDisplayName;
                }
                // Recursively filter keys
                foreach ($val as $key => $v) {
                    if (is_array($v)) {
                        $val[$key] = $filterSuperAdmin($v);
                    }
                }
                return $val;
            }
        };

        $data = $filterSuperAdmin($data);
    }

    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendError($message, $statusCode = 400) {
    sendResponse(['error' => $message], $statusCode);
}

function generateRandomPassword($length = 10) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

function requireAuth() {
    $user = getCurrentUser();
    if (!$user) {
        sendError('Unauthorized session access.', 401);
    }
    return $user;
}

function requireRoles($roles) {
    $user = requireAuth();
    if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Super Admin') {
        return $user;
    }
    if (!in_array($user['role'], $roles)) {
        sendError('Insufficient permission levels.', 403);
    }
    return $user;
}

function sendAutomatedEmail($email, $fullName, $courseName, $settings) {
    $subject = $settings['email_welcome_subject'] ?? 'Welcome to the Academy! - Registration Confirmed';
    $body = $settings['email_welcome_body'] ?? "Dear {student_name}, Welcome to our Academy! We are excited to inform you that your registration for the {course_name} course has been successfully processed. We will send further details shortly. Regards, Academy Team.";
    
    $body = str_replace(
        ['{student_name}', '{course_name}'],
        [$fullName, $courseName],
        $body
    );

    $logFile = __DIR__ . '/data/emails.log';
    $errorLogFile = __DIR__ . '/data/mail_errors.log';

    try {
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $settings['email_smtp_host'] ?? 'smtp.mailtrap.io';
            $mail->SMTPAuth   = true;
            $mail->Username   = $settings['email_smtp_user'] ?? 'smtp_user_test';
            $mail->Password   = $settings['email_smtp_pass'] ?? 'smtp_pass_test';
            $mail->Port       = (int)($settings['email_smtp_port'] ?? 2525);
            
            // Gmail SSL options bypass
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom('no-reply@academyerp.com', 'Academy Team');
            $mail->addAddress($email, $fullName);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->isHTML(false);

            $mail->send();
        } else {
            // Fallback to standard php mail if PHPMailer is not loaded
            $headers = "From: no-reply@academyerp.com\r\n";
            $headers .= "Reply-To: support@academyerp.com\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            if (!@mail($email, $subject, $body, $headers)) {
                throw new \Exception("PHP mail() function returned false.");
            }
        }

        // Log successful send
        $logEntry = "[" . date('c') . "] TO: " . $email . " | SUBJECT: " . $subject . "\n" . $body . "\n========================================\n\n";
        @file_put_contents($logFile, $logEntry, FILE_APPEND);

    } catch (\Exception $e) {
        // Silently log the error to mail_errors.log
        $errDir = dirname($errorLogFile);
        if (!is_dir($errDir)) {
            @mkdir($errDir, 0777, true);
        }
        $errEntry = "[" . date('c') . "] ERROR sending to " . $email . ": " . $e->getMessage() . "\n";
        @file_put_contents($errorLogFile, $errEntry, FILE_APPEND);
    }
}

function sendCredentialsEmail($email, $fullName, $role, $username, $password, &$db) {
    $subject = "Welcome to Academy ERP - Your Credentials";
    
    // Resolve dynamic system link
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    // Strip api.php and query parameters
    $pos = strpos($uri, 'api.php');
    if ($pos !== false) {
        $uri = substr($uri, 0, $pos);
    }
    $systemLink = $protocol . $host . $uri . "index.php";

    $message = "Hello " . $fullName . ",\n\n";
    $message .= "Your " . $role . " account has been successfully created in the Academy ERP.\n\n";
    $message .= "Here are your login credentials:\n";
    $message .= "----------------------------------------\n";
    $message .= "System Portal: " . $systemLink . "\n";
    $message .= "Username:      " . $username . "\n";
    $message .= "Personal Key:  " . $password . "\n";
    $message .= "----------------------------------------\n\n";
    $message .= "Please use these details to access your portal.\n\n";
    $message .= "Best Regards,\nAcademy ERP Administration";

    // Set headers
    $headers = "From: no-reply@academyerp.com\r\n";
    $headers .= "Reply-To: support@academyerp.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // 1. Try to send via standard PHP mail
    @mail($email, $subject, $message, $headers);

    // 2. Log to data/emails.log
    $logDir = __DIR__ . '/data';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/emails.log';
    $logEntry = "[" . date('c') . "] TO: " . $email . " | SUBJECT: " . $subject . "\n" . $message . "\n========================================\n\n";
    @file_put_contents($logFile, $logEntry, FILE_APPEND);

    // 3. Save to database array
    if (!isset($db['emails'])) {
        $db['emails'] = [];
    }
    $db['emails'][] = [
        "id" => "eml-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
        "to" => $email,
        "fullName" => $fullName,
        "role" => $role,
        "subject" => $subject,
        "body" => $message,
        "sentAt" => date('c')
    ];
}

// Hierarchical Maintenance lockout check
$apiUser = getCurrentUser();
$apiDb = readDB();
$apiSettings = isset($apiDb['settings']) ? $apiDb['settings'] : null;

// Global Portal Block check
if ($apiUser && !empty($apiSettings['globalPortalBlock']) && $apiUser['role'] !== 'Super Admin') {
    if ($action !== 'login' && $action !== 'logout') {
        sendError('Portal security error. Please contact ERP technical management.', 403);
    }
}

// User Suspended DB check
if ($apiUser) {
    $dbUsers = isset($apiDb['users']) ? $apiDb['users'] : [];
    $dbUser = null;
    foreach ($dbUsers as $u) {
        if ($u['id'] === $apiUser['id']) {
            $dbUser = $u;
            break;
        }
    }
    if ($dbUser && $dbUser['status'] === 'Suspended') {
        if ($action !== 'login' && $action !== 'logout') {
            sendError('Portal security error. Please contact ERP technical management.', 403);
        }
    }
}

// Emergency Technical Lock check
if ($apiUser && !empty($apiSettings['emergencyTechnicalLock']) && $apiUser['role'] !== 'Super Admin') {
    $emergencyScope = isset($apiSettings['emergencyLockScope']) ? $apiSettings['emergencyLockScope'] : 'global';
    $emergencyRoles = isset($apiSettings['emergencyLockedRoles']) ? $apiSettings['emergencyLockedRoles'] : [];
    
    $shouldLock = false;
    if ($emergencyScope === 'global') {
        $shouldLock = true;
    } elseif ($emergencyScope === 'targeted' && in_array($apiUser['role'], $emergencyRoles)) {
        $shouldLock = true;
    }
    
    if ($shouldLock) {
        if ($action !== 'login' && $action !== 'logout') {
            sendError('Technical issue detected. System login is temporarily disabled. Please contact Technical Management immediately.', 403);
        }
    }
}

if ($apiUser && isMaintenanceBlocked($apiUser, $apiSettings)) {
    if ($action !== 'login' && $action !== 'logout') {
        sendError('System is under maintenance. Access restricted.', 503);
    }
}

// Route Requests
switch ($action) {
    case 'login':
        if ($method !== 'POST') sendError('Invalid request method.');
        $email = isset($input['email']) ? trim($input['email']) : '';
        $password = isset($input['password']) ? $input['password'] : '';

        if (empty($email) || empty($password)) {
            sendError('Please supply email and password.');
        }

        $db = readDB();
        $userFound = null;
        foreach ($db['users'] as $u) {
            $isMatch = (strtolower($u['email']) === strtolower($email));
            if (!$isMatch && isset($u['username']) && !empty($u['username']) && strtolower($u['username']) === strtolower($email)) {
                $isMatch = true;
            }
            if ($isMatch && $u['password'] === $password) {
                $userFound = $u;
                break;
            }
        }

        if (!$userFound) {
            sendError('Invalid email credentials or master passkey combination.', 401);
        }

        if ($userFound['status'] === 'Suspended') {
            sendError('Portal security error. Please contact ERP technical management.', 403);
        }

        // Emergency Technical Lock validation on login
        $emergencyActive = !empty($db['settings']['emergencyTechnicalLock']);
        if ($emergencyActive && $userFound['role'] !== 'Super Admin') {
            $emergencyScope = isset($db['settings']['emergencyLockScope']) ? $db['settings']['emergencyLockScope'] : 'global';
            $emergencyRoles = isset($db['settings']['emergencyLockedRoles']) ? $db['settings']['emergencyLockedRoles'] : [];
            
            $shouldLock = false;
            if ($emergencyScope === 'global') {
                $shouldLock = true;
            } elseif ($emergencyScope === 'targeted' && in_array($userFound['role'], $emergencyRoles)) {
                $shouldLock = true;
            }
            
            if ($shouldLock) {
                sendError('Technical issue detected. System login is temporarily disabled. Please contact Technical Management immediately.', 403);
            }
        }

        $globalBlock = !empty($db['settings']['globalPortalBlock']);
        if ($globalBlock && $userFound['role'] !== 'Super Admin') {
            sendError('Portal security error. Please contact ERP technical management.', 403);
        }

        if ($userFound['role'] === 'Student') {
            sendError('Student portal access has been disabled.', 403);
        }

        // Set session
        $_SESSION['user'] = $userFound;
        unset($_SESSION['impersonated_role']); // clear old views

        appendAudit($userFound['id'], $userFound['fullName'], $userFound['role'], 'Successful Authentication', 'User logged in from portal interface.');

        sendResponse(['success' => true, 'user' => $userFound]);
        break;

    case 'logout':
        $user = getCurrentUser();
        if ($user) {
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Session Disconnected', 'Logged out.');
        }
        unset($_SESSION['user']);
        unset($_SESSION['impersonated_role']);
        session_destroy();
        
        // Redirect if standard web trigger
        header('Location: index.php');
        exit;

    case 'register':
        sendError('Student self-registration is disabled. Please contact a Marketer or Super Admin.', 403);
        break;

    case 'impersonate':
        if ($method !== 'POST') sendError('Invalid request method.');
        $user = requireRoles(['Super Admin']);
        $role = isset($input['role']) ? $input['role'] : null;

        if ($role === null || empty($role)) {
            unset($_SESSION['impersonated_role']);
            unset($_SESSION['impersonated_user_id']);
        } else {
            $_SESSION['impersonated_role'] = $role;
        }

        sendResponse(['success' => true]);
        break;

    case 'impersonate-user':
        if ($method !== 'POST') sendError('Invalid request method.');
        $user = requireRoles(['Super Admin']);
        $userId = isset($input['userId']) ? trim($input['userId']) : '';

        if (empty($userId)) {
            unset($_SESSION['impersonated_role']);
            unset($_SESSION['impersonated_user_id']);
        } else {
            $db = readDB();
            $roleFound = null;
            foreach ($db['users'] as $u) {
                if ($u['id'] === $userId) {
                    $roleFound = $u['role'];
                    break;
                }
            }
            if ($roleFound) {
                $_SESSION['impersonated_user_id'] = $userId;
                $_SESSION['impersonated_role'] = $roleFound;
            } else {
                sendError('User not found.');
            }
        }

        sendResponse(['success' => true]);
        break;

    case 'daily-reminder-check':
        // Run daily reminder check for half payment due tomorrow
        $db = readDB();
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $remindedCount = 0;
        
        $reminderSubject = $db['settings']['email_reminder_subject'] ?? 'Important: Remaining Course Fee Payment Reminder';
        $reminderBody = $db['settings']['email_reminder_body'] ?? "Dear {student_name}, This is a friendly reminder from the Academy. Your next payment for the {course_name} course is due tomorrow ({renew_date}). Please update your balance to ensure uninterrupted access to classes. Thank you!";

        foreach ($db['users'] as $u) {
            if (isset($u['role']) && $u['role'] === 'Student' && isset($u['paymentType']) && $u['paymentType'] === 'Half') {
                $userDueDate = isset($u['dueDate']) ? trim($u['dueDate']) : '';
                if ($userDueDate === $tomorrow) {
                    // Resolve course title
                    $courseTitle = 'your course';
                    // Find payment records to grab courseTitle
                    foreach ($db['payments'] as $p) {
                        if ($p['studentId'] === $u['id'] && !empty($p['courseTitle'])) {
                            $courseTitle = $p['courseTitle'];
                            break;
                        }
                    }
                    
                    // Replace placeholders
                    $body = str_replace(
                        ['{student_name}', '{course_name}', '{renew_date}'],
                        [$u['fullName'], $courseTitle, $tomorrow],
                        $reminderBody
                    );
                    
                    $headers = "From: no-reply@academyerp.com\r\n";
                    $headers .= "Reply-To: support@academyerp.com\r\n";
                    $headers .= "X-Mailer: PHP/" . phpversion();
                    @mail($u['email'], $reminderSubject, $body, $headers);
                    
                    // Log email
                    $logFile = __DIR__ . '/data/emails.log';
                    $logEntry = "[" . date('c') . "] TO: " . $u['email'] . " | SUBJECT: " . $reminderSubject . " [REMINDER]\n" . $body . "\n========================================\n\n";
                    @file_put_contents($logFile, $logEntry, FILE_APPEND);
                    
                    $remindedCount++;
                }
            }
        }
        sendResponse(['success' => true, 'remindedCount' => $remindedCount]);
        break;

    case 'settings':
        if ($method === 'POST') {
            $user = requireRoles(['Super Admin', 'Owner', 'Operations Manager', 'Accountant Manager']);
            $db = readDB();
            
            if (isset($input['academyName'])) {
                $newName = trim($input['academyName']);
                $oldName = isset($db['settings']['academyName']) ? trim($db['settings']['academyName']) : 'Academy ERP';
                
                if ($newName !== $oldName) {
                    // Update certificate header text if it matches default/old name
                    if (isset($input['certificateTemplate']['headerText'])) {
                        $certHeader = trim($input['certificateTemplate']['headerText']);
                        if ($certHeader === 'ACADEMY CERTIFICATE OF EXCELLENCE' || $certHeader === 'ACADEMY ERP CERTIFICATE OF EXCELLENCE' || $certHeader === strtoupper($oldName) . ' CERTIFICATE OF EXCELLENCE' || $certHeader === strtoupper($oldName) . ' ERP CERTIFICATE OF EXCELLENCE') {
                            $input['certificateTemplate']['headerText'] = strtoupper($newName) . ' CERTIFICATE OF EXCELLENCE';
                        }
                    }
                    
                    // Update invoice header notes
                    if (isset($input['invoiceTemplate']['headerNotes'])) {
                        $invHeader = trim($input['invoiceTemplate']['headerNotes']);
                        if ($invHeader === 'Academy ERP - Automated Institutional Invoice' || $invHeader === $oldName . ' - Automated Institutional Invoice') {
                            $input['invoiceTemplate']['headerNotes'] = $newName . ' - Automated Institutional Invoice';
                        }
                    }
                    
                    // Update invoice footer notes
                    if (isset($input['invoiceTemplate']['footerNotes'])) {
                        $invFooter = trim($input['invoiceTemplate']['footerNotes']);
                        $oldFooterDefault = 'Thank you for partnering with ' . $oldName . '. For any billing support, query options are accessible via the portal support tickets.';
                        $oldFooterAlt = 'Thank you for partnering with us. For any billing support, query options are accessible via the portal support tickets.';
                        if ($invFooter === $oldFooterDefault || $invFooter === $oldFooterAlt || $invFooter === 'Thank you for partnering with Academy ERP. For any billing support, query options are accessible via the portal support tickets.') {
                            $input['invoiceTemplate']['footerNotes'] = 'Thank you for partnering with ' . $newName . '. For any billing support, query options are accessible via the portal support tickets.';
                        }
                    }
                    
                    // Update settings logo if it was a default text logo
                    if (isset($input['academyLogo'])) {
                        $logo = trim($input['academyLogo']);
                        if ($logo === '⚡ ' . $oldName || $logo === '⚡ Academy ERP') {
                            $input['academyLogo'] = '⚡ ' . $newName;
                        }
                    }
                }
            }

            $db['settings'] = array_merge($db['settings'], $input);
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'White Label Customization Updated', 'Saved new configurations or branding templates.');
            sendResponse(['success' => true, 'settings' => $db['settings']]);
        } else {
            $db = readDB();
            sendResponse($db['settings']);
        }
        break;

    case 'upload':
        if ($method !== 'POST') sendError('Invalid request method.');
        requireAuth();
        $name = isset($input['name']) ? $input['name'] : '';
        $base64 = isset($input['base64']) ? $input['base64'] : '';

        if (empty($name) || empty($base64)) {
            sendError('Missing filename or base64 file string.');
        }

        try {
            // strip header info if present
            $cleaned = preg_replace('/^data:\w+\/\w+;base64,/', '', $base64);
            $buffer = base64_decode($cleaned);
            
            $safeName = preg_replace('/[^a-zA-Z0-9.-]/', '_', $name);
            $ext = pathinfo($safeName, PATHINFO_EXTENSION);
            $filename = pathinfo($safeName, PATHINFO_FILENAME);
            $uniqueName = $filename . '_' . time() . '_' . uniqid() . ($ext ? '.' . $ext : '');
            $filePath = UPLOADS_DIR . '/' . $uniqueName;
            
            file_put_contents($filePath, $buffer);
            sendResponse(['url' => 'uploads/' . $uniqueName, 'success' => true]);
        } catch (Exception $e) {
            sendError('Image write session aborted: ' . $e->getMessage());
        }
        break;

    case 'users':
        $user = requireAuth();
        $db = readDB();
        
        if ($method === 'POST') {
            $newUserFields = isset($input['newUser']) ? $input['newUser'] : $input;
            $roleToCreate = isset($newUserFields['role']) ? $newUserFields['role'] : '';

            // Authorization:
            if ($user['role'] === 'Marketers') {
                if ($roleToCreate !== 'Student') {
                    sendError('Access denied: Marketers can only register Student accounts.', 403);
                }
            } else if ($user['role'] === 'Marketing Manager') {
                if ($roleToCreate !== 'Student' && $roleToCreate !== 'Marketers') {
                    sendError('Access denied: Marketing Managers can only register Student and Marketer (Marketers) accounts.', 403);
                }
            } else if ($user['role'] === 'Accountant Manager') {
                if ($roleToCreate !== 'Lecturer' && $roleToCreate !== 'Marketers') {
                    sendError('Access denied: Accountant Managers can only register Lecturer and Marketer (Marketers) accounts.', 403);
                }
            } else if ($user['role'] === 'Super Admin' || $user['role'] === 'Owner') {
                if ($roleToCreate === 'Super Admin' && $user['role'] !== 'Super Admin') {
                    sendError('Access denied: You cannot register or assign the Super Admin role.', 403);
                }
                // Owner cannot create students anymore per request
                if ($roleToCreate === 'Student' && $user['role'] !== 'Super Admin') {
                    sendError('Access denied: Student registration can only be done by Marketers and Super Admin.', 403);
                }
            } else if ($user['role'] === 'Operations Manager') {
                if (!in_array($roleToCreate, ['Marketing Manager', 'Marketers', 'Lecturer'])) {
                    sendError('Access denied: Operations Manager can only register Lecturers, Marketers, and Marketing Managers.', 403);
                }
            } else {
                sendError('Insufficient permission levels.', 403);
            }
            
            // Validate unique email and username
            $newEmail = isset($newUserFields['email']) ? trim($newUserFields['email']) : '';
            $newUsername = isset($newUserFields['username']) ? trim($newUserFields['username']) : '';

            // Auto-generate student username sequentially (CRN, globally unique across ALL users)
            // CRITICAL FIX: Scan ALL users regardless of role.
            // When a student is promoted to Marketer, their username changes CRN → MRN,
            // but the numeric slot is permanently consumed. We must scan:
            //   1. CRN xxx usernames (current students)
            //   2. MRN xxx usernames (promoted students whose number was originally a CRN)
            //   3. The crnId field (immutable record of the original CRN assignment)
            if ($roleToCreate === 'Student') {
                $usedCrnNums = [];
                foreach ($db['users'] as $u) {
                    if (isset($u['status']) && $u['status'] === 'Rejected') {
                        continue;
                    }
                    // Scan CRN usernames
                    if (isset($u['username']) && preg_match('/^(?:CRN|MRN)\s*(\d+)$/i', trim($u['username']), $m)) {
                        $usedCrnNums[] = (int)$m[1];
                    }
                    // Scan crnId field (authoritative permanent record)
                    if (isset($u['crnId']) && preg_match('/^(\d+)$/', trim((string)$u['crnId']), $m)) {
                        $usedCrnNums[] = (int)$m[1];
                    }
                }
                // Gap-filling logic to find the lowest available CRN starting from 110
                $candidate = 110;
                while (in_array($candidate, $usedCrnNums)) {
                    $candidate++;
                }
                $newUsername = 'CRN ' . $candidate;
            }

            // Username is required for all roles except Super Admin
            if ($roleToCreate !== 'Super Admin' && empty($newUsername)) {
                sendError('Username is required for all roles except Super Admin.');
            }

            // Usernames for non-Student roles can only be created by authorized staff
            if ($roleToCreate !== 'Student' && $roleToCreate !== 'Super Admin') {
                if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['role'] !== 'Operations Manager' && $user['role'] !== 'Marketing Manager' && $user['role'] !== 'Accountant Manager') {
                    sendError('Access denied: Usernames for other roles can only be created and managed by authorized staff.', 403);
                }
            }

            $newPhone = isset($newUserFields['phone']) ? trim($newUserFields['phone']) : '';

            foreach ($db['users'] as $u) {
                if (strtolower($u['email']) === strtolower($newEmail)) {
                    sendError('This email address is already registered to another account. Each account must use a unique email.');
                }
                if (!empty($newUsername) && isset($u['username']) && strtolower($u['username']) === strtolower($newUsername)) {
                    sendError('This username is already taken by another account. Please choose a different one.');
                }
                if (!empty($newPhone) && isset($u['phone']) && !empty($u['phone']) && trim($u['phone']) === $newPhone) {
                    sendError('This mobile number is already registered to another account. Each account must use a unique phone number.');
                }
            }

            if ($roleToCreate === 'Student') {
                $courseId = isset($newUserFields['courseId']) ? trim($newUserFields['courseId']) : '';
                $slipUrl = isset($newUserFields['slipUrl']) ? trim($newUserFields['slipUrl']) : '';
                if (empty($courseId)) {
                    sendError('A course or service selection is required to register a student.');
                }
                if (empty($slipUrl)) {
                    sendError('A payment slip upload is required to register a student.');
                }

                // Enforce active batch limits
                $activeBatch = null;
                if (isset($db['batches'])) {
                    foreach ($db['batches'] as $b) {
                        if (isset($b['isActive']) && $b['isActive']) {
                            $activeBatch = $b;
                            break;
                        }
                    }
                }
                if ($activeBatch) {
                    $batchStudentsCount = 0;
                    foreach ($db['users'] as $usr) {
                        if (isset($usr['role']) && $usr['role'] === 'Student' && isset($usr['batchId']) && $usr['batchId'] === $activeBatch['id']) {
                            $batchStudentsCount++;
                        }
                    }
                    if ($batchStudentsCount >= (int)$activeBatch['limit']) {
                        sendError('The current active batch (' . $activeBatch['name'] . ') has reached its registration limit of ' . $activeBatch['limit'] . ' students.');
                    }
                }
            }

            $registeredById = $user['id'];
            $registeredByName = $user['fullName'];
            $addedByUsername = isset($newUserFields['addedBy']) ? trim($newUserFields['addedBy']) : '';

            if ($newUserFields['role'] === 'Student') {
                if (!empty($addedByUsername)) {
                    $marketerFound = null;
                    foreach ($db['users'] as $usr) {
                        if (isset($usr['username']) && strcasecmp($usr['username'], $addedByUsername) === 0) {
                            $marketerFound = $usr;
                            break;
                        }
                    }
                    if (!$marketerFound) {
                        sendError('The specified Marketer Username does not exist in the system.');
                    }
                    $registeredById = $marketerFound['id'];
                    $registeredByName = $marketerFound['fullName'];
                }
            }

            $rawId = "usr-" . round(microtime(true) * 1000);
            $suffix = rand(100, 999);
            $cleanName = preg_replace('/\s+/', '', $newUserFields['fullName']);
            
            // Extract CRN number for permanent traceability (immutable after promotion)
            $assignedCrnNum = null;
            if ($roleToCreate === 'Student' && preg_match('/^CRN\s*(\d+)$/i', $newUsername, $crnMatch)) {
                $assignedCrnNum = (int)$crnMatch[1];
            }
            
            $allowedPaymentTypes = ['Full', 'Half', 'Package01', 'Package02', 'Package03'];
            $paymentType = (isset($newUserFields['paymentType']) && in_array($newUserFields['paymentType'], $allowedPaymentTypes)) ? trim($newUserFields['paymentType']) : 'Full';
            $dueDate = (isset($newUserFields['dueDate']) && $paymentType === 'Half') ? trim($newUserFields['dueDate']) : null;

            $newUser = [
                "id" => $rawId,
                "email" => $newEmail,
                "username" => $newUsername,
                "password" => (!isset($newUserFields['password']) || trim($newUserFields['password']) === '') ? generateRandomPassword() : $newUserFields['password'],
                "fullName" => $newUserFields['fullName'],
                "role" => $newUserFields['role'],
                "status" => ($newUserFields['role'] === 'Student') ? 'Pending Approval' : (isset($newUserFields['status']) ? $newUserFields['status'] : 'Active'),
                "phone" => isset($newUserFields['phone']) ? $newUserFields['phone'] : '',
                "nic" => isset($newUserFields['nic']) ? trim($newUserFields['nic']) : '',
                "country" => isset($newUserFields['country']) ? $newUserFields['country'] : 'Sri Lanka',
                "registeredById" => $registeredById,
                "registeredByName" => $registeredByName,
                "createdAt" => date('c'),
                "profileImage" => isset($newUserFields['profileImage']) ? trim($newUserFields['profileImage']) : '',
                "bankName" => isset($newUserFields['bankName']) ? trim($newUserFields['bankName']) : '',
                "bankBranch" => isset($newUserFields['bankBranch']) ? trim($newUserFields['bankBranch']) : '',
                "bankAccountNumber" => isset($newUserFields['bankAccountNumber']) ? trim($newUserFields['bankAccountNumber']) : '',
                "bankAccountHolder" => isset($newUserFields['bankAccountHolder']) ? trim($newUserFields['bankAccountHolder']) : '',
                // IMMUTABLE: crnId stores the numeric CRN assigned at registration.
                // This field is NEVER changed, even if the user is promoted (CRN → MRN).
                // It is used by the global ID counter to permanently reserve the slot.
                "crnId" => $assignedCrnNum,
                "paymentType" => ($newUserFields['role'] === 'Student') ? $paymentType : null,
                "dueDate" => ($newUserFields['role'] === 'Student') ? $dueDate : null,
                "batchId" => ($newUserFields['role'] === 'Student' && isset($activeBatch)) ? $activeBatch['id'] : null,
                "batchName" => ($newUserFields['role'] === 'Student' && isset($activeBatch)) ? $activeBatch['name'] : null
            ];

            $db['users'][] = $newUser;

            // If a course is selected and we are registering a Student
            if ($newUser['role'] === 'Student' && !empty($newUserFields['courseId'])) {
                $courseId = $newUserFields['courseId'];
                if (strpos($courseId, ':') !== false) {
                    list($serviceId, $plan) = explode(':', $courseId, 2);
                    $serviceTitle = '';
                    $servicePrice = 0.0;
                    foreach ($db['services'] as $srv) {
                        if ($srv['id'] === $serviceId) {
                            $serviceTitle = $srv['title'];
                            $servicePrice = ($plan === 'Lifetime') ? (float)$srv['price_lifetime'] : (float)$srv['price_one_month'];
                            break;
                        }
                    }
                    
                    if ($paymentType === 'Package01') {
                        $servicePrice = 5000.0;
                    } elseif ($paymentType === 'Package02') {
                        $servicePrice = 9900.0;
                    } elseif ($paymentType === 'Package03') {
                        $servicePrice = 19900.0;
                    } elseif ($paymentType === 'Half') {
                        $servicePrice = $servicePrice / 2;
                    }
                    
                    $paymentDate = date('Y-m-d');
                    $expireDate = ($plan === 'Lifetime') ? null : date('Y-m-d', strtotime('+1 month'));

                    $slipUrl = isset($newUserFields['slipUrl']) ? $newUserFields['slipUrl'] : '';
                    $selectedBankName = isset($newUserFields['bankName']) && !empty($newUserFields['bankName']) ? trim($newUserFields['bankName']) : 'Commercial Bank';

                    $newPurchase = [
                        "id" => "pur-" . round(microtime(true) * 1000),
                        "serviceId" => $serviceId,
                        "buyerId" => $newUser['id'],
                        "buyerName" => $newUser['fullName'],
                        "buyerEmail" => $newUser['email'],
                        "buyerPhone" => $newUser['phone'] ?? '',
                        "plan" => $plan,
                        "paymentDate" => $paymentDate,
                        "expireDate" => $expireDate,
                        "amount" => $servicePrice,
                        "status" => "Pending",
                        "slipUrl" => $slipUrl,
                        "bankName" => $selectedBankName
                    ];
                    
                    if (!isset($db['service_purchases'])) {
                        $db['service_purchases'] = [];
                    }
                    $db['service_purchases'][] = $newPurchase;

                    // Add payment record for the service purchase so it goes to finance portal
                    $db['payments'][] = [
                        "id" => "pay-" . rand(10000, 99999),
                        "studentId" => $newUser['id'],
                        "studentName" => $newUser['fullName'],
                        "studentEmail" => $newUser['email'],
                        "courseId" => $courseId,
                        "courseTitle" => $serviceTitle . " (" . $plan . ")",
                        "amount" => $servicePrice,
                        "paymentMethod" => "Slip Upload",
                        "bankName" => $selectedBankName,
                        "status" => "Pending",
                        "createdAt" => date('c'),
                        "paymentType" => $paymentType,
                        "dueDate" => $dueDate,
                        "slipUrl" => $slipUrl
                    ];
                } else {
                    $courseTitle = '';
                    $coursePrice = 0;
                    foreach ($db['courses'] as $c) {
                        if ($c['id'] === $courseId) {
                            $courseTitle = $c['title'];
                            $coursePrice = $c['price'];
                            break;
                        }
                    }

                    if ($paymentType === 'Package01') {
                        $coursePrice = 5000.0;
                    } elseif ($paymentType === 'Package02') {
                        $coursePrice = 9900.0;
                    } elseif ($paymentType === 'Package03') {
                        $coursePrice = 19900.0;
                    } elseif ($paymentType === 'Half') {
                        $coursePrice = $coursePrice / 2;
                    }

                    // Add enrollment
                    $db['enrollments'][] = [
                        "id" => "enr-" . round(microtime(true) * 1000),
                        "studentId" => $newUser['id'],
                        "courseId" => $courseId,
                        "progress" => 0,
                        "joinedAt" => date('c'),
                        "status" => "Pending"
                    ];

                    // Add payment record if slip is uploaded
                    $slipUrl = isset($newUserFields['slipUrl']) ? $newUserFields['slipUrl'] : '';
                    $selectedBankName = isset($newUserFields['bankName']) && !empty($newUserFields['bankName']) ? trim($newUserFields['bankName']) : 'Commercial Bank';
                    $db['payments'][] = [
                        "id" => "pay-" . rand(10000, 99999),
                        "studentId" => $newUser['id'],
                        "studentName" => $newUser['fullName'],
                        "studentEmail" => $newUser['email'],
                        "courseId" => $courseId,
                        "courseTitle" => $courseTitle,
                        "amount" => $coursePrice,
                        "paymentMethod" => "Slip Upload",
                        "bankName" => $selectedBankName,
                        "status" => "Pending",
                        "createdAt" => date('c'),
                        "paymentType" => $paymentType,
                        "dueDate" => $dueDate,
                        "slipUrl" => $slipUrl
                    ];
                }
            }

            // Automated Credentials Email System
            if ($newUser['role'] === 'Student' || $newUser['role'] === 'Marketers') {
                sendCredentialsEmail($newUser['email'], $newUser['fullName'], $newUser['role'], $newUser['username'], $newUser['password'], $db);
            }

            // Welcome Email Trigger relocated to payment approval workflow.

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Staff/User Created', "Registered {$newUser['fullName']} with role {$newUser['role']}");
            sendResponse(['success' => true, 'user' => $newUser]);
        } elseif ($method === 'PUT') {
            $targetId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($targetId)) sendError('User target ID required.');

            if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['role'] !== 'Operations Manager' && $user['role'] !== 'Marketing Manager' && $user['role'] !== 'Accountant Manager' && $user['id'] !== $targetId) {
                sendError('Access denied.', 403);
            }

            $fields = isset($input['updatedFields']) ? $input['updatedFields'] : $input;
            $foundIndex = -1;
            foreach ($db['users'] as $idx => $u) {
                if ($u['id'] === $targetId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('User account not found.', 404);

            $targetUserRole = $db['users'][$foundIndex]['role'];
            $newRequestedRole = isset($fields['role']) ? $fields['role'] : $targetUserRole;

            // Operations Manager can only edit students, lecturers, marketers, and marketing managers
            if ($user['role'] === 'Operations Manager' && $user['id'] !== $targetId) {
                if (!in_array($targetUserRole, ['Marketing Manager', 'Marketers', 'Lecturer', 'Student'])) {
                    sendError('Access denied: Operations Manager cannot modify this user role.', 403);
                }
                if (!in_array($newRequestedRole, ['Marketing Manager', 'Marketers', 'Lecturer', 'Student'])) {
                    sendError('Access denied: Operations Manager cannot assign this user role.', 403);
                }
            }

            // Marketing Manager can only edit marketers (Marketers)
            if ($user['role'] === 'Marketing Manager' && $user['id'] !== $targetId) {
                if ($targetUserRole !== 'Marketers') {
                    sendError('Access denied: Marketing Manager can only modify Marketer accounts.', 403);
                }
                if ($newRequestedRole !== 'Marketers') {
                    sendError('Access denied: Marketing Manager can only assign Marketer role.', 403);
                }
            }

            // Accountant Manager can only edit lecturers and marketers (Marketers)
            if ($user['role'] === 'Accountant Manager' && $user['id'] !== $targetId) {
                if (!in_array($targetUserRole, ['Lecturer', 'Marketers'])) {
                    sendError('Access denied: Accountant Manager can only modify Lecturer and Marketer accounts.', 403);
                }
                if (!in_array($newRequestedRole, ['Lecturer', 'Marketers'])) {
                    sendError('Access denied: Accountant Manager can only assign Lecturer and Marketer roles.', 403);
                }
            }

            // Bank details unlock authorization checks
            if (isset($fields['bankDetailsUnlocked'])) {
                $newUnlockState = (bool)$fields['bankDetailsUnlocked'];
                $oldUnlockState = isset($db['users'][$foundIndex]['bankDetailsUnlocked']) ? (bool)$db['users'][$foundIndex]['bankDetailsUnlocked'] : false;
                
                if ($newUnlockState !== $oldUnlockState) {
                    if ($newUnlockState === true) {
                        // Unlocking authorization checks:
                        if (in_array($targetUserRole, ['Owner', 'Marketing Manager', 'Operations Manager'])) {
                            if ($user['role'] !== 'Accountant Manager' && $user['role'] !== 'Super Admin') {
                                sendError('Access denied: Only the Accountant Manager can unlock bank details for Owner, Marketing Manager, or Operations Manager.', 403);
                            }
                        } elseif (in_array($targetUserRole, ['Marketers', 'Lecturer'])) {
                            if ($user['role'] !== 'Operations Manager' && $user['role'] !== 'Accountant Manager' && $user['role'] !== 'Super Admin' && $user['role'] !== 'Owner') {
                                sendError('Access denied: Only Operations Manager or Accountant Manager can unlock bank details for Marketer or Lecturer.', 403);
                            }
                        } else {
                            if ($user['role'] !== 'Super Admin') {
                                sendError('Access denied: You cannot modify bank lock details for this account.', 403);
                            }
                        }
                    } else {
                        // Locking (setting to false) is allowed for self-updates or managers
                        if ($user['id'] !== $targetId && $user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['role'] !== 'Operations Manager' && $user['role'] !== 'Accountant Manager') {
                            sendError('Access denied.', 403);
                        }
                    }
                }
            }

            // Prevent non-admin users from changing administrative fields (role, status, etc.)
            if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner') {
                $administrativeFields = ['role', 'status', 'createdAt', 'id'];
                foreach ($administrativeFields as $field) {
                    if (isset($fields[$field]) && $fields[$field] !== $db['users'][$foundIndex][$field]) {
                        // Operations Manager specific rules
                        if ($user['role'] === 'Operations Manager') {
                            // 1. Promotion of Student to Marketers
                            if ($field === 'role' && $targetUserRole === 'Student' && $newRequestedRole === 'Marketers') {
                                continue; // Allowed
                            }
                            // 2. Full management of Lecturers, Marketers, and Marketing Managers
                            if (in_array($targetUserRole, ['Marketing Manager', 'Marketers', 'Lecturer']) && in_array($newRequestedRole, ['Marketing Manager', 'Marketers', 'Lecturer'])) {
                                if ($field === 'role' || $field === 'status') {
                                    continue; // Allowed to change role/status within these allowed roles
                                }
                            }
                        }
                        sendError("Access denied: You are not authorized to modify the field '$field'.", 403);
                    }
                }
            }

            // Block non-Super Admin from updating someone to Super Admin, or editing a Super Admin profile
            if (($targetUserRole === 'Super Admin' || $newRequestedRole === 'Super Admin') && $user['role'] !== 'Super Admin') {
                sendError('Access denied: Cannot create, modify, or assign the Super Admin role.', 403);
            }

            $newUsername = isset($fields['username']) ? trim($fields['username']) : null;
            if ($newUsername !== null) {
                // Student username cannot be modified if target role is Student
                if ($targetUserRole === 'Student' && $newRequestedRole === 'Student') {
                    $oldUsername = isset($db['users'][$foundIndex]['username']) ? $db['users'][$foundIndex]['username'] : '';
                    if ($newUsername !== $oldUsername) {
                        sendError('Access denied: Student username cannot be modified.', 403);
                    }
                }

                // Username is required for all roles except Super Admin
                if ($newRequestedRole !== 'Super Admin' && empty($newUsername)) {
                    sendError('Username is required for all roles except Super Admin.');
                }

                // Usernames for non-Student roles can only be edited/managed by authorized staff
                if ($newRequestedRole !== 'Student' && $newRequestedRole !== 'Super Admin') {
                    if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['role'] !== 'Operations Manager' && $user['role'] !== 'Marketing Manager' && $user['role'] !== 'Accountant Manager') {
                        $oldUsername = isset($db['users'][$foundIndex]['username']) ? $db['users'][$foundIndex]['username'] : '';
                        if ($newUsername !== $oldUsername) {
                            sendError('Access denied: Usernames for other roles can only be managed and edited by authorized staff.', 403);
                        }
                    }
                }

                if (!empty($newUsername) && $newUsername !== ($db['users'][$foundIndex]['username'] ?? '')) {
                    foreach ($db['users'] as $u) {
                        if ($u['id'] !== $targetId && isset($u['username']) && strcasecmp($u['username'], $newUsername) === 0) {
                            sendError('Username is already taken by another account.');
                        }
                    }
                }
            }

            $addedByUsername = isset($fields['addedBy']) ? trim($fields['addedBy']) : null;
            if ($addedByUsername !== null) {
                if (empty($addedByUsername)) {
                    $fields['registeredById'] = null;
                    $fields['registeredByName'] = null;
                } else {
                    $marketerFound = null;
                    foreach ($db['users'] as $usr) {
                        if (isset($usr['username']) && strcasecmp($usr['username'], $addedByUsername) === 0) {
                            $marketerFound = $usr;
                            break;
                        }
                    }
                    if (!$marketerFound) {
                        sendError('The specified Marketer Username does not exist in the system.');
                    }
                    $fields['registeredById'] = $marketerFound['id'];
                    $fields['registeredByName'] = $marketerFound['fullName'];
                }
            }

            // Check bank details locking rule for all roles:
            $oldUser = $db['users'][$foundIndex];
            $allowedToEditBank = in_array($user['role'], ['Super Admin', 'Owner', 'Operations Manager', 'Accountant Manager']);
            
            if (!$allowedToEditBank) {
                $bankFields = ['bankName', 'bankBranch', 'bankAccountNumber', 'bankAccountHolder'];
                $hasExistingBankDetails = !empty($oldUser['bankAccountNumber']);
                
                if ($hasExistingBankDetails) {
                    foreach ($bankFields as $field) {
                        $oldVal = isset($oldUser[$field]) ? trim($oldUser[$field]) : '';
                        $newVal = isset($fields[$field]) ? trim($fields[$field]) : '';
                        
                        if ($oldVal !== $newVal) {
                            sendError('Access denied: Bank details are locked and can only be modified by the Owner, Operations Manager, or Accountant Manager.', 403);
                        }
                    }
                }
            }

            $db['users'][$foundIndex] = array_merge($db['users'][$foundIndex], $fields);
            writeDB($db);

            // Update session if editing self
            if ($user['id'] === $targetId) {
                $_SESSION['user'] = $db['users'][$foundIndex];
            }

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Account Modified', "Updated details for: {$db['users'][$foundIndex]['fullName']}");
            sendResponse(['success' => true, 'user' => $db['users'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager', 'Marketing Manager', 'Accountant Manager']);
            $targetId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($targetId)) sendError('User target ID required.');

            $foundIndex = -1;
            foreach ($db['users'] as $idx => $u) {
                if ($u['id'] === $targetId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('User not detected.', 404);

            $targetUser = $db['users'][$foundIndex];
            $targetUserRole = $targetUser['role'];

            // Restrict Operations Manager
            if ($user['role'] === 'Operations Manager') {
                if (!in_array($targetUserRole, ['Marketing Manager', 'Marketers', 'Lecturer'])) {
                    sendError('Access denied: Operations Manager can only delete Lecturers, Marketers, and Marketing Managers.', 403);
                }
            }

            // Restrict Marketing Manager
            if ($user['role'] === 'Marketing Manager') {
                if ($targetUserRole !== 'Marketers') {
                    sendError('Access denied: Marketing Manager can only delete Marketer accounts.', 403);
                }
            }

            // Restrict Accountant Manager
            if ($user['role'] === 'Accountant Manager') {
                if (!in_array($targetUserRole, ['Lecturer', 'Marketers'])) {
                    sendError('Access denied: Accountant Manager can only delete Lecturer and Marketer accounts.', 403);
                }
            }

            // Restrict Owner
            if ($user['role'] === 'Owner') {
                if (in_array($targetUserRole, ['Super Admin', 'Owner'])) {
                    sendError('Access denied: Owner cannot delete Super Admin or Owner accounts.', 403);
                }
            }

            // Remove user
            $db['users'] = array_values(array_filter($db['users'], function($u) use ($targetId) {
                return $u['id'] !== $targetId;
            }));

            // Clean up related student records to prevent ghost entries
            if ($targetUserRole === 'Student') {
                if (isset($db['payments'])) {
                    $db['payments'] = array_values(array_filter($db['payments'], function($p) use ($targetId) {
                        return $p['studentId'] !== $targetId;
                    }));
                }
                if (isset($db['enrollments'])) {
                    $db['enrollments'] = array_values(array_filter($db['enrollments'], function($e) use ($targetId) {
                        return $e['studentId'] !== $targetId;
                    }));
                }
                if (isset($db['service_purchases'])) {
                    $db['service_purchases'] = array_values(array_filter($db['service_purchases'], function($sp) use ($targetId) {
                        return $sp['buyerId'] !== $targetId;
                    }));
                }
                if (isset($db['marketer_payouts'])) {
                    $db['marketer_payouts'] = array_values(array_filter($db['marketer_payouts'], function($mp) use ($targetId) {
                        return $mp['studentId'] !== $targetId;
                    }));
                }
            }

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'User Completely Pruned', "Pruned user profile {$targetUser['fullName']}");
            sendResponse(['success' => true]);
        }
        break;

    case 'courses':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Lecturer', 'Operations Manager']);
            $newCourseFields = isset($input['newCourse']) ? $input['newCourse'] : $input;

            $lecturerIds = isset($newCourseFields['lecturerIds']) ? $newCourseFields['lecturerIds'] : (isset($newCourseFields['lecturerId']) ? [$newCourseFields['lecturerId']] : [$user['id']]);
            $firstLecId = !empty($lecturerIds) ? $lecturerIds[0] : $user['id'];
            $lecturerName = '';
            foreach ($db['users'] as $usr) {
                if ($usr['id'] === $firstLecId) {
                    $lecturerName = $usr['fullName'];
                    break;
                }
            }

            $courseRecord = [
                "id" => "crs-" . round(microtime(true) * 1000),
                "title" => $newCourseFields['title'],
                "description" => isset($newCourseFields['description']) ? $newCourseFields['description'] : '',
                "category" => $newCourseFields['category'],
                "price" => (float)$newCourseFields['price'],
                "thumbnailUrl" => (!empty($newCourseFields['thumbnailUrl'])) ? trim($newCourseFields['thumbnailUrl']) : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600',
                "zoomLink" => isset($newCourseFields['zoomLink']) ? $newCourseFields['zoomLink'] : '',
                "zoomSchedule" => isset($newCourseFields['zoomSchedule']) ? $newCourseFields['zoomSchedule'] : '',
                "rating" => 5.0,
                "lecturerId" => $firstLecId,
                "lecturerName" => $lecturerName,
                "lecturerIds" => $lecturerIds,
                "publishedAt" => date('c'),
                "lessonsCount" => 0
            ];

            $db['courses'][] = $courseRecord;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Course Created', "Generated syllabus for \"{$courseRecord['title']}\"");
            sendResponse($courseRecord);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Lecturer', 'Operations Manager']);
            $courseId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($courseId)) sendError('Course ID required.');

            $updatedFields = isset($input['updatedFields']) ? $input['updatedFields'] : $input;
            $foundIndex = -1;
            foreach ($db['courses'] as $idx => $c) {
                if ($c['id'] === $courseId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('Course syllabus not discovered.', 404);

            if (isset($updatedFields['thumbnailUrl']) && empty(trim($updatedFields['thumbnailUrl']))) {
                $updatedFields['thumbnailUrl'] = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600';
            }

            if (isset($updatedFields['lecturerIds'])) {
                $lecturerIds = $updatedFields['lecturerIds'];
                if (!empty($lecturerIds)) {
                    $firstLecId = $lecturerIds[0];
                    $updatedFields['lecturerId'] = $firstLecId;
                    foreach ($db['users'] as $usr) {
                        if ($usr['id'] === $firstLecId) {
                            $updatedFields['lecturerName'] = $usr['fullName'];
                            break;
                        }
                    }
                }
            }

            $db['courses'][$foundIndex] = array_merge($db['courses'][$foundIndex], $updatedFields);
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Course Syllabus Updated', "Modified details of course \"{$db['courses'][$foundIndex]['title']}\"");
            sendResponse($db['courses'][$foundIndex]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $courseId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($courseId)) sendError('Course ID required.');

            $db['courses'] = array_filter($db['courses'], function($c) use ($courseId) { return $c['id'] !== $courseId; });
            $db['lessons'] = array_filter($db['lessons'], function($l) use ($courseId) { return $l['courseId'] !== $courseId; });
            $db['resources'] = array_filter($db['resources'], function($r) use ($courseId) { return $r['courseId'] !== $courseId; });
            
            // Re-index arrays
            $db['courses'] = array_values($db['courses']);
            $db['lessons'] = array_values($db['lessons']);
            $db['resources'] = array_values($db['resources']);
            
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Course and Modules Wiped', "Removed course ID $courseId");
            sendResponse(['success' => true]);
        }
        break;

    case 'calendar-events':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'GET') {
            $events = isset($db['calendar_events']) ? $db['calendar_events'] : [];
            if ($user['role'] === 'Lecturer') {
                $events = array_values(array_filter($events, function($e) use ($user) {
                    return $e['lecturerId'] === $user['id'];
                }));
            }
            sendResponse($events);
        } elseif ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            
            $lecturerId = isset($input['lecturerId']) ? trim($input['lecturerId']) : '';
            $courseId = isset($input['courseId']) ? trim($input['courseId']) : '';
            $date = isset($input['date']) ? trim($input['date']) : '';
            $startTime = isset($input['startTime']) ? trim($input['startTime']) : '';
            $endTime = isset($input['endTime']) ? trim($input['endTime']) : '';
            $topic = isset($input['topic']) ? trim($input['topic']) : '';
            $zoomLink = isset($input['zoomLink']) ? trim($input['zoomLink']) : '';
            $notes = isset($input['notes']) ? trim($input['notes']) : '';

            if (empty($lecturerId) || empty($courseId) || empty($date) || empty($startTime) || empty($endTime)) {
                sendError('Required fields: Lecturer, Course, Date, Start Time, and End Time.');
            }

            // Find lecturer name
            $lecturerName = '';
            foreach ($db['users'] as $usr) {
                if ($usr['id'] === $lecturerId) {
                    $lecturerName = $usr['fullName'];
                    break;
                }
            }

            // Find course title and category
            $courseTitle = '';
            $category = '';
            foreach ($db['courses'] as $crs) {
                if ($crs['id'] === $courseId) {
                    $courseTitle = $crs['title'];
                    $category = $crs['category'];
                    break;
                }
            }

            $eventRecord = [
                "id" => "evt-" . round(microtime(true) * 1000),
                "lecturerId" => $lecturerId,
                "lecturerName" => $lecturerName,
                "courseId" => $courseId,
                "courseTitle" => $courseTitle,
                "category" => $category,
                "date" => $date,
                "startTime" => $startTime,
                "endTime" => $endTime,
                "topic" => $topic,
                "zoomLink" => $zoomLink,
                "notes" => $notes,
                "createdAt" => date('c')
            ];

            if (!isset($db['calendar_events'])) {
                $db['calendar_events'] = [];
            }
            $db['calendar_events'][] = $eventRecord;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Class Scheduled', "Scheduled class for lecturer {$lecturerName} on {$date} ({$startTime} - {$endTime})");
            sendResponse(['success' => true, 'event' => $eventRecord]);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $eventId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($eventId)) sendError('Calendar event ID required.');

            if (!isset($db['calendar_events'])) {
                $db['calendar_events'] = [];
            }

            $foundIndex = -1;
            foreach ($db['calendar_events'] as $idx => $e) {
                if ($e['id'] === $eventId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) {
                sendError('Calendar event not found.', 404);
            }

            $lecturerId = isset($input['lecturerId']) ? trim($input['lecturerId']) : '';
            $date = isset($input['date']) ? trim($input['date']) : '';
            $startTime = isset($input['startTime']) ? trim($input['startTime']) : '';
            $endTime = isset($input['endTime']) ? trim($input['endTime']) : '';
            $topic = isset($input['topic']) ? trim($input['topic']) : '';
            $zoomLink = isset($input['zoomLink']) ? trim($input['zoomLink']) : '';
            $notes = isset($input['notes']) ? trim($input['notes']) : '';

            if (empty($lecturerId) || empty($date) || empty($startTime) || empty($endTime)) {
                sendError('Required fields: Lecturer, Date, Start Time, and End Time.');
            }

            // Find lecturer name
            $lecturerName = '';
            foreach ($db['users'] as $usr) {
                if ($usr['id'] === $lecturerId) {
                    $lecturerName = $usr['fullName'];
                    break;
                }
            }

            // Update record
            $db['calendar_events'][$foundIndex]['lecturerId'] = $lecturerId;
            $db['calendar_events'][$foundIndex]['lecturerName'] = $lecturerName;
            $db['calendar_events'][$foundIndex]['date'] = $date;
            $db['calendar_events'][$foundIndex]['startTime'] = $startTime;
            $db['calendar_events'][$foundIndex]['endTime'] = $endTime;
            $db['calendar_events'][$foundIndex]['topic'] = $topic;
            $db['calendar_events'][$foundIndex]['zoomLink'] = $zoomLink;
            $db['calendar_events'][$foundIndex]['notes'] = $notes;

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Class Schedule Updated', "Updated scheduled class ID {$eventId} for lecturer {$lecturerName} on {$date}");
            sendResponse(['success' => true, 'event' => $db['calendar_events'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $eventId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($eventId)) sendError('Calendar event ID required.');

            if (!isset($db['calendar_events'])) {
                $db['calendar_events'] = [];
            }

            $initialCount = count($db['calendar_events']);
            $db['calendar_events'] = array_values(array_filter($db['calendar_events'], function($e) use ($eventId) {
                return $e['id'] !== $eventId;
            }));

            if (count($db['calendar_events']) === $initialCount) {
                sendError('Calendar event not found.');
            }

            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Class Cancelled', "Cancelled scheduled class ID {$eventId}");
            sendResponse(['success' => true]);
        }
        break;

    case 'lessons':
        $user = requireRoles(['Super Admin', 'Owner', 'Lecturer']);
        $db = readDB();

        if ($method === 'POST') {
            $newLessonFields = isset($input['newLesson']) ? $input['newLesson'] : $input;

            // Compute order
            $orderCount = 0;
            foreach ($db['lessons'] as $les) {
                if ($les['courseId'] === $newLessonFields['courseId']) {
                    $orderCount++;
                }
            }

            $lessonRecord = [
                "id" => "les-" . round(microtime(true) * 1000),
                "courseId" => $newLessonFields['courseId'],
                "title" => $newLessonFields['title'],
                "videoUrl" => $newLessonFields['videoUrl'],
                "duration" => $newLessonFields['duration'],
                "order" => $orderCount + 1,
                "isPreview" => isset($newLessonFields['isPreview']) ? (bool)$newLessonFields['isPreview'] : false
            ];

            $db['lessons'][] = $lessonRecord;

            // Update course lessons count
            foreach ($db['courses'] as $idx => $crs) {
                if ($crs['id'] === $newLessonFields['courseId']) {
                    $db['courses'][$idx]['lessonsCount'] = $orderCount + 1;
                }
            }

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Module Unit Added', "Uploaded video unit \"{$newLessonFields['title']}\" to Course ID {$newLessonFields['courseId']}");
            sendResponse($lessonRecord);
        }
        break;

    case 'resources':
        $user = requireRoles(['Super Admin', 'Owner', 'Lecturer']);
        $db = readDB();

        if ($method === 'POST') {
            $resFields = isset($input['resource']) ? $input['resource'] : $input;

            $record = [
                "id" => "res-" . round(microtime(true) * 1000),
                "courseId" => $resFields['courseId'],
                "title" => $resFields['title'],
                "url" => $resFields['url'],
                "type" => $resFields['type'],
                "uploadedAt" => date('c')
            ];

            $db['resources'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Syllabus Resource Uploaded', "Added materials: {$resFields['title']}");
            sendResponse($record);
        }
        break;

    case 'assignments':
        $user = requireRoles(['Super Admin', 'Owner', 'Lecturer']);
        $db = readDB();

        if ($method === 'POST') {
            $asgFields = isset($input['assignment']) ? $input['assignment'] : $input;

            $record = [
                "id" => "asg-" . round(microtime(true) * 1000),
                "courseId" => $asgFields['courseId'],
                "title" => $asgFields['title'],
                "description" => isset($asgFields['description']) ? $asgFields['description'] : '',
                "dueDate" => $asgFields['dueDate'],
                "fileUrl" => isset($asgFields['fileUrl']) ? $asgFields['fileUrl'] : '',
                "maxPoints" => isset($asgFields['maxPoints']) ? (int)$asgFields['maxPoints'] : 100
            ];

            $db['assignments'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Assignment Deployed', "Created task \"{$asgFields['title']}\"");
            sendResponse($record);
        }
        break;

    case 'submissions':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            // Student submitting solutions
            requireRoles(['Student']);
            $subFields = isset($input['submission']) ? $input['submission'] : $input;

            $record = [
                "id" => "sub-" . round(microtime(true) * 1000),
                "assignmentId" => $subFields['assignmentId'],
                "studentId" => $user['id'],
                "studentName" => $user['fullName'],
                "fileUrl" => $subFields['fileUrl'],
                "submittedAt" => date('c'),
                "status" => "Pending"
            ];

            $db['submissions'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Assignment Submitted', "Answer log delivery loaded.");
            sendResponse($record);
        } elseif ($method === 'PUT') {
            // Lecturer grading solutions
            requireRoles(['Super Admin', 'Owner', 'Lecturer']);
            $subId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($subId)) sendError('Submission ID required.');

            $grade = isset($input['grade']) ? (int)$input['grade'] : 0;
            $feedback = isset($input['feedback']) ? $input['feedback'] : '';

            $foundIndex = -1;
            foreach ($db['submissions'] as $idx => $s) {
                if ($s['id'] === $subId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('Submission not detected.', 404);

            $db['submissions'][$foundIndex]['grade'] = $grade;
            $db['submissions'][$foundIndex]['feedback'] = $feedback;
            $db['submissions'][$foundIndex]['status'] = 'Graded';
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Grade Assignment Submitted', "Graded assignment submission ID $subId");
            sendResponse($db['submissions'][$foundIndex]);
        }
        break;

    case 'attendance':
        $user = requireRoles(['Super Admin', 'Owner', 'Lecturer']);
        $db = readDB();

        if ($method === 'POST') {
            $records = isset($input['records']) ? $input['records'] : [];

            foreach ($records as $r) {
                $attRecord = [
                    "id" => "att-" . round(microtime(true) * 1000) . '-' . rand(100, 999),
                    "courseId" => $r['courseId'],
                    "courseTitle" => $r['courseTitle'],
                    "studentId" => $r['studentId'],
                    "studentName" => $r['studentName'],
                    "sessionTitle" => $r['sessionTitle'],
                    "date" => $r['date'],
                    "present" => (bool)$r['present'],
                    "joinTime" => isset($r['joinTime']) ? $r['joinTime'] : '18:00 PM',
                    "durationMins" => isset($r['durationMins']) ? (int)$r['durationMins'] : 90,
                    "method" => isset($r['method']) ? $r['method'] : 'Manual'
                ];
                $db['attendance'][] = $attRecord;
            }

            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Attendance Committed', "Logged " . count($records) . " attendance logs.");
            sendResponse(['success' => true]);
        }
        break;

    case 'log-js-error':
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input) {
            $logMsg = "[" . date('c') . "] JS ERROR: " . json_encode($input, JSON_PRETTY_PRINT) . "\n";
            file_put_contents(__DIR__ . '/data/js_errors.log', $logMsg, FILE_APPEND);
        }
        sendResponse(['success' => true]);
        break;

    case 'payments':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            // Student uploading receipt slip
            $studentId = isset($input['studentId']) ? $input['studentId'] : $user['id'];

            // Prevent non-admin users from submitting payments on behalf of other students
            if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['role'] !== 'Operations Manager') {
                $studentId = $user['id'];
            }
            $courseId = isset($input['courseId']) ? $input['courseId'] : '';
            $paymentType = isset($input['paymentType']) ? $input['paymentType'] : 'Full';
            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;
            if ($paymentType === 'Package01') {
                $amount = 5000.0;
            } elseif ($paymentType === 'Package02') {
                $amount = 9900.0;
            } elseif ($paymentType === 'Package03') {
                $amount = 19900.0;
            }
            $paymentMethod = isset($input['paymentMethod']) ? $input['paymentMethod'] : '';
            $bankName = isset($input['bankName']) ? $input['bankName'] : '';
            $installments = isset($input['installments']) ? $input['installments'] : null;
            $slipUrl = isset($input['slipUrl']) ? $input['slipUrl'] : 'mock_slip_sampath.jpg';

            $courseTitle = '';
            foreach ($db['courses'] as $c) {
                if ($c['id'] === $courseId) {
                    $courseTitle = $c['title'];
                    break;
                }
            }

            $studentName = $user['fullName'];
            $studentEmail = $user['email'];
            if ($user['id'] !== $studentId) {
                // Operations manually logging
                foreach ($db['users'] as $usr) {
                    if ($usr['id'] === $studentId) {
                        $studentName = $usr['fullName'];
                        $studentEmail = $usr['email'];
                        break;
                    }
                }
            }

            $record = [
                "id" => "pay-" . rand(10000, 99999),
                "studentId" => $studentId,
                "studentName" => $studentName,
                "studentEmail" => $studentEmail,
                "courseId" => $courseId,
                "courseTitle" => $courseTitle,
                "amount" => $amount,
                "paymentMethod" => $paymentMethod,
                "bankName" => $bankName,
                "status" => "Pending",
                "createdAt" => date('c'),
                "paymentType" => $paymentType,
                "slipUrl" => $slipUrl
            ];

            if ($installments) {
                $record['installments'] = $installments;
            }

            $db['payments'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Slip Dispatch Logged', "Submitted slip for course $courseTitle (Rs. " . number_format($amount) . ")");
            sendResponse($record);
        } elseif ($method === 'PUT') {
            // Accountant Manager verifying bank slips
            requireRoles(['Accountant Manager']);
            $payId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($payId)) sendError('Payment ID required.');

            $status = isset($input['status']) ? $input['status'] : 'Approved';
            $transId = isset($input['transId']) ? $input['transId'] : '';
            $installmentRecordId = isset($input['installmentRecordId']) ? $input['installmentRecordId'] : '';

            $foundIndex = -1;
            foreach ($db['payments'] as $idx => $p) {
                if ($p['id'] === $payId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('Payment record not detected.', 404);

            $pay = $db['payments'][$foundIndex];

            if ($status === 'Approved') {
                if (!empty($installmentRecordId)) {
                    // Update specific installment status
                    $insts = isset($pay['installments']) ? $pay['installments'] : [];
                    foreach ($insts as $k => $inst) {
                        if ($inst['id'] === $installmentRecordId) {
                            $db['payments'][$foundIndex]['installments'][$k]['status'] = 'Paid';
                            $db['payments'][$foundIndex]['installments'][$k]['paidAt'] = date('c');
                        }
                    }
                } else {
                    $db['payments'][$foundIndex]['status'] = 'Approved';
                    $db['payments'][$foundIndex]['transactionId'] = $transId;
                    $db['payments'][$foundIndex]['invoiceUrl'] = '#';
                }

                $walletId = isset($input['walletId']) ? $input['walletId'] : '';
                $payAmount = isset($pay['amount']) ? (float)$pay['amount'] : 0.00;
                
                // If a specific installment was paid, use its amount
                if (!empty($installmentRecordId)) {
                    $insts = isset($pay['installments']) ? $pay['installments'] : [];
                    foreach ($insts as $inst) {
                        if ($inst['id'] === $installmentRecordId) {
                            $payAmount = (float)$inst['amount'];
                            break;
                        }
                    }
                }

                if (!empty($walletId)) {
                    foreach ($db['wallets'] as $widx => $w) {
                        if ($w['id'] === $walletId) {
                            $db['wallets'][$widx]['balance'] = (float)$db['wallets'][$widx]['balance'] + $payAmount;
                            break;
                        }
                    }
                } else {
                    // Default to first wallet if not specified
                    if (isset($db['wallets'][0])) {
                        $walletId = $db['wallets'][0]['id'];
                        $db['wallets'][0]['balance'] = (float)$db['wallets'][0]['balance'] + $payAmount;
                    }
                }

                // Log dynamic transaction
                $db['transactions'][] = [
                    "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                    "type" => "Income",
                    "amount" => $payAmount,
                    "description" => "Course Registration: " . $pay['studentName'] . " (" . $pay['courseTitle'] . ")",
                    "status" => "Completed",
                    "walletId" => $walletId,
                    "createdAt" => date('c'),
                    "referenceId" => $pay['id']
                ];

                // Auto-calculate lecturer earnings (60%)
                $studentId = $pay['studentId'];
                $courseId = $pay['courseId'];
                $lecturerId = 'usr-lecturer';
                $lecturerName = 'Prof. Rohan Silva';
                foreach ($db['courses'] as $c) {
                    if ($c['id'] === $courseId) {
                        $lecturerId = $c['lecturerId'];
                        $lecturerName = $c['lecturerName'];
                        break;
                    }
                }

                $lecturerShare = round($payAmount * 0.60, 2);
                $db['salaries'][] = [
                    "id" => "sal-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                    "lecturerId" => $lecturerId,
                    "lecturerName" => $lecturerName,
                    "courseId" => $courseId,
                    "courseTitle" => $pay['courseTitle'],
                    "studentId" => $studentId,
                    "studentName" => $pay['studentName'],
                    "amount" => $lecturerShare,
                    "status" => "Pending",
                    "createdAt" => date('c'),
                    "paidAt" => null,
                    "walletId" => null
                ];

                // Auto-calculate marketer commission
                $studentUser = null;
                foreach ($db['users'] as $usr) {
                    if ($usr['id'] === $studentId) {
                        $studentUser = $usr;
                        break;
                    }
                }
                if ($studentUser && isset($studentUser['registeredById']) && !empty($studentUser['registeredById'])) {
                    $mktId = $studentUser['registeredById'];
                    $mktName = $studentUser['registeredByName'] ?? 'Marketer';

                    if (!isset($db['marketer_payouts'])) {
                        $db['marketer_payouts'] = [];
                    }

                    // Enforce "marketer can earn commission for at most one of the same course/service sale per student"
                    $alreadyEarned = false;
                    foreach ($db['marketer_payouts'] as $mp) {
                        if ($mp['marketerId'] === $mktId && $mp['studentId'] === $studentId && $mp['courseId'] === $courseId && $mp['amount'] > 0) {
                            $alreadyEarned = true;
                            break;
                        }
                    }

                    if (!$alreadyEarned) {
                        $marketerShare = 0.0;
                        if (strpos($courseId, ':') !== false) {
                            // Service purchase: format is serviceId:plan
                            list($serviceId, $plan) = explode(':', $courseId, 2);
                            foreach ($db['services'] as $srv) {
                                if ($srv['id'] === $serviceId) {
                                    if ($plan === 'Lifetime') {
                                        $marketerShare = isset($srv['marketerCommission_lifetime']) ? (float)$srv['marketerCommission_lifetime'] : 0.0;
                                    } else {
                                        $marketerShare = isset($srv['marketerCommission_one_month']) ? (float)$srv['marketerCommission_one_month'] : 0.0;
                                    }
                                    break;
                                }
                            }
                        } else {
                            // Course enrollment
                            foreach ($db['courses'] as $crs) {
                                if ($crs['id'] === $courseId) {
                                    $marketerShare = isset($crs['marketerCommission']) ? (float)$crs['marketerCommission'] : 0.0;
                                    break;
                                }
                            }
                        }

                        $db['marketer_payouts'][] = [
                            "id" => "mktpay-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                            "marketerId" => $mktId,
                            "marketerName" => $mktName,
                            "studentId" => $studentId,
                            "studentName" => $studentUser['fullName'],
                            "courseId" => $courseId,
                            "courseTitle" => $pay['courseTitle'],
                            "amount" => $marketerShare,
                            "status" => "Pending",
                            "createdAt" => date('c'),
                            "paidAt" => null,
                            "walletId" => null
                        ];
                    }
                }

                // Activate Student User
                foreach ($db['users'] as $k => $u) {
                    if ($u['id'] === $studentId && $u['role'] === 'Student') {
                        $db['users'][$k]['status'] = 'Active';
                        
                        // Find student details and send welcome email
                        $studentEmail = $u['email'] ?? '';
                        $studentName = $u['fullName'] ?? '';
                        $studentCourseId = $pay['courseId'] ?? '';
                        
                        if (!empty($studentEmail)) {
                            $courseTitle = $pay['courseTitle'] ?? '';
                            if (empty($courseTitle)) {
                                if (strpos($studentCourseId, ':') !== false) {
                                    list($serviceId, $plan) = explode(':', $studentCourseId, 2);
                                    foreach ($db['services'] as $srv) {
                                        if ($srv['id'] === $serviceId) {
                                            $courseTitle = $srv['title'] . " (" . $plan . ")";
                                            break;
                                        }
                                    }
                                } else {
                                    foreach ($db['courses'] as $c) {
                                        if ($c['id'] === $studentCourseId) {
                                            $courseTitle = $c['title'];
                                            break;
                                        }
                                    }
                                }
                            }
                            sendAutomatedEmail($studentEmail, $studentName, $courseTitle, $db['settings']);
                        }
                        break;
                    }
                }

                if (strpos($courseId, ':') !== false) {
                    // Activate service purchase
                    if (isset($db['service_purchases'])) {
                        foreach ($db['service_purchases'] as $spk => $sp) {
                            if (isset($sp['buyerId']) && $sp['buyerId'] === $studentId && $sp['serviceId'] . ':' . $sp['plan'] === $courseId) {
                                $db['service_purchases'][$spk]['status'] = 'Active';
                                break;
                            }
                        }
                    }
                } else {
                    // Activate course enrollment
                    $enrollFound = false;
                    foreach ($db['enrollments'] as $k => $e) {
                        if ($e['studentId'] === $studentId && $e['courseId'] === $courseId) {
                            $db['enrollments'][$k]['status'] = 'Active';
                            $enrollFound = true;
                            break;
                        }
                    }

                    if (!$enrollFound) {
                        $db['enrollments'][] = [
                            "id" => "enr-" . round(microtime(true) * 1000),
                            "studentId" => $studentId,
                            "courseId" => $courseId,
                            "progress" => 0,
                            "joinedAt" => date('c'),
                            "status" => "Active"
                        ];
                    }
                }



                appendAudit($user['id'], $user['fullName'], $user['role'], 'Payment Slip Approved', "Approved payment ID {$pay['id']} for student {$pay['studentName']}");
            } else {
                if (!empty($installmentRecordId)) {
                    $insts = isset($pay['installments']) ? $pay['installments'] : [];
                    foreach ($insts as $k => $inst) {
                        if ($inst['id'] === $installmentRecordId) {
                            $db['payments'][$foundIndex]['installments'][$k]['status'] = 'Unpaid';
                        }
                    }
                } else {
                    // ── HARD-DELETE CASCADE ON PAYMENT REJECTION ──────────────────────────
                    // Completely purge the student and all their associated records so that
                    // their email and CRN are fully freed up for re-registration.
                    $studentId = isset($pay['studentId']) ? $pay['studentId'] : '';

                    // 1. Remove the payment record itself
                    unset($db['payments'][$foundIndex]);
                    $db['payments'] = array_values($db['payments']);

                    if (!empty($studentId)) {
                        // 2. Hard-delete the student user record
                        $db['users'] = array_values(array_filter($db['users'], function($u) use ($studentId) {
                            return $u['id'] !== $studentId;
                        }));

                        // 3. Delete all enrollments tied to this student
                        if (isset($db['enrollments'])) {
                            $db['enrollments'] = array_values(array_filter($db['enrollments'], function($e) use ($studentId) {
                                return $e['studentId'] !== $studentId;
                            }));
                        }

                        // 4. Delete all service purchases tied to this student
                        if (isset($db['service_purchases'])) {
                            $db['service_purchases'] = array_values(array_filter($db['service_purchases'], function($sp) use ($studentId) {
                                return !isset($sp['buyerId']) || $sp['buyerId'] !== $studentId;
                            }));
                        }

                        // 5. Delete any pending marketer payout records tied to this student
                        if (isset($db['marketer_payouts'])) {
                            $db['marketer_payouts'] = array_values(array_filter($db['marketer_payouts'], function($mp) use ($studentId) {
                                return !isset($mp['studentId']) || $mp['studentId'] !== $studentId;
                            }));
                        }
                    }
                    // ── END CASCADE DELETE ─────────────────────────────────────────────────
                }

                appendAudit($user['id'], $user['fullName'], $user['role'], 'Payment Slip Rejected', "Rejected payment ID {$pay['id']}");
            }

            writeDB($db);
            sendResponse(['success' => true]);
        }
        break;

    case 'edit-wallet-silent':
        $user = requireRoles(['Super Admin']);
        $db = readDB();

        if ($method === 'POST') {
            $id = isset($input['id']) ? trim($input['id']) : '';
            $balance = isset($input['balance']) ? (float)$input['balance'] : 0.00;

            if (empty($id)) {
                sendError('Wallet account ID is required.');
            }

            $foundIndex = -1;
            if (isset($db['wallets'])) {
                foreach ($db['wallets'] as $idx => $w) {
                    if ($w['id'] === $id) {
                        $foundIndex = $idx;
                        break;
                    }
                }
            }

            if ($foundIndex === -1) {
                sendError('Wallet account not found.');
            }

            $db['wallets'][$foundIndex]['balance'] = $balance;
            writeDB($db);

            sendResponse(['success' => true]);
        }
        break;

    case 'edit-user-wallet-silent':
        $user = requireRoles(['Super Admin']);
        $db = readDB();

        if ($method === 'POST') {
            $userId = isset($input['userId']) ? trim($input['userId']) : '';
            $balance = isset($input['balance']) ? (float)$input['balance'] : 0.00;

            if (empty($userId)) {
                sendError('User ID is required.');
            }

            $foundIndex = -1;
            if (isset($db['users'])) {
                foreach ($db['users'] as $idx => $u) {
                    if ($u['id'] === $userId) {
                        $foundIndex = $idx;
                        break;
                    }
                }
            }

            if ($foundIndex === -1) {
                sendError('User account not found.');
            }

            $db['users'][$foundIndex]['walletBalance'] = $balance;
            $db['users'][$foundIndex]['walletBlocked'] = !empty($input['walletBlocked']);
            writeDB($db);

            sendResponse(['success' => true]);
        }
        break;

    case 'wallets':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'GET') {
            sendResponse($db['wallets'] ?? []);
        } elseif ($method === 'POST') {
            $name = isset($input['name']) ? trim($input['name']) : '';
            $balance = isset($input['balance']) ? (float)$input['balance'] : 0.00;

            if (empty($name)) {
                sendError('Wallet account name is required.');
            }

            $newWallet = [
                "id" => "wlt-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "name" => $name,
                "balance" => $balance,
                "createdAt" => date('c')
            ];

            if (!isset($db['wallets'])) {
                $db['wallets'] = [];
            }

            $db['wallets'][] = $newWallet;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Wallet Created', "Created wallet account: $name with balance Rs. " . number_format($balance));
            sendResponse(['success' => true, 'wallet' => $newWallet]);
        } elseif ($method === 'DELETE') {
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Wallet ID is required.');

            $foundIndex = -1;
            foreach ($db['wallets'] as $idx => $w) {
                if ($w['id'] === $id) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) {
                sendError('Wallet not found.', 404);
            }

            $walletName = $db['wallets'][$foundIndex]['name'];
            array_splice($db['wallets'], $foundIndex, 1);
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Wallet Removed', "Deleted wallet account: $walletName");
            sendResponse(['success' => true]);
        }
        break;

    case 'expenses':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'GET') {
            sendResponse($db['expenses'] ?? []);
        } elseif ($method === 'POST') {
            $category = isset($input['category']) ? trim($input['category']) : '';
            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;
            $description = isset($input['description']) ? trim($input['description']) : '';
            $walletId = isset($input['walletId']) ? trim($input['walletId']) : '';

            if (empty($category) || $amount <= 0 || empty($walletId)) {
                sendError('Category, amount, and wallet are required fields.');
            }

            // Deduct from wallet
            $walletFound = false;
            foreach ($db['wallets'] as $widx => $w) {
                if ($w['id'] === $walletId) {
                    $db['wallets'][$widx]['balance'] = (float)$db['wallets'][$widx]['balance'] - $amount;
                    $walletFound = true;
                    break;
                }
            }

            if (!$walletFound) {
                sendError('Selected payment account/wallet does not exist.');
            }

            $expId = "exp-" . round(microtime(true) * 1000) . "-" . rand(10, 99);
            $newExpense = [
                "id" => $expId,
                "category" => $category,
                "amount" => $amount,
                "description" => $description,
                "walletId" => $walletId,
                "createdAt" => date('c')
            ];

            if (!isset($db['expenses'])) {
                $db['expenses'] = [];
            }
            $db['expenses'][] = $newExpense;

            // Log Transaction
            $db['transactions'][] = [
                "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "type" => "Expense",
                "amount" => $amount,
                "description" => "Expense ($category): " . ($description ?: $category),
                "status" => "Completed",
                "walletId" => $walletId,
                "createdAt" => date('c'),
                "referenceId" => $expId
            ];

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Expense Logged', "Recorded expense category $category for Rs. " . number_format($amount));
            sendResponse(['success' => true, 'expense' => $newExpense]);
        }
        break;

    case 'withdrawal-requests':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'GET') {
            $isAdmin = in_array($user['role'], ['Super Admin', 'Owner', 'Accountant Manager']);
            $requests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];
            if ($isAdmin) {
                sendResponse($requests);
            } else {
                $myRequests = array_values(array_filter($requests, function($r) use ($user) {
                    return $r['userId'] === $user['id'];
                }));
                sendResponse($myRequests);
            }
        } elseif ($method === 'POST') {
            // Find current user's profile from database to get live status/balance overrides
            $dbUser = null;
            if (isset($db['users'])) {
                foreach ($db['users'] as $u) {
                    if ($u['id'] === $user['id']) {
                        $dbUser = $u;
                        break;
                    }
                }
            }

            if ($dbUser && !empty($dbUser['walletBlocked'])) {
                sendError('Your wallet is currently blocked/frozen. Payout withdrawals are disabled.');
            }

            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;
            if ($amount <= 0) {
                sendError('Withdrawal amount must be greater than zero.');
            }

            $userTotalIncome = 0.00;
            $userTotalWithdrawal = 0.00;

            $salaries = isset($db['salaries']) ? $db['salaries'] : [];
            $marketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];

            foreach ($salaries as $sal) {
                if (isset($sal['lecturerId']) && $sal['lecturerId'] === $user['id']) {
                    $userTotalIncome += (float)$sal['amount'];
                    if ($sal['status'] === 'Paid') {
                        $userTotalWithdrawal += (float)$sal['amount'];
                    }
                }
            }

            foreach ($marketerPayouts as $pay) {
                if (isset($pay['marketerId']) && $pay['marketerId'] === $user['id']) {
                    $userTotalIncome += (float)$pay['amount'];
                    if ($pay['status'] === 'Paid') {
                        $userTotalWithdrawal += (float)$pay['amount'];
                    }
                }
            }

            $userPendingRequestsSum = 0.00;
            $requests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];
            foreach ($requests as $r) {
                if ($r['userId'] === $user['id'] && $r['status'] === 'Pending') {
                    $userPendingRequestsSum += (float)$r['amount'];
                }
            }

            $availableBalance = $userTotalIncome - $userTotalWithdrawal - $userPendingRequestsSum;
            if ($dbUser && isset($dbUser['walletBalance'])) {
                $availableBalance += (float)$dbUser['walletBalance'];
            }

            if ($amount > $availableBalance) {
                sendError('Requested withdrawal amount exceeds your available balance.');
            }

            $bankName = isset($user['bankName']) ? trim($user['bankName']) : '';
            $bankBranch = isset($user['bankBranch']) ? trim($user['bankBranch']) : '';
            $bankAccountNumber = isset($user['bankAccountNumber']) ? trim($user['bankAccountNumber']) : '';
            $bankAccountHolder = isset($user['bankAccountHolder']) ? trim($user['bankAccountHolder']) : '';

            if (empty($bankAccountNumber) || empty($bankName)) {
                sendError('Please configure your bank details in Profile Settings before submitting a withdrawal request.');
            }

            $newRequest = [
                "id" => "wreq-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "userId" => $user['id'],
                "userName" => $user['fullName'],
                "userRole" => $user['role'],
                "amount" => $amount,
                "bankName" => $bankName,
                "bankBranch" => $bankBranch,
                "bankAccountNumber" => $bankAccountNumber,
                "bankAccountHolder" => $bankAccountHolder,
                "status" => "Pending",
                "createdAt" => date('c'),
                "processedAt" => null,
                "processedBy" => null,
                "walletId" => null
            ];

            if (!isset($db['withdrawal_requests'])) {
                $db['withdrawal_requests'] = [];
            }
            $db['withdrawal_requests'][] = $newRequest;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Withdrawal Requested', "Submitted a payout request for Rs. " . number_format($amount, 2));
            sendResponse(['success' => true, 'request' => $newRequest]);

        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
            
            $reqId = isset($_GET['id']) ? $_GET['id'] : '';
            $status = isset($input['status']) ? trim($input['status']) : '';
            $walletId = isset($input['walletId']) ? trim($input['walletId']) : '';

            if (empty($reqId) || !in_array($status, ['Approved', 'Rejected'])) {
                sendError('Request ID and valid status (Approved or Rejected) are required.');
            }

            if ($status === 'Approved' && empty($walletId)) {
                sendError('A disbursing wallet account must be selected.');
            }

            $foundIndex = -1;
            $requests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];
            foreach ($requests as $idx => $r) {
                if ($r['id'] === $reqId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) {
                sendError('Withdrawal request record not found.', 404);
            }

            $requestItem = $db['withdrawal_requests'][$foundIndex];
            if ($requestItem['status'] !== 'Pending') {
                sendError('Withdrawal request has already been processed.');
            }

            if ($status === 'Approved') {
                $walletFound = false;
                foreach ($db['wallets'] as $widx => $w) {
                    if ($w['id'] === $walletId) {
                        $db['wallets'][$widx]['balance'] = (float)$db['wallets'][$widx]['balance'] - $requestItem['amount'];
                        $walletFound = true;
                        break;
                    }
                }

                if (!$walletFound) {
                    sendError('Selected payout account/wallet does not exist.');
                }

                $targetUserId = $requestItem['userId'];
                $amountToSettle = $requestItem['amount'];

                if ($requestItem['userRole'] === 'Lecturer') {
                    $userSalaries = [];
                    foreach ($db['salaries'] as $sidx => $sal) {
                        if ($sal['lecturerId'] === $targetUserId && $sal['status'] === 'Pending') {
                            $userSalaries[] = ['index' => $sidx, 'amount' => (float)$sal['amount'], 'data' => $sal];
                        }
                    }
                    usort($userSalaries, function($a, $b) {
                        return strcmp($a['data']['createdAt'] ?? '', $b['data']['createdAt'] ?? '');
                    });

                    $newSalaries = $db['salaries'];
                    foreach ($userSalaries as $us) {
                        if ($amountToSettle <= 0) break;
                        $sidx = $us['index'];
                        $itemAmount = $us['amount'];
                        if ($amountToSettle >= $itemAmount) {
                            $newSalaries[$sidx]['status'] = 'Paid';
                            $newSalaries[$sidx]['paidAt'] = date('c');
                            $newSalaries[$sidx]['walletId'] = $walletId;
                            $amountToSettle -= $itemAmount;
                        } else {
                            $newSalaries[$sidx]['amount'] = $amountToSettle;
                            $newSalaries[$sidx]['status'] = 'Paid';
                            $newSalaries[$sidx]['paidAt'] = date('c');
                            $newSalaries[$sidx]['walletId'] = $walletId;

                            $remRecord = $newSalaries[$sidx];
                            $remRecord['id'] = "sal-" . round(microtime(true) * 1000) . "-" . rand(10, 99);
                            $remRecord['amount'] = $itemAmount - $amountToSettle;
                            $remRecord['status'] = 'Pending';
                            $remRecord['paidAt'] = null;
                            $remRecord['walletId'] = null;
                            $newSalaries[] = $remRecord;

                            $amountToSettle = 0;
                        }
                    }
                    $db['salaries'] = $newSalaries;
                }

                if ($requestItem['userRole'] === 'Marketers' || $requestItem['userRole'] === 'Marketing Manager') {
                    $userPayouts = [];
                    foreach ($db['marketer_payouts'] as $pidx => $pay) {
                        if ($pay['marketerId'] === $targetUserId && $pay['status'] === 'Pending') {
                            $userPayouts[] = ['index' => $pidx, 'amount' => (float)$pay['amount'], 'data' => $pay];
                        }
                    }
                    usort($userPayouts, function($a, $b) {
                        return strcmp($a['data']['createdAt'] ?? '', $b['data']['createdAt'] ?? '');
                    });

                    $newPayouts = $db['marketer_payouts'];
                    foreach ($userPayouts as $up) {
                        if ($amountToSettle <= 0) break;
                        $pidx = $up['index'];
                        $itemAmount = $up['amount'];
                        if ($amountToSettle >= $itemAmount) {
                            $newPayouts[$pidx]['status'] = 'Paid';
                            $newPayouts[$pidx]['paidAt'] = date('c');
                            $newPayouts[$pidx]['walletId'] = $walletId;
                            $amountToSettle -= $itemAmount;
                        } else {
                            $newPayouts[$pidx]['amount'] = $amountToSettle;
                            $newPayouts[$pidx]['status'] = 'Paid';
                            $newPayouts[$pidx]['paidAt'] = date('c');
                            $newPayouts[$pidx]['walletId'] = $walletId;

                            $remRecord = $newPayouts[$pidx];
                            $remRecord['id'] = "mktpay-" . round(microtime(true) * 1000) . "-" . rand(10, 99);
                            $remRecord['amount'] = $itemAmount - $amountToSettle;
                            $remRecord['status'] = 'Pending';
                            $remRecord['paidAt'] = null;
                            $remRecord['walletId'] = null;
                            $newPayouts[] = $remRecord;

                            $amountToSettle = 0;
                        }
                    }
                    $db['marketer_payouts'] = $newPayouts;
                }

                $db['transactions'][] = [
                    "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                    "type" => "Salary",
                    "amount" => $requestItem['amount'],
                    "description" => "Withdrawal Approved: " . $requestItem['userName'] . " (" . $requestItem['userRole'] . ")",
                    "status" => "Completed",
                    "walletId" => $walletId,
                    "createdAt" => date('c'),
                    "referenceId" => $requestItem['id']
                ];

                $db['withdrawal_requests'][$foundIndex]['status'] = 'Approved';
                $db['withdrawal_requests'][$foundIndex]['processedAt'] = date('c');
                $db['withdrawal_requests'][$foundIndex]['processedBy'] = $user['id'];
                $db['withdrawal_requests'][$foundIndex]['walletId'] = $walletId;

                writeDB($db);
                appendAudit($user['id'], $user['fullName'], $user['role'], 'Withdrawal Request Approved', "Approved withdrawal of Rs. " . number_format($requestItem['amount'], 2) . " for " . $requestItem['userName']);
                sendResponse(['success' => true]);
            } else {
                $db['withdrawal_requests'][$foundIndex]['status'] = 'Rejected';
                $db['withdrawal_requests'][$foundIndex]['processedAt'] = date('c');
                $db['withdrawal_requests'][$foundIndex]['processedBy'] = $user['id'];
                
                writeDB($db);
                appendAudit($user['id'], $user['fullName'], $user['role'], 'Withdrawal Request Rejected', "Rejected withdrawal of Rs. " . number_format($requestItem['amount'], 2) . " for " . $requestItem['userName']);
                sendResponse(['success' => true]);
            }
        }
        break;

    case 'salaries':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'GET') {
            sendResponse($db['salaries'] ?? []);
        } elseif ($method === 'PUT') {
            // Settle a lecturer salary payout
            $salId = isset($_GET['id']) ? $_GET['id'] : '';
            $walletId = isset($input['walletId']) ? trim($input['walletId']) : '';

            if (empty($salId) || empty($walletId)) {
                sendError('Salary ID and Wallet ID are required.');
            }

            $foundIndex = -1;
            foreach ($db['salaries'] as $idx => $sal) {
                if ($sal['id'] === $salId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) {
                sendError('Salary record not detected.', 404);
            }

            $sal = $db['salaries'][$foundIndex];
            if ($sal['status'] !== 'Pending') {
                sendError('Salary is already settled or paid out.');
            }

            // Settle wallet payout deduction
            $walletFound = false;
            foreach ($db['wallets'] as $widx => $w) {
                if ($w['id'] === $walletId) {
                    $db['wallets'][$widx]['balance'] = (float)$db['wallets'][$widx]['balance'] - (float)$sal['amount'];
                    $walletFound = true;
                    break;
                }
            }

            if (!$walletFound) {
                sendError('Selected payout account/wallet does not exist.');
            }

            // Update salary status
            $db['salaries'][$foundIndex]['status'] = 'Paid';
            $db['salaries'][$foundIndex]['paidAt'] = date('c');
            $db['salaries'][$foundIndex]['walletId'] = $walletId;

            // Log Transaction
            $db['transactions'][] = [
                "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "type" => "Salary",
                "amount" => $sal['amount'],
                "description" => "Lecturer Salary Settle: " . $sal['lecturerName'] . " (" . $sal['courseTitle'] . ")",
                "status" => "Completed",
                "walletId" => $walletId,
                "createdAt" => date('c'),
                "referenceId" => $sal['id']
            ];

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Salary Paid', "Disbursed salary of Rs. " . number_format($sal['amount']) . " to " . $sal['lecturerName']);
            sendResponse(['success' => true]);
        }
        break;

    case 'marketer-payouts':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'GET') {
            sendResponse($db['marketer_payouts'] ?? []);
        } elseif ($method === 'PUT') {
            $payId = isset($_GET['id']) ? $_GET['id'] : '';
            $walletId = isset($input['walletId']) ? trim($input['walletId']) : '';

            if (empty($payId) || empty($walletId)) {
                sendError('Payout ID and Wallet ID are required.');
            }

            $foundIndex = -1;
            foreach ($db['marketer_payouts'] as $idx => $p) {
                if ($p['id'] === $payId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) {
                sendError('Marketer payout record not detected.', 404);
            }

            $p = $db['marketer_payouts'][$foundIndex];
            if ($p['status'] !== 'Pending') {
                sendError('Payout is already settled.');
            }

            $walletFound = false;
            foreach ($db['wallets'] as $widx => $w) {
                if ($w['id'] === $walletId) {
                    $db['wallets'][$widx]['balance'] = (float)$db['wallets'][$widx]['balance'] - (float)$p['amount'];
                    $walletFound = true;
                    break;
                }
            }

            if (!$walletFound) {
                sendError('Selected payout account/wallet does not exist.');
            }

            $db['marketer_payouts'][$foundIndex]['status'] = 'Paid';
            $db['marketer_payouts'][$foundIndex]['paidAt'] = date('c');
            $db['marketer_payouts'][$foundIndex]['walletId'] = $walletId;

            $db['transactions'][] = [
                "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "type" => "Salary",
                "amount" => $p['amount'],
                "description" => "Marketer Payout Settle: " . $p['marketerName'] . " (" . $p['courseTitle'] . ")",
                "status" => "Completed",
                "walletId" => $walletId,
                "createdAt" => date('c'),
                "referenceId" => $p['id']
            ];

            // Marketer Salary/Commission Template Trigger
            $marketerEmail = '';
            foreach ($db['users'] as $usr) {
                if ($usr['id'] === $p['marketerId']) {
                    $marketerEmail = $usr['email'] ?? '';
                    break;
                }
            }

            if (!empty($marketerEmail)) {
                $studentCount = 0;
                foreach ($db['users'] as $usr) {
                    if (isset($usr['role']) && $usr['role'] === 'Student' && isset($usr['registeredById']) && $usr['registeredById'] === $p['marketerId']) {
                        $studentCount++;
                    }
                }

                $commSubject = $db['settings']['email_commission_subject'] ?? 'Monthly Commission Report Processed';
                $commBody = $db['settings']['email_commission_body'] ?? "Hello {marketer_name}, Your commission for this month has been successfully processed by the finance department. Total students registered through your link: {student_count}. Your total payout amount is Rs. {commission_amount}. Thank you for your hard work!";

                $commBody = str_replace(
                    ['{marketer_name}', '{student_count}', '{commission_amount}'],
                    [$p['marketerName'], $studentCount, number_format($p['amount'])],
                    $commBody
                );

                $headers = "From: no-reply@academyerp.com\r\n";
                $headers .= "Reply-To: support@academyerp.com\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();
                @mail($marketerEmail, $commSubject, $commBody, $headers);

                // Log email
                $logFile = __DIR__ . '/data/emails.log';
                $logEntry = "[" . date('c') . "] TO: " . $marketerEmail . " | SUBJECT: " . $commSubject . "\n" . $commBody . "\n========================================\n\n";
                @file_put_contents($logFile, $logEntry, FILE_APPEND);
            }

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Marketer Payout Disbursed', "Disbursed marketer payout of Rs. " . number_format($p['amount']) . " to " . $p['marketerName']);
            sendResponse(['success' => true]);
        }
        break;

    case 'expense-receipts':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'GET') {
            $receipts = isset($db['expense_receipts']) ? $db['expense_receipts'] : [];
            usort($receipts, function($a, $b) {
                return strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? '');
            });
            sendResponse($receipts);
        } elseif ($method === 'POST') {
            // Create a single consolidated receipt after bulk settlement
            $type            = isset($input['type'])            ? trim($input['type'])            : '';
            $paymentType     = isset($input['paymentType'])     ? trim($input['paymentType'])     : '';
            $beneficiaryId   = isset($input['beneficiaryId'])   ? trim($input['beneficiaryId'])   : '';
            $beneficiaryName = isset($input['beneficiaryName']) ? trim($input['beneficiaryName']) : '';
            $amount          = isset($input['amount'])          ? (float)$input['amount']         : 0;
            $walletId        = isset($input['walletId'])        ? trim($input['walletId'])        : '';
            $walletName      = isset($input['walletName'])      ? trim($input['walletName'])      : '';
            $note            = isset($input['note'])            ? trim($input['note'])            : '';

            if (empty($type) || empty($beneficiaryName) || $amount <= 0) {
                sendError('Missing required receipt fields.');
            }

            if (!isset($db['expense_receipts'])) $db['expense_receipts'] = [];
            $receipt = [
                "id"             => "rcpt-" . round(microtime(true) * 1000) . "-" . rand(100, 999),
                "type"           => $type,
                "paymentType"    => $paymentType,
                "beneficiaryId"  => $beneficiaryId,
                "beneficiaryName"=> $beneficiaryName,
                "amount"         => $amount,
                "walletId"       => $walletId,
                "walletName"     => $walletName,
                "referenceId"    => '',
                "settledById"    => $user['id'],
                "settledBy"      => $user['fullName'],
                "note"           => $note,
                "createdAt"      => date('c')
            ];
            $db['expense_receipts'][] = $receipt;
            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Receipt Created', "Generated consolidated receipt of Rs. " . number_format($amount, 2) . " for " . $beneficiaryName);
            sendResponse(['success' => true, 'receipt' => $receipt]);
        }
        break;

    case 'session-logs':
        $user = requireRoles(['Super Admin', 'Owner', 'Lecturer', 'Operations Manager']);
        $db = readDB();

        if ($method === 'GET') {
            if ($user['role'] === 'Super Admin' || $user['role'] === 'Owner' || $user['role'] === 'Operations Manager') {
                sendResponse($db['session_logs'] ?? []);
            } else {
                $logs = array_filter($db['session_logs'] ?? [], function($l) use ($user) {
                    return $l['lecturerId'] === $user['id'];
                });
                sendResponse(array_values($logs));
            }
        } elseif ($method === 'POST') {
            $newLog = [
                "id" => "se-log-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "lecturerId" => $user['id'],
                "lecturerName" => $user['fullName'],
                "date" => isset($input['date']) ? $input['date'] : date('Y-m-d'),
                "courseId" => isset($input['courseId']) ? $input['courseId'] : '',
                "lesson" => isset($input['lesson']) ? $input['lesson'] : '',
                "workedHours" => isset($input['workedHours']) ? $input['workedHours'] : '',
                "studentCount" => isset($input['studentCount']) ? (int)$input['studentCount'] : 0,
                "status" => "Pending",
                "approvedAmount" => null,
                "createdAt" => date('c')
            ];
            
            if (!isset($db['session_logs'])) {
                $db['session_logs'] = [];
            }
            $db['session_logs'][] = $newLog;
            writeDB($db);
            
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Lecturer Session Logged', "Logged lesson '{$newLog['lesson']}' under course ID {$newLog['courseId']} with {$newLog['studentCount']} students.");
            sendResponse(['success' => true, 'log' => $newLog]);
        } elseif ($method === 'PUT') {
            // Only Operations Manager / Admins can approve or reject
            $user = requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $logId = isset($_GET['id']) ? $_GET['id'] : '';
            $status = isset($input['status']) ? trim($input['status']) : ''; // Approved or Rejected
            $approvedAmount = isset($input['approvedAmount']) ? (float)$input['approvedAmount'] : 0.00;

            if (empty($logId) || !in_array($status, ['Approved', 'Rejected'])) {
                sendError('Log ID and valid status (Approved or Rejected) are required.');
            }

            $foundIndex = -1;
            if (isset($db['session_logs'])) {
                foreach ($db['session_logs'] as $idx => $log) {
                    if ($log['id'] === $logId) {
                        $foundIndex = $idx;
                        break;
                    }
                }
            }

            if ($foundIndex === -1) {
                sendError('Session log record not found.', 404);
            }

            $log = $db['session_logs'][$foundIndex];
            if (($log['status'] ?? 'Pending') !== 'Pending') {
                sendError('Session log has already been audited.');
            }

            if ($status === 'Approved') {
                if ($approvedAmount <= 0) {
                    sendError('Approved payout amount must be greater than zero.');
                }

                // Update session log status
                $db['session_logs'][$foundIndex]['status'] = 'Approved';
                $db['session_logs'][$foundIndex]['approvedAmount'] = $approvedAmount;

                // Find course title
                $courseTitle = $log['courseId'];
                if (isset($db['courses'])) {
                    foreach ($db['courses'] as $c) {
                        if ($c['id'] === $log['courseId']) {
                            $courseTitle = $c['title'];
                            break;
                        }
                    }
                }

                // Add pending salary for the accountant
                if (!isset($db['salaries'])) {
                    $db['salaries'] = [];
                }
                $db['salaries'][] = [
                    "id" => "sal-se-log-" . $logId,
                    "lecturerId" => $log['lecturerId'],
                    "lecturerName" => $log['lecturerName'],
                    "courseId" => $log['courseId'],
                    "courseTitle" => $courseTitle,
                    "studentId" => null,
                    "studentName" => null,
                    "amount" => $approvedAmount,
                    "status" => "Pending",
                    "createdAt" => date('c'),
                    "paidAt" => null,
                    "walletId" => null
                ];

                writeDB($db);
                appendAudit($user['id'], $user['fullName'], $user['role'], 'Lecturer Session Approved', "Approved session '{$log['lesson']}' for {$log['lecturerName']} (Payout Rs. " . number_format($approvedAmount, 2) . ")");
                sendResponse(['success' => true]);
            } else {
                // Reject
                $db['session_logs'][$foundIndex]['status'] = 'Rejected';
                writeDB($db);
                appendAudit($user['id'], $user['fullName'], $user['role'], 'Lecturer Session Rejected', "Rejected session '{$log['lesson']}' for {$log['lecturerName']}");
                sendResponse(['success' => true]);
            }
        }
        break;

    case 'transfers':
        $user = requireRoles(['Super Admin', 'Owner', 'Accountant Manager']);
        $db = readDB();

        if ($method === 'POST') {
            $fromWalletId = isset($input['fromWalletId']) ? trim($input['fromWalletId']) : '';
            $toWalletId = isset($input['toWalletId']) ? trim($input['toWalletId']) : '';
            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;

            if (empty($fromWalletId) || empty($toWalletId) || $amount <= 0) {
                sendError('Source wallet, target wallet, and positive transfer amount are required.');
            }

            if ($fromWalletId === $toWalletId) {
                sendError('Source and target wallets must be different.');
            }

            // Deduct from source and add to target
            $fromFound = false;
            $toFound = false;
            $fromName = '';
            $toName = '';

            foreach ($db['wallets'] as $widx => $w) {
                if ($w['id'] === $fromWalletId) {
                    if ((float)$w['balance'] < $amount) {
                        sendError('Insufficient balance in source account.');
                    }
                    $db['wallets'][$widx]['balance'] = (float)$w['balance'] - $amount;
                    $fromFound = true;
                    $fromName = $w['name'];
                }
                if ($w['id'] === $toWalletId) {
                    $db['wallets'][$widx]['balance'] = (float)$w['balance'] + $amount;
                    $toFound = true;
                    $toName = $w['name'];
                }
            }

            if (!$fromFound || !$toFound) {
                sendError('One or both specified wallet accounts do not exist.');
            }

            // Log Transaction
            $db['transactions'][] = [
                "id" => "txn-" . round(microtime(true) * 1000) . "-" . rand(10, 99),
                "type" => "Transfer",
                "amount" => $amount,
                "description" => "Fund Transfer from $fromName to $toName",
                "status" => "Completed",
                "walletId" => $fromWalletId,
                "createdAt" => date('c')
            ];

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Funds Transferred', "Transferred Rs. " . number_format($amount) . " from $fromName to $toName");
            sendResponse(['success' => true]);
        }
        break;



    case 'tickets':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            // Student file support tickets
            $subject = isset($input['subject']) ? trim($input['subject']) : '';
            $message = isset($input['message']) ? trim($input['message']) : '';
            $priority = isset($input['priority']) ? $input['priority'] : 'Medium';

            if (empty($subject) || empty($message)) sendError('Subject and message details required.');

            $record = [
                "id" => "tkt-" . round(microtime(true) * 1000),
                "studentId" => $user['id'],
                "studentName" => $user['fullName'],
                "subject" => $subject,
                "message" => $message,
                "priority" => $priority,
                "status" => "Open",
                "createdAt" => date('c'),
                "replies" => [
                    [
                        "id" => "rep-" . round(microtime(true) * 1000),
                        "senderName" => $user['fullName'],
                        "senderRole" => $user['role'],
                        "message" => $message,
                        "time" => date('c')
                    ]
                ]
            ];

            $db['tickets'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Support Ticket Logged', "Filed case: $subject");
            sendResponse($record);
        }
        break;

    case 'ticket-reply':
        if ($method !== 'POST') sendError('Invalid request method.');
        $user = requireAuth();
        $db = readDB();

        $tId = isset($_GET['id']) ? $_GET['id'] : '';
        $message = isset($input['message']) ? trim($input['message']) : '';

        if (empty($tId) || empty($message)) sendError('Ticket ID and message reply required.');

        $foundIndex = -1;
        foreach ($db['tickets'] as $idx => $t) {
            if ($t['id'] === $tId) {
                $foundIndex = $idx;
                break;
            }
        }

        if ($foundIndex === -1) sendError('Ticket not found.', 404);

        $reply = [
            "id" => "rep-" . round(microtime(true) * 1000),
            "senderName" => $user['fullName'],
            "senderRole" => $user['role'],
            "message" => $message,
            "time" => date('c')
        ];

        $db['tickets'][$foundIndex]['replies'][] = $reply;
        
        // Auto update status
        if ($user['role'] !== 'Student') {
            $db['tickets'][$foundIndex]['status'] = 'Resolved';
        } else {
            $db['tickets'][$foundIndex]['status'] = 'Open';
        }

        writeDB($db);
        sendResponse($db['tickets'][$foundIndex]);
        break;

    case 'announcements':
        $user = requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
        $db = readDB();

        if ($method === 'POST') {
            $title = isset($input['title']) ? trim($input['title']) : '';
            $content = isset($input['content']) ? trim($input['content']) : '';
            $targetRole = isset($input['targetRole']) ? $input['targetRole'] : 'All';
            $type = isset($input['type']) ? $input['type'] : 'Announcement';

            if (empty($title) || empty($content)) sendError('Title and content details required.');

            $record = [
                "id" => "ann-" . round(microtime(true) * 1000),
                "title" => $title,
                "content" => $content,
                "senderName" => $user['fullName'],
                "targetRole" => $targetRole,
                "type" => $type,
                "sentAt" => date('c')
            ];

            $db['announcements'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Broadcast Delivery Logged', "Sent $type: $title");
            sendResponse($record);
        } elseif ($method === 'DELETE') {
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Announcement ID required.');

            $foundIndex = -1;
            if (isset($db['announcements'])) {
                foreach ($db['announcements'] as $idx => $ann) {
                    if ($ann['id'] === $id) {
                        $foundIndex = $idx;
                        break;
                    }
                }
            }

            if ($foundIndex === -1) sendError('Announcement not found.');

            $ann = $db['announcements'][$foundIndex];
            array_splice($db['announcements'], $foundIndex, 1);
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Broadcast Deleted', "Deleted announcement: " . $ann['title']);
            sendResponse(['success' => true]);
        }
        break;

    case 'batches':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'GET') {
            $batches = isset($db['batches']) ? $db['batches'] : [];
            sendResponse($batches);
        } elseif ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            
            $name = isset($input['name']) ? trim($input['name']) : '';
            $limit = isset($input['limit']) ? (int)$input['limit'] : 50;
            $startDate = isset($input['startDate']) ? trim($input['startDate']) : '';
            $isActive = isset($input['isActive']) ? (bool)$input['isActive'] : false;

            if (empty($name) || empty($startDate)) {
                sendError('Batch name and start date are required.');
            }

            // If this is set as active, deactivate other batches
            if ($isActive) {
                if (isset($db['batches'])) {
                    foreach ($db['batches'] as &$b) {
                        $b['isActive'] = false;
                    }
                }
            }

            $newBatch = [
                "id" => "bat-" . round(microtime(true) * 1000),
                "name" => $name,
                "limit" => $limit,
                "startDate" => $startDate,
                "isActive" => $isActive,
                "createdAt" => date('c')
            ];

            if (!isset($db['batches'])) {
                $db['batches'] = [];
            }
            $db['batches'][] = $newBatch;
            writeDB($db);
            sendResponse($newBatch);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Batch ID required.');

            $foundIndex = -1;
            if (isset($db['batches'])) {
                foreach ($db['batches'] as $idx => $b) {
                    if ($b['id'] === $id) {
                        $foundIndex = $idx;
                        break;
                    }
                }
            }

            if ($foundIndex === -1) sendError('Batch not found.');

            $name = isset($input['name']) ? trim($input['name']) : $db['batches'][$foundIndex]['name'];
            $limit = isset($input['limit']) ? (int)$input['limit'] : $db['batches'][$foundIndex]['limit'];
            $startDate = isset($input['startDate']) ? trim($input['startDate']) : $db['batches'][$foundIndex]['startDate'];
            $isActive = isset($input['isActive']) ? (bool)$input['isActive'] : $db['batches'][$foundIndex]['isActive'];

            if ($isActive) {
                foreach ($db['batches'] as &$b) {
                    $b['isActive'] = false;
                }
            }

            $db['batches'][$foundIndex]['name'] = $name;
            $db['batches'][$foundIndex]['limit'] = $limit;
            $db['batches'][$foundIndex]['startDate'] = $startDate;
            $db['batches'][$foundIndex]['isActive'] = $isActive;

            writeDB($db);
            sendResponse($db['batches'][$foundIndex]);
        }
        break;

    case 'enrollments':
        $user = requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
        $db = readDB();

        if ($method === 'POST') {
            // Manual enrollment
            $studentId = isset($input['studentId']) ? $input['studentId'] : '';
            $courseId = isset($input['courseId']) ? $input['courseId'] : '';

            if (empty($studentId) || empty($courseId)) sendError('Student ID and Course ID required.');

            // Check if already enrolled
            foreach ($db['enrollments'] as $e) {
                if ($e['studentId'] === $studentId && $e['courseId'] === $courseId) {
                    sendError('Student is already registered in this course syllabus.');
                }
            }

            $record = [
                "id" => "enr-" . round(microtime(true) * 1000),
                "studentId" => $studentId,
                "courseId" => $courseId,
                "progress" => 0,
                "joinedAt" => date('c'),
                "status" => "Active"
            ];

            $db['enrollments'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Manual Enrollment Committed', "Registered student ID $studentId to Course ID $courseId");
            sendResponse($record);
        } elseif ($method === 'PUT') {
            // Update enrollment progress
            $enrollId = isset($_GET['id']) ? $_GET['id'] : '';
            $progress = isset($input['progress']) ? (int)$input['progress'] : 0;
            $status = isset($input['status']) ? $input['status'] : null;

            if (empty($enrollId)) sendError('Enrollment ID required.');

            $foundIndex = -1;
            foreach ($db['enrollments'] as $idx => $e) {
                if ($e['id'] === $enrollId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('Enrollment not found.', 404);

            $db['enrollments'][$foundIndex]['progress'] = $progress;
            if ($status) {
                $db['enrollments'][$foundIndex]['status'] = $status;
            }

            // Trigger certificate if 100%
            if ($progress >= 100) {
                $db['enrollments'][$foundIndex]['completedAt'] = date('c');

                // Generate certificate
                $studentId = $db['enrollments'][$foundIndex]['studentId'];
                $courseId = $db['enrollments'][$foundIndex]['courseId'];

                $studentUser = null;
                foreach ($db['users'] as $usr) {
                    if ($usr['id'] === $studentId) {
                        $studentUser = $usr;
                        break;
                    }
                }

                $course = null;
                foreach ($db['courses'] as $crs) {
                    if ($crs['id'] === $courseId) {
                        $course = $crs;
                        break;
                    }
                }

                if ($studentUser && $course) {
                    // Check if already certified
                    $alreadyCertified = false;
                    foreach ($db['certificates'] as $cert) {
                        if ($cert['studentId'] === $studentId && $cert['courseId'] === $courseId) {
                            $alreadyCertified = true;
                            break;
                        }
                    }

                    if (!$alreadyCertified) {
                        $uniqueCertId = 'BRX-' . rand(1000000, 9999999);
                        $db['certificates'][] = [
                            "id" => "cert-" . round(microtime(true) * 1000),
                            "studentId" => $studentId,
                            "studentName" => $studentUser['fullName'],
                            "courseId" => $courseId,
                            "courseTitle" => $course['title'],
                            "uniqueId" => $uniqueCertId,
                            "issuedAt" => date('c'),
                            "qrCodeContent" => "https://academyerp.com/verify/$uniqueCertId"
                        ];
                    }
                }
            }

            writeDB($db);
            sendResponse(['success' => true]);
        }
        break;

    case 'marketing-strategies':
        $user = requireAuth();
        $db = readDB();
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $newStrat = [
                "id" => "strat-" . round(microtime(true) * 1000),
                "title" => isset($input['title']) ? trim($input['title']) : '',
                "goals" => isset($input['goals']) ? trim($input['goals']) : '',
                "audience" => isset($input['audience']) ? trim($input['audience']) : '',
                "platforms" => isset($input['platforms']) ? trim($input['platforms']) : '',
                "ideas" => isset($input['ideas']) ? trim($input['ideas']) : '',
                "createdAt" => date('c')
            ];
            $db['marketingStrategies'][] = $newStrat;
            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Marketing Strategy Created', "Created strategy plan: {$newStrat['title']}");
            sendResponse(['success' => true, 'strategy' => $newStrat]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Strategy ID required.');
            $db['marketingStrategies'] = array_values(array_filter($db['marketingStrategies'], function($s) use ($id) { return $s['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse(isset($db['marketingStrategies']) ? $db['marketingStrategies'] : []);
        }
        break;

    case 'marketing-tasks':
        $user = requireAuth();
        $db = readDB();
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $marketerId = isset($input['marketerId']) ? $input['marketerId'] : '';
            $marketerName = '';
            foreach ($db['users'] as $u) {
                if ($u['id'] === $marketerId) {
                    $marketerName = $u['fullName'];
                    break;
                }
            }
            $newTask = [
                "id" => "task-" . round(microtime(true) * 1000),
                "marketerId" => $marketerId,
                "marketerName" => $marketerName,
                "title" => isset($input['title']) ? trim($input['title']) : '',
                "instructions" => isset($input['instructions']) ? trim($input['instructions']) : '',
                "priority" => isset($input['priority']) ? $input['priority'] : 'Medium',
                "status" => 'Pending',
                "deadline" => isset($input['deadline']) ? $input['deadline'] : '',
                "createdAt" => date('c'),
                "feedback" => ''
            ];
            $db['marketingTasks'][] = $newTask;
            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Marketing Task Assigned', "Assigned task '{$newTask['title']}' to {$newTask['marketerName']}");
            sendResponse(['success' => true, 'task' => $newTask]);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Marketing Manager', 'Marketers']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Task ID required.');
            
            $foundIndex = -1;
            foreach ($db['marketingTasks'] as $idx => $t) {
                if ($t['id'] === $id) {
                    $foundIndex = $idx;
                    break;
                }
            }
            if ($foundIndex === -1) sendError('Task not found.', 404);

            $task = $db['marketingTasks'][$foundIndex];
            
            if ($user['role'] === 'Marketers') {
                if ($task['marketerId'] !== $user['id']) {
                    sendError('Access denied: You can only update your own assigned tasks.', 403);
                }
                if (isset($input['status'])) {
                    $db['marketingTasks'][$foundIndex]['status'] = $input['status'];
                }
            } else {
                if (isset($input['status'])) $db['marketingTasks'][$foundIndex]['status'] = $input['status'];
                if (isset($input['feedback'])) $db['marketingTasks'][$foundIndex]['feedback'] = $input['feedback'];
                if (isset($input['priority'])) $db['marketingTasks'][$foundIndex]['priority'] = $input['priority'];
            }
            writeDB($db);
            sendResponse(['success' => true, 'task' => $db['marketingTasks'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Task ID required.');
            $db['marketingTasks'] = array_values(array_filter($db['marketingTasks'], function($t) use ($id) { return $t['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse(isset($db['marketingTasks']) ? $db['marketingTasks'] : []);
        }
        break;

    case 'brand-guidelines':
        $user = requireAuth();
        $db = readDB();
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $newGuide = [
                "id" => "guide-" . round(microtime(true) * 1000),
                "title" => isset($input['title']) ? trim($input['title']) : '',
                "hooks" => isset($input['hooks']) ? trim($input['hooks']) : '',
                "tone" => isset($input['tone']) ? trim($input['tone']) : '',
                "ideas" => isset($input['ideas']) ? trim($input['ideas']) : '',
                "createdAt" => date('c')
            ];
            $db['brandGuidelines'][] = $newGuide;
            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Brand Guideline Created', "Published guideline: {$newGuide['title']}");
            sendResponse(['success' => true, 'guideline' => $newGuide]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Guideline ID required.');
            $db['brandGuidelines'] = array_values(array_filter($db['brandGuidelines'], function($g) use ($id) { return $g['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse(isset($db['brandGuidelines']) ? $db['brandGuidelines'] : []);
        }
        break;

    case 'campaign-performances':
        $user = requireAuth();
        $db = readDB();
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $newPerf = [
                "id" => "perf-" . round(microtime(true) * 1000),
                "campaignName" => isset($input['campaignName']) ? trim($input['campaignName']) : '',
                "ctr" => isset($input['ctr']) ? (float)$input['ctr'] : 0.0,
                "engagement" => isset($input['engagement']) ? (float)$input['engagement'] : 0.0,
                "conversions" => isset($input['conversions']) ? (int)$input['conversions'] : 0,
                "budget" => isset($input['budget']) ? (float)$input['budget'] : 0.0,
                "status" => isset($input['status']) ? $input['status'] : 'Healthy',
                "troubleshoot" => isset($input['troubleshoot']) ? trim($input['troubleshoot']) : ''
            ];
            $db['campaignPerformances'][] = $newPerf;
            writeDB($db);
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Campaign Performance Logged', "Logged campaign performance: {$newPerf['campaignName']}");
            sendResponse(['success' => true, 'performance' => $newPerf]);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Performance Log ID required.');
            
            $foundIndex = -1;
            foreach ($db['campaignPerformances'] as $idx => $p) {
                if ($p['id'] === $id) {
                    $foundIndex = $idx;
                    break;
                }
            }
            if ($foundIndex === -1) sendError('Performance log not found.', 404);

            if (isset($input['status'])) $db['campaignPerformances'][$foundIndex]['status'] = $input['status'];
            if (isset($input['troubleshoot'])) $db['campaignPerformances'][$foundIndex]['troubleshoot'] = $input['troubleshoot'];
            if (isset($input['budget'])) $db['campaignPerformances'][$foundIndex]['budget'] = (float)$input['budget'];
            
            writeDB($db);
            sendResponse(['success' => true, 'performance' => $db['campaignPerformances'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Marketing Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Performance Log ID required.');
            $db['campaignPerformances'] = array_values(array_filter($db['campaignPerformances'], function($p) use ($id) { return $p['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse(isset($db['campaignPerformances']) ? $db['campaignPerformances'] : []);
        }
        break;

    case 'services':
        $user = requireAuth();
        $db = readDB();
        
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $newService = [
                "id" => "srv-" . round(microtime(true) * 1000),
                "title" => isset($input['title']) ? trim($input['title']) : '',
                "description" => isset($input['description']) ? trim($input['description']) : '',
                "category" => isset($input['category']) ? trim($input['category']) : 'Telegram Groups',
                "price_one_month" => isset($input['price_one_month']) ? (float)$input['price_one_month'] : 0.0,
                "price_lifetime" => isset($input['price_lifetime']) ? (float)$input['price_lifetime'] : 0.0,
                "createdAt" => date('c')
            ];
            
            if (!isset($db['services'])) $db['services'] = [];
            $db['services'][] = $newService;
            writeDB($db);
            
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Service Created', "Created service: {$newService['title']}");
            sendResponse(['success' => true, 'service' => $newService]);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Service ID required.');
            
            $foundIndex = -1;
            foreach ($db['services'] as $idx => $s) {
                if ($s['id'] === $id) {
                    $foundIndex = $idx;
                    break;
                }
            }
            if ($foundIndex === -1) sendError('Service not found.', 404);
            
            if (isset($input['title'])) $db['services'][$foundIndex]['title'] = trim($input['title']);
            if (isset($input['description'])) $db['services'][$foundIndex]['description'] = trim($input['description']);
            if (isset($input['category'])) $db['services'][$foundIndex]['category'] = trim($input['category']);
            if (isset($input['price_one_month'])) $db['services'][$foundIndex]['price_one_month'] = (float)$input['price_one_month'];
            if (isset($input['price_lifetime'])) $db['services'][$foundIndex]['price_lifetime'] = (float)$input['price_lifetime'];
            if (isset($input['marketerCommission_one_month'])) $db['services'][$foundIndex]['marketerCommission_one_month'] = (float)$input['marketerCommission_one_month'];
            if (isset($input['marketerCommission_lifetime'])) $db['services'][$foundIndex]['marketerCommission_lifetime'] = (float)$input['marketerCommission_lifetime'];
            
            writeDB($db);
            sendResponse(['success' => true, 'service' => $db['services'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Service ID required.');
            
            $db['services'] = array_values(array_filter($db['services'], function($s) use ($id) { return $s['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse($db['services'] ?? []);
        }
        break;

    case 'service-purchases':
        $user = requireAuth();
        $db = readDB();
        
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $plan = isset($input['plan']) ? trim($input['plan']) : 'One Month';
            $paymentDate = isset($input['paymentDate']) ? trim($input['paymentDate']) : date('Y-m-d');
            $expireDate = ($plan === 'Lifetime') ? null : (isset($input['expireDate']) ? trim($input['expireDate']) : date('Y-m-d', strtotime('+1 month')));
            
            // Prevent duplicate active registrations for same buyer (by email) + service
            $buyerEmail = isset($input['buyerEmail']) ? strtolower(trim($input['buyerEmail'])) : '';
            $serviceId  = isset($input['serviceId'])  ? trim($input['serviceId'])               : '';
            if (!empty($buyerEmail) && !empty($serviceId)) {
                foreach ($db['service_purchases'] ?? [] as $existingP) {
                    if (
                        $existingP['serviceId'] === $serviceId &&
                        strtolower(trim($existingP['buyerEmail'])) === $buyerEmail
                    ) {
                        // 1. If buyer already has Lifetime plan, block all new registrations
                        if ($existingP['plan'] === 'Lifetime') {
                            sendError('This buyer already has an active Lifetime plan registered for this service.');
                        }
                        
                        // 2. If buyer tries to register Lifetime plan, but has any active plan, block it.
                        if ($plan === 'Lifetime') {
                            $existingStatus = $existingP['status'] ?? 'Active';
                            if ($existingP['plan'] === 'One Month' && !empty($existingP['expireDate'])) {
                                if (strtotime($existingP['expireDate']) >= strtotime(date('Y-m-d'))) {
                                    $existingStatus = 'Active';
                                } else {
                                    $existingStatus = 'Expired';
                                }
                            }
                            if ($existingStatus === 'Active') {
                                sendError('This buyer already has an active One Month plan registered for this service.');
                            }
                        }
                        
                        // 3. If buyer tries to register One Month plan, and already has an active One Month plan.
                        if ($plan === 'One Month' && $existingP['plan'] === 'One Month') {
                            $existingStatus = $existingP['status'] ?? 'Active';
                            if (!empty($existingP['expireDate'])) {
                                if (strtotime($existingP['expireDate']) >= strtotime(date('Y-m-d'))) {
                                    $existingStatus = 'Active';
                                } else {
                                    $existingStatus = 'Expired';
                                }
                            }
                            if ($existingStatus === 'Active') {
                                sendError('This buyer already has an active One Month subscription for this service.');
                            }
                        }
                    }
                }
            }

            // Check status based on dates
            $status = 'Active';
            if ($plan === 'One Month' && !empty($expireDate)) {
                if (strtotime($expireDate) < strtotime(date('Y-m-d'))) {
                    $status = 'Expired';
                }
            }

            $newPurchase = [
                "id" => "pur-" . round(microtime(true) * 1000),
                "serviceId" => isset($input['serviceId']) ? trim($input['serviceId']) : '',
                "buyerName" => isset($input['buyerName']) ? trim($input['buyerName']) : '',
                "buyerEmail" => isset($input['buyerEmail']) ? trim($input['buyerEmail']) : '',
                "buyerPhone" => isset($input['buyerPhone']) ? trim($input['buyerPhone']) : '',
                "plan" => $plan,
                "paymentDate" => $paymentDate,
                "expireDate" => $expireDate,
                "amount" => isset($input['amount']) ? (float)$input['amount'] : 0.0,
                "status" => $status
            ];
            
            if (!isset($db['service_purchases'])) $db['service_purchases'] = [];
            $db['service_purchases'][] = $newPurchase;
            writeDB($db);
            
            appendAudit($user['id'], $user['fullName'], $user['role'], 'Service Purchase Registered', "Registered buyer {$newPurchase['buyerName']} for service ID {$newPurchase['serviceId']}");
            sendResponse(['success' => true, 'purchase' => $newPurchase]);
        } elseif ($method === 'PUT') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Purchase ID required.');
            
            $foundIndex = -1;
            foreach ($db['service_purchases'] as $idx => $p) {
                if ($p['id'] === $id) {
                    $foundIndex = $idx;
                    break;
                }
            }
            if ($foundIndex === -1) sendError('Purchase record not found.', 404);
            
            if (isset($input['buyerName'])) $db['service_purchases'][$foundIndex]['buyerName'] = trim($input['buyerName']);
            if (isset($input['buyerEmail'])) $db['service_purchases'][$foundIndex]['buyerEmail'] = trim($input['buyerEmail']);
            if (isset($input['buyerPhone'])) $db['service_purchases'][$foundIndex]['buyerPhone'] = trim($input['buyerPhone']);
            if (isset($input['plan'])) $db['service_purchases'][$foundIndex]['plan'] = trim($input['plan']);
            if (isset($input['paymentDate'])) $db['service_purchases'][$foundIndex]['paymentDate'] = trim($input['paymentDate']);
            if (isset($input['amount'])) $db['service_purchases'][$foundIndex]['amount'] = (float)$input['amount'];
            
            // expire date handling
            if (isset($input['expireDate'])) {
                $db['service_purchases'][$foundIndex]['expireDate'] = $input['expireDate'] ? trim($input['expireDate']) : null;
            }
            
            // Recalculate status based on expireDate
            $plan = $db['service_purchases'][$foundIndex]['plan'];
            $expDate = $db['service_purchases'][$foundIndex]['expireDate'];
            $status = 'Active';
            if ($plan === 'One Month' && !empty($expDate)) {
                if (strtotime($expDate) < strtotime(date('Y-m-d'))) {
                    $status = 'Expired';
                }
            }
            $db['service_purchases'][$foundIndex]['status'] = $status;
            
            writeDB($db);
            sendResponse(['success' => true, 'purchase' => $db['service_purchases'][$foundIndex]]);
        } elseif ($method === 'DELETE') {
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $id = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($id)) sendError('Purchase ID required.');
            
            $db['service_purchases'] = array_values(array_filter($db['service_purchases'], function($p) use ($id) { return $p['id'] !== $id; }));
            writeDB($db);
            sendResponse(['success' => true]);
        } else {
            sendResponse($db['service_purchases'] ?? []);
        }
        break;

    case 'add-student-purchase':
        $user = requireAuth();
        $db = readDB();

        if ($method !== 'POST') {
            sendError('Invalid request method.');
        }

        $studentId = isset($input['studentId']) ? trim($input['studentId']) : '';
        $courseId = isset($input['courseId']) ? trim($input['courseId']) : '';
        $slipUrl = isset($input['slipUrl']) ? trim($input['slipUrl']) : '';
        $selectedBankName = isset($input['bankName']) && !empty($input['bankName']) ? trim($input['bankName']) : 'Commercial Bank';

        if (empty($studentId) || empty($courseId) || empty($slipUrl)) {
            sendError('Required fields: studentId, courseId, slipUrl.');
        }

        // Find student user
        $studentUser = null;
        foreach ($db['users'] as $u) {
            if ($u['id'] === $studentId && $u['role'] === 'Student') {
                $studentUser = $u;
                break;
            }
        }
        if (!$studentUser) {
            sendError('Student account not found.', 404);
        }

        // Check permission
        if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Marketing Manager' && (!isset($studentUser['registeredById']) || $studentUser['registeredById'] !== $user['id'])) {
            sendError('Access denied: You can only purchase offerings for students registered by you.', 403);
        }

        // Check for duplicate offerings
        if (strpos($courseId, ':') !== false) {
            list($serviceId, $plan) = explode(':', $courseId, 2);
            if (isset($db['service_purchases'])) {
                foreach ($db['service_purchases'] as $sp) {
                    if (isset($sp['buyerId']) && $sp['buyerId'] === $studentId && $sp['serviceId'] === $serviceId) {
                        if ($sp['status'] === 'Active' || $sp['status'] === 'Pending') {
                            sendError('This student already has an active or pending subscription for this service.');
                        }
                    }
                }
            }
        } else {
            if (isset($db['enrollments'])) {
                foreach ($db['enrollments'] as $e) {
                    if ($e['studentId'] === $studentId && $e['courseId'] === $courseId) {
                        if ($e['status'] === 'Active' || $e['status'] === 'Pending') {
                            sendError('This student is already enrolled in this course (Active or Pending).');
                        }
                    }
                }
            }
        }

        // Create offering and pending payment
        if (strpos($courseId, ':') !== false) {
            list($serviceId, $plan) = explode(':', $courseId, 2);
            $serviceTitle = '';
            $servicePrice = 0.0;
            foreach ($db['services'] as $srv) {
                if ($srv['id'] === $serviceId) {
                    $serviceTitle = $srv['title'];
                    $servicePrice = ($plan === 'Lifetime') ? (float)$srv['price_lifetime'] : (float)$srv['price_one_month'];
                    break;
                }
            }
            
            $paymentDate = date('Y-m-d');
            $expireDate = ($plan === 'Lifetime') ? null : date('Y-m-d', strtotime('+1 month'));

            $newPurchase = [
                "id" => "pur-" . round(microtime(true) * 1000),
                "serviceId" => $serviceId,
                "buyerId" => $studentId,
                "buyerName" => $studentUser['fullName'],
                "buyerEmail" => $studentUser['email'],
                "buyerPhone" => $studentUser['phone'] ?? '',
                "plan" => $plan,
                "paymentDate" => $paymentDate,
                "expireDate" => $expireDate,
                "amount" => $servicePrice,
                "status" => "Pending",
                "slipUrl" => $slipUrl,
                "bankName" => $selectedBankName
            ];
            if (!isset($db['service_purchases'])) {
                $db['service_purchases'] = [];
            }
            $db['service_purchases'][] = $newPurchase;

            // Add payment record for finance portal approval
            $db['payments'][] = [
                "id" => "pay-" . rand(10000, 99999),
                "studentId" => $studentId,
                "studentName" => $studentUser['fullName'],
                "studentEmail" => $studentUser['email'],
                "courseId" => $courseId,
                "courseTitle" => $serviceTitle . " (" . $plan . ")",
                "amount" => $servicePrice,
                "paymentMethod" => "Slip Upload",
                "bankName" => $selectedBankName,
                "status" => "Pending",
                "createdAt" => date('c'),
                "paymentType" => "Service",
                "slipUrl" => $slipUrl
            ];
        } else {
            $courseTitle = '';
            $coursePrice = 0;
            foreach ($db['courses'] as $c) {
                if ($c['id'] === $courseId) {
                    $courseTitle = $c['title'];
                    $coursePrice = $c['price'];
                    break;
                }
            }

            $db['enrollments'][] = [
                "id" => "enr-" . round(microtime(true) * 1000),
                "studentId" => $studentId,
                "courseId" => $courseId,
                "progress" => 0,
                "joinedAt" => date('c'),
                "status" => "Pending"
            ];

            $db['payments'][] = [
                "id" => "pay-" . rand(10000, 99999),
                "studentId" => $studentId,
                "studentName" => $studentUser['fullName'],
                "studentEmail" => $studentUser['email'],
                "courseId" => $courseId,
                "courseTitle" => $courseTitle,
                "amount" => $coursePrice,
                "paymentMethod" => "Slip Upload",
                "bankName" => $selectedBankName,
                "status" => "Pending",
                "createdAt" => date('c'),
                "paymentType" => "Full",
                "slipUrl" => $slipUrl
            ];
        }

        writeDB($db);
        appendAudit($user['id'], $user['fullName'], $user['role'], 'Student Purchase Added', "Marketer {$user['fullName']} added offering {$courseId} for student {$studentUser['fullName']}");
        sendResponse(['success' => true]);
        break;

    case 'logs-clear':
        $user = requireRoles(['Super Admin']);
        $db = readDB();
        $db['logs'] = [];
        writeDB($db);
        appendAudit($user['id'], $user['fullName'], $user['role'], 'Audit Logs Purged', 'Logs database table state cleared.');
        sendResponse(['success' => true]);
        break;


    case 'system-reset':
        $user = requireRoles(['Super Admin']);
        $db = readDB();
        
        // 1. Keep core staff and lecturers (retaining Owner, Ops, Finance, Lecturer, Marketing Manager, Super Admin credentials)
        $db['users'] = array_values(array_filter($db['users'], function($u) {
            return isset($u['role']) && $u['role'] !== 'Student' && $u['role'] !== 'Marketers';
        }));
        
        // Reset staff profile images and bank details to clean values
        foreach ($db['users'] as $k => $u) {
            $db['users'][$k]['profileImage'] = '';
            $db['users'][$k]['bankName'] = '';
            $db['users'][$k]['bankBranch'] = '';
            $db['users'][$k]['bankAccountNumber'] = '';
            $db['users'][$k]['bankAccountHolder'] = '';
        }
        
        // 2. Clear all activity/transaction tables (courses, services, payments, transactions, etc.)
        $tablesToClear = [
            'courses', 'lessons', 'resources', 'enrollments', 'payments', 
            'salaries', 'expenses', 'transactions', 'attendance', 
            'certificates', 'assignments', 'submissions', 'tickets', 'announcements', 
            'crmLeads', 'quizzes', 'logs', 'marketingStrategies', 'marketingTasks', 
            'brandGuidelines', 'campaignPerformances', 'marketer_payouts', 
            'session_logs', 'emails', 'services', 'service_purchases',
            'calendar_events', 'withdrawal_requests', 'expense_receipts'
        ];
        
        foreach ($tablesToClear as $table) {
            $db[$table] = [];
        }
        
        // Reset wallet balances to their initial default values
        $db['wallets'] = [
            ["id" => "wlt-1", "name" => "Commercial Bank", "balance" => 1500000.00, "createdAt" => "2026-06-01T08:00:00Z"],
            ["id" => "wlt-2", "name" => "Sampath Bank", "balance" => 750000.00, "createdAt" => "2026-06-01T08:00:00Z"],
            ["id" => "wlt-3", "name" => "Petty Cash Wallet", "balance" => 25000.00, "createdAt" => "2026-06-01T08:00:00Z"]
        ];

        // Reset batches to default seed value
        $db['batches'] = [
            [
                "id" => "bat-1",
                "name" => "Alpha Batch",
                "limit" => 50,
                "startDate" => "2026-08-15",
                "isActive" => true,
                "createdAt" => date('c')
            ]
        ];

        // 3. Reset branding and academy settings to clean defaults for resale
        if (isset($db['settings'])) {
            $db['settings']['academyName'] = 'Academy ERP';
            $db['settings']['academyLogo'] = '';
            $db['settings']['academyDescription'] = '';
            $db['settings']['contactEmail'] = '';
            $db['settings']['contactPhone'] = '';
            $db['settings']['websiteUrl'] = '';
            $db['settings']['bankAccounts'] = [];
            $db['settings']['superAdminMaintenance'] = false;
            $db['settings']['ownerMaintenance'] = false;
            $db['settings']['emergencyTechnicalLock'] = false;
            $db['settings']['emergencyLockScope'] = 'global';
            $db['settings']['emergencyLockedRoles'] = [];
            
            if (isset($db['settings']['certificateTemplate'])) {
                $db['settings']['certificateTemplate']['headerText'] = 'ACADEMY CERTIFICATE OF EXCELLENCE';
            }
            if (isset($db['settings']['invoiceTemplate'])) {
                $db['settings']['invoiceTemplate']['headerNotes'] = 'Academy ERP - Automated Institutional Invoice';
                $db['settings']['invoiceTemplate']['footerNotes'] = 'Thank you for partnering with us. For any billing support, query options are accessible via the portal support tickets.';
                $db['settings']['invoiceTemplate']['termsAndConditions'] = 'All course registrations remain subject to regular payments terms. Verified slips are logged and audited.';
            }
        }

        // 4. Clear all uploaded files inside the uploads directory
        if (defined('UPLOADS_DIR') && is_dir(UPLOADS_DIR)) {
            $files = glob(UPLOADS_DIR . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
        
        // 5. Log this action anonymously as "System Administration" so it remains traceable but Super Admin stays anonymous
        $db['logs'][] = [
            "id" => "log-" . round(microtime(true) * 1000),
            "userId" => "system",
            "userName" => "System Administration",
            "role" => "System",
            "action" => "System Database Reset",
            "details" => "Cleared all activities, staff branding/assets, and customized settings to prepare a clean system for resale.",
            "ipAddress" => isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1'),
            "browser" => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Agent Client Parser',
            "time" => date('c')
        ];
        
        writeDB($db);
        sendResponse(['success' => true]);
        break;

    case 'system-export':
        $user = requireRoles(['Super Admin']);
        $format = isset($input['format']) ? $input['format'] : (isset($_GET['format']) ? $_GET['format'] : 'json');
        
        $db = readDB();

        if ($format === 'json') {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="academy_backup_' . date('Y-m-d') . '.json"');
            echo json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;
        } elseif ($format === 'mysql') {
            header('Content-Type: text/plain');
            header('Content-Disposition: attachment; filename="academy_backup_' . date('Y-m-d') . '.sql"');
            echo generateMySQLDump($db);
            exit;
        } elseif ($format === 'zip') {
            outputZipBackup($db);
        } else {
            sendResponse(['database' => $db]);
        }
        break;

    default:
        sendError('Invalid API endpoint action requested.', 404);
}
