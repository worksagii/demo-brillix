<?php
/**
 * index.php - Main entry controller and template wrapper
 */

require_once __DIR__ . '/utils/rate_limit.php';
checkRateLimit(false);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/views/theme_styles.php';

$currentUser = getCurrentUser();

if ($currentUser && $currentUser['role'] === 'Student') {
    unset($_SESSION['user']);
    unset($_SESSION['impersonated_role']);
    session_destroy();
    header('Location: index.php');
    exit;
}

$db = readDB();
$settings = isset($db['settings']) ? $db['settings'] : null;

// Global Portal Block check
$globalBlock = !empty($settings['globalPortalBlock']);
if ($globalBlock && $currentUser && $currentUser['role'] !== 'Super Admin') {
    unset($_SESSION['user']);
    unset($_SESSION['impersonated_role']);
    session_destroy();
    header('Location: index.php?security_error=1');
    exit;
}

// User Suspended DB check
if ($currentUser) {
    $dbUsers = isset($db['users']) ? $db['users'] : [];
    $dbUser = null;
    foreach ($dbUsers as $u) {
        if ($u['id'] === $currentUser['id']) {
            $dbUser = $u;
            break;
        }
    }
    if ($dbUser) {
        $currentUser = $dbUser;
    }
    if ($dbUser && $dbUser['status'] === 'Suspended') {
        unset($_SESSION['user']);
        unset($_SESSION['impersonated_role']);
        session_destroy();
        header('Location: index.php?security_error=1');
        exit;
    }
}

// Emergency Technical Lock check
if ($currentUser && !empty($settings['emergencyTechnicalLock']) && $currentUser['role'] !== 'Super Admin') {
    $emergencyScope = isset($settings['emergencyLockScope']) ? $settings['emergencyLockScope'] : 'global';
    $emergencyRoles = isset($settings['emergencyLockedRoles']) ? $settings['emergencyLockedRoles'] : [];
    
    $shouldLock = false;
    if ($emergencyScope === 'global') {
        $shouldLock = true;
    } elseif ($emergencyScope === 'targeted' && in_array($currentUser['role'], $emergencyRoles)) {
        $shouldLock = true;
    }
    
    if ($shouldLock) {
        unset($_SESSION['user']);
        unset($_SESSION['impersonated_role']);
        session_destroy();
        header('Location: index.php?emergency_error=1');
        exit;
    }
}

// Hierarchical Maintenance lockout check
if ($currentUser && isMaintenanceBlocked($currentUser, $settings)) {
    require_once __DIR__ . '/views/maintenance.php';
    exit;
}

// If user is not logged in, render the login/register screen
if (!$currentUser) {
    require_once __DIR__ . '/views/auth.php';
    exit;
}

// Extract variables needed by dashboard sub-templates
$activeRole = getActiveRole();
$impersonatedRole = getImpersonatedRole();

// Determine if the current active session is Super Admin
$isSuperAdmin = ($activeRole === 'Super Admin');

if (!$isSuperAdmin) {
    // Collect all Super Admin user IDs from the raw user list
    $superAdminIds = [];
    $rawUsersListForFilter = isset($db['users']) ? $db['users'] : [];
    foreach ($rawUsersListForFilter as $u) {
        if (isset($u['role']) && $u['role'] === 'Super Admin') {
            $superAdminIds[$u['id']] = true;
        }
    }

    // Filter all collections in $db itself
    if (isset($db['users'])) {
        $db['users'] = array_values(array_filter($db['users'], function($u) {
            return isset($u['role']) && $u['role'] !== 'Super Admin';
        }));
    }

    if (isset($db['logs'])) {
        $db['logs'] = array_values(array_filter($db['logs'], function($log) {
            return isset($log['role']) && $log['role'] !== 'Super Admin';
        }));
    }

    if (isset($db['enrollments'])) {
        $db['enrollments'] = array_values(array_filter($db['enrollments'], function($e) use ($superAdminIds) {
            return !isset($superAdminIds[$e['studentId']]);
        }));
    }

    if (isset($db['payments'])) {
        $db['payments'] = array_values(array_filter($db['payments'], function($p) use ($superAdminIds) {
            return !isset($superAdminIds[$p['studentId']]);
        }));
    }

    if (isset($db['submissions'])) {
        $db['submissions'] = array_values(array_filter($db['submissions'], function($s) use ($superAdminIds) {
            return !isset($superAdminIds[$s['studentId']]);
        }));
    }

    if (isset($db['attendance'])) {
        $db['attendance'] = array_values(array_filter($db['attendance'], function($a) use ($superAdminIds) {
            return !isset($superAdminIds[$a['studentId']]);
        }));
    }

    if (isset($db['certificates'])) {
        $db['certificates'] = array_values(array_filter($db['certificates'], function($c) use ($superAdminIds) {
            return !isset($superAdminIds[$c['studentId']]);
        }));
    }

    if (isset($db['salaries'])) {
        $db['salaries'] = array_values(array_filter($db['salaries'], function($s) use ($superAdminIds) {
            return !isset($superAdminIds[$s['lecturerId']]);
        }));
    }

    if (isset($db['marketer_payouts'])) {
        $db['marketer_payouts'] = array_values(array_filter($db['marketer_payouts'], function($p) use ($superAdminIds) {
            return !isset($superAdminIds[$p['marketerId']]);
        }));
    }

    if (isset($db['withdrawal_requests'])) {
        $db['withdrawal_requests'] = array_values(array_filter($db['withdrawal_requests'], function($w) use ($superAdminIds) {
            return !isset($superAdminIds[$w['userId']]);
        }));
    }

    if (isset($db['service_purchases'])) {
        $db['service_purchases'] = array_values(array_filter($db['service_purchases'], function($p) use ($superAdminIds) {
            return !($p['buyerName'] === 'Super Admin Academy' || (isset($p['buyerId']) && isset($superAdminIds[$p['buyerId']])));
        }));
    }

    // Mask lecturer/registeredByName with Academy Name
    $academyDisplayName = isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP";
    
    if (isset($db['courses'])) {
        foreach ($db['courses'] as &$c) {
            if (isset($c['lecturerId']) && isset($superAdminIds[$c['lecturerId']])) {
                $c['lecturerName'] = $academyDisplayName;
            }
        }
        unset($c);
    }

    if (isset($db['users'])) {
        foreach ($db['users'] as &$u) {
            if (isset($u['registeredById']) && isset($superAdminIds[$u['registeredById']])) {
                $u['registeredByName'] = $academyDisplayName;
            }
        }
        unset($u);
    }
}

// Personal financial summary calculations for the logged-in user
$userTotalIncome = 0.00;
$userTotalWithdrawal = 0.00;
$userPendingRequestsSum = 0.00;

$salaries = isset($db['salaries']) ? $db['salaries'] : [];
$marketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];
$withdrawalRequests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];

foreach ($salaries as $sal) {
    if (isset($sal['lecturerId']) && $sal['lecturerId'] === $currentUser['id']) {
        $userTotalIncome += (float)$sal['amount'];
        if ($sal['status'] === 'Paid') {
            $userTotalWithdrawal += (float)$sal['amount'];
        }
    }
}

foreach ($marketerPayouts as $pay) {
    if (isset($pay['marketerId']) && $pay['marketerId'] === $currentUser['id']) {
        $userTotalIncome += (float)$pay['amount'];
        if ($pay['status'] === 'Paid') {
            $userTotalWithdrawal += (float)$pay['amount'];
        }
    }
}

foreach ($withdrawalRequests as $wreq) {
    if (isset($wreq['userId']) && $wreq['userId'] === $currentUser['id'] && $wreq['status'] === 'Pending') {
        $userPendingRequestsSum += (float)$wreq['amount'];
    }
}

$userAvailableBalance = $userTotalIncome - $userTotalWithdrawal - $userPendingRequestsSum;
if (isset($currentUser['walletBalance'])) {
    $userAvailableBalance += (float)$currentUser['walletBalance'];
}

// Fetch required lists
$users = isset($db['users']) ? $db['users'] : [];

// Calculate next student username (CRN) — globally unique across ALL users.
// Mirrors the api.php generation logic exactly to prevent preview/assign desync.
// Scans: CRN usernames, MRN usernames (promoted students), and the immutable crnId field.
$usedCrnNums = [];
foreach ($users as $u) {
    if (isset($u['status']) && $u['status'] === 'Rejected') {
        continue;
    }
    if (isset($u['username']) && preg_match('/^(?:CRN|MRN)\s*(\d+)$/i', trim($u['username']), $m)) {
        $usedCrnNums[] = (int)$m[1];
    }
    if (isset($u['crnId']) && preg_match('/^(\d+)$/', trim((string)$u['crnId']), $m)) {
        $usedCrnNums[] = (int)$m[1];
    }
}
$nextCandidateNum = 110;
while (in_array($nextCandidateNum, $usedCrnNums)) {
    $nextCandidateNum++;
}
$nextStudentUsername = 'CRN ' . $nextCandidateNum;

$courses = isset($db['courses']) ? $db['courses'] : [];
$lessons = isset($db['lessons']) ? $db['lessons'] : [];
$resources = isset($db['resources']) ? $db['resources'] : [];
$enrollments = isset($db['enrollments']) ? $db['enrollments'] : [];
$payments = isset($db['payments']) ? $db['payments'] : [];
$tickets = isset($db['tickets']) ? $db['tickets'] : [];
$announcements = isset($db['announcements']) ? $db['announcements'] : [];
$assignments = isset($db['assignments']) ? $db['assignments'] : [];
$submissions = isset($db['submissions']) ? $db['submissions'] : [];
$auditLogs = isset($db['logs']) ? $db['logs'] : [];
$quizzes = isset($db['quizzes']) ? $db['quizzes'] : [];
$crmLeads = isset($db['crmLeads']) ? $db['crmLeads'] : [];
$attendance = isset($db['attendance']) ? $db['attendance'] : [];
$certificates = isset($db['certificates']) ? $db['certificates'] : [];
$marketingStrategies = isset($db['marketingStrategies']) ? $db['marketingStrategies'] : [];
$marketingTasks = isset($db['marketingTasks']) ? $db['marketingTasks'] : [];
$brandGuidelines = isset($db['brandGuidelines']) ? $db['brandGuidelines'] : [];
$campaignPerformances = isset($db['campaignPerformances']) ? $db['campaignPerformances'] : [];
$services = isset($db['services']) ? $db['services'] : [];
$servicePurchases = isset($db['service_purchases']) ? $db['service_purchases'] : [];
?>
<!doctype html>
<html lang="en" class="max-w-full overflow-x-hidden">
<head>
    <script>
        window.onerror = function(message, source, lineno, colno, error) {
            fetch('api.php?action=log-js-error', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    message: message,
                    source: source,
                    lineno: lineno,
                    colno: colno,
                    error: error ? error.stack : ''
                })
            }).catch(err => console.error("JS Logger failed", err));
        };
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?> - ERP Management Suite</title>
    
    <!-- PWA Manifest & Mobile Styling Meta Tags -->
    <link rel="manifest" href="manifest.json?v=2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Academy ERP">
    <link rel="apple-touch-icon" href="assets/logo.png">
    
    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(reg => console.log('Service Worker registered successfully', reg.scope))
                    .catch(err => console.error('Service Worker registration failed', err));
            });
        }
    </script>

    <!-- Tailwind CSS Local -->
    <script src="assets/js/tailwind.js"></script>
    <!-- Lucide Icons Local -->
    <script src="assets/js/lucide.js"></script>
    <!-- Chart.js Local -->
    <script src="assets/js/chart.js"></script>
    
    <!-- Render Dynamic White-label styling overrides -->
    <?php renderThemeStyles($settings); ?>

    <style>
        /* Custom Keyframe Animations for status modals */
        @keyframes pop-in {
            0% { transform: scale(0.6); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes draw-path {
            0% { stroke-dashoffset: 48; }
            100% { stroke-dashoffset: 0; }
        }
        .animate-pop-in {
            animation: pop-in 0.45s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        .animate-draw-path {
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            animation: draw-path 0.5s cubic-bezier(0.4, 0, 0.2, 1) 0.15s forwards;
        }

        /* High-fidelity print overrides */
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            header,
            footer,
            nav,
            aside,
            .print\:hidden,
            .tab-btn,
            [class*="print:hidden"] {
                display: none !important;
            }
            main, .flex-1 {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                display: block !important;
            }
            .bg-slate-950, .bg-slate-900, .bg-slate-900\/60, .glass-panel {
                background: #ffffff !important;
                color: #000000 !important;
                border-color: #cbd5e1 !important;
                box-shadow: none !important;
            }
            .text-white, .text-slate-100, .text-slate-200, .text-slate-300, .text-slate-400 {
                color: #000000 !important;
            }
            .text-slate-500 {
                color: #64748b !important;
            }
            .border-slate-800, .border-slate-850 {
                border-color: #cbd5e1 !important;
            }
            #pnl-report-sheet {
                border: 1px solid #cbd5e1 !important;
                padding: 1.5rem !important;
                background: #ffffff !important;
                color: #000000 !important;
                width: 100% !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-radius: 0.5rem !important;
            }
        }
    </style>
    
    <script>
        window.nextStudentUsername = <?= json_encode($nextStudentUsername) ?>;
    </script>
</head>
<body class="min-h-screen text-slate-100 flex flex-col max-w-full overflow-x-hidden">

    <!-- Impersonation Floating Status Notification Strip -->
    <?php if ($impersonatedRole): ?>
        <div class="bg-amber-500 text-slate-950 px-4 py-2 text-xs font-mono font-bold flex items-center justify-between shadow-lg sticky top-0 z-50 print:hidden">
            <span class="inline-flex items-center gap-1.5 animate-pulse">
                <i data-lucide="shield-alert" class="w-4 h-4"></i>
                <?php if (isset($_SESSION['impersonated_user_id'])): ?>
                    ANONYMOUS VIEWING: Acting as [<?= htmlspecialchars($currentUser['fullName']) ?>] (<?= htmlspecialchars($impersonatedRole) ?>) • All dashboard actions are completely untraced (unrecorded).
                <?php else: ?>
                    MASTER IMPERSONATION SEQUENCE IN PROGRESS: Viewing system portals as [<?= htmlspecialchars($impersonatedRole) ?>] • Action records save to admin audits.
                <?php endif; ?>
            </span>
            <button 
                onclick="exitImpersonation()" 
                class="px-3 py-1 bg-slate-950 hover:bg-slate-900 border border-slate-800 text-white font-sans font-bold text-[10px] rounded"
            >
                Exit Impersonation
            </button>
        </div>
    <?php endif; ?>

    <!-- Core Frame Header -->
    <header class="bg-slate-950 border-b border-slate-800 shrink-0 w-full print:hidden">
        <div class="w-full flex flex-col md:flex-row md:items-stretch min-h-0">
            <!-- Left Branding Area: aligns with sidebar -->
            <div class="w-full md:w-64 p-4 md:px-6 flex items-center gap-3 shrink-0 md:border-r border-slate-800">
                <?php if (isset($settings['academyLogo']) && (strpos($settings['academyLogo'], 'http') === 0 || strpos($settings['academyLogo'], '/') === 0 || strpos($settings['academyLogo'], 'data:') === 0 || strpos($settings['academyLogo'], 'uploads/') === 0)): ?>
                    <div class="relative w-8 h-8 shrink-0 group">
                        <img id="header-logo-img" src="<?= htmlspecialchars($settings['academyLogo']) ?>" alt="Academy Logo" class="w-8 h-8 object-contain rounded bg-slate-950/20 border border-slate-800" referrerPolicy="no-referrer" />
                        <?php if (in_array($currentUser['role'], ['Super Admin', 'Owner', 'Operations Manager'])): ?>
                            <div onclick="triggerAcademyLogoUpload()" class="absolute inset-0 bg-black/60 rounded flex items-center justify-center opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity duration-200" title="Upload Academy Logo">
                                <i data-lucide="camera" class="w-4 h-4 text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="relative w-8 h-8 shrink-0 flex items-center justify-center group">
                        <i id="header-logo-icon" data-lucide="graduation-cap" class="text-[var(--primary-brand)] w-8 h-8"></i>
                        <?php if (in_array($currentUser['role'], ['Super Admin', 'Owner', 'Operations Manager'])): ?>
                            <div onclick="triggerAcademyLogoUpload()" class="absolute inset-0 bg-black/60 rounded flex items-center justify-center opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity duration-200" title="Upload Academy Logo">
                                <i data-lucide="camera" class="w-4 h-4 text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (in_array($currentUser['role'], ['Super Admin', 'Owner', 'Operations Manager'])): ?>
                    <input type="file" id="academy-logo-file-input" accept="image/*" class="hidden" onchange="handleAcademyLogoUpload(event)" />
                    <input type="file" id="course-thumbnail-file-input" accept="image/*" class="hidden" onchange="handleCourseThumbnailUpload(event)" />
                <?php endif; ?>

                <div>
                    <h1 class="text-xl font-bold tracking-tight text-white"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?></h1>
                    <p class="text-[10px] font-mono text-slate-400">• ERP management suite</p>
                </div>
            </div>

            <!-- Right Actions Area: aligns with Main Content Panel content wrapper -->
            <div class="flex-1 w-full flex items-center">
                <div class="w-full px-4 md:px-8 py-3 flex flex-row items-center justify-start gap-4">
                    <div class="flex items-center gap-4 font-mono text-xs text-slate-400 shrink-0">
                        <button 
                            onclick="window.location.reload();"
                            class="flex items-center gap-1.5 px-2.5 py-1 bg-slate-900 hover:bg-slate-800 border border-slate-800 rounded-lg text-slate-300 transition shrink-0 whitespace-nowrap"
                            title="Synchronize Database Tables"
                        >
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-blue-400"></i>
                            <span>Sync Database</span>
                        </button>

                        <div class="flex items-center gap-3 font-sans shrink-0">
                            <!-- User Avatar -->
                            <div class="relative w-8 h-8 shrink-0">
                                <?php if (!empty($currentUser['profileImage']) && (strpos($currentUser['profileImage'], 'http') === 0 || strpos($currentUser['profileImage'], '/') === 0 || strpos($currentUser['profileImage'], 'data:') === 0 || strpos($currentUser['profileImage'], 'uploads/') === 0)): ?>
                                    <img src="<?= htmlspecialchars($currentUser['profileImage']) ?>" alt="Profile Picture" class="w-8 h-8 object-cover rounded-full bg-slate-950/20 border border-slate-800 cursor-pointer hover:border-blue-500 transition duration-200" onclick="openProfileSettingsModal()" title="Profile Settings" />
                                <?php else: ?>
                                    <div onclick="openProfileSettingsModal()" class="w-8 h-8 rounded-full bg-blue-600/20 hover:bg-blue-650/30 text-blue-400 flex items-center justify-center border border-slate-800 cursor-pointer text-xs font-black font-sans transition duration-200" title="Profile Settings">
                                        <?= strtoupper(substr($currentUser['fullName'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </div>



                            <a 
                                href="api.php?action=logout"
                                class="p-2 bg-slate-900 hover:text-rose-400 rounded-lg text-slate-400 transition shrink-0"
                                title="Disconnect Session"
                            >
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- RENDER BODY PANE -->
    <main class="flex-1 flex flex-col min-h-0">
        <?php
        // Filter announcements for the active user
        $matchingAnnouncements = [];
        foreach ($announcements as $ann) {
            if (isset($ann['type']) && $ann['type'] === 'Announcement') {
                $target = isset($ann['targetRole']) ? $ann['targetRole'] : 'All';
                if ($target === 'All' || $target === $activeRole) {
                    $matchingAnnouncements[] = $ann;
                }
            }
        }

        if (!empty($matchingAnnouncements)):
        ?>
        <div class="px-4 md:px-8 pt-6 space-y-3 shrink-0" id="announcements-container">
            <?php foreach ($matchingAnnouncements as $ann): 
                $annId = htmlspecialchars($ann['id']);
            ?>
                <div id="announcement-banner-<?= $annId ?>" class="relative overflow-hidden p-4 rounded-xl border border-blue-500/20 bg-slate-900/40 backdrop-blur-md glass-panel flex items-start gap-3 shadow-md shadow-blue-500/5 animate-pop-in">
                    <!-- Left Glow Indicator -->
                    <div class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-blue-500 to-indigo-600"></div>
                    
                    <div class="w-8 h-8 rounded-full bg-blue-500/10 flex items-center justify-center text-blue-400 shrink-0 mt-0.5">
                        <i data-lucide="megaphone" class="w-4 h-4"></i>
                    </div>
                    
                    <div class="flex-1 min-w-0 pr-8">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-sm text-slate-100"><?= htmlspecialchars($ann['title']) ?></span>
                            <span class="text-[9px] font-mono px-2 py-0.5 bg-blue-500/10 text-blue-400 rounded-full">Announcement</span>
                        </div>
                        <p class="text-xs text-slate-300 mt-1 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($ann['content']) ?></p>
                        <div class="flex items-center gap-1 text-[10px] text-slate-500 mt-2 font-mono">
                            <span>Dispatched by: <?= htmlspecialchars($ann['senderName']) ?></span>
                            <span>&bull;</span>
                            <span><?= date('M d, Y H:i', strtotime($ann['sentAt'])) ?></span>
                        </div>
                    </div>
                    
                    <!-- Dismiss Button -->
                    <button onclick="dismissAnnouncement('<?= $annId ?>')" class="absolute top-4 right-4 text-slate-500 hover:text-slate-200 transition-colors cursor-pointer" title="Dismiss Announcement">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dismissed = JSON.parse(localStorage.getItem('dismissed_announcements') || '[]');
                dismissed.forEach(id => {
                    const el = document.getElementById('announcement-banner-' + id);
                    if (el) el.remove();
                });
                // Clean up container if all were dismissed
                const container = document.getElementById('announcements-container');
                if (container && container.querySelectorAll('[id^="announcement-banner-"]').length === 0) {
                    container.remove();
                }
                if (window.lucide) {
                    lucide.createIcons();
                }
            });

            function dismissAnnouncement(id) {
                let dismissed = JSON.parse(localStorage.getItem('dismissed_announcements') || '[]');
                if (!dismissed.includes(id)) {
                    dismissed.push(id);
                    localStorage.setItem('dismissed_announcements', JSON.stringify(dismissed));
                }
                const el = document.getElementById('announcement-banner-' + id);
                if (el) {
                    el.classList.add('transition-all', 'duration-300', 'opacity-0', 'scale-95');
                    setTimeout(() => {
                        el.remove();
                        const container = document.getElementById('announcements-container');
                        if (container && container.querySelectorAll('[id^="announcement-banner-"]').length === 0) {
                            container.remove();
                        }
                    }, 300);
                }
            }
        </script>
        <?php endif; ?>

        <?php
        // Render Dashboard depending on the Active impersonated/original role
        switch ($activeRole) {
            case 'Student':
                echo "<div class='p-12 text-center text-rose-400 font-bold'>Error: Student portal has been deactivated.</div>";
                break;
            case 'Lecturer':
                require_once __DIR__ . '/views/lecturer.php';
                break;
            case 'Marketers':
                require_once __DIR__ . '/views/marketing.php';
                break;
            case 'Marketing Manager':
                require_once __DIR__ . '/views/marketing_manager.php';
                break;
            case 'Operations Manager':
                require_once __DIR__ . '/views/ops.php';
                break;
            case 'Accountant Manager':
                require_once __DIR__ . '/views/finance.php';
                break;
            case 'Super Admin':
            case 'Owner':
                require_once __DIR__ . '/views/admin.php';
                break;
            default:
                echo "<div class='p-12 text-center text-rose-400'>Error: Role portal not supported.</div>";
        }
        ?>
    </main>

    <script>
        // Global Premium Glassmorphic Status Alert Modal system
        window.statusAlertConfirmCallback = null;

        window.closeStatusAlert = function() {
            const modal = document.getElementById('status-alert-modal');
            const card = document.getElementById('status-alert-card');
            if (!modal || !card) return;

            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            card.classList.add('scale-90', 'translate-y-4');
            card.classList.remove('scale-100', 'translate-y-0');

            setTimeout(() => {
                modal.classList.add('hidden');
                if (window.statusAlertConfirmCallback) {
                    const cb = window.statusAlertConfirmCallback;
                    window.statusAlertConfirmCallback = null;
                    cb();
                }
            }, 300);
        };

        window.showStatusAlert = function(message, type = 'success', onConfirm = null) {
            const modal = document.getElementById('status-alert-modal');
            const card = document.getElementById('status-alert-card');
            const iconContainer = document.getElementById('status-alert-icon-container');
            const titleEl = document.getElementById('status-alert-title');
            const msgEl = document.getElementById('status-alert-message');
            const btn = document.getElementById('status-alert-btn');
            
            if (!modal || !card || !iconContainer || !titleEl || !msgEl || !btn) {
                // Fallback to standard alert if DOM is not ready
                alert(message);
                if (onConfirm) onConfirm();
                return;
            }

            window.statusAlertConfirmCallback = onConfirm;
            
            // Clean up old SVG elements
            iconContainer.innerHTML = '';
            
            const isSuccess = (type === 'success' || type === 'completed');
            
            if (isSuccess) {
                titleEl.innerText = 'completed';
                iconContainer.className = 'w-16 h-16 rounded-full bg-emerald-500 flex items-center justify-center mb-4 shadow-lg shadow-emerald-500/20 animate-pop-in';
                iconContainer.innerHTML = `
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                        <path class="animate-draw-path" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                `;
                btn.innerText = 'OK';
                btn.className = 'px-12 py-2.5 bg-cyan-700/25 hover:bg-cyan-700/40 text-cyan-200 border border-cyan-500/20 font-bold rounded-full uppercase tracking-wider text-[11px] transition-all duration-300 shadow-md backdrop-blur-md cursor-pointer';
            } else if (type === 'reject') {
                titleEl.innerText = 'Rejected';
                iconContainer.className = 'w-16 h-16 rounded-full bg-red-650 flex items-center justify-center mb-4 shadow-lg shadow-red-600/20 animate-pop-in';
                iconContainer.innerHTML = `
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                        <path class="animate-draw-path" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                `;
                btn.innerText = 'OK';
                btn.className = 'px-12 py-2.5 bg-cyan-700/25 hover:bg-cyan-700/40 text-cyan-200 border border-cyan-500/20 font-bold rounded-full uppercase tracking-wider text-[11px] transition-all duration-300 shadow-md backdrop-blur-md cursor-pointer';
            } else {
                titleEl.innerText = 'Failed';
                iconContainer.className = 'w-16 h-16 rounded-full bg-red-600 flex items-center justify-center mb-4 shadow-lg shadow-red-600/20 animate-pop-in';
                iconContainer.innerHTML = `
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                        <path class="animate-draw-path" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                `;
                btn.innerText = 'Try again';
                btn.className = 'px-12 py-2.5 bg-cyan-700/25 hover:bg-cyan-700/40 text-cyan-200 border border-cyan-500/20 font-bold rounded-full uppercase tracking-wider text-[11px] transition-all duration-300 shadow-md backdrop-blur-md cursor-pointer';
            }
            
            msgEl.innerText = message;
            
            // Show modal
            modal.classList.remove('hidden');
            // Flush style/repaint
            modal.offsetHeight;
            
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            card.classList.remove('scale-90', 'translate-y-4');
            card.classList.add('scale-100', 'translate-y-0');
        };

        // Initiate all Lucide Icons on the page
        lucide.createIcons();

        function exitImpersonation() {
            fetch('api.php?action=impersonate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ role: null })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        }

        <?php if (in_array($currentUser['role'], ['Super Admin', 'Owner', 'Operations Manager'])): ?>
        let currentEditingCourseId = null;

        function triggerAcademyLogoUpload() {
            const input = document.getElementById('academy-logo-file-input');
            if (input) input.click();
        }

        function handleAcademyLogoUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const base64 = e.target.result;
                fetch('api.php?action=upload', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: file.name, base64: base64 })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        fetch('api.php?action=settings', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ academyLogo: data.url })
                        })
                        .then(res => res.json())
                        .then(settingsData => {
                            if (settingsData.success) {
                                showStatusAlert('Academy logo updated successfully!', 'success', () => {
                                    window.location.reload();
                                });
                            } else {
                                showStatusAlert('Saving settings failed: ' + (settingsData.error || 'Unknown error'), 'error');
                            }
                        });
                    } else {
                        showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showStatusAlert('An error occurred during logo upload.', 'error');
                });
            };
            reader.readAsDataURL(file);
        }

        function triggerCourseThumbnailUpload(courseId) {
            currentEditingCourseId = courseId;
            const input = document.getElementById('course-thumbnail-file-input');
            if (input) input.click();
        }

        function handleCourseThumbnailUpload(event) {
            const file = event.target.files[0];
            if (!file || !currentEditingCourseId) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const base64 = e.target.result;
                fetch('api.php?action=upload', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: file.name, base64: base64 })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        fetch('api.php?action=courses&id=' + currentEditingCourseId, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ thumbnailUrl: data.url })
                        })
                        .then(res => res.json())
                        .then(courseData => {
                            if (courseData.id) {
                                showStatusAlert('Course thumbnail updated successfully!', 'success', () => {
                                    window.location.reload();
                                });
                            } else {
                                showStatusAlert('Saving course thumbnail failed: ' + (courseData.error || 'Unknown error'), 'error');
                            }
                        });
                    } else {
                        showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showStatusAlert('An error occurred during course thumbnail upload.', 'error');
                });
            };
            reader.readAsDataURL(file);
        }
        <?php endif; ?>
    </script>

    <!-- PROFILE SETTINGS MODAL -->
    <div id="profile-settings-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel flex flex-col max-h-[85vh] text-slate-100 font-sans shadow-2xl relative">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                <div class="flex items-center gap-2">
                    <i data-lucide="user-cog" class="w-5 h-5 text-blue-400"></i>
                    <h3 class="font-bold text-base text-white">Profile Settings</h3>
                </div>
                <button onclick="closeProfileSettingsModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1 select-text">
                <!-- Profile Image Upload Area -->
                <div class="flex flex-col items-center justify-center p-4 bg-slate-900/50 border border-slate-800 rounded-lg">
                    <div class="relative w-24 h-24 group rounded-full overflow-hidden border-2 border-slate-800 mb-3">
                        <img id="profile-modal-img" 
                             src="<?= htmlspecialchars(!empty($currentUser['profileImage']) ? $currentUser['profileImage'] : '') ?>" 
                             class="w-full h-full object-cover <?= empty($currentUser['profileImage']) ? 'hidden' : '' ?>" />
                        <div id="profile-modal-placeholder" class="w-full h-full bg-slate-800 flex items-center justify-center text-slate-400 font-bold text-3xl <?= !empty($currentUser['profileImage']) ? 'hidden' : '' ?>">
                            <?= strtoupper(substr($currentUser['fullName'], 0, 1)) ?>
                        </div>
                        <div onclick="triggerProfileImageUpload()" class="absolute inset-0 bg-black/60 flex items-center justify-center opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity duration-200" title="Upload Profile Picture">
                            <i data-lucide="camera" class="w-6 h-6 text-white"></i>
                        </div>
                    </div>
                    <input type="file" id="profile-image-file-input" accept="image/*" class="hidden" onchange="handleProfileImageSelect(event)" />
                    <button type="button" onclick="triggerProfileImageUpload()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-750 text-slate-200 border border-slate-700 rounded text-[11px] font-semibold transition flex items-center gap-1.5">
                        <i data-lucide="upload" class="w-3.5 h-3.5 text-blue-400"></i>
                        <span>Upload New Image</span>
                    </button>
                    <span id="profile-upload-status" class="text-[10px] text-slate-500 mt-1.5 italic">Click to upload your profile avatar image</span>
                </div>

                <!-- User Information -->
                <div class="space-y-3">
                    <div>
                        <label class="text-slate-400 block mb-1">Full Name</label>
                        <input type="text" id="profile-fullname" value="<?= htmlspecialchars($currentUser['fullName']) ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-medium" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Email Address</label>
                        <input type="email" id="profile-email" value="<?= htmlspecialchars($currentUser['email']) ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-400 font-mono" readonly disabled />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Username</label>
                        <input type="text" id="profile-username" value="<?= htmlspecialchars(isset($currentUser['username']) ? $currentUser['username'] : '-') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-400 font-mono" readonly disabled />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Account Role</label>
                        <input type="text" value="<?= htmlspecialchars($currentUser['role']) ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-450 font-mono" readonly disabled />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">New Passkey (Leave blank to keep unchanged)</label>
                        <div class="relative flex items-center">
                            <input type="password" id="profile-password" placeholder="••••••••" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 pr-10 text-white font-mono" />
                            <button type="button" onclick="togglePasswordVisibility('profile-password', this)" class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bank Details Section -->
                <?php if ($currentUser['role'] !== 'Super Admin'): ?>
                <?php 
                $hasBankDetails = !empty($currentUser['bankAccountNumber']);
                $bankDetailsUnlocked = isset($currentUser['bankDetailsUnlocked']) && $currentUser['bankDetailsUnlocked'] === true;
                $lockBankDetails = $hasBankDetails && !$bankDetailsUnlocked;
                ?>
                <div class="pt-4 border-t border-slate-800/60 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans">
                            <i data-lucide="wallet" class="w-4 h-4 text-emerald-400"></i>
                            <span>Disbursement Bank Details</span>
                        </h4>
                        <?php if ($hasBankDetails): ?>
                            <?php if ($lockBankDetails): ?>
                                <span class="px-2 py-0.5 bg-emerald-500/15 border border-emerald-500/20 text-emerald-450 text-[9px] rounded font-mono flex items-center gap-1">
                                    <i data-lucide="shield-check" class="w-3 h-3"></i> Locked
                                </span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 bg-blue-500/15 border border-blue-500/20 text-blue-400 text-[9px] rounded font-mono flex items-center gap-1">
                                    <i data-lucide="edit-3" class="w-3 h-3"></i> Unlocked
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="px-2 py-0.5 bg-amber-500/15 border border-amber-500/20 text-amber-400 text-[9px] rounded font-mono">
                                Set Once Only
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($hasBankDetails): ?>
                        <?php if ($lockBankDetails): ?>
                            <p class="text-[10px] text-slate-500">🔒 Bank details are locked. To request updates, please contact the Owner, Operations Manager, or Accountant Manager.</p>
                        <?php else: ?>
                            <p class="text-[10px] text-blue-400 font-sans">✏️ Bank details are temporarily unlocked. Please update and save.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-[10px] text-amber-400 font-medium">⚠️ Please enter your correct bank details. They can only be set ONCE and cannot be edited or removed afterwards.</p>
                    <?php endif; ?>

                    <div class="space-y-3 bg-slate-900/30 p-3 border border-slate-800/40 rounded-lg font-sans">
                        <div>
                            <label class="text-slate-400 block mb-1">Bank Name</label>
                            <input type="text" id="profile-bankname" 
                                   value="<?= htmlspecialchars(isset($currentUser['bankName']) ? $currentUser['bankName'] : '') ?>" 
                                   class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white <?= $lockBankDetails ? 'text-slate-400 border-slate-850' : '' ?>"
                                   placeholder="e.g. Commercial Bank of Ceylon"
                                   <?= $lockBankDetails ? 'readonly disabled' : '' ?> />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Bank Branch</label>
                            <input type="text" id="profile-bankbranch" 
                                   value="<?= htmlspecialchars(isset($currentUser['bankBranch']) ? $currentUser['bankBranch'] : '') ?>" 
                                   class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white <?= $lockBankDetails ? 'text-slate-400 border-slate-850' : '' ?>"
                                   placeholder="e.g. Colombo Fort"
                                   <?= $lockBankDetails ? 'readonly disabled' : '' ?> />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Bank Account Number</label>
                            <input type="text" id="profile-bankaccountnumber" 
                                   value="<?= htmlspecialchars(isset($currentUser['bankAccountNumber']) ? $currentUser['bankAccountNumber'] : '') ?>" 
                                   class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white <?= $lockBankDetails ? 'text-slate-400 border-slate-850' : '' ?>"
                                   placeholder="e.g. 100299837102"
                                   <?= $lockBankDetails ? 'readonly disabled' : '' ?> />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Bank Account Holder Name</label>
                            <input type="text" id="profile-bankaccountholder" 
                                   value="<?= htmlspecialchars(isset($currentUser['bankAccountHolder']) ? $currentUser['bankAccountHolder'] : '') ?>" 
                                   class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white <?= $lockBankDetails ? 'text-slate-400 border-slate-850' : '' ?>"
                                   placeholder="e.g. Kanishka Bandara"
                                   <?= $lockBankDetails ? 'readonly disabled' : '' ?> />
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-800 flex gap-2 justify-end shrink-0">
                <button onclick="closeProfileSettingsModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-450 rounded hover:text-white transition">Cancel</button>
                <button onclick="handleSaveProfile()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-500 transition font-bold">Save Profile</button>
            </div>
        </div>
    </div>

    <script>
        function openProfileSettingsModal() {
            document.getElementById('profile-settings-modal').classList.remove('hidden');
        }

        function closeProfileSettingsModal() {
            document.getElementById('profile-settings-modal').classList.add('hidden');
            const pwdInput = document.getElementById('profile-password');
            if (pwdInput) pwdInput.value = "";
        }

        function triggerProfileImageUpload() {
            const input = document.getElementById('profile-image-file-input');
            if (input) input.click();
        }

        function handleProfileImageSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            const status = document.getElementById('profile-upload-status');
            if (status) {
                status.innerText = "Reading image file...";
                status.className = "text-[10px] text-blue-400 mt-1.5 italic animate-pulse";
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const base64 = e.target.result;
                if (status) {
                    status.innerText = "Uploading to server...";
                }
                fetch('api.php?action=upload', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: file.name, base64: base64 })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const imgEl = document.getElementById('profile-modal-img');
                        const placeholderEl = document.getElementById('profile-modal-placeholder');
                        if (imgEl) {
                            imgEl.src = data.url;
                            imgEl.classList.remove('hidden');
                        }
                        if (placeholderEl) {
                            placeholderEl.classList.add('hidden');
                        }
                        if (status) {
                            status.innerText = "Uploaded successfully!";
                            status.className = "text-[10px] text-emerald-400 mt-1.5 font-bold";
                        }
                    } else {
                        if (status) {
                            status.innerText = "Upload failed: " + (data.error || 'Unknown error');
                            status.className = "text-[10px] text-rose-400 mt-1.5 font-bold";
                        }
                    }
                })
                .catch(err => {
                    console.error(err);
                    if (status) {
                        status.innerText = "Connection error. Upload aborted.";
                        status.className = "text-[10px] text-rose-400 mt-1.5 font-bold";
                    }
                });
            };
            reader.readAsDataURL(file);
        }

        function handleSaveProfile() {
            const userId = <?= json_encode($currentUser['id']) ?>;
            const fullName = document.getElementById('profile-fullname').value;
            const password = document.getElementById('profile-password').value;
            const imgEl = document.getElementById('profile-modal-img');
            const profileImage = imgEl ? imgEl.src : "";
            
            const updatedFields = { fullName };
            
            if (password && password.trim() !== '') {
                updatedFields.password = password;
            }
            
            // Resolve path for profile image
            if (profileImage && (profileImage.indexOf('uploads/') !== -1 || profileImage.indexOf('data:') === 0 || profileImage.indexOf('http') === 0)) {
                let cleanImgUrl = profileImage;
                const uploadIdx = profileImage.indexOf('uploads/');
                if (uploadIdx !== -1) {
                    cleanImgUrl = profileImage.substring(uploadIdx);
                }
                updatedFields.profileImage = cleanImgUrl;
            }
            
            const bankNameEl = document.getElementById('profile-bankname');
            if (bankNameEl && !bankNameEl.disabled) {
                const bankName = bankNameEl.value;
                const bankBranch = document.getElementById('profile-bankbranch').value;
                const bankAccountNumber = document.getElementById('profile-bankaccountnumber').value;
                const bankAccountHolder = document.getElementById('profile-bankaccountholder').value;
                
                if (bankAccountNumber && bankAccountNumber.trim() !== '') {
                    updatedFields.bankName = bankName;
                    updatedFields.bankBranch = bankBranch;
                    updatedFields.bankAccountNumber = bankAccountNumber;
                    updatedFields.bankAccountHolder = bankAccountHolder;
                    updatedFields.bankDetailsUnlocked = false; // Lock details again once saved successfully
                }
            }

            fetch('api.php?action=users&id=' + userId, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ updatedFields })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    showStatusAlert('Profile update failed: ' + data.error, 'error');
                } else {
                    showStatusAlert('Profile settings saved successfully!', 'success', () => {
                        window.location.reload();
                    });
                }
            })
            .catch(err => {
                console.error(err);
                showStatusAlert('Connection error. Could not update profile.', 'error');
            });
        }
        
        // Withdrawal requests JavaScript handlers
        function openWithdrawalRequestModal() {
            document.getElementById('withdrawal-request-modal').classList.remove('hidden');
            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function closeWithdrawalRequestModal() {
            document.getElementById('withdrawal-request-modal').classList.add('hidden');
        }

        function submitWithdrawalRequest(e) {
            e.preventDefault();
            const amount = parseFloat(document.getElementById('wreq-amount').value);
            if (isNaN(amount) || amount <= 0) {
                showStatusAlert('Please enter a valid positive withdrawal amount.', 'error');
                return;
            }

            fetch('api.php?action=withdrawal-requests', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ amount })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    showStatusAlert('Withdrawal request failed: ' + data.error, 'error');
                } else {
                    showStatusAlert('Withdrawal request submitted successfully for approval!', 'success', () => {
                        window.location.reload();
                    });
                }
            })
            .catch(err => {
                console.error(err);
                showStatusAlert('An error occurred while submitting your withdrawal request.', 'error');
            });
        }

        function openWithdrawalHistoryModal() {
            document.getElementById('withdrawal-history-modal').classList.remove('hidden');
            
            fetch('api.php?action=withdrawal-requests')
                .then(res => res.json())
                .then(wreqs => {
                    const tbody = document.getElementById('wreq-history-table-body');
                    if (!tbody) return;
                    tbody.innerHTML = '';

                    const transactionsList = [];

                    const paidSalaries = window.userPaidSalaries || [];
                    const paidPayouts = window.userPaidPayouts || [];

                    paidSalaries.forEach(s => {
                        transactionsList.push({
                            date: s.paidAt || s.createdAt || '',
                            description: `Lecturer Commission: ${s.courseTitle} (Student: ${s.studentName})`,
                            status: 'Paid',
                            amount: parseFloat(s.amount)
                        });
                    });

                    paidPayouts.forEach(p => {
                        transactionsList.push({
                            date: p.paidAt || p.createdAt || '',
                            description: `Marketer Commission: ${p.courseTitle} (Student: ${p.studentName})`,
                            status: 'Paid',
                            amount: parseFloat(p.amount)
                        });
                    });

                    wreqs.forEach(w => {
                        let desc = `Payout Withdrawal Request`;
                        if (w.status === 'Approved') desc += ` (Approved & Paid to bank)`;
                        else if (w.status === 'Rejected') desc += ` (Rejected/Cancelled)`;
                        else desc += ` (Awaiting Accountant review)`;

                        transactionsList.push({
                            date: w.createdAt || '',
                            description: desc,
                            status: w.status,
                            amount: parseFloat(w.amount)
                        });
                    });

                    transactionsList.sort((a, b) => new Date(b.date) - new Date(a.date));

                    if (transactionsList.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="4" class="py-6 text-center text-slate-500 font-sans">No payout or withdrawal transaction records detected.</td></tr>`;
                    } else {
                        transactionsList.forEach(t => {
                            let statusBadge = '';
                            if (t.status === 'Paid' || t.status === 'Approved') {
                                statusBadge = `<span class="px-2 py-0.5 rounded text-[9px] font-mono bg-emerald-500/10 text-emerald-450 border border-emerald-500/20">Approved</span>`;
                            } else if (t.status === 'Pending') {
                                statusBadge = `<span class="px-2 py-0.5 rounded text-[9px] font-mono bg-amber-500/10 text-amber-500 border border-amber-500/20">Pending</span>`;
                            } else {
                                statusBadge = `<span class="px-2 py-0.5 rounded text-[9px] font-mono bg-rose-500/10 text-rose-400 border border-rose-500/20">Rejected</span>`;
                            }

                            const row = document.createElement('tr');
                            row.className = "hover:bg-slate-900/50 transition border-b border-slate-900/50";
                            
                            const dateStr = t.date ? new Date(t.date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
                            row.innerHTML = `
                                <td class="py-3 font-mono text-slate-400">${dateStr}</td>
                                <td class="py-3 text-slate-200 font-sans">${t.description}</td>
                                <td class="py-3">${statusBadge}</td>
                                <td class="py-3 text-right font-mono font-bold text-slate-100">Rs. ${t.amount.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                            `;
                            tbody.appendChild(row);
                        });
                    }
                    if (window.lucide) {
                        lucide.createIcons();
                    }
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('wreq-history-table-body').innerHTML = `<tr><td colspan="4" class="py-6 text-center text-rose-450 font-sans">Error loading transaction history logs.</td></tr>`;
                });
        }

        function closeWithdrawalHistoryModal() {
            document.getElementById('withdrawal-history-modal').classList.add('hidden');
        }

        window.userPaidSalaries = <?= json_encode(array_values(array_filter($salaries, function($s) use ($currentUser) { return $s['lecturerId'] === $currentUser['id'] && $s['status'] === 'Paid'; }))) ?>;
        window.userPaidPayouts = <?= json_encode(array_values(array_filter($marketerPayouts, function($p) use ($currentUser) { return $p['marketerId'] === $currentUser['id'] && $p['status'] === 'Paid'; }))) ?>;
    </script>

    <!-- WITHDRAWAL REQUEST MODAL -->
    <div id="withdrawal-request-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel flex flex-col max-h-[85vh] text-slate-100 font-sans shadow-2xl relative">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                <div class="flex items-center gap-2">
                    <i data-lucide="arrow-up-right" class="w-5 h-5 text-blue-400"></i>
                    <h3 class="font-bold text-base text-white font-sans">Request Payout Withdrawal</h3>
                </div>
                <button onclick="closeWithdrawalRequestModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1 select-text">
                <div class="p-4 bg-slate-900/50 border border-slate-800 rounded-lg">
                    <span class="text-[10px] text-slate-500 font-mono block uppercase">Available Balance</span>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-2xl font-black text-emerald-450 font-mono">Rs. <?= number_format($userAvailableBalance, 2) ?></span>
                        <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Super Admin'): ?>
                            <button onclick="openSilentEditUserWalletModal(<?= htmlspecialchars(json_encode($currentUser)) ?>)" class="text-slate-505 hover:text-blue-400 cursor-pointer flex items-center" title="Silent Edit User Wallet">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if ($userPendingRequestsSum > 0): ?>
                        <span class="text-[10px] text-amber-500 block font-mono mt-1 font-bold">• Rs. <?= number_format($userPendingRequestsSum, 2) ?> pending in unresolved requests</span>
                    <?php endif; ?>
                </div>

                <div class="space-y-3">
                    <h4 class="font-bold text-slate-200 flex items-center gap-1.5 border-b border-slate-900 pb-1.5 font-sans">
                        <i data-lucide="landmark" class="w-4 h-4 text-blue-400"></i>
                        <span>Disbursement Destination Bank Account</span>
                    </h4>
                    
                    <?php 
                    $hasBankDetails = !empty($currentUser['bankAccountNumber']) && !empty($currentUser['bankName']);
                    if (!$hasBankDetails): ?>
                        <div class="p-3 bg-rose-500/10 border border-rose-500/20 text-rose-450 rounded-lg space-y-2 font-sans">
                            <p class="font-bold">⚠️ Bank account details are not registered!</p>
                            <p class="text-[10px] text-slate-350 leading-relaxed">Payout destination bank account details must be configured in your Profile Settings menu before submitting a withdrawal request.</p>
                            <button onclick="closeWithdrawalRequestModal(); openProfileSettingsModal();" class="w-full py-2 bg-rose-600 text-white font-bold rounded hover:bg-rose-550 transition text-[11px] uppercase tracking-wider">Go to Profile Settings</button>
                        </div>
                    <?php else: ?>
                        <div class="bg-slate-900/40 p-3 border border-slate-850 rounded-lg font-mono space-y-1.5 text-slate-300">
                            <div><span class="text-slate-500 text-[10px] block font-sans">BANK NAME</span><?= htmlspecialchars($currentUser['bankName']) ?></div>
                            <div><span class="text-slate-500 text-[10px] block font-sans">BRANCH</span><?= htmlspecialchars($currentUser['bankBranch'] ?: 'Not Specified') ?></div>
                            <div><span class="text-slate-500 text-[10px] block font-sans">ACCOUNT NUMBER</span><?= htmlspecialchars($currentUser['bankAccountNumber']) ?></div>
                            <div><span class="text-slate-500 text-[10px] block font-sans">ACCOUNT HOLDER</span><?= htmlspecialchars($currentUser['bankAccountHolder']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($hasBankDetails): ?>
                    <?php if (isset($currentUser['walletBlocked']) && $currentUser['walletBlocked']): ?>
                        <div class="p-3 bg-rose-500/10 border border-rose-500/20 text-rose-450 rounded-lg space-y-1 font-sans mt-2">
                            <p class="font-bold">⚠️ Wallet security restriction active!</p>
                            <p class="text-[10px] text-slate-350 leading-relaxed">Your wallet payouts have been blocked. Please contact ERP technical management.</p>
                        </div>
                    <?php else: ?>
                        <form id="withdrawal-request-form" onsubmit="submitWithdrawalRequest(event)" class="space-y-3 pt-2 border-t border-slate-900/40">
                            <div>
                                <label class="text-slate-400 block mb-1 font-sans">Amount to Withdraw (LKR)</label>
                                <input type="number" step="0.01" min="0.01" max="<?= $userAvailableBalance ?>" id="wreq-amount" value="<?= $userAvailableBalance ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-mono font-bold" required />
                            </div>
                            <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition text-[11px]">Submit Withdrawal Request</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- WITHDRAWAL HISTORY MODAL -->
    <div id="withdrawal-history-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
        <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-2xl glass-panel flex flex-col max-h-[85vh] text-slate-100 font-sans shadow-2xl relative">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                <div class="flex items-center gap-2">
                    <i data-lucide="history" class="w-5 h-5 text-emerald-400"></i>
                    <h3 class="font-bold text-base text-white font-sans">Withdrawal & Payout History</h3>
                </div>
                <button onclick="closeWithdrawalHistoryModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1">
                <div class="overflow-x-auto">
                    <table class="w-full text-left font-sans">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Date</th>
                                <th class="py-2.5">Description</th>
                                <th class="py-2.5">Status</th>
                                <th class="py-2.5 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="wreq-history-table-body" class="divide-y divide-slate-800">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- CUSTOM STATUS ALERT MODAL (GLASSMORPHIC) -->
    <div id="status-alert-modal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 z-[9999] hidden opacity-0 transition-opacity duration-300">
        <div id="status-alert-card" class="bg-slate-900/60 backdrop-blur-xl p-8 rounded-2xl border border-white/10 w-full max-w-sm text-center shadow-2xl transform scale-90 translate-y-4 transition-all duration-300 flex flex-col items-center">
            <!-- Status Icon Container -->
            <div id="status-alert-icon-container" class="w-16 h-16 rounded-full flex items-center justify-center mb-4 transition-all duration-500 scale-75 opacity-0"></div>
            
            <!-- Title & Message -->
            <h3 id="status-alert-title" class="text-xl font-bold text-white mb-2 tracking-wide capitalize"></h3>
            <p id="status-alert-message" class="text-slate-350 text-xs leading-relaxed mb-6 max-w-[280px]"></p>
            
            <!-- Actions Button -->
            <button type="button" id="status-alert-btn" onclick="window.closeStatusAlert()" class="transition duration-300 shadow-lg"></button>
        </div>
    </div>
    <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Super Admin'): ?>
    <!-- Silent Edit User Wallet Modal (Global for Super Admin) -->
    <div id="silent-edit-user-wallet-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-[999] hidden">
        <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs text-slate-100 font-sans shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                <h3 class="font-bold text-sm text-white font-sans">Silent Edit User Wallet</h3>
                <button onclick="closeSilentEditUserWalletModal()" type="button" class="text-slate-400 hover:text-white transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            
            <form onsubmit="handleSilentEditUserWalletSubmit(event)" class="space-y-4">
                <input type="hidden" id="silent-user-wallet-id" />
                <div>
                    <label class="text-slate-400 block mb-1">User Full Name</label>
                    <input type="text" id="silent-user-wallet-name" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-400 cursor-not-allowed" readonly />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1 font-sans">Wallet Balance (Rs.)</label>
                    <input type="number" step="0.01" id="silent-user-wallet-balance" placeholder="e.g. 50000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-mono font-bold" required />
                </div>
                <div class="flex items-center justify-between p-3 bg-slate-900/40 border border-slate-850 rounded-lg">
                    <div class="flex flex-col font-sans">
                        <span class="font-bold text-slate-200">Block Wallet Payouts</span>
                        <span class="text-[10px] text-slate-500">Prevent user from submitting withdrawal requests</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="silent-user-wallet-blocked" class="sr-only peer" />
                        <div class="w-9 h-5 bg-slate-850 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-500 after:border-slate-400 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-600 peer-checked:after:bg-white"></div>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-2 font-sans">
                    <button onclick="closeSilentEditUserWalletModal()" type="button" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-440 hover:text-white rounded text-xs cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded text-xs uppercase tracking-wider cursor-pointer">Save Silently</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openSilentEditUserWalletModal(user) {
            document.getElementById('silent-user-wallet-id').value = user.id;
            document.getElementById('silent-user-wallet-name').value = user.fullName;
            document.getElementById('silent-user-wallet-balance').value = user.walletBalance !== undefined ? user.walletBalance : 0.00;
            document.getElementById('silent-user-wallet-blocked').checked = !!user.walletBlocked;
            document.getElementById('silent-edit-user-wallet-modal').classList.remove('hidden');
        }

        function closeSilentEditUserWalletModal() {
            document.getElementById('silent-edit-user-wallet-modal').classList.add('hidden');
        }

        function handleSilentEditUserWalletSubmit(e) {
            e.preventDefault();
            const userId = document.getElementById('silent-user-wallet-id').value;
            const balance = parseFloat(document.getElementById('silent-user-wallet-balance').value) || 0.00;
            const walletBlocked = document.getElementById('silent-user-wallet-blocked').checked;

            fetch('api.php?action=edit-user-wallet-silent', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ userId, balance, walletBlocked })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    showStatusAlert('Error: ' + data.error, 'error');
                } else {
                    showStatusAlert('User wallet updated silently.', 'success', () => {
                        window.location.reload();
                    });
                }
            })
            .catch(err => {
                console.error(err);
                showStatusAlert('Connection error. Could not update user wallet.', 'error');
            });
        }
    </script>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
