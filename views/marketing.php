<?php
/**
 * views/marketing.php - Marketing Team Dashboard template
 */

$allowedFeatures = isset($settings['roleFeatures']['Marketing Team']) ? $settings['roleFeatures']['Marketing Team'] : ["referrals", "payouts"];

// Filter data for current marketer
$myReferrals = array_filter($referrals, function($r) use ($currentUser) { return $r['referrerId'] === $currentUser['id']; });
$myCommissions = array_filter($commissions, function($c) use ($currentUser) { return $c['userId'] === $currentUser['id']; });
$myWithdrawals = array_filter($withdrawals, function($w) use ($currentUser) { return $w['userId'] === $currentUser['id']; });

// Calculations
$earningsPaidSum = 0;
$earningsPendingSum = 0;
foreach ($myWithdrawals as $w) {
    if ($w['status'] === 'Approved') {
        $earningsPaidSum += $w['amount'];
    } elseif ($w['status'] === 'Pending') {
        $earningsPendingSum += $w['amount'];
    }
}
$myReferralsCount = count($myReferrals);

?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8">
            <span class="text-xs tracking-widest text-[#10b981] font-mono block mb-1">MARKETING ECOSYSTEM</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none font-sans text-sm font-medium shrink-0">
            <?php if (in_array("referrals", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('referrals')"
                    id="tab-btn-referrals"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="share-2" class="w-4.5 h-4.5"></i>
                    <span>Affiliate Referrals</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("payouts", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('payouts')"
                    id="tab-btn-payouts"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="dollar-sign" class="w-4.5 h-4.5"></i>
                    <span>Cash Payouts Ledger</span>
                </button>
            <?php endif; ?>
        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Affiliate Code: <?= htmlspecialchars(isset($currentUser['referralCode']) ? $currentUser['referralCode'] : '') ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Tab: Referrals -->
        <div id="tab-content-referrals" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Affiliate Conversions Ledger</h1>
                <p class="text-slate-400 text-sm mt-1">Receive <?= isset($settings['commissionPercentageMarketer']) ? $settings['commissionPercentageMarketer'] : 15 ?>% commission yields instantly on all referred student course purchases.</p>
            </div>

            <!-- Stats grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">TOTAL MATURED REFERRALS</span>
                        <span class="text-3xl font-black text-white mt-1 block font-mono"><?= $myReferralsCount ?></span>
                    </div>
                    <i data-lucide="users" class="w-10 h-10 text-emerald-500"></i>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">COMMISSIONS PAID OUT</span>
                        <span class="text-3xl font-black text-[#10b981] mt-1 block font-mono">Rs. <?= number_format($earningsPaidSum) ?></span>
                    </div>
                    <i data-lucide="check-circle-2" class="w-10 h-10 text-emerald-400"></i>
                </div>
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 flex items-center justify-between glass-panel">
                    <div>
                        <span class="text-xs text-slate-400 block font-mono">COMMISSIONS PENDING</span>
                        <span class="text-3xl font-black text-amber-500 mt-1 block font-mono">Rs. <?= number_format($earningsPendingSum) ?></span>
                    </div>
                    <i data-lucide="clock" class="w-10 h-10 text-amber-500"></i>
                </div>
            </div>

            <!-- Copy Link and Conversions list -->
            <div class="space-y-6 mt-6">
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                    <h3 class="font-bold text-sm mb-2 text-white">Your Onboarding Affiliate Link</h3>
                    <p class="text-xs text-slate-400 mb-4">Share this link. When students sign up, they automatically register under your marketing affiliate yield.</p>
                    <div class="flex items-center gap-2 p-3 bg-slate-900 rounded border border-slate-800">
                        <input 
                            type="text" 
                            id="affiliate-link-input"
                            value="" 
                            readonly 
                            class="bg-transparent border-0 text-white font-mono text-xs w-full focus:ring-0 select-all"
                        />
                        <button onclick="copyAffLink()" class="px-3 py-1.5 bg-[#3b82f6] text-white rounded text-xs font-semibold hover:opacity-90">Copy</button>
                    </div>
                </div>

                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Affiliate Conversions Log</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Candidate Name</th>
                                    <th class="py-2.5">Date Registered</th>
                                    <th class="py-2.5">Purchase Value</th>
                                    <th class="py-2.5">Commission Earned</th>
                                    <th class="py-2.5 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php foreach ($myReferrals as $r): ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3 font-bold text-slate-200"><?= htmlspecialchars($r['refereeName']) ?></td>
                                        <td class="py-3 font-mono"><?= substr($r['referredAt'], 0, 10) ?></td>
                                        <td class="py-3 font-mono">Rs. <?= number_format($r['orderValue']) ?></td>
                                        <td class="py-3 font-mono text-emerald-400 font-bold">Rs. <?= number_format($r['commissionEarned']) ?></td>
                                        <td class="py-3 text-right">
                                            <span class="text-[10px] uppercase font-mono px-2 py-0.5 rounded <?= $r['status'] === 'Matured' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-800 text-slate-500' ?>"><?= $r['status'] ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($myReferrals)): ?>
                                    <tr><td colspan="5" class="py-4 text-center text-slate-500">No referral records reported.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Payouts -->
        <div id="tab-content-payouts" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Cash Payouts ledger</h1>
                <p class="text-slate-400 text-sm mt-1">Lodge payout requests. Reconciliations are managed within 24 business hours.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Claim payouts form -->
                <div class="lg:col-span-1 bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Request Commission Payout</h3>
                    
                    <div id="payout-alert-error" class="hidden p-2.5 bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400 rounded mb-4 font-mono"></div>
                    <div id="payout-alert-success" class="hidden p-2.5 bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-400 rounded mb-4 font-mono"></div>

                    <form onsubmit="handlePayoutRequest(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Withdrawal Cash Value</label>
                            <input type="number" id="payout-amount" placeholder="LKR Rs." class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Target Bank Name</label>
                            <input type="text" id="payout-bank" placeholder="e.g. Sampath Bank" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Account Number</label>
                            <input type="text" id="payout-account" placeholder="e.g. 0102 9982 7710" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Beneficiary Name (Account Holder)</label>
                            <input type="text" id="payout-holder" placeholder="e.g. K. R. Bandara" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded text-xs uppercase tracking-wider">
                            Settle Claim Ledger
                        </button>
                    </form>
                </div>

                <!-- Withdrawal ledger list -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Withdrawal Cashout History Log</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2">Requested Date</th>
                                    <th class="py-2">Amount</th>
                                    <th class="py-2">Bank Detail</th>
                                    <th class="py-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php foreach ($myWithdrawals as $w): ?>
                                    <tr>
                                        <td class="py-3 font-mono"><?= substr($w['requestedAt'], 0, 10) ?></td>
                                        <td class="py-3 font-bold">Rs. <?= number_format($w['amount']) ?></td>
                                        <td class="py-3"><?= htmlspecialchars($w['bankName']) ?> (<?= htmlspecialchars($w['accountNumber']) ?>)</td>
                                        <td class="py-3 text-right">
                                            <?php if ($w['status'] === 'Approved'): ?>
                                                <span class="text-[#10b981] font-semibold">Settled</span>
                                            <?php elseif ($w['status'] === 'Rejected'): ?>
                                                <span class="text-rose-400 font-semibold">Rejected</span>
                                            <?php else: ?>
                                                <span class="text-amber-500 italic">Pending Approval</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($myWithdrawals)): ?>
                                    <tr><td colspan="4" class="py-4 text-center text-slate-500">No payout withdrawals requests found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // Set referral affiliate link value
    const refCode = "<?= htmlspecialchars(isset($currentUser['referralCode']) ? $currentUser['referralCode'] : '') ?>";
    const appUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
    const affiliateInput = document.getElementById('affiliate-link-input');
    if (affiliateInput) {
        affiliateInput.value = appUrl + "?ref=" + refCode;
    }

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

    // Payout request handler
    function handlePayoutRequest(e) {
        e.preventDefault();
        const amount = document.getElementById('payout-amount').value;
        const bankName = document.getElementById('payout-bank').value;
        const accountNumber = document.getElementById('payout-account').value;
        const accountHolder = document.getElementById('payout-holder').value;

        const errAlert = document.getElementById('payout-alert-error');
        const succAlert = document.getElementById('payout-alert-success');
        errAlert.classList.add('hidden');
        succAlert.classList.add('hidden');

        fetch('api.php?action=withdrawals', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ amount, bankName, accountNumber, accountHolder })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                errAlert.innerText = data.error;
                errAlert.classList.remove('hidden');
            } else {
                succAlert.innerText = "Withdrawal processing requests recorded on active ledger.";
                succAlert.classList.remove('hidden');
                document.getElementById('payout-amount').value = "";
            }
        });
    }

    function copyAffLink() {
        const input = document.getElementById('affiliate-link-input');
        input.select();
        input.setSelectionRange(0, 99999);
        document.execCommand('copy');
        alert("Affiliate link copied to clipboard: " + input.value);
    }
</script>
