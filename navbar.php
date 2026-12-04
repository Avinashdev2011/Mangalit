<?php
if (!defined('SECURE_ACCESS')) {
    define('SECURE_ACCESS', true);
}
require_once 'session_config.php';
if (file_exists(__DIR__ . '/ad_helper.php') && !function_exists('get_ad_config')) require_once __DIR__ . '/ad_helper.php';
if (file_exists(__DIR__ . '/adblock_guard.php')) require __DIR__ . '/adblock_guard.php';

$navbar_presets = file_exists(__DIR__ . '/data/presets.json') ? json_decode(file_get_contents(__DIR__ . '/data/presets.json'), true) : [];
$default_avatar = !empty($navbar_presets['avatars'][0]) ? $navbar_presets['avatars'][0] : 'https://i.pinimg.com/736x/24/0b/5b/240b5b871a76f91e4ff2871193fbe479.jpg';
$profile_picture = $default_avatar;
$username = '';
$is_admin = false;
$level_info = ['level' => 1];
if (isset($_SESSION['user_id']) && isset($conn) && $conn instanceof mysqli) {
    if (!isset($_SESSION['is_admin'])) {
        $st = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
        $st->bind_param("i", $_SESSION['user_id']);
        $st->execute();
        $res = $st->get_result()->fetch_assoc();
        $_SESSION['is_admin'] = (bool)($res['is_admin'] ?? false);
        $st->close();
    }
    $is_admin = $_SESSION['is_admin'];
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT profile_picture, username, level FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user_nav = $stmt->get_result()->fetch_assoc();
    } else {
        $user_nav = null;
    }

    $profile_picture = !empty($user_nav['profile_picture']) ? $user_nav['profile_picture'] : $default_avatar;
    $username = htmlspecialchars($user_nav['username'] ?? '');
    $level_info['level'] = $user_nav['level'] ?? 1;
    $stmt->close();
}
if ($profile_picture && $profile_picture[0] !== '/' && strpos($profile_picture, 'http') !== 0 && strpos($profile_picture, 'data:image') !== 0) {
    $profile_picture = '/' . ltrim($profile_picture, '/');
}
if (!$username) {
    $username = 'Guest User';
}
?>
<style>
    #pageLoadingOverlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 50%, #0f0f0f 100%);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
        transition: opacity 0.5s ease-out;
    }
    .page-loading-container {
        text-align: center;
        max-width: 300px;
        padding: 20px;
    }
    .page-loading-spinner {
        width: 70px;
        height: 70px;
        border: 6px solid rgba(239, 68, 68, 0.2);
        border-top: 6px solid #ef4444;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 0 auto;
        box-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
.hide-scrollbar {
    scrollbar-width: none; 
    -ms-overflow-style: none; 
}
.hide-scrollbar::-webkit-scrollbar {
    display: none; 
}
    .goo-glass {
    background: rgba(31, 31, 31, 0.6); 
    backdrop-filter: blur(10px) saturate(180%);
    -webkit-backdrop-filter: blur(10px) saturate(180%);
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
}
        [x-cloak] {
        display: none !important;
    }
::-webkit-scrollbar {
    display: block;
    width: 6px;
    height: 6px;
}
::-webkit-scrollbar-track {
    background: transparent; 
    border-radius: 10px;
}
::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #ef4444, #b91c1c);
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: background 0.3s ease;
}
::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #dc2626, #991b1b);
}
html {
    scrollbar-width: thin;
    scrollbar-color: #ef4444 transparent;
}
body {
    -ms-overflow-style: auto;
}
.sidebar-premium {
    background: #0f0f0f;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 20px 0 50px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
        }
        .nav-link-premium {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            padding: 0.875rem 1.25rem;
            border-radius: 14px;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 0.25rem;
            border: 1px solid transparent;
        }
        .nav-link-premium:hover {
            background: rgba(239, 68, 68, 0.06);
            color: #fff;
            border-color: rgba(239, 68, 68, 0.15);
            transform: translateX(6px);
        }
        .nav-link-premium i {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            color: #ef4444;
            transition: all 0.3s;
        }
        .nav-link-premium:hover i {
            color: #fff;
            transform: scale(1.1);
        }
        .sidebar-section-label {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.25em;
            color: rgba(255, 255, 255, 0.3);
            margin: 2.5rem 1.25rem 1rem;
            display: block;
        }
        .sidebar-profile-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 1.25rem;
            margin-top: auto;
            transition: all 0.3s;
        }
        .sidebar-profile-card:hover {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(239, 68, 68, 0.2);
        }
        .manga-title {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 300px;
        }
        .avatar-glow{box-shadow:0 0 0 4px #ef4444;}
.md-btn {
    position: relative;
}
.md-btn span {
    transition: background-color 0.3s ease;
}
.md-btn:hover span {
    background-color: rgba(242, 2, 2);  
    border-radius: 50%;
    padding: 8px;  
}
.md-btn:hover svg {
    transform: scale(1.1);
    transition: transform 0.2s ease;
}
.goo-glass {
    background: rgba(30, 30, 30, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 8px;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
[x-cloak] {
    display: none !important;
}
@media (max-width: 640px) {
  .mobile-slider-center {
    justify-content: center !important;
    margin-top: 0.5rem !important; 
  }
  .swiper-button-prev,
  .swiper-button-next {
    display: none !important;
  }
}
.swiper-button-prev,
.swiper-button-next,
.most-read-2-prev,
.most-read-2-next,
.new-manga-prev,
.new-manga-next,
.top-completed-prev,
.top-completed-next,
.top-ongoing-prev,
.top-ongoing-next,
.marvel-prev,
.marvel-next,
.dc-prev,
.dc-next {
  transition: background 0.3s ease;
  display: flex !important;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  font-size: 1.25rem;
  font-weight: bold;
  background: rgba(0,0,0,0.18);
  color: #fff;
  border-radius: 50%;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  border: none !important;
  outline: none;
  cursor: pointer;
  position: absolute;
  top: 50%;
  z-index: 2;
  transform: translateY(-50%);
}
.swiper-button-prev:hover,
.swiper-button-next:hover,
.most-read-2-prev:hover,
.most-read-2-next:hover,
.new-manga-prev:hover,
.new-manga-next:hover,
.top-completed-prev:hover,
.top-completed-next:hover,
.top-ongoing-prev:hover,
.top-ongoing-next:hover,
.marvel-prev:hover,
.marvel-next:hover,
.dc-prev:hover,
.dc-next:hover {
  background: rgba(0,0,0,0.6);
}
.swiper-button-disabled {
  display: none !important;
}
.swiper-button-prev::after, .swiper-button-next::after {
  display: none !important;
}
    .darker-layered-fade-box {
      width: 100%;
      height: 100%;
      position: absolute;
      left: 0;
      top: 0;
      pointer-events: none;
      background: linear-gradient(
        to top,
        rgba(0, 0, 0, 0.85) 0%,      
        rgba(0, 0, 0, 0.6) 30%,      
        rgba(0, 0, 0, 0.35) 60%,      
        rgba(0, 0, 0, 0.15) 85%,      
        rgba(0, 0, 0, 0) 100%        
      );
.profile-action-btn { display: block; width: 100%; text-align: center; padding: 0.5rem 0; font-size: 0.95rem; font-weight: 600; color: #fff; border: 1.5px solid rgba(255,255,255,0.1); border-radius: 9999px; background: none; box-shadow: none; margin-bottom: 0.1rem; }
.profile-action-btn:hover, .profile-action-btn:focus { background: rgba(239, 68, 68, 0.08); color: #fff; border-color: #ef4444; outline: none; }
.profile-action-btn.border-red-600 { border-color: #ef4444; }
.profile-action-btn.border-red-600:hover, .profile-action-btn.border-red-600:focus { background: rgba(220, 38, 38, 0.08); color: #fff; border-color: #dc2626; outline: none; }
.level-up-anim { position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.7) 0%, rgba(239, 68, 68, 0.3) 60%, rgba(239, 68, 68, 0) 100%); opacity: 0; animation: levelUpFlash 1.2s ease-out; z-index: 20; }
@keyframes levelUpFlash { 0% { opacity: 0.9; transform: scale(1); } 60% { opacity: 0.5; transform: scale(1.15); } 100% { opacity: 0; transform: scale(1.3); } }
@media (min-width: 641px) { .profile-main-img { width: 128px !important; height: 128px !important; } .profile-img { width: 96px !important; height: 96px !important; } }
</style>
<?php if (basename($_SERVER['PHP_SELF']) !== 'read.php'): ?>
<div id="pageLoadingOverlay">
    <div class="page-loading-container">
        <div style="position: relative; margin-bottom: 0;">
            <div class="page-loading-spinner"></div>
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                <img src="/images/favicon.png" alt="Mangalit Logo" style="width: 30px; height: 30px; filter: drop-shadow(0 0 5px rgba(239, 68, 68, 0.7));">
            </div>
        </div>
    </div>
</div>
<script>
    function hidePageLoadingOverlay() {
        const loadingOverlay = document.getElementById('pageLoadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.opacity = '0';
            setTimeout(() => {
                loadingOverlay.style.display = 'none';
            }, 500);
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        hidePageLoadingOverlay();
    });
    window.addEventListener('load', hidePageLoadingOverlay);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            hidePageLoadingOverlay();
        }
    });
</script>
<?php endif; ?>
<div x-data="{
    sidebarOpen: false,
    profileOpen: false, 
    searchOpen: false, 
    desktopSearchOpen: false,
    searchQuery: '', 
    searchResults: [], 
    async searchManga() { 
        if (this.searchQuery.length > 0) { 
            try { 
                const response = await fetch(`search.php?q=${encodeURIComponent(this.searchQuery)}`); 
                if (!response.ok) throw new Error('Network error'); 
                this.searchResults = await response.json(); 
                this.$nextTick(() => {
                });
            } catch (error) { 
                console.error('Search error:', error); 
                this.searchResults = []; 
            } 
        } else { 
            this.searchResults = []; 
        } 
    }, 
    toggleSidebar() {
        this.sidebarOpen = !this.sidebarOpen;
    },
    resetSearchState() {
        this.searchQuery = '';
        this.searchResults = [];
    },
    init() { 
        this.resetSearchState(); 
    }
}" x-init="init()">
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fade-in logic removed as it caused black screen issues
});
</script>
<nav class="fixed top-0 left-0 w-full z-[1000] h-16 bg-transparent" id="navbar">
    <div class="max-w-full mx-0 px-4 sm:px-6 lg:px-4">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center space-x-4">
                <button @click="sidebarOpen = true" class="text-white text-2xl lg:text-4xl focus:outline-none">
                    <i class="fa-solid fa-bars text-red-500"></i>
                </button>
                <a href="/" class="flex items-center space-x-2">
                    <img src="/images/favicon.png" alt="MANGALIT Logo" class="h-10 w-10 object-contain"> 
                    <span class="text-white uppercase text-lg font-bold">MANGALIT</span>
                </a>
            </div>
            <div class="flex items-center space-x-4">
                <div class="hidden md:block relative">
                    <div x-show="!desktopSearchOpen" x-cloak>
                        <button @click="desktopSearchOpen = true; $nextTick(() => $refs.desktopSearchInput.focus())" class="text-white text-xl focus:outline-none">
                            <i class="fa-solid fa-search text-red-500"></i>
                        </button>
                    </div>
                    <div x-show="desktopSearchOpen" x-cloak>
                        <div class="relative">
                            <input type="text"
                                x-ref="desktopSearchInput"
                                x-model="searchQuery"
                                @input.debounce.300ms="searchManga"
                                @keydown.enter.prevent="if (searchQuery.trim()) window.location.href = '/drop-result?q=' + encodeURIComponent(searchQuery)"
                                placeholder="Search Manga or Chapters..."
                                class="w-[500px] p-2 bg-gray-700 rounded-lg outline-none text-white search-input border-2 border-red-500">
                            <button @click="desktopSearchOpen = false; searchQuery = ''; searchResults = []" class="absolute right-2 top-2 text-white text-xl focus:outline-none z-50">
                                <i class="fa-solid fa-times mr-2 text-red-500"></i>
                            </button>
                            <div class="absolute left-0 w-[500px] goo-glass shadow-lg max-h-[400px] overflow-y-auto mt-1 hide-scrollbar" x-show="searchResults.length" style="top: calc(100% + 8px); z-index: 1000;">
                                <template x-for="result in searchResults" :key="result.id">
                                    <a :href="result.slug ? '/' + result.slug : 'manga_details.php?id=' + result.id"
                                        class="flex flex-col md:flex-row items-start md:items-center border border-red-700 p-4 hover:bg-gray-700 rounded space-y-2 md:space-y-0 md:space-x-4">
                                        <img :src="result.cover_image && (result.cover_image.startsWith('http') || result.cover_image.startsWith('images/') || result.cover_image.startsWith('assets/')) ? result.cover_image : ('images/' + (result.cover_image || '808080.png'))" alt="Cover" class="w-16 h-24 object-cover rounded-lg" onerror="this.onerror=null;this.src='images/808080.png'">
                                        <div class="flex-1 space-y-1">
                                            <div class="text-lg font-semibold text-white truncate manga-title" x-text="result.title"></div>
                                            <div class="flex items-center text-yellow-400 text-sm space-x-2">
                                                <i class="fas fa-star text-sm"></i>
                                                <span x-text="result.rating"></span>
                                            </div>
                                            <div class="flex items-center text-gray-300 text-sm space-x-2">
                                                <i class="fas fa-pen-nib text-red-500"></i>
                                                <span x-text="result.author"></span>
                                            </div>
                                            <div class="text-sm text-gray-400" x-text="result.categories"></div>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <button x-show="!searchOpen" @click="searchOpen = true; $nextTick(() => $refs.mobileSearchInput.focus())" class="text-white text-2xl focus:outline-none md:hidden">
                    <i class="fa-solid fa-search text-red-500"></i>
                </button>
                <button @click="profileOpen = !profileOpen" class="text-white text-2xl focus:outline-none flex items-center">
                    <img src="<?= htmlspecialchars($profile_picture) ?>" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid #ef4444;" onerror="this.onerror=null;this.src='<?= htmlspecialchars($default_avatar) ?>'">
                </button>
            </div>
        </div>
    </div>
</nav>
<script>
    function setNavbarBg() {
        const navbar = document.getElementById('navbar');
        navbar.classList.remove('bg-black', 'bg-opacity-60', 'bg-opacity-90', 'bg-transparent', 'border-b', 'border-red-700', 'border-opacity-90', 'border-opacity-0');
        if (window.scrollY > 70) {
            navbar.classList.add('bg-black', 'bg-opacity-90', 'border-b', 'border-red-700', 'border-opacity-90');
        } else {
            navbar.classList.add('bg-transparent', 'border-b', 'border-red-700', 'border-opacity-0');
        }
    }
    window.addEventListener('scroll', setNavbarBg, { passive: true });
    document.addEventListener('DOMContentLoaded', setNavbarBg);
</script>
<div class="flex justify-end md:hidden">  
    <div x-show="searchOpen" 
        class="fixed top-0 left-0 w-full text-white shadow-lg p-2 rounded-lg"
        x-cloak style="z-index: 1001; background-color: transparent;">
<button 
    x-show="searchOpen" 
    x-cloak
    @click="searchOpen = false; searchQuery = ''; searchResults = [];" 
    class="absolute top-3 right-4 text-white text-2xl focus:outline-none z-50">
    <i class="fa-solid fa-times text-red-500"></i>
</button>
        <input type="text" 
       x-ref="mobileSearchInput"
       x-model="searchQuery" 
       @input.debounce.300ms="searchManga" 
       @keydown.enter.prevent="if (searchQuery.trim()) window.location.href = '/drop-result?q=' + encodeURIComponent(searchQuery)"
       placeholder="Search Manga or Chapters..." 
       class="w-full p-2 bg-gray-700 rounded outline-none text-white search-input border-2 border-red-500">
       <div class="mt-2 max-h-[600px] overflow-y-auto goo-glass shadow-lg hide-scrollbar" x-show="searchResults.length">
           <template x-for="result in searchResults" :key="result.id">
   <a :href="result.slug ? '/' + result.slug : 'manga_details.php?id=' + result.id" 
       class="flex flex-row items-start p-4 hover:bg-gray-700 rounded border border-red-700 space-x-4">
   <img :src="result.cover_image && (result.cover_image.startsWith('http') || result.cover_image.startsWith('images/') || result.cover_image.startsWith('assets/')) ? result.cover_image : ('/images/' + (result.cover_image || '808080.png'))" alt="Cover" class="w-16 h-24 object-cover rounded-lg" onerror="this.onerror=null;this.src='/images/808080.png'">
   <div class="flex-1 space-y-1">
       <div class="text-lg font-semibold text-white truncate manga-title" x-text="result.title"></div>
       <div class="flex items-center text-yellow-400 text-sm space-x-2">
           <i class="fas fa-star text-sm"></i>
           <span x-text="result.rating"></span>
       </div>
       <div class="flex items-center text-gray-300 text-sm space-x-2">
           <i class="fas fa-pen-nib text-red-500 text-sm"></i>
           <span x-text="result.author"></span>
       </div>
   </div>
</a>
</template>
       </div>
   </div>
</div>
<div>
  <div
    x-show="profileOpen"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
    x-transition:leave-end="opacity-0 scale-95 translate-y-2"
    @click.away="profileOpen = false"
    class="fixed top-20 right-4 sm:right-6 lg:right-8 z-[1001] w-72 max-w-[90vw] overflow-hidden"
    x-cloak
  >
    <div class="absolute inset-0 bg-[#0f0f0f] opacity-95"></div>
    <div class="absolute -top-10 -right-10 w-32 h-32 bg-red-600/20 blur-3xl pointer-events-none"></div>
    <div class="relative z-10 p-5">
      <div class="flex items-center gap-4 mb-6">
        <div class="relative">
          <img src="<?= isset($_SESSION['user_id']) && isset($user_nav) ? htmlspecialchars($profile_picture) : htmlspecialchars($default_avatar) ?>"  
               class="w-14 h-14 rounded-full object-cover border-2 border-red-500/50 shadow-[0_0_15px_rgba(239,68,68,0.3)]"
               onerror="this.onerror=null;this.src='<?= htmlspecialchars($default_avatar) ?>'">
          <?php if (isset($_SESSION['user_id'])): ?>
          <div class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-green-500 border-2 border-[#0f0f0f]"></div>
          <?php endif; ?>
        </div>
        <div class="flex-1 min-w-0">
          <h4 class="text-white font-bold text-lg truncate tracking-tight"><?= isset($_SESSION['user_id']) && isset($user_nav) ? $username : 'Guest User' ?></h4>
          <p class="text-[10px] font-black uppercase tracking-widest text-red-500/80"><?= isset($_SESSION['user_id']) ? 'Verified Syncer' : 'Offline Mode' ?></p>
        </div>
        <button @click="profileOpen = false" class="text-white/40 hover:text-white transition-colors p-1" aria-label="Close profile menu">
          <i class="fa-solid fa-times text-lg"></i>
        </button>
      </div>
      <div class="w-full h-px bg-white/10 mb-5"></div>
      <div class="flex flex-col gap-2">
        <?php if (isset($_SESSION['user_id']) && isset($_SESSION['username'])): ?>
          <a href="/dashboard" class="w-full relative group overflow-hidden rounded-xl bg-white/[0.03] hover:bg-white/[0.08] border border-transparent hover:border-white/10 transition-all p-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
              <i class="fas fa-layer-group text-red-500"></i>
              <span class="text-white font-medium text-sm">Control Panel</span>
            </div>
            <i class="fas fa-chevron-right text-[10px] text-white/30 group-hover:text-white group-hover:translate-x-1 transition-all"></i>
          </a>
          <a href="/logout.php" class="w-full relative group overflow-hidden rounded-xl bg-red-600/10 hover:bg-red-600/20 border border-red-500/20 hover:border-red-500/40 transition-all p-3 flex items-center justify-between mt-2">
            <div class="flex items-center gap-3">
              <i class="fas fa-sign-out-alt text-red-500"></i>
              <span class="text-white font-medium text-sm">Disconnect</span>
            </div>
            <i class="fas fa-chevron-right text-[10px] text-red-500/50 group-hover:text-red-500 group-hover:translate-x-1 transition-all"></i>
          </a>
        <?php else: ?>
          <a href="/login" class="w-full relative group overflow-hidden rounded-xl bg-red-600 hover:bg-red-500 transition-all p-3.5 flex items-center justify-center shadow-[0_0_20px_rgba(239,68,68,0.3)]">
            <span class="text-white font-black uppercase tracking-widest text-[11px]">Sign In to Network</span>
          </a>
          <a href="/register" class="w-full relative group overflow-hidden rounded-xl bg-white/[0.05] hover:bg-white/[0.1] border border-white/10 transition-all p-3.5 flex items-center justify-center mt-2">
            <span class="text-white font-black uppercase tracking-widest text-[11px]">Create Uplink</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<div>
    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 bg-black bg-opacity-50 z-[1000] md:hidden" @click="sidebarOpen = false"></div>
    <aside x-cloak 
        class="sidebar-premium w-[85vw] md:w-80 h-full fixed left-0 top-0 z-[1001] p-6 overflow-y-auto hide-scrollbar transform transition-transform duration-500 ease-[cubic-bezier(0.23,1,0.32,1)]" 
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex items-center justify-between mb-10 pb-6 border-b border-white/5">
            <a href="/" class="flex items-center gap-3">
                <img src="/images/favicon.png" alt="Logo" class="h-10 w-10">
                <span class="text-xl font-black text-white tracking-tighter uppercase">Mangalit</span>
            </a>
            <button @click="sidebarOpen = false" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white/5 hover:bg-red-500/10 text-white/50 hover:text-red-500 transition-all">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
        <nav class="space-y-1">
            <span class="sidebar-section-label">Intelligence</span>
            <a href="/" class="nav-link-premium">
                <i class="fas fa-home"></i> Discovery Home
            </a>
            <a href="/advance-search" class="nav-link-premium">
                <i class="fas fa-microchip"></i> Advanced Search
            </a>

            <span class="sidebar-section-label">Library Rankings</span>
            <a href="/category/recently-added" class="nav-link-premium">
                <i class="fas fa-bolt"></i> Newly Added
            </a>
            <a href="/category/most-viewed" class="nav-link-premium">
                <i class="fas fa-eye"></i> Most Viewed
            </a>
            <a href="/category/top-rated" class="nav-link-premium">
                <i class="fas fa-star"></i> Top Rated
            </a>
            <a href="/category/top-mangas" class="nav-link-premium">
                <i class="fas fa-trophy"></i> Top Mangas
            </a>
            <a href="/category/top-manwha" class="nav-link-premium">
                <i class="fas fa-fire"></i> Top Manhwa
            </a>
            <a href="/manga-list" class="nav-link-premium">
                <i class="fas fa-list-ul"></i> Ongoing List
            </a>
            <span class="sidebar-section-label">Support & Legal</span>
            <a href="/about" class="nav-link-premium">
                <i class="fas fa-info-circle"></i> Our Story
            </a>
            <a href="/faq" class="nav-link-premium">
                <i class="fas fa-question-circle"></i> Knowledge Base
            </a>
            <a href="/contact" class="nav-link-premium">
                <i class="fas fa-headset"></i> Support Port
            </a>
            <a href="/legal" class="nav-link-premium">
                <i class="fas fa-balance-scale"></i> Legal Protocol
            </a>
        </nav>
        <div class="mt-12 pt-6 border-t border-white/5">
            <div class="sidebar-profile-card group">
                <div class="flex items-center gap-4 mb-4">
                    <img src="<?= htmlspecialchars($profile_picture) ?>" class="w-12 h-12 rounded-full border-2 border-white/10 group-hover:border-red-500/30 transition-all object-cover" onerror="this.onerror=null;this.src='<?= htmlspecialchars($default_avatar) ?>'">
                    <div class="flex-1 min-w-0">
                        <p class="text-white font-bold truncate tracking-tight"><?= $username ?></p>
                        <p class="text-zinc-500 text-xs uppercase font-black tracking-widest mt-0.5">
                            <?= isset($_SESSION['user_id']) ? 'Verified' : 'Guest Identity' ?>
                        </p>
                    </div>
                </div>
                <div class="space-y-2">
                    <?php if (isset($_SESSION['user_id'])): ?>

                        <a href="/dashboard" class="flex items-center justify-center w-full py-2.5 bg-red-600 hover:bg-red-500 text-white text-xs font-black uppercase tracking-widest rounded-xl transition-all">
                            Control Panel
                        </a>
                        <a href="/logout.php" class="flex items-center justify-center w-full py-2.5 bg-white/5 hover:bg-white/10 text-white text-xs font-black uppercase tracking-widest rounded-xl transition-all">
                            Disconnect
                        </a>
                    <?php else: ?>
                        <a href="/login" class="flex items-center justify-center w-full py-2.5 bg-red-600 hover:bg-red-500 text-white text-xs font-black uppercase tracking-widest rounded-xl transition-all">
                            Initialize Signal
                        </a>
                        <a href="/register" class="flex items-center justify-center w-full py-2.5 bg-white/5 hover:bg-white/10 text-white text-xs font-black uppercase tracking-widest rounded-xl transition-all">
                            Create Account
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </aside>
</div>
</div>
<div id="cookie-banner" class="fixed bottom-0 left-0 w-full bg-black text-white p-4 text-center hidden z-50 z-[99999]">
    <div class="max-w-4xl mx-auto flex flex-col md:flex-row items-center justify-between space-y-4 md:space-y-0">
        <p class="text-sm text-left md:flex-1">
            We use cookies to ensure you get the best experience on our website. By clicking "Accept", you consent to our use of cookies for analytics and research purposes. For more details, please read our 
            <a href="privacy-policy.php" class="text-blue-400">Privacy Policy</a>.
        </p>
        <div class="flex space-x-4 mt-4 md:mt-0">
            <button id="accept-cookie" class="px-6 py-2 bg-white text-black rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50">
                Accept
            </button>
            <button id="reject-cookie" class="px-6 py-2 border-2 border-white text-white bg-black rounded-md hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50">
                Reject
            </button>
        </div>
    </div>
</div>
<script>
    function setCookie(name, value, days) {
        var expires = "";
        if (days) {
            var date = new Date();
            date.setTime(date.getTime() + (days*24*60*60*1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "")  + expires + "; path=/";
    }
    function getCookie(name) {
        var nameEQ = name + "=";
        var ca = document.cookie.split(';');
        for(var i=0;i < ca.length;i++) {
            var c = ca[i];
            while (c.charAt(0)==' ') c = c.substring(1,c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
        }
        return null;
    }
    document.addEventListener("DOMContentLoaded", function() {
        const cookieBanner = document.getElementById("cookie-banner");
        const acceptButton = document.getElementById("accept-cookie");
        const rejectButton = document.getElementById("reject-cookie");
        if (!getCookie("cookies-accepted") && !getCookie("cookies-rejected")) {
            cookieBanner.classList.remove("hidden");  
        }
        acceptButton.addEventListener("click", function() {
            setCookie("cookies-accepted", "true", 365);
            cookieBanner.classList.add("hidden");  
        });
        rejectButton.addEventListener("click", function() {
            setCookie("cookies-rejected", "true", 365);
            cookieBanner.classList.add("hidden");
        });
    });
</script>
<script>
(function() {
  let lastLevel = localStorage.getItem('last_navbar_level') || 1;
  let currentLevel = <?= $level_info['level'] ?>;
  if (parseInt(lastLevel) < currentLevel) {
    var anim = document.getElementById('levelUpAnimNav');
    if (anim) {
      anim.style.display = 'block';
      anim.classList.remove('level-up-anim');
      void anim.offsetWidth; 
      anim.classList.add('level-up-anim');
      setTimeout(function() { anim.style.display = 'none'; }, 1200);
    }
  }
  localStorage.setItem('last_navbar_level', currentLevel);
})();
</script>
<?php if (!isset($_SESSION['user_id'])): ?>
<div id="register-popup" class="fixed inset-0 flex items-center justify-center z-[2000] bg-black bg-opacity-60 hidden">
  <div class="bg-white rounded-2xl shadow-xl p-8 max-w-sm w-full text-center relative">
    <button id="close-register-popup" class="absolute top-3 right-3 text-gray-500 hover:text-red-600 text-2xl focus:outline-none">&times;</button>
    <h2 class="text-2xl font-bold mb-2 text-red-700">Join Mangalit!</h2>
    <p class="mb-4 text-gray-700">Register now to bookmark favorites and track your reading. You can also add your creation/manga like message!</p>
    <div class="flex flex-col gap-3">
        <a href="/register" class="inline-block px-6 py-2 bg-red-700 text-white rounded-lg font-semibold hover:bg-red-800 transition">Register for Free</a>
        <a href="/contact" class="inline-block px-6 py-2 border border-red-700 text-red-700 rounded-lg font-semibold hover:bg-red-50 transition">Request Creation Entry</a>
    </div>
    <div class="mt-3 text-sm text-gray-500">Already have an account? <a href="/login" class="text-blue-600 hover:underline">Sign In</a></div>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const popup = document.getElementById('register-popup');
    if (!localStorage.getItem('register_popup_dismissed') && popup) {
      popup.classList.remove('hidden');
    }
    
    function dismissPopup() {
      if(popup) {
        popup.classList.add('hidden');
        localStorage.setItem('register_popup_dismissed', 'true');
      }
    }
    
    if (popup) {
      document.getElementById('close-register-popup').addEventListener('click', dismissPopup);
      const links = popup.querySelectorAll('a, button');
      links.forEach(link => {
        link.addEventListener('click', dismissPopup);
      });
    }
  });
</script>
<?php endif; ?>

<!-- VPN & AdBlock Shield Protocol -->
<?php 
require_once __DIR__ . '/ad_helper.php';
$ad_config = get_ad_config();
if (isset($ad_config['vpn_adblock_lock']) && $ad_config['vpn_adblock_lock'] == 1): 
?>
<div id="security-shield-overlay" class="fixed inset-0 z-[99999] bg-[#0a0a0a]/95 backdrop-blur-xl flex items-center justify-center p-6 hidden">
    <div class="max-w-md w-full bg-zinc-900 border border-red-500/20 rounded-[3rem] p-12 text-center shadow-[0_0_100px_rgba(239,68,68,0.1)]">
        <div class="w-24 h-24 bg-red-600/10 rounded-full flex items-center justify-center mx-auto mb-8 border border-red-600/20">
            <i class="fas fa-shield-virus text-red-500 text-4xl animate-pulse"></i>
        </div>
        <h2 class="text-3xl font-black text-white uppercase tracking-tighter italic mb-4">Access Restricted</h2>
        <p class="text-zinc-400 text-sm mb-10 leading-relaxed font-semibold">
            We've detected an <span class="text-red-500">AdBlocker</span> or <span class="text-red-500">VPN/Proxy</span> active in your neural link. To maintain the grid's stability and support the creators, please disable these tools and refresh the transmission.
        </p>
        <button onclick="location.reload()" class="w-full py-5 bg-white text-black font-black uppercase tracking-[0.3em] text-[10px] rounded-2xl hover:bg-zinc-200 transition-all shadow-xl">
            Refresh Uplink
        </button>
    </div>
</div>

<script src="/ads.js" onerror="this.src='ads.js'"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const shield = document.getElementById('security-shield-overlay');
    if (!shield) return;

    // AdBlock Detection Sequence
    const detectAdBlock = () => {
        return new Promise((resolve) => {
            // Check for the variable from ads.js
            if (window.mangalit_ads_active || window.__adb_loaded) {
                resolve(false);
                return;
            }
            
            // Fallback: Check if bait is hidden (bait element is from adblock_guard.php)
            const bait = document.getElementById('<?= $_adb_bait_id ?? "ad-bait" ?>');
            if (bait) {
                if (bait.offsetParent === null || bait.offsetHeight === 0) {
                    resolve(true);
                } else {
                    resolve(false);
                }
            } else {
                // If no bait, consider blocked if ads.js didn't load
                resolve(true);
            }
        });
    };

    // VPN/Proxy Simple Detection
    const detectProxy = () => {
        return false; 
    };

    // Execute Global Security Check
    detectAdBlock().then((isBlocked) => {
        if (isBlocked) {
            shield.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', (e) => e.preventDefault());
        }
    });
});
</script>
<?php endif; ?>