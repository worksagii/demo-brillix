<?php
/**
 * views/ops.php - Operations Manager Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$allowedFeatures = isset($settings['roleFeatures']['Operations Manager']) ? $settings['roleFeatures']['Operations Manager'] : ["enroll", "tickets", "announcements", "courses", "revenues", "marketer-commissions", "promote-students", "users", "theme-engine", "scheduler", "services"];
$allowedFeatures = array_values(array_diff($allowedFeatures, ["slips", "whitelabel"]));
$allowedFeatures[] = "divided-payments";
$allowedFeatures[] = "batch-control";


// Translations Mapping
$translations = [
    "English" => [
        "dashboard" => "Dashboard", "accounts" => "Institutional Accounts", "whitelabel" => "White Label System",
        "theme_engine" => "Theme Engine Studio", "widgets" => "Dashboard Builder", "audits" => "System Audits Logs",
        "branding_title" => "Institutional Branding (White Label)", "branding_desc" => "Configure visual assets, color HEX schemes, bank details, and dynamic certificate/invoice engines graphically without code.",
        "theme_studio_title" => "Web Theme Engine Studio", "theme_studio_desc" => "Configure, rename, and custom-define beautiful visual palettes for all student, lecturer, and admin portals in real-time."
    ],
    "Sinhalese (Sri Lanka)" => [
        "dashboard" => "පාලන පුවරුව (Dashboard)", "accounts" => "ආයතනික ගිණුම් (Accounts)", "whitelabel" => "වයිට් ලේබල් පද්ධතිය (White Label)",
        "theme_engine" => "තේමා එන්ජිම (Theme Engine)", "widgets" => "විජට් සාදන්නා (Dashboard Builder)", "audits" => "පද්ධති විගණන ලඝු-සටහන් (Audits)",
        "branding_title" => "ආයතනික සන්නාමකරණය (White Label)", "branding_desc" => "කේත ලිවීමෙන් තොරව දෘශ්‍ය වත්කම්, වර්ණ HEX ක්‍රම, බැංකු තොරතුරු සහ ගතික සහතික/ඉන්වොයිස් එන්ජින් සකසන්න.",
        "theme_studio_title" => "තේමා එන්ජින් චිත්‍රාගාරය (Theme Engine)", "theme_studio_desc" => "තත්‍ය කාලීනව සියලුම ශිෂ්‍ය, කථිකාචාර්ය සහ පරිපාලන ද්වාර සඳහා අලංකාර තේමා සකසන්න."
    ],
    "Tamil (Sri Lanka)" => [
        "dashboard" => "டாஷ்போர்டு (Dashboard)", "accounts" => "நிறுவன கணக்குகள் (Accounts)", "whitelabel" => "வொயிட் லேபிள் சிஸ்டம் (White Label)",
        "theme_engine" => "தீம் என்ஜின் (Theme Engine)", "widgets" => "டாஷ்போர்டு பில்டர் (Dashboard Builder)", "audits" => "கணினி தணிக்கை பதிவுகள் (Audits)",
        "branding_title" => "நிறுவன முத்திரை (White Label)", "branding_desc" => "குறியீடு இல்லாமல் காட்சி சொத்துக்கள், வங்கி விவரங்கள் மற்றும் மாறும் சான்றிதழ்/விலைப்பட்டியல் இயந்திரங்களை அதாவது மாற்றுங்கள்.",
        "theme_studio_title" => "தீம் என்ஜின் ஸ்டுடியோ (Theme Engine)", "theme_studio_desc" => "நிகழ்நேரத்தில் அனைத்து மாணவர், விரிவுரையாளர் மற்றும் நிர்வாக போர்ட்டல்களுக்கும் காட்சி தட்டுகளை உள்ளமைக்கவும்."
    ]
];

$activeLang = isset($settings['language']) ? $settings['language'] : "English";
if (!function_exists('t')) {
    function t($key, $default) {
        global $translations, $activeLang;
        return isset($translations[$activeLang][$key]) ? $translations[$activeLang][$key] : $default;
    }
}

// Summarize totals
$totalRevenue = 0;
$awaitingSlipsCount = 0;

foreach ($payments as $p) {
    if ($p['status'] === 'Approved') {
        $totalRevenue += $p['amount'];
    } elseif ($p['status'] === 'Pending') {
        $awaitingSlipsCount++;
    }
}

// Calculate payouts summaries
$salaries = isset($db['salaries']) ? $db['salaries'] : [];
$marketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];
$sessionLogs = isset($db['session_logs']) ? $db['session_logs'] : [];

$totalPayoutsPaid = 0;
$totalPayoutsPending = 0;

foreach ($salaries as $s) {
    if ($s['status'] === 'Paid') {
        $totalPayoutsPaid += (float)$s['amount'];
    } elseif ($s['status'] === 'Pending') {
        $totalPayoutsPending += (float)$s['amount'];
    }
}

foreach ($marketerPayouts as $mp) {
    if ($mp['status'] === 'Paid') {
        $totalPayoutsPaid += (float)$mp['amount'];
    } elseif ($mp['status'] === 'Pending') {
        $totalPayoutsPending += (float)$mp['amount'];
    }
}

// Prepare Chart.js datasets: Monthly revenue matching
$monthlyData = [];
foreach ($payments as $p) {
    if ($p['status'] === 'Approved') {
        $month = substr($p['createdAt'], 0, 7); // YYYY-MM
        if (!isset($monthlyData[$month])) {
            $monthlyData[$month] = 0;
        }
        $monthlyData[$month] += $p['amount'];
    }
}
ksort($monthlyData);

$chartLabels = array_keys($monthlyData);
$chartValues = array_values($monthlyData);
if (empty($chartLabels)) {
    $chartLabels = [date('Y-m')];
    $chartValues = [0];
}

// Filter student list
$studentUsers = array_filter($users, function($u) { return $u['role'] === 'Student'; });
$promotableStudents = array_filter($users, function($u) use ($payments) {
    if ($u['role'] !== 'Student' || $u['status'] !== 'Active') {
        return false;
    }
    $myPayments = array_filter($payments, function($p) use ($u) {
        return $p['studentId'] === $u['id'];
    });
    if (empty($myPayments)) {
        return false;
    }
    $hasApproved = false;
    foreach ($myPayments as $p) {
        $status = $p['status'] ?? '';
        if ($status === 'Pending' || $status === 'Rejected') {
            return false;
        }
        if ($status === 'Approved') {
            $hasApproved = true;
        }
    }
    return $hasApproved;
});
$lecturerUsers = array_filter($users, function($u) { return $u['role'] === 'Lecturer'; });

?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8 min-w-0">
            <span class="text-xs tracking-widest text-emerald-500 font-mono block mb-1">OPERATIONS CONTROL</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none font-sans text-sm font-medium shrink-0">
            <button 
                onclick="switchTab('directory')"
                id="tab-btn-directory"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="search" class="w-4.5 h-4.5"></i>
                <span>Search Directory</span>
            </button>

            <?php if (in_array("enroll", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('enroll')"
                    id="tab-btn-enroll"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="user-plus" class="w-4.5 h-4.5"></i>
                    <span>Manual Registration</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("courses", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('courses')"
                    id="tab-btn-courses"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="book-open" class="w-4.5 h-4.5"></i>
                    <span>Course Syllabus Hub</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("services", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('services')"
                    id="tab-btn-services"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="grid" class="w-4.5 h-4.5"></i>
                    <span>Services Hub</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("scheduler", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('scheduler')"
                    id="tab-btn-scheduler"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="calendar" class="w-4.5 h-4.5"></i>
                    <span>Class Scheduler</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("tickets", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('tickets')"
                    id="tab-btn-tickets"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="help-circle" class="w-4.5 h-4.5"></i>
                    <span>Support Tickets</span>
                    <?php 
                    $openTickets = count(array_filter($tickets, function($t) { return $t['status'] === 'Open'; }));
                    if ($openTickets > 0): ?>
                        <span class="ml-auto bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.5 rounded-full"><?= $openTickets ?></span>
                    <?php endif; ?>
                </button>
            <?php endif; ?>

            <button 
                onclick="switchTab('session-audit')"
                id="tab-btn-session-audit"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="check-circle" class="w-4.5 h-4.5"></i>
                <span>Audit Session Logs</span>
                <?php 
                $pendingSessions = count(array_filter($sessionLogs, function($l) { return ($l['status'] ?? 'Pending') === 'Pending'; }));
                if ($pendingSessions > 0): ?>
                    <span class="ml-auto bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.5 rounded-full" id="ops-pending-sessions-count"><?= $pendingSessions ?></span>
                <?php endif; ?>
            </button>

            <?php if (in_array("announcements", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('announcements')"
                    id="tab-btn-announcements"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="megaphone" class="w-4.5 h-4.5"></i>
                    <span>Broadcast Center</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("revenues", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('revenues')"
                    id="tab-btn-revenues"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="line-chart" class="w-4.5 h-4.5"></i>
                    <span>Revenues & Metrics</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("slips", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('slips')"
                    id="tab-btn-slips"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="file-check" class="w-4.5 h-4.5"></i>
                    <span>Audit Bank Slips</span>
                    <?php if ($awaitingSlipsCount > 0): ?>
                        <span class="ml-auto bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.5 rounded-full"><?= $awaitingSlipsCount ?></span>
                    <?php endif; ?>
                </button>
            <?php endif; ?>

            <?php if (in_array("marketer-commissions", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('marketer-commissions')"
                    id="tab-btn-marketer-commissions"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="percent" class="w-4.5 h-4.5"></i>
                    <span>Marketer Commissions</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("promote-students", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('promote-students')"
                    id="tab-btn-promote-students"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="user-check" class="w-4.5 h-4.5"></i>
                    <span>Promote Students</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("divided-payments", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('divided-payments')"
                    id="tab-btn-divided-payments"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="split" class="w-4.5 h-4.5"></i>
                    <span>Payment Splits</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("batch-control", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('batch-control')"
                    id="tab-btn-batch-control"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="layers" class="w-4.5 h-4.5"></i>
                    <span>Batch Control</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("users", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('users')"
                    id="tab-btn-users"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="users" class="w-4.5 h-4.5"></i>
                    <span>Institutional Accounts</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("whitelabel", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('whitelabel')"
                    id="tab-btn-whitelabel"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="settings" class="w-4.5 h-4.5"></i>
                    <span><?= t("whitelabel", "White Label System") ?></span>
                </button>
            <?php endif; ?>

            <?php if (in_array("theme-engine", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('theme-engine')"
                    id="tab-btn-theme-engine"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="palette" class="w-4.5 h-4.5"></i>
                    <span><?= t("theme_engine", "Theme Engine Studio") ?></span>
                </button>
            <?php endif; ?>

        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Operations Account: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Edit Scheduled Class Modal -->
    <div id="edit-schedule-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden select-text text-xs">
        <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4">
                <h3 class="font-bold text-sm text-white flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4 text-blue-400"></i>
                    <span>Edit Schedule / Swap Lecturer</span>
                </h3>
                <button onclick="closeEditScheduleModal()" type="button" class="text-slate-400 hover:text-white transition"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form onsubmit="handleEditScheduleSubmit(event)" class="space-y-4">
                <input type="hidden" id="edit-sched-event-id" />
                <div>
                    <label class="text-slate-400 block mb-1">Course Syllabus</label>
                    <input type="text" id="edit-sched-course-title" class="w-full bg-slate-900/50 border border-slate-800 rounded px-2.5 py-2 text-slate-400" readonly />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Select Lecturer (Approved for this Course)</label>
                    <select id="edit-sched-lecturer-id" class="w-full bg-slate-900 border border-slate-850 rounded p-2.5 text-white" required>
                        <!-- Loaded dynamically -->
                    </select>
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Class Date</label>
                    <input type="date" id="edit-sched-date" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-slate-400 block mb-1">Start Time</label>
                        <input type="time" id="edit-sched-start-time" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">End Time</label>
                        <input type="time" id="edit-sched-end-time" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                    </div>
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Lesson Topic / Topic Code</label>
                    <input type="text" id="edit-sched-topic" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Zoom Meeting Link</label>
                    <input type="text" id="edit-sched-zoom" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Class Notes</label>
                    <textarea id="edit-sched-notes" rows="3" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white"></textarea>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeEditScheduleModal()" class="flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold transition hover:text-white">Cancel</button>
                    <button type="submit" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded font-semibold transition">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        <!-- Tab: Search Directory -->
        <div id="tab-content-directory" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <?php require_once __DIR__ . '/shared_directory.php'; ?>
        </div>

        <!-- Tab: Services Hub -->
        <div id="tab-content-services" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <?php require_once __DIR__ . '/services_hub.php'; ?>
        </div>

        <!-- Tab: Enrollments / Manual Registrations -->
        <div id="tab-content-enroll" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Manual Enrolment Registers</h1>
                    <p class="text-slate-400 text-sm mt-1">Register student candidate profiles manually and modify transcript percentages directly.</p>
                </div>
                <!-- Operations Earnings Metrics -->
                <div class="flex gap-4">
                    <!-- Total Income Card -->
                    <div onclick="openWithdrawalRequestModal()" class="p-4 w-44 md:w-52 bg-gradient-to-br from-blue-950/50 to-slate-950/60 border border-slate-800 hover:border-blue-500/50 rounded-xl glass-panel cursor-pointer transform hover:scale-[1.02] transition-all duration-200 group relative">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] text-slate-400 font-mono block uppercase tracking-wider">Total Income</span>
                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity"></i>
                        </div>
                        <span class="text-lg md:text-xl font-black text-white font-mono">Rs. <?= number_format($userTotalIncome, 2) ?></span>
                        <div class="text-[9px] text-blue-400 font-sans mt-1.5 flex items-center gap-1 group-hover:text-blue-300 transition-colors">
                            <i data-lucide="wallet" class="w-3 h-3"></i>
                            <span>Request Withdrawal</span>
                        </div>
                    </div>
                    <!-- Total Withdrawal Card -->
                    <div onclick="openWithdrawalHistoryModal()" class="p-4 w-44 md:w-52 bg-gradient-to-br from-emerald-950/50 to-slate-950/60 border border-slate-800 hover:border-emerald-500/50 rounded-xl glass-panel cursor-pointer transform hover:scale-[1.02] transition-all duration-200 group relative">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] text-slate-400 font-mono block uppercase tracking-wider">Total Withdrawal</span>
                            <i data-lucide="history" class="w-3.5 h-3.5 text-emerald-400 opacity-0 group-hover:opacity-100 transition-opacity"></i>
                        </div>
                        <span class="text-lg md:text-xl font-black text-white font-mono">Rs. <?= number_format($userTotalWithdrawal, 2) ?></span>
                        <div class="text-[9px] text-emerald-400 font-sans mt-1.5 flex items-center gap-1 group-hover:text-emerald-300 transition-colors">
                            <i data-lucide="list" class="w-3 h-3"></i>
                            <span>View History</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Enrolled list -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Active Student Enrollments</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Student Candidate</th>
                                    <th class="py-2.5">Course Syllabus</th>
                                    <th class="py-2.5">Compliance Progress</th>
                                    <th class="py-2.5 text-right">Audit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php foreach ($enrollments as $e): 
                                    $stu = null;
                                    foreach ($users as $usr) {
                                        if ($usr['id'] === $e['studentId']) {
                                            $stu = $usr;
                                            break;
                                        }
                                    }
                                    $crs = null;
                                    foreach ($courses as $c) {
                                        if ($c['id'] === $e['courseId']) {
                                            $crs = $c;
                                            break;
                                        }
                                    }
                                ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3">
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($stu ? $stu['fullName'] : "Candidate") ?></span>
                                            <span class="text-[10px] text-slate-500 font-mono block">ID: <?= htmlspecialchars($e['studentId']) ?></span>
                                        </td>
                                        <td class="py-3"><?= htmlspecialchars($crs ? $crs['title'] : $e['courseId']) ?></td>
                                        <td class="py-3">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 bg-slate-800 rounded-full h-2">
                                                    <div class="bg-blue-500 h-2 rounded-full" style="width: <?= $e['progress'] ?>%"></div>
                                                </div>
                                                <span class="font-mono text-[10px]"><?= $e['progress'] ?>%</span>
                                            </div>
                                        </td>
                                        <td class="py-3 text-right">
                                            <button 
                                                onclick="openProgressEditor(<?= htmlspecialchars(json_encode($e)) ?>, '<?= htmlspecialchars($stu ? $stu['fullName'] : 'Pupil') ?>')"
                                                class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-white rounded text-[11px]"
                                            >
                                                Edit Prog
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Form manual enrollment -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-805 pb-3 text-white">Manual Course Registration</h3>
                    <form onsubmit="handleManualEnroll(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Choose Student Candidate</label>
                            <select id="enroll-student-id" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Select Student &mdash;</option>
                                <?php foreach ($studentUsers as $usr): ?>
                                    <option value="<?= $usr['id'] ?>"><?= htmlspecialchars($usr['fullName']) ?> (<?= htmlspecialchars($usr['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Choose Course Syllabus</label>
                            <select id="enroll-course-id" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Select Course &mdash;</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded text-xs uppercase tracking-wide">
                            Register Enrollment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Progress Editor Modal -->
            <div id="progress-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white">Override Compliance Progress</h3>
                        <button onclick="closeProgressModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4 font-mono">Overriding progress for student: <b id="prog-student-label" class="text-white"></b></p>
                    
                    <form onsubmit="handleProgressUpdateSubmit(event)" class="space-y-4">
                        <input type="hidden" id="prog-enroll-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Percentage completion (0 - 100)</label>
                            <input type="number" id="prog-value" min="0" max="100" class="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-white" required />
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closeProgressModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-450 rounded hover:text-white">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-[#10b981] text-xs font-bold text-white rounded hover:opacity-90">Settle Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Courses Syllabus hub -->
        <div id="tab-content-courses" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Course Syllabus Management Hub</h1>
                <p class="text-slate-400 text-sm mt-1">Manage active curriculums, pricing brackets, and teacher assignments.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Syllabus list -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300">Active Course Listings</h3>
                    
                    <div class="space-y-3">
                        <?php foreach ($courses as $c): ?>
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 flex items-center justify-between gap-4 glass-panel text-xs">
                                <div class="flex gap-4 items-center">
                                    <div class="relative w-12 h-12 shrink-0 group">
                                        <img src="<?= htmlspecialchars(!empty($c['thumbnailUrl']) ? $c['thumbnailUrl'] : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600') ?>" class="w-12 h-12 object-cover rounded border border-slate-800" />
                                        <?php if (in_array($currentUser['role'], ['Super Admin', 'Owner', 'Operations Manager'])): ?>
                                            <div onclick="triggerCourseThumbnailUpload('<?= $c['id'] ?>')" class="absolute inset-0 bg-black/60 rounded flex items-center justify-center opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity duration-200" title="Upload Course Thumbnail">
                                                <i data-lucide="camera" class="w-4 h-4 text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-slate-100"><?= htmlspecialchars($c['title']) ?></h4>
                                        <p class="text-slate-400 font-mono">Lecturer Account: <?= htmlspecialchars($c['lecturerName']) ?></p>
                                    </div>
                                </div>
                                <div class="flex gap-2 whitespace-nowrap">
                                    <button 
                                        onclick="openCourseEditor(<?= htmlspecialchars(json_encode($c)) ?>)"
                                        class="px-2.5 py-1.5 bg-slate-900 border border-slate-800 hover:bg-slate-800 rounded font-semibold text-white"
                                    >
                                        Edit
                                    </button>
                                    <button 
                                        onclick="handleArchiveCourse('<?= $c['id'] ?>', '<?= htmlspecialchars($c['title']) ?>')"
                                        class="px-2.5 py-1.5 bg-rose-600/15 border border-rose-500/20 text-rose-400 rounded hover:bg-rose-600 hover:text-white"
                                    >
                                        Archive
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Form Course editor / creator -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="course-form-header" class="font-bold text-sm mb-4 border-b border-slate-800 pb-3">Deploy New Course</h3>
                    <form onsubmit="handleCourseSubmit(event)" class="space-y-3.5">
                        <input type="hidden" id="edit-course-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Course Title</label>
                            <input type="text" id="course-title-f" placeholder="e.g. Advanced AI Engine Designs" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Price bracket (LKR)</label>
                            <input type="number" id="course-price-f" placeholder="35000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Category Domain</label>
                            <input type="text" id="course-category-f" placeholder="e.g. Crypto Trading, Digital Marketing..." class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Syllabus Instructors</label>
                            <div class="space-y-1.5 max-h-32 overflow-y-auto border border-slate-800 rounded p-2.5 bg-slate-900" id="course-lecturers-container">
                                <?php foreach ($lecturerUsers as $usr): ?>
                                    <label class="flex items-center gap-2 text-slate-350 hover:text-white cursor-pointer py-0.5 select-none">
                                        <input type="checkbox" name="lecturerIds" value="<?= $usr['id'] ?>" class="rounded border-slate-700 bg-slate-950 text-blue-600 focus:ring-blue-500 w-3.5 h-3.5" />
                                        <span><?= htmlspecialchars($usr['fullName']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Course Thumbnail Cover</label>
                            <div class="flex gap-2">
                                <input type="text" id="course-thumbnail-f" placeholder="e.g. uploads/thumbnail.jpg" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                                <button type="button" onclick="document.getElementById('course-form-thumbnail-input').click()" class="px-3 py-2 bg-slate-800 hover:bg-slate-750 border border-slate-700 text-xs rounded text-slate-200 whitespace-nowrap flex items-center gap-1.5 transition">
                                    <i data-lucide="upload" class="w-3.5 h-3.5 text-blue-400"></i>
                                    <span>Upload</span>
                                </button>
                                <input type="file" id="course-form-thumbnail-input" accept="image/*" class="hidden" onchange="uploadCourseFormThumbnail(this)" />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Zoom Link</label>
                            <input type="text" id="course-zoom-f" placeholder="Meeting Link" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Zoom Schedule description</label>
                            <input type="text" id="course-schedule-f" placeholder="Saturday 6:00 PM" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Syllabus brief description</label>
                            <textarea id="course-description-f" rows="3" placeholder="Overview notes..." class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white"></textarea>
                        </div>

                        <div class="flex gap-2">
                            <button type="button" id="course-cancel-edit-btn" onclick="cancelCourseEditing()" class="flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold hidden">Cancel</button>
                            <button type="submit" id="course-submit-btn" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded font-semibold">Publish Course</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Class Scheduler -->
        <div id="tab-content-scheduler" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Lecturer Class Scheduler</h1>
                <p class="text-slate-400 text-sm mt-1">Schedule, manage, and audit classroom sessions for your academic lecturers.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Schedule Form -->
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel h-fit">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5">
                        <i data-lucide="plus-circle" class="w-4 h-4 text-blue-400"></i>
                        Schedule Class Day
                    </h3>
                    <form onsubmit="handleScheduleClassSubmit(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Select Lecturer</label>
                            <select id="sched-lecturer-id" onchange="loadLecturerCourses()" class="w-full bg-slate-900 border border-slate-850 rounded p-2.5 text-white" required>
                                <option value="">&mdash; Choose Lecturer &mdash;</option>
                                <?php 
                                $allLecturers = array_filter($users, function($u) { return $u['role'] === 'Lecturer'; });
                                foreach ($allLecturers as $lec): 
                                ?>
                                    <option value="<?= htmlspecialchars($lec['id']) ?>"><?= htmlspecialchars($lec['fullName']) ?> (<?= htmlspecialchars($lec['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Select Course Syllabus</label>
                            <select id="sched-course-id" onchange="prefillZoomLink()" class="w-full bg-slate-900 border border-slate-850 rounded p-2.5 text-white" required disabled>
                                <option value="">&mdash; Choose Lecturer First &mdash;</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Class Date</label>
                            <input type="date" id="sched-date" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" value="<?= date('Y-m-d') ?>" required />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-slate-400 block mb-1">Start Time</label>
                                <input type="time" id="sched-start-time" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">End Time</label>
                                <input type="time" id="sched-end-time" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Lesson Topic / Topic Code</label>
                            <input type="text" id="sched-topic" placeholder="e.g. Intro to Node.js Routing" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Zoom Meeting Link (Auto-prefilled)</label>
                            <input type="text" id="sched-zoom" placeholder="e.g. https://zoom.us/j/12345" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Class Notes (Optional)</label>
                            <textarea id="sched-notes" rows="3" placeholder="Additional prep instructions or class details..." class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">
                            Schedule Class
                        </button>
                    </form>
                </div>

                <!-- Active Schedule List -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white font-sans flex items-center justify-between">
                        <span>Active Scheduled Classes</span>
                        <span class="text-xs font-normal text-slate-500 font-mono" id="scheduled-classes-count">0 scheduled</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left font-sans">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Date</th>
                                    <th class="py-2.5">Lecturer</th>
                                    <th class="py-2.5">Course Offering</th>
                                    <th class="py-2.5">Topic & Time</th>
                                    <th class="py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="scheduler-table-body" class="divide-y divide-slate-800">
                                <!-- Loaded dynamically via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Support Tickets -->
        <div id="tab-content-tickets" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Support Cases Console</h1>
                <p class="text-slate-400 text-sm mt-1">Review student issues and reply to tickets in real time.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                <h3 class="font-bold text-sm mb-4 text-white">Support Tickets Registers</h3>
                
                <div class="space-y-3 select-text">
                    <?php foreach ($tickets as $t): ?>
                        <div onclick="openTicketReplies(<?= htmlspecialchars(json_encode($t)) ?>)" class="p-4 bg-slate-900 rounded border border-slate-800 hover:border-slate-700 transition cursor-pointer flex justify-between items-center text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-200"><?= htmlspecialchars($t['subject']) ?></span>
                                    <span class="text-[9px] uppercase font-mono px-1.5 py-0.5 rounded <?= $t['priority'] === 'High' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-slate-800 text-slate-400' ?>"><?= $t['priority'] ?></span>
                                </div>
                                <span class="text-[10px] text-slate-500 block mt-1">Student: <?= htmlspecialchars($t['studentName']) ?> &bull; Logged <?= substr($t['createdAt'], 0, 10) ?></span>
                            </div>
                            <div>
                                <?php if ($t['status'] === 'Resolved'): ?>
                                    <span class="text-[10px] uppercase font-mono text-emerald-400 font-bold">Resolved</span>
                                <?php else: ?>
                                    <span class="text-[10px] uppercase font-mono text-blue-400 font-bold animate-pulse">Open Case</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Support replies modal drawer -->
            <div id="ticket-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-lg glass-panel flex flex-col max-h-[85vh]">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <div>
                            <h3 id="ticket-modal-subject" class="font-bold text-base text-white"></h3>
                            <span id="ticket-modal-id" class="text-[10px] text-slate-500 font-mono"></span>
                        </div>
                        <button onclick="closeTicketModal()" class="text-slate-400 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>

                    <div id="ticket-modal-replies" class="flex-1 overflow-y-auto space-y-3 py-2 pr-1"></div>

                    <form onsubmit="handleTicketReply(event)" class="mt-4 pt-3 border-t border-slate-800 flex gap-2 shrink-0">
                        <input type="text" id="ticket-reply-msg" placeholder="Write message parameters..." class="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-xs text-white" required />
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90"><i data-lucide="send" class="w-4 h-4"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Lecturer Session Logs Audit Desk -->
        <div id="tab-content-session-audit" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Lecturer Session Logs Audit Desk</h1>
                <p class="text-slate-400 text-sm mt-1">Review session log metrics and disburse lecturer salary payments for class tracks.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                <h3 class="font-bold text-sm mb-4 text-white">Pending Session Logs</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left font-sans">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Lecturer</th>
                                <th class="py-2.5">Date</th>
                                <th class="py-2.5">Course Offer</th>
                                <th class="py-2.5">Lesson/Topic</th>
                                <th class="py-2.5 font-mono">Hours</th>
                                <th class="py-2.5 text-center font-mono">Students</th>
                                <th class="py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php 
                            $pendingLogs = array_filter($sessionLogs, function($l) {
                                return ($l['status'] ?? 'Pending') === 'Pending';
                            });
                            foreach ($pendingLogs as $log): 
                                $courseTitle = $log['courseId'];
                                if (isset($courses)) {
                                    foreach ($courses as $c) {
                                        if ($c['id'] === $log['courseId']) {
                                            $courseTitle = $c['title'];
                                            break;
                                        }
                                    }
                                }
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($log['lecturerName']) ?></span>
                                        <span class="text-[10px] text-slate-500 block">ID: <?= htmlspecialchars($log['lecturerId']) ?></span>
                                    </td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['date']) ?></td>
                                    <td class="py-3 font-semibold text-slate-200"><?= htmlspecialchars($courseTitle) ?></td>
                                    <td class="py-3 text-slate-350"><?= htmlspecialchars($log['lesson']) ?></td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['workedHours']) ?></td>
                                    <td class="py-3 text-center font-mono text-slate-300 font-bold"><?= htmlspecialchars($log['studentCount']) ?></td>
                                    <td class="py-3 text-right">
                                        <div class="flex gap-2 justify-end">
                                            <button 
                                                onclick="openApproveSessionModal('<?= $log['id'] ?>', '<?= htmlspecialchars($log['lecturerName'], ENT_QUOTES) ?>', '<?= htmlspecialchars($log['lesson'], ENT_QUOTES) ?>', '<?= htmlspecialchars($log['workedHours'], ENT_QUOTES) ?>')"
                                                class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-slate-950 rounded text-xs font-semibold font-sans transition"
                                            >
                                                Approve
                                            </button>
                                            <button 
                                                onclick="handleSessionRejection('<?= $log['id'] ?>')"
                                                class="px-2.5 py-1 bg-rose-605 hover:bg-rose-500 text-white rounded text-xs font-semibold font-sans transition"
                                            >
                                                Reject
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pendingLogs)): ?>
                                <tr><td colspan="7" class="py-8 text-center text-slate-500 font-medium">No pending lecturer session logs to audit.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Audit History Logs -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel mt-6">
                <h3 class="font-bold text-sm mb-4 text-white">Audited Session History</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left font-sans">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Lecturer</th>
                                <th class="py-2.5">Date</th>
                                <th class="py-2.5">Course Offer</th>
                                <th class="py-2.5">Lesson/Topic</th>
                                <th class="py-2.5 font-mono">Hours</th>
                                <th class="py-2.5 text-center font-mono">Students</th>
                                <th class="py-2.5 text-right">Audit Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php 
                            $auditedLogs = array_filter($sessionLogs, function($l) {
                                return ($l['status'] ?? 'Pending') !== 'Pending';
                            });
                            usort($auditedLogs, function($a, $b) {
                                return strcmp($b['createdAt'], $a['createdAt']);
                            });
                            foreach ($auditedLogs as $log): 
                                $courseTitle = $log['courseId'];
                                if (isset($courses)) {
                                    foreach ($courses as $c) {
                                        if ($c['id'] === $log['courseId']) {
                                            $courseTitle = $c['title'];
                                            break;
                                        }
                                    }
                                }
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3 font-bold text-slate-200"><?= htmlspecialchars($log['lecturerName']) ?></td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['date']) ?></td>
                                    <td class="py-3 font-semibold text-slate-200"><?= htmlspecialchars($courseTitle) ?></td>
                                    <td class="py-3 text-slate-350"><?= htmlspecialchars($log['lesson']) ?></td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['workedHours']) ?></td>
                                    <td class="py-3 text-center font-mono text-slate-300"><?= htmlspecialchars($log['studentCount']) ?></td>
                                    <td class="py-3 text-right">
                                        <?php if ($log['status'] === 'Approved'): ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Approved (Rs. <?= number_format($log['approvedAmount'] ?? 0) ?>)</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/10 text-rose-450 border border-rose-500/20">Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($auditedLogs)): ?>
                                <tr><td colspan="7" class="py-8 text-center text-slate-500 font-medium">No audited session logs history.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Announcements -->
        <div id="tab-content-announcements" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Broadcast Announcements Center</h1>
                <p class="text-slate-400 text-sm mt-1">Publish academy-wide announcements and specify candidate targets.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Log list -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300">Broadcast logs</h3>
                    <div class="space-y-3">
                        <?php foreach ($announcements as $ann): ?>
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 glass-panel text-xs">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-slate-200 block text-sm"><?= htmlspecialchars($ann['title']) ?></span>
                                    <div class="flex items-center gap-3">
                                        <span class="text-[10px] font-mono text-slate-500">Target: <?= htmlspecialchars($ann['targetRole']) ?> &bull; <?= htmlspecialchars($ann['type']) ?></span>
                                        <button onclick="deleteAnnouncement('<?= htmlspecialchars($ann['id']) ?>')" class="p-1 hover:text-red-400 text-slate-500 transition-colors cursor-pointer" title="Delete Broadcast Log">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                                <p class="text-slate-400 leading-relaxed"><?= htmlspecialchars($ann['content']) ?></p>
                                <span class="text-[9px] text-slate-500 font-mono block mt-2">Dispatched by: <?= htmlspecialchars($ann['senderName']) ?> &bull; <?= substr($ann['sentAt'], 0, 10) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Add announcements form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-805 pb-3">Draft Broadcast</h3>
                    <form onsubmit="handleAnnouncementSubmit(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Headline Title</label>
                            <input type="text" id="ann-title" placeholder="e.g. Schedule Updates" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Target Persona Range</label>
                            <select id="ann-target" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="All">All Portal Users</option>
                                <option value="Lecturer">Lecturers Faculty Only</option>
                                <option value="Student">Students Only</option>
                                <option value="Marketers">Marketers Affiliates Only</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Broadcast Channel Mode</label>
                            <select id="ann-type" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="Announcement">Standard In-App Banner</option>
                                <option value="Email">Bulk Corporate Email</option>
                                <option value="SMS">SMS Text Routing</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Broadcast content body</label>
                            <textarea id="ann-content" rows="5" placeholder="Write message..." class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded text-xs uppercase tracking-wide">
                            Broadcast Message
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Revenues -->
        <div id="tab-content-revenues" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Institutional Revenue Summary</h1>
                <p class="text-slate-400 text-sm mt-1">Real-time summaries of certified payment flows, bank transfers, and payouts.</p>
            </div>

            <!-- Stats grid -->
            <div class="grid grid-cols-1 sm:grid-cols-<?= in_array("slips", $allowedFeatures) ? '4' : '3' ?> gap-6">
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL REVENUE (LKR)</span>
                        <span class="text-2xl font-black text-white mt-1 block font-mono">Rs. <?= number_format($totalRevenue) ?></span>
                    </div>
                    <i data-lucide="banknote" class="w-8 h-8 text-emerald-500"></i>
                </div>
                <?php if (in_array("slips", $allowedFeatures)): ?>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">AWAITING VERIFY</span>
                        <span class="text-2xl font-black text-amber-500 mt-1 block font-mono"><?= $awaitingSlipsCount ?> Slips</span>
                    </div>
                    <i data-lucide="clock" class="w-8 h-8 text-amber-500"></i>
                </div>
                <?php endif; ?>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL PAYOUTS PAID</span>
                        <span class="text-2xl font-black text-emerald-400 mt-1 block font-mono">Rs. <?= number_format($totalPayoutsPaid) ?></span>
                    </div>
                    <i data-lucide="check-circle" class="w-8 h-8 text-emerald-400"></i>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">PAYOUTS PENDING</span>
                        <span class="text-2xl font-black text-rose-400 mt-1 block font-mono">Rs. <?= number_format($totalPayoutsPending) ?></span>
                    </div>
                    <i data-lucide="alert-triangle" class="w-8 h-8 text-rose-400"></i>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel">
                <h3 class="font-bold text-sm mb-4 text-white">Monthly Certified Cash Flow</h3>
                <div class="h-80 w-full relative">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tab: Slips Audit -->
        <?php if (in_array("slips", $allowedFeatures)): ?>
        <div id="tab-content-slips" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Bank Slips Verification Desk</h1>
                <p class="text-slate-400 text-sm mt-1">Audit manual receipts. Approving bank slips activates student enrollment logs instantly.</p>
            </div>

            <!-- Slips Log Table -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Pending Slips Reconciliation</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Date Submitted</th>
                                <th class="py-2.5">Student</th>
                                <th class="py-2.5">Course Syllabus</th>
                                <th class="py-2.5">Wire Bank</th>
                                <th class="py-2.5">Amount</th>
                                <th class="py-2.5 text-right">Audit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php 
                            $pendingPayments = array_filter($payments, function($p) { return $p['status'] === 'Pending'; });
                            foreach ($pendingPayments as $p): ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3 font-mono"><?= substr($p['createdAt'], 0, 10) ?></td>
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($p['studentName']) ?></span>
                                        <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($p['studentEmail']) ?></span>
                                    </td>
                                    <td class="py-3"><?= htmlspecialchars($p['courseTitle']) ?></td>
                                    <td class="py-3 font-mono"><?= htmlspecialchars($p['bankName']) ?> &bull; <?= htmlspecialchars($p['paymentMethod']) ?></td>
                                    <td class="py-3 font-mono font-bold text-emerald-400">Rs. <?= number_format($p['amount']) ?></td>
                                    <td class="py-3 text-right">
                                        <button 
                                            onclick="openSlipVerification(<?= htmlspecialchars(json_encode($p)) ?>)"
                                            class="px-3 py-1.5 bg-blue-600 hover:opacity-90 rounded font-semibold text-white"
                                        >
                                            Evaluate Slip
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pendingPayments)): ?>
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">All student payment transfers are reconciled cleanly.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Verification Drawer modal -->
            <div id="verify-slip-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-lg glass-panel flex flex-col max-h-[85vh]">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-base text-white">Reconciliation: Audit Student Payment</h3>
                        <button onclick="closeSlipVerification()" class="text-slate-400 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1">
                        <div class="grid grid-cols-2 gap-4 bg-slate-900 border border-slate-800 p-3 rounded">
                            <div>
                                <span class="text-slate-500 block font-mono text-[9px]">STUDENT NAME</span>
                                <span id="audit-student-name" class="font-bold text-slate-200"></span>
                            </div>
                            <div>
                                <span class="text-slate-500 block font-mono text-[9px]">PAYMENT VALUE</span>
                                <span id="audit-amount" class="font-bold text-emerald-400"></span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-slate-500 block font-mono text-[9px]">TARGET COURSE</span>
                                <span id="audit-course" class="font-bold text-slate-200"></span>
                            </div>
                        </div>

                        <!-- Student Profile Details Panel -->
                        <div class="bg-slate-900 border border-slate-800 p-3 rounded space-y-2">
                            <span class="text-blue-400 block font-bold text-[10px] uppercase tracking-wider border-b border-slate-800 pb-1 flex items-center gap-1.5">
                                <i data-lucide="user" class="w-3.5 h-3.5"></i>
                                Student Profile Details
                            </span>
                            <div class="grid grid-cols-2 gap-2 text-[11px]">
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">SYSTEM USERNAME</span>
                                    <span id="audit-student-username" class="text-slate-200 font-semibold font-mono">-</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">EMAIL ADDRESS</span>
                                    <span id="audit-student-email" class="text-slate-200 font-semibold font-mono break-all">-</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">PHONE NUMBER</span>
                                    <span id="audit-student-phone" class="text-slate-200 font-semibold">-</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">NIC NUMBER</span>
                                    <span id="audit-student-nic" class="text-slate-200 font-semibold font-mono">-</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">REGISTERED BY</span>
                                    <span id="audit-student-registeredby" class="text-slate-200 font-semibold">-</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block font-mono text-[9px]">COUNTRY / STATUS</span>
                                    <span id="audit-student-country-status" class="text-slate-200 font-semibold">-</span>
                                </div>
                                <div class="col-span-2">
                                    <span class="text-slate-500 block font-mono text-[9px]">REGISTRATION DATE</span>
                                    <span id="audit-student-joined" class="text-slate-200 font-semibold font-mono">-</span>
                                </div>
                            </div>
                        </div>

                        <!-- Image display -->
                        <div>
                            <span class="text-slate-500 block font-mono text-[9px] mb-1">RECEIPT FILE SLIP</span>
                            <div class="p-2 bg-slate-900 rounded border border-slate-800 text-center">
                                <a id="audit-slip-link" href="#" target="_blank" class="text-blue-400 underline font-mono cursor-pointer mb-2 block text-center">View Full Size Uploaded Image</a>
                                <div class="bg-black/50 aspect-video rounded overflow-hidden flex items-center justify-center border border-slate-850">
                                    <img id="audit-slip-preview" class="max-h-full max-w-full object-contain" />
                                    <i id="audit-slip-placeholder" data-lucide="image" class="w-10 h-10 text-slate-600 animate-pulse hidden"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Transaction ID Form -->
                        <form onsubmit="handleApprovePayment(event)" class="space-y-4 pt-3 border-t border-slate-800">
                            <input type="hidden" id="audit-pay-id" />
                            <div>
                                <label class="text-slate-400 block mb-1">Official Bank Transaction Reference ID</label>
                                <input 
                                    type="text" 
                                    id="audit-txn-id" 
                                    placeholder="e.g. TXN998299401" 
                                    class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" 
                                    required 
                                />
                            </div>

                            <div class="flex gap-2 justify-end">
                                <button 
                                    type="button" 
                                    onclick="handleRejectPayment()" 
                                    class="px-4 py-2 bg-rose-600/10 border border-rose-500/20 text-rose-400 rounded hover:bg-rose-600 hover:text-white"
                                >
                                    Reject Slip
                                </button>
                                <button 
                                    type="submit" 
                                    class="px-4 py-2 bg-emerald-600 text-slate-950 font-bold rounded hover:opacity-90"
                                >
                                    Verify & Activate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab: Marketer Commissions -->
        <div id="tab-content-marketer-commissions" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Marketer Course & Service Commissions</h1>
                <p class="text-slate-400 text-sm mt-1">Configure manual LKR commission payouts earned by affiliate marketers for each course enrollment and service subscription.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Course & Service List with Commission Info -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Course Commissions Registry</h3>
                    <div class="space-y-3 mb-8">
                        <?php foreach ($courses as $c): 
                            $comm = isset($c['marketerCommission']) ? (float)$c['marketerCommission'] : 0.0;
                        ?>
                            <div class="p-4 bg-slate-900 rounded-lg border border-slate-800 hover:border-slate-750 transition flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 text-xs">
                                <div class="flex items-center gap-3">
                                    <img src="<?= htmlspecialchars(!empty($c['thumbnailUrl']) ? $c['thumbnailUrl'] : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600') ?>" class="w-10 h-10 object-cover rounded border border-slate-800" />
                                    <div>
                                        <h4 class="font-bold text-sm text-slate-100"><?= htmlspecialchars($c['title']) ?></h4>
                                        <p class="text-slate-400 font-mono">Price: Rs. <?= number_format($c['price'], 2) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
                                    <div>
                                        <span class="text-[10px] text-slate-500 block uppercase font-mono">Marketer Commission</span>
                                        <span class="text-sm font-bold font-mono text-emerald-450">Rs. <?= number_format($comm, 2) ?></span>
                                    </div>
                                    <button 
                                        onclick='openCommissionEditor(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>)'
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded text-xs font-semibold transition shrink-0"
                                    >
                                        Edit Rate
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($courses)): ?>
                            <p class="text-slate-500 italic text-center py-4">No courses registered in the system.</p>
                        <?php endif; ?>
                    </div>

                    <h3 class="font-bold text-sm mb-4 text-white border-t border-slate-800 pt-6">Service Commissions Registry</h3>
                    <div class="space-y-3">
                        <?php foreach ($services as $srv): 
                            $commOneMonth = isset($srv['marketerCommission_one_month']) ? (float)$srv['marketerCommission_one_month'] : 0.0;
                            $commLifetime = isset($srv['marketerCommission_lifetime']) ? (float)$srv['marketerCommission_lifetime'] : 0.0;
                        ?>
                            <div class="p-4 bg-slate-900 rounded-lg border border-slate-800 hover:border-slate-750 transition flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 text-xs">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-950 border border-blue-800 text-blue-400 rounded flex items-center justify-center shrink-0">
                                        <i data-lucide="message-square" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-slate-100"><?= htmlspecialchars($srv['title']) ?></h4>
                                        <p class="text-slate-400 font-mono">
                                            1 Month: Rs. <?= number_format($srv['price_one_month'], 2) ?> | 
                                            Lifetime: Rs. <?= number_format($srv['price_lifetime'], 2) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
                                    <div class="text-right">
                                        <span class="text-[10px] text-slate-500 block uppercase font-mono">Marketer Commission</span>
                                        <span class="text-[11px] font-semibold font-mono text-emerald-450 block">
                                            1 Mo: Rs. <?= number_format($commOneMonth, 2) ?>
                                        </span>
                                        <span class="text-[11px] font-semibold font-mono text-emerald-400 block">
                                            Life: Rs. <?= number_format($commLifetime, 2) ?>
                                        </span>
                                    </div>
                                    <button 
                                        onclick='openServiceCommissionEditor(<?= htmlspecialchars(json_encode($srv), ENT_QUOTES, 'UTF-8') ?>)'
                                        class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded text-xs font-semibold transition shrink-0"
                                    >
                                        Edit Rate
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($services)): ?>
                            <p class="text-slate-500 italic text-center py-4">No services registered in the system.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Update Commission Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="commission-form-header" class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Configure Commission</h3>
                    
                    <div id="commission-editor-select-prompt" class="p-6 text-center text-slate-500 border border-dashed border-slate-850 rounded-lg">
                        <i data-lucide="percent" class="w-8 h-8 mx-auto text-slate-700 mb-2"></i>
                        <p>Select a course or service on the left to configure its marketer commission.</p>
                    </div>

                    <form id="commission-editor-form" onsubmit="handleCommissionSubmit(event)" class="space-y-4 hidden">
                        <input type="hidden" id="comm-course-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Offering Title</label>
                            <input type="text" id="comm-course-title" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white opacity-60" readonly />
                        </div>
                        <div id="course-price-container">
                            <label class="text-slate-400 block mb-1">Course Price (LKR)</label>
                            <input type="text" id="comm-course-price" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white opacity-60" readonly />
                        </div>
                        <div id="course-commission-container">
                            <label class="text-slate-400 block mb-1">Marketer Commission Payout (LKR)</label>
                            <input type="number" id="comm-marketer-amount" placeholder="e.g. 2500" class="w-full bg-slate-900 border border-slate-855 rounded px-2.5 py-2 text-white font-mono text-sm" min="0" />
                            <p class="text-slate-500 text-[10px] mt-1">Specify the manual flat cash commission (in LKR) awarded to the marketer upon successful student payment verification.</p>
                        </div>

                        <!-- Service commission inputs -->
                        <div id="service-commission-container" class="hidden space-y-4">
                            <div>
                                <div class="text-slate-400 block mb-1">One Month Price: <span id="lbl-srv-price-1mo" class="text-slate-300 font-mono"></span></div>
                                <label class="text-slate-400 block mb-1">One Month Marketer Commission (LKR)</label>
                                <input type="number" id="comm-srv-marketer-1mo" placeholder="e.g. 1000" class="w-full bg-slate-900 border border-slate-855 rounded px-2.5 py-2 text-white font-mono text-sm" min="0" />
                            </div>
                            <div>
                                <div class="text-slate-400 block mb-1">Lifetime Price: <span id="lbl-srv-price-life" class="text-slate-300 font-mono"></span></div>
                                <label class="text-slate-400 block mb-1">Lifetime Marketer Commission (LKR)</label>
                                <input type="number" id="comm-srv-marketer-life" placeholder="e.g. 3000" class="w-full bg-slate-900 border border-slate-855 rounded px-2.5 py-2 text-white font-mono text-sm" min="0" />
                            </div>
                            <p class="text-slate-500 text-[10px] mt-1">Specify the manual flat cash commission (in LKR) awarded to the marketer for each subscription plan.</p>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="button" onclick="cancelCommissionEditing()" class="flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold">Cancel</button>
                            <button type="submit" class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded">Save Commission</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Tab: Promote Students -->
        <div id="tab-content-promote-students" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Student Promotion Console</h1>
                <p class="text-slate-400 text-sm mt-1">Convert dynamic student candidates into active marketing affiliates (Marketers role) and assign system credentials.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Registered Student Candidate Profiles</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Name / Email</th>
                                <th class="py-2.5">Mobile Contact</th>
                                <th class="py-2.5">Attributed Marketer</th>
                                <th class="py-2.5">Enrollment Status</th>
                                <th class="py-2.5 text-right">Promotion Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($promotableStudents as $stu): 
                                $attMkt = 'None';
                                if (isset($stu['registeredByName'])) {
                                    $attMkt = $stu['registeredByName'];
                                }
                                
                                $enrollStatus = 'No Course Enrolled';
                                foreach ($enrollments as $e) {
                                    if ($e['studentId'] === $stu['id']) {
                                        $enrollStatus = $e['status'];
                                        break;
                                    }
                                }
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($stu['fullName']) ?></span>
                                        <span class="text-[10px] text-slate-500 font-mono block">ID: <?= htmlspecialchars($stu['id']) ?> | Email: <?= htmlspecialchars($stu['email']) ?></span>
                                    </td>
                                    <td class="py-3 text-slate-355 font-mono"><?= htmlspecialchars(!empty($stu['phone']) ? $stu['phone'] : '-') ?></td>
                                    <td class="py-3 text-slate-300"><?= htmlspecialchars($attMkt) ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $enrollStatus === 'Active' ? 'bg-[#10b981]/15 text-[#10b981] border border-[#10b981]/20' : ($enrollStatus === 'Pending' ? 'bg-amber-500/15 text-amber-400 border border-amber-500/20' : 'bg-slate-800 text-slate-450') ?>">
                                            <?= htmlspecialchars($enrollStatus) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button 
                                            onclick="promoteStudentToMarketer('<?= $stu['id'] ?>', '<?= htmlspecialchars($stu['fullName'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($stu['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>')"
                                            class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-slate-100 rounded text-xs font-semibold flex items-center gap-1.5 ml-auto"
                                        >
                                            <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                                            <span>Promote to Marketer</span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($promotableStudents)): ?>
                                <tr><td colspan="5" class="py-4 text-center text-slate-500">No student profiles found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Promote Student Modal -->
            <div id="promote-student-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white font-sans flex items-center gap-2">
                            <i data-lucide="user-check" class="w-4 h-4 text-blue-400"></i>
                            <span>Promote Student to Marketer</span>
                        </h3>
                        <button onclick="closePromoteModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4 font-sans" id="promote-student-desc"></p>
                    
                    <form onsubmit="handleConfirmPromotion(event)" class="space-y-4">
                        <input type="hidden" id="promote-student-id" />
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans">Username (Autoconverted to MRN)</label>
                            <input type="text" id="promote-username" placeholder="e.g. MRN 110" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-mono text-sm focus:border-blue-500 focus:outline-none" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans">Set Password / Key</label>
                            <div class="relative flex items-center">
                                <input type="password" id="promote-password" placeholder="Set password for marketer account" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 pr-10 text-white font-mono text-sm focus:border-blue-500 focus:outline-none" required />
                                <button type="button" onclick="togglePasswordVisibility('promote-password', this)" class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closePromoteModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded hover:text-white transition text-xs font-semibold">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-xs font-bold text-white rounded transition">Confirm Promotion</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Divided Payments -->
        <?php if (in_array("divided-payments", $allowedFeatures)): 
            // Gather all students
            $studentUsersForDivided = array_filter($users, function($u) {
                return isset($u['role']) && $u['role'] === 'Student';
            });

            // Helper function to resolve payment type
            if (!function_exists('resolveStudentPaymentType')) {
                function resolveStudentPaymentType($student, $payments) {
                    $pType = isset($student['paymentType']) ? $student['paymentType'] : '';
                    if ($pType === 'Half' || $pType === 'Installment') {
                        return 'Half';
                    }
                    if ($pType === 'Full') {
                        return 'Full';
                    }
                    // Fallback search in payments
                    foreach ($payments as $p) {
                        if ($p['studentId'] === $student['id']) {
                            if ($p['paymentType'] === 'Half' || $p['paymentType'] === 'Installment') {
                                return 'Half';
                            }
                        }
                    }
                    return 'Full';
                }
            }

            $fullPaymentStudents = [];
            $halfPaymentStudents = [];

            foreach ($studentUsersForDivided as $student) {
                $pType = resolveStudentPaymentType($student, $payments);
                if ($pType === 'Half') {
                    $halfPaymentStudents[] = $student;
                } else {
                    $fullPaymentStudents[] = $student;
                }
            }
        ?>
        <div id="tab-content-divided-payments" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Payment Splits Tracking</h1>
                    <p class="text-slate-400 text-sm mt-1 font-sans">Monitor students by payment classification. Side-by-side visualization of paid-in-full accounts versus installment/partial setups.</p>
                </div>
                <div class="flex items-center gap-2 bg-slate-950/60 p-1.5 rounded-xl border border-slate-900">
                    <button onclick="togglePaymentSplitView('both')" id="split-tab-btn-both" class="px-3 py-1.5 rounded-lg bg-blue-600/15 border border-blue-500/40 text-xs font-semibold flex items-center gap-1.5 transition duration-200 text-blue-400 shadow-lg shadow-blue-500/5">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                        <span>Split View</span>
                    </button>
                    <button onclick="togglePaymentSplitView('full')" id="split-tab-btn-full" class="px-3 py-1.5 rounded-lg bg-slate-900/40 hover:bg-slate-900 border border-slate-800/80 text-xs font-semibold flex items-center gap-2 transition duration-200 text-slate-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span>Full: <?= count($fullPaymentStudents) ?></span>
                    </button>
                    <button onclick="togglePaymentSplitView('half')" id="split-tab-btn-half" class="px-3 py-1.5 rounded-lg bg-slate-900/40 hover:bg-slate-900 border border-slate-800/80 text-xs font-semibold flex items-center gap-2 transition duration-200 text-slate-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <span>Half: <?= count($halfPaymentStudents) ?></span>
                    </button>
                </div>
            </div>

            <!-- Split View Layout -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                
                <!-- Left Column: Full Payment -->
                <div id="card-payment-split-full" class="bg-slate-950 p-5 rounded-xl border border-slate-800/80 hover:border-emerald-500/30 transition-all duration-300 glass-panel min-w-0 flex flex-col relative overflow-hidden group xl:col-span-1">
                    <div class="absolute -right-8 -top-8 w-24 h-24 bg-emerald-500/5 rounded-full blur-xl group-hover:scale-150 transition-transform duration-500 pointer-events-none"></div>
                    <div class="flex items-center justify-between mb-4 border-b border-slate-900 pb-3 relative z-10">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 bg-emerald-500/10 text-emerald-400 rounded-lg">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-sm text-white">Full Payment Accounts</h3>
                                <p class="text-[10px] text-slate-500">Students registered with paid-in-full structure</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mr-1">
                                <?= count($fullPaymentStudents) ?> Students
                            </span>
                            <button type="button" id="btn-collapse-full" onclick="toggleCardCollapse('full')" class="p-1.5 hover:bg-slate-900 rounded border border-slate-800/80 transition" title="Collapse panel">
                                <i data-lucide="chevron-up" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>
                            </button>
                            <button type="button" id="btn-max-full" onclick="toggleCardMaximize('full')" class="p-1.5 hover:bg-slate-900 rounded border border-slate-800/80 transition" title="Maximize panel">
                                <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>
                            </button>
                        </div>
                    </div>

                    <div id="container-table-full" class="overflow-x-auto transition-all duration-300">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-900 text-slate-500 font-mono uppercase text-[9px] tracking-wider">
                                    <th class="py-2.5">Student</th>
                                    <th class="py-2.5">Enrolled Offering</th>
                                    <th class="py-2.5">Paid Amount</th>
                                    <th class="py-2.5 text-right">Registered</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60">
                                <?php foreach ($fullPaymentStudents as $student): 
                                    // Resolve enrollments and purchase details
                                    $enrolledItems = [];
                                    foreach ($enrollments as $e) {
                                        if ($e['studentId'] === $student['id']) {
                                            foreach ($courses as $c) {
                                                if ($c['id'] === $e['courseId']) {
                                                    $enrolledItems[] = htmlspecialchars($c['title']);
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    if (isset($db['service_purchases'])) {
                                        foreach ($db['service_purchases'] as $sp) {
                                            if (isset($sp['buyerId']) && $sp['buyerId'] === $student['id']) {
                                                foreach ($services as $srv) {
                                                    if ($srv['id'] === $sp['serviceId']) {
                                                        $enrolledItems[] = htmlspecialchars($srv['title']) . ' (' . htmlspecialchars($sp['plan']) . ')';
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    $offeringsStr = empty($enrolledItems) ? '<span class="text-slate-600 italic">No Enrolled Course</span>' : implode(', ', $enrolledItems);

                                    // Resolve payments
                                    $approvedAmt = 0;
                                    $pendingAmt = 0;
                                    foreach ($payments as $p) {
                                        if ($p['studentId'] === $student['id']) {
                                            if ($p['status'] === 'Approved') {
                                                $approvedAmt += (float)$p['amount'];
                                            } elseif ($p['status'] === 'Pending') {
                                                $pendingAmt += (float)$p['amount'];
                                            }
                                        }
                                    }
                                ?>
                                    <tr class="cursor-pointer hover:bg-slate-900/60 transition-all duration-150" onclick="inspectDirectoryProfile('<?= htmlspecialchars($student['id']) ?>')">
                                        <td class="py-3 pr-2">
                                            <span class="font-semibold text-slate-200 block truncate max-w-[150px]" title="<?= htmlspecialchars($student['fullName']) ?>"><?= htmlspecialchars($student['fullName']) ?></span>
                                            <span class="text-[9px] text-slate-500 font-mono block truncate max-w-[150px]"><?= htmlspecialchars($student['username'] ?? '') ?></span>
                                        </td>
                                        <td class="py-3 text-slate-400 pr-2">
                                            <div class="line-clamp-2 max-w-[180px]" title="<?= strip_tags($offeringsStr) ?>"><?= $offeringsStr ?></div>
                                        </td>
                                        <td class="py-3 font-mono">
                                            <span class="font-bold text-emerald-400">Rs. <?= number_format($approvedAmt) ?></span>
                                            <?php if ($pendingAmt > 0): ?>
                                                <span class="text-[9px] text-amber-500 block" title="Verification pending">+Rs. <?= number_format($pendingAmt) ?> pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right font-mono text-slate-500 text-[10px]">
                                            <?= date('Y-m-d', strtotime($student['createdAt'] ?? date('c'))) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($fullPaymentStudents)): ?>
                                    <tr><td colspan="4" class="py-6 text-center text-slate-600 italic">No full payment student records.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right Column: Half Payment -->
                <div id="card-payment-split-half" class="bg-slate-950 p-5 rounded-xl border border-slate-800/80 hover:border-amber-500/30 transition-all duration-300 glass-panel min-w-0 flex flex-col relative overflow-hidden group xl:col-span-1">
                    <div class="absolute -right-8 -top-8 w-24 h-24 bg-amber-500/5 rounded-full blur-xl group-hover:scale-150 transition-transform duration-500 pointer-events-none"></div>
                    <div class="flex items-center justify-between mb-4 border-b border-slate-900 pb-3 relative z-10">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 bg-amber-500/10 text-amber-400 rounded-lg">
                                <i data-lucide="percent" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-sm text-white">Half Payment Accounts</h3>
                                <p class="text-[10px] text-slate-500">Students registered with partial/installment structure</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono bg-amber-500/10 text-amber-400 border border-amber-500/20 mr-1">
                                <?= count($halfPaymentStudents) ?> Students
                            </span>
                            <button type="button" id="btn-collapse-half" onclick="toggleCardCollapse('half')" class="p-1.5 hover:bg-slate-900 rounded border border-slate-800/80 transition" title="Collapse panel">
                                <i data-lucide="chevron-up" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>
                            </button>
                            <button type="button" id="btn-max-half" onclick="toggleCardMaximize('half')" class="p-1.5 hover:bg-slate-900 rounded border border-slate-800/80 transition" title="Maximize panel">
                                <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>
                            </button>
                        </div>
                    </div>

                    <div id="container-table-half" class="overflow-x-auto transition-all duration-300">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-900 text-slate-500 font-mono uppercase text-[9px] tracking-wider">
                                    <th class="py-2.5">Student</th>
                                    <th class="py-2.5">Enrolled Offering</th>
                                    <th class="py-2.5">Paid Amount</th>
                                    <th class="py-2.5 text-right">Registered</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60">
                                <?php foreach ($halfPaymentStudents as $student): 
                                    // Resolve enrollments and purchase details
                                    $enrolledItems = [];
                                    foreach ($enrollments as $e) {
                                        if ($e['studentId'] === $student['id']) {
                                            foreach ($courses as $c) {
                                                if ($c['id'] === $e['courseId']) {
                                                    $enrolledItems[] = htmlspecialchars($c['title']);
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                    if (isset($db['service_purchases'])) {
                                        foreach ($db['service_purchases'] as $sp) {
                                            if (isset($sp['buyerId']) && $sp['buyerId'] === $student['id']) {
                                                foreach ($services as $srv) {
                                                    if ($srv['id'] === $sp['serviceId']) {
                                                        $enrolledItems[] = htmlspecialchars($srv['title']) . ' (' . htmlspecialchars($sp['plan']) . ')';
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    $offeringsStr = empty($enrolledItems) ? '<span class="text-slate-600 italic">No Enrolled Course</span>' : implode(', ', $enrolledItems);

                                    // Resolve payments
                                    $approvedAmt = 0;
                                    $pendingAmt = 0;
                                    foreach ($payments as $p) {
                                        if ($p['studentId'] === $student['id']) {
                                            if ($p['status'] === 'Approved') {
                                                $approvedAmt += (float)$p['amount'];
                                            } elseif ($p['status'] === 'Pending') {
                                                $pendingAmt += (float)$p['amount'];
                                            }
                                        }
                                    }
                                ?>
                                    <tr class="cursor-pointer hover:bg-slate-900/60 transition-all duration-150" onclick="inspectDirectoryProfile('<?= htmlspecialchars($student['id']) ?>')">
                                        <td class="py-3 pr-2">
                                            <span class="font-semibold text-slate-200 block truncate max-w-[150px]" title="<?= htmlspecialchars($student['fullName']) ?>"><?= htmlspecialchars($student['fullName']) ?></span>
                                            <span class="text-[9px] text-slate-500 font-mono block truncate max-w-[150px]"><?= htmlspecialchars($student['username'] ?? '') ?></span>
                                            <?php if (!empty($student['dueDate'])): ?>
                                                <span class="px-1.5 py-0.5 rounded text-[8px] font-mono bg-amber-500/10 text-amber-400 border border-amber-500/20 mt-1 inline-block">
                                                    Due: <?= htmlspecialchars($student['dueDate']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-slate-400 pr-2">
                                            <div class="line-clamp-2 max-w-[180px]" title="<?= strip_tags($offeringsStr) ?>"><?= $offeringsStr ?></div>
                                        </td>
                                        <td class="py-3 font-mono">
                                            <span class="font-bold text-amber-400">Rs. <?= number_format($approvedAmt) ?></span>
                                            <?php if ($pendingAmt > 0): ?>
                                                <span class="text-[9px] text-amber-500 block" title="Verification pending">+Rs. <?= number_format($pendingAmt) ?> pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right font-mono text-slate-500 text-[10px]">
                                            <?= date('Y-m-d', strtotime($student['createdAt'] ?? date('c'))) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($halfPaymentStudents)): ?>
                                    <tr><td colspan="4" class="py-6 text-center text-slate-600 italic">No half payment student records.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            
            <!-- Payment Splits Controls Script -->
            <script>
                function togglePaymentSplitView(mode) {
                    const cardFull = document.getElementById('card-payment-split-full');
                    const cardHalf = document.getElementById('card-payment-split-half');
                    const btnFull = document.getElementById('split-tab-btn-full');
                    const btnHalf = document.getElementById('split-tab-btn-half');
                    const btnBoth = document.getElementById('split-tab-btn-both');
                    
                    if (!cardFull || !cardHalf || !btnFull || !btnHalf || !btnBoth) return;
                    
                    // Reset tab buttons classes
                    btnFull.className = "px-3 py-1.5 rounded-lg bg-slate-900/40 hover:bg-slate-900 border border-slate-800/80 text-xs font-semibold flex items-center gap-2 transition duration-200 text-slate-400";
                    btnHalf.className = "px-3 py-1.5 rounded-lg bg-slate-900/40 hover:bg-slate-900 border border-slate-800/80 text-xs font-semibold flex items-center gap-2 transition duration-200 text-slate-400";
                    btnBoth.className = "px-3 py-1.5 rounded-lg bg-slate-900/40 hover:bg-slate-900 border border-slate-800/80 text-xs font-semibold flex items-center gap-2 transition duration-200 text-slate-400";
                    
                    if (mode === 'full') {
                        // Maximize Full, Hide Half
                        cardFull.style.display = 'flex';
                        cardFull.style.gridColumn = 'span 2 / span 2';
                        
                        cardHalf.style.display = 'none';
                        
                        btnFull.className = "px-3 py-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/50 text-xs font-semibold flex items-center gap-2 transition duration-200 text-emerald-400 shadow-lg shadow-emerald-500/5";
                        
                        updateMaximizeIcon('full', true);
                        updateMaximizeIcon('half', false);
                    } else if (mode === 'half') {
                        // Maximize Half, Hide Full
                        cardHalf.style.display = 'flex';
                        cardHalf.style.gridColumn = 'span 2 / span 2';
                        
                        cardFull.style.display = 'none';
                        
                        btnHalf.className = "px-3 py-1.5 rounded-lg bg-amber-500/10 border border-amber-500/50 text-xs font-semibold flex items-center gap-2 transition duration-200 text-amber-400 shadow-lg shadow-amber-500/5";
                        
                        updateMaximizeIcon('half', true);
                        updateMaximizeIcon('full', false);
                    } else {
                        // Restore both (Split View)
                        cardFull.style.display = 'flex';
                        cardFull.style.gridColumn = '';
                        
                        cardHalf.style.display = 'flex';
                        cardHalf.style.gridColumn = '';
                        
                        btnBoth.className = "px-3 py-1.5 rounded-lg bg-blue-600/15 border border-blue-500/40 text-xs font-semibold flex items-center gap-1.5 transition duration-200 text-blue-400 shadow-lg shadow-blue-500/5";
                        
                        updateMaximizeIcon('full', false);
                        updateMaximizeIcon('half', false);
                    }
                }
                
                function toggleCardMaximize(type) {
                    const card = document.getElementById(`card-payment-split-${type}`);
                    if (!card) return;
                    if (card.style.gridColumn === 'span 2 / span 2') {
                        togglePaymentSplitView('both');
                    } else {
                        togglePaymentSplitView(type);
                    }
                }
                
                function updateMaximizeIcon(type, isMaximized) {
                    const btn = document.getElementById(`btn-max-${type}`);
                    if (!btn) return;
                    if (isMaximized) {
                        btn.innerHTML = `<i data-lucide="minimize-2" class="w-3.5 h-3.5 text-blue-400"></i>`;
                        btn.title = "Restore split view";
                    } else {
                        btn.innerHTML = `<i data-lucide="maximize-2" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>`;
                        btn.title = "Maximize this panel";
                    }
                    if (window.lucide) {
                        lucide.createIcons();
                    }
                }
                
                function toggleCardCollapse(type) {
                    const container = document.getElementById(`container-table-${type}`);
                    const btn = document.getElementById(`btn-collapse-${type}`);
                    if (!container || !btn) return;
                    
                    const isCollapsed = container.style.display === 'none';
                    if (isCollapsed) {
                        container.style.display = '';
                        btn.innerHTML = `<i data-lucide="chevron-up" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>`;
                        btn.title = "Collapse panel";
                    } else {
                        container.style.display = 'none';
                        btn.innerHTML = `<i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 hover:text-white"></i>`;
                        btn.title = "Expand panel";
                    }
                    if (window.lucide) {
                        lucide.createIcons();
                    }
                }
            </script>
        </div>
        <?php endif; ?>

        <!-- Tab: Batch Control Panel -->
        <?php if (in_array("batch-control", $allowedFeatures)): 
            $batches = isset($db['batches']) ? $db['batches'] : [];
        ?>
        <div id="tab-content-batch-control" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Batch Controlling Center</h1>
                    <p class="text-slate-400 text-sm mt-1 font-sans">Establish cohorts, student limits, and starting schedules dynamically.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Batch Creation/Editing Form -->
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel h-fit">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5 text-white" id="batch-form-header">
                        <i data-lucide="plus-circle" class="w-4 h-4 text-blue-400"></i>
                        Create New Batch
                    </h3>
                    <form onsubmit="handleBatchSubmit(event)" class="space-y-4 text-xs">
                        <input type="hidden" id="batch-edit-id" value="" />
                        <div>
                            <label class="text-slate-400 block mb-1">Batch Name</label>
                            <input type="text" id="batch-name" placeholder="e.g. Alpha Batch" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Student Limit Capacity</label>
                            <input type="number" id="batch-limit" min="1" placeholder="e.g. 50" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Class Start Date</label>
                            <input type="date" id="batch-start-date" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div class="flex items-center gap-2 pt-2">
                            <input type="checkbox" id="batch-is-active" class="w-4 h-4 bg-slate-900 border border-slate-850 rounded text-blue-500 focus:ring-0" />
                            <label for="batch-is-active" class="text-slate-300 font-semibold cursor-pointer">Set as Active Intake Batch</label>
                        </div>

                        <div class="flex items-center gap-3 pt-4">
                            <button type="button" id="batch-cancel-btn" onclick="cancelBatchEditing()" class="hidden flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold transition hover:text-white">Cancel</button>
                            <button type="submit" id="batch-submit-btn" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">Save Batch</button>
                        </div>
                    </form>
                </div>

                <!-- Batches List -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white font-sans flex items-center justify-between">
                        <span>Configured Batches / Intakes</span>
                        <span class="text-xs font-normal text-slate-500 font-mono" id="batches-count"><?= count($batches) ?> configured</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left font-sans">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Batch Name</th>
                                    <th class="py-2.5">Limit</th>
                                    <th class="py-2.5">Start Date</th>
                                    <th class="py-2.5">Status</th>
                                    <th class="py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="batches-table-body" class="divide-y divide-slate-800 text-slate-300">
                                <?php foreach ($batches as $b): 
                                    // Count enrolled students in this batch
                                    $cnt = 0;
                                    foreach ($users as $usr) {
                                        if (isset($usr['role']) && $usr['role'] === 'Student' && isset($usr['batchId']) && $usr['batchId'] === $b['id']) {
                                            $cnt++;
                                        }
                                    }
                                ?>
                                    <tr class="hover:bg-slate-900/30 transition-all duration-150">
                                        <td class="py-3 font-semibold text-white">
                                            <?= htmlspecialchars($b['name']) ?>
                                        </td>
                                        <td class="py-3 font-mono">
                                            <span class="<?= ($cnt >= $b['limit']) ? 'text-rose-400 font-bold' : 'text-slate-400' ?>"><?= $cnt ?> / <?= $b['limit'] ?> students</span>
                                        </td>
                                        <td class="py-3 font-mono">
                                            <?= htmlspecialchars($b['startDate']) ?>
                                        </td>
                                        <td class="py-3">
                                            <?php if (isset($b['isActive']) && $b['isActive']): ?>
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Active Intake</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-semibold bg-slate-800 text-slate-400">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right">
                                            <div class="flex justify-end gap-2">
                                                <button onclick="editBatch(<?= htmlspecialchars(json_encode($b)) ?>)" class="p-1.5 bg-slate-900 hover:bg-slate-800 rounded border border-slate-800 text-slate-300 hover:text-white transition inline-flex items-center justify-center align-middle" title="Edit Batch">
                                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                                </button>
                                                <?php if (!isset($b['isActive']) || !$b['isActive']): ?>
                                                    <button onclick="setActiveBatch('<?= htmlspecialchars($b['id']) ?>')" class="px-2 py-1 bg-emerald-950/40 border border-emerald-900/40 rounded text-emerald-400 hover:bg-emerald-900 hover:text-white text-[10px] font-semibold transition" title="Set Active">
                                                        Set Active
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($batches)): ?>
                                    <tr><td colspan="5" class="py-6 text-center text-slate-500">No batches configured.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab: Users -->
        <div id="tab-content-users" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Institutional Accounts Console</h1>
                <p class="text-slate-400 text-sm mt-1">Manage accounts metadata, status controls, and role authorizations.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- User list table -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Registered Academy Profiles</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Name / Email</th>
                                    <th class="py-2.5">Authorized Role</th>
                                    <th class="py-2.5">Account Status</th>
                                    <th class="py-2.5 text-right">Audit Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $allowedRolesForOps = ['Marketing Manager', 'Marketers', 'Lecturer'];
                                $filteredOpsUsers = array_filter($users, function($u) use ($allowedRolesForOps) {
                                    return in_array($u['role'], $allowedRolesForOps);
                                });
                                ?>
                                <?php foreach ($filteredOpsUsers as $u): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3 flex items-center gap-3">
                                            <?php if (!empty($u['profileImage']) && (strpos($u['profileImage'], 'http') === 0 || strpos($u['profileImage'], '/') === 0 || strpos($u['profileImage'], 'data:') === 0 || strpos($u['profileImage'], 'uploads/') === 0)): ?>
                                                <img src="<?= htmlspecialchars($u['profileImage']) ?>" class="w-8 h-8 rounded-full object-cover border border-slate-800" />
                                            <?php else: ?>
                                                <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-slate-450 text-[10px] uppercase">
                                                    <?= strtoupper(substr($u['fullName'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="font-bold text-slate-200 block"><?= htmlspecialchars($u['fullName']) ?></span>
                                                <span class="text-[10px] text-slate-500 font-mono block"><?= htmlspecialchars($u['email']) ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3 font-mono"><?= htmlspecialchars($u['role']) ?></td>
                                        <td class="py-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $u['status'] === 'Active' ? 'bg-[#10b981]/15 text-[#10b981]' : 'bg-rose-500/15 text-rose-400' ?>"><?= htmlspecialchars($u['status']) ?></span>
                                        </td>
                                        <td class="py-3">
                                            <?php
                                            $hasBankOps = !empty($u['bankAccountNumber']);
                                            $bankUnlockedOps = isset($u['bankDetailsUnlocked']) && $u['bankDetailsUnlocked'] === true;
                                            $bankEligibleOps = in_array($u['role'], ['Marketers', 'Lecturer']);
                                            ?>
                                            <?php if (!$bankEligibleOps): ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-800/50 text-slate-600">N/A</span>
                                            <?php elseif (!$hasBankOps): ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-800 text-slate-500">Not Set</span>
                                            <?php elseif ($bankUnlockedOps): ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-blue-500/15 text-blue-400 border border-blue-500/25">Unlocked</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">🔒 Locked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right">
                                            <div class="flex gap-2 justify-end items-center">
                                                <button onclick="editUserAccount(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-blue-400 font-semibold hover:underline">Edit</button>
                                                <button onclick="deleteUserAccount('<?= $u['id'] ?>')" class="text-rose-400 font-semibold hover:underline">Delete</button>
                                                <?php if ($bankEligibleOps && $hasBankOps && !$bankUnlockedOps): ?>
                                                    <button onclick="unlockBankDetails('<?= $u['id'] ?>', '<?= htmlspecialchars($u['fullName']) ?>')" class="px-2 py-0.5 bg-amber-500/15 hover:bg-amber-500/30 text-amber-400 border border-amber-500/25 rounded text-[10px] font-mono transition flex items-center gap-1">
                                                        <i data-lucide="unlock" class="w-3 h-3"></i> Unlock Bank
                                                    </button>
                                                <?php elseif ($bankEligibleOps && $hasBankOps && $bankUnlockedOps): ?>
                                                    <button onclick="relockBankDetails('<?= $u['id'] ?>', '<?= htmlspecialchars($u['fullName']) ?>')" class="px-2 py-0.5 bg-slate-700/50 hover:bg-slate-700 text-slate-400 border border-slate-700 rounded text-[10px] font-mono transition flex items-center gap-1">
                                                        <i data-lucide="lock" class="w-3 h-3"></i> Re-lock
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($filteredOpsUsers)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No staff accounts managed under operations console.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Add/edit user form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="user-form-header" class="font-bold text-sm mb-4 border-b border-slate-805 pb-3">Register New Account</h3>
                    <form onsubmit="handleUserSubmit(event)" class="space-y-4">
                        <input type="hidden" id="user-edit-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Full Name</label>
                            <input type="text" id="user-fullname" placeholder="Sahan Gunathilake" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Email Address</label>
                            <input type="email" id="user-email" placeholder="staff@academyerp.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label id="user-username-label" class="text-slate-400 block mb-1">Username (Required)</label>
                            <input type="text" id="user-username" placeholder="e.g. sahan123" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Session Passkey (Leave blank to keep current when editing)</label>
                            <div class="relative flex items-center">
                                <input type="password" id="user-password" placeholder="Choose strong passkey" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 pr-10 text-white" />
                                <button type="button" onclick="togglePasswordVisibility('user-password', this)" class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none">
                                    <i data-lucide="eye" class="w-4.5 h-4.5"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Profile Image</label>
                            <div class="flex items-center gap-3 bg-slate-900 p-2.5 border border-slate-800 rounded">
                                <div class="relative w-10 h-10 shrink-0 rounded-full overflow-hidden border border-slate-800 bg-slate-950 flex items-center justify-center">
                                    <img id="user-form-profile-img" src="" class="w-full h-full object-cover hidden" />
                                    <div id="user-form-profile-placeholder" class="text-slate-500 font-bold text-sm">?</div>
                                </div>
                                <div class="flex-1">
                                    <input type="file" id="user-form-profile-file" accept="image/*" class="hidden" onchange="uploadUserFormProfileImage(this)" />
                                    <button type="button" onclick="document.getElementById('user-form-profile-file').click()" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-750 border border-slate-700 text-[10px] rounded text-slate-200 font-bold transition flex items-center gap-1">
                                        <i data-lucide="upload" class="w-3 h-3 text-blue-400"></i>
                                        <span>Choose Image</span>
                                    </button>
                                    <input type="hidden" id="user-profileimage-url" />
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-slate-400 block mb-1">Role Type</label>
                                <select id="user-role" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required>
                                    <option value="Lecturer">Lecturer</option>
                                    <option value="Marketers">Marketers</option>
                                    <option value="Marketing Manager">Marketing Manager</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Status</label>
                                <select id="user-status" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                    <option value="Active">Active</option>
                                    <option value="Suspended">Suspended</option>
                                </select>
                            </div>
                        </div>

                        <!-- Marketer Bank Details Section -->
                        <div id="ops-marketer-bank-section" class="hidden space-y-4 pt-2 border-t border-slate-800/40">
                            <h4 class="font-bold text-slate-300 text-xs">Marketer Bank Details</h4>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Name</label>
                                <input type="text" id="user-bankname" placeholder="e.g. Commercial Bank" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Branch</label>
                                <input type="text" id="user-bankbranch" placeholder="e.g. Colombo Fort" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Account Number</label>
                                <input type="text" id="user-bankaccountnumber" placeholder="e.g. 1020038827" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Account Holder Name</label>
                                <input type="text" id="user-bankaccountholder" placeholder="e.g. Kanishka Bandara" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <button type="button" id="user-cancel-edit-btn" onclick="cancelUserEditing()" class="flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold hidden">Cancel</button>
                            <button type="submit" id="user-submit-btn" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded font-semibold">Publish User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: White Label System settings -->
        <div id="tab-content-whitelabel" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white"><?= t("branding_title", "Institutional Branding (White Label)") ?></h1>
                <p class="text-slate-400 text-sm mt-1"><?= t("branding_desc", "Configure visual assets, color HEX schemes, bank details, and dynamic certificate/invoice engines graphically without code.") ?></p>
            </div>

            <form onsubmit="handleSaveSettings(event)" class="space-y-6 text-xs">
                <!-- Visual Assets branding -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                    <h3 class="font-bold text-sm text-slate-200">Visual Identity Branding</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Academy Name Title</label>
                            <input type="text" id="sett-name" value="<?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Logo URL/Mark</label>
                            <div class="flex gap-2">
                                <input type="text" id="sett-logo" value="<?= htmlspecialchars(isset($settings['academyLogo']) ? $settings['academyLogo'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                                <button type="button" onclick="document.getElementById('logo-file-input').click()" class="px-3 py-2 bg-slate-800 hover:bg-slate-750 border border-slate-700 text-xs rounded text-slate-200 whitespace-nowrap flex items-center gap-1.5 transition">
                                    <i data-lucide="upload" class="w-3.5 h-3.5 text-blue-400"></i>
                                    <span>Upload</span>
                                </button>
                                <input type="file" id="logo-file-input" accept="image/*" class="hidden" onchange="uploadLogoImage(this)" />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Favicon URL Link</label>
                            <input type="text" id="sett-favicon" value="<?= htmlspecialchars(isset($settings['faviconUrl']) ? $settings['faviconUrl'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Branding Tagline Description</label>
                            <input type="text" id="sett-description" value="<?= htmlspecialchars(isset($settings['academyDescription']) ? $settings['academyDescription'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-slate-400 block mb-1">Contact Email</label>
                                <input type="email" id="sett-email" value="<?= htmlspecialchars(isset($settings['contactEmail']) ? $settings['contactEmail'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Contact Telephone</label>
                                <input type="text" id="sett-phone" value="<?= htmlspecialchars(isset($settings['contactPhone']) ? $settings['contactPhone'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Locales / yields -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                    <h3 class="font-bold text-sm text-slate-200">Locales & Commission Yields</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Default Country Region</label>
                            <input type="text" id="sett-country" value="<?= htmlspecialchars(isset($settings['country']) ? $settings['country'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Currency Code</label>
                            <input type="text" id="sett-currency" value="<?= htmlspecialchars(isset($settings['currency']) ? $settings['currency'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Currency Symbol</label>
                            <input type="text" id="sett-symbol" value="<?= htmlspecialchars(isset($settings['currencySymbol']) ? $settings['currencySymbol'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="text-slate-400 block mb-1">System Base Typography</label>
                            <select id="sett-font" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="Inter" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'Inter') ? 'selected' : '' ?>>Inter</option>
                                <option value="Outfit" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'Outfit') ? 'selected' : '' ?>>Outfit</option>
                                <option value="Space Grotesk" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'Space Grotesk') ? 'selected' : '' ?>>Space Grotesk</option>
                                <option value="JetBrains Mono" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'JetBrains Mono') ? 'selected' : '' ?>>JetBrains Mono</option>
                                <option value="Sora" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'Sora') ? 'selected' : '' ?>>Sora</option>
                                <option value="Montserrat" <?= (isset($settings['systemFont']) && $settings['systemFont'] === 'Montserrat') ? 'selected' : '' ?>>Montserrat</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Marketer Yield percentage (%)</label>
                            <input type="number" id="sett-comm-marketer" value="<?= isset($settings['commissionPercentageMarketer']) ? $settings['commissionPercentageMarketer'] : 15 ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Student Yield percentage (%)</label>
                            <input type="number" id="sett-comm-student" value="<?= isset($settings['commissionPercentageStudent']) ? $settings['commissionPercentageStudent'] : 10 ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                    </div>
                </div>

                <!-- Template structures certificate / invoices -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                        <h3 class="font-bold text-sm text-slate-200">PDF Certificates Template Layout</h3>
                        <div>
                            <label class="text-slate-400 block mb-1">Header Certificate Title text</label>
                            <input type="text" id="cert-header" value="<?= htmlspecialchars(isset($settings['certificateTemplate']['headerText']) ? $settings['certificateTemplate']['headerText'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Academic signature signatory name</label>
                            <input type="text" id="cert-signature-name" value="<?= htmlspecialchars(isset($settings['certificateTemplate']['signatureText']) ? $settings['certificateTemplate']['signatureText'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Academic signature signatory role</label>
                            <input type="text" id="cert-signature-role" value="<?= htmlspecialchars(isset($settings['certificateTemplate']['signatureRole']) ? $settings['certificateTemplate']['signatureRole'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Certificate body narrative wording</label>
                            <textarea id="cert-body" rows="3" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white"><?= htmlspecialchars(isset($settings['certificateTemplate']['bodyTemplate']) ? $settings['certificateTemplate']['bodyTemplate'] : '') ?></textarea>
                        </div>
                    </div>

                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                        <h3 class="font-bold text-sm text-slate-200">PDF Invoices Template Layout</h3>
                        <div>
                            <label class="text-slate-400 block mb-1">Header Statement Billing notes</label>
                            <input type="text" id="inv-header" value="<?= htmlspecialchars(isset($settings['invoiceTemplate']['headerNotes']) ? $settings['invoiceTemplate']['headerNotes'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Footer support contact wording</label>
                            <input type="text" id="inv-footer" value="<?= htmlspecialchars(isset($settings['invoiceTemplate']['footerNotes']) ? $settings['invoiceTemplate']['footerNotes'] : '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Billing terms conditions narrative</label>
                            <textarea id="inv-terms" rows="5" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white"><?= htmlspecialchars(isset($settings['invoiceTemplate']['termsAndConditions']) ? $settings['invoiceTemplate']['termsAndConditions'] : '') ?></textarea>
                        </div>
                    </div>
                </div>


                <div class="text-right">
                    <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-500 rounded font-semibold text-white uppercase tracking-wider text-xs">
                        Save System Configuration Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Tab: Theme Engine Studio -->
        <div id="tab-content-theme-engine" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white"><?= t("theme_studio_title", "Web Theme Engine Studio") ?></h1>
                <p class="text-slate-400 text-sm mt-1"><?= t("theme_studio_desc", "Configure, rename, and custom-define beautiful visual palettes for all student, lecturer, and admin portals in real-time.") ?></p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 text-xs">
                <!-- Palette presets selector -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                    <h3 class="font-bold text-sm mb-4 text-white">Visual Styling Presets Library</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div onclick="selectThemePreset('#6366f1', '#a855f7', '#0f172a', 'dark')" class="p-4 bg-slate-900 rounded border border-indigo-500/20 hover:border-indigo-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">1. Dark SaaS Canvas</span>
                                <span class="text-[10px] text-slate-500 font-mono">Indigo &bull; Violet &bull; Dark slate</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#6366f1]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#a855f7]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#16a34a', '#ca8a04', '#faf9f6', 'light')" class="p-4 bg-slate-900 rounded border border-green-500/10 hover:border-green-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">2. Nature Minimalist</span>
                                <span class="text-[10px] text-slate-500 font-mono">Green &bull; Yellow &bull; Off white</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#16a34a]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#ca8a04]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#ec4899', '#8b5cf6', '#09041a', 'dark')" class="p-4 bg-slate-900 rounded border border-pink-500/10 hover:border-pink-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">3. Crystal Glassmorphic</span>
                                <span class="text-[10px] text-slate-500 font-mono">Pink &bull; Violet &bull; Midnight deep</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#ec4899]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#8b5cf6]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#000000', '#ffffff', '#fcfcfc', 'light')" class="p-4 bg-slate-900 rounded border border-stone-500/10 hover:border-stone-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">4. Neo Brutalist Slab</span>
                                <span class="text-[10px] text-slate-500 font-mono">Black &bull; White &bull; Pale grey</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-black"></span>
                                <span class="w-4 h-4 rounded-full bg-white border border-slate-700"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#00ffd0', '#ff0055', '#07020d', 'dark')" class="p-4 bg-slate-900 rounded border border-cyan-500/10 hover:border-cyan-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">5. Gaming Cyber-Neon</span>
                                <span class="text-[10px] text-slate-500 font-mono">Cyan &bull; Rose &bull; Neon dark</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#00ffd0]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#ff0055]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#1e40af', '#0ea5e9', '#f8fafc', 'light')" class="p-4 bg-slate-900 rounded border border-blue-500/10 hover:border-blue-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">6. Corporate Clean Tech</span>
                                <span class="text-[10px] text-slate-500 font-mono">Blue &bull; Light blue &bull; Grey blue</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#1e40af]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#0ea5e9]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#f472b6', '#fb7185', '#fff7ed', 'light')" class="p-4 bg-slate-900 rounded border border-rose-500/10 hover:border-rose-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">7. Pastel Soft Friendly</span>
                                <span class="text-[10px] text-slate-500 font-mono">Pink &bull; Rose &bull; Warm light</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#f472b6]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#fb7185]"></span>
                            </div>
                        </div>
                        <div onclick="selectThemePreset('#f3f315', '#ff0055', '#020005', 'dark')" class="p-4 bg-slate-900 rounded border border-yellow-500/10 hover:border-yellow-500 transition cursor-pointer flex justify-between items-center">
                            <div>
                                <span class="font-bold block text-slate-200">8. Cyberpunk Overdrive</span>
                                <span class="text-[10px] text-slate-500 font-mono">Yellow &bull; Rose &bull; Pitch black</span>
                            </div>
                            <div class="flex gap-1.5">
                                <span class="w-4 h-4 rounded-full bg-[#f3f315]"></span>
                                <span class="w-4 h-4 rounded-full bg-[#ff0055]"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Custom palette builder -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel space-y-4">
                    <h3 class="font-bold text-sm text-slate-200">Custom Palette Designer</h3>
                    <form onsubmit="handleApplyCustomColors(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Primary color HEX value</label>
                            <div class="flex gap-2 items-center">
                                <input type="color" id="palette-primary-color" value="<?= htmlspecialchars(isset($settings['primaryColor']) ? $settings['primaryColor'] : '#3b82f6') ?>" class="w-8 h-8 rounded border-0 bg-transparent cursor-pointer" />
                                <input type="text" id="palette-primary-text" value="<?= htmlspecialchars(isset($settings['primaryColor']) ? $settings['primaryColor'] : '#3b82f6') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-white" />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Secondary color HEX value</label>
                            <div class="flex gap-2 items-center">
                                <input type="color" id="palette-secondary-color" value="<?= htmlspecialchars(isset($settings['secondaryColor']) ? $settings['secondaryColor'] : '#10b981') ?>" class="w-8 h-8 rounded border-0 bg-transparent cursor-pointer" />
                                <input type="text" id="palette-secondary-text" value="<?= htmlspecialchars(isset($settings['secondaryColor']) ? $settings['secondaryColor'] : '#10b981') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-white" />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Sidebar background color HEX value</label>
                            <div class="flex gap-2 items-center">
                                <input type="color" id="palette-sidebar-color" value="<?= htmlspecialchars(isset($settings['sidebarColor']) ? $settings['sidebarColor'] : '#0f172a') ?>" class="w-8 h-8 rounded border-0 bg-transparent cursor-pointer" />
                                <input type="text" id="palette-sidebar-text" value="<?= htmlspecialchars(isset($settings['sidebarColor']) ? $settings['sidebarColor'] : '#0f172a') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-white" />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Theme base layout mode</label>
                            <select id="palette-mode" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="dark" <?= (isset($settings['themeMode']) && $settings['themeMode'] === 'dark') ? 'selected' : '' ?>>Dark Mode</option>
                                <option value="light" <?= (isset($settings['themeMode']) && $settings['themeMode'] === 'light') ? 'selected' : '' ?>>Light Mode</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full py-2 bg-[#10b981] hover:opacity-90 rounded font-semibold text-slate-950 font-bold uppercase tracking-wider text-xs">
                            Apply Custom Palette
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Approve Session Log Modal -->
        <div id="approve-session-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                    <h3 class="font-bold text-sm text-white font-sans flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span>Approve Lecturer Session</span>
                    </h3>
                    <button onclick="closeApproveSessionModal()" type="button" class="text-slate-400 hover:text-white transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                
                <p class="text-slate-400 mb-4 font-sans leading-relaxed">
                    Authorizing session log for <b id="approve-session-lecturer" class="text-white"></b>:
                    <br/><span id="approve-session-lesson" class="text-[10px] text-slate-500 font-mono"></span>
                    <br/><span class="text-[10px] text-slate-450 font-mono">Worked Hours Reported: <b id="approve-session-hours-display" class="text-white"></b></span>
                </p>
                
                <form onsubmit="submitSessionApproval(event)" class="space-y-4">
                    <input type="hidden" id="approve-session-log-id" />
                    <input type="hidden" id="approve-session-hours-numeric" />
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans">Hourly Rate (Rs.)</label>
                            <input type="number" id="approve-session-rate" min="0" placeholder="e.g. 5000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-mono text-sm focus:border-blue-500 focus:outline-none" oninput="calculatePayoutAmount()" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans font-semibold">Total Payout (Rs.)</label>
                            <input type="number" id="approve-session-amount" min="1" step="0.01" placeholder="e.g. 9000.00" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white font-mono text-sm focus:border-blue-500 focus:outline-none" required />
                        </div>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" onclick="closeApproveSessionModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded hover:text-white transition text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-slate-950 text-xs font-bold rounded transition">Approve & Disburse</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    // Lookup map of all system users
    const systemUsersMap = <?= json_encode(empty($users) ? (object)[] : array_combine(array_column($users, 'id'), $users)) ?>;

    // Tab switcher
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabBtns = document.querySelectorAll('.tab-btn');

    function switchTab(tabId) {
        sessionStorage.setItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>', tabId);
        tabPanes.forEach(p => p.classList.add('hidden'));
        tabBtns.forEach(b => {
            b.classList.remove('bg-blue-600', 'text-white');
            b.classList.add('text-slate-400');
        });

        const activePane = document.getElementById('tab-content-' + tabId);
        if (activePane) {
            activePane.classList.remove('hidden');
        }

        const activeBtn = document.getElementById('tab-btn-' + tabId);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-400');
            activeBtn.classList.add('bg-blue-600', 'text-white');
        }

        if (tabId === 'scheduler') {
            loadScheduledClasses();
        }
    }

    const allCourses = <?= json_encode($courses) ?>;

    function loadLecturerCourses() {
        const lecId = document.getElementById('sched-lecturer-id').value;
        const courseSelect = document.getElementById('sched-course-id');
        if (!courseSelect) return;

        courseSelect.innerHTML = '<option value="">&mdash; Choose Course &mdash;</option>';
        if (!lecId) {
            courseSelect.disabled = true;
            return;
        }

        const filtered = allCourses.filter(c => c.lecturerId === lecId || (c.lecturerIds && c.lecturerIds.includes(lecId)));
        filtered.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.innerText = c.title;
            courseSelect.appendChild(opt);
        });

        courseSelect.disabled = false;
    }

    function prefillZoomLink() {
        const courseId = document.getElementById('sched-course-id').value;
        const zoomInput = document.getElementById('sched-zoom');
        if (!zoomInput) return;

        if (!courseId) {
            zoomInput.value = '';
            return;
        }

        const course = allCourses.find(c => c.id === courseId);
        if (course) {
            zoomInput.value = course.zoomLink || '';
        } else {
            zoomInput.value = '';
        }
    }

    function loadScheduledClasses() {
        fetch('api.php?action=calendar-events')
            .then(res => res.json())
            .then(events => {
                const tbody = document.getElementById('scheduler-table-body');
                const countSpan = document.getElementById('scheduled-classes-count');
                if (!tbody) return;
                tbody.innerHTML = '';
                
                if (countSpan) {
                    countSpan.innerText = `${events.length} scheduled`;
                }

                if (events.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="py-6 text-center text-slate-500">No classes scheduled. Use the form on the left to schedule.</td></tr>';
                    return;
                }

                // Sort by date ascending
                events.sort((a, b) => a.date.localeCompare(b.date));

                window.allScheduledEvents = events;

                events.forEach(ev => {
                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/50 transition";
                    tr.innerHTML = `
                        <td class="py-3 font-mono text-slate-400">${ev.date}</td>
                        <td class="py-3 font-medium text-slate-200">${escapeHtml(ev.lecturerName || 'Unknown')}</td>
                        <td class="py-3 font-semibold text-slate-200">${escapeHtml(ev.courseTitle)}</td>
                        <td class="py-3 text-slate-405">
                            <div class="font-bold text-slate-350">${escapeHtml(ev.topic || 'No topic')}</div>
                            <div class="text-[10px] font-mono text-slate-500">${ev.startTime} - ${ev.endTime}</div>
                        </td>
                        <td class="py-3 text-right">
                            <button onclick="openSwapLecturerModal('${ev.id}')" class="p-1.5 bg-blue-950/40 border border-blue-900/40 rounded text-blue-400 hover:bg-blue-900 hover:text-white transition mr-1 inline-flex items-center justify-center align-middle" title="Edit / Swap Lecturer">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteScheduledClass('${ev.id}')" class="p-1.5 bg-red-950/40 border border-red-900/40 rounded text-red-400 hover:bg-red-900 hover:text-white transition inline-flex items-center justify-center align-middle" title="Delete Schedule">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                if (window.lucide) {
                    lucide.createIcons();
                }
            });
    }

    function handleScheduleClassSubmit(e) {
        e.preventDefault();
        const lecturerId = document.getElementById('sched-lecturer-id').value;
        const courseId = document.getElementById('sched-course-id').value;
        const date = document.getElementById('sched-date').value;
        const startTime = document.getElementById('sched-start-time').value;
        const endTime = document.getElementById('sched-end-time').value;
        const topic = document.getElementById('sched-topic').value;
        const zoomLink = document.getElementById('sched-zoom').value;
        const notes = document.getElementById('sched-notes').value;

        fetch('api.php?action=calendar-events', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ lecturerId, courseId, date, startTime, endTime, topic, zoomLink, notes })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Class scheduled successfully!', 'success', () => {
                    // Reset form fields
                    document.getElementById('sched-topic').value = '';
                    document.getElementById('sched-notes').value = '';
                    loadScheduledClasses();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    function deleteScheduledClass(id) {
        if (!confirm('Are you sure you want to cancel and delete this scheduled class?')) return;

        fetch(`api.php?action=calendar-events&id=${id}`, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                loadScheduledClasses();
            } else {
                showStatusAlert('Error deleting class schedule: ' + data.error, 'error');
            }
        });
    }

    function openSwapLecturerModal(eventId) {
        if (!window.allScheduledEvents) return;
        const ev = window.allScheduledEvents.find(e => e.id === eventId);
        if (!ev) return;

        document.getElementById('edit-schedule-modal').classList.remove('hidden');
        document.getElementById('edit-sched-event-id').value = ev.id;
        document.getElementById('edit-sched-course-title').value = ev.courseTitle;
        document.getElementById('edit-sched-date').value = ev.date;
        document.getElementById('edit-sched-start-time').value = ev.startTime;
        document.getElementById('edit-sched-end-time').value = ev.endTime;
        document.getElementById('edit-sched-topic').value = ev.topic || '';
        document.getElementById('edit-sched-zoom').value = ev.zoomLink || '';
        document.getElementById('edit-sched-notes').value = ev.notes || '';

        // Find the course details to get approved lecturers
        const course = allCourses.find(c => c.id === ev.courseId);
        const lecturerSelect = document.getElementById('edit-sched-lecturer-id');
        lecturerSelect.innerHTML = '';

        if (course) {
            // Get all approved lecturers for this course
            const approvedLecturerIds = course.lecturerIds || (course.lecturerId ? [course.lecturerId] : []);
            
            // Populate select options
            approvedLecturerIds.forEach(lecId => {
                const user = systemUsersMap[lecId];
                if (user) {
                    const opt = document.createElement('option');
                    opt.value = user.id;
                    opt.innerText = `${user.fullName} (${user.email})`;
                    if (user.id === ev.lecturerId) {
                        opt.selected = true;
                    }
                    lecturerSelect.appendChild(opt);
                }
            });
        }

        // If select is empty, add the current lecturer anyway
        if (lecturerSelect.innerHTML === '') {
            const opt = document.createElement('option');
            opt.value = ev.lecturerId;
            opt.innerText = ev.lecturerName || 'Current Lecturer';
            opt.selected = true;
            lecturerSelect.appendChild(opt);
        }

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closeEditScheduleModal() {
        document.getElementById('edit-schedule-modal').classList.add('hidden');
    }

    function handleEditScheduleSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('edit-sched-event-id').value;
        const lecturerId = document.getElementById('edit-sched-lecturer-id').value;
        const date = document.getElementById('edit-sched-date').value;
        const startTime = document.getElementById('edit-sched-start-time').value;
        const endTime = document.getElementById('edit-sched-end-time').value;
        const topic = document.getElementById('edit-sched-topic').value;
        const zoomLink = document.getElementById('edit-sched-zoom').value;
        const notes = document.getElementById('edit-sched-notes').value;

        fetch(`api.php?action=calendar-events&id=${id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ lecturerId, date, startTime, endTime, topic, zoomLink, notes })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Schedule updated successfully!', 'success', () => {
                    closeEditScheduleModal();
                    loadScheduledClasses();
                });
            } else {
                showStatusAlert('Error updating schedule: ' + data.error, 'error');
            }
        });
    }

    // Marketer Commission settings functions
    function openCommissionEditor(course) {
        document.getElementById('commission-form-header').innerText = "Configure: " + course.title;
        document.getElementById('comm-course-id').value = course.id;
        document.getElementById('comm-course-title').value = course.title;
        document.getElementById('comm-course-price').value = "Rs. " + Number(course.price).toLocaleString();
        document.getElementById('comm-marketer-amount').value = course.marketerCommission || 0;

        // Adjust fields visibility
        document.getElementById('course-price-container').classList.remove('hidden');
        document.getElementById('course-commission-container').classList.remove('hidden');
        document.getElementById('service-commission-container').classList.add('hidden');

        // Set required fields
        document.getElementById('comm-marketer-amount').required = true;
        document.getElementById('comm-srv-marketer-1mo').required = false;
        document.getElementById('comm-srv-marketer-life').required = false;

        document.getElementById('commission-editor-select-prompt').classList.add('hidden');
        document.getElementById('commission-editor-form').classList.remove('hidden');
    }

    function openServiceCommissionEditor(service) {
        document.getElementById('commission-form-header').innerText = "Configure: " + service.title;
        document.getElementById('comm-course-id').value = service.id;
        document.getElementById('comm-course-title').value = service.title;

        document.getElementById('lbl-srv-price-1mo').innerText = "Rs. " + Number(service.price_one_month).toLocaleString();
        document.getElementById('lbl-srv-price-life').innerText = "Rs. " + Number(service.price_lifetime).toLocaleString();

        document.getElementById('comm-srv-marketer-1mo').value = service.marketerCommission_one_month || 0;
        document.getElementById('comm-srv-marketer-life').value = service.marketerCommission_lifetime || 0;

        // Adjust fields visibility
        document.getElementById('course-price-container').classList.add('hidden');
        document.getElementById('course-commission-container').classList.add('hidden');
        document.getElementById('service-commission-container').classList.remove('hidden');

        // Set required fields
        document.getElementById('comm-marketer-amount').required = false;
        document.getElementById('comm-srv-marketer-1mo').required = true;
        document.getElementById('comm-srv-marketer-life').required = true;

        document.getElementById('commission-editor-select-prompt').classList.add('hidden');
        document.getElementById('commission-editor-form').classList.remove('hidden');
    }

    function cancelCommissionEditing() {
        document.getElementById('commission-form-header').innerText = "Configure Commission";
        document.getElementById('comm-course-id').value = "";
        document.getElementById('comm-course-title').value = "";
        document.getElementById('comm-course-price').value = "";
        document.getElementById('comm-marketer-amount').value = "";
        document.getElementById('comm-srv-marketer-1mo').value = "";
        document.getElementById('comm-srv-marketer-life').value = "";

        document.getElementById('commission-editor-select-prompt').classList.remove('hidden');
        document.getElementById('commission-editor-form').classList.add('hidden');
    }

    function handleCommissionSubmit(e) {
        e.preventDefault();
        const targetId = document.getElementById('comm-course-id').value;
        if (!targetId) return;

        if (targetId.startsWith('srv-')) {
            const commOneMonth = document.getElementById('comm-srv-marketer-1mo').value;
            const commLifetime = document.getElementById('comm-srv-marketer-life').value;

            fetch('api.php?action=services&id=' + targetId, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    marketerCommission_one_month: parseFloat(commOneMonth),
                    marketerCommission_lifetime: parseFloat(commLifetime)
                })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Marketer service commissions configured successfully!', 'success', () => { window.location.reload(); });
            });
        } else {
            const marketerCommission = document.getElementById('comm-marketer-amount').value;

            fetch('api.php?action=courses&id=' + targetId, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ marketerCommission: parseFloat(marketerCommission) })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Marketer course commission configured successfully!', 'success', () => { window.location.reload(); });
            });
        }
    }

    function promoteStudentToMarketer(studentId, studentName, currentUsername) {
        document.getElementById('promote-student-id').value = studentId;
        document.getElementById('promote-student-desc').innerText = `Configure system credentials for student candidate "${studentName}" to promote them to Marketer (Marketers).`;
        
        // Auto convert CRN to MRN
        let targetUsername = currentUsername || "";
        if (targetUsername.toUpperCase().includes('CRN')) {
            targetUsername = targetUsername.replace(/CRN/i, 'MRN');
        } else {
            targetUsername = 'MRN ' + targetUsername;
        }
        document.getElementById('promote-username').value = targetUsername;
        document.getElementById('promote-password').value = ""; // Start blank
        
        document.getElementById('promote-student-modal').classList.remove('hidden');
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closePromoteModal() {
        document.getElementById('promote-student-modal').classList.add('hidden');
    }

    function handleConfirmPromotion(e) {
        e.preventDefault();
        const studentId = document.getElementById('promote-student-id').value;
        const newUsername = document.getElementById('promote-username').value;
        const newPassword = document.getElementById('promote-password').value;

        fetch('api.php?action=users&id=' + studentId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                role: 'Marketers',
                username: newUsername,
                password: newPassword
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Promotion failed: ' + data.error, 'error');
            } else {
                showStatusAlert('Student successfully promoted to Marketer!', 'success', () => {
                    closePromoteModal();
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            showStatusAlert('Error promoting student.', 'error');
        });
    }

    // Default tab
    const defaultTab = sessionStorage.getItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>') || "<?= $allowedFeatures[0] ?>";
    switchTab(defaultTab);

    // Manual Enrollments
    function handleManualEnroll(e) {
        e.preventDefault();
        const studentId = document.getElementById('enroll-student-id').value;
        const courseId = document.getElementById('enroll-course-id').value;

        fetch('api.php?action=enrollments', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ studentId, courseId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert('Manual enrollment completed successfully!', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

    // Progress updates
    function openProgressEditor(enroll, studentName) {
        document.getElementById('progress-modal').classList.remove('hidden');
        document.getElementById('prog-enroll-id').value = enroll.id;
        document.getElementById('prog-student-label').innerText = studentName;
        document.getElementById('prog-value').value = enroll.progress;
    }

    function closeProgressModal() {
        document.getElementById('progress-modal').classList.add('hidden');
    }

    function handleProgressUpdateSubmit(e) {
        e.preventDefault();
        const enrollId = document.getElementById('prog-enroll-id').value;
        const progress = document.getElementById('prog-value').value;

        fetch('api.php?action=enrollments&id=' + enrollId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ progress })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Progress updated.', 'success', () => {
                window.location.reload();
            });
        });
    }

    // Support ticketing replies
    let activeTicketId = null;

    function openTicketReplies(ticket) {
        activeTicketId = ticket.id;
        document.getElementById('ticket-modal').classList.remove('hidden');
        document.getElementById('ticket-modal-subject').innerText = ticket.subject;
        document.getElementById('ticket-modal-id').innerText = "Case ID: " + ticket.id;

        renderReplies(ticket.replies);
    }

    function renderReplies(replies) {
        const box = document.getElementById('ticket-modal-replies');
        box.innerHTML = '';
        replies.forEach(rep => {
            const block = document.createElement('div');
            block.className = `p-3 rounded-lg text-xs max-w-[85%] ${
                rep.senderRole === 'Student' 
                    ? 'bg-slate-900 border border-slate-800 self-start mr-auto'
                    : 'bg-blue-600/10 border border-blue-500/20 self-end ml-auto'
            }`;
            block.innerHTML = `
                <div class="flex justify-between items-center gap-4 mb-1 border-b border-slate-800/40 pb-0.5">
                    <span class="font-bold text-slate-200">${rep.senderName} (${rep.senderRole})</span>
                    <span class="text-[9px] text-slate-500 font-mono">${rep.time.slice(11, 16)}</span>
                </div>
                <p class="text-slate-300 leading-relaxed">${rep.message}</p>
            `;
            box.appendChild(block);
        });
        box.scrollTop = box.scrollHeight;
    }

    function closeTicketModal() {
        document.getElementById('ticket-modal').classList.add('hidden');
        activeTicketId = null;
    }

    function handleTicketReply(e) {
        e.preventDefault();
        const msg = document.getElementById('ticket-reply-msg').value;
        if (!activeTicketId) return;

        fetch('api.php?action=ticket-reply&id=' + activeTicketId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg })
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById('ticket-reply-msg').value = '';
            renderReplies(data.replies);
        });
    }

    // Broadcast announcements
    function handleAnnouncementSubmit(e) {
        e.preventDefault();
        const title = document.getElementById('ann-title').value;
        const content = document.getElementById('ann-content').value;
        const targetRole = document.getElementById('ann-target').value;
        const type = document.getElementById('ann-type').value;

        fetch('api.php?action=announcements', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, content, targetRole, type })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Broadcast announcement published successfully!', 'success', () => { window.location.reload(); });
        });
    }

    function deleteAnnouncement(id) {
        if (!confirm('Are you sure you want to delete this broadcast message? It will be removed from all users\' dashboards.')) return;

        fetch(`api.php?action=announcements&id=${id}`, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Broadcast announcement deleted successfully!', 'success', () => { window.location.reload(); });
            } else {
                showStatusAlert('Error deleting announcement: ' + data.error, 'error');
            }
        });
    }

    // Course Syllabus management functions
    function openCourseEditor(course) {
        document.getElementById('course-form-header').innerText = "Edit Syllabus: " + course.title;
        document.getElementById('edit-course-id').value = course.id;
        document.getElementById('course-title-f').value = course.title;
        document.getElementById('course-price-f').value = course.price;
        document.getElementById('course-category-f').value = course.category;
        
        // Check checkboxes for lecturerIds
        const checkboxes = document.querySelectorAll('#course-lecturers-container input[type="checkbox"]');
        checkboxes.forEach(cb => cb.checked = false);
        const activeIds = course.lecturerIds || (course.lecturerId ? [course.lecturerId] : []);
        checkboxes.forEach(cb => {
            if (activeIds.includes(cb.value)) {
                cb.checked = true;
            }
        });

        document.getElementById('course-thumbnail-f').value = course.thumbnailUrl || "";
        document.getElementById('course-zoom-f').value = course.zoomLink || "";
        document.getElementById('course-schedule-f').value = course.zoomSchedule || "";
        document.getElementById('course-description-f').value = course.description || "";

        document.getElementById('course-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('course-submit-btn').innerText = "Update Course";
    }

    function cancelCourseEditing() {
        document.getElementById('course-form-header').innerText = "Deploy New Course";
        document.getElementById('edit-course-id').value = "";
        document.getElementById('course-title-f').value = "";
        document.getElementById('course-price-f').value = "";
        document.getElementById('course-category-f').value = "";
        
        // Reset checkboxes
        const checkboxes = document.querySelectorAll('#course-lecturers-container input[type="checkbox"]');
        checkboxes.forEach(cb => cb.checked = false);

        document.getElementById('course-thumbnail-f').value = "";
        document.getElementById('course-zoom-f').value = "";
        document.getElementById('course-schedule-f').value = "";
        document.getElementById('course-description-f').value = "";

        document.getElementById('course-cancel-edit-btn').classList.add('hidden');
        document.getElementById('course-submit-btn').innerText = "Publish Course";
    }

    function handleCourseSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('edit-course-id').value;
        const title = document.getElementById('course-title-f').value;
        const price = document.getElementById('course-price-f').value;
        const category = document.getElementById('course-category-f').value;
        
        // Get selected lecturer ids
        const checkedBoxes = document.querySelectorAll('#course-lecturers-container input[type="checkbox"]:checked');
        const lecturerIds = Array.from(checkedBoxes).map(cb => cb.value);
        if (lecturerIds.length === 0) {
            showStatusAlert('Please select at least one syllabus instructor.', 'error');
            return;
        }

        const thumbnailUrl = document.getElementById('course-thumbnail-f').value;
        const zoomLink = document.getElementById('course-zoom-f').value;
        const zoomSchedule = document.getElementById('course-schedule-f').value;
        const description = document.getElementById('course-description-f').value;

        if (id && id !== '') {
            // Edit PUT
            fetch('api.php?action=courses&id=' + id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, price, category, lecturerIds, zoomLink, zoomSchedule, description, thumbnailUrl })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Course syllabus updated successfully.', 'success', () => {
                    window.location.reload();
                });
            });
        } else {
            // Create POST
            fetch('api.php?action=courses', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, price, category, lecturerIds, zoomLink, zoomSchedule, description, thumbnailUrl })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Syllabus Course created successfully.', 'success', () => {
                    window.location.reload();
                });
            });
        }
    }

    function handleArchiveCourse(courseId, courseTitle) {
        if (!confirm(`Are you absolutely sure you want to permanently erase student access logs and wipe syllabus content for "${courseTitle}"?`)) {
            return;
        }

        fetch('api.php?action=courses&id=' + courseId, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Syllabus channel archived successfully.', 'success', () => {
                window.location.reload();
            });
        });
    }

    function uploadCourseFormThumbnail(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.previousElementSibling;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i> <span>Uploading...</span>`;
        lucide.createIcons();
        btn.disabled = true;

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
                btn.innerHTML = originalHtml;
                lucide.createIcons();
                btn.disabled = false;
                
                if (data.success) {
                    document.getElementById('course-thumbnail-f').value = data.url;
                    showStatusAlert('Course thumbnail uploaded! Save the course to apply changes.', 'success');
                } else {
                    showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                btn.innerHTML = originalHtml;
                lucide.createIcons();
                btn.disabled = false;
                showStatusAlert('Connection error. Could not upload image.', 'error');
            });
        };
        reader.readAsDataURL(file);
    }

    // Chart.js Monthly Cash Flow Render
    const labels = <?= json_encode($chartLabels) ?>;
    const values = <?= json_encode($chartValues) ?>;
    
    // Draw chart after DOM loads or is switched
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('revenueChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Certified Monthly Cash Flow (LKR)',
                        data: values,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: '#94a3b8' }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(51, 65, 85, 0.2)' },
                            ticks: { color: '#94a3b8' }
                        },
                        y: {
                            grid: { color: 'rgba(51, 65, 85, 0.2)' },
                            ticks: { color: '#94a3b8' }
                        }
                    }
                }
            });
        }
    });

    // Slips audits
    function openSlipVerification(payment) {
        document.getElementById('verify-slip-modal').classList.remove('hidden');
        document.getElementById('audit-pay-id').value = payment.id;
        document.getElementById('audit-student-name').innerText = payment.studentName;
        document.getElementById('audit-amount').innerText = "Rs. " + Number(payment.amount).toLocaleString();
        document.getElementById('audit-course').innerText = payment.courseTitle;

        // Fetch and display student profile information
        const student = (typeof systemUsersMap !== 'undefined' && systemUsersMap[payment.studentId]) ? systemUsersMap[payment.studentId] : null;

        document.getElementById('audit-student-username').innerText = student ? (student.username || '-') : '-';
        document.getElementById('audit-student-email').innerText = student ? (student.email || '-') : payment.studentEmail || '-';
        document.getElementById('audit-student-phone').innerText = student ? (student.phone || '-') : '-';
        document.getElementById('audit-student-nic').innerText = student ? (student.nic || '-') : '-';

        let addedByText = '-';
        if (student) {
            if (student.registeredById) {
                const referrer = systemUsersMap[student.registeredById];
                if (referrer) {
                    addedByText = referrer.fullName + ' (' + (referrer.username || referrer.role) + ')';
                } else if (student.registeredByName) {
                    addedByText = student.registeredByName;
                }
            } else if (student.registeredByName) {
                addedByText = student.registeredByName;
            } else {
                addedByText = 'Self Registered / Admin';
            }
        }
        document.getElementById('audit-student-registeredby').innerText = addedByText;

        let countryStatusText = '-';
        if (student) {
            const country = student.country || 'Sri Lanka';
            const status = student.status || 'Active';
            countryStatusText = country + ' • [' + status + ']';
        }
        document.getElementById('audit-student-country-status').innerText = countryStatusText;
        document.getElementById('audit-student-joined').innerText = student ? (student.createdAt ? student.createdAt.substring(0, 19).replace('T', ' ') : '-') : '-';

        if (window.lucide) {
            lucide.createIcons();
        }
        
        const previewImg = document.getElementById('audit-slip-preview');
        const linkBtn = document.getElementById('audit-slip-link');
        const placeholder = document.getElementById('audit-slip-placeholder');
        
        if (payment.slipUrl && payment.slipUrl.trim() !== '') {
            previewImg.src = payment.slipUrl;
            previewImg.classList.remove('hidden');
            linkBtn.href = payment.slipUrl;
            linkBtn.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        } else {
            previewImg.src = "";
            previewImg.classList.add('hidden');
            linkBtn.href = "#";
            linkBtn.classList.add('hidden');
            if (placeholder) placeholder.classList.remove('hidden');
        }
        
        document.getElementById('audit-txn-id').value = "";
    }

    function closeSlipVerification() {
        document.getElementById('verify-slip-modal').classList.add('hidden');
    }

    function handleApprovePayment(e) {
        e.preventDefault();
        const payId = document.getElementById('audit-pay-id').value;
        const transId = document.getElementById('audit-txn-id').value;

        fetch('api.php?action=payments&id=' + payId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Approved', transId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert('Payment slip successfully audited and student enrollment activated.', 'success', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('Connection error. Could not approve payment.', 'error');
        });
    }

    function handleRejectPayment() {
        const payId = document.getElementById('audit-pay-id').value;
        if (!confirm("Are you sure you want to reject this receipt slip?")) return;

        fetch('api.php?action=payments&id=' + payId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Rejected' })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert('Receipt slip rejected.', 'reject', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('Connection error. Could not reject payment.', 'error');
        });
    }

    // User management action handlers for Operations Manager
    function handleUserSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('user-edit-id').value;
        const fullName = document.getElementById('user-fullname').value;
        const email = document.getElementById('user-email').value;
        const username = document.getElementById('user-username').value;
        const password = document.getElementById('user-password').value;
        const role = document.getElementById('user-role').value;
        const status = document.getElementById('user-status').value;
        const profileImage = document.getElementById('user-profileimage-url') ? document.getElementById('user-profileimage-url').value : '';
        
        const bankName = document.getElementById('user-bankname').value;
        const bankBranch = document.getElementById('user-bankbranch').value;
        const bankAccountNumber = document.getElementById('user-bankaccountnumber').value;
        const bankAccountHolder = document.getElementById('user-bankaccountholder').value;

        if (id && id !== '') {
            // Edit PUT
            const updatedFields = { fullName, email, username, role, status, bankName, bankBranch, bankAccountNumber, bankAccountHolder, profileImage };
            if (password && password !== '') {
                updatedFields.password = password;
            }
            fetch('api.php?action=users&id=' + id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ updatedFields })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    showStatusAlert(data.error, 'error');
                } else {
                    showStatusAlert('User account updated successfully.', 'success', () => {
                        window.location.reload();
                    });
                }
            });
        } else {
            // Create POST
            fetch('api.php?action=users', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ fullName, email, username, password, role, status, bankName, bankBranch, bankAccountNumber, bankAccountHolder, profileImage })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    showStatusAlert(data.error, 'error');
                } else {
                    showStatusAlert('New user created successfully.', 'success', () => {
                        window.location.reload();
                    });
                }
            });
        }
    }

    // ─── Bank Details Unlock / Re-lock (Operations Manager) ───────────────────
    function unlockBankDetails(userId, userName) {
        if (!confirm(`Unlock bank details for ${userName}?\n\nThis will allow them to update their disbursement bank account. It will auto-lock again after they save.`)) return;
        fetch('api.php?action=users&id=' + userId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ updatedFields: { bankDetailsUnlocked: true } })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert(`Bank details unlocked for ${userName}. They can now update their bank account.`, 'success', () => window.location.reload());
            }
        });
    }

    function relockBankDetails(userId, userName) {
        if (!confirm(`Re-lock bank details for ${userName}?`)) return;
        fetch('api.php?action=users&id=' + userId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ updatedFields: { bankDetailsUnlocked: false } })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert(`Bank details re-locked for ${userName}.`, 'success', () => window.location.reload());
            }
        });
    }

    function editUserAccount(u) {
        document.getElementById('user-form-header').innerText = "Edit Account: " + u.fullName;
        document.getElementById('user-edit-id').value = u.id;
        document.getElementById('user-fullname').value = u.fullName;
        document.getElementById('user-email').value = u.email;
        document.getElementById('user-username').value = u.username || "";
        document.getElementById('user-role').value = u.role;
        document.getElementById('user-status').value = u.status;
        document.getElementById('user-password').value = ""; // keep empty

        const profileImageUrl = u.profileImage || "";
        document.getElementById('user-profileimage-url').value = profileImageUrl;
        const formImgEl = document.getElementById('user-form-profile-img');
        const formPlaceholderEl = document.getElementById('user-form-profile-placeholder');
        if (profileImageUrl) {
            if (formImgEl) {
                formImgEl.src = profileImageUrl;
                formImgEl.classList.remove('hidden');
            }
            if (formPlaceholderEl) {
                formPlaceholderEl.classList.add('hidden');
            }
        } else {
            if (formImgEl) {
                formImgEl.src = "";
                formImgEl.classList.add('hidden');
            }
            if (formPlaceholderEl) {
                formPlaceholderEl.classList.remove('hidden');
                formPlaceholderEl.innerText = u.fullName ? u.fullName.charAt(0).toUpperCase() : "?";
            }
        }

        const marketerBankSect = document.getElementById('ops-marketer-bank-section');
        const isMarketer = (u.role === 'Marketers' || u.role === 'Marketing Manager' || u.role === 'Lecturer');
        if (isMarketer) {
            if (marketerBankSect) marketerBankSect.classList.remove('hidden');
            document.getElementById('user-bankname').value = u.bankName || "";
            document.getElementById('user-bankbranch').value = u.bankBranch || "";
            document.getElementById('user-bankaccountnumber').value = u.bankAccountNumber || "";
            document.getElementById('user-bankaccountholder').value = u.bankAccountHolder || "";
        } else {
            if (marketerBankSect) marketerBankSect.classList.add('hidden');
            document.getElementById('user-bankname').value = "";
            document.getElementById('user-bankbranch').value = "";
            document.getElementById('user-bankaccountnumber').value = "";
            document.getElementById('user-bankaccountholder').value = "";
        }

        document.getElementById('user-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('user-submit-btn').innerText = "Update User";
    }

    function cancelUserEditing() {
        document.getElementById('user-form-header').innerText = "Register New Account";
        document.getElementById('user-edit-id').value = "";
        document.getElementById('user-fullname').value = "";
        document.getElementById('user-email').value = "";
        document.getElementById('user-username').value = "";
        document.getElementById('user-password').value = "";

        document.getElementById('user-profileimage-url').value = "";
        const formImgEl = document.getElementById('user-form-profile-img');
        const formPlaceholderEl = document.getElementById('user-form-profile-placeholder');
        if (formImgEl) {
            formImgEl.src = "";
            formImgEl.classList.add('hidden');
        }
        if (formPlaceholderEl) {
            formPlaceholderEl.classList.remove('hidden');
            formPlaceholderEl.innerText = "?";
        }

        const marketerBankSect = document.getElementById('ops-marketer-bank-section');
        if (marketerBankSect) marketerBankSect.classList.add('hidden');
        document.getElementById('user-bankname').value = "";
        document.getElementById('user-bankbranch').value = "";
        document.getElementById('user-bankaccountnumber').value = "";
        document.getElementById('user-bankaccountholder').value = "";

        document.getElementById('user-cancel-edit-btn').classList.add('hidden');
        document.getElementById('user-submit-btn').innerText = "Publish User";
    }

    function uploadUserFormProfileImage(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.nextElementSibling;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i> <span>Uploading...</span>`;
        if (window.lucide) lucide.createIcons();
        btn.disabled = true;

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
                btn.innerHTML = originalHtml;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                
                if (data.success) {
                    document.getElementById('user-profileimage-url').value = data.url;
                    
                    const imgEl = document.getElementById('user-form-profile-img');
                    const placeholderEl = document.getElementById('user-form-profile-placeholder');
                    if (imgEl) {
                        imgEl.src = data.url;
                        imgEl.classList.remove('hidden');
                    }
                    if (placeholderEl) {
                        placeholderEl.classList.add('hidden');
                    }
                } else {
                    showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                btn.innerHTML = originalHtml;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                showStatusAlert('Connection error. Could not upload image.', 'error');
            });
        };
        reader.readAsDataURL(file);
    }

    function deleteUserAccount(id) {
        if (!confirm("Are you sure you want to completely delete this user record?")) {
            return;
        }

        fetch('api.php?action=users&id=' + id, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert('User profile deleted.', 'success', () => { window.location.reload(); });
            }
        });
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
            icon.classList.remove('lucide-eye');
            icon.classList.add('lucide-eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
            icon.classList.remove('lucide-eye-off');
            icon.classList.add('lucide-eye');
        }
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    if (document.getElementById('user-role')) {
        document.getElementById('user-role').addEventListener('change', function() {
            const marketerBankSect = document.getElementById('ops-marketer-bank-section');
            if (this.value === 'Marketers' || this.value === 'Marketing Manager' || this.value === 'Lecturer') {
                if (marketerBankSect) marketerBankSect.classList.remove('hidden');
            } else {
                if (marketerBankSect) marketerBankSect.classList.add('hidden');
            }
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Settings actions
    function handleSaveSettings(e) {
        e.preventDefault();
        const academyName = document.getElementById('sett-name').value;
        const academyLogo = document.getElementById('sett-logo').value;
        const faviconUrl = document.getElementById('sett-favicon').value;
        const academyDescription = document.getElementById('sett-description').value;
        const contactEmail = document.getElementById('sett-email').value;
        const contactPhone = document.getElementById('sett-phone').value;
        const country = document.getElementById('sett-country').value;
        const currency = document.getElementById('sett-currency').value;
        const currencySymbol = document.getElementById('sett-symbol').value;
        const language = '<?= $activeLang ?>';
        const systemFont = document.getElementById('sett-font').value;
        const commissionPercentageMarketer = document.getElementById('sett-comm-marketer').value;
        const commissionPercentageStudent = document.getElementById('sett-comm-student').value;

        // Invoices and Cert Templates
        const certificateTemplate = {
            headerText: document.getElementById('cert-header').value,
            signatureText: document.getElementById('cert-signature-name').value,
            signatureRole: document.getElementById('cert-signature-role').value,
            bodyTemplate: document.getElementById('cert-body').value
        };

        const invoiceTemplate = {
            headerNotes: document.getElementById('inv-header').value,
            footerNotes: document.getElementById('inv-footer').value,
            termsAndConditions: document.getElementById('inv-terms').value
        };

        fetch('api.php?action=settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                academyName, academyLogo, faviconUrl, academyDescription,
                contactEmail, contactPhone, country, currency, currencySymbol,
                language, systemFont, commissionPercentageMarketer, commissionPercentageStudent,
                certificateTemplate, invoiceTemplate
            })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('System configuration saved successfully!', 'success', () => { window.location.reload(); });
        });
    }

    // Theme Engine studio
    function selectThemePreset(pri, sec, sidebar, mode) {
        document.getElementById('palette-primary-color').value = pri;
        document.getElementById('palette-primary-text').value = pri;
        document.getElementById('palette-secondary-color').value = sec;
        document.getElementById('palette-secondary-text').value = sec;
        document.getElementById('palette-sidebar-color').value = sidebar;
        document.getElementById('palette-sidebar-text').value = sidebar;
        document.getElementById('palette-mode').value = mode;
        
        showStatusAlert('Preset selected! Click "Apply Custom Palette" to save to system settings.', 'success');
    }

    if (document.getElementById('palette-primary-color')) {
        document.getElementById('palette-primary-color').onchange = function() {
            document.getElementById('palette-primary-text').value = this.value;
        };
    }
    if (document.getElementById('palette-secondary-color')) {
        document.getElementById('palette-secondary-color').onchange = function() {
            document.getElementById('palette-secondary-text').value = this.value;
        };
    }
    if (document.getElementById('palette-sidebar-color')) {
        document.getElementById('palette-sidebar-color').onchange = function() {
            document.getElementById('palette-sidebar-text').value = this.value;
        };
    }

    function handleApplyCustomColors(e) {
        e.preventDefault();
        const primaryColor = document.getElementById('palette-primary-text').value;
        const secondaryColor = document.getElementById('palette-secondary-text').value;
        const sidebarColor = document.getElementById('palette-sidebar-text').value;
        const themeMode = document.getElementById('palette-mode').value;

        fetch('api.php?action=settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ primaryColor, secondaryColor, sidebarColor, themeMode })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Custom styling palette applied successfully!', 'success', () => { window.location.reload(); });
        });
    }

    function uploadLogoImage(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.previousElementSibling;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i> <span>Uploading...</span>`;
        if (window.lucide) lucide.createIcons();
        btn.disabled = true;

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
                btn.innerHTML = originalHtml;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                
                if (data.success) {
                    document.getElementById('sett-logo').value = data.url;
                    showStatusAlert('Logo uploaded! Click "Save System Configuration Settings" to apply.', 'success');
                } else {
                    showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                btn.innerHTML = originalHtml;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                showStatusAlert('Connection error. Could not upload image.', 'error');
            });
        };
        reader.readAsDataURL(file);
    }

    // Session Log Audit functions
    function parseWorkedHours(workedHoursStr) {
        if (!workedHoursStr) return 0;
        const num = parseFloat(workedHoursStr);
        if (!isNaN(num) && num.toString().trim() === workedHoursStr.trim()) {
            return num;
        }
        const parts = workedHoursStr.replace(/to/i, '-').split('-');
        if (parts.length === 2) {
            const parseTimeStr = (str) => {
                const match = str.trim().match(/(\d+)[:.](\d+)\s*(AM|PM)?/i);
                if (match) {
                    let hours = parseInt(match[1]);
                    let minutes = parseInt(match[2]);
                    let ampm = match[3];
                    if (ampm) {
                        if (ampm.toUpperCase() === 'PM' && hours < 12) hours += 12;
                        if (ampm.toUpperCase() === 'AM' && hours === 12) hours = 0;
                    }
                    return hours + minutes / 60;
                }
                const hr = parseInt(str.trim());
                if (!isNaN(hr)) return hr;
                return null;
            };
            const t1 = parseTimeStr(parts[0]);
            const t2 = parseTimeStr(parts[1]);
            if (t1 !== null && t2 !== null) {
                let diff = t2 - t1;
                if (diff < 0) diff += 24;
                return diff;
            }
        }
        const match = workedHoursStr.match(/(\d+(\.\d+)?)/);
        return match ? parseFloat(match[1]) : 0;
    }

    function calculatePayoutAmount() {
        const rate = parseFloat(document.getElementById('approve-session-rate').value) || 0;
        const hours = parseFloat(document.getElementById('approve-session-hours-numeric').value) || 0;
        document.getElementById('approve-session-amount').value = (hours * rate).toFixed(2);
    }

    function openApproveSessionModal(logId, lecturerName, lesson, workedHours) {
        document.getElementById('approve-session-modal').classList.remove('hidden');
        document.getElementById('approve-session-log-id').value = logId;
        document.getElementById('approve-session-lecturer').innerText = lecturerName;
        document.getElementById('approve-session-lesson').innerText = lesson;
        document.getElementById('approve-session-hours-display').innerText = workedHours || '0';
        
        const numericHours = parseWorkedHours(workedHours);
        document.getElementById('approve-session-hours-numeric').value = numericHours;
        document.getElementById('approve-session-rate').value = 5000; // default rate
        document.getElementById('approve-session-amount').value = (numericHours * 5000).toFixed(2);
    }

    function closeApproveSessionModal() {
        document.getElementById('approve-session-modal').classList.add('hidden');
    }

    function submitSessionApproval(e) {
        e.preventDefault();
        const logId = document.getElementById('approve-session-log-id').value;
        const approvedAmount = document.getElementById('approve-session-amount').value;

        fetch('api.php?action=session-logs&id=' + logId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Approved', approvedAmount })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Session approved and salary log generated!', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error approving session: ' + data.error, 'error');
            }
        });
    }

    function handleSessionRejection(logId) {
        if (!confirm('Are you sure you want to reject this lecturer session log?')) return;

        fetch('api.php?action=session-logs&id=' + logId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Rejected' })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Session log has been rejected.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error rejecting session: ' + data.error, 'error');
            }
        });
    }

    // Batch Control Panel logic
    function handleBatchSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('batch-edit-id').value;
        const name = document.getElementById('batch-name').value;
        const limit = document.getElementById('batch-limit').value;
        const startDate = document.getElementById('batch-start-date').value;
        const isActive = document.getElementById('batch-is-active').checked;

        const url = id ? `api.php?action=batches&id=${id}` : 'api.php?action=batches';
        const method = id ? 'PUT' : 'POST';

        fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, limit, startDate, isActive })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert('Batch settings updated successfully.', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

    function editBatch(b) {
        document.getElementById('batch-form-header').innerHTML = `<i data-lucide="edit" class="w-4 h-4 text-blue-400 font-sans"></i> Edit Batch`;
        document.getElementById('batch-edit-id').value = b.id;
        document.getElementById('batch-name').value = b.name;
        document.getElementById('batch-limit').value = b.limit;
        document.getElementById('batch-start-date').value = b.startDate;
        document.getElementById('batch-is-active').checked = !!b.isActive;
        document.getElementById('batch-cancel-btn').classList.remove('hidden');
        document.getElementById('batch-submit-btn').innerText = "Update Batch";
        if (window.lucide) lucide.createIcons();
    }

    function cancelBatchEditing() {
        document.getElementById('batch-form-header').innerHTML = `<i data-lucide="plus-circle" class="w-4 h-4 text-blue-400 font-sans"></i> Create New Batch`;
        document.getElementById('batch-edit-id').value = "";
        document.getElementById('batch-name').value = "";
        document.getElementById('batch-limit').value = "";
        document.getElementById('batch-start-date').value = "";
        document.getElementById('batch-is-active').checked = false;
        document.getElementById('batch-cancel-btn').classList.add('hidden');
        document.getElementById('batch-submit-btn').innerText = "Save Batch";
        if (window.lucide) lucide.createIcons();
    }

    function setActiveBatch(id) {
        fetch(`api.php?action=batches&id=${id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ isActive: true })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert('Selected batch set as active intake.', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

</script>
