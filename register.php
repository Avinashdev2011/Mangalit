<?php
ob_start();
require_once 'session_config.php';
include("config.php");

function createSlug($username, $conn) {
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9-]/', '-', $username), '-'));
    $st = $conn->prepare("SELECT id FROM users WHERE slug = ?");
    $st->bind_param("s", $slug);
    $st->execute();
    if ($st->get_result()->num_rows > 0) {
        $c = 1;
        while (true) {
            $ns = $slug . '-' . $c;
            $st->bind_param("s", $ns);
            $st->execute();
            if ($st->get_result()->num_rows == 0) { $slug = $ns; break; }
            $c++;
        }
    }
    $st->close();
    return $slug;
}

$error = $_GET['error'] ?? '';
$disposable = ['mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'yopmail.com'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_SESSION['reg_attempts']) && $_SESSION['reg_attempts'] > 3 && time() - $_SESSION['last_reg'] < 600) {
        $errors[] = "Too many attempts. Wait 10 mins.";
    } else {
        $username = trim($_POST["username"] ?? '');
        $email = trim($_POST["email"] ?? '');
        $password = $_POST["password"] ?? '';
        $confirm = $_POST["password_confirm"] ?? '';
        $errors = [];
        if (empty($username) || empty($email) || empty($password)) $errors[] = "All fields required.";
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email.";
        elseif ($password !== $confirm) $errors[] = "Passwords mismatch.";
        elseif (strlen($password) < 8) $errors[] = "Password too weak.";
        else {
            $dom = strtolower(substr(strrchr($email, "@"), 1));
            if (in_array($dom, $disposable)) $errors[] = "Disposable email blocked.";
            else {
                $st = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
                $st->bind_param("ss", $email, $username);
                $st->execute();
                if ($st->get_result()->num_rows > 0) $errors[] = "Account already exists.";
                else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $slug = createSlug($username, $conn);
                    $ins = $conn->prepare("INSERT INTO users (username, slug, email, password, auth_provider) VALUES (?, ?, ?, ?, 'local')");
                    $ins->bind_param("ssss", $username, $slug, $email, $hash);
                    if ($ins->execute()) {
                        session_regenerate_id(true);
                        $_SESSION["user_id"] = $ins->insert_id;
                        $_SESSION["username"] = $username;
                        header("Location: dashboard");
                        exit;
                    }
                }
                $st->close();
            }
        }
        $_SESSION['reg_attempts'] = ($_SESSION['reg_attempts'] ?? 0) + 1;
        $_SESSION['last_reg'] = time();
    }
    if (!empty($errors)) {
        header("Location: register?error=" . urlencode(implode(" ", $errors)));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account - Mangalit</title>
    <meta name="description" content="Join Mangalit to start your manga reading journey, track your progress, and build your own library.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="images/favicon.png" type="image/png">
    <link rel="canonical" href="https://mangalit.org/register" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --background-primary: #070707;
            --background-card: rgba(23, 22, 28, 0.6);
            --text-primary: #F4F4F5;
            --text-secondary: #A0A0B0;
            --primary-color: #E63946;
            --accent-color: #F72585;
            --border-color: rgba(255, 255, 255, 0.08);
            --shadow-premium: 0 20px 50px rgba(0, 0, 0, 0.5), inset 0 1px 1px rgba(255, 255, 255, 0.05);
        }

        body {
            min-height: 100vh;
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            background-color: var(--background-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 1.5rem;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg width='1000' height='1000' xmlns='http://www.w3.org/2000/svg'%3E%3Cdefs%3E%3CradialGradient id='grad1' cx='0%25' cy='0%25' r='50%25'%3E%3Cstop offset='0%25' style='stop-color:%23E63946;stop-opacity:0.2' /%3E%3Cstop offset='100%25' style='stop-color:%23000;stop-opacity:0' /%3E%3C/radialGradient%3E%3CradialGradient id='grad2' cx='100%25' cy='100%25' r='60%25'%3E%3Cstop offset='0%25' style='stop-color:%23F72585;stop-opacity:0.15' /%3E%3Cstop offset='100%25' style='stop-color:%23000;stop-opacity:0' /%3E%3C/radialGradient%3E%3C/defs%3E%3Crect width='1000' height='1000' fill='%23070707' /%3E%3Crect width='1000' height='1000' fill='url(%23grad1)' /%3E%3Crect width='1000' height='1000' fill='url(%23grad2)' /%3E%3C/svg%3E");
            background-size: cover;
            background-position: center;
            opacity: 0.15;
            z-index: -1;
        }

        .glass-card {
            background: var(--background-card);
            border-radius: 2.5rem;
            box-shadow: var(--shadow-premium);
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            border: 1px solid var(--border-color);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            position: relative;
            z-index: 10;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(230, 57, 70, 0.03), transparent);
            transition: 0.8s;
            pointer-events: none;
        }

        .glass-card:hover::before {
            left: 100%;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); filter: blur(10px); }
            to { opacity: 1; transform: translateY(0); filter: blur(0); }
        }

        .form-container {
            padding: 3rem 2.5rem;
        }

        .animate-stagger > * {
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .animate-stagger > *:nth-child(1) { animation-delay: 0.1s; }
        .animate-stagger > *:nth-child(2) { animation-delay: 0.2s; }
        .animate-stagger > *:nth-child(3) { animation-delay: 0.3s; }
        .animate-stagger > *:not(form) { animation-delay: 0.4s; }
        
        form.animate-stagger > *:nth-child(1) { animation-delay: 0.3s; }
        form.animate-stagger > *:nth-child(2) { animation-delay: 0.4s; }
        form.animate-stagger > *:nth-child(3) { animation-delay: 0.5s; }
        form.animate-stagger > *:nth-child(4) { animation-delay: 0.6s; }
        form.animate-stagger > *:nth-child(5) { animation-delay: 0.7s; }
        form.animate-stagger > *:nth-child(6) { animation-delay: 0.8s; }
        
        .input-group { position: relative; margin-bottom: 1.25rem; }
        
        .input-icon {
            position: absolute; 
            left: 1.25rem; 
            top: 50%;
            transform: translateY(-50%); 
            color: var(--text-secondary);
            font-size: 0.9rem; 
            pointer-events: none;
            transition: all 0.3s;
        }
        
        .password-toggle-icon {
            position: absolute; right: 1.25rem; top: 50%;
            transform: translateY(-50%); color: var(--text-secondary);
            cursor: pointer; transition: all 0.2s;
            font-size: 0.9rem;
        }
        .password-toggle-icon:hover { color: var(--text-primary); transform: translateY(-50%) scale(1.1); }

        .input-field {
            width: 100%;
            padding: 1rem 1.25rem 1rem 3.25rem;
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid var(--border-color);
            border-radius: 1.25rem;
            color: var(--text-primary);
            font-size: 0.95rem;
            outline: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .input-field:focus {
            border-color: var(--primary-color);
            background: rgba(0, 0, 0, 0.6);
            box-shadow: 0 0 0 4px rgba(230, 57, 70, 0.15);
            transform: scale(1.01);
        }
        .input-field:focus + .input-icon {
            color: var(--primary-color);
            transform: translateY(-50%) scale(1.1);
        }

        .auth-btn {
            width: 100%; 
            padding: 1.15rem; 
            border-radius: 1.25rem;
            font-weight: 800; 
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            background: linear-gradient(135deg, var(--primary-color), #f72585); 
            color: #fff; 
            border: none;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(230, 57, 70, 0.3);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            margin-top: 1rem;
            position: relative;
            overflow: hidden;
        }

        .auth-btn::after {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: translateX(-100%);
            transition: 0.6s;
        }

        .auth-btn:hover::after {
            transform: translateX(100%);
        }

        .auth-btn:hover { 
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 20px 40px rgba(230, 57, 70, 0.4);
            filter: brightness(1.1);
        }
        
        .divider {
            display: flex; align-items: center; text-align: center;
            color: var(--text-secondary); margin: 1.5rem 0; font-size: 0.75rem;
            text-transform: uppercase; letter-spacing: 0.2rem;
        }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid var(--border-color); }
        .divider:not(:empty)::before { margin-right: 1.5rem; }
        .divider:not(:empty)::after { margin-left: 1.5rem; }
        
        .error-message {
            display: flex; align-items: center; gap: 0.75rem;
            color: #f87171;
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 1rem;
            padding: 0.8rem 1rem; margin-bottom: 1.5rem;
            font-size: 0.85rem; font-weight: 500;
        }
    </style>
</head>
<body class="flex items-center justify-center">
    <div class="glass-card overflow-hidden">
        <div class="form-container animate-stagger">
            <div class="flex flex-col items-center mb-8">
                <a href="/" class="hover:scale-105 transition-transform duration-300">
                    <img src="images/logo.png" alt="Mangalit Logo" class="w-16 h-16 rounded-2xl mb-3 shadow-lg border border-white/10">
                </a>
                <h1 class="text-3xl font-black mb-1 tracking-tight">Join Mangalit</h1>
                <p class="text-[0.9rem] text-gray-400 font-medium opacity-80">Create your account to start reading.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register" autocomplete="off" class="animate-stagger">
                <div class="mb-5 input-group">
                    <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="input-field" placeholder="Username" required autocomplete="username">
                </div>
                <div class="mb-5 input-group">
                    <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" name="email" class="input-field" placeholder="Email Address" required autocomplete="email">
                </div>
                <div class="mb-5 input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input id="password" type="password" name="password" class="input-field" placeholder="Password" required autocomplete="new-password">
                    <i class="fas fa-eye password-toggle-icon" id="togglePassword" aria-label="Toggle password visibility"></i>
                </div>
                <div class="mb-6 input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input id="password_confirm" type="password" name="password_confirm" class="input-field" placeholder="Confirm Password" required autocomplete="new-password">
                </div>
                <button type="submit" class="auth-btn">Create Account</button>
            </form>

            <div class="divider">or continue with</div>

            <div class="grid grid-cols-2 gap-4 mb-6">
                 <a href="auth_handler.php?action=login&provider=google" class="w-full flex items-center justify-center gap-2 py-3 bg-white text-gray-800 rounded-2xl font-bold hover:bg-gray-200 transition-all hover:-translate-y-1 shadow-lg">
                    <i class="fab fa-google text-red-500"></i> Google
                </a>
                <a href="auth_handler.php?action=login&provider=discord" class="w-full flex items-center justify-center gap-2 py-3 bg-[#5865F2] text-white rounded-2xl font-bold hover:bg-[#404eed] transition-all hover:-translate-y-1 shadow-lg">
                    <i class="fab fa-discord"></i> Discord
                </a>
            </div>

            <div class="text-center text-sm text-gray-400 font-medium">
                Already part of the community? <a href="/login" class="font-bold text-blue-400 hover:underline ml-1">Log in here</a>
            </div>
            <!--ads-->
            <div id="registerAd" class="mt-8 flex justify-center">
                <?php require_once 'ad_helper.php'; echo render_ad('Banner_300x250'); ?>
            </div>
            <!--ads-->
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('password_confirm');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                if (confirmInput) confirmInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
    });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>