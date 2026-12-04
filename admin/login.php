<?php
ob_start();
session_start();
require_once '../config.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? '');
    $password = $_POST["password"] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // Ensure is_admin column exists to prevent 500 error if DB is not updated
        $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) DEFAULT 0");
        // Ensure Admin user is promoted
        $conn->query("UPDATE users SET is_admin = 1 WHERE username = 'Admin'");

        $stmt = $conn->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ? OR email = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    if (isset($user['is_admin']) && $user['is_admin']) {
                        session_regenerate_id(true);
                        $_SESSION["user_id"] = $user['id'];
                        $_SESSION["username"] = $user['username'];
                        $_SESSION["is_admin"] = true;
                        header("Location: ./");
                        exit();
                    } else {
                        $error = "Access denied. Administrator privileges required.";
                    }
                } else {
                    $error = "Invalid credentials.";
                }
            } else {
                $error = "Invalid credentials.";
            }
            $stmt->close();
        } else {
            $error = "System configuration error. Please contact developer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Mangalit</title>
    <link rel="icon" href="../images/favicon.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #0c0c0e;
            color: #e4e4e7;
            font-family: 'Inter', sans-serif;
        }
        .glass-card {
            background: rgba(18, 18, 23, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .input-field {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        .input-field:focus {
            border-color: #ef4444;
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-md">
        <div class="glass-card p-8 rounded-3xl">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-red-500/10 mb-4">
                    <i class="fas fa-shield-halved text-red-500 text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold tracking-tight">Terminal Access</h1>
                <p class="text-zinc-500 text-sm mt-1">Authorized Personnel Only</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-500 px-4 py-3 rounded-xl mb-6 text-sm flex items-center gap-3">
                    <i class="fas fa-circle-exclamation"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-zinc-500 uppercase tracking-widest mb-2 ml-1">Identity</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-zinc-600">
                            <i class="fas fa-user text-sm"></i>
                        </span>
                        <input type="text" name="username" required 
                            class="input-field w-full pl-11 pr-4 py-3.5 rounded-xl outline-none text-zinc-200"
                            placeholder="Username or Email">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-500 uppercase tracking-widest mb-2 ml-1">Access Key</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-zinc-600">
                            <i class="fas fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" required 
                            class="input-field w-full pl-11 pr-4 py-3.5 rounded-xl outline-none text-zinc-200"
                            placeholder="Password">
                    </div>
                </div>

                <button type="submit" 
                    class="w-full py-4 bg-red-600 hover:bg-red-500 text-white font-bold rounded-xl transition-all shadow-lg shadow-red-600/20 mt-4 active:scale-95">
                    Initiate Authentication
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-white/5 text-center">
                <a href="../" class="text-zinc-500 hover:text-zinc-300 text-sm transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> Return to Site
                </a>
            </div>
        </div>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>
