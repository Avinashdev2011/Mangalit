<?php
define('SECURE_ACCESS', true);
require_once 'session_config.php';
// Unset all session variables
$_SESSION = array();
// If session uses cookies, clear the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
// Destroy the session
session_destroy();
// Optionally clear other app cookies (e.g., rememberMe)
setcookie('rememberMe', '', time() - 3600, '/');
header("Location: index.php");
exit();
?>
