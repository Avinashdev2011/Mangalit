<?php
/**
 * Dynamic SEO Keyword Engine — Mangalit
 * ─────────────────────────────────────────────────────────────────────────────
 * Automatically builds meta keywords from:
 *   1. Top trending manga titles (most viewed in the last 30 days by views col)
 *   2. All unique genres/categories in the library
 *   3. Top-rated manga titles
 *   4. A fixed set of high-value SEO base keywords
 *
 * Results are FILE-CACHED for 6 hours to avoid DB hits on every page load.
 * Cache auto-refreshes when expired.
 * ─────────────────────────────────────────────────────────────────────────────
 */

function get_dynamic_seo_keywords($conn = null) {
    $cache_file = __DIR__ . '/data/seo_keywords_cache.txt';
    $cache_ttl  = 6 * 3600; // 6 hours

    // ── Serve from cache if fresh ────────────────────────────────────────────
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
        $cached = file_get_contents($cache_file);
        if (!empty(trim($cached))) {
            return trim($cached);
        }
    }

    // ── Base keywords — always present ───────────────────────────────────────
    $base_keywords = [
        'read manga free',
        'read manga online',
        'free manga',
        'manga reader',
        'latest manga chapters',
        'manhwa',
        'manhua',
        'webtoon',
        'best manga site',
        'manga updates',
        'Japanese comics',
        'Mangalit',
    ];

    $dynamic_keywords = [];

    // ── Pull from DB if connection available ─────────────────────────────────
    if ($conn && !$conn->connect_error) {

        // 1. Top 8 most-viewed manga titles
        $res = $conn->query(
            "SELECT title FROM mangas ORDER BY views DESC LIMIT 8"
        );
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $title = trim($row['title']);
                if (!empty($title)) {
                    $dynamic_keywords[] = strtolower($title);
                    // Also add "read {title}" as a long-tail variant
                    $dynamic_keywords[] = 'read ' . strtolower($title);
                }
            }
            $res->free();
        }

        // 2. Top 5 highest-rated manga titles
        $res2 = $conn->query(
            "SELECT title FROM mangas ORDER BY rating DESC LIMIT 5"
        );
        if ($res2) {
            while ($row = $res2->fetch_assoc()) {
                $title = trim($row['title']);
                if (!empty($title)) {
                    $dynamic_keywords[] = strtolower($title) . ' manga';
                }
            }
            $res2->free();
        }

        // 3. All unique categories/genres from the library
        $res3 = $conn->query(
            "SELECT DISTINCT category FROM mangas WHERE category IS NOT NULL AND category != '' LIMIT 100"
        );
        if ($res3) {
            while ($row = $res3->fetch_assoc()) {
                // categories are often comma-separated: "Action, Romance, Fantasy"
                $cats = explode(',', $row['category']);
                foreach ($cats as $cat) {
                    $cat = strtolower(trim($cat));
                    if (!empty($cat) && strlen($cat) > 2) {
                        $dynamic_keywords[] = $cat . ' manga';
                    }
                }
            }
            $res3->free();
        }

        // 4. Latest added manga titles (freshness signal)
        $res4 = $conn->query(
            "SELECT title FROM mangas ORDER BY id DESC LIMIT 5"
        );
        if ($res4) {
            while ($row = $res4->fetch_assoc()) {
                $title = trim($row['title']);
                if (!empty($title)) {
                    $dynamic_keywords[] = strtolower($title) . ' chapters';
                }
            }
            $res4->free();
        }
    }

    // ── Merge, deduplicate, clean ────────────────────────────────────────────
    $all_keywords = array_merge($base_keywords, $dynamic_keywords);
    $all_keywords = array_map('trim', $all_keywords);
    $all_keywords = array_filter($all_keywords, function($k) { return strlen($k) >= 3; });
    $all_keywords = array_unique($all_keywords);
    // Limit to 40 keywords — beyond this Google ignores them anyway
    $all_keywords = array_slice($all_keywords, 0, 40);

    $keyword_string = implode(', ', $all_keywords);

    // ── Write to cache ───────────────────────────────────────────────────────
    $cache_dir = dirname($cache_file);
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    file_put_contents($cache_file, $keyword_string, LOCK_EX);

    return $keyword_string;
}
