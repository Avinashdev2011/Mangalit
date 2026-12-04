<?php
ob_start();
$request = $_SERVER['REQUEST_URI'];
if (strpos($request, '?') !== false) {
    $request = strstr($request, '?', true);
}
$request_uri = $_SERVER['REQUEST_URI'];
$uri = parse_url($request_uri, PHP_URL_PATH);
if (preg_match('#^/([^/]+)/volume/([^/]+)/([^/]+)$#', $request, $matches)) {
    $slug = $matches[1];
    $volume = $matches[2];
    $chapter = $matches[3];
    $_GET['slug'] = $slug;
    $_GET['volume'] = $volume;
    $_GET['chapter'] = $chapter;
    include 'read.php';
    exit;
}
if (preg_match('#^/([^/]+)/([^/]+)$#', $request, $matches)) {
    $slug = $matches[1];
    $chapter = $matches[2];
    if (is_numeric($chapter)) {
        $_GET['slug'] = $slug;
        $_GET['chapter'] = $chapter;
        include 'read.php';
        exit;
    }
}
if (preg_match('#^/([a-zA-Z0-9-]+)$#', $request, $matches)) {
    $_GET['slug'] = $matches[1];
    include 'manga_details.php';
    exit;
}
if (preg_match('#^/category/([^/]+)$#', $request, $matches)) {
    $_GET['type'] = $matches[1];
    include 'category.php';
    exit;
}
if ($request === '/completed') {
    $_GET['tab'] = 'completed';
    include 'dashboard.php';
    exit;
}
if ($request === '/ongoing') {
    $_GET['tab'] = 'ongoing';
    include 'dashboard.php';
    exit;
}
if ($request === '/library') {
    $_GET['tab'] = 'library';
    include 'dashboard.php';
    exit;
}
if ($request === '/dashboard') {
    include 'dashboard.php';
    exit;
}
if ($request === '/terms-of-service') {
    include 'terms-of-service.php';
    exit;
}
if ($request === '/privacy-policy') {
    include 'privacy-policy.php';
    exit;
}
if ($request === '/about') {
    include 'about.php';
    exit;
}
if ($request === '/contact') {
    include 'contact.php';
    exit;
}
if ($request === '/faq') {
    include 'faq.php';
    exit;
}
if (preg_match('#^/search/(.+)$#', $request, $matches)) {
    $_GET['q'] = $matches[1];
    include 'drop-result.php';
    exit;
}
if (preg_match('#^/author/([^/]+)$#', $request, $matches)) {
    $_GET['name'] = $matches[1];
    include 'author.php';
    exit;
}
if ($request === '/login') {
    include 'login.php';
    exit;
}
if ($request === '/register') {
    include 'register.php';
    exit;
}
define('SECURE_ACCESS', true);
require_once 'session_config.php';
include("config.php");
$sql_most_read = "SELECT id, slug, title, cover_image, background_image, category, release_date, description, author, rating, status 
                  FROM mangas 
                  ORDER BY views DESC 
                  LIMIT 30";
$stmt_most_read = $conn->prepare($sql_most_read);
if (!$stmt_most_read) {
    die("Error preparing statement: " . $conn->error);
}
if (!$stmt_most_read->execute()) {
    die("Error executing statement: " . $stmt_most_read->error);
}
$result_most_read = $stmt_most_read->get_result();
if ($result_most_read->num_rows === 0) {
    $mangas = []; 
} else {
    $mangas = $result_most_read->fetch_all(MYSQLI_ASSOC);
}
$stmt_most_read->close();
$sql_top_ongoing = "SELECT id, slug, title, cover_image, rating 
                      FROM mangas 
                      WHERE status = 'ongoing' 
                      ORDER BY rating DESC 
                      LIMIT 15";
$stmt_top_ongoing = $conn->prepare($sql_top_ongoing);
$top_ongoing = [];
if ($stmt_top_ongoing && $stmt_top_ongoing->execute()) {
    $result = $stmt_top_ongoing->get_result();
    $top_ongoing = $result->fetch_all(MYSQLI_ASSOC);
    $stmt_top_ongoing->close();
    while ($conn->next_result()) {
        if ($l_result = $conn->store_result()) {
            $l_result->free();
        }
    }
}
$sql_top_completed = "SELECT id, slug, title, cover_image, rating 
                          FROM mangas 
                          WHERE status = 'completed' 
                          ORDER BY rating DESC 
                          LIMIT 15";
$stmt_top_completed = $conn->prepare($sql_top_completed);
$top_completed = [];
if ($stmt_top_completed && $stmt_top_completed->execute()) {
    $result = $stmt_top_completed->get_result();
    $top_completed = $result->fetch_all(MYSQLI_ASSOC);
    $stmt_top_completed->close();
    while ($conn->next_result()) {
        if ($l_result = $conn->store_result()) {
            $l_result->free();
        }
    }
}
$sql_marvel = "SELECT id, slug, title, cover_image, rating FROM mangas WHERE category LIKE '%Marvel%' ORDER BY rating DESC LIMIT 10";
$stmt_marvel = $conn->prepare($sql_marvel);
$marvel_comics = [];
if ($stmt_marvel && $stmt_marvel->execute()) {
    $result = $stmt_marvel->get_result();
    $marvel_comics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt_marvel->close();
    while ($conn->next_result()) {
        if ($l_result = $conn->store_result()) {
            $l_result->free();
        }
    }
}
$sql_dc = "SELECT id, slug, title, cover_image, rating 
           FROM mangas 
           WHERE category LIKE '%DC%'
           ORDER BY rating DESC 
           LIMIT 30";  
$stmt_dc = $conn->prepare($sql_dc);
$dc_comics = [];
if ($stmt_dc && $stmt_dc->execute()) {
    $result = $stmt_dc->get_result();
    $dc_comics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt_dc->close();
    while ($conn->next_result()) {
        if ($l_result = $conn->store_result()) {
            $l_result->free();
        }
    }
}
$sql_latest_updates = "SELECT c.id AS chapter_id, c.chapter_name, c.chapter_number, c.upload_date, 
                             m.id AS manga_id, m.slug AS manga_slug, m.title AS manga_title, m.cover_image AS manga_cover_image,
                             v.volume_number
                        FROM chapters c
                        JOIN (
                            SELECT manga_id, MAX(upload_date) as latest_chapter_date
                            FROM chapters
                            GROUP BY manga_id
                        ) latest_c ON c.manga_id = latest_c.manga_id AND c.upload_date = latest_c.latest_chapter_date
                        JOIN mangas m ON c.manga_id = m.id
                        LEFT JOIN volumes v ON c.volume_id = v.id
                        ORDER BY c.upload_date DESC 
                        LIMIT 8"; 
$stmt_latest_updates = $conn->prepare($sql_latest_updates);
if (!$stmt_latest_updates) {
    die("Error preparing statement: " . $conn->error);
}
if (!$stmt_latest_updates->execute()) {
    die("Error executing statement: " . $stmt_latest_updates->error);
}
$result_latest_updates = $stmt_latest_updates->get_result();
if ($result_latest_updates->num_rows === 0) {
    $latest_updates = []; 
} else {
    $latest_updates = $result_latest_updates->fetch_all(MYSQLI_ASSOC);
}
$stmt_latest_updates->close();
$sql_new_manga = "SELECT id, slug, title, cover_image, created_at 
                  FROM mangas 
                  ORDER BY created_at DESC 
                  LIMIT 30";
$stmt_new_manga = $conn->prepare($sql_new_manga);
if (!$stmt_new_manga) die("Error preparing statement: " . $conn->error);
if (!$stmt_new_manga->execute()) die("Error executing statement: " . $stmt_new_manga->error);
$result_new_manga = $stmt_new_manga->get_result();
$new_mangas = $result_new_manga->num_rows > 0 ? $result_new_manga->fetch_all(MYSQLI_ASSOC) : [];
$stmt_new_manga->close();
$site_base_url = 'https://mangalit.org';
$site_name = 'Mangalit';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="images/favicon.png" type="image/png">
    <meta name="yandex-verification" content="d5cf0b4d90d5f7ef" />
<script async src="https://www.googletagmanager.com/gtag/js?id=G-0NJ39B994S"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-0NJ39B994S');
</script>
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
    background-color: rgba(242, 2, 2, 0.1);  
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
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.3);
      z-index: 20;
    }
</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Read Manga Free Online – Mangalit</title>
    <meta name="description" content="Read manga free on Mangalit. Browse thousands of manga series, latest chapters, webtoons &amp; manhwa updated daily. No sign-up needed — enjoy free manga now!">
    <meta name="keywords" content="<?php
        require_once __DIR__ . '/seo_keywords.php';
        echo htmlspecialchars(get_dynamic_seo_keywords($conn ?? null));
    ?>">
    <meta name="robots" content="index, follow">
    <meta name="author" content="Mangalit">
    <link rel="canonical" href="https://mangalit.org/" />
    
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://mangalit.org/">
    <meta property="og:title" content="Read Manga Free Online – Mangalit">
    <meta property="og:description" content="Read manga free on Mangalit. Browse thousands of manga series, latest chapters, webtoons &amp; manhwa updated daily. No sign-up needed — enjoy free manga now!">
    <meta property="og:image" content="https://mangalit.org/images/og-image.jpg">
    <meta property="og:site_name" content="Mangalit">
    <meta property="og:locale" content="en_US">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://mangalit.org/">
    <meta property="twitter:title" content="Read Manga Free Online – Mangalit">
    <meta property="twitter:description" content="Read manga free on Mangalit. Browse thousands of manga series, latest chapters, webtoons &amp; manhwa updated daily. No sign-up needed — enjoy free manga now!">
    <meta property="twitter:image" content="https://mangalit.org/images/og-image.jpg">

    <meta name="p:domain_verify" content="13aeeff5ecd44a43c5770697e6934932"/>
    
    <script type="application/ld+json">
    [
      {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "url": "https://mangalit.org/",
        "name": "Mangalit",
        "description": "Read manga free on Mangalit. Discover thousands of manga series, latest chapters, webtoons and manhwa updated daily.",
        "potentialAction": {
          "@type": "SearchAction",
          "target": "https://mangalit.org/drop-result?q={search_term_string}",
          "query-input": "required name=search_term_string"
        }
      },
      {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Mangalit",
        "url": "https://mangalit.org",
        "logo": {
          "@type": "ImageObject",
          "url": "https://mangalit.org/images/favicon.png",
          "width": 512,
          "height": 512
        },
        "description": "Mangalit is a free online manga reading platform offering thousands of manga, manhwa, manhua and webtoon series updated daily.",
        "sameAs": [
          "https://mangalit.org"
        ]
      },
      {
        "@context": "https://schema.org",
        "@type": "FAQPage",
        "mainEntity": [
          {
            "@type": "Question",
            "name": "Can I read manga free on Mangalit?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Yes. Mangalit is completely free to use. You can browse and read manga, manhwa, and webtoons without creating an account or paying any subscription fees."
            }
          },
          {
            "@type": "Question",
            "name": "What types of manga can I read on Mangalit?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "Mangalit features a wide library including shonen, shojo, isekai, romance, action, fantasy, horror, manhwa, manhua, and webtoons. Both ongoing and completed series are available."
            }
          },
          {
            "@type": "Question",
            "name": "Do I need to sign up to read manga on Mangalit?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "No account is required to browse or read manga. However, creating a free account lets you bookmark series and track your reading history."
            }
          },
          {
            "@type": "Question",
            "name": "How often is Mangalit updated?",
            "acceptedAnswer": {
              "@type": "Answer",
              "text": "New chapters and series are added daily. You can visit the Latest Updates section to see the most recently uploaded chapters across all manga."
            }
          }
        ]
      }
    ]
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
</head>
<body class="bg-[#121212] text-gray-300 font-sans min-h-screen">
    <?php include("navbar.php"); ?>
    <!--ads-->
    <main class="transition-all duration-300 ease-in-out flex-grow flex flex-col" :class="{'md:ml-64': sidebarOpen}">
<div id="manga-slider" class="p-3 md:p-8 lg:p-12 bg-cover bg-center relative h-[300px] sm:h-[350px] md:h-[450px] lg:h-[550px] pb-2 sm:pb-4 md:pb-6" 
    style="background-image: url('<?php 
        $img = !empty($mangas) && !empty($mangas[0]['background_image']) ? $mangas[0]['background_image'] : (!empty($mangas) && !empty($mangas[0]['cover_image']) ? $mangas[0]['cover_image'] : '');
        if ($img && strpos($img, 'http') !== 0 && strpos($img, 'images/') !== 0) $img = 'images/' . $img;
        echo htmlspecialchars($img ?: 'images/808080.png'); 
    ?>');">
    <div class="darker-layered-fade-box" style="z-index: 10;"></div>
    <div class="relative z-30 h-full flex flex-col justify-start items-center mobile-slider-center mt-40 md:mt-24 lg:mt-32">
        <?php if (!empty($mangas)): ?>
            <div class="swiper swiper-most-read w-full mt-10 md:mt-0">
                <div class="swiper-wrapper">
                    <?php foreach ($mangas as $manga): ?>
                        <div class="swiper-slide m-0" data-cover-image="<?= htmlspecialchars($manga['cover_image']); ?>" data-background-image="<?= htmlspecialchars($manga['background_image']); ?>">
                            <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block group" style="height:100%">
                                <div class="flex flex-row items-start h-full">
                                    <div class="w-[120px] h-[180px] sm:w-[140px] sm:h-[210px] md:w-[160px] md:h-[240px] lg:w-[200px] lg:h-[300px] flex-shrink-0 rounded-[5px] overflow-hidden shadow-lg relative">
                                        <?php if (!empty($manga['cover_image'])): ?>
                                            <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image']) ?>" 
                                                 alt="<?= htmlspecialchars($manga['title']); ?>" 
                                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" 
                                                 loading="lazy"
                                                 onerror="this.onerror=null;this.src='images/808080.png'">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-gray-800 flex items-center justify-center">
                                                <span class="text-gray-500">No Cover</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1 px-3 mb-0 sm:px-5 md:px-6 lg:px-8 pb-2 sm:pb-4 md:pb-6 lg:pb-8 pt-0 flex flex-col justify-between h-full text-left">
                                        <div>
                                            <h2 class="font-extrabold text-lg sm:text-xl md:text-2xl lg:text-3xl overflow-hidden text-white mt-0 mb-4">
                                                <?= htmlspecialchars($manga['title']); ?>
                                            </h2>
                                            <?php
                                                $categories = array_map('trim', explode(",", $manga['category']));
                                                $catCount = count($categories);
                                                $maxMobileCats = 2;
                                                $maxDesktopCats = 4;
                                            ?>
                                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-1 sm:gap-2 sm:overflow-x-auto sm:whitespace-nowrap">
                                                <?php foreach ($categories as $i => $cat): ?>
                                                    <?php if ((($i < $maxMobileCats) || (isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'], 'Mobile') === false && $i < $maxDesktopCats))): ?>
                                                        <span class="text-xs font-bold text-white mt-1 px-2 py-1 rounded-full inline-block mr-1 mb-1" style="background-color: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.1);">
                                                            <?= htmlspecialchars($cat); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <?php if ($catCount > $maxMobileCats): ?>
                                                    <span class="text-xs font-bold text-white mt-1 px-2 py-1 rounded-full inline-block mr-1 mb-1 bg-gray-700 sm:hidden">
                                                        +<?= $catCount - $maxMobileCats ?> more
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($catCount > $maxDesktopCats): ?>
                                                    <span class="hidden sm:inline-block text-xs font-bold text-white mt-1 px-2 py-1 rounded-full mr-1 mb-1 bg-gray-700">
                                                        +<?= $catCount - $maxDesktopCats ?> more
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="hidden sm:block">
                                                <p class="text-xs sm:text-sm md:text-base lg:text-lg text-white mt-2 line-clamp-3">
                                                    <?= htmlspecialchars($manga['description']); ?>
                                                </p>
                                            </div>
                                            <p class="flex text-xs sm:text-sm md:text-base lg:text-lg font-medium italic text-white mt-2 items-center">
                                                <i class="fas fa-pen-nib text-red-500 mr-2 text-sm sm:text-xl"></i>
                                                <?= htmlspecialchars($manga['author']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-500">No mangas found in the database.</p>
        <?php endif; ?>
    </div>
    <div class="absolute inset-0 bottom-0 bg-black/70" style="z-index: 20;"></div>
</div>
<div class="fill-width header p-2 md:p-4 lg:p-6">
    <div class="flex justify-between items-center text-2xl lg:text-3xl sm:text-xl mt-4 mb-8 relative ml-4">
        <a href="/category/most-read" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">Most Read</span>
            </div>
        </a>
        <a href="/category/most-read" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View most read mangas" style="min-height: 2rem; min-width: 2rem;">
            <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </span>
        </a>
    </div>
    <div class="swiper swiper-most-read-2 mt-2 relative" style="visibility: hidden;">
        <div class="swiper-wrapper">
            <?php if (!empty($mangas)): ?>
                <?php foreach ($mangas as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg" title="<?= htmlspecialchars($manga['title']); ?>">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-xs text-center text-gray-500">No manga found</p>
            <?php endif; ?>
        </div>
        <button class="swiper-button-prev most-read-2-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
            <i class="fa-solid fa-arrow-left text-base"></i>
        </button>
        <button class="swiper-button-next most-read-2-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
            <i class="fa-solid fa-arrow-right text-base"></i>
        </button>
    </div>
</div>
<!--ads-->
<?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
<!--ads-->
<div class="fill-width header p-2 md:p-4 lg:p-6 ">
    <div class="flex justify-between items-center text-2xl lg:text-3xl sm:text-xl mt-4 mb-8 relative ml-4">
        <a href="/category/recently-added" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">Newly Added</span>
            </div>
        </a>
        <a href="/category/recently-added" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View newly added mangas" style="min-height: 2rem; min-width: 2rem;">
            <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </span>
        </a>
    </div>
    <div class="swiper swiper-new-manga mt-2 relative" style="visibility: hidden;">
        <div class="swiper-wrapper">
            <?php if (!empty($new_mangas)): ?>
                <?php foreach ($new_mangas as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                                <div class="absolute top-1 left-1 bg-red-500 text-white text-[8px] px-1 py-0.5 rounded-full lg:text-xs lg:px-1.5 lg:py-1">
                                    NEW
                                </div>
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg" title="<?= htmlspecialchars($manga['title']); ?>">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="swiper-slide">
                    <p class="text-xs text-center text-gray-500">No new manga</p>
                </div>
            <?php endif; ?>
        </div>
        <button class="swiper-button-prev new-manga-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
            <i class="fa-solid fa-arrow-left text-base"></i>
        </button>
        <button class="swiper-button-next new-manga-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
            <i class="fa-solid fa-arrow-right text-base"></i>
        </button>
    </div>
</div>
<!--ads-->
<?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
<!--ads-->
<div class="fill-width mt-1 header p-2 md:p-4 lg:p-6">
    <div class="flex justify-between items-center text-2xl lg:text-3xl sm:text-xl mt-4 mb-8 relative ml-4">
        <a href="/category/latest-updates" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">Latest Updates</span>
            </div>
        </a>
        <a href="/category/latest-updates"
           class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0"
           aria-label="View last updated titles" style="min-height: 2.5rem; min-width: 2.5rem;">
            <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor"
                     stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                     class="feather feather-arrow-right icon" viewBox="0 0 24 24">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </span>
        </a>
    </div>
    <div class="grid gap-x-6 lg:grid-cols-4 md:grid-cols-2 grid-cols-1 mt-4">
        <?php if (!empty($latest_updates)): ?>
            <?php foreach ($latest_updates as $update): ?>
                <a href="/<?= htmlspecialchars($update['manga_slug'] ?? 'manga_details.php?id=' . $update['manga_id']) ?>"
                   class="flex gap-3 p-3 bg-zinc-800 hover:bg-zinc-700 transition-colors duration-300 rounded-md mb-4">
                    <div class="w-20 h-32 flex-shrink-0 overflow-hidden">
                        <img src="<?= (isset($update['manga_cover_image']) && $update['manga_cover_image'] && strpos($update['manga_cover_image'], 'http') !== 0 && strpos($update['manga_cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($update['manga_cover_image'] ?? '808080.png') ?>"
                             alt="<?= htmlspecialchars($update['manga_title']); ?>"
                             class="w-full h-full object-cover transform hover:scale-105 rounded-[5px] transition-transform duration-300"
                             onerror="this.onerror=null;this.src='images/808080.png'">
                    </div>
                    <div class="flex flex-col justify-start text-left">
                        <h6 class="text-lg font-bold line-clamp-1 mb-1"
                            title="<?= htmlspecialchars($update['manga_title']); ?>">
                            <?= htmlspecialchars($update['manga_title']); ?>
                        </h6>
                        <div class="text-base text-gray-300 my-1 font-semibold">
                            Ch. <?= htmlspecialchars($update['chapter_number']); ?>
                            <?php if (!empty($update['chapter_name'])): ?>
                                - <?= htmlspecialchars($update['chapter_name']); ?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($update['volume_number'])): ?>
                            <div class="text-sm text-gray-400 my-1">
                                Vol. <?= htmlspecialchars($update['volume_number']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center text-gray-500">No latest updates found.</p>
        <?php endif; ?>
    </div>
</div>
<!--ads-->
<?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
<!--ads-->
<div class="fill-width header p-2 md:p-4 lg:p-6">
    <div class="flex justify-between items-center text-2xl lg:text-3xl mb-8 mt-4 relative ml-4">
        <a href="/category/top-rated" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">Top Rated Manga</span>
            </div>
        </a>
        <a href="/category/top-rated" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all top-rated mangas" style="min-height: 2rem; min-width: 2rem;">
            <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </span>
        </a>
    </div>
    <div class="ml-4">
        <div class="flex justify-between items-center text-lg lg:text-xl mb-2">
            <h3 class="font-semibold text-blue-500 mb-8">Completed</h3>
            <a href="/category/top-rated-completed" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all completed mangas" style="min-height: 2rem; min-width: 2rem;">
                <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                        <path d="M5 12h14m-7-7 7 7-7 7"></path>
                    </svg>
                </span>
            </a>
        </div>
        <div class="swiper swiper-top-completed mt-2 relative" style="visibility: hidden;">
            <div class="swiper-wrapper">
                <?php foreach ($top_completed as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                            <div class="flex items-center space-x-1 text-xs text-yellow-400">
                                <i class="fas fa-star mr-1 text-sm"></i>
                                <span><?= number_format($manga['rating'], 1); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="swiper-button-prev top-completed-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </button>
            <button class="swiper-button-next top-completed-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
                <i class="fa-solid fa-arrow-right text-base"></i>
            </button>
        </div>
    </div>
    <div class="ml-4 mb-6">
        <div class="flex justify-between items-center text-lg lg:text-xl mb-2">
            <h3 class="font-semibold text-red-500 mb-8 mt-8">Ongoing</h3>
            <a href="/category/top-rated-ongoing" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all ongoing mangas" style="min-height: 2rem; min-width: 2rem;">
                <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                        <path d="M5 12h14m-7-7 7 7-7 7"></path>
                    </svg>
                </span>
            </a>
        </div>
        <div class="swiper swiper-top-ongoing mt-2 relative" style="visibility: hidden;">
            <div class="swiper-wrapper">
                <?php foreach ($top_ongoing as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                            <div class="flex items-center space-x-1 text-xs text-yellow-400">
                                <i class="fas fa-star mr-1 text-sm"></i>
                                <span><?= number_format($manga['rating'], 1); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="swiper-button-prev top-ongoing-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </button>
            <button class="swiper-button-next top-ongoing-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
                <i class="fa-solid fa-arrow-right text-base"></i>
            </button>
        </div>
    </div>
</div>
<!--ads-->
<?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
<!--ads-->
<div class="fill-width header p-2 md:p-4 lg:p-6">
    <div class="flex justify-between items-center text-2xl lg:text-3xl mb-8 mt-4 relative ml-4">
        <a href="/category/comics" class="relative inline-block">
            <div class="absolute left-1 top-1 bg-red-700 w-full h-full transform skew-x-[-20deg] z-0"></div>
            <div class="relative bg-red-500 text-white px-4 py-1.5 text-base font-semibold transform skew-x-[-20deg] shadow-lg z-10">
                <span class="block transform skew-x-[20deg]">Comics</span>
            </div>
        </a>
        <a href="/category/comics" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all comics" style="min-height: 2rem; min-width: 2rem;">
            <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </span>
        </a>
    </div>
    <div class="ml-4 mb-6">
        <div class="flex justify-between items-center text-lg lg:text-xl mb-2">
            <h3 class="font-semibold text-blue-500 mb-8">Marvel Comics</h3>
            <a href="/category/marvel-comics" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all marvel comics" style="min-height: 2rem; min-width: 2rem;">
                <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                        <path d="M5 12h14m-7-7 7 7-7 7"></path>
                    </svg>
                </span>
            </a>
        </div>
        <div class="swiper swiper-marvel mt-2 relative" style="visibility: hidden;">
            <div class="swiper-wrapper">
                <?php foreach ($marvel_comics as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                            <div class="flex items-center space-x-1 text-xs text-yellow-400">
                                <i class="fas fa-star mr-1 text-sm"></i>
                                <span><?= number_format($manga['rating'], 1); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="swiper-button-prev marvel-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </button>
            <button class="swiper-button-next marvel-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
                <i class="fa-solid fa-arrow-right text-base"></i>
            </button>
        </div>
    </div>
    <div class="ml-4 mb-6">
        <div class="flex justify-between items-center text-lg lg:text-xl mb-2">
            <h3 class="font-semibold text-red-500 mb-8">DC Comics</h3>
            <a href="/category/dc-comics" class="rounded custom-opacity relative md-btn flex items-center overflow-hidden accent text rounded-full !px-0" aria-label="View all dc comics" style="min-height: 2rem; min-width: 2rem;">
                <span class="flex relative items-center justify-center font-medium select-none w-full pointer-events-none" style="justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="feather feather-arrow-right icon" viewBox="0 0 24 24" style="color: currentcolor;">
                        <path d="M5 12h14m-7-7 7 7-7 7"></path>
                    </svg>
                </span>
            </a>
        </div>
        <div class="swiper swiper-dc mt-2 relative" style="visibility: hidden;">
            <div class="swiper-wrapper">
                <?php foreach ($dc_comics as $manga): ?>
                    <div class="swiper-slide">
                        <a href="/<?= htmlspecialchars($manga['slug']) ?>" class="block w-full">
                            <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                                <img src="<?= (isset($manga['cover_image']) && $manga['cover_image'] && strpos($manga['cover_image'], 'http') !== 0 && strpos($manga['cover_image'], 'images/') !== 0 ? 'images/' : '') . htmlspecialchars($manga['cover_image'] ?? '808080.png') ?>" 
                                     alt="<?= htmlspecialchars($manga['title']); ?>" 
                                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200"
                                     onerror="this.onerror=null;this.src='images/808080.png'">
                            </div>
                            <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg">
                                <?= htmlspecialchars($manga['title']); ?>
                            </h6>
                            <div class="flex items-center space-x-1 text-xs text-yellow-400">
                                <i class="fas fa-star mr-1 text-sm"></i>
                                <span><?= number_format($manga['rating'], 1); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="swiper-button-prev dc-prev flex items-center justify-center absolute top-1/2 left-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Previous slide" tabindex="0">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </button>
            <button class="swiper-button-next dc-next flex items-center justify-center absolute top-1/2 right-0 -translate-y-1/2 z-10 w-9 h-9 bg-black/60 text-white text-xl font-bold rounded-full shadow-lg transition-all duration-200" aria-label="Next slide" tabindex="0">
                <i class="fa-solid fa-arrow-right text-base"></i>
            </button>
        </div>
    </div>
</div>
<!--ads-->
<?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
<!--ads-->
        <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const mangaSlider = document.getElementById('manga-slider');
                const preloadImages = () => {
                    const slides = document.querySelectorAll('.swiper-most-read .swiper-slide');
                    const images = new Set();
                    slides.forEach(slide => {
                        const bg = slide.dataset.backgroundImage;
                        const cover = slide.dataset.coverImage;
                        if (bg) images.add(bg);
                        if (cover) images.add(cover);
                    });
                    images.forEach(src => { new Image().src = src; });
                };
                const firstSlide = document.querySelector('.swiper-most-read .swiper-slide');
                if (firstSlide) {
                    const initialBg = firstSlide.dataset.backgroundImage || firstSlide.dataset.coverImage;
                    mangaSlider.style.backgroundImage = `url('${initialBg}')`;
                }
                const swiperMostRead = new Swiper('.swiper-most-read', {
                    slidesPerView: 'auto',
                    spaceBetween: 20,
                    loop: true,
                    autoplay: { delay: 1500, disableOnInteraction: false },
                    on: {
                        init: function() { 
                            preloadImages(); 
                        },
                        slideChangeTransitionStart: function() {
                            const activeSlide = this.slides[this.activeIndex];
                            const bgImage = activeSlide.dataset.backgroundImage || activeSlide.dataset.coverImage;
                            mangaSlider.style.backgroundImage = `url('${bgImage}')`;
                        }
                    }
                });
                const responsiveOptions = {
                    loop: false,
                    breakpoints: {
                      320: {
                        slidesPerView: 3,
                        spaceBetween: 10
                      },
                      768: {
                        slidesPerView: 4,
                        spaceBetween: 15
                      },
                      1024: {
                        slidesPerView: 7,
                        spaceBetween: 20
                      }
                    }
                };
                const revealOnLoad = {
                    on: {
                        init: function () {
                            this.el.style.visibility = 'visible';
                        },
                    },
                };
                new Swiper('.swiper-most-read-2', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.most-read-2-next',
                        prevEl: '.most-read-2-prev',
                    },
                });
                new Swiper('.swiper-new-manga', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.new-manga-next',
                        prevEl: '.new-manga-prev',
                    },
                });
                new Swiper('.swiper-top-ongoing', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.top-ongoing-next',
                        prevEl: '.top-ongoing-prev',
                    },
                });
                new Swiper('.swiper-top-completed', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.top-completed-next',
                        prevEl: '.top-completed-prev',
                    },
                });
                new Swiper('.swiper-marvel', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.marvel-next',
                        prevEl: '.marvel-prev',
                    },
                });
                new Swiper('.swiper-dc', {
                    ...responsiveOptions,
                    ...revealOnLoad, 
                    navigation: {
                        nextEl: '.dc-next',
                        prevEl: '.dc-prev',
                    },
                });
            });
        </script>
<div id="cookie-banner" class="fixed bottom-0 left-0 w-full bg-white text-black p-4 text-center hidden">
    <div class="max-w-4xl mx-auto">
        <p class="text-sm">
            We use cookies to ensure you get the best experience on our website. By clicking "Accept", you consent to our use of cookies for analytics and research purposes. For more details, please read our 
            <a href="/privacy-policy" class="text-blue-500">Privacy Policy</a>.
        </p>
        <div class="mt-4">
            <button id="accept-cookie" class="px-6 py-2 bg-black text-white rounded-md hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-black focus:ring-opacity-50">
                Accept
            </button>
            <button id="reject-cookie" class="px-6 py-2 ml-4 border-2 border-black text-black bg-white rounded-md hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-black focus:ring-opacity-50">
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
        if (!getCookie("cookies-accepted") || getCookie("cookies-rejected") === "true") {
            cookieBanner.classList.remove("hidden");
        }
        acceptButton.addEventListener("click", function() {
            setCookie("cookies-accepted", "true", 365);
            setCookie("cookies-rejected", "", -1);
            cookieBanner.classList.add("hidden");
        });
        rejectButton.addEventListener("click", function() {
            setCookie("cookies-rejected", "true", 365);
            setCookie("cookies-accepted", "", -1);
            cookieBanner.classList.add("hidden");
        });
    });
</script>
<!--ads-->
<div id="indexAboveFooterAd">
    <?php echo render_ad('Native_Banner_4_1', 'Banner_300x250'); ?>
</div>
<!--ads-->

<!-- SEO Content Block -->
<section style="background:#0f0f0f; border-top:1px solid rgba(255,255,255,0.05);" class="px-6 md:px-16 lg:px-24 py-16" x-data="{ expanded: false }">
    <div style="max-width:900px; margin:0 auto;">
        <h1 style="font-size:2rem; font-weight:900; color:#fff; letter-spacing:-0.03em; text-transform:uppercase; margin-bottom:1rem;">Read Manga Free Online – Your Ultimate Manga Library</h1>
        <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:1rem;">
            Welcome to <strong style="color:#fff;">Mangalit</strong> — the place to <strong style="color:#ef4444;">read manga free</strong> without any subscriptions or paywalls. Whether you love action-packed shonen, emotional slice-of-life stories, thrilling manhwa, or beautifully drawn webtoons, we have it all in one place. Our library grows every day with fresh chapters and brand-new series, so there is always something exciting to dive into.
        </p>

        <div x-show="expanded" x-collapse x-cloak>
            <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:1rem;">
                Reading manga online has never been easier. On Mangalit, you can browse by genre, rating, release status, or the latest chapter updates. Our clean reader is designed for comfort — whether you are on your phone, tablet, or desktop. No slow loading, no broken pages, just smooth reading from the first panel to the last.
            </p>

            <h2 style="font-size:1.25rem; font-weight:800; color:#fff; letter-spacing:-0.02em; margin:1.5rem 0 0.75rem;">Why Choose Mangalit to Read Free Manga?</h2>
            <ul style="color:#aaa; font-size:0.95rem; line-height:1.8; padding-left:1.25rem; margin-bottom:1rem;">
                <li style="margin-bottom:0.5rem;"><strong style="color:#ef4444;">Thousands of titles</strong> — from classic manga to the newest manhwa and manhua series.</li>
                <li style="margin-bottom:0.5rem;"><strong style="color:#ef4444;">Daily chapter updates</strong> — stay ahead with the freshest releases uploaded by our team.</li>
                <li style="margin-bottom:0.5rem;"><strong style="color:#ef4444;">Free and open access</strong> — read manga free with no account required to browse.</li>
                <li style="margin-bottom:0.5rem;"><strong style="color:#ef4444;">Smart search</strong> — find your favorite series by title, author, genre, or rating in seconds.</li>
                <li style="margin-bottom:0.5rem;"><strong style="color:#ef4444;">Bookmarks &amp; history</strong> — create a free account to track your reading and never lose your place.</li>
            </ul>

            <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:1rem;">
                We cover a wide range of genres including action, adventure, romance, fantasy, horror, comedy, sports, and more. Whether you are looking for long-running series with hundreds of chapters or short stories to enjoy in one sitting, Mangalit's library has something for every reader.
            </p>

            <h2 style="font-size:1.25rem; font-weight:800; color:#fff; letter-spacing:-0.02em; margin:1.5rem 0 0.75rem;">Browse by Category</h2>
            <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:0.75rem;">Jump directly to your preferred reading category:</p>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="/category/recently-added" style="display:inline-block; padding:0.4rem 0.9rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25); border-radius:999px; color:#ef4444; font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; text-decoration:none;">✔ Recently Added</a>
                <a href="/category/most-viewed" style="display:inline-block; padding:0.4rem 0.9rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25); border-radius:999px; color:#ef4444; font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; text-decoration:none;">✔ Most Viewed</a>
                <a href="/category/top-rated" style="display:inline-block; padding:0.4rem 0.9rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25); border-radius:999px; color:#ef4444; font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; text-decoration:none;">✔ Top Rated</a>
                <a href="/category/top-mangas" style="display:inline-block; padding:0.4rem 0.9rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25); border-radius:999px; color:#ef4444; font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; text-decoration:none;">✔ Top Manga</a>
                <a href="/category/top-manwha" style="display:inline-block; padding:0.4rem 0.9rem; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25); border-radius:999px; color:#ef4444; font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; text-decoration:none;">✔ Top Manhwa</a>
            </div>

            <h2 style="font-size:1.25rem; font-weight:800; color:#fff; letter-spacing:-0.02em; margin:1.5rem 0 0.75rem;">Popular Manga Categories</h2>
            <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:1rem;">
                Our most-read categories include shonen manga, isekai manhwa, romance webtoons, and dark fantasy series. Readers who enjoy completed stories will find our finished series section especially useful — binge an entire story from beginning to end without waiting. For fans of ongoing series, our update feed ensures you never miss a new chapter from your favorite titles.
            </p>
            <p style="color:#aaa; font-size:0.95rem; line-height:1.8; margin-bottom:1.5rem;">
                Mangalit is built by manga fans, for manga fans. We believe great stories should be accessible to everyone. That is why we provide a completely free platform that supports readers worldwide, with content available to enjoy any time, from any device. Join thousands of readers who choose Mangalit every day to read manga free, discover new favorites, and keep up with the latest releases.
            </p>

            <h2 style="font-size:1.25rem; font-weight:800; color:#fff; letter-spacing:-0.02em; margin:1.5rem 0 0.75rem;">Frequently Asked Questions</h2>
            <div style="border-top:1px solid rgba(255,255,255,0.07); margin-bottom:1rem;">
                <div style="border-bottom:1px solid rgba(255,255,255,0.07); padding:0.9rem 0;">
                    <p style="color:#fff; font-weight:700; font-size:0.95rem; margin-bottom:0.4rem;">Can I read manga free on Mangalit?</p>
                    <p style="color:#aaa; font-size:0.9rem; line-height:1.7; margin:0;">Yes. Mangalit is completely free to use. You can browse and read manga, manhwa, and webtoons without creating an account or paying any subscription fees.</p>
                </div>
                <div style="border-bottom:1px solid rgba(255,255,255,0.07); padding:0.9rem 0;">
                    <p style="color:#fff; font-weight:700; font-size:0.95rem; margin-bottom:0.4rem;">What types of manga can I read on Mangalit?</p>
                    <p style="color:#aaa; font-size:0.9rem; line-height:1.7; margin:0;">Mangalit features a wide library including shonen, shojo, isekai, romance, action, fantasy, horror, manhwa, manhua, and webtoons. Both ongoing and completed series are available.</p>
                </div>
                <div style="border-bottom:1px solid rgba(255,255,255,0.07); padding:0.9rem 0;">
                    <p style="color:#fff; font-weight:700; font-size:0.95rem; margin-bottom:0.4rem;">Do I need to sign up to read manga on Mangalit?</p>
                    <p style="color:#aaa; font-size:0.9rem; line-height:1.7; margin:0;">No account is required to browse or read. However, a free account gives you access to bookmarks and personal reading history.</p>
                </div>
                <div style="padding:0.9rem 0;">
                    <p style="color:#fff; font-weight:700; font-size:0.95rem; margin-bottom:0.4rem;">How often is Mangalit updated?</p>
                    <p style="color:#aaa; font-size:0.9rem; line-height:1.7; margin:0;">New chapters and series are added daily. Visit the <a href="/category/recently-added" style="color:#ef4444; text-decoration:none;">Latest Updates</a> page to see what is newly available.</p>
                </div>
            </div>

            <p style="color:#aaa; font-size:0.9rem; line-height:1.8;">
                Start reading today — no downloads, no payments, no complications. Just manga, just free, just the way it should be.
            </p>
        </div>

        <button @click="expanded = !expanded" class="flex items-center gap-2 group mt-4 focus:outline-none">
            <span class="text-white font-bold text-xs uppercase tracking-[0.2em] group-hover:text-red-500 transition-colors" x-text="expanded ? 'Read Less' : 'Read More About Mangalit'"></span>
            <span class="w-6 h-6 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-red-500 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''">
                <i class="fas fa-chevron-down text-[10px]"></i>
            </span>
        </button>
    </div>
</section>
</main>
<?php include('footer.php'); ?>
<?php if (ob_get_level() > 0) ob_end_flush(); ?>