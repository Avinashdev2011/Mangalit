<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "FAQ - Premium Knowledge Hub";
$page_description_override = "Explore our premium FAQ hub. Your questions about Mangalit, answered with clarity.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title_override); ?></title>
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-red: #ef4444;
            --zinc-950: #050507;
            --zinc-900: #0c0c0e;
        }

        body {
            background-color: var(--zinc-950);
            color: #ececec;
            font-family: 'Outfit', sans-serif;
            overflow-x: hidden;
        }

        .mesh-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: 
                radial-gradient(circle at 0% 0%, rgba(239, 68, 68, 0.08) 0%, transparent 60%),
                radial-gradient(circle at 100% 100%, rgba(239, 68, 68, 0.05) 0%, transparent 60%),
                var(--zinc-950);
        }

        /* Expanded Horizontal Design */
        .page-container {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 4rem;
        }

        @media (max-width: 1024px) {
            .page-container {
                padding: 0 2rem;
            }
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 0 1.5rem;
            }
        }

        .hero-section {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 15vh;
            text-align: left;
        }

                .hero-title {
            font-size: clamp(2.25rem, 12vw, 8rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.05em;
            background: linear-gradient(to bottom right, #fff 40%, #52525b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        @media (max-width: 640px) {
            .hero-title {
                font-size: 3rem;
                line-height: 1.1;
                letter-spacing: -0.02em;
            }
        }

        /* Dynamic Staggered Grid */
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            align-items: start;
        }

        @media (max-width: 640px) {
            .faq-grid {
                grid-template-columns: 1fr;
            }
        }

                .premium-card {
            background: rgba(255, 255, 255, 0.015);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 32px;
            padding: 2.5rem;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        }

        @media (max-width: 640px) {
            .premium-card {
                padding: 1.5rem;
                border-radius: 20px;
            }
        }

        .premium-card:hover {
            border-color: rgba(239, 68, 68, 0.3);
            background: rgba(255, 255, 255, 0.03);
            transform: scale(1.02);
        }

        .accent-dot {
            width: 12px;
            height: 12px;
            background: var(--brand-red);
            border-radius: 50%;
            display: inline-block;
            margin-right: 1rem;
            box-shadow: 0 0 15px var(--brand-red);
        }

        .section-tag {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.3em;
            color: #71717a;
            margin-bottom: 1.5rem;
            display: block;
        }
    </style>
</head>
<body>
    <div class="mesh-bg"></div>
    <?php include 'navbar.php'; ?>
    
    <main class="pt-32 md:pt-48 pb-32">
        <div class="page-container">
            
            <!-- Dynamic Hero Header -->
            <header class="hero-section flex-col lg:flex-row gap-12">
                <div class="max-w-4xl">
                    <span class="section-tag">Information Base</span>
                    <h1 class="hero-title">Common <br><span class="text-red-500">Curiosities.</span></h1>
                </div>
                <div class="lg:max-w-md pt-8">
                    <p class="text-zinc-500 text-xl leading-relaxed">
                        Explaining the infrastructure, policies, and reading experience of the global Mangalit platform. Expertly indexed, community driven.
                    </p>
                    <div class="mt-8 flex gap-4">
                        <div class="h-1 w-24 bg-red-600 rounded-full"></div>
                        <div class="h-1 w-8 bg-zinc-800 rounded-full"></div>
                    </div>
                </div>
            </header>

            <!-- Expanded FAQ Layout -->
            <div class="faq-grid" x-data="{ active: null }">
                
                <!-- Category Support -->
                <div class="premium-card" @mouseenter="active = 1" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-user-plus text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 001</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">Account Creation</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        To register, simply select the profile icon. We require minimal telemetry to sync your library. Your data is encrypted and never sold.
                    </p>
                </div>

                <!-- Category Content -->
                <div class="premium-card" @mouseenter="active = 2" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-search-plus text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 002</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">Manga Requests</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        Missing a title? Utilize the official Discord portal. Our scrapers are updated weekly based on community demand and popularity metrics.
                    </p>
                </div>

                <!-- Category Legal -->
                <div class="premium-card" @mouseenter="active = 3" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-shield-alt text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 003</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">Copyright & DMCA</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        We prioritize intellectual property rights. Formal notices are processed within 48 hours via our dedicated removal agent.
                    </p>
                </div>

                <!-- Category Performance -->
                <div class="premium-card" @mouseenter="active = 4" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-bolt text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 004</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">System Latency</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        Our cloud infrastructure is optimized for image delivery. If you experience lag, please report via the reading portal's error icon.
                    </p>
                </div>

                <!-- Category Global -->
                <div class="premium-card" @mouseenter="active = 5" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-globe-asia text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 005</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">Localization</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        While our main interface is global, we index manga in multiple languages. Check the 'category' filter for region-specific releases.
                    </p>
                </div>

                <!-- Category Community -->
                <div class="premium-card" @mouseenter="active = 6" @mouseleave="active = null">
                    <div class="mb-6 flex items-center justify-between">
                        <i class="fas fa-users text-red-500 text-2xl"></i>
                        <span class="text-[10px] font-mono text-zinc-600">PROTOCOL: 006</span>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-4">Discord Integration</h3>
                    <p class="text-zinc-400 text-lg leading-relaxed">
                        Link your Discord account to receive real-time notifications when a bookmarked manga releases a new chapter update.
                    </p>
                </div>

            </div>

            <!-- Expanded CTA Section -->
            <footer class="mt-48 flex flex-col md:flex-row justify-between items-center bg-zinc-900/40 p-8 md:p-12 lg:p-20 rounded-[32px] md:rounded-[48px] border border-white/5 relative overflow-hidden">
                <div class="absolute inset-0 bg-red-600/5 blur-[100px] rounded-full"></div>
                <div class="relative z-10 max-w-xl text-center md:text-left">
                    <h3 class="text-4xl md:text-5xl font-extrabold mb-6 tracking-tight">Still hunting for <br><span class="text-red-500">Clarification?</span></h3>
                    <p class="text-zinc-500 text-lg">Our engineering and support team is on standby 24/7 in the Discord warroom.</p>
                </div>
                <div class="mt-12 md:mt-0 flex flex-col sm:flex-row gap-6 relative z-10">
                    <a href="/contact" class="px-12 py-5 bg-red-600 hover:bg-red-500 text-white font-bold rounded-2xl transition-all transform hover:scale-105 text-center">Open Support Ticket</a>
                    <a href="https://discord.gg/mangalit" class="px-12 py-5 bg-white/5 border border-white/10 hover:bg-white/10 text-white font-bold rounded-2xl transition-all text-center">Join the Discussion</a>
                </div>
            </footer>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>