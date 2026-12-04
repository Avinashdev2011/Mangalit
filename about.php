<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "Our Story - Premium Manga Curation";
$page_description_override = "Discover the history and mission of Mangalit, our dedication to the readers, and our vision of the global manga future.";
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
            line-height: 0.95;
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
                letter-spacing: -0.02em;
            }
        }

                .premium-card {
            background: rgba(255, 255, 255, 0.015);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.04);
            border-radius: 40px;
            padding: 3rem;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
        }

        @media (max-width: 640px) {
            .premium-card {
                padding: 1.5rem;
                border-radius: 24px;
            }
        }

        .premium-card:hover {
            border-color: rgba(239, 68, 68, 0.3);
            background: rgba(255, 255, 255, 0.03);
            transform: translateY(-8px);
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2.5rem;
        }

        @media (max-width: 1024px) {
            .feature-grid {
                grid-template-columns: 1fr;
            }
        }

        .philosophy-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6rem;
            align-items: center;
            margin-top: 15vh;
        }

        @media (max-width: 1024px) {
            .philosophy-section {
                grid-template-columns: 1fr;
                gap: 3rem;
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
            
            <!-- Dynamic Left-Aligned Hero -->
            <header class="mb-32">
                <span class="section-tag">Origin Story</span>
                <h1 class="hero-title mb-12">Beyond <br><span class="text-red-500">Boundaries.</span></h1>
                <div class="max-w-3xl">
                    <p class="text-zinc-500 text-2xl md:text-3xl font-light leading-snug">
                        Mangalit was founded in 2024 to solve a single problem: the digital reading experience was broken. We're rebuilding it, page by page.
                    </p>
                </div>
            </header>

            <!-- Expanded Feature Space -->
            <div class="feature-grid mb-32">
                <div class="premium-card">
                    <div class="w-16 h-16 rounded-2xl bg-red-500/10 border border-red-500/20 flex items-center justify-center text-red-500 text-3xl mb-10">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-white mb-6">Engineered Tech</h3>
                    <p class="text-zinc-500 text-xl leading-relaxed">
                        Optimized indexing scripts that monitor global sources, ensuring new chapters hit your dashboard seconds after translation.
                    </p>
                </div>
                <div class="premium-card">
                    <div class="w-16 h-16 rounded-2xl bg-red-500/10 border border-red-500/20 flex items-center justify-center text-red-500 text-3xl mb-10">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-white mb-6">Vast Database</h3>
                    <p class="text-zinc-500 text-xl leading-relaxed">
                        Direct links to over 100,000+ manga entries, spanning every possible genre, from niche indie works to worldwide industry titans.
                    </p>
                </div>
                <div class="premium-card">
                    <div class="w-16 h-16 rounded-2xl bg-red-500/10 border border-red-500/20 flex items-center justify-center text-red-500 text-3xl mb-10">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 class="text-3xl font-bold text-white mb-6">Built by Fans</h3>
                    <p class="text-zinc-500 text-xl leading-relaxed">
                        We don't just host it; we read it. Every UI decision is made with the passion and perspective of a lifelong manga enthusiast.
                    </p>
                </div>
            </div>

            <!-- Narrative Spread -->
            <section class="philosophy-section premium-card p-8 md:p-24 overflow-hidden relative group">
                <div class="absolute inset-0 bg-red-500/5 blur-[120px] rounded-full translate-x-1/2 -translate-y-1/2"></div>
                
                <div class="relative z-10">
                    <h2 class="text-4xl md:text-7xl font-extrabold hero-title mb-10 tracking-tighter">The <span class="text-red-500">Vision.</span></h2>
                    <div class="h-1.5 w-32 bg-red-600 rounded-full mb-12"></div>
                    <p class="text-zinc-400 text-2xl font-light leading-relaxed mb-8">
                        Most platforms prioritize advertisements. We prioritize the flow of the story. Our interface is designed to disappear.
                    </p>
                </div>

                <div class="relative z-10 text-zinc-500 text-xl leading-relaxed space-y-6">
                    <p>
                        In a digital world cluttered with notification noise, Mangalit offers a sanctuary. We've optimized every line of PHP and every Tailwind hook to ensure that the moment you click "Read", you're immersed in the artist's world.
                    </p>
                    <p>
                        Our mission is to establish a global hub that respects the creators' work while empowering the fans with sophisticated toolkit: bookmarks, synchronization, and advanced discovery engines.
                    </p>
                </div>
            </section>

            <!-- Final Spread CTA -->
            <footer class="mt-32 text-center md:text-left flex flex-col md:flex-row justify-between items-center px-8 py-16 md:px-12 md:py-20 bg-zinc-900/40 rounded-[48px] md:rounded-[64px] border border-white/5 relative group overflow-hidden">
                <div class="absolute inset-0 bg-red-600/5 group-hover:bg-red-600/10 transition-all"></div>
                <div class="relative z-10 max-w-2xl">
                    <h3 class="text-4xl md:text-6xl font-black mb-6">Ready to <span class="text-red-500 underline underline-offset-8 decoration-red-600/30">Dive In?</span></h3>
                    <p class="text-zinc-500 text-xl">Join thousand of readers and start syncing your library across all devices.</p>
                </div>
                <div class="mt-12 md:mt-0 relative z-10 flex flex-col sm:flex-row gap-6 w-full sm:w-auto">
                    <a href="/register" class="px-8 py-5 md:px-16 md:py-6 bg-red-600 hover:bg-red-500 text-xl md:text-2xl font-black rounded-3xl transition-all transform hover:scale-105 shadow-2xl shadow-red-900/40 text-center">Get Started Free</a>
                </div>
            </footer>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>