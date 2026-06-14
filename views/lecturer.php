<?php
/**
 * views/lecturer.php - Lecturer Dashboard template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}

$allowedFeatures = isset($settings['roleFeatures']['Lecturer']) ? $settings['roleFeatures']['Lecturer'] : ["courses", "assignments", "grading", "attendance"];

// Filter data for current lecturer
$myCourses = array_filter($courses, function($c) use ($currentUser) { return $c['lecturerId'] === $currentUser['id']; });
$myCourseIds = array_map(function($c) { return $c['id']; }, $myCourses);
$myLessons = array_filter($lessons, function($l) use ($myCourseIds) { return in_array($l['courseId'], $myCourseIds); });
$myResources = array_filter($resources, function($r) use ($myCourseIds) { return in_array($r['courseId'], $myCourseIds); });
$myAssignments = array_filter($assignments, function($a) use ($myCourseIds) { return in_array($a['courseId'], $myCourseIds); });

$mySubmissions = [];
foreach ($submissions as $sub) {
    foreach ($myAssignments as $asgn) {
        if ($sub['assignmentId'] === $asgn['id']) {
            $mySubmissions[] = $sub;
            break;
        }
    }
}

// Lecturer financial calculations
$salaries = isset($db['salaries']) ? $db['salaries'] : [];
$mySalaries = array_filter($salaries, function($s) use ($currentUser) {
    return $s['lecturerId'] === $currentUser['id'];
});
$lecturerTotalIncome = 0;
$lecturerTotalPayout = 0;
foreach ($mySalaries as $sal) {
    $lecturerTotalIncome += (float)$sal['amount'];
    if ($sal['status'] === 'Paid') {
        $lecturerTotalPayout += (float)$sal['amount'];
    }
}

// Lecturer session logs
$sessionLogs = isset($db['session_logs']) ? $db['session_logs'] : [];
$mySessionLogs = array_filter($sessionLogs, function($l) use ($currentUser) {
    return $l['lecturerId'] === $currentUser['id'];
});
?>
<div class="w-full flex-1 flex flex-col md:flex-row min-h-0 bg-slate-900 text-slate-100">
    <!-- Sidebar navigation -->
    <div class="w-full md:w-64 bg-slate-950 p-4 md:p-6 flex flex-col border-b md:border-b-0 md:border-r border-slate-800 md:shrink-0">
        <div class="mb-4 md:mb-8">
            <span class="text-xs tracking-widest text-blue-500 font-mono block mb-1">FACULTY PORTAL</span>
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
                    <span>My Courses & Lessons</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("assignments", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('assignments')"
                    id="tab-btn-assignments"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="pen-tool" class="w-4.5 h-4.5"></i>
                    <span>Assignments Hub</span>
                </button>
            <?php endif; ?>

            <?php if (in_array("grading", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('grading')"
                    id="tab-btn-grading"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="clipboard-list" class="w-4.5 h-4.5"></i>
                    <span>Grading Console</span>
                    <?php 
                    $pendingGrading = count(array_filter($mySubmissions, function($s) { return $s['status'] === 'Pending'; }));
                    if ($pendingGrading > 0): ?>
                        <span class="ml-auto bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.5 rounded-full"><?= $pendingGrading ?></span>
                    <?php endif; ?>
                </button>
            <?php endif; ?>

            <?php if (in_array("attendance", $allowedFeatures)): ?>
                <button 
                    onclick="switchTab('attendance')"
                    id="tab-btn-attendance"
                    class="tab-btn flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition whitespace-nowrap shrink-0"
                >
                    <i data-lucide="calendar" class="w-4.5 h-4.5"></i>
                    <span>Session Logs</span>
                </button>
            <?php endif; ?>
        </nav>

        <div class="hidden md:block mt-auto pt-6 border-t border-slate-800 text-center">
            <p class="text-[10px] text-slate-500 font-mono">Faculty ID: <?= htmlspecialchars($currentUser['id']) ?></p>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-1 min-w-0 overflow-y-auto bg-slate-900">
        
        <!-- Tab: Courses -->
        <div id="tab-content-courses" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Active Faculty Classrooms</h1>
                    <p class="text-slate-400 text-sm mt-1">Deploy unlimited lessons, video recordings, Zoom codes, and PDFs for your courses.</p>
                </div>
                <!-- Lecturer Earnings Metrics -->
                <div class="flex gap-4">
                    <div class="p-4 bg-gradient-to-br from-blue-950/40 to-slate-950/50 border border-slate-800 rounded-xl glass-panel w-44">
                        <span class="text-[10px] text-slate-500 font-mono block uppercase">Total Accrued Income</span>
                        <span class="text-lg font-bold text-white">Rs. <?= number_format($lecturerTotalIncome, 2) ?></span>
                    </div>
                    <div class="p-4 bg-gradient-to-br from-emerald-950/40 to-slate-950/50 border border-slate-800 rounded-xl glass-panel w-44">
                        <span class="text-[10px] text-slate-500 font-mono block uppercase">Total Disbursed Payout</span>
                        <span class="text-lg font-bold text-white">Rs. <?= number_format($lecturerTotalPayout, 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Courses list -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300 flex items-center gap-2"><i data-lucide="layout-grid" class="w-4.5 h-4.5"></i> Registered Syllabuses</h3>
                    <?php foreach ($myCourses as $c): ?>
                        <div class="p-5 bg-slate-950 rounded-xl border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4 glass-panel">
                            <div class="flex gap-4">
                                <img src="<?= htmlspecialchars(!empty($c['thumbnailUrl']) ? $c['thumbnailUrl'] : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600') ?>" alt="<?= htmlspecialchars($c['title']) ?>" class="w-16 h-16 rounded object-cover border border-slate-800" />
                                <div>
                                    <span class="text-[10px] uppercase font-mono px-2 py-0.5 bg-slate-900 text-blue-400 rounded inline-block mb-1"><?= htmlspecialchars($c['category']) ?></span>
                                    <h4 class="font-bold text-sm text-slate-100"><?= htmlspecialchars($c['title']) ?></h4>
                                    <p class="text-xs text-slate-400 font-mono">Course Fee: Rs. <?= number_format($c['price']) ?> &bull; Course ID: <?= htmlspecialchars($c['id']) ?></p>
                                </div>
                            </div>
                            <div class="text-right whitespace-nowrap">
                                <span class="text-xs font-mono text-slate-400 block"><?= count(array_filter($myLessons, function($l) use ($c) { return $l['courseId'] === $c['id']; })) ?> units uploaded</span>
                                <span class="text-[10px] font-mono text-slate-500 block mt-1"><?= count(array_filter($myResources, function($r) use ($c) { return $r['courseId'] === $c['id']; })) ?> PDF downloads</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($myCourses)): ?>
                        <p class="text-xs text-slate-500">No active syllabus channels attributed to your account.</p>
                    <?php endif; ?>
                </div>

                <!-- Form Course -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5"><i data-lucide="plus-circle" class="w-4 h-4"></i> Deploy New Syllabus</h3>
                    <form onsubmit="handleCreateCourse(event)" class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Course Title</label>
                            <input type="text" id="course-title" placeholder="e.g. Advanced AI Engine Designs" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white placeholder-slate-500" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Price bracket (LKR)</label>
                            <input type="number" id="course-price" placeholder="e.g. 55000" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Category Domain</label>
                            <select id="course-category" class="w-full bg-slate-900 border border-slate-855 rounded px-2.5 py-2 text-white">
                                <option value="Software Engineering">Software Engineering</option>
                                <option value="Information Systems">Information Systems</option>
                                <option value="Digital Marketing">Digital Marketing</option>
                                <option value="Commerce & Accounting">Commerce & Accounting</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Thumbnail Cover URL (Optional)</label>
                            <input type="text" id="course-thumbnail" placeholder="Image URL" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Zoom Classroom URL</label>
                            <input type="text" id="course-zoom" placeholder="e.g. https://zoom.us/j/942abc" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Live Schedule Description</label>
                            <input type="text" id="course-schedule" placeholder="e.g. Every Saturday 6:00 PM" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Syllabus Overview Brief</label>
                            <textarea id="course-description" rows="3" placeholder="Curriculum overview..." class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white"></textarea>
                        </div>
                        <button type="submit" class="w-full py-2 bg-blue-600 hover:bg-blue-500 rounded font-semibold text-white uppercase tracking-wide">Publish Course</button>
                    </form>
                </div>
            </div>

            <!-- Upload elements -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-6 border-t border-slate-800">
                <!-- Add Lesson -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5"><i data-lucide="video" class="w-4 h-4"></i> Upload Video Lecture Unit</h3>
                    <form onsubmit="handleCreateLesson(event)" class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Target Class Track</label>
                            <select id="lesson-course-id" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Choose Target Syllabus &mdash;</option>
                                <?php foreach ($myCourses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Unit Lesson Title</label>
                            <input type="text" id="lesson-title" placeholder="e.g., Unit 5: Authentication Routing" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">MP4/Stream Source URL</label>
                            <input type="text" id="lesson-url" placeholder="e.g. https://domain.com/lecture.mp4" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-slate-400 block mb-1">Duration (MM:SS)</label>
                                <input type="text" id="lesson-duration" placeholder="e.g. 24:30" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                            </div>
                            <div class="flex items-center gap-2 mt-6">
                                <input type="checkbox" id="lesson-preview" class="rounded bg-slate-900 border-slate-850" />
                                <label htmlFor="lesson-preview" class="text-slate-400">Mark as Preview</label>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 bg-slate-900 border border-slate-800 rounded font-semibold text-white hover:bg-slate-800">Bundle Lesson</button>
                    </form>
                </div>

                <!-- Add Resource -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5"><i data-lucide="file-text" class="w-4 h-4"></i> Publish Lecture Notes & Guides</h3>
                    <form onsubmit="handleCreateResource(event)" class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Target Class Track</label>
                            <select id="resource-course-id" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Choose Target Syllabus &mdash;</option>
                                <?php foreach ($myCourses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Resource / Document Name</label>
                            <input type="text" id="resource-title" placeholder="e.g., Week 3 DB Partition Handout PDF" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-slate-400 block mb-1">Asset URL Reference</label>
                                <input type="text" id="resource-url" placeholder="File Path / Link" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                            </div>
                            <div>
                                <label class="text-slate-400 block mb-1">Material format type</label>
                                <select id="resource-type" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white">
                                    <option value="PDF">PDF Manual Document</option>
                                    <option value="Doc">Word DOC Document</option>
                                    <option value="Code">SQL or Code Script</option>
                                    <option value="ZIP">ZIP Solutions Folder</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 bg-slate-900 border border-slate-800 rounded font-semibold text-white hover:bg-slate-800">Upload Resource Material</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Assignments -->
        <div id="tab-content-assignments" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">Syllabus Homework & Tasks</h1>
                <p class="text-slate-400 text-sm mt-1">Publish assessment files for students to submit and qualify for certificates.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Assignments list -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300">Active Homework Outstandings</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($myAssignments as $asg): 
                            $courseTitle = $asg['courseId'];
                            foreach ($myCourses as $crs) {
                                if ($crs['id'] === $asg['courseId']) {
                                    $courseTitle = $crs['title'];
                                    break;
                                }
                            }
                        ?>
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 glass-panel">
                                <span class="text-[10px] font-mono text-slate-500 block">Syllabus Track: <?= htmlspecialchars($courseTitle) ?></span>
                                <h4 class="font-bold text-sm text-slate-100 mt-1"><?= htmlspecialchars($asg['title']) ?></h4>
                                <p class="text-xs text-slate-400 mt-2 line-clamp-3"><?= htmlspecialchars($asg['description']) ?></p>
                                <div class="mt-4 pt-3 border-t border-slate-900 flex justify-between font-mono text-[10px] text-slate-500">
                                    <span>Max points: <?= $asg['maxPoints'] ?> pts</span>
                                    <span>Due: <?= htmlspecialchars($asg['dueDate']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($myAssignments)): ?>
                            <p class="text-xs text-slate-500">No homework files created.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Form Assignment -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3">Deploy Homework assignment</h3>
                    <form onsubmit="handleCreateAssignment(event)" class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Target Class Track</label>
                            <select id="asg-course-id" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required>
                                <option value="">&mdash; Choose Target Syllabus &mdash;</option>
                                <?php foreach ($myCourses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Homework Project Title</label>
                            <input type="text" id="asg-title" placeholder="e.g. Module B-1 Comprehensive ERP Schema" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Due deadline Date</label>
                            <input type="date" id="asg-duedate" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Max Grade Points</label>
                            <input type="number" id="asg-points" value="100" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Assignment specifications</label>
                            <textarea id="asg-description" rows="4" placeholder="Details of solution expected..." class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white"></textarea>
                        </div>
                        <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded font-semibold hover:bg-blue-500 uppercase tracking-wide">Deploy Assignment Block</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Grading -->
        <div id="tab-content-grading" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Grading Consoles & Appraisals</h1>
                <p class="text-slate-400 text-sm mt-1">Grade student submissions directly in real time to populate transcripts.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Submissions queue -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="font-bold text-base text-slate-300">Lodged Students Solutions Stack</h3>
                    
                    <div class="space-y-3">
                        <?php foreach ($mySubmissions as $sub): 
                            $asg = null;
                            foreach ($assignments as $a) {
                                if ($a['id'] === $sub['assignmentId']) {
                                    $asg = $a;
                                    break;
                                }
                            }
                        ?>
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs glass-panel">
                                <div>
                                    <div class="flex items-center gap-2 mb-1 flex-wrap">
                                        <span class="font-bold text-sm text-slate-200"><?= htmlspecialchars($sub['studentName']) ?></span>
                                        <span class="px-2 py-0.5 rounded text-[10px] uppercase font-mono <?= $sub['status'] === 'Graded' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-amber-500/10 text-amber-500 font-bold' ?>">
                                            <?= $sub['status'] ?>
                                        </span>
                                    </div>
                                    <p class="text-slate-400 font-mono">Solution File: <span class="text-blue-400 underline cursor-pointer" onclick="alert('File download simulation: <?= htmlspecialchars($sub['fileUrl']) ?>')"><?= htmlspecialchars($sub['fileUrl']) ?></span></p>
                                    <p class="text-slate-500 font-mono mt-1">Homework Assignment Target: "<?= htmlspecialchars($asg ? $asg['title'] : $sub['assignmentId']) ?>" &bull; Lodged <?= substr($sub['submittedAt'], 0, 10) ?></p>
                                </div>

                                <div class="text-right">
                                    <?php if ($sub['status'] === 'Graded'): ?>
                                        <div>
                                            <span class="text-lg font-black font-mono text-[#10b981]"><?= $sub['grade'] ?>% Score</span>
                                            <p class="text-slate-500 mt-1 truncate max-w-[200px] italic">"<?= htmlspecialchars($sub['feedback']) ?>"</p>
                                        </div>
                                    <?php else: ?>
                                        <button 
                                            onclick="openGradingConsole(<?= htmlspecialchars(json_encode($sub)) ?>, <?= $asg ? $asg['maxPoints'] : 100 ?>)"
                                            class="px-4 py-2 bg-blue-600 hover:opacity-90 rounded font-semibold text-white"
                                        >
                                            Appraise & Score
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($mySubmissions)): ?>
                            <p class="text-xs text-slate-500">No student answers logged for your assignments yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Form Grading Console -->
                <div class="bg-slate-950 p-5 rounded-xl border border-slate-800 h-fit glass-panel">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3">Evaluate Assignment</h3>
                    
                    <div id="grading-empty-state" class="text-center py-6 text-slate-500 text-xs">
                        <p>Please select a student solution from the roster stack to evaluate.</p>
                    </div>

                    <form id="grading-form" onsubmit="handleGradeSubmit(event)" class="space-y-4 text-xs hidden">
                        <input type="hidden" id="grade-sub-id" />
                        
                        <div class="p-2.5 bg-slate-900 border border-slate-850 rounded">
                            <span class="text-slate-500 text-[10px] block font-mono">STUDENT TO GRADE</span>
                            <p id="grade-student-name" class="font-bold text-slate-200 mt-0.5"></p>
                            
                            <span class="text-slate-500 text-[10px] block font-mono mt-1">FILE LINK</span>
                            <p id="grade-file-url" class="text-blue-400 underline mt-0.5 cursor-pointer"></p>
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1">Score points awarded (Max <span id="grade-max-label">100</span>)</label>
                            <input type="number" id="grade-points" class="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-2 text-white" required />
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1">Appraisal feedback notes</label>
                            <textarea id="grade-feedback" rows="4" placeholder="Excellent code syntax..." class="w-full bg-slate-900 border border-slate-800 rounded p-2 text-white"></textarea>
                        </div>

                        <button type="submit" class="w-full py-2 bg-[#10b981] hover:opacity-90 text-white font-semibold rounded uppercase tracking-wide">
                            Submit Grade Review
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Attendance (now Session Logs) -->
        <div id="tab-content-attendance" class="tab-pane hidden p-4 md:p-8 max-w-7xl mx-auto w-full space-y-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">Lecturer Session Logs</h1>
                <p class="text-slate-400 text-sm mt-1">Submit your classroom session logs (date, lesson, worked hours, and student count) for review and audit verification.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Log Form -->
                <div class="bg-slate-950 p-6 rounded-xl border border-slate-800 glass-panel h-fit">
                    <h3 class="font-bold text-sm mb-4 border-b border-slate-800 pb-3 flex items-center gap-1.5"><i data-lucide="calendar" class="w-4 h-4 text-blue-400"></i> Log Session</h3>
                    
                    <form onsubmit="handleSessionLogSubmit(event)" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1">Session Date</label>
                            <input type="date" id="log-date" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" value="<?= date('Y-m-d') ?>" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Select Course Syllabus</label>
                            <select id="log-course-id" class="w-full bg-slate-900 border border-slate-850 rounded p-2.5 text-white" required>
                                <option value="">&mdash; Choose Course &mdash;</option>
                                <?php foreach ($myCourses as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Lesson Topic / Topic Code</label>
                            <input type="text" id="log-lesson" placeholder="e.g. Intro to Node.js Routing" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Worked Hours</label>
                            <input type="text" id="log-hours" placeholder="e.g. 7:30 to 9:30" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" required />
                        </div>
                        <div>
                            <label class="text-slate-400 block mb-1">Active Students Count</label>
                            <input type="number" id="log-students" placeholder="e.g. 24" class="w-full bg-slate-900 border border-slate-850 rounded px-2.5 py-2 text-white" min="0" required />
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-blue-650 hover:opacity-90 text-white font-bold rounded uppercase tracking-wider transition">
                            Log Session
                        </button>
                    </form>
                </div>

                <!-- History Table -->
                <div class="lg:col-span-2 bg-slate-950 p-5 rounded-xl border border-slate-800 glass-panel min-w-0">
                    <h3 class="font-bold text-sm mb-4 text-white font-sans">Logged Session History</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left font-sans">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-500 font-mono uppercase text-[10px]">
                                    <th class="py-2.5">Date</th>
                                    <th class="py-2.5">Course Offering</th>
                                    <th class="py-2.5">Lesson Topic</th>
                                    <th class="py-2.5">Worked Hours</th>
                                    <th class="py-2.5 text-right font-mono">Students</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                <?php 
                                $sortedLogs = $mySessionLogs;
                                usort($sortedLogs, function($a, $b) {
                                    return strcmp($b['createdAt'], $a['createdAt']);
                                });
                                foreach ($sortedLogs as $log): 
                                    $courseTitle = $log['courseId'];
                                    foreach ($myCourses as $c) {
                                        if ($c['id'] === $log['courseId']) {
                                            $courseTitle = $c['title'];
                                            break;
                                        }
                                    }
                                ?>
                                    <tr class="hover:bg-slate-900/50 transition">
                                        <td class="py-3 font-mono text-slate-400"><?= htmlspecialchars($log['date']) ?></td>
                                        <td class="py-3 font-bold text-slate-200"><?= htmlspecialchars($courseTitle) ?></td>
                                        <td class="py-3 text-slate-350"><?= htmlspecialchars($log['lesson']) ?></td>
                                        <td class="py-3 font-mono text-slate-450"><?= htmlspecialchars($log['workedHours']) ?></td>
                                        <td class="py-3 text-right font-mono font-bold text-slate-300"><?= htmlspecialchars($log['studentCount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($sortedLogs)): ?>
                                    <tr><td colspan="5" class="py-6 text-center text-slate-500">No session logs submitted yet. Use the form on the left to log.</td></tr>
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

    // Default tab trigger
    const defaultTab = "<?= $allowedFeatures[0] ?>";
    switchTab(defaultTab);

    // Form handlers
    function handleCreateCourse(e) {
        e.preventDefault();
        const title = document.getElementById('course-title').value;
        const price = document.getElementById('course-price').value;
        const category = document.getElementById('course-category').value;
        const thumbnailUrl = document.getElementById('course-thumbnail').value;
        const zoomLink = document.getElementById('course-zoom').value;
        const zoomSchedule = document.getElementById('course-schedule').value;
        const description = document.getElementById('course-description').value;

        fetch('api.php?action=courses', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, price, category, thumbnailUrl, zoomLink, zoomSchedule, description })
        })
        .then(res => res.json())
        .then(data => {
            alert('Syllabus Course created and published successfully!');
            window.location.reload();
        });
    }

    function handleCreateLesson(e) {
        e.preventDefault();
        const courseId = document.getElementById('lesson-course-id').value;
        const title = document.getElementById('lesson-title').value;
        const videoUrl = document.getElementById('lesson-url').value;
        const duration = document.getElementById('lesson-duration').value;
        const isPreview = document.getElementById('lesson-preview').checked;

        fetch('api.php?action=lessons', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ courseId, title, videoUrl, duration, isPreview })
        })
        .then(res => res.json())
        .then(data => {
            alert('Unit lesson registered successfully!');
            window.location.reload();
        });
    }

    function handleCreateResource(e) {
        e.preventDefault();
        const courseId = document.getElementById('resource-course-id').value;
        const title = document.getElementById('resource-title').value;
        const url = document.getElementById('resource-url').value;
        const type = document.getElementById('resource-type').value;

        fetch('api.php?action=resources', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ courseId, title, url, type })
        })
        .then(res => res.json())
        .then(data => {
            alert('Resource materials uploaded successfully!');
            window.location.reload();
        });
    }

    function handleCreateAssignment(e) {
        e.preventDefault();
        const courseId = document.getElementById('asg-course-id').value;
        const title = document.getElementById('asg-title').value;
        const dueDate = document.getElementById('asg-duedate').value;
        const maxPoints = document.getElementById('asg-points').value;
        const description = document.getElementById('asg-description').value;

        fetch('api.php?action=assignments', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ courseId, title, dueDate, maxPoints, description })
        })
        .then(res => res.json())
        .then(data => {
            alert('Assignment deployed successfully!');
            window.location.reload();
        });
    }

    // Grading consoles
    function openGradingConsole(sub, maxPoints) {
        document.getElementById('grading-empty-state').classList.add('hidden');
        const form = document.getElementById('grading-form');
        form.classList.remove('hidden');

        document.getElementById('grade-sub-id').value = sub.id;
        document.getElementById('grade-student-name').innerText = sub.studentName;
        document.getElementById('grade-max-label').innerText = maxPoints;
        document.getElementById('grade-points').value = maxPoints;
        document.getElementById('grade-points').max = maxPoints;
        
        const fileLink = document.getElementById('grade-file-url');
        fileLink.innerText = sub.fileUrl;
        fileLink.onclick = () => alert("File simulation: " + sub.fileUrl);
    }

    function handleGradeSubmit(e) {
        e.preventDefault();
        const subId = document.getElementById('grade-sub-id').value;
        const grade = document.getElementById('grade-points').value;
        const feedback = document.getElementById('grade-feedback').value;

        fetch('api.php?action=submissions&id=' + subId, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ grade, feedback })
        })
        .then(res => res.json())
        .then(data => {
            alert('Grade finalized and posted onto student transcripts index.');
            window.location.reload();
        });
    }

    function handleSessionLogSubmit(e) {
        e.preventDefault();
        const date = document.getElementById('log-date').value;
        const courseId = document.getElementById('log-course-id').value;
        const lesson = document.getElementById('log-lesson').value;
        const workedHours = document.getElementById('log-hours').value;
        const studentCount = document.getElementById('log-students').value;

        fetch('api.php?action=session-logs', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ date, courseId, lesson, workedHours, studentCount })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Session log submitted successfully!');
                window.location.reload();
            } else {
                alert('Error submitting session log: ' + data.error);
            }
        });
    }


</script>
