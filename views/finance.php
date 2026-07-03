<?php
/**
 * views/finance.php - Accountant Manager Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$wallets = isset($db['wallets']) ? $db['wallets'] : [];
$salaries = isset($db['salaries']) ? $db['salaries'] : [];
$expenses = isset($db['expenses']) ? $db['expenses'] : [];
$transactions = isset($db['transactions']) ? $db['transactions'] : [];
$marketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];
$expenseReceipts = isset($db['expense_receipts']) ? $db['expense_receipts'] : [];
usort($expenseReceipts, function($a, $b) { return strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''); });

// Calculate overall summary metrics
$totalIncome = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'Income' && $t['status'] === 'Completed') {
        $totalIncome += $t['amount'];
    }
}

$totalExpense = 0;
foreach ($transactions as $t) {
    if (($t['type'] === 'Expense' || $t['type'] === 'Salary') && $t['status'] === 'Completed') {
        $totalExpense += $t['amount'];
    }
}

$netProfit = $totalIncome - $totalExpense;

$pendingSlipsCount = count(array_filter($payments, function($p) {
    return $p['status'] === 'Pending';
}));

// Identify low balance alerts (balance < Rs. 50,000)
$lowBalanceAlerts = [];
foreach ($wallets as $w) {
    if ((float)$w['balance'] < 50000.00) {
        $lowBalanceAlerts[] = $w;
    }
}

// Lecturer salary summaries
$lecturerBalances = [];
foreach ($users as $u) {
    if (isset($u['role']) && $u['role'] === 'Lecturer') {
        $lecturerBalances[$u['id']] = [
            "id" => $u['id'],
            "name" => $u['fullName'],
            "email" => $u['email'],
            "pending" => 0.00,
            "paid" => 0.00,
            "total" => 0.00
        ];
    }
}

foreach ($salaries as $sal) {
    $lid = $sal['lecturerId'];
    if (!isset($lecturerBalances[$lid])) {
        $lecturerBalances[$lid] = [
            "id" => $lid,
            "name" => $sal['lecturerName'],
            "email" => "",
            "pending" => 0.00,
            "paid" => 0.00,
            "total" => 0.00
        ];
    }
    if ($sal['status'] === 'Pending') {
        $lecturerBalances[$lid]['pending'] += $sal['amount'];
    } elseif ($sal['status'] === 'Paid') {
        $lecturerBalances[$lid]['paid'] += $sal['amount'];
    }
    $lecturerBalances[$lid]['total'] += $sal['amount'];
}

// Marketer commission summaries
$marketerBalances = [];
foreach ($users as $u) {
    if (isset($u['role']) && $u['role'] === 'Marketers') {
        $marketerBalances[$u['id']] = [
            "id" => $u['id'],
            "name" => $u['fullName'],
            "email" => $u['email'],
            "pending" => 0.00,
            "paid" => 0.00,
            "total" => 0.00
        ];
    }
}

foreach ($marketerPayouts as $p) {
    $mid = $p['marketerId'];
    if (!isset($marketerBalances[$mid])) {
        $marketerBalances[$mid] = [
            "id" => $mid,
            "name" => $p['marketerName'],
            "email" => "",
            "pending" => 0.00,
            "paid" => 0.00,
            "total" => 0.00
        ];
    }
    if ($p['status'] === 'Pending') {
        $marketerBalances[$mid]['pending'] += (float)$p['amount'];
    } elseif ($p['status'] === 'Paid') {
        $marketerBalances[$mid]['paid'] += (float)$p['amount'];
    }
    $marketerBalances[$mid]['total'] += (float)$p['amount'];
}

// Chart.js Datasets (monthly cash flows)
$monthlyIncome = [];
$monthlyExpense = [];

foreach ($transactions as $t) {
    if ($t['status'] === 'Completed') {
        $month = substr($t['createdAt'], 0, 7); // YYYY-MM
        if (!isset($monthlyIncome[$month])) $monthlyIncome[$month] = 0;
        if (!isset($monthlyExpense[$month])) $monthlyExpense[$month] = 0;
        
        if ($t['type'] === 'Income') {
            $monthlyIncome[$month] += $t['amount'];
        } elseif ($t['type'] === 'Expense' || $t['type'] === 'Salary') {
            $monthlyExpense[$month] += $t['amount'];
        }
    }
}

$allMonths = array_unique(array_merge(array_keys($monthlyIncome), array_keys($monthlyExpense)));
sort($allMonths);

$chartLabels = [];
$chartIncome = [];
$chartExpense = [];

foreach ($allMonths as $m) {
    $chartLabels[] = $m;
    $chartIncome[] = isset($monthlyIncome[$m]) ? $monthlyIncome[$m] : 0;
    $chartExpense[] = isset($monthlyExpense[$m]) ? $monthlyExpense[$m] : 0;
}

if (empty($chartLabels)) {
    $chartLabels = [date('Y-m')];
    $chartIncome = [0];
    $chartExpense = [0];
}
?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100 font-sans">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0 print:hidden">
        <div class="mb-4 md:mb-8 min-w-0">
            <span class="text-xs tracking-widest text-[#10b981] font-mono block mb-1">ACCOUNTANT CONSOLE</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none text-sm font-medium shrink-0">
            <button 
                onclick="switchTab('dashboard')"
                id="tab-btn-dashboard"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="layout-dashboard" class="w-4.5 h-4.5"></i>
                <span>Finance Dashboard</span>
            </button>

            <button 
                onclick="switchTab('transactions')"
                id="tab-btn-transactions"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="receipt" class="w-4.5 h-4.5"></i>
                <span>Transactions Ledger</span>
            </button>

            <button 
                onclick="switchTab('salaries')"
                id="tab-btn-salaries"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="wallet" class="w-4.5 h-4.5"></i>
                <span>Salaries & Commissions</span>
            </button>

            <button 
                onclick="switchTab('wallets')"
                id="tab-btn-wallets"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="banknote" class="w-4.5 h-4.5"></i>
                <span>Wallets & Accounts</span>
            </button>

            <button 
                onclick="switchTab('reports')"
                id="tab-btn-reports"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="pie-chart" class="w-4.5 h-4.5"></i>
                <span>Profit & Loss Reports</span>
            </button>

            <button 
                onclick="switchTab('slips')"
                id="tab-btn-slips"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="file-check" class="w-4.5 h-4.5"></i>
                <span>Audit Bank Slips</span>
                <?php if ($pendingSlipsCount > 0): ?>
                    <span class="ml-auto bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.5 rounded-full"><?= $pendingSlipsCount ?></span>
                <?php endif; ?>
            </button>

            <button 
                onclick="switchTab('receipts')"
                id="tab-btn-receipts"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="file-text" class="w-4.5 h-4.5"></i>
                <span>Receipts Ledger</span>
                <?php if (count($expenseReceipts) > 0): ?>
                    <span class="ml-auto bg-emerald-500/20 text-emerald-400 text-[10px] font-black px-1.5 py-0.5 rounded-full border border-emerald-500/30"><?= count($expenseReceipts) ?></span>
                <?php endif; ?>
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

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Accountant Ref ID: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Tab: Search Directory -->
        <div id="tab-content-directory" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <?php require_once __DIR__ . '/shared_directory.php'; ?>
        </div>

        <!-- Tab: Users -->
        <div id="tab-content-users" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Institutional Accounts Console</h1>
                <p class="text-slate-400 text-sm mt-1">Manage all institutional staff accounts — Lecturers, Managers, and Owners. Excludes Marketers and Students.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- User list table -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">All Institutional Staff Profiles</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Name / Email</th>
                                    <th class="py-2.5">Authorized Role</th>
                                    <th class="py-2.5">Account Status</th>
                                    <th class="py-2.5">Bank Details</th>
                                    <th class="py-2.5 text-right">Audit Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $excludedRolesForFinance = ['Marketers', 'Student', 'Super Admin'];
                                $filteredFinanceUsers = array_filter($users, function($u) use ($excludedRolesForFinance) {
                                    return !in_array($u['role'], $excludedRolesForFinance);
                                });
                                // Sort by role then name
                                usort($filteredFinanceUsers, function($a, $b) {
                                    $roleOrder = ['Owner' => 0, 'Operations Manager' => 1, 'Marketing Manager' => 2, 'Accountant Manager' => 3, 'Lecturer' => 4];
                                    $ra = $roleOrder[$a['role']] ?? 99;
                                    $rb = $roleOrder[$b['role']] ?? 99;
                                    return $ra !== $rb ? $ra - $rb : strcmp($a['fullName'], $b['fullName']);
                                });
                                ?>
                                <?php foreach ($filteredFinanceUsers as $u): ?>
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
                                            $hasBankFin = !empty($u['bankAccountNumber']);
                                            $bankUnlockedFin = isset($u['bankDetailsUnlocked']) && $u['bankDetailsUnlocked'] === true;
                                            ?>
                                            <?php if (!$hasBankFin): ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-800 text-slate-500">Not Set</span>
                                            <?php elseif ($bankUnlockedFin): ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-blue-500/15 text-blue-400 border border-blue-500/25">Unlocked</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">🔒 Locked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right">
                                            <div class="flex gap-2 justify-end items-center">
                                                <button onclick="editUserAccount(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-blue-400 font-semibold hover:underline">Edit</button>
                                                <button onclick="deleteUserAccount('<?= $u['id'] ?>')" class="text-rose-400 font-semibold hover:underline">Delete</button>
                                                <?php if ($hasBankFin && !$bankUnlockedFin): ?>
                                                    <button onclick="unlockBankDetails('<?= $u['id'] ?>', '<?= htmlspecialchars($u['fullName']) ?>')" class="px-2 py-0.5 bg-amber-500/15 hover:bg-amber-500/30 text-amber-400 border border-amber-500/25 rounded text-[10px] font-mono transition flex items-center gap-1">
                                                        <i data-lucide="unlock" class="w-3 h-3"></i> Unlock Bank
                                                    </button>
                                                <?php elseif ($hasBankFin && $bankUnlockedFin): ?>
                                                    <button onclick="relockBankDetails('<?= $u['id'] ?>', '<?= htmlspecialchars($u['fullName']) ?>')" class="px-2 py-0.5 bg-slate-700/50 hover:bg-slate-700 text-slate-400 border border-slate-700 rounded text-[10px] font-mono transition flex items-center gap-1">
                                                        <i data-lucide="lock" class="w-3 h-3"></i> Re-lock
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($filteredFinanceUsers)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No lecturer or marketer accounts managed under finance console.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Add/edit user form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="user-form-header" class="font-bold text-sm mb-4 border-b border-slate-805 pb-3">Disbursement Bank Details</h3>
                    <div id="user-form-placeholder-msg" class="py-8 text-center text-slate-500 font-mono">
                        Select a user from the list to view or edit their disbursement bank details.
                    </div>
                    <form id="user-form-element" onsubmit="handleUserSubmit(event)" class="space-y-4 hidden">
                        <input type="hidden" id="user-edit-id" />
                        
                        <!-- Hidden Profile Settings (to prevent JS errors while keeping the form visual clean) -->
                        <div class="hidden">
                            <div>
                                <label class="text-slate-400 block mb-1">Full Name</label>
                                <input type="text" id="user-fullname" placeholder="Rohan Silva" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Email Address</label>
                                <input type="email" id="user-email" placeholder="lecturer@academyerp.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label id="user-username-label" class="text-slate-400 block mb-1">Username (Required)</label>
                                <input type="text" id="user-username" placeholder="e.g. rohan" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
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
                                    <select id="user-role" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                        <option value="Lecturer">Lecturer</option>
                                        <option value="Operations Manager">Operations Manager</option>
                                        <option value="Marketing Manager">Marketing Manager</option>
                                        <option value="Accountant Manager">Accountant Manager</option>
                                        <option value="Owner">Owner</option>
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
                        </div>

                        <!-- Bank Details Section (Always visible once account is selected) -->
                        <div id="finance-marketer-bank-section" class="space-y-4 pt-2">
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
                                <input type="text" id="user-bankaccountnumber" placeholder="e.g. 987654321" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Bank Account Holder Name</label>
                                <input type="text" id="user-bankaccountholder" placeholder="e.g. Rohan Silva" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            </div>
                        </div>

                        <div class="flex gap-2 pt-2 border-t border-slate-900">
                            <button type="button" id="user-cancel-edit-btn" onclick="cancelUserEditing()" class="hidden flex-1 py-2 bg-slate-900 hover:bg-slate-850 border border-slate-800 text-slate-400 rounded transition font-sans font-bold text-center">Cancel</button>
                            <button type="submit" id="user-submit-btn" class="flex-1 py-2 bg-[#10b981] hover:opacity-90 text-slate-950 font-black rounded transition font-sans">Save Bank Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Dashboard -->
        <div id="tab-content-dashboard" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Financial Dashboard</h1>
                    <p class="text-slate-400 text-sm mt-1">Real-time summaries of certified cash flow, expenses, net profits, and bank receipts verification alerts.</p>
                </div>
                <!-- Accountant Earnings Metrics -->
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
                        <div class="text-[9px] text-emerald-450 font-sans mt-1.5 flex items-center gap-1 group-hover:text-emerald-300 transition-colors">
                            <i data-lucide="list" class="w-3 h-3"></i>
                            <span>View History</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL REVENUE (INCOME)</span>
                        <span class="text-xl font-bold text-emerald-450 mt-1 block font-mono">Rs. <?= number_format($totalIncome, 2) ?></span>
                    </div>
                    <div class="p-3 bg-emerald-500/10 rounded-lg text-emerald-400"><i data-lucide="trending-up" class="w-6 h-6"></i></div>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL OUTFLOW (EXPENSES)</span>
                        <span class="text-xl font-bold text-rose-400 mt-1 block font-mono">Rs. <?= number_format($totalExpense, 2) ?></span>
                    </div>
                    <div class="p-3 bg-rose-500/10 rounded-lg text-rose-400"><i data-lucide="trending-down" class="w-6 h-6"></i></div>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">NET INSTITUTIONAL PROFIT</span>
                        <span class="text-xl font-bold <?= $netProfit >= 0 ? 'text-blue-400' : 'text-rose-500' ?> mt-1 block font-mono">Rs. <?= number_format($netProfit, 2) ?></span>
                    </div>
                    <div class="p-3 bg-blue-500/10 rounded-lg text-blue-400"><i data-lucide="dollar-sign" class="w-6 h-6"></i></div>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">PENDING BANK RECEIPTS</span>
                        <span class="text-xl font-bold text-amber-500 mt-1 block font-mono"><?= $pendingSlipsCount ?> Slips</span>
                    </div>
                    <div class="p-3 bg-amber-500/10 rounded-lg text-amber-500"><i data-lucide="clock" class="w-6 h-6"></i></div>
                </div>
            </div>

            <!-- Alerts & Quick Actions -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Alerts list -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel text-xs space-y-4">
                    <h3 class="font-bold text-sm text-slate-100 flex items-center gap-2">
                        <i data-lucide="bell" class="w-4.5 h-4.5 text-amber-500"></i>
                        <span>System Financial Notifications</span>
                    </h3>
                    
                    <div class="space-y-2.5">
                        <?php if ($pendingSlipsCount > 0): ?>
                            <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-lg text-amber-400 flex items-center gap-3">
                                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="font-bold">Pending Payment Slips Awaiting Review!</span>
                                    <p class="text-[10px] text-slate-400 mt-0.5">There are <?= $pendingSlipsCount ?> manual bank wire slips to audit and activate.</p>
                                </div>
                                <button onclick="switchTab('slips')" class="ml-auto px-2.5 py-1 bg-amber-500 text-slate-950 font-bold rounded text-[10px] hover:opacity-90">Review</button>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($lowBalanceAlerts as $alertWallet): ?>
                            <div class="p-3 bg-rose-500/10 border border-rose-500/20 rounded-lg text-rose-450 flex items-center gap-3">
                                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="font-bold">Low Account Balance Alert: <?= htmlspecialchars($alertWallet['name']) ?></span>
                                    <p class="text-[10px] text-slate-400 mt-0.5">This wallet balance is currently Rs. <?= number_format($alertWallet['balance'], 2) ?>. Settle pending transfers or limit withdrawals.</p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (empty($pendingSlipsCount) && empty($lowBalanceAlerts)): ?>
                            <div class="p-6 text-center text-slate-500 bg-slate-900/40 rounded border border-slate-850">
                                <i data-lucide="check-circle" class="w-8 h-8 mx-auto text-emerald-500/30 mb-2"></i>
                                <p>All wallets are healthy and payments are reconciled. No issues active.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions Panel -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel text-xs space-y-4">
                    <h3 class="font-bold text-sm text-slate-100 flex items-center gap-2">
                        <i data-lucide="zap" class="w-4.5 h-4.5 text-blue-400"></i>
                        <span>Quick Financial Inputs</span>
                    </h3>
                    <div class="grid grid-cols-1 gap-2.5">
                        <button onclick="openRecordExpenseModal()" class="w-full py-2.5 bg-slate-900 border border-slate-800 hover:bg-slate-850 hover:text-white rounded-lg flex items-center gap-3 px-4 transition text-left">
                            <i data-lucide="trending-down" class="w-4 h-4 text-rose-450"></i>
                            <span>Record Academy Expense</span>
                        </button>
                        <button onclick="openTransferModal()" class="w-full py-2.5 bg-slate-900 border border-slate-800 hover:bg-slate-850 hover:text-white rounded-lg flex items-center gap-3 px-4 transition text-left">
                            <i data-lucide="arrow-right-left" class="w-4 h-4 text-blue-400"></i>
                            <span>Transfer Between Wallets</span>
                        </button>
                        <button onclick="switchTab('reports')" class="w-full py-2.5 bg-slate-900 border border-slate-800 hover:bg-slate-850 hover:text-white rounded-lg flex items-center gap-3 px-4 transition text-left">
                            <i data-lucide="printer" class="w-4 h-4 text-emerald-400"></i>
                            <span>Generate & Export Reports</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Revenue and Outflow Chart -->
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel">
                <h3 class="font-bold text-sm mb-4 text-white">Monthly Revenue vs Expenses Chart</h3>
                <div class="h-80 w-full relative">
                    <canvas id="cashFlowChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tab: Transactions Ledger -->
        <div id="tab-content-transactions" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-4">
                <h2 class="text-xl md:text-2xl font-extrabold text-white">Transactions History & Audit Log</h2>
                <p class="text-slate-400 text-xs mt-1">Complete financial audit database of every coin processed. Transactions cannot be edited or deleted to ensure strict corporate transparency.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4">
                <!-- Filters panel -->
                <div class="flex flex-col md:flex-row gap-3 items-center justify-between text-xs">
                    <div class="flex flex-wrap gap-2 w-full md:w-auto">
                        <button onclick="filterTxns('All')" class="txn-filter-btn px-3 py-1.5 rounded bg-blue-600 text-white font-bold" id="filter-btn-All">All Transactions</button>
                        <button onclick="filterTxns('Income')" class="txn-filter-btn px-3 py-1.5 rounded bg-slate-900 border border-slate-800 text-slate-400 hover:text-white" id="filter-btn-Income">Income</button>
                        <button onclick="filterTxns('Expense')" class="txn-filter-btn px-3 py-1.5 rounded bg-slate-900 border border-slate-800 text-slate-400 hover:text-white" id="filter-btn-Expense">Expenses</button>
                        <button onclick="filterTxns('Salary')" class="txn-filter-btn px-3 py-1.5 rounded bg-slate-900 border border-slate-800 text-slate-400 hover:text-white" id="filter-btn-Salary">Salaries</button>
                        <button onclick="filterTxns('Transfer')" class="txn-filter-btn px-3 py-1.5 rounded bg-slate-900 border border-slate-800 text-slate-400 hover:text-white" id="filter-btn-Transfer">Transfers</button>
                    </div>
                    <div class="w-full md:w-72 relative">
                        <input 
                            type="text" 
                            id="txn-search" 
                            placeholder="Search by description or reference ID..." 
                            class="w-full bg-slate-900 border border-slate-800 rounded pl-8 pr-2.5 py-1.5 text-white text-xs"
                            oninput="searchTransactions(this.value)"
                        />
                        <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-2.5 top-2"></i>
                    </div>
                </div>

                <!-- Ledger Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Date</th>
                                <th class="py-2.5">Txn ID</th>
                                <th class="py-2.5">Type</th>
                                <th class="py-2.5">Wallet/Account</th>
                                <th class="py-2.5">Description</th>
                                <th class="py-2.5">Reference ID</th>
                                <th class="py-2.5 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="txn-table-body" class="divide-y divide-slate-800">
                            <!-- Populated via Javascript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Lecturer Salaries & Marketer Commissions -->
        <div id="tab-content-salaries" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Salaries & Commissions Desk</h1>
                <p class="text-slate-400 text-sm mt-1">Audit auto-calculated lecturer earnings (60% course fee share) and marketer commission payouts (based on settings). Settle balances and disburse payouts in real-time.</p>
            </div>

            <!-- Pending Withdrawal Requests Section -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white flex items-center gap-2 font-sans">
                    <i data-lucide="clock" class="text-amber-500 w-4 h-4 animate-pulse"></i>
                    <span>Pending Withdrawal Requests</span>
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left font-sans">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Requested At</th>
                                <th class="py-2.5">User Details</th>
                                <th class="py-2.5">Bank Account Details</th>
                                <th class="py-2.5">Amount</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php 
                            $withdrawalRequests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];
                            $pendingWithdrawals = array_filter($withdrawalRequests, function($w) {
                                return $w['status'] === 'Pending';
                            });
                            usort($pendingWithdrawals, function($a, $b) {
                                return strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? '');
                            });
                            foreach ($pendingWithdrawals as $wreq):
                            ?>
                                <tr class="hover:bg-slate-900/50 transition border-b border-slate-850">
                                    <td class="py-3 font-mono text-slate-400">
                                        <?= date('Y-m-d H:i', strtotime($wreq['createdAt'])) ?>
                                    </td>
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($wreq['userName']) ?></span>
                                        <span class="text-[10px] text-slate-500 font-mono block"><?= htmlspecialchars($wreq['userRole']) ?></span>
                                    </td>
                                    <td class="py-3">
                                        <div class="text-slate-300 font-mono text-[10px]">
                                             <span class="font-bold text-slate-400 font-sans block"><?= htmlspecialchars(isset($wreq['bankName']) ? $wreq['bankName'] : '') ?></span>
                                             <span>Acc: <?= htmlspecialchars(isset($wreq['bankAccountNumber']) ? $wreq['bankAccountNumber'] : '') ?></span><br>
                                             <span>Holder: <?= htmlspecialchars(isset($wreq['bankAccountHolder']) ? $wreq['bankAccountHolder'] : '') ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 font-mono font-bold text-slate-200">Rs. <?= number_format($wreq['amount'], 2) ?></td>
                                    <td class="py-3 text-right space-x-1 whitespace-nowrap">
                                        <button 
                                            onclick="openSettleWithdrawalModal('<?= $wreq['id'] ?>', '<?= htmlspecialchars($wreq['userName']) ?>', <?= $wreq['amount'] ?>)"
                                            class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded text-xs font-semibold transition"
                                        >
                                            Settle
                                        </button>
                                        <button 
                                            onclick="handleRejectWithdrawal('<?= $wreq['id'] ?>')"
                                            class="px-2.5 py-1 bg-rose-650 hover:bg-rose-600 text-slate-200 border border-rose-500/25 rounded text-xs font-semibold transition"
                                        >
                                            Reject
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pendingWithdrawals)): ?>
                                <tr><td colspan="5" class="py-6 text-center text-slate-500">No pending withdrawal requests.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Lecturer summary table -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Lecturers Earnings Overview</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Lecturer</th>
                                    <th class="py-2.5">Accumulated</th>
                                    <th class="py-2.5">Paid</th>
                                    <th class="py-2.5">Pending</th>
                                    <th class="py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php foreach ($lecturerBalances as $lect): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3">
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($lect['name']) ?></span>
                                            <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($lect['email']) ?></span>
                                        </td>
                                        <td class="py-3 font-mono text-slate-350">Rs. <?= number_format($lect['total'], 2) ?></td>
                                        <td class="py-3 font-mono text-emerald-450">Rs. <?= number_format($lect['paid'], 2) ?></td>
                                        <td class="py-3 font-mono text-amber-500 font-bold">Rs. <?= number_format($lect['pending'], 2) ?></td>
                                        <td class="py-3 text-right">
                                            <?php if ($lect['pending'] > 0): ?>
                                                <button 
                                                    onclick="openPayLecturerModal('<?= $lect['id'] ?>', '<?= htmlspecialchars($lect['name']) ?>', <?= $lect['pending'] ?>)"
                                                    class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-slate-100 rounded text-xs font-semibold"
                                                >
                                                    Settle
                                                </button>
                                            <?php else: ?>
                                                <span class="text-[10px] text-slate-500 italic">No balance due</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Marketer summary table -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white font-sans">Marketers Commission Overview</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Marketer</th>
                                    <th class="py-2.5">Accumulated</th>
                                    <th class="py-2.5">Paid</th>
                                    <th class="py-2.5">Pending</th>
                                    <th class="py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php foreach ($marketerBalances as $mkt): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3">
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($mkt['name']) ?></span>
                                            <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($mkt['email']) ?></span>
                                        </td>
                                        <td class="py-3 font-mono text-slate-350">Rs. <?= number_format($mkt['total'], 2) ?></td>
                                        <td class="py-3 font-mono text-emerald-450">Rs. <?= number_format($mkt['paid'], 2) ?></td>
                                        <td class="py-3 font-mono text-amber-500 font-bold">Rs. <?= number_format($mkt['pending'], 2) ?></td>
                                        <td class="py-3 text-right">
                                            <?php if ($mkt['pending'] > 0): ?>
                                                <button 
                                                    onclick="openPayMarketerModal('<?= $mkt['id'] ?>', '<?= htmlspecialchars($mkt['name']) ?>', <?= $mkt['pending'] ?>)"
                                                    class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-slate-100 rounded text-xs font-semibold"
                                                >
                                                    Settle
                                                </button>
                                            <?php else: ?>
                                                <span class="text-[10px] text-slate-500 italic">No balance due</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($marketerBalances)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No marketers found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Salaries Ledger -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Lecturer Payout History Records</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Date</th>
                                    <th class="py-2.5">Lecturer</th>
                                    <th class="py-2.5">Course/Student</th>
                                    <th class="py-2.5">Amount</th>
                                    <th class="py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $sortedSalaries = $salaries;
                                usort($sortedSalaries, function($a, $b) {
                                    return strcmp($b['createdAt'], $a['createdAt']);
                                });
                                foreach ($sortedSalaries as $sal): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3 font-mono"><?= substr($sal['createdAt'], 0, 10) ?></td>
                                        <td class="py-3 text-slate-200"><?= htmlspecialchars($sal['lecturerName']) ?></td>
                                        <td class="py-3 text-slate-400">
                                            <?= htmlspecialchars($sal['courseTitle']) ?>
                                            <span class="text-[10px] text-slate-500 block">Student: <?= htmlspecialchars($sal['studentName']) ?></span>
                                        </td>
                                        <td class="py-3 font-mono font-bold text-slate-300">Rs. <?= number_format($sal['amount'], 2) ?></td>
                                        <td class="py-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $sal['status'] === 'Paid' ? 'bg-emerald-500/10 text-emerald-450 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20' ?>">
                                                <?= htmlspecialchars($sal['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($sortedSalaries)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No lecturer payouts registered.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Marketer Payouts Ledger -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white font-sans">Marketer Payout History Records</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Date</th>
                                    <th class="py-2.5">Marketer</th>
                                    <th class="py-2.5">Course/Student</th>
                                    <th class="py-2.5">Amount</th>
                                    <th class="py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $sortedMarketerPayouts = $marketerPayouts;
                                usort($sortedMarketerPayouts, function($a, $b) {
                                    return strcmp($b['createdAt'], $a['createdAt']);
                                });
                                foreach ($sortedMarketerPayouts as $payout): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3 font-mono"><?= substr($payout['createdAt'], 0, 10) ?></td>
                                        <td class="py-3 text-slate-200"><?= htmlspecialchars($payout['marketerName']) ?></td>
                                        <td class="py-3 text-slate-400">
                                            <?= htmlspecialchars($payout['courseTitle']) ?>
                                            <span class="text-[10px] text-slate-500 block">Student: <?= htmlspecialchars($payout['studentName']) ?></span>
                                        </td>
                                        <td class="py-3 font-mono font-bold text-slate-300">Rs. <?= number_format($payout['amount'], 2) ?></td>
                                        <td class="py-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= $payout['status'] === 'Paid' ? 'bg-emerald-500/10 text-emerald-450 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20' ?>">
                                                <?= htmlspecialchars($payout['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($sortedMarketerPayouts)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No marketer payouts registered.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pay Lecturer Salary Modal -->
            <div id="pay-salary-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white">Disburse Lecturer Commission Payout</h3>
                        <button onclick="closePayLecturerModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4" id="pay-lecturer-desc"></p>
                    
                    <form onsubmit="handlePayLecturer(event)" class="space-y-4">
                        <input type="hidden" id="pay-lecturer-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Select Disbursing Wallet Account</label>
                            <select id="pay-wallet-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                                <option value="">&mdash; Select Wallet &mdash;</option>
                                <?php foreach ($wallets as $w): ?>
                                    <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closePayLecturerModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90">Approve & Disburse</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Pay Marketer Commission Modal -->
            <div id="pay-marketer-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white font-sans">Disburse Marketer Commission Payout</h3>
                        <button onclick="closePayMarketerModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4 font-sans" id="pay-marketer-desc"></p>
                    
                    <form onsubmit="handlePayMarketer(event)" class="space-y-4">
                        <input type="hidden" id="pay-marketer-id" />
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans">Select Disbursing Wallet Account</label>
                            <select id="pay-marketer-wallet-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                                <option value="">&mdash; Select Wallet &mdash;</option>
                                <?php foreach ($wallets as $w): ?>
                                    <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closePayMarketerModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90">Approve & Disburse</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Settle Withdrawal Request Modal -->
            <div id="settle-withdrawal-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                        <h3 class="font-bold text-sm text-white font-sans">Settle Payout Withdrawal Request</h3>
                        <button onclick="closeSettleWithdrawalModal()" type="button" class="text-slate-400 hover:text-white transition">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-slate-400 mb-4 font-sans" id="settle-wreq-desc"></p>
                    
                    <form onsubmit="handleSettleWithdrawalSubmit(event)" class="space-y-4">
                        <input type="hidden" id="settle-wreq-id" />
                        <div>
                            <label class="text-slate-400 block mb-1 font-sans">Select Disbursing Wallet Account</label>
                            <select id="settle-wreq-wallet-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                                <option value="">&mdash; Select Wallet &mdash;</option>
                                <?php foreach ($wallets as $w): ?>
                                    <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="closeSettleWithdrawalModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white font-sans">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-emerald-600 text-xs font-bold text-slate-950 rounded hover:opacity-90 font-sans">Approve & Settle</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Receipt Voucher Preview Modal -->
        <div id="receipt-voucher-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 z-50 hidden">
            <div class="bg-slate-950 rounded-2xl border border-slate-800 w-full max-w-lg glass-panel shadow-2xl overflow-hidden">

                <!-- Modal Header -->
                <div class="flex items-center justify-between p-5 border-b border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center">
                            <i data-lucide="file-text" class="w-4 h-4 text-emerald-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-white" id="voucher-modal-title">Payment Receipt</h3>
                            <p class="text-[10px] text-slate-500 font-mono">Official Expense Receipt</p>
                        </div>
                    </div>
                    <button onclick="closeReceiptVoucher()" class="text-slate-400 hover:text-white transition p-1">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Voucher Card (printable) -->
                <div id="voucher-printable" class="p-6 space-y-5 text-xs">
                    <!-- Academy Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                        <div class="flex items-center gap-3">
                            <?php if (isset($settings['academyLogo']) && !empty($settings['academyLogo'])): ?>
                                <img src="<?= htmlspecialchars($settings['academyLogo']) ?>" alt="Logo" class="w-10 h-10 object-contain rounded border border-slate-800" />
                            <?php endif; ?>
                            <div>
                                <p class="font-bold text-white text-sm"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : 'Academy ERP') ?></p>
                                <p class="text-[10px] text-slate-500 font-mono uppercase tracking-wider" id="voucher-modal-subtitle">Official Payment Receipt</p>
                            </div>
                        </div>
                        <span id="voucher-type-badge" class="px-2.5 py-1 rounded-full text-[10px] font-mono uppercase tracking-wider border"></span>
                    </div>

                    <!-- Receipt Details Grid -->
                    <div class="grid grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Receipt ID</p>
                            <p id="voucher-id" class="text-blue-400 font-mono text-[10px] break-all"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Date Issued</p>
                            <p id="voucher-date" class="text-slate-200 font-mono"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Beneficiary</p>
                            <p id="voucher-beneficiary" class="text-white font-bold text-sm"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Payment Type</p>
                            <p id="voucher-payment-type" class="text-slate-200"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Source Wallet</p>
                            <p id="voucher-wallet" class="text-slate-200"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-0.5">Settled By</p>
                            <p id="voucher-settled-by" class="text-slate-200"></p>
                        </div>
                    </div>

                    <!-- Amount Block -->
                    <div class="bg-emerald-950/30 border border-emerald-500/20 rounded-xl p-4 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-mono text-slate-400 uppercase tracking-wider">Total Disbursed</p>
                            <p id="voucher-amount" class="text-2xl font-black text-emerald-400 font-mono mt-0.5"></p>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center">
                            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-400"></i>
                        </div>
                    </div>

                    <!-- Note -->
                    <div>
                        <p class="text-[10px] font-mono text-slate-500 uppercase tracking-wider mb-1">Remarks</p>
                        <p id="voucher-note" class="text-slate-400 italic text-[11px]"></p>
                    </div>

                    <!-- Footer Stamp -->
                    <div class="flex items-center justify-between pt-3 border-t border-slate-800">
                        <p class="text-[10px] font-mono text-slate-600">Generated by <?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : 'Academy ERP') ?> · ERP Suite</p>
                        <span class="px-2 py-0.5 bg-emerald-500/10 text-emerald-500/70 border border-emerald-500/20 rounded text-[9px] font-mono uppercase tracking-wider">Verified &amp; Settled</span>
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="flex items-center justify-between p-5 border-t border-slate-800 bg-slate-900/50">
                    <button onclick="closeReceiptVoucher()" class="px-4 py-2 border border-slate-800 text-slate-400 rounded-lg hover:text-white transition text-xs">
                        Close
                    </button>
                    <button onclick="printVoucher()" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-bold flex items-center gap-2 transition">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        Print / Save PDF
                    </button>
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

            <!-- Academy Official Bank Accounts Settings -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel space-y-4 text-xs mt-6">
                <h3 class="font-bold text-sm text-slate-200 font-sans">Academy Official Bank Accounts (For Student Wire Deposits)</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-slate-900/40 p-3 rounded border border-slate-850">
                    <div>
                        <label class="text-slate-400 block mb-1">Bank Name</label>
                        <input type="text" id="new-bank-name" placeholder="e.g. Commercial Bank" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Branch</label>
                        <input type="text" id="new-bank-branch" placeholder="e.g. Colombo Fort" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Account Number</label>
                        <input type="text" id="new-bank-account" placeholder="e.g. 1020038827" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Account Holder</label>
                        <div class="flex gap-2">
                            <input type="text" id="new-bank-holder" placeholder="e.g. Academy ERP (Pvt) Ltd" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                            <button type="button" onclick="handleAddAcademyBankAccount()" class="px-4 bg-[#10b981] hover:bg-[#10b981]/90 text-slate-950 font-bold rounded flex items-center justify-center shrink-0">
                                Add
                            </button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5">Bank Name</th>
                                <th class="py-2.5">Branch</th>
                                <th class="py-2.5">Account Number</th>
                                <th class="py-2.5">Account Holder</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="academy-banks-table-body" class="divide-y divide-slate-800">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>

                <div class="text-right pt-2 border-t border-slate-800/40">
                    <button type="button" onclick="handleSaveAcademyBankAccounts()" class="px-6 py-2.5 bg-emerald-600 text-slate-950 font-bold hover:opacity-90 rounded text-xs uppercase tracking-wider">
                        Save System Configuration Settings
                    </button>
                </div>
            </div>

        </div>

        <!-- Tab: Profit & Loss Reports -->
        <div id="tab-content-reports" class="tab-pane hidden p-4 md:p-8 max-w-3xl mx-auto w-full space-y-6">
            <div class="mb-4 flex justify-between items-center print:hidden">
                <div>
                    <h2 class="text-xl md:text-2xl font-extrabold text-white">Profit & Loss (P&L) Reports</h2>
                    <p class="text-slate-400 text-xs mt-1">Institutional finance audits summaries. Download CSV spreadsheet files or trigger local device layout printing.</p>
                </div>
                <button onclick="window.print()" class="px-4 py-2 bg-blue-650 hover:opacity-90 rounded border border-blue-500/25 text-xs text-blue-300 font-mono flex items-center gap-2">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span>Print P&L Report</span>
                </button>
            </div>

            <!-- Report sheet wrapper -->
            <div class="bg-slate-950 p-8 rounded-xl border border-slate-800 print:border-none print:bg-transparent text-xs font-sans space-y-8" id="pnl-report-sheet">
                <div class="flex items-center justify-between pb-6 border-b border-slate-800 print:border-slate-300">
                    <div class="flex items-center gap-4">
                        <?php if (isset($settings['academyLogo']) && !empty($settings['academyLogo'])): ?>
                            <img src="<?= htmlspecialchars($settings['academyLogo']) ?>" alt="Academy Logo" class="w-12 h-12 object-contain rounded bg-slate-950/20 p-1 border border-slate-800 print:border-slate-350 print:bg-transparent" />
                        <?php endif; ?>
                        <div class="text-left">
                            <h1 class="text-lg font-bold text-white print:text-black uppercase tracking-wider"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : 'Academy ERP') ?> Audit Statement</h1>
                            <p class="text-[10px] text-slate-400 print:text-slate-500 font-mono mt-1">Academic Year: 2026 &bull; Run Date: <?= date('Y-m-d H:i:s') ?></p>
                        </div>
                    </div>
                    <div class="text-right hidden sm:block">
                        <span class="px-2.5 py-1 rounded bg-blue-950/40 text-blue-400 print:bg-slate-100 print:text-slate-800 border border-blue-900/30 print:border-slate-300 text-[9px] font-mono uppercase tracking-wider">Official Audit</span>
                    </div>
                </div>

                <div class="space-y-4">
                    <h3 class="font-bold text-[10px] text-slate-500 font-mono uppercase tracking-widest border-b border-slate-850 pb-1.5">1. Revenues & Inflow Receipts</h3>
                    <div class="flex justify-between items-center text-slate-200">
                        <span>Course Registrations & Subscriptions sales</span>
                        <span class="font-mono text-emerald-450">Rs. <?= number_format($totalIncome, 2) ?></span>
                    </div>
                    <div class="flex justify-between items-center border-t border-slate-850 pt-2 text-white font-bold text-sm">
                        <span>TOTAL INCOME</span>
                        <span class="font-mono text-emerald-400">Rs. <?= number_format($totalIncome, 2) ?></span>
                    </div>
                </div>

                <div class="space-y-4 pt-4">
                    <h3 class="font-bold text-[10px] text-slate-500 font-mono uppercase tracking-widest border-b border-slate-850 pb-1.5">2. Debits & Operating Expenses</h3>
                    <?php
                    $catExpenses = [
                        "Marketing" => 0.00,
                        "Operations" => 0.00,
                        "Salaries" => 0.00,
                        "Rent & Utilities" => 0.00,
                        "Course Development" => 0.00
                    ];
                    foreach ($expenses as $exp) {
                        $cat = $exp['category'];
                        if (isset($catExpenses[$cat])) {
                            $catExpenses[$cat] += (float)$exp['amount'];
                        }
                    }
                    // Add settled lecturer payouts to Salaries category
                    foreach ($salaries as $sal) {
                        if ($sal['status'] === 'Paid') {
                            $catExpenses['Salaries'] += (float)$sal['amount'];
                        }
                    }

                    foreach ($catExpenses as $cName => $cSum):
                    ?>
                        <div class="flex justify-between items-center text-slate-300">
                            <span><?= htmlspecialchars($cName) ?></span>
                            <span class="font-mono">Rs. <?= number_format($cSum, 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="flex justify-between items-center border-t border-slate-850 pt-2 text-white font-bold text-sm">
                        <span>TOTAL EXPENDITURE</span>
                        <span class="font-mono text-rose-400">Rs. <?= number_format($totalExpense, 2) ?></span>
                    </div>
                </div>

                <div class="pt-6 border-t border-slate-800">
                    <div class="p-4 bg-slate-900 rounded border border-slate-800/80 flex justify-between items-center text-white font-bold text-base">
                        <span>NET RETAINED PROFIT</span>
                        <span class="font-mono <?= $netProfit >= 0 ? 'text-blue-400' : 'text-rose-500' ?>">Rs. <?= number_format($netProfit, 2) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Receipts Ledger -->
        <div id="tab-content-receipts" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Receipts Ledger</h1>
                    <p class="text-slate-400 text-sm mt-1">Centralized repository of all auto-generated payment receipts for salary and commission disbursements.</p>
                </div>
                <!-- Filter Controls -->
                <div class="flex items-center gap-2 shrink-0">
                    <input type="text" id="receipt-search" oninput="filterReceipts()" placeholder="Search by name…" class="bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 transition w-48" />
                    <select id="receipt-type-filter" onchange="filterReceipts()" class="bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500 transition">
                        <option value="">All Types</option>
                        <option value="Salary">Salary</option>
                        <option value="Commission">Commission</option>
                    </select>
                </div>
            </div>

            <!-- Receipts Data Table -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left" id="receipts-table">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                <th class="py-2.5 pr-4">Receipt ID</th>
                                <th class="py-2.5 pr-4">Date</th>
                                <th class="py-2.5 pr-4">Beneficiary</th>
                                <th class="py-2.5 pr-4">Type</th>
                                <th class="py-2.5 pr-4">Amount</th>
                                <th class="py-2.5 pr-4">Source Wallet</th>
                                <th class="py-2.5 pr-4">Settled By</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800" id="receipts-tbody">
                            <?php if (empty($expenseReceipts)): ?>
                                <tr><td colspan="8" class="py-8 text-center text-slate-500 font-mono">No expense receipts generated yet. Settle a salary or commission to generate the first receipt.</td></tr>
                            <?php else: ?>
                                <?php foreach ($expenseReceipts as $rcpt): ?>
                                    <tr class="hover:bg-slate-900/50 transition receipt-row"
                                        data-name="<?= strtolower(htmlspecialchars($rcpt['beneficiaryName'])) ?>"
                                        data-type="<?= htmlspecialchars($rcpt['type']) ?>">
                                        <td class="py-3 pr-4 font-mono text-blue-400 text-[10px]"><?= htmlspecialchars($rcpt['id']) ?></td>
                                        <td class="py-3 pr-4 font-mono text-slate-400"><?= date('Y-m-d H:i', strtotime($rcpt['createdAt'])) ?></td>
                                        <td class="py-3 pr-4">
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($rcpt['beneficiaryName']) ?></span>
                                        </td>
                                        <td class="py-3 pr-4">
                                            <?php if ($rcpt['type'] === 'Salary'): ?>
                                                <span class="px-2 py-0.5 rounded-full bg-blue-500/15 text-blue-400 border border-blue-500/25 text-[10px] font-mono uppercase">Salary</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded-full bg-violet-500/15 text-violet-400 border border-violet-500/25 text-[10px] font-mono uppercase">Commission</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 pr-4 font-mono font-bold text-emerald-400">Rs. <?= number_format($rcpt['amount'], 2) ?></td>
                                        <td class="py-3 pr-4 text-slate-300"><?= htmlspecialchars($rcpt['walletName']) ?></td>
                                        <td class="py-3 pr-4 text-slate-400"><?= htmlspecialchars($rcpt['settledBy']) ?></td>
                                        <td class="py-3 text-right">
                                            <button
                                                onclick='openReceiptVoucher(<?= htmlspecialchars(json_encode($rcpt), ENT_QUOTES) ?>)'
                                                class="px-3 py-1.5 bg-blue-600/20 hover:bg-blue-600/40 text-blue-400 border border-blue-500/30 rounded-lg text-[10px] font-mono uppercase tracking-wider transition flex items-center gap-1.5 ml-auto"
                                            >
                                                <i data-lucide="eye" class="w-3 h-3"></i>
                                                View Receipt
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Slips Audit -->
        <div id="tab-content-slips" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Bank Slips Verification Desk</h1>
                <p class="text-slate-400 text-sm mt-1">Audit manual receipts. Approving bank slips activates student enrollment logs and shifts assets into target accounts instantly.</p>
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
                                    <td class="py-3 font-mono"><?= htmlspecialchars(isset($p['bankName']) ? $p['bankName'] : '') ?> &bull; <?= htmlspecialchars(isset($p['paymentMethod']) ? $p['paymentMethod'] : '') ?></td>
                                    <td class="py-3 font-mono font-bold text-emerald-450">Rs. <?= number_format($p['amount']) ?></td>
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

            <!-- Verification Modal -->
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
                                </div>
                            </div>
                        </div>

                        <!-- Verification Form -->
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
                                    <label class="text-slate-400 block mb-1">Bank Transaction Reference ID</label>
                                    <input 
                                        type="text" 
                                        id="audit-txn-id" 
                                        placeholder="e.g. TXN998299401" 
                                        class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-white" 
                                        required 
                                    />
                                </div>
                            </div>

                            <div class="flex gap-2 justify-end">
                                <button 
                                    type="button" 
                                    onclick="handleRejectPayment()" 
                                    class="px-4 py-2 bg-rose-600/10 border border-rose-500/20 text-rose-450 rounded hover:bg-rose-650 hover:text-white"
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

        <!-- Record Expense Modal -->
        <div id="expense-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                    <h3 class="font-bold text-sm text-white">Record Academy Expense</h3>
                    <button onclick="closeRecordExpenseModal()" type="button" class="text-slate-400 hover:text-white transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                
                <form onsubmit="handleRecordExpense(event)" class="space-y-4">
                    <div>
                        <label class="text-slate-400 block mb-1">Select Debit Source Wallet</label>
                        <select id="expense-wallet-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                            <option value="">&mdash; Debit Account &mdash;</option>
                            <?php foreach ($wallets as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Expense Category</label>
                        <select id="expense-category" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                            <option value="Marketing">Marketing / Ads</option>
                            <option value="Operations">Operations / Software</option>
                            <option value="Salaries">Staff / Admin Withdrawals</option>
                            <option value="Rent & Utilities">Rent & Utility Bills</option>
                            <option value="Course Development">Course Creation & Material</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Amount (Rs.)</label>
                        <input type="number" step="0.01" id="expense-amount" placeholder="e.g. 15000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Description</label>
                        <input type="text" id="expense-desc" placeholder="e.g. Facebook Ads campaign boost" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" onclick="closeRecordExpenseModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 text-xs font-bold text-white rounded hover:opacity-90">Debit & Log</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transfer Modal -->
        <div id="transfer-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-sm glass-panel text-xs">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
                    <h3 class="font-bold text-sm text-white">Transfer Cash Between Accounts</h3>
                    <button onclick="closeTransferModal()" type="button" class="text-slate-400 hover:text-white transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                
                <form onsubmit="handleTransfer(event)" class="space-y-4">
                    <div>
                        <label class="text-slate-400 block mb-1">Debit From Wallet</label>
                        <select id="transfer-from-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                            <option value="">&mdash; Debit Wallet &mdash;</option>
                            <?php foreach ($wallets as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Credit Into Wallet</label>
                        <select id="transfer-to-id" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
                            <option value="">&mdash; Credit Wallet &mdash;</option>
                            <?php foreach ($wallets as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?> (Rs. <?= number_format($w['balance'], 2) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Shift Amount (Rs.)</label>
                        <input type="number" step="0.01" id="transfer-amount" placeholder="e.g. 25000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" onclick="closeTransferModal()" class="px-4 py-2 bg-slate-905 border border-slate-800 text-slate-400 rounded hover:text-white">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90">Complete Shift</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    // Lookup map of all system users
    const systemUsersMap = <?= json_encode(empty($users) ? (object)[] : array_combine(array_column($users, 'id'), $users)) ?>;

    // Academy Official Bank Accounts Settings Management
    let currentAcademyBankAccounts = <?= json_encode(isset($settings['bankAccounts']) ? $settings['bankAccounts'] : []) ?>;

    function renderAcademyBankAccounts() {
        const tbody = document.getElementById('academy-banks-table-body');
        if (!tbody) return;
        tbody.innerHTML = '';
        currentAcademyBankAccounts.forEach((ba, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-900/30 transition';
            tr.innerHTML = `
                <td class="py-2.5 font-bold text-slate-200">${escapeHtml(ba.bankName)}</td>
                <td class="py-2.5 text-slate-400">${escapeHtml(ba.branch || '-')}</td>
                <td class="py-2.5 font-mono text-slate-300">${escapeHtml(ba.accountNumber)}</td>
                <td class="py-2.5 text-slate-400">${escapeHtml(ba.accountHolder || '-')}</td>
                <td class="py-2.5 text-right">
                    <button type="button" onclick="handleDeleteAcademyBankAccount(${idx})" class="text-rose-400 font-semibold hover:underline">Remove</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
        if (currentAcademyBankAccounts.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-slate-500">No academy bank accounts registered.</td></tr>`;
        }
    }

    function handleAddAcademyBankAccount() {
        const bankName = document.getElementById('new-bank-name').value.trim();
        const branch = document.getElementById('new-bank-branch').value.trim();
        const accountNumber = document.getElementById('new-bank-account').value.trim();
        const accountHolder = document.getElementById('new-bank-holder').value.trim();

        if (!bankName || !accountNumber) {
            showStatusAlert('Bank Name and Account Number are required.', 'error');
            return;
        }

        currentAcademyBankAccounts.push({ bankName, branch, accountNumber, accountHolder });
        
        // Clear inputs
        document.getElementById('new-bank-name').value = '';
        document.getElementById('new-bank-branch').value = '';
        document.getElementById('new-bank-account').value = '';
        document.getElementById('new-bank-holder').value = '';

        renderAcademyBankAccounts();
    }

    function handleDeleteAcademyBankAccount(idx) {
        if (!confirm('Are you sure you want to remove this bank account from settings?')) return;
        currentAcademyBankAccounts.splice(idx, 1);
        renderAcademyBankAccounts();
    }

    function handleSaveAcademyBankAccounts() {
        fetch('api.php?action=settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                bankAccounts: currentAcademyBankAccounts
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Error: ' + data.error, 'error');
            } else {
                showStatusAlert('Academy official bank accounts updated successfully!', 'success', () => { window.location.reload(); });
            }
        })
        .catch(err => {
            showStatusAlert('Connection error. Could not save settings.', 'error');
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

    // Call render once the DOM content is ready
    document.addEventListener("DOMContentLoaded", function() {
        renderAcademyBankAccounts();
    });

    // Tab switcher
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabBtns = document.querySelectorAll('.tab-btn');

    function switchTab(tabId) {
        sessionStorage.setItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>', tabId);
        tabPanes.forEach(p => p.classList.add('hidden'));
        tabBtns.forEach(b => {
            b.classList.remove('bg-emerald-600', 'text-slate-950', 'font-black');
            b.classList.add('text-slate-400');
        });

        const activePane = document.getElementById('tab-content-' + tabId);
        if (activePane) {
            activePane.classList.remove('hidden');
        }

        const activeBtn = document.getElementById('tab-btn-' + tabId);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-400');
            activeBtn.classList.add('bg-emerald-600', 'text-slate-950', 'font-black');
        }
    }

    // Default tab
    const defaultTab = sessionStorage.getItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>') || 'dashboard';
    switchTab(defaultTab);

    // Chart.js cash flows render
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartIncome = <?= json_encode($chartIncome) ?>;
    const chartExpense = <?= json_encode($chartExpense) ?>;

    const ctx = document.getElementById('cashFlowChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        label: 'Revenue / Inflows (LKR)',
                        data: chartIncome,
                        backgroundColor: 'rgba(16, 185, 129, 0.65)',
                        borderColor: 'rgb(16, 185, 129)',
                        borderWidth: 1.5
                    },
                    {
                        label: 'Debited Payouts / Outflows (LKR)',
                        data: chartExpense,
                        backgroundColor: 'rgba(239, 68, 68, 0.65)',
                        borderColor: 'rgb(239, 68, 68)',
                        borderWidth: 1.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#94a3b8' } }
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

    // Transactions filter & search
    const allTransactions = <?= json_encode(array_values($transactions)) ?>;
    let currentFilter = 'All';
    let currentSearch = '';

    function renderTransactions() {
        const tbody = document.getElementById('txn-table-body');
        tbody.innerHTML = '';

        const filtered = allTransactions.filter(t => {
            const matchesFilter = (currentFilter === 'All' || t.type === currentFilter);
            const matchesSearch = !currentSearch || 
                t.description.toLowerCase().includes(currentSearch.toLowerCase()) || 
                (t.referenceId && t.referenceId.toLowerCase().includes(currentSearch.toLowerCase())) ||
                t.id.toLowerCase().includes(currentSearch.toLowerCase());
            return matchesFilter && matchesSearch;
        });

        filtered.sort((a, b) => b.createdAt.localeCompare(a.createdAt));

        filtered.forEach(t => {
            let typeColor = 'text-slate-300';
            if (t.type === 'Income') typeColor = 'text-emerald-400 font-bold';
            else if (t.type === 'Expense') typeColor = 'text-rose-400';
            else if (t.type === 'Salary') typeColor = 'text-amber-500';
            else if (t.type === 'Transfer') typeColor = 'text-blue-400';

            const walletName = getWalletNameById(t.walletId);
            const dateStr = t.createdAt.substring(0, 10) + ' ' + t.createdAt.substring(11, 16);

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-900/50 transition';
            tr.innerHTML = `
                <td class="py-3 font-mono">${escapeHtml(dateStr)}</td>
                <td class="py-3 font-mono text-[10px] text-slate-500">${escapeHtml(t.id)}</td>
                <td class="py-3"><span class="${typeColor}">${escapeHtml(t.type)}</span></td>
                <td class="py-3 text-slate-300">${escapeHtml(walletName)}</td>
                <td class="py-3 text-slate-400">${escapeHtml(t.description)}</td>
                <td class="py-3 font-mono text-slate-500">${escapeHtml(t.referenceId || '-')}</td>
                <td class="py-3 text-right font-mono font-bold text-slate-200">Rs. ${Number(t.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
            `;
            tbody.appendChild(tr);
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-slate-500">No transaction logs detected matching query filters.</td></tr>`;
        }
    }

    const walletsList = <?= json_encode(array_values($wallets)) ?>;
    function getWalletNameById(wid) {
        const found = walletsList.find(w => w.id === wid);
        return found ? found.name : wid;
    }

    function filterTxns(type) {
        currentFilter = type;
        document.querySelectorAll('.txn-filter-btn').forEach(btn => {
            btn.classList.remove('bg-blue-600', 'text-white', 'font-bold');
            btn.classList.add('bg-slate-900', 'border-slate-800', 'text-slate-400');
        });
        const active = document.getElementById('filter-btn-' + type);
        if (active) {
            active.classList.remove('bg-slate-900', 'border-slate-800', 'text-slate-400');
            active.classList.add('bg-blue-600', 'text-white', 'font-bold');
        }
        renderTransactions();
    }

    function searchTransactions(val) {
        currentSearch = val;
        renderTransactions();
    }

    // Initialize ledger
    renderTransactions();

    // Wallets & Add Modal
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

    // Expense Modal
    function openRecordExpenseModal() {
        document.getElementById('expense-modal').classList.remove('hidden');
    }
    function closeRecordExpenseModal() {
        document.getElementById('expense-modal').classList.add('hidden');
    }
    function handleRecordExpense(e) {
        e.preventDefault();
        const walletId = document.getElementById('expense-wallet-id').value;
        const category = document.getElementById('expense-category').value;
        const amount = document.getElementById('expense-amount').value;
        const description = document.getElementById('expense-desc').value;

        fetch('api.php?action=expenses', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ walletId, category, amount, description })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Expense logged and balance debited successfully.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    // Transfer Modal
    function openTransferModal() {
        document.getElementById('transfer-modal').classList.remove('hidden');
    }
    function closeTransferModal() {
        document.getElementById('transfer-modal').classList.add('hidden');
    }
    function handleTransfer(e) {
        e.preventDefault();
        const fromWalletId = document.getElementById('transfer-from-id').value;
        const toWalletId = document.getElementById('transfer-to-id').value;
        const amount = document.getElementById('transfer-amount').value;

        fetch('api.php?action=transfers', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ fromWalletId, toWalletId, amount })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Funds shifted and balances updated.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    // Pay Lecturer Modal
    const salariesList = <?= json_encode(array_values($salaries)) ?>;
    function openPayLecturerModal(lecturerId, name, totalAmount) {
        document.getElementById('pay-salary-modal').classList.remove('hidden');
        document.getElementById('pay-lecturer-id').value = lecturerId;
        document.getElementById('pay-lecturer-desc').innerText = `Settle total pending commission due for ${name}: Rs. ${Number(totalAmount).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    }

    function closePayLecturerModal() {
        document.getElementById('pay-salary-modal').classList.add('hidden');
    }

    function handlePayLecturer(e) {
        e.preventDefault();
        const lecturerId = document.getElementById('pay-lecturer-id').value;
        const walletId   = document.getElementById('pay-wallet-id').value;

        // Collect all pending salary items for this lecturer
        const pendingItems = salariesList.filter(s => s.lecturerId === lecturerId && s.status === 'Pending');
        if (pendingItems.length === 0) { closePayLecturerModal(); return; }

        const lecturerName = pendingItems[0].lecturerName || '';
        const totalAmount  = pendingItems.reduce((sum, s) => sum + parseFloat(s.amount || 0), 0);
        const walletName   = (walletsList.find(w => w.id === walletId) || {}).name || '';

        let settledCount = 0;
        let hasError = false;

        const payPromises = pendingItems.map(item => {
            return fetch('api.php?action=salaries&id=' + item.id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ walletId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) { settledCount++; } else { hasError = true; }
            });
        });

        Promise.all(payPromises).then(() => {
            if (settledCount === 0) {
                showStatusAlert('No items could be settled. Please check wallet balance.', 'error', () => window.location.reload());
                return;
            }
            // Post ONE consolidated receipt for the entire batch
            const courseNote = pendingItems.map(s => s.courseTitle).filter((v, i, a) => a.indexOf(v) === i).join(', ');
            return fetch('api.php?action=expense-receipts', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    type:            'Salary',
                    paymentType:     'Lecturer Salary',
                    beneficiaryId:   lecturerId,
                    beneficiaryName: lecturerName,
                    amount:          totalAmount,
                    walletId:        walletId,
                    walletName:      walletName,
                    note:            `Lecturer Salary: ${lecturerName} — ${settledCount} record(s) settled (${courseNote})`
                })
            })
            .then(res => res.json())
            .then(() => {
                if (hasError) {
                    showStatusAlert(`Settled ${settledCount} of ${pendingItems.length} items. Receipt saved.`, 'error', () => window.location.reload());
                } else {
                    showStatusAlert('All pending lecturer salaries paid. Receipt auto-generated.', 'success', () => window.location.reload());
                }
            });
        });
    }

    // Pay Marketer Payout Modal
    const marketerPayoutsList = <?= json_encode(array_values($marketerPayouts)) ?>;
    function openPayMarketerModal(marketerId, name, totalAmount) {
        document.getElementById('pay-marketer-modal').classList.remove('hidden');
        document.getElementById('pay-marketer-id').value = marketerId;
        document.getElementById('pay-marketer-desc').innerText = `Settle total pending commission due for ${name}: Rs. ${Number(totalAmount).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    }

    function closePayMarketerModal() {
        document.getElementById('pay-marketer-modal').classList.add('hidden');
    }

    function handlePayMarketer(e) {
        e.preventDefault();
        const marketerId = document.getElementById('pay-marketer-id').value;
        const walletId   = document.getElementById('pay-marketer-wallet-id').value;

        // Collect all pending marketer payouts for this marketer
        const pendingItems = marketerPayoutsList.filter(p => p.marketerId === marketerId && p.status === 'Pending');
        if (pendingItems.length === 0) { closePayMarketerModal(); return; }

        const marketerName = pendingItems[0].marketerName || '';
        const totalAmount  = pendingItems.reduce((sum, p) => sum + parseFloat(p.amount || 0), 0);
        const walletName   = (walletsList.find(w => w.id === walletId) || {}).name || '';

        let settledCount = 0;
        let hasError = false;

        const payPromises = pendingItems.map(item => {
            return fetch('api.php?action=marketer-payouts&id=' + item.id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ walletId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) { settledCount++; } else { hasError = true; }
            });
        });

        Promise.all(payPromises).then(() => {
            if (settledCount === 0) {
                showStatusAlert('No items could be settled. Please check wallet balance.', 'error', () => window.location.reload());
                return;
            }
            // Post ONE consolidated receipt for the entire batch
            const courseNote = pendingItems.map(p => p.courseTitle).filter((v, i, a) => a.indexOf(v) === i).join(', ');
            return fetch('api.php?action=expense-receipts', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    type:            'Commission',
                    paymentType:     'Marketer Commission',
                    beneficiaryId:   marketerId,
                    beneficiaryName: marketerName,
                    amount:          totalAmount,
                    walletId:        walletId,
                    walletName:      walletName,
                    note:            `Marketer Commission: ${marketerName} — ${settledCount} record(s) settled (${courseNote})`
                })
            })
            .then(res => res.json())
            .then(() => {
                if (hasError) {
                    showStatusAlert(`Settled ${settledCount} of ${pendingItems.length} items. Receipt saved.`, 'error', () => window.location.reload());
                } else {
                    showStatusAlert('All pending marketer commissions paid. Receipt auto-generated.', 'success', () => window.location.reload());
                }
            });
        });
    }

    // Bank Slips verification
    function openSlipVerification(payment) {
        document.getElementById('verify-slip-modal').classList.remove('hidden');
        document.getElementById('audit-pay-id').value = payment.id;
        document.getElementById('audit-student-name').innerText = payment.studentName;
        document.getElementById('audit-amount').innerText = "Rs. " + Number(payment.amount).toLocaleString(undefined, {minimumFractionDigits: 2});
        document.getElementById('audit-course').innerText = payment.courseTitle;
        document.getElementById('audit-wallet-id').value = "";
        document.getElementById('audit-txn-id').value = "";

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
        
        if (payment.slipUrl) {
            previewImg.src = payment.slipUrl;
            previewImg.classList.remove('hidden');
            linkBtn.href = payment.slipUrl;
            linkBtn.classList.remove('hidden');
        } else {
            previewImg.src = "";
            previewImg.classList.add('hidden');
            linkBtn.href = "#";
            linkBtn.classList.add('hidden');
        }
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
                showStatusAlert('Payment slip successfully audited, assets allocated, and student active.', 'success', () => {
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

    function openSettleWithdrawalModal(id, name, amount) {
        document.getElementById('settle-withdrawal-modal').classList.remove('hidden');
        document.getElementById('settle-wreq-id').value = id;
        document.getElementById('settle-wreq-desc').innerText = "Select the disbursing bank account/wallet to pay Rs. " + Number(amount).toLocaleString(undefined, {minimumFractionDigits: 2}) + " to " + name + ".";
        document.getElementById('settle-wreq-wallet-id').value = "";
    }

    function closeSettleWithdrawalModal() {
        document.getElementById('settle-withdrawal-modal').classList.add('hidden');
    }

    function handleSettleWithdrawalSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('settle-wreq-id').value;
        const walletId = document.getElementById('settle-wreq-wallet-id').value;

        fetch('api.php?action=withdrawal-requests&id=' + id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Approved', walletId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Settlement failed: ' + data.error, 'error');
            } else {
                showStatusAlert('Withdrawal request settled successfully!', 'success', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('An error occurred during settlement request.', 'error');
        });
    }

    function handleRejectWithdrawal(id) {
        if (!confirm('Are you sure you want to reject this payout withdrawal request?')) {
            return;
        }

        fetch('api.php?action=withdrawal-requests&id=' + id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Rejected' })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showStatusAlert('Rejection failed: ' + data.error, 'error');
            } else {
                showStatusAlert('Withdrawal request rejected.', 'reject', () => {
                    window.location.reload();
                });
            }
        })
        .catch(err => {
            console.error(err);
            showStatusAlert('An error occurred during rejection request.', 'error');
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

    // ─── Bank Details Unlock / Re-lock (Accountant Manager) ───────────────────
    function unlockBankDetails(userId, userName) {
        if (!confirm(`Unlock bank details for ${userName}?\n\nThis will allow them to update their disbursement bank account. They can re-edit and save it once. It will auto-lock again after saving.`)) return;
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

    // User Console handlers for Accountant Manager
    function editUserAccount(u) {
        document.getElementById('user-form-header').innerText = "Bank Details: " + u.fullName;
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

        const bankSect = document.getElementById('finance-marketer-bank-section');
        if (bankSect) bankSect.classList.remove('hidden');
        document.getElementById('user-bankname').value = u.bankName || "";
        document.getElementById('user-bankbranch').value = u.bankBranch || "";
        document.getElementById('user-bankaccountnumber').value = u.bankAccountNumber || "";
        document.getElementById('user-bankaccountholder').value = u.bankAccountHolder || "";

        // Toggle visibility
        document.getElementById('user-form-placeholder-msg').classList.add('hidden');
        document.getElementById('user-form-element').classList.remove('hidden');
        document.getElementById('user-cancel-edit-btn').classList.remove('hidden');
        document.getElementById('user-submit-btn').innerText = "Save Bank Details";
    }

    function cancelUserEditing() {
        document.getElementById('user-form-header').innerText = "Disbursement Bank Details";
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

        // Toggle visibility
        document.getElementById('user-form-placeholder-msg').classList.remove('hidden');
        document.getElementById('user-form-element').classList.add('hidden');
        document.getElementById('user-cancel-edit-btn').classList.add('hidden');
        document.getElementById('user-submit-btn').innerText = "Save Bank Details";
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

    if (document.getElementById('user-role')) {
        document.getElementById('user-role').addEventListener('change', function() {
            const bankSect = document.getElementById('finance-marketer-bank-section');
            if (this.value === 'Marketers' || this.value === 'Lecturer') {
                if (bankSect) bankSect.classList.remove('hidden');
            } else {
                if (bankSect) bankSect.classList.add('hidden');
            }
        });
    }

    // ─────────────────────────────────────────────
    //  Receipt Voucher Modal Functions
    // ─────────────────────────────────────────────
    let _currentVoucherData = null;

    function openReceiptVoucher(receipt) {
        _currentVoucherData = receipt;
        document.getElementById('receipt-voucher-modal').classList.remove('hidden');

        // Populate fields
        document.getElementById('voucher-id').innerText = receipt.id || '-';
        document.getElementById('voucher-date').innerText = receipt.createdAt ? receipt.createdAt.substring(0, 19).replace('T', ' ') : '-';
        document.getElementById('voucher-beneficiary').innerText = receipt.beneficiaryName || '-';
        document.getElementById('voucher-payment-type').innerText = receipt.paymentType || receipt.type || '-';
        document.getElementById('voucher-wallet').innerText = receipt.walletName || '-';
        document.getElementById('voucher-settled-by').innerText = receipt.settledBy || '-';
        document.getElementById('voucher-amount').innerText = 'Rs. ' + Number(receipt.amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2 });
        document.getElementById('voucher-note').innerText = receipt.note || '-';

        // Update titles to remove "Voucher"
        const titleEl = document.getElementById('voucher-modal-title');
        const subtitleEl = document.getElementById('voucher-modal-subtitle');
        if (titleEl) {
            titleEl.innerText = receipt.type === 'Salary' ? 'Salary Receipt' : 'Commission Receipt';
        }
        if (subtitleEl) {
            subtitleEl.innerText = receipt.type === 'Salary' ? 'Official Salary Receipt' : 'Official Commission Receipt';
        }

        // Type badge styling
        const badge = document.getElementById('voucher-type-badge');
        badge.innerText = receipt.type === 'Salary' ? 'Salary' : 'Commission';
        if (receipt.type === 'Salary') {
            badge.style.cssText = 'background:#1e3a5f;color:#60a5fa;border:1px solid #2563eb55;padding:3px 10px;border-radius:999px;font-size:10px;font-family:monospace;text-transform:uppercase;letter-spacing:.08em;';
        } else {
            badge.style.cssText = 'background:#2e1065;color:#c4b5fd;border:1px solid #7c3aed55;padding:3px 10px;border-radius:999px;font-size:10px;font-family:monospace;text-transform:uppercase;letter-spacing:.08em;';
        }

        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function closeReceiptVoucher() {
        document.getElementById('receipt-voucher-modal').classList.add('hidden');
    }

    function printVoucher() {
        const r = _currentVoucherData;
        if (!r) return;

        const academyName = <?= json_encode(isset($settings['academyName']) ? $settings['academyName'] : 'Academy ERP') ?>;
        const academyLogo = <?= json_encode(isset($settings['academyLogo']) ? $settings['academyLogo'] : '') ?>;

        const isSalary   = r.type === 'Salary';
        const typeColor  = isSalary ? '#2563eb' : '#7c3aed';
        const typeBg     = isSalary ? '#eff6ff' : '#f5f3ff';
        const typeBorder = isSalary ? '#bfdbfe' : '#ddd6fe';
        const dateStr    = r.createdAt ? r.createdAt.substring(0, 19).replace('T', ' ') : '-';
        const amountFmt  = 'Rs. ' + Number(r.amount || 0).toLocaleString('en-LK', { minimumFractionDigits: 2 });

        const logoHtml = academyLogo
            ? `<img src="${academyLogo}" alt="Logo" style="width:52px;height:52px;object-fit:contain;border:1px solid #e2e8f0;border-radius:8px;margin-right:14px;" />`
            : `<div style="width:48px;height:48px;border-radius:8px;background:#f1f5f9;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;margin-right:14px;font-size:20px;">🏫</div>`;

        const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>${isSalary ? 'Salary Receipt' : 'Commission Receipt'} – ${r.id || ''}</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff; color: #1e293b; padding: 40px; }
    .voucher { max-width: 620px; margin: 0 auto; border: 1.5px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.08); }

    /* Header */
    .v-header { background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; padding: 22px 28px; display: flex; align-items: center; justify-content: space-between; }
    .v-academy { display: flex; align-items: center; }
    .v-academy-name { font-size: 17px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .v-academy-sub  { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: .1em; font-family: monospace; margin-top:2px; }
    .v-type-badge { padding: 4px 14px; border-radius: 999px; font-size: 10px; font-family: monospace; text-transform: uppercase; letter-spacing: .08em; font-weight: 700; background: ${typeBg}; color: ${typeColor}; border: 1px solid ${typeBorder}; }

    /* Title bar */
    .v-title-bar { background: #0f172a; padding: 12px 28px; }
    .v-title-bar h1 { color: #fff; font-size: 13px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .v-title-bar p  { color: #94a3b8; font-size: 10px; font-family: monospace; margin-top: 2px; }

    /* Body */
    .v-body { padding: 24px 28px; }

    /* Detail grid */
    .v-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 28px; margin-bottom: 22px; }
    .v-field label { display: block; font-size: 9px; font-family: monospace; text-transform: uppercase; letter-spacing: .1em; color: #94a3b8; margin-bottom: 3px; }
    .v-field span  { font-size: 12px; color: #1e293b; font-weight: 600; }
    .v-field.receipt-id span { font-family: monospace; font-size: 10px; color: #2563eb; word-break: break-all; }

    /* Amount block */
    .v-amount { background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 10px; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
    .v-amount-label { font-size: 10px; font-family: monospace; text-transform: uppercase; letter-spacing: .1em; color: #4ade80; }
    .v-amount-value { font-size: 28px; font-weight: 900; color: #15803d; font-family: monospace; margin-top: 2px; }
    .v-check { width: 44px; height: 44px; border-radius: 50%; background: #dcfce7; border: 1.5px solid #86efac; display: flex; align-items: center; justify-content: center; font-size: 22px; }

    /* Note */
    .v-note label { font-size: 9px; font-family: monospace; text-transform: uppercase; letter-spacing: .1em; color: #94a3b8; display: block; margin-bottom: 4px; }
    .v-note p { font-size: 11px; color: #475569; font-style: italic; border-left: 3px solid #e2e8f0; padding-left: 10px; }

    /* Footer */
    .v-footer { margin-top: 22px; padding-top: 16px; border-top: 1.5px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .v-footer-left { font-size: 9px; color: #94a3b8; font-family: monospace; }
    .v-stamp { padding: 3px 10px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 4px; font-size: 9px; font-family: monospace; text-transform: uppercase; letter-spacing: .08em; color: #15803d; font-weight: 700; }

    @media print {
      body { padding: 20px; }
      .voucher { box-shadow: none; border: 1.5px solid #e2e8f0; }
    }
  </style>
</head>
<body>
  <div class="voucher">
    <!-- Header -->
    <div class="v-header">
      <div class="v-academy">
        ${logoHtml}
        <div>
          <div class="v-academy-name">${academyName}</div>
          <div class="v-academy-sub">Official ${isSalary ? 'Salary Receipt' : 'Commission Receipt'}</div>
        </div>
      </div>
      <span class="v-type-badge">${r.type || 'Payment'}</span>
    </div>

    <!-- Title bar -->
    <div class="v-title-bar">
      <h1>${isSalary ? 'Salary Receipt' : 'Commission Receipt'}</h1>
      <p>Auto-generated receipt upon settlement · ERP Accounting Suite</p>
    </div>

    <!-- Body -->
    <div class="v-body">
      <div class="v-grid">
        <div class="v-field receipt-id">
          <label>Receipt ID</label>
          <span>${r.id || '-'}</span>
        </div>
        <div class="v-field">
          <label>Date Issued</label>
          <span>${dateStr}</span>
        </div>
        <div class="v-field">
          <label>Beneficiary</label>
          <span style="font-size:14px;font-weight:800;color:#0f172a;">${r.beneficiaryName || '-'}</span>
        </div>
        <div class="v-field">
          <label>Payment Type</label>
          <span>${r.paymentType || r.type || '-'}</span>
        </div>
        <div class="v-field">
          <label>Source Wallet</label>
          <span>${r.walletName || '-'}</span>
        </div>
        <div class="v-field">
          <label>Settled By</label>
          <span>${r.settledBy || '-'}</span>
        </div>
      </div>

      <!-- Amount -->
      <div class="v-amount">
        <div>
          <div class="v-amount-label">Total Disbursed</div>
          <div class="v-amount-value">${amountFmt}</div>
        </div>
        <div class="v-check">✔</div>
      </div>

      <!-- Remarks -->
      <div class="v-note">
        <label>Remarks</label>
        <p>${r.note || '-'}</p>
      </div>

      <!-- Footer -->
      <div class="v-footer">
        <div class="v-footer-left">Generated by ${academyName} · ERP Suite · ${new Date().toLocaleDateString()}</div>
        <span class="v-stamp">✔ Verified &amp; Settled</span>
      </div>
    </div>
  </div>

  <script>
    window.onload = function() { window.focus(); window.print(); };
  <\/script>
</body>
</html>`;

        const pw = window.open('', '_blank', 'width=720,height=900,scrollbars=yes');
        if (!pw) { alert('Please allow popups for this site to print receipts.'); return; }
        pw.document.open();
        pw.document.write(html);
        pw.document.close();
    }

    // ─────────────────────────────────────────────
    //  Receipts Ledger Filter
    // ─────────────────────────────────────────────
    function filterReceipts() {
        const searchVal = (document.getElementById('receipt-search')?.value || '').toLowerCase();
        const typeVal   = (document.getElementById('receipt-type-filter')?.value || '').toLowerCase();
        document.querySelectorAll('.receipt-row').forEach(row => {
            const name = (row.dataset.name || '').toLowerCase();
            const type = (row.dataset.type || '').toLowerCase();
            const matchName = !searchVal || name.includes(searchVal);
            const matchType = !typeVal   || type === typeVal;
            row.style.display = (matchName && matchType) ? '' : 'none';
        });
    }

</script>

