<?php
/**
 * Beautiful Access Denied Page for security violations
 */
function showAccessDenied($message, $type = 'security') {
    $config = function_exists('get_ad_config') ? get_ad_config() : ['adb_allow_dismiss' => 1];
    $allow_dismiss = intval($config['adb_allow_dismiss'] ?? 1) === 1;
    
    header('HTTP/1.1 403 Forbidden');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Restricted | Mangalit</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
        <style>
            body { background: #020617; color: #f8fafc; font-family: ui-sans-serif, system-ui, sans-serif; overflow: hidden; }
            .grid-bg { 
                background-image: linear-gradient(rgba(239, 68, 68, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(239, 68, 68, 0.05) 1px, transparent 1px);
                background-size: 30px 30px;
            }
            .glass { background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(20px); border: 1px solid rgba(239, 68, 68, 0.2); }
            .glow-red { box-shadow: 0 0 50px rgba(239, 68, 68, 0.1); }
            .scanline { position: fixed; top: 0; left: 0; width: 100%; height: 2px; background: rgba(239, 68, 68, 0.1); animation: scan 3s linear infinite; pointer-events: none; z-index: 100; }
            @keyframes scan { from { top: -10px; } to { top: 100vh; } }
        </style>
    </head>
    <body class="min-h-screen flex items-center justify-center p-4 grid-bg">
        <div class="scanline"></div>
        <div class="max-w-md w-full glass p-10 rounded-[2.5rem] text-center glow-red relative">
            <?php if ($allow_dismiss): ?>
            <!-- Close Button (Absolute Top-Right) -->
            <button onclick="window.location.href='/?adb_test='+Date.now()" style="position:absolute;top:1.5rem;right:1.5rem;background:rgba(255,255,255,0.05);color:#71717a;border:1px solid rgba(255,255,255,0.1);width:36px;height:36px;border-radius:0.75rem;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.2s;z-index:100;" onmouseover="this.style.background='rgba(239,68,68,0.1)';this.style.color='#ef4444';this.style.borderColor='rgba(239,68,68,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#71717a';this.style.borderColor='rgba(255,255,255,0.1)'">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <?php endif; ?>

            <div class="mb-8 inline-flex p-5 rounded-full bg-red-500/10 border border-red-500/20 text-red-500">
                <i class="fas fa-microchip text-4xl"></i>
            </div>
            
            <h1 class="text-3xl font-black mb-3 tracking-tighter uppercase italic text-red-500">Access Restricted</h1>
            <p class="text-slate-400 mb-8 leading-relaxed font-medium">
                We've detected an <span class="text-white">AdBlocker</span> or <span class="text-white">VPN/Proxy</span> active in your neural link. To maintain the grid's stability and support the creators, please disable these tools and refresh the transmission.
            </p>

            <div class="space-y-3">
                <button onclick="window.location.reload()" class="w-full py-4 px-6 bg-red-600 hover:bg-red-500 active:scale-[0.98] transition-all rounded-2xl font-black uppercase tracking-widest text-sm text-white shadow-xl shadow-red-900/40">
                    Refresh Uplink
                </button>
                
                <?php if ($allow_dismiss): ?>
                <button onclick="window.location.href='/?adb_test='+Date.now()" class="w-full py-4 px-6 bg-slate-800/50 hover:bg-slate-700/80 border border-slate-600 rounded-2xl font-bold uppercase tracking-widest text-[11px] text-white transition-all shadow-lg">
                    Bypass Interlock (Continue)
                </button>
                <?php endif; ?>
            </div>
            
            <p class="mt-10 text-[10px] text-slate-600 uppercase tracking-[0.4em] font-bold">Aegis Neural Infrastructure</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
