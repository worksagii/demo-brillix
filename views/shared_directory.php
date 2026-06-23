<?php
/**
 * views/shared_directory.php - Shared Search Directory Console
 * Accessible by: Operations Manager, Owner, Marketing Manager
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$directoryUsers = array_filter($users, function($u) {
    if ($u['role'] === 'Student') {
        return isset($u['status']) && $u['status'] !== 'Pending Approval' && $u['status'] !== 'Rejected';
    }
    return $u['role'] === 'Marketers';
});

$allWithdrawalRequests = isset($db['withdrawal_requests']) ? $db['withdrawal_requests'] : [];
$allMarketerPayouts = isset($db['marketer_payouts']) ? $db['marketer_payouts'] : [];
$allMarketingTasks = isset($db['marketingTasks']) ? $db['marketingTasks'] : [];
?>

<!-- Serialized Backend Data for Client-Side Interactivity -->
<script>
    window.directoryUsers = <?= json_encode(array_values($directoryUsers)) ?>;
    window.allEnrollments = <?= json_encode(array_values($enrollments)) ?>;
    window.allCourses = <?= json_encode(array_values($courses)) ?>;
    window.allPayments = <?= json_encode(array_values($payments)) ?>;
    window.allTickets = <?= json_encode(array_values($tickets)) ?>;
    window.allMarketingTasks = <?= json_encode(array_values($allMarketingTasks)) ?>;
    window.allMarketerPayouts = <?= json_encode(array_values($allMarketerPayouts)) ?>;
    window.allWithdrawalRequests = <?= json_encode(array_values($allWithdrawalRequests)) ?>;
</script>

<div class="space-y-6">
    <!-- Search Directory Header -->
    <div class="mb-4">
        <h2 class="text-xl md:text-2xl font-extrabold text-white font-sans">Institutional Directory Search</h2>
        <p class="text-slate-400 text-xs mt-1 font-sans">Perform live search audits on all enrolled student candidates (CRNs) and affiliate marketer accounts (MRNs).</p>
    </div>

    <!-- Filters Pane -->
    <div class="bg-slate-950/60 p-4 rounded-xl border border-slate-800/60 glass-panel flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between text-xs max-w-7xl mx-auto">
        <div class="flex-1 relative">
            <input 
                type="text" 
                id="dir-search-input" 
                placeholder="Search by Name, Email, Phone, CRN, or MRN..." 
                class="w-full bg-slate-900 border border-slate-800 rounded-lg pl-9 pr-3.5 py-2.5 text-white focus:border-blue-500 focus:outline-none"
                oninput="filterDirectory()"
            />
            <i data-lucide="search" class="w-4 h-4 text-slate-500 absolute left-3 top-3.5"></i>
        </div>
        <div class="flex flex-row gap-3">
            <div class="w-full md:w-36">
                <label class="text-[10px] text-slate-500 block mb-1 font-mono uppercase">User Role</label>
                <select id="dir-role-filter" onchange="filterDirectory()" class="w-full bg-slate-900 border border-slate-800 rounded px-2 py-1.5 text-white">
                    <option value="All">All Roles</option>
                    <option value="Student">Students</option>
                    <option value="Marketers">Marketers</option>
                </select>
            </div>
            <div class="w-full md:w-36">
                <label class="text-[10px] text-slate-500 block mb-1 font-mono uppercase">Account Status</label>
                <select id="dir-status-filter" onchange="filterDirectory()" class="w-full bg-slate-900 border border-slate-800 rounded px-2 py-1.5 text-white">
                    <option value="All">All Statuses</option>
                    <option value="Active">Active Only</option>
                    <option value="Suspended">Suspended Only</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Accounts Directory Ledger Table -->
    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0 max-w-7xl mx-auto">
        <h3 class="font-bold text-sm mb-4 text-white font-sans">Matching Registry Profiles</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                        <th class="py-2.5">Profile Identity</th>
                        <th class="py-2.5">ID (CRN / MRN)</th>
                        <th class="py-2.5">Contact Phone</th>
                        <th class="py-2.5">Authorized Role</th>
                        <th class="py-2.5">Account Status</th>
                        <th class="py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="dir-table-body" class="divide-y divide-slate-800">
                    <!-- Populated via Javascript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- PROFILE INSPECTOR MODAL -->
<div id="dir-inspect-modal" class="fixed inset-0 bg-black/80 flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-3xl glass-panel flex flex-col max-h-[90vh] text-slate-100 font-sans shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 shrink-0">
            <div class="flex items-center gap-2">
                <i data-lucide="shield-check" class="w-5 h-5 text-blue-400"></i>
                <h3 class="font-bold text-base text-white">Institutional Profile Inspector</h3>
            </div>
            <button onclick="closeDirectoryInspector()" class="text-slate-400 hover:text-white transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Inner Navigation Tabs -->
        <div class="flex border-b border-slate-900 pb-2 mb-4 gap-2 shrink-0 text-xs font-semibold">
            <button id="inspect-tab-btn-identity" onclick="switchInspectTab('identity')" class="px-4 py-2 bg-blue-600 rounded text-white transition">
                Identity Profile
            </button>
            <button id="inspect-tab-btn-activity" onclick="switchInspectTab('activity')" class="px-4 py-2 bg-slate-900 text-slate-400 rounded hover:text-white transition">
                System Activity Desk
            </button>
            <button id="inspect-tab-btn-affiliates" onclick="switchInspectTab('affiliates')" class="px-4 py-2 bg-slate-900 text-slate-400 rounded hover:text-white transition hidden">
                Affiliate Registrations
            </button>
        </div>

        <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1 select-text">
            <!-- TAB: Identity Profile -->
            <div id="inspect-tab-content-identity" class="inspect-tab-pane space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-slate-900/40 p-4 border border-slate-900 rounded-lg space-y-2.5">
                        <h4 class="font-bold text-slate-200 border-b border-slate-850 pb-1 flex items-center gap-1">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-blue-400"></i> Account Identity
                        </h4>
                        <div class="grid grid-cols-2 gap-y-2 gap-x-1.5 font-mono text-[11px] text-slate-300">
                            <div class="text-slate-500">FULL NAME:</div>
                            <div class="font-sans text-white font-bold" id="inspect-val-fullname">-</div>
                            
                            <div class="text-slate-500">EMAIL ADDRESS:</div>
                            <div id="inspect-val-email" class="break-all">-</div>
                            
                            <div class="text-slate-500">CRN/MRN ID:</div>
                            <div id="inspect-val-username" class="text-blue-400 font-bold">-</div>
                            
                            <div class="text-slate-500">NIC/PASSPORT:</div>
                            <div id="inspect-val-nic">-</div>
                            
                            <div class="text-slate-500">PHONE NUMBER:</div>
                            <div id="inspect-val-phone">-</div>
                            
                            <div class="text-slate-500">ROLE VALUE:</div>
                            <div id="inspect-val-role" class="font-sans font-bold">-</div>
                            
                            <div class="text-slate-500">ACCOUNT STATUS:</div>
                            <div id="inspect-val-status">-</div>

                            <div class="text-slate-500">REGISTERED BY:</div>
                            <div id="inspect-val-registeredby" class="font-sans">-</div>

                            <div class="text-slate-500">JOINED DATE:</div>
                            <div id="inspect-val-createdat">-</div>
                        </div>
                    </div>

                    <div class="bg-slate-900/40 p-4 border border-slate-900 rounded-lg space-y-2.5">
                        <h4 class="font-bold text-slate-200 border-b border-slate-850 pb-1 flex items-center gap-1">
                            <i data-lucide="landmark" class="w-3.5 h-3.5 text-emerald-400"></i> Locked Disbursement Bank Accounts
                        </h4>
                        <div class="grid grid-cols-2 gap-y-2 font-mono text-[11px] text-slate-300">
                            <div class="text-slate-500 font-sans">BANK NAME:</div>
                            <div id="inspect-val-bankname" class="font-sans">-</div>

                            <div class="text-slate-500 font-sans">BRANCH:</div>
                            <div id="inspect-val-bankbranch" class="font-sans">-</div>

                            <div class="text-slate-500 font-sans">ACCOUNT NUMBER:</div>
                            <div id="inspect-val-bankaccountnumber">-</div>

                            <div class="text-slate-500 font-sans">HOLDER NAME:</div>
                            <div id="inspect-val-bankaccountholder" class="font-sans">-</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: Activity Desk -->
            <div id="inspect-tab-content-activity" class="inspect-tab-pane space-y-4 hidden">
                <!-- For Student -->
                <div id="inspect-student-activity" class="space-y-4">
                    <div class="space-y-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="book-open" class="w-4.5 h-4.5 text-blue-400"></i> Course Registrations & Syllabus Progress
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Course Title</th>
                                        <th class="py-2">Compliance Progress</th>
                                        <th class="py-2">Joined At</th>
                                        <th class="py-2 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-student-courses">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="receipt" class="w-4.5 h-4.5 text-emerald-400"></i> Cash Payments Log
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Date</th>
                                        <th class="py-2">Course Target</th>
                                        <th class="py-2">Method</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-student-payments">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="message-square" class="w-4.5 h-4.5 text-amber-500"></i> Logged Support Tickets
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Created Date</th>
                                        <th class="py-2">Subject</th>
                                        <th class="py-2">Priority</th>
                                        <th class="py-2 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-student-tickets">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- For Marketer -->
                <div id="inspect-marketer-activity" class="space-y-4 hidden">
                    <div class="space-y-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="list-todo" class="w-4.5 h-4.5 text-blue-400"></i> Delegated Operations Tasks
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Task</th>
                                        <th class="py-2">Priority</th>
                                        <th class="py-2">Deadline</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2 text-right">Feedback</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-marketer-tasks">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="dollar-sign" class="w-4.5 h-4.5 text-emerald-400"></i> Commission Payouts
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Date</th>
                                        <th class="py-2">Registered Student</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2 text-right">Commission</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-marketer-payouts">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2">
                        <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                            <i data-lucide="arrow-up-right" class="w-4.5 h-4.5 text-blue-500"></i> Withdrawal Requests
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-[11px] text-left">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                        <th class="py-2">Created Date</th>
                                        <th class="py-2">Bank Target</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="inspect-table-marketer-withdrawals">
                                    <!-- Dynamic -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: Registered Students (Marketers Only) -->
            <div id="inspect-tab-content-affiliates" class="inspect-tab-pane space-y-4 hidden">
                <div class="space-y-2">
                    <h4 class="font-bold text-slate-200 flex items-center gap-1.5 font-sans border-b border-slate-900 pb-1.5">
                        <i data-lucide="users" class="w-4.5 h-4.5 text-[#10b981]"></i> Students Registered by this Marketer
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-[11px] text-left">
                            <thead>
                                <tr class="text-slate-500 border-b border-slate-800 font-mono text-[9px] uppercase">
                                    <th class="py-2">Student Name</th>
                                    <th class="py-2">Email Address</th>
                                    <th class="py-2">CRN Number</th>
                                    <th class="py-2 text-right">Registered Date</th>
                                </tr>
                            </thead>
                            <tbody id="inspect-table-marketer-students">
                                <!-- Dynamic -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function filterDirectory() {
        const query = document.getElementById('dir-search-input').value.toLowerCase().trim();
        const role = document.getElementById('dir-role-filter').value;
        const status = document.getElementById('dir-status-filter').value;

        const tbody = document.getElementById('dir-table-body');
        if (!tbody) return;
        tbody.innerHTML = '';

        const filtered = window.directoryUsers.filter(u => {
            if (role !== 'All' && u.role !== role) return false;
            if (status !== 'All' && u.status !== status) return false;
            if (query) {
                const name = (u.fullName || '').toLowerCase();
                const email = (u.email || '').toLowerCase();
                const phone = (u.phone || '').toLowerCase();
                const username = (u.username || '').toLowerCase();
                const nic = (u.nic || '').toLowerCase();
                
                return name.includes(query) || 
                       email.includes(query) || 
                       phone.includes(query) || 
                       username.includes(query) ||
                       nic.includes(query);
            }
            return true;
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-slate-500 font-sans">No matching records found.</td></tr>`;
            return;
        }

        filtered.forEach(u => {
            const tr = document.createElement('tr');
            tr.className = "hover:bg-slate-900/50 transition border-b border-slate-900/50 text-xs";
            
            const roleBadge = u.role === 'Student' 
                ? `<span class="px-2 py-0.5 bg-blue-500/10 border border-blue-500/20 text-blue-400 text-[10px] rounded-md font-sans">Student</span>`
                : `<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-[10px] rounded-md font-sans">Marketers</span>`;
                
            const statusBadge = u.status === 'Active'
                ? `<span class="px-2 py-0.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-[10px] rounded-md font-sans">Active</span>`
                : `<span class="px-2 py-0.5 bg-rose-500/10 border border-rose-500/20 text-rose-400 text-[10px] rounded-md font-sans">Suspended</span>`;

            tr.innerHTML = `
                <td class="py-3">
                    <span class="font-bold text-slate-200 block">${escapeHtml(u.fullName)}</span>
                    <span class="text-[10px] text-slate-400 font-mono">${escapeHtml(u.email)}</span>
                </td>
                <td class="py-3 font-mono font-bold text-slate-350">${escapeHtml(u.username || '-')}</td>
                <td class="py-3 font-mono text-slate-400">${escapeHtml(u.phone || '-')}</td>
                <td class="py-3">${roleBadge}</td>
                <td class="py-3">${statusBadge}</td>
                <td class="py-3 text-right">
                    <button onclick="inspectDirectoryProfile('${u.id}')" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-white rounded text-[11px] font-semibold transition flex items-center gap-1.5 ml-auto">
                        <i data-lucide="eye" class="w-3.5 h-3.5 text-blue-400"></i>
                        <span>Inspect</span>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function inspectDirectoryProfile(id) {
        const u = window.directoryUsers.find(x => x.id === id);
        if (!u) return;

        // Identity
        document.getElementById('inspect-val-fullname').innerText = u.fullName || '-';
        document.getElementById('inspect-val-email').innerText = u.email || '-';
        document.getElementById('inspect-val-username').innerText = u.username || '-';
        document.getElementById('inspect-val-nic').innerText = u.nic || '-';
        document.getElementById('inspect-val-phone').innerText = u.phone || '-';
        document.getElementById('inspect-val-role').innerText = u.role || '-';
        document.getElementById('inspect-val-status').innerText = u.status || '-';
        document.getElementById('inspect-val-registeredby').innerText = u.registeredByName ? u.registeredByName + ' (' + (u.registeredById || '') + ')' : '-';
        document.getElementById('inspect-val-createdat').innerText = u.createdAt ? new Date(u.createdAt).toLocaleDateString(undefined, {year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'}) : '-';

        // Bank Details
        document.getElementById('inspect-val-bankname').innerText = u.bankName || '-';
        document.getElementById('inspect-val-bankbranch').innerText = u.bankBranch || '-';
        document.getElementById('inspect-val-bankaccountnumber').innerText = u.bankAccountNumber || '-';
        document.getElementById('inspect-val-bankaccountholder').innerText = u.bankAccountHolder || '-';

        // Activities Compile
        if (u.role === 'Student') {
            document.getElementById('inspect-student-activity').classList.remove('hidden');
            document.getElementById('inspect-marketer-activity').classList.add('hidden');
            document.getElementById('inspect-tab-btn-affiliates').classList.add('hidden');

            // Course progress
            const stCourses = window.allEnrollments.filter(e => e.studentId === u.id);
            const coursesTbody = document.getElementById('inspect-table-student-courses');
            coursesTbody.innerHTML = '';
            stCourses.forEach(e => {
                const crs = window.allCourses.find(c => c.id === e.courseId);
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-semibold text-slate-200">${escapeHtml(crs ? crs.title : e.courseId)}</td>
                    <td class="py-2.5">
                        <div class="flex items-center gap-2">
                            <div class="w-20 bg-slate-800 rounded-full h-1.5">
                                <div class="bg-blue-500 h-1.5 rounded-full" style="width: ${e.progress}%"></div>
                            </div>
                            <span class="font-mono text-[10px]">${e.progress}%</span>
                        </div>
                    </td>
                    <td class="py-2.5 font-mono text-slate-400">${e.joinedAt ? new Date(e.joinedAt).toLocaleDateString() : '-'}</td>
                    <td class="py-2.5 text-right font-mono text-slate-300">${escapeHtml(e.status)}</td>
                `;
                coursesTbody.appendChild(tr);
            });
            if (stCourses.length === 0) {
                coursesTbody.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-slate-500">Not enrolled in any courses.</td></tr>`;
            }

            // Payments
            const stPayments = window.allPayments.filter(p => p.studentId === u.id);
            const paymentsTbody = document.getElementById('inspect-table-student-payments');
            paymentsTbody.innerHTML = '';
            stPayments.forEach(p => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900 font-sans";
                tr.innerHTML = `
                    <td class="py-2.5 font-mono text-slate-400">${p.createdAt ? new Date(p.createdAt).toLocaleDateString() : '-'}</td>
                    <td class="py-2.5 text-slate-200">${escapeHtml(p.courseTitle)}</td>
                    <td class="py-2.5">${escapeHtml(p.paymentMethod || 'Slip Upload')}</td>
                    <td class="py-2.5">
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-mono ${p.status === 'Approved' ? 'bg-emerald-500/10 text-emerald-450 border border-emerald-500/20' : (p.status === 'Rejected' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20')}">${escapeHtml(p.status)}</span>
                    </td>
                    <td class="py-2.5 text-right font-mono font-bold text-slate-300">Rs. ${Number(p.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                `;
                paymentsTbody.appendChild(tr);
            });
            if (stPayments.length === 0) {
                paymentsTbody.innerHTML = `<tr><td colspan="5" class="py-3 text-center text-slate-500">No payment slips recorded.</td></tr>`;
            }

            // Tickets
            const stTickets = window.allTickets.filter(t => t.studentId === u.id);
            const ticketsTbody = document.getElementById('inspect-table-student-tickets');
            ticketsTbody.innerHTML = '';
            stTickets.forEach(t => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-mono text-slate-400">${t.createdAt ? new Date(t.createdAt).toLocaleDateString() : '-'}</td>
                    <td class="py-2.5 text-slate-200">${escapeHtml(t.subject)}</td>
                    <td class="py-2.5"><span class="px-1.5 py-0.5 rounded text-[9px] font-mono ${t.priority === 'High' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20'}">${escapeHtml(t.priority)}</span></td>
                    <td class="py-2.5 text-right font-mono text-slate-300">${escapeHtml(t.status)}</td>
                `;
                ticketsTbody.appendChild(tr);
            });
            if (stTickets.length === 0) {
                ticketsTbody.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-slate-500">No support tickets filed.</td></tr>`;
            }

        } else if (u.role === 'Marketers') {
            document.getElementById('inspect-student-activity').classList.add('hidden');
            document.getElementById('inspect-marketer-activity').classList.remove('hidden');
            document.getElementById('inspect-tab-btn-affiliates').classList.remove('hidden');

            // Tasks
            const mktTasks = window.allMarketingTasks.filter(t => t.marketerId === u.id);
            const tasksTbody = document.getElementById('inspect-table-marketer-tasks');
            tasksTbody.innerHTML = '';
            mktTasks.forEach(t => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-semibold text-slate-200">
                        ${escapeHtml(t.title)}
                        <span class="text-[9px] text-slate-500 block font-normal">${escapeHtml(t.instructions)}</span>
                    </td>
                    <td class="py-2.5"><span class="px-1.5 py-0.5 rounded text-[9px] font-mono ${t.priority === 'High' ? 'bg-rose-500/10 text-rose-450 border border-rose-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20'}">${escapeHtml(t.priority)}</span></td>
                    <td class="py-2.5 font-mono text-slate-450">${escapeHtml(t.deadline || '-')}</td>
                    <td class="py-2.5 font-mono text-slate-300">${escapeHtml(t.status)}</td>
                    <td class="py-2.5 text-right text-slate-400 italic">${escapeHtml(t.feedback || '-')}</td>
                `;
                tasksTbody.appendChild(tr);
            });
            if (mktTasks.length === 0) {
                tasksTbody.innerHTML = `<tr><td colspan="5" class="py-3 text-center text-slate-500">No delegated marketing tasks.</td></tr>`;
            }

            // Payouts
            const mktPayouts = window.allMarketerPayouts.filter(p => p.marketerId === u.id);
            const payoutsTbody = document.getElementById('inspect-table-marketer-payouts');
            payoutsTbody.innerHTML = '';
            mktPayouts.forEach(p => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-mono text-slate-450">${p.createdAt ? new Date(p.createdAt).toLocaleDateString() : '-'}</td>
                    <td class="py-2.5 text-slate-200">
                        ${escapeHtml(p.studentName)}
                        <span class="text-[9px] text-slate-500 block font-mono">Course: ${escapeHtml(p.courseTitle)}</span>
                    </td>
                    <td class="py-2.5"><span class="px-1.5 py-0.5 rounded text-[9px] font-mono ${p.status === 'Paid' ? 'bg-emerald-500/10 text-emerald-450 border border-emerald-500/20' : (p.status === 'Rejected' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20')}">${escapeHtml(p.status)}</span></td>
                    <td class="py-2.5 text-right font-mono font-bold text-slate-300">Rs. ${Number(p.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                `;
                payoutsTbody.appendChild(tr);
            });
            if (mktPayouts.length === 0) {
                payoutsTbody.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-slate-500">No commission payouts registered.</td></tr>`;
            }

            // Withdrawals
            const mktWithdrawals = window.allWithdrawalRequests.filter(w => w.userId === u.id);
            const withdrawalsTbody = document.getElementById('inspect-table-marketer-withdrawals');
            withdrawalsTbody.innerHTML = '';
            mktWithdrawals.forEach(w => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-mono text-slate-450">${w.createdAt ? new Date(w.createdAt).toLocaleDateString() : '-'}</td>
                    <td class="py-2.5 text-slate-300 font-sans">${escapeHtml(w.bankName)} (${escapeHtml(w.bankAccountNumber)})</td>
                    <td class="py-2.5"><span class="px-1.5 py-0.5 rounded text-[9px] font-mono ${w.status === 'Approved' ? 'bg-emerald-500/10 text-emerald-450 border border-emerald-500/20' : (w.status === 'Rejected' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20')}">${escapeHtml(w.status)}</span></td>
                    <td class="py-2.5 text-right font-mono font-bold text-slate-300">Rs. ${Number(w.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                `;
                withdrawalsTbody.appendChild(tr);
            });
            if (mktWithdrawals.length === 0) {
                withdrawalsTbody.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-slate-500">No withdrawal requests filed.</td></tr>`;
            }

            // Registered Students
            const registeredSts = window.directoryUsers.filter(s => s.registeredById === u.id && s.role === 'Student');
            const stsTbody = document.getElementById('inspect-table-marketer-students');
            stsTbody.innerHTML = '';
            registeredSts.forEach(s => {
                const tr = document.createElement('tr');
                tr.className = "border-b border-slate-900";
                tr.innerHTML = `
                    <td class="py-2.5 font-semibold text-slate-200">${escapeHtml(s.fullName)}</td>
                    <td class="py-2.5 font-mono text-slate-400">${escapeHtml(s.email)}</td>
                    <td class="py-2.5 font-mono font-bold text-slate-350">${escapeHtml(s.username || '-')}</td>
                    <td class="py-2.5 text-right font-mono text-slate-500">${s.createdAt ? new Date(s.createdAt).toLocaleDateString() : '-'}</td>
                `;
                stsTbody.appendChild(tr);
            });
            if (registeredSts.length === 0) {
                stsTbody.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-slate-500">Has not registered any students yet.</td></tr>`;
            }
        }

        switchInspectTab('identity');
        document.getElementById('dir-inspect-modal').classList.remove('hidden');
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closeDirectoryInspector() {
        document.getElementById('dir-inspect-modal').classList.add('hidden');
    }

    function switchInspectTab(tabId) {
        // Hide all panes
        const panes = document.querySelectorAll('.inspect-tab-pane');
        panes.forEach(p => p.classList.add('hidden'));

        // Reset all buttons
        const buttons = [
            document.getElementById('inspect-tab-btn-identity'),
            document.getElementById('inspect-tab-btn-activity'),
            document.getElementById('inspect-tab-btn-affiliates')
        ];
        buttons.forEach(b => {
            if (b) {
                b.className = "px-4 py-2 bg-slate-900 text-slate-400 rounded hover:text-white transition";
            }
        });

        // Show active pane
        const activePane = document.getElementById('inspect-tab-content-' + tabId);
        if (activePane) activePane.classList.remove('hidden');

        // Style active button
        const activeBtn = document.getElementById('inspect-tab-btn-' + tabId);
        if (activeBtn) {
            activeBtn.className = "px-4 py-2 bg-blue-600 rounded text-white transition";
        }
    }

    // Initialize list
    document.addEventListener("DOMContentLoaded", function() {
        filterDirectory();
    });
    
    // Fallback if DOMContentLoaded has already fired
    if (document.readyState === "complete" || document.readyState === "interactive") {
        filterDirectory();
    }
</script>
