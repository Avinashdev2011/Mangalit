<?php
if (!headers_sent() && session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 2592000);
    ini_set('session.cookie_lifetime', 2592000);
}

if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        session_set_cookie_params([
            'lifetime' => 2592000,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

if (file_exists(__DIR__ . '/security_config.php')) {
    if (!defined('SECURE_ACCESS')) define('SECURE_ACCESS', true);
    require_once __DIR__ . '/security_config.php';
}

$allowed = false;
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') $allowed = true;
if (defined('SECURE_ACCESS')) $allowed = true;

if (!$allowed) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

if (!isset($_SESSION['last_reg']) || time() - $_SESSION['last_reg'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_reg'] = time();
}

?>