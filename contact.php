<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';

$page_title_override = "Contact - Premium Pulse Support";
$page_description_override = "Connect with the Mangalit engineering and support teams. Any question, any challenge, anywhere.";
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
                padding: 1.25rem;
                border-radius: 24px;
            }
        }

        .premium-card:hover {
            border-color: rgba(239, 68, 68, 0.3);
            background: rgba(255, 255, 255, 0.03);
        }

        .form-input {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 20px;
            padding: 1.5rem;
            color: #fff;
            width: 100%;
            transition: all 0.3s cubic-bezier(0.23, 1, 0.32, 1);
            font-size: 1.125rem;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--brand-red);
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 0 40px -10px rgba(239, 68, 68, 0.3);
        }

        .form-label {
            display: block;
            font-weight: 800;
            margin-bottom: 1rem;
            color: #71717a;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.3em;
            margin-left: 0.5rem;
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

        .glow-button {
            padding: 1.5rem 3rem;
            background: var(--brand-red);
            border-radius: 24px;
            font-weight: 900;
            font-size: 1.5rem;
            color: #fff;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            box-shadow: 0 20px 40px -10px rgba(239, 68, 68, 0.3);
            position: relative;
            overflow: hidden;
        }

        .glow-button:hover {
            transform: translateY(-4px);
            background: #f87171;
            box-shadow: 0 30px 60px -15px rgba(239, 68, 68, 0.6);
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 4rem;
        }

        @media (max-width: 1024px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 2.5rem;
            }
        }
        
        select.form-input option {
            background-color: var(--zinc-900);
            color: #fff;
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
                <span class="section-tag">Direct Access</span>
                <h1 class="hero-title mb-12">Universal <br><span class="text-red-500">Gateway.</span></h1>
                <div class="max-w-3xl">
                    <p class="text-zinc-500 text-2xl md:text-3xl font-light leading-snug">
                        Whether it's a technical report, a partnership inquiry, or reader feedback, our priority is maintaining a direct pulse with our global community.
                    </p>
                </div>
            </header>

            <!-- Expanded Contact Grid -->
            <div class="contact-grid mb-32">
                
                <!-- Sidebar Information -->
                <div class="space-y-8 h-full flex flex-col">
                    <div class="premium-card flex-grow relative overflow-hidden group">
                        <div class="absolute inset-0 bg-red-600/5 transition-opacity opacity-0 group-hover:opacity-100"></div>
                        <div class="relative z-10">
                            <i class="fas fa-envelope-open-text text-red-500 text-4xl mb-10"></i>
                            <h2 class="text-3xl font-bold text-white mb-6 uppercase tracking-tight">Direct Channel</h2>
                            <p class="text-zinc-500 text-xl leading-relaxed mb-10">
                                Skip the forms for high-priority legal or corporate inquiries. Our executive team monitors this endpoint 24/7.
                            </p>
                            <a href="mailto:mangalit.org@gmail.com" class="text-2xl font-black text-white hover:text-red-500 transition-all border-b-4 border-zinc-900 hover:border-red-600/50 pb-2">
                                mangalit.org<span class="text-red-500">@</span>gmail.com
                            </a>
                        </div>
                    </div>

                    <div class="premium-card flex-grow bg-indigo-600/5 border-indigo-500/10 group transition-all hover:border-indigo-500/40 relative overflow-hidden">
                        <i class="fab fa-discord text-indigo-400 text-4xl mb-10"></i>
                        <h2 class="text-3xl font-bold text-white mb-6 uppercase tracking-tight">The Discord Protocol</h2>
                        <p class="text-zinc-500 text-xl leading-relaxed mb-10">
                            Get real-time assistance from 10,000+ members and the official engineering staff.
                        </p>
                        <a href="https://discord.gg/mangalit" class="w-full block py-6 bg-indigo-600 hover:bg-indigo-500 text-center rounded-3xl text-2xl font-black transition-all shadow-3xl shadow-indigo-900/30">Connect Now</a>
                    </div>
                </div>

                <!-- Expanded Main Form -->
                <div class="premium-card relative overflow-hidden">
                    <div class="absolute inset-0 bg-red-600/5 blur-[100px] rounded-full translate-x-1/2 -translate-y-1/2"></div>
                    <form action="" method="POST" class="relative z-10 space-y-12">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                            <div>
                                <label class="form-label">Full Identifier</label>
                                <input type="text" placeholder="Your Name" class="form-input" required>
                            </div>
                            <div>
                                <label class="form-label">Response Address</label>
                                <input type="email" placeholder="name@domain.com" class="form-input" required>
                            </div>
                        </div>
                        
                        <div>
                            <label class="form-label">Transmission Type</label>
                            <select class="form-input appearance-none">
                                <option>General Information</option>
                                <option>Technical Glitch</option>
                                <option>DMCA Removal Request</option>
                                <option>Manga Deletion Request</option>
                                <option>Account Assistance</option>
                                <option>Partnership Inquiry</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label">Detailed Transmission</label>
                            <textarea placeholder="Tell us about your request..." rows="8" class="form-input resize-none" required></textarea>
                        </div>

                        <button type="submit" class="glow-button w-full">
                            Send Transmission <i class="fas fa-paper-plane ml-3 text-base opacity-70"></i>
                        </button>
                    </form>
                </div>

            </div>

        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php ob_end_flush(); ?>