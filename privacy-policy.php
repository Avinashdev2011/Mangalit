<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "Privacy Protocol - Mangalit Ethics";
$page_description_override = "Formal disclosure of Mangalit's data protection, encryption, and privacy protocols. Your reading freedom, secured.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title_override); ?></title>
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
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
            line-height: 1.8;
        }

        .mesh-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: 
                radial-gradient(circle at 100% 100%, rgba(239, 68, 68, 0.08) 0%, transparent 60%),
                radial-gradient(circle at 0% 0%, rgba(239, 68, 68, 0.05) 0%, transparent 60%),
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

                .hero-title {
            font-size: clamp(2.25rem, 12vw, 8.5rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.05em;
            background: linear-gradient(to bottom right, #fff 30%, #52525b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        @media (max-width: 640px) {
            .hero-title {
                font-size: 3rem;
                line-height: 1.1;
                letter-spacing: -0.03em;
            }
        }

                .premium-card {
            background: rgba(255, 255, 255, 0.015);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 40px;
            padding: 3.5rem;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
        }

        @media (max-width: 640px) {
            .premium-card {
                padding: 1.5rem;
                border-radius: 24px;
            }
        }

        .section-header {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 800;
            margin-bottom: 2.5rem;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            letter-spacing: -0.04em;
        }

        .section-header::before {
            content: '';
            width: 8px;
            height: 3.5rem;
            background: var(--brand-red);
            border-radius: 4px;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.4);
        }

        .data-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 32px;
            padding: 3rem;
            margin-bottom: 4rem;
            transition: all 0.3s ease;
        }

        @media (max-width: 640px) {
            .data-box {
                padding: 1.5rem;
                margin-bottom: 2rem;
            }
        }

        .data-box:hover {
            background: rgba(239, 68, 68, 0.03);
            border-color: rgba(239, 68, 68, 0.2);
            transform: scale(1.02);
        }

        .policy-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 4rem;
        }

        @media (max-width: 1024px) {
            .policy-grid {
                grid-template-columns: 1fr;
            }
        }

        .section-tag {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4em;
            color: #ef4444;
            margin-bottom: 2rem;
            display: block;
        }
    </style>
</head>
<body>
    <div class="mesh-bg"></div>
    <?php include 'navbar.php'; ?>
    
    <main class="pt-32 md:pt-48 pb-32">
        <div class="page-container">
            
            <!-- Dynamic Left-Aligned Header -->
            <header class="mb-32">
                <span class="section-tag">Privacy Protocol [v2.0]</span>
                <h1 class="hero-title mb-12">User <br><span class="text-red-500">Autonomy.</span></h1>
                <div class="max-w-3xl">
                    <p class="text-zinc-500 text-2xl md:text-3xl font-light leading-snug">
                        Formalizing the data lifecycle on the Mangalit platform. Transparent, secured, and reader-centric by architecture.
                    </p>
                </div>
            </header>

            <!-- Expanded Policy Layout -->
            <div class="policy-grid mb-32">
                
                <!-- Primary Sections -->
                <div class="premium-card relative overflow-hidden h-fit">
                    <div class="absolute inset-0 bg-red-600/5 blur-[120px] rounded-full translate-x-1/2 -translate-y-1/2"></div>
                    <div class="relative z-10">
                        
                        <section class="mb-24">
                            <h2 class="section-header">Information Capture</h2>
                            <p class="text-zinc-400 text-xl leading-relaxed mb-12">
                                Our data collection is strictly limited to information necessary for platform functionality. Every byte of captured information is processed with minimal telemetry ethos.
                            </p>
                            <div class="data-box group">
                                <h3 class="text-2xl font-black text-white mb-4 uppercase tracking-tight flex items-center gap-4">
                                    <i class="fas fa-fingerprint text-red-500"></i> Account Data
                                </h3>
                                <p class="text-zinc-500 text-lg leading-relaxed mb-8">
                                    Used solely for authentication and encrypted session management. We require an email to facilitate account recovery.
                                </p>
                            </div>
                            <div class="data-box group">
                                <h3 class="text-2xl font-black text-white mb-4 uppercase tracking-tight flex items-center gap-4">
                                    <i class="fas fa-history text-red-500"></i> Reading History
                                </h3>
                                <p class="text-zinc-500 text-lg leading-relaxed mb-8">
                                    Aggregated anonymously to improve our recommendation engine and locally synced for your page progress.
                                </p>
                            </div>
                        </section>

                        <section class="mb-24">
                            <h2 class="section-header">Data Application</h2>
                            <p class="text-zinc-400 text-xl leading-relaxed mb-8">
                                Your information is utilized purely to optimize the Mangalit experience. We maintain a zero-sale policy for identifiable user metrics.
                            </p>
                            <ul class="space-y-6 text-zinc-500 text-lg">
                                <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>Automated state synchronization across authorized devices.</span></li>
                                <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>Infrastructure performance and stability monitoring.</span></li>
                                <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>Anti-abuse and system integrity oversight.</span></li>
                            </ul>
                        </section>

                    </div>
                </div>

                <!-- Secondary Control Sidebar -->
                <div class="space-y-8 h-full flex flex-col">
                    <div class="premium-card flex-grow shadow-2xl relative group overflow-hidden">
                        <div class="absolute inset-0 bg-red-600/5 transition-opacity opacity-0 group-hover:opacity-100"></div>
                        <div class="relative z-10 text-center">
                            <i class="fas fa-user-shield text-red-500 text-5xl mb-12 animate-pulse"></i>
                            <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight">Full Governance</h3>
                            <p class="text-zinc-500 text-lg leading-relaxed mb-12">
                                You hold the absolute right to view, modify, or permanently delete your reading data from our systems autonomously.
                            </p>
                        </div>
                    </div>

                    <div class="premium-card flex-grow group">
                        <i class="fas fa-envelope text-red-500 text-3xl mb-8"></i>
                        <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight group-hover:text-red-500 transition-colors">Security Endpoint</h3>
                        <p class="text-zinc-500 text-lg leading-relaxed mb-8">
                            For data inquiries or individual privacy requests, reach out to our assigned protection officer.
                        </p>
                        <a href="mailto:mangalit.org@gmail.com" class="text-xl font-bold text-white hover:text-red-500 transition-all border-b-2 border-zinc-900 pb-1">
                            mangalit.org@gmail.com
                        </a>
                    </div>
                </div>

            </div>

            <!-- Footer Meta -->
            <footer class="mt-16 flex flex-col md:flex-row items-center justify-between gap-8 px-8">
                <div class="flex gap-12">
                    <a href="/about" class="group flex items-center gap-4 text-zinc-500 hover:text-white transition-all text-xl font-black">
                        Our Story <i class="fas fa-arrow-right text-xs group-hover:translate-x-3 transition-transform"></i>
                    </a>
                </div>
                <p class="text-zinc-600 text-base font-medium italic">Protocol Last Updated: March 2024</p>
            </footer>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>