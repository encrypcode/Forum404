<?php
// ======================================================================
// FORUM404 v3.0 - DARKFORUMS CLONE
// FULL VERSION - THREAD CLICKABLE + SUPER SECURITY + SESSION PERMANENT
// ADDED: Anti DDOS, Anti XSS, Anti SQL Injection, Anti Deface
// ADDED: DM System, Member Check, Rank Check, Calendar, Search
// ======================================================================

// ==================== ANTI DDOS/DOS PROTECTION ====================
$rate_limit_file = DATA_DIR . 'rate_limit.json';
$rate_limit_data = file_exists($rate_limit_file) ? json_decode(file_get_contents($rate_limit_file), true) : [];

$client_ip = $_SERVER['REMOTE_ADDR'];
$current_time = time();

foreach ($rate_limit_data as $ip => $data) {
    if ($current_time - $data['timestamp'] > 3600) {
        unset($rate_limit_data[$ip]);
    }
}

if (isset($rate_limit_data[$client_ip])) {
    $requests_in_minute = $rate_limit_data[$client_ip]['count'];
    $time_diff = $current_time - $rate_limit_data[$client_ip]['timestamp'];
    
    if ($time_diff < 60 && $requests_in_minute >= 60) {
        header('HTTP/1.1 429 Too Many Requests');
        die('Too many requests. Please slow down.');
    }
    
    if ($time_diff < 60) {
        $rate_limit_data[$client_ip]['count']++;
    } else {
        $rate_limit_data[$client_ip] = ['count' => 1, 'timestamp' => $current_time];
    }
} else {
    $rate_limit_data[$client_ip] = ['count' => 1, 'timestamp' => $current_time];
}
file_put_contents($rate_limit_file, json_encode($rate_limit_data));

// ==================== SUPER SECURITY HEADERS ====================
// Mencegah clickjacking
header("X-Frame-Options: DENY");
// Mencegah MIME type sniffing
header("X-Content-Type-Options: nosniff");
// Mengaktifkan XSS protection di browser
header("X-XSS-Protection: 1; mode=block");
// Mencegah referrer leakage
header("Referrer-Policy: strict-origin-when-cross-origin");
// Content Security Policy - ketat
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://code.jquery.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; img-src 'self' data: https:; font-src 'self' https://cdnjs.cloudflare.com; connect-src 'self';");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");

// ==================== ANTI XSS & DEFACE PATTERNS ====================
$XSS_PATTERNS = [
    '/<script\b[^>]*>/i', '/<\/script>/i', '/<iframe\b[^>]*>/i', '/<\/iframe>/i',
    '/<object\b[^>]*>/i', '/<\/object>/i', '/<embed\b[^>]*>/i', '/<applet\b[^>]*>/i',
    '/<svg\b[^>]*>/i', '/<\/svg>/i', '/<math\b[^>]*>/i', '/<\/math>/i',
    '/onload\s*=/i', '/onclick\s*=/i', '/onerror\s*=/i', '/onmouseover\s*=/i',
    '/onfocus\s*=/i', '/onblur\s*=/i', '/onchange\s*=/i', '/onsubmit\s*=/i',
    '/onkeydown\s*=/i', '/onkeypress\s*=/i', '/onkeyup\s*=/i', '/onmouseout\s*=/i',
    '/onmousedown\s*=/i', '/onmouseup\s*=/i', '/onmousemove\s*=/i', '/oncontextmenu\s*=/i',
    '/onreset\s*=/i', '/onselect\s*=/i', '/ondblclick\s*=/i', '/onresize\s*=/i',
    '/onscroll\s*=/i', '/onunload\s*=/i', '/onbeforeunload\s*=/i',
    '/javascript:/i', '/vbscript:/i', '/data:text\/html/i', '/eval\s*\(/i',
    '/document\.write\s*\(/i', '/document\.writeln\s*\(/i', '/window\.location/i',
    '/alert\s*\(/i', '/prompt\s*\(/i', '/confirm\s*\(/i', '/console\.log/i',
    '/fetch\s*\(/i', '/XMLHttpRequest/i', '/setTimeout\s*\(/i', '/setInterval\s*\(/i',
    '/Function\s*\(/i', '/atob\s*\(/i', '/btoa\s*\(/i', '/decodeURIComponent\s*\(/i',
    '/encodeURIComponent\s*\(/i', '/unescape\s*\(/i', '/escape\s*\(/i',
    '/<img\b[^>]*onerror/i', '/<body\b[^>]*onload/i', '/<video\b[^>]*onerror/i',
    '/<audio\b[^>]*onerror/i', '/<source\b[^>]*onerror/i', '/<track\b[^>]*onerror/i',
    '/<a\s+[^>]*href\s*=\s*["\']javascript:[^"\']*["\'][^>]*>/i',
    '/<a\s+[^>]*href\s*=\s*javascript:[^\s>]+/i',
    '/<img\s+[^>]*src\s*=\s*["\']javascript:[^"\']*["\'][^>]*>/i',
    '/<img\s+[^>]*src\s*=\s*javascript:[^\s>]+/i',
    '/<div\s+[^>]*on\w+\s*=/i', '/<span\s+[^>]*on\w+\s*=/i',
    '/<p\s+[^>]*on\w+\s*=/i', '/<form\s+[^>]*on\w+\s*=/i',
    '/<input\s+[^>]*on\w+\s*=/i', '/<textarea\s+[^>]*on\w+\s*=/i',
    '/<select\s+[^>]*on\w+\s*=/i', '/<button\s+[^>]*on\w+\s*=/i',
    '/&#x?[0-9a-f]+;/i', '/\\x[0-9a-f]{2}/i', '/\\u[0-9a-f]{4}/i',
    '/&lt;script&gt;/i', '/&lt;\/script&gt;/i', '/&lt;iframe&gt;/i',
    '/%3Cscript%3E/i', '/%3C%2Fscript%3E/i', '/%3Ciframe%3E/i',
    '/\{\{.*\}\}/i', '/\{\%.*\%\}/i', '/\$\{.*\}/i',
    '/data:text\/html/i', '/data:application\/xhtml\+xml/i',
    '/expression\s*\(/i', '/behavior\s*:/i', '/url\s*\(/i',
    '/ws:\/\//i', '/wss:\/\//i', '/postMessage\s*\(/i',
    '/location\.hash/i', '/location\.href/i', '/location\.replace/i',
    '/location\.assign/i', '/document\.cookie/i', '/localStorage/i',
    '/sessionStorage/i', '/innerHTML/i', '/outerHTML/i', '/insertAdjacentHTML/i'
];

$DEFACE_PATTERNS = [
    '/hacked\s+by/i', '/defaced\s+by/i', '/hack3d\s+by/i', '/cyber\s+army/i',
    '/anonymous\s+indonesia/i', '/hacktivist/i', '/jso\.defacer\.id/i', '/defacer\.id/i',
    '/hackermail/i', '/hackmail/i', '/indonesian\s+cyber/i', '/team\s+cyber/i',
    '/redteam/i', '/blueteam/i', '/hack4fun/i', '/cyber\s+crew/i', '/this\s+site\s+was\s+hacked/i'
];

$MALWARE_PATTERNS = [
    '/<\?php/i', '/<\%/i', '/<?=/i', '/base64_decode/i', '/gzinflate/i',
    '/str_rot13/i', '/system\s*\(/i', '/exec\s*\(/i', '/shell_exec/i', '/passthru/i',
    '/popen/i', '/proc_open/i', '/file_get_contents\s*\(/i', '/fopen\s*\(/i',
    '/fwrite\s*\(/i', '/curl_init/i', '/socket_create/i', '/eval\s*\(/i',
    '/assert\s*\(/i', '/create_function/i', '/preg_replace.*\/e/i'
];

// ==================== SUPER SECURE SESSION ====================
// Hanya gunakan cookie untuk session
ini_set('session.use_only_cookies', 1);
// Session cookie hanya bisa diakses via HTTP (tidak oleh JavaScript)
ini_set('session.cookie_httponly', 1);
// Session cookie hanya dikirim via HTTPS (jika ada)
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
// SameSite cookie untuk mencegah CSRF
ini_set('session.cookie_samesite', 'Strict');
// Session lifetime 30 hari (2.592.000 detik)
ini_set('session.cookie_lifetime', 2592000);
ini_set('session.gc_maxlifetime', 2592000);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);

// Set cookie parameters sebelum session start
session_set_cookie_params([
    'lifetime' => 2592000,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

// Start session
session_start();

// Regenerasi session ID untuk mencegah session fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    $_SESSION['session_time'] = time();
}

// Verifikasi session untuk mencegah session hijacking
if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
    session_destroy();
    header('Location: index.php?error=session_hijack');
    exit;
}

if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
    session_destroy();
    header('Location: index.php?error=session_hijack');
    exit;
}

// Session timeout 30 menit idle
if (isset($_SESSION['session_time']) && (time() - $_SESSION['session_time'] > 1800)) {
    session_destroy();
    header('Location: index.php?error=session_timeout');
    exit;
}
$_SESSION['session_time'] = time();

error_reporting(E_ALL);
ini_set('display_errors', 0);

// ==================== KONSTANTA KEAMANAN ====================
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900);
define('SESSION_LIFETIME', 2592000);

// ==================== KONFIGURASI ====================
define('DATA_DIR', __DIR__ . '/data/');
define('SITE_URL', (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']);
define('POST_COOLDOWN_MIN', 60);
define('POST_COOLDOWN_MAX', 180);
define('OWNER_NAMES', ['TikusXploit', 'C10F./Darkness', 'TikusXploit & C10F./Darkness']);

// Buat folder data dengan proteksi
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
    file_put_contents(DATA_DIR . '.htaccess', "Order Deny,Allow\nDeny from all");
    file_put_contents(DATA_DIR . 'index.html', '<html><body>Forbidden</body></html>');
}

// ==================== ANTI SQL INJECTION ====================
function antiSqlInjection($data) {
    if (is_array($data)) {
        return array_map('antiSqlInjection', $data);
    }
    $dangerous = ['select', 'insert', 'update', 'delete', 'drop', 'truncate', 'union', 'join', 'where', 'from', 'into'];
    foreach ($dangerous as $word) {
        $data = preg_replace('/\b' . $word . '\b/i', '', $data);
    }
    $data = preg_replace('/[\'"]/', '', $data);
    return $data;
}

// ==================== ANTI XSS & DEFACE FUNCTIONS ====================
function scanXSS($content) {
    global $XSS_PATTERNS;
    foreach ($XSS_PATTERNS as $pattern) {
        if (preg_match($pattern, $content)) {
            return true;
        }
    }
    return false;
}

function scanDeface($content) {
    global $DEFACE_PATTERNS;
    foreach ($DEFACE_PATTERNS as $pattern) {
        if (preg_match($pattern, $content)) {
            return true;
        }
    }
    return false;
}

function scanMalware($content) {
    global $MALWARE_PATTERNS;
    foreach ($MALWARE_PATTERNS as $pattern) {
        if (preg_match($pattern, $content)) {
            return true;
        }
    }
    return false;
}

function cleanXSS($content) {
    global $XSS_PATTERNS, $DEFACE_PATTERNS, $MALWARE_PATTERNS;
    
    if (empty($content)) return '';
    
    $all_patterns = array_merge($XSS_PATTERNS, $DEFACE_PATTERNS, $MALWARE_PATTERNS);
    foreach ($all_patterns as $pattern) {
        $content = preg_replace($pattern, '', $content);
    }
    
    $content = strip_tags($content, '<b><i><u><strong><em><br><p><div><span><a><img>');
    $content = preg_replace('/<a\s+[^>]*href\s*=\s*["\']javascript:[^"\']*["\'][^>]*>/i', '', $content);
    $content = preg_replace('/<img\s+[^>]*src\s*=\s*["\']javascript:[^"\']*["\'][^>]*>/i', '', $content);
    $content = str_replace(chr(0), '', $content);
    $content = preg_replace('/&(?:#x?[0-9a-f]+|lt|gt|amp|quot|apos);/i', '', $content);
    
    return $content;
}

function validateContent($content) {
    if (empty($content)) return true;
    if (scanXSS($content)) return false;
    if (scanDeface($content)) return false;
    if (scanMalware($content)) return false;
    return true;
}

// ==================== FUNGSI KEAMANAN ====================
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = antiSqlInjection($data);
    return $data;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed');
    }
    return true;
}

function checkLoginAttempts($username) {
    $key = 'login_attempts_' . md5($username);
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'time' => time()];
    }
    
    if ($_SESSION[$key]['count'] >= MAX_LOGIN_ATTEMPTS) {
        if (time() - $_SESSION[$key]['time'] < LOGIN_TIMEOUT) {
            return false;
        } else {
            $_SESSION[$key] = ['count' => 0, 'time' => time()];
        }
    }
    return true;
}

function recordLoginAttempt($username, $success) {
    $key = 'login_attempts_' . md5($username);
    if ($success) {
        unset($_SESSION[$key]);
    } else {
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 1, 'time' => time()];
        } else {
            $_SESSION[$key]['count']++;
            $_SESSION[$key]['time'] = time();
        }
    }
}

// ==================== FUNGSI DATABASE ====================
function loadData($file) {
    $path = DATA_DIR . $file . '.json';
    if (!file_exists($path)) return [];
    $content = file_get_contents($path);
    return $content ? json_decode($content, true) : [];
}

function saveData($file, $data) {
    $path = DATA_DIR . $file . '.json';
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

// ==================== LOAD DATA ====================
$users = loadData('users');
$threads = loadData('threads');
$categories = loadData('categories');
$settings = loadData('settings');
$ranks = loadData('ranks');
$bans = loadData('bans');
$messages = loadData('messages');

// ==================== DEFAULT SETTINGS ====================
if (empty($settings)) {
    $settings = [
        'site_name' => 'DarkForums',
        'logo_url' => 'https://darkforums.su/images/darkforums/logo.png',
        'banner_url' => '',
        'rules' => "1. No spam or flooding\n2. Respect all members\n3. No illegal content\n4. Admin decisions are final",
        'temp_ads' => '<a href="https://orvx.pw/?ref=df"><img loading="lazy" src="https://i.imgur.com/9o1ih2t.gif"></a>'
    ];
    saveData('settings', $settings);
}

// ==================== DEFAULT RANKS ====================
if (empty($ranks)) {
    $ranks = [
        'member' => ['name' => 'Member', 'icon' => 'https://img.icons8.com/?size=100&id=23263&format=png&color=808080'],
        'veteran' => ['name' => 'Veteran', 'icon' => 'https://img.icons8.com/?size=100&id=43400&format=png&color=1E90FF'],
        'pro' => ['name' => 'Pro', 'icon' => 'https://img.icons8.com/?size=100&id=23262&format=png&color=32CD32'],
        'god' => ['name' => 'God', 'icon' => 'https://img.icons8.com/?size=100&id=23265&format=png&color=FF4500'],
        'admin' => ['name' => 'Admin', 'icon' => 'https://img.icons8.com/?size=100&id=23267&format=png&color=DC143C'],
        'owner' => ['name' => 'Owner', 'icon' => 'https://img.icons8.com/?size=100&id=23268&format=png&color=8A2BE2']
    ];
    saveData('ranks', $ranks);
}

// ==================== DEFAULT CATEGORIES ====================
if (empty($categories)) {
    $categories = [
        ['id' => 1, 'name' => 'Announcements', 'parent' => 'general', 'desc' => 'Check here for news and updates regarding the forums.', 'icon' => 'fa-solid fa-bullhorn'],
        ['id' => 2, 'name' => 'Introductions', 'parent' => 'general', 'desc' => 'Introduce yourself and welcome new members to the forum.', 'icon' => 'fa-solid fa-id-card'],
        ['id' => 3, 'name' => 'Support & Suggestions', 'parent' => 'general', 'desc' => 'suggest features, or report forum bugs', 'icon' => 'fas fa-circle-notch'],
        ['id' => 4, 'name' => 'World News', 'parent' => 'general', 'desc' => 'Discuss what\'s going on in the real world here.', 'icon' => 'fa-solid fa-globe'],
        ['id' => 5, 'name' => 'The Lounge', 'parent' => 'general', 'desc' => 'Talk casually about various topics within reason.', 'icon' => 'fa-solid fa-comment-dots'],
        ['id' => 6, 'name' => 'Freebies & Courses', 'parent' => 'general', 'desc' => 'Free Services, Giveaways and lot of Courses', 'icon' => 'fa-solid fa-gifts'],
        ['id' => 7, 'name' => 'Tutorials', 'parent' => 'general', 'desc' => 'Tutorials on Hacking, programming and other should be posted here', 'icon' => 'fas fa-circle-notch'],
        ['id' => 8, 'name' => 'Databases', 'parent' => 'leaks', 'desc' => 'Database dumps are posted here.', 'icon' => 'fa-solid fa-database'],
        ['id' => 9, 'name' => 'Stealer Logs', 'parent' => 'leaks', 'desc' => 'Forum where you can post Stealer logs.', 'icon' => 'fa-solid fa-id-card'],
        ['id' => 10, 'name' => 'Games', 'parent' => 'leaks', 'desc' => 'All game leaks go here.', 'icon' => 'fa-solid fa-gamepad'],
        ['id' => 11, 'name' => 'Source Codes', 'parent' => 'leaks', 'desc' => 'All Source codes leaks go here.', 'icon' => 'fa-solid fa-terminal'],
        ['id' => 12, 'name' => 'Other Leaks', 'parent' => 'leaks', 'desc' => 'Ransomware Leaks, Stealer logs, Scrapes, Leads', 'icon' => 'fa-solid fa-circle-exclamation'],
        ['id' => 13, 'name' => 'Combolists', 'parent' => 'leaks', 'desc' => 'Combolists are posted here (Cracked lines from Databases).', 'icon' => 'fa-solid fa-list'],
        ['id' => 14, 'name' => 'Doxes', 'parent' => 'leaks', 'desc' => 'Section for posting doxes you\'ve made.', 'icon' => 'fa-solid fa-book-open'],
        ['id' => 15, 'name' => 'HackTheBox & TryHackMe', 'parent' => 'leaks', 'desc' => 'Leaking HackTheBox & TryHackMe Flags and Solutions.', 'icon' => 'fa-solid fa-cube'],
        ['id' => 16, 'name' => 'Cracked Accounts', 'parent' => 'leaks', 'desc' => 'Cracked accounts for various platforms are posted here.', 'icon' => 'fa-solid fa-users'],
        ['id' => 17, 'name' => 'Cracked Tools', 'parent' => 'leaks', 'desc' => 'cracking tools, apps & other stuffs here.', 'icon' => 'fa-solid fa-unlock'],
        ['id' => 18, 'name' => 'Sellers Place', 'parent' => 'marketplace', 'desc' => 'A place for sellers to post various products they have.', 'icon' => 'fa-solid fa-briefcase'],
        ['id' => 19, 'name' => 'Services', 'parent' => 'marketplace', 'desc' => 'Various services offered by members.', 'icon' => 'fa-solid fa-comments-dollar'],
        ['id' => 20, 'name' => 'Premium Marketplace', 'parent' => 'marketplace', 'desc' => 'Marketplace for verified vendors only', 'icon' => 'fas fa-circle-notch'],
        ['id' => 21, 'name' => 'Currency Exchange', 'parent' => 'marketplace', 'desc' => 'Exchange your currency with other members.', 'icon' => 'fa-solid fa-circle-dollar'],
        ['id' => 22, 'name' => 'Buyers Place', 'parent' => 'marketplace', 'desc' => 'For buyers to request products.', 'icon' => 'fa-solid fa-briefcase'],
        ['id' => 23, 'name' => 'Scam Reports', 'parent' => 'marketplace', 'desc' => 'Report users of this forum for scamming.', 'icon' => 'fa-solid fa-flag'],
        ['id' => 24, 'name' => 'Web application vulnerabilities', 'parent' => 'hacking', 'desc' => 'SQL-inj/xss/csrf/authentication vulnerabilities.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 25, 'name' => 'Software Vulnerabilities', 'parent' => 'hacking', 'desc' => 'Vulnerabilities in software, browsers, OS.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 26, 'name' => 'Malware', 'parent' => 'hacking', 'desc' => 'Analysis and creation of malicious code.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 27, 'name' => 'Hacking Tutorials', 'parent' => 'hacking', 'desc' => 'Latest Hacking Tutorials.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 28, 'name' => 'Hacking Tools', 'parent' => 'hacking', 'desc' => 'Good Hacking Tools.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 29, 'name' => 'Exploit & POCs', 'parent' => 'hacking', 'desc' => 'CVE discussions and Proof of Concepts.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 30, 'name' => 'Cracking Tutorials', 'parent' => 'cracking', 'desc' => 'Tutorials about cracking.', 'icon' => 'fa-solid fa-book-open-reader'],
        ['id' => 31, 'name' => 'Configs', 'parent' => 'cracking', 'desc' => 'Share your configs for different cracking programs.', 'icon' => 'fa-solid fa-save'],
        ['id' => 32, 'name' => 'Cracking Discussion', 'parent' => 'cracking', 'desc' => 'Discuss various cracking tools and methods.', 'icon' => 'fa-solid fa-book-open'],
        ['id' => 33, 'name' => 'Cracking Tools', 'parent' => 'cracking', 'desc' => 'Tools for Cracking.', 'icon' => 'fa-solid fa-unlock'],
        ['id' => 34, 'name' => 'Programming', 'parent' => 'coding', 'desc' => 'General programming discussion.', 'icon' => 'fa-solid fa-code'],
        ['id' => 35, 'name' => 'All things C', 'parent' => 'coding', 'desc' => 'C/C++ programming.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 36, 'name' => 'java', 'parent' => 'coding', 'desc' => 'Java programming.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 37, 'name' => 'Other languages', 'parent' => 'coding', 'desc' => 'Other programming languages.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 38, 'name' => 'Upgraded Lounge', 'parent' => 'premium', 'desc' => 'Place for upgraded users.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 39, 'name' => 'Premium Databases', 'parent' => 'premium', 'desc' => 'Databases For Upgraded Users.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 40, 'name' => 'GOD users Area', 'parent' => 'premium', 'desc' => 'Premium place for GOD users only.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 41, 'name' => 'Premium Other Leaks', 'parent' => 'premium', 'desc' => 'Other Leaks For Upgraded Users.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 42, 'name' => 'Premium Cracked Accounts', 'parent' => 'premium', 'desc' => 'Cracked Accounts for Upgraded Users.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 43, 'name' => 'Premium Combolist', 'parent' => 'premium', 'desc' => 'Quality email:pass combos.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 44, 'name' => 'Premium Source Codes', 'parent' => 'premium', 'desc' => 'Source Codes For Upgraded Users.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 45, 'name' => 'Staff Applications', 'parent' => 'staff', 'desc' => 'Apply to become staff.', 'icon' => 'fa-solid fa-envelope'],
        ['id' => 46, 'name' => 'Accepted Applications', 'parent' => 'staff', 'desc' => 'Accepted staff applications.', 'icon' => 'fas fa-circle-notch'],
        ['id' => 47, 'name' => 'Denied Applications', 'parent' => 'staff', 'desc' => 'Denied staff applications.', 'icon' => 'fas fa-circle-notch']
    ];
    saveData('categories', $categories);
}

// ==================== DEFAULT ADMIN ====================
if (empty($users)) {
    $users[] = [
        'id' => 1,
        'username' => 'TikusXploit',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'email' => 'admin@forum404.su',
        'rank' => 'owner',
        'avatar' => 'https://www.gravatar.com/avatar/' . md5('admin@forum404.su') . '?s=200&d=identicon',
        'join_date' => time(),
        'posts_count' => 0,
        'last_post' => 0,
        'last_activity' => time(),
        'ip' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT']
    ];
    saveData('users', $users);
}

// ==================== DEFAULT THREADS ====================
if (empty($threads)) {
    $threads[] = [
        'id' => 1,
        'title' => 'Welcome to FORUM404',
        'content' => 'Welcome to our new forum! Feel free to introduce yourself.',
        'user_id' => 1,
        'username' => 'TikusXploit',
        'category' => 2,
        'created_at' => time() - 86400,
        'views' => 45,
        'replies' => [],
        'ip' => $_SERVER['REMOTE_ADDR']
    ];
    $threads[] = [
        'id' => 2,
        'title' => 'Forum Rules - Please Read',
        'content' => '1. No spam\n2. Respect others\n3. No illegal content',
        'user_id' => 1,
        'username' => 'TikusXploit',
        'category' => 1,
        'created_at' => time() - 172800,
        'views' => 120,
        'replies' => [],
        'ip' => $_SERVER['REMOTE_ADDR']
    ];
    saveData('threads', $threads);
}

// ==================== FUNGSI HELPER ====================
function getUserById($id) {
    global $users;
    foreach ($users as $u) {
        if (isset($u['id']) && $u['id'] == $id) return $u;
    }
    return null;
}

function getUserByUsername($username) {
    global $users;
    foreach ($users as $u) {
        if (isset($u['username']) && strtolower($u['username']) === strtolower($username)) return $u;
    }
    return null;
}

function getRankIcon($rank) {
    global $ranks;
    return isset($ranks[$rank]['icon']) ? $ranks[$rank]['icon'] : ($ranks['member']['icon'] ?? 'https://img.icons8.com/?size=100&id=23263&format=png&color=808080');
}

function getRankName($rank) {
    global $ranks;
    return isset($ranks[$rank]['name']) ? $ranks[$rank]['name'] : 'Member';
}

function getThreadsByCategory($cat_id) {
    global $threads;
    $result = [];
    foreach ($threads as $t) {
        if (isset($t['category']) && $t['category'] == $cat_id) {
            $result[] = $t;
        }
    }
    return $result;
}

function getThreadById($id) {
    global $threads;
    foreach ($threads as $t) {
        if (isset($t['id']) && $t['id'] == $id) return $t;
    }
    return null;
}

function getCategoryName($id) {
    global $categories;
    foreach ($categories as $c) {
        if (isset($c['id']) && $c['id'] == $id) return $c['name'];
    }
    return 'Unknown';
}

function getCategoryById($id) {
    global $categories;
    foreach ($categories as $c) {
        if (isset($c['id']) && $c['id'] == $id) return $c;
    }
    return null;
}

function getCategoriesByParent($parent) {
    global $categories;
    $result = [];
    foreach ($categories as $c) {
        if (isset($c['parent']) && $c['parent'] == $parent) {
            $result[] = $c;
        }
    }
    return $result;
}

function formatDate($timestamp) {
    if (!$timestamp) return 'Unknown';
    $diff = time() - $timestamp;
    if ($diff < 60) return $diff . ' seconds ago';
    if ($diff < 3600) return floor($diff/60) . ' minutes ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    return date('d-m-y', $timestamp);
}

function formatDateLong($timestamp) {
    if (!$timestamp) return 'Unknown';
    return date('F j, Y, g:i a', $timestamp);
}

function getCooldownRemaining($lastPostTime) {
    if (!$lastPostTime) return 0;
    $cooldown = rand(POST_COOLDOWN_MIN, POST_COOLDOWN_MAX);
    $elapsed = time() - $lastPostTime;
    $remaining = $cooldown - $elapsed;
    return $remaining > 0 ? $remaining : 0;
}

function getRandomCooldownDisplay() {
    $min = POST_COOLDOWN_MIN;
    $max = POST_COOLDOWN_MAX;
    $min_min = floor($min / 60);
    $max_min = floor($max / 60);
    if ($min_min > 0 && $max_min > 0) {
        return $min_min . '-' . $max_min . ' menit';
    }
    return $min . '-' . $max . ' detik';
}

function processContent($content) {
    if (!$content) return '';
    
    if (!validateContent($content)) {
        return '<div class="security-warning" style="background:#441111; border:1px solid #f44; color:#ff8888; padding:10px; border-radius:6px; margin:10px 0;">
                    <i class="fas fa-shield-alt"></i> [CONTENT BLOCKED] - XSS, Deface, or Malicious content detected and removed.
                </div>';
    }
    
    $content = cleanXSS($content);
    
    $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
    $content = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $content);
    $content = preg_replace('/<object\b[^>]*>(.*?)<\/object>/is', '', $content);
    $content = preg_replace('/<embed\b[^>]*>/is', '', $content);
    
    $content = preg_replace('/\[img\](.*?)\[\/img\]/', '<img src="$1" class="content-image" style="max-width:100%; border-radius:3px;" loading="lazy" onerror="this.style.display=\'none\'">', $content);
    $content = preg_replace('/\[color=(.*?)\](.*?)\[\/color\]/s', '<span style="color:$1">$2</span>', $content);
    $content = preg_replace('/\[font=(.*?)\](.*?)\[\/font\]/s', '<span style="font-family:$1">$2</span>', $content);
    $content = preg_replace('/\[box\](.*?)\[\/box\]/s', '<div class="scroll-box" style="max-height:200px; overflow-y:auto; background:#2a2a2a; border:1px solid #3a3a3a; padding:10px; margin:10px 0;">$1</div>', $content);
    $content = preg_replace('/\[url=(.*?)\](.*?)\[\/url\]/', '<a href="$1" target="_blank" rel="noopener noreferrer nofollow" style="color:#7289da;">$2</a>', $content);
    
    return nl2br($content);
}

function updateLastActivity($userId) {
    global $users;
    foreach ($users as &$u) {
        if (isset($u['id']) && $u['id'] == $userId) {
            $u['last_activity'] = time();
            saveData('users', $users);
            break;
        }
    }
}

// ==================== FUNGSI DM ====================
function getUnreadCount($userId) {
    global $messages;
    $count = 0;
    if (!empty($messages)) {
        foreach ($messages as $msg) {
            if (isset($msg['to_id']) && $msg['to_id'] == $userId && !$msg['read']) {
                $count++;
            }
        }
    }
    return $count;
}

function markMessagesAsRead($userId, $from_id = null) {
    global $messages;
    $updated = false;
    if (!empty($messages)) {
        foreach ($messages as &$msg) {
            if (isset($msg['to_id']) && $msg['to_id'] == $userId && !$msg['read']) {
                if ($from_id === null || (isset($msg['from_id']) && $msg['from_id'] == $from_id)) {
                    $msg['read'] = true;
                    $updated = true;
                }
            }
        }
    }
    if ($updated) {
        saveData('messages', $messages);
    }
}

function getConversation($user1_id, $user2_id) {
    global $messages;
    $conversation = array_filter($messages, function($msg) use ($user1_id, $user2_id) {
        return (isset($msg['from_id']) && $msg['from_id'] == $user1_id && isset($msg['to_id']) && $msg['to_id'] == $user2_id) ||
               (isset($msg['from_id']) && $msg['from_id'] == $user2_id && isset($msg['to_id']) && $msg['to_id'] == $user1_id);
    });
    usort($conversation, fn($a, $b) => $a['created_at'] - $b['created_at']);
    return $conversation;
}

// ==================== CURRENT USER ====================
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    foreach ($users as &$u) {
        if (isset($u['id']) && $u['id'] == $_SESSION['user_id']) {
            $currentUser = $u;
            updateLastActivity($u['id']);
            
            foreach ($bans as $b) {
                if (isset($b['user_id']) && $b['user_id'] == $u['id']) {
                    session_destroy();
                    header('Location: index.php?error=banned');
                    exit;
                }
            }
            break;
        }
    }
}

$csrf_token = generateCSRFToken();

// ==================== HANDLE ACTIONS ====================
$error = '';
$success = '';
$page = isset($_GET['page']) ? sanitizeInput($_GET['page']) : 'home';
$tab = isset($_GET['tab']) ? (int)$_GET['tab'] : 1;
$cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$thread_id = isset($_GET['thread']) ? (int)$_GET['thread'] : 0;
$menu = isset($_GET['menu']) ? sanitizeInput($_GET['menu']) : '';

// LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
    header('Location: index.php');
    exit;
}

// LOGIN
if (isset($_POST['login'])) {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!validateContent($username) || !validateContent($password)) {
        $error = 'Malicious content detected';
    } elseif (!checkLoginAttempts($username)) {
        $wait = LOGIN_TIMEOUT - (time() - ($_SESSION['login_attempts_' . md5($username)]['time'] ?? 0));
        $error = "Too many failed attempts. Please wait " . ceil($wait/60) . " minutes.";
    } else {
        $login_success = false;
        foreach ($users as $u) {
            if (isset($u['username']) && isset($u['email']) && isset($u['password'])) {
                if (($u['username'] === $username || $u['email'] === $username) && password_verify($password, $u['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $u['id'];
                    $_SESSION['username'] = $u['username'];
                    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                    $_SESSION['session_time'] = time();
                    
                    recordLoginAttempt($username, true);
                    $login_success = true;
                    
                    foreach ($users as &$user) {
                        if ($user['id'] == $u['id']) {
                            $user['last_login'] = time();
                            $user['last_ip'] = $_SERVER['REMOTE_ADDR'];
                            break;
                        }
                    }
                    saveData('users', $users);
                    
                    header('Location: index.php');
                    exit;
                }
            }
        }
        
        if (!$login_success) {
            recordLoginAttempt($username, false);
            $error = 'Invalid username/email or password';
        }
    }
}

// REGISTER STEP 1
if (isset($_POST['register_step1'])) {
    $username = sanitizeInput($_POST['username'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (!validateContent($username) || !validateContent($email)) {
        $error = 'Malicious content detected';
    } else {
        $errors = [];
        
        if (strlen($username) < 3 || strlen($username) > 20) {
            $errors[] = 'Username must be 3-20 characters';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, underscore';
        }
        
        foreach ($users as $u) {
            if (isset($u['username']) && strtolower($u['username']) === strtolower($username)) {
                $errors[] = 'Username already taken';
                break;
            }
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email';
        }
        
        foreach ($users as $u) {
            if (isset($u['email']) && $u['email'] === $email) {
                $errors[] = 'Email already registered';
                break;
            }
        }
        
        if (empty($errors)) {
            $_SESSION['reg_username'] = $username;
            $_SESSION['reg_email'] = $email;
            $_SESSION['captcha'] = strtoupper(substr(md5(rand()), 0, 6));
            $_SESSION['reg_time'] = time();
            header('Location: index.php?page=rules');
            exit;
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// REGISTER STEP 2 - AGREE
if (isset($_POST['agree_rules'])) {
    if (!isset($_SESSION['reg_username']) || (time() - $_SESSION['reg_time'] > 1800)) {
        $error = 'Session expired. Please start registration again.';
        header('Location: index.php?page=rules');
        exit;
    }
    $_SESSION['captcha'] = strtoupper(substr(md5(rand()), 0, 6));
    header('Location: index.php?page=register');
    exit;
}

// REGISTER STEP 3 - COMPLETE
if (isset($_POST['complete_register'])) {
    if (!isset($_SESSION['reg_username']) || !isset($_SESSION['reg_email'])) {
        $error = 'Registration session expired. Please start over.';
        header('Location: index.php?page=rules');
        exit;
    }
    
    $username = $_SESSION['reg_username'];
    $email = $_SESSION['reg_email'];
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $how_know = sanitizeInput($_POST['how_know'] ?? '');
    $captcha = strtoupper($_POST['captcha'] ?? '');
    $owner = strtolower(trim($_POST['owner'] ?? ''));
    
    if (!validateContent($password) || !validateContent($how_know) || !validateContent($owner)) {
        $error = 'Malicious content detected';
    } else {
        $errors = [];
        
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
        if ($captcha !== ($_SESSION['captcha'] ?? '')) $errors[] = 'Invalid captcha';
        
        $owner_valid = false;
        foreach (OWNER_NAMES as $valid) {
            if (strpos($owner, strtolower($valid)) !== false || strpos($owner, $valid) !== false) {
                $owner_valid = true;
                break;
            }
        }
        if (!$owner_valid) $errors[] = 'Wrong answer for "Who is our owner?" (Hint: TikusXploit & C10F./Darkness)';
        
        if (empty($errors)) {
            $newUser = [
                'id' => count($users) + 1,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'email' => $email,
                'rank' => 'member',
                'avatar' => 'https://www.gravatar.com/avatar/' . md5($email) . '?s=200&d=identicon',
                'join_date' => time(),
                'posts_count' => 0,
                'last_post' => 0,
                'last_activity' => time(),
                'how_know' => $how_know,
                'ip' => $_SERVER['REMOTE_ADDR'],
                'user_agent' => $_SERVER['HTTP_USER_AGENT']
            ];
            $users[] = $newUser;
            saveData('users', $users);
            
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUser['id'];
            $_SESSION['username'] = $newUser['username'];
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['session_time'] = time();
            
            unset($_SESSION['reg_username']);
            unset($_SESSION['reg_email']);
            unset($_SESSION['captcha']);
            unset($_SESSION['reg_time']);
            
            $_SESSION['success'] = 'Registration successful! Welcome to FORUM404.';
            header('Location: index.php');
            exit;
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// PROFILE PAGE
if ($page == 'profile') {
    $profile_id = isset($_GET['id']) ? (int)$_GET['id'] : ($currentUser ? $currentUser['id'] : 0);
    $profileUser = null;
    foreach ($users as $u) {
        if (isset($u['id']) && $u['id'] == $profile_id) {
            $profileUser = $u;
            break;
        }
    }
    
    if (!$profileUser) {
        header('Location: index.php');
        exit;
    }
}

// SETTINGS PAGE
if (isset($_POST['update_settings']) && $currentUser) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token';
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $avatar = filter_var($_POST['avatar'] ?? '', FILTER_VALIDATE_URL) ? $_POST['avatar'] : '';
        
        if (!validateContent($email) || !validateContent($avatar)) {
            $error = 'Malicious content detected';
        } else {
            $errors = [];
            
            if (!password_verify($current_password, $currentUser['password'])) {
                $errors[] = 'Current password is incorrect';
            }
            
            if (!empty($email) && $email != $currentUser['email']) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Invalid email format';
                } else {
                    foreach ($users as $u) {
                        if (isset($u['id']) && $u['id'] != $currentUser['id'] && isset($u['email']) && $u['email'] == $email) {
                            $errors[] = 'Email already used';
                            break;
                        }
                    }
                }
            }
            
            if (!empty($new_password)) {
                if (strlen($new_password) < 6) {
                    $errors[] = 'Password must be at least 6 characters';
                }
                if ($new_password !== $confirm_password) {
                    $errors[] = 'Passwords do not match';
                }
            }
            
            if (!empty($avatar) && !filter_var($avatar, FILTER_VALIDATE_URL)) {
                $errors[] = 'Invalid avatar URL';
            }
            
            if (empty($errors)) {
                foreach ($users as &$u) {
                    if (isset($u['id']) && $u['id'] == $currentUser['id']) {
                        if (!empty($email) && $email != $u['email']) {
                            $u['email'] = $email;
                        }
                        if (!empty($new_password)) {
                            $u['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                        }
                        if (!empty($avatar)) {
                            $u['avatar'] = $avatar;
                        }
                        break;
                    }
                }
                saveData('users', $users);
                $_SESSION['success'] = 'Profile updated successfully';
                header('Location: index.php?page=settings');
                exit;
            } else {
                $error = implode('<br>', $errors);
            }
        }
    }
}

// SHOW NEW THREAD FORM
$show_new_thread = isset($_GET['new']) && $currentUser && $cat > 0;

// HANDLE NEW THREAD
if (isset($_POST['new_thread']) && $currentUser) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token';
    } else {
        $cooldown_remaining = getCooldownRemaining($currentUser['last_post'] ?? 0);
        if ($cooldown_remaining > 0) {
            $minutes = ceil($cooldown_remaining / 60);
            if ($minutes > 0) {
                $error = "Please wait $minutes minute(s) before posting again. Cooldown: " . getRandomCooldownDisplay();
            } else {
                $error = "Please wait $cooldown_remaining seconds before posting again. Cooldown: " . getRandomCooldownDisplay();
            }
        } else {
            $title = $_POST['title'] ?? '';
            $content = $_POST['content'] ?? '';
            $category = $cat;
            
            if (scanXSS($title) || scanDeface($title) || scanMalware($title)) {
                $error = 'XSS BLOCKED: Your title contains malicious script!';
            } elseif (scanXSS($content) || scanDeface($content) || scanMalware($content)) {
                $error = 'XSS BLOCKED: Your content contains malicious script!';
            } elseif (!empty($title) && !empty($content) && $category > 0) {
                $clean_title = cleanXSS($title);
                $clean_content = cleanXSS($content);
                
                $newThread = [
                    'id' => count($threads) + 1,
                    'title' => $clean_title,
                    'content' => $clean_content,
                    'user_id' => $currentUser['id'],
                    'username' => $currentUser['username'],
                    'category' => $category,
                    'created_at' => time(),
                    'views' => 0,
                    'replies' => [],
                    'ip' => $_SERVER['REMOTE_ADDR']
                ];
                $threads[] = $newThread;
                saveData('threads', $threads);
                
                foreach ($users as &$u) {
                    if (isset($u['id']) && $u['id'] == $currentUser['id']) {
                        $u['last_post'] = time();
                        $u['posts_count']++;
                        $u['last_activity'] = time();
                        break;
                    }
                }
                saveData('users', $users);
                
                header('Location: index.php?cat=' . $category . '&thread=' . $newThread['id']);
                exit;
            } else {
                $error = 'Please fill in both title and content';
            }
        }
    }
}

// HANDLE REPLY
if (isset($_POST['reply']) && $currentUser) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token';
    } else {
        $cooldown_remaining = getCooldownRemaining($currentUser['last_post'] ?? 0);
        if ($cooldown_remaining > 0) {
            $minutes = ceil($cooldown_remaining / 60);
            if ($minutes > 0) {
                $error = "Please wait $minutes minute(s) before replying again. Cooldown: " . getRandomCooldownDisplay();
            } else {
                $error = "Please wait $cooldown_remaining seconds before replying again. Cooldown: " . getRandomCooldownDisplay();
            }
        } else {
            $tid = (int)($_POST['thread_id'] ?? 0);
            $content = $_POST['content'] ?? '';
            
            if (scanXSS($content) || scanDeface($content) || scanMalware($content)) {
                $error = 'XSS BLOCKED: Your reply contains malicious script!';
            } elseif ($tid > 0 && !empty($content)) {
                $clean_content = cleanXSS($content);
                
                foreach ($threads as &$t) {
                    if (isset($t['id']) && $t['id'] == $tid) {
                        if (!isset($t['replies'])) $t['replies'] = [];
                        $reply = [
                            'id' => count($t['replies']) + 1,
                            'user_id' => $currentUser['id'],
                            'username' => $currentUser['username'],
                            'content' => $clean_content,
                            'created_at' => time(),
                            'ip' => $_SERVER['REMOTE_ADDR']
                        ];
                        $t['replies'][] = $reply;
                        saveData('threads', $threads);
                        
                        foreach ($users as &$u) {
                            if (isset($u['id']) && $u['id'] == $currentUser['id']) {
                                $u['last_post'] = time();
                                $u['posts_count']++;
                                break;
                            }
                        }
                        saveData('users', $users);
                        updateLastActivity($currentUser['id']);
                        break;
                    }
                }
                header('Location: index.php?cat=' . $cat . '&thread=' . $tid);
                exit;
            } else {
                $error = 'Please enter a reply';
            }
        }
    }
}

// HANDLE SEND DM
if (isset($_POST['send_dm']) && $currentUser) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token';
    } else {
        $to_id = (int)$_POST['to_id'];
        $message = sanitizeInput($_POST['message']);
        
        if (scanXSS($message) || scanDeface($message) || scanMalware($message)) {
            $error = 'XSS BLOCKED: Your message contains malicious script!';
        } elseif ($to_id > 0 && !empty($message) && $to_id != $currentUser['id']) {
            $max_msg_id = 0;
            foreach ($messages as $m) {
                if (isset($m['id']) && $m['id'] > $max_msg_id) {
                    $max_msg_id = $m['id'];
                }
            }
            $messages[] = [
                'id' => $max_msg_id + 1,
                'from_id' => $currentUser['id'],
                'from_name' => $currentUser['username'],
                'to_id' => $to_id,
                'message' => $message,
                'created_at' => time(),
                'read' => false
            ];
            saveData('messages', $messages);
            $success = 'Message sent!';
            header('Location: ?menu=dm&with=' . $to_id);
            exit;
        } else {
            $error = 'Invalid recipient or message';
        }
    }
}

// INCREMENT VIEW COUNT
if ($thread_id > 0) {
    foreach ($threads as &$t) {
        if (isset($t['id']) && $t['id'] == $thread_id) {
            $t['views'] = ($t['views'] ?? 0) + 1;
            saveData('threads', $threads);
            break;
        }
    }
}

// ONLINE USERS
$online_users = array_filter($users, function($u) {
    return (time() - ($u['last_activity'] ?? 0)) < 900;
});

// STATISTICS
$total_threads = count($threads);
$total_members = count($users);
$newest_member = !empty($users) ? $users[array_key_last($users)]['username'] ?? '' : '';

// PARENT MAP
$parent_map = [
    1 => 'general', 2 => 'leaks', 3 => 'hacking', 4 => 'cracking',
    5 => 'coding', 6 => 'marketplace', 7 => 'premium', 8 => 'staff'
];

$current_category = null;
if ($cat > 0) {
    $current_category = getCategoryById($cat);
}

// UNREAD DM COUNT
$unread_count = $currentUser ? getUnreadCount($currentUser['id']) : 0;

// DM Page
$with_user = isset($_GET['with']) ? (int)$_GET['with'] : 0;
$dm_search = isset($_GET['dm_search']) ? sanitizeInput($_GET['dm_search']) : '';

if ($menu == 'dm' && $currentUser) {
    if ($with_user > 0) {
        markMessagesAsRead($currentUser['id'], $with_user);
        $conversation = getConversation($currentUser['id'], $with_user);
        $chat_user = getUserById($with_user);
    }
    
    $all_users = array_filter($users, fn($u) => isset($u['id']) && $u['id'] != $currentUser['id']);
    
    if (!empty($dm_search)) {
        $all_users = array_filter($all_users, function($u) use ($dm_search) {
            return stripos($u['username'], $dm_search) !== false;
        });
    }
    
    usort($all_users, function($a, $b) {
        return ($b['last_activity'] ?? 0) - ($a['last_activity'] ?? 0);
    });
}

// RANK CHECK
$rank_check = [];
$rank_targets = ['veteran', 'pro', 'god'];
foreach ($rank_targets as $target) {
    $rank_check[$target] = [];
    foreach ($users as $u) {
        if (isset($u['rank']) && $u['rank'] == $target) {
            $rank_check[$target][] = $u;
        }
    }
    usort($rank_check[$target], function($a, $b) {
        return ($b['posts_count'] ?? 0) - ($a['posts_count'] ?? 0);
    });
    $rank_check[$target] = array_slice($rank_check[$target], 0, 10);
}

$isAdmin = ($currentUser && in_array($currentUser['rank'], ['admin', 'owner']));
$dm_unread = $currentUser ? getUnreadCount($currentUser['id']) : 0;
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xml:lang="en" lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<title>Forum404- <?= $current_category ? htmlspecialchars($current_category['name']) : 'Home' ?></title>
<link rel="shortcut icon" href="https://darkforums.su/images/DFnew.png" type="image/x-icon" />
<meta name="description" content="DarkForums - The premiere forum for data breaches and discussions.">
<meta charset="UTF-8">
<meta name="robots" content="index,follow">
<meta name="apple-mobile-web-app-title" content="Darkforums">
<meta property="image" content="<?= htmlspecialchars($settings['logo_url']) ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="DarkForums">
<meta name="twitter:description" content="DarkForums is a database sharing and marketplace forum.">
<meta name="twitter:image" content="<?= htmlspecialchars($settings['logo_url']) ?>">
<meta property="og:title" content="DarkForums">
<meta property="og:site_name" content="DarkForums">
<meta property="og:image" content="<?= htmlspecialchars($settings['logo_url']) ?>">
<meta name="description" content="DarkForums - Databreach discussion & leaks forum.">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        background: #0a0a0a;
        color: #e0e0e0;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 13px;
        line-height: 1.5;
        padding: 20px;
    }
    a { color: #7289da; text-decoration: none; }
    a:hover { color: #8fa3e6; text-decoration: underline; }
    
    #container { max-width: 1200px; margin: 0 auto; background: #111; border: 1px solid #2a2a2a; }
    
    /* Header */
    #panel {
        background: #1a1a1a;
        border-bottom: 1px solid #2a2a2a;
        padding: 10px 15px;
    }
    .wrapper { max-width: 1200px; margin: 0 auto; }
    #sidenav { display: inline-block; }
    .sidenav__menu {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
    }
    .sidenav__menu li {
        margin-right: 20px;
        position: relative;
    }
    .sidenav__menu li a {
        color: #ccc;
        font-size: 13px;
        padding: 8px 12px;
        display: inline-block;
        background: #2a2a2a;
        border-radius: 3px;
        transition: all 0.2s;
    }
    .sidenav__menu li a:hover {
        background: #3a3a3a;
        color: #7289da;
    }
    .sidenav__menu li a i { margin-right: 5px; }
    
    /* Quick Actions */
    .quick-actions {
        display: inline-flex;
        gap: 12px;
        margin-left: 20px;
        background: #2a2a2a;
        padding: 5px 12px;
        border-radius: 30px;
    }
    .quick-actions a {
        color: #e0e0e0;
        font-size: 13px;
        padding: 6px 12px;
        background: #3a3a3a;
        border-radius: 20px;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .quick-actions a:hover {
        background: #7289da;
        color: white;
        transform: translateY(-2px);
    }
    .quick-actions a i { font-size: 12px; }
    .quick-actions a.logout-btn { background: #5a2a2a; color: #ff8888; }
    .quick-actions a.logout-btn:hover { background: #ff4444; color: white; }
    .quick-actions a.dm-btn { position: relative; }
    
    .panel__user {
        float: right;
        list-style: none;
        margin: 0;
        padding: 0;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    .panel__user li { margin-left: 0; }
    .panel__module {
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        padding: 8px 12px;
        border-radius: 3px;
        color: #e0e0e0;
        display: inline-block;
    }
    
    /* Profile Dropdown */
    .profile-dropdown {
        position: relative;
        display: inline-block;
    }
    .profile-trigger {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 10px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        border-radius: 20px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .profile-trigger:hover {
        background: #3a3a3a;
        border-color: #7289da;
    }
    .profile-avatar-small {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 2px solid #7289da;
        object-fit: cover;
    }
    .profile-username {
        color: #fff;
        font-weight: bold;
    }
    .profile-arrow {
        transition: transform 0.2s ease;
    }
    .profile-arrow.rotate {
        transform: rotate(180deg);
    }
    .profile-dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        width: 220px;
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        border-radius: 3px;
        display: none;
        z-index: 1000;
        margin-top: 5px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.5);
    }
    .profile-dropdown-menu.show { display: block; }
    .profile-dropdown-menu a {
        display: block;
        padding: 12px 15px;
        color: #e0e0e0;
        border-bottom: 1px solid #2a2a2a;
        transition: all 0.2s;
        text-decoration: none;
    }
    .profile-dropdown-menu a:hover {
        background: #2a2a2a;
        color: #7289da;
        padding-left: 20px;
    }
    .profile-dropdown-menu a i {
        width: 20px;
        margin-right: 10px;
        color: #7289da;
    }
    .profile-dropdown-menu a:last-child {
        border-bottom: none;
    }
    .profile-dropdown-menu a.logout-link {
        color: #ff4d4d;
    }
    
    /* Quick Search */
    #quick-search {
        background: #1a1a1a;
        border-bottom: 1px solid #2a2a2a;
        padding: 10px 15px;
    }
    .quick-search__form { display: inline-block; width: 70%; }
    .quick-search__textbox {
        width: 80%;
        padding: 5px 10px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        color: #fff;
    }
    .quick-search__button {
        padding: 5px 15px;
        background: #7289da;
        border: none;
        color: white;
        cursor: pointer;
    }
    .quick-search__options {
        float: right;
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
    }
    .quick-search__options li { margin-left: 15px; }
    
    /* Logo */
    .logo {
        text-align: center;
        padding: 20px 0;
        border-bottom: 1px solid #2a2a2a;
    }
    .logo img { max-width: 300px; }
    
    /* Breadcrumb */
    #breadcrumb {
        background: #1a1a1a;
        border-bottom: 1px solid #2a2a2a;
        padding: 8px 15px;
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
    }
    .breadcrumb__main {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
    }
    .breadcrumb__main li { margin-right: 5px; }
    .breadcrumb__main li:after { content: "›"; margin-left: 5px; color: #666; }
    .breadcrumb__main li:last-child:after { content: ""; }
    .breadcrumb__fast-links {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
    }
    .breadcrumb__fast-links li { margin-left: 15px; }
    
    /* Content */
    #content { padding: 15px; }
    
    /* Advertisements */
    .advert {
        border: 1px solid #2a2a2a;
        padding: 10px;
        margin-bottom: 15px;
    }
    .advert legend { color: #7289da; padding: 0 10px; }
    .advertsbs { text-align: center; }
    .advertsbs img { max-width: 100%; max-height: 90px; }
    
    /* Announcements */
    .bam_wrapper {
        margin-bottom: 15px;
    }
    .bam1 {
        background: #2a2a2a;
        padding: 8px;
        margin-bottom: 5px;
        border-radius: 3px;
        text-align: center;
    }
    .bam1 a { color: #00ffe5; }
    
    /* Main Layout */
    #forums { float: left; width: 77%; }
    #sidebar { float: right; width: 22%; }
    .clear { clear: both; }
    
    /* Tables */
    .tborder {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 15px;
        border: 1px solid #2a2a2a;
    }
    .thead {
        background: #7289da;
        color: white;
        padding: 8px 10px;
        font-weight: bold;
    }
    .trow1 { background-color: #1a1a1a; }
    .trow2 { background-color: #222; }
    .tborder td, .tborder th {
        padding: 8px 10px;
        border-bottom: 1px solid #2a2a2a;
    }
    .tborder tr:hover { background: #2a2a2a; }
    
    /* Thread Row Clickable */
    .thread-row {
        cursor: pointer;
    }
    .thread-row:hover {
        background: #2a2a2a;
    }
    
    /* Buttons */
    .btn {
        display: inline-block;
        padding: 6px 12px;
        background: #7289da;
        color: white;
        border: none;
        border-radius: 3px;
        cursor: pointer;
        font-size: 12px;
        text-decoration: none;
        margin-right: 5px;
    }
    .btn:hover {
        background: #5f73b3;
    }
    
    /* Tabs */
    #tab_nav { margin-bottom: 15px; }
    .tabs { display: flex; flex-wrap: wrap; }
    #tab_item {
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        border-radius: 3px;
        margin-right: 13px;
        margin-bottom: 5px;
        color: #9d9d9d;
        display: inline-block;
        font-size: 13px;
        padding: 8px 12px;
        transition: all 0.2s;
    }
    #tab_item:hover { background: #3a3a3a; }
    .mytabactive {
        background: #26445f !important;
        color: #e3e2e2 !important;
        font-weight: bold;
    }
    #tab_item div i { margin-right: 8px; }
    
    /* Sidebar */
    .latest-posts { border: 1px solid #2a2a2a; }
    .latest-posts .thead { border-radius: 3px 3px 0 0; }
    .latest-posts__tabs {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        background: #1a1a1a;
        border-bottom: 1px solid #2a2a2a;
    }
    .latest-posts__tabs li {
        padding: 8px 15px;
        cursor: pointer;
    }
    .easytab-active { background: #2a2a2a; color: #7289da; }
    
    /* Editor */
    .post-editor-toolbar {
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        border-bottom: none;
        padding: 10px;
    }
    .editor-btn {
        padding: 5px 10px;
        margin-right: 5px;
        background: #1a1a1a;
        border: 1px solid #3a3a3a;
        color: #fff;
        cursor: pointer;
        border-radius: 3px;
        font-size: 12px;
    }
    .editor-btn:hover {
        background: #3a3a3a;
    }
    .new-thread-form {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        padding: 20px;
        margin-bottom: 20px;
        border-radius: 8px;
    }
    .form-group {
        margin-bottom: 15px;
    }
    .form-group label {
        display: block;
        margin-bottom: 5px;
        color: #ccc;
    }
    .form-control {
        width: 100%;
        padding: 8px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        color: #fff;
        border-radius: 3px;
    }
    .form-textarea {
        width: 100%;
        min-height: 200px;
        padding: 8px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        color: #fff;
        font-family: monospace;
    }
    
    /* Scroll Box */
    .scroll-box {
        max-height: 200px;
        overflow-y: auto;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        padding: 10px;
        margin: 10px 0;
    }
    .content-image {
        max-width: 100%;
        border-radius: 3px;
    }
    
    /* Profile Page */
    .profile-header {
        display: flex;
        gap: 30px;
        padding: 20px;
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        margin-bottom: 20px;
        border-radius: 12px;
    }
    .profile-avatar-large {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        border: 3px solid #7289da;
        object-fit: cover;
    }
    .profile-info h2 {
        color: #7289da;
        margin-bottom: 10px;
    }
    .rank-icon-large {
        width: 48px;
        height: 48px;
        object-fit: contain;
    }
    
    /* Settings Page */
    .settings-form {
        max-width: 500px;
        margin: 20px auto;
        padding: 20px;
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        border-radius: 8px;
    }
    .settings-form h2 {
        color: #7289da;
        margin-bottom: 20px;
    }
    
    /* Who's Online */
    .whosonline { margin-top: 15px; }
    .whosonline .thead { border-radius: 3px 3px 0 0; }
    
    /* Statistics */
    .index-stats__forum {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        padding: 10px;
        background: #1a1a1a;
        border-top: 1px solid #2a2a2a;
    }
    .index-stats__module i { color: #7289da; margin-right: 5px; }
    
    /* Footer */
    #footer {
        background: #1a1a1a;
        border-top: 1px solid #2a2a2a;
    }
    .footer__upper {
        padding: 15px;
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
    }
    .footer__general-links {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }
    .footer__social-links {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        gap: 15px;
    }
    .footer__lower {
        padding: 10px 15px;
        background: #111;
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        color: #666;
        font-size: 11px;
    }
    
    /* Forms */
    .login-box, .register-box {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        padding: 20px;
        max-width: 400px;
        margin: 50px auto;
        border-radius: 8px;
    }
    .alert {
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 3px;
    }
    .alert-error { background: #2a1a1a; border: 1px solid #f44; color: #f44; }
    .alert-success { background: #1a2a1a; border: 1px solid #4caf50; color: #4caf50; }
    
    /* Modal */
    #loginModal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        z-index: 9999;
    }
    .modal-content {
        background: #1a1a1a;
        width: 400px;
        margin: 100px auto;
        padding: 20px;
        border: 1px solid #2a2a2a;
        border-radius: 8px;
    }
    
    /* Thread View - Detail */
    .thread-container {
        display: grid;
        grid-template-columns: 220px 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    .thread-user-col {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        padding: 15px;
        text-align: center;
        border-radius: 8px;
    }
    .thread-user-col img {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 3px solid #7289da;
        margin: 10px 0;
        object-fit: cover;
    }
    .thread-content-col {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        padding: 20px;
        border-radius: 8px;
    }
    .reply-item {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 8px;
    }
    .reply-header {
        display: flex;
        justify-content: space-between;
        border-bottom: 1px solid #2a2a2a;
        padding-bottom: 5px;
        margin-bottom: 10px;
    }
    
    /* DM Styles */
    .dm-container {
        display: flex;
        gap: 20px;
        min-height: 550px;
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        border-radius: 12px;
        overflow: hidden;
    }
    .dm-sidebar {
        width: 320px;
        background: #111;
        border-right: 1px solid #2a2a2a;
        display: flex;
        flex-direction: column;
    }
    .dm-sidebar-header {
        padding: 15px;
        background: #1a1a1a;
        border-bottom: 1px solid #2a2a2a;
    }
    .dm-sidebar-header h3 {
        color: #7289da;
        margin-bottom: 12px;
        font-size: 16px;
    }
    .dm-search-box {
        display: flex;
        gap: 8px;
    }
    .dm-search-box input {
        flex: 1;
        padding: 8px 12px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        color: #fff;
        border-radius: 20px;
    }
    .dm-search-box button {
        padding: 8px 12px;
        background: #7289da;
        border: none;
        border-radius: 20px;
        cursor: pointer;
    }
    .dm-user-list {
        flex: 1;
        overflow-y: auto;
        max-height: 450px;
    }
    .dm-user-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        border-bottom: 1px solid #2a2a2a;
        cursor: pointer;
        transition: all 0.2s;
    }
    .dm-user-item:hover { background: #2a2a2a; }
    .dm-user-item.active { background: #26445f; }
    .dm-user-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        border: 2px solid #7289da;
        object-fit: cover;
    }
    .dm-user-info { flex: 1; }
    .dm-user-name { font-weight: bold; display: flex; align-items: center; gap: 8px; }
    .dm-user-status { font-size: 10px; color: #888; margin-top: 2px; }
    .dm-unread-badge {
        background: #ff4444;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 10px;
        margin-left: 5px;
    }
    .dm-chat-area {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: #1a1a1a;
    }
    .dm-chat-header {
        padding: 15px 20px;
        background: #2a2a2a;
        border-bottom: 1px solid #3a3a3a;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .dm-chat-header img {
        width: 45px;
        height: 45px;
        border-radius: 50%;
    }
    .dm-messages {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
        max-height: 400px;
        min-height: 350px;
    }
    .dm-message { margin-bottom: 20px; display: flex; flex-direction: column; }
    .dm-message.sent { align-items: flex-end; }
    .dm-message.received { align-items: flex-start; }
    .dm-bubble {
        max-width: 70%;
        padding: 10px 15px;
        border-radius: 18px;
        background: #2a2a2a;
        word-wrap: break-word;
    }
    .dm-message.sent .dm-bubble { background: #7289da; color: white; }
    .dm-message.received .dm-bubble { background: #2a2a2a; }
    .dm-time { font-size: 10px; color: #888; margin-top: 5px; margin-left: 10px; margin-right: 10px; }
    .dm-input-area {
        padding: 15px 20px;
        border-top: 1px solid #2a2a2a;
        display: flex;
        gap: 10px;
        background: #111;
    }
    .dm-input-area textarea {
        flex: 1;
        resize: none;
        height: 70px;
        padding: 10px;
        background: #2a2a2a;
        border: 1px solid #3a3a3a;
        color: #fff;
        border-radius: 12px;
        font-family: inherit;
    }
    .dm-input-area button {
        align-self: flex-end;
        padding: 10px 20px;
        background: #7289da;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        height: 45px;
    }
    .dm-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #888;
        text-align: center;
        padding: 40px;
    }
    
    /* Member List */
    .member-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    .member-card {
        background: #1a1a1a;
        border: 1px solid #2a2a2a;
        border-radius: 12px;
        padding: 15px;
        display: flex;
        align-items: center;
        gap: 15px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .member-card:hover {
        background: #2a2a2a;
        border-color: #7289da;
        transform: translateX(5px);
    }
    .member-card img {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        border: 2px solid #7289da;
        object-fit: cover;
    }
    .member-info h4 { color: #7289da; margin-bottom: 5px; }
    .member-info p { font-size: 11px; color: #888; }
    
    /* Rank Check */
    .rank-check-container {
        display: flex;
        flex-wrap: wrap;
        gap: 30px;
        justify-content: center;
        margin-top: 20px;
    }
    .rank-card {
        background: linear-gradient(135deg, #1a1a1a 0%, #0f0f0f 100%);
        border: 2px solid #2a2a2a;
        border-radius: 16px;
        padding: 20px;
        width: 320px;
        text-align: center;
        transition: all 0.3s ease;
    }
    .rank-card:hover {
        transform: translateY(-10px);
        border-color: #7289da;
    }
    .rank-card h3 { color: #7289da; font-size: 24px; margin-bottom: 15px; }
    .rank-icon-large { font-size: 48px; margin: 10px 0; }
    .rank-member-list { margin-top: 15px; max-height: 300px; overflow-y: auto; }
    .rank-member-item {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #2a2a2a;
        border-radius: 12px;
        padding: 12px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .rank-member-item:hover {
        background: #3a3a3a;
        transform: translateX(5px);
    }
    .rank-member-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        border: 2px solid #7289da;
        object-fit: cover;
    }
    .rank-member-info { flex: 1; text-align: left; }
    .rank-member-name { color: #fff; font-weight: bold; }
    .rank-member-stats { font-size: 11px; color: #888; }
    .rank-count-badge {
        background: #7289da;
        color: white;
        border-radius: 20px;
        padding: 2px 8px;
        font-size: 11px;
        margin-left: 8px;
    }
    
    /* Calendar */
    .calendar-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    .calendar-table th, .calendar-table td {
        border: 1px solid #2a2a2a;
        padding: 10px;
        text-align: center;
    }
    .calendar-table th { background: #7289da; color: white; }
    
    .cooldown-info {
        font-size: 11px;
        color: #ffaa44;
        background: #2a2a2a;
        padding: 8px 12px;
        border-radius: 6px;
        margin-bottom: 15px;
        display: inline-block;
    }
    .security-warning {
        background: #441111;
        border: 1px solid #f44;
        color: #ff8888;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 15px;
    }
    
    @media (max-width: 768px) {
        #forums, #sidebar { float: none; width: 100%; }
        .thread-container { grid-template-columns: 1fr; }
        .dm-container { flex-direction: column; }
        .dm-sidebar { width: 100%; border-right: none; border-bottom: 1px solid #2a2a2a; }
        .rank-card { width: 100%; }
        .quick-actions { display: flex; margin-top: 10px; margin-left: 0; }
        .panel__user { float: none; justify-content: flex-end; }
        .sidenav__menu li { margin-bottom: 5px; }
    }
</style>
</head>
<body>
<div id="container">
<a name="top" id="top"></a>

<header>
<nav id="panel">
<div class="wrapper">
<div id="sidenav">
<ul class="sidenav__menu nav">
<li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
<li><a href="?menu=calendar"><i class="fas fa-calendar"></i> Calendar</a></li>
<li><a href="?menu=membercheck"><i class="fas fa-users"></i> Member Check</a></li>
<li><a href="?menu=rankcheck"><i class="fas fa-trophy"></i> Rank Check</a></li>
<li><a href="?cat=8"><i class="fas fa-database"></i> Databases</a></li>
<li><a href="?page=rules"><i class="fas fa-gavel"></i> Rules</a></li>
</ul>
</div>

<?php if (!$currentUser): ?>
<ul class="panel__user nav">
<li><a href="#" onclick="showLogin()" class="panel__module"><i class="fas fa-sign-in-alt"></i> Login</a></li>
<li><a href="?page=rules" class="panel__module"><i class="fas fa-user-plus"></i> Register</a></li>
</ul>
<?php else: ?>
<div class="quick-actions">
    <a href="?page=profile&id=<?= $currentUser['id'] ?>"><i class="fas fa-user-circle"></i> Profile</a>
    <a href="?page=settings"><i class="fas fa-cog"></i> Settings</a>
    <a href="?menu=dm" class="dm-btn"><i class="fas fa-envelope"></i> DM <?php if ($dm_unread > 0): ?><span style="background:#ff4444; padding:2px 8px; border-radius:50%; font-size:10px;"><?= $dm_unread ?></span><?php endif; ?></a>
    <a href="?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
<ul class="panel__user nav">
<li class="profile-dropdown">
    <div class="profile-trigger" id="profileTrigger">
        <img src="<?= htmlspecialchars($currentUser['avatar'] ?? 'https://www.gravatar.com/avatar/?s=200&d=mp') ?>" class="profile-avatar-small">
        <span class="profile-username"><?= htmlspecialchars($currentUser['username'] ?? 'User') ?></span>
        <i class="fas fa-chevron-down profile-arrow" id="profileArrow"></i>
    </div>
    <div class="profile-dropdown-menu" id="profileDropdown">
        <a href="?page=profile&id=<?= $currentUser['id'] ?? 0 ?>"><i class="fas fa-user-circle"></i> View Profile</a>
        <a href="?page=settings"><i class="fas fa-cog"></i> Settings</a>
        <a href="?menu=dm"><i class="fas fa-envelope"></i> Messages <?php if ($dm_unread > 0): ?><span style="background:#ff4444; padding:2px 6px; border-radius:10px; font-size:10px;"><?= $dm_unread ?></span><?php endif; ?></a>
        <a href="?logout=1" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</li>
</ul>
<?php endif; ?>
<div style="clear:both"></div>
</div>
</nav>

<div class="logo noselect">
<div class="wrapper">
<div class="logo__image">
<a href="index.php"><img src="<?= htmlspecialchars($settings['logo_url'] ?? '') ?>" alt="DarkForums" title="DarkForums"></a>
</div>
</div>
</div>
</header>

<nav id="breadcrumb" class="wrapper rounded-top">
<ul class="breadcrumb__main nav talign-mleft">
<li class="breadcrumb__active"><a href="index.php">Forum404</a></li>
<?php if ($menu == 'calendar'): ?><li>Calendar</li>
<?php elseif ($menu == 'membercheck'): ?><li>Member Check</li>
<?php elseif ($menu == 'rankcheck'): ?><li>Rank Check</li>
<?php elseif ($menu == 'dm'): ?><li>Direct Messages</li>
<?php elseif ($page == 'search'): ?><li>Search</li>
<?php elseif ($page == 'hidden'): ?><li>Hidden Service</li>
<?php elseif ($page == 'rules'): ?><li>Rules</li>
<?php elseif ($page == 'register'): ?><li>Register</li>
<?php elseif ($cat > 0 && $current_category): ?>
<li><a href="?tab=<?= array_search($current_category['parent'], $parent_map) ?: 1 ?>"><?= ucfirst($current_category['parent']) ?></a></li>
<li><?= htmlspecialchars($current_category['name']) ?></li>
<?php elseif ($thread_id > 0 && ($thread = getThreadById($thread_id))): 
    $thread_cat = getCategoryById($thread['category'] ?? 0);
    if ($thread_cat):
?>
<li><a href="?tab=<?= array_search($thread_cat['parent'], $parent_map) ?: 1 ?>"><?= ucfirst($thread_cat['parent']) ?></a></li>
<li><a href="?cat=<?= $thread['category'] ?>"><?= htmlspecialchars($thread_cat['name']) ?></a></li>
<li><?= htmlspecialchars(substr($thread['title'] ?? '', 0, 30)) ?><?= isset($thread['title']) && strlen($thread['title']) > 30 ? '...' : '' ?></li>
<?php endif; ?>
<?php endif; ?>
</ul>
</nav>

<main id="content" class="wrapper rounded-bottom">
    <div class="wrapper">
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <fieldset class="advert"><legend>Temporary Advertisements:</legend>
        <div class="advertsbs"><?= $settings['temp_ads'] ?? '' ?></div>
        </fieldset>
        
        <div class="bam_wrapper">
            <div class="bam1"><span class="bamicon"><i class="fa-solid fa-bullhorn"></i></span> <a href="https://whatsapp.com/channel/0029Vb7aP7pDp2Q6DPSgzw04">join the HackingNews channel</a></div>
            <div class="bam1"><span class="bamicon"><i class="fa-solid fa-bullhorn"></i></span> <a href="https://t.me/forum404in">Join the forum404 telegram channel</a></div>
        </div>
        <br/>

<?php if ($menu == 'calendar'): ?>
<div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:20px; border-radius:8px;">
    <h2 style="color:#7289da;"><i class="fas fa-calendar"></i> Forum Calendar - <?= date('F Y') ?></h2>
    <?php 
    $month = date('n'); 
    $year = date('Y'); 
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year); 
    $first_day = date('w', strtotime("$year-$month-01")); 
    $today = date('j'); 
    $post_dates = []; 
    foreach ($threads as $t) { 
        if (isset($t['created_at'])) { 
            $date = date('Y-m-d', $t['created_at']); 
            $post_dates[$date] = ($post_dates[$date] ?? 0) + 1; 
        } 
    } 
    ?>
    <table class="calendar-table">
        <thead><tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr></thead>
        <tbody>
        <?php 
        $day = 1; 
        $cells = $first_day; 
        echo '<tr>';
        for ($i = 0; $i < $cells; $i++) echo '<td style="background:#2a2a2a;">&nbsp;</td>';
        while ($day <= $days_in_month) {
            if ($cells == 7) {
                echo '</tr><tr>';
                $cells = 0;
            }
            $current_date = date("Y-m-d", strtotime("$year-$month-$day"));
            $has_post = isset($post_dates[$current_date]);
            $is_today = ($day == $today);
            $bg_style = '';
            if ($is_today) $bg_style = 'background:#26445f; border:2px solid #7289da;';
            elseif ($has_post) $bg_style = 'background:#1a3a1a;';
            echo '<td style="text-align:center; padding:10px; ' . $bg_style . '">' . $day;
            if ($has_post) echo '<br><small style="color:#4caf50;">' . $post_dates[$current_date] . '</small>';
            echo '</td>';
            $day++;
            $cells++;
        }
        while ($cells < 7) {
            echo '<td style="background:#2a2a2a;">&nbsp;</td>';
            $cells++;
        }
        echo '</tr>';
        ?>
        </tbody>
    </table>
    <div style="margin-top:15px; display:flex; gap:20px; justify-content:center;">
        <div><span style="display:inline-block; width:15px; height:15px; background:#26445f; border:2px solid #7289da;"></span> Today</div>
        <div><span style="display:inline-block; width:15px; height:15px; background:#1a3a1a;"></span> Has posts</div>
    </div>
</div>

<?php elseif ($menu == 'rankcheck'): ?>
<div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:20px; border-radius:8px;">
    <h2 style="color:#7289da; text-align:center;"><i class="fas fa-trophy"></i> Rank Check - Top Members</h2>
    <p style="text-align:center; color:#888; margin-bottom:20px;">Showing all members with rank: Veteran, Pro, and God</p>
    <div class="rank-check-container">
        <?php foreach (['veteran' => ['icon' => '⚔️', 'title' => 'Veteran'], 'pro' => ['icon' => '💎', 'title' => 'Pro'], 'god' => ['icon' => '👑', 'title' => 'God']] as $rank_key => $rank_info): ?>
        <div class="rank-card">
            <h3><i class="fas fa-<?= $rank_key == 'veteran' ? 'shield-alt' : ($rank_key == 'pro' ? 'gem' : 'crown') ?>"></i> <?= $rank_info['title'] ?> <span class="rank-count-badge"><?= count($rank_check[$rank_key]) ?> members</span></h3>
            <div class="rank-icon-large"><?= $rank_info['icon'] ?></div>
            <div class="rank-member-list">
                <?php if (empty($rank_check[$rank_key])): ?>
                <div style="color:#888; padding:20px;">No <?= $rank_info['title'] ?> members yet.</div>
                <?php else: ?>
                <?php foreach ($rank_check[$rank_key] as $member): ?>
                <div class="rank-member-item" onclick="window.location='?page=profile&id=<?= $member['id'] ?>'">
                    <img src="<?= htmlspecialchars($member['avatar'] ?? 'https://www.gravatar.com/avatar/?s=100&d=mp') ?>" class="rank-member-avatar">
                    <div class="rank-member-info">
                        <div class="rank-member-name"><?= htmlspecialchars($member['username']) ?></div>
                        <div class="rank-member-stats"><i class="fas fa-comment"></i> <?= number_format($member['posts_count'] ?? 0) ?> posts</div>
                        <div class="rank-member-stats"><i class="fas fa-calendar"></i> Joined: <?= isset($member['join_date']) ? date('M Y', $member['join_date']) : 'Unknown' ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php elseif ($menu == 'membercheck'): ?>
<div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:20px; border-radius:8px;">
    <h2 style="color:#7289da;"><i class="fas fa-users"></i> Member Check - All Members</h2>
    <p style="margin-bottom:20px; color:#888;">Click on any member to view their profile. Total: <?= count($users) ?> members</p>
    <div class="member-list">
        <?php $all_members = $users; usort($all_members, function($a, $b) { return strcasecmp($a['username'] ?? '', $b['username'] ?? ''); }); 
        foreach ($all_members as $member): 
            $rank_name = isset($member['rank']) ? ($ranks[$member['rank']]['name'] ?? 'Member') : 'Member'; 
            $rank_color = ''; 
            if ($member['rank'] == 'owner') $rank_color = '#ffd700'; 
            elseif ($member['rank'] == 'admin') $rank_color = '#dc143c'; 
            elseif ($member['rank'] == 'god') $rank_color = '#ff4500'; 
            elseif ($member['rank'] == 'pro') $rank_color = '#32cd32'; 
            elseif ($member['rank'] == 'veteran') $rank_color = '#1e90ff'; 
            else $rank_color = '#808080'; 
        ?>
        <div class="member-card" onclick="window.location='?page=profile&id=<?= $member['id'] ?>'">
            <img src="<?= htmlspecialchars($member['avatar'] ?? 'https://www.gravatar.com/avatar/?s=100&d=mp') ?>">
            <div class="member-info">
                <h4><?= htmlspecialchars($member['username'] ?? 'Unknown') ?></h4>
                <p><span style="color: <?= $rank_color ?>;"><i class="fas fa-tag"></i> <?= $rank_name ?></span></p>
                <p><i class="fas fa-comment"></i> Posts: <?= number_format($member['posts_count'] ?? 0) ?></p>
                <p><i class="fas fa-calendar"></i> Joined: <?= isset($member['join_date']) ? date('M Y', $member['join_date']) : 'Unknown' ?></p>
                <?php if ($currentUser && $member['id'] != $currentUser['id']): ?>
                <p><a href="?menu=dm&with=<?= $member['id'] ?>" class="btn" style="padding:2px 8px; font-size:10px;"><i class="fas fa-envelope"></i> Message</a></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php elseif ($menu == 'dm' && $currentUser): ?>
<div class="dm-container">
    <div class="dm-sidebar">
        <div class="dm-sidebar-header">
            <h3><i class="fas fa-users"></i> Members</h3>
            <form method="get" class="dm-search-box">
                <input type="hidden" name="menu" value="dm">
                <input type="text" name="dm_search" placeholder="Search member..." value="<?= htmlspecialchars($dm_search) ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
                <?php if (!empty($dm_search)): ?>
                <a href="?menu=dm" style="padding:8px 12px; background:#3a3a3a; border-radius:20px; color:#fff;"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>
        </div>
        <div class="dm-user-list">
            <?php foreach ($all_users as $user): 
                $has_unread = false; 
                foreach ($messages as $msg) { 
                    if (isset($msg['to_id']) && $msg['to_id'] == $currentUser['id'] && isset($msg['from_id']) && $msg['from_id'] == $user['id'] && !$msg['read']) { 
                        $has_unread = true; 
                        break; 
                    } 
                } 
            ?>
            <div class="dm-user-item <?= ($with_user == $user['id']) ? 'active' : '' ?>" onclick="window.location='?menu=dm&with=<?= $user['id'] ?><?= !empty($dm_search) ? '&dm_search=' . urlencode($dm_search) : '' ?>'">
                <img src="<?= htmlspecialchars($user['avatar'] ?? 'https://www.gravatar.com/avatar/?s=45&d=mp') ?>" class="dm-user-avatar">
                <div class="dm-user-info">
                    <div class="dm-user-name">
                        <?= htmlspecialchars($user['username']) ?>
                        <?php if ($has_unread): ?><span class="dm-unread-badge">!</span><?php endif; ?>
                    </div>
                    <div class="dm-user-status">
                        <?php if ($user['last_activity'] && (time() - $user['last_activity'] < 900)): ?>
                        <i class="fas fa-circle" style="color:#4caf50; font-size:8px;"></i> Online
                        <?php else: ?>
                        <i class="fas fa-circle" style="color:#666; font-size:8px;"></i> Offline
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($all_users)): ?>
            <div class="dm-empty">
                <div>
                    <i class="fas fa-users" style="font-size:48px; margin-bottom:10px; display:block;"></i>
                    <p>No members found<?= !empty($dm_search) ? ' for "' . htmlspecialchars($dm_search) . '"' : '' ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="dm-chat-area">
        <?php if ($with_user > 0 && isset($chat_user)): ?>
        <div class="dm-chat-header">
            <img src="<?= htmlspecialchars($chat_user['avatar'] ?? 'https://www.gravatar.com/avatar/?s=45&d=mp') ?>">
            <div>
                <strong><?= htmlspecialchars($chat_user['username']) ?></strong>
                <div style="font-size:11px; color:#888;">
                    <?php if ($chat_user['last_activity'] && (time() - $chat_user['last_activity'] < 900)): ?>
                    <i class="fas fa-circle" style="color:#4caf50; font-size:8px;"></i> Online
                    <?php else: ?>
                    <i class="fas fa-circle" style="color:#666; font-size:8px;"></i> Last seen <?= formatDate($chat_user['last_activity'] ?? 0) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="dm-messages" id="dmMessages">
            <?php if (!empty($conversation)): ?>
            <?php foreach ($conversation as $msg): ?>
            <div class="dm-message <?= $msg['from_id'] == $currentUser['id'] ? 'sent' : 'received' ?>">
                <div class="dm-bubble"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                <div class="dm-time"><?= formatDateLong($msg['created_at']) ?></div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="dm-empty">
                <div>
                    <i class="fas fa-comments" style="font-size:48px; margin-bottom:10px; display:block;"></i>
                    <p>No messages yet. Start a conversation with <?= htmlspecialchars($chat_user['username']) ?>!</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <form method="POST" class="dm-input-area">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="to_id" value="<?= $with_user ?>">
            <textarea name="message" placeholder="Type your message to <?= htmlspecialchars($chat_user['username']) ?>..." required></textarea>
            <button type="submit" name="send_dm"><i class="fas fa-paper-plane"></i> Send</button>
        </form>
        <script>
            var msgDiv = document.getElementById('dmMessages');
            if (msgDiv) msgDiv.scrollTop = msgDiv.scrollHeight;
        </script>
        <?php else: ?>
        <div class="dm-empty">
            <div>
                <i class="fas fa-envelope" style="font-size:64px; margin-bottom:20px; display:block; color:#7289da;"></i>
                <h3 style="color:#fff; margin-bottom:10px;">Select a member</h3>
                <p>Choose a member from the left sidebar to start messaging.</p>
                <?php if (empty($all_users)): ?>
                <p style="margin-top:15px; color:#888;"><i class="fas fa-info-circle"></i> No other members registered yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($page == 'hidden'): ?>
<div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:20px; text-align:center; border-radius:8px;">
    <h2 style="color:#7289da;"><i class="fa-solid fa-user-secret"></i> Hidden Service</h2>
    <p>Access via Tor: Coming Soon</p>
</div>

<?php elseif ($page == 'search'): ?>
<div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:20px; border-radius:8px;">
    <h2 style="color:#7289da;"><i class="fas fa-search"></i> Search</h2>
    <form method="get">
        <input type="hidden" name="page" value="search">
        <div class="form-group">
            <input type="text" name="keywords" class="form-control" placeholder="Search threads...">
        </div>
        <button type="submit" class="btn">Search</button>
    </form>
    <?php if (isset($_GET['keywords']) && !empty($_GET['keywords'])): 
        $keywords = strtolower($_GET['keywords']); 
        $results = []; 
        foreach ($threads as $t) { 
            if (stripos($t['title'], $keywords) !== false || stripos($t['content'], $keywords) !== false) { 
                $results[] = $t; 
            } 
        } 
    ?>
    <h3 style="margin-top:20px;">Results (<?= count($results) ?>)</h3>
    <table class="tborder">
        <thead><tr><th>Title</th><th>Category</th><th>Replies</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?>
        <tr class="thread-row" onclick="window.location='?cat=<?= $r['category'] ?>&thread=<?= $r['id'] ?>'">
            <td><strong><?= htmlspecialchars($r['title']) ?></strong><br><small>by <?= $r['username'] ?></small></td>
            <td><?= getCategoryName($r['category']) ?></td>
            <td><?= count($r['replies'] ?? []) ?></td>
            <td><?= formatDate($r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php elseif ($page == 'rules' && !$currentUser && !isset($_SESSION['reg_username'])): ?>
<div class="login-box">
    <h2 style="color:#7289da;">Register - Step 1</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required></div>
        <button type="submit" name="register_step1" class="btn" style="width:100%;">Next - Read Rules</button>
    </form>
</div>

<?php elseif ($page == 'rules' && isset($_SESSION['reg_username'])): ?>
<div class="login-box">
    <h2 style="color:#7289da;">Forum Rules</h2>
    <pre style="white-space:pre-wrap; background:#2a2a2a; padding:15px; border-radius:6px;"><?= htmlspecialchars($settings['rules'] ?? '') ?></pre>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <button type="submit" name="agree_rules" class="btn" style="width:100%; margin-top:15px;">I Agree - Continue</button>
    </form>
</div>

<?php elseif ($page == 'register' && isset($_SESSION['reg_username'])): ?>
<div class="login-box">
    <h2 style="color:#7289da;">Complete Registration</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <div class="form-group"><label>Username</label><input type="text" value="<?= htmlspecialchars($_SESSION['reg_username']) ?>" class="form-control" disabled></div>
        <div class="form-group"><label>Email</label><input type="email" value="<?= htmlspecialchars($_SESSION['reg_email']) ?>" class="form-control" disabled></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
        <div class="form-group"><label>How did you know about our forum?</label><input type="text" name="how_know" class="form-control" required></div>
        <div class="form-group"><label>Captcha: <strong><?= $_SESSION['captcha'] ?? '' ?></strong></label><input type="text" name="captcha" class="form-control" required></div>
        <div class="form-group"><label>Who is our owner?</label><input type="text" name="owner" class="form-control" required><small>Hint: TikusXploit & C10F./Darkness</small></div>
        <button type="submit" name="complete_register" class="btn" style="width:100%;">Register</button>
    </form>
</div>

<?php elseif ($page == 'profile' && isset($profileUser)): ?>
<div class="profile-header">
    <div><img src="<?= htmlspecialchars($profileUser['avatar'] ?? 'https://www.gravatar.com/avatar/?s=200&d=mp') ?>" class="profile-avatar-large"></div>
    <div class="profile-info">
        <h2><?= htmlspecialchars($profileUser['username'] ?? '') ?></h2>
        <p><strong>Rank:</strong> <img src="<?= getRankIcon($profileUser['rank'] ?? 'member') ?>" class="rank-icon-large"> <?= getRankName($profileUser['rank'] ?? 'member') ?></p>
        <p><strong>Posts:</strong> <?= number_format($profileUser['posts_count'] ?? 0) ?></p>
        <p><strong>Joined:</strong> <?= isset($profileUser['join_date']) ? date('F j, Y', $profileUser['join_date']) : 'Unknown' ?></p>
        <p><strong>Last active:</strong> <?= formatDateLong($profileUser['last_activity'] ?? 0) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($profileUser['email'] ?? '') ?></p>
        <?php if (!empty($profileUser['how_know'])): ?>
        <p><strong>Found us:</strong> <?= htmlspecialchars($profileUser['how_know']) ?></p>
        <?php endif; ?>
        <?php if ($currentUser && $profileUser['id'] != $currentUser['id']): ?>
        <a href="?menu=dm&with=<?= $profileUser['id'] ?>" class="btn" style="margin-top:15px;"><i class="fas fa-envelope"></i> Send Message</a>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($page == 'settings' && $currentUser): ?>
<div class="settings-form">
    <h2 style="color:#7289da;">Account Settings</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <div class="form-group"><label>Username (cannot be changed)</label><input type="text" value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>" class="form-control" disabled></div>
        <div class="form-group"><label>Current Password *</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" class="form-control"></div>
        <div class="form-group"><label>New Password (leave empty to keep current)</label><input type="password" name="new_password" class="form-control"></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" class="form-control"></div>
        <div class="form-group"><label>Avatar URL</label><input type="url" name="avatar" value="<?= htmlspecialchars($currentUser['avatar'] ?? '') ?>" class="form-control"></div>
        <div class="form-group"><label>Current Avatar:</label><br><img src="<?= htmlspecialchars($currentUser['avatar'] ?? 'https://www.gravatar.com/avatar/?s=100&d=mp') ?>" style="width:50px; height:50px; border-radius:50%; margin-top:5px;"></div>
        <button type="submit" name="update_settings" class="btn">Update Profile</button>
        <a href="index.php" class="btn">Cancel</a>
    </form>
</div>

<?php elseif ($show_new_thread): ?>
<div class="new-thread-form">
    <h2 style="color:#7289da;">Create New Thread in <?= htmlspecialchars(getCategoryName($cat)) ?></h2>
    <div class="cooldown-info"><i class="fas fa-hourglass-half"></i> Cooldown: <?= getRandomCooldownDisplay() ?> between posts</div>
    <?php if ($currentUser && $currentUser['last_post']): $remaining = getCooldownRemaining($currentUser['last_post']); if ($remaining > 0): ?>
    <div class="cooldown-info" style="background:#441111;"><i class="fas fa-clock"></i> You need to wait <?= ceil($remaining/60) > 0 ? ceil($remaining/60) . ' minute(s)' : $remaining . ' second(s)' ?> before posting again!</div>
    <?php endif; endif; ?>
    <div class="security-warning" style="margin-bottom:15px;">
        <i class="fas fa-shield-alt"></i> <strong>Security Notice:</strong> XSS scripts like &lt;script&gt;alert(1);&lt;/script&gt; are automatically blocked!
    </div>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group">
            <label>Content</label>
            <div class="post-editor-toolbar">
                <button type="button" class="editor-btn" onclick="insertTag('[img]', '[/img]')">Image URL</button>
                <button type="button" class="editor-btn" onclick="insertColor()">Color</button>
                <button type="button" class="editor-btn" onclick="insertFont()">Font</button>
                <button type="button" class="editor-btn" onclick="insertTag('[box]', '[/box]')">Scroll Box</button>
                <button type="button" class="editor-btn" onclick="insertURL()">Text to URL</button>
            </div>
            <textarea name="content" id="postContent" class="form-textarea" required></textarea>
        </div>
        <div class="security-warning"><i class="fas fa-shield-alt"></i> Note: Scripts, iframes, and malicious content are automatically blocked.</div>
        <div style="margin-top:10px;">
            <button type="submit" name="new_thread" class="btn">Post Thread</button>
            <button type="button" class="btn" onclick="previewThread()">Preview</button>
            <a href="?cat=<?= $cat ?>" class="btn">Cancel</a>
        </div>
    </form>
</div>

<?php elseif ($thread_id > 0 && ($thread = getThreadById($thread_id))): 
    // AMBIL DATA PEMOSTING ASLI REAL-TIME DARI DATABASE
    $thread_author = null;
    if (isset($thread['user_id']) && $thread['user_id'] > 0) {
        $thread_author = getUserById($thread['user_id']);
    }
    if (!$thread_author && isset($thread['username'])) {
        $thread_author = getUserByUsername($thread['username']);
    }
    if (!$thread_author) {
        $thread_author = [
            'id' => $thread['user_id'] ?? 0,
            'username' => $thread['username'] ?? 'Unknown',
            'avatar' => 'https://www.gravatar.com/avatar/?s=200&d=mp',
            'rank' => 'member',
            'posts_count' => 0,
            'join_date' => $thread['created_at'] ?? time(),
            'email' => ''
        ];
    }
    
    $author_rank = $thread_author['rank'] ?? 'member';
    $author_rank_name = getRankName($author_rank);
    $author_rank_icon = getRankIcon($author_rank);
    $author_avatar = $thread_author['avatar'] ?? 'https://www.gravatar.com/avatar/?s=200&d=mp';
    $author_username = $thread_author['username'] ?? $thread['username'] ?? 'Unknown';
    $author_posts = $thread_author['posts_count'] ?? 0;
    $author_join_date = $thread_author['join_date'] ?? $thread['created_at'] ?? time();
    $author_email = $thread_author['email'] ?? '';
    $author_id = $thread_author['id'] ?? 0;
?>
<div style="margin-bottom:15px;">
    <a href="?cat=<?= $thread['category'] ?>" class="btn"><i class="fas fa-arrow-left"></i> Back to Category</a>
</div>

<!-- Thread View with Left Profile - REAL DATA -->
<div class="thread-container">
    <div class="thread-user-col">
        <h3 style="color:#7289da; margin-bottom:15px;"><?= htmlspecialchars($author_username) ?></h3>
        <img src="<?= htmlspecialchars($author_avatar) ?>" onerror="this.src='https://www.gravatar.com/avatar/?s=200&d=mp'">
        <img src="<?= htmlspecialchars($author_rank_icon) ?>" style="width: 48px; height: 48px; margin:10px 0;" onerror="this.style.display='none'">
        <p><strong>Rank:</strong> <?= htmlspecialchars($author_rank_name) ?></p>
        <p><strong>Posts:</strong> <?= number_format($author_posts) ?></p>
        <p><strong>Joined:</strong> <?= date('M Y', $author_join_date) ?></p>
        <?php if ($currentUser && $author_id > 0 && $author_id != $currentUser['id']): ?>
        <a href="?menu=dm&with=<?= $author_id ?>" class="btn" style="margin-top:10px;"><i class="fas fa-envelope"></i> Message</a>
        <?php endif; ?>
    </div>
    
    <div class="thread-content-col">
        <h2 style="color:#7289da;"><?= htmlspecialchars($thread['title'] ?? 'Untitled') ?></h2>
        <div style="color:#888; margin:10px 0; padding-bottom:10px; border-bottom:1px solid #2a2a2a;">
            <i class="fas fa-clock"></i> Posted: <?= formatDateLong($thread['created_at'] ?? time()) ?> | 
            <i class="fas fa-eye"></i> Views: <?= number_format($thread['views'] ?? 0) ?>
        </div>
        <div style="line-height:1.6;">
            <?= processContent($thread['content'] ?? '') ?>
        </div>
    </div>
</div>

<!-- Replies Section -->
<div style="margin-top:20px;">
    <h3 style="color:#7289da; margin-bottom:15px;"><i class="fas fa-comments"></i> Replies (<?= count($thread['replies'] ?? []) ?>)</h3>
    
    <?php if (!empty($thread['replies'])): ?>
        <?php foreach ($thread['replies'] as $reply): 
            $reply_author = null;
            if (isset($reply['user_id']) && $reply['user_id'] > 0) {
                $reply_author = getUserById($reply['user_id']);
            }
            if (!$reply_author && isset($reply['username'])) {
                $reply_author = getUserByUsername($reply['username']);
            }
            if (!$reply_author) {
                $reply_author = [
                    'username' => $reply['username'] ?? 'Unknown',
                    'avatar' => 'https://www.gravatar.com/avatar/?s=40&d=mp',
                    'rank' => 'member'
                ];
            }
            $reply_rank_icon = getRankIcon($reply_author['rank'] ?? 'member');
            $reply_avatar = $reply_author['avatar'] ?? 'https://www.gravatar.com/avatar/?s=40&d=mp';
        ?>
        <div class="reply-item">
            <div class="reply-header">
                <span style="color:#7289da;"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($reply_author['username'] ?? 'Unknown') ?> <img src="<?= htmlspecialchars($reply_rank_icon) ?>" style="width:16px; height:16px; margin-left:5px;"></span>
                <span style="color:#888;"><i class="fas fa-clock"></i> <?= formatDateLong($reply['created_at'] ?? time()) ?></span>
            </div>
            <div><?= processContent($reply['content'] ?? '') ?></div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="background: #1a1a1a; border: 1px solid #2a2a2a; padding:15px; text-align:center; border-radius:8px;">
            <i class="fas fa-comment-dots" style="font-size:24px; color:#7289da; margin-bottom:10px;"></i>
            <p>No replies yet. Be the first to reply!</p>
        </div>
    <?php endif; ?>
    
    <?php if ($currentUser): ?>
    <div style="background: #1a1a1a; border: 1px solid #2a2a2a; padding:15px; margin-top:20px; border-radius:8px;">
        <h4 style="color:#7289da;"><i class="fas fa-reply"></i> Post Reply</h4>
        <div class="cooldown-info" style="margin-bottom:10px;"><i class="fas fa-hourglass-half"></i> Cooldown: <?= getRandomCooldownDisplay() ?> between posts</div>
        <?php if ($currentUser['last_post']): $remaining = getCooldownRemaining($currentUser['last_post']); if ($remaining > 0): ?>
        <div class="cooldown-info" style="background:#441111; margin-bottom:10px;"><i class="fas fa-clock"></i> You need to wait <?= ceil($remaining/60) > 0 ? ceil($remaining/60) . ' minute(s)' : $remaining . ' second(s)' ?> before replying again!</div>
        <?php endif; endif; ?>
        <div class="security-warning" style="margin-bottom:15px;">
            <i class="fas fa-shield-alt"></i> XSS scripts like &lt;script&gt;alert(1);&lt;/script&gt; are automatically blocked!
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="thread_id" value="<?= $thread_id ?>">
            <div class="post-editor-toolbar">
                <button type="button" class="editor-btn" onclick="insertReplyTag('[img]', '[/img]')">Image</button>
                <button type="button" class="editor-btn" onclick="insertReplyColor()">Color</button>
                <button type="button" class="editor-btn" onclick="insertReplyTag('[box]', '[/box]')">Box</button>
                <button type="button" class="editor-btn" onclick="insertReplyURL()">URL</button>
            </div>
            <textarea name="content" id="replyContent" class="form-textarea" style="min-height:100px;" required></textarea>
            <div class="security-warning" style="margin-top:10px;"><i class="fas fa-shield-alt"></i> Scripts and malicious content are automatically blocked.</div>
            <button type="submit" name="reply" class="btn" style="margin-top:10px;">Post Reply</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($cat > 0): 
    $cat_threads = getThreadsByCategory($cat);
    usort($cat_threads, fn($a, $b) => $b['created_at'] - $a['created_at']);
?>
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
    <div>
        <a href="index.php" class="btn"><i class="fas fa-arrow-left"></i> Back</a>
        <h2 style="color:#7289da; display:inline-block; margin-left:15px;"><?= htmlspecialchars(getCategoryName($cat)) ?></h2>
    </div>
    <?php if ($currentUser): ?>
    <a href="?new=1&cat=<?= $cat ?>" class="btn"><i class="fas fa-plus"></i> Create New Thread</a>
    <?php endif; ?>
</div>

<?php if ($currentUser): ?>
<div class="cooldown-info" style="margin-bottom:10px;"><i class="fas fa-hourglass-half"></i> Cooldown: <?= getRandomCooldownDisplay() ?> between posts</div>
<?php endif; ?>

<table class="tborder">
    <thead>
        <tr>
            <td class="thead" colspan="4">Threads in <?= htmlspecialchars(getCategoryName($cat)) ?></td>
        </tr>
        <tr>
            <th width="50%">Thread</th>
            <th width="15%">Replies</th>
            <th width="15%">Views</th>
            <th width="20%">Last Post</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($cat_threads)): ?>
        <tr>
            <td colspan="4" style="text-align:center; padding:20px;">No threads in this category. Be the first to post!</td>
        </tr>
    <?php else: ?>
        <?php foreach ($cat_threads as $t): ?>
        <tr class="thread-row" onclick="window.location='?cat=<?= $cat ?>&thread=<?= $t['id'] ?>'" style="cursor:pointer;">
            <td>
                <strong><?= htmlspecialchars($t['title'] ?? 'Untitled') ?></strong><br>
                <span style="color:#888; font-size:11px;">by <?= htmlspecialchars($t['username'] ?? 'Unknown') ?></span>
            </td>
            <td><?= count($t['replies'] ?? []) ?></td>
            <td><?= $t['views'] ?? 0 ?></td>
            <td><?= formatDate($t['created_at'] ?? time()) ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php else: ?>

<section id="forums">
<div id="mytabs_full">
<div id="tab_nav">
    <div class="tabs">
        <a href="?tab=1" id="tab_item" class="<?= $tab == 1 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-house"></i> General</div></a>
        <a href="?tab=2" id="tab_item" class="<?= $tab == 2 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-database"></i> Leaks</div></a>
        <a href="?tab=3" id="tab_item" class="<?= $tab == 3 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-user-secret"></i> Hacking</div></a>
        <a href="?tab=4" id="tab_item" class="<?= $tab == 4 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-unlock"></i> Cracking</div></a>
        <a href="?tab=5" id="tab_item" class="<?= $tab == 5 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-laptop"></i> Coding</div></a>
        <a href="?tab=6" id="tab_item" class="<?= $tab == 6 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-cart-shopping"></i> Marketplace</div></a>
        <a href="?tab=7" id="tab_item" class="<?= $tab == 7 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-gem"></i> Premium</div></a>
        <a href="?tab=8" id="tab_item" class="<?= $tab == 8 ? 'mytabactive' : '' ?>"><div style="padding:10px;"><i class="fa-solid fa-life-ring"></i> Staff</div></a>
    </div>
</div>

<div id="tab_content">
    <?php
    $current_parent = $parent_map[$tab] ?? 'general';
    $tab_categories = array_filter($categories, fn($c) => $c['parent'] == $current_parent);
    ?>
    
    <?php foreach ($tab_categories as $cat): ?>
    <table class="tborder">
        <thead>
            <td class="thead" colspan="5"><i class="<?= $cat['icon'] ?>"></i> <?= $cat['name'] ?>    </thead>
        <tbody>
             <td class="trow1" width="1" align="center"><i class="<?= $cat['icon'] ?>"></i>  </td>
             <td class="trow1">
                <a href="?cat=<?= $cat['id'] ?>" class="forums__forum-name"><strong><?= $cat['name'] ?></strong></a>
                <div class="smalltext"><?= $cat['desc'] ?></div>
              </td>
             <td class="trow1 forums__stats" width="80" align="center">
                <?php 
                $cat_thread_count = count(getThreadsByCategory($cat['id']));
                echo $cat_thread_count;
                ?><br>Threads
              </td>
             <td class="trow1 forums__stats" width="80" align="center">
                <?php 
                $cat_post_count = array_sum(array_map(fn($t) => count($t['replies']), getThreadsByCategory($cat['id'])));
                echo $cat_post_count;
                ?><br>Posts
              </td>
             <td class="trow1 forums__last-post" width="150" align="left">
                <?php 
                $latest = getThreadsByCategory($cat['id']);
                if (!empty($latest)) {
                    usort($latest, fn($a, $b) => $b['created_at'] - $a['created_at']);
                    $last = $latest[0];
                    echo '<a href="?cat=' . $cat['id'] . '&thread=' . $last['id'] . '">' . substr($last['title'], 0, 20) . '...</a><br>';
                    echo '<span class="smalltext">by ' . $last['username'] . '</span>';
                } else {
                    echo '-';
                }
                ?>
              </td>
             
            <?php if ($currentUser): ?>
             <td colspan="5" class="trow2" style="text-align:right; padding:5px;">
                <a href="?new=1&cat=<?= $cat['id'] ?>" class="btn" style="font-size:11px;"><i class="fas fa-plus"></i> New Thread</a>
              </td>
            <?php endif; ?>
        </tbody>
      </table>
    <br />
    <?php endforeach; ?>
</div>
</div>
</section>

<aside id="sidebar">
    <section class="latest-posts tborder d-table">
        <div class="thead">Latest Posts</div>
        <ul class="latest-posts__tabs nav">
            <li class="easytab-active">General</li>
        </ul>
        <div id="general">
            <?php
            $latest = array_slice(array_reverse($threads), 0, 5);
            foreach ($latest as $t):
            ?>
            <div style="padding:8px; border-bottom:1px solid #2a2a2a;">
                <a href="?cat=<?= $t['category'] ?>&thread=<?= $t['id'] ?>"><?= htmlspecialchars(substr($t['title'], 0, 30)) ?>...</a><br>
                <small><?= formatDate($t['created_at']) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <br>
</aside>

<div class="clear"></div>

<!-- Who's Online -->
<table class="tborder whosonline">
    <thead><tr><td class="thead">Who's Online</td> </thead>
    <tbody>
        <td class="trow1">
        <?= count($online_users) ?> users active (<?= count($online_users) ?> members, 0 guests).<br />
        <?php 
        $online_names = array_map(fn($u) => '<a href="?page=profile&id=' . ($u['id'] ?? 0) . '">' . htmlspecialchars($u['username'] ?? 'Unknown') . '</a>', $online_users);
        echo implode(', ', $online_names);
        if (count($online_users) > 20) echo '...';
        ?>
        </td>
    </tbody>
</table>

<!-- Statistics -->
<div class="index-stats__forum">
    <div class="index-stats__module"><i class="fas fa-comments"></i> <?= array_sum(array_map(fn($t) => count($t['replies']), $threads)) ?> Total Posts</div>
    <div class="index-stats__module"><i class="fas fa-comment"></i> <?= count($threads) ?> Total Threads</div>
    <div class="index-stats__module"><i class="fas fa-users"></i> <?= count($users) ?> Total Members</div>
    <div class="index-stats__module"><i class="fas fa-user-plus"></i> <a href="?page=profile&id=<?= array_key_last($users) ?>"><?= htmlspecialchars($newest_member) ?></a> Newest Member</div>
</div>

<?php endif; ?>

</div>
</main>

<footer id="footer">
<div class="footer__upper">
<ul class="footer__general-links nav">
<li><a href="index.php"><i class="fa fa-home footicon"></i> Dark Forums</a></li>
<li><a href="#"><i class="fa fa-envelope footicon"></i> Contact Us</a></li>
<li><a href="?page=rules"><i class="fa fa-briefcase footicon"></i> Legal Policies</a></li>
<li><a href="#"><i class="fa fa-bullhorn"></i> Canary</a></li>
</ul>
<ul class="footer__social-links nav">
<li><a href="https://t.me/forum404in" target="_blank"><i class="fab fa-telegram-plane"></i></a></li>
</ul>
</div>
<div class="footer__lower">
<div class="footer__datetime"><strong>Current time:</strong> <?= date('M d, y, H:i') ?></div>
<div class="footer__copyright">Powered By TikusXploit & C10F./Darkness</div>
</div>
</footer>

</div>

<!-- Login Modal -->
<div id="loginModal">
    <div class="modal-content">
        <h2 style="color:#7289da;">Login</h2>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="form-group"><label>Username or Email</label><input type="text" name="username" class="form-control" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
            <button type="submit" name="login" class="btn" style="width:100%;">Login</button>
        </form>
        <button onclick="document.getElementById('loginModal').style.display='none'" style="margin-top:10px; width:100%; padding:8px; background:#333; border:none; color:#fff; cursor:pointer;">Close</button>
    </div>
</div>

<script>
function showLogin() {
    document.getElementById('loginModal').style.display = 'block';
}
window.onclick = function(e) {
    if (e.target == document.getElementById('loginModal')) {
        document.getElementById('loginModal').style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var dropdown = document.getElementById('profileDropdown');
    var trigger = document.getElementById('profileTrigger');
    var arrow = document.getElementById('profileArrow');
    if (trigger && dropdown) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
            if (arrow) {
                arrow.classList.toggle('rotate');
            }
        });
        document.addEventListener('click', function(e) {
            if (!trigger.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
                if (arrow) {
                    arrow.classList.remove('rotate');
                }
            }
        });
    }
});

function insertTag(openTag, closeTag) {
    var textarea = document.getElementById('postContent');
    if (!textarea) return;
    var start = textarea.selectionStart;
    var end = textarea.selectionEnd;
    var selected = textarea.value.substring(start, end);
    textarea.value = textarea.value.substring(0, start) + openTag + selected + closeTag + textarea.value.substring(end);
}

function insertColor() {
    var color = prompt('Enter color (name or hex):', 'red');
    if (color) insertTag('[color=' + color + ']', '[/color]');
}

function insertFont() {
    var font = prompt('Enter font name:', 'Arial');
    if (font) insertTag('[font=' + font + ']', '[/font]');
}

function insertURL() {
    var url = prompt('Enter URL:', 'https://');
    var text = prompt('Enter link text:', 'link');
    if (url && text) {
        insertTag('[url=' + url + ']' + text, '[/url]');
    }
}

function insertReplyTag(openTag, closeTag) {
    var textarea = document.getElementById('replyContent');
    if (!textarea) return;
    var start = textarea.selectionStart;
    var end = textarea.selectionEnd;
    var selected = textarea.value.substring(start, end);
    textarea.value = textarea.value.substring(0, start) + openTag + selected + closeTag + textarea.value.substring(end);
}

function insertReplyColor() {
    var color = prompt('Enter color (name or hex):', 'red');
    if (color) insertReplyTag('[color=' + color + ']', '[/color]');
}

function insertReplyURL() {
    var url = prompt('Enter URL:', 'https://');
    var text = prompt('Enter link text:', 'link');
    if (url && text) {
        insertReplyTag('[url=' + url + ']' + text, '[/url]');
    }
}

function previewThread() {
    var content = document.getElementById('postContent').value;
    if (!content) {
        alert('Please enter some content to preview.');
        return;
    }
    
    var previewWindow = window.open('', 'preview', 'width=800,height=600,scrollbars=yes');
    
    previewWindow.document.write('<html><head><title>Preview</title>');
    previewWindow.document.write('<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">');
    previewWindow.document.write('<style>body { background:#111; color:#fff; font-family:Arial; padding:20px; } .scroll-box { max-height:200px; overflow-y:auto; background:#2a2a2a; padding:10px; } .content-image { max-width:100%; }</style>');
    previewWindow.document.write('</head><body>');
    var processed = content
        .replace(/\[img\](.*?)\[\/img\]/g, '<img src="$1" class="content-image">')
        .replace(/\[color=(.*?)\](.*?)\[\/color\]/g, '<span style="color:$1">$2</span>')
        .replace(/\[font=(.*?)\](.*?)\[\/font\]/g, '<span style="font-family:$1">$2</span>')
        .replace(/\[box\](.*?)\[\/box\]/gs, '<div class="scroll-box">$1</div>')
        .replace(/\[url=(.*?)\](.*?)\[\/url\]/g, '<a href="$1" target="_blank">$2</a>');
    previewWindow.document.write(processed.replace(/\n/g, '<br>'));
    previewWindow.document.close();
}

if (document.querySelector('.sidenav__quick-search')) {
    document.querySelector('.sidenav__quick-search').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('quick-search').style.display = 'block';
    });
}

if (document.querySelector('.quick-search__close')) {
    document.querySelector('.quick-search__close').addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('quick-search').style.display = 'none';
    });
}

if (document.getElementById('quick-search')) {
    document.getElementById('quick-search').style.display = 'none';
}
</script>

</body>
</html>