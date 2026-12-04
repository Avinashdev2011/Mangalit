<?php
define('SECURE_ACCESS', true);
require_once 'session_config.php';
require_once 'config.php';

$action = $_GET['action'] ?? '';
$provider = $_GET['provider'] ?? '';

if ($action === 'login') {
    if ($provider === 'google') {
        $params = [
            'client_id' => GOOGLE_CLIENT_ID,
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'prompt' => 'consent'
        ];
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
        exit;
    } elseif ($provider === 'discord') {
        $params = [
            'client_id' => DISCORD_CLIENT_ID,
            'redirect_uri' => DISCORD_REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'identify email'
        ];
        header('Location: https://discord.com/api/oauth2/authorize?' . http_build_query($params));
        exit;
    }
} elseif ($action === 'callback') {
    $code = $_GET['code'] ?? '';
    if (!$code) {
        header('Location: /login?error=auth_failed');
        exit;
    }

    if ($provider === 'google') {
        $token_url = 'https://oauth2.googleapis.com/token';
        $data = [
            'code' => $code,
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'grant_type' => 'authorization_code'
        ];
        $ch = curl_init($token_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-type: application/x-www-form-urlencoded"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);
        if (!$result) { header('Location: /login?error=google'); exit; }
        $token_response = json_decode($result, true);
        if (!isset($token_response['id_token'])) {
            error_log('Google OAuth Error: ' . $result);
            header('Location: /login?error=' . urlencode('Google authentication failed.'));
            exit;
        }
        $jwt_parts = explode('.', $token_response['id_token']);
        $payload = json_decode(base64_decode(strtr($jwt_parts[1], '-_', '+/')), true);
        
        handleUserAuth($payload['sub'], $payload['email'], $payload['name'] ?? explode('@', $payload['email'])[0], 'google', $conn);
    } elseif ($provider === 'discord') {
        $tokenURL = 'https://discord.com/api/oauth2/token';
        $data = [
            'client_id' => DISCORD_CLIENT_ID,
            'client_secret' => DISCORD_CLIENT_SECRET,
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => DISCORD_REDIRECT_URI,
            'scope' => 'identify email'
        ];
        $ch = curl_init($tokenURL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $tokenData = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (!isset($tokenData['access_token'])) { header('Location: /login?error=discord'); exit; }
        
        $ch = curl_init('https://discord.com/api/users/@me');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenData['access_token']]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $userData = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        $avatar = $userData['avatar'] ?? null;
        $profilePic = $avatar ? "https://cdn.discordapp.com/avatars/{$userData['id']}/{$avatar}.png" : null;
        handleUserAuth($userData['id'], $userData['email'], $userData['username'], 'discord', $conn, $profilePic);
    }
}

function handleUserAuth($socialId, $email, $username, $provider, $conn, $profilePic = null) {
    $idField = ($provider === 'google') ? 'google_id' : 'discord_id';
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE $idField = ?");
    $stmt->bind_param("s", $socialId);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($user = $res->fetch_assoc()) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: /dashboard');
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($user = $stmt->get_result()->fetch_assoc()) {
        $update = $conn->prepare("UPDATE users SET $idField = ?, auth_provider = ? WHERE id = ?");
        $update->bind_param("ssi", $socialId, $provider, $user['id']);
        $update->execute();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: /dashboard');
        exit;
    }

    $base = $username; $try = 0;
    while ($try < 10) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows == 0) break;
        $username = $base . rand(1000, 9999); $try++;
    }
    
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]/', '-', $username), '-'));
    $stmt = $conn->prepare("INSERT INTO users (username, slug, email, $idField, auth_provider, profile_picture) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $username, $slug, $email, $socialId, $provider, $profilePic);
    $stmt->execute();
    $_SESSION['user_id'] = $stmt->insert_id;
    $_SESSION['username'] = $username;
    header('Location: /dashboard');
    exit;
}
