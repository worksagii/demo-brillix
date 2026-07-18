<?php
/**
 * views/marketing.php - Marketers Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

// Filter data for current marketer
$myStudents = array_filter($users, function($u) use ($currentUser) {
    return isset($u['role']) && $u['role'] === 'Student' && isset($u['registeredById']) && $u['registeredById'] === $currentUser['id'];
});

$marketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];
$myPayouts = array_filter($marketerPayouts, function($p) use ($currentUser) {
    return $p['marketerId'] === $currentUser['id'];
});

// Financial summary calculations
$totalIncome = 0; // Sum of earned commission payouts (Paid + Pending) for this marketer
foreach ($myPayouts as $p) {
    $totalIncome += (float)$p['amount'];
}


$totalPayout = 0;
$pendingPayment = 0;
foreach ($myPayouts as $p) {
    if ($p['status'] === 'Paid') {
        $totalPayout += (float)$p['amount'];
    } elseif ($p['status'] === 'Pending') {
        $pendingPayment += (float)$p['amount'];
    }
}

// Split student list
$pendingStudents = [];
$approvedStudents = [];
foreach ($myStudents as $s) {
    $paymentStatus = 'Pending';
    foreach ($payments as $pay) {
        if ($pay['studentId'] === $s['id']) {
            $paymentStatus = $pay['status'];
            break;
        }
    }
    if ($paymentStatus === 'Approved') {
        $approvedStudents[] = $s;
    } else {
        $s['paymentStatus'] = $paymentStatus;
        $pendingStudents[] = $s;
    }
}

// Collect student registration timestamps for analytics
$studentRegDates = [];
foreach ($myStudents as $s) {
    $studentRegDates[] = $s['createdAt'] ?? date('c');
}

?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100 font-sans">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8 min-w-0">
            <span class="text-xs tracking-widest text-[#10b981] font-mono block mb-1">MARKETING ECOSYSTEM</span>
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
                <span>Dashboard</span>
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
                onclick="switchTab('pending-students')"
                id="tab-btn-pending-students"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="clock" class="w-4.5 h-4.5"></i>
                <span>Pending Students</span>
            </button>

            <button 
                onclick="switchTab('approved-students')"
                id="tab-btn-approved-students"
                class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
            >
                <i data-lucide="check-circle" class="w-4.5 h-4.5"></i>
                <span>Approved Students</span>
            </button>
        </nav>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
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

        <!-- Tab: Dashboard -->
        <div id="tab-content-dashboard" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Marketer Dashboard</h1>
                <p class="text-slate-400 text-sm mt-1 font-sans">Track your student registrations, campaign conversions, and pending affiliate payout balances.</p>
            </div>

            <!-- Financial Metrics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Card 1 (Total Income) -->
                <div onclick="openWithdrawalRequestModal()" class="p-6 rounded-xl border border-slate-800 hover:border-blue-500/50 bg-gradient-to-br from-blue-950/50 to-slate-950/60 glass-panel cursor-pointer transform hover:scale-[1.02] transition-all duration-200 relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:scale-110 transition duration-300">
                        <i data-lucide="trending-up" class="w-24 h-24 text-white"></i>
                    </div>
                    <div class="flex items-center justify-between mb-3 text-slate-400">
                        <span class="text-xs font-mono font-bold uppercase tracking-wider">Total Income</span>
                        <div class="p-1.5 bg-blue-500/10 text-blue-400 rounded-lg">
                            <i data-lucide="arrow-up-right" class="w-4.5 h-4.5"></i>
                        </div>
                    </div>
                    <h2 class="text-2xl font-black font-sans text-white">Rs. <?= number_format($userTotalIncome, 2) ?></h2>
                    <p class="text-[10px] text-blue-400 mt-2 font-mono flex items-center gap-1 group-hover:text-blue-300 transition-colors">
                        <i data-lucide="wallet" class="w-3 h-3"></i>
                        <span>Click to Request Withdrawal</span>
                    </p>
                </div>

                <!-- Card 2 (Total Withdrawal) -->
                <div onclick="openWithdrawalHistoryModal()" class="p-6 rounded-xl border border-slate-800 hover:border-emerald-500/50 bg-gradient-to-br from-emerald-950/50 to-slate-950/60 glass-panel cursor-pointer transform hover:scale-[1.02] transition-all duration-200 relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:scale-110 transition duration-300">
                        <i data-lucide="wallet" class="w-24 h-24 text-white"></i>
                    </div>
                    <div class="flex items-center justify-between mb-3 text-slate-400">
                        <span class="text-xs font-mono font-bold uppercase tracking-wider">Total Withdrawal</span>
                        <div class="p-1.5 bg-emerald-500/10 text-[#10b981] rounded-lg">
                            <i data-lucide="history" class="w-4.5 h-4.5"></i>
                        </div>
                    </div>
                    <h2 class="text-2xl font-black font-sans text-white">Rs. <?= number_format($userTotalWithdrawal, 2) ?></h2>
                    <p class="text-[10px] text-emerald-400 mt-2 font-mono flex items-center gap-1 group-hover:text-emerald-300 transition-colors">
                        <i data-lucide="list" class="w-3 h-3"></i>
                        <span>Click to View History</span>
                    </p>
                </div>

                <!-- Card 3 (Pending Balance) -->
                <div class="p-6 rounded-xl border border-slate-800 bg-gradient-to-br from-amber-950/40 to-slate-950/50 glass-panel relative overflow-hidden group">
                    <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:scale-110 transition duration-300">
                        <i data-lucide="clock" class="w-24 h-24 text-white"></i>
                    </div>
                    <div class="flex items-center justify-between mb-3 text-slate-400">
                        <span class="text-xs font-mono font-bold uppercase tracking-wider">Available Balance</span>
                        <div class="p-1.5 bg-amber-500/10 text-amber-400 rounded-lg">
                            <i data-lucide="clock" class="w-4.5 h-4.5"></i>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-2xl font-black font-sans text-white">Rs. <?= number_format($userAvailableBalance, 2) ?></h2>
                        <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Super Admin'): ?>
                            <button onclick="openSilentEditUserWalletModal(<?= htmlspecialchars(json_encode($currentUser)) ?>)" class="text-slate-400 hover:text-blue-400 cursor-pointer flex items-center" title="Silent Edit User Wallet">
                                <i data-lucide="edit-3" class="w-4.5 h-4.5"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($currentUser['walletBlocked']) && $currentUser['walletBlocked']): ?>
                        <p class="text-[10px] text-rose-450 mt-2 font-mono flex items-center gap-1 font-bold">
                            <i data-lucide="lock" class="w-3 h-3"></i> Wallet Frozen / Controlled
                        </p>
                    <?php else: ?>
                        <p class="text-[10px] text-slate-500 mt-2 font-mono">• Ready for withdrawal request</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Performance Analytics Card -->
            <div class="bg-slate-950 p-6 rounded-xl border border-slate-850 glass-panel">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h3 class="text-sm font-bold text-white uppercase tracking-wider font-mono">Performance Analytics</h3>
                        <p class="text-slate-400 text-xs mt-0.5">Visual weekly & monthly registration metrics</p>
                    </div>
                    <div class="flex items-center bg-slate-900 border border-slate-800 rounded-lg p-1">
                        <button 
                            onclick="toggleChart('weekly')" 
                            id="chart-btn-weekly" 
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition duration-200 bg-blue-600 text-white"
                        >
                            Weekly
                        </button>
                        <button 
                            onclick="toggleChart('monthly')" 
                            id="chart-btn-monthly" 
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition duration-200 text-slate-400 hover:text-white"
                        >
                            Monthly
                        </button>
                    </div>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="analyticsChart"></canvas>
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
                        <label class="text-slate-400 block mb-1">Country Region</label>
                        <input type="text" id="mkt-reg-country" value="Sri Lanka" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Select Service</label>
                        <select id="mkt-reg-course" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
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
                        <label class="text-slate-400 block mb-1">Select Bank Account Paid To</label>
                        <select id="mkt-reg-bank" class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required>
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

        <!-- Tab: Pending Students -->
        <div id="tab-content-pending-students" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Pending Student Payments</h1>
                <p class="text-slate-400 text-sm mt-1">Students you registered whose course fee payment slips are awaiting review and verification by Accountant Managers.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Pending Slips Ledger</h3>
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
                            <?php foreach ($pendingStudents as $s): 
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
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($s['fullName']) ?></span>
                                        <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($s['email']) ?></span>
                                    </td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars(isset($s['username']) ? $s['username'] : '-') ?></td>
                                    <td class="py-3 text-slate-400"><?= htmlspecialchars(isset($s['phone']) ? $s['phone'] : '-') ?></td>
                                    <td class="py-3 text-slate-350 leading-relaxed"><?= $studentOfferingsStr ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono <?= ($s['paymentStatus'] ?? 'Pending') === 'Rejected' ? 'bg-rose-500/15 text-rose-400 border border-rose-500/20' : 'bg-amber-500/15 text-amber-400 border border-amber-500/20' ?>">
                                            <?= htmlspecialchars($s['paymentStatus'] ?? 'Pending') ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button onclick="openAddOfferingModal('<?= $s['id'] ?>', '<?= htmlspecialchars($s['fullName']) ?>', '<?= htmlspecialchars($s['username'] ?? '') ?>')" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-white rounded text-[10px] font-semibold tracking-wide inline-flex items-center gap-1 shadow-sm">
                                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Add Offering
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($pendingStudents)): ?>
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">No pending student payouts found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Approved Students -->
        <div id="tab-content-approved-students" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Approved Student Accounts</h1>
                <p class="text-slate-400 text-sm mt-1 font-sans">Students you registered whose fee payments have been approved and reconciled. These students now have active access to courses.</p>
            </div>

            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <h3 class="font-bold text-sm mb-4 text-white">Approved Ledger</h3>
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
                            <?php foreach ($approvedStudents as $s): 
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
                            ?>
                                <tr class="hover:bg-slate-900/50 transition">
                                    <td class="py-3">
                                        <span class="font-bold text-slate-200 block"><?= htmlspecialchars($s['fullName']) ?></span>
                                        <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($s['email']) ?></span>
                                    </td>
                                    <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars(isset($s['username']) ? $s['username'] : '-') ?></td>
                                    <td class="py-3 text-slate-400"><?= htmlspecialchars(isset($s['phone']) ? $s['phone'] : '-') ?></td>
                                    <td class="py-3 text-slate-350 leading-relaxed"><?= $studentOfferingsStr ?></td>
                                    <td class="py-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-[#10b981]/15 text-[#10b981] border border-[#10b981]/20">
                                            Approved
                                        </span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button onclick="openAddOfferingModal('<?= $s['id'] ?>', '<?= htmlspecialchars($s['fullName']) ?>', '<?= htmlspecialchars($s['username'] ?? '') ?>')" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-500 text-white rounded text-[10px] font-semibold tracking-wide inline-flex items-center gap-1 shadow-sm">
                                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i> Add Offering
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($approvedStudents)): ?>
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">No approved student accounts registered yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90 transition font-sans">Submit Purchase</button>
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
        
        if (tabId === 'dashboard') {
            setTimeout(() => {
                renderChart(currentChartType);
            }, 100);
        }
    }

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

    // Document Ready Initializers
    document.addEventListener('DOMContentLoaded', () => {
        const savedTab = sessionStorage.getItem('active_tab_<?= strtolower(str_replace(' ', '_', $activeRole)) ?>') || 'dashboard';
        switchTab(savedTab);
        generateStudentKey();
        populateStudentUsername();
        renderChart('weekly');
    });

    // File Slip upload routine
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

    // Submit new student onboarding payload
    function handleStudentRegistration(e) {
        e.preventDefault();
        const fullName = document.getElementById('mkt-reg-name').value;
        const username = document.getElementById('mkt-reg-username').value;
        const phone = document.getElementById('mkt-reg-phone').value;
        const nic = document.getElementById('mkt-reg-nic').value;
        const email = document.getElementById('mkt-reg-email').value;
        const password = document.getElementById('mkt-reg-password') ? document.getElementById('mkt-reg-password').value : '';
        const country = document.getElementById('mkt-reg-country').value;
        const courseId = document.getElementById('mkt-reg-course').value;
        const addedBy = document.getElementById('mkt-reg-addedby').value;
        const slipUrl = document.getElementById('mkt-reg-slip-url').value;
        const bankName = document.getElementById('mkt-reg-bank') ? document.getElementById('mkt-reg-bank').value : '';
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
            body: JSON.stringify({ fullName, username, phone, nic, email, password, country, courseId, addedBy, slipUrl, role, status, bankName, paymentType, dueDate })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                errAlert.innerText = data.error;
                errAlert.classList.remove('hidden');
                showStatusAlert(data.error, 'error');
            } else {
                showStatusAlert("Student account successfully deployed. Payment pending verification.", "success", () => {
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

    // Chart.js Rendering Logic
    const regDates = <?= json_encode($studentRegDates) ?>;
    let chartInstance = null;
    let currentChartType = 'weekly';

    function toggleChart(type) {
        currentChartType = type;
        const weeklyBtn = document.getElementById('chart-btn-weekly');
        const monthlyBtn = document.getElementById('chart-btn-monthly');

        if (type === 'weekly') {
            weeklyBtn.classList.add('bg-blue-600', 'text-white');
            weeklyBtn.classList.remove('text-slate-400');
            monthlyBtn.classList.remove('bg-blue-600', 'text-white');
            monthlyBtn.classList.add('text-slate-400');
        } else {
            monthlyBtn.classList.add('bg-blue-600', 'text-white');
            monthlyBtn.classList.remove('text-slate-400');
            weeklyBtn.classList.remove('bg-blue-600', 'text-white');
            weeklyBtn.classList.add('text-slate-400');
        }

        renderChart(type);
    }

    function getWeeklyData(dates) {
        const counts = {};
        const labels = [];
        const now = new Date();
        
        for (let i = 6; i >= 0; i--) {
            const d = new Date();
            d.setDate(now.getDate() - i);
            const label = d.toLocaleDateString('en-US', { weekday: 'short', month: 'numeric', day: 'numeric' });
            labels.push(label);
            const key = d.toDateString();
            counts[key] = 0;
        }
        
        dates.forEach(dateStr => {
            const d = new Date(dateStr);
            const key = d.toDateString();
            if (counts[key] !== undefined) {
                counts[key]++;
            }
        });
        
        return {
            labels: labels,
            data: Object.values(counts)
        };
    }

    function getMonthlyData(dates) {
        const counts = {};
        const labels = [];
        const now = new Date();
        
        for (let i = 5; i >= 0; i--) {
            const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
            const label = d.toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
            labels.push(label);
            const key = d.getFullYear() + '-' + d.getMonth();
            counts[key] = 0;
        }
        
        dates.forEach(dateStr => {
            const d = new Date(dateStr);
            const key = d.getFullYear() + '-' + d.getMonth();
            if (counts[key] !== undefined) {
                counts[key]++;
            }
        });
        
        return {
            labels: labels,
            data: Object.values(counts)
        };
    }

    function renderChart(viewType) {
        const canvas = document.getElementById('analyticsChart');
        if (!canvas) return;
        
        const chartData = viewType === 'weekly' ? getWeeklyData(regDates) : getMonthlyData(regDates);
        const ctx = canvas.getContext('2d');
        
        if (chartInstance) {
            chartInstance.destroy();
        }
        
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(59, 130, 246, 0.4)');
        gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');
        
        chartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: 'Student Registrations',
                    data: chartData.data,
                    borderColor: '#3b82f6',
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#0f172a',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 10
                            },
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    }
</script>
