<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';
include("config.php");

$slug = $_GET['slug'] ?? '';
$chapter = $_GET['chapter'] ?? '';

if (empty($slug)) {
    header("Location: /");
    exit;
}

// Fetch manga data
$stmt = $conn->prepare("SELECT title, cover_image, description, author, category FROM mangas WHERE slug = ? LIMIT 1");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();
$manga = $result->fetch_assoc();
$stmt->close();

if (!$manga) {
    header("Location: /");
    exit;
}

$site_url = "https://mangalit.org";
$share_title = htmlspecialchars($manga['title']) . ($chapter ? " Chapter $chapter" : "") . " - Read Free on Mangalit";
$share_desc = substr(strip_tags($manga['description']), 0, 200) . "...";
$share_image = $site_url . "/images/" . htmlspecialchars($manga['cover_image']);
$target_url = $site_url . "/" . htmlspecialchars($slug) . ($chapter ? "/" . htmlspecialchars($chapter) : "");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Dynamic SEO for Social Scrapers (Discord/Pinterest) -->
    <title><?php echo $share_title; ?></title>
    <meta name="description" content="<?php echo $share_desc; ?>">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo $share_title; ?>">
    <meta property="og:description" content="<?php echo $share_desc; ?>">
    <meta property="og:image" content="<?php echo $share_image; ?>">
    <meta property="og:url" content="<?php echo $target_url; ?>">
    <meta property="og:type" content="article">
    
    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $share_title; ?>">
    <meta name="twitter:description" content="<?php echo $share_desc; ?>">
    <meta name="twitter:image" content="<?php echo $share_image; ?>">

    <!-- Rich Aesthetics -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #0a0a0a; color: #fff; font-family: 'Inter', sans-serif; }
        .glass-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 40px;
        }
        .vibrant-glow {
            box-shadow: 0 0 50px rgba(239, 68, 68, 0.15);
        }
    </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-6">
    <div class="glass-card vibrant-glow max-w-lg w-full p-10 text-center animate-in fade-in duration-700">
        <div class="mb-8 relative inline-block">
             <img src="<?php echo $share_image; ?>" alt="Manga Cover" class="w-64 h-96 object-cover rounded-3xl mx-auto shadow-2xl border-2 border-white/10">
             <div class="absolute -bottom-4 -right-4 w-16 h-16 bg-red-600 rounded-2xl flex items-center justify-center shadow-xl rotate-12">
                 <i class="fas fa-play text-white text-xl"></i>
             </div>
        </div>
        
        <h1 class="text-3xl font-black mb-4 tracking-tighter uppercase italic"><?php echo htmlspecialchars($manga['title']); ?></h1>
        <?php if($chapter): ?>
            <p class="text-red-500 font-black uppercase tracking-[0.3em] text-sm mb-6">Chapter <?php echo htmlspecialchars($chapter); ?></p>
        <?php endif; ?>
        
        <p class="text-zinc-400 text-sm mb-10 leading-relaxed px-4">
            <?php echo $share_desc; ?>
        </p>

        <a href="<?php echo $target_url; ?>" class="block w-full py-6 bg-white text-black font-black uppercase tracking-[0.4em] text-xs rounded-2xl hover:bg-zinc-200 transition-all shadow-white/10 shadow-lg">
            Initialize Reading Protocol
        </a>

        <div class="mt-8 flex justify-center gap-6 text-zinc-500">
             <span class="text-[10px] uppercase font-black tracking-widest flex items-center gap-2">
                 <i class="fas fa-shield-alt text-green-500"></i> Secure Node Link
             </span>
        </div>
    </div>

    <!-- Meta-Redirect for non-scraper users (optional, currently disabled to allow user to see the beautiful page) -->
    <!-- <script>setTimeout(() => { window.location.href = "<?php echo $target_url; ?>"; }, 3000);</script> -->
</body>
</html>
<?php ob_end_flush(); ?>
