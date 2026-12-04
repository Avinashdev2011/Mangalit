<footer class="w-full mt-auto bg-[#121212] border-t border-zinc-800 text-gray-300 py-12 px-6 lg:px-12 relative overflow-hidden">
    <!-- Subtle ambient red glow in the background for premium aesthetics -->
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-red-600/5 blur-[120px] rounded-full pointer-events-none"></div>

    <div class="w-full relative z-10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-12 lg:gap-8 mb-12">
            
            <!-- Brand Column -->
            <div class="flex flex-col items-start col-span-1 sm:col-span-2 lg:col-span-1">
                <a href="/" class="flex items-center gap-3 mb-5 group">
                    <img src="/images/favicon.png" alt="Site Logo" class="h-10 w-10 sm:h-12 sm:w-12 object-contain group-hover:scale-110 transition-transform duration-300" loading="lazy">
                    <h2 class="text-xl sm:text-2xl font-bold font-header text-white tracking-widest uppercase">MANGALIT</h2>
                </a>
                <p class="text-sm text-zinc-400 mb-6 leading-relaxed max-w-sm">
                    Your premium destination for reading manga online. Dive into thousands of high-quality chapters updated daily with the best reading experience.
                </p>
                <div class="flex gap-4">
                    <a href="https://www.instagram.com/_manga_lit?utm_source=qr&igsh=MW94OGF4bHYwYTNyMw==" target="_blank" rel="noopener" class="h-10 w-10 flex items-center justify-center rounded-full bg-zinc-800/80 hover:bg-gradient-to-tr hover:from-yellow-500 hover:via-pink-500 hover:to-purple-500 text-zinc-400 hover:text-white transition-all duration-300 shadow-lg">
                        <i class="fab fa-instagram text-lg"></i>
                    </a>
                    <a href="https://discord.gg/jWAwHZEcs2" target="_blank" rel="noopener" class="h-10 w-10 flex items-center justify-center rounded-full bg-zinc-800/80 hover:bg-[#5865F2] text-zinc-400 hover:text-white transition-all duration-300 shadow-lg">
                        <i class="fab fa-discord text-base"></i>
                    </a>
                    <a href="#" target="_blank" rel="noopener" class="h-10 w-10 flex items-center justify-center rounded-full bg-zinc-800/80 hover:bg-[#FF4500] text-zinc-400 hover:text-white transition-all duration-300 shadow-lg">
                        <i class="fab fa-reddit-alien text-lg"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="flex flex-col">
                <h3 class="text-white font-semibold mb-6 text-sm uppercase tracking-wider relative inline-block w-max">
                    Explore
                    <span class="absolute -bottom-2 left-0 w-1/2 h-[2px] bg-red-600 rounded-full"></span>
                </h3>
                <ul class="space-y-3">
                    <li><a href="/category/latest-updates" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Latest Updates</a></li>
                    <li><a href="/category/most-read" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Popular Manga</a></li>
                    <li><a href="/advance-search" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Advanced Search</a></li>
                    <li><a href="/category/recently-added" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">New Releases</a></li>
                </ul>
            </div>

            <!-- Support / Info -->
            <div class="flex flex-col">
                <h3 class="text-white font-semibold mb-6 text-sm uppercase tracking-wider relative inline-block w-max">
                    Information
                    <span class="absolute -bottom-2 left-0 w-1/2 h-[2px] bg-red-600 rounded-full"></span>
                </h3>
                <ul class="space-y-3">
                    <li><a href="/about" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">About Us</a></li>
                    <li><a href="/contact" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Contact</a></li>
                    <li><a href="/faq" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">FAQ</a></li>
                </ul>
            </div>

            <!-- Legal -->
            <div class="flex flex-col">
                <h3 class="text-white font-semibold mb-6 text-sm uppercase tracking-wider relative inline-block w-max">
                    Legal
                    <span class="absolute -bottom-2 left-0 w-1/2 h-[2px] bg-red-600 rounded-full"></span>
                </h3>
                <ul class="space-y-3">
                    <li><a href="/legal" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Legal & DMCA</a></li>
                    <li><a href="/privacy-policy" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Privacy Policy</a></li>
                    <li><a href="/terms-of-service" class="text-sm text-zinc-400 hover:translate-x-1 hover:text-red-500 inline-block transition-all duration-300">Terms of Service</a></li>
                </ul>
            </div>

        </div>

        <!-- Copyright & Disclaimers -->
        <div class="pt-6 border-t border-zinc-800/80 flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-xs text-zinc-500 text-center md:text-left">
                © <?= date("Y") ?> <span class="text-white font-semibold tracking-wider">MANGALIT</span>. All rights reserved.
            </p>
            <p class="text-xs text-zinc-600 text-center md:text-right max-w-xl">
                Content provided for entertainment purposes only. Mangalit does not host any files on its servers. All contents are provided by non-affiliated third parties.
            </p>
        </div>
    </div>
</footer>
</div>
<?php 
    if (!isset($disable_ads) || !$disable_ads) {
        if (function_exists('render_popunder')) echo render_popunder(); 
        if (function_exists('render_sticky_footer')) echo render_sticky_footer();
        if (function_exists('render_social_bar')) echo render_social_bar();
    }
?>
<?php if (ob_get_level() > 0) ob_end_flush(); ?>
</body>
</html>