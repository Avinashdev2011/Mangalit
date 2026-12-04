<?php
// Define secure access
define('SECURE_ACCESS', true);

require_once 'session_config.php';
if (file_exists(__DIR__ . '/ad_helper.php')) require_once __DIR__ . '/ad_helper.php';

$current_page = basename($_SERVER['PHP_SELF']);
$page_title = "Read Manga Free Online – Mangalit";
$page_description = "Read manga free on Mangalit. Browse thousands of manga series, latest chapters, webtoons & manhwa updated daily. No sign-up needed — enjoy free manga now!";
$site_name = 'MANGALIT';
$site_base_url = 'https://mangalit.org/' . $current_page;
$canonical_url = "https://mangalit.org/" . $current_page;

// Dynamic SEO keyword engine
require_once __DIR__ . '/seo_keywords.php';
// Use DB connection if already available, else pass null (uses cache)
$_seo_conn = isset($conn) ? $conn : null;
$page_keywords = get_dynamic_seo_keywords($_seo_conn);

// If this is a manga details or chapter page, use the slug-based pretty URL
if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    $canonical_url = "https://mangalit.org/" . rawurlencode($_GET['slug']);
    if (isset($_GET['volume']) && !empty($_GET['volume'])) {
        // Volume-based URL pattern
        $canonical_url .= "/volume/" . rawurlencode($_GET['volume']) . "/" . rawurlencode($_GET['chapter']);
    } elseif (isset($_GET['chapter'])) {
        // Simple chapter URL pattern
        $canonical_url .= "/" . rawurlencode($_GET['chapter']);
    }
}

// Get dynamic page title and description if available
if (isset($page_title_override)) {
    $page_title = $page_title_override;
}
if (isset($page_description_override)) {
    $page_description = $page_description_override;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <!-- Google tag (gtag.js) - Analytics + Search Console -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S06NGWDGSV"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'G-S06NGWDGSV');
    </script>

    <!-- Primary Meta Tags -->
    <meta name="title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_keywords); ?>">
    <meta name="author" content="Mangalit">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:image" content="https://mangalit.org/images/og-image.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="twitter:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="twitter:image" content="https://mangalit.org/images/og-image.jpg">
    
    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="images/apple-touch-icon.png">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="dist/style.css">
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <!-- Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "Mangalit",
        "url": "https://mangalit.org",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "https://mangalit.org/drop-result?q={search_term_string}",
            "query-input": "required name=search_term_string"
        },
        "description": "Read manga free on Mangalit. Discover thousands of manga series, latest chapters, webtoons and manhwa updated daily.",
        "publisher": {
            "@type": "Organization",
            "name": "Mangalit",
            "logo": {
                "@type": "ImageObject",
                "url": "https://mangalit.org/images/favicon.png"
            }
        }
    }
    </script>

    <style>
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #1e293b;
        }
        ::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #2563eb;
        }
        /* Glass effect */
        .goo-glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        /* Sidebar gradient */
        .sidebar-gradient {
            background: linear-gradient(180deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.9) 100%);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        /* Manga title display */
        .manga-title {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body>
<?php
if (function_exists('render_social_bar')) echo render_social_bar();
if (function_exists('render_popunder')) echo render_popunder();
if (file_exists(__DIR__ . '/adblock_guard.php')) require __DIR__ . '/adblock_guard.php';
?>
