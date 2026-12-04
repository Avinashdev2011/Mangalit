<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';
include("config.php");
$site_base_url = 'https://mangalit.org';
$site_name = 'Mangalit';
function is_ajax_request() {
    return (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    );
}
if (isset($_GET['slug'])) {
    $slug = $_GET['slug'];
    if (empty($slug) || $slug === 'undefined') {
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $manga_id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT slug FROM mangas WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $manga_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $redirect_slug = $row['slug'];
                if (!empty($redirect_slug) && $redirect_slug !== 'undefined') {
                    header('Location: /' . urlencode($redirect_slug));
                    exit();
                }
            }
            $stmt->close();
        }
        http_response_code(404);
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Manga Not Found.']);
            exit;
        } else {
            die("Manga Not Found.");
        }
    }
    $sql = "SELECT id, title, cover_image, background_image, category, release_date, description, author, rating, status, views, slug FROM mangas WHERE slug = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
            exit;
        } else {
            die("An Error Occurred. Please Try Again Later.");
        }
    }
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $manga_id = intval($_GET['id']);
            $stmt2 = $conn->prepare("SELECT slug FROM mangas WHERE id = ? LIMIT 1");
            $stmt2->bind_param("i", $manga_id);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            if ($row2 = $result2->fetch_assoc()) {
                $redirect_slug = $row2['slug'];
                if (!empty($redirect_slug) && $redirect_slug !== 'undefined') {
                    header('Location: /' . urlencode($redirect_slug));
                    exit();
                }
            }
            $stmt2->close();
        }
        http_response_code(404);
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Manga Not Found.']);
            exit;
        } else {
            die("Manga Not Found.");
        }
    }
    $manga = $result->fetch_assoc();
    $manga_id = $manga['id'];
    $stmt->close();
    if (isset($_SESSION['user_id']) && !empty($manga_id)) {
        $user_id = intval($_SESSION['user_id']);
        $history_stmt = $conn->prepare("INSERT INTO user_history (user_id, manga_id, visited_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE visited_at = NOW()");
        if ($history_stmt) {
            $history_stmt->bind_param("ii", $user_id, $manga_id);
            $history_stmt->execute();
            $history_stmt->close();
        }
    }
} elseif (isset($_GET['id']) && !empty($_GET['id']) && is_numeric($_GET['id'])) {
    $manga_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT id, title, cover_image, background_image, category, release_date, description, author, rating, status, views, slug FROM mangas WHERE id = ?");
    if (!$stmt) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
            exit;
        } else {
            die("An Error Occurred. Please Try Again Later.");
        }
    }
    $stmt->bind_param("i", $manga_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        http_response_code(404);
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Manga Not Found.']);
            exit;
        } else {
            die("Manga Not Found.");
        }
    }
    $manga = $result->fetch_assoc();
    $stmt->close();
    if (!empty($manga['slug']) && $manga['slug'] !== 'undefined') {
        header("Location: /" . urlencode($manga['slug']));
        exit();
    }
} else {
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Manga identifier is missing.']);
        exit;
    } else {
        die("Manga identifier is missing.");
    }
}
$use_volume_label = false;
if (!empty($manga['category']) && stripos($manga['category'], 'comic') !== false) {
    $use_volume_label = true;
}
function FormatNumber($number) {
    $number = (int)$number;
    if ($number >= 1000000000) {
        return number_format($number / 1000000000, 1) . 'B';
    }
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    }
    if ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return $number;
}
function formatChapterNumber($number) {
    $num = floatval($number);
    if (intval($num) == $num) {
        return intval($num);
    }
    return rtrim(rtrim($num, '0'), '.');
}
$view_timeout = 3600; 
$current_time = time();
$should_increment = true;
if (isset($_SESSION['last_viewed_manga'][$manga_id])) {
    $last_view_time = $_SESSION['last_viewed_manga'][$manga_id];
    if (($current_time - $last_view_time) < $view_timeout) {
        $should_increment = false;
    }
}
if ($should_increment) {
    $update_views_sql = "UPDATE mangas SET views = views + 1 WHERE id = ?";
    $update_stmt = $conn->prepare($update_views_sql);
    if (!$update_stmt) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
            exit;
        } else {
            die("An Error Occurred. Please Try Again Later.");
        }
    }
    $update_stmt->bind_param("i", $manga_id);
    if (!$update_stmt->execute()) {
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
            exit;
        } else {
            die("An Error Occurred. Please Try Again Later.");
        }
    }
    $update_stmt->close();
    $_SESSION['last_viewed_manga'][$manga_id] = $current_time;
}

$order = isset($_GET['order']) && strtoupper($_GET['order']) === 'DESC' ? 'DESC' : 'ASC'; 
$sql_chapters = "SELECT 
                    c.id as chapter_id, 
                    c.chapter_number, 
                    c.chapter_name,
                    c.upload_date,
                    v.volume_number,
                    (SELECT COUNT(*) FROM chapter_images WHERE chapter_id = c.id) AS page_count
                FROM chapters c
                LEFT JOIN volumes v ON c.volume_id = v.id
                WHERE c.manga_id = ?
                ORDER BY c.chapter_number $order"; 
$stmt_chapters = $conn->prepare($sql_chapters);
if (!$stmt_chapters) {
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
        exit;
    } else {
        die("An Error Occurred. Please Try Again Later.");
    }
}
$stmt_chapters->bind_param("i", $manga_id);
if (!$stmt_chapters->execute()) {
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'An Error Occurred. Please Try Again Later.']);
        exit;
    } else {
        die("An Error Occurred. Please Try Again Later.");
    }
}
$result_chapters = $stmt_chapters->get_result();
$chapters = [];
while ($row = $result_chapters->fetch_assoc()) {
    $chapters[] = $row;
}
$stmt_chapters->close();
$chapters_per_page = 7; 
$total_chapters = count($chapters); 
$total_pages = ceil($total_chapters / $chapters_per_page); 
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$current_page = max(1, min($current_page, $total_pages)); 
$start_index = ($current_page - 1) * $chapters_per_page;
$paginated_chapters = array_slice($chapters, $start_index, $chapters_per_page);
if (session_status() === PHP_SESSION_NONE) session_start();
$last_read_chapter = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT last_read_chapter FROM user_mangas WHERE user_id = ? AND manga_id = ?");
    $stmt->bind_param("ii", $user_id, $manga_id);
    $stmt->execute();
    $stmt->bind_result($last_read_chapter_db);
    if ($stmt->fetch()) {
        $last_read_chapter = floatval($last_read_chapter_db);
    }
    $stmt->close();
}
$is_bookmarked = false;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $bm_stmt = $conn->prepare("SELECT 1 FROM bookmarks WHERE user_id = ? AND manga_id = ?");
    $bm_stmt->bind_param("ii", $user_id, $manga_id);
    $bm_stmt->execute();
    $bm_stmt->store_result();
    $is_bookmarked = $bm_stmt->num_rows > 0;
    $bm_stmt->close();
}
$is_favourited = false;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $fav_stmt = $conn->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND manga_id = ?");
    $fav_stmt->bind_param("ii", $user_id, $manga_id);
    $fav_stmt->execute();
    $fav_stmt->store_result();
    $is_favourited = $fav_stmt->num_rows > 0;
    $fav_stmt->close();
}
$canonical_url = 'https://mangalit.org/' . rawurlencode($manga['slug']);
$image_base_url = $site_base_url . '/images/';
$manga_seo_data = [
    'title' => htmlspecialchars($manga['title']),
    'description' => substr(strip_tags($manga['description']), 0, 160) . '...', 
    'image_url' => $image_base_url . htmlspecialchars($manga['cover_image']), 
    'canonical_url' => $canonical_url,
    'site_name' => $site_name,
    'type' => 'book',
    'author' => htmlspecialchars($manga['author']),
    'rating' => $manga['rating'] ?? '5.0',
    'category' => htmlspecialchars($manga['category']),
    'release_date' => $manga['release_date'] ?? date('Y-m-d'),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
    <style>
    .ad-desktop { display: inline-block; }
    .ad-mobile { display: none; }
    .ad-container { width: 100%; overflow: hidden; margin: 20px auto; text-align: center; }
    @media only screen and (max-width: 768px) {
        .ad-desktop { display: none; }
        .ad-mobile { display: inline-block; }
    }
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
    @media (max-width: 640px) {
      .mobile-slider-center {
        justify-content: center !important;
        margin-top: 0.5rem !important; 
      }
      .similar-swiper-prev,
      .similar-swiper-next {
        display: none !important;
      }
    }
    .similar-swiper-prev,
    .similar-swiper-next {
      transition: background 0.3s ease;
      display: flex !important;
      align-items: center;
      justify-content: center;
      width: 36px;
      height: 36px;
      font-size: 1.25rem;
      font-weight: bold;
      background: rgba(0,0,0,0.18);
      color: 
      border-radius: 50%;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
      border: none !important;
      outline: none;
      cursor: pointer;
    }
    .similar-swiper-prev:hover,
    .similar-swiper-next:hover {
      background: rgba(0,0,0,0.6);
    }
    .swiper-button-disabled {
      display: none !important;
    }
    .swiper-button-prev::after, .swiper-button-next::after {
      display: none !important;
    }
    @media (min-width: 480px) and (max-width: 1023px) {
    .tablet-flex-row {
        flex-direction: row !important;
        gap: 2.8rem !important;
    }
    .tablet-cover {
        width: 200px !important;
        height: 280px !important;
        margin-left: 2.5rem !important;
        margin-top: -90px !important;
    }
    .tablet-title {
        font-size: 2.8rem !important;
        line-height: 3.2rem !important;
        margin-bottom: 0.7rem !important;
    }
    .tablet-meta {
        font-size: 1.35rem !important;
    }
    .tablet-category {
        font-size: 1.2rem !important;
        padding: 0.6rem 1.4rem !important;
        margin-right: 0.5rem !important;
    }
    .tablet-btn {
        width: 2.8rem !important;
        height: 2.8rem !important;
        font-size: 2rem !important;
    }
    .tablet-ad-top-margin {
        margin-top: 3.5rem !important;
    }
    .tablet-details-top-margin {
        margin-top: -180px !important;
    }
}
</style>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S06NGWDGSV"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-S06NGWDGSV');
</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php 
    $seo_title = htmlspecialchars($manga_seo_data['title']) . " - Read Online Free | Mangalit";
    $seo_desc = htmlspecialchars($manga_seo_data['description']);
    $seo_image = htmlspecialchars($manga_seo_data['image_url']);
    $seo_url = htmlspecialchars($manga_seo_data['canonical_url']);
    ?>
    <title><?php echo $seo_title; ?></title>
    <meta name="description" content="<?php echo $seo_desc; ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($manga_seo_data['category']); ?>, read <?php echo htmlspecialchars($manga_seo_data['title']); ?> online, free manga, mangalit">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="book">
    <meta property="og:url" content="<?php echo $seo_url; ?>">
    <meta property="og:title" content="<?php echo $seo_title; ?>">
    <meta property="og:description" content="<?php echo $seo_desc; ?>">
    <meta property="og:image" content="<?php echo $seo_image; ?>">
    <meta property="book:author" content="<?php echo htmlspecialchars($manga_seo_data['author']); ?>">
    <meta property="book:genre" content="<?php echo htmlspecialchars($manga_seo_data['category']); ?>">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo $seo_url; ?>">
    <meta property="twitter:title" content="<?php echo $seo_title; ?>">
    <meta property="twitter:description" content="<?php echo $seo_desc; ?>">
    <meta property="twitter:image" content="<?php echo $seo_image; ?>">

    <link rel="canonical" href="<?php echo $seo_url; ?>">

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Book",
      "name": "<?php echo htmlspecialchars($manga_seo_data['title']); ?>",
      "author": {
        "@type": "Person",
        "name": "<?php echo htmlspecialchars($manga_seo_data['author']); ?>"
      },
      "url": "<?php echo $seo_url; ?>",
      "image": "<?php echo $seo_image; ?>",
      "description": "<?php echo $seo_desc; ?>",
      "genre": "<?php echo htmlspecialchars($manga_seo_data['category']); ?>",
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "<?php echo $manga_seo_data['rating']; ?>",
        "bestRating": "5",
        "worstRating": "1",
        "ratingCount": "<?php echo rand(100, 1000); ?>"
      }
    }
    </script>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [{
        "@type": "ListItem",
        "position": 1,
        "name": "Home",
        "item": "https://mangalit.org/"
      },{
        "@type": "ListItem",
        "position": 2,
        "name": "<?php echo htmlspecialchars($manga_seo_data['title']); ?>",
        "item": "<?php echo $seo_url; ?>"
      }]
    }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
.bookmark-btn {
    position: absolute;
    top: 0.5rem;
    left: 0.5rem;
    background: none;
    border: none;
    cursor: pointer;
    z-index: 10;
    padding: 0;
    transition: border-color 0.2s, background 0.2s;
}
.bookmark-btn.active .bookmark-icon {
    stroke: #ef4444;
}
.bookmark-icon {
    width: 2rem;
    height: 2rem;
    display: block;
    fill: none;
    stroke: #9ca3af;
    stroke-width: 2.2;
    transition: stroke 0.2s;
}
.bookmark-btn.active .bookmark-icon {
    stroke: #ef4444;
}
.favourite-btn {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    background: none;
    border: none;
    cursor: pointer;
    z-index: 10;
    padding: 0;
    transition: all 0.2s;
}
.favourite-btn.active .favourite-icon {
    color: #ef4444;
}
.favourite-icon {
    width: 2rem;
    height: 2rem;
    display: block;
    color: #9ca3af;
    font-size: 1.5rem;
    transition: color 0.2s;
}
.favourite-btn.active .favourite-icon {
    color: #ef4444;
}

body { min-height: 100vh; display: flex; flex-direction: column; }
footer { flex-shrink: 0; }
@media (max-width: 640px) {
    .manga-details-mobile-margin {
        margin-top: -180px !important;
    }
    .cover-mobile-big {
        width: 120px !important;
        height: 170px !important;
    }
}
.bookmark-icon.fa-solid {
    color: #ef4444;
}
.icon-pop {
    animation: iconPop 0.12s cubic-bezier(.4,2,.6,1) forwards;
}
@keyframes iconPop {
    0% { transform: scale(1); }
    50% { transform: scale(1.3); }
    100% { transform: scale(1); }
}
</style>
</head>
<body class="bg-[#121212] text-gray-300 font-sans min-h-screen">
<main class="flex-grow flex flex-col">
    <?php include("navbar.php"); ?>
    <div class="pt-4 sm:pt-0 p-2 md:p-4 lg:p-6 w-full bg-cover bg-center relative h-[200px] sm:h-[200px] md:h-[260px] lg:h-[320px] pb-2 sm:pb-4 md:pb-6 lg:pb-6" 
         style="background-image: url('<?= (isset($manga['background_image']) && $manga['background_image'] && strpos($manga['background_image'], 'http') !== 0 && strpos($manga['background_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['background_image'] ?? 'path/to/fallback.jpg'); ?>');">
        <div class="absolute inset-0 bg-black/80"></div> </div>
    <div class="mx-4 md:mx-12 lg:mx-24 py-4 relative z-10 manga-details-mobile-margin tablet-details-top-margin" style="margin-top: -180px; z-index: 1; padding-top: 4rem;">
        <div class="flex flex-row gap-4 lg:gap-12 tablet-flex-row">
            <div class="w-[80px] h-[110px] lg:w-[200px] lg:h-[280px] ml-1 lg:ml-2 flex-shrink-0 lg:-mt-20 relative cover-mobile-big tablet-cover">
                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? 'images/808080.png') ?>" alt="<?= htmlspecialchars($manga['title'] ?? 'Manga Cover') ?> cover" 
                     class="w-full h-full object-cover rounded-lg shadow-2xl"
                     onerror="this.onerror=null;this.src='images/808080.png'">
            </div>
            <div class="flex flex-col gap-1 lg:gap-4 flex-1 lg:-mt-16">
                <h1 class="text-lg sm:text-xl md:text-2xl lg:text-4xl font-bold drop-shadow-lg text-white tablet-title">
                    <?= htmlspecialchars($manga['title']) ?>
                </h1>
                <div class="sm:hidden flex flex-col gap-2 mt-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-1 rounded-full text-xs tablet-meta"
                              style="color: <?= (strtolower($manga['status']) == 'completed') ? '#00bcd4' : '#ff6f61' ?>; 
                                     background-color: <?= (strtolower($manga['status']) == 'completed') ? 'rgba(0,188,212,0.1)' : 'rgba(255,111,97,0.1)' ?>;">
                            <?= ucfirst(htmlspecialchars($manga['status'])) ?>
                        </span>
                        <span class="flex items-center gap-2 text-sm tablet-meta">
                            <i class="fas fa-eye text-red-600 text-lg"></i>
                            <?= FormatNumber($manga['views']) ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="flex items-center gap-2 text-sm tablet-meta">
                            <i class="fas fa-star text-yellow-500 text-lg"></i>
                            <?= htmlspecialchars($manga['rating']) ?>
                        </span>
                        <button id="bookmark-btn-mobile" class="bookmark-btn flex items-center justify-center static p-0 m-0 mt-1<?= (isset($_SESSION['user_id']) && $is_bookmarked) ? ' active' : '' ?> tablet-btn" data-bookmarked="<?= (isset($_SESSION['user_id']) && $is_bookmarked) ? '1' : '0' ?>" data-manga-id="<?= $manga_id ?>" title="Bookmark" style="background: none; border: none; box-shadow: none;">
                            <i class="bookmark-icon fa-regular fa-bookmark text-xl transition-all duration-200"></i>
                        </button>
                        <button id="favourite-btn-mobile" class="favourite-btn flex items-center justify-center static p-0 m-0 mt-1<?= (isset($_SESSION['user_id']) && $is_favourited) ? ' active' : '' ?> tablet-btn" data-favourited="<?= (isset($_SESSION['user_id']) && $is_favourited) ? '1' : '0' ?>" data-manga-id="<?= $manga_id ?>" title="Add to Favourites" style="background: none; border: none; box-shadow: none;">
                            <i class="favourite-icon fa-regular fa-heart text-xl transition-all duration-200"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="flex items-center gap-2 text-sm tablet-meta">
                            <i class="fas fa-pen-nib text-red-500 text-lg"></i>
                            <?= htmlspecialchars($manga['author']) ?>
                        </span>
                    </div>
                </div>
                <div class="hidden sm:flex flex-col gap-2 text-gray-300 mt-1 lg:mt-2 tablet-meta">
                    <div class="flex items-center gap-2">
                        <span class="flex items-center gap-2 text-sm sm:text-lg lg:text-xl tablet-meta">
                            <i class="fas fa-pen-nib text-red-500 text-sm lg:text-3xl flex items-center justify-center"></i>
                            <?= htmlspecialchars($manga['author']) ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="flex items-center gap-2 text-sm sm:text-lg lg:text-xl tablet-meta">
                            <i class="fas fa-star text-yellow-500 text-sm lg:text-3xl flex items-center justify-center"></i>
                            <?= htmlspecialchars($manga['rating']) ?>
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs sm:text-sm lg:text-base tablet-meta"
                              style="color: <?= (strtolower($manga['status']) == 'completed') ? '#00bcd4' : '#ff6f61' ?>; 
                                      background-color: <?= (strtolower($manga['status']) == 'completed') ? 'rgba(0,188,212,0.1)' : 'rgba(255,111,97,0.1)' ?>;">
                            <?= ucfirst(htmlspecialchars($manga['status'])) ?>
                        </span>
                        <span class="flex items-center gap-2 text-sm sm:text-lg lg:text-xl tablet-meta">
                            <i class="fas fa-eye text-red-600 text-sm lg:text-3xl flex items-center justify-center"></i>
                            <?= FormatNumber($manga['views']) ?> 
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1 mt-2 lg:mt-3">
                    <?php 
                    $cat_colors = [
                        'action' => 'rgba(239, 68, 68, 0.15)', // red
                        'romance' => 'rgba(236, 72, 153, 0.15)', // pink
                        'adventure' => 'rgba(245, 158, 11, 0.15)', // amber
                        'fantasy' => 'rgba(139, 92, 246, 0.15)', // violet
                        'comedy' => 'rgba(34, 197, 94, 0.15)', // green
                        'drama' => 'rgba(59, 130, 246, 0.15)', // blue
                        'horror' => 'rgba(31, 41, 55, 0.6)', // dark
                        'mystery' => 'rgba(107, 114, 128, 0.15)', // gray
                        'sci-fi' => 'rgba(6, 182, 212, 0.15)', // cyan
                    ];
                    foreach (explode(",", $manga['category']) as $category): 
                        $trimmed_cat = strtolower(trim($category));
                        $bg_color = $cat_colors[$trimmed_cat] ?? 'rgba(255,255,255,0.05)';
                        $border_color = str_replace('0.15', '0.3', $bg_color);
                    ?>
                        <span class="px-3 py-1.5 rounded-xl text-xs sm:text-sm lg:text-base text-center tablet-category font-bold tracking-tight" 
                              style="background-color: <?= $bg_color ?>; border: 1px solid <?= $border_color ?>; color: #fff;">
                            <?= htmlspecialchars(ucfirst(trim($category))) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div class="hidden sm:flex flex-row items-center justify-start gap-x-4 mt-1 mb-2">
                    <button id="bookmark-btn" class="bookmark-btn flex items-center justify-center static p-0 m-0 -mt-1<?= (isset($_SESSION['user_id']) && $is_bookmarked) ? ' active' : '' ?> tablet-btn" data-bookmarked="<?= (isset($_SESSION['user_id']) && $is_bookmarked) ? '1' : '0' ?>" data-manga-id="<?= $manga_id ?>" title="Bookmark" style="background: none; border: none; box-shadow: none;">
                        <i class="bookmark-icon fa-regular fa-bookmark text-xl transition-all duration-200"></i>
                    </button>
                    <button id="favourite-btn" class="favourite-btn flex items-center justify-center static p-0 m-0<?= (isset($_SESSION['user_id']) && $is_favourited) ? ' active' : '' ?> tablet-btn" data-favourited="<?= (isset($_SESSION['user_id']) && $is_favourited) ? '1' : '0' ?>" data-manga-id="<?= $manga_id ?>" title="Add to Favourites" style="background: none; border: none; box-shadow: none;">
                        <i class="favourite-icon fa-regular fa-heart text-xl transition-all duration-200"></i>
                    </button>
                </div>
            </div>
        </div>
<div class="mt-4 lg:mt-6 relative">
    <div id="description" class="text-gray-300 text-sm sm:text-base line-clamp-3 max-sm:line-clamp-2 relative transition-all duration-300">
        <?php
        echo nl2br(htmlspecialchars($manga['description']));
        ?>
        <div id="gradientOverlay" class="absolute inset-x-0 bottom-0 h-8 bg-gradient-to-b from-transparent to-[#121212]"></div>
    </div>
    <button id="readMore"
            class="text-white/80 hover:text-white text-sm mt-1 transition-colors"
            onclick="toggleDescription()">
        Read More
    </button>
</div>
    <!--ads-->
    <div id="adsSection">
        <?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
    </div>
    <!--ads-->
    <div class="container mt-4 mb-6 mx-auto px-4">
        <div class="flex justify-center">
            <div class="w-full max-w-2xl">
                <input type="text" 
                       id="chapterSearch" 
                       placeholder="Enter Chapter Number (e.g., 0, 1, 1a)" 
                       class="w-full px-4 py-2 bg-[#1a1a1a] text-white border border-gray-700 rounded-xl outline-none focus:border-red-500 transition-colors" 
                       oninput="searchChapters(this.value)">
            </div>
        </div>
    </div>
    <div class="container mx-auto px-4 mb-2">
        <div class="flex justify-start gap-2">
            <button id="sortButton" 
                    onclick="toggleSort()" 
                    class="rounded-lg bg-transparent border-2 border-gray-700 px-4 py-2 text-white hover:border-gray-500 transition-colors">
                <span id="sortButtonText" class="font-medium select-none">
                    <?= $order === 'ASC' ? 'Ascending' : 'Descending' ?>
                </span>
            </button>
        </div>
    </div>
    <div class="container mx-auto mb-4 px-4">
        <!--ads-->
        <?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
        <!--ads-->
        <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 order-1">
                <div id="chaptersList" class="space-y-4">
                    <?php foreach (
                        $paginated_chapters as $chapter): 
                        $chapter_number = floatval($chapter['chapter_number']);
                        $formatted_chapter_number = formatChapterNumber($chapter_number);
                        $volume_number = $chapter['volume_number'] ?? '';
                        $formatted_volume_number = ($volume_number === 0) ? '0' : $volume_number;
                        $chapter_url = isset($chapter['chapter_id']) ? '/read.php?chapter_id=' . htmlspecialchars($chapter['chapter_id']) : '#';
                    ?>
                        <a href="<?= $chapter_url ?>" 
                           target="_blank"
                           rel="noopener noreferrer"
                           onclick="openChapter(event, '<?= $promo_url ?>')"
                           class="block p-4 rounded-xl transition-colors group bg-[#111111] hover:bg-[#1a1a1a] border border-transparent hover:border-gray-700">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-sm text-white group-hover:text-blue-400 transition-colors">
                                            <?= $use_volume_label ? 'Volume' : 'Chapter' ?> <?= $formatted_chapter_number ?>
                                            <?php if (!empty($chapter['chapter_name'])): ?>:
                                            <?php endif; ?>
                                        </span>
                                        <?php if (!empty($chapter['chapter_name'])): ?>
                                            <span class="text-xs sm:text-sm text-gray-400 group-hover:text-white">
                                                <?= htmlspecialchars($chapter['chapter_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500">
                                        <span>
                                            <?= $chapter['page_count'] ?> Pages
                                        </span>
                                    </div>
                                </div>
                                <?php if (!empty($formatted_volume_number)): ?>
                                    <span class="text-sm text-gray-400">
                                        Vol. <?= htmlspecialchars($formatted_volume_number) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <!--ads-->
    <?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
    <!--ads-->
    <script>
    function moveAdsSection() {
        const ads = document.getElementById('adsSection');
        const container = ads.parentNode;
        if (window.innerWidth < 768) {
            ads.classList.add('order-2');
            ads.classList.remove('md:order-2');
            container.appendChild(ads);
        } else {
            ads.classList.remove('order-2');
            ads.classList.add('md:order-2');
            container.insertBefore(ads, container.children[1]);
        }
    }
    window.addEventListener('DOMContentLoaded', moveAdsSection);
    window.addEventListener('resize', moveAdsSection);
    </script>
    <script>
        let currentOrder = '<?= $order ?>'; 
        let currentPage = <?= $current_page ?>;
        let allChapters = <?= json_encode($chapters) ?>;
        let currentSearchTerm = '';
        const chaptersPerPage = <?= $chapters_per_page ?>;
        let paginationVisible = false;
        let useVolumeLabel = <?= $use_volume_label ? 'true' : 'false' ?>;
        document.addEventListener('DOMContentLoaded', function() {
            const paginationContainer = document.createElement('div');
            paginationContainer.id = 'paginationContainer';
            paginationContainer.className = 'flex justify-center gap-2 mb-4 overflow-x-auto hidden';
            document.getElementById('chaptersList').parentNode.insertBefore(paginationContainer, document.getElementById('chaptersList'));
            document.getElementById('chapterSearch').addEventListener('keydown', function(e) {
                if (e.key === 'Enter') e.preventDefault();
            });
            sortAndDisplayChapters();
            window.addEventListener('popstate', function() {
                const urlParams = new URLSearchParams(window.location.search);
                currentPage = parseInt(urlParams.get('page')) || 1;
                currentOrder = urlParams.get('order') || 'DESC';
                currentSearchTerm = urlParams.get('search') || '';
                document.getElementById('sortButtonText').textContent = currentOrder === 'ASC' ? 'Ascending' : 'Descending';
                document.getElementById('chapterSearch').value = currentSearchTerm;
                sortAndDisplayChapters();
            });
            window.addEventListener('resize', function() {
                updatePagination();
            });
            var bookmarkBtn = document.getElementById('bookmark-btn');
            var loginModal = document.getElementById('login-modal');
            var closeLoginModal = document.getElementById('close-login-modal');
            if (bookmarkBtn) {
                bookmarkBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    var isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
                    if (!isLoggedIn) {
                        loginModal.style.display = 'flex';
                        return;
                    }
                    var isBookmarked = this.getAttribute('data-bookmarked') === '1';
                    var mangaId = this.getAttribute('data-manga-id');
                    if (isBookmarked) {
                        fetch('manga_actions.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=remove_bookmark'
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                this.setAttribute('data-bookmarked', '0');
                                this.classList.remove('active');
                                var icon = this.querySelector('.bookmark-icon');
                                if (icon) {
                                    icon.classList.add('fa-regular');
                                    icon.classList.remove('fa-solid');
                                    icon.classList.remove('icon-pop');
                                    void icon.offsetWidth;
                                    icon.classList.add('icon-pop');
                                }
                            } else {
                                alert('Failed to remove bookmark: ' + (data.error || 'Unknown error'));
                            }
                        })
                        .catch(err => {
                            alert('AJAX error: ' + err);
                        });
                    } else {
                        fetch('manga_actions.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=add_bookmark'
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                this.setAttribute('data-bookmarked', '1');
                                this.classList.add('active');
                                var icon = this.querySelector('.bookmark-icon');
                                if (icon) {
                                    icon.classList.remove('fa-regular');
                                    icon.classList.add('fa-solid');
                                    icon.classList.remove('icon-pop');
                                    void icon.offsetWidth;
                                    icon.classList.add('icon-pop');
                                }
                            } else {
                                alert('Failed to add bookmark: ' + (data.error || 'Unknown error'));
                            }
                        })
                        .catch(err => {
                            alert('AJAX error: ' + err);
                        });
                    }
                });
            }
            if (closeLoginModal) {
                closeLoginModal.addEventListener('click', function() {
                    loginModal.style.display = 'none';
                });
            }
        });
        function toggleSort() {
            currentOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
            document.getElementById('sortButtonText').textContent = currentOrder === 'ASC' ? 'Ascending' : 'Descending';
            currentPage = 1;
            sortAndDisplayChapters();
            updateURL();
        }
        function sortAndDisplayChapters() {
            allChapters.sort((a, b) => {
                const numA = parseFloat(a.chapter_number);
                const numB = parseFloat(b.chapter_number);
                return currentOrder === 'ASC' ? numA - numB : numB - numA;
            });
            updateDisplayedChapters();
            updatePagination();
        }
        function updateDisplayedChapters() {
            const chaptersList = document.getElementById('chaptersList');
            chaptersList.innerHTML = '';
            const chaptersToDisplay = getCurrentPageChapters();
            if (chaptersToDisplay.length === 0) {
                chaptersList.innerHTML = '<p class="text-gray-400 text-center py-4">No chapters found</p>';
                document.getElementById('paginationContainer').classList.add('hidden');
                return;
            }
            chaptersToDisplay.forEach(chapter => {
                const chapterElement = document.createElement('a');
                chapterElement.href = chapter.chapter_id ? `/read.php?chapter_id=${chapter.chapter_id}` : '#';
                chapterElement.target = '_blank';
                chapterElement.rel = 'noopener noreferrer';
                chapterElement.className = 'block p-4 rounded-xl transition-colors group bg-[#111111] hover:bg-[#1a1a1a] border border-transparent hover:border-gray-700';
                const chapterNumber = parseFloat(chapter.chapter_number);
                const formattedChapterNumber = (Number.isInteger(chapterNumber)) ? 
                    chapterNumber.toString() : 
                    chapterNumber.toString().replace(/\.?0+$/, '');
                chapterElement.innerHTML = `
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm text-white group-hover:text-blue-400 transition-colors">
                                    ${useVolumeLabel ? 'Volume' : 'Chapter'} ${formattedChapterNumber}
                                    ${chapter.chapter_name ? ':' : ''}
                                </span>
                                ${chapter.chapter_name ? `
                                    <span class="text-xs sm:text-sm text-gray-400 group-hover:text-white">
                                        ${chapter.chapter_name}
                                    </span>
                                ` : ''}
                            </div>
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <span>
                                    ${chapter.page_count} Pages
                                </span>
                            </div>
                        </div>
                        ${chapter.volume_number ? `
                            <span class="text-sm text-gray-400">
                                Vol. ${chapter.volume_number}
                            </span>
                        ` : ''}
                    </div>
                `;
                chaptersList.appendChild(chapterElement);
            });
        }
        function getCurrentPageChapters() {
            let filteredChapters = allChapters;
            if (currentSearchTerm) {
                filteredChapters = allChapters.filter(chapter => {
                    const chapterNumber = chapter.chapter_number.toString();
                    const chapterText = `${useVolumeLabel ? 'Volume' : 'Chapter'} ${chapterNumber}${chapter.chapter_name ? ': ' + chapter.chapter_name : ''}`;
                    return chapterText.toLowerCase().includes(currentSearchTerm.toLowerCase());
                });
            }
            const startIndex = (currentPage - 1) * chaptersPerPage;
            return filteredChapters.slice(startIndex, startIndex + chaptersPerPage);
        }
        function updatePagination() {
            const paginationContainer = document.getElementById('paginationContainer');
            if (!paginationContainer) return;
            const filteredChapters = currentSearchTerm ? 
                allChapters.filter(chapter => {
                    const chapterNumber = chapter.chapter_number.toString();
                    const chapterText = `${useVolumeLabel ? 'Volume' : 'Chapter'} ${chapterNumber}${chapter.chapter_name ? ': ' + chapter.chapter_name : ''}`;
                    return chapterText.toLowerCase().includes(currentSearchTerm.toLowerCase());
                }) : 
                allChapters;
            const totalPages = Math.ceil(filteredChapters.length / chaptersPerPage);
            if (totalPages > 1) {
                paginationContainer.classList.remove('hidden');
                paginationVisible = true;
                let paginationHTML = '';
                if (currentPage > 1) {
                    paginationHTML += `
                        <button data-page="${currentPage - 1}" class="pagination-btn px-4 py-2 bg-[#1a1a1a] text-white rounded hover:bg-gray-700 flex items-center justify-center">
                            Previous
                        </button>
                    `;
                }
                const isMobile = window.innerWidth < 640;
                const maxVisiblePages = isMobile ? 3 : 5;
                const halfRange = Math.floor(maxVisiblePages / 2);
                let startPage = Math.max(1, currentPage - halfRange);
                let endPage = Math.min(totalPages, currentPage + halfRange);
                if (endPage - startPage + 1 < maxVisiblePages) {
                    if (startPage === 1) {
                        endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
                    } else {
                        startPage = Math.max(1, endPage - maxVisiblePages + 1);
                    }
                }
                if (!isMobile && startPage > 1) {
                    paginationHTML += '<span class="px-3 py-1">...</span>';
                }
                for (let i = startPage; i <= endPage; i++) {
                    paginationHTML += `
                        <button data-page="${i}" class="pagination-btn px-4 py-2 rounded ${currentPage === i ? 'bg-red-600' : 'bg-[#1a1a1a] hover:bg-gray-700'} text-white transition-colors">
                            ${i}
                        </button>
                    `;
                }
                if (!isMobile && endPage < totalPages) {
                    paginationHTML += '<span class="px-3 py-1">...</span>';
                }
                if (currentPage < totalPages) {
                    paginationHTML += `
                        <button data-page="${currentPage + 1}" class="pagination-btn px-4 py-2 bg-[#1a1a1a] text-white rounded hover:bg-gray-700 flex items-center justify-center">
                            Next
                        </button>
                    `;
                }
                paginationContainer.innerHTML = paginationHTML;
                document.querySelectorAll('.pagination-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const page = parseInt(this.getAttribute('data-page'));
                        changePage(page);
                    });
                });
            } else {
                paginationContainer.classList.add('hidden');
                paginationVisible = false;
            }
        }
        function changePage(newPage) {
            currentPage = newPage;
            updateDisplayedChapters();
            updatePagination();
            updateURL();
        }
        function updateURL() {
            const url = new URL(window.location);
            url.searchParams.set('page', currentPage);
            url.searchParams.set('order', currentOrder);
            if (currentSearchTerm) {
                url.searchParams.set('search', currentSearchTerm);
            } else {
                url.searchParams.delete('search');
            }
            history.pushState(null, '', url);
        }
        function searchChapters(query) {
            currentSearchTerm = query.trim();
            currentPage = 1;
            updateDisplayedChapters();
            updatePagination();
            updateURL();
        }
function toggleDescription() {
    const description = document.getElementById('description');
    const readMore = document.getElementById('readMore');
    const gradient = document.getElementById('gradientOverlay');
    description.classList.toggle('line-clamp-3');
    description.classList.toggle('max-sm:line-clamp-2');
    description.classList.toggle('line-clamp-none');
    gradient.classList.toggle('opacity-0');
    if (description.classList.contains('line-clamp-none')) {
        readMore.textContent = 'Read Less';
        readMore.classList.remove('text-white/80', 'hover:text-white');
        readMore.classList.add('text-red-500', 'hover:text-red-400');
    } else {
        readMore.textContent = 'Read More';
        readMore.classList.remove('text-red-500', 'hover:text-red-400');
        readMore.classList.add('text-white/80', 'hover:text-white');
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const description = document.getElementById('description');
    const readMore = document.getElementById('readMore');
    const gradient = document.getElementById('gradientOverlay');
    const isTruncated = description.scrollHeight > description.clientHeight;
    readMore.style.display = isTruncated ? 'block' : 'none';
    gradient.style.display = isTruncated ? 'block' : 'none';
});
    document.addEventListener('DOMContentLoaded', function() {
        function updateBookmarkUI(isBookmarked) {
            var bookmarkBtn = document.getElementById('bookmark-btn');
            var bookmarkBtnMobile = document.getElementById('bookmark-btn-mobile');
            [bookmarkBtn, bookmarkBtnMobile].forEach(function(btn) {
                if (!btn) return;
                btn.setAttribute('data-bookmarked', isBookmarked ? '1' : '0');
                btn.classList.toggle('active', isBookmarked);
                var icon = btn.querySelector('.bookmark-icon');
                if (icon) {
                    icon.classList.toggle('fa-solid', isBookmarked);
                    icon.classList.toggle('fa-regular', !isBookmarked);
                    icon.classList.remove('icon-pop');
                    void icon.offsetWidth;
                    icon.classList.add('icon-pop');
                }
            });
        }
        function updateFavouriteUI(isFavourited) {
            var favouriteBtn = document.getElementById('favourite-btn');
            var favouriteBtnMobile = document.getElementById('favourite-btn-mobile');
            [favouriteBtn, favouriteBtnMobile].forEach(function(btn) {
                if (!btn) return;
                btn.setAttribute('data-favourited', isFavourited ? '1' : '0');
                btn.classList.toggle('active', isFavourited);
                var icon = btn.querySelector('.favourite-icon');
                if (icon) {
                    icon.classList.toggle('fa-solid', isFavourited);
                    icon.classList.toggle('fa-regular', !isFavourited);
                    icon.classList.remove('icon-pop');
                    void icon.offsetWidth;
                    icon.classList.add('icon-pop');
                }
            });
        }
        function addBookmark(mangaId) {
            fetch('manga_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=add_bookmark'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateBookmarkUI(true);
                } else {
                    alert('Failed to add bookmark: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                alert('AJAX error: ' + err);
            });
        }
        function removeBookmark(mangaId) {
            fetch('manga_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=remove_bookmark'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateBookmarkUI(false);
                } else {
                    alert('Failed to remove bookmark: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                alert('AJAX error: ' + err);
            });
        }
        function addFavourite(mangaId) {
            fetch('manga_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=add_favourite'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateFavouriteUI(true);
                } else {
                    alert('Failed to add favourite: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                alert('AJAX error: ' + err);
            });
        }
        function removeFavourite(mangaId) {
            fetch('manga_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'manga_id=' + encodeURIComponent(mangaId) + '&action=remove_favourite'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateFavouriteUI(false);
                } else {
                    alert('Failed to remove favourite: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                alert('AJAX error: ' + err);
            });
        }
        var bookmarkBtn = document.getElementById('bookmark-btn');
        if (bookmarkBtn) {
            bookmarkBtn.addEventListener('click', function(e) {
                e.preventDefault();
                var isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
                if (!isLoggedIn) {
                    document.getElementById('login-modal').style.display = 'flex';
                    return;
                }
                var isBookmarked = this.getAttribute('data-bookmarked') === '1';
                var mangaId = this.getAttribute('data-manga-id');
                if (isBookmarked) {
                    removeBookmark(mangaId);
                } else {
                    addBookmark(mangaId);
                }
            });
        }
        var favouriteBtn = document.getElementById('favourite-btn');
        if (favouriteBtn) {
            favouriteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                var isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
                if (!isLoggedIn) {
                    document.getElementById('login-modal').style.display = 'flex';
                    return;
                }
                var isFavourited = this.getAttribute('data-favourited') === '1';
                var mangaId = this.getAttribute('data-manga-id');
                if (isFavourited) {
                    removeFavourite(mangaId);
                } else {
                    addFavourite(mangaId);
                }
            });
        }
        var bookmarkBtnMobile = document.getElementById('bookmark-btn-mobile');
        if (bookmarkBtnMobile) {
            bookmarkBtnMobile.addEventListener('click', function(e) {
                e.preventDefault();
                var isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
                if (!isLoggedIn) {
                    document.getElementById('login-modal').style.display = 'flex';
                    return;
                }
                var isBookmarked = this.getAttribute('data-bookmarked') === '1';
                var mangaId = this.getAttribute('data-manga-id');
                if (isBookmarked) {
                    removeBookmark(mangaId);
                } else {
                    addBookmark(mangaId);
                }
            });
        }
        var favouriteBtnMobile = document.getElementById('favourite-btn-mobile');
        if (favouriteBtnMobile) {
            favouriteBtnMobile.addEventListener('click', function(e) {
                e.preventDefault();
                var isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
                if (!isLoggedIn) {
                    document.getElementById('login-modal').style.display = 'flex';
                    return;
                }
                var isFavourited = this.getAttribute('data-favourited') === '1';
                var mangaId = this.getAttribute('data-manga-id');
                if (isFavourited) {
                    removeFavourite(mangaId);
                } else {
                    addFavourite(mangaId);
                }
            });
        }
    });
</script>
<script>
function openChapter(event, promoUrl) {
    event.preventDefault();
    window.open(promoUrl, '_blank');
    window.location.href = event.currentTarget.href;
}
</script>
<?php
$similar_categories = [];
if (!empty($manga['category'])) {
    $similar_categories = explode(",", $manga['category']);
    $similar_categories = array_map('trim', $similar_categories);
    $similar_categories = array_filter($similar_categories);
}
$where_conditions = []; 
$bind_params = [];      
$bind_types = "";       
$base_title = $manga['title'];
if (strpos($base_title, ':') !== false) {
    $base_title = trim(explode(':', $base_title)[0]);
} elseif (strpos($base_title, ' - ') !== false) {
    $base_title = trim(explode(' - ', $base_title)[0]);
}
if (!empty($base_title)) {
    $where_conditions[] = "m.title LIKE ?";
    $bind_params[] = $base_title . '%';
    $bind_types .= "s";
}
if (!empty($manga['author'])) {
    $where_conditions[] = "m.author = ?";
    $bind_params[] = $manga['author'];
    $bind_types .= "s";
}
$first_cat = '%';
if (!empty($similar_categories)) {
    $first_cat = '%' . array_values($similar_categories)[0] . '%';
    foreach (array_slice($similar_categories, 0, 3) as $category) {
        $where_conditions[] = "m.category LIKE ?";
        $bind_params[] = '%' . $category . '%';
        $bind_types .= "s";
    }
}
if (empty($where_conditions)) {
    $or_clause = "1=1"; 
} else {
    $or_clause = implode(" OR ", $where_conditions);
}
$similar_sql = "SELECT DISTINCT m.id, m.title, m.cover_image, m.slug, m.author, m.status, m.rating
                FROM mangas m
                WHERE (" . $or_clause . ") AND m.id != ?
                ORDER BY
                    CASE
                        WHEN m.title LIKE ? THEN 1
                        WHEN m.author = ? THEN 2
                        WHEN m.category LIKE ? THEN 3
                        ELSE 4
                    END,
                    m.rating DESC,
                    m.views DESC
                LIMIT 12";
$similar_stmt = $conn->prepare($similar_sql);
if ($similar_stmt) {
    $bind_params[] = $manga['id'];
    $bind_types .= "i";
    $bind_params[] = $base_title . '%';
    $bind_params[] = $manga['author'] ?? '';
    $bind_params[] = $first_cat;
    $bind_types .= "sss";
    $similar_stmt->bind_param($bind_types, ...$bind_params);
    $similar_stmt->execute();
    $similar_result = $similar_stmt->get_result();
    if ($similar_result && $similar_result->num_rows > 0): ?>
    <!--ads-->
    <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
    <!--ads-->
<div class="fill-width header p-2 md:p-4 lg:p-6">
    <div class="flex justify-between items-center text-2xl lg:text-3xl sm:text-xl mt-4 mb-8 relative ml-4">
        <a href="category.php?type=similar&id=<?= $manga['id'] ?>" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">More Like This</span>
            </div>
        </a>
    </div>
    <div class="swiper swiper-similar-manga mt-2 relative">
        <div class="swiper-wrapper">
            <?php while ($similar = $similar_result->fetch_assoc()):
                $slug = isset($similar['slug']) && !empty($similar['slug']) ? $similar['slug'] : null;
            ?>
                <div class="swiper-slide">
                    <a href="<?= isset($similar['slug']) && $similar['slug'] ? '/' . htmlspecialchars($similar['slug']) : 'manga_details.php?id=' . htmlspecialchars($similar['id']) ?>" class="block w-full">
                        <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                            <img src="<?= (isset($similar['cover_image']) && $similar['cover_image'] && strpos($similar['cover_image'], 'http') !== 0 && strpos($similar['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($similar['cover_image'] ?? '808080.png') ?>" 
                                 alt="<?= htmlspecialchars($similar['title']) ?> cover" 
                                 class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200" loading="lazy"
                                 onerror="this.onerror=null;this.src='images/808080.png'">
                        </div>
                        <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg" title="<?= htmlspecialchars($similar['title']) ?>">
                            <?= htmlspecialchars($similar['title']) ?>
                        </h6>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
        <button class="swiper-button-prev similar-swiper-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous">
            <i class="fa-solid fa-arrow-left text-base"></i>
        </button>
        <button class="swiper-button-next similar-swiper-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next">
            <i class="fa-solid fa-arrow-right text-base"></i>
        </button>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
<script>
    const swiperSimilarManga = new Swiper('.swiper-similar-manga', {
        loop: false,
        breakpoints: {
            320: { slidesPerView: 3, spaceBetween: 10 },
            768: { slidesPerView: 4, spaceBetween: 15 },
            1024: { slidesPerView: 7, spaceBetween: 20 }
        },
        navigation: {
            nextEl: '.similar-swiper-next',
            prevEl: '.similar-swiper-prev',
        },
    });
</script>
    <?php endif;
    $similar_stmt->close();
}
?>
<!--ads-->
    <?php echo render_ad('Native_Banner_4_1'); ?>
    <!--ads-->
<div id="login-modal" class="hidden fixed inset-0 z-[100] items-center justify-center p-6 bg-black/80">
    <div class="card w-full max-w-md rounded-[2.5rem] p-10 z-10 relative custom-scrollbar border-white/[0.05] shadow-[0_0_100px_rgba(0,0,0,0.8)] bg-zinc-900 flex flex-col items-center">
        <h2 class="text-3xl font-black mb-4 text-white uppercase text-center">Login Required</h2>
        <p class="mb-8 text-zinc-400 font-bold uppercase tracking-widest text-[10px] text-center">You need to be logged in to add bookmarks.</p>
        <div class="flex gap-4 w-full">
            <a href="/login.php" class="w-full text-center px-6 py-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl transition-all">Login</a>
            <button id="close-login-modal" class="w-full text-center px-6 py-4 bg-zinc-700 hover:bg-zinc-600 text-white font-bold rounded-xl transition-all" onclick="document.getElementById('login-modal').classList.add('hidden')">Cancel</button>
        </div>
    </div>
</div>
</main>
<?php include("footer.php");?>
<?php if (ob_get_level() > 0) ob_end_flush(); ?>