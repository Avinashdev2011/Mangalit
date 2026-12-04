<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "User Agreement - Mangalit Terms";
$page_description_override = "The formal user agreement and Terms of Service governing the use of the Mangalit manga experience. Clear rules, fair play.";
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
            font-size: clamp(2rem, 10vw, 8.5rem);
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
                font-size: 2.75rem;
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

        .rule-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 32px;
            padding: 3rem;
            margin-bottom: 4rem;
            transition: all 0.3s ease;
        }

        @media (max-width: 640px) {
            .rule-card {
                padding: 1.5rem;
                margin-bottom: 2rem;
            }
        }

        .rule-card:hover {
            border-color: rgba(239, 68, 68, 0.2);
            background: rgba(239, 68, 68, 0.03);
            transform: scale(1.02);
        }

        .terms-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 4rem;
        }

        @media (max-width: 1024px) {
            .terms-grid {
                grid-template-columns: 1fr;
            }
        }

        .rule-badge {
            display: inline-flex;
            items-center: center;
            padding: 0.3rem 1rem;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 12px;
            color: var(--brand-red);
            font-size: 0.8rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.2em;
            margin-bottom: 2rem;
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
                <span class="section-tag">Terms of Engagement</span>
                <h1 class="hero-title mb-12">Universal <br><span class="text-red-500">Agreement.</span></h1>
                <div class="max-w-3xl">
                    <p class="text-zinc-500 text-2xl md:text-3xl font-light leading-snug">
                        Defining the rules, responsibilities, and protocols for accessing the Mangalit experience. Transparent by design.
                    </p>
                </div>
            </header>

            <!-- Expanded Terms Layout -->
            <div class="terms-grid mb-32">
                
                <!-- Main Clauses -->
                <div class="premium-card relative overflow-hidden h-fit">
                    <div class="absolute inset-0 bg-red-600/5 blur-[120px] rounded-full translate-x-1/2 -translate-y-1/2"></div>
                    <div class="relative z-10">
                        <div class="space-y-24">
                            
                            <section>
                                <span class="rule-badge">Clause Alpha</span>
                                <h2 class="section-header">Service Access</h2>
                                <p class="text-zinc-400 text-xl leading-relaxed">
                                    By accessing Mangalit, you formally accept these terms. The platform facilitates discovery of hosted manga entries. Users are strictly prohibited from utilizing scraping bots or mass extraction tools to index our database.
                                </p>
                            </section>

                            <section>
                                <span class="rule-badge">Clause Beta</span>
                                <h2 class="section-header">Account Ethics</h2>
                                <p class="text-zinc-400 text-xl leading-relaxed">
                                    You are responsible for maintaining the privacy of your account. Any suspicious activity within your user dashboard should be reported immediately to our security cell for rapid mitigation.
                                </p>
                            </section>

                            <section>
                                <span class="rule-badge">Clause Gamma</span>
                                <h2 class="section-header">Intellectual Property</h2>
                                <p class="text-zinc-400 text-xl leading-relaxed mb-8">
                                    Access is provided for personal, non-commercial utilization. We aggregate publicly available information to provide an improved interface for readers globally while respecting copyright frameworks.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div class="rule-card">
                                        <h3 class="text-white font-black mb-4 flex items-center gap-3"><i class="fas fa-eye-slash text-red-500"></i> No Spoofing</h3>
                                        <p class="text-zinc-500 text-lg">Attempts to manipulate platform tracking or headers will result in automatic network termination.</p>
                                    </div>
                                    <div class="rule-card">
                                        <h3 class="text-white font-black mb-4 flex items-center gap-3"><i class="fas fa-ban text-red-500"></i> No Injection</h3>
                                        <p class="text-zinc-500 text-lg">Deploying scripts or attempting system level exploitation is a violation of our core protocol.</p>
                                    </div>
                                </div>
                            </section>

                        </div>
                    </div>
                </div>

                <!-- Secondary Constraint Sidebar -->
                <div class="space-y-8 h-full flex flex-col">
                    <div class="premium-card flex-grow shadow-2xl relative group overflow-hidden">
                        <div class="absolute inset-0 bg-red-600/5 transition-opacity opacity-0 group-hover:opacity-100"></div>
                        <div class="relative z-10 text-center">
                            <i class="fas fa-file-contract text-red-500 text-5xl mb-12 animate-bounce"></i>
                            <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight">Binding Protocol</h3>
                            <p class="text-zinc-500 text-lg leading-relaxed mb-12">
                                Utilization of our services constitutes a legal agreement to follow the protocols outlined in this document.
                            </p>
                            <a href="/legal" class="inline-block px-12 py-5 bg-red-600/10 border border-red-500/20 hover:bg-red-600 hover:text-white transition-all rounded-3xl text-xl font-bold text-red-500">
                                Legal Protocol
                            </a>
                        </div>
                    </div>

                    <div class="premium-card flex-grow">
                        <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight text-zinc-400">Termination</h3>
                        <p class="text-zinc-500 text-lg leading-relaxed">
                            Mangalit reserves the privilege to terminate access at its sole discretion for any conduct deemed violating to the spirit of the platform.
                        </p>
                    </div>

                    <div class="premium-card flex-grow group">
                        <h3 class="text-2xl font-black text-white mb-6 uppercase tracking-tight text-zinc-400">Updates</h3>
                        <p class="text-zinc-500 text-lg leading-relaxed">
                            Agreements are updated periodically to reflect infrastructure changes. We advise quarterly reviews of this protocol.
                        </p>
                    </div>
                </div>

            </div>

            <!-- Footer Meta -->
            <footer class="mt-16 flex flex-col md:flex-row items-center justify-between gap-8 px-8">
                <div class="flex gap-12">
                    <a href="/privacy-policy" class="group flex items-center gap-4 text-zinc-500 hover:text-white transition-all text-xl font-black">
                        Data Protocol <i class="fas fa-arrow-right text-xs group-hover:translate-x-3 transition-transform"></i>
                    </a>
                </div>
                <p class="text-zinc-600 text-base font-medium italic">Framework Status: OPERATIONAL · 2024</p>
            </footer>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>