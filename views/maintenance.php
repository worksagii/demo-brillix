<?php
/**
 * views/maintenance.php - System Under Maintenance Screen
 * Rendered when maintenance mode locks out the user's role.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Maintenance - Academy ERP</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Space+Grotesk:wght@400;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (Local) -->
    <script src="assets/js/tailwind.js"></script>
    <!-- Lucide Icons -->
    <script src="assets/js/lucide.js"></script>

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at center, #0f172a 0%, #020617 100%);
        }
        
        .header-font {
            font-family: 'Space Grotesk', sans-serif;
        }

        /* Gear Animations */
        @keyframes spin-cw {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @keyframes spin-ccw {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(-360deg); }
        }
        @keyframes glow-pulse {
            0%, 100% { opacity: 0.6; filter: drop-shadow(0 0 10px rgba(6, 182, 212, 0.4)); }
            50% { opacity: 1; filter: drop-shadow(0 0 25px rgba(6, 182, 212, 0.8)); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        .animate-spin-cw {
            animation: spin-cw 12s linear infinite;
        }
        .animate-spin-ccw {
            animation: spin-ccw 8s linear infinite;
        }
        .animate-glow {
            animation: glow-pulse 3s ease-in-out infinite;
        }
        .animate-float {
            animation: float 4s ease-in-out infinite;
        }

        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
        }
    </style>
</head>
<body class="min-h-screen text-slate-100 flex items-center justify-center p-6 overflow-hidden relative select-none">
    
    <!-- Background grid styling -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#0f172a_1px,transparent_1px),linear-gradient(to_bottom,#0f172a_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_70%,transparent_100%)] opacity-35"></div>

    <!-- Glowing accent blobs -->
    <div class="absolute top-1/4 left-1/3 w-96 h-96 bg-cyan-500/10 rounded-full blur-[120px] pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/3 w-96 h-96 bg-pink-500/10 rounded-full blur-[120px] pointer-events-none"></div>

    <!-- Content Container -->
    <div class="w-full max-w-lg glass-panel p-8 md:p-10 rounded-3xl text-center relative z-10 animate-float">
        
        <!-- Animated Gears Illustration -->
        <div class="relative w-36 h-36 mx-auto mb-8 flex items-center justify-center">
            
            <!-- Glow background -->
            <div class="absolute inset-0 bg-cyan-500/5 rounded-full blur-2xl animate-glow"></div>

            <!-- Outer Gear (Cyan, 9 teeth) -->
            <svg class="w-24 h-24 text-cyan-400/80 animate-spin-cw filter drop-shadow-[0_0_15px_rgba(34,211,238,0.3)]" viewBox="0 0 100 100" fill="currentColor">
                <path d="M 81.84 33.21 L 94.57 32.17 L 97.51 43.15 L 85.97 48.62 L 85.19 57.61 L 95.60 64.99 L 90.79 75.29 L 78.45 72.06 L 72.06 78.45 L 75.29 90.79 L 64.99 95.60 L 57.61 85.19 L 48.62 85.97 L 43.15 97.51 L 32.17 94.57 L 33.21 81.84 L 25.82 76.67 L 14.22 81.99 L 7.70 72.68 L 16.67 63.60 L 14.33 54.89 L 2.02 51.51 L 3.01 40.18 L 15.72 38.99 L 19.54 30.82 L 12.28 20.32 L 20.32 12.28 L 30.82 19.54 L 38.99 15.72 L 40.18 3.01 L 51.51 2.02 L 54.89 14.33 L 63.60 16.67 L 72.68 7.70 L 81.99 14.22 L 76.67 25.82 Z M 62 50 L 62.00 50.00 L 60.39 44.00 L 56.00 39.61 L 50.00 38.00 L 44.00 39.61 L 39.61 44.00 L 38.00 50.00 L 39.61 56.00 L 44.00 60.39 L 50.00 62.00 L 56.00 60.39 L 60.39 56.00 L 62.00 50.00 Z" />
            </svg>

            <!-- Inner Interlocking Gear (Pink, 6 teeth) -->
            <svg class="w-16 h-16 text-pink-400/85 absolute animate-spin-ccw filter drop-shadow-[0_0_12px_rgba(244,114,182,0.3)]" style="left: 87px; top: 87px;" viewBox="0 0 100 100" fill="currentColor">
                <path d="M 76.47 32.01 L 95.24 28.71 L 99.82 45.82 L 81.91 52.34 L 78.81 63.93 L 91.06 78.54 L 78.54 91.06 L 63.93 78.81 L 52.34 81.91 L 45.82 99.82 L 28.71 95.24 L 32.01 76.47 L 23.53 67.99 L 4.76 71.29 L 0.18 54.18 L 18.09 47.66 L 21.19 36.07 L 8.94 21.46 L 21.46 8.94 L 36.07 21.19 L 47.66 18.09 L 54.18 0.18 L 71.29 4.76 L 67.99 23.53 Z M 60 50 L 60.00 50.00 L 58.66 45.00 L 55.00 41.34 L 50.00 40.00 L 45.00 41.34 L 41.34 45.00 L 40.00 50.00 L 41.34 55.00 L 45.00 58.66 L 50.00 60.00 L 55.00 58.66 L 58.66 55.00 L 60.00 50.00 Z" />
            </svg>
        </div>

        <!-- Glowing Badge -->
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/25 text-xs font-mono font-semibold uppercase tracking-wider mb-6">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            Under Maintenance
        </span>

        <!-- Maintenance Headings -->
        <h1 class="header-font text-2xl md:text-3xl font-extrabold tracking-tight text-white mb-3">
            System Maintenance <br class="hidden sm:inline" />in Progress
        </h1>
        <p class="text-slate-400 text-sm leading-relaxed mb-8 max-w-sm mx-auto font-light">
            We are currently updating our system to make things run better. The system will be back online shortly. Thank you for your patience!
        </p>

        <!-- Access details & controls -->
        <div class="border-t border-slate-800/80 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-left font-sans shrink-0">
                <span class="text-[10px] text-slate-500 font-mono tracking-widest block uppercase">Logged in as</span>
                <span class="font-bold text-slate-350 text-xs block truncate max-w-[180px]"><?= htmlspecialchars($currentUser['fullName']) ?></span>
                <span class="text-[10px] text-slate-500 font-mono block uppercase"><?= htmlspecialchars($currentUser['role']) ?></span>
            </div>
            
            <a 
                href="api.php?action=logout" 
                class="w-full sm:w-auto px-4 py-2 bg-slate-900 border border-slate-800 hover:border-rose-500/30 hover:bg-rose-950/15 text-slate-400 hover:text-rose-400 font-semibold rounded-lg text-xs transition duration-200 flex items-center justify-center gap-1.5"
            >
                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                <span>Disconnect Session</span>
            </a>
        </div>

    </div>

    <!-- Lucide init script -->
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
