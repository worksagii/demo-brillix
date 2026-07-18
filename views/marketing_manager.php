<?php
/**
 * views/marketing_manager.php - Marketing Manager Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$allowedFeatures = isset($settings['roleFeatures']['Marketing Manager']) ? $settings['roleFeatures']['Marketing Manager'] : ["strategies", "tasks", "guidelines", "performance"];

// Filter marketers list
$marketers = array_filter($users, function($u) { 
    return isset($u['role']) && $u['role'] === 'Marketers'; 
});

$myStudents = array_filter($users, function($u) use ($currentUser) {
    return isset($u['role']) && $u['role'] === 'Student' && isset($u['registeredById']) && $u['registeredById'] === $currentUser['id'];
});

// Filter all student accounts for the marketers directory
$allStudents = array_filter($users, function($u) {
    return isset($u['role']) && $u['role'] === 'Student';
});

// Calculations
$totalStrategies = count($marketingStrategies);
$pendingTasks = count(array_filter($marketingTasks, function($t) { return $t['status'] === 'Pending'; }));

$averageCtr = 0;
if (count($campaignPerformances) > 0) {
    $ctrSum = 0;
    foreach ($campaignPerformances as $p) {
        $ctrSum += $p['ctr'];
    }
    $averageCtr = round($ctrSum / count($campaignPerformances), 2);
}



?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100 font-sans">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8 min-w-0">
            <span class="text-xs tracking-widest text-[#3b82f6] font-mono block mb-1">MARKETING MANAGER</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none text-sm font-medium shrink-0">
            <button 
                onclick="switchTab('strategies')"
                id="tab-btn-strategies"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="compass" class="w-4.5 h-4.5"></i>
                <span>Strategy Planner</span>
            </button>

            <button 
                onclick="switchTab('tasks')"
                id="tab-btn-tasks"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="list-todo" class="w-4.5 h-4.5"></i>
                <span>Task Delegation</span>
            </button>

            <button 
                onclick="switchTab('guidelines')"
                id="tab-btn-guidelines"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="book-open" class="w-4.5 h-4.5"></i>
                <span>Brand Direction</span>
            </button>

            <button 
                onclick="switchTab('performance')"
                id="tab-btn-performance"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="line-chart" class="w-4.5 h-4.5"></i>
                <span>Performance Tracker</span>
            </button>

            <button 
                onclick="switchTab('register-student')"
                id="tab-btn-register-student"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="user-plus" class="w-4.5 h-4.5"></i>
                <span>Register Student</span>
            </button>

            <button 
                onclick="switchTab('my-students')"
                id="tab-btn-my-students"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="users" class="w-4.5 h-4.5"></i>
                <span>My Registered Students</span>
            </button>

            <button 
                onclick="switchTab('marketers-directory')"
                id="tab-btn-marketers-directory"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="network" class="w-4.5 h-4.5"></i>
                <span>Marketers Network</span>
            </button>

            <button 
                onclick="switchTab('users')"
                id="tab-btn-users"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="users" class="w-4.5 h-4.5"></i>
                <span>Institutional Accounts</span>
            </button>

            <button 
                onclick="switchTab('directory')"
                id="tab-btn-directory"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="search" class="w-4.5 h-4.5"></i>
                <span>Search Directory</span>
            </button>
        </nav>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Stats overview header -->
        <div class="bg-slate-950/40 border-b border-slate-800/60 p-4 md:px-8 py-6">
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-6 max-w-7xl mx-auto">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 flex-1">
                    <div class="p-3.5 bg-slate-950/60 rounded-xl border border-slate-800/60 flex items-center gap-3">
                        <div class="p-2 bg-blue-500/10 rounded-lg text-blue-400"><i data-lucide="compass" class="w-5 h-5"></i></div>
                        <div>
                            <span class="text-[10px] text-slate-500 block font-mono">ACTIVE STRATEGIES</span>
                            <span class="text-lg font-bold text-white font-mono"><?= $totalStrategies ?></span>
                        </div>
                    </div>
                    <div class="p-3.5 bg-slate-950/60 rounded-xl border border-slate-800/60 flex items-center gap-3">
                        <div class="p-2 bg-amber-500/10 rounded-lg text-amber-400"><i data-lucide="clock" class="w-5 h-5"></i></div>
                        <div>
                            <span class="text-[10px] text-slate-500 block font-mono">PENDING TASKS</span>
                            <span class="text-lg font-bold text-white font-mono"><?= $pendingTasks ?></span>
                        </div>
                    </div>
                    <div class="p-3.5 bg-slate-950/60 rounded-xl border border-slate-800/60 flex items-center gap-3">
                        <div class="p-2 bg-emerald-500/10 rounded-lg text-emerald-400"><i data-lucide="line-chart" class="w-5 h-5"></i></div>
                        <div>
                            <span class="text-[10px] text-slate-500 block font-mono">CAMPAIGNS AVG CTR</span>
                            <span class="text-lg font-bold text-white font-mono"><?= $averageCtr ?>%</span>
                        </div>
                    </div>
                    <div class="p-3.5 bg-slate-950/60 rounded-xl border border-slate-800/60 flex items-center gap-3">
                        <div class="p-2 bg-[#10b981]/10 rounded-lg text-[#10b981]"><i data-lucide="users" class="w-5 h-5"></i></div>
                        <div>
                            <span class="text-[10px] text-slate-500 block font-mono">TOTAL MARKETERS</span>
                            <span class="text-lg font-bold text-white font-mono"><?= count($marketers) ?></span>
                        </div>
                    </div>
                </div>
                <!-- Interactive Financial Cards -->
                <div class="flex flex-row gap-4 shrink-0 justify-between md:justify-start">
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
        </div>

        <!-- Reminders Container -->
        <?php 
        $todayStr = date('Y-m-d');
        $reminders = [];
        foreach ($users as $u) {
            if (isset($u['role']) && $u['role'] === 'Student' && isset($u['registeredById']) && $u['registeredById'] === $currentUser['id']) {
                if (isset($u['paymentType']) && $u['paymentType'] === 'Half') {
                    if (isset($u['dueDate']) && $u['dueDate'] === $todayStr) {
                        $reminders[] = "You have a pending payment due today for " . htmlspecialchars($u['fullName']) . ". Please follow up and update their payment status.";
                    }
                }
            }
        }
        if (!empty($reminders)): ?>
            <div class="px-4 md:px-8 pt-6 max-w-7xl mx-auto w-full space-y-2">
                <?php foreach ($reminders as $rem): ?>
                    <div class="p-4 bg-amber-500/10 border border-amber-500/20 rounded-xl flex items-start gap-3 text-amber-400 text-xs font-sans">
                        <i data-lucide="bell" class="w-5 h-5 shrink-0 animate-bounce"></i>
                        <div class="flex-1">
                            <span class="font-bold uppercase tracking-wider block text-[10px] text-amber-500 mb-0.5">Payment Due Reminder</span>
                            <span><?= $rem ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Tab: Search Directory -->
        <div id="tab-content-directory" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <?php require_once __DIR__ . '/shared_directory.php'; ?>
        </div>

        <!-- Tab: Users -->
        <div id="tab-content-users" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Institutional Accounts Console</h1>
                <p class="text-slate-400 text-sm mt-1">Manage affiliate marketer accounts and visual profiles.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- User list table -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Registered Marketer Profiles</h3>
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
                                $allowedRolesForMktMgr = ['Marketers'];
                                $filteredMktMgrUsers = array_filter($users, function($u) use ($allowedRolesForMktMgr) {
                                    return in_array($u['role'], $allowedRolesForMktMgr);
                                });
                                ?>
                                <?php foreach ($filteredMktMgrUsers as $u): ?>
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
                                        <td class="py-3 text-right">
                                            <div class="flex gap-2 justify-end">
                                                <button onclick="editUserAccount(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-blue-400 font-semibold hover:underline">Edit</button>
                                                <button onclick="deleteUserAccount('<?= $u['id'] ?>')" class="text-rose-400 font-semibold hover:underline">Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($filteredMktMgrUsers)): ?>
                                    <tr><td colspan="4" class="py-4 text-center text-slate-500">No marketer accounts managed under marketing manager console.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Add/edit user form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="user-form-header" class="font-bold text-sm mb-4 border-b border-slate-805 pb-3">Register New Marketer</h3>
                    <form onsubmit="handleUserSubmit(event)" class="space-y-4">
                        <input type="hidden" id="user-edit-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Full Name</label>
                            <input type="text" id="user-fullname" placeholder="Kanishka Bandara" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Email Address</label>
                            <input type="email" id="user-email" placeholder="marketer@academyerp.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label id="user-username-label" class="text-slate-400 block mb-1">Username (Required)</label>
                            <input type="text" id="user-username" placeholder="e.g. kanishka" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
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
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-slate-400 block mb-1">Role Type</label>
                                <select id="user-role" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required>
                                    <option value="Marketers">Marketers</option>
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
                        <div id="mktmgr-marketer-bank-section" class="space-y-4 pt-2 border-t border-slate-800/40">
                            <h4 class="font-bold text-slate-300 text-xs">Marketer Bank Details</h4>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Name</label>
                                <input type="text" id="user-bankname" placeholder="e.g. Commercial Bank" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Branch</label>
                                <input type="text" id="user-bankbranch" placeholder="e.g. Godakawela" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Account Number</label>
                                <input type="text" id="user-bankaccountnumber" placeholder="e.g. 10025489" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Account Holder Name</label>
                                <input type="text" id="user-bankaccountholder" placeholder="e.g. Kanishka Bandara" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                        </div>

                        <div class="flex gap-2 pt-2 border-t border-slate-900">
                            <button type="button" id="user-cancel-edit-btn" onclick="cancelUserEditing()" class="hidden flex-1 py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 text-slate-400 rounded transition font-sans font-bold text-center">Cancel</button>
                            <button type="submit" id="user-submit-btn" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded transition font-sans font-bold">Publish User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Strategies -->
        <div id="tab-content-strategies" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Marketing Strategies Planner</h2>
                <p class="text-slate-400 text-xs mt-1">Set goal points, target metrics, platform targets, and brainstorm campaign creative concepts.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Strategies List -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-xs text-slate-400 font-mono uppercase tracking-wider">Current Strategic Plans</h3>
                    <div class="space-y-4" id="strategies-list">
                        <?php foreach ($marketingStrategies as $strat): ?>
                            <div class="p-5 bg-slate-950 rounded-xl border border-slate-800 flex flex-col justify-between gap-4 glass-panel text-xs relative">
                                <button onclick="deleteStrategy('<?= $strat['id'] ?>')" class="absolute top-4 right-4 text-slate-500 hover:text-rose-400 transition" title="Delete Plan">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                                <div>
                                    <h4 class="font-bold text-sm text-slate-100 flex items-center gap-2 mb-2">
                                        <i data-lucide="target" class="w-4 h-4 text-blue-400"></i>
                                        <?= htmlspecialchars($strat['title']) ?>
                                    </h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3 text-slate-300">
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono">GOALS & TARGETS</span>
                                            <p class="leading-relaxed"><?= htmlspecialchars($strat['goals']) ?></p>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono">TARGET AUDIENCE</span>
                                            <p class="leading-relaxed"><?= htmlspecialchars($strat['audience']) ?></p>
                                        </div>
                                        <div class="md:col-span-2">
                                            <span class="text-[10px] text-slate-500 block font-mono">PLATFORMS MAPPED</span>
                                            <span class="inline-block bg-slate-900 border border-slate-800 text-[10px] font-mono px-2 py-0.5 rounded text-blue-400 mt-1"><?= htmlspecialchars($strat['platforms']) ?></span>
                                        </div>
                                        <div class="md:col-span-2">
                                            <span class="text-[10px] text-slate-500 block font-mono">CAMPAIGN IDEAS</span>
                                            <p class="leading-relaxed text-slate-400 italic">"<?= htmlspecialchars($strat['ideas']) ?>"</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($marketingStrategies)): ?>
                            <div class="p-6 bg-slate-950 rounded-xl border border-slate-800 text-center text-slate-500">No strategy plans formulated yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Strategy Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Formulate New Strategy</h3>
                    <form onsubmit="handleStrategySubmit(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Strategy Title</label>
                            <input type="text" id="strat-title" placeholder="e.g. Q3 MERN Promotion" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Goal (Sales, Clicks, conversions)</label>
                            <textarea id="strat-goals" rows="2" placeholder="e.g. Target 50 conversions in 30 days" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Target Audience Profile</label>
                            <input type="text" id="strat-audience" placeholder="e.g. Colombo Tech Students aged 18-25" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Target Platforms</label>
                            <input type="text" id="strat-platforms" placeholder="e.g. Facebook, TikTok, Instagram" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Campaign Core Concept & Ideas</label>
                            <textarea id="strat-ideas" rows="3" placeholder="e.g. Publish Zoom live session recording highlights" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">
                            Publish Strategy
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Tasks -->
        <div id="tab-content-tasks" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Marketers Task Delegation</h2>
                <p class="text-slate-400 text-xs mt-1">Delegate specific campaign tasks directly to active affiliate marketers, set deadlines, and review status.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Task List -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-xs text-slate-400 font-mono uppercase tracking-wider">Delegated Marketers Tasks</h3>
                    <div class="space-y-4">
                        <?php foreach ($marketingTasks as $task): ?>
                            <div class="p-5 bg-slate-950 rounded-xl border border-slate-800 flex flex-col justify-between gap-3 glass-panel text-xs relative">
                                <button onclick="deleteTask('<?= $task['id'] ?>')" class="absolute top-4 right-4 text-slate-500 hover:text-rose-400 transition" title="Delete Task">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <h4 class="font-bold text-sm text-slate-100 flex items-center gap-1.5">
                                            <i data-lucide="check-square" class="w-4.5 h-4.5 text-blue-400"></i>
                                            <?= htmlspecialchars($task['title']) ?>
                                        </h4>
                                        <div class="flex gap-2">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $task['status'] === 'Completed' ? 'bg-[#10b981]/15 text-[#10b981]' : 'bg-amber-500/15 text-amber-500' ?>"><?= $task['status'] ?></span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $task['priority'] === 'High' ? 'bg-rose-500/15 text-rose-450' : 'bg-slate-800 text-slate-400' ?>"><?= $task['priority'] ?> Priority</span>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3 text-slate-300">
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono">ASSIGNED MARKETER</span>
                                            <p class="font-bold"><?= htmlspecialchars($task['marketerName']) ?></p>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono">DEADLINE</span>
                                            <p class="font-mono text-slate-400"><?= htmlspecialchars($task['deadline']) ?></p>
                                        </div>
                                        <div class="md:col-span-2">
                                            <span class="text-[10px] text-slate-500 block font-mono">TASK INSTRUCTIONS</span>
                                            <p class="leading-relaxed"><?= htmlspecialchars($task['instructions']) ?></p>
                                        </div>
                                        <?php if (!empty($task['feedback'])): ?>
                                            <div class="md:col-span-2 bg-blue-950/20 border border-blue-900/40 p-3 rounded mt-2">
                                                <span class="text-[10px] text-blue-400 block font-mono">MANAGER FEEDBACK</span>
                                                <p class="italic text-slate-300">"<?= htmlspecialchars($task['feedback']) ?>"</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="md:col-span-2 mt-2">
                                                <button onclick="openFeedbackModal('<?= $task['id'] ?>', '<?= htmlspecialchars($task['title']) ?>')" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 border border-slate-800 rounded text-slate-300 transition">Add Feedback / Review</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($marketingTasks)): ?>
                            <div class="p-6 bg-slate-950 rounded-xl border border-slate-800 text-center text-slate-500">No tasks delegated yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Task Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Delegate New Task</h3>
                    <form onsubmit="handleTaskSubmit(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Assign to Marketer</label>
                            <select id="task-marketer-id" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Choose Marketer &mdash;</option>
                                <?php foreach ($marketers as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['fullName']) ?> (<?= htmlspecialchars($m['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Task Title</label>
                            <input type="text" id="task-title" placeholder="e.g. Design tiktok creative hooks" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Detailed Instructions</label>
                            <textarea id="task-instructions" rows="4" placeholder="Write step-by-step instructions..." class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-slate-400 block mb-1">Priority</label>
                                <select id="task-priority" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                    <option value="Medium">Medium</option>
                                    <option value="High">High</option>
                                    <option value="Low">Low</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Deadline Date</label>
                                <input type="date" id="task-deadline" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">
                            Assign Task
                        </button>
                    </form>
                </div>
            </div>

            <!-- Feedback Modal -->
            <div id="feedback-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white font-sans">Provide Task Review Feedback</h3>
                        <button onclick="closeFeedbackModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4" id="feedback-task-title"></p>
                    
                    <form onsubmit="handleFeedbackSubmit(event)" class="space-y-4">
                        <input type="hidden" id="feedback-task-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Feedback/Troubleshoot Guidelines</label>
                            <textarea id="feedback-text" rows="4" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" placeholder="Write feedback suggestions..." required></textarea>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Status Override (Optional)</label>
                            <select id="feedback-status" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                <option value="">Keep current status</option>
                                <option value="Pending">Pending</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closeFeedbackModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-[#10b981] text-xs font-bold text-white rounded hover:opacity-90">Settle Feedback</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Guidelines -->
        <div id="tab-content-guidelines" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Brand Direction & Guidelines</h2>
                <p class="text-slate-400 text-xs mt-1">Publish creative hooks, brand guidelines, tone manuals, and visual directions to maintain consistency.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Guidelines List -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-xs text-slate-400 font-mono uppercase tracking-wider">Published Guidelines</h3>
                    <div class="space-y-4">
                        <?php foreach ($brandGuidelines as $guide): ?>
                            <div class="p-5 bg-slate-950 rounded-xl border border-slate-800 flex flex-col justify-between gap-3 glass-panel text-xs relative">
                                <button onclick="deleteGuideline('<?= $guide['id'] ?>')" class="absolute top-4 right-4 text-slate-500 hover:text-rose-400 transition" title="Delete Guide">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                                <div>
                                    <h4 class="font-bold text-sm text-slate-100 flex items-center gap-1.5 mb-2">
                                        <i data-lucide="award" class="w-4.5 h-4.5 text-[#10b981]"></i>
                                        <?= htmlspecialchars($guide['title']) ?>
                                    </h4>
                                    <div class="grid grid-cols-1 gap-3.5 mt-3 text-slate-300">
                                        <div>
                                            <span class="text-[10px] text-[#10b981] block font-mono font-bold">BRAND TONE</span>
                                            <p class="leading-relaxed"><?= htmlspecialchars($guide['tone']) ?></p>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono">RECOMMENDED CREATIVE HOOKS & CAPTIONS</span>
                                            <p class="leading-relaxed font-bold text-slate-200"><?= htmlspecialchars($guide['hooks']) ?></p>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-500 block font-mono font-bold">CONTENT OUTLINE IDEAS</span>
                                            <p class="leading-relaxed text-slate-400"><?= htmlspecialchars($guide['ideas']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($brandGuidelines)): ?>
                            <div class="p-6 bg-slate-950 rounded-xl border border-slate-800 text-center text-slate-500">No guidelines published yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Guidelines Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Publish Guideline</h3>
                    <form onsubmit="handleGuidelineSubmit(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Guideline Title</label>
                            <input type="text" id="guide-title" placeholder="e.g. Summer Visual Assets Guide" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Brand Tone Description</label>
                            <input type="text" id="guide-tone" placeholder="e.g. Action-driven, informative, premium" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Recommended Hooks & Copy</label>
                            <textarea id="guide-hooks" rows="2" placeholder="e.g. Master React 19 in 60 seconds with live zoom labs!" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Creative Outline Ideas</label>
                            <textarea id="guide-ideas" rows="3" placeholder="e.g. Show verification QR codes on PDF certificate layout" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">
                            Publish Guide
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Performance Tracker -->
        <div id="tab-content-performance" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Campaign Performance Tracker & Solutions</h2>
                <p class="text-slate-400 text-xs mt-1">Audit active campaign KPIs (CTR, Conversions, Engagement), identify underperforming ads, and publish troubleshooting solutions.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Performance List -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-xs text-slate-400 font-mono uppercase tracking-wider">Campaign Metrics Records</h3>
                    <div class="space-y-4">
                        <?php foreach ($campaignPerformances as $perf): ?>
                            <div class="p-5 bg-slate-950 rounded-xl border border-slate-800 flex flex-col justify-between gap-3 glass-panel text-xs relative">
                                <button onclick="deletePerformance('<?= $perf['id'] ?>')" class="absolute top-4 right-4 text-slate-500 hover:text-rose-400 transition" title="Delete Log">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                                <div>
                                    <div class="flex items-center justify-between mb-2 border-b border-slate-850 pb-2">
                                        <h4 class="font-bold text-sm text-slate-100 flex items-center gap-1.5">
                                            <i data-lucide="line-chart" class="w-4.5 h-4.5 text-blue-450"></i>
                                            <?= htmlspecialchars($perf['campaignName']) ?>
                                        </h4>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold <?= $perf['status'] === 'Healthy' ? 'bg-[#10b981]/15 text-[#10b981]' : 'bg-rose-500/15 text-rose-400' ?>"><?= $perf['status'] ?></span>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3">
                                        <div class="p-2 bg-slate-900 rounded border border-slate-850">
                                            <span class="text-[9px] text-slate-500 block font-mono uppercase">CTR</span>
                                            <span class="font-bold font-mono text-slate-200"><?= $perf['ctr'] ?>%</span>
                                        </div>
                                        <div class="p-2 bg-slate-900 rounded border border-slate-850">
                                            <span class="text-[9px] text-slate-500 block font-mono uppercase">ENGAGEMENT</span>
                                            <span class="font-bold font-mono text-slate-200"><?= $perf['engagement'] ?>%</span>
                                        </div>
                                        <div class="p-2 bg-slate-900 rounded border border-slate-850">
                                            <span class="text-[9px] text-slate-500 block font-mono uppercase">CONVERSIONS</span>
                                            <span class="font-bold font-mono text-slate-200"><?= $perf['conversions'] ?></span>
                                        </div>
                                        <div class="p-2 bg-slate-900 rounded border border-slate-850">
                                            <span class="text-[9px] text-slate-500 block font-mono uppercase">BUDGET (LKR)</span>
                                            <span class="font-bold font-mono text-slate-200">Rs. <?= number_format($perf['budget']) ?></span>
                                        </div>
                                    </div>
                                    <div class="mt-4 bg-slate-900/60 p-3.5 rounded border border-slate-850">
                                        <span class="text-[9px] text-blue-400 block font-mono font-bold uppercase mb-1">TROUBLESHOOTING & RECOMMENDATIONS</span>
                                        <p class="text-slate-300 leading-relaxed italic">"<?= htmlspecialchars($perf['troubleshoot']) ?>"</p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($campaignPerformances)): ?>
                            <div class="p-6 bg-slate-950 rounded-xl border border-slate-800 text-center text-slate-500">No campaigns performance logged yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Performance Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Log Campaign Performance</h3>
                    <form onsubmit="handlePerformanceSubmit(event)" class="space-y-4">
                        <div>
                            <label class="text-slate-400 block mb-1">Campaign Name</label>
                            <input type="text" id="perf-campaign" placeholder="e.g. MERN stack FB Colombo" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-slate-400 block mb-1">CTR (%)</label>
                                <input type="number" step="0.01" id="perf-ctr" placeholder="e.g. 1.85" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Engagement (%)</label>
                                <input type="number" step="0.01" id="perf-engage" placeholder="e.g. 3.5" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-slate-400 block mb-1">Conversions Count</label>
                                <input type="number" id="perf-conversions" placeholder="15" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Budget Value (LKR)</label>
                                <input type="number" id="perf-budget" placeholder="10000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                            </div>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Campaign Health Status</label>
                            <select id="perf-status" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="Healthy">Healthy (Good Conversions)</option>
                                <option value="Underperforming">Underperforming (High Cost/Low Clicks)</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Troubleshooting Solutions & Actions</label>
                            <textarea id="perf-troubleshoot" rows="3" placeholder="Define step-by-step fix..." class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded uppercase tracking-wider transition">
                            Log Performance
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Register Student -->
        <div id="tab-content-register-student" class="tab-pane hidden p-4 md:p-8 max-w-lg mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Register New Student</h1>
                <p class="text-slate-400 text-sm mt-1">Directly onboard new student accounts and upload their bank transfer receipts for course enrollment.</p>
            </div>

            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel text-xs">
                <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Student Information</h3>
                
                <div id="reg-alert-error" class="hidden p-2.5 bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400 rounded mb-4 font-mono"></div>
                <div id="reg-alert-success" class="hidden p-2.5 bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-400 rounded mb-4 font-mono"></div>

                <form onsubmit="handleStudentRegistration(event)" class="space-y-4">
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
                        <label class="text-slate-400 block mb-1">Student Full Name</label>
                        <input type="text" id="mkt-reg-name" placeholder="e.g. Sahan Gunathilake" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Student Username (Auto-Generated)</label>
                        <input type="text" id="mkt-reg-username" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-slate-400 cursor-not-allowed" readonly required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Mobile Telephone Channel</label>
                        <input type="text" id="mkt-reg-phone" placeholder="e.g. +94 77 123 4567" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">NIC (National Identity Card)</label>
                        <input type="text" id="mkt-reg-nic" placeholder="e.g. 199912345678 or 991234567V" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Correspondence Email Address</label>
                        <input type="email" id="mkt-reg-email" placeholder="student@gmail.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Personal Key (Auto-Generated)</label>
                        <div class="relative flex items-center">
                            <input type="password" id="mkt-reg-password" placeholder="Auto-generated passkey" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 pr-10 text-white" readonly required />
                            <button type="button" onclick="togglePasswordVisibility('mkt-reg-password', this)" class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Country Region</label>
                        <input type="text" id="mkt-reg-country" value="Sri Lanka" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Select Service</label>
                        <select id="mkt-reg-course" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                            <option value="">-- Choose Course/Offering --</option>
                            <optgroup label="Academy Courses" class="bg-slate-950 text-slate-330">
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['title']) ?> (Rs. <?= number_format($c['price']) ?>)</option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Services & Telegram Groups" class="bg-slate-950 text-slate-330">
                                <?php foreach ($services as $srv): ?>
                                    <option value="<?= htmlspecialchars($srv['id']) ?>:One Month"><?= htmlspecialchars($srv['title']) ?> - One Month (Rs. <?= number_format($srv['price_one_month']) ?>)</option>
                                    <option value="<?= htmlspecialchars($srv['id']) ?>:Lifetime"><?= htmlspecialchars($srv['title']) ?> - Lifetime (Rs. <?= number_format($srv['price_lifetime']) ?>)</option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Payment Type</label>
                        <select id="mkt-reg-payment-type" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required onchange="toggleDueDateField(this, 'mkt-reg-due-date-container', 'mkt-reg-package-desc-container')">
                            <option value="Package01">Package 01 – Live Class Only (Rs. 5,000)</option>
                            <option value="Package02">Package 02 – Live + Recordings (Rs. 9,900)</option>
                            <option value="Package03">Package 03 – VIP Complete (Best Value) (Rs. 19,900)</option>
                            <option value="Half">Package 04 – Half Payment Installment</option>
                        </select>
                        <div id="mkt-reg-package-desc-container" class="hidden mt-2 p-3 bg-slate-950/60 border border-slate-800/80 rounded text-[11px] leading-relaxed text-slate-300 font-sans"></div>
                    </div>
                    <div id="mkt-reg-due-date-container" class="hidden">
                        <label class="text-slate-400 block mb-1">Due Date</label>
                        <input type="date" id="mkt-reg-due-date" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Registered By (Marketer Username)</label>
                        <input type="text" id="mkt-reg-addedby" placeholder="e.g. marketer" value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1 font-mono">Upload Payment Slip</label>
                        <div class="flex items-center gap-2">
                            <input type="file" id="mkt-reg-slip" accept="image/*,application/pdf" class="hidden" onchange="uploadRegistrationSlip(this)" />
                            <button type="button" onclick="document.getElementById('mkt-reg-slip').click()" class="px-4 py-2 bg-slate-800 border border-slate-700 text-white rounded text-xs font-semibold hover:bg-slate-750 transition flex items-center gap-2">
                                <i data-lucide="upload" class="w-4.5 h-4.5"></i>
                                <span>Select Slip File</span>
                            </button>
                            <span id="mkt-reg-slip-filename" class="text-slate-400 text-xs italic">No file selected</span>
                            <input type="hidden" id="mkt-reg-slip-url" />
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded text-xs uppercase tracking-wider transition">
                        Deploy Student Account
                    </button>
                </form>
            </div>
        </div>

        <!-- Tab: My Registered Students -->
        <div id="tab-content-my-students" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">My Registered Students</h1>
                <p class="text-slate-400 text-sm mt-1">A real-time overview of the students you have registered under Academy ERP, including their course enrollment and payment audit statuses.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Registered Roster</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Student</th>
                                <th class="py-2.5">Username</th>
                                <th class="py-2.5">Mobile</th>
                                <th class="py-2.5">Purchased Offerings</th>
                                <th class="py-2.5">Payment Verification</th>
                                <th class="py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php foreach ($myStudents as $s): 
                                $enrolledItems = [];
                                foreach ($enrollments as $e) {
                                    if ($e['studentId'] === $s['id']) {
                                        foreach ($courses as $c) {
                                            if ($c['id'] === $e['courseId']) {
                                                $statusClass = $e['status'] === 'Active' ? 'text-emerald-450 font-semibold' : 'text-amber-500 font-semibold';
                                                $enrolledItems[] = htmlspecialchars($c['title']) . ' (<span class="' . $statusClass . '">' . htmlspecialchars($e['status']) . '</span>)';
                                                break;
                                            }
                                        }
                                    }
                                }
                                if (isset($db['service_purchases'])) {
                                    foreach ($db['service_purchases'] as $sp) {
                                        if (isset($sp['buyerId']) && $sp['buyerId'] === $s['id']) {
                                            foreach ($services as $srv) {
                                                if ($srv['id'] === $sp['serviceId']) {
                                                    $statusClass = $sp['status'] === 'Active' ? 'text-emerald-450 font-semibold' : 'text-amber-500 font-semibold';
                                                    $enrolledItems[] = htmlspecialchars($srv['title']) . ' - ' . htmlspecialchars($sp['plan']) . ' (<span class="' . $statusClass . '">' . htmlspecialchars($sp['status']) . '</span>)';
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                }
                                $studentOfferingsStr = empty($enrolledItems) ? 'No offering selected' : implode('<br/>', $enrolledItems);

                                $paymentStatus = 'No payment logged';
                                foreach ($payments as $pay) {
                                    if ($pay['studentId'] === $s['id']) {
                                        $paymentStatus = $pay['status'];
                                        break;
                                    }
                                }
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($s['fullName']) ?></span>
                                        <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($s['email']) ?></span>
                                    </td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars(isset($s['username']) ? $s['username'] : '-') ?></td>
                                    <td class="py-3 text-slate-400"><?= htmlspecialchars(isset($s['phone']) ? $s['phone'] : '-') ?></td>
                                    <td class="py-3 text-slate-355 leading-relaxed"><?= $studentOfferingsStr ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $paymentStatus === 'Approved' ? 'bg-[#10b981]/15 text-[#10b981] border border-[#10b981]/20' : ($paymentStatus === 'Pending' ? 'bg-amber-500/15 text-amber-400 border border-amber-500/20' : 'bg-rose-500/15 text-rose-400 border border-rose-500/20') ?>">
                                            <?= htmlspecialchars($paymentStatus) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button onclick="openAddOfferingModal('<?= $s['id'] ?>', '<?= htmlspecialchars($s['fullName']) ?>', '<?= htmlspecialchars($s['username'] ?? '') ?>')" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-white rounded text-[10px] font-semibold tracking-wide inline-flex items-center gap-1 shadow-sm">
                                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Add Offering
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($myStudents)): ?>
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">You have not registered any student accounts yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Marketers Directory -->
        <div id="tab-content-marketers-directory" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Marketers Affiliate Network</h2>
                <p class="text-slate-400 text-xs mt-1">Audit active affiliate marketers and review the roster of students enrolled under each marketer's attribution.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Marketers List -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel text-xs space-y-4">
                    <h3 class="font-bold text-sm text-slate-350 border-b border-slate-800 pb-2 flex items-center justify-between">
                        <span>Active Marketers</span>
                        <span class="bg-blue-500/10 text-blue-400 px-2 py-0.5 rounded text-[10px] font-mono"><?= count($marketers) ?></span>
                    </h3>
                    
                    <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1">
                        <?php foreach ($marketers as $m): ?>
                            <button 
                                onclick="selectMarketerForStudents('<?= $m['id'] ?>', '<?= htmlspecialchars($m['fullName']) ?>')"
                                id="marketer-btn-<?= $m['id'] ?>"
                                class="marketer-btn w-full p-3 bg-slate-900 hover:bg-slate-850 border border-slate-800 rounded-lg text-left transition flex items-center justify-between group"
                            >
                                <div>
                                    <span class="font-bold text-slate-200 block group-hover:text-blue-400"><?= htmlspecialchars($m['fullName']) ?></span>
                                    <span class="text-[10px] text-slate-500 font-mono"><?= htmlspecialchars($m['username'] ?? $m['email']) ?></span>
                                </div>
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-600 group-hover:text-blue-400 transition"></i>
                            </button>
                        <?php endforeach; ?>
                        <?php if (empty($marketers)): ?>
                            <p class="text-slate-500 italic text-center py-4">No marketers registered in the system.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Marketer's Students Roster -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel text-xs space-y-4 min-w-0">
                    <h3 class="font-bold text-sm text-slate-350 border-b border-slate-800 pb-2">
                        <span id="selected-marketer-header">Select a marketer to view students</span>
                    </h3>
                    
                    <div id="marketer-students-empty" class="p-8 text-center text-slate-500">
                        <i data-lucide="users" class="w-10 h-10 mx-auto text-slate-705 mb-2"></i>
                        <p>Click on any marketer on the left panel to display their registered students list.</p>
                    </div>

                    <div id="marketer-students-table-container" class="hidden overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Student</th>
                                    <th class="py-2.5">Username</th>
                                    <th class="py-2.5">Contact Email</th>
                                    <th class="py-2.5">Enrolled Course</th>
                                    <th class="py-2.5">Payment Verification</th>
                                </tr>
                            </thead>
                            <tbody id="marketer-students-table-body" class="divide-y divide-slate-800">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- PURCHASE NEW OFFERING MODAL -->
<div id="add-offering-modal" class="fixed inset-0 bg-black/80 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel flex flex-col max-h-[90vh] text-slate-100 font-sans shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
            <div class="flex items-center gap-2">
                <i data-lucide="shopping-cart" class="w-5 h-5 text-blue-400"></i>
                <h3 class="font-bold text-base text-white font-sans">Purchase New Offering</h3>
            </div>
            <button onclick="closeAddOfferingModal()" class="text-slate-400 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form onsubmit="submitNewOfferingPurchase(event)" class="space-y-4 text-xs">
            <input type="hidden" id="offering-student-id" />
            <div>
                <label class="text-slate-400 block mb-1">Student</label>
                <input type="text" id="offering-student-name" class="w-full bg-slate-900/50 border border-slate-850 rounded px-2.5 py-2 text-slate-450 font-bold" readonly />
            </div>

            <div>
                <label class="text-slate-400 block mb-1">Select Course or Service Offering</label>
                <select id="offering-courseId" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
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
                <label class="text-slate-400 block mb-1">Select Bank Account Paid To</label>
                <select id="offering-bank" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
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
                    <input type="file" id="offering-slip-file" accept="image/*,application/pdf" class="hidden" onchange="uploadOfferingSlip(this)" />
                    <button type="button" onclick="document.getElementById('offering-slip-file').click()" class="px-4 py-2 bg-slate-800 border border-slate-700 text-white rounded text-xs font-semibold hover:bg-slate-750 transition flex items-center gap-2">
                        <i data-lucide="upload" class="w-4.5 h-4.5"></i>
                        <span>Select Slip File</span>
                    </button>
                    <span id="offering-slip-filename" class="text-slate-400 text-xs italic">No file selected</span>
                    <input type="hidden" id="offering-slip-url" />
                </div>
            </div>

            <div class="flex gap-2 justify-end pt-4 border-t border-slate-900">
                <button type="button" onclick="closeAddOfferingModal()" class="px-4 py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 text-slate-400 rounded hover:text-white transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90 transition font-sans font-bold">Submit Purchase</button>
            </div>
        </form>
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

        if (!descContainerId && selectEl.id === 'mkt-reg-payment-type') {
            descContainerId = 'mkt-reg-package-desc-container';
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

    // Purchase New Offering modal routines
    function openAddOfferingModal(studentId, fullName, username) {
        document.getElementById('offering-student-id').value = studentId;
        document.getElementById('offering-student-name').value = fullName + (username ? ' (' + username + ')' : '');
        document.getElementById('offering-courseId').value = "";
        document.getElementById('offering-slip-url').value = "";
        document.getElementById('offering-slip-filename').innerText = "No file selected";
        
        document.getElementById('add-offering-modal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function closeAddOfferingModal() {
        document.getElementById('add-offering-modal').classList.add('hidden');
    }

    function uploadOfferingSlip(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.nextElementSibling;
        const label = document.getElementById('offering-slip-filename');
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
                    document.getElementById('offering-slip-url').value = data.url;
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

    function submitNewOfferingPurchase(e) {
        e.preventDefault();
        const studentId = document.getElementById('offering-student-id').value;
        const courseId = document.getElementById('offering-courseId').value;
        const bankName = document.getElementById('offering-bank').value;
        const slipUrl = document.getElementById('offering-slip-url').value;

        if (!slipUrl) {
            showStatusAlert('Please upload a payment slip to submit.', 'error');
            return;
        }

        fetch('api.php?action=add-student-purchase', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ studentId, courseId, bankName, slipUrl })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert('New offering purchase successfully logged and sent for audit!', 'success', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            showStatusAlert('Failed to communicate with API server.', 'error');
        });
    }
    // Tab switcher
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabBtns = document.querySelectorAll('.tab-btn');

    // Toggle password/key visibility helper
    function togglePasswordVisibility(fieldId, btn) {
        const input = document.getElementById(fieldId);
        if (!input) return;
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.setAttribute('data-lucide', 'eye-off');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.setAttribute('data-lucide', 'eye');
            }
        }
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // Generate random passkey for Student
    function generateStudentKey() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%';
        let passkey = '';
        for (let i = 0; i < 10; i++) {
            passkey += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        const input = document.getElementById('mkt-reg-password');
        if (input) {
            input.value = passkey;
        }
    }

    function populateStudentUsername() {
        const usernameInput = document.getElementById('mkt-reg-username');
        if (usernameInput && window.nextStudentUsername) {
            usernameInput.value = window.nextStudentUsername;
        }
    }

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

        if (tabId === 'register-student') {
            generateStudentKey();
            populateStudentUsername();
        }
    }

    // Default tab
    const defaultTab = sessionStorage.getItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>') || 'strategies';
    switchTab(defaultTab);

    document.addEventListener('DOMContentLoaded', () => {
        generateStudentKey();
        populateStudentUsername();
    });

    // Strategy submits
    function handleStrategySubmit(e) {
        e.preventDefault();
        const title = document.getElementById('strat-title').value;
        const goals = document.getElementById('strat-goals').value;
        const audience = document.getElementById('strat-audience').value;
        const platforms = document.getElementById('strat-platforms').value;
        const ideas = document.getElementById('strat-ideas').value;

        fetch('api.php?action=marketing-strategies', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, goals, audience, platforms, ideas })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Strategy plan added successfully.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    function deleteStrategy(id) {
        if (!confirm('Erase this strategy plan permanently?')) return;
        fetch('api.php?action=marketing-strategies&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
    }

    // Task submits
    function handleTaskSubmit(e) {
        e.preventDefault();
        const marketerId = document.getElementById('task-marketer-id').value;
        const title = document.getElementById('task-title').value;
        const instructions = document.getElementById('task-instructions').value;
        const priority = document.getElementById('task-priority').value;
        const deadline = document.getElementById('task-deadline').value;

        fetch('api.php?action=marketing-tasks', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ marketerId, title, instructions, priority, deadline })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Task delegated successfully.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    function deleteTask(id) {
        if (!confirm('Delete this task?')) return;
        fetch('api.php?action=marketing-tasks&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
    }

    // Feedback helpers
    function openFeedbackModal(taskId, taskTitle) {
        document.getElementById('feedback-modal').classList.remove('hidden');
        document.getElementById('feedback-task-id').value = taskId;
        document.getElementById('feedback-task-title').innerText = "Feedback for: " + taskTitle;
        document.getElementById('feedback-text').value = "";
    }

    function closeFeedbackModal() {
        document.getElementById('feedback-modal').classList.add('hidden');
    }

    function handleFeedbackSubmit(e) {
        e.preventDefault();
        const taskId = document.getElementById('feedback-task-id').value;
        const feedback = document.getElementById('feedback-text').value;
        const status = document.getElementById('feedback-status').value;

        const body = { feedback };
        if (status && status !== '') {
            body.status = status;
        }

        fetch('api.php?action=marketing-tasks&id=' + taskId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Task review feedback committed.', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

    // Guideline submits
    function handleGuidelineSubmit(e) {
        e.preventDefault();
        const title = document.getElementById('guide-title').value;
        const tone = document.getElementById('guide-tone').value;
        const hooks = document.getElementById('guide-hooks').value;
        const ideas = document.getElementById('guide-ideas').value;

        fetch('api.php?action=brand-guidelines', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, tone, hooks, ideas })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Brand direction guideline published successfully.', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

    function deleteGuideline(id) {
        if (!confirm('Erase this guideline permanently?')) return;
        fetch('api.php?action=brand-guidelines&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
    }

    // Performance submits
    function handlePerformanceSubmit(e) {
        e.preventDefault();
        const campaignName = document.getElementById('perf-campaign').value;
        const ctr = document.getElementById('perf-ctr').value;
        const engagement = document.getElementById('perf-engage').value;
        const conversions = document.getElementById('perf-conversions').value;
        const budget = document.getElementById('perf-budget').value;
        const status = document.getElementById('perf-status').value;
        const troubleshoot = document.getElementById('perf-troubleshoot').value;

        fetch('api.php?action=campaign-performances', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ campaignName, ctr, engagement, conversions, budget, status, troubleshoot })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Campaign performance metrics logged.', 'success', () => {
                    window.location.reload();
                });
            }
        });
    }

    function deletePerformance(id) {
        if (!confirm('Delete this performance record?')) return;
        fetch('api.php?action=campaign-performances&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
    }

    // Student registration handlers
    function uploadRegistrationSlip(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        const btn = input.nextElementSibling;
        const label = document.getElementById('mkt-reg-slip-filename');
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
                    document.getElementById('mkt-reg-slip-url').value = data.url;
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

    function handleStudentRegistration(e) {
        e.preventDefault();
        const fullName = document.getElementById('mkt-reg-name').value;
        const username = document.getElementById('mkt-reg-username').value;
        const phone = document.getElementById('mkt-reg-phone').value;
        const nic = document.getElementById('mkt-reg-nic').value;
        const email = document.getElementById('mkt-reg-email').value;
        const password = document.getElementById('mkt-reg-password').value;
        const country = document.getElementById('mkt-reg-country').value;
        const courseId = document.getElementById('mkt-reg-course').value;
        const addedBy = document.getElementById('mkt-reg-addedby').value;
        const slipUrl = document.getElementById('mkt-reg-slip-url').value;
        const paymentType = document.getElementById('mkt-reg-payment-type') ? document.getElementById('mkt-reg-payment-type').value : 'Full';
        const dueDate = document.getElementById('mkt-reg-due-date') ? document.getElementById('mkt-reg-due-date').value : '';
        const role = "Student";
        const status = "Active";

        const errAlert = document.getElementById('reg-alert-error');
        const succAlert = document.getElementById('reg-alert-success');
        errAlert.classList.add('hidden');
        succAlert.classList.add('hidden');

        fetch('api.php?action=users', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ fullName, username, phone, nic, email, password, country, courseId, addedBy, slipUrl, role, status, paymentType, dueDate })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                errAlert.innerText = data.error;
                errAlert.classList.remove('hidden');
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert("Student account successfully deployed with pending course enrollment.", "success", () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            errAlert.innerText = "Failed to communicate with API server.";
            errAlert.classList.remove('hidden');
            showStatusAlert("Failed to communicate with API server.", 'error');
        });
    }

    // Serialize student rosters
    const allStudents = <?= json_encode(array_values($allStudents)) ?>;
    const allCourses = <?= json_encode(array_values($courses)) ?>;
    const allEnrollments = <?= json_encode(array_values($enrollments)) ?>;
    const allPayments = <?= json_encode(array_values($payments)) ?>;

    function selectMarketerForStudents(marketerId, marketerName) {
        // Highlight active marketer button
        document.querySelectorAll('.marketer-btn').forEach(btn => {
            btn.classList.remove('bg-blue-950/40', 'border-blue-500/50');
            btn.classList.add('bg-slate-900', 'border-slate-800');
        });
        const activeBtn = document.getElementById('marketer-btn-' + marketerId);
        if (activeBtn) {
            activeBtn.classList.remove('bg-slate-900', 'border-slate-800');
            activeBtn.classList.add('bg-blue-950/40', 'border-blue-500/50');
        }

        // Set header
        document.getElementById('selected-marketer-header').innerText = "Students Roster for: " + marketerName;

        // Filter students
        const filteredStudents = allStudents.filter(s => s.registeredById === marketerId);

        const emptyContainer = document.getElementById('marketer-students-empty');
        const tableContainer = document.getElementById('marketer-students-table-container');
        const tableBody = document.getElementById('marketer-students-table-body');

        tableBody.innerHTML = '';

        if (filteredStudents.length === 0) {
            emptyContainer.classList.remove('hidden');
            tableContainer.classList.add('hidden');
        } else {
            emptyContainer.classList.add('hidden');
            tableContainer.classList.remove('hidden');

            filteredStudents.forEach(student => {
                // Find enrolled course title
                let enrolledCourse = 'No course selected';
                const enrollment = allEnrollments.find(e => e.studentId === student.id);
                if (enrollment) {
                    const course = allCourses.find(c => c.id === enrollment.courseId);
                    if (course) {
                        enrolledCourse = course.title;
                    }
                }

                // Find payment verification
                let paymentStatus = 'No payment logged';
                const payment = allPayments.find(p => p.studentId === student.id);
                if (payment) {
                    paymentStatus = payment.status;
                }

                // Settle status badge styles
                let badgeClass = 'bg-rose-500/15 text-rose-450 border border-rose-500/20';
                if (paymentStatus === 'Approved') {
                    badgeClass = 'bg-[#10b981]/15 text-[#10b981] border border-[#10b981]/20';
                } else if (paymentStatus === 'Pending') {
                    badgeClass = 'bg-amber-500/15 text-amber-400 border border-amber-500/20';
                }

                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-900/50 transition';
                tr.innerHTML = `
                    <td class="py-3 font-bold text-slate-200">${escapeHtml(student.fullName)}</td>
                    <td class="py-3 font-mono text-slate-400">${escapeHtml(student.username || '-')}</td>
                    <td class="py-3 text-slate-400">${escapeHtml(student.email)}</td>
                    <td class="py-3 text-slate-300">${escapeHtml(enrolledCourse)}</td>
                    <td class="py-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono ${badgeClass}">
                            ${escapeHtml(paymentStatus)}
                        </span>
                    </td>
                `;
                tableBody.appendChild(tr);
            });
        }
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

    // User Console handlers for Marketing Manager
    function editUserAccount(u) {
        document.getElementById('user-form-header').innerText = "Edit Marketer: " + u.fullName;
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

        const marketerBankSect = document.getElementById('mktmgr-marketer-bank-section');
        if (marketerBankSect) marketerBankSect.classList.remove('hidden');
        document.getElementById('user-bankname').value = u.bankName || "";
        document.getElementById('user-bankbranch').value = u.bankBranch || "";
        document.getElementById('user-bankaccountnumber').value = u.bankAccountNumber || "";
        document.getElementById('user-bankaccountholder').value = u.bankAccountHolder || "";

        document.getElementById('user-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('user-submit-btn').innerText = "Update User";
    }

    function cancelUserEditing() {
        document.getElementById('user-form-header').innerText = "Register New Marketer";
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
</script>
