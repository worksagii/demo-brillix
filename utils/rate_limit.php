<?php
/**
 * utils/rate_limit.php - IP-based Rate Limiter and DDoS Mitigation
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration
define('RATE_LIMIT_WINDOW', 60); // time window in seconds
define('RATE_LIMIT_MAX_REQUESTS', 120); // maximum requests per window
define('RATE_LIMIT_FILE', __DIR__ . '/../data/rate_limit.json');

function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
}

function checkRateLimit($isApi = false) {
    $ip = getClientIP();
    $now = time();

    // Ensure directory exists
    $dir = dirname(RATE_LIMIT_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    // Read existing rate limit logs using file locking for concurrency safety
    $limits = [];
    if (file_exists(RATE_LIMIT_FILE)) {
        $fp = fopen(RATE_LIMIT_FILE, 'c+');
        if ($fp) {
            flock($fp, LOCK_SH);
            $content = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            $limits = json_decode($content, true);
            if (!is_array($limits)) {
                $limits = [];
            }
        }
    }

    // Initialize or clean up requests for this IP
    if (!isset($limits[$ip])) {
        $limits[$ip] = [];
    }

    // Filter requests in the current window
    $cutoff = $now - RATE_LIMIT_WINDOW;
    $limits[$ip] = array_filter($limits[$ip], function($timestamp) use ($cutoff) {
        return $timestamp > $cutoff;
    });

    // Count requests
    $requestCount = count($limits[$ip]);

    // Check if limit exceeded
    if ($requestCount >= RATE_LIMIT_MAX_REQUESTS) {
        // Log DDoS audit event if possible
        if (function_exists('appendAudit')) {
            if (!isset($_SESSION['last_rate_limit_log']) || ($now - $_SESSION['last_rate_limit_log'] > 15)) {
                $_SESSION['last_rate_limit_log'] = $now;
                appendAudit('system', 'Rate Limiter', 'System Security', 'DDOS Threshold Exceeded', "IP $ip blocked after $requestCount requests in window.");
            }
        }

        // Return 429 response
        http_response_code(429);
        if ($isApi) {
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Too many requests.',
                'message' => 'Rate limit exceeded. System security threshold initiated. Please retry in a moment.',
                'retryAfter' => RATE_LIMIT_WINDOW
            ]);
            exit;
        } else {
            renderRateLimitScreen();
            exit;
        }
    }

    // Record this request
    $limits[$ip][] = $now;

    // Write updated logs using exclusive lock
    $fp = fopen(RATE_LIMIT_FILE, 'c+');
    if ($fp) {
        if (flock($fp, LOCK_EX)) {
            // Clean up other old IPs to keep file size minimal
            foreach ($limits as $otherIp => $timestamps) {
                $limits[$otherIp] = array_filter($timestamps, function($ts) use ($cutoff) {
                    return $ts > $cutoff;
                });
                if (empty($limits[$otherIp])) {
                    unset($limits[$otherIp]);
                }
            }

            ftruncate($fp, 0);
            fwrite($fp, json_encode($limits));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
}

function renderRateLimitScreen() {
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Security Block - Brillix Academy</title>
        <!-- Tailwind CSS Local -->
        <script src="assets/js/tailwind.js"></script>
        <!-- Lucide Icons Local -->
        <script src="assets/js/lucide.js"></script>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Outfit', sans-serif;
                background: radial-gradient(circle at center, #0f172a 0%, #020617 100%);
            }
            .font-code {
                font-family: 'JetBrains Mono', monospace;
            }
            .glass-panel {
                background: rgba(15, 23, 42, 0.65);
                backdrop-filter: blur(12px);
                border: 1px solid rgba(255, 255, 255, 0.08);
            }
        </style>
    </head>
    <body class="min-h-screen text-slate-100 flex items-center justify-center p-4">
        <div class="max-w-md w-full glass-panel rounded-2xl p-8 text-center relative overflow-hidden shadow-2xl">
            <!-- Pulsing outer glow security shield -->
            <div class="absolute -top-20 -left-20 w-40 h-40 bg-rose-500/10 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-20 -right-20 w-40 h-40 bg-blue-500/10 rounded-full blur-3xl"></div>

            <div class="flex justify-center mb-6">
                <div class="p-4 bg-rose-500/10 rounded-full border border-rose-500/30 animate-pulse text-rose-500">
                    <i data-lucide="shield-alert" class="w-12 h-12"></i>
                </div>
            </div>

            <h1 class="text-2xl font-black text-white tracking-tight uppercase mb-2">Security Block Activated</h1>
            <p class="text-slate-400 text-sm mb-6 leading-relaxed">
                Our DDoS mitigation logs detected an unusually high volume of requests from your connection. To protect student portal services, access is temporarily limited.
            </p>

            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 mb-6 font-code text-xs text-left space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-500">Client IP Address:</span>
                    <span class="text-slate-300 font-bold"><?= htmlspecialchars(getClientIP()) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Trigger Threshold:</span>
                    <span class="text-rose-400 font-bold"><?= RATE_LIMIT_MAX_REQUESTS ?> req / <?= RATE_LIMIT_WINDOW ?>s</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Security Rule ID:</span>
                    <span class="text-slate-300 font-bold">SEC-RULE-DDOS-429</span>
                </div>
            </div>

            <div class="text-xs text-slate-500 mb-6 flex items-center justify-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-blue-400"></i>
                <span>Your portal access will restore automatically.</span>
            </div>

            <div class="flex gap-3 justify-center">
                <button onclick="window.location.reload();" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-850 border border-slate-800 rounded-lg text-xs font-bold transition flex items-center gap-2 text-slate-300">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-blue-400"></i>
                    <span>Retry Request</span>
                </button>
            </div>
        </div>

        <script>
            lucide.createIcons();
        </script>
    </body>
    </html>
    <?php
}
