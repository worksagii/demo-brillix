<?php
/**
 * api.php - AJAX endpoints router and request processor
 */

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
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendError($message, $statusCode = 400) {
    sendResponse(['error' => $message], $statusCode);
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
    if (!in_array($user['role'], $roles)) {
        sendError('Insufficient permission levels.', 403);
    }
    return $user;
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
            if (strtolower($u['email']) === strtolower($email) && $u['password'] === $password) {
                $userFound = $u;
                break;
            }
        }

        if (!$userFound) {
            sendError('Invalid email credentials or master passkey combination.', 401);
        }

        if ($userFound['status'] === 'Suspended') {
            sendError('Your institutional security access has been suspended. Please file a ticket or contact operations.', 403);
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
        if ($method !== 'POST') sendError('Invalid request method.');
        $fullName = isset($input['fullName']) ? trim($input['fullName']) : '';
        $email = isset($input['email']) ? trim($input['email']) : '';
        $password = isset($input['password']) ? $input['password'] : '';
        $phone = isset($input['phone']) ? trim($input['phone']) : '';
        $country = isset($input['country']) ? trim($input['country']) : 'Sri Lanka';
        $referredByCode = isset($input['referredByCode']) ? trim($input['referredByCode']) : '';

        if (empty($fullName) || empty($email) || empty($password)) {
            sendError('Full name, email, and password are required.');
        }

        $db = readDB();
        foreach ($db['users'] as $u) {
            if (strtolower($u['email']) === strtolower($email)) {
                sendError('Account email is already registered.');
            }
        }

        $referralSuffix = rand(100, 999);
        $cleanName = preg_replace('/\s+/', '', $fullName);
        $referralCode = 'STU-' . strtoupper(substr($cleanName, 0, 5)) . $referralSuffix;

        $referredById = null;
        if (!empty($referredByCode)) {
            foreach ($db['users'] as $u) {
                if (isset($u['referralCode']) && strtoupper($u['referralCode']) === strtoupper($referredByCode)) {
                    $referredById = $u['id'];
                    break;
                }
            }
        }

        $newUser = [
            "id" => "usr-" . round(microtime(true) * 1000),
            "email" => $email,
            "password" => $password,
            "fullName" => $fullName,
            "role" => "Student",
            "status" => "Active",
            "phone" => $phone,
            "country" => $country,
            "referralCode" => $referralCode,
            "referredById" => $referredById,
            "createdAt" => date('c')
        ];

        $db['users'][] = $newUser;
        writeDB($db);

        $_SESSION['user'] = $newUser;
        unset($_SESSION['impersonated_role']);

        appendAudit($newUser['id'], $newUser['fullName'], $newUser['role'], 'Student Self-Registration', "Account created with code $referralCode");

        sendResponse(['success' => true, 'user' => $newUser]);
        break;

    case 'impersonate':
        if ($method !== 'POST') sendError('Invalid request method.');
        $user = requireRoles(['Super Admin', 'Owner']);
        $role = isset($input['role']) ? $input['role'] : null;

        if ($role === null || empty($role)) {
            unset($_SESSION['impersonated_role']);
        } else {
            $_SESSION['impersonated_role'] = $role;
        }

        sendResponse(['success' => true]);
        break;

    case 'settings':
        if ($method === 'POST') {
            $user = requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $db = readDB();
            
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
            $filePath = UPLOADS_DIR . '/' . $safeName;
            
            file_put_contents($filePath, $buffer);
            sendResponse(['url' => 'uploads/' . $safeName, 'success' => true]);
        } catch (Exception $e) {
            sendError('Image write session aborted: ' . $e->getMessage());
        }
        break;

    case 'users':
        $user = requireAuth();
        $db = readDB();
        
        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner']);
            $newUserFields = isset($input['newUser']) ? $input['newUser'] : $input;
            
            // Block non-Super Admin from registering a Super Admin
            if (isset($newUserFields['role']) && $newUserFields['role'] === 'Super Admin' && $user['role'] !== 'Super Admin') {
                sendError('Access denied: You cannot register or assign the Super Admin role.', 403);
            }
            
            $rawId = "usr-" . round(microtime(true) * 1000);
            $suffix = rand(100, 999);
            $cleanName = preg_replace('/\s+/', '', $newUserFields['fullName']);
            
            $refCode = null;
            if ($newUserFields['role'] === 'Marketing Team') {
                $refCode = 'MKT-' . strtoupper(substr($cleanName, 0, 5)) . $suffix;
            } elseif ($newUserFields['role'] === 'Student') {
                $refCode = 'STU-' . strtoupper(substr($cleanName, 0, 5)) . $suffix;
            }

            $newUser = [
                "id" => $rawId,
                "email" => $newUserFields['email'],
                "password" => isset($newUserFields['password']) ? $newUserFields['password'] : 'pass123',
                "fullName" => $newUserFields['fullName'],
                "role" => $newUserFields['role'],
                "status" => isset($newUserFields['status']) ? $newUserFields['status'] : 'Active',
                "phone" => isset($newUserFields['phone']) ? $newUserFields['phone'] : '',
                "country" => isset($newUserFields['country']) ? $newUserFields['country'] : 'Sri Lanka',
                "referralCode" => $refCode,
                "createdAt" => date('c')
            ];

            $db['users'][] = $newUser;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Staff/User Created', "Registered {$newUser['fullName']} with role {$newUser['role']}");
            sendResponse(['success' => true, 'user' => $newUser]);
        } elseif ($method === 'PUT') {
            $targetId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($targetId)) sendError('User target ID required.');

            if ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner' && $user['id'] !== $targetId) {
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

            // Block non-Super Admin from updating someone to Super Admin, or editing a Super Admin profile
            $targetUserRole = $db['users'][$foundIndex]['role'];
            $newRequestedRole = isset($fields['role']) ? $fields['role'] : $targetUserRole;
            if (($targetUserRole === 'Super Admin' || $newRequestedRole === 'Super Admin') && $user['role'] !== 'Super Admin') {
                sendError('Access denied: Cannot create, modify, or assign the Super Admin role.', 403);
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
            requireRoles(['Super Admin']);
            $targetId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($targetId)) sendError('User target ID required.');

            $deletedUser = null;
            $newUsersList = [];
            foreach ($db['users'] as $u) {
                if ($u['id'] === $targetId) {
                    $deletedUser = $u;
                } else {
                    $newUsersList[] = $u;
                }
            }

            if (!$deletedUser) sendError('User not detected.', 404);

            $db['users'] = $newUsersList;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'User Completely Pruned', "Pruned user profile {$deletedUser['fullName']}");
            sendResponse(['success' => true]);
        }
        break;

    case 'courses':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            requireRoles(['Super Admin', 'Owner', 'Lecturer', 'Operations Manager']);
            $newCourseFields = isset($input['newCourse']) ? $input['newCourse'] : $input;

            $courseRecord = [
                "id" => "crs-" . round(microtime(true) * 1000),
                "title" => $newCourseFields['title'],
                "description" => isset($newCourseFields['description']) ? $newCourseFields['description'] : '',
                "category" => $newCourseFields['category'],
                "price" => (float)$newCourseFields['price'],
                "thumbnailUrl" => isset($newCourseFields['thumbnailUrl']) ? $newCourseFields['thumbnailUrl'] : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600',
                "zoomLink" => isset($newCourseFields['zoomLink']) ? $newCourseFields['zoomLink'] : '',
                "zoomSchedule" => isset($newCourseFields['zoomSchedule']) ? $newCourseFields['zoomSchedule'] : '',
                "rating" => 5.0,
                "lecturerId" => isset($newCourseFields['lecturerId']) ? $newCourseFields['lecturerId'] : $user['id'],
                "lecturerName" => isset($newCourseFields['lecturerName']) ? $newCourseFields['lecturerName'] : $user['fullName'],
                "publishedAt" => date('c'),
                "lessonsCount" => 0
            ];

            // set lecturer name properly if id matches a user
            foreach ($db['users'] as $usr) {
                if ($usr['id'] === $courseRecord['lecturerId']) {
                    $courseRecord['lecturerName'] = $usr['fullName'];
                    break;
                }
            }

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

            $db['courses'][$foundIndex] = array_merge($db['courses'][$foundIndex], $updatedFields);
            
            // set lecturer name properly if lecturerId changed
            if (isset($updatedFields['lecturerId'])) {
                foreach ($db['users'] as $usr) {
                    if ($usr['id'] === $updatedFields['lecturerId']) {
                        $db['courses'][$foundIndex]['lecturerName'] = $usr['fullName'];
                        break;
                    }
                }
            }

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

    case 'payments':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            // Student uploading receipt slip
            $studentId = isset($input['studentId']) ? $input['studentId'] : $user['id'];
            $courseId = isset($input['courseId']) ? $input['courseId'] : '';
            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;
            $paymentMethod = isset($input['paymentMethod']) ? $input['paymentMethod'] : '';
            $bankName = isset($input['bankName']) ? $input['bankName'] : '';
            $paymentType = isset($input['paymentType']) ? $input['paymentType'] : 'Full';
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
            // Finance Team verifying bank slips
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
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

                // Activate course enrollment for the student
                $studentId = $pay['studentId'];
                $courseId = $pay['courseId'];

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

                // Handle Marketer commissions if student was referred
                $studentUser = null;
                foreach ($db['users'] as $usr) {
                    if ($usr['id'] === $studentId) {
                        $studentUser = $usr;
                        break;
                    }
                }

                if ($studentUser && isset($studentUser['referredById']) && !empty($studentUser['referredById'])) {
                    $refId = $studentUser['referredById'];
                    $refUser = null;
                    foreach ($db['users'] as $usr) {
                        if ($usr['id'] === $refId) {
                            $refUser = $usr;
                            break;
                        }
                    }

                    if ($refUser) {
                        // calculate commission
                        $commPct = ($refUser['role'] === 'Marketing Team') 
                            ? (isset($db['settings']['commissionPercentageMarketer']) ? $db['settings']['commissionPercentageMarketer'] : 15) 
                            : (isset($db['settings']['commissionPercentageStudent']) ? $db['settings']['commissionPercentageStudent'] : 10);
                        
                        $commissionVal = round($pay['amount'] * ($commPct / 100));

                        // referral conversions log
                        $refRecordId = "ref-" . round(microtime(true) * 1000);
                        $db['referrals'][] = [
                            "id" => $refRecordId,
                            "referrerId" => $refUser['id'],
                            "referrerName" => $refUser['fullName'],
                            "refereeId" => $studentUser['id'],
                            "refereeName" => $studentUser['fullName'],
                            "referredAt" => date('c'),
                            "status" => "Matured",
                            "orderValue" => $pay['amount'],
                            "commissionEarned" => $commissionVal
                        ];

                        $db['commissions'][] = [
                            "id" => "comm-" . round(microtime(true) * 1000),
                            "referralId" => $refRecordId,
                            "userId" => $refUser['id'],
                            "userName" => $refUser['fullName'],
                            "userRole" => $refUser['role'],
                            "amount" => $commissionVal,
                            "status" => "Earned",
                            "createdAt" => date('c')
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
                    $db['payments'][$foundIndex]['status'] = 'Rejected';
                }

                appendAudit($user['id'], $user['fullName'], $user['role'], 'Payment Slip Rejected', "Rejected payment ID {$pay['id']}");
            }

            writeDB($db);
            sendResponse(['success' => true]);
        }
        break;

    case 'withdrawals':
        $user = requireAuth();
        $db = readDB();

        if ($method === 'POST') {
            // Payout Request
            $amount = isset($input['amount']) ? (float)$input['amount'] : 0.00;
            $bankName = isset($input['bankName']) ? trim($input['bankName']) : '';
            $accountNumber = isset($input['accountNumber']) ? trim($input['accountNumber']) : '';
            $accountHolder = isset($input['accountHolder']) ? trim($input['accountHolder']) : '';

            if ($amount < 1000) sendError('Minimum withdrawal request is Rs. 1,000.');
            if (empty($bankName) || empty($accountNumber) || empty($accountHolder)) {
                sendError('Please insert valid billing details.');
            }

            $record = [
                "id" => "wth-" . round(microtime(true) * 1000),
                "userId" => $user['id'],
                "userName" => $user['fullName'],
                "userEmail" => $user['email'],
                "amount" => $amount,
                "bankName" => $bankName,
                "accountNumber" => $accountNumber,
                "accountHolder" => $accountHolder,
                "status" => "Pending",
                "requestedAt" => date('c')
            ];

            $db['withdrawals'][] = $record;
            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], 'Withdrawal Request Filed', "Requested Rs. " . number_format($amount));
            sendResponse(['success' => true]);
        } elseif ($method === 'PUT') {
            // Finance Team Settle payouts
            requireRoles(['Super Admin', 'Owner', 'Operations Manager']);
            $wdId = isset($_GET['id']) ? $_GET['id'] : '';
            if (empty($wdId)) sendError('Withdrawal request ID required.');

            $status = isset($input['status']) ? $input['status'] : 'Approved';

            $foundIndex = -1;
            foreach ($db['withdrawals'] as $idx => $w) {
                if ($w['id'] === $wdId) {
                    $foundIndex = $idx;
                    break;
                }
            }

            if ($foundIndex === -1) sendError('Claim request not discovered.', 404);

            $db['withdrawals'][$foundIndex]['status'] = $status;
            $db['withdrawals'][$foundIndex]['processedAt'] = date('c');

            // If approved, update commissions to Paid
            if ($status === 'Approved') {
                $wdUserId = $db['withdrawals'][$foundIndex]['userId'];
                foreach ($db['commissions'] as $k => $com) {
                    if ($com['userId'] === $wdUserId && $com['status'] === 'Earned') {
                        $db['commissions'][$k]['status'] = 'Paid';
                    }
                }
            }

            writeDB($db);

            appendAudit($user['id'], $user['fullName'], $user['role'], "Payout $status", "Updated withdrawal ID $wdId status to $status");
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
                            "qrCodeContent" => "https://brillixacademy.com/verify/$uniqueCertId"
                        ];
                    }
                }
            }

            writeDB($db);
            sendResponse(['success' => true]);
        }
        break;

    case 'logs-clear':
        $user = requireRoles(['Super Admin', 'Owner']);
        $db = readDB();
        $db['logs'] = [];
        writeDB($db);
        appendAudit($user['id'], $user['fullName'], $user['role'], 'Audit Logs Purged', 'Logs database table state cleared.');
        sendResponse(['success' => true]);
        break;

    case 'system-reset':
        $user = requireRoles(['Super Admin', 'Owner']);
        $default = getDefaultDB();
        writeDB($default);
        appendAudit($user['id'], $user['fullName'], $user['role'], 'System State Reset', 'Restored default settings, seed records, and schemas.');
        sendResponse(['success' => true]);
        break;

    case 'system-export':
        $user = requireRoles(['Super Admin', 'Owner']);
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
