<?php
/**
 * views/admin.php - Super Admin & Owner Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$wallets = isset($db['wallets']) ? $db['wallets'] : [];
$salaries = isset($db['salaries']) ? $db['salaries'] : [];
$expenses = isset($db['expenses']) ? $db['expenses'] : [];
$transactions = isset($db['transactions']) ? $db['transactions'] : [];
$isSuperAdmin = ($activeRole === 'Super Admin');
$allowedFeatures = $isSuperAdmin 
    ? ["users", "courses", "scheduler", "whitelabel", "theme-engine", "email-settings", "widgets", "audits", "revenues", "services"]
    : (isset($settings['roleFeatures']['Owner']) ? $settings['roleFeatures']['Owner'] : ["users", "courses", "scheduler", "whitelabel", "theme-engine", "email-settings", "widgets", "audits", "revenues", "services"]);

if ($currentUser['role'] === 'Owner') {
    $allowedFeatures = array_values(array_diff($allowedFeatures, ["slips"]));
}


$lecturerUsers = array_filter($users, function($u) { return $u['role'] === 'Lecturer'; });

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
        "branding_title" => "நிறுவன முத்திரை (White Label)", "branding_desc" => "குறியீடு இல்லாமல் காட்சி சொத்துக்கள், வங்கி விவரங்கள் மற்றும் மாறும் சான்றிதழ்/விலைப்பட்டியல் இயந்திரங்களை வடிவமைக்கவும்.",
        "theme_studio_title" => "தீம் என்ஜின் ஸ்டுடியோ (Theme Engine)", "theme_studio_desc" => "நிகழ்நேரத்தில் அனைத்து மாணவர், விரிவுரையாளர் மற்றும் நிர்வாக போர்ட்டல்களுக்கும் காட்சி தட்டுகளை உள்ளமைக்கவும்."
    ]
];

$activeLang = isset($settings['language']) ? $settings['language'] : "English";
function t($key, $default) {
    global $translations, $activeLang;
    return isset($translations[$activeLang][$key]) ? $translations[$activeLang][$key] : $default;
}

$hasBrandingClearance = ($currentUser['role'] === 'Super Admin' || $currentUser['role'] === 'Owner');
?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="flex flex-col sm:flex-row md:flex-col justify-between items-start sm:items-center md:items-start gap-4 mb-4 md:mb-6">
            <div class="min-w-0 w-full sm:w-auto md:w-full">
                <span class="text-xs tracking-widest text-blue-500 font-mono block mb-1"><?= htmlspecialchars($activeRole === 'Super Admin' ? 'SUPER ADMIN PANEL' : 'OWNER PANEL') ?></span>
                <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
                <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
            </div>

            <?php if ($isSuperAdmin): ?>
            <!-- Impersonation Selector -->
            <div class="w-full sm:w-48 md:w-full p-2.5 md:p-3 bg-blue-950/20 rounded-lg border border-blue-500/20 shrink-0">
                <span class="text-[9px] md:text-[10px] tracking-wider text-blue-400 font-bold block mb-1.5 md:mb-2 text-center uppercase">VIEW-AS-USER CONTROL</span>
                <select 
                    id="impersonation-select"
                    onchange="triggerImpersonation(this.value)"
                    class="w-full bg-slate-900 border border-slate-800 text-[10px] md:text-[11px] text-white py-0.5 md:py-1 rounded px-1.5 focus:outline-none"
                >
                    <option value="">&mdash; None (Admin Default) &mdash;</option>
                    <option value="Student" <?= $impersonatedRole === 'Student' ? 'selected' : '' ?>>View Student Dashboard</option>
                    <option value="Lecturer" <?= $impersonatedRole === 'Lecturer' ? 'selected' : '' ?>>View Lecturer Dashboard</option>
                    <option value="Marketers" <?= $impersonatedRole === 'Marketers' ? 'selected' : '' ?>>View Marketer Dashboard</option>
                    <option value="Marketing Manager" <?= $impersonatedRole === 'Marketing Manager' ? 'selected' : '' ?>>View Marketing Manager Dashboard</option>
                    <option value="Operations Manager" <?= $impersonatedRole === 'Operations Manager' ? 'selected' : '' ?>>View Operations Dashboard</option>
                    <option value="Accountant Manager" <?= $impersonatedRole === 'Accountant Manager' ? 'selected' : '' ?>>View Accountant/Finance Dashboard</option>
                    <option value="Owner" <?= $impersonatedRole === 'Owner' ? 'selected' : '' ?>>View Owner Dashboard</option>
                </select>
            </div>
            <?php endif; ?>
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

            <?php if (in_array("users", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('users')"
                    id="tab-btn-users"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="users" class="w-4.5 h-4.5"></i>
                    <span><?= t("accounts", "Institutional Accounts") ?></span>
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

            <?php if ($hasBrandingClearance): ?>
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

                <?php if (in_array("email-settings", $allowedFeatures)): ?>
                    <button 
                        onclick="switchTab('email-settings')"
                        id="tab-btn-email-settings"
                        class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                    >
                        <i data-lucide="mail" class="w-4.5 h-4.5"></i>
                        <span>Email Configuration</span>
                    </button>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (in_array("widgets", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('widgets')"
                    id="tab-btn-widgets"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="grid" class="w-4.5 h-4.5"></i>
                    <span><?= t("widgets", "Dashboard Builder") ?></span>
                </button>
            <?php endif; ?>

            <?php if (in_array("audits", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('audits')"
                    id="tab-btn-audits"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="activity" class="w-4.5 h-4.5"></i>
                    <span><?= t("audits", "System Audits Logs") ?></span>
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

            <?php if (in_array("wallets", $allowedFeatures) || $isSuperAdmin || $currentUser['role'] === 'Owner'): ?>
                <button 
                    onclick="switchTab('wallets')"
                    id="tab-btn-wallets"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="banknote" class="w-4.5 h-4.5"></i>
                    <span>Wallets & Accounts</span>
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

            <?php if ($isSuperAdmin): ?>
                <button 
                    onclick="switchTab('credentials')"
                    id="tab-btn-credentials"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="key" class="w-4.5 h-4.5"></i>
                    <span>Credentials Registry</span>
                </button>
            <?php endif; ?>


        </nav>

        <div class="hidden md:block mt-auto pt-4 border-t border-slate-800 text-center font-mono text-[10px] text-slate-500">
            Control-Panel Version 1.10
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

        <!-- Tab: Users -->
        <div id="tab-content-users" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Institutional Accounts Console</h1>
                    <p class="text-slate-400 text-sm mt-1">Manage accounts metadata, status controls, and role authorizations.</p>
                </div>
                <!-- Admin Earnings Metrics -->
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
                                <?php foreach ($users as $u): 
                                    if ($u['role'] === 'Student') continue; // Do not show students in institutional accounts
                                ?>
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
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $u['status'] === 'Active' ? 'bg-[#10b981]/15 text-[#10b981]' : 'bg-rose-500/15 text-rose-400' ?>"><?= $u['status'] ?></span>
                                        </td>
                                        <td class="py-3 text-right">
                                            <div class="flex gap-2 justify-end">
                                                <button onclick="editUserAccount(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-blue-400 font-semibold hover:underline">Edit</button>
                                                <?php if ($currentUser['role'] === 'Super Admin' && $currentUser['id'] !== $u['id']): ?>
                                                    <button onclick="deleteUserAccount('<?= $u['id'] ?>')" class="text-rose-400 font-semibold hover:underline">Delete</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
                            <input type="email" id="user-email" placeholder="student@academyerp.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">NIC (National Identity Card)</label>
                            <input type="text" id="user-nic" placeholder="e.g. 199912345678 or 991234567V" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label id="user-username-label" class="text-slate-400 block mb-1">Username (Optional)</label>
                            <input type="text" id="user-username" placeholder="e.g. sahan123" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Session Passkey (Leave blank to keep current when editing)</label>
                            <div class="relative flex items-center">
                                <input type="password" id="user-password" placeholder="Choose strong passkey" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 pr-10 text-white" />
                                <button type="button" onclick="togglePasswordVisibility('user-password', this)" class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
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
                        <div id="admin-student-details-section" class="hidden space-y-4 pt-2 border-t border-slate-800/40">
                            <!-- Active Intake Batch Indicator (Read-Only) -->
                            <?php 
                            $activeBatch = null;
                            if (isset($db['batches'])) {
                                foreach ($db['batches'] as $b) {
                                    if (isset($b['isActive']) && $b['isActive']) {
                                        $activeBatch = $b;
                                        break;
                                    }
                                }
                            }
                            $batchText = $activeBatch ? ($activeBatch['name'] . ' (Starts on: ' . date('F jS', strtotime($activeBatch['startDate'])) . ')') : 'No Active Batch';
                            ?>
                            <div>
                                <label class="text-slate-400 block mb-1">Target Registration Cohort</label>
                                <input type="text" value="Registering for: <?= htmlspecialchars($batchText) ?>" class="w-full bg-slate-900/50 border border-slate-800 rounded px-2.5 py-2 text-slate-400 cursor-not-allowed font-semibold font-sans" readonly />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Registered By (Marketer Username)</label>
                                <input type="text" id="user-addedby" placeholder="e.g. marketer" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Select Service</label>
                                <select id="user-course" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                    <option value="">-- Choose Course/Offering --</option>
                                    <optgroup label="Academy Courses" class="bg-slate-950 text-slate-300">
                                        <?php foreach ($courses as $c): ?>
                                            <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['title']) ?> (Rs. <?= number_format($c['price']) ?>)</option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                    <optgroup label="Services & Telegram Groups" class="bg-slate-950 text-slate-300">
                                        <?php foreach ($services as $srv): ?>
                                            <option value="<?= htmlspecialchars($srv['id']) ?>:One Month"><?= htmlspecialchars($srv['title']) ?> - One Month (Rs. <?= number_format($srv['price_one_month']) ?>)</option>
                                            <option value="<?= htmlspecialchars($srv['id']) ?>:Lifetime"><?= htmlspecialchars($srv['title']) ?> - Lifetime (Rs. <?= number_format($srv['price_lifetime']) ?>)</option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </select>
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Payment Type</label>
                                <select id="user-payment-type" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" onchange="toggleDueDateField(this, 'user-due-date-container', 'user-package-desc-container')">
                                    <option value="Package01">Package 01 – Live Class Only (Rs. 5,000)</option>
                                    <option value="Package02">Package 02 – Live + Recordings (Rs. 9,900)</option>
                                    <option value="Package03">Package 03 – VIP Complete (Best Value) (Rs. 19,900)</option>
                                    <option value="Half">Package 04 – Half Payment Installment</option>
                                </select>
                                <div id="user-package-desc-container" class="hidden mt-2 p-3 bg-slate-950/60 border border-slate-800/80 rounded text-[11px] leading-relaxed text-slate-300 font-sans"></div>
                            </div>
                            <div id="user-due-date-container" class="hidden">
                                <label class="text-slate-400 block mb-1">Due Date</label>
                                <input type="date" id="user-due-date" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Select Bank Account Paid To</label>
                                <select id="user-bank" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                    <?php 
                                    $bankAccs = isset($settings['bankAccounts']) ? $settings['bankAccounts'] : [];
                                    if (empty($bankAccs)): ?>
                                        <option value="Commercial Bank">Commercial Bank</option>
                                    <?php else: 
                                        foreach ($bankAccs as $ba): ?>
                                            <option value="<?= htmlspecialchars($ba['bankName']) ?>"><?= htmlspecialchars($ba['bankName']) ?> - <?= htmlspecialchars($ba['accountNumber']) ?></option>
                                        <?php endforeach;
                                    endif; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1 font-mono">Upload Payment Slip</label>
                                <div class="flex items-center gap-2">
                                    <input type="file" id="user-slip" accept="image/*,application/pdf" class="hidden" onchange="uploadAdminRegistrationSlip(this)" />
                                    <button type="button" onclick="document.getElementById('user-slip').click()" class="px-4 py-2 bg-slate-800 border border-slate-700 text-white rounded text-xs font-semibold hover:bg-slate-750 transition flex items-center gap-2">
                                        <i data-lucide="upload" class="w-4.5 h-4.5"></i>
                                        <span>Select Slip File</span>
                                    </button>
                                    <span id="user-slip-filename" class="text-slate-400 text-xs italic">No file selected</span>
                                    <input type="hidden" id="user-slip-url" />
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-slate-400 block mb-1">Role Type</label>
                                <select id="user-role" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                    <option value="Lecturer">Lecturer</option>
                                    <option value="Marketers">Marketers</option>
                                    <option value="Marketing Manager">Marketing Manager</option>
                                    <option value="Operations Manager">Operations Manager</option>
                                    <option value="Accountant Manager">Accountant Manager</option>
                                    <option value="Owner">Owner</option>
                                    <?php if ($isSuperAdmin): ?>
                                        <option value="Super Admin">Super Admin</option>
                                    <?php endif; ?>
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
                        <div id="admin-marketer-bank-section" class="hidden space-y-4 pt-2 border-t border-slate-800/40">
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

        <!-- Tab: Course Syllabus (Same editing features as Ops but embedded here) -->
        <div id="tab-content-courses" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Course Syllabus Hub</h1>
                <p class="text-slate-400 text-sm mt-1">Manage active courses and prices.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Syllabus listing -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300">Registered Courses</h3>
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
                                    <button onclick="openCourseEditor(<?= htmlspecialchars(json_encode($c)) ?>)" class="px-2.5 py-1.5 bg-slate-900 border border-slate-800 hover:bg-slate-850 rounded font-semibold text-white">Edit</button>
                                    <button onclick="handleArchiveCourse('<?= $c['id'] ?>', '<?= htmlspecialchars($c['title']) ?>')" class="px-2.5 py-1.5 bg-rose-600/15 border border-rose-500/20 text-rose-400 rounded hover:bg-rose-600 hover:text-white">Archive</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Form Course editor -->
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
                            <label class="text-slate-400 block mb-1">Syllabus Instructor</label>
                            <select id="course-lecturer-f" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <?php foreach ($lecturerUsers as $usr): ?>
                                    <option value="<?= $usr['id'] ?>"><?= htmlspecialchars($usr['fullName']) ?></option>
                                <?php endforeach; ?>
                            </select>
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

        <!-- Tab: White Label System settings -->
        <div id="tab-content-whitelabel" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white"><?= t("branding_title", "Institutional Branding (White Label)") ?></h1>
                <p class="text-slate-400 text-sm mt-1"><?= t("branding_desc", "Configure visual assets, color HEX schemes, bank details, and dynamic certificate/invoice engines graphically without code.") ?></p>
            </div>

            <form onsubmit="handleSaveSettings(event)" class="space-y-6 text-xs">
                <!-- System Maintenance Lockouts (Nested at the absolute top of the form) -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-sm text-slate-200">System Maintenance Mode</h3>
                            <p class="text-slate-400 text-xs mt-0.5">Toggle maintenance lockout overlays dynamically to block general roles from accessing portal features during downtime.</p>
                        </div>
                        
                        <!-- Toggle Switch Component -->
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="text-[10px] font-mono text-slate-400 uppercase" id="maint-status-label"><?= !empty($settings['ownerMaintenance']) ? 'Active' : 'Inactive' ?></span>
                            <label class="relative inline-flex items-center cursor-pointer select-none">
                                <input type="checkbox" id="sett-maint-owner" onchange="document.getElementById('maint-status-label').innerText = this.checked ? 'Active' : 'Inactive'" class="sr-only peer" <?= !empty($settings['ownerMaintenance']) ? 'checked' : '' ?> />
                                <div class="w-11 h-6 bg-slate-800 rounded-full peer peer-focus:ring-0 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-slate-400 peer-checked:after:bg-blue-400 after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-950 border border-slate-700/50"></div>
                            </label>
                        </div>
                    </div>

                    <!-- Super Admin Only Option: Lock out Owner as well (Full System Lockdown) -->
                    <?php if ($isSuperAdmin): ?>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-slate-900">
                            <div>
                                <h4 class="font-bold text-xs text-slate-200">Full System Lockdown (Lock out Owner)</h4>
                                <p class="text-slate-500 text-[10px] mt-0.5 font-sans">Extend the lockout to Owner and Super Admin accounts (Restricts portal usage exclusively to Super Administrators).</p>
                            </div>
                            
                            <!-- Toggle Switch Component -->
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-[10px] font-mono text-slate-400 uppercase" id="maint-super-status-label"><?= !empty($settings['superAdminMaintenance']) ? 'Active' : 'Inactive' ?></span>
                                <label class="relative inline-flex items-center cursor-pointer select-none">
                                    <input type="checkbox" id="sett-maint-super" onchange="document.getElementById('maint-super-status-label').innerText = this.checked ? 'Active' : 'Inactive'" class="sr-only peer" <?= !empty($settings['superAdminMaintenance']) ? 'checked' : '' ?> />
                                    <div class="w-11 h-6 bg-slate-800 rounded-full peer peer-focus:ring-0 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-slate-400 peer-checked:after:bg-rose-500 after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-950/30 border border-slate-700/50"></div>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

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
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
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
                        <div>
                            <label class="text-slate-400 block mb-1">System Language Mode</label>
                            <select id="sett-lang" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="English" <?= $activeLang === 'English' ? 'selected' : '' ?>>English</option>
                                <option value="Sinhalese (Sri Lanka)" <?= $activeLang === 'Sinhalese (Sri Lanka)' ? 'selected' : '' ?>>Sinhalese</option>
                                <option value="Tamil (Sri Lanka)" <?= $activeLang === 'Tamil (Sri Lanka)' ? 'selected' : '' ?>>Tamil</option>
                            </select>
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

                <!-- Emergency Technical Lock (Nested Inside White-Label settings) -->
                <?php if ($isSuperAdmin): ?>
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                        <h3 class="font-bold text-sm text-slate-200">Emergency Lockdown Controls</h3>
                        <p class="text-slate-400 text-xs mt-0.5">Toggle emergency lockout switches dynamically to restrict login access during database recovery or server maintenance.</p>
                        
                        <div class="space-y-4 pt-2 border-t border-slate-900">
                            <!-- Toggle Emergency Lock -->
                            <div class="flex items-start gap-3 p-3 bg-slate-900/60 rounded-lg border border-slate-850">
                                <input type="checkbox" id="sett-maint-emergency" onchange="toggleEmergencyScopeFields(this.checked)" class="w-4 h-4 rounded bg-slate-950 border-slate-800 text-rose-500 focus:ring-0 cursor-pointer mt-0.5" <?= !empty($settings['emergencyTechnicalLock']) ? 'checked' : '' ?> />
                                <div>
                                    <label for="sett-maint-emergency" class="font-bold text-slate-200 cursor-pointer text-xs text-rose-400">Activate Emergency Technical Lock</label>
                                    <span class="text-[10px] text-slate-500 block mt-0.5 font-sans">Completely blocks login attempts with a prominent red warning message.</span>
                                </div>
                            </div>

                            <!-- Scope Selector -->
                            <div id="emergency-scope-container" class="<?= empty($settings['emergencyTechnicalLock']) ? 'hidden' : '' ?> space-y-3 pl-7">
                                <div>
                                    <label class="text-slate-400 block mb-1">Emergency Lockdown Scope</label>
                                    <select id="sett-maint-emergency-scope" onchange="toggleEmergencyRoleCheckboxes(this.value)" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white font-sans">
                                        <option value="global" <?= (isset($settings['emergencyLockScope']) && $settings['emergencyLockScope'] === 'global') ? 'selected' : '' ?>>Global Lockdown (All Users)</option>
                                        <option value="targeted" <?= (isset($settings['emergencyLockScope']) && $settings['emergencyLockScope'] === 'targeted') ? 'selected' : '' ?>>Targeted Roles Lockdown</option>
                                    </select>
                                </div>

                                <!-- Targeted Roles checkboxes -->
                                <div id="emergency-roles-container" class="<?= (isset($settings['emergencyLockScope']) && $settings['emergencyLockScope'] === 'targeted') ? '' : 'hidden' ?> space-y-2">
                                    <label class="text-slate-400 block mb-1 font-bold">Select Roles to Lock Out</label>
                                    <?php 
                                    $lockedRoles = isset($settings['emergencyLockedRoles']) ? $settings['emergencyLockedRoles'] : [];
                                    $rolesToRender = ['Student', 'Marketer', 'Marketing Manager', 'Lecturer', 'Operations Manager', 'Owner'];
                                    foreach ($rolesToRender as $role): 
                                    ?>
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" name="emergency-roles" value="<?= $role ?>" id="role-lock-<?= $role ?>" class="w-3.5 h-3.5 rounded bg-slate-950 border-slate-800 text-rose-500 focus:ring-0 cursor-pointer" <?= in_array($role, $lockedRoles) ? 'checked' : '' ?> />
                                            <label for="role-lock-<?= $role ?>" class="text-slate-300 cursor-pointer text-xs"><?= $role ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                </div>

                <div class="text-right">
                    <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-500 rounded font-semibold text-white uppercase tracking-wider text-xs">
                        Save System Configuration Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Tab: Email Configuration settings -->
        <div id="tab-content-email-settings" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Email Configuration & Templates</h1>
                <p class="text-slate-400 text-sm mt-1">Configure SMTP mailer preferences and customize notification/reminder templates with pre-filled defaults.</p>
            </div>

            <form onsubmit="handleSaveEmailSettings(event)" class="space-y-6 text-xs font-sans">
                <!-- SMTP Settings Container -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                    <h3 class="font-bold text-sm text-slate-200">SMTP Server Configuration</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="text-slate-400 block mb-1">SMTP Host</label>
                            <input type="text" id="email-smtp-host" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_smtp_host'] ?? 'smtp.mailtrap.io') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">SMTP Port</label>
                            <input type="text" id="email-smtp-port" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_smtp_port'] ?? '2525') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">SMTP Username</label>
                            <input type="text" id="email-smtp-user" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_smtp_user'] ?? 'smtp_user_test') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">SMTP Password</label>
                            <input type="password" id="email-smtp-pass" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_smtp_pass'] ?? 'smtp_pass_test') ?>" required />
                        </div>
                    </div>
                </div>

                <!-- Template Settings -->
                <div class="grid grid-cols-1 gap-6">
                    <!-- Welcome Email Template -->
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-3">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-sm text-slate-200">Welcome Email Template</h3>
                            <span class="text-[10px] text-slate-500 font-mono">Placeholders: <code>{student_name}</code>, <code>{course_name}</code></span>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Subject</label>
                            <input type="text" id="email-welcome-subject" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_welcome_subject'] ?? 'Welcome to the Academy! - Registration Confirmed') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Body</label>
                            <textarea id="email-welcome-body" rows="4" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white font-sans leading-normal" required><?= htmlspecialchars($settings['email_welcome_body'] ?? "Dear {student_name}, Welcome to our Academy! We are excited to inform you that your registration for the {course_name} course has been successfully processed. We will send further details shortly. Regards, Academy Team.") ?></textarea>
                        </div>
                    </div>

                    <!-- Half Payment Reminder Template -->
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-3">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-sm text-slate-200">Half Payment Reminder Template</h3>
                            <span class="text-[10px] text-slate-500 font-mono">Placeholders: <code>{student_name}</code>, <code>{course_name}</code>, <code>{renew_date}</code></span>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Subject</label>
                            <input type="text" id="email-reminder-subject" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_reminder_subject'] ?? 'Important: Remaining Course Fee Payment Reminder') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Body</label>
                            <textarea id="email-reminder-body" rows="4" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white font-sans leading-normal" required><?= htmlspecialchars($settings['email_reminder_body'] ?? "Dear {student_name}, This is a friendly reminder from the Academy. Your next payment for the {course_name} course is due tomorrow ({renew_date}). Please update your balance to ensure uninterrupted access to classes. Thank you!") ?></textarea>
                        </div>
                    </div>

                    <!-- Marketer Salary/Commission Template -->
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-3">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-sm text-slate-200">Marketer Salary/Commission Template</h3>
                            <span class="text-[10px] text-slate-500 font-mono">Placeholders: <code>{marketer_name}</code>, <code>{student_count}</code>, <code>{commission_amount}</code></span>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Subject</label>
                            <input type="text" id="email-commission-subject" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" value="<?= htmlspecialchars($settings['email_commission_subject'] ?? 'Monthly Commission Report Processed') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Body</label>
                            <textarea id="email-commission-body" rows="4" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white font-sans leading-normal" required><?= htmlspecialchars($settings['email_commission_body'] ?? "Hello {marketer_name}, Your commission for this month has been successfully processed by the finance department. Total students registered through your link: {student_count}. Your total payout amount is Rs. {commission_amount}. Thank you for your hard work!") ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Diagnostics/Utility Tasks -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                    <div>
                        <h3 class="font-bold text-sm text-slate-200">System Diagnostics & Utility Tasks</h3>
                        <p class="text-slate-400 text-xs mt-0.5">Manually execute the daily billing scheduler check to scan active half-payment plans and dispatch reminders.</p>
                    </div>
                    <button type="button" onclick="runDailyReminderCheck()" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded text-xs font-semibold">
                        Run Daily Payment Reminder Check
                    </button>
                </div>

                <div class="text-right">
                    <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-500 rounded font-semibold text-white uppercase tracking-wider text-xs">
                        Save Email & Template Settings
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

        <!-- Tab: System Maintenance Controls -->


        <!-- Tab: Widgets Builder -->
        <div id="tab-content-widgets" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white"><?= t("widgets", "Dashboard Builder") ?></h1>
                <p class="text-slate-400 text-sm mt-1">Configure layout visibility of metrics widgets inside dashboards.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel text-xs max-w-xl">
                <h3 class="font-bold text-sm mb-4 text-white">Toggle Active Dashboard Widgets</h3>
                <div class="divide-y divide-slate-800 space-y-3">
                    <div class="flex items-center justify-between py-2.5 text-slate-300">
                        <div>
                            <span class="font-bold text-slate-200 block">Institutional Revenue Summary</span>
                            <span class="text-[10px] text-slate-500 font-mono">Displays summary metrics cards of revenues and payouts.</span>
                        </div>
                        <input type="checkbox" checked class="w-4 h-4 rounded bg-slate-900 border-slate-800" />
                    </div>
                    <div class="flex items-center justify-between py-2.5 text-slate-300">
                        <div>
                            <span class="font-bold text-slate-200 block">Active Courses Catalogs</span>
                            <span class="text-[10px] text-slate-500 font-mono">Lists courses available in catalog.</span>
                        </div>
                        <input type="checkbox" checked class="w-4 h-4 rounded bg-slate-900 border-slate-800" />
                    </div>
                    <div class="flex items-center justify-between py-2.5 text-slate-300">
                        <div>
                            <span class="font-bold text-slate-200 block">Security Auditing Logs</span>
                            <span class="text-[10px] text-slate-500 font-mono">Lists system logins and whitelabel audits.</span>
                        </div>
                        <input type="checkbox" checked class="w-4 h-4 rounded bg-slate-900 border-slate-800" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: System Audits & Recovery -->
        <div id="tab-content-audits" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6 font-sans">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white"><?= t("audits", "System Audits Logs") ?></h1>
                <p class="text-slate-400 text-sm mt-1">Audit administrative operations logs, purges, database resets, and multi-format recovery backups.</p>
            </div>

            <?php if ($isSuperAdmin): ?>
            <!-- Actions grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs font-semibold">
                <button onclick="handleClearLogs()" class="p-4 bg-slate-950 hover:bg-slate-900 border border-slate-800 rounded-xl text-center text-rose-400 glass-panel">
                    <i data-lucide="trash-2" class="w-5 h-5 mx-auto mb-2 text-rose-500"></i>
                    Purge System Audit Logs
                </button>
                <button onclick="handleResetSystem()" class="p-4 bg-slate-950 hover:bg-slate-900 border border-slate-800 rounded-xl text-center text-amber-400 glass-panel">
                    <i data-lucide="refresh-cw" class="w-5 h-5 mx-auto mb-2 text-amber-500"></i>
                    Reset System Database
                </button>
                <a href="api.php?action=system-export&format=mysql" class="p-4 bg-slate-950 hover:bg-slate-900 border border-slate-800 rounded-xl text-center text-blue-400 glass-panel block">
                    <i data-lucide="banknote" class="w-5 h-5 mx-auto mb-2 text-blue-500"></i>
                    Download MySQL Dump DDL
                </a>
                <a href="api.php?action=system-export&format=zip" class="p-4 bg-slate-950 hover:bg-slate-900 border border-slate-800 rounded-xl text-center text-emerald-400 glass-panel block">
                    <i data-lucide="shield-check" class="w-5 h-5 mx-auto mb-2 text-emerald-500"></i>
                    Download ZIP Recovery Bundle
                </a>
            </div>
            <?php endif; ?>

            <!-- Audits list table -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel mt-6 min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Active Audit Trails Logs</h3>
                <div class="overflow-x-auto select-text">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Date Time</th>
                                <th class="py-2.5">Staff / User</th>
                                <th class="py-2.5">Audit Action</th>
                                <th class="py-2.5">Metadata Details</th>
                                <th class="py-2.5">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($auditLogs as $log): ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['time']) ?></td>
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($log['userName']) ?></span>
                                        <span class="text-[10px] text-slate-500 font-mono block"><?= htmlspecialchars($log['role']) ?></span>
                                    </td>
                                    <td class="py-3 font-semibold text-blue-400"><?= htmlspecialchars($log['action']) ?></td>
                                    <td class="py-3 text-slate-300"><?= htmlspecialchars($log['details']) ?></td>
                                    <td class="py-3 font-mono text-slate-500"><?= htmlspecialchars($log['ipAddress']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
            <div class="grid grid-cols-1 sm:grid-cols-<?= in_array("slips", $allowedFeatures) ? '2' : '1' ?> gap-6">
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
            </div>

            <!-- Revenue Chart -->
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel">
                <h3 class="font-bold text-sm mb-4 text-white">Monthly Certified Cash Flow</h3>
                <div class="h-80 w-full relative">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tab: Wallets & Accounts -->
        <div id="tab-content-wallets" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                <div>
                    <h2 class="text-xl md:text-2xl font-extrabold text-white">Wallets & Bank Accounts Desk</h2>
                    <p class="text-slate-400 text-xs mt-1">Manage institutional banks, cash-registers, and online wallets. Handle balance shifts between repositories.</p>
                </div>
                <button onclick="openAddWalletModal()" class="px-4 py-2 bg-emerald-600 text-slate-950 font-bold hover:opacity-90 rounded text-xs uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Register Account</span>
                </button>
            </div>

            <!-- Wallets Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($wallets as $w): ?>
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex flex-col justify-between h-40 glass-panel relative">
                        <button onclick="handleDeleteWallet('<?= $w['id'] ?>', '<?= htmlspecialchars($w['name']) ?>')" class="absolute top-4 right-4 text-slate-600 hover:text-rose-400 transition" title="Close/Delete Account">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                        <div>
                            <span class="text-[10px] text-slate-500 font-mono tracking-widest block">WALLET / BANK REPOSITORY</span>
                            <h4 class="font-bold text-slate-200 mt-1"><?= htmlspecialchars($w['name']) ?></h4>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-500 block font-mono">REPRESENTATIVE BALANCE</span>
                            <span class="text-xl font-bold font-mono text-emerald-450">Rs. <?= number_format($w['balance'], 2) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($wallets)): ?>
                    <div class="col-span-3 p-8 bg-slate-950 border border-slate-800 text-center text-slate-500">No active bank accounts seeded. Create one.</div>
                <?php endif; ?>
            </div>

            <!-- Add Wallet Modal -->
            <div id="add-wallet-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white">Register Wallet/Bank Account</h3>
                        <button onclick="closeAddWalletModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    
                    <form onsubmit="handleAddWallet(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Account/Bank Name</label>
                            <input type="text" id="new-wallet-name" placeholder="e.g. PayPal Core, HNB Primary" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Opening/Starting Cash Balance (Rs.)</label>
                            <input type="number" step="0.01" id="new-wallet-balance" placeholder="e.g. 50000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closeAddWalletModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-[#10b981] text-xs font-bold text-slate-950 rounded hover:opacity-90">Create Account</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Silent Edit Wallet Modal -->
            <div id="silent-edit-wallet-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white">Silent Edit Wallet Balance</h3>
                        <button onclick="closeSilentEditWalletModal()" type="button" class="text-slate-400 hover:text-white transition cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    
                    <form onsubmit="handleSilentEditWalletSubmit(event)" class="space-y-4">
                        <input type="hidden" id="silent-wallet-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Wallet/Bank Name</label>
                            <input type="text" id="silent-wallet-name" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-405 cursor-not-allowed" readonly />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Wallet Balance (Rs.)</label>
                            <input type="number" step="0.01" id="silent-wallet-balance" placeholder="e.g. 50000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <button onclick="closeSilentEditWalletModal()" type="button" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-450 hover:text-white rounded text-xs cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded text-xs uppercase tracking-wider cursor-pointer">Save Silently</button>
                        </div>
                    </form>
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
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="text-slate-400 block mb-1">Settle to Wallet/Account</label>
                                    <select id="audit-wallet-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required>
                                        <option value="">-- Select Wallet --</option>
                                        <?php foreach ($wallets as $w): ?>
                                            <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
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

        <?php if ($isSuperAdmin): ?>
        <!-- Tab: Credentials Registry -->
        <div id="tab-content-credentials" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">System Credentials Registry</h1>
                    <p class="text-slate-400 text-sm mt-1">Global audit view of active user passkeys, credentials, and associated billing coordinates.</p>
                </div>
                <div class="w-full md:w-80">
                    <div class="relative flex items-center">
                        <input 
                            type="text" 
                            id="credentials-search" 
                            onkeyup="filterCredentialsRegistry()" 
                            placeholder="Search names, usernames, or roles..." 
                            class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-white pl-9 focus:outline-none focus:border-blue-500 transition" 
                        />
                        <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3"></i>
                    </div>
                </div>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">User Profile & Role</th>
                                <th class="py-2.5">Email Address</th>
                                <th class="py-2.5 font-mono">Username</th>
                                <th class="py-2.5 font-mono">Access Passkey</th>
                                <th class="py-2.5">Wallet Balance</th>
                                <th class="py-2.5">Status</th>
                                <th class="py-2.5">Bank Information</th>
                                <th class="py-2.5 text-right font-mono">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($db['users'] as $usr): 
                                $searchTarget = strtolower($usr['fullName'] . ' ' . (isset($usr['username']) ? $usr['username'] : '') . ' ' . $usr['role']);
                            ?>
                                <tr class="credential-row hover:bg-slate-900/50 transition" data-search-target="<?= htmlspecialchars($searchTarget) ?>">
                                    <td class="py-3 flex items-center gap-3">
                                        <?php if (!empty($usr['profileImage']) && (strpos($usr['profileImage'], 'http') === 0 || strpos($usr['profileImage'], '/') === 0 || strpos($usr['profileImage'], 'data:') === 0 || strpos($usr['profileImage'], 'uploads/') === 0)): ?>
                                            <img src="<?= htmlspecialchars($usr['profileImage']) ?>" class="w-8 h-8 rounded-full object-cover border border-slate-800" />
                                        <?php else: ?>
                                            <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-slate-450 text-[10px] uppercase">
                                                <?= strtoupper(substr($usr['fullName'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($usr['fullName']) ?></span>
                                            <span class="text-[9px] text-blue-400 font-semibold uppercase tracking-wider block mt-0.5"><?= htmlspecialchars($usr['role']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($usr['email']) ?></td>
                                    <td class="py-3 font-mono font-bold text-slate-300"><?= htmlspecialchars(isset($usr['username']) && !empty($usr['username']) ? $usr['username'] : '-') ?></td>
                                    <td class="py-3 font-mono font-bold text-emerald-400 select-all"><?= htmlspecialchars($usr['password']) ?></td>
                                    <td class="py-3 font-mono">Rs. <?= number_format(isset($usr['walletBalance']) ? $usr['walletBalance'] : 0.00, 2) ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $usr['status'] === 'Active' ? 'bg-[#10b981]/15 text-[#10b981]' : 'bg-rose-500/15 text-rose-400' ?>"><?= $usr['status'] ?></span>
                                    </td>
                                    <td class="py-3 text-[11px] text-slate-350 leading-relaxed font-sans">
                                        <?php if (!empty($usr['bankName']) || !empty($usr['bankAccountNumber'])): ?>
                                            <div class="font-bold text-slate-200"><?= htmlspecialchars($usr['bankName']) ?></div>
                                            <div class="font-mono text-[10px]"><?= htmlspecialchars($usr['bankAccountNumber']) ?></div>
                                            <div class="text-slate-500 text-[10px]">Holder: <?= htmlspecialchars($usr['bankAccountHolder']) ?> (<?= htmlspecialchars($usr['bankBranch']) ?>)</div>
                                        <?php else: ?>
                                            <span class="text-slate-500 italic">No details seeded</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 text-right">
                                        <?php if ($usr['id'] !== $currentUser['id']): ?>
                                            <button 
                                                onclick="jumpAnonymousToUser('<?= $usr['id'] ?>')"
                                                class="px-2 py-1 bg-amber-600/15 border border-amber-500/20 hover:bg-amber-600 hover:text-slate-950 text-amber-400 font-semibold rounded text-[10px] transition flex items-center gap-1 ml-auto"
                                                title="Jump silently to this user's dashboard portal"
                                            >
                                                <i data-lucide="shield-alert" class="w-3 h-3"></i>
                                                <span>Jump Anonymous</span>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-slate-500 italic text-[10px]">Current Session</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>



    </div>
</div>

<script>
    function toggleDueDateField(selectEl, containerId, descContainerId) {
        if (!selectEl) return;
        const container = document.getElementById(containerId);
        if (container) {
            const input = container.querySelector('input');
            if (selectEl.value === 'Half') {
                container.classList.remove('hidden');
                if (input) input.required = true;
            } else {
                container.classList.add('hidden');
                if (input) {
                    input.required = false;
                    input.value = '';
                }
            }
        }

        if (!descContainerId && selectEl.id === 'user-payment-type') {
            descContainerId = 'user-package-desc-container';
        }

        const descContainer = descContainerId ? document.getElementById(descContainerId) : null;
        if (descContainer) {
            const packages = {
                'Package01': {
                    price: 'Rs. 5,000',
                    features: 'Live Classes Only'
                },
                'Package02': {
                    price: 'Rs. 9,900',
                    features: 'Live Classes, Lifetime Class Recordings'
                },
                'Package03': {
                    price: 'Rs. 19,900',
                    features: 'Live Classes, Lifetime Class Recordings, Alpha Edge VIP Signal Group Access, Future Course Updates, Priority Support'
                },
                'Half': {
                    price: 'Package 04 – Half Payment Installment',
                    features: 'Initial partial payment to secure registration. The remaining balance must be paid before the due date.',
                    isHalf: true
                }
            };
            const selectedPkg = packages[selectEl.value];
            if (selectedPkg) {
                if (selectedPkg.isHalf) {
                    descContainer.innerHTML = selectedPkg.features;
                } else {
                    descContainer.innerHTML = `<strong>Price:</strong> ${selectedPkg.price} | <strong>Features:</strong> ${selectedPkg.features}`;
                }
                descContainer.classList.remove('hidden');
            } else {
                descContainer.innerHTML = '';
                descContainer.classList.add('hidden');
            }
        }
    }

    // Lookup map of all system users
    const systemUsersMap = <?= json_encode(empty($users) ? (object)[] : array_combine(array_column($users, 'id'), $users)) ?>;

    function escapeHtml(str) {
        if (!str) return '';
        return str.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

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

        const filtered = allCourses.filter(c => c.lecturerId === lecId);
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
                            <button onclick="deleteScheduledClass('${ev.id}')" class="p-1.5 bg-red-950/40 border border-red-900/40 rounded text-red-400 hover:bg-red-900 hover:text-white transition" title="Delete Schedule">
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

    // Default tab
    const defaultTab = sessionStorage.getItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>') || "<?= $allowedFeatures[0] ?>";
    switchTab(defaultTab);

    function updateUsernameLabelAndState() {
        const roleVal = document.getElementById('user-role').value;
        const usernameLabel = document.getElementById('user-username-label');
        const usernameInput = document.getElementById('user-username');
        const isSuperAdmin = <?= json_encode($isSuperAdmin) ?>;
        const editId = document.getElementById('user-edit-id').value;

        if (roleVal === 'Super Admin') {
            if (usernameLabel) usernameLabel.innerText = "Username (Optional)";
            usernameInput.required = false;
            usernameInput.readOnly = false;
            usernameInput.classList.remove('text-slate-400', 'cursor-not-allowed');
        } else {
            if (roleVal === 'Student') {
                if (usernameLabel) usernameLabel.innerText = "Student Username (Auto-Generated)";
                usernameInput.readOnly = true;
                usernameInput.classList.add('text-slate-400', 'cursor-not-allowed');
                if (!editId || editId === '') {
                    usernameInput.value = window.nextStudentUsername || '';
                }
            } else {
                if (usernameLabel) usernameLabel.innerText = "Username (Required)";
                usernameInput.readOnly = false;
                usernameInput.classList.remove('text-slate-400', 'cursor-not-allowed');
                if (usernameInput.value === window.nextStudentUsername) {
                    usernameInput.value = '';
                }
            }
            usernameInput.required = true;
        }

        if (isSuperAdmin) {
            usernameInput.disabled = false;
        } else {
            // Owner is logged in
            if (roleVal === 'Student') {
                usernameInput.disabled = false;
            } else {
                usernameInput.disabled = true;
            }
        }

        const marketerBankSect = document.getElementById('admin-marketer-bank-section');
        if (roleVal === 'Marketers' || roleVal === 'Marketing Manager' || roleVal === 'Lecturer') {
            if (marketerBankSect) marketerBankSect.classList.remove('hidden');
        } else {
            if (marketerBankSect) marketerBankSect.classList.add('hidden');
        }
    }

    function generateStudentKey() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%';
        let passkey = '';
        for (let i = 0; i < 10; i++) {
            passkey += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        const input = document.getElementById('user-password');
        if (input) {
            input.value = passkey;
        }
    }

    // Dynamic role section toggle
    document.getElementById('user-role').addEventListener('change', function() {
        const sect = document.getElementById('admin-student-details-section');
        const passInput = document.getElementById('user-password');
        const editId = document.getElementById('user-edit-id').value;
        if (this.value === 'Student') {
            sect.classList.remove('hidden');
            if (passInput && passInput.value === '' && (!editId || editId === '')) {
                generateStudentKey();
                passInput.readOnly = true;
            }
        } else {
            sect.classList.add('hidden');
            if (passInput) {
                passInput.readOnly = false;
            }
        }
        updateUsernameLabelAndState();
    });

    // Run once on load
    updateUsernameLabelAndState();
    const initialRoleVal = document.getElementById('user-role').value;
    const initialEditId = document.getElementById('user-edit-id').value;
    if (initialRoleVal === 'Student' && (!initialEditId || initialEditId === '')) {
        generateStudentKey();
        const passInput = document.getElementById('user-password');
        if (passInput) passInput.readOnly = true;
    }

    // Populate lookup map of user IDs to usernames
    const allUsersMap = <?= json_encode(array_combine(array_column($db['users'], 'id'), array_map(function($usr) { return isset($usr['username']) ? $usr['username'] : ''; }, $db['users']))) ?>;

    // Impersonation व्यू view trigger
    function triggerImpersonation(role) {
        fetch('api.php?action=impersonate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ role: role || null })
        })
        .then(res => res.json())
        .then(data => {
            window.location.reload();
        });
    }

    // User management action handlers
    function handleUserSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('user-edit-id').value;
        const fullName = document.getElementById('user-fullname').value;
        const email = document.getElementById('user-email').value;
        const username = document.getElementById('user-username').value;
        const nic = document.getElementById('user-nic').value;
        const password = document.getElementById('user-password').value;
        const role = document.getElementById('user-role').value;
        const status = document.getElementById('user-status').value;
        const addedBy = document.getElementById('user-addedby').value;
        const courseId = document.getElementById('user-course').value;
        const slipUrl = document.getElementById('user-slip-url') ? document.getElementById('user-slip-url').value : '';
        const profileImage = document.getElementById('user-profileimage-url') ? document.getElementById('user-profileimage-url').value : '';
        const paymentType = document.getElementById('user-payment-type') ? document.getElementById('user-payment-type').value : 'Full';
        const dueDate = document.getElementById('user-due-date') ? document.getElementById('user-due-date').value : '';
        
        const bankName = document.getElementById('user-bankname').value;
        const bankBranch = document.getElementById('user-bankbranch').value;
        const bankAccountNumber = document.getElementById('user-bankaccountnumber').value;
        const bankAccountHolder = document.getElementById('user-bankaccountholder').value;

        if (id && id !== '') {
            // Edit PUT
            const updatedFields = { fullName, email, username, nic, role, status, addedBy, bankName, bankBranch, bankAccountNumber, bankAccountHolder, profileImage, paymentType, dueDate };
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
                body: JSON.stringify({ fullName, email, username, password, nic, role, status, addedBy, courseId, slipUrl, bankName, bankBranch, bankAccountNumber, bankAccountHolder, profileImage, paymentType, dueDate })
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

    function editUserAccount(u) {
        document.getElementById('user-form-header').innerText = "Edit Account: " + u.fullName;
        document.getElementById('user-edit-id').value = u.id;
        document.getElementById('user-fullname').value = u.fullName;
        document.getElementById('user-email').value = u.email;
        document.getElementById('user-nic').value = u.nic || "";
        document.getElementById('user-username').value = u.username || "";
        document.getElementById('user-role').value = u.role;
        document.getElementById('user-status').value = u.status;
        document.getElementById('user-password').value = ""; // keep empty
        document.getElementById('user-password').readOnly = false;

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

        const marketerBankSect = document.getElementById('admin-marketer-bank-section');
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

        const sect = document.getElementById('admin-student-details-section');
        if (u.role === 'Student') {
            sect.classList.remove('hidden');
            document.getElementById('user-addedby').value = allUsersMap[u.registeredById] || "";
            if (document.getElementById('user-payment-type')) {
                document.getElementById('user-payment-type').value = u.paymentType || "Full";
                toggleDueDateField(document.getElementById('user-payment-type'), 'user-due-date-container');
            }
            if (document.getElementById('user-due-date')) {
                document.getElementById('user-due-date').value = u.dueDate || "";
            }
        } else {
            sect.classList.add('hidden');
            document.getElementById('user-addedby').value = "";
        }
        document.getElementById('user-course').value = ""; // course cannot be changed from users edit currently (requires enrollment edits)
        if (document.getElementById('user-slip-url')) {
            document.getElementById('user-slip-url').value = "";
            document.getElementById('user-slip-filename').innerText = "No file selected";
        }

        document.getElementById('user-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('user-submit-btn').innerText = "Update User";
        updateUsernameLabelAndState();
    }

    function cancelUserEditing() {
        document.getElementById('user-form-header').innerText = "Register New Account";
        document.getElementById('user-edit-id').value = "";
        document.getElementById('user-fullname').value = "";
        document.getElementById('user-email').value = "";
        document.getElementById('user-nic').value = "";
        document.getElementById('user-username').value = "";
        document.getElementById('user-password').value = "";
        document.getElementById('user-password').readOnly = false;
        document.getElementById('user-addedby').value = "";
        document.getElementById('user-course').value = "";
        document.getElementById('admin-student-details-section').classList.add('hidden');
        if (document.getElementById('user-payment-type')) {
            document.getElementById('user-payment-type').value = "Full";
            toggleDueDateField(document.getElementById('user-payment-type'), 'user-due-date-container');
        }
        if (document.getElementById('user-due-date')) {
            document.getElementById('user-due-date').value = "";
        }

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
        
        const marketerBankSect = document.getElementById('admin-marketer-bank-section');
        if (marketerBankSect) marketerBankSect.classList.add('hidden');
        document.getElementById('user-bankname').value = "";
        document.getElementById('user-bankbranch').value = "";
        document.getElementById('user-bankaccountnumber').value = "";
        document.getElementById('user-bankaccountholder').value = "";

        if (document.getElementById('user-slip-url')) {
            document.getElementById('user-slip-url').value = "";
            document.getElementById('user-slip-filename').innerText = "No file selected";
        }

        document.getElementById('user-cancel-edit-btn').classList.add('hidden');
        document.getElementById('user-submit-btn').innerText = "Publish User";
        updateUsernameLabelAndState();
    }

    function uploadAdminRegistrationSlip(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.nextElementSibling;
        const label = document.getElementById('user-slip-filename');
        const originalText = btn.innerHTML;
        btn.innerHTML = `<i data-lucide="loader" class="w-4 h-4 animate-spin"></i> <span>Uploading...</span>`;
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
                btn.innerHTML = originalText;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                
                if (data.success) {
                    document.getElementById('user-slip-url').value = data.url;
                    label.innerText = file.name;
                    showStatusAlert('Payment slip uploaded successfully!', 'success');
                } else {
                    showStatusAlert('Upload failed: ' + (data.error || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                btn.innerHTML = originalText;
                if (window.lucide) lucide.createIcons();
                btn.disabled = false;
                showStatusAlert('Connection error. Could not upload payment slip.', 'error');
            });
        };
        reader.readAsDataURL(file);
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
        if (!confirm("Are you sure you want to completely delete this user record from PostgreSQL db?")) {
            return;
        }

        fetch('api.php?action=users&id=' + id, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('User profile deleted.', 'success', () => { window.location.reload(); });
        });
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
        const language = document.getElementById('sett-lang').value;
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

        const superAdminMaintenance = document.getElementById('sett-maint-super') 
            ? document.getElementById('sett-maint-super').checked 
            : <?= !empty($settings['superAdminMaintenance']) ? 'true' : 'false' ?>;
        const ownerMaintenance = document.getElementById('sett-maint-owner') 
            ? document.getElementById('sett-maint-owner').checked 
            : <?= !empty($settings['ownerMaintenance']) ? 'true' : 'false' ?>;

        const emergencyTechnicalLock = document.getElementById('sett-maint-emergency')
            ? document.getElementById('sett-maint-emergency').checked
            : <?= !empty($settings['emergencyTechnicalLock']) ? 'true' : 'false' ?>;
        const emergencyLockScope = document.getElementById('sett-maint-emergency-scope')
            ? document.getElementById('sett-maint-emergency-scope').value
            : <?= json_encode(isset($settings['emergencyLockScope']) ? $settings['emergencyLockScope'] : 'global') ?>;
        
        const emergencyLockedRoles = [];
        document.querySelectorAll('input[name="emergency-roles"]:checked').forEach(cb => {
            emergencyLockedRoles.push(cb.value);
        });

        fetch('api.php?action=settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                academyName, academyLogo, faviconUrl, academyDescription,
                contactEmail, contactPhone, country, currency, currencySymbol,
                language, systemFont, commissionPercentageMarketer, commissionPercentageStudent,
                certificateTemplate, invoiceTemplate, superAdminMaintenance, ownerMaintenance,
                emergencyTechnicalLock, emergencyLockScope, emergencyLockedRoles
            })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('System configuration saved successfully!', 'success', () => { window.location.reload(); });
        });
    }

    function handleSaveEmailSettings(e) {
        e.preventDefault();
        const email_smtp_host = document.getElementById('email-smtp-host').value;
        const email_smtp_port = document.getElementById('email-smtp-port').value;
        const email_smtp_user = document.getElementById('email-smtp-user').value;
        const email_smtp_pass = document.getElementById('email-smtp-pass').value;
        const email_welcome_subject = document.getElementById('email-welcome-subject').value;
        const email_welcome_body = document.getElementById('email-welcome-body').value;
        const email_reminder_subject = document.getElementById('email-reminder-subject').value;
        const email_reminder_body = document.getElementById('email-reminder-body').value;
        const email_commission_subject = document.getElementById('email-commission-subject').value;
        const email_commission_body = document.getElementById('email-commission-body').value;

        fetch('api.php?action=settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                email_smtp_host,
                email_smtp_port,
                email_smtp_user,
                email_smtp_pass,
                email_welcome_subject,
                email_welcome_body,
                email_reminder_subject,
                email_reminder_body,
                email_commission_subject,
                email_commission_body
            })
        })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Email settings saved successfully!', 'success', () => { window.location.reload(); });
        });
    }

    function runDailyReminderCheck() {
        fetch('api.php?action=daily-reminder-check', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showStatusAlert(`Successfully scanned database! Dispatched ${data.remindedCount} reminder email(s).`, 'success');
                } else {
                    showStatusAlert('Failed to execute daily reminder checks.', 'error');
                }
            })
            .catch(err => {
                showStatusAlert('Network or communication error occurred.', 'error');
            });
    }

    function toggleEmergencyScopeFields(checked) {
        const container = document.getElementById('emergency-scope-container');
        if (checked) {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }

    function toggleEmergencyRoleCheckboxes(val) {
        const container = document.getElementById('emergency-roles-container');
        if (val === 'targeted') {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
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

    // Bind color inputs to text inputs
    document.getElementById('palette-primary-color').onchange = function() {
        document.getElementById('palette-primary-text').value = this.value;
    };
    document.getElementById('palette-secondary-color').onchange = function() {
        document.getElementById('palette-secondary-text').value = this.value;
    };
    document.getElementById('palette-sidebar-color').onchange = function() {
        document.getElementById('palette-sidebar-text').value = this.value;
    };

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


    function handleClearLogs() {
        if (!confirm("Clear admin audit logs?")) return;
        fetch('api.php?action=logs-clear', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('Audit logs purged successfully.', 'success', () => { window.location.reload(); });
            window.location.reload();
        });
    }

    function handleResetSystem() {
        if (!confirm("Are you sure you want to reset the system database? This will clean and reset the system for resale, clearing all transactions, courses, services, student and marketer profiles, uploaded files/slips, and customized branding details, while preserving core staff credentials.")) return;
        fetch('api.php?action=system-reset', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            showStatusAlert('System database reset successfully. Branding and files cleared for resale.', 'success', () => { window.location.reload(); });
            window.location.reload();
        });
    }

    // Course Syllabus management functions
    function openCourseEditor(course) {
        document.getElementById('course-form-header').innerText = "Edit Syllabus: " + course.title;
        document.getElementById('edit-course-id').value = course.id;
        document.getElementById('course-title-f').value = course.title;
        document.getElementById('course-price-f').value = course.price;
        document.getElementById('course-category-f').value = course.category;
        document.getElementById('course-lecturer-f').value = course.lecturerId;
        document.getElementById('course-thumbnail-f').value = course.thumbnailUrl || "";
        document.getElementById('course-zoom-f').value = course.zoomLink || "";
        document.getElementById('course-schedule-f').value = course.zoomSchedule || "";
        document.getElementById('course-description-f').value = course.description || "";

        document.getElementById('course-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('course-submit-btn').innerText = "Update Course";
        
        switchTab('courses');
    }

    function cancelCourseEditing() {
        document.getElementById('course-form-header').innerText = "Deploy New Course";
        document.getElementById('edit-course-id').value = "";
        document.getElementById('course-title-f').value = "";
        document.getElementById('course-price-f').value = "";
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
        const lecturerId = document.getElementById('course-lecturer-f').value;
        const thumbnailUrl = document.getElementById('course-thumbnail-f').value;
        const zoomLink = document.getElementById('course-zoom-f').value;
        const zoomSchedule = document.getElementById('course-schedule-f').value;
        const description = document.getElementById('course-description-f').value;

        if (id && id !== '') {
            // Edit PUT
            fetch('api.php?action=courses&id=' + id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, price, category, lecturerId, zoomLink, zoomSchedule, description, thumbnailUrl })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Course syllabus updated successfully.', 'success', () => { window.location.reload(); });
            });
        } else {
            // Create POST
            fetch('api.php?action=courses', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title, price, category, lecturerId, zoomLink, zoomSchedule, description, thumbnailUrl })
            })
            .then(res => res.json())
            .then(data => {
                showStatusAlert('Syllabus Course created successfully.', 'success', () => { window.location.reload(); });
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
            showStatusAlert('Syllabus channel archived successfully.', 'success', () => { window.location.reload(); });
        });
    }

    function uploadLogoImage(input) {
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
                    document.getElementById('sett-logo').value = data.url;
                    showStatusAlert('Logo uploaded successfully! Please click "Save System Configuration Settings" below to apply the change.', 'success');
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
                    showStatusAlert('Course thumbnail uploaded successfully! Make sure to save/publish the course.', 'success');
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
            if (placeholder) placeholder.classList.add('hidden');
        }
        
        document.getElementById('audit-wallet-id').value = "";
        document.getElementById('audit-txn-id').value = "";
    }

    function closeSlipVerification() {
        document.getElementById('verify-slip-modal').classList.add('hidden');
    }

    function handleApprovePayment(e) {
        e.preventDefault();
        const payId = document.getElementById('audit-pay-id').value;
        const transId = document.getElementById('audit-txn-id').value;
        const walletId = document.getElementById('audit-wallet-id').value;

        fetch('api.php?action=payments&id=' + payId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Approved', transId, walletId })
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
    }    // Wallets & Add Modal
    function openAddWalletModal() {
        document.getElementById('add-wallet-modal').classList.remove('hidden');
    }
    function closeAddWalletModal() {
        document.getElementById('add-wallet-modal').classList.add('hidden');
    }
    function handleAddWallet(e) {
        e.preventDefault();
        const name = document.getElementById('new-wallet-name').value;
        const balance = document.getElementById('new-wallet-balance').value;

        fetch('api.php?action=wallets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, balance })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Account wallet registered successfully.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    function handleDeleteWallet(id, name) {
        if (!confirm('Are you sure you want to permanently disable/delete account: ' + name + '?')) return;
        fetch('api.php?action=wallets&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
    }

    // Credentials registry filtering
    function filterCredentialsRegistry() {
        const query = document.getElementById('credentials-search').value.toLowerCase();
        const rows = document.querySelectorAll('.credential-row');
        rows.forEach(row => {
            const target = row.getAttribute('data-search-target');
            if (target && target.includes(query)) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    }

    // Impersonate User Anonymous jumps
    function jumpAnonymousToUser(userId) {
        fetch('api.php?action=impersonate-user', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ userId: userId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                window.location.reload();
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('Connection error. Could not establish anonymous jump.', 'error');
        });
    }

    function openSilentEditWalletModal(wallet) {
        document.getElementById('silent-wallet-id').value = wallet.id;
        document.getElementById('silent-wallet-name').value = wallet.name;
        document.getElementById('silent-wallet-balance').value = wallet.balance !== undefined ? wallet.balance : 0.00;
        document.getElementById('silent-edit-wallet-modal').classList.remove('hidden');
    }

    function closeSilentEditWalletModal() {
        document.getElementById('silent-edit-wallet-modal').classList.add('hidden');
    }

    function handleSilentEditWalletSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('silent-wallet-id').value;
        const balance = parseFloat(document.getElementById('silent-wallet-balance').value) || 0.00;

        fetch('api.php?action=edit-wallet-silent', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, balance })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert('Wallet balance updated silently.', 'success', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('Connection error. Could not update wallet.', 'error');
        });
    }

</script>
