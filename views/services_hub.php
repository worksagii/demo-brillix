<?php
/**
 * views/services_hub.php - Shared Services & Telegram Groups Hub Console
 * Accessible by: Owner, Operations Manager, Super Admin
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$studentsListForServices = array_filter($users, function($u) {
    return isset($u['role']) && $u['role'] === 'Student';
});
?>

<div class="space-y-6">
    <!-- Hub Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Services & Telegram Groups Desk</h1>
            <p class="text-slate-400 text-sm mt-1">Configure subscription groups and manage monthly/lifetime buyers, tracking expirations and repayments.</p>
        </div>
        <div class="flex gap-2">
            <button 
                onclick="switchServicesTab('registry')" 
                id="srv-tab-btn-registry"
                class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg text-xs hover:bg-blue-700 transition"
            >
                Services Registry
            </button>
            <button 
                onclick="switchServicesTab('buyers')" 
                id="srv-tab-btn-buyers"
                class="px-4 py-2 bg-slate-800 text-slate-350 font-semibold rounded-lg text-xs hover:bg-slate-700 hover:text-white transition"
            >
                Buyers Desk
            </button>
        </div>
    </div>

    <!-- TAB 1: SERVICES REGISTRY -->
    <div id="srv-tab-content-registry" class="srv-tab-pane space-y-6">
        <div class="flex justify-between items-center">
            <h3 class="text-base font-bold text-slate-200">Active Offerings & Group Plans</h3>
            <button 
                onclick="openServiceModal()" 
                class="px-3.5 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold rounded-lg text-xs shadow-md transition"
            >
                + Create New Service
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($services)): ?>
                <div class="col-span-full p-8 bg-slate-950/40 rounded-xl border border-slate-800 text-center text-slate-500 italic text-xs">
                    No active services registered in the system.
                </div>
            <?php else: ?>
                <?php foreach ($services as $srv): ?>
                    <div class="p-5 bg-slate-950 rounded-xl border border-slate-800/80 flex flex-col justify-between glass-panel relative group">
                        <span class="absolute top-4 right-4 bg-blue-500/10 text-blue-400 border border-blue-500/15 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full uppercase">
                            <?= htmlspecialchars($srv['category'] ?? 'General') ?>
                        </span>
                        <div>
                            <h4 class="font-bold text-base text-slate-100 group-hover:text-blue-400 transition-colors mt-2"><?= htmlspecialchars($srv['title']) ?></h4>
                            <?php
                            $desc = $srv['description'] ?? '';
                            if (trim($desc) === '') {
                                $desc = 'No description.';
                            }
                            $isLong = mb_strlen($desc) > 250;
                            if ($isLong) {
                                $truncated = mb_substr($desc, 0, 250);
                                $lastSpace = mb_strrpos($truncated, ' ');
                                if ($lastSpace !== false && $lastSpace > 180) {
                                    $truncated = mb_substr($truncated, 0, $lastSpace);
                                }
                                $truncated .= '...';
                            }
                            ?>
                            <p class="text-slate-400 text-xs mt-2 leading-relaxed mb-4 whitespace-pre-line">
                                <?php if ($isLong): ?>
                                    <span class="desc-preview"><?= nl2br(htmlspecialchars($truncated)) ?></span>
                                    <span class="desc-full" style="display: none;"><?= nl2br(htmlspecialchars($desc)) ?></span>
                                    <button type="button" onclick="toggleDescription(this)" class="text-blue-500 hover:text-blue-400 font-semibold ml-1 focus:outline-none transition inline-block">Read More</button>
                                <?php else: ?>
                                    <?= nl2br(htmlspecialchars($desc)) ?>
                                <?php endif; ?>
                            </p>
                            
                            <div class="grid grid-cols-2 gap-2 border-t border-slate-800/60 pt-3.5 mt-3 text-xs">
                                <div>
                                    <span class="text-[10px] text-slate-500 font-mono block uppercase">Monthly Fee</span>
                                    <span class="font-bold text-slate-200 font-mono">Rs. <?= number_format($srv['price_one_month'], 2) ?></span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-500 font-mono block uppercase">Lifetime Fee</span>
                                    <span class="font-bold text-slate-200 font-mono">Rs. <?= number_format($srv['price_lifetime'], 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2 justify-end border-t border-slate-800/60 pt-4 mt-4 shrink-0">
                            <button 
                                onclick="openServiceModal(<?= htmlspecialchars(json_encode($srv)) ?>)"
                                class="px-3 py-1.5 bg-slate-900 border border-slate-800 hover:bg-slate-800 text-slate-300 font-bold rounded text-xs transition"
                            >
                                Edit
                            </button>
                            <button 
                                onclick="handleDeleteService('<?= $srv['id'] ?>', '<?= htmlspecialchars($srv['title']) ?>')"
                                class="px-3 py-1.5 bg-rose-600/15 border border-rose-500/20 hover:bg-rose-600 hover:text-white text-rose-400 font-bold rounded text-xs transition"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 2: BUYERS DESK -->
    <div id="srv-tab-content-buyers" class="srv-tab-pane hidden space-y-6">
        <!-- Selector and Registration Trigger -->
        <div class="bg-slate-950/60 p-4 rounded-xl border border-slate-800/60 glass-panel flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between text-xs">
            <div class="flex-1 flex flex-col sm:flex-row gap-4">
                <div class="w-full sm:w-64">
                    <label class="text-[10px] text-slate-500 block mb-1 font-mono uppercase">Filter Service / Group</label>
                    <select id="buyer-service-select" onchange="loadServiceBuyers()" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                        <?php foreach ($services as $srv): ?>
                            <option value="<?= $srv['id'] ?>"><?= htmlspecialchars($srv['title']) ?></option>
                        <?php endforeach; ?>
                        <?php if (empty($services)): ?>
                            <option value="">&mdash; No services available &mdash;</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="w-full sm:w-48" id="buyer-status-filter-container">
                    <label class="text-[10px] text-slate-500 block mb-1 font-mono uppercase">Subscription Status</label>
                    <select id="buyer-status-filter" onchange="loadServiceBuyers()" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                        <option value="All">All Users</option>
                        <option value="Active">Active Only</option>
                        <option value="Expired">Expired Only</option>
                    </select>
                </div>
            </div>
            <div class="shrink-0 flex items-end">
                <button 
                    onclick="openRegisterBuyerModal()" 
                    class="w-full md:w-auto px-4 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold rounded-lg text-xs shadow-md transition"
                >
                    + Register Service Buyer
                </button>
            </div>
        </div>

        <!-- Split Buyers Desk Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Part A: One Month Plan Buyers -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
                    <h3 class="font-bold text-sm text-slate-200 font-sans flex items-center gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-cyan-400"></i>
                        <span>One Month Plan Buyers</span>
                    </h3>
                    <span id="one-month-count" class="bg-slate-900 text-slate-400 font-mono text-[10px] px-2 py-0.5 rounded-full border border-slate-800 font-black">0</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[9px]">
                                <th class="py-2.5">Buyer</th>
                                <th class="py-2.5">Paid Date</th>
                                <th class="py-2.5">Expire Date</th>
                                <th class="py-2.5">Status</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="one-month-buyers-tbody" class="divide-y divide-slate-900">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Part B: Lifetime Plan Buyers -->
            <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
                    <h3 class="font-bold text-sm text-slate-200 font-sans flex items-center gap-2">
                        <i data-lucide="shield" class="w-4 h-4 text-emerald-400"></i>
                        <span>Lifetime Plan Buyers</span>
                    </h3>
                    <span id="lifetime-count" class="bg-slate-900 text-slate-400 font-mono text-[10px] px-2 py-0.5 rounded-full border border-slate-800 font-black">0</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[9px]">
                                <th class="py-2.5">Buyer</th>
                                <th class="py-2.5">Purchase Date</th>
                                <th class="py-2.5">Amount</th>
                                <th class="py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="lifetime-buyers-tbody" class="divide-y divide-slate-900">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================
     MODALS
     ============================================== -->

<!-- Modal A: Add/Edit Service Offering -->
<div id="service-offering-modal" class="fixed inset-0 bg-black/85 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel flex flex-col text-slate-100 font-sans shadow-2xl relative">
        <button onclick="closeServiceModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-2 border-b border-slate-800 pb-3 mb-4">
            <i data-lucide="grid" class="w-5 h-5 text-blue-400"></i>
            <h3 id="srv-modal-title" class="font-bold text-sm">Create Service offering</h3>
        </div>
        <form onsubmit="handleServiceSubmit(event)" class="space-y-4 text-xs">
            <input type="hidden" id="srv-form-id" />
            <div>
                <label class="text-slate-400 block mb-1">Service Title / Group Name</label>
                <input type="text" id="srv-form-title" placeholder="VIP Trading Signals Group" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
            </div>
            <div>
                <label class="text-slate-400 block mb-1">Description</label>
                <textarea id="srv-form-desc" placeholder="Details of this service..." class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white h-20 resize-none"></textarea>
            </div>
            <div>
                <label class="text-slate-400 block mb-1">Category</label>
                <input type="text" id="srv-form-cat" placeholder="Telegram Groups" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-slate-400 block mb-1">Monthly Fee (Rs.)</label>
                    <input type="number" id="srv-form-price-month" placeholder="5000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Lifetime Fee (Rs.)</label>
                    <input type="number" id="srv-form-price-life" placeholder="25000" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
            </div>
            <div class="pt-4 border-t border-slate-800/60 flex justify-end gap-3">
                <button type="button" onclick="closeServiceModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-350 font-bold rounded">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded">Save Service</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal B: Register Service Buyer -->
<div id="register-buyer-modal" class="fixed inset-0 bg-black/85 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-lg glass-panel flex flex-col text-slate-100 font-sans shadow-2xl relative">
        <button onclick="closeRegisterBuyerModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-2 border-b border-slate-800 pb-3 mb-4">
            <i data-lucide="user-plus" class="w-5 h-5 text-emerald-400"></i>
            <h3 class="font-bold text-sm">Register Service Purchase / Buyer</h3>
        </div>
        <form onsubmit="handleBuyerSubmit(event)" class="space-y-4 text-xs">
            <!-- Autopopulate from existing students dropdown -->
            <div>
                <label class="text-slate-450 block mb-1">Auto-fill from Enrolled Academy Student (Optional)</label>
                <select onchange="autoPopulateBuyerDetails(this.value)" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-slate-200">
                    <option value="">&mdash; Choose Student &mdash;</option>
                    <?php foreach ($studentsListForServices as $st): ?>
                        <option value="<?= htmlspecialchars(json_encode($st)) ?>"><?= htmlspecialchars($st['fullName']) ?> (<?= htmlspecialchars($st['username'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-slate-400 block mb-1">Buyer Full Name</label>
                    <input type="text" id="buyer-form-name" placeholder="Sahan Gunathilake" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Email Address</label>
                    <input type="email" id="buyer-form-email" placeholder="student@academyerp.com" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Contact Phone</label>
                    <input type="text" id="buyer-form-phone" placeholder="+94 77 123 4567" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-slate-400 block mb-1">Select Service Plan</label>
                    <div class="flex gap-4 pt-2">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="buyer-plan" value="One Month" checked onchange="updateBuyerFormPrices()" /> One Month
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="buyer-plan" value="Lifetime" onchange="updateBuyerFormPrices()" /> Lifetime
                        </label>
                    </div>
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">Payment Date</label>
                    <input type="date" id="buyer-form-paydate" value="<?= date('Y-m-d') ?>" onchange="recalculateBuyerExpireDate()" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4" id="buyer-form-dates-row">
                <div>
                    <label class="text-slate-400 block mb-1">Amount Paid (Rs.)</label>
                    <input type="number" id="buyer-form-amount" placeholder="0.00" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
                <div id="buyer-form-expire-container">
                    <label class="text-slate-400 block mb-1">Expire Date</label>
                    <input type="date" id="buyer-form-expire" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" />
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800/60 flex justify-end gap-3">
                <button type="button" onclick="closeRegisterBuyerModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-355 font-bold rounded">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded">Register Purchase</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal C: Renew / Repay Subscription -->
<div id="renew-buyer-modal" class="fixed inset-0 bg-black/85 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel flex flex-col text-slate-100 font-sans shadow-2xl relative">
        <button onclick="closeRenewBuyerModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-2 border-b border-slate-800 pb-3 mb-4">
            <i data-lucide="rotate-ccw" class="w-5 h-5 text-blue-400"></i>
            <h3 class="font-bold text-sm">Renew Subscription / Record Repayment</h3>
        </div>
        <form onsubmit="handleRenewSubmit(event)" class="space-y-4 text-xs">
            <input type="hidden" id="renew-form-id" />
            <div>
                <span class="text-slate-400 block mb-1">Buyer Identity</span>
                <div class="p-3 bg-slate-900/60 rounded border border-slate-800 font-semibold text-slate-200">
                    <span id="renew-buyer-identity-display" class="block font-bold"></span>
                    <span id="renew-buyer-contact-display" class="block text-[10px] text-slate-500 font-mono mt-0.5"></span>
                </div>
            </div>

            <div>
                <label class="text-slate-400 block mb-1">Repayment Date</label>
                <input type="date" id="renew-form-paydate" value="<?= date('Y-m-d') ?>" onchange="recalculateRenewExpireDate()" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-slate-400 block mb-1">Renewal Amount Paid (Rs.)</label>
                    <input type="number" id="renew-form-amount" placeholder="0.00" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
                <div>
                    <label class="text-slate-400 block mb-1">New Expire Date</label>
                    <input type="date" id="renew-form-expire" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800/60 flex justify-end gap-3">
                <button type="button" onclick="closeRenewBuyerModal()" class="px-4 py-2 bg-slate-900 border border-slate-800 text-slate-350 font-bold rounded">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded">Process Renewal</button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================
     JAVASCRIPT LOGIC
     ============================================== -->
<script>
    // State lists passed from backend
    window.allServices = <?= json_encode(array_values($services)) ?>;
    window.allServicePurchases = <?= json_encode(array_values($servicePurchases)) ?>;

    function switchServicesTab(tab) {
        sessionStorage.setItem('services_hub_tab', tab);
        
        document.querySelectorAll('.srv-tab-pane').forEach(el => el.classList.add('hidden'));
        document.getElementById('srv-tab-content-' + tab).classList.remove('hidden');
        
        const regBtn = document.getElementById('srv-tab-btn-registry');
        const buyBtn = document.getElementById('srv-tab-btn-buyers');
        
        if (tab === 'registry') {
            regBtn.className = "px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg text-xs hover:bg-blue-700 transition";
            buyBtn.className = "px-4 py-2 bg-slate-800 text-slate-355 font-semibold rounded-lg text-xs hover:bg-slate-700 hover:text-white transition";
        } else {
            buyBtn.className = "px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg text-xs hover:bg-blue-700 transition";
            regBtn.className = "px-4 py-2 bg-slate-800 text-slate-355 font-semibold rounded-lg text-xs hover:bg-slate-700 hover:text-white transition";
            loadServiceBuyers();
        }
    }

    // Modal triggers for Service Offering
    function openServiceModal(srvObj = null) {
        document.getElementById('service-offering-modal').classList.remove('hidden');
        if (srvObj) {
            document.getElementById('srv-modal-title').innerText = "Edit Service Offering";
            document.getElementById('srv-form-id').value = srvObj.id;
            document.getElementById('srv-form-title').value = srvObj.title;
            document.getElementById('srv-form-desc').value = srvObj.description || '';
            document.getElementById('srv-form-cat').value = srvObj.category || '';
            document.getElementById('srv-form-price-month').value = srvObj.price_one_month;
            document.getElementById('srv-form-price-life').value = srvObj.price_lifetime;
        } else {
            document.getElementById('srv-modal-title').innerText = "Create Service Offering";
            document.getElementById('srv-form-id').value = '';
            document.getElementById('srv-form-title').value = '';
            document.getElementById('srv-form-desc').value = '';
            document.getElementById('srv-form-cat').value = 'Telegram Groups';
            document.getElementById('srv-form-price-month').value = '';
            document.getElementById('srv-form-price-life').value = '';
        }
    }

    function closeServiceModal() {
        document.getElementById('service-offering-modal').classList.add('hidden');
    }

    function handleServiceSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('srv-form-id').value;
        const title = document.getElementById('srv-form-title').value;
        const description = document.getElementById('srv-form-desc').value;
        const category = document.getElementById('srv-form-cat').value;
        const price_one_month = parseFloat(document.getElementById('srv-form-price-month').value);
        const price_lifetime = parseFloat(document.getElementById('srv-form-price-life').value);

        const method = id ? 'PUT' : 'POST';
        const url = id ? 'api.php?action=services&id=' + id : 'api.php?action=services';

        const submitBtn = e.target.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Saving...';
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, description, category, price_one_month, price_lifetime })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert(id ? 'Service configurations updated!' : 'Service offering successfully registered!', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Save Service';
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        })
        .catch(err => {
            showStatusAlert('Connection error. Please try again.', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Save Service';
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    }

    function handleDeleteService(srvId, title) {
        if (!confirm('Are you sure you want to permanently delete service plan "' + title + '"? This will remove all associated registries.')) return;
        
        fetch('api.php?action=services&id=' + srvId, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Service offering deleted successfully.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
            }
        });
    }

    // Buyers Desk population & filtering
    function loadServiceBuyers() {
        const srvSelect = document.getElementById('buyer-service-select');
        if (!srvSelect) return;
        const selectedSrvId = srvSelect.value;
        if (!selectedSrvId) {
            document.getElementById('one-month-buyers-tbody').innerHTML = '<tr><td colspan="5" class="py-3 text-center text-slate-500 italic">No service selected.</td></tr>';
            document.getElementById('lifetime-buyers-tbody').innerHTML = '<tr><td colspan="4" class="py-3 text-center text-slate-500 italic">No service selected.</td></tr>';
            return;
        }

        const statusFilter = document.getElementById('buyer-status-filter').value;

        // Filter purchases matching selected service and status filter
        const purchases = window.allServicePurchases.filter(p => p.serviceId === selectedSrvId);
        
        const monthlyBuyers = purchases.filter(p => p.plan === 'One Month');
        const lifetimeBuyers = purchases.filter(p => p.plan === 'Lifetime');

        document.getElementById('lifetime-count').innerText = lifetimeBuyers.length;

        // Render Lifetime Buyers
        const lifeTbody = document.getElementById('lifetime-buyers-tbody');
        lifeTbody.innerHTML = '';
        if (lifetimeBuyers.length === 0) {
            lifeTbody.innerHTML = '<tr><td colspan="4" class="py-4 text-center text-slate-500 italic">No lifetime plan buyers registered.</td></tr>';
        } else {
            lifetimeBuyers.forEach(p => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/30 transition text-slate-200 border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-3 font-semibold">
                        <span class="block">${escapeHtml(p.buyerName)}</span>
                        <span class="block text-[10px] text-slate-500 font-mono">${escapeHtml(p.buyerEmail)} | ${escapeHtml(p.buyerPhone)}</span>
                    </td>
                    <td class="py-3 font-mono">${escapeHtml(p.paymentDate)}</td>
                    <td class="py-3 font-mono">Rs. ${parseFloat(p.amount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                    <td class="py-3 text-right">
                        <button onclick="handleDeletePurchase('${p.id}')" class="text-rose-400 font-semibold hover:underline">Delete</button>
                    </td>
                `;
                lifeTbody.appendChild(tr);
            });
        }

        // Apply status filter for monthly plan buyers
        let filteredMonthly = monthlyBuyers;
        if (statusFilter !== 'All') {
            filteredMonthly = monthlyBuyers.filter(p => p.status === statusFilter);
        }
        document.getElementById('one-month-count').innerText = filteredMonthly.length;

        // Render Monthly Buyers
        const monthTbody = document.getElementById('one-month-buyers-tbody');
        monthTbody.innerHTML = '';
        if (filteredMonthly.length === 0) {
            monthTbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-slate-500 italic">No monthly plan buyers match criteria.</td></tr>';
        } else {
            filteredMonthly.forEach(p => {
                const isExpired = p.status === 'Expired';
                const statusClass = isExpired ? 'bg-rose-500/15 text-rose-400' : 'bg-emerald-500/15 text-emerald-400';
                
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-900/30 transition text-slate-200 border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-3 font-semibold">
                        <span class="block">${escapeHtml(p.buyerName)}</span>
                        <span class="block text-[10px] text-slate-500 font-mono">${escapeHtml(p.buyerEmail)} | ${escapeHtml(p.buyerPhone)}</span>
                    </td>
                    <td class="py-3 font-mono">${escapeHtml(p.paymentDate)}</td>
                    <td class="py-3 font-mono">${escapeHtml(p.expireDate)}</td>
                    <td class="py-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold ${statusClass}">${escapeHtml(p.status)}</span>
                    </td>
                    <td class="py-3 text-right">
                        <div class="flex gap-2.5 justify-end">
                            ${isExpired ? `<button onclick="openRenewModal('${p.id}')" class="text-emerald-400 font-semibold hover:underline">Renew / Repay</button>` : ''}
                            <button onclick="handleDeletePurchase('${p.id}')" class="text-rose-450 hover:text-rose-400 font-semibold hover:underline">Delete</button>
                        </div>
                    </td>
                `;
                monthTbody.appendChild(tr);
            });
        }
    }

    // Modal triggers for Buyer registration
    function openRegisterBuyerModal() {
        const srvSelect = document.getElementById('buyer-service-select');
        if (!srvSelect || !srvSelect.value) {
            showStatusAlert('Please configure and select a service plan first.', 'error');
            return;
        }
        document.getElementById('register-buyer-modal').classList.remove('hidden');
        document.getElementById('buyer-form-name').value = '';
        document.getElementById('buyer-form-email').value = '';
        document.getElementById('buyer-form-phone').value = '';
        document.getElementById('buyer-form-paydate').value = new Date().toISOString().split('T')[0];
        
        updateBuyerFormPrices();
    }

    function closeRegisterBuyerModal() {
        document.getElementById('register-buyer-modal').classList.add('hidden');
    }

    function autoPopulateBuyerDetails(studentStr) {
        if (!studentStr) return;
        const student = JSON.parse(studentStr);
        document.getElementById('buyer-form-name').value = student.fullName || '';
        document.getElementById('buyer-form-email').value = student.email || '';
        document.getElementById('buyer-form-phone').value = student.phone || '';
    }

    function updateBuyerFormPrices() {
        const srvId = document.getElementById('buyer-service-select').value;
        const selectedSrv = window.allServices.find(s => s.id === srvId);
        if (!selectedSrv) return;

        const isLifetime = document.querySelector('input[name="buyer-plan"]:checked').value === 'Lifetime';
        
        const priceInput = document.getElementById('buyer-form-amount');
        const expireContainer = document.getElementById('buyer-form-expire-container');
        
        if (isLifetime) {
            priceInput.value = selectedSrv.price_lifetime;
            expireContainer.classList.add('hidden');
            document.getElementById('buyer-form-dates-row').className = "grid grid-cols-1 gap-4";
        } else {
            priceInput.value = selectedSrv.price_one_month;
            expireContainer.classList.remove('hidden');
            document.getElementById('buyer-form-dates-row').className = "grid grid-cols-2 gap-4";
            recalculateBuyerExpireDate();
        }
    }

    function recalculateBuyerExpireDate() {
        const payDateVal = document.getElementById('buyer-form-paydate').value;
        if (!payDateVal) return;
        const d = new Date(payDateVal);
        d.setMonth(d.getMonth() + 1); // add 1 month
        document.getElementById('buyer-form-expire').value = d.toISOString().split('T')[0];
    }

    function handleBuyerSubmit(e) {
        e.preventDefault();
        const serviceId = document.getElementById('buyer-service-select').value;
        const buyerName = document.getElementById('buyer-form-name').value;
        const buyerEmail = document.getElementById('buyer-form-email').value;
        const buyerPhone = document.getElementById('buyer-form-phone').value;
        const plan = document.querySelector('input[name="buyer-plan"]:checked').value;
        const paymentDate = document.getElementById('buyer-form-paydate').value;
        const expireDate = plan === 'Lifetime' ? null : document.getElementById('buyer-form-expire').value;
        const amount = parseFloat(document.getElementById('buyer-form-amount').value);

        const submitBtn = e.target.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Registering...';
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        fetch('api.php?action=service-purchases', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ serviceId, buyerName, buyerEmail, buyerPhone, plan, paymentDate, expireDate, amount })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Service purchase successfully logged!', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error registering buyer: ' + data.error, 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Register Purchase';
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        })
        .catch(err => {
            showStatusAlert('Connection error. Please try again.', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Register Purchase';
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    }

    // Modal triggers for Renewing Buyer
    function openRenewModal(purchaseId) {
        const p = window.allServicePurchases.find(x => x.id === purchaseId);
        if (!p) return;
        const selectedSrv = window.allServices.find(s => s.id === p.serviceId);
        if (!selectedSrv) return;

        document.getElementById('renew-buyer-modal').classList.remove('hidden');
        document.getElementById('renew-form-id').value = p.id;
        document.getElementById('renew-buyer-identity-display').innerText = p.buyerName;
        document.getElementById('renew-buyer-contact-display').innerText = p.buyerEmail + " | " + p.buyerPhone;
        document.getElementById('renew-form-paydate').value = new Date().toISOString().split('T')[0];
        document.getElementById('renew-form-amount').value = selectedSrv.price_one_month;
        
        recalculateRenewExpireDate();
    }

    function closeRenewBuyerModal() {
        document.getElementById('renew-buyer-modal').classList.add('hidden');
    }

    function recalculateRenewExpireDate() {
        const payDateVal = document.getElementById('renew-form-paydate').value;
        if (!payDateVal) return;
        const d = new Date(payDateVal);
        d.setMonth(d.getMonth() + 1); // add 1 month
        document.getElementById('renew-form-expire').value = d.toISOString().split('T')[0];
    }

    function handleRenewSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('renew-form-id').value;
        const paymentDate = document.getElementById('renew-form-paydate').value;
        const amount = parseFloat(document.getElementById('renew-form-amount').value);
        const expireDate = document.getElementById('renew-form-expire').value;

        const submitBtn = e.target.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerText = 'Processing...';
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        fetch('api.php?action=service-purchases&id=' + id, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ paymentDate, amount, expireDate })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Subscription renewed successfully!', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error: ' + data.error, 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Process Renewal';
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        })
        .catch(err => {
            showStatusAlert('Connection error. Please try again.', 'error');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Process Renewal';
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    }

    function handleDeletePurchase(id) {
        if (!confirm('Are you sure you want to delete this subscription purchase record?')) return;
        
        fetch('api.php?action=service-purchases&id=' + id, {
            method: 'DELETE'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showStatusAlert('Subscription deleted.', 'success', () => {
                    window.location.reload();
                });
            } else {
                showStatusAlert('Error deleting: ' + data.error, 'error');
            }
        });
    }

    // Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        return text
            .toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function htmlspecialchars(text) {
        return text;
    }

    function toggleDescription(btn) {
        const parent = btn.parentElement;
        const preview = parent.querySelector('.desc-preview');
        const full = parent.querySelector('.desc-full');
        
        if (full.style.display === 'none') {
            full.style.display = 'inline';
            preview.style.display = 'none';
            btn.innerText = 'Read Less';
        } else {
            full.style.display = 'none';
            preview.style.display = 'inline';
            btn.innerText = 'Read More';
        }
    }

    // Auto-restore tab on load
    document.addEventListener('DOMContentLoaded', () => {
        const savedTab = sessionStorage.getItem('services_hub_tab') || 'registry';
        switchServicesTab(savedTab);
    });
    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        const savedTab = sessionStorage.getItem('services_hub_tab') || 'registry';
        switchServicesTab(savedTab);
    }
</script>
