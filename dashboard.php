<?php
if (!defined('SECURE_ACCESS')) {
    define('SECURE_ACCESS', true);
}
require_once 'session_config.php';
if (!isset($_SESSION["user_id"])) {
    header("Location: /login");
    exit();
}
require_once "config.php";
$user_id = $_SESSION["user_id"];


// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $new_username = $_POST['username'];
    $new_email = $_POST['email'];
    
    // Update user info
    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_username, $new_email, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Handle avatar update
    if (!empty($_POST['selected_avatar'])) {
        $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        $stmt->bind_param("si", $_POST['selected_avatar'], $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // Handle background update
    if (!empty($_POST['selected_background'])) {
        $stmt = $conn->prepare("UPDATE users SET background_image = ? WHERE id = ?");
        $stmt->bind_param("si", $_POST['selected_background'], $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: /dashboard?tab=settings&success=1");
    exit;
}

// Fetch user data for the main page
$stmt = $conn->prepare("SELECT username, email, profile_picture, background_image, level FROM users WHERE id = ?");
if (!$stmt) {
    die("Database logic error: " . $conn->error . " (Required table columns might be missing. Please contact system support for sync)");
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$username = $user_data['username'] ?? 'User';
$presets_data = file_exists(__DIR__ . '/data/presets.json') ? json_decode(file_get_contents(__DIR__ . '/data/presets.json'), true) : [];
$default_avatar_fallback = !empty($presets_data['avatars'][0]) ? $presets_data['avatars'][0] : 'https://i.pinimg.com/736x/24/0b/5b/240b5b871a76f91e4ff2871193fbe479.jpg';
$profile_picture = !empty($user_data['profile_picture']) ? $user_data['profile_picture'] : $default_avatar_fallback;
$background_image = $user_data['background_image'] ?? null;
$stmt->close();

// Fetch statistics
$queries = [
    'current_reading' => "SELECT COUNT(DISTINCT manga_id) FROM user_mangas WHERE user_id = ? AND has_reading_progress = TRUE AND status = 'ongoing'",
    'ongoing' => "SELECT COUNT(DISTINCT m.id) FROM user_mangas um JOIN mangas m ON um.manga_id = m.id WHERE um.user_id = ? AND m.status = 'ongoing'",
    'completed' => "SELECT COUNT(DISTINCT m.id) FROM user_mangas um JOIN mangas m ON um.manga_id = m.id WHERE um.user_id = ? AND um.status = 'completed'",
    'library' => "SELECT COUNT(*) FROM library WHERE user_id = ?",
    'bookmarks' => "SELECT COUNT(*) FROM bookmarks WHERE user_id = ?",
    'favourites' => "SELECT COUNT(*) FROM favourites WHERE user_id = ?"
];

$stats = [];
foreach ($queries as $key => $sql) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $stats[$key] = 0; // Graceful fallback
        continue;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stats[$key] = $stmt->get_result()->fetch_row()[0];
    $stmt->close();
}


$current_reading_count = $stats['current_reading'];
$ongoing_count = $stats['ongoing'];
$completed_count = $stats['completed'];
$library_count = $stats['library'];
$bookmarks_count = $stats['bookmarks'];
$favourites_count = $stats['favourites'];

$initial_tab = $_GET['tab'] ?? 'current-reading';

// AJAX Request Handler
if (isset($_GET['ajax']) && isset($_GET['tab'])) {
    renderTabContent($_GET['tab'], $conn, $user_id);
    exit;
}

function renderMangaCard($manga, $show_progress = false, $user_id = null) {
    $manga_id = $manga['id'];
    $title = htmlspecialchars($manga['title']);
    $cover = htmlspecialchars($manga['cover_image']);
    $slug = htmlspecialchars($manga['slug']);
    
    echo '<div class="manga-card-modern w-full relative group" data-manga-id="' . $manga_id . '">';
    
    if ($show_progress) {
        echo '  <button class="js-show-chapters absolute top-2 left-2 z-30 bg-black/60 hover:bg-black/90 text-white text-[10px] uppercase font-bold py-1.5 px-3 rounded-lg backdrop-blur-md shadow-lg transition-all flex items-center gap-1 border border-white/10" data-manga-id="' . $manga_id . '" data-manga-title="' . htmlspecialchars($title) . '" data-manga-slug="' . $slug . '"><i class="fas fa-list-ul"></i> Chapters</button>';
    }

    echo '  <a href="/' . $slug . '" class="block relative z-10">';
    echo '    <div class="relative aspect-[2/3] rounded-xl overflow-hidden shadow-lg">';
    echo '      <img src="' . $cover . '" alt="' . $title . '" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110" onerror="this.onerror=null;this.src=\'images/808080.png\'">';
    echo '      <button class="delete-manga absolute top-2 right-2 z-30 bg-red-600/80 hover:bg-red-600 text-white rounded-full w-8 h-8 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow-md" title="Remove" data-manga-id="' . $manga_id . '"><i class="fas fa-times text-xs"></i></button>';
    if ($show_progress && isset($manga['chapters_read']) && isset($manga['total_chapters']) && $manga['total_chapters'] > 0) {
        $percent = min(100, max(0, ($manga['chapters_read'] / $manga['total_chapters']) * 100));
        echo '      <div class="absolute bottom-0 left-0 w-full h-1.5 bg-black/40 backdrop-blur-md z-20">';
        echo '        <div class="h-full bg-gradient-to-r from-blue-500 to-cyan-400" style="width: ' . $percent . '%"></div>';
        echo '      </div>';
    }
    echo '    </div>';
    echo '    <h6 class="mt-3 text-sm font-bold text-white line-clamp-2 leading-snug group-hover:text-blue-400 transition-colors" title="' . $title . '">' . $title . '</h6>';
    
    if ($show_progress && isset($manga['chapters_read'])) {
        echo '    <p class="text-[10px] text-zinc-500 mt-1 uppercase tracking-wider font-bold">' . $manga['chapters_read'] . ' / ' . ($manga['total_chapters'] ?? '?') . ' Chapters</p>';
    }
    echo '  </a>';
    echo '</div>';
}

function renderTabContent($tab, $conn, $user_id) {
    switch ($tab) {
        case 'current-reading':
            $sql = "SELECT DISTINCT m.id, m.title, m.cover_image, m.slug, (SELECT COUNT(*) FROM chapters WHERE manga_id = m.id) AS total_chapters, (SELECT COUNT(*) FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id) AS chapters_read, (SELECT chapter_id FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_id, (SELECT chapter_number FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_number FROM user_mangas um JOIN mangas m ON um.manga_id = m.id WHERE um.user_id = ? AND um.has_reading_progress = TRUE AND m.status = 'ongoing' ORDER BY (SELECT MAX(read_at) FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id) DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-play text-red-400 text-2xl"></i><span>Current Reading</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga, true, $user_id); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4">
                        <div class="empty-state-icon text-7xl text-red-500/20"><i class="fas fa-book-reader"></i></div>
                        <h3 class="text-2xl font-bold text-primary mb-2">No active reading progress</h3>
                        <p class="text-secondary text-lg mb-8">Start reading manga and they will appear here.</p>
                        <a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-red-500 to-rose-500 hover:shadow-lg hover:shadow-red-500/50 transition-all transform hover:-translate-y-1">Discover Manga</a>
                    </div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'library':
            $sql = "SELECT m.id, m.title, m.cover_image, m.slug FROM library l JOIN mangas m ON l.manga_id = m.id WHERE l.user_id = ? ORDER BY l.created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-layer-group text-blue-400 text-2xl"></i><span>Your Library</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-blue-500/20"><i class="fas fa-th-large"></i></div><h3 class="text-2xl font-bold text-primary mb-2">Library is empty</h3><p class="text-secondary text-lg mb-8">Your saved manga will be stored here.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-blue-500 to-cyan-500 hover:shadow-lg hover:shadow-blue-500/50 transition-all transform hover:-translate-y-1">Explore Manga</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'completed':
            $sql = "SELECT DISTINCT m.id, m.title, m.cover_image, m.slug, (SELECT COUNT(*) FROM chapters WHERE manga_id = m.id) AS total_chapters, (SELECT COUNT(*) FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id) AS chapters_read, (SELECT chapter_id FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_id, (SELECT chapter_number FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_number FROM user_mangas um JOIN mangas m ON um.manga_id = m.id WHERE um.user_id = ? AND um.status = 'completed' ORDER BY (SELECT MAX(read_at) FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id) DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-check-circle text-green-400 text-2xl"></i><span>Completed</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga, true, $user_id); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-green-500/20"><i class="fas fa-check-double"></i></div><h3 class="text-2xl font-bold text-primary mb-2">No completed manga</h3><p class="text-secondary text-lg mb-8">Finish your first series to see it here.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-green-500 to-emerald-500 hover:shadow-lg hover:shadow-green-500/50 transition-all transform hover:-translate-y-1">Browse Manga</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'ongoing':
            $sql = "SELECT DISTINCT m.id, m.title, m.cover_image, m.slug, (SELECT COUNT(*) FROM chapters WHERE manga_id = m.id) AS total_chapters, (SELECT COUNT(*) FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id) AS chapters_read, (SELECT chapter_id FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_id, (SELECT chapter_number FROM user_chapter_reading WHERE user_id = ? AND manga_id = m.id ORDER BY read_at DESC LIMIT 1) as last_chapter_number FROM user_mangas um JOIN mangas m ON um.manga_id = m.id WHERE um.user_id = ? AND m.status = 'ongoing' ORDER BY um.id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-sync text-purple-400 text-2xl"></i><span>Ongoing Series</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga, true, $user_id); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-purple-500/20"><i class="fas fa-spinner fa-spin"></i></div><h3 class="text-2xl font-bold text-primary mb-2">No ongoing series</h3><p class="text-secondary text-lg mb-8">Track your favourite ongoing manga here.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-purple-500 to-violet-500 hover:shadow-lg hover:shadow-purple-500/50 transition-all transform hover:-translate-y-1">Explore Manga</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'bookmarks':
            $sql = "SELECT m.id, m.title, m.cover_image, m.slug FROM bookmarks b JOIN mangas m ON b.manga_id = m.id WHERE b.user_id = ? ORDER BY b.created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-bookmark text-pink-400 text-2xl"></i><span>Bookmarks</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-pink-500/20"><i class="far fa-bookmark"></i></div><h3 class="text-2xl font-bold text-primary mb-2">No bookmarks</h3><p class="text-secondary text-lg mb-8">Save manga to read later.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-pink-500 to-rose-500 hover:shadow-lg hover:shadow-pink-500/50 transition-all transform hover:-translate-y-1">Discover</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'favourites':
            $sql = "SELECT m.id, m.title, m.cover_image, m.slug FROM favourites f JOIN mangas m ON f.manga_id = m.id WHERE f.user_id = ? ORDER BY f.created_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-heart text-red-500 text-2xl"></i><span>Favourites</span></h2>
                <?php if ($result->num_rows > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php while ($manga = $result->fetch_assoc()): renderMangaCard($manga); endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-red-500/20"><i class="far fa-heart"></i></div><h3 class="text-2xl font-bold text-primary mb-2">No favourites</h3><p class="text-secondary text-lg mb-8">Like manga to add them to your favourites.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-red-500 to-rose-500 hover:shadow-lg hover:shadow-red-500/50 transition-all transform hover:-translate-y-1">Find Manga</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'history':
            $sql = "SELECT h.id, h.manga_id, h.visited_at, m.title, m.cover_image, m.slug FROM user_history h JOIN mangas m ON h.manga_id = m.id WHERE h.user_id = ? ORDER BY h.visited_at DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $unique_manga_ids = []; $recent_history = [];
            while ($entry = $result->fetch_assoc()) {
                if (!in_array($entry['manga_id'], $unique_manga_ids)) {
                    $recent_history[] = $entry; $unique_manga_ids[] = $entry['manga_id'];
                }
            }
            ?>
            <div class="fade-in">
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-history text-yellow-400 text-2xl"></i><span>History</span></h2>
                <?php if (count($recent_history) > 0): ?>
                    <div class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 gap-4 md:gap-6">
                        <?php foreach ($recent_history as $manga): ?>
                            <div class="manga-card-modern w-full relative block" data-manga-id="<?= $manga['manga_id'] ?>">
                                <a href="/<?= htmlspecialchars($manga['slug'] ?? '') ?>" class="block">
                                    <div class="w-full rounded-[8px] overflow-hidden relative shadow-lg">
                                        <button class="delete-manga absolute top-1.5 right-1.5 z-20 bg-red-600 bg-opacity-80 hover:bg-opacity-100 text-white rounded-full w-7 h-7 flex items-center justify-center shadow-md" title="Remove" data-manga-id="<?= $manga['manga_id'] ?>"><i class="fas fa-times text-sm"></i></button>
                                        <img src="<?= htmlspecialchars($manga['cover_image']) ?>" alt="<?= htmlspecialchars($manga['title']) ?>" class="w-full h-full object-cover aspect-[2/3] transform hover:scale-105 transition-transform duration-300" onerror="this.onerror=null;this.src='images/808080.png'">
                                    </div>
                                    <h6 class="block mt-2 text-sm font-semibold text-left leading-tight line-clamp-2" title="<?= htmlspecialchars($manga['title']) ?>"><?= htmlspecialchars($manga['title']) ?></h6>
                                    <p class="text-[10px] text-zinc-500 mt-1"><?= date('M j, Y', strtotime($manga['visited_at'])) ?></p>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 px-4"><div class="empty-state-icon text-7xl text-yellow-500/20"><i class="fas fa-history"></i></div><h3 class="text-2xl font-bold text-primary mb-2">No history</h3><p class="text-secondary text-lg mb-8">Recently viewed manga will appear here.</p><a href="/" class="inline-block px-8 py-3 rounded-full text-white font-semibold bg-gradient-to-r from-yellow-500 to-amber-500 hover:shadow-lg hover:shadow-yellow-500/50 transition-all transform hover:-translate-y-1">Start Reading</a></div>
                <?php endif; ?>
            </div>
            <?php $stmt->close();
            break;
        case 'settings':
            $stmt = $conn->prepare("SELECT username, email, profile_picture, background_image, auth_provider FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_result = $stmt->get_result()->fetch_assoc();
            $username = htmlspecialchars($user_result['username']);
            $email = htmlspecialchars($user_result['email']);
            $presetsFile = __DIR__ . '/data/presets.json';
            $presets = file_exists($presetsFile) ? json_decode(file_get_contents($presetsFile), true) : ['avatars' => [], 'backgrounds' => []];
            $default_avatar_fallback = !empty($presets['avatars'][0]) ? $presets['avatars'][0] : 'https://i.pinimg.com/736x/24/0b/5b/240b5b871a76f91e4ff2871193fbe479.jpg';
            $profile_picture = !empty($user_result['profile_picture']) ? $user_result['profile_picture'] : $default_avatar_fallback;
            $background_image = $user_result['background_image'] ?? null;
            $background_images = $presets['backgrounds'] ?? [];
            $avatar_images = $presets['avatars'] ?? [];
            $auth_provider = $user_result['auth_provider'] ?? 'local';
            ?>
            <div class="fade-in">
                <style>
                    .settings-form input, .settings-form select { background-color: rgba(10, 10, 10, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); color: white; border-radius: 12px; width: 100%; padding: 0.75rem 1rem; transition: all 0.3s ease; }
                    .settings-form input:focus { border-color: rgba(239, 68, 68, 0.5); }
                    .avatar-radio:checked + .avatar-img, .bg-radio:checked + .bg-thumb { border-color: #ef4444; background: rgba(239, 68, 68, 0.1); }
                    .horizontal-scroll-container { display: flex; gap: 1rem; overflow-x: auto; padding: 0.5rem; scrollbar-width: thin; }
                </style>
                <h2 class="section-title flex items-center gap-4 mb-8 text-2xl font-bold"><i class="fas fa-cog text-gray-400 text-2xl"></i><span>Settings</span></h2>
                <form action="/dashboard" method="POST" enctype="multipart/form-data" class="settings-form space-y-8 max-w-4xl mx-auto pb-10">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-4">
                            <label class="block text-sm font-semibold text-zinc-400 uppercase tracking-wider">Username</label>
                            <input type="text" name="username" value="<?= $username ?>" required>
                        </div>
                        <div class="space-y-4">
                            <label class="block text-sm font-semibold text-zinc-400 uppercase tracking-wider">Email</label>
                            <input type="email" name="email" value="<?= $email ?>" required>
                        </div>
                    </div>
                    <?php if ($auth_provider === 'local'): ?>
                    <div class="p-6 bg-zinc-800/50 rounded-2xl border border-zinc-700/50 space-y-6">
                        <h3 class="text-lg font-bold flex items-center gap-2"><i class="fas fa-lock text-red-500"></i> Change Password</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <input type="password" name="current_password" placeholder="Current Password">
                            <input type="password" name="new_password" placeholder="New Password">
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="space-y-6">
                        <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Choose Avatar</h3>
                        <div class="horizontal-scroll-container">
                            <?php foreach ($avatar_images as $index => $avatar): ?>
                                <label class="relative cursor-pointer flex-shrink-0">
                                    <input type="radio" name="selected_avatar" value="<?= htmlspecialchars($avatar) ?>" class="hidden avatar-radio" <?= $profile_picture === $avatar ? 'checked' : '' ?>>
                                    <img src="<?= htmlspecialchars($avatar) ?>" class="avatar-img rounded-full border-2 border-transparent transition-all duration-300 object-cover w-20 h-20" alt="Avatar">
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <h3 class="text-sm font-semibold text-zinc-400 uppercase tracking-wider">Choose Background</h3>
                        <div class="horizontal-scroll-container">
                            <?php foreach ($background_images as $index => $bg): 
                                $bg_url = (strpos($bg, 'http') === 0 || strpos($bg, '/') === 0) ? $bg : 'assets/backgrounds/' . $bg;
                            ?>
                                <label class="relative cursor-pointer flex-shrink-0">
                                    <input type="radio" name="selected_background" value="<?= htmlspecialchars($bg) ?>" class="hidden bg-radio" <?= $background_image === $bg ? 'checked' : '' ?>>
                                    <div class="bg-thumb w-32 h-20 rounded-xl border-2 border-transparent transition-all duration-300 overflow-hidden">
                                        <img src="<?= htmlspecialchars($bg_url) ?>" class="w-full h-full object-cover" alt="Background">
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl transition-all shadow-lg hover:shadow-red-600/30">Save Profile Settings</button>
                </form>
            </div>
            <?php
            $stmt->close();
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mangalit</title>
    <link rel="icon" href="images/favicon.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #0a0a0a;
            --bg-secondary: #0f0f0f;
            --bg-tertiary: #161616;
            --text-primary: #ffffff;
            --text-secondary: #a1a1aa;
            --border-primary: rgba(255, 255, 255, 0.1);
            --shadow-primary: rgba(0, 0, 0, 0.4);
        }
        [data-theme="light"] {
            --bg-primary: #ffffff;
            --bg-secondary: #f4f4f5;
            --bg-tertiary: #e4e4e7;
            --text-primary: #09090b;
            --text-secondary: #52525b;
            --border-primary: rgba(0, 0, 0, 0.1);
            --shadow-primary: rgba(0, 0, 0, 0.1);
        }
        [data-theme="auto"] {
        }
        @media (prefers-color-scheme: light) {
            [data-theme="auto"] {
                --bg-primary: #ffffff;
                --bg-secondary: #f4f4f5;
                --bg-tertiary: #e4e4e7;
                --text-primary: #09090b;
                --text-secondary: #52525b;
                --border-primary: rgba(0, 0, 0, 0.1);
                --shadow-primary: rgba(0, 0, 0, 0.1);
            }
            [data-theme="auto"] body {
                background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%);
                color: var(--text-primary);
            }
        }
        :root {
            --primary-gradient: linear-gradient(135deg, #ef4444 0%, #f72585 100%);
            --secondary-gradient: linear-gradient(135deg, #3b82f6 0%, #06b6d4 100%);
            --success-gradient: linear-gradient(135deg, #10b981 0%, #34d399 100%);            --glass-bg: rgba(255, 255, 255, 0.08);
            --glass-border: rgba(255, 255, 255, 0.12);
            --transition-smooth: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-glow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }
        body {
            background-color: #121212;
            font-family: 'Inter', 'Poppins', system-ui, -apple-system, sans-serif;
            color: #fafafa;
            overflow-x: hidden;
            position: relative;
            min-height: 100vh;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 50%, rgba(20, 20, 20, 0.3) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(30, 30, 30, 0.3) 0%, transparent 50%),
                        radial-gradient(circle at 40% 80%, rgba(25, 25, 25, 0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        .profile-header-modern {
            position: relative;
            background: linear-gradient(135deg, rgba(20, 20, 20, 0.4) 0%, rgba(30, 30, 30, 0.4) 100%);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
        }
        .profile-header-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(255, 255, 255, 0.05) 50%, transparent 70%);
            transform: translateX(-100%);
            animation: shimmer 3s infinite;
        }
        .profile-avatar-modern {
            position: relative;
            display: inline-block;
        }
        .profile-avatar-modern img {
            border: 4px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
        }
        .profile-avatar-modern img:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
        }
        .stats-grid-modern {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 2rem;
        }
        @media (min-width: 768px) {
            .stats-grid-modern {
                grid-template-columns: repeat(6, 1fr);
            }
        }
        .stat-card-modern {
            background: rgba(20, 20, 20, 0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.03);
            border-bottom: 2px solid transparent;
            border-radius: 20px;
            padding: 1.5rem 0.5rem;
            text-align: center;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.05), transparent);
            transition: left 0.5s;
        }
        .stat-card-modern:hover::before {
            left: 100%;
        }
        .stat-card-modern:hover {
            transform: translateY(-5px);
            background: rgba(30, 30, 30, 0.5);
            border-color: rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }
        .stat-number-modern {
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.25rem;
            color: #ffffff;
            transition: all 0.4s ease;
            display: inline-block;
        }
        .stat-card-modern:hover .stat-number-modern {
            transform: scale(1.1) translateY(-2px);
        }
        .stat-label-modern {
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .username-modern {
            background: linear-gradient(135deg, #ef4444 0%, #f72585 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            position: relative;
        }
        @media (max-width: 768px) {
            .stat-card-modern {
                padding: 1rem 0.5rem;
            }
            .stat-number-modern {
                font-size: 1.5rem;
            }
            .stat-label-modern {
                font-size: 0.75rem;
            }
        }
        @media (max-width: 480px) {
            .stats-grid-modern {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.5rem;
            }
            .stat-card-modern {
                padding: 0.75rem 0.25rem;
            }
            .stat-number-modern {
                font-size: 1.25rem;
            }
            .stat-label-modern {
                font-size: 0.65rem;
            }
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        .loading-skeleton {
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.1) 25%, rgba(255, 255, 255, 0.2) 50%, rgba(255, 255, 255, 0.1) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            border-radius: 8px;
        }
        .nav-modern {
            background: rgba(10, 10, 10, 0.4);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 24px;
            padding: 1.5rem;
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.05);
            margin-bottom: 2rem;
        }
        .glass-card {
            background: rgba(15, 15, 15, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
        }
        .manga-card-modern {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 16px;
            padding: 10px;
            background: rgba(15, 15, 15, 0.3);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.04);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .manga-card-modern > a:last-of-type,
        .manga-card-modern .mt-2 {
            margin-top: auto;
        }
        .manga-card-modern:hover {
            transform: translateY(-5px);
            background: rgba(25, 25, 25, 0.6);
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }
        .manga-card-modern img {
            border-radius: 8px;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .section-title {
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 800;
            color: white;
        }
        .manga-card-modern h6 {
            height: 2.5rem;
            line-height: 1.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 0.25rem;
        }
        .nav-item-modern {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            border-radius: 12px;
            color: rgba(255, 255, 255, 0.7);
            transition: var(--transition-smooth);
            padding: 0.85rem 1.25rem;
            margin-bottom: 0.5rem;
            border-radius: 14px;
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border: 1px solid transparent;
        }
        .nav-item-modern i {
            margin-right: 1rem;
            font-size: 1.25rem;
            transition: transform 0.3s ease;
        }
        .nav-item-modern:hover {
            color: white;
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(4px);
        }
        .nav-item-modern.active {
            color: white;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            font-weight: 700;
        }
        #mobile-bottom-nav {
            background: rgba(5, 5, 5, 0.8);
            backdrop-filter: blur(20px);
            z-index: 60;
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 350px;
            border-radius: 40px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-top: 1px solid rgba(239, 68, 68, 0.2);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(255,255,255,0.1);
            padding: 8px 16px;
            display: flex;
            justify-content: space-around; 
            align-items: center;
        }
        @media (min-width: 768px) {
            #mobile-bottom-nav {
                display: none !important;
            }
        }
        .mobile-bottom-nav-item {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 50%; 
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 4px;
            flex: none; 
            color: rgba(255, 255, 255, 0.6);
            background: transparent;
        }
        .mobile-bottom-nav-item:hover {
            color: white;
            transform: translateY(-4px);
        }
        .mobile-bottom-nav-item.active {
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2), inset 0 0 0 1px rgba(255, 255, 255, 0.1);
            transform: translateY(-6px);
        }
        .mobile-bottom-nav-item.active i {
            filter: drop-shadow(0 0 8px currentColor);
            transform: scale(1.1);
        }
        .mobile-bottom-nav-item i {
            font-size: 18px; 
            transition: all 0.3s ease;
        }
        .empty-state-icon {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(40, 40, 40, 0.4);
            border: 2px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 1.5rem;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.5), inset 0 0 20px rgba(255, 255, 255, 0.05);
            transition: transform 0.3s ease;
        }
        .empty-state-icon:hover {
            transform: scale(1.05);
            border-color: rgba(239, 68, 68, 0.3);
            box-shadow: 0 0 50px rgba(239, 68, 68, 0.3), inset 0 0 20px rgba(239, 68, 68, 0.1);
        }
        .dashboard-main-mobile-spacer {
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 200px); 
        }
        main.flex-1.relative {
            padding: 1rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1024px) {
            main.flex-1.relative {
                margin-bottom: 5rem; 
            }
        }
        @media (min-width: 768px) {
            main.flex-1.relative {
                padding: 2rem;
            }
        }
        .sidebar-fixed {
            position: sticky;
            top: calc(4rem + 3rem); 
            width: 280px;
            height: fit-content;
            max-height: calc(100vh - 7rem - 4rem); 
            overflow-y: auto;
            flex-shrink: 0;
            align-self: flex-start;
        }
        .dashboard-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }
        @media (min-width: 768px) {
            .dashboard-container {
                flex-direction: row;
                align-items: flex-start;
            }
        }
        @media (max-width: 768px) {
            .sidebar-fixed {
                display: none;
            }
        }
        .main-content-with-sidebar {
            margin-left: 0;
            flex: 1;
            min-width: 0;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <?php include 'navbar.php'; ?>
    <header class="profile-header-modern relative py-12 sm:py-20 md:py-28 px-4 sm:px-8" style="<?php 
        if (!empty($background_image)) { 
            $bg_url = (strpos($background_image, 'http') === 0 || strpos($background_image, '/') === 0) 
                        ? $background_image 
                        : 'assets/backgrounds/' . $background_image;
            echo 'background: url(\'' . htmlspecialchars($bg_url) . '\') center center / cover no-repeat;'; 
        } else { 
            echo 'background: linear-gradient(135deg, rgba(20, 20, 20, 0.4) 0%, rgba(30, 30, 30, 0.4) 100%);'; 
        } 
    ?>">
        <?php if (!empty($background_image)): ?>
            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-black/10"></div>
        <?php endif; ?>
        <div class="relative max-w-7xl mx-auto animate-fade-in-up">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 sm:gap-8">
                <div class="profile-avatar-modern flex-shrink-0">
                    <img src="<?= htmlspecialchars($profile_picture) ?>" 
                         alt="<?= htmlspecialchars($username) ?>'s Profile" 
                         class="w-24 h-24 sm:w-32 sm:h-32 md:w-44 md:h-44 lg:w-48 lg:h-48 rounded-full object-cover"
                         onerror="this.onerror=null;this.src='<?= htmlspecialchars($default_avatar_fallback) ?>'">
                </div>
                <div class="text-center sm:text-left flex-1 min-w-0">
                    <h1 class="username-modern text-2xl sm:text-3xl md:text-4xl font-bold mb-2 sm:mb-3">
                        <?= htmlspecialchars($username) ?>
                    </h1>
                    <div class="stats-grid-modern">
                        <div class="stat-card-modern stat-reading" data-section="current-reading">
                            <div class="stat-number-modern"><?= $current_reading_count ?></div>
                            <div class="stat-label-modern">Reading</div>
                        </div>
                        <div class="stat-card-modern stat-ongoing" data-section="ongoing">
                            <div class="stat-number-modern"><?= $ongoing_count ?></div>
                            <div class="stat-label-modern">Ongoing</div>
                        </div>
                        <div class="stat-card-modern stat-completed" data-section="completed">
                            <div class="stat-number-modern"><?= $completed_count ?></div>
                            <div class="stat-label-modern">Completed</div>
                        </div>
                        <div class="stat-card-modern stat-library" data-section="library">
                            <div class="stat-number-modern"><?= $library_count ?></div>
                            <div class="stat-label-modern">Library</div>
                        </div>
                        <div class="stat-card-modern stat-bookmarks" data-section="bookmarks">
                            <div class="stat-number-modern"><?= $bookmarks_count ?></div>
                            <div class="stat-label-modern">Bookmarks</div>
                        </div>
                        <div class="stat-card-modern stat-favourites" data-section="favourites">
                            <div class="stat-number-modern"><?= $favourites_count ?></div>
                            <div class="stat-label-modern">Favourites</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <nav id="mobile-bottom-nav" class="md:hidden">
        <a href="#" class="mobile-bottom-nav-item" data-section="current-reading">
            <i class="fas fa-book-open text-blue-400"></i>
        </a>
        <a href="#" class="mobile-bottom-nav-item" data-section="library">
            <i class="fas fa-book text-cyan-400"></i>
        </a>
        <a href="#" class="mobile-bottom-nav-item" data-section="completed">
            <i class="fas fa-check-circle text-green-400"></i>
        </a>
        <a href="#" class="mobile-bottom-nav-item" data-section="bookmarks">
            <i class="fas fa-bookmark text-pink-400"></i>
        </a>
        <a href="#" class="mobile-bottom-nav-item active" data-section="settings">
            <i class="fas fa-cog text-gray-400"></i>
        </a>
    </nav>
    <!--ads-->
    <div id="dashboardTopAd" class="max-w-7xl mx-auto px-4 mt-8">
        <?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
    </div>
    <!--ads-->
    <div class="dashboard-main-mobile-spacer max-w-screen-2xl mt-8 flex-1">
        <div class="dashboard-container p-4 pb-20 lg:pb-4">
            <aside class="sidebar-fixed hidden md:block">
                <nav class="nav-modern">
                    <a href="#" class="nav-item-modern active" data-section="current-reading">
                        <i class="fas fa-book-open w-5 text-center text-blue-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Current Reading</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="library">
                        <i class="fas fa-book w-5 text-center text-cyan-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Library</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="completed">
                        <i class="fas fa-check-circle w-5 text-center text-green-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Completed</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="ongoing">
                        <i class="fas fa-sync w-5 text-center text-purple-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Ongoing</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="bookmarks">
                        <i class="fas fa-bookmark w-5 text-center text-pink-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Bookmarks</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="favourites">
                        <i class="fas fa-heart w-5 text-center text-red-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Favourites</span>
                    </a>
                    <a href="#" class="nav-item-modern" data-section="history">
                        <i class="fas fa-history w-5 text-center text-yellow-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">History</span>
                    </a>
                    <div class="my-4 border-t border-white/10"></div>
                    <a href="#" class="nav-item-modern" data-section="settings">
                        <i class="fas fa-cog w-5 text-center text-gray-400"></i>
                        <span class="font-medium text-xs uppercase tracking-widest">Settings</span>
                    </a>
                </nav>
            </aside>
            <main class="main-content-with-sidebar">
              <div id="main-content">
                <div class="flex items-center justify-center h-64">
                  <div class="loading-spinner"></div>
                </div>
              </div>
            </main>
        </div>
    </div>
    <div id="chapter-modal" class="fixed inset-0 z-[9999] hidden">
        <div class="absolute inset-0 bg-black bg-opacity-70" id="modal-backdrop"></div>
        <div class="relative z-10 flex items-center justify-center min-h-screen p-4">
            <div class="glass-card w-full max-w-md max-h-[80vh] flex flex-col">
                <div class="flex justify-between items-center p-4 border-b border-gray-700">
                    <h3 id="modal-manga-title" class="text-xl font-bold text-white">Chapters</h3>
                    <button id="modal-close-btn" class="text-gray-400 hover:text-white text-2xl transition-colors">&times;</button>
                </div>
                <div id="modal-chapter-list" class="p-4 overflow-y-auto flex-1">
                </div>
            </div>
        </div>
    </div>
    <div class="mt-auto">
        <?php include('footer.php'); ?>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let currentSection = "<?= htmlspecialchars($initial_tab) ?>";
        if (currentSection === 'current-reading') {
            currentSection = localStorage.getItem('dashboard_last_section') || 'current-reading';
        }
        if (window.location.search) { window.history.replaceState({}, document.title, window.location.pathname); }
        const mainContent = document.getElementById('main-content');
        function updateNavActiveState(section) {
            document.querySelectorAll('.nav-item-modern, .mobile-bottom-nav-item').forEach(item => {
                item.classList.toggle('active', item.dataset.section === section);
            });
        }
        function loadSection(section) {
            if (!mainContent) return;
            currentSection = section;
            localStorage.setItem('dashboard_last_section', section);
            updateNavActiveState(section);
            mainContent.style.opacity = '0';
            mainContent.innerHTML = '<div class="flex items-center justify-center py-20"><div class="text-white text-lg">Loading...</div></div>';
            fetch(`/dashboard?tab=${section}&ajax=1`)
                .then(res => {
                    if (!res.ok) throw new Error("Network response was not ok");
                    return res.text();
                })
                .then(html => {
                    mainContent.innerHTML = html;
                    mainContent.style.opacity = '1';
                })
                .catch(err => {
                    mainContent.innerHTML = '<div class="p-8 text-red-400">Failed to load content.</div>';
                    mainContent.style.opacity = '1';
                });
        }
        document.querySelectorAll('.nav-item-modern, .mobile-bottom-nav-item, .stat-card-modern').forEach(el => {
            el.addEventListener('click', function() {
                const section = this.getAttribute('data-section');
                if (section) loadSection(section);
            });
        });
        loadSection(currentSection);
        mainContent.addEventListener('click', function(e) {
            const btn = e.target.closest('.delete-manga');
            if (btn) {
                e.preventDefault(); e.stopPropagation();
                const mangaId = btn.getAttribute('data-manga-id');
                const section = currentSection;
                if (confirm(`Remove from ${section}?`)) {
                    const actionMap = {
                        'bookmarks': 'remove_bookmark', 'favourites': 'remove_favourite', 'library': 'remove_from_library',
                        'current-reading': 'remove_from_library', 'ongoing': 'remove_from_library', 'completed': 'remove_from_library',
                        'history': 'remove_history'
                    };
                    const fd = new FormData(); fd.append('action', actionMap[section] || 'remove_from_library'); fd.append('manga_id', mangaId);
                    fetch('manga_actions.php', { method: 'POST', body: fd })
                        .then(res => res.json()).then(data => { if (data.success) loadSection(section); else alert(data.error); });
                }
            }
            
            const chapBtn = e.target.closest('.js-show-chapters');
            if (chapBtn) {
                e.preventDefault(); e.stopPropagation();
                const mangaId = chapBtn.getAttribute('data-manga-id');
                const title = chapBtn.getAttribute('data-manga-title');
                
                const chapterModal = document.getElementById('chapter-modal');
                const modalTitle = document.getElementById('modal-manga-title');
                const modalList = document.getElementById('modal-chapter-list');
                
                modalTitle.textContent = title + ' - Chapters';
                modalList.innerHTML = '<div class="text-center py-8 text-gray-400"><div class="loading-spinner mb-4 mx-auto block w-8 h-8 rounded-full border-4 border-t-blue-500 animate-spin"></div>Loading...</div>';
                chapterModal.classList.remove('hidden');
                
                const fd = new FormData();
                fd.append('action', 'get_chapters');
                fd.append('manga_id', mangaId);
                
                fetch('manga_actions.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (!Array.isArray(data)) {
                        modalList.innerHTML = '<div class="text-red-400 text-center py-4">Failed to load chapters.</div>';
                        return;
                    }
                    if (data.length === 0) {
                        modalList.innerHTML = '<div class="text-gray-400 text-center py-4">No chapters found.</div>';
                        return;
                    }
                    
                    let html = '<div class="grid grid-cols-3 sm:grid-cols-4 gap-2">';
                    data.forEach(ch => {
                        let chapterNum = parseFloat(ch.chapter_number);
                        if (parseInt(chapterNum) == chapterNum) chapterNum = parseInt(chapterNum);
                        
                        let isRead = ch.is_read == 1;
                        let btnClass = isRead 
                            ? "bg-green-600/20 text-green-400 border border-green-500/30 hover:bg-green-600/40" 
                            : "bg-zinc-800 text-zinc-300 hover:bg-zinc-700 hover:text-white";
                            
                        html += `<a href="/read.php?chapter_id=${ch.chapter_id}" class="text-center py-2 px-1 rounded block text-sm font-semibold transition-colors ${btnClass}">
                            Ch. ${chapterNum}
                        </a>`;
                    });
                    html += '</div>';
                    modalList.innerHTML = html;
                })
                .catch(err => {
                    modalList.innerHTML = '<div class="text-red-400 text-center py-4">Error loading chapters.</div>';
                });
            }
        });
        const chapterModal = document.getElementById('chapter-modal');
        const modalCloseBtn = document.getElementById('modal-close-btn');
        if (modalCloseBtn) modalCloseBtn.onclick = () => chapterModal.classList.add('hidden');
        if (chapterModal) {
            chapterModal.onclick = (e) => { if (e.target === chapterModal || e.target.id === 'modal-backdrop') chapterModal.classList.add('hidden'); };
        }
    });
    </script>
    </body>
</html>