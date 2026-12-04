<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'config.php';
require_once 'session_config.php';

// Fetch all mangas in ascending order by ID with latest chapter
$query = "SELECT m.id, m.title, m.slug, m.status, 
          (SELECT MAX(chapter_number) FROM chapters WHERE manga_id = m.id) as latest_chapter 
          FROM mangas m 
          ORDER BY m.id ASC";
$result = $conn->query($query);
$mangas = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $mangas[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Manga Inventory | Mangalit</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .glass-panel { background: rgba(15, 15, 15, 0.7); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .table-row-h:hover { background: rgba(239, 68, 68, 0.05); }
        .gradient-text { background: linear-gradient(135deg, #fff 0%, #666 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .id-badge { background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.1); }
        .glow-red { box-shadow: 0 0 30px rgba(239, 68, 68, 0.1); }
    </style>
</head>
<body class="bg-[#050505] text-gray-300 min-h-screen custom-scrollbar">

    <main class="pt-20 pb-20 px-4 md:px-8 lg:px-24">
        <div class="max-w-5xl mx-auto">
            <!-- Header Section -->
            <div class="mb-14 text-center md:text-left">
                <div class="inline-flex items-center gap-2 mb-4 bg-red-600/10 px-4 py-1.5 rounded-full border border-red-600/20">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                    <span class="text-red-500 font-black uppercase tracking-[0.2em] text-[10px]">Data Matrix Alpha</span>
                </div>
                <h1 class="text-4xl md:text-6xl font-black gradient-text tracking-tighter uppercase italic block mt-2">Global Manga Repository</h1>
                <p class="text-gray-500 mt-4 text-sm md:text-base font-medium max-w-2xl">A technical index of all registered series currently synchronized with the central database.</p>
            </div>

            <!-- Tabular View -->
            <div class="glass-panel rounded-[2.5rem] overflow-hidden shadow-2xl glow-red">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white/[0.02] border-b border-white/5">
                            <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.4em] text-gray-500 w-32">Unique ID</th>
                            <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.4em] text-gray-500">Manga Designation</th>
                            <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.4em] text-gray-500">Latest</th>
                            <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.4em] text-gray-500">Status</th>
                            <th class="px-8 py-6 text-right text-[10px] font-black uppercase tracking-[0.4em] text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.03]">
                        <?php foreach ($mangas as $manga): ?>
                            <tr class="table-row-h group transition-all duration-300">
                                <td class="px-8 py-7">
                                    <span class="id-badge px-4 py-2 rounded-xl text-xs font-black text-gray-400 font-mono tracking-widest group-hover:text-red-500 group-hover:border-red-500/30 transition-all">
                                        <?= str_pad($manga['id'], 5, '0', STR_PAD_LEFT) ?>
                                    </span>
                                </td>
                                <td class="px-8 py-7">
                                    <div class="flex flex-col">
                                        <h3 class="text-lg md:text-xl font-bold text-white group-hover:text-red-500 transition-colors uppercase italic tracking-tight italic">
                                            <?= htmlspecialchars($manga['title']) ?>
                                        </h3>
                                        <span class="text-[9px] font-bold text-gray-600 uppercase tracking-widest mt-1">Slug: /<?= htmlspecialchars($manga['slug']) ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-7">
                                    <?php if ($manga['latest_chapter'] !== null): ?>
                                        <div class="flex flex-col">
                                            <span class="text-sm font-black text-white italic">CH. <?= floatval($manga['latest_chapter']) ?></span>
                                            <span class="text-[9px] font-bold text-gray-600 uppercase tracking-widest mt-1">Last Update</span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs font-bold text-gray-700 uppercase italic">No Chapters</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-8 py-7">
                                    <?php 
                                    $status = strtolower($manga['status'] ?? 'unknown');
                                    $statusClass = $status === 'ongoing' ? 'bg-green-500/10 text-green-500 border-green-500/20' : ($status === 'completed' ? 'bg-blue-500/10 text-blue-500 border-blue-500/20' : 'bg-gray-500/10 text-gray-500 border-gray-500/20');
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border <?= $statusClass ?>">
                                        <?= htmlspecialchars($manga['status'] ?? 'N/A') ?>
                                    </span>
                                </td>
                                <td class="px-8 py-7 text-right">
                                    <a href="/<?= htmlspecialchars($manga['slug'] ?? $manga['id']) ?>" class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-white/5 hover:bg-red-600 text-white transition-all transform hover:rotate-12">
                                        <i class="fas fa-arrow-right-long text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if (empty($mangas)): ?>
                    <div class="py-32 text-center">
                        <i class="fas fa-database text-4xl text-gray-800 mb-6"></i>
                        <h2 class="text-xl font-black text-white uppercase italic tracking-tighter">Database empty. No records found.</h2>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-10 flex items-center justify-between px-6">
                <span class="text-[10px] font-black text-gray-700 uppercase tracking-widest">Global Sector Security: Enabled</span>
                <span class="text-[10px] font-black text-gray-700 uppercase tracking-widest">Total Entropy: <?= count($mangas) ?> Nodes</span>
            </div>
        </div>
    </main>

    <?php 
    $disable_ads = true;
    include 'footer.php'; 
    ?>
</body>
</html>
<?php ob_end_flush(); ?>
