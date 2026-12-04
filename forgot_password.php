<?php
define('SECURE_ACCESS', true);
require_once 'session_config.php';
require_once 'config.php';

$error = ''; $success = ''; $step = isset($_POST['step']) ? $_POST['step'] : 'request';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'request') {
        $email = trim($_POST['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($user = $res->fetch_assoc()) {
                $otp = sprintf("%06d", mt_rand(1, 999999));
                $expires = date('Y-m-d H:i:s', time() + 600);
                $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)");
                $stmt->bind_param("iss", $user['id'], $otp, $expires);
                $stmt->execute();
                
                $subject = "Your Mangalit Reset Code";
                $message = "Your verification code is: $otp. Valid for 10 minutes.";
                $headers = "From: no-reply@mangalit.org";
                mail($email, $subject, $message, $headers);
                
                $_SESSION['reset_email'] = $email;
                $step = 'verify';
                $success = "OTP sent to your email.";
            } else {
                $error = "Email not found.";
            }
        }
    } elseif ($step === 'verify') {
        $otp = trim($_POST['otp'] ?? '');
        $email = $_SESSION['reset_email'] ?? '';
        $stmt = $conn->prepare("SELECT pr.user_id FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE u.email = ? AND pr.token = ? AND pr.expires_at > NOW()");
        $stmt->bind_param("ss", $email, $otp);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $step = 'reset';
            $_SESSION['otp_verified'] = true;
        } else {
            $error = "Invalid or expired OTP.";
        }
    } elseif ($step === 'reset') {
        if (!isset($_SESSION['otp_verified'])) { header("Location: forgot_password.php"); exit; }
        $pass = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        if ($pass === $confirm && strlen($pass) >= 6) {
            $email = $_SESSION['reset_email'];
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hash, $email);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE pr FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE u.email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            unset($_SESSION['reset_email'], $_SESSION['otp_verified']);
            $success = "Password reset successfully. <a href='/login' class='underline'>Login</a>";
            $step = 'done';
        } else {
            $error = "Passwords must match and be at least 6 characters.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Mangalit</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { min-height: 100vh; background: #0f0f0f; color: #fff; font-family: sans-serif; display: flex; align-items: center; justify-content: center; }
        .card { background: #1a1a1a; p: 2rem; border-radius: 1rem; width: 100%; max-width: 400px; border: 1px solid #333; }
        input { width: 100%; padding: 0.75rem; background: #222; border: 1px solid #444; border-radius: 0.5rem; color: #fff; margin-bottom: 1rem; outline: none; }
        button { width: 100%; padding: 0.75rem; background: #e63946; color: #fff; border: none; border-radius: 0.5rem; font-weight: bold; cursor: pointer; transition: 0.2s; }
        button:hover { background: #f72585; }
    </style>
</head>
<body>
    <div class="card p-8">
        <h1 class="text-2xl font-bold mb-4 text-center">Reset Password</h1>
        <?php if ($error): ?><div class="bg-red-500/10 border border-red-500 text-red-500 p-3 rounded mb-4 text-sm"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="bg-green-500/10 border border-green-500 text-green-500 p-3 rounded mb-4 text-sm"><?= $success ?></div><?php endif; ?>
        
        <?php if ($step === 'request'): ?>
        <form method="POST">
            <input type="hidden" name="step" value="request">
            <input type="email" name="email" placeholder="Enter your email" required>
            <button type="submit">Send Code</button>
        </form>
        <?php elseif ($step === 'verify'): ?>
        <form method="POST">
            <input type="hidden" name="step" value="verify">
            <input type="text" name="otp" placeholder="6-digit code" required maxlength="6">
            <button type="submit">Verify Code</button>
        </form>
        <?php elseif ($step === 'reset'): ?>
        <form method="POST">
            <input type="hidden" name="step" value="reset">
            <input type="password" name="password" placeholder="New Password" required minlength="6">
            <input type="password" name="confirm" placeholder="Confirm Password" required minlength="6">
            <button type="submit">Update Password</button>
        </form>
        <?php endif; ?>
        <div class="mt-4 text-center text-sm"><a href="/login" class="text-gray-400 hover:text-white">Back to Login</a></div>
    </div>
</body>
</html>