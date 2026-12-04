<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "Legal Protocol & DMCA - Mangalit";
$page_description_override = "Formal legal framework, intellectual property rights, and copyright compliance procedures for the Mangalit indexing platform.";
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
                radial-gradient(circle at 100% 0%, rgba(239, 68, 68, 0.08) 0%, transparent 60%),
                radial-gradient(circle at 0% 100%, rgba(239, 68, 68, 0.05) 0%, transparent 60%),
                var(--zinc-950);
        }

        .page-container {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 4rem;
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 0 1.5rem;
            }
        }

        .hero-title {
            font-size: clamp(3rem, 10vw, 8.5rem);
            font-weight: 800;
            line-height: 0.85;
            letter-spacing: -0.06em;
            background: linear-gradient(to bottom right, #fff 30%, #52525b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .premium-card {
            background: rgba(255, 255, 255, 0.015);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 40px;
            padding: 3.5rem;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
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

        .protocol-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 32px;
            padding: 3rem;
            margin-bottom: 4rem;
        }

        .contact-transmission {
            text-align: center;
            padding: 6rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            margin: 6rem 0;
            background: radial-gradient(circle, rgba(239, 68, 68, 0.05) 0%, transparent 80%);
        }

        .legal-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 4rem;
        }

        @media (max-width: 1024px) {
            .legal-grid {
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
    
    <main class="pt-48 pb-32">
        <div class="page-container">
            
            <!-- Dynamic Left-Aligned Header -->
            <header class="mb-32">
                <span class="section-tag">Governance & Rights</span>
                <h1 class="hero-title mb-12">Universal <br><span class="text-red-500">Compliance.</span></h1>
                <div class="max-w-3xl">
                    <p class="text-zinc-500 text-2xl md:text-3xl font-light leading-snug">
                        Formalizing the intellectual property rights and content indexing frameworks that power the Mangalit platform.
                    </p>
                </div>
            </header>

            <!-- Expanded Legal Layout -->
            <div class="legal-grid mb-32">
                
                <!-- Primary Protocol -->
                <div class="premium-card relative overflow-hidden h-fit">
                    <div class="absolute inset-0 bg-red-600/5 blur-[120px] rounded-full translate-x-1/2 -translate-y-1/2"></div>
                    <div class="relative z-10">
                        
                        <section class="mb-24">
                            <h2 class="section-header">DMCA Framework</h2>
                            <p class="text-zinc-400 text-xl leading-relaxed mb-12">
                                Mangalit facilitates discovery by providing a digital index of manga entries from global sources. We abide by the Digital Millennium Copyright Act (DMCA) and actively collaborate with authors and publishers to maintain an ethical platform.
                            </p>
                            <div class="protocol-box">
                                <h3 class="text-2xl font-black text-white mb-8 flex items-center gap-4">
                                    <i class="fas fa-shield-alt text-red-500"></i>
                                    Formal Takedown Guidelines
                                </h3>
                                <ul class="space-y-6 text-zinc-500 text-lg">
                                    <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>IDENTIFICATION: Provide a specific list of the works alleged to have been infringed.</span></li>
                                    <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>LOCALIZATION: Direct URL link(s) to the material on our index requiring removal.</span></li>
                                    <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>CONTACT: Full legal name, email address, and physical contact information.</span></li>
                                    <li class="flex items-start gap-4"><i class="fas fa-check-circle text-red-600 mt-1.5 shadow-xl"></i> <span>AFFIDAVIT: A signed statement asserting the accuracy of the notice under penalty of perjury.</span></li>
                                </ul>
                            </div>
                        </section>

                    </div>
                </div>

                <!-- Secondary Information Sidebar -->
                <div class="space-y-8 h-full flex flex-col">
                    <div class="premium-card flex-grow shadow-2xl relative group overflow-hidden">
                        <div class="absolute inset-0 bg-red-600/5 transition-opacity opacity-0 group-hover:opacity-100"></div>
                        <div class="relative z-10 text-center">
                            <i class="fas fa-bolt text-red-500 text-5xl mb-12 animate-pulse"></i>
                            <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight">Express Resolution</h3>
                            <p class="text-zinc-500 text-lg leading-relaxed mb-12">
                                Removal requests and legal inquiries are prioritized at our data headquarters.
                            </p>
                            <a href="mailto:mangalit.org@gmail.com" class="inline-block px-12 py-5 bg-red-600/10 border border-red-500/20 hover:bg-red-600 hover:text-white transition-all rounded-3xl text-xl font-bold text-red-500">
                                Send Protocol
                            </a>
                        </div>
                    </div>

                    <div class="premium-card flex-grow">
                        <i class="fas fa-copyright text-red-500 text-3xl mb-8"></i>
                        <h3 class="text-2xl font-bold text-white mb-4 uppercase tracking-tighter text-zinc-400">Trademarks</h3>
                        <p class="text-zinc-500 text-lg leading-relaxed">
                            All trademarked logos, character names, and series titles are the property of their respective publishing houses. Mangalit claims no ownership over third-party IP.
                        </p>
                    </div>

                    <div class="premium-card flex-grow">
                        <i class="fas fa-user-shield text-red-500 text-3xl mb-8"></i>
                        <h3 class="text-2xl font-bold text-white mb-4 uppercase tracking-tighter text-zinc-400">Age Protection</h3>
                        <p class="text-zinc-500 text-lg leading-relaxed">
                            Access is restricted to users who comply with their regional age requirements. Content may contain mature themes.
                        </p>
                    </div>
                </div>

            </div>

            <!-- Full Spread Transmission Line -->
            <div class="contact-transmission relative overflow-hidden group">
                 <div class="absolute inset-0 bg-red-600/5 group-hover:bg-red-600/10 transition-all"></div>
                 <div class="relative z-10">
                    <p class="text-zinc-600 uppercase tracking-[0.4em] font-black text-xs mb-8">Designated Legal Agent Endpoint</p>
                    <a href="mailto:mangalit.org@gmail.com" class="text-5xl md:text-8xl font-black text-white hover:text-red-500 transition-all duration-300 tracking-tighter block mb-8">
                        mangalit.org<span class="text-red-500">@</span>gmail.com
                    </a>
                    <div class="inline-flex items-center gap-4 px-8 py-3 bg-red-600/5 border border-red-500/20 rounded-full text-red-500 text-sm font-black uppercase tracking-widest">
                        <i class="fas fa-check-circle"></i>
                        Active Protocol: Express Resolution 24-48 Hours
                    </div>
                 </div>
            </div>

            <!-- Footer Meta -->
            <footer class="mt-16 flex flex-col md:flex-row items-center justify-between gap-8 px-8">
                <div class="flex gap-12">
                    <a href="/terms-of-service" class="group flex items-center gap-4 text-zinc-500 hover:text-white transition-all text-xl font-black">
                        User Agreement <i class="fas fa-arrow-right text-xs group-hover:translate-x-3 transition-transform"></i>
                    </a>
                    <a href="/privacy-policy" class="group flex items-center gap-4 text-zinc-500 hover:text-white transition-all text-xl font-black">
                        Privacy Policy <i class="fas fa-arrow-right text-xs group-hover:translate-x-3 transition-transform"></i>
                    </a>
                </div>
                <p class="text-zinc-600 text-base font-medium italic">Framework Status: ACTIVE · 2024</p>
            </footer>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>
