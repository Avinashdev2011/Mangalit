<?php
/**
 * Dynamic XML Sitemap Generator for Mangalit
 * Outputs a valid sitemap.xml that Google/Bing can crawl.
 * Includes static pages + all manga detail pages from the database.
 */

define('SECURE_ACCESS', true);
require_once 'session_config.php';
require_once 'config.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex'); // Don't index the sitemap PHP file itself

$base = 'https://mangalit.org';
$today = date('Y-m-d');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9
        http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">' . "\n";

// ─── Static Pages ────────────────────────────────────────────────────────────
$static_pages = [
    ['/', '1.0', 'daily'],
    ['/category/recently-added', '0.9', 'daily'],
    ['/category/most-viewed', '0.9', 'weekly'],
    ['/category/top-rated', '0.9', 'weekly'],
    ['/category/top-mangas', '0.8', 'weekly'],
    ['/category/top-manwha', '0.8', 'weekly'],
    ['/completed', '0.7', 'weekly'],
    ['/ongoing', '0.7', 'weekly'],
    ['/advance-search', '0.6', 'monthly'],
    ['/about', '0.5', 'monthly'],
    ['/contact', '0.5', 'monthly'],
    ['/faq', '0.5', 'monthly'],
    ['/privacy-policy', '0.4', 'monthly'],
    ['/terms-of-service', '0.4', 'monthly'],
];

foreach ($static_pages as $page) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($base . $page[0]) . "</loc>\n";
    echo "    <lastmod>{$today}</lastmod>\n";
    echo "    <changefreq>{$page[2]}</changefreq>\n";
    echo "    <priority>{$page[1]}</priority>\n";
    echo "  </url>\n";
}

// ─── Manga Detail Pages ───────────────────────────────────────────────────────
$result = $conn->query("SELECT slug, updated_at FROM mangas WHERE slug IS NOT NULL AND slug != '' ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $slug = htmlspecialchars($row['slug']);
        $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime($row['updated_at'])) : $today;
        echo "  <url>\n";
        echo "    <loc>{$base}/{$slug}</loc>\n";
        echo "    <lastmod>{$lastmod}</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.8</priority>\n";
        echo "  </url>\n";
    }
    $result->free();
}

echo '</urlset>';
$conn->close();
