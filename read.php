<?php ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';
$site_base_url = 'https://mangalit.org';
$site_name = 'Mangalit';
function formatChapterNumber($number) {
    $num = floatval($number);
    if (intval($num) == $num) {
        return intval($num);
    }
    return rtrim(rtrim($num, '0'), '.');
}
function generateChapterUrl($manga_slug, $chapter_data) {
    if (!empty($chapter_data['volume_number']) && $chapter_data['volume_number'] > 0) {
        return '/' . htmlspecialchars($manga_slug) . '/volume/' . htmlspecialchars($chapter_data['volume_number']) . '/' . htmlspecialchars($chapter_data['chapter_number']);
    } else {
        return '/' . htmlspecialchars($manga_slug) . '/' . htmlspecialchars($chapter_data['chapter_number']);
    }
}
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
include("config.php");
function is_ajax_request() {
    return (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    );
}
if (isset($_GET['slug']) && isset($_GET['chapter'])) {
    $slug = $_GET['slug'];
    $chapter_number = $_GET['chapter'];
    error_log("Chapter request - Slug: $slug, Chapter: $chapter_number");
    if (isset($_GET['volume'])) {
        $volume_number = $_GET['volume'];
        error_log("Volume request - Volume: $volume_number");
        $sql = "SELECT c.id AS chapter_id, c.chapter_number, c.chapter_name, m.id AS manga_id, m.title AS manga_title, m.author, m.display_layout, v.id AS volume_id, v.volume_number, m.slug, m.cover_image FROM chapters c JOIN mangas m ON c.manga_id = m.id LEFT JOIN volumes v ON c.volume_id = v.id WHERE m.slug = ? AND c.chapter_number = ? AND v.volume_number = ? LIMIT 1";
        $stmt_chapter = $conn->prepare($sql);
        $stmt_chapter->bind_param("ssd", $slug, $chapter_number, $volume_number);
    } else {
        $sql = "SELECT c.id AS chapter_id, c.chapter_number, c.chapter_name, m.id AS manga_id, m.title AS manga_title, m.author, m.display_layout, v.id AS volume_id, v.volume_number, m.slug, m.cover_image FROM chapters c JOIN mangas m ON c.manga_id = m.id LEFT JOIN volumes v ON c.volume_id = v.id WHERE m.slug = ? AND c.chapter_number = ? LIMIT 1";
        $stmt_chapter = $conn->prepare($sql);
        $stmt_chapter->bind_param("ss", $slug, $chapter_number);
    }
    $stmt_chapter->execute();
    $result_chapter = $stmt_chapter->get_result();
    if ($result_chapter->num_rows === 0) {
        error_log("Chapter not found for slug: $slug, chapter: $chapter_number");
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Chapter not found.']);
        } else {
            header("Location: /$slug");
            exit;
        }
        exit;
    }
    $chapter = $result_chapter->fetch_assoc();
    error_log("Chapter found: " . print_r($chapter, true));
    $stmt_chapter->close();
    $chapter_id = $chapter['chapter_id'];
    $manga_id = $chapter['manga_id'];
} else {
    if (!isset($_GET['chapter_id']) || !is_numeric($_GET['chapter_id'])) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid chapter ID']);
        } else {
            header("Location: /");
            exit;
        }
        exit;
    }
    $chapter_id = (int)$_GET['chapter_id'];
    $sql_chapter = "SELECT 
                        c.id AS chapter_id,
                        c.chapter_number,
                        c.chapter_name,
                        m.id AS manga_id,
                        m.title AS manga_title,
                        m.author,
                        m.display_layout,
                        m.slug,
                        m.cover_image,
                        v.id AS volume_id,
                        v.volume_number
                    FROM chapters c
                    JOIN mangas m ON c.manga_id = m.id
                    LEFT JOIN volumes v ON c.volume_id = v.id
                    WHERE c.id = ?";
    $stmt_chapter = $conn->prepare($sql_chapter);
    if (!$stmt_chapter) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Error preparing chapter query: ' . $conn->error]);
        } else {
            header("Location: /");
            exit;
        }
        exit;
    }
    $stmt_chapter->bind_param("i", $chapter_id);
    $stmt_chapter->execute();
    $result_chapter = $stmt_chapter->get_result();
    if ($result_chapter->num_rows === 0) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Chapter not found.']);
        } else {
            header("Location: /");
            exit;
        }
        exit;
    }
    $chapter = $result_chapter->fetch_assoc();
    $stmt_chapter->close();
    $manga_id = $chapter['manga_id'];
    if (isset($_GET['chapter_id']) && !empty($chapter['slug'])) {
        $seo_url = generateChapterUrl($chapter['slug'], $chapter);
        header("Location: $seo_url", true, 301);
        exit();
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $check_stmt = $conn->prepare("SELECT id, status, has_reading_progress FROM user_mangas WHERE user_id = ? AND manga_id = ?");
    $check_stmt->bind_param("ii", $user_id, $manga_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if ($row['status'] !== 'ongoing') {
            $update_stmt = $conn->prepare("UPDATE user_mangas SET status = 'ongoing' WHERE id = ?");
            $update_stmt->bind_param("i", $row['id']);
            $update_stmt->execute();
            $update_stmt->close();
        }
        if (is_null($row['has_reading_progress']) || $row['has_reading_progress'] == 0) {
            $update_progress_flag = $conn->prepare("UPDATE user_mangas SET has_reading_progress = TRUE WHERE user_id = ? AND manga_id = ?");
            $update_progress_flag->bind_param("ii", $user_id, $manga_id);
            $update_progress_flag->execute();
            $update_progress_flag->close();
        }
    } else {
        $latest_chapter_stmt = $conn->prepare("SELECT MAX(upload_date) AS latest_upload FROM chapters WHERE manga_id = ?");
        if ($latest_chapter_stmt) {
            $latest_chapter_stmt->bind_param("i", $manga_id);
            $latest_chapter_stmt->execute();
            $latest_chapter_stmt->bind_result($latest_upload);
            $latest_chapter_stmt->fetch();
            $latest_chapter_stmt->close();
        } else {
            $latest_upload = false;
        }
        if ($latest_upload) {
            $started_at = date('Y-m-d H:i:s', strtotime($latest_upload) + 1);
        } else {
            $started_at = date('Y-m-d H:i:s');
        }
        $insert_stmt = $conn->prepare("INSERT INTO user_mangas (user_id, manga_id, status, started_at, has_reading_progress) VALUES (?, ?, 'ongoing', ?, TRUE)");
        $insert_stmt->bind_param("iis", $user_id, $manga_id, $started_at);
        $insert_stmt->execute();
        $insert_stmt->close();
        $lib_stmt = $conn->prepare("INSERT IGNORE INTO library (user_id, manga_id) VALUES (?, ?)");
        $lib_stmt->bind_param("ii", $user_id, $manga_id);
        $lib_stmt->execute();
        $lib_stmt->close();
    }
    $check_stmt->close();
    error_log("User $user_id visited chapter $chapter_id of manga $manga_id");
}
$sql_all_chapters = "SELECT 
                              c.id AS chapter_id, 
                              c.chapter_number, 
                              c.chapter_name,
                              COALESCE(v.volume_number, 0) AS volume_number,
                              v.id AS volume_id
                            FROM chapters c
                            LEFT JOIN volumes v ON c.volume_id = v.id
                            WHERE c.manga_id = ?
                            ORDER BY 
                                COALESCE(v.volume_number, 0) ASC,
                                c.chapter_number ASC";
$stmt_all = $conn->prepare($sql_all_chapters);
$stmt_all->bind_param("i", $manga_id);
$stmt_all->execute();
$result_all = $stmt_all->get_result();
$all_chapters = $result_all->fetch_all(MYSQLI_ASSOC);
$stmt_all->close();
$current_index = null;
foreach ($all_chapters as $index => $chap) {
    if ($chap['chapter_id'] == $chapter_id) {
        $current_index = $index;
        break;
    }
}
$prev_chapter_id = null;
$next_chapter_id = null;
if ($current_index !== null) {
    if ($current_index > 0) {
        $prev_chapter_id = $all_chapters[$current_index - 1]['chapter_id'];
    }
    if ($current_index < count($all_chapters) - 1) {
        $next_chapter_id = $all_chapters[$current_index + 1]['chapter_id'];
    }
}
$sql_images = "SELECT image_url, page_number 
                 FROM chapter_images 
                 WHERE chapter_id = ? 
                 ORDER BY page_number ASC";
$stmt_images = $conn->prepare($sql_images);
if (!$stmt_images) die("Error preparing images query: " . $conn->error);
$stmt_images->bind_param("i", $chapter_id);
$stmt_images->execute();
$result_images = $stmt_images->get_result();
$chapter_images = [];
if ($result_images->num_rows > 0) {
    $chapter_images = $result_images->fetch_all(MYSQLI_ASSOC);
}
$stmt_images->close();
$formatted_chapter_number = formatChapterNumber($chapter['chapter_number'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="/images/favicon.png" type="image/png">
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S06NGWDGSV"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-S06NGWDGSV');
</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Ch.<?= $formatted_chapter_number ?><?= !empty($chapter['chapter_name']) ? ': ' . htmlspecialchars(substr($chapter['chapter_name'], 0, 30)) : '' ?> | Read Free Online</title>
<meta name="description" content="Read <?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?><?= !empty($chapter['chapter_name']) ? ': ' . htmlspecialchars($chapter['chapter_name']) : '' ?> free online at Mangalit. High quality scans, no ads.">
<meta name="keywords" content="<?= htmlspecialchars($chapter['manga_title'] ?? '') ?>, chapter <?= $formatted_chapter_number ?>, <?= htmlspecialchars($chapter['author'] ?? '') ?>, manga, read manga online, free manga, <?= $site_name ?>">
<meta name="robots" content="index, follow">
<meta name="author" content="<?= $site_name ?>">
<meta name="copyright" content="Copyright © <?= date('Y') ?> <?= $site_name ?>. All rights reserved.">
<link rel="canonical" href="<?= $site_base_url ?><?= generateChapterUrl($chapter['slug'] ?? '', $chapter) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<meta property="og:site_name" content="<?= $site_name ?>">
<meta property="og:title" content="<?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?> | Read Online Free | <?= $site_name ?>">
<meta property="og:description" content="Read <?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?> online for free on <?= $site_name ?>. Author: <?= htmlspecialchars($chapter['author'] ?? '') ?>.">
<meta property="og:image" content="<?= (isset($chapter['cover_image']) && $chapter['cover_image'] && strpos($chapter['cover_image'], 'http') !== 0 && strpos($chapter['cover_image'], 'images/') !== 0 ? $site_base_url . '/images/' : '') . htmlspecialchars($chapter['cover_image'] ?? '') ?>">
<meta property="og:url" content="<?= $site_base_url ?><?= generateChapterUrl($chapter['slug'] ?? '', $chapter) ?>">
<meta property="og:type" content="book">
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="<?= $site_base_url ?><?= generateChapterUrl($chapter['slug'] ?? '', $chapter) ?>">
<meta property="twitter:title" content="<?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?> | Read Online Free | <?= $site_name ?>">
<meta property="twitter:description" content="Read <?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?> online for free on <?= $site_name ?>. Author: <?= htmlspecialchars($chapter['author'] ?? '') ?>.">
<meta property="twitter:image" content="<?= (isset($chapter['cover_image']) && $chapter['cover_image'] && strpos($chapter['cover_image'], 'http') !== 0 && strpos($chapter['cover_image'], 'images/') !== 0 ? $site_base_url . '/images/' : '') . htmlspecialchars($chapter['cover_image'] ?? '') ?>">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Home",
      "item": "<?= $site_base_url ?>/"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "<?= htmlspecialchars($chapter['manga_title'] ?? '') ?>",
      "item": "<?= $site_base_url ?>/<?= htmlspecialchars($chapter['slug'] ?? '') ?>"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "Chapter <?= $formatted_chapter_number ?><?= !empty($chapter['chapter_name']) ? ': ' . htmlspecialchars($chapter['chapter_name'] ?? '') : '' ?>",
      "item": "<?= $site_base_url ?><?= generateChapterUrl($chapter['slug'] ?? '', $chapter) ?>"
    }
  ]
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Chapter",
  "name": "<?= htmlspecialchars($chapter['manga_title'] ?? '') ?> Chapter <?= $formatted_chapter_number ?><?= !empty($chapter['chapter_name']) ? ': ' . htmlspecialchars($chapter['chapter_name'] ?? '') : '' ?>",
  "partOfSeries": {
    "@type": "BookSeries",
    "name": "<?= htmlspecialchars($chapter['manga_title'] ?? '') ?>"
  },
  "position": "<?= $formatted_chapter_number ?>",
  "url": "<?= $site_base_url ?><?= generateChapterUrl($chapter['slug'] ?? '', $chapter) ?>",
  "publisher": {
    "@type": "Organization",
    "name": "<?= $site_name ?>"
  }
}
</script>
    <style>
        body {
            margin-top: 3rem;
        }
        header {
            z-index: 50;
        }
            display: none;
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
            display: flex;
            transition: transform 0.3s ease-in-out;
        }
        .slider-slide {
            flex: 0 0 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .slider-slide img {
            max-width: 100%;
            max-height: 90vh;
            object-fit: contain;
            user-select: none; 
        }
            display: block !important;
        }
        .control-panel {
            position: fixed;
            bottom: 1rem;
            right: 1rem;
            z-index: 100;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.5rem;
        }
        .control-icon {
            width: 40px;
            height: 40px;
            cursor: pointer;
            background: rgba(0, 0, 0, 0.7);
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        .control-icon:hover {
            background: rgba(0, 0, 0, 0.9);
            transform: scale(1.1);
        }
        .navbar-hidden {
            transform: translateY(-100%);
        }
        html, body { height: 100%; }
        body { min-height: 100vh; display: flex; flex-direction: column; }
        .container { flex: 1 0 auto; }
        footer { flex-shrink: 0; }
        .parallelogram-block {
            flex: 1 1 0;
            height: 8px;
            margin: 0 0.5px;
            background: rgba(255, 255, 255, 0.1);
            transition: background 0.2s;
            transform: skew(-25deg);
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);
        }
        .progress-block {
            background: rgba(255, 255, 255, 0.1);
        }
        .progress-block.active {
            background: linear-gradient(90deg, #ef4444, #f72585);
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
        }
        .image-container {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
        }
        .image-placeholder {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: transparent; 
            z-index: 1;
            transition: opacity 0.3s ease;
        }
        .image-placeholder.hidden {
            opacity: 0;
            pointer-events: none;
        }
        .loading-spinner-small {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-top: 4px solid #ef4444;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        .loading-text-small {
            display: none;
        }
        .vertical-batch-img {
            position: relative;
            z-index: 2;
            transition: opacity 0.3s ease;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .vertical-batch-img.loading {
            opacity: 0;
        }
        .vertical-batch-img.loaded {
            opacity: 1;
        }
        .lazy-load {
            transition: opacity 0.3s ease-in-out;
        }
        .lazy-load:not([src*="data:image"]) {
            opacity: 1;
        }
        .vertical-batch-img {
            will-change: transform;
        }
        .ad-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin: 1.5rem 0;
            min-height: 50px; 
            overflow: hidden; 
            text-align: center;
        }
        .ad-desktop { display: inline-block; }
        .ad-mobile { display: none; }
        @media only screen and (max-width: 768px) {
            .ad-desktop { display: none; }
            .ad-mobile { display: inline-block; }
            .ad-container { overflow: hidden; }
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(10, 10, 10, 0.95); 
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.3s ease-out;
        }
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 6px solid 
            border-top: 6px solid 
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @media (max-width: 768px) {
            .control-panel {
                bottom: 0.5rem;
                right: 0.5rem;
            }
            .control-icon {
                width: 36px;
                height: 36px;
                padding: 6px;
            }
            header {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }
            .slider-slide img {
                max-height: 85vh;
            }
                height: 8px;
            }
            .parallelogram-block {
                height: 6px;
            }
        }
        select, a, button {
            min-height: 44px;
            min-width: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        body.chapter-completed .chapter-list-btn {
            background-color: #ef4444; 
            border-color: #ef4444; 
            color: #fff; 
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-[#121212] text-gray-300 font-sans min-h-screen">
<main class="flex-grow flex flex-col">
    <div id="loadingOverlay">
        <div style="text-align: center; position: relative;">
            <div class="loading-spinner"></div>
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                <img src="/images/favicon.png" alt="Mangalit Logo" style="width: 24px; height: 24px; filter: drop-shadow(0 0 5px rgba(239, 68, 68, 0.7));">
            </div>
        </div>
    </div>
    <script>
        function hideLoadingOverlay() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.style.opacity = '0';
                setTimeout(() => {
                    loadingOverlay.style.display = 'none';
                }, 300);
            }
        }
        window.addEventListener('load', hideLoadingOverlay);
        document.addEventListener('DOMContentLoaded', function() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                if (document.readyState === 'complete') {
                    hideLoadingOverlay();
                }
            }
        });
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && document.readyState === 'complete') {
                hideLoadingOverlay();
            }
        });
    </script>
    <div id="navbarContainer">
        <?php include("navbar.php"); ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navbarContainer = document.getElementById('navbarContainer');
            if (navbarContainer) {
                setTimeout(() => {
                    navbarContainer.style.opacity = '1';
                }, 100);
            }
        });
    </script>
    <header class="top-0 left-0 right-0 py-2 z-40 pt-20" style="opacity: 0; transition: opacity 0.3s ease-in;">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('header');
            if (header) {
                setTimeout(() => {
                    header.style.opacity = '1';
                }, 100);
            }
        });
    </script>
        <!--ads-->
        <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
        <!--ads-->
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-xl font-bold truncate">
                <?= htmlspecialchars($chapter['manga_title'] ?? '') ?>
            </h1>
            <div class="mt-1">
                <span class="px-2 py-1 bg-gray-700 rounded-full text-xs">
                    <?php if ($chapter['volume_number']): ?>
                        Vol.<?= $chapter['volume_number'] ?> • 
                    <?php endif; ?>
                    Ch.<?= $formatted_chapter_number ?>
                </span>
                <?php if (!empty($chapter['chapter_name'])): ?>
                    <p class="mt-1 text-gray-300 italic text-xs">
                        "<?= htmlspecialchars($chapter['chapter_name'] ?? '') ?>"
                    </p>
                <?php endif; ?>
            </div>
            <nav class="mt-2 flex items-center justify-center gap-2 flex-wrap">
                <?php if ($prev_chapter_id): ?>
                    <?php 
                    $prev_chapter_data = null;
                    foreach ($all_chapters as $chap) {
                        if ($chap['chapter_id'] == $prev_chapter_id) {
                            $prev_chapter_data = $chap;
                            break;
                        }
                    }
                    ?>
                    <a href="<?= generateChapterUrl($chapter['slug'] ?? '', $prev_chapter_data) ?>" class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg transition-colors text-sm">
                        ← Previous
                    </a>
                <?php else: ?>
                    <span class="bg-gray-800 cursor-not-allowed px-3 py-1 rounded-lg text-gray-500 text-sm">
                        ← Previous
                    </span>
                <?php endif; ?>
                <div class="relative">
                    <select id="chapterSelect" onchange="window.location.href=(this.options[this.selectedIndex].getAttribute('data-volume') ? '/<?= htmlspecialchars($chapter['slug'] ?? '') ?>/volume/' + this.options[this.selectedIndex].getAttribute('data-volume') + '/' + this.options[this.selectedIndex].getAttribute('data-chapter') : '/<?= htmlspecialchars($chapter['slug'] ?? '') ?>/' + this.options[this.selectedIndex].getAttribute('data-chapter'));" class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg appearance-none cursor-pointer pr-8 text-sm">
                        <?php foreach ($all_chapters as $chap): ?>
                            <option value="<?= $chap['chapter_id'] ?>" data-chapter="<?= htmlspecialchars($chap['chapter_number']) ?>" data-volume="<?= !empty($chap['volume_number']) && $chap['volume_number'] > 0 ? htmlspecialchars($chap['volume_number']) : '' ?>" <?= $chap['chapter_id'] == $chapter_id ? 'selected' : '' ?>>
                                <?php if ($chap['volume_number'] > 0): ?>
                                    Vol.<?= $chap['volume_number'] ?> •
                                <?php endif; ?>
                                Ch. <?= formatChapterNumber($chap['chapter_number']) ?><?= !empty($chap['chapter_name']) ? ' - ' . htmlspecialchars($chap['chapter_name'] ?? '') : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                <?php if ($next_chapter_id): ?>
                    <?php 
                    $next_chapter_data = null;
                    foreach ($all_chapters as $chap) {
                        if ($chap['chapter_id'] == $next_chapter_id) {
                            $next_chapter_data = $chap;
                            break;
                        }
                    }
                    ?>
                    <a href="<?= generateChapterUrl($chapter['slug'] ?? '', $next_chapter_data) ?>" class="next-chapter-btn bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg transition-colors text-sm">
                        Next → 
                    </a>
                <?php else: ?>
                    <span class="bg-gray-800 cursor-not-allowed px-3 py-1 rounded-lg text-gray-500 text-sm">
                        Next →
                    </span>
                <?php endif; ?>
            </nav>
            <!--ads-->
            <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
            <!--ads-->
        </div>
    </header>
    <main class="pt-6 pb-32" id="mainContainer" style="opacity: 0; transition: opacity 0.3s ease-in;">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mainContainer = document.getElementById('mainContainer');
            if (mainContainer) {
                setTimeout(() => {
                    mainContainer.style.opacity = '1';
                }, 100);
            }
        });
    </script>
        <?php if (empty($chapter_images)): ?>
            <div class="text-center text-gray-400">
                No images found for this chapter.
            </div>
        <?php else: ?>
            <div id="verticalLayout" class="flex flex-col items-center">
                <?php 
                $total_images = count($chapter_images);
                $ad_positions = [];
                if ($total_images > 8) {
                    $next_ad = rand(4, 7);
                    while ($next_ad < $total_images - 3) {
                        $ad_positions[] = $next_ad;
                        $next_ad += rand(6, 10);
                    }
                }
                foreach ($chapter_images as $index => $image): ?>
                    <div class="w-full flex justify-center">
                        <div class="image-container">
                            <div class="image-placeholder" id="placeholder-<?= $index ?>">
                                <div class="loading-spinner-small"></div>
                            </div>
                            <img <?= $index < 3 ? 'src' : 'data-src' ?>="<?= htmlspecialchars($image['image_url']) ?>"
                                 <?= $index >= 3 ? 'src="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'600\' viewBox=\'0 0 400 600\'%3E%3Crect width=\'400\' height=\'600\' fill=\'%23374151\'/%3E%3C/svg%3E"' : '' ?>
                                 alt="<?= htmlspecialchars($chapter['manga_title'] ?? '') ?> chapter <?= $formatted_chapter_number ?> page <?= htmlspecialchars($image['page_number']) ?>"
                                 class="<?= $index >= 3 ? 'lazy-load ' : '' ?>vertical-batch-img max-w-full<?= $index >= 3 ? ' loading' : ' loaded' ?>"
                                 loading="<?= $index < 3 ? 'eager' : 'lazy' ?>"
                                 width="800"
                                 height="1200"
                                 onerror="this.onerror=null;this.src='/images/808080.png';hidePlaceholder(<?= $index ?>);"
                                 onload="hidePlaceholder(<?= $index ?>);">
                        </div>
                    </div>
                    <?php 
                    if (in_array($index, $ad_positions)): ?>
                    <!--ads-->
                    <?php echo render_ad('Banner_468x60', 'Banner_300x250'); ?>
                    <!--ads-->
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div id="horizontalLayout" class="hidden">
                <div id="sliderTrack">
                    <?php foreach ($chapter_images as $index => $image): ?>
                        <div class="slider-slide">
                            <div class="image-container">
                                <div class="image-placeholder" id="h-placeholder-<?= $index ?>">
                                    <div class="loading-spinner-small"></div>
                                </div>
                                <img src="<?= htmlspecialchars($image['image_url']) ?>" 
                                     alt="<?= htmlspecialchars($chapter['manga_title'] ?? '') ?> chapter <?= $formatted_chapter_number ?> page <?= htmlspecialchars($image['page_number']) ?>" 
                                     class="slider-img" 
                                     loading="lazy"
                                     width="800"
                                     height="1200"
                                     onerror="this.onerror=null;this.src='/images/808080.png';hideHorizontalPlaceholder(<?= $index ?>);"
                                     onload="hideHorizontalPlaceholder(<?= $index ?>);">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
         <div class="mt-8 mb-12">
            <!--ads-->
             <div class="container mx-auto px-4 text-center">
                <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
                <!--ads-->
                <nav class="mt-2 flex items-center justify-center gap-2 flex-wrap">
                     <?php if ($prev_chapter_id): ?>
                         <?php 
                         $prev_chapter_data = null;
                         foreach ($all_chapters as $chap) {
                             if ($chap['chapter_id'] == $prev_chapter_id) {
                                 $prev_chapter_data = $chap;
                                 break;
                             }
                         }
                         ?>
                         <a href="<?= generateChapterUrl($chapter['slug'] ?? '', $prev_chapter_data) ?>" class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg transition-colors text-sm">
                             ← Previous
                         </a>
                     <?php else: ?>
                         <span class="bg-gray-800 cursor-not-allowed px-3 py-1 rounded-lg text-gray-500 text-sm">
                             ← Previous
                         </span>
                     <?php endif; ?>
                     <div class="relative">
                         <select id="chapterSelectFooter" onchange="window.location.href=(this.options[this.selectedIndex].getAttribute('data-volume') ? '/<?= htmlspecialchars($chapter['slug'] ?? '') ?>/volume/' + this.options[this.selectedIndex].getAttribute('data-volume') + '/' + this.options[this.selectedIndex].getAttribute('data-chapter') : '/<?= htmlspecialchars($chapter['slug'] ?? '') ?>/' + this.options[this.selectedIndex].getAttribute('data-chapter'));" class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg appearance-none cursor-pointer pr-8 text-sm">
                             <?php foreach ($all_chapters as $chap): ?>
                                 <option value="<?= $chap['chapter_id'] ?>" data-chapter="<?= htmlspecialchars($chap['chapter_number']) ?>" data-volume="<?= !empty($chap['volume_number']) && $chap['volume_number'] > 0 ? htmlspecialchars($chap['volume_number']) : '' ?>" <?= $chap['chapter_id'] == $chapter_id ? 'selected' : '' ?>>
                                     <?php if ($chap['volume_number'] > 0): ?>
                                         Vol.<?= $chap['volume_number'] ?> •
                                     <?php endif; ?>
                                     Ch. <?= formatChapterNumber($chap['chapter_number']) ?><?= !empty($chap['chapter_name']) ? ' - ' . htmlspecialchars($chap['chapter_name'] ?? '') : '' ?>
                                 </option>
                             <?php endforeach; ?>
                         </select>
                         <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-400">
                             <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                             </svg>
                         </div>
                     </div>
                     <?php if ($next_chapter_id): ?>
                         <?php 
                         $next_chapter_data = null;
                         foreach ($all_chapters as $chap) {
                             if ($chap['chapter_id'] == $next_chapter_id) {
                                 $next_chapter_data = $chap;
                                 break;
                             }
                         }
                         ?>
                         <a href="<?= generateChapterUrl($chapter['slug'] ?? '', $next_chapter_data) ?>" class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded-lg transition-colors text-sm">
                             Next → 
                         </a>
                     <?php else: ?>
                         <span class="bg-gray-800 cursor-not-allowed px-3 py-1 rounded-lg text-gray-500 text-sm">
                             Next →
                         </span>
                     <?php endif; ?>
                 </nav>
                 <!--ads-->
                 <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
                <!--ads-->
             </div>
         </div>
    </main>
    <div id="progressBarContainer" style="display: flex; justify-content: center; align-items: center; gap: 2px; position: fixed; bottom: 0; left: 0; right: 0; height: 10px; z-index: 1000; background: rgba(0, 0, 0, 0.5); pointer-events: auto; opacity: 0; transition: opacity 0.3s ease-in;">
        <?php for ($i = 0; $i < count($chapter_images); $i++): ?>
            <div class="progress-block parallelogram-block" data-page="<?= $i ?>"></div>
        <?php endfor; ?>
    </div>
    <div class="control-panel">
        <a href="/<?= htmlspecialchars($chapter['slug']) ?>" id="backToMangaBtn" title="Back to Manga" style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: rgba(0,0,0,0.7); border-radius: 50%; margin-bottom: 0.5rem; text-decoration: none; transition: background 0.3s;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M15 19L8 12L15 5" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
        <button id="goToTopBtn" title="Go to Top" style="display: none; align-items: center; justify-content: center; width: 40px; height: 40px; background: rgba(0,0,0,0.7); border-radius: 50%; margin-bottom: 0.5rem; text-decoration: none; transition: background 0.3s; border: none; cursor: pointer;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 19V5M5 12L12 5L19 12" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
        <div id="layoutToggle" class="control-icon flex items-center justify-center cursor-pointer" title="Switch Layout">
            <i class="fas fa-grip-vertical text-white text-xl"></i>
        </div>
    </div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const navbar = document.getElementById('navbar');
    const verticalLayout = document.getElementById('verticalLayout');
    const horizontalLayout = document.getElementById('horizontalLayout');
    const sliderTrack = document.getElementById('sliderTrack');
    const layoutToggleBtn = document.getElementById('layoutToggle');
    const progressBlocks = document.querySelectorAll('#progressBarContainer .progress-block');
    function showCompletionMessage(message) {
        let messageElement = document.getElementById('completion-message');
        if (!messageElement) {
            messageElement = document.createElement('div');
            messageElement.id = 'completion-message';
            messageElement.style.position = 'fixed';
            messageElement.style.bottom = '20px';
            messageElement.style.left = '50%';
            messageElement.style.transform = 'translateX(-50%)';
            messageElement.style.backgroundColor = 'rgba(0, 0, 0, 0.8)';
            messageElement.style.color = 'white';
            messageElement.style.padding = '10px 20px';
            messageElement.style.borderRadius = '5px';
            messageElement.style.zIndex = '10000';
            messageElement.style.fontSize = '14px';
            messageElement.style.textAlign = 'center';
            messageElement.style.transition = 'opacity 0.3s';
            document.body.appendChild(messageElement);
        }
        messageElement.textContent = message;
        messageElement.style.opacity = '1';
        setTimeout(() => {
            messageElement.style.opacity = '0';
        }, 3000);
    }
    const chapterId = <?= $chapter_id ?>;
    const mangaId = <?= json_encode($chapter['manga_id'] ?? '') ?>;
    const chapterNumber = <?= json_encode($chapter['chapter_number'] ?? '') ?>;
    const totalPages = <?= count($chapter_images) ?>;
    const defaultLayout = <?= json_encode($chapter['display_layout'] ?? 'vertical') ?>;
    const mangaIdInt = parseInt(mangaId) || 0;
    const chapterIdInt = parseInt(chapterId) || 0;
    const chapterNumberFloat = parseFloat(chapterNumber) || 0.0;
    console.log('Chapter data - mangaId:', mangaId, 'chapterId:', chapterId, 'chapterNumber:', chapterNumber);
    console.log('Parsed data - mangaIdInt:', mangaIdInt, 'chapterIdInt:', chapterIdInt, 'chapterNumberFloat:', chapterNumberFloat);
    let lastScroll = 0;
    let chapterCompleted = false;
    let currentSlide = 0;
    function hidePlaceholder(index) {
        const placeholder = document.getElementById('placeholder-' + index);
        const imgs = document.querySelectorAll('#verticalLayout .vertical-batch-img');
        const image = imgs[index] || null;
        if (placeholder) {
            placeholder.classList.add('hidden');
        }
        if (image) {
            image.classList.remove('loading');
            image.classList.add('loaded');
        }
    }
    function hideHorizontalPlaceholder(index) {
        const placeholder = document.getElementById('h-placeholder-' + index);
        const imgs = document.querySelectorAll('#horizontalLayout .slider-img');
        const image = imgs[index] || null;
        if (placeholder) {
            placeholder.classList.add('hidden');
        }
        if (image) {
            image.classList.add('loaded');
        }
    }
    let savedLayout = localStorage.getItem('layout') || defaultLayout;
    localStorage.setItem('layout', savedLayout);
    function applyLayout(layout) {
        const layoutIcon = layoutToggleBtn.querySelector('i');
        layoutIcon.style.transition = 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
        layoutIcon.style.transform = 'rotate(360deg)';
        setTimeout(() => {
            layoutIcon.style.transition = 'none';
            layoutIcon.style.transform = 'rotate(0deg)';
        }, 500);
        if (layout === 'horizontal') {
            verticalLayout.classList.add('hidden');
            horizontalLayout.classList.add('active');
            if (layoutIcon) {
                layoutIcon.className = 'fas fa-grip-vertical text-white text-xl';
            }
            initHorizontalSlider();
        } else {
            verticalLayout.classList.remove('hidden');
            horizontalLayout.classList.remove('active');
            if (layoutIcon) {
                layoutIcon.className = 'fas fa-grip-horizontal text-white text-xl';
            }
        }
    }
    layoutToggleBtn.addEventListener('click', () => {
        let currentLayout = localStorage.getItem('layout') || 'vertical';
        let newLayout = currentLayout === 'horizontal' ? 'vertical' : 'horizontal';
        localStorage.setItem('layout', newLayout);
        applyLayout(newLayout);
        setTimeout(updateProgressBarBlocks, 100);
    });
    let lastPageRead = parseInt(localStorage.getItem(`lastPageRead_${chapterId}`)) || 0;
    function highlightProgressBlocks(pageIdx) {
        console.log('Highlighting progress blocks - pageIdx:', pageIdx, 'totalPages:', totalPages);
        progressBlocks.forEach((block, idx) => {
            const isActive = idx <= pageIdx;
            block.classList.toggle('active', isActive);
            console.log('Block', idx, 'set to active:', isActive);
        });
        if (progressBlocks.length !== totalPages) {
            console.warn('Progress blocks/page count mismatch:', progressBlocks.length, totalPages);
        }
        if (pageIdx >= totalPages - 1) {
            console.log('Last page reached, checking for completion');
            setTimeout(() => {
                const currentIdx = (localStorage.getItem('layout') === 'horizontal') ? currentSlide : getCurrentVerticalPage();
                if (currentIdx >= totalPages - 1) {
                    checkChapterCompletion();
                }
            }, 1000); 
        }
    }
    function setLastPageRead(pageIdx) {
        const oldPageRead = lastPageRead;
        pageIdx = Math.max(0, Math.min(pageIdx, totalPages - 1));
        lastPageRead = pageIdx;
        console.log('Setting last page read - old:', oldPageRead, 'new:', pageIdx, 'totalPages:', totalPages);
        localStorage.setItem(`lastPageRead_${chapterId}`, pageIdx);
        highlightProgressBlocks(pageIdx);
    }
    function getCurrentVerticalPage() {
        let mostVisibleIdx = 0;
        let maxVisibleRatio = 0;
        const imgs = document.querySelectorAll('#verticalLayout .vertical-batch-img');
        console.log('Getting current vertical page - total images:', imgs.length);
        imgs.forEach((img, idx) => {
            const rect = img.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const visibleHeight = Math.max(0, Math.min(rect.bottom, viewportHeight) - Math.max(rect.top, 0));
            const visibleRatio = visibleHeight / Math.max(1, img.offsetHeight);
            console.log('Image', idx, 'visible ratio:', visibleRatio);
            if (visibleRatio > maxVisibleRatio) {
                maxVisibleRatio = visibleRatio;
                mostVisibleIdx = idx;
            }
            if (idx === imgs.length - 1 && visibleRatio >= 1.0) {
                console.log('Last image is fully visible, checking for completion');
                setTimeout(() => {
                    const currentIdx = getCurrentVerticalPage();
                    if (currentIdx === imgs.length - 1) {
                        checkChapterCompletion();
                    }
                }, 1000); 
            }
        });
        console.log('Most visible page index:', mostVisibleIdx);
        return mostVisibleIdx;
    }
    function updateProgressBarBlocks() {
        let pageIdx = (localStorage.getItem('layout') === 'horizontal') ? currentSlide : getCurrentVerticalPage();
        console.log('Updating progress bar - layout:', localStorage.getItem('layout'), 'pageIdx:', pageIdx);
        setLastPageRead(pageIdx);
        window.dispatchEvent(new CustomEvent('progressUpdate', { detail: { currentPage: pageIdx, totalPages: totalPages } }));
    }
    function checkChapterCompletion() {
        if (chapterCompleted) return;
        const activeBlocks = document.querySelectorAll('#progressBarContainer .progress-block.active').length;
        console.log('Checking completion - activeBlocks:', activeBlocks, 'totalPages:', totalPages);
        if (activeBlocks === totalPages) {
            console.log('All pages read, marking chapter as completed');
            markChapterCompleted();
        } else {
            console.log('Chapter not yet complete -', activeBlocks, 'of', totalPages, 'pages read');
        }
    }
    let completionInFlight = false;
    function markChapterCompleted() {
        if (chapterCompleted || completionInFlight) {
            console.log('Completion already processed or in-flight');
            return;
        }
        chapterCompleted = true;
        completionInFlight = true;
        console.log('Submitting completion - mangaIdInt:', mangaIdInt, 'chapterIdInt:', chapterIdInt, 'chapterNumberFloat:', chapterNumberFloat);
        const progressBarContainer = document.getElementById('progressBarContainer');
        if (progressBarContainer) {
            progressBarContainer.style.backgroundColor = 'rgba(34, 197, 94, 0.3)';
        }
        document.body.classList.add('chapter-completed');
        localStorage.removeItem(`chapterStartTime_${chapterId}`);
        const body = `action=update_reading_status&chapter_id=${Number(chapterIdInt)}`;
        console.log('POST body =>', body);
        const url = '/manga_actions.php';
        console.log('Fetching URL:', url);
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body,
            credentials: 'same-origin'
        })
        .then(async response => {
            console.log('Fetch response status:', response.status, 'statusText:', response.statusText);
            const text = await response.text();
            console.log('Raw server response:', text);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            try {
                return JSON.parse(text);
            } catch(e) {
                console.error('Failed to parse JSON response:', e);
                throw new Error('Invalid JSON: ' + text);
            }
        })
        .then(data => {
            console.log('Parsed response data:', data);
            if (data.success) {
                console.log('Chapter completion successfully recorded in database');
                if (window.opener) {
                    window.opener.postMessage({ type: 'chapterCompleted', mangaId: mangaIdInt, chapterId: chapterIdInt }, '*');
                }
                window.dispatchEvent(new CustomEvent('chapterCompleted', { detail: { mangaId: mangaIdInt, chapterId: chapterIdInt } }));
                setTimeout(() => { 
                    if (progressBarContainer) progressBarContainer.style.backgroundColor = 'rgba(0, 0, 0, 0.5)';
                    document.body.classList.remove('chapter-completed');
                }, 2000);
            } else {
                console.error('Failed to mark chapter as completed:', data.message);
                chapterCompleted = false;
                if (progressBarContainer) {
                    progressBarContainer.style.backgroundColor = 'rgba(239, 68, 68, 0.3)';
                    setTimeout(() => { progressBarContainer.style.backgroundColor = 'rgba(0, 0, 0, 0.5)'; }, 2000);
                }
                document.body.classList.remove('chapter-completed');
            }
        })
        .catch(error => {
            console.error('Error marking chapter as completed:', error);
            chapterCompleted = false;
            if (progressBarContainer) {
                progressBarContainer.style.backgroundColor = 'rgba(239, 68, 68, 0.3)';
                setTimeout(() => { progressBarContainer.style.backgroundColor = 'rgba(0, 0, 0, 0.5)'; }, 2000);
            }
            document.body.classList.remove('chapter-completed');
        })
        .finally(() => {
            completionInFlight = false;
        });
    }
    function updateSlider() {
        if (!sliderTrack || !sliderTrack.children.length) return;
        const slideWidth = sliderTrack.children[0].offsetWidth;
        const newTranslate = -currentSlide * slideWidth;
        sliderTrack.style.transition = 'transform 0.3s ease-in-out';
        sliderTrack.style.transform = `translateX(${newTranslate}px)`;
        localStorage.setItem(`currentSlide_${chapterId}`, currentSlide);
        setTimeout(updateProgressBarBlocks, 50);
    }
    function initHorizontalSlider() {
        if (!sliderTrack || !sliderTrack.children.length) return;
        currentSlide = parseInt(localStorage.getItem(`currentSlide_${chapterId}`)) || 0;
        const slideWidth = sliderTrack.children[0].offsetWidth;
        const initialTranslate = -currentSlide * slideWidth;
        sliderTrack.style.transition = 'none';
        sliderTrack.style.transform = `translateX(${initialTranslate}px)`;
        setTimeout(updateProgressBarBlocks, 100);
        document.querySelectorAll('#horizontalLayout .slider-img').forEach((img, index) => {
            if (img.complete && img.naturalHeight !== 0) {
                hideHorizontalPlaceholder(index);
            }
        });
    }
    function setupSliderInteractions() {
        if (!sliderTrack) return;
        sliderTrack.querySelectorAll('.slider-img').forEach(img => {
            let isDragging = false, startX = 0, prevTranslate = 0, dragTranslate = 0, wasDragged = false;
            function dragStart(e) {
                if (e.type === 'mousedown' && e.button !== 0) return;
                isDragging = true;
                wasDragged = false; 
                startX = e.type.includes('mouse') ? e.pageX : e.touches[0].clientX;
                prevTranslate = -currentSlide * img.offsetWidth;
                dragTranslate = prevTranslate;
                sliderTrack.style.transition = 'none'; 
            }
            function dragMove(e) {
                if (!isDragging) return;
                const currentX = e.type.includes('mouse') ? e.pageX : e.touches[0].clientX;
                const diff = currentX - startX;
                if (Math.abs(diff) > 10) wasDragged = true;
                dragTranslate = prevTranslate + diff;
                sliderTrack.style.transform = `translateX(${dragTranslate}px)`;
            }
            function dragEnd() {
                if (!isDragging) return;
                isDragging = false;
                const movedBy = dragTranslate - prevTranslate;
                const swipeThreshold = img.offsetWidth * 0.2; 
                if (movedBy < -swipeThreshold && currentSlide < totalPages - 1) {
                    currentSlide++;
                } else if (movedBy > swipeThreshold && currentSlide > 0) {
                    currentSlide--;
                }
                updateSlider();
            }
            img.addEventListener('click', (e) => {
                if (wasDragged) return;
                const rect = img.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                if (clickX < rect.width / 3 && currentSlide > 0) {
                    currentSlide--;
                    updateSlider();
                } else if (clickX >= (rect.width * 2/3) && currentSlide < totalPages - 1) {
                    currentSlide++;
                    updateSlider();
                } else {
                    const targetSlide = Math.floor((clickX / rect.width) * (totalPages - 1));
                    if (targetSlide !== currentSlide) {
                        currentSlide = targetSlide;
                        updateSlider();
                        setTimeout(updateProgressBarBlocks, 50);
                    }
                }
            });
            img.addEventListener('mousedown', dragStart);
            img.addEventListener('mousemove', dragMove);
            window.addEventListener('mouseup', dragEnd); 
            img.addEventListener('mouseleave', () => { if (isDragging) dragEnd(); });
            img.addEventListener('touchstart', dragStart, { passive: true });
            img.addEventListener('touchmove', dragMove, { passive: true });
            img.addEventListener('touchend', dragEnd);
            img.addEventListener('dragstart', e => e.preventDefault());
        });
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    const altText = img.alt;
                    const pageMatch = altText.match(/page (\d+)/);
                    const index = pageMatch ? parseInt(pageMatch[1]) - 1 : 0;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy-load');
                    observer.unobserve(img);
                    img.onload = function() {
                        hidePlaceholder(index);
                        updateProgressBarBlocks();
                    };
                    img.onerror = function() {
                        this.src = '/images/808080.png';
                        hidePlaceholder(index);
                        updateProgressBarBlocks();
                    };
                }
            }
        });
    }, {
        rootMargin: '50px 0px', 
        threshold: 0.1
    });
    document.querySelectorAll('.lazy-load').forEach(img => {
        observer.observe(img);
        img.addEventListener('mouseenter', () => {
            const nextImages = document.querySelectorAll('.lazy-load');
            let preloadedCount = 0;
            Array.from(nextImages).forEach(nextImg => {
                if (preloadedCount < 2 && nextImg.dataset.src && !nextImg.src.includes('data:image')) {
                    const altText = nextImg.alt;
                    const pageMatch = altText.match(/page (\d+)/);
                    const index = pageMatch ? parseInt(pageMatch[1]) - 1 : 0;
                    nextImg.src = nextImg.dataset.src;
                    nextImg.classList.remove('lazy-load');
                    observer.unobserve(nextImg);
                    nextImg.onload = function() {
                        hidePlaceholder(index);
                        updateProgressBarBlocks();
                    };
                    nextImg.onerror = function() {
                        this.src = '/images/808080.png';
                        hidePlaceholder(index);
                        updateProgressBarBlocks();
                    };
                    preloadedCount++;
                }
            });
        });
        img.addEventListener('load', () => {
            updateProgressBarBlocks();
        });
    });
    let scrollTimeout;
    let fastScrollDetected = false;
    window.addEventListener('scroll', () => {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            const scrollSpeed = Math.abs(window.pageYOffset - lastScroll);
            if (scrollSpeed > 100) { 
                fastScrollDetected = true;
                document.querySelectorAll('.lazy-load').forEach(img => {
                    if (img.dataset.src) {
                        const altText = img.alt;
                        const pageMatch = altText.match(/page (\d+)/);
                        const index = pageMatch ? parseInt(pageMatch[1]) - 1 : 0;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy-load');
                        observer.unobserve(img);
                        img.onload = function() {
                            hidePlaceholder(index);
                            updateProgressBarBlocks();
                        };
                        img.onerror = function() {
                            this.src = '/images/808080.png';
                            hidePlaceholder(index);
                            updateProgressBarBlocks();
                        };
                    }
                });
            }
        }, 50);
    });
    document.querySelectorAll('#verticalLayout .vertical-batch-img').forEach((img, index) => {
        if (index < 3 && img.dataset.src) {
            img.src = img.dataset.src;
            img.classList.remove('lazy-load', 'loading');
            img.classList.add('loaded');
            img.onload = function() {
                hidePlaceholder(index);
                updateProgressBarBlocks();
            };
            img.onerror = function() {
                this.src = '/images/808080.png';
                hidePlaceholder(index);
                updateProgressBarBlocks();
            };
        }
    });
    document.querySelectorAll('#verticalLayout img').forEach(img => {
        img.addEventListener('error', () => {
            const altText = img.alt;
            const pageMatch = altText.match(/page (\d+)/);
            const index = pageMatch ? parseInt(pageMatch[1]) - 1 : 0;
            hidePlaceholder(index);
            updateProgressBarBlocks();
        });
    });
    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;
        navbar.classList.toggle('navbar-hidden', currentScroll > lastScroll && currentScroll > 10);
        lastScroll = currentScroll;
        clearTimeout(window.progressUpdateTimeout);
        window.progressUpdateTimeout = setTimeout(() => {
            updateProgressBarBlocks();
        }, 150);
    });
    document.addEventListener('keydown', (e) => {
        if (localStorage.getItem('layout') === 'horizontal') {
            if (e.key === 'ArrowRight' && currentSlide < totalPages - 1) {
                currentSlide++;
                updateSlider();
            } else if (e.key === 'ArrowLeft' && currentSlide > 0) {
                currentSlide--;
                updateSlider();
            }
        }
    });
    window.addEventListener('resize', () => {
        if (localStorage.getItem('layout') === 'horizontal') {
            initHorizontalSlider(); 
        }
        updateProgressBarBlocks();
    });
    applyLayout(savedLayout);
    highlightProgressBlocks(lastPageRead);
    setupSliderInteractions();
    const chapterStartTime = localStorage.getItem(`chapterStartTime_${chapterId}`);
    if (!chapterStartTime) {
        localStorage.setItem(`chapterStartTime_${chapterId}`, new Date().getTime());
    }
    setTimeout(updateProgressBarBlocks, 150);
    setTimeout(() => {
        progressBlocks.forEach((block, idx) => {
            block.addEventListener('click', () => {
                if (localStorage.getItem('layout') === 'horizontal') {
                    currentSlide = idx;
                    updateSlider();
                } else {
                    const imgs = document.querySelectorAll('#verticalLayout .vertical-batch-img');
                    if (imgs[idx]) {
                        imgs[idx].scrollIntoView({ behavior: 'smooth', block: 'start' });
                        setLastPageRead(idx);
                    }
                }
                setTimeout(updateProgressBarBlocks, 100);
            });
        });
    }, 200);
    if (savedLayout !== 'horizontal' && lastPageRead > 0) {
        const imgs = document.querySelectorAll('#verticalLayout .vertical-batch-img');
        setTimeout(() => {
            if (imgs[lastPageRead]) {
                imgs[lastPageRead].scrollIntoView({ behavior: 'auto', block: 'start' });
                setTimeout(updateProgressBarBlocks, 200);
            }
        }, 100);
    }
    document.querySelectorAll('#verticalLayout .vertical-batch-img').forEach((img, index) => {
        if (img.complete && img.naturalHeight !== 0) {
            hidePlaceholder(index);
        }
    });
    window.dispatchEvent(new Event('scroll'));
    setTimeout(updateProgressBarBlocks, 200);
    window.addEventListener('load', () => {
        console.log('Window load event fired');
        setTimeout(updateProgressBarBlocks, 500);
    });
    const progressBarContainer = document.getElementById('progressBarContainer');
    if (progressBarContainer) {
        setTimeout(() => {
            progressBarContainer.style.opacity = '1';
        }, 500);
    }
    window.addEventListener('visibilitychange', function() {
        console.log('Visibility change detected - document.hidden:', document.hidden);
        if (document.hidden) return;
        const currentPage = (localStorage.getItem('layout') === 'horizontal') ? currentSlide : getCurrentVerticalPage();
        console.log('Checking completion on visibility change - currentPage:', currentPage, 'totalPages:', totalPages);
        if (currentPage === totalPages - 1) {
            checkChapterCompletion();
        }
    });
    window.addEventListener('beforeunload', function() {
        if (!chapterCompleted) {
            localStorage.removeItem(`chapterStartTime_${chapterId}`);
        }
    });
    const goToTopBtn = document.getElementById('goToTopBtn');
    if (goToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                goToTopBtn.style.display = 'flex';
            } else {
                goToTopBtn.style.display = 'none';
            }
        });
        goToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
                });
        });
    }
});
</script>
<?php if (isset($conn) && $conn instanceof mysqli) { $conn->close(); } ?>

    <?php echo render_popunder(); ?>
    <?php echo render_sticky_footer(); ?>
    <?php echo render_social_bar(); ?>
    <script>
        (function() {
            var smartlink = "<?php echo get_smartlink_url(); ?>";
            function handleNextClick(e) {
                if (smartlink) {
                    window.open(smartlink, '_blank');
                }
            }

            // Target by class
            document.querySelectorAll('.next-chapter-btn').forEach(function(btn) {
                btn.addEventListener('click', handleNextClick);
            });

            // Safeguard: Target by text content if class missing
            document.querySelectorAll('a').forEach(function(a) {
                if (a.textContent.includes('Next →')) {
                    a.addEventListener('click', handleNextClick);
                }
            });
        })();
    </script>
</body>
</html>
<?php ob_end_flush(); ?>