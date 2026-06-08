<?php
/**
 * views/finance.php - Finance Team Dashboard template
 */

$allowedFeatures = isset($settings['roleFeatures']['Finance Team']) ? $settings['roleFeatures']['Finance Team'] : ["revenues", "slips", "commissions"];

// Summarize totals
$totalRevenue = 0;
$totalPayoutsPaid = 0;
$totalPayoutsPending = 0;
$awaitingSlipsCount = 0;

foreach ($payments as $p) {
    if ($p['status'] === 'Approved') {
        $totalRevenue += $p['amount'];
    } elseif ($p['status'] === 'Pending') {
        $awaitingSlipsCount++;
    }
}

foreach ($withdrawals as $w) {
    if ($w['status'] === 'Approved') {
        $totalPayoutsPaid += $w['amount'];
    } elseif ($w['status'] === 'Pending') {
        $totalPayoutsPending += $w['amount'];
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
?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8">
            <span class="text-xs tracking-widest text-[#3b82f6] font-mono block mb-1">FINANCE PORTAL</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none font-sans text-sm font-medium shrink-0">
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

            <?php if (in_array("commissions", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('commissions')"
                    id="tab-btn-commissions"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="wallet" class="w-4.5 h-4.5"></i>
                    <span>Payouts & Commissions</span>
                </button>
            <?php endif; ?>
        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Finance Account: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Tab: Revenues -->
        <div id="tab-content-revenues" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Institutional Revenue Summary</h1>
                <p class="text-slate-400 text-sm mt-1">Real-time summaries of certified payment flows, bank transfers, and payouts.</p>
            </div>

            <!-- Stats grid -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-6">
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL REVENUE (LKR)</span>
                        <span class="text-2xl font-black text-white mt-1 block font-mono">Rs. <?= number_format($totalRevenue) ?></span>
                    </div>
                    <i data-lucide="banknote" class="w-8 h-8 text-emerald-500"></i>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">AWAITING VERIFY</span>
                        <span class="text-2xl font-black text-amber-500 mt-1 block font-mono"><?= $awaitingSlipsCount ?> Slips</span>
                    </div>
                    <i data-lucide="clock" class="w-8 h-8 text-amber-500"></i>
                </div>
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
        <div id="tab-content-slips" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Bank Slips Verification Desk</h1>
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

                        <!-- Image display -->
                        <div>
                            <span class="text-slate-500 block font-mono text-[9px] mb-1">RECEIPT FILE SLIP</span>
                            <div class="p-2 bg-slate-900 rounded border border-slate-800 text-center">
                                <p id="audit-slip-text" class="text-blue-400 underline font-mono cursor-pointer mb-2"></p>
                                <div class="bg-black/50 aspect-video rounded overflow-hidden flex items-center justify-center border border-slate-850">
                                    <i data-lucide="image" class="w-10 h-10 text-slate-600 animate-pulse"></i>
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

        <!-- Tab: Payouts/Commissions -->
        <div id="tab-content-commissions" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Affiliate Payouts & Commission Claims</h1>
                <p class="text-slate-400 text-sm mt-1">Audit marketer payout claims and verify settlement payments.</p>
            </div>

            <!-- Payout request ledger -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Payout claims processing -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Pending Payouts Claims</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Marketer</th>
                                    <th class="py-2.5">Value</th>
                                    <th class="py-2.5">Bank Information Details</th>
                                    <th class="py-2.5 text-right">Audit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $pendingWithdrawals = array_filter($withdrawals, function($w) { return $w['status'] === 'Pending'; });
                                foreach ($pendingWithdrawals as $w): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3">
                                            <span class="font-bold text-slate-200 block"><?= htmlspecialchars($w['userName']) ?></span>
                                            <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($w['userEmail']) ?></span>
                                        </td>
                                        <td class="py-3 font-mono font-bold text-emerald-400">Rs. <?= number_format($w['amount']) ?></td>
                                        <td class="py-3">
                                            <span class="font-bold text-slate-300 block"><?= htmlspecialchars($w['bankName']) ?></span>
                                            <span class="text-[10px] text-slate-500 font-mono block">AcNo: <?= htmlspecialchars($w['accountNumber']) ?> &bull; Holder: <?= htmlspecialchars($w['accountHolder']) ?></span>
                                        </td>
                                        <td class="py-3 text-right">
                                            <div class="flex gap-2 justify-end">
                                                <button 
                                                    onclick="handleRejectWithdrawal('<?= $w['id'] ?>')"
                                                    class="px-2.5 py-1 bg-rose-500/10 text-rose-400 border border-rose-500/20 rounded hover:bg-rose-500 hover:text-white"
                                                >
                                                    Deny
                                                </button>
                                                <button 
                                                    onclick="handleApproveWithdrawal('<?= $w['id'] ?>')"
                                                    class="px-2.5 py-1 bg-emerald-600 text-slate-950 font-bold rounded hover:opacity-90"
                                                >
                                                    Settle
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($pendingWithdrawals)): ?>
                                    <tr><td colspan="4" class="py-4 text-center text-slate-500">All marketer cashout claims are settled.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Commissions listing -->
                <div class="lg:col-span-1 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                    <h3 class="font-bold text-sm mb-4 text-white">Matured Commissions Ledger</h3>
                    <div class="space-y-3 overflow-y-auto max-h-96">
                        <?php foreach ($commissions as $c): ?>
                            <div class="p-3 bg-slate-900 rounded border border-slate-800 text-xs flex justify-between items-center">
                                <div>
                                    <span class="font-bold text-slate-200 block"><?= htmlspecialchars($c['userName']) ?> (<?= htmlspecialchars($c['userRole']) ?>)</span>
                                    <span class="text-[10px] text-slate-500 font-mono block">Accrued <?= substr($c['createdAt'], 0, 10) ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="block font-bold text-emerald-400 font-mono">Rs. <?= number_format($c['amount']) ?></span>
                                    <span class="text-[9px] uppercase font-mono text-slate-500"><?= $c['status'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // Tab switcher
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabBtns = document.querySelectorAll('.tab-btn');

    function switchTab(tabId) {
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
    }

    // Default tab
    const defaultTab = "<?= $allowedFeatures[0] ?>";
    switchTab(defaultTab);

    // Chart.js Monthly Cash Flow Render
    const labels = <?= json_encode($chartLabels) ?>;
    const values = <?= json_encode($chartValues) ?>;
    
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

    // Slips audits
    function openSlipVerification(payment) {
        document.getElementById('verify-slip-modal').classList.remove('hidden');
        document.getElementById('audit-pay-id').value = payment.id;
        document.getElementById('audit-student-name').innerText = payment.studentName;
        document.getElementById('audit-amount').innerText = "Rs. " + Number(payment.amount).toLocaleString();
        document.getElementById('audit-course').innerText = payment.courseTitle;
        document.getElementById('audit-slip-text').innerText = payment.slipUrl;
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
            alert('Payment slip successfully audited and student enrollment activated.');
            window.location.reload();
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
            alert('Receipt slip rejected.');
            window.location.reload();
        });
    }

    // Marketer claims payouts
    function handleApproveWithdrawal(id) {
        if (!confirm("Approve and settle this payout cash request?")) return;

        fetch('api.php?action=withdrawals&id=' + id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Approved' })
        })
        .then(res => res.json())
        .then(data => {
            alert('Payout settled successfully!');
            window.location.reload();
        });
    }

    function handleRejectWithdrawal(id) {
        if (!confirm("Deny this marketer payout claim?")) return;

        fetch('api.php?action=withdrawals&id=' + id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'Rejected' })
        })
        .then(res => res.json())
        .then(data => {
            alert('Payout claim rejected.');
            window.location.reload();
        });
    }
</script>
