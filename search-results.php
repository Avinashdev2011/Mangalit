<?php ob_start();
include("config.php");

$itemsPerPage = 42;
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $itemsPerPage;

$title = $_POST['title'] ?? '';
$author = $_POST['author'] ?? '';
$release_year = $_POST['release_year'] ?? '';
$sort = $_POST['sort'] ?? '';
$status = $_POST['status'] ?? '';
$category = $_POST['category'] ?? [];
$rating = $_POST['rating'] ?? '';

// Initialize filters
$where = ["1=1"];
$params = [];
$types = "";

// Title
if (!empty($title)) {
    $where[] = "title LIKE ?";
    $params[] = "%$title%";
    $types .= "s";
}

// Author
if (!empty($author)) {
    $where[] = "author LIKE ?";
    $params[] = "%$author%";
    $types .= "s";
}

// Year
if (!empty($release_year) && is_numeric($release_year)) {
    $where[] = "YEAR(release_date) = ?";
    $params[] = (int)$release_year;
    $types .= "i";
}

// Status
if (!empty($status)) {
    $where[] = "status = ?";
    $params[] = $status;
    $types .= "s";
}

// Rating filter
if (!empty($rating)) {
    if ($rating === 'safe') {
        $where[] = "rating >= 4.0";
    } elseif ($rating === 'nsfw') {
        $where[] = "rating < 4.0";
    }
}

// Categories (genre match)
if (!empty($category) && is_array($category)) {
    $genreConditions = [];
    foreach ($category as $cat) {
        $genreConditions[] = "category LIKE ?";
        $params[] = "%$cat%";
        $types .= "s";
    }
    $where[] = "(" . implode(" OR ", $genreConditions) . ")";
}

$whereClause = implode(" AND ", $where);

// Sorting
$allowedSorts = [
    "best_match" => "",
    "created_at DESC" => "created_at DESC",
    "created_at ASC" => "created_at ASC",
    "title ASC" => "title ASC",
    "title DESC" => "title DESC",
    "rating DESC" => "rating DESC",
    "rating ASC" => "rating ASC",
    "views DESC" => "views DESC",
    "views ASC" => "views ASC",
    "added DESC" => "created_at DESC",
    "added ASC" => "created_at ASC",
    "release_year ASC" => "release_date ASC",
    "release_year DESC" => "release_date DESC"
];

$sortClause = "ORDER BY created_at DESC"; // default
if (array_key_exists($sort, $allowedSorts) && !empty($allowedSorts[$sort])) {
    $sortClause = "ORDER BY " . $allowedSorts[$sort];
}

// Count total results
$countSql = "SELECT COUNT(*) FROM mangas WHERE $whereClause";
$stmt = $conn->prepare($countSql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalItems = $stmt->get_result()->fetch_row()[0];
$stmt->close();

$totalPages = ceil($totalItems / $itemsPerPage);

// Fetch manga data
$paramsForData = $params;
$typesForData = $types . "ii";
$paramsForData[] = $offset;
$paramsForData[] = $itemsPerPage;

$dataSql = "SELECT id, title, cover_image, rating, views, status, slug 
            FROM mangas 
            WHERE $whereClause
            $sortClause
            LIMIT ?, ?";

$stmt = $conn->prepare($dataSql);
$stmt->bind_param($typesForData, ...$paramsForData);
$stmt->execute();
$result = $stmt->get_result();
$mangas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<head>
    <meta name="robots" content="noindex, follow">
    <title>Search Results | Mangalit</title>
    <meta name="description" content="Find manga search results on Mangalit. Discover new manga, authors, and genres.">
    <meta name="author" content="Mangalit">
    <link rel="canonical" href="https://mangalit.org/search-results" />
    <meta property="og:site_name" content="Mangalit">
    <meta property="og:url" content="https://mangalit.org/search-results">
    <meta property="og:image" content="https://mangalit.org/images/og-image.jpg">
    <meta property="og:description" content="Find manga search results on Mangalit. Discover new manga, authors, and genres.">
    <meta property="twitter:url" content="https://mangalit.org/search-results">
    <meta property="twitter:image" content="https://mangalit.org/images/og-image.jpg">
    <meta property="twitter:description" content="Find manga search results on Mangalit. Discover new manga, authors, and genres.">
<style>
    /* Pagination styles */
.pagination-link {
    color: #d1d5db !important;
    text-decoration: none !important;
    padding: 0.5rem 0.75rem;
    border-radius: 0.25rem;
    display: inline-block;
    transition: background 0.2s, color 0.2s;
    margin: 0 0.125rem; /* Add proper spacing */
}
.pagination-link:hover {
    color: #ef4444 !important;
    background: #232323;
    text-decoration: underline !important;
}
.pagination-current {
    color: #ef4444 !important;
    text-decoration: underline !important;
    font-weight: 600 !important;
    background: #232323;
    padding: 0.5rem 0.75rem;
    border-radius: 0.25rem;
    display: inline-block;
    margin: 0 0.125rem; /* Add proper spacing */
} 
</style>
</head>
<body>
<?php if (!empty($mangas)): ?>
    <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3 md:gap-4 lg:gap-5 px-2 md:px-4 lg:px-6">
        <?php foreach ($mangas as $manga): ?>
            <a href="<?= isset($manga['slug']) && $manga['slug'] ? '/' . htmlspecialchars($manga['slug']) : 'manga_details.php?id=' . htmlspecialchars($manga['id']) ?>"
               class="block w-full">
                <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                    <?php
                        $cover = $manga['cover_image'] ?? '808080.png';
                        $imgSrc = (strpos($cover, 'http') === 0 || strpos($cover, 'images/') === 0 || strpos($cover, 'assets/') === 0) ? htmlspecialchars($cover) : 'images/' . htmlspecialchars($cover);
                    ?>
                    <img src="<?= $imgSrc ?>" 
                         alt="Cover" 
                         class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200" 
                         onerror="this.onerror=null;this.src='images/808080.png'">
                    
                    <?php if (!empty($manga['status'])): ?>
                        <?php 
                            $status_lower = strtolower($manga['status']);
                            $bg_color = ($status_lower === 'completed') ? 'bg-green-500' : 'bg-red-500';
                        ?>
                        <div class="absolute top-1 left-1 lg:top-2 lg:left-2 <?= $bg_color ?> text-white text-[10px] sm:text-xs px-1.5 py-0.5 rounded shadow-md font-bold uppercase">
                            <?= htmlspecialchars($manga['status']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg font-medium" title="<?= htmlspecialchars($manga['title']) ?>">
                    <?= htmlspecialchars($manga['title']) ?>
                </h6>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="flex justify-center mt-12">
            <nav class="inline-flex items-center">
                <?php if ($page > 1): ?>
                    <a href="#" data-page="<?= $page - 1 ?>" class="pagination-link">&laquo;</a>
                <?php endif; ?>

                <?php
                    $visiblePages = 5;
                    if ($totalPages <= $visiblePages) {
                        // If total pages is less than or equal to visible pages, show all pages
                        $start = 1;
                        $end = $totalPages;
                    } else {
                        // Calculate start and end based on current page
                        $start = max(1, $page - floor($visiblePages / 2));
                        $end = min($totalPages, $start + $visiblePages - 1);
                        
                        // Adjust start if end exceeds total pages
                        if ($end - $start + 1 < $visiblePages) {
                            $start = max(1, $end - $visiblePages + 1);
                        }
                    }
                ?>

                <?php for ($i = $start; $i <= $end; $i++): ?>
                    <a href="#" data-page="<?= $i ?>" class="<?php if ($i === $page): ?>pagination-current<?php else: ?>pagination-link<?php endif; ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="#" data-page="<?= $page + 1 ?>" class="pagination-link">&raquo;</a>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="flex flex-col justify-center items-center w-full min-h-[30vh] text-gray-400">
        <span class="text-xl font-semibold">No result found.</span>
    </div>
<?php endif; ?>
</body>