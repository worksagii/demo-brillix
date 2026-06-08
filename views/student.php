<?php
/**
 * views/student.php - Student Dashboard Template
 */

$allowedFeatures = isset($settings['roleFeatures']['Student']) ? $settings['roleFeatures']['Student'] : ["courses", "assignments", "quizzes", "billing", "referral", "help"];

// Filter data for current student
$myEnrollments = array_filter($enrollments, function($e) use ($currentUser) { return $e['studentId'] === $currentUser['id']; });
$enrolledCourseIds = array_map(function($e) { return $e['courseId']; }, $myEnrollments);
$myCourses = array_filter($courses, function($c) use ($enrolledCourseIds) { return in_array($c['id'], $enrolledCourseIds); });
$myPayments = array_filter($payments, function($p) use ($currentUser) { return $p['studentId'] === $currentUser['id']; });
$myWithdrawals = array_filter($withdrawals, function($w) use ($currentUser) { return $w['userId'] === $currentUser['id']; });
$myTickets = array_filter($tickets, function($t) use ($currentUser) { return $t['studentId'] === $currentUser['id']; });

// Affiliate summaries
$earningsPaidSum = 0;
$earningsPendingSum = 0;
foreach ($myWithdrawals as $w) {
    if ($w['status'] === 'Approved') {
        $earningsPaidSum += $w['amount'];
    } elseif ($w['status'] === 'Pending') {
        $earningsPendingSum += $w['amount'];
    }
}
$myReferralsCount = count(array_filter($referrals, function($r) use ($currentUser) { return $r['referrerId'] === $currentUser['id']; }));

?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8">
            <span class="text-xs tracking-widest text-[#10b981] font-mono block mb-1">STUDENT ECOSYSTEM</span>
            <h2 class="text-base md:text-lg font-bold truncate text-slate-100"><?= htmlspecialchars($currentUser['fullName']) ?></h2>
            <p class="text-xs text-slate-400 font-mono truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
        </div>

        <nav class="flex flex-row md:flex-col gap-2 overflow-x-auto md:overflow-x-visible pb-2 md:pb-0 scrollbar-none font-sans text-sm font-medium shrink-0">
            <?php if (in_array("courses", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('courses')"
                    id="tab-btn-courses"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="book-open" class="w-4.5 h-4.5"></i>
                    <span>My Courses</span>
                </button>
            <?php endif; ?>
            
            <?php if (in_array("assignments", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('assignments')"
                    id="tab-btn-assignments"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="file-text" class="w-4.5 h-4.5"></i>
                    <span>Homework Center</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("quizzes", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('quizzes')"
                    id="tab-btn-quizzes"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="award" class="w-4.5 h-4.5"></i>
                    <span>Quizzes & Exams</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("billing", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('billing')"
                    id="tab-btn-billing"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="dollar-sign" class="w-4.5 h-4.5"></i>
                    <span>Fees & Billing Slips</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("referral", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('referral')"
                    id="tab-btn-referral"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="share-2" class="w-4.5 h-4.5"></i>
                    <span>Affiliate Program</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("help", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('help')"
                    id="tab-btn-help"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="help-circle" class="w-4.5 h-4.5"></i>
                    <span>Support Center</span>
                </button>
            <?php endif; ?>
        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Brillix ID: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Tab: Courses -->
        <div id="tab-content-courses" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div id="courses-list-view">
                <div class="mb-6">
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Active Academic Enrollment</h1>
                    <p class="text-slate-400 text-sm mt-1">Unlock live Zoom classrooms and recorded syllabus units instantly.</p>
                </div>

                <?php if (empty($myCourses)): ?>
                    <div class="bg-slate-950 p-8 rounded-2xl border border-slate-800 text-center glass-panel">
                        <i data-lucide="alert-circle" class="mx-auto text-amber-500 mb-4 w-10 h-10"></i>
                        <h3 class="text-lg font-bold">No Active Course Subscriptions</h3>
                        <p class="text-slate-400 text-sm max-w-md mx-auto mt-2">
                            Submit a corporate bank payment slip under the <b>"Fees & Billing Slips"</b> tab to gain instant access to certified classrooms.
                        </p>
                        <button 
                            onclick="switchTab('billing')"
                            class="mt-6 px-5 py-2.5 bg-[var(--primary-brand)] rounded-lg text-sm font-semibold hover:opacity-90 inline-flex items-center gap-2 text-white"
                        >
                            <i data-lucide="dollar-sign" class="w-4 h-4"></i> Enroll In Course
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($myCourses as $course): 
                            $enroll = null;
                            foreach ($myEnrollments as $e) {
                                if ($e['courseId'] === $course['id']) {
                                    $enroll = $e;
                                    break;
                                }
                            }
                            $pct = $enroll ? $enroll['progress'] : 0;
                        ?>
                            <div class="bg-slate-950 rounded-xl overflow-hidden border border-slate-805 flex flex-col hover:border-slate-700 transition glass-panel">
                                <img src="<?= htmlspecialchars($course['thumbnailUrl']) ?>" alt="<?= htmlspecialchars($course['title']) ?>" class="w-full h-40 object-cover" />
                                <div class="p-5 flex-1 flex flex-col">
                                    <span class="text-[10px] uppercase font-mono px-2 py-1 bg-slate-900 rounded inline-block self-start text-[#10b981] mb-2"><?= htmlspecialchars($course['category']) ?></span>
                                    <h3 class="font-bold text-base leading-snug line-clamp-2 text-white"><?= htmlspecialchars($course['title']) ?></h3>
                                    <p class="text-xs text-slate-400 mt-2 line-clamp-2"><?= htmlspecialchars($course['description']) ?></p>
                                    
                                    <div class="mt-4 pt-4 border-t border-slate-800">
                                        <span class="text-xs text-slate-400 block mb-1">Progress Tracker</span>
                                        <div class="w-full bg-slate-800 rounded-full h-2">
                                            <div class="bg-[#10b981] h-2 rounded-full" style="width: <?= $pct ?>%"></div>
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] text-slate-400 mt-1 font-mono">
                                            <span><?= $pct ?>% Completed</span>
                                            <span><?= $course['lessonsCount'] ?> Modules</span>
                                        </div>
                                    </div>

                                    <?php if ($pct >= 100): ?>
                                        <div class="mt-3 p-2 bg-[#10b981]/10 rounded border border-[#10b981]/30 flex items-center justify-between text-xs">
                                            <span class="text-[#10b981] font-medium inline-flex items-center gap-1">
                                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Certified Graduate
                                            </span>
                                            <span class="text-[10px] font-mono text-slate-400">Claim Ready</span>
                                        </div>
                                    <?php endif; ?>

                                    <button 
                                        onclick="openClassroom(<?= htmlspecialchars(json_encode($course)) ?>)"
                                        class="mt-5 w-full py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs font-semibold hover:bg-slate-800 inline-flex items-center justify-center gap-2 text-white"
                                    >
                                        <i data-lucide="play" class="w-3 h-3"></i> Enter Classroom
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Classroom Player view -->
            <div id="classroom-player-view" class="hidden">
                <button 
                    onclick="closeClassroom()" 
                    class="text-xs text-slate-400 hover:text-white mb-6 inline-flex items-center gap-1"
                >
                    &larr; Return to main enrollments
                </button>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2">
                        <div class="mb-4">
                            <h1 id="class-title" class="text-xl md:text-2xl font-bold tracking-tight text-white"></h1>
                            <span id="class-lecturer" class="text-xs text-slate-400 font-mono"></span>
                        </div>

                        <!-- Video Container -->
                        <div id="class-player-container" class="bg-slate-950 p-4 rounded-xl border border-slate-800 glass-panel">
                            <span id="now-watching-header" class="text-xs text-[#10b981] font-mono block mb-2 uppercase"></span>
                            <video 
                                id="classroom-video"
                                src="" 
                                controls 
                                class="w-full rounded bg-black aspect-video mb-4"
                            ></video>
                            <div class="flex justify-between items-center">
                                <span id="video-duration" class="text-xs font-mono text-slate-400"></span>
                                <span id="video-id" class="text-xs font-mono text-slate-400"></span>
                            </div>
                        </div>

                        <!-- Zoom live widget -->
                        <div id="class-zoom-widget" class="mt-6 p-4 bg-blue-900/10 border border-blue-500/30 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 hidden">
                            <div>
                                <h4 class="text-sm font-bold text-blue-400 inline-flex items-center gap-1">
                                    <i data-lucide="video" class="w-4 h-4"></i> Online Live Broadcast Classroom
                                </h4>
                                <p id="class-zoom-schedule" class="text-xs text-slate-300 mt-1"></p>
                            </div>
                            <a 
                                id="class-zoom-link"
                                href="#" 
                                target="_blank" 
                                class="px-4 py-2 bg-blue-600 rounded-lg text-xs font-semibold hover:opacity-90 inline-flex items-center justify-center gap-1 text-white"
                            >
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Launch Zoom
                            </a>
                        </div>

                        <!-- Resource files widget -->
                        <div class="mt-8">
                            <h3 class="font-bold text-base mb-4 text-white">Lecture Resource Download Guides</h3>
                            <div id="class-resources-list" class="space-y-2"></div>
                        </div>
                    </div>

                    <!-- Syllabus lesson rail -->
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                        <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Course Modules Syllabus</h3>
                        <div id="class-lessons-rail" class="space-y-2"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Homework/Assignments -->
        <div id="tab-content-assignments" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Active Academic Assignments</h1>
                <p class="text-slate-400 text-sm mt-1">Exceed due dates to unlock official credit certificates.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($assignments as $asgn):
                    $sub = null;
                    foreach ($submissions as $s) {
                        if ($s['assignmentId'] === $asgn['id'] && $s['studentId'] === $currentUser['id']) {
                            $sub = $s;
                            break;
                        }
                    }
                    $courseTitle = $asgn['courseId'];
                    foreach ($courses as $c) {
                        if ($c['id'] === $asgn['courseId']) {
                            $courseTitle = $c['title'];
                            break;
                        }
                    }
                ?>
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-805 flex flex-col justify-between glass-panel">
                        <div>
                            <span class="text-[10px] font-mono text-slate-500 uppercase block mb-1">Course: <?= htmlspecialchars($courseTitle) ?></span>
                            <h3 class="font-bold text-base text-white"><?= htmlspecialchars($asgn['title']) ?></h3>
                            <p class="text-xs text-slate-400 mt-2"><?= htmlspecialchars($asgn['description']) ?></p>
                            
                            <div class="mt-4 flex items-center justify-between text-xs font-mono text-slate-500 bg-slate-900 p-2.5 rounded">
                                <span>Max Score: <?= $asgn['maxPoints'] ?> pts</span>
                                <span>Deadline: <?= htmlspecialchars($asgn['dueDate']) ?></span>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-800">
                            <?php if ($sub): ?>
                                <div class="p-3 bg-slate-900 rounded-lg flex items-center justify-between text-xs">
                                    <div>
                                        <span class="text-[10px] uppercase font-mono text-[#10b981] font-semibold block">Solution Lodged</span>
                                        <span class="text-slate-450">File: <?= htmlspecialchars($sub['fileUrl']) ?></span>
                                    </div>
                                    <div class="text-right">
                                        <span class="block text-[10px] text-slate-500 font-mono"><?= substr($sub['submittedAt'], 0, 10) ?></span>
                                        <?php if ($sub['status'] === 'Graded'): ?>
                                            <span class="text-amber-400 font-bold font-mono">Score: <?= $sub['grade'] ?>/<?= $asgn['maxPoints'] ?></span>
                                        <?php else: ?>
                                            <span class="text-blue-400 italic">Pending Grading</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <button 
                                    onclick="triggerSubmitAssignment(<?= htmlspecialchars(json_encode($asgn)) ?>)"
                                    class="w-full py-2 bg-[var(--primary-brand)] hover:opacity-90 rounded-lg text-xs font-semibold inline-flex items-center justify-center gap-2 text-white"
                                >
                                    <i data-lucide="upload" class="w-4 h-4"></i> Dispatch Assessment Solution
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Upload drawer modal -->
            <div id="assignment-modal" class="fixed inset-0 bg-black/75 flex items-center justify-center p-4 z-50 hidden">
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 w-full max-w-md glass-panel">
                    <h3 id="asg-modal-title" class="font-bold text-base mb-2 text-white"></h3>
                    <p class="text-xs text-slate-400 mb-4">Please specify a solution path or artifact name (ZIP/PDF format).</p>
                    
                    <form onsubmit="handleAssignmentUploadSubmit(event)" class="space-y-4">
                        <input type="hidden" id="asg-modal-id" />
                        <div>
                            <label class="text-xs text-slate-400 block mb-1">Solution File Reference</label>
                            <input 
                                type="text" 
                                id="asg-modal-file" 
                                placeholder="e.g., student_assignment_brx.zip" 
                                class="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-xs text-white focus:ring-1 focus:ring-blue-500"
                                required
                            />
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button 
                                type="button" 
                                onclick="closeAssignmentModal()" 
                                class="px-4 py-2 bg-slate-900 border border-slate-800 text-xs text-slate-400 rounded hover:text-white"
                            >
                                Cancel
                            </button>
                            <button 
                                type="submit" 
                                class="px-4 py-2 bg-[#10b981] text-xs font-bold text-white rounded hover:opacity-90"
                            >
                                Settle Upload
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Quizzes -->
        <div id="tab-content-quizzes" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Examinations & Competency Quizzes</h1>
                <p class="text-slate-400 text-sm mt-1">Achieve over 70% average score in terminal exams to trigger academic certifications.</p>
            </div>

            <div id="quizzes-list-view" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($quizzes as $quiz):
                    $courseTitle = $quiz['courseId'];
                    foreach ($courses as $c) {
                        if ($c['id'] === $quiz['courseId']) {
                            $courseTitle = $c['title'];
                            break;
                        }
                    }
                    $isExam = isset($quiz['isExam']) && $quiz['isExam'];
                ?>
                    <div class="bg-slate-950 p-6 rounded-xl border border-slate-805 flex flex-col justify-between glass-panel">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[10px] font-mono text-slate-500 uppercase">Course: <?= htmlspecialchars($courseTitle) ?></span>
                                <?php if ($isExam): ?>
                                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-rose-500 px-2 py-0.5 bg-rose-500/10 border border-rose-500/20 rounded">Major Exam</span>
                                <?php else: ?>
                                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-amber-500 px-2 py-0.5 bg-amber-500/10 border border-amber-500/20 rounded">Unit Quiz</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="font-bold text-base mt-2 text-white"><?= htmlspecialchars($quiz['title']) ?></h3>
                            <p class="text-xs text-slate-400 mt-2 font-mono">Contains <?= count($quiz['questions']) ?> Analytical Questions</p>
                        </div>

                        <button 
                            onclick="startQuiz(<?= htmlspecialchars(json_encode($quiz)) ?>)"
                            class="mt-6 w-full py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs font-semibold hover:bg-slate-800 inline-flex items-center justify-center gap-1 text-white"
                        >
                            <i data-lucide="award" class="w-4 h-4"></i> Start Assessment
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Active quiz view -->
            <div id="quiz-pane-view" class="bg-slate-950 p-6 rounded-xl border border-slate-800 max-w-2xl mx-auto hidden glass-panel">
                <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-6">
                    <div>
                        <h3 id="quiz-run-title" class="font-bold text-lg text-white"></h3>
                        <span id="quiz-run-subtitle" class="text-xs text-slate-400"></span>
                    </div>
                    <button 
                        onclick="exitQuiz()" 
                        class="text-xs text-slate-400 hover:text-white font-semibold"
                    >
                        Cancel / Exit
                    </button>
                </div>

                <div id="quiz-questions-box" class="space-y-6"></div>

                <button 
                    onclick="submitQuizAnswers()"
                    class="w-full py-2.5 bg-emerald-600 hover:opacity-90 text-slate-950 font-bold rounded-lg text-xs font-semibold mt-4 uppercase tracking-wider"
                >
                    Process Final Answers
                </button>
            </div>

            <!-- Quiz Result View -->
            <div id="quiz-result-view" class="bg-slate-950 p-6 rounded-xl border border-slate-800 max-w-md mx-auto hidden text-center glass-panel">
                <div id="quiz-result-icon"></div>
                <h4 class="text-lg font-bold text-white mt-4">Quiz Performance Result Logged</h4>
                <p id="quiz-result-score" class="text-3xl font-black mt-2 font-mono"></p>
                <p id="quiz-result-feedback" class="text-xs text-slate-400 mt-3"></p>
                <button 
                    onclick="exitQuiz()"
                    class="mt-6 px-5 py-2 bg-slate-900 border border-slate-800 rounded text-xs font-medium text-slate-300 hover:text-white"
                >
                    Return to Syllabus Exams List
                </button>
            </div>
        </div>

        <!-- Tab: Billing -->
        <div id="tab-content-billing" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Fees, Installments & Bank Slips</h1>
                <p class="text-slate-400 text-sm mt-1">Upload verified bank wire slip images to authenticate manual enrollments instantly.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Payment Upload Form -->
                <div class="lg:col-span-1 bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-805 pb-3 text-white">Submit Fee Wire Slip</h3>
                    
                    <div id="billing-alert-error" class="hidden p-2.5 bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400 rounded mb-4 font-mono"></div>
                    <div id="billing-alert-success" class="hidden p-2.5 bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-400 rounded mb-4 font-mono"></div>

                    <form onsubmit="handlePaymentUpload(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Target Study Course</label>
                            <select id="slip-course" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white focus:ring-1 focus:ring-blue-500" required>
                                <option value="">&mdash; Choose Course Syllabus &mdash;</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?> (Rs. <?= number_format($c['price']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1">Wire Method</label>
                            <select id="slip-method" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white focus:ring-1 focus:ring-blue-500" required>
                                <option value="">&mdash; Select Method Matrix &mdash;</option>
                                <?php foreach (isset($settings['paymentMethods']) ? $settings['paymentMethods'] : [] as $m): ?>
                                    <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1">Paying Bank Name</label>
                            <input type="text" id="slip-bank" placeholder="e.g. Commercial Bank of Ceylon" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-slate-400 block mb-1">Transferred Amount</label>
                                <input type="number" id="slip-amount" placeholder="LKR Rs." class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white" required />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Payment Type</label>
                                <select id="slip-type" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                    <option value="Full">Full Payment</option>
                                    <option value="Installment">Installment Mode</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1">Wire Slip Receipt Image/File</label>
                            <div class="flex gap-2">
                                <input type="text" id="slip-file" placeholder="slip_receipt_1002.jpg" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                                <button type="button" onclick="document.getElementById('slip-file-upload-input').click()" class="px-3 py-2 bg-slate-800 hover:bg-slate-750 border border-slate-700 text-xs rounded text-slate-200 whitespace-nowrap flex items-center gap-1.5 transition">
                                    <i data-lucide="upload" class="w-3.5 h-3.5 text-blue-400"></i>
                                    <span>Upload</span>
                                </button>
                                <input type="file" id="slip-file-upload-input" accept="image/*" class="hidden" onchange="uploadStudentSlip(this)" />
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-[var(--primary-brand)] text-white hover:opacity-90 font-semibold rounded text-xs uppercase tracking-wider">
                            Dispatch Payment Record
                        </button>
                    </form>
                </div>

                <!-- Billings statements -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                        <h3 class="font-bold text-sm mb-4 text-white">Official Bank Accounts Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach (isset($settings['bankAccounts']) ? $settings['bankAccounts'] : [] as $b): ?>
                                <div class="p-3 bg-slate-900 rounded border border-slate-800 text-xs space-y-1">
                                    <span class="font-bold text-[#3b82f6] text-sm"><?= htmlspecialchars($b['bankName']) ?></span>
                                    <p class="text-slate-400 font-mono">Account No: <b class="text-white"><?= htmlspecialchars($b['accountNumber']) ?></b></p>
                                    <p class="text-slate-400 font-mono">Holder: <?= htmlspecialchars($b['accountHolder']) ?></p>
                                    <p class="text-slate-500 font-mono text-[10px] uppercase">Branch: <?= htmlspecialchars($b['branch']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Payments Log Ledger -->
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                        <h3 class="font-bold text-sm mb-4 text-white">Payments Slip History Ledger</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead>
                                    <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                        <th class="py-2.5">Invoice ID</th>
                                        <th class="py-2.5">Course Syllabus</th>
                                        <th class="py-2.5">Method</th>
                                        <th class="py-2.5">Type</th>
                                        <th class="py-2.5">Value</th>
                                        <th class="py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800">
                                    <?php foreach ($myPayments as $p): ?>
                                        <tr class="hover:bg-slate-900/50 transition">
                                            <td class="py-3 font-mono font-bold"><?= htmlspecialchars($p['id']) ?></td>
                                            <td class="py-3"><?= htmlspecialchars($p['courseTitle']) ?></td>
                                            <td class="py-3 font-mono"><?= htmlspecialchars($p['paymentMethod']) ?></td>
                                            <td class="py-3"><?= htmlspecialchars($p['paymentType']) ?></td>
                                            <td class="py-3 font-mono font-bold">Rs. <?= number_format($p['amount']) ?></td>
                                            <td class="py-3">
                                                <?php if ($p['status'] === 'Approved'): ?>
                                                    <span class="text-[#10b981] font-semibold bg-[#10b981]/10 px-2 py-0.5 border border-[#10b981]/20 rounded">Verified</span>
                                                <?php elseif ($p['status'] === 'Rejected'): ?>
                                                    <span class="text-rose-400 font-semibold bg-rose-500/10 px-2 py-0.5 border border-rose-500/20 rounded">Rejected</span>
                                                <?php else: ?>
                                                    <span class="text-amber-400 font-semibold bg-amber-500/10 px-2 py-0.5 border border-amber-500/20 rounded">Awaiting Audit</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($myPayments)): ?>
                                        <tr><td colspan="6" class="py-4 text-center text-slate-500">No payment transaction records submitted.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Affiliate Referral -->
        <div id="tab-content-referral" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Student Affiliate & Referral Program</h1>
                <p class="text-slate-400 text-sm mt-1">Receive <?= isset($settings['commissionPercentageStudent']) ? $settings['commissionPercentageStudent'] : 10 ?>% commission payouts instantly when referred candidates complete enrollments.</p>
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
                            <input type="text" id="payout-holder" placeholder="e.g. S. M. Gunathilake" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-500 text-slate-950 font-bold rounded text-xs uppercase tracking-wider">
                            Settle Claim Ledger
                        </button>
                    </form>
                </div>

                <!-- referral logs and claim lists -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                        <h3 class="font-bold text-sm mb-2 text-white">Your Onboarding Affiliate Link</h3>
                        <p class="text-xs text-slate-400 mb-4">Share this link. When students sign up, they automatically register under your name.</p>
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

        <!-- Tab: Help Desk -->
        <div id="tab-content-help" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-6">
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Student Support Center</h1>
                <p class="text-slate-400 text-sm mt-1">Lodge priority support tickets directly to Brillix Operations Desk.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Submit ticket form -->
                <div class="lg:col-span-1 bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 text-white">Lodge Support Ticket</h3>
                    <form onsubmit="handleTicketSubmit(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Issue Subject Title</label>
                            <input type="text" id="tkt-subject" placeholder="e.g. Zoom Attendance mismatch" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Priority Matrix</label>
                            <select id="tkt-priority" class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white">
                                <option value="Low">Low (General Query)</option>
                                <option value="Medium">Medium (Account Action)</option>
                                <option value="High">High (Immediate Security)</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Detailed Message Explanations</label>
                            <textarea id="tkt-message" rows="4" placeholder="Type case parameters..." class="w-full bg-slate-900 border border-slate-800 rounded p-2.5 text-white" required></textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-[var(--primary-brand)] text-white hover:opacity-90 font-semibold rounded text-xs uppercase tracking-wider">
                            File Support Ticket
                        </button>
                    </form>
                </div>

                <!-- Ticket listings -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                        <h3 class="font-bold text-sm mb-4 text-white">Active Support Cases Logs</h3>
                        
                        <div class="space-y-3" id="tickets-history-ledger">
                            <?php foreach ($myTickets as $t): ?>
                                <div onclick="openTicketReplies(<?= htmlspecialchars(json_encode($t)) ?>)" class="p-4 bg-slate-900 rounded border border-slate-800 hover:border-slate-600 transition cursor-pointer flex justify-between items-center">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-200"><?= htmlspecialchars($t['subject']) ?></span>
                                            <span class="text-[9px] uppercase font-mono px-1.5 py-0.5 rounded <?= $t['priority'] === 'High' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-slate-800 text-slate-400' ?>"><?= $t['priority'] ?></span>
                                        </div>
                                        <span class="text-[10px] text-slate-500 font-mono block mt-1">Lodge ID: <?= htmlspecialchars($t['id']) ?> &bull; Logged <?= substr($t['createdAt'], 0, 10) ?></span>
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
                            <?php if (empty($myTickets)): ?>
                                <p class="text-xs text-slate-500 text-center py-6">No active support ticket records submitted.</p>
                            <?php endif; ?>
                        </div>
                    </div>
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

                    <!-- Chat contents -->
                    <div id="ticket-modal-replies" class="flex-1 overflow-y-auto space-y-3 py-2 pr-1 select-text"></div>

                    <!-- Input form -->
                    <form onsubmit="handleTicketReply(event)" class="mt-4 pt-3 border-t border-slate-800 flex gap-2 shrink-0">
                        <input type="text" id="ticket-reply-msg" placeholder="Write message parameters..." class="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-xs text-white" required />
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-xs font-bold text-white rounded hover:opacity-90"><i data-lucide="send" class="w-4 h-4"></i></button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // Setup referral affiliate link value
    const refCode = "<?= htmlspecialchars(isset($currentUser['referralCode']) ? $currentUser['referralCode'] : '') ?>";
    const appUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
    const affiliateInput = document.getElementById('affiliate-link-input');
    if (affiliateInput) {
        affiliateInput.value = appUrl + "?ref=" + refCode;
    }

    // Tab switcher logic
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabBtns = document.querySelectorAll('.tab-btn');

    function switchTab(tabId) {
        tabPanes.forEach(p => p.classList.add('hidden'));
        tabBtns.forEach(b => {
            b.classList.remove('bg-[var(--primary-brand)]', 'text-white', 'shadow-md');
            b.classList.add('text-slate-400');
        });

        const activePane = document.getElementById('tab-content-' + tabId);
        if (activePane) {
            activePane.classList.remove('hidden');
        }

        const activeBtn = document.getElementById('tab-btn-' + tabId);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-400');
            activeBtn.classList.add('bg-[var(--primary-brand)]', 'text-white', 'shadow-md');
        }

        // Close details if changing tabs
        closeClassroom();
    }

    // Default tab trigger
    const defaultTab = "<?= $allowedFeatures[0] ?>";
    switchTab(defaultTab);

    // Dynamic classroom router variables
    let allLessons = <?= json_encode($lessons) ?>;
    let allResources = <?= json_encode($resources) ?>;

    function openClassroom(course) {
        document.getElementById('courses-list-view').classList.add('hidden');
        const container = document.getElementById('classroom-player-view');
        container.classList.remove('hidden');

        document.getElementById('class-title').innerText = course.title;
        document.getElementById('class-lecturer').innerText = "Lecturer Account: " + course.lecturerName;

        // Zoom links
        const zoomWidget = document.getElementById('class-zoom-widget');
        if (course.zoomLink && course.zoomLink !== '') {
            zoomWidget.classList.remove('hidden');
            document.getElementById('class-zoom-schedule').innerText = course.zoomSchedule || "Scheduled on regular calendar matrices.";
            document.getElementById('class-zoom-link').href = course.zoomLink;
        } else {
            zoomWidget.classList.add('hidden');
        }

        // Fetch course lessons
        const cLessons = allLessons.filter(l => l.courseId === course.id);
        const rail = document.getElementById('class-lessons-rail');
        rail.innerHTML = '';
        
        cLessons.forEach(l => {
            const btn = document.createElement('button');
            btn.className = `w-full p-3 rounded-lg text-left text-xs transition duration-150 flex items-center justify-between border border-slate-800 text-slate-400 hover:text-white hover:bg-slate-900 class-lesson-btn`;
            btn.id = 'lesson-btn-' + l.id;
            btn.onclick = () => loadVideo(l);
            btn.innerHTML = `
                <div>
                    <p class="font-medium line-clamp-1">Unit ${l.order}: ${l.title}</p>
                    <span class="text-[10px] font-mono text-slate-500 mt-1 block">Duration: ${l.duration} mins</span>
                </div>
                <i data-lucide="play" class="w-3.5 h-3.5 text-slate-500"></i>
            `;
            rail.appendChild(btn);
        });

        // Resources list
        const cResources = allResources.filter(r => r.courseId === course.id);
        const resBox = document.getElementById('class-resources-list');
        resBox.innerHTML = '';
        if (cResources.length === 0) {
            resBox.innerHTML = '<p class="text-xs text-slate-500">No additional digital guides published for this study track.</p>';
        } else {
            cResources.forEach(res => {
                const item = document.createElement('div');
                item.className = 'p-3 bg-slate-950 rounded-lg border border-slate-800 flex items-center justify-between text-xs glass-panel';
                item.innerHTML = `
                    <div class="flex items-center gap-2">
                        <i data-lucide="file-text" class="text-amber-500 w-4 h-4"></i>
                        <div>
                            <p class="font-medium">${res.title}</p>
                            <span class="text-[10px] text-slate-500 font-mono">Format: ${res.type} &bull; Shared ${res.uploadedAt.slice(0,10)}</span>
                        </div>
                    </div>
                    <a href="${res.url}" class="text-[#3b82f6] font-mono hover:underline inline-flex items-center gap-1">Download &rarr;</a>
                `;
                resBox.appendChild(item);
            });
        }

        // Auto Watch First Lesson
        if (cLessons.length > 0) {
            loadVideo(cLessons[0]);
        } else {
            document.getElementById('class-player-container').classList.add('hidden');
        }

        lucide.createIcons();
    }

    function closeClassroom() {
        document.getElementById('classroom-player-view').classList.add('hidden');
        document.getElementById('courses-list-view').classList.remove('hidden');
        const video = document.getElementById('classroom-video');
        if (video) {
            video.src = "";
        }
    }

    function loadVideo(lesson) {
        document.getElementById('class-player-container').classList.remove('hidden');
        document.getElementById('now-watching-header').innerText = `NOW WATCHING • Unit ${lesson.order}: ${lesson.title}`;
        
        const video = document.getElementById('classroom-video');
        video.src = lesson.videoUrl;
        
        document.getElementById('video-duration').innerText = "Duration: " + lesson.duration + " Mins";
        document.getElementById('video-id').innerText = "Lesson ID: " + lesson.id;

        // Reset class buttons active state
        document.querySelectorAll('.class-lesson-btn').forEach(btn => {
            btn.className = "w-full p-3 rounded-lg text-left text-xs transition duration-150 flex items-center justify-between border border-slate-800 text-slate-400 hover:text-white hover:bg-slate-900 class-lesson-btn";
        });
        
        const activeBtn = document.getElementById('lesson-btn-' + lesson.id);
        if (activeBtn) {
            activeBtn.className = "w-full p-3 rounded-lg text-left text-xs transition duration-150 flex items-center justify-between bg-[var(--primary-brand)]/10 border border-[var(--primary-brand)] text-white class-lesson-btn";
        }
    }

    // Homework upload Drawer triggers
    function triggerSubmitAssignment(asgn) {
        document.getElementById('assignment-modal').classList.remove('hidden');
        document.getElementById('asg-modal-title').innerText = "Upload: " + asgn.title;
        document.getElementById('asg-modal-id').value = asgn.id;
    }

    function closeAssignmentModal() {
        document.getElementById('assignment-modal').classList.add('hidden');
    }

    function handleAssignmentUploadSubmit(e) {
        e.preventDefault();
        const assignmentId = document.getElementById('asg-modal-id').value;
        const fileUrl = document.getElementById('asg-modal-file').value;

        fetch('api.php?action=submissions', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ assignmentId, fileUrl })
        })
        .then(res => res.json())
        .then(data => {
            alert('Assignment successfully submitted to Lecturer feedback queue!');
            window.location.reload();
        });
    }

    // Quizzes logic
    let quizRun = null;
    let quizAnswers = {};

    function startQuiz(quiz) {
        document.getElementById('quizzes-list-view').classList.add('hidden');
        document.getElementById('quiz-pane-view').classList.remove('hidden');
        document.getElementById('quiz-result-view').classList.add('hidden');

        quizRun = quiz;
        quizAnswers = {};

        document.getElementById('quiz-run-title').innerText = quiz.title;
        document.getElementById('quiz-run-subtitle').innerText = quiz.isExam ? "Major Term Exam Panel" : "Regular Study Quiz Module";

        const qBox = document.getElementById('quiz-questions-box');
        qBox.innerHTML = '';
        quiz.questions.forEach((q, idx) => {
            const block = document.createElement('div');
            block.className = 'p-4 bg-slate-900 rounded-lg border border-slate-800';
            
            let choicesHtml = '';
            q.options.forEach((opt, oidx) => {
                choicesHtml += `
                    <button 
                        type="button" 
                        id="quiz-btn-${idx}-${oidx}"
                        onclick="selectQuizOption(${idx}, ${oidx})"
                        class="quiz-opt-btn-${idx} w-full p-2.5 rounded text-left text-xs text-slate-300 border bg-slate-955 border-slate-850 hover:bg-slate-800 transition"
                    >
                        ${opt}
                    </button>
                `;
            });

            block.innerHTML = `
                <p class="text-xs font-semibold mb-3 font-mono">${idx + 1}. ${q.question}</p>
                <div class="space-y-2">${choicesHtml}</div>
            `;
            qBox.appendChild(block);
        });
    }

    function selectQuizOption(qidx, oidx) {
        quizAnswers[qidx] = oidx;
        // reset buttons in this question row
        document.querySelectorAll('.quiz-opt-btn-' + qidx).forEach(btn => {
            btn.className = `quiz-opt-btn-${qidx} w-full p-2.5 rounded text-left text-xs text-slate-300 border bg-slate-955 border-slate-850 hover:bg-slate-800 transition`;
        });
        
        const activeBtn = document.getElementById(`quiz-btn-${qidx}-${oidx}`);
        if (activeBtn) {
            activeBtn.className = `quiz-opt-btn-${qidx} w-full p-2.5 rounded text-left text-xs border bg-[var(--primary-brand)]/10 border-[var(--primary-brand)] text-white transition`;
        }
    }

    function submitQuizAnswers() {
        if (!quizRun) return;
        
        // Validation check
        if (Object.keys(quizAnswers).length < quizRun.questions.length) {
            alert('Please complete all questions before processing answers.');
            return;
        }

        let correctCount = 0;
        quizRun.questions.forEach((q, idx) => {
            if (quizAnswers[idx] === q.correctAnswerIndex) {
                correctCount++;
            }
        });

        const scorePct = Math.round((correctCount / quizRun.questions.length) * 100);
        const passed = scorePct >= 70;

        document.getElementById('quiz-pane-view').classList.add('hidden');
        document.getElementById('quiz-result-view').classList.remove('hidden');

        document.getElementById('quiz-result-score').innerText = `Score: ${scorePct}%`;
        document.getElementById('quiz-result-score').style.color = passed ? '#10b981' : '#f43f5e';

        const resultIcon = document.getElementById('quiz-result-icon');
        const feedback = document.getElementById('quiz-result-feedback');

        if (passed) {
            resultIcon.innerHTML = '<i data-lucide="check-circle-2" class="mx-auto text-emerald-500 w-12 h-12"></i>';
            feedback.innerText = "Institutional credits recorded. Syllabus compliance progress has been incremented (+25% COMPLETED)!";
            
            // Send API call to increment enrollment progress
            // First find my enrollment for this course
            const enrollmentsList = <?= json_encode($myEnrollments) ?>;
            const myEnroll = enrollmentsList.find(e => e.courseId === quizRun.courseId);
            if (myEnroll) {
                const nextProgress = Math.min(100, myEnroll.progress + 25);
                fetch('api.php?action=enrollments&id=' + myEnroll.id, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ progress: nextProgress })
                });
            }
        } else {
            resultIcon.innerHTML = '<i data-lucide="alert-circle" class="mx-auto text-rose-500 w-12 h-12"></i>';
            feedback.innerText = "Score fell beneath compliance margin (70%). Restudy resources carefully and retry.";
        }

        lucide.createIcons();
    }

    function exitQuiz() {
        document.getElementById('quizzes-list-view').classList.remove('hidden');
        document.getElementById('quiz-pane-view').classList.add('hidden');
        document.getElementById('quiz-result-view').classList.add('hidden');
        quizRun = null;
    }

    // Billing upload handlers
    function handlePaymentUpload(e) {
        e.preventDefault();
        const courseId = document.getElementById('slip-course').value;
        const paymentMethod = document.getElementById('slip-method').value;
        const bankName = document.getElementById('slip-bank').value;
        const amount = document.getElementById('slip-amount').value;
        const paymentType = document.getElementById('slip-type').value;
        const slipUrl = document.getElementById('slip-file').value;

        const errAlert = document.getElementById('billing-alert-error');
        const succAlert = document.getElementById('billing-alert-success');
        errAlert.classList.add('hidden');
        succAlert.classList.add('hidden');

        fetch('api.php?action=payments', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ courseId, paymentMethod, bankName, amount, paymentType, slipUrl })
        })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                errAlert.innerText = data.error;
                errAlert.classList.remove('hidden');
            } else {
                succAlert.innerText = "Your bank transfer record slip has been logged. Automated accounting will verify within 4 business hours.";
                succAlert.classList.remove('hidden');
                document.getElementById('slip-course').value = "";
                document.getElementById('slip-amount').value = "";
                document.getElementById('slip-file').value = "";
            }
        });
    }

    // Payout request handlers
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

    // Ticket systems
    function handleTicketSubmit(e) {
        e.preventDefault();
        const subject = document.getElementById('tkt-subject').value;
        const message = document.getElementById('tkt-message').value;
        const priority = document.getElementById('tkt-priority').value;

        fetch('api.php?action=tickets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ subject, message, priority })
        })
        .then(res => res.json())
        .then(data => {
            alert("Support ticket successfully logged. High-priority cases are routed to Operations Team immediately.");
            window.location.reload();
        });
    }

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
                    ? 'bg-blue-600/10 border border-blue-500/20 self-end ml-auto' 
                    : 'bg-slate-900 border border-slate-800 self-start mr-auto'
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
        
        // Auto scroll to bottom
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

    function uploadStudentSlip(input) {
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
                    document.getElementById('slip-file').value = data.url;
                    alert('Receipt slip uploaded successfully! Make sure to dispatch the payment record.');
                } else {
                    alert('Upload failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                btn.innerHTML = originalHtml;
                lucide.createIcons();
                btn.disabled = false;
                alert('Connection error. Could not upload slip.');
            });
        };
        reader.readAsDataURL(file);
    }
</script>
