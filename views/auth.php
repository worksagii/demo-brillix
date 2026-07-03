<?php
/**
 * views/auth.php - Login and Register View template
 */

if (!defined('DB_FILE')) {
    header('Location: ../index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?> - Portal Authenticator</title>
    
    <!-- PWA Manifest & Mobile Styling Meta Tags -->
    <link rel="manifest" href="manifest.json?v=2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Academy ERP">
    <link rel="apple-touch-icon" href="assets/logo.png">
    
    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(reg => console.log('Service Worker registered successfully', reg.scope))
                    .catch(err => console.error('Service Worker registration failed', err));
            });
        }
    </script>

    <!-- Tailwind CSS Local -->
    <script src="assets/js/tailwind.js"></script>
    <!-- Lucide Icons Local Script -->
    <script src="assets/js/lucide.js"></script>
    <?php 
    // Force the Authenticator/Login page to always render in premium, high-contrast Dark Mode.
    // This maintains readability, prevents washed-out light mode rendering, and showcases the branding assets beautifully.
    $authSettings = $settings;
    if ($authSettings) {
        $authSettings['themeMode'] = 'dark';
        $authSettings['sidebarColor'] = '#0f172a'; // Deep slate dark background
        // Keep the user's custom primary/secondary colors intact for white-label branding
        $authSettings['primaryColor'] = isset($settings['primaryColor']) ? $settings['primaryColor'] : '#3b82f6';
        $authSettings['secondaryColor'] = isset($settings['secondaryColor']) ? $settings['secondaryColor'] : '#10b981';
    } else {
        $authSettings = [
            'themeMode' => 'dark',
            'sidebarColor' => '#0f172a',
            'primaryColor' => '#3b82f6',
            'secondaryColor' => '#10b981'
        ];
    }
    renderThemeStyles($authSettings); 
    ?>
</head>
<body class="min-h-screen text-slate-200 font-sans">

    <div class="flex flex-col md:flex-row min-h-screen bg-slate-950 text-slate-200">
        
        <!-- Onboarding Left Panel -->
        <div class="hidden md:flex md:w-[42%] bg-slate-900 p-12 flex-col justify-between border-r border-slate-800 relative overflow-hidden">
            <div class="absolute inset-0 opacity-15" style="background: radial-gradient(circle at top right, var(--primary-brand), transparent 65%);"></div>
            <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-[var(--primary-brand)] rounded-full blur-[120px] opacity-10"></div>
            
            <div class="relative z-10 space-y-6">
                <div class="flex items-center gap-3">
                    <?php if (isset($settings['academyLogo']) && (strpos($settings['academyLogo'], 'http') === 0 || strpos($settings['academyLogo'], '/') === 0 || strpos($settings['academyLogo'], 'data:') === 0 || strpos($settings['academyLogo'], 'uploads/') === 0)): ?>
                        <img src="<?= htmlspecialchars($settings['academyLogo']) ?>" alt="Academy Logo" class="h-10 w-auto object-contain rounded bg-slate-950/20 px-2 py-1 border border-slate-800" referrerPolicy="no-referrer" />
                    <?php else: ?>
                        <i data-lucide="graduation-cap" class="text-[var(--primary-brand)] w-9 h-9"></i>
                    <?php endif; ?>
                    <div>
                        <h1 class="font-extrabold text-white text-lg tracking-tight"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?></h1>
                        <span class="text-[9px] font-mono tracking-widest text-[#10b981] uppercase">&bull; Certified ERP Core</span>
                    </div>
                </div>
                
                <div class="py-6">
                    <h2 class="text-3xl font-extrabold leading-tight tracking-tight text-white">
                        Sri Lanka's Unified Cloud Education Enterprise Center
                    </h2>
                    <p class="text-sm text-slate-400 mt-4 leading-relaxed">
                        Coordinate live Zoom lectures, manage digital resources, process student invoices & bank receipts, organize affiliate marketers, and distribute verifiable PDF credentials inside one high-performance SaaS engine.
                    </p>
                </div>
            </div>

            <div class="relative z-10 text-[10px] text-slate-500 font-mono">
                &copy; <?= date('Y') ?> <?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?>. All rights reserved.
            </div>
        </div>

        <!-- Core Form Panel -->
        <div class="flex-1 flex flex-col justify-center p-6 sm:p-12 md:p-16 relative bg-slate-950">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(59,130,246,0.02),transparent_70%)]"></div>
            
            <div class="max-w-md w-full mx-auto space-y-8 relative z-10 bg-slate-900/60 backdrop-blur-xl border border-slate-850 p-8 rounded-2xl shadow-2xl">
                
                <div class="text-center sm:text-left">
                    <div class="md:hidden flex items-center justify-center sm:justify-start gap-2.5 mb-6">
                        <?php if (isset($settings['academyLogo']) && (strpos($settings['academyLogo'], 'http') === 0 || strpos($settings['academyLogo'], '/') === 0 || strpos($settings['academyLogo'], 'data:') === 0 || strpos($settings['academyLogo'], 'uploads/') === 0)): ?>
                            <img src="<?= htmlspecialchars($settings['academyLogo']) ?>" alt="Logo" class="h-8 w-auto object-contain rounded" referrerPolicy="no-referrer" />
                        <?php else: ?>
                            <i data-lucide="graduation-cap" class="text-[var(--primary-brand)] w-8 h-8"></i>
                        <?php endif; ?>
                        <span class="font-extrabold text-white text-md tracking-tight"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Academy ERP") ?></span>
                    </div>

                    <h2 id="auth-title" class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">
                        Unified Portal Sign In
                    </h2>
                    <p id="auth-subtitle" class="text-xs text-slate-400 mt-2">
                        Enter your official academy address and passkey to run your dashboard.
                    </p>
                </div>

                <?php 
                $emergencyActive = !empty($settings['emergencyTechnicalLock']);
                $emergencyScope = isset($settings['emergencyLockScope']) ? $settings['emergencyLockScope'] : 'global';
                $isGlobalEmergency = ($emergencyActive && $emergencyScope === 'global');
                $hasEmergencyErrorParam = !empty($_GET['emergency_error']);
                
                if ($isGlobalEmergency || $hasEmergencyErrorParam): 
                ?>
                    <!-- Emergency Red Alert Message -->
                    <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400 rounded-xl font-sans flex items-start gap-3 shadow-lg shadow-rose-950/20">
                        <i data-lucide="alert-octagon" class="w-5 h-5 shrink-0 animate-pulse text-rose-500"></i>
                        <div class="flex-1">
                            <span class="font-bold block uppercase tracking-wider text-[10px] text-rose-500 mb-0.5 font-mono">Emergency System Lock</span>
                            <span class="leading-relaxed font-sans">Technical issue detected. System login is temporarily disabled. Please contact Technical Management immediately.</span>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Error Box -->
                    <div id="auth-error-box" class="hidden p-3 bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400 rounded-xl font-mono flex items-center gap-2">
                        <i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i>
                        <span id="auth-error-msg"></span>
                    </div>
                <?php endif; ?>

                <?php if ($isGlobalEmergency): ?>
                    <div class="text-center py-6 border border-slate-800/80 bg-slate-950/50 rounded-xl">
                        <div class="inline-flex p-3 bg-slate-900 border border-rose-500/20 rounded-full text-rose-500/80 mb-3 animate-pulse">
                            <i data-lucide="lock" class="w-6 h-6"></i>
                        </div>
                        <p class="text-slate-400 text-xs font-sans px-4">This portal is currently locked by Technical Management for general maintenance or emergency updates.</p>
                    </div>
                <?php else: ?>
                    <!-- LOGIN FORM -->
                    <form id="login-form" onsubmit="handleLoginSubmit(event)" autocomplete="off" class="space-y-4 text-xs">
                        <div>
                            <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">STUDENT / STAFF EMAIL OR USERNAME</label>
                            <div class="relative flex items-center">
                                <i data-lucide="user" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                                <input 
                                    type="text" 
                                    id="login-email"
                                    placeholder="Enter registered email or username"
                                    autocomplete="off"
                                    class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                    required
                                />
                            </div>
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">SECURE USER PASSKEY</label>
                            <div class="relative flex items-center">
                                <i data-lucide="lock" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                                <input 
                                    type="password" 
                                    id="login-password"
                                    placeholder="Enter your personal passkey" 
                                    autocomplete="new-password"
                                    class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-12 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                    required
                                />
                                <button 
                                    type="button"
                                    onclick="togglePasswordVisibility('login-password', this)"
                                    class="absolute right-3 text-slate-500 hover:text-white transition focus:outline-none"
                                    title="Toggle Password Visibility"
                                >
                                    <i data-lucide="eye" class="w-4.5 h-4.5"></i>
                                </button>
                            </div>
                        </div>

                        <button 
                            type="submit" 
                            class="w-full py-3.5 bg-[var(--primary-brand)] hover:opacity-90 font-extrabold rounded-xl text-white font-sans text-xs uppercase tracking-wider shadow-lg transition-all"
                        >
                            Authenticate credentials
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('security_error')) {
                const errorBox = document.getElementById('auth-error-box');
                const errorMsg = document.getElementById('auth-error-msg');
                if (errorBox && errorMsg) {
                    errorMsg.innerText = "Portal security error. Please contact ERP technical management.";
                    errorBox.classList.remove('hidden');
                }
            }
            setTimeout(() => {
                const emailInput = document.getElementById('login-email');
                const passwordInput = document.getElementById('login-password');
                if (emailInput && emailInput.value === 'student@academyerp.com') {
                    emailInput.value = '';
                }
                if (passwordInput && passwordInput.value === 'student123') {
                    passwordInput.value = '';
                }
            }, 50);
        });

        lucide.createIcons();

        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function handleLoginSubmit(e) {
            e.preventDefault();
            const email = document.getElementById('login-email').value;
            const password = document.getElementById('login-password').value;
            const errorBox = document.getElementById('auth-error-box');
            const errorMsg = document.getElementById('auth-error-msg');

            errorBox.classList.add('hidden');

            fetch('api.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    errorMsg.innerText = data.error;
                    errorBox.classList.remove('hidden');
                } else if (data.success) {
                    window.location.reload();
                }
            })
            .catch(err => {
                errorMsg.innerText = "Connection failed. Make sure your PHP server is running.";
                errorBox.classList.remove('hidden');
            });
        }
    </script>
</body>
</html>
