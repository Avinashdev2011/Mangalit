<?php
ob_start();
session_start();

// Central robust image path resolver for admin panel
function format_admin_image($path) {
    if (!$path) return '../images/808080.png';
    if (strpos($path, 'http') === 0 || strpos($path, 'data:image') === 0) return $path;
    $path = ltrim($path, '/');
    if (strpos($path, 'images/') !== 0 && strpos($path, 'assets/') !== 0) {
        $path = 'images/' . $path;
    }
    return '../' . $path;
}

require_once '../config.php';

// Check if user is logged in as admin
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    header("Location: login");
    exit();
}

// Silent Schema Sync to ensure functionality
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) DEFAULT 0");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS level INT DEFAULT 1");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(255)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS background_image VARCHAR(255)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS slug VARCHAR(255)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS google_id VARCHAR(255)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS discord_id VARCHAR(255)");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS auth_provider VARCHAR(50) DEFAULT 'local'");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login DATETIME");

$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS views INT DEFAULT 0");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS slug VARCHAR(255)");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS description TEXT");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS cover_image VARCHAR(255)");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS background_image VARCHAR(255)");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS rating DECIMAL(3,1) DEFAULT 0.0");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS status VARCHAR(50) DEFAULT 'ongoing'");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS author VARCHAR(255)");
$conn->query("ALTER TABLE mangas ADD COLUMN IF NOT EXISTS category VARCHAR(255)");

// Ensure required tables exist
$conn->query("CREATE TABLE IF NOT EXISTS user_mangas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    manga_id INT,
    status VARCHAR(50) DEFAULT 'ongoing',
    has_reading_progress TINYINT(1) DEFAULT 0,
    started_at DATETIME,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (user_id, manga_id)
)");

$conn->query("CREATE TABLE IF NOT EXISTS library (user_id INT, manga_id INT, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS bookmarks (user_id INT, manga_id INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS favourites (user_id INT, manga_id INT, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS user_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    manga_id INT,
    visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (manga_id)
)");


// Fetch stats
$total_mangas = $conn->query("SELECT COUNT(*) as count FROM mangas")->fetch_assoc()['count'];
$total_chapters = $conn->query("SELECT COUNT(*) as count FROM chapters")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_views = $conn->query("SELECT SUM(views) as count FROM mangas")->fetch_assoc()['count'] ?? 0;

// Pagination Settings
$limit = 20;

// Manga Pagination
$manga_page = isset($_GET['m_p']) ? max(1, (int)$_GET['m_p']) : 1;
$manga_offset = ($manga_page - 1) * $limit;
$manga_total_pages = ceil($total_mangas / $limit);

// User Pagination
$user_page = isset($_GET['u_p']) ? max(1, (int)$_GET['u_p']) : 1;
$user_offset = ($user_page - 1) * $limit;
$user_total_pages = ceil($total_users / $limit);

// Latest Activity for Dashboard
$latest_mangas = $conn->query("SELECT id, title, cover_image, slug FROM mangas ORDER BY id DESC LIMIT 5");
$latest_chapters = $conn->query("SELECT c.*, m.title as manga_title FROM chapters c JOIN mangas m ON c.manga_id = m.id ORDER BY c.id DESC LIMIT 5");

// Fetch profile picture and presets for admin sidebar
$admin_presets = file_exists('../data/presets.json') ? json_decode(file_get_contents('../data/presets.json'), true) : [];
$default_avatar = !empty($admin_presets['avatars'][0]) ? $admin_presets['avatars'][0] : 'https://i.pinimg.com/736x/24/0b/5b/240b5b871a76f91e4ff2871193fbe479.jpg';

$admin_id = $_SESSION['user_id'];
$admin_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
$admin_stmt->bind_param("i", $admin_id);
$admin_stmt->execute();
$admin_data = $admin_stmt->get_result()->fetch_assoc();
$admin_profile_pic = !empty($admin_data['profile_picture']) ? $admin_data['profile_picture'] : $default_avatar;

// Fix absolute path for local avatars
if ($admin_profile_pic && $admin_profile_pic[0] !== '/' && strpos($admin_profile_pic, 'http') !== 0 && strpos($admin_profile_pic, 'data:image') !== 0) {
    $admin_profile_pic = '/' . ltrim($admin_profile_pic, '/');
}
$admin_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Terminal - Mangalit</title>
    <?php if (function_exists('echoMirrorDefenseJS')) echoMirrorDefenseJS(); ?>
    <link rel="icon" href="../images/favicon.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200;300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { background-color: #121212; color: #fafafa; font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }
        .neural-grid { background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.03) 1px, transparent 0); background-size: 40px 40px; }
        .sidebar { background-color: #050505; border-right: 1px solid rgba(239, 68, 68, 0.05); }
        .nav-item { color: #ffffff; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); letter-spacing: 0.2em; font-weight: 800; }
        .nav-item.active { color: #ef4444; background: linear-gradient(90deg, rgba(239, 68, 68, 0.08) 0%, transparent 100%); border-right: 2px solid #ef4444; }
        .card { background: #0a0a0a; border: 1px solid rgba(255, 255, 255, 0.05); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.8); }
        .card:hover { border-color: rgba(255, 255, 255, 0.1); }
        [x-cloak] { display: none !important; }
        .modal-bg { background: rgba(0, 0, 0, 0.92); backdrop-filter: blur(20px); }
        .input-dark { background: #111; border: 1px solid rgba(255, 255, 255, 0.15); color: #fff; }
        .input-dark:focus { border-color: #ef4444; box-shadow: 0 0 20px rgba(239, 68, 68, 0.15); }

        .status-pill { padding: 4px 12px; border-radius: 99px; font-size: 8px; font-weight: 900; letter-spacing: 0.1em; text-transform: uppercase; }
        .status-ongoing { background: rgba(59, 130, 246, 0.1); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.2); }
        .status-completed { background: rgba(34, 197, 94, 0.1); color: #22c55e; border: 1px solid rgba(34, 197, 94, 0.2); }
        ::-webkit-scrollbar { width: 3px; }
        ::-webkit-scrollbar-thumb { background: #1a1a1a; border-radius: 10px; }

        .preview-zoom { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); cursor: zoom-in; position: relative; }
        .preview-zoom:hover { transform: scale(1.1); z-index: 50; }
        .preview-zoom:hover .zoom-overlay { opacity: 1; visibility: visible; }
        .zoom-overlay { 
            position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); 
            width: auto; max-width: 90vw; max-height: 90vh; 
            z-index: 300; pointer-events: none; opacity: 0; visibility: hidden;
            transition: all 0.2s ease-in-out; border: 2px solid rgba(255,255,255,0.1);
            background: #000; box-shadow: 0 0 100px rgba(0,0,0,0.9); border-radius: 20px;
        }

    </style>
</head>
<body x-data="{ 
    sidebarOpen: false,
    activeSection: '<?= htmlspecialchars($_GET['section'] ?? $_GET['tab'] ?? 'dashboard') ?>',
    mangaModalOpen: false,
    chapterModalOpen: false,
    selectedMangaId: '<?= $_GET['manga_id'] ?? '' ?>',
    chapters: [],
    corruptedFiles: [],
    isScanning: false,
    mangaSearch: '',
    userSearch: '',
    maintenanceMode: <?= file_exists('../maintenance.php') ? 'true' : 'false' ?>,
    editMangaData: { id: '', title: '', slug: '', author: '', description: '', status: 'ongoing', rating: 0, category: '', cover_image: '', background_image: '' },

    editChapterData: { id: '', manga_id: '', chapter_number: '', chapter_name: '', volume_id: '', images: [] },
    chapterSearch: '',
    chapterPage: 1,
    chapterLimit: 20,
    get paginatedChapters() {
        let filtered = this.chapters.filter(c => !this.chapterSearch || c.chapter_number.toString().includes(this.chapterSearch) || (c.chapter_name && c.chapter_name.toLowerCase().includes(this.chapterSearch.toLowerCase())));
        let start = (this.chapterPage - 1) * this.chapterLimit;
        return filtered.slice(start, start + this.chapterLimit);
    },
    get chapterTotalPages() {
        let filtered = this.chapters.filter(c => !this.chapterSearch || c.chapter_number.toString().includes(this.chapterSearch) || (c.chapter_name && c.chapter_name.toLowerCase().includes(this.chapterSearch.toLowerCase())));
        return Math.ceil(filtered.length / this.chapterLimit);
    },
    bulkUrls: '',
    userModalOpen: false,
    editUserData: {},
    userActivity: { reading: [], bookmarks: [] },
    adMode: <?= get_ad_config()['ad_mode'] ?? 1 ?>,
    securityLock: <?= get_ad_config()['vpn_adblock_lock'] ?? 0 ?>,

    imagePath(path) {
        if (!path) return '../images/808080.png';
        if (path.toString().startsWith('http') || path.toString().startsWith('data:image')) return path;
        let cleanPath = path.toString().replace(/^\//, '');
        if (!cleanPath.startsWith('images/') && !cleanPath.startsWith('assets/')) {
            cleanPath = 'images/' + cleanPath;
        }
        return '../' + cleanPath;
    },

    init() {
        if (this.selectedMangaId) {
            this.loadChapters(this.selectedMangaId);
        }
        window.onpopstate = () => {
            const urlParams = new URLSearchParams(window.location.search);
            this.activeSection = urlParams.get('section') || 'dashboard';
        };
    },
    switchSection(section) {
        this.activeSection = section;
        const url = new URL(window.location);
        url.searchParams.set('section', section);
        window.history.pushState({}, '', url);
        this.sidebarOpen = false;
    },

    openAddManga() {
        this.editMangaData = { id: '', title: '', slug: '', author: '', description: '', status: 'ongoing', rating: 0, category: '', cover_image: '', background_image: '' };
        this.mangaModalOpen = true;
    },
    openEditManga(manga) {
        this.editMangaData = manga;
        this.mangaModalOpen = true;
    },
    notifications: [],
    addNotification(message, type = 'success') {
        const id = Date.now();
        this.notifications.push({ id, message, type });
        setTimeout(() => {
            this.notifications = this.notifications.filter(n => n.id !== id);
        }, 5000);
    },
    async deleteManga(id) {
        if (confirm('Permanently delete this node?')) {
            const formData = new FormData();
            formData.append('id', id);
            const res = await fetch('manga_actions.php?action=delete_manga', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                this.addNotification('Manga Purged Successfully');
                location.reload();
            }
        }
    },
    async deleteMangaData(id) {
        if (!id) return;
        if (confirm('Purge all data related to this node (Chapters, Hist, Bookmarks) except the node itself?')) {
            const formData = new FormData();
            formData.append('id', id);
            const res = await fetch('manga_actions.php?action=delete_manga_data', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                this.addNotification('Manga Data Purged Successfully');
            } else {
                this.addNotification('Data Purge Failed', 'error');
            }
        }
    },

    async loadChapters(mangaId) {
        this.selectedMangaId = mangaId;
        this.chapterPage = 1;
        this.chapterSearch = '';
        const res = await fetch('chapter_actions.php?action=get_chapters&manga_id=' + mangaId);
        this.chapters = await res.json();
        this.switchSection('chapters');
    },
    openAddChapter() {
        this.editChapterData = { id: '', manga_id: this.selectedMangaId, chapter_number: '', chapter_name: '', volume_id: '', images: [] };
        this.chapterModalOpen = true;
    },
    async openEditChapter(chap) {
        this.editChapterData = { ...chap, images: [] };
        this.bulkUrls = '';
        try {
            const res = await fetch('chapter_actions.php?action=get_chapter_images&chapter_id=' + chap.id);
            if (!res.ok) throw new Error('Data sync failure');
            const images = await res.json();
            this.editChapterData.images = images.map(img => img.image_url);
            this.chapterModalOpen = true;
        } catch (e) {
            this.addNotification('Failed to load chapter images', 'error');
        }
    },
    importBulkUrls() {
        if (!this.bulkUrls.trim()) return;
        const urls = this.bulkUrls.split(/\n|,/).map(u => u.trim()).filter(u => u);
        this.editChapterData.images = [...this.editChapterData.images, ...urls];
        this.bulkUrls = '';
    },
    addImageUrl() {
        this.editChapterData.images.push('');
    },
    removeImageUrl(index) {
        this.editChapterData.images.splice(index, 1);
    },
    moveImageUp(index) {
        if (index > 0) {
            const temp = this.editChapterData.images[index - 1];
            this.editChapterData.images[index - 1] = this.editChapterData.images[index];
            this.editChapterData.images[index] = temp;
        }
    },
    moveImageDown(index) {
        if (index < this.editChapterData.images.length - 1) {
            const temp = this.editChapterData.images[index + 1];
            this.editChapterData.images[index + 1] = this.editChapterData.images[index];
            this.editChapterData.images[index] = temp;
        }
    },
    async toggleMaintenance() {
        const res = await fetch('diagnostics.php?action=toggle_maintenance', { method: 'POST' });
        const data = await res.json();
        if (data.success) {
            this.maintenanceMode = data.active;
            this.addNotification(data.active ? 'Maintenance Mode ENABLED' : 'Maintenance Mode DISABLED');
        }
    },
    async deleteChapter(id) {
        if (confirm('Purge chapter?')) {
            const formData = new FormData();
            formData.append('id', id);
            await fetch('chapter_actions.php?action=delete_chapter', { method: 'POST', body: formData });
            this.loadChapters(this.selectedMangaId);
        }
    },
    async runDiagnostics() {
        this.isScanning = true;
        this.switchSection('corrupted');
        const res = await fetch('diagnostics.php?action=scan_corrupted');
        const data = await res.json();
        this.corruptedFiles = data.data;
        this.isScanning = false;
    },
    async promoteUser(id) {
        if (confirm('Authorize this identity for terminal management?')) {
            const formData = new FormData();
            formData.append('id', id);
            await fetch('diagnostics.php?action=promote_user', { method: 'POST', body: formData });
            location.reload();
        }
    },
    async openEditUser(user) {
        this.editUserData = user;
        this.userActivity = { reading: [], bookmarks: [] };
        this.userModalOpen = true;
        const res = await fetch(`user_actions.php?action=get_activity&id=${user.id}`);
        const data = await res.json();
        if (data.success) {
            this.userActivity = data.data;
        }
    },
    async saveUser() {
        const formData = new FormData();
        formData.append('action', 'save_user');
        formData.append('id', this.editUserData.id);
        formData.append('username', this.editUserData.username);
        formData.append('email', this.editUserData.email);
        const res = await fetch('user_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification('User Profile Updated');
            location.reload();
        } else {
            this.addNotification(data.error || 'Identity Sync Failed', 'error');
        }
    },
    async deleteUser(id) {
        if (confirm('CRITICAL: Purge this identity object entirely? All associated data will be lost.')) {
            const formData = new FormData();
            formData.append('action', 'delete_user');
            formData.append('id', id);
            const res = await fetch('user_actions.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                this.addNotification('User Purged');
                location.reload();
            } else {
                this.addNotification(data.error || 'Identity Purge Failed', 'error');
            }
        }
    },
    async triggerUniversalBroadcast() {
        this.addNotification('Initializing Social Broadcast...', 'info');
        try {
            const res = await fetch('broadcast_multi.php', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data.success) {
                if (data.count > 0) {
                    this.addNotification(`Broadcast Successful: ${data.count} items pushed to ${data.platforms.join(', ')}`);
                } else {
                    this.addNotification('No new chapters to broadcast today.', 'info');
                }
            } else {
                throw new Error(data.error || 'Transmission failed');
            }
        } catch (e) {
            this.addNotification('Broadcast Error: ' + e.message, 'error');
        }
    },
    async setAdMode(mode) {
        const formData = new FormData();
        formData.append('action', 'set_ad_mode');
        formData.append('mode', mode);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification(`Global Ad Mode: ${mode == 99 ? 'OFF' : 'Provider ' + mode}`);
            this.adMode = mode;
        }
    },
    async saveAds(specificForm = null) {
        const forms = specificForm ? [specificForm] : document.querySelectorAll('.ad-form');
        let anySuccess = false;
        for (let form of forms) {
            const formData = new FormData(form);
            const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) anySuccess = true;
        }
        if (anySuccess) this.addNotification('Ad nodes synchronized.');
    },
    async turnOffAllAds() {
        await this.setAdMode(99);
    },
    async toggleAd(adName, currentStatus) {
        const formData = new FormData();
        formData.append('action', 'toggle_ad');
        formData.append('ad_name', adName);
        formData.append('status', currentStatus ? 1 : 0);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification(`${adName} is now ${currentStatus ? 'ENABLED' : 'DISABLED'}`);
        }
    },
    async toggleSecurityLock() {
        const newStatus = this.securityLock ? 0 : 1;
        const formData = new FormData();
        formData.append('action', 'toggle_detection');
        formData.append('status', newStatus);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.securityLock = newStatus;
            this.addNotification(`Security Shield: ${newStatus ? 'ON' : 'OFF'}`);
        }
    },
    async addAdSlot() {
        const slotName = prompt('Enter a unique name for the new Ad Slot (e.g. Header_Ad):');
        if (!slotName) return;
        const formData = new FormData();
        formData.append('action', 'add_slot');
        formData.append('slot_name', slotName);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification('New Ad Slot established. Reloading...');
            location.reload();
        } else {
            this.addNotification(data.error || 'Failed to create slot', 'error');
        }
    },
    async deleteAdSlot(slotName) {
        const formData = new FormData();
        formData.append('action', 'delete_slot');
        formData.append('slot_name', slotName);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification('Ad Slot purged. Reloading...');
            location.reload();
        } else {
            this.addNotification(data.error || 'Failed to purge slot', 'error');
        }
    },
    async addProvider() {
        const formData = new FormData();
        formData.append('action', 'add_provider');
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification('New Global Provider Slot Established');
            location.reload();
        }
    },
    async deleteProvider(idx) {
        const formData = new FormData();
        formData.append('action', 'delete_provider');
        formData.append('index', idx);
        const res = await fetch('ad_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            this.addNotification('Provider Purged and Re-indexed');
            location.reload();
        }
    }
}">
    <div class="flex min-h-screen neural-grid relative">
        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-40 md:hidden"></div>

        <!-- Sidebar -->
        <aside class="w-72 sidebar fixed h-full z-50 transform transition-transform duration-300 ease-in-out md:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="p-10">
                <a href="../" class="flex flex-col mb-16 group text-white">
                    <span class="text-[8px] font-black tracking-[0.6em] text-white mb-3">ADMIN DASHBOARD V1.0</span>
                    <span class="text-3xl font-black tracking-tighter text-white">MANGALIT</span>
                </a>
                
                <nav class="space-y-2">
                    <button @click="switchSection('dashboard')" :class="{'active': activeSection === 'dashboard'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase">
                        <i class="fas fa-network-wired w-5 text-sm text-white transition-colors"></i> Dashboard
                    </button>
                    <button @click="switchSection('manga')" :class="{'active': activeSection === 'manga'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase">
                        <i class="fas fa-database w-5 text-sm text-white transition-colors"></i> Manga Management
                    </button>
                    <button @click="switchSection('users')" :class="{'active': activeSection === 'users'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase">
                        <i class="fas fa-fingerprint w-5 text-sm text-white transition-colors"></i> User Directory
                    </button>
                    <div class="pt-12 pb-4 px-6 text-[8px] font-black text-white uppercase tracking-[0.4em]">Maintenance & Tools</div>
                    <button @click="runDiagnostics()" :class="{'active': activeSection === 'corrupted'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase group">
                        <i class="fas fa-virus-slash w-5 text-sm text-white transition-colors"></i> Corrupted Files
                    </button>
                    <button @click="activeSection = 'ui_presets'; switchSection('ui_presets')" :class="{'active': activeSection === 'ui_presets'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase group">
                        <i class="fas fa-images w-5 text-sm text-white transition-colors"></i> UI_Presets
                    </button>
                    <button @click="switchSection('ads')" :class="{'active': activeSection === 'ads'}" class="w-full text-left px-6 py-5 rounded-xl nav-item flex items-center gap-4 text-[10px] uppercase group">
                        <i class="fas fa-ad w-5 text-sm text-white transition-colors"></i> Ad Management
                    </button>
                </nav>
            </div>
            
            <div class="absolute bottom-0 w-full p-10 bg-[#050505] border-t border-white/[0.03]">
                <div class="flex items-center gap-5 mb-10">
                    <div class="w-14 h-14 rounded-2xl bg-zinc-900 border border-white/10 flex items-center justify-center shadow-lg overflow-hidden group">
                        <img src="<?= htmlspecialchars($admin_profile_pic) ?>" alt="Admin" class="w-full h-full object-cover group-hover:scale-110 transition-transform" onerror="this.onerror=null;this.src='<?= htmlspecialchars($default_avatar) ?>'">
                    </div>
                    <div class="flex-1 overflow-hidden">
                        <p class="text-[11px] font-black truncate uppercase tracking-tight text-white"><?= $_SESSION['username'] ?></p>
                        <p class="text-[7px] text-red-500 font-black uppercase tracking-[0.4em] mt-1">ADMINISTRATOR</p>
                    </div>
                </div>
                <a href="../logout.php" class="flex items-center gap-3 text-white hover:text-red-600 text-[8px] font-black uppercase tracking-[0.5em] transition-all">
                    <i class="fas fa-power-off"></i> Logout
                </a>
            </div>

        </aside>


        <!-- Main Content -->
        <main class="flex-1 w-full md:ml-72 p-6 md:p-16 transition-all duration-300">
            <!-- Dashboard -->
            <div x-show="activeSection === 'dashboard'" x-cloak>
                <header class="mb-10 md:mb-16 flex flex-col md:flex-row md:justify-between items-start md:items-center gap-6">
                    <div class="flex items-center gap-4 w-full md:w-auto">
                        <button @click="sidebarOpen = true" class="md:hidden text-white/70 hover:text-white p-2 border border-white/10 rounded-xl bg-white/[0.02]">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <div>
                            <div class="flex items-center gap-4 text-white mb-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                                <span class="text-[10px] font-black uppercase tracking-widest text-white">Admin Session Active</span>
                            </div>
                            <h1 class="text-3xl md:text-5xl font-black tracking-tighter text-white">Dashboard Overview</h1>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <button @click="toggleSecurityLock()" 
                                :class="!!securityLock ? 'bg-red-600/20 border-red-500/50 text-red-500 shadow-[0_0_30px_rgba(239,68,68,0.2)]' : 'bg-green-600/10 border-green-500/20 text-green-500'" 
                                class="px-8 py-4 rounded-3xl border text-[10px] font-black uppercase tracking-[0.2em] transition-all flex items-center gap-3">
                            <i class="fas" :class="!!securityLock ? 'fa-shield-halved' : 'fa-shield-blank'"></i>
                            <span x-text="!!securityLock ? 'AdBlock/VPN Shield: ON' : 'AdBlock/VPN Shield: OFF'"></span>
                        </button>
                        <button @click="toggleMaintenance()" 
                                class="px-8 py-4 flex items-center gap-4 rounded-3xl border transition-all text-white"
                                :class="maintenanceMode ? 'bg-red-600/20 border-red-600 text-red-500 shadow-[0_0_30px_rgba(239,68,68,0.2)]' : 'bg-white/[0.02] border-white/10 hover:bg-white/10'">
                            <i class="fas fa-lock" x-show="maintenanceMode"></i>
                            <i class="fas fa-globe" x-show="!maintenanceMode"></i>
                            <div class="text-left font-black uppercase tracking-[0.2em] text-[10px]">
                                <span x-text="maintenanceMode ? 'Maintenance ON' : 'Maintenance OFF'"></span>
                                <span class="block text-[7px] font-bold opacity-50 mt-1" x-text="maintenanceMode ? 'Traffic blocked' : 'Traffic flowing'"></span>
                            </div>
                            <div class="w-10 h-6 rounded-full ml-4 p-1 relative transition-colors"
                                 :class="maintenanceMode ? 'bg-red-500' : 'bg-white/20'">
                                <div class="w-4 h-4 rounded-full bg-white absolute top-1 transition-all"
                                     :class="maintenanceMode ? 'right-1' : 'left-1'"></div>
                            </div>
                        </button>
                    </div>
                </header>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group hover:scale-[1.02] active:scale-[0.98] transition-all glass-stat neural-border">
                        <div class="absolute -top-10 -right-10 w-40 h-40 bg-red-600/5 rounded-full blur-[80px] group-hover:bg-red-600/10 transition-all"></div>
                        <p class="text-white text-[9px] font-black uppercase tracking-[0.4em] mb-12">Manga Count</p>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-6xl font-black tracking-tighter mb-3 text-white"><?= number_format($total_mangas) ?></p>
                                <p class="text-[10px] text-white font-bold uppercase tracking-widest">Total Mangas</p>
                            </div>
                            <div class="w-14 h-14 rounded-2xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-white group-hover:text-red-500 transition-colors">
                                <i class="fas fa-book text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group hover:scale-[1.02] active:scale-[0.98] transition-all glass-stat neural-border text-zinc-100">
                         <div class="absolute -top-10 -right-10 w-40 h-40 bg-blue-600/5 rounded-full blur-[80px] group-hover:bg-blue-600/10 transition-all"></div>
                        <p class="text-white text-[9px] font-black uppercase tracking-[0.4em] mb-12">Chapter Count</p>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-6xl font-black tracking-tighter mb-3 text-white"><?= number_format($total_chapters) ?></p>
                                <p class="text-[10px] text-white font-bold uppercase tracking-widest">Total Chapters</p>
                            </div>
                            <div class="w-14 h-14 rounded-2xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-white group-hover:text-blue-500 transition-colors">
                                <i class="fas fa-layer-group text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group hover:scale-[1.02] active:scale-[0.98] transition-all glass-stat neural-border">
                         <div class="absolute -top-10 -right-10 w-40 h-40 bg-purple-600/5 rounded-full blur-[80px] group-hover:bg-purple-600/10 transition-all"></div>
                        <p class="text-white text-[9px] font-black uppercase tracking-[0.4em] mb-12">User Count</p>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-6xl font-black tracking-tighter mb-3 text-white"><?= number_format($total_users) ?></p>
                                <p class="text-[10px] text-white font-bold uppercase tracking-widest">Total Users</p>
                            </div>
                            <div class="w-14 h-14 rounded-2xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-white group-hover:text-purple-500 transition-colors">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group hover:scale-[1.02] active:scale-[0.98] transition-all glass-stat neural-border">
                         <div class="absolute -top-10 -right-10 w-40 h-40 bg-green-600/5 rounded-full blur-[80px] group-hover:bg-green-600/10 transition-all"></div>
                        <p class="text-white text-[9px] font-black uppercase tracking-[0.4em] mb-12">Total Traffic</p>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-6xl font-black tracking-tighter mb-3 text-white"><?= number_format($total_views / 1000, 1) ?>K</p>
                                <p class="text-[10px] text-white font-bold uppercase tracking-widest">Total Views</p>
                            </div>
                            <div class="w-14 h-14 rounded-2xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-white group-hover:text-green-500 transition-colors">
                                <i class="fas fa-bolt text-xl"></i>
                            </div>
                        </div>
                </div>
            </div>

            <!-- Latest Activity Internal Feed -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 mt-16">
                    <!-- Latest Manga -->
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group glass-stat neural-border">
                        <div class="flex items-center justify-between mb-8 pb-4 border-b border-white/5">
                            <h2 class="text-xs font-black uppercase tracking-[0.4em] text-white">Latest Added Manga</h2>
                            <i class="fas fa-plus-circle text-red-500 text-[10px] animate-pulse"></i>
                        </div>
                        <div class="space-y-6">
                            <?php while($lm = $latest_mangas->fetch_assoc()): ?>
                            <div class="flex items-center gap-6 p-4 rounded-2xl bg-white/[0.02] border border-white/[0.05] hover:bg-white/[0.05] transition-all group/item">
                                <div class="w-12 h-16 rounded-lg overflow-hidden border border-white/10 flex-shrink-0">
                                    <img src="<?= format_admin_image($lm['cover_image']) ?>" class="w-full h-full object-cover group-hover/item:scale-110 transition-transform" onerror="this.src='../images/808080.png'">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-black uppercase text-white truncate"><?= htmlspecialchars($lm['title']) ?></p>
                                    <p class="text-[7px] text-zinc-500 font-bold uppercase tracking-widest mt-1">Manga ID: <?= $lm['id'] ?></p>
                                </div>
                                <a href="../<?= htmlspecialchars($lm['slug']) ?>" target="_blank" class="w-10 h-10 rounded-xl bg-white/[0.05] flex items-center justify-center text-[10px] text-white hover:bg-red-600 transition-colors">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- Latest Chapters -->
                    <div class="card p-10 rounded-[2.5rem] relative overflow-hidden group glass-stat neural-border">
                        <div class="flex items-center justify-between mb-8 pb-4 border-b border-white/5">
                            <h2 class="text-xs font-black uppercase tracking-[0.4em] text-white">Latest Chapters</h2>
                            <i class="fas fa-bolt text-blue-500 text-[10px] animate-pulse"></i>
                        </div>
                        <div class="space-y-6">
                            <?php while($lc = $latest_chapters->fetch_assoc()): ?>
                            <div class="flex items-center gap-6 p-4 rounded-2xl bg-white/[0.02] border border-white/[0.05] hover:bg-white/[0.05] transition-all group/item">
                                <div class="w-12 h-12 rounded-xl bg-blue-600/10 flex items-center justify-center text-blue-500 border border-blue-500/20">
                                    <?= $lc['chapter_number'] ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-black uppercase text-white truncate"><?= htmlspecialchars($lc['manga_title']) ?></p>
                                    <p class="text-[8px] text-zinc-400 font-medium truncate mt-1"><?= htmlspecialchars($lc['chapter_name'] ?: 'Chapter '.$lc['chapter_number']) ?></p>
                                </div>
                                <div class="text-[7px] text-zinc-500 font-bold uppercase tracking-widest whitespace-nowrap">
                                    Chapter ID: <?= $lc['id'] ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <!-- Broadcast Panel -->
                <div class="mt-16 card p-10 rounded-[2.5rem] relative overflow-hidden group glass-stat neural-border">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-indigo-600/5 rounded-full blur-[80px]"></div>
                    <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-red-600/5 rounded-full blur-[80px]"></div>
                    
                    <h2 class="text-xl font-black uppercase tracking-widest text-white mb-8 border-b border-white/10 pb-4">Social Media Broadcast</h2>
                    <div class="flex flex-col gap-6">
                        <!-- Universal One-Click Broadcast -->
                        <button @click="triggerUniversalBroadcast()" class="w-full px-8 py-8 bg-gradient-to-r from-red-600 to-indigo-600 hover:from-red-500 hover:to-indigo-500 text-white font-black uppercase tracking-[0.4em] text-xs rounded-3xl transition-all border border-white/10 flex items-center justify-center shadow-[0_0_50px_rgba(239,68,68,0.2)] hover:shadow-[0_0_70px_rgba(239,68,68,0.4)] transform hover:-translate-y-1">
                            <i class="fas fa-tower-broadcast mr-4 text-xl"></i> Universal Multi-Platform Broadcast
                        </button>

                        <div class="flex flex-col sm:flex-row gap-6">
                            <button onclick="window.open('send_discord_notification.php', '_blank')" class="flex-1 px-8 py-6 bg-indigo-600/10 hover:bg-indigo-600 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-indigo-500/30 hover:border-indigo-500 flex items-center justify-center">
                                <i class="fab fa-discord mr-3 text-lg"></i> Discord Only
                            </button>
                            <button onclick="window.open('send_pinterest_notification.php', '_blank')" class="flex-1 px-8 py-6 bg-red-600/10 hover:bg-red-600 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-red-500/30 hover:border-red-500 flex items-center justify-center">
                                <i class="fab fa-pinterest mr-3 text-lg"></i> Pinterest Only
                            </button>
                            <button onclick="const slug = document.getElementById('shareSlugInput').value; if(slug) { window.open('https://t.me/share/url?url=https://mangalit.org/share.php?slug=' + slug, '_blank'); } else { alert('Enter Slug First'); }" class="flex-1 px-8 py-6 bg-sky-600/10 hover:bg-sky-600 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-sky-500/30 hover:border-sky-500 flex items-center justify-center">
                                <i class="fab fa-telegram mr-3 text-lg"></i> Telegram Share
                            </button>
                            <button onclick="const slug = document.getElementById('shareSlugInput').value; if(slug) { window.open('https://www.reddit.com/submit?url=https://mangalit.org/share.php?slug=' + slug, '_blank'); } else { alert('Enter Slug First'); }" class="flex-1 px-8 py-6 bg-orange-600/10 hover:bg-orange-600 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-orange-500/30 hover:border-orange-500 flex items-center justify-center">
                                <i class="fab fa-reddit mr-3 text-lg"></i> Reddit
                            </button>
                            <button onclick="const slug = document.getElementById('shareSlugInput').value; if(slug) { window.open('http://digg.com/submit?url=https://mangalit.org/share.php?slug=' + slug, '_blank'); } else { alert('Enter Slug First'); }" class="flex-1 px-8 py-6 bg-zinc-600/10 hover:bg-zinc-600 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-zinc-500/30 hover:border-zinc-500 flex items-center justify-center">
                                <i class="fab fa-digg mr-3 text-lg"></i> Digg
                            </button>
                             <button onclick="const slug = document.getElementById('shareSlugInput').value; if(slug) { window.open('http://www.tumblr.com/share/link?url=https://mangalit.org/share.php?slug=' + slug, '_blank'); } else { alert('Enter Slug First'); }" class="flex-1 px-8 py-6 bg-slate-700/10 hover:bg-slate-700 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all border border-slate-500/30 hover:border-slate-500 flex items-center justify-center">
                                <i class="fab fa-tumblr mr-3 text-lg"></i> Tumblr
                            </button>
                        </div>

                        <div class="p-6 bg-white/[0.02] border border-white/5 rounded-3xl">
                             <label class="block text-[8px] font-black uppercase tracking-[0.4em] text-zinc-500 mb-4 ml-2">Manga Sharing Hub</label>
                             <div class="flex flex-col sm:flex-row gap-4">
                                <div class="flex-1 relative group">
                                    <i class="fas fa-link absolute left-4 top-1/2 -translate-y-1/2 text-zinc-500 group-hover:text-white transition-colors"></i>
                                    <input type="text" placeholder="Slug to Share..." id="shareSlugInput" class="w-full bg-black/40 border border-white/10 rounded-xl pl-12 pr-4 py-4 text-[10px] font-black uppercase tracking-widest text-white outline-none focus:border-white/30 transition-all">
                                </div>
                                <button onclick="const slug = document.getElementById('shareSlugInput').value; if(slug) { window.open('../share.php?slug=' + slug, '_blank'); } else { alert('Enter Slug First'); }" class="px-10 py-4 bg-white text-black hover:bg-zinc-200 font-black uppercase tracking-[0.2em] text-[9px] rounded-xl transition-all flex items-center justify-center whitespace-nowrap">
                                    <i class="fas fa-external-link-alt mr-2"></i> Launch Share Page
                                </button>
                             </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Library -->
            <div x-show="activeSection === 'manga'" x-cloak>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-16 gap-8 text-white">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = true" class="md:hidden w-10 h-10 border border-white/10 rounded-xl bg-white/[0.02] flex items-center justify-center">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div>
                            <h1 class="text-3xl md:text-5xl font-black tracking-tighter">MANGA LIST</h1>
                            <p class="text-white mt-1 md:mt-2 font-black uppercase tracking-[0.3em] text-[10px]">Manage Manga Library</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-6 w-full md:w-auto">
                        <div class="relative flex-1 md:w-80 group">
                            <i class="fas fa-search absolute left-6 top-1/2 -translate-y-1/2 text-white group-focus-within:text-red-500 transition-colors"></i>
                            <input type="text" x-model="mangaSearch" placeholder="Search mangas..." class="w-full bg-white/[0.01] border border-white/10 rounded-2xl pl-16 pr-6 py-5 outline-none text-[10px] font-black uppercase tracking-widest focus:border-red-500/30 transition-all text-white placeholder-white">
                        </div>
                        <button @click="openAddManga()" class="px-10 py-5 bg-red-600 hover:bg-red-500 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl transition-all shadow-[0_0_40px_rgba(239,68,68,0.2)] active:scale-95 whitespace-nowrap">
                            <i class="fas fa-plus-circle mr-3"></i> Add Manga
                        </button>
                    </div>
                </div>



                <div class="card rounded-[3rem] overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-white/[0.02] text-[10px] font-black uppercase tracking-[0.4em] text-white border-b border-white/[0.05]">
                            <tr>
                                <th class="px-12 py-8 text-left">Manga Info</th>
                                <th class="px-12 py-8 text-left">Status</th>
                                <th class="px-12 py-8 text-right">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-white/[0.02]">
                            <?php
                            $mangas = $conn->query("SELECT m.*, (SELECT COUNT(*) FROM chapters WHERE manga_id = m.id) as chapter_count FROM mangas m ORDER BY m.id DESC LIMIT $limit OFFSET $manga_offset");
                            while ($m = $mangas->fetch_assoc()):
                                $m_json = json_encode($m);
                            ?>
                            <tr class="hover:bg-white/[0.01] group transition-all" x-show="mangaSearch === '' || '<?= strtolower(addslashes($m['title'])) ?>'.includes(mangaSearch.toLowerCase())">

                                <td class="px-12 py-8 text-left">
                                    <div class="flex items-center gap-8">
                                        <div class="w-16 h-24 rounded-2xl bg-zinc-900 border border-white/5 shadow-2xl overflow-hidden relative group">
                                            <img src="<?= format_admin_image($m['cover_image']) ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-125" onerror="this.src='../images/808080.png'">
                                            <div class="absolute inset-0 bg-gradient-to-t from-black via-transparent to-transparent opacity-60"></div>
                                        </div>
                                        <div class="flex flex-col gap-1">
                                            <span @click="loadChapters(<?= $m['id'] ?>)" class="text-lg font-black tracking-tight cursor-pointer hover:text-red-500 transition-colors uppercase text-white"><?= htmlspecialchars($m['title'] ?? '') ?></span>
                                            <div class="flex items-center gap-3">
                                                <span class="text-[10px] text-white font-bold uppercase tracking-[0.2em]">ID: <?= $m['id'] ?></span>
                                                <span class="w-1 h-1 rounded-full bg-white"></span>
                                                <span class="text-[10px] text-white font-bold uppercase tracking-[0.2em]"><?= htmlspecialchars($m['author'] ?? 'ANON') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-12 py-8 text-left">
                                    <div class="flex items-center gap-4">
                                        <span class="px-3 py-1.5 rounded-lg text-[9px] font-black uppercase tracking-[0.2em] border <?= $m['status'] === 'ongoing' ? 'bg-blue-500/10 text-white border-blue-500/30' : 'bg-green-500/10 text-white border-green-500/30' ?>">
                                            <?= $m['status'] ?>
                                        </span>
                                        <span class="text-[10px] text-white font-bold uppercase tracking-[0.2em]"><?= $m['chapter_count'] ?> Chapters</span>
                                    </div>
                                </td>
                                <td class="px-12 py-8 text-right font-black uppercase tracking-widest">
                                    <div class="flex justify-end gap-2 transition-all">
                                        <a href="../<?= $m['slug'] ?>" target="_blank" class="w-11 h-11 flex items-center justify-center bg-zinc-900 border border-white/20 rounded-xl text-white hover:text-white hover:border-white/40 transition-all" title="View Node"><i class="fas fa-external-link text-[12px]"></i></a>
                                        <button @click='openEditManga(<?= htmlspecialchars($m_json, ENT_QUOTES) ?>)' class="w-11 h-11 flex items-center justify-center bg-zinc-900 border border-white/20 rounded-xl text-white hover:text-red-500 hover:border-red-500/40 transition-all" title="Edit Manga"><i class="fas fa-sliders-h text-[12px]"></i></button>
                                        <button @click="loadChapters(<?= $m['id'] ?>)" class="w-11 h-11 flex items-center justify-center bg-zinc-900 border border-white/20 rounded-xl text-white hover:text-blue-400 hover:border-blue-400/40 transition-all" title="Manage Chapters"><i class="fas fa-database text-[12px]"></i></button>
                                        <button @click="deleteManga(<?= $m['id'] ?>)" class="w-11 h-11 flex items-center justify-center bg-zinc-900 border border-white/20 rounded-xl text-white hover:text-red-500 hover:bg-red-500/20 transition-all" title="Delete Manga"><i class="fas fa-trash-alt text-[12px]"></i></button>
                                    </div>
                                </td>


                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Manga Pagination -->
                <?php if ($manga_total_pages > 1): ?>
                <div class="flex items-center justify-center gap-4 mt-12 pb-16">
                    <?php if ($manga_page > 1): ?>
                        <a href="?section=manga&m_p=<?= $manga_page - 1 ?>" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <div class="flex items-center gap-2 px-6 py-3 rounded-2xl bg-white/[0.02] border border-white/10">
                        <span class="text-[10px] font-black uppercase tracking-widest text-white"><?= $manga_page ?> / <?= $manga_total_pages ?> PAGES</span>
                    </div>

                    <?php if ($manga_page < $manga_total_pages): ?>
                        <a href="?section=manga&m_p=<?= $manga_page + 1 ?>" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Chapters View -->
            <div x-show="activeSection === 'chapters'" x-cloak>
                 <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-16 gap-6">
                    <div class="flex items-center gap-4 md:gap-8">
                        <button @click="sidebarOpen = true" class="md:hidden w-10 h-10 border border-white/10 rounded-xl bg-white/[0.02] flex items-center justify-center text-white">
                            <i class="fas fa-bars"></i>
                        </button>
                        <button @click="activeSection = 'manga'" class="w-10 h-10 md:w-14 md:h-14 rounded-xl md:rounded-3xl bg-zinc-900 border border-white/5 flex items-center justify-center text-white hover:text-white transition-all shadow-2xl">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <div>
                            <h1 class="text-2xl md:text-5xl font-black tracking-tighter uppercase italic text-white flex-wrap">CHAPTER LIST</h1>
                            <p class="text-white mt-1 md:mt-2 font-black uppercase tracking-[0.3em] text-[8px] md:text-[10px]">Manage manga chapters</p>
                        </div>
                    </div>
                    <div class="relative w-full md:w-96 group">
                        <i class="fas fa-search absolute left-6 top-1/2 -translate-y-1/2 text-white group-focus-within:text-red-500 transition-colors"></i>
                        <input type="text" x-model="chapterSearch" placeholder="Filter Sequentials..." class="w-full bg-white/[0.01] border border-white/10 rounded-2xl pl-16 pr-6 py-5 outline-none text-[10px] font-black uppercase tracking-[0.2em] focus:border-red-600/30 transition-all text-white placeholder-white">
                    </div>
                    <button @click="openAddChapter()" class="w-full md:w-auto px-6 md:px-10 py-4 md:py-5 bg-red-600 hover:bg-red-500 text-white font-black uppercase tracking-[0.2em] text-[10px] rounded-2xl md:rounded-3xl transition-all active:scale-95 text-center">
                                <i class="fas fa-layer-plus mr-2"></i> Add Chapter
                            </button>
                </div>

                <div class="card rounded-2xl md:rounded-[3rem] overflow-x-auto shadow-2xl">
                    <table class="w-full min-w-[500px]">
                        <thead class="bg-white/[0.02] text-[10px] font-black uppercase tracking-[0.4em] text-white border-b border-white/[0.05]">
                            <tr>
                                <th class="px-6 md:px-12 py-6 md:py-8 text-left">Chapter Number</th>
                                <th class="px-6 md:px-12 py-6 md:py-8 text-left">Upload Date</th>
                                <th class="px-6 md:px-12 py-6 md:py-8 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.02]">
                            <template x-for="chap in paginatedChapters" :key="chap.id">
                                <tr class="hover:bg-white/[0.01] transition-all group">
                                    <td class="px-12 py-8 text-left">
                                        <div class="flex flex-col">
                                            <span class="text-lg font-black tracking-tight uppercase text-white" x-text="'CHAPTER ' + chap.chapter_number"></span>
                                            <span class="text-[10px] text-white font-black uppercase tracking-[0.2em]" x-text="chap.chapter_name || 'Untitled'"></span>
                                        </div>
                                    </td>
                                    <td class="px-12 py-8 text-left">
                                        <span class="text-[10px] font-black text-white uppercase tracking-widest italic" x-text="chap.upload_date"></span>
                                    </td>
                                    <td class="px-12 py-8 text-right">
                                        <div class="flex justify-end gap-2 transition-all">
                                            <button @click="openEditChapter(chap)" class="w-12 h-12 flex items-center justify-center bg-zinc-900/50 hover:bg-white/10 rounded-2xl text-white hover:text-white border border-white/5 transition-all" title="Configure"><i class="fas fa-edit"></i></button>
                                            <button @click="deleteChapter(chap.id)" class="w-12 h-12 flex items-center justify-center bg-zinc-900/50 hover:bg-red-600 rounded-2xl text-white hover:text-white border border-white/5 transition-all"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="chapters.length === 0">
                                <tr>
                                    <td colspan="3" class="px-12 py-20 text-center">
                                        <i class="fas fa-box-open text-3xl text-white mb-4 block"></i>
                                        <p class="text-[10px] text-white font-black uppercase tracking-[0.3em]">No chapters detected</p>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Chapter Pagination -->
                <div x-show="chapterTotalPages > 1" class="flex items-center justify-center gap-4 mt-12 pb-16">
                    <button @click="chapterPage > 1 && chapterPage--" :disabled="chapterPage === 1" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all disabled:opacity-20" :class="chapterPage === 1 ? 'cursor-not-allowed' : 'cursor-pointer'"><i class="fas fa-chevron-left"></i></button>
                    
                    <div class="flex items-center gap-2 px-6 py-3 rounded-2xl bg-white/[0.02] border border-white/10">
                        <span class="text-[10px] font-black uppercase tracking-widest text-white" x-text="chapterPage + ' / ' + chapterTotalPages + ' PAGES'"></span>
                    </div>

                    <button @click="chapterPage < chapterTotalPages && chapterPage++" :disabled="chapterPage === chapterTotalPages" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all disabled:opacity-20" :class="chapterPage === chapterTotalPages ? 'cursor-not-allowed' : 'cursor-pointer'"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>

            <!-- Users Profile -->
            <div x-show="activeSection === 'users'" x-cloak>
                <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-16 gap-8">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = true" class="md:hidden w-10 h-10 border border-white/10 rounded-xl bg-white/[0.02] flex items-center justify-center text-white">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div>
                            <h1 class="text-3xl md:text-5xl font-black tracking-tighter uppercase italic text-white flex-wrap">USER DIRECTORY</h1>
                            <p class="text-white mt-1 md:mt-2 font-black uppercase tracking-[0.3em] md:tracking-[0.5em] text-[10px]">User Management</p>
                        </div>
                    </div>
                    <div class="relative w-full md:w-96 group">
                        <i class="fas fa-id-badge absolute left-6 top-1/2 -translate-y-1/2 text-white group-focus-within:text-red-600 transition-colors"></i>
                        <input type="text" x-model="userSearch" placeholder="Search Users..." class="w-full bg-white/[0.01] border border-white/10 rounded-2xl pl-16 pr-6 py-5 outline-none text-[10px] font-black uppercase tracking-[0.2em] focus:border-red-600/30 transition-all text-white placeholder-white">
                    </div>
                </div>

                <div class="card rounded-2xl md:rounded-[3rem] overflow-x-auto">
                    <table class="w-full min-w-[600px]">
                        <thead class="bg-white/[0.02] text-[10px] font-black uppercase tracking-[0.5em] text-white border-b border-white/[0.05]">
                            <tr>
                                <th class="px-6 md:px-12 py-6 md:py-10 text-left">User Profile</th>
                                <th class="px-6 md:px-12 py-6 md:py-10 text-left">Permissions</th>
                                <th class="px-6 md:px-12 py-6 md:py-10 text-right">User Commands</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.02]">
                            <?php
                            $users = $conn->query("SELECT * FROM users ORDER BY id DESC LIMIT $limit OFFSET $user_offset");
                            while ($u = $users->fetch_assoc()):
                            ?>
                            <tr class="hover:bg-red-600/[0.02] group transition-all" x-show="userSearch === '' || '<?= strtolower(addslashes($u['username'])) ?>'.includes(userSearch.toLowerCase()) || '<?= strtolower(addslashes($u['email'])) ?>'.includes(userSearch.toLowerCase())">
                                <td class="px-12 py-10">
                                    <div class="flex items-center gap-7">
                                        <div class="w-14 h-14 rounded-2xl bg-zinc-900 border border-white/10 flex items-center justify-center shadow-2xl relative">
                                            <img src="<?= format_admin_image($u['profile_picture']) ?>" class="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all" onerror="this.src='../images/favicon.png'">
                                            <div class="absolute inset-0 border border-white/5 rounded-2xl pointer-events-none"></div>
                                        </div>
                                        <div class="flex flex-col gap-1">
                                            <span class="text-base font-black tracking-tighter uppercase text-white"><?= htmlspecialchars($u['username']) ?></span>
                                            <span class="text-[9px] text-white font-black uppercase tracking-[0.2em]"><?= htmlspecialchars($u['email']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-12 py-10">
                                    <span class="px-4 py-1.5 rounded-lg text-[8px] font-black uppercase tracking-[0.3em] <?= $u['is_admin'] ? 'bg-red-600/20 text-white border border-red-600/30' : 'bg-white/[0.05] text-white border border-white/10' ?>">
                                        <?= $u['is_admin'] ? 'ROOT_USER' : 'IDENTIFIED' ?>
                                    </span>
                                </td>
                                <td class="px-12 py-10 text-right">
                                    <div class="flex justify-end gap-5">
                                        <?php if (!$u['is_admin']): ?>
                                            <button @click="promoteUser(<?= $u['id'] ?>)" class="text-[9px] font-black uppercase tracking-[0.3em] text-white hover:text-red-500 transition-all font-bold">Promote Admin</button>
                                        <?php else: ?>
                                            <i class="fas fa-shield-check text-white text-lg"></i>
                                        <?php endif; ?>
                                        <button @click='openEditUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)' class="text-white hover:text-red-500 transition-colors"><i class="fas fa-edit"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- User Pagination -->
                <?php if ($user_total_pages > 1): ?>
                <div class="flex items-center justify-center gap-4 mt-12 pb-16">
                    <?php if ($user_page > 1): ?>
                        <a href="?section=users&u_p=<?= $user_page - 1 ?>" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <div class="flex items-center gap-2 px-6 py-3 rounded-2xl bg-white/[0.02] border border-white/10">
                        <span class="text-[10px] font-black uppercase tracking-widest text-white"><?= $user_page ?> / <?= $user_total_pages ?> PAGES</span>
                    </div>

                    <?php if ($user_page < $user_total_pages): ?>
                        <a href="?section=users&u_p=<?= $user_page + 1 ?>" class="w-12 h-12 flex items-center justify-center rounded-2xl bg-white/[0.02] border border-white/10 text-white hover:bg-white/10 transition-all"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>


            <!-- Diagnostics -->
            <div x-show="activeSection === 'corrupted'" x-cloak>
                <header class="mb-10 md:mb-16 flex items-center gap-4 text-white">
                    <button @click="sidebarOpen = true" class="md:hidden w-10 h-10 border border-white/10 rounded-xl bg-white/[0.02] flex items-center justify-center">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h1 class="text-3xl md:text-5xl font-black tracking-tighter uppercase text-white flex-wrap">DIAGNOSTICS</h1>
                        <p class="mt-1 md:mt-2 font-black uppercase tracking-[0.3em] text-[8px] md:text-[10px]">Identifying missing or broken image files</p>
                    </div>
                </header>

                <div x-show="isScanning" class="py-20 text-center flex flex-col items-center justify-center min-h-[40vh]">
                    <div class="w-20 h-20 border-4 border-zinc-900 border-t-white rounded-full animate-spin mx-auto mb-8"></div>
                    <p class="text-[10px] font-black uppercase tracking-[0.4em] text-white animate-pulse">Analyzing neural sectors...</p>
                </div>

                <div x-show="!isScanning" class="card rounded-[3rem] overflow-hidden">
                    <table class="w-full" x-show="corruptedFiles.length > 0">
                        <thead class="bg-white/[0.02] text-[10px] font-black uppercase tracking-[0.4em] text-white border-b border-white/[0.05]">
                            <tr>
                                <th class="px-12 py-8 text-left">Type</th>
                                <th class="px-12 py-8 text-left">Name</th>
                                <th class="px-12 py-8 text-left">File Path</th>
                                <th class="px-12 py-8 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.02]">
                            <template x-for="item in corruptedFiles" :key="item.id + item.type">
                                <tr>
                                    <td class="px-12 py-8 text-left">
                                        <span class="text-[9px] font-black uppercase tracking-widest text-white" x-text="item.type"></span>
                                    </td>
                                    <td class="px-12 py-8 text-left">
                                        <span class="text-sm font-black uppercase tracking-tight text-white" x-text="item.title"></span>
                                    </td>
                                    <td class="px-12 py-8 text-left">
                                        <span class="text-[9px] text-white font-bold" x-text="item.path"></span>
                                    </td>
                                    <td class="px-12 py-8 text-right">
                                        <span class="text-[10px] text-white font-black uppercase tracking-widest">ERROR_404</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>

                    </table>
                    <div x-show="corruptedFiles.length === 0" class="py-24 text-center">
                        <i class="fas fa-check-double text-4xl text-white mb-6 block"></i>
                        <p class="text-[10px] text-white font-black uppercase tracking-[0.4em]">All files verified. No issues found.</p>
                    </div>
                </div>
            </div>

            <!-- UI Presets Section -->
            <div x-show="activeSection === 'ui_presets'" x-cloak>
                <header class="mb-10 md:mb-16 flex flex-col md:flex-row md:justify-between items-start md:items-end gap-6">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = true" class="md:hidden text-white/70 hover:text-white p-2 border border-white/10 rounded-xl bg-white/[0.02]">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <div>
                            <div class="flex items-center gap-4 text-white mb-2">
                                <span class="text-[10px] font-black uppercase tracking-widest text-white">Visual Matrix Configuration</span>
                            </div>
                            <h1 class="text-3xl md:text-5xl font-black tracking-tighter text-white">UI_Presets</h1>
                        </div>
                    </div>
                </header>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                    <!-- Avatar Presets -->
                    <div class="card p-6 md:p-10 rounded-2xl md:rounded-[2.5rem] bg-white/[0.02] overflow-x-hidden">
                        <h2 class="text-[10px] font-black uppercase tracking-[0.4em] text-white mb-6">Avatar Nodes</h2>
                        <div class="space-y-4">
                            <form action="save_presets.php" method="POST" class="flex flex-col sm:flex-row gap-4">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="type" value="avatar">
                                <input type="text" name="url" placeholder="Enter Avatar URL..." required class="w-full sm:flex-1 input-dark rounded-xl px-6 py-4 outline-none text-[10px] font-black text-white bg-black">
                                <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-500 text-white px-6 py-4 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center">Add Node</button>
                            </form>
                            <div class="mt-8">
                                <?php
                                $presetsFile = '../data/presets.json';
                                $presets = file_exists($presetsFile) ? json_decode(file_get_contents($presetsFile), true) : ['avatars' => [], 'backgrounds' => []];
                                ?>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 max-h-96 overflow-y-auto pr-2 custom-scrollbar">
                                    <?php foreach(($presets['avatars'] ?? []) as $index => $avatarUrl): ?>
                                    <div class="relative group rounded-xl overflow-hidden border border-white/10 aspect-square">
                                        <img src="<?= format_admin_image($avatarUrl) ?>" class="w-full h-full object-cover">
                                        <div class="absolute inset-0 bg-black/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <form action="save_presets.php" method="POST">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="type" value="avatar">
                                                <input type="hidden" name="index" value="<?= $index ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-400 text-sm"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Background Presets -->
                    <div class="card p-6 md:p-10 rounded-2xl md:rounded-[2.5rem] bg-white/[0.02] overflow-x-hidden">
                        <h2 class="text-[10px] font-black uppercase tracking-[0.4em] text-white mb-6">Background Nodes</h2>
                        <div class="space-y-4">
                            <form action="save_presets.php" method="POST" class="flex flex-col sm:flex-row gap-4">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="type" value="background">
                                <input type="text" name="url" placeholder="Enter Background URL..." required class="w-full sm:flex-1 input-dark rounded-xl px-6 py-4 outline-none text-[10px] font-black text-white bg-black">
                                <button type="submit" class="w-full sm:w-auto bg-red-600 hover:bg-red-500 text-white px-6 py-4 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center">Add Node</button>
                            </form>
                            <div class="mt-8">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-h-96 overflow-y-auto pr-2 custom-scrollbar">
                                    <?php foreach(($presets['backgrounds'] ?? []) as $index => $bgUrl): ?>
                                    <div class="relative group rounded-xl overflow-hidden border border-white/10 aspect-video">
                                        <img src="<?= format_admin_image($bgUrl) ?>" class="w-full h-full object-cover">
                                        <div class="absolute inset-0 bg-black/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <form action="save_presets.php" method="POST">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="type" value="background">
                                                <input type="hidden" name="index" value="<?= $index ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-400 text-xl"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ads Management -->
            <div x-show="activeSection === 'ads'" x-cloak>
                <?php $ad_config = get_ad_config(); ?>
                <header class="mb-10 md:mb-16 flex flex-col lg:flex-row lg:justify-between items-start lg:items-end gap-6 text-white">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = true" class="md:hidden text-white/70 hover:text-white p-2 border border-white/10 rounded-xl bg-white/[0.02]">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <div>
                            <div class="flex items-center gap-4 text-white mb-2">
                                <span class="text-[10px] font-black uppercase tracking-widest text-white">Ad Management Dashboard</span>
                            </div>
                            <h1 class="text-3xl md:text-5xl font-black tracking-tighter text-white uppercase italic">Ad Settings</h1>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-4 w-full lg:w-auto">
                        <button @click="addAdSlot()" class="px-6 py-3 bg-white text-black rounded-2xl text-[9px] font-black uppercase tracking-widest hover:bg-zinc-200 transition-all flex items-center gap-2">
                            <i class="fas fa-plus"></i> New Ad Slot
                        </button>
                        
                        <button @click="toggleSecurityLock()" 
                                :class="!!securityLock ? 'bg-red-600/20 border-red-500/50 text-red-500' : 'bg-green-600/10 border-green-500/20 text-green-500'" 
                                class="px-6 py-3 rounded-2xl border text-[9px] font-black uppercase tracking-widest transition-all flex items-center gap-2 group">
                            <i class="fas" :class="!!securityLock ? 'fa-shield-halved' : 'fa-shield-blank'"></i>
                            <span x-text="!!securityLock ? 'VPN Detect: ON' : 'VPN Detect: OFF'"></span>
                        </button>

                        <div class="flex items-center gap-4 bg-white/[0.02] border border-white/10 rounded-2xl p-1 shadow-inner">
                            <button @click="setAdMode(adMode == 99 ? 1 : 99)" 
                                    :class="adMode != 99 ? 'bg-green-600 text-white shadow-[0_0_20px_rgba(22,163,74,0.4)]' : 'bg-red-600 text-white shadow-[0_0_20px_rgba(239,68,68,0.4)]'" 
                                    class="px-8 py-3 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all border border-transparent whitespace-nowrap">
                                <span x-text="adMode != 99 ? 'Global Ads: ON' : 'Global Ads: OFF'"></span>
                            </button>
                            
                            <div class="h-6 w-px bg-white/10 mx-2" x-show="adMode != 99"></div>
                            
                            <div class="flex items-center" x-show="adMode != 99">
                                <?php 
                                $all_keys = [];
                                foreach ($ad_config['ads'] as $ad) {
                                    foreach ($ad as $k => $v) if (strpos($k, 'code') === 0) $all_keys[] = $k;
                                }
                                $all_keys = array_unique($all_keys);
                                sort($all_keys, SORT_NATURAL);
                                $provider_count = count($all_keys);
                                for ($i=1; $i<=$provider_count; $i++):
                                ?>
                                <div class="flex items-center group/btn border-r border-white/5 last:border-0 mr-1">
                                    <button @click="setAdMode(<?= $i ?>)" :class="adMode == <?= $i ?> ? 'bg-white text-black shadow-lg' : 'text-zinc-500 hover:text-white'" class="px-5 py-3 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all whitespace-nowrap">P_0<?= $i ?></button>
                                    <button @click="deleteProvider(<?= $i ?>)" class="w-0 overflow-hidden group-hover/btn:w-8 group-hover/btn:px-2 transition-all text-red-500/30 hover:text-red-500" title="Delete this provider globally"><i class="fas fa-times-circle"></i></button>
                                </div>
                                <?php endfor; ?>
                                
                                <button @click="addProvider()" class="px-3 py-3 rounded-xl text-[9px] font-black uppercase tracking-widest text-zinc-500 hover:text-white transition-all border-l border-white/10" title="Add global provider slot">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 pb-32">
                    <?php
                    $ad_config = get_ad_config();
                    $ad_id = 1;
                    foreach ($ad_config['ads'] as $ad_name => $ad_data):
                        $ad_status = (bool)$ad_data['status'];
                        $readable_name = str_replace('_', ' ', $ad_name);
                    ?>
                    <div class="card p-8 rounded-[2.5rem] bg-white/[0.02] border border-white/[0.05] group transition-all hover:border-red-500/20 shadow-2xl">
                        <div class="flex items-center justify-between mb-8">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-[0.2em] text-white"><?= $readable_name ?></h3>
                                <p class="text-[8px] text-zinc-500 font-bold uppercase tracking-widest mt-1">AD_SLOT_ID: <?= $ad_id++ ?></p>
                            </div>
                            <div class="flex items-center gap-4">
                                <button @click="deleteAdSlot('<?= $ad_name ?>')" class="text-zinc-700 hover:text-red-500 transition-colors text-xs" title="Delete Ad Slot">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" x-model="localStatus" x-data="{ localStatus: <?= $ad_status ? 'true' : 'false' ?> }" @change="toggleAd('<?= $ad_name ?>', localStatus)" class="sr-only peer">
                                    <div class="w-11 h-6 bg-zinc-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-red-600"></div>
                                </label>
                            </div>
                        </div>
                        
                        <form class="ad-form space-y-6">
                            <input type="hidden" name="ad_name" value="<?= $ad_name ?>">
                            <input type="hidden" name="action" value="save_ad">
                            <div class="grid grid-cols-1 gap-4">
                                <?php 
                                $providers = array_filter(array_keys($ad_data), function($k) { return strpos($k, 'code') === 0; });
                                sort($providers, SORT_NATURAL);
                                foreach($providers as $idx => $code_key):
                                    $i = $idx + 1;
                                    $code_val = $ad_data[$code_key];
                                ?>
                                <div class="relative group/text">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-[7px] font-black text-white uppercase tracking-[0.4em] opacity-30 group-focus-within/text:opacity-100 transition-opacity">PROVIDER_0<?= $i ?></label>
                                    </div>
                                    <textarea name="<?= $code_key ?>" rows="2" class="w-full bg-black/60 border border-white/10 rounded-xl p-4 text-[9px] font-black text-zinc-300 outline-none focus:border-red-500/50 transition-all placeholder-zinc-800 custom-scrollbar" placeholder="Insert ad code/link here..."><?= htmlspecialchars($code_val) ?></textarea>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" @click="saveAds()" class="w-full py-4 bg-white/[0.03] hover:bg-white/10 border border-white/10 rounded-xl text-[8px] font-black uppercase tracking-[0.4em] text-white transition-all">Sync Provider Codes</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modals (Reusable) -->
    <!-- Same modals as before but with slightly darker styling or keep as is -->
    <!-- [Manga Edit Modal & Chapter Modal here from previous step] -->
    <!-- I will re-paste them for completeness in the final file -->

     <!-- Manga Edit Modal -->
     <div x-show="mangaModalOpen" x-transition.opacity x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-6">
        <div class="modal-bg absolute inset-0" @click="mangaModalOpen = false"></div>
        <div class="card w-full max-w-5xl max-h-[95vh] overflow-y-auto rounded-[3.5rem] p-16 z-10 relative custom-scrollbar border-white/[0.05] shadow-[0_0_100px_rgba(0,0,0,0.8)]">
            <div class="flex items-center justify-between mb-16">
                <div>
                    <h2 class="text-4xl font-black tracking-tighter uppercase text-white" x-text="editMangaData.id ? 'Edit Manga' : 'Add New Manga'"></h2>
                    <p class="text-white mt-2 font-black uppercase tracking-[0.3em] text-[10px]">Update manga details below</p>
                </div>
                <button @click="mangaModalOpen = false" class="w-14 h-14 rounded-2xl bg-white/[0.02] hover:bg-white/10 flex items-center justify-center text-white hover:text-white transition-all border border-white/5">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <form action="manga_actions.php?action=save_manga" method="POST" enctype="multipart/form-data" class="space-y-12">
                <input type="hidden" name="id" x-model="editMangaData.id">
                <div class="grid grid-cols-2 gap-12">
                    <div class="space-y-10">
                        <div>
                            <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Manga Title</label>
                            <input type="text" name="title" x-model="editMangaData.title" required class="w-full input-dark rounded-2xl px-8 py-6 outline-none text-xl font-black placeholder-white border-white/[0.1] text-white">
                        </div>
                        <div>
                            <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Manga Slug (URL)</label>
                            <input type="text" name="slug" x-model="editMangaData.slug" required class="w-full input-dark rounded-2xl px-8 py-6 outline-none text-sm font-black border-white/[0.1] text-white">
                        </div>
                    </div>
                    <div class="space-y-10">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Status</label>
                                <select name="status" x-model="editMangaData.status" class="w-full input-dark rounded-2xl px-8 py-6 outline-none text-[9px] font-black tracking-widest appearance-none border-white/[0.1] text-white">
                                    <option value="ongoing">Ongoing</option>
                                    <option value="completed">Completed</option>
                                    <option value="hiatus">Hiatus</option>
                                    <option value="canceled">Canceled</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Rating</label>
                                <input type="number" step="0.1" name="rating" x-model="editMangaData.rating" class="w-full input-dark rounded-2xl px-8 py-6 outline-none text-sm font-black border-white/[0.1] text-white">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Genre/Categories</label>
                            <input type="text" name="category" x-model="editMangaData.category" placeholder="Action, Adventure, Core..." class="w-full input-dark rounded-2xl px-8 py-6 outline-none text-sm font-black placeholder-white border-white/[0.1] text-white">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-[9px] font-black text-white uppercase tracking-[0.4em] mb-4 ml-1">Manga Description</label>
                    <textarea name="description" x-model="editMangaData.description" rows="6" class="w-full input-dark rounded-[2.5rem] px-10 py-10 outline-none text-base font-medium leading-relaxed border-white/[0.1] text-white"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-12">
                   <div class="p-10 rounded-[2.5rem] bg-white/[0.02] border border-white/[0.05]">
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-8">Cover Image URL</label>

                        <div class="flex items-center gap-10">
                            <div class="w-28 h-40 rounded-3xl bg-black border border-white/5 shadow-2xl overflow-hidden flex-shrink-0">
                                <img :src="imagePath(editMangaData.cover_image)" class="w-full h-full object-cover" x-show="editMangaData.cover_image">
                            </div>
                            <div class="flex-1">
                                <input type="text" name="cover_image_url" x-model="editMangaData.cover_image" placeholder="https://cdn.mangalit.org/..." class="w-full input-dark rounded-2xl px-6 py-5 outline-none text-[10px] font-black placeholder-white border-white/[0.1] text-white">
                                <input type="hidden" name="existing_cover" x-model="editMangaData.cover_image">
                            </div>
                        </div>
                   </div>
                   <div class="p-10 rounded-[2.5rem] bg-white/[0.01] border border-white/[0.05]">
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-8">Overlay Background</label>
                        <div class="flex items-center gap-10">
                            <div class="w-28 h-40 rounded-3xl bg-black border border-white/5 shadow-2xl overflow-hidden flex-shrink-0">
                                <img :src="imagePath(editMangaData.background_image)" class="w-full h-full object-cover" x-show="editMangaData.background_image">
                            </div>
                            <div class="flex-1">
                                <input type="text" name="bg_image_url" x-model="editMangaData.background_image" placeholder="https://cdn.mangalit.org/..." class="w-full input-dark rounded-2xl px-6 py-5 outline-none text-[10px] font-black placeholder-white border-white/[0.1] text-white">
                                <input type="hidden" name="existing_bg" x-model="editMangaData.background_image">
                            </div>
                        </div>
                   </div>
                </div>
                <div class="pt-8 flex gap-4 md:gap-8 flex-wrap">
                    <button type="submit" class="flex-1 py-6 bg-white hover:bg-zinc-200 text-black font-black uppercase tracking-[0.4em] text-xs rounded-3xl transition-all shadow-2xl shadow-white/10 whitespace-nowrap">Save Manga</button>
                    <button type="button" @click="mangaModalOpen = false" class="px-12 py-6 border border-white/20 text-white font-black uppercase tracking-[0.4em] text-xs rounded-3xl hover:border-white/50 hover:bg-white/10 transition-all">Abort</button>
                    <template x-if="editMangaData.id">
                        <button type="button" @click="deleteMangaData(editMangaData.id)" class="px-8 py-6 bg-red-600/10 text-red-500 border border-red-500/30 font-black uppercase tracking-[0.2em] text-[10px] rounded-3xl hover:bg-red-600 hover:text-white transition-all whitespace-nowrap">
                            Purge Data
                        </button>
                    </template>
                </div>
            </form>
        </div>
    </div>

    <!-- Chapter Modal -->
    <div x-show="chapterModalOpen" x-transition.opacity x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-6 text-white">
        <div class="modal-bg absolute inset-0" @click="chapterModalOpen = false"></div>
        <div class="card w-full max-w-5xl max-h-[90vh] overflow-y-auto custom-scrollbar rounded-[3.5rem] p-16 z-10 relative border-white/[0.05]">
            <div class="flex items-center justify-between mb-14">
                <header>
                     <h2 class="text-3xl font-black tracking-tighter uppercase glitch-text text-white" x-text="editChapterData.id ? 'Edit Chapter' : 'Add Chapter'"></h2>
                     <p class="text-white text-sm mt-2 font-black uppercase tracking-widest">Update chapter numbers and image links</p>
                </header>
                <button type="button" @click="chapterModalOpen = false" class="w-12 h-12 rounded-2xl bg-white/[0.02] hover:bg-white/10 flex items-center justify-center text-white hover:text-white transition-all border border-white/5">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
             <form action="chapter_actions.php?action=save_chapter" method="POST" class="space-y-10">
                <input type="hidden" name="id" x-model="editChapterData.id">
                <input type="hidden" name="manga_id" x-model="editChapterData.manga_id">
                <div class="grid grid-cols-2 gap-8">
                    <div>
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-4">Chapter Number</label>
                        <input type="number" step="0.1" name="chapter_number" x-model="editChapterData.chapter_number" required class="w-full input-dark rounded-2xl px-7 py-5 outline-none font-black text-base border-white/10 text-white">
                    </div>
                    <div>
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-4">Chapter Title</label>
                        <input type="text" name="chapter_name" x-model="editChapterData.chapter_name" class="w-full input-dark rounded-2xl px-7 py-5 outline-none font-black text-base border-white/10 text-white">
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-6">
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em]">Chapter Images (URLs)</label>
                        <div class="flex gap-2">
                             <button type="button" @click="$refs.bulkArea.classList.toggle('hidden')" class="px-5 py-2 bg-white/5 hover:bg-white/10 text-white font-black uppercase tracking-widest text-[9px] rounded-xl transition-all border border-white/10">
                                <i class="fas fa-list-ol mr-2"></i> Bulk Import
                            </button>
                            <button type="button" @click="addImageUrl()" class="px-5 py-2 bg-white/10 hover:bg-white/20 text-white font-black uppercase tracking-widest text-[9px] rounded-xl transition-all border border-white/10">
                                <i class="fas fa-plus mr-2"></i> Add Single Link
                            </button>
                        </div>
                    </div>

                    <div x-ref="bulkArea" class="hidden mb-6 p-6 bg-white/[0.02] border border-white/10 rounded-3xl">
                        <textarea x-model="bulkUrls" placeholder="Paste multiple URLs here (one per line or comma-separated)" rows="4" class="w-full bg-transparent outline-none text-[10px] font-bold text-white placeholder-white/30 border-b border-white/10 focus:border-white transition-all py-2 mb-4"></textarea>
                        <button type="button" @click="importBulkUrls()" class="w-full py-3 bg-white/10 hover:bg-white/20 text-white font-black uppercase tracking-[0.2em] text-[8px] rounded-xl transition-all">Import All URLs</button>
                    </div>

                    <div class="space-y-4 max-h-[40vh] overflow-y-auto pr-4 custom-scrollbar">
                        <template x-for="(url, index) in editChapterData.images" :key="index">
                            <div class="flex items-center gap-4 bg-white/[0.02] p-4 rounded-2xl border border-white/5">
                                <span class="text-white font-black text-xs w-6 opacity-50" x-text="index + 1"></span>
                                <input type="text" x-model="editChapterData.images[index]" name="image_urls[]" placeholder="https://cdn.mangalit.org/..." class="flex-1 bg-transparent outline-none text-[10px] font-bold text-white placeholder-white/30 border-b border-white/10 focus:border-white transition-all py-2">
                                
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="moveImageUp(index)" class="w-8 h-8 flex items-center justify-center hover:bg-white/10 rounded-lg text-white transition-all" :disabled="index === 0" :class="{'opacity-30 cursor-not-allowed': index === 0}">
                                        <i class="fas fa-arrow-up text-xs"></i>
                                    </button>
                                    <button type="button" @click="moveImageDown(index)" class="w-8 h-8 flex items-center justify-center hover:bg-white/10 rounded-lg text-white transition-all" :disabled="index === editChapterData.images.length - 1" :class="{'opacity-30 cursor-not-allowed': index === editChapterData.images.length - 1}">
                                        <i class="fas fa-arrow-down text-xs"></i>
                                    </button>
                                    <button type="button" @click="removeImageUrl(index)" class="w-8 h-8 flex items-center justify-center hover:bg-red-500/20 text-red-500 rounded-lg transition-all ml-2">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="ml-4 w-12 h-16 rounded overflow-hidden bg-zinc-900 flex-shrink-0 border border-white/10 preview-zoom">
                                    <img :src="imagePath(url)" x-show="url" class="w-full h-full object-cover" onerror="this.src='../images/808080.png'">
                                    <div x-show="!url" class="w-full h-full flex items-center justify-center text-[8px] text-white/20">NO DATA</div>
                                    <div class="zoom-overlay overflow-hidden shadow-2xl">
                                        <img :src="imagePath(url)" class="h-full w-full object-contain" x-show="url">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="editChapterData.images.length === 0" class="py-10 text-center border-2 border-dashed border-white/10 rounded-3xl">
                             <p class="text-[10px] font-black uppercase tracking-[0.3em] text-white/50">No image links added yet.</p>
                        </div>
                    </div>
                </div>
                <button type="submit" class="w-full py-6 bg-white hover:bg-zinc-200 text-black font-black uppercase tracking-[0.4em] text-xs rounded-3xl transition-all shadow-2xl">Save Chapter Data</button>
             </form>
        </div>
    </div>

    <!-- User Edit Modal -->
    <div x-show="userModalOpen" x-transition.opacity x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-6 text-white bg-black/80">
        <div class="modal-bg absolute inset-0" @click="userModalOpen = false"></div>
        <div class="card w-full max-w-4xl max-h-[90vh] overflow-y-auto custom-scrollbar rounded-[3.5rem] p-16 z-10 relative border-white/[0.05] shadow-[0_0_100px_rgba(0,0,0,0.8)] bg-zinc-950">
            <div class="flex items-center justify-between mb-14">
                <header>
                     <h2 class="text-3xl font-black tracking-tighter uppercase text-white">User Management</h2>
                     <p class="text-zinc-500 text-[10px] mt-2 font-black uppercase tracking-widest">Editing User Profile</p>
                </header>
                <button type="button" @click="userModalOpen = false" class="w-12 h-12 rounded-2xl bg-white/[0.02] hover:bg-white/10 flex items-center justify-center text-white transition-all border border-white/5">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="space-y-10">
                <div class="grid grid-cols-2 gap-8">
                    <div>
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-4">Username</label>
                        <input type="text" x-model="editUserData.username" class="w-full bg-white/[0.01] rounded-2xl px-7 py-5 outline-none font-black text-base border-white/10 text-white focus:border-red-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-[9px] font-black text-white uppercase tracking-[0.3em] mb-4">Email Address</label>
                        <input type="email" x-model="editUserData.email" class="w-full bg-white/[0.01] rounded-2xl px-7 py-5 outline-none font-black text-base border-white/10 text-white focus:border-red-500 transition-all">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-8 pt-8 border-t border-white/[0.05]">
                    <div>
                        <h3 class="text-[10px] font-black text-white uppercase tracking-[0.3em] mb-4 text-red-500"><i class="fas fa-book-open mr-2"></i> Reading Activity</h3>
                        <div class="bg-white/[0.01] border border-white/5 rounded-2xl p-6 h-64 overflow-y-auto custom-scrollbar shadow-inner mt-2">
                            <template x-for="item in userActivity.reading">
                                <div class="mb-4 pb-4 border-b border-white/[0.05] last:border-0">
                                    <div class="text-xs font-bold text-white uppercase tracking-wider" x-text="item.title"></div>
                                    <div class="text-[9px] text-zinc-500 uppercase tracking-widest mt-1">CH <span x-text="item.chapter_number"></span> • <span x-text="new Date(item.last_read).toLocaleDateString()"></span></div>
                                </div>
                            </template>
                            <div x-show="userActivity.reading.length === 0" class="text-center text-[9px] text-white/30 uppercase tracking-widest pt-8">No Activity Logged</div>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-[10px] font-black text-white uppercase tracking-[0.3em] mb-4 text-blue-500"><i class="fas fa-bookmark mr-2"></i> Synced Bookmarks</h3>
                        <div class="bg-white/[0.01] border border-white/5 rounded-2xl p-6 h-64 overflow-y-auto custom-scrollbar shadow-inner mt-2">
                             <template x-for="item in userActivity.bookmarks">
                                <div class="mb-4 pb-4 border-b border-white/[0.05] last:border-0">
                                    <div class="text-xs font-bold text-white uppercase tracking-wider" x-text="item.title"></div>
                                    <div class="text-[9px] text-zinc-500 uppercase tracking-widest mt-1">Log Date: <span x-text="new Date(item.created_at).toLocaleDateString()"></span></div>
                                </div>
                            </template>
                             <div x-show="userActivity.bookmarks.length === 0" class="text-center text-[9px] text-white/30 uppercase tracking-widest pt-8">No Bookmarks Found</div>
                        </div>
                    </div>
                </div>
                
                <div class="pt-8 flex gap-4 md:gap-8 flex-wrap">
                    <button type="button" @click="saveUser()" class="flex-1 py-6 bg-white hover:bg-zinc-200 text-black font-black uppercase tracking-[0.4em] text-xs rounded-3xl transition-all whitespace-nowrap">Save User Profile</button>
                    <button type="button" @click="deleteUser(editUserData.id)" class="px-8 py-6 bg-red-600/10 text-red-500 border border-red-500/30 font-black uppercase tracking-[0.2em] text-[10px] rounded-3xl hover:bg-red-600 hover:text-white transition-all whitespace-nowrap">
                        <i class="fas fa-trash-alt mr-2"></i> Delete User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    <div class="fixed bottom-12 right-12 z-[200] space-y-4">
        <template x-for="n in notifications" :key="n.id">
            <div x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="card px-10 py-6 rounded-3xl border-white/5 flex items-center gap-6 shadow-[0_20px_50px_rgba(0,0,0,0.5)]">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white">
                    <i class="fas fa-satellite-dish"></i>
                </div>
                <span class="text-[10px] font-black uppercase tracking-[0.2em] text-white" x-text="n.message"></span>
            </div>
        </template>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div x-init="addNotification('System integrity verified. Changes committed.')"></div>
    <?php endif; ?>
</body>

</html>
<?php ob_end_flush(); ?>
