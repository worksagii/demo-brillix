<?php
/**
 * views/ops.php - Operations Manager Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$allowedFeatures = isset($settings['roleFeatures']['Operations Manager']) ? $settings['roleFeatures']['Operations Manager'] : ["enroll", "tickets", "announcements", "courses", "revenues", "slips", "marketer-commissions"];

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
$lecturerUsers = array_filter($users, function($u) { return $u['role'] === 'Lecturer'; });

?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8">
            <span class="text-xs tracking-widest text-emerald-500 font-mono block mb-1">OPERATIONS CONTROL</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none font-sans text-sm font-medium shrink-0">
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

        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Operations Account: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        <!-- Tab: Enrollments / Manual Registrations -->
        <div id="tab-content-enroll" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Manual Enrolment Registers</h1>
                <p class="text-slate-400 text-sm mt-1">Register student candidate profiles manually and modify transcript percentages directly.</p>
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
                    <h3 class="font-bold text-sm mb-2 text-white">Override Compliance Progress</h3>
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
                            <select id="course-category-f" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white">
                                <option value="Software Engineering">Software Engineering</option>
                                <option value="Information Systems">Information Systems</option>
                                <option value="Digital Marketing">Digital Marketing</option>
                                <option value="Commerce & Accounting">Commerce & Accounting</option>
                            </select>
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
                                    <span class="text-[10px] font-mono text-slate-500">Target: <?= htmlspecialchars($ann['targetRole']) ?> &bull; <?= htmlspecialchars($ann['type']) ?></span>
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
                                <option value="Marketing Team">Marketing Team Affiliates Only</option>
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

        <!-- Tab: Marketer Commissions -->
        <div id="tab-content-marketer-commissions" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Marketer Course Commissions</h1>
                <p class="text-slate-400 text-sm mt-1">Configure manual LKR commission payouts earned by affiliate marketers for each course enrollment.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Course List with Commission Info -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white">Course Commissions Registry</h3>
                    <div class="space-y-3">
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
                </div>

                <!-- Update Commission Form -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel text-xs">
                    <h3 id="commission-form-header" class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Configure Commission</h3>
                    
                    <div id="commission-editor-select-prompt" class="p-6 text-center text-slate-500 border border-dashed border-slate-850 rounded-lg">
                        <i data-lucide="percent" class="w-8 h-8 mx-auto text-slate-700 mb-2"></i>
                        <p>Select a course on the left to configure its marketer commission.</p>
                    </div>

                    <form id="commission-editor-form" onsubmit="handleCommissionSubmit(event)" class="space-y-4 hidden">
                        <input type="hidden" id="comm-course-id" />
                        <div>
                            <label class="text-slate-400 block mb-1">Course Title</label>
                            <input type="text" id="comm-course-title" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white opacity-60" readonly />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Course Price (LKR)</label>
                            <input type="text" id="comm-course-price" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white opacity-60" readonly />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Marketer Commission Payout (LKR)</label>
                            <input type="number" id="comm-marketer-amount" placeholder="e.g. 2500" class="w-full bg-slate-900 border border-slate-855 rounded px-2.5 py-2 text-white font-mono text-sm" required min="0" />
                            <p class="text-slate-500 text-[10px] mt-1">Specify the manual flat cash commission (in LKR) awarded to the marketer upon successful student payment verification.</p>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="button" onclick="cancelCommissionEditing()" class="flex-1 py-2 bg-slate-900 border border-slate-800 text-slate-400 rounded font-semibold">Cancel</button>
                            <button type="submit" class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded">Save Commission</button>
                        </div>
                    </form>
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

    // Marketer Commission settings functions
    function openCommissionEditor(course) {
        document.getElementById('commission-form-header').innerText = "Configure: " + course.title;
        document.getElementById('comm-course-id').value = course.id;
        document.getElementById('comm-course-title').value = course.title;
        document.getElementById('comm-course-price').value = "Rs. " + Number(course.price).toLocaleString();
        document.getElementById('comm-marketer-amount').value = course.marketerCommission || 0;

        document.getElementById('commission-editor-select-prompt').classList.add('hidden');
        document.getElementById('commission-editor-form').classList.remove('hidden');
    }

    function cancelCommissionEditing() {
        document.getElementById('commission-form-header').innerText = "Configure Commission";
        document.getElementById('comm-course-id').value = "";
        document.getElementById('comm-course-title').value = "";
        document.getElementById('comm-course-price').value = "";
        document.getElementById('comm-marketer-amount').value = "";

        document.getElementById('commission-editor-select-prompt').classList.remove('hidden');
        document.getElementById('commission-editor-form').classList.add('hidden');
    }

    function handleCommissionSubmit(e) {
        e.preventDefault();
        const courseId = document.getElementById('comm-course-id').value;
        const marketerCommission = document.getElementById('comm-marketer-amount').value;

        if (!courseId) return;

        fetch('api.php?action=courses&id=' + courseId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ marketerCommission: parseFloat(marketerCommission) })
        })
        .then(res => res.json())
        .then(data => {
            alert('Marketer commission configured successfully.');
            window.location.reload();
        });
    }

    // Default tab
    const defaultTab = "<?= $allowedFeatures[0] ?>";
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
                alert(data.error);
            } else {
                alert('Manual enrollment completed successfully!');
                window.location.reload();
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
            alert('Progress updated.');
            window.location.reload();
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
            alert('Broadcast announcement published successfully.');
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
                alert('Course syllabus updated successfully.');
                window.location.reload();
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
                alert('Syllabus Course created successfully.');
                window.location.reload();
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
            alert('Syllabus channel archived successfully.');
            window.location.reload();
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
                    alert('Course thumbnail uploaded successfully! Make sure to save/publish the course.');
                } else {
                    alert('Upload failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                btn.innerHTML = originalHtml;
                lucide.createIcons();
                btn.disabled = false;
                alert('Connection error. Could not upload image.');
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


</script>
