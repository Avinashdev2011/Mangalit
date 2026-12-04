<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

require_once __DIR__ . '/error_access_denied.php';

function setSecurityHeaders() {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('X-Content-Type-Options: nosniff');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://unpkg.com https://cdnjs.cloudflare.com https://kit.fontawesome.com https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com https://fonts.googleapis.com; img-src 'self' data: https:; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; connect-src 'self' https://discord.com https://accounts.google.com https://www.google-analytics.com; frame-ancestors 'self';");
    header('Referrer-Policy: no-referrer-when-downgrade');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
    header('Cross-Origin-Resource-Policy: cross-origin');
}

function sanitizeInput($data) {
    if (is_array($data)) return array_map('sanitizeInput', $data);
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

function globalRequestFilter() {
    $blocked_patterns = [
        '/<script/i', '/javascript:/i', '/onload/i',
        '/(union|select|insert|update|delete|drop|truncate|alter|create|rename|describe)\s+/i',
        '/\/\*|\*\/|--|#/', '/\.\.\//', '/%2e%2e%2f/i',
        '/(sleep|benchmark|count|database|version|schema|column|table|information_schema|perf_schema|sys|pg_sleep)\s*\(/i',
        '/(exec|system|shell_exec|passthru|proc_open|popen|curl_exec|curl_multi_exec|parse_ini_file|show_source)\s*\(/i'
    ];
    foreach ([$_GET, $_POST] as $arr) {
        foreach ($arr as $key => $val) {
            if (is_array($val)) continue;
            foreach ($blocked_patterns as $pattern) {
                if (preg_match($pattern, (string)$val)) {
                    error_log("Security Alert: Malicious pattern " . $pattern . " found in " . $key);
                    showAccessDenied("Security Alert: Unauthorized activity or malicious pattern detected. Your request has been blocked.");
                }
            }
        }
    }
}

function blockBadBots() {
    $bad_bots = [
        'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'Rogerebot', 'exaboutbot', 
        'compotiero', 'asynchttp', 'Baiduspider', 'YandexBot', 'Sogou', 'Exabot',
        'libwww', 'LWP::Simple', 'pycurl', 'PHP/', 'libwww-perl', 'curl', 'wget',
        'Scrapy', 'FeedDemon', 'JikeSpider', 'Indy Library', 'Alexa Toolbar'
    ];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    foreach ($bad_bots as $bot) {
        if (stripos($user_agent, $bot) !== false) {
            showAccessDenied("Automated data harvesting or unauthorized bot activity detected.", "bot");
        }
    }
}

function neutralizeInfrastructureAttacks() {
    $allowed_hosts = ['mangalit.org', 'www.mangalit.org', 'manga.mangalit.org', 'localhost'];
    $current_host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    if ($current_host !== 'localhost' && !empty($current_host)) {
        $clean_host = explode(':', $current_host)[0];
        if (!in_array($clean_host, $allowed_hosts)) {
            showAccessDenied("Unauthorized domain proxy or mirror detected. Please use the official site.");
        }
    }
    $proxy_headers = [
        'HTTP_VIA', 'HTTP_FORWARDED', 'VIA', 'FORWARDED', 'CLIENT_IP', 
        'HTTP_PROXY_CONNECTION', 'HTTP_X_PROXY_ID', 'HTTP_X_SP_CLIENT_IP',
        'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'X_REAL_IP', 'HTTP_X_FORWARDED', 'X_FORWARDED',
        'HTTP_X_BLUECOAT_VIA', 'HTTP_X_SQUID_ID', 'HTTP_X_GATEWAY', 'HTTP_X_NETWORK_INFO',
        'HTTP_X_PROXY_USER', 'HTTP_X_FORWARDED_FOR_IP'
    ];
    
    if (isset($_GET['adb_test']) && isset($_SESSION)) unset($_SESSION['__adb_vpn_status']);

    foreach ($proxy_headers as $header) {
        if (!empty($_SERVER[$header])) {
            if ($header === 'HTTP_X_FORWARDED_FOR' && !empty($_SERVER['HTTP_CF_RAY'])) continue;
            showAccessDenied("Secure infrastructure required. Please disable any active VPN or Proxy tools to access this content.");
        }
    }
}

function refererGuard() {
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if (!empty($referer)) {
        $referer_host = parse_url($referer, PHP_URL_HOST);
        $allowed_hosts = ['mangalit.org', 'www.mangalit.org', 'manga.mangalit.org', 'localhost'];
        if ($referer_host && !in_array($referer_host, $allowed_hosts)) {
            showAccessDenied("Security Alert: Unauthorized referer or hotlinking attempt blocked.");
        }
    }
}

$sec_config = ['vpn_adblock_lock' => 0];
$ads_file_path = __DIR__ . '/data/ads.json';
if (file_exists($ads_file_path)) {
    $temp_ads = json_decode(file_get_contents($ads_file_path), true);
    if (isset($temp_ads['vpn_adblock_lock'])) $sec_config['vpn_adblock_lock'] = (int)$temp_ads['vpn_adblock_lock'];
}

setSecurityHeaders();
blockBadBots();
if ($sec_config['vpn_adblock_lock'] === 1) {
    neutralizeInfrastructureAttacks();
    refererGuard();
}
globalRequestFilter();
?>