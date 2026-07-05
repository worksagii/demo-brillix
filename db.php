<?php
/**
 * db.php - JSON database helper & session state manager
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_FILE', __DIR__ . '/data/db.json');
define('UPLOADS_DIR', __DIR__ . '/uploads');

// Ensure directories exist
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}
if (!is_dir(UPLOADS_DIR)) {
    mkdir(UPLOADS_DIR, 0777, true);
}

// Default Seed Data
function getDefaultDB() {
    return [
        "users" => [
            [
                "id" => "usr-admin",
                "email" => "admin@academyerp.com",
                "username" => "admin",
                "password" => "admin123",
                "fullName" => "Super Admin Academy",
                "role" => "Super Admin",
                "status" => "Active",
                "phone" => "+94 77 123 4567",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-01T08:00:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-owner",
                "email" => "owner@academyerp.com",
                "username" => "owner",
                "password" => "owner123",
                "fullName" => "Mrs. Sanduni Jayasuriya",
                "role" => "Owner",
                "status" => "Active",
                "phone" => "+94 71 888 2233",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-02T09:30:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-ops",
                "email" => "ops@academyerp.com",
                "username" => "ops",
                "password" => "ops123",
                "fullName" => "Nisansala Perera",
                "role" => "Operations Manager",
                "status" => "Active",
                "phone" => "+94 72 444 5566",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-05T10:15:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-lecturer",
                "email" => "lecturer@academyerp.com",
                "username" => "lecturer",
                "password" => "lecturer123",
                "fullName" => "Prof. Rohan Silva",
                "role" => "Lecturer",
                "status" => "Active",
                "phone" => "+94 77 555 1212",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-03T14:20:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-marketer",
                "email" => "marketer@academyerp.com",
                "username" => "marketer",
                "password" => "marketer123",
                "fullName" => "Kanishka Bandara",
                "role" => "Marketers",
                "status" => "Active",
                "phone" => "+94 70 777 8899",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-10T09:00:00Z",
                "profileImage" => "",
                "bankName" => "",
                "bankBranch" => "",
                "bankAccountNumber" => "",
                "bankAccountHolder" => ""
            ],
            [
                "id" => "usr-student",
                "email" => "student@academyerp.com",
                "username" => "student",
                "password" => "student123",
                "fullName" => "Sahan Gunathilake",
                "role" => "Student",
                "status" => "Active",
                "phone" => "+94 75 222 3344",
                "country" => "Sri Lanka",
                "createdAt" => "2026-02-01T10:00:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-finance",
                "email" => "finance@academyerp.com",
                "username" => "finance",
                "password" => "finance123",
                "fullName" => "Ruwan Gunawardena",
                "role" => "Accountant Manager",
                "status" => "Active",
                "phone" => "+94 76 999 8811",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-06T11:00:00Z",
                "profileImage" => ""
            ],
            [
                "id" => "usr-mkt-manager",
                "email" => "manager@academyerp.com",
                "username" => "manager",
                "password" => "manager123",
                "fullName" => "Amara Wijesinghe",
                "role" => "Marketing Manager",
                "status" => "Active",
                "phone" => "+94 77 111 2233",
                "country" => "Sri Lanka",
                "createdAt" => "2026-01-12T09:00:00Z",
                "profileImage" => "",
                "bankName" => "",
                "bankBranch" => "",
                "bankAccountNumber" => "",
                "bankAccountHolder" => ""
            ]
        ],
        "courses" => [
            [
                "id" => "crs-mern",
                "title" => "Full Stack Cloud Application Development (MERN & Vite)",
                "description" => "Master modern multi-tenant cloud application design. Includes secure Node API structure, React 19, responsive styling, and fast database strategies.",
                "category" => "Software Engineering",
                "price" => 45000,
                "thumbnailUrl" => "https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600&auto=format&fit=crop&q=60",
                "zoomLink" => "https://zoom.us/j/94200000001",
                "zoomSchedule" => "Every Saturday at 6:00 PM (LKR Time)",
                "rating" => 4.8,
                "lecturerId" => "usr-lecturer",
                "lecturerName" => "Prof. Rohan Silva",
                "lecturerIds" => ["usr-lecturer"],
                "publishedAt" => "2026-01-05T09:00:00Z",
                "lessonsCount" => 4
            ],
            [
                "id" => "crs-erp",
                "title" => "Advanced Business ERP Architectures & Multi-Tenant Systems",
                "description" => "An intensive enterprise-focused syllabus exploring modules integration, human resource frameworks, and secure high-frequency transaction verification.",
                "category" => "Information Systems",
                "price" => 65000,
                "thumbnailUrl" => "https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&auto=format&fit=crop&q=60",
                "zoomLink" => "https://zoom.us/j/94200000002",
                "zoomSchedule" => "Every Sunday at 3:00 PM (LKR Time)",
                "rating" => 4.9,
                "lecturerId" => "usr-lecturer",
                "lecturerName" => "Prof. Rohan Silva",
                "lecturerIds" => ["usr-lecturer"],
                "publishedAt" => "2026-01-10T10:00:00Z",
                "lessonsCount" => 3
            ],
            [
                "id" => "crs-mkt",
                "title" => "Enterprise Digital Marketing Operations & Automation",
                "description" => "Unlock high-performance growth loops, programmatic acquisition, referral programs, visual dashboard design, and multi-channel lead tracking.",
                "category" => "Digital Marketing",
                "price" => 30000,
                "thumbnailUrl" => "https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=600&auto=format&fit=crop&q=60",
                "zoomLink" => "https://zoom.us/j/94200000003",
                "zoomSchedule" => "Every Wednesday at 7:30 PM (LKR Time)",
                "rating" => 4.6,
                "lecturerId" => "usr-admin",
                "lecturerName" => "Super Admin Academy",
                "lecturerIds" => ["usr-admin"],
                "publishedAt" => "2026-01-15T10:00:00Z",
                "lessonsCount" => 3
            ]
        ],
        "lessons" => [
            ["id" => "les-1", "courseId" => "crs-mern", "title" => "Introduction to Multi-tenant Architecture", "videoUrl" => "https://www.w3schools.com/html/mov_bbb.mp4", "duration" => "18:45", "order" => 1, "isPreview" => true],
            ["id" => "les-2", "courseId" => "crs-mern", "title" => "React 19 State Managers & Performance Hooks", "videoUrl" => "https://www.w3schools.com/html/movie.mp4", "duration" => "25:10", "order" => 2],
            ["id" => "les-3", "courseId" => "crs-mern", "title" => "Express Server Route Guard Configuration", "videoUrl" => "https://www.w3schools.com/html/mov_bbb.mp4", "duration" => "30:15", "order" => 3],
            ["id" => "les-4", "courseId" => "crs-mern", "title" => "Durable JSON File-based Persistence Solutions", "videoUrl" => "https://www.w3schools.com/html/movie.mp4", "duration" => "42:00", "order" => 4],
            ["id" => "les-5", "courseId" => "crs-erp", "title" => "Enterprise Database Partitioning & Schemas", "videoUrl" => "https://www.w3schools.com/html/mov_bbb.mp4", "duration" => "22:30", "order" => 1, "isPreview" => true],
            ["id" => "les-6", "courseId" => "crs-erp", "title" => "Reconciliation Systems for Commercial Banking Slips", "videoUrl" => "https://www.w3schools.com/html/movie.mp4", "duration" => "35:40", "order" => 2],
            ["id" => "les-7", "courseId" => "crs-erp", "title" => "Audit Log Integrity Protocols", "videoUrl" => "https://www.w3schools.com/html/mov_bbb.mp4", "duration" => "28:15", "order" => 3]
        ],
        "resources" => [
            ["id" => "res-1", "courseId" => "crs-mern", "title" => "MERN Stack Enterprise Starter Template", "url" => "#", "type" => "ZIP", "uploadedAt" => "2026-01-05T09:30:00Z"],
            ["id" => "res-2", "courseId" => "crs-mern", "title" => "Database Architecture Cheat-Sheet", "url" => "#", "type" => "PDF", "uploadedAt" => "2026-01-06T11:00:00Z"],
            ["id" => "res-3", "courseId" => "crs-erp", "title" => "ERP Schema Flowchart & SQL Guide", "url" => "#", "type" => "PDF", "uploadedAt" => "2026-01-10T11:30:00Z"]
        ],
        "enrollments" => [
            ["id" => "enr-1", "studentId" => "usr-student", "courseId" => "crs-mern", "progress" => 50, "joinedAt" => "2026-02-02T10:00:00Z", "status" => "Active"]
        ],
        "payments" => [
            [
                "id" => "pay-1001",
                "studentId" => "usr-student",
                "studentName" => "Sahan Gunathilake",
                "studentEmail" => "student@academyerp.com",
                "courseId" => "crs-mern",
                "courseTitle" => "Full Stack Cloud Application Development (MERN & Vite)",
                "amount" => 45000,
                "paymentMethod" => "Sampath Bank",
                "transactionId" => "TXN10029910",
                "status" => "Approved",
                "createdAt" => "2026-02-02T09:50:00Z",
                "paymentType" => "Full",
                "invoiceUrl" => "#"
            ],
            [
                "id" => "pay-1002",
                "studentId" => "usr-student",
                "studentName" => "Sahan Gunathilake",
                "studentEmail" => "student@academyerp.com",
                "courseId" => "crs-erp",
                "courseTitle" => "Advanced Business ERP Architectures & Multi-Tenant Systems",
                "amount" => 65000,
                "paymentMethod" => "Commercial Bank",
                "status" => "Pending",
                "createdAt" => "2026-06-01T14:00:00Z",
                "paymentType" => "Installment",
                "installments" => [
                    ["id" => "inst-1", "number" => 1, "description" => "1st Installment", "amount" => 25000, "dueDate" => "2026-06-01", "status" => "Pending Approval", "slipUrl" => "mock_slip_sampath.jpg"],
                    ["id" => "inst-2", "number" => 2, "description" => "2nd Installment", "amount" => 20000, "dueDate" => "2026-07-01", "status" => "Unpaid"],
                    ["id" => "inst-3", "number" => 3, "description" => "3rd Installment", "amount" => 20000, "dueDate" => "2026-08-01", "status" => "Unpaid"]
                ]
            ]
        ],

        "wallets" => [
            ["id" => "wlt-1", "name" => "Commercial Bank", "balance" => 1500000.00, "createdAt" => "2026-06-01T08:00:00Z"],
            ["id" => "wlt-2", "name" => "Sampath Bank", "balance" => 750000.00, "createdAt" => "2026-06-01T08:00:00Z"],
            ["id" => "wlt-3", "name" => "Petty Cash Wallet", "balance" => 25000.00, "createdAt" => "2026-06-01T08:00:00Z"]
        ],
        "salaries" => [
            ["id" => "sal-1", "lecturerId" => "usr-lecturer", "lecturerName" => "Prof. Rohan Silva", "courseId" => "crs-mern", "courseTitle" => "Full Stack Cloud Application Development (MERN & Vite)", "studentId" => "usr-student", "studentName" => "Sahan Gunathilake", "amount" => 27000.00, "status" => "Pending", "createdAt" => "2026-06-01T09:00:00Z"]
        ],
        "withdrawal_requests" => [],
        "expenses" => [
            ["id" => "exp-1", "category" => "Marketing", "amount" => 15000.00, "description" => "Facebook Lead Generation Ads Campaign", "walletId" => "wlt-1", "createdAt" => "2026-06-02T10:00:00Z"],
            ["id" => "exp-2", "category" => "Operations", "amount" => 4500.00, "description" => "Zoom Enterprise Monthly Licensing", "walletId" => "wlt-3", "createdAt" => "2026-06-03T11:00:00Z"]
        ],
        "transactions" => [
            ["id" => "txn-1", "type" => "Income", "amount" => 45000.00, "description" => "Course Registration: Sahan Gunathilake (MERN)", "status" => "Completed", "walletId" => "wlt-1", "createdAt" => "2026-06-01T09:00:00Z", "referenceId" => "pay-1001"],
            ["id" => "txn-2", "type" => "Expense", "amount" => 15000.00, "description" => "Facebook Lead Generation Ads Campaign", "status" => "Completed", "walletId" => "wlt-1", "createdAt" => "2026-06-02T10:00:00Z", "referenceId" => "exp-1"],
            ["id" => "txn-3", "type" => "Expense", "amount" => 4500.00, "description" => "Zoom Enterprise Monthly Licensing", "status" => "Completed", "walletId" => "wlt-3", "createdAt" => "2026-06-03T11:00:00Z", "referenceId" => "exp-2"]
        ],

        "attendance" => [
            ["id" => "att-1", "courseId" => "crs-mern", "courseTitle" => "Full Stack Cloud Application Development (MERN & Vite)", "studentId" => "usr-student", "studentName" => "Sahan Gunathilake", "sessionTitle" => "Vite Project Setups", "date" => "2026-05-20", "present" => true, "joinTime" => "18:02 PM", "durationMins" => 118, "method" => "Zoom"],
            ["id" => "att-2", "courseId" => "crs-mern", "courseTitle" => "Full Stack Cloud Application Development (MERN & Vite)", "studentId" => "usr-student", "studentName" => "Sahan Gunathilake", "sessionTitle" => "Advanced Tailwind V4 Integration", "date" => "2026-05-27", "present" => true, "joinTime" => "18:05 PM", "durationMins" => 95, "method" => "Zoom"]
        ],
        "certificates" => [
            [
                "id" => "cert-1",
                "studentId" => "usr-student",
                "studentName" => "Sahan Gunathilake",
                "courseId" => "crs-mern",
                "courseTitle" => "Full Stack Cloud Application Development (MERN & Vite)",
                "uniqueId" => "BRX-8829491",
                "issuedAt" => "2026-05-28T12:00:00Z",
                "qrCodeContent" => "https://academyerp.com/verify/BRX-8829491"
            ]
        ],
        "assignments" => [
            ["id" => "asgn-1", "courseId" => "crs-mern", "title" => "Module A-1: Deploying Full-Stack Boilerplates", "description" => "Set up a clean multi-module workspace with active Express routes and persistent configurations. Export as ZIP.", "dueDate" => "2026-06-15", "maxPoints" => 100]
        ],
        "submissions" => [
            ["id" => "sub-1", "assignmentId" => "asgn-1", "studentId" => "usr-student", "studentName" => "Sahan Gunathilake", "fileUrl" => "boilplate_sol.zip", "submittedAt" => "2026-06-03T20:00:00Z", "status" => "Pending"]
        ],
        "tickets" => [
            [
                "id" => "tkt-1",
                "studentId" => "usr-student",
                "studentName" => "Sahan Gunathilake",
                "subject" => "Zoom Attendance record incorrect on May 27 Session",
                "message" => "I was present for over 90 minutes but my progress lists attendance with a caution indicator. Please check server logs.",
                "priority" => "Medium",
                "status" => "Open",
                "createdAt" => "2026-06-03T11:15:00Z",
                "replies" => [
                    ["id" => "rep-1", "senderName" => "Sahan Gunathilake", "senderRole" => "Student", "message" => "Hi support, here is my zoom screenshot to verify attendance.", "time" => "2026-06-03T11:15:00Z"]
                ]
            ]
        ],
        "announcements" => [
            [
                "id" => "ann-1",
                "title" => "Semester Exams Scheduled for Advanced ERP Systems",
                "content" => "All students registered in Advanced Business ERP systems are required to prepare for their exams starting on July 10, 2026.",
                "senderName" => "Nisansala Perera",
                "targetRole" => "All",
                "type" => "Announcement",
                "sentAt" => "2026-06-01T09:00:00Z"
            ]
        ],
        "crmLeads" => [
            ["id" => "lead-1", "fullName" => "Duminda Rajapakse", "email" => "duminda@gmail.com", "phoneNumber" => "+94 77 999 1122", "courseOfInterest" => "Full Stack Cloud Application Development (MERN & Vite)", "source" => "Referral", "status" => "New", "notes" => "Highly interested, referred by Student Sahan.", "createdAt" => "2026-06-03T09:00:00Z"],
            ["id" => "lead-2", "fullName" => "Menaka Wijesinghe", "email" => "menaka@live.com", "phoneNumber" => "+94 71 333 4455", "courseOfInterest" => "Advanced Business ERP Architectures & Multi-Tenant Systems", "source" => "Facebook Ad", "status" => "Contacted", "followUpDate" => "2026-06-08", "notes" => "Expressed concern on price brackets; explained standard split/installments option available.", "createdAt" => "2026-06-02T11:30:00Z"]
        ],
        "settings" => [
            "academyName" => "Academy ERP",
            "academyLogo" => "⚡ Academy ERP",
            "faviconUrl" => "/favicon.ico",
            "academyDescription" => "Enterprise Cloud Learning Suite for Modern Specialists",
            "contactEmail" => "corporate@academyerp.com",
            "contactPhone" => "+94 11 234 5678",
            "websiteUrl" => "https://academyerp.com",
            "country" => "Sri Lanka",
            "currency" => "LKR",
            "currencySymbol" => "Rs.",
            "language" => "English",
            "timezone" => "Asia/Colombo",
            "primaryColor" => "#3b82f6",
            "secondaryColor" => "#10b981",
            "sidebarColor" => "#0f172a",
            "themeMode" => "dark",
            "bankAccounts" => [
                ["bankName" => "Commercial Bank", "branch" => "Colombo Fort", "accountNumber" => "1020038827", "accountHolder" => "Academy ERP (Pvt) Ltd"],
                ["bankName" => "Sampath Bank", "branch" => "Galle City", "accountNumber" => "9811223400", "accountHolder" => "Academy ERP (Pvt) Ltd"]
            ],
            "paymentMethods" => ["Commercial Bank", "Sampath Bank", "Visa/Mastercard", "PayHere", "Dialog Genie"],
            "certificateTemplate" => [
                "signatureText" => "Prof. Rohan Silva",
                "signatureRole" => "Academic Director",
                "headerText" => "ACADEMY ERP CERTIFICATE OF EXCELLENCE",
                "bodyTemplate" => "This standard credential is formally awarded to {{STUDENT_NAME}} for outstanding mastery in the intensive curriculum of {{COURSE_NAME}} completed in active attendance."
            ],
            "invoiceTemplate" => [
                "headerNotes" => "Academy ERP - Automated Institutional Invoice",
                "footerNotes" => "Thank you for partnering with Academy ERP. For any billing support, query options are accessible via the portal support tickets.",
                "termsAndConditions" => "All course registrations remain subject to regular payments terms. Verified slips are logged and audited."
            ],
            "roleFeatures" => [
                "Student" => ["courses", "assignments", "quizzes", "billing", "help"],
                "Lecturer" => ["courses", "assignments", "grading", "attendance"],
                "Marketers" => ["tasks", "guidelines"],
                "Operations Manager" => ["enroll", "tickets", "announcements", "courses", "revenues", "whitelabel", "theme-engine", "scheduler", "services", "users"],
                "Accountant Manager" => ["dashboard", "transactions", "salaries", "wallets", "reports"],
                "Marketing Manager" => ["strategies", "tasks", "guidelines", "performance"],
                "Owner" => ["users", "courses", "whitelabel", "theme-engine", "widgets", "audits", "revenues", "scheduler", "services"]
            ]
        ],
        "quizzes" => [
            [
                "id" => "qz-1",
                "courseId" => "crs-mern",
                "title" => "Core React 19 State Architecture Quiz",
                "questions" => [
                    ["question" => "Which feature was stabilized in React 19 for simplified server-actions async states?", "options" => ["useTransition Hook", "componentWillMount API", "Stateful Class Controllers", "Manual Context Binders"], "correctAnswerIndex" => 0],
                    ["question" => "What is the primary benefit of custom Bundler Alias mappings like @/*?", "options" => ["Avoid highly coupled relative import nested trails (../../../)", "Speed up the client-side frame paint cycles", "Render components without client-side hydration scripts", "Prevent browser security blocks"], "correctAnswerIndex" => 0]
                ]
            ],
            [
                "id" => "exam-1",
                "courseId" => "crs-mern",
                "title" => "Vite Core Bundler & Performance Major Exam",
                "isExam" => true,
                "questions" => [
                    ["question" => "How does Vite bypass massive bundle rebuild times during standard local development?", "options" => ["By using ES modules (ESM) direct browser support combined with esbuild", "By completely parsing components to inline base64 blobs", "By starting a secondary cloud cluster compiling to WebAssembly", "By forcing files onto global Web Workers"], "correctAnswerIndex" => 0],
                    ["question" => "How is strict HMR disabled for debugging system states inside AI Studio container settings?", "options" => ["Setting DISABLE_HMR=true environment variables on host levels", "Adding inline scripts inside the HTML head elements", "Modifying package.json versions", "None of the above"], "correctAnswerIndex" => 0]
                ]
            ]
        ],
        "logs" => [
            ["id" => "log-1", "userId" => "usr-admin", "userName" => "Super Admin Academy", "role" => "Super Admin", "action" => "System Seed Initialization", "details" => "Booted database tables, injected multi-role logins.", "ipAddress" => "127.0.0.1", "browser" => "Node.js Container V8", "time" => "2026-06-04T16:01:59Z"]
        ],
        "marketingStrategies" => [
            [
                "id" => "strat-1",
                "title" => "Enrollment Boost Q3 - Sri Lanka Tech Sector",
                "goals" => "Increase MERN syllabus purchases by 35% in Colombo district.",
                "audience" => "Undergraduates and junior developers aged 18-28.",
                "platforms" => "Facebook, Instagram, Google Ads",
                "ideas" => "Highlight the high-frequency Zoom lectures and live mentoring support in short reels.",
                "createdAt" => "2026-06-05T09:00:00Z"
            ]
        ],
        "marketingTasks" => [
            [
                "id" => "task-1",
                "marketerId" => "usr-marketer",
                "marketerName" => "Kanishka Bandara",
                "title" => "Design Facebook Banner Campaign",
                "instructions" => "Create 3 visual layout drafts for MERN Stack Course in dark style preset.",
                "priority" => "High",
                "status" => "Pending",
                "deadline" => "2026-06-15",
                "createdAt" => "2026-06-06T10:00:00Z",
                "feedback" => ""
            ]
        ],
        "brandGuidelines" => [
            [
                "id" => "guide-1",
                "title" => "Academy ERP Visual Consistency and Growth Guide",
                "hooks" => "Use 'Sri Lanka's Unified Cloud Enterprise' and 'Certified ERP Core' in captions.",
                "tone" => "Professional, clean, futuristic, result-oriented.",
                "ideas" => "Post screenshots of course dashboards and verification of digital certificates.",
                "createdAt" => "2026-06-05T09:30:00Z"
            ]
        ],
        "campaignPerformances" => [
            [
                "id" => "perf-1",
                "campaignName" => "MERN FB Ads - Colombo District Group A",
                "ctr" => 2.45,
                "engagement" => 4.8,
                "conversions" => 14,
                "budget" => 5000,
                "status" => "Underperforming",
                "troubleshoot" => "CTR is high but conversions are low. Adjust landing page load speed or update pricing transparency."
            ]
        ],
        "marketer_payouts" => [],
        "session_logs" => [],
        "expense_receipts" => [],
        "emails" => [],
        "calendar_events" => [],
        "services" => [
            [
                "id" => "srv-tg-vip",
                "title" => "VIP Trading Signals & Market Operations",
                "description" => "Access high-frequency scalping opportunities, daily chart markups, and live market updates on Telegram.",
                "category" => "Telegram Groups",
                "price_one_month" => 6500.00,
                "price_lifetime" => 35000.00,
                "createdAt" => "2026-06-01T10:00:00Z"
            ],
            [
                "id" => "srv-tg-mkt",
                "title" => "Growth Hackers Inner Circle",
                "description" => "Private networking and marketing automation strategies. Learn funnel hacking, scraping loops, and lead routing.",
                "category" => "Telegram Groups",
                "price_one_month" => 4500.00,
                "price_lifetime" => 20000.00,
                "createdAt" => "2026-06-02T11:00:00Z"
            ]
        ],
        "service_purchases" => [
            [
                "id" => "pur-1",
                "serviceId" => "srv-tg-vip",
                "buyerName" => "Sahan Gunathilake",
                "buyerEmail" => "student@academyerp.com",
                "buyerPhone" => "+94 75 222 3344",
                "plan" => "One Month",
                "paymentDate" => "2026-06-17",
                "expireDate" => "2026-07-17",
                "amount" => 6500.00,
                "status" => "Active"
            ],
            [
                "id" => "pur-2",
                "serviceId" => "srv-tg-vip",
                "buyerName" => "Duminda Rajapakse",
                "buyerEmail" => "duminda@gmail.com",
                "buyerPhone" => "+94 77 999 1122",
                "plan" => "One Month",
                "paymentDate" => "2026-05-13",
                "expireDate" => "2026-06-12",
                "amount" => 6500.00,
                "status" => "Expired"
            ],
            [
                "id" => "pur-3",
                "serviceId" => "srv-tg-mkt",
                "buyerName" => "Kanishka Bandara",
                "buyerEmail" => "marketer@academyerp.com",
                "buyerPhone" => "+94 70 777 8899",
                "plan" => "Lifetime",
                "paymentDate" => "2026-06-07",
                "expireDate" => null,
                "amount" => 20000.00,
                "status" => "Active"
            ]
        ],
        "batches" => [
            [
                "id" => "bat-1",
                "name" => "Alpha Batch",
                "limit" => 50,
                "startDate" => "2026-08-15",
                "isActive" => true,
                "createdAt" => "2026-01-01T08:00:00Z"
            ]
        ]
    ];
}

// Read database array
function readDB() {
    if (!file_exists(DB_FILE)) {
        $default = getDefaultDB();
        writeDB($default);
        return $default;
    }
    $content = file_get_contents(DB_FILE);
    $data = json_decode($content, true);
    if (!is_array($data)) {
        $default = getDefaultDB();
        writeDB($default);
        return $default;
    }
    // Auto-migrate and seed new marketing and financial schemas if missing
    $defaults = getDefaultDB();
    $modified = false;
    foreach (['marketingStrategies', 'marketingTasks', 'brandGuidelines', 'campaignPerformances', 'wallets', 'salaries', 'expenses', 'transactions', 'marketer_payouts', 'session_logs', 'emails', 'calendar_events', 'withdrawal_requests', 'services', 'service_purchases', 'batches', 'expense_receipts'] as $table) {
        if (!isset($data[$table])) {
            $data[$table] = isset($defaults[$table]) ? $defaults[$table] : [];
            $modified = true;
        }
    }

    // Auto-migrate courses to ensure lecturerIds field exists
    if (isset($data['courses']) && is_array($data['courses'])) {
        foreach ($data['courses'] as $idx => $c) {
            if (!isset($c['lecturerIds'])) {
                $data['courses'][$idx]['lecturerIds'] = isset($c['lecturerId']) ? [$c['lecturerId']] : [];
                $modified = true;
            }
        }
    }

    // Populate default usernames and migrate Finance Team roles to Accountant Manager
    if (isset($data['users']) && is_array($data['users'])) {
        $seeds = [
            "usr-admin" => "admin",
            "usr-owner" => "owner",
            "usr-ops" => "ops",
            "usr-lecturer" => "lecturer",
            "usr-marketer" => "marketer",
            "usr-student" => "student",
            "usr-finance" => "finance",
            "usr-mkt-manager" => "manager"
        ];
        foreach ($data['users'] as $idx => $u) {
            if (isset($seeds[$u['id']]) && (!isset($u['username']) || empty($u['username']))) {
                $data['users'][$idx]['username'] = $seeds[$u['id']];
                $modified = true;
            }
            if (isset($u['role']) && $u['role'] === 'Finance Team') {
                $data['users'][$idx]['role'] = 'Accountant Manager';
                $modified = true;
            }
            if (isset($u['role']) && $u['role'] === 'Marketing Team') {
                $data['users'][$idx]['role'] = 'Marketers';
                $modified = true;
            }
        }
    }
    // Upgrade settings roleFeatures mapping from Finance Team to Accountant Manager
    if (isset($data['settings']['roleFeatures']['Finance Team'])) {
        $data['settings']['roleFeatures']['Accountant Manager'] = $defaults['settings']['roleFeatures']['Accountant Manager'];
        unset($data['settings']['roleFeatures']['Finance Team']);
        $modified = true;
    }
    // Upgrade settings roleFeatures mapping from Marketing Team to Marketers
    if (isset($data['settings']['roleFeatures']['Marketing Team'])) {
        $data['settings']['roleFeatures']['Marketers'] = $data['settings']['roleFeatures']['Marketing Team'];
        unset($data['settings']['roleFeatures']['Marketing Team']);
        $modified = true;
    }
    // Upgrade Operations Manager features to include whitelabel, theme-engine, scheduler, and services
    if (isset($data['settings']['roleFeatures']['Operations Manager'])) {
        if (!in_array('whitelabel', $data['settings']['roleFeatures']['Operations Manager'])) {
            $data['settings']['roleFeatures']['Operations Manager'][] = 'whitelabel';
            $modified = true;
        }
        if (!in_array('theme-engine', $data['settings']['roleFeatures']['Operations Manager'])) {
            $data['settings']['roleFeatures']['Operations Manager'][] = 'theme-engine';
            $modified = true;
        }
        if (!in_array('scheduler', $data['settings']['roleFeatures']['Operations Manager'])) {
            $data['settings']['roleFeatures']['Operations Manager'][] = 'scheduler';
            $modified = true;
        }
        if (!in_array('services', $data['settings']['roleFeatures']['Operations Manager'])) {
            $data['settings']['roleFeatures']['Operations Manager'][] = 'services';
            $modified = true;
        }
        if (!in_array('users', $data['settings']['roleFeatures']['Operations Manager'])) {
            $data['settings']['roleFeatures']['Operations Manager'][] = 'users';
            $modified = true;
        }
    }
    // Upgrade Owner features to include scheduler and services
    if (isset($data['settings']['roleFeatures']['Owner'])) {
        if (!in_array('scheduler', $data['settings']['roleFeatures']['Owner'])) {
            $data['settings']['roleFeatures']['Owner'][] = 'scheduler';
            $modified = true;
        }
        if (!in_array('services', $data['settings']['roleFeatures']['Owner'])) {
            $data['settings']['roleFeatures']['Owner'][] = 'services';
            $modified = true;
        }
    }
    // Delete deprecated referral system tables
    foreach (['referrals', 'commissions', 'withdrawals'] as $deprecatedTable) {
        if (isset($data[$deprecatedTable])) {
            unset($data[$deprecatedTable]);
            $modified = true;
        }
    }
    if ($modified) {
        writeDB($data);
    }
    return $data;
}

// Write database array
function writeDB($data) {
    file_put_contents(DB_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    
    // Auto-update physical database.sql dump files in root and data folders
    if (file_exists(__DIR__ . '/utils/backupExport.php')) {
        require_once __DIR__ . '/utils/backupExport.php';
        $sqlDump = generateMySQLDump($data);
        file_put_contents(__DIR__ . '/database.sql', $sqlDump);
        file_put_contents(__DIR__ . '/data/database.sql', $sqlDump);
    }
}

// Session Helpers
function getCurrentUser() {
    if (isset($_SESSION['impersonated_user_id'])) {
        $db = readDB();
        foreach ($db['users'] as $u) {
            if ($u['id'] === $_SESSION['impersonated_user_id']) {
                return $u;
            }
        }
    }
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function getImpersonatedRole() {
    if (isset($_SESSION['impersonated_user_id'])) {
        $db = readDB();
        foreach ($db['users'] as $u) {
            if ($u['id'] === $_SESSION['impersonated_user_id']) {
                return $u['role'];
            }
        }
    }
    return isset($_SESSION['impersonated_role']) ? $_SESSION['impersonated_role'] : null;
}

function getActiveRole() {
    $imp = getImpersonatedRole();
    if ($imp) {
        $user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
        if ($user && $user['role'] === 'Super Admin') {
            return $imp;
        }
    }
    $user = getCurrentUser();
    return $user ? $user['role'] : null;
}

function appendAudit($userId, $userName, $role, $action, $details) {
    if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'Super Admin') {
        return; // Don't log Super Admin actions publicly (even when impersonating)
    }
    if ($role === 'Super Admin') {
        return; // Don't log Super Admin actions publicly
    }
    $db = readDB();
    $newLog = [
        "id" => "log-" . round(microtime(true) * 1000),
        "userId" => $userId,
        "userName" => $userName,
        "role" => $role,
        "action" => $action,
        "details" => $details,
        "ipAddress" => isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1'),
        "browser" => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Agent Client Parser',
        "time" => date('c')
    ];
    
    if (!isset($db['logs'])) {
        $db['logs'] = [];
    }
    
    array_unshift($db['logs'], $newLog);
    
    // Cap logs at 500
    if (count($db['logs']) > 500) {
        $db['logs'] = array_slice($db['logs'], 0, 500);
    }
    
    writeDB($db);
}

function isMaintenanceBlocked($user, $settings) {
    if (!$settings) {
        return false;
    }
    $superAdminMaint = !empty($settings['superAdminMaintenance']);
    $ownerMaint = !empty($settings['ownerMaintenance']);

    if ($superAdminMaint) {
        // Blocks everyone except Super Admin
        if (!$user || $user['role'] !== 'Super Admin') {
            return true;
        }
    }

    if ($ownerMaint) {
        // Blocks everyone except Super Admin and Owner
        if (!$user || ($user['role'] !== 'Super Admin' && $user['role'] !== 'Owner')) {
            return true;
        }
    }

    return false;
}
