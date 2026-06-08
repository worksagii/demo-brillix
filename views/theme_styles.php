<?php
/**
 * views/theme_styles.php - Dynamic white-label CSS overrides generator
 */

function hexToRgb($hex) {
    if (!$hex) return "59, 130, 246";
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) != 6) return "59, 130, 246";
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "$r, $g, $b";
}

function renderThemeStyles($settings) {
    if (!$settings) return;

    $pri = isset($settings['primaryColor']) ? $settings['primaryColor'] : "#3b82f6";
    $sec = isset($settings['secondaryColor']) ? $settings['secondaryColor'] : "#10b981";
    $sd = isset($settings['sidebarColor']) ? $settings['sidebarColor'] : "#0f172a";
    $fontName = isset($settings['systemFont']) ? $settings['systemFont'] : "Inter";

    $primaryRgb = hexToRgb($pri);
    $secondaryRgb = hexToRgb($sec);
    $sidebarRgb = hexToRgb($sd);

    $fontFamilies = [
        "Inter" => "family=Inter:wght@300;400;500;600;700",
        "Space Grotesk" => "family=Space+Grotesk:wght@400;500;600;700",
        "Outfit" => "family=Outfit:wght@300;400;500;600;700",
        "Playfair Display" => "family=Playfair+Display:ital,wght@0,400;0,600;1,400",
        "JetBrains Mono" => "family=JetBrains+Mono:wght@400;500;600",
        "Sora" => "family=Sora:wght@300;400;500;600;700",
        "Plus Jakarta Sans" => "family=Plus+Jakarta+Sans:wght@300;400;500;600;700",
        "Syne" => "family=Syne:wght@400;500;700;800",
        "Cinzel" => "family=Cinzel:wght@400;600;700",
        "Montserrat" => "family=Montserrat:wght@300;400;500;600;700"
    ];

    $fontParam = isset($fontFamilies[$fontName]) ? $fontFamilies[$fontName] : $fontFamilies["Inter"];

    $priLower = strtolower($pri);
    $secLower = strtolower($sec);

    $themeMode = isset($settings['themeMode']) ? $settings['themeMode'] : 'dark';

    $isDarkSaaS = ($themeMode === 'dark' && $priLower === "#6366f1" && $secLower === "#a855f7");
    $isNatureMinimal = ($themeMode === 'light' && $priLower === "#16a34a");
    $isGlassmorphism = ($themeMode === 'dark' && $priLower === "#ec4899" && $secLower === "#8b5cf6");
    $isBrutalist = ($themeMode === 'light' && $priLower === "#000000" && $secLower === "#ffffff");
    $isGamingNeon = ($themeMode === 'dark' && $priLower === "#00ffd0" && $secLower === "#ff0055");
    $isCorporateClean = ($themeMode === 'light' && $priLower === "#1e40af" && $secLower === "#0ea5e9");
    $isSoftMobile = ($themeMode === 'light' && $priLower === "#f472b6" && $secLower === "#fb7185");
    $isAiInterface = ($themeMode === 'dark' && $priLower === "#6366f1" && $secLower === "#4f46e5");
    $isEcommerceElegant = ($themeMode === 'light' && $priLower === "#d4af37" && $secLower === "#1a1a1a");
    $isCyberpunk = ($themeMode === 'dark' && $priLower === "#f3f315" && $secLower === "#ff0055");

    $isLightTheme = ($themeMode === 'light');

    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?<?= $fontParam ?>&display=swap');

        :root {
            --primary-brand: <?= $pri ?>;
            --secondary-brand: <?= $sec ?>;
            --sidebar-brand: <?= $sd ?>;
            --primary-rgb: <?= $primaryRgb ?>;
            --secondary-rgb: <?= $secondaryRgb ?>;
            --sidebar-rgb: <?= $sidebarRgb ?>;
        }
        
        body, input, select, textarea, button, p, span, div, h1, h2, h3, h4, h5, h6, a {
            font-family: "<?= $fontName ?>", "Inter", ui-sans-serif, system-ui, sans-serif !important;
        }

        .font-mono, code, pre, .font-mono * {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        }

        body {
            background-color: <?= $sd ?> !important;
            background-image: radial-gradient(circle at 10% 20%, rgba(<?= $primaryRgb ?>, 0.08) 0%, transparent 40%), 
                              radial-gradient(circle at 90% 80%, rgba(<?= $secondaryRgb ?>, 0.08) 0%, transparent 40%) !important;
            background-attachment: fixed !important;
            transition: background-color 0.4s ease, background-image 0.4s ease;
        }

        .glass-panel,
        .bg-slate-900\/50,
        .bg-slate-900\/80,
        .bg-slate-900\/60 {
            background-color: rgba(<?= $sidebarRgb ?>, 0.65) !important;
            backdrop-filter: blur(14px) !important;
            -webkit-backdrop-filter: blur(14px) !important;
            border-color: rgba(<?= $primaryRgb ?>, 0.15) !important;
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5), 
                        inset 0 1px 1px 0 rgba(255, 255, 255, 0.05),
                        0 0 15px -3px rgba(<?= $primaryRgb ?>, 0.05) !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .bg-slate-900 {
            background-color: rgba(<?= $sidebarRgb ?>, 1) !important;
            border-color: rgba(<?= $primaryRgb ?>, 0.1) !important;
        }

        .bg-slate-950 {
            background-color: rgba(8, 10, 20, 1) !important;
            border-color: rgba(<?= $primaryRgb ?>, 0.08) !important;
        }

        .hover\:bg-slate-800\/50:hover,
        .hover\:bg-slate-900:hover,
        .hover\:bg-slate-800:hover {
            background-color: rgba(<?= $primaryRgb ?>, 0.08) !important;
            border-color: rgba(<?= $primaryRgb ?>, 0.3) !important;
            box-shadow: 0 0 12px 1px rgba(<?= $primaryRgb ?>, 0.1) !important;
        }

        input, select, textarea {
            border-color: rgba(<?= $primaryRgb ?>, 0.2) !important;
            background-color: rgba(15, 23, 42, 0.6) !important;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus, textarea:focus {
            border-color: <?= $pri ?> !important;
            box-shadow: 0 0 8px 0 rgba(<?= $primaryRgb ?>, 0.3) !important;
            outline: none !important;
        }

        .bg-blue-600 {
            background-color: <?= $pri ?> !important;
            box-shadow: 0 0 12px -1px rgba(<?= $primaryRgb ?>, 0.5) !important;
        }
        
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(<?= $sidebarRgb ?>, 0.3);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(<?= $primaryRgb ?>, 0.25);
            border-radius: 999px;
            border: 2px solid <?= $sd ?>;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(<?= $primaryRgb ?>, 0.45);
        }

        <?php if ($isLightTheme): ?>
            body {
                background-color: <?= $sd ?> !important;
                background-image: none !important;
            }

            .glass-panel, 
            .bg-slate-900, 
            .bg-slate-950, 
            .bg-slate-900\/50, 
            .bg-slate-900\/60, 
            .bg-slate-900\/80, 
            .bg-slate-800, 
            .bg-slate-850, 
            .bg-slate-855,
            .bg-slate-955,
            .bg-slate-950\/60,
            .bg-slate-950\/80 {
                background-color: #ffffff !important;
                color: #0f172a !important;
                border-color: #e2e8f0 !important;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03) !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
            }

            p, span, h1, h2, h3, h4, h5, h6, label {
                color: #1e293b !important;
            }

            .text-white, 
            .text-slate-50, 
            .text-slate-100, 
            .text-slate-200, 
            .text-slate-300, 
            .text-zinc-100, 
            .text-zinc-200, 
            .text-zinc-300,
            .text-gray-100,
            .text-gray-200,
            .text-gray-300 {
                color: #0f172a !important;
            }

            /* Preserve white text on primary/accent backgrounds and buttons in light theme */
            .bg-blue-600, .bg-blue-600 *,
            .bg-emerald-600, .bg-emerald-600 *,
            .bg-\[var\(--primary-brand\)\], .bg-\[var\(--primary-brand\)\] *,
            .bg-emerald-500, .bg-emerald-500 *,
            button.bg-emerald-600, button.bg-emerald-600 *,
            button.bg-blue-600, button.bg-blue-600 *,
            button.text-white, button.text-white * {
                color: #ffffff !important;
            }

            .text-slate-400, 
            .text-slate-405, 
            .text-slate-450, 
            .text-slate-455, 
            .text-zinc-400, 
            .text-gray-400 {
                color: #475569 !important;
            }

            .text-slate-500, 
            .text-zinc-500, 
            .text-gray-500 {
                color: #64748b !important;
            }

            .border-slate-800, 
            .border-slate-850, 
            .border-slate-855, 
            .border-slate-700, 
            .border-slate-750 {
                border-color: #e2e8f0 !important;
            }

            input, select, textarea {
                background-color: #ffffff !important;
                color: #0f172a !important;
                border: 1px solid #cbd5e1 !important;
            }
            input:focus, select:focus, textarea:focus {
                border-color: <?= $pri ?> !important;
                box-shadow: 0 0 0 3px rgba(<?= $primaryRgb ?>, 0.15) !important;
            }
            input::placeholder, textarea::placeholder {
                color: #94a3b8 !important;
            }

            .bg-slate-900\/30 {
                background-color: #f8fafc !important;
            }

            .hover\:bg-slate-800\/50:hover, 
            .hover\:bg-slate-900:hover, 
            .hover\:bg-slate-850:hover, 
            .hover\:bg-slate-800:hover {
                background-color: #f1f5f9 !important;
                border-color: #cbd5e1 !important;
                box-shadow: none !important;
            }

            .bg-slate-800 {
                background-color: #f1f5f9 !important;
                color: #475569 !important;
            }
        <?php endif; ?>

        <?php if ($isDarkSaaS): ?>
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: rgba(15, 23, 42, 0.72) !important;
                border-color: rgba(99, 102, 241, 0.22) !important;
                box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.03) !important;
            }
        <?php endif; ?>

        <?php if ($isNatureMinimal): ?>
            body {
                background-color: #faf9f6 !important;
                background-image: radial-gradient(circle at 100% 0%, rgba(22, 163, 74, 0.04) 0%, transparent 40%) !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: #ffffff !important;
                border-color: rgba(22, 163, 74, 0.15) !important;
                box-shadow: 0 8px 24px -4px rgba(22, 163, 74, 0.04), 0 2px 8px -2px rgba(0, 0, 0, 0.01) !important;
                border-radius: 12px !important;
            }
            input:focus, select:focus, textarea:focus {
                border-color: #16a34a !important;
                box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18) !important;
            }
        <?php endif; ?>

        <?php if ($isGlassmorphism): ?>
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50, .bg-slate-900\/60, .bg-slate-900\/80 {
                background-color: rgba(9, 4, 26, 0.42) !important;
                backdrop-filter: blur(28px) saturate(190%) !important;
                -webkit-backdrop-filter: blur(28px) saturate(190%) !important;
                border: 1px solid rgba(255, 255, 255, 0.08) !important;
                box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.45) !important;
            }
            body {
                background-image: radial-gradient(circle at 10% 20%, rgba(236, 72, 153, 0.12) 0%, transparent 45%), 
                                  radial-gradient(circle at 90% 80%, rgba(139, 92, 246, 0.12) 0%, transparent 45%) !important;
            }
        <?php endif; ?>

        <?php if ($isBrutalist): ?>
            body {
                background-color: #fcfcfc !important;
                background-image: none !important;
            }
            .glass-panel, 
            .bg-slate-900, 
            .bg-slate-950, 
            .bg-slate-900\/50, 
            .bg-slate-900\/60, 
            .bg-slate-905, 
            select, input, textarea, button, 
            .rounded-xl, .rounded-lg, .rounded,
            .border {
                border: 3px solid #000000 !important;
                box-shadow: 6px 6px 0px 0px #000000 !important;
                border-radius: 0px !important;
                background-color: #ffffff !important;
                color: #000000 !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
            }
            
            p, span, h1, h2, h3, h4, h5, h6, label, div, a {
                color: #000000 !important;
                font-weight: 500;
            }
            h1, h2, h3, h4 {
                font-weight: 800 !important;
                text-transform: uppercase !important;
            }

            .border-slate-800, .border-slate-850, .border-slate-855, .border-slate-700 {
                border-color: #000000 !important;
                border-width: 2.5px !important;
            }
            button:hover, input:focus, select:focus, textarea:focus {
                background-color: #f3f4f6 !important;
                box-shadow: 3px 3px 0px 0px #000000 !important;
                transform: translate(2px, 2px);
            }
        <?php endif; ?>

        <?php if ($isGamingNeon): ?>
            body {
                background-image: radial-gradient(circle at 15% 15%, rgba(0, 255, 208, 0.12) 0%, transparent 50%), 
                                  radial-gradient(circle at 85% 85%, rgba(255, 0, 85, 0.12) 0%, transparent 50%) !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                border-color: rgba(0, 255, 208, 0.25) !important;
                background-color: rgba(7, 2, 13, 0.85) !important;
                box-shadow: 0 0 20px rgba(0, 255, 208, 0.08), 
                            0 10px 40px -10px rgba(0, 0, 0, 0.85) !important;
            }
            input:focus, select:focus, textarea:focus {
                box-shadow: 0 0 12px 1px rgba(0, 255, 208, 0.45) !important;
                border-color: #00ffd0 !important;
            }
            button:hover {
                box-shadow: 0 0 15px rgba(255, 0, 85, 0.45) !important;
                border-color: #ff0055 !important;
            }
        <?php endif; ?>

        <?php if ($isCorporateClean): ?>
            body {
                background-color: #f8fafc !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: #ffffff !important;
                border-color: #e2e8f0 !important;
                box-shadow: 0 1px 4px rgba(0,0,0,0.02), 0 15px 30px -5px rgba(0,0,0,0.03) !important;
                border-radius: 8px !important;
            }
        <?php endif; ?>

        <?php if ($isSoftMobile): ?>
            body {
                background-color: #fff7ed !important;
                background-image: radial-gradient(circle at 0% 0%, rgba(244, 114, 182, 0.05) 0%, transparent 40%) !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: #ffffff !important;
                border-color: rgba(244, 114, 182, 0.18) !important;
                box-shadow: 0 10px 30px rgba(244, 114, 182, 0.04), 0 1px 4px rgba(0, 0, 0, 0.01) !important;
                border-radius: 18px !important;
            }
            input, select, textarea {
                background-color: #fffaf5 !important;
                border-color: #fbcfe8 !important;
                border-radius: 12px !important;
            }
            .border-slate-800, .border-slate-850, .border-slate-855 {
                border-color: #fbcfe8 !important;
            }
        <?php endif; ?>

        <?php if ($isAiInterface): ?>
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: rgba(3, 7, 18, 0.85) !important;
                border-color: rgba(99, 102, 241, 0.28) !important;
                box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.9), inset 0 1px 0 rgba(255, 255, 255, 0.05) !important;
            }
        <?php endif; ?>

        <?php if ($isEcommerceElegant): ?>
            body {
                background-color: #fbfbfb !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: #ffffff !important;
                border: 1px solid rgba(212, 175, 55, 0.25) !important;
                box-shadow: 0 4px 30px rgba(0, 0, 0, 0.02) !important;
                border-radius: 4px !important;
            }
            input:focus, select:focus, textarea:focus {
                border-color: #d4af37 !important;
                box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.15) !important;
            }
        <?php endif; ?>

        <?php if ($isCyberpunk): ?>
            body {
                background-image: radial-gradient(circle at 50% 10%, rgba(243, 243, 21, 0.08) 0%, transparent 60%), 
                                  radial-gradient(circle at 90% 90%, rgba(255, 0, 85, 0.12) 0%, transparent 55%) !important;
            }
            .glass-panel, .bg-slate-900, .bg-slate-950, .bg-slate-900\/50 {
                background-color: rgba(2, 0, 5, 0.95) !important;
                border: 1px solid #ff0055 !important;
                border-left: 5px solid #f3f315 !important;
                box-shadow: 0 4px 25px rgba(255, 0, 85, 0.2) !important;
                border-radius: 3px !important;
            }
            input, select, textarea {
                border-radius: 3px !important;
                background-color: rgba(2, 0, 5, 0.8) !important;
            }
            button {
                border-radius: 3px !important;
                text-transform: uppercase !important;
                font-weight: 800 !important;
                letter-spacing: 0.05em !important;
            }
        <?php endif; ?>
    </style>
    <?php
}
