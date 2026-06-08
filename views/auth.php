<?php
/**
 * views/auth.php - Login and Register View template
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy") ?> - Portal Authenticator</title>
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
                        <h1 class="font-extrabold text-white text-lg tracking-tight"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy") ?></h1>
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
                &copy; <?= date('Y') ?> <?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix Academy") ?>. All rights reserved.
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
                        <span class="font-extrabold text-white text-md tracking-tight"><?= htmlspecialchars(isset($settings['academyName']) ? $settings['academyName'] : "Brillix ERP") ?></span>
                    </div>

                    <h2 id="auth-title" class="text-2xl md:text-3xl font-extrabold tracking-tight text-white font-sans">
                        Unified Portal Sign In
                    </h2>
                    <p id="auth-subtitle" class="text-xs text-slate-400 mt-2">
                        Enter your official academy address and passkey to run your dashboard.
                    </p>
                </div>

                <!-- Error Box -->
                <div id="auth-error-box" class="hidden p-3 bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400 rounded-xl font-mono flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-4 h-4 shrink-0"></i>
                    <span id="auth-error-msg"></span>
                </div>

                <!-- LOGIN FORM -->
                <form id="login-form" onsubmit="handleLoginSubmit(event)" class="space-y-4 text-xs">
                    <div>
                        <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">STUDENT / STAFF EMAIL ADDRESS</label>
                        <div class="relative flex items-center">
                            <i data-lucide="mail" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                            <input 
                                type="email" 
                                id="login-email"
                                placeholder="Enter your registered email address"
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
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                required
                            />
                        </div>
                    </div>

                    <button 
                        type="submit" 
                        class="w-full py-3.5 bg-[var(--primary-brand)] hover:opacity-90 font-extrabold rounded-xl text-white font-sans text-xs uppercase tracking-wider shadow-lg transition-all"
                    >
                        Authenticate credentials
                    </button>
                </form>

                <!-- REGISTER FORM -->
                <form id="register-form" onsubmit="handleRegisterSubmit(event)" class="hidden space-y-4 text-xs">
                    <div>
                        <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">SCHOLAR FULL NAME</label>
                        <div class="relative flex items-center">
                            <i data-lucide="user" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                            <input 
                                type="text" 
                                id="reg-name"
                                placeholder="e.g. Sahan Gunathilake"
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                required
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide text-[10px]">ONBOARDING AFFILIATE CODE</label>
                            <input 
                                type="text" 
                                id="reg-ref"
                                placeholder="optional"
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl p-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition font-mono uppercase text-center"
                            />
                        </div>

                        <div>
                            <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide text-[10px]">COUNTRY REGION</label>
                            <div class="relative flex items-center">
                                <i data-lucide="map-pin" class="absolute left-3 text-slate-500 w-3.5 h-3.5"></i>
                                <input 
                                    type="text" 
                                    id="reg-country"
                                    value="Sri Lanka"
                                    class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-8 pr-3 text-white focus:outline-none focus:border-[var(--primary-brand)] transition text-center font-bold"
                                />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">MOBILE TELEPHONE CHANNEL</label>
                        <div class="relative flex items-center">
                            <i data-lucide="phone" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                            <input 
                                type="text" 
                                id="reg-phone"
                                placeholder="e.g. +94 77 123 4567"
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">REGISTER CORRESPONDENCE EMAIL</label>
                        <div class="relative flex items-center">
                            <i data-lucide="mail" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                            <input 
                                type="email" 
                                id="reg-email"
                                placeholder="Enter your personal email"
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                required
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-slate-400 block mb-1.5 font-mono font-bold tracking-wide">CHOOSE PERSONAL PASSKEY</label>
                        <div class="relative flex items-center">
                            <i data-lucide="lock" class="absolute left-3 text-slate-500 w-4.5 h-4.5"></i>
                            <input 
                                type="password" 
                                id="reg-password"
                                placeholder="Choose a strong passkey" 
                                class="w-full bg-slate-950 border border-slate-850 rounded-xl py-3 pl-10 pr-3 text-white placeholder-slate-500 focus:outline-none focus:border-[var(--primary-brand)] transition"
                                required
                            />
                        </div>
                    </div>

                    <button 
                        type="submit" 
                        class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 font-extrabold rounded-xl text-slate-950 font-sans text-xs uppercase tracking-wider shadow-lg transition-all"
                    >
                        Deploy student registration
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-800/80 flex justify-between items-center text-xs text-slate-400">
                    <span id="auth-switch-prompt">New Student? <button type="button" onclick="showRegister()" class="text-[var(--primary-brand)] font-bold hover:underline">Self Register</button></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // Check if referral code is in URL search
        const urlParams = new URLSearchParams(window.location.search);
        const refCode = urlParams.get('ref');
        if (refCode) {
            showRegister();
            document.getElementById('reg-ref').value = refCode;
        }

        function showLogin() {
            document.getElementById('register-form').classList.add('hidden');
            document.getElementById('login-form').classList.remove('hidden');
            document.getElementById('auth-title').innerText = "Unified Portal Sign In";
            document.getElementById('auth-subtitle').innerText = "Enter your official academy address and passkey to run your dashboard.";
            document.getElementById('auth-switch-prompt').innerHTML = 'New Student? <button type="button" onclick="showRegister()" class="text-[var(--primary-brand)] font-bold hover:underline">Self Register</button>';
            document.getElementById('auth-error-box').classList.add('hidden');
        }

        function showRegister() {
            document.getElementById('login-form').classList.add('hidden');
            document.getElementById('register-form').classList.remove('hidden');
            document.getElementById('auth-title').innerText = "Scholar Safe Registration";
            document.getElementById('auth-subtitle').innerText = "Create your student dashboard and start learning from virtual masterclasses immediately.";
            document.getElementById('auth-switch-prompt').innerHTML = 'Registered Account? <button type="button" onclick="showLogin()" class="text-[var(--primary-brand)] font-bold hover:underline">Log In</button>';
            document.getElementById('auth-error-box').classList.add('hidden');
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

        function handleRegisterSubmit(e) {
            e.preventDefault();
            const fullName = document.getElementById('reg-name').value;
            const email = document.getElementById('reg-email').value;
            const password = document.getElementById('reg-password').value;
            const phone = document.getElementById('reg-phone').value;
            const country = document.getElementById('reg-country').value;
            const referredByCode = document.getElementById('reg-ref').value;
            const errorBox = document.getElementById('auth-error-box');
            const errorMsg = document.getElementById('auth-error-msg');

            errorBox.classList.add('hidden');

            fetch('api.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ fullName, email, password, phone, country, referredByCode })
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
