<?php
header("HTTP/1.1 503 Service Temporarily Unavailable");
header("Status: 503 Service Temporarily Unavailable");
header("Retry-After: 3600");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Under Maintenance - Mangalit</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #0a0a0a; color: #ffffff; font-family: 'Plus Jakarta Sans', sans-serif; overflow: hidden; }
        .neural-grid { background-image: radial-gradient(circle at 1px 1px, rgba(239, 68, 68, 0.05) 1px, transparent 0); background-size: 40px 40px; }
        .glow { box-shadow: 0 0 50px rgba(239, 68, 68, 0.2); }
    </style>
</head>
<body class="neural-grid min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full text-center">
        <div class="mb-10 relative inline-block">
            <div class="w-32 h-32 bg-red-600/10 rounded-[2.5rem] flex items-center justify-center border border-red-600/20 glow">
                <i class="fas fa-microchip text-red-500 text-5xl animate-pulse"></i>
            </div>
            <div class="absolute -bottom-2 -right-2 w-10 h-10 bg-black border border-red-600/30 rounded-xl flex items-center justify-center">
                <i class="fas fa-wrench text-red-500 text-xs"></i>
            </div>
        </div>
        
        <h1 class="text-4xl font-black tracking-tighter uppercase italic mb-4">Neural_Drift_Active</h1>
        <p class="text-[10px] font-black uppercase tracking-[0.4em] text-red-500 mb-8">System synchronization in progress</p>
        
        <div class="p-8 bg-white/[0.02] border border-white/[0.05] rounded-3xl mb-10">
            <p class="text-zinc-400 text-sm leading-relaxed">
                The library is currently undergoing a structural synchronization. Data streams are being optimized for a better reading experience. We'll be back online shortly.
            </p>
        </div>
        
        <div class="flex items-center justify-center gap-6 opacity-30">
            <div class="w-2 h-2 rounded-full bg-red-600 animate-bounce" style="animation-delay: 0.1s"></div>
            <div class="w-2 h-2 rounded-full bg-red-600 animate-bounce" style="animation-delay: 0.2s"></div>
            <div class="w-2 h-2 rounded-full bg-red-600 animate-bounce" style="animation-delay: 0.3s"></div>
        </div>
    </div>
</body>
</html>
