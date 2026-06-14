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

// If user is not logged in, render the login/register screen
if (!$currentUser) {
    require_once __DIR__ . '/views/auth.php';
    exit;
}

// Extract variables needed by dashboard sub-templates
$activeRole = getActiveRole();
$impersonatedRole = getImpersonatedRole();

// Fetch required lists
$users = isset($db['users']) ? $db['users'] : [];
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

// Determine if the current active session is Super Admin
$isSuperAdmin = ($activeRole === 'Super Admin');

if (!$isSuperAdmin) {
    // Collect all Super Admin user IDs from the raw user list
    $superAdminIds = [];
    foreach ($users as $u) {
        if (isset($u['role']) && $u['role'] === 'Super Admin') {
            $superAdminIds[$u['id']] = true;
        }
    }

    // 1. Completely hide Super Admin profiles from other users
    $users = array_filter($users, function($u) {
        return isset($u['role']) && $u['role'] !== 'Super Admin';
    });
    $users = array_values($users);

    // 2. Completely hide Super Admin audit logs from other users
    $auditLogs = array_filter($auditLogs, function($log) {
        return isset($log['role']) && $log['role'] !== 'Super Admin';
    });
    $auditLogs = array_values($auditLogs);

    // 3. Completely hide Super Admin enrollments
    $enrollments = array_filter($enrollments, function($e) use ($superAdminIds) {
        return !isset($superAdminIds[$e['studentId']]);
    });
    $enrollments = array_values($enrollments);

    // 4. Completely hide Super Admin payments
    $payments = array_filter($payments, function($p) use ($superAdminIds) {
        return !isset($superAdminIds[$p['studentId']]);
    });
    $payments = array_values($payments);

    // 5. Completely hide Super Admin submissions
    $submissions = array_filter($submissions, function($s) use ($superAdminIds) {
        return !isset($superAdminIds[$s['studentId']]);
    });
    $submissions = array_values($submissions);

    // 9. Completely hide Super Admin attendance records
    $attendance = array_filter($attendance, function($a) use ($superAdminIds) {
        return !isset($superAdminIds[$a['studentId']]);
    });
    $attendance = array_values($attendance);

    // 10. Completely hide Super Admin certificates
    $certificates = array_filter($certificates, function($c) use ($superAdminIds) {
        return !isset($superAdminIds[$c['studentId']]);
    });
    $certificates = array_values($certificates);

    // 11. Make Super Admin courses display the Academy's Name as lecturer to other roles
    $academyDisplayName = isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy";
    foreach ($courses as &$c) {
        if (isset($c['lecturerId']) && isset($superAdminIds[$c['lecturerId']])) {
            $c['lecturerName'] = $academyDisplayName;
        }
    }
    unset($c);
}
?>
<!doctype html>
<html lang="en" class="max-w-full overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy") ?> - ERP Management Suite</title>
    <!-- Tailwind CSS Local -->
    <script src="assets/js/tailwind.js"></script>
    <!-- Lucide Icons Local -->
    <script src="assets/js/lucide.js"></script>
    <!-- Chart.js Local -->
    <script src="assets/js/chart.js"></script>
    
    <!-- Render Dynamic White-label styling overrides -->
    <?php renderThemeStyles($settings); ?>
</head>
<body class="min-h-screen text-slate-100 flex flex-col max-w-full overflow-x-hidden">

    <!-- Impersonation Floating Status Notification Strip -->
    <?php if ($impersonatedRole): ?>
        <div class="bg-amber-500 text-slate-950 px-4 py-2 text-xs font-mono font-bold flex items-center justify-between shadow-lg sticky top-0 z-50">
            <span class="inline-flex items-center gap-1.5 animate-pulse">
                <i data-lucide="shield-alert" class="w-4 h-4"></i> MASTER IMPERSONATION SEQUENCE IN PROGRESS: Viewing system portals as [<?= htmlspecialchars($impersonatedRole) ?>] • Action records save to admin audits.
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
    <header class="bg-slate-950 border-b border-slate-800 shrink-0 w-full">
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
                    <h1 class="text-xl font-bold tracking-tight text-white"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy") ?></h1>
                    <p class="text-[10px] font-mono text-slate-400">• ERP management suite</p>
                </div>
            </div>

            <!-- Right Actions Area: aligns with Main Content Panel content wrapper -->
            <div class="flex-1 w-full flex items-center">
                <div class="max-w-7xl mx-auto w-full px-4 md:px-8 py-3 flex flex-row items-center justify-end gap-4">
                    <div class="flex items-center gap-4 font-mono text-xs text-slate-400 shrink-0">
                        <button 
                            onclick="window.location.reload();"
                            class="flex items-center gap-1.5 px-2.5 py-1 bg-slate-900 hover:bg-slate-800 border border-slate-800 rounded-lg text-slate-300 transition shrink-0 whitespace-nowrap"
                            title="Synchronize Database Tables"
                        >
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-blue-400"></i>
                            <span>Sync Database</span>
                        </button>

                        <div class="h-5 w-[1px] bg-slate-800 shrink-0" />

                        <div class="flex items-center gap-3 font-sans shrink-0">
                            <div class="text-right shrink-0">
                                <span class="block text-slate-200 font-bold leading-none whitespace-nowrap"><?= htmlspecialchars($currentUser['fullName']) ?></span>
                                <span class="text-[10px] text-slate-500 block mt-0.5 whitespace-nowrap"><?= htmlspecialchars($currentUser['role']) ?> Account</span>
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
        // Render Dashboard depending on the Active impersonated/original role
        switch ($activeRole) {
            case 'Student':
                echo "<div class='p-12 text-center text-rose-400 font-bold'>Error: Student portal has been deactivated.</div>";
                break;
            case 'Lecturer':
                require_once __DIR__ . '/views/lecturer.php';
                break;
            case 'Marketing Team':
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
                                alert('Academy logo updated successfully!');
                                window.location.reload();
                            } else {
                                alert('Saving settings failed: ' + (settingsData.error || 'Unknown error'));
                            }
                        });
                    } else {
                        alert('Upload failed: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred during logo upload.');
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
                                alert('Course thumbnail updated successfully!');
                                window.location.reload();
                            } else {
                                alert('Saving course thumbnail failed: ' + (courseData.error || 'Unknown error'));
                            }
                        });
                    } else {
                        alert('Upload failed: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred during course thumbnail upload.');
                });
            };
            reader.readAsDataURL(file);
        }
        <?php endif; ?>
    </script>
</body>
</html>
