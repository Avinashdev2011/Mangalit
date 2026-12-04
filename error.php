<?php 
ob_start();
require_once 'config.php';

// Define site name if not already defined in config
$site_name = isset($site_name) ? $site_name : 'MANGALIT';

$error_code = isset($_GET['code']) ? (int)$_GET['code'] : 404;
$error_messages = [
    400 => 'Bad Request',
    401 => 'Unauthorized',
    403 => 'Forbidden Access',
    404 => 'Page Not Found',
    405 => 'Method Not Allowed',
    500 => 'Internal Server Error',
    502 => 'Bad Gateway',
    503 => 'Service Unavailable',
    504 => 'Gateway Timeout'
];
$error_message = $error_messages[$error_code] ?? 'Unknown Error';
http_response_code($error_code);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?= $error_code ?> | <?= $site_name ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Outfit', sans-serif; }
        body { background-color: #050505; color: #fff; overflow: hidden; }
        .glass { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 3rem; }
        .error-text { background: linear-gradient(135deg, #fff 0%, #666 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 800; }
        .glow { position: absolute; width: 500px; height: 500px; background: radial-gradient(circle, rgba(239, 68, 68, 0.08) 0%, transparent 70%); border-radius: 50%; z-index: -1; pointer-events: none; }
        .btn-premium { background: #fff; color: #000; transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1); }
        .btn-premium:hover { transform: translateY(-5px) scale(1.02); box-shadow: 0 15px 30px rgba(255, 255, 255, 0.1); background: #eee; }
        .btn-outline { border: 1px solid rgba(255, 255, 255, 0.1); transition: all 0.4s; }
        .btn-outline:hover { background: rgba(255, 255, 255, 0.05); border-color: rgba(255, 255, 255, 0.2); }
        @keyframes float { 0%, 100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-20px) rotate(2deg); } }
        .floating { animation: float 8s ease-in-out infinite; }
        .shimmer { background: linear-gradient(90deg, transparent, rgba(255,255,255,0.05), transparent); background-size: 200% 100%; animation: shimmer 3s infinite; }
        @keyframes shimmer { 100% { background-position: -200% 0; } }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden">
    <!-- Ambient Background Elements -->
    <div class="glow -top-48 -left-48"></div>
    <div class="glow -bottom-48 -right-48"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full opacity-30 pointer-events-none" style="background-image: radial-gradient(rgba(255,255,255,0.05) 1px, transparent 1px); background-size: 40px 40px;"></div>

    <div class="max-w-2xl w-full mx-6 relative z-10 text-center">
        <div class="glass p-10 md:p-16 relative overflow-hidden shadow-2xl">
            <div class="shimmer absolute inset-0 pointer-events-none"></div>
            
            <div class="floating inline-block mb-8">
                <div class="w-20 h-20 rounded-3xl bg-red-600/10 border border-red-600/20 flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-exclamation-triangle text-red-500 text-3xl"></i>
                </div>
                <div class="text-sm font-black uppercase tracking-[0.5em] text-red-500/80 mb-2">System Alert</div>
            </div>

            <h1 class="text-8xl md:text-9xl error-text leading-none mb-6 tracking-tighter italic"><?= $error_code ?></h1>
            <p class="text-2xl md:text-3xl font-bold text-white mb-4 uppercase italic tracking-tight"><?= $error_message ?></p>
            <p class="text-gray-500 mb-12 max-w-sm mx-auto font-medium leading-relaxed">The coordinates lead to a void in the neural grid. Transmission lost.</p>
            
            <div class="flex flex-col sm:flex-row gap-5 justify-center">
                <a href="javascript:history.back()" class="btn-outline px-10 py-4 text-white font-bold rounded-2xl flex items-center justify-center gap-3 group">
                    <i class="fas fa-chevron-left text-xs group-hover:-translate-x-1 transition-transform"></i> Previous Node
                </a>
                <a href="/" class="btn-premium px-10 py-4 font-bold rounded-2xl flex items-center justify-center gap-3">
                    <i class="fas fa-house-chimney text-sm"></i> Base Terminal
                </a>
            </div>
        </div>
        
        <div class="mt-12 flex items-center justify-center gap-8">
            <p class="text-[10px] font-black uppercase tracking-[0.3em] text-gray-700">&copy; <?= date('Y') ?> <?= $site_name ?></p>
            <div class="h-px w-12 bg-gray-800"></div>
            <p class="text-[10px] font-black uppercase tracking-[0.3em] text-gray-700">Sector: Dark-Grid-Alpha</p>
        </div>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>