<?php ob_start();
include("config.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Search | Mangalit</title>
    <link rel="icon" href="images/favicon.png" type="image/png" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, follow">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.12.0/cdn.min.js" defer></script>
    <style>
    html, body { height: 100%; overflow-x: hidden; margin: 0; padding: 0; }
    body { min-height: 100vh; display: flex; flex-direction: column; margin: 0; padding: 0; }
    .container { flex: 1 0 auto; max-width: 100%; width: 100%; margin: 0 auto; padding: 0; }
    footer { flex-shrink: 0; }
    img { display: block; max-width: 100%; height: auto; }
    ::-webkit-scrollbar { width: 6px; background: #222; }
    ::-webkit-scrollbar-thumb { background: #ef4444; border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: #b91c1c; }
    * { scrollbar-width: thin; scrollbar-color: #ef4444 #222; }
    .goo-glass { background: rgba(31, 31, 31, 0.6); backdrop-filter: blur(10px) saturate(180%); -webkit-backdrop-filter: blur(10px) saturate(180%); border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1); transition: all 0.3s ease-in-out; }
    </style>
</head>
<body class="bg-zinc-900 text-white">
<?php include("navbar.php"); ?>

<div class="w-full flex-grow mt-20 mb-8" x-data="{
    searchQuery: new URLSearchParams(window.location.search).get('q') || '',
    searchResults: [],
    loading: false,
    async searchManga() {
        if (this.searchQuery.length > 0) {
            this.loading = true;
            try {
                const response = await fetch(`search.php?q=${encodeURIComponent(this.searchQuery)}`);
                if (!response.ok) throw new Error('Network error');
                this.searchResults = await response.json();
            } catch (error) {
                console.error('Search error:', error);
                this.searchResults = [];
            }
            this.loading = false;
        } else {
            this.searchResults = [];
        }
    },
    init() {
        if (this.searchQuery) {
            this.searchManga();
        }
    }
}" x-init="init()">
    <template x-if="searchQuery">
        <div class="w-full flex justify-center mb-8">
            <h1 class="text-2xl font-bold text-center">Search result: '<span x-text="searchQuery"></span>'</h1>
        </div>
    </template>
    <template x-if="loading">
        <div class="flex justify-center my-8">
            <span class="text-gray-400">Searching...</span>
        </div>
    </template>
    <template x-if="!loading && searchQuery && searchResults.length === 0">
        <div class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 pointer-events-none">
            <span class="text-gray-400 text-xl font-semibold">No result found.</span>
        </div>
    </template>
    <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3 md:gap-4 lg:gap-5 px-2 md:px-4 lg:px-6" x-show="searchResults.length">
        <template x-for="result in searchResults" :key="result.id">
            <a :href="result.slug ? '/' + result.slug : 'manga_details.php?id=' + result.id" class="block w-full">
                <div class="w-full aspect-[2/3] rounded-[3px] overflow-hidden relative">
                    <img :src="result.cover_image && (result.cover_image.startsWith('http') || result.cover_image.startsWith('images/') || result.cover_image.startsWith('assets/')) ? result.cover_image : ('images/' + (result.cover_image || '808080.png'))" 
                         alt="Cover" 
                         class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-200" 
                         onerror="this.onerror=null;this.src='images/808080.png'">
                    
                    <template x-if="result.status">
                        <div class="absolute top-1 left-1 lg:top-2 lg:left-2 text-white text-[10px] sm:text-xs px-1.5 py-0.5 rounded shadow-md font-bold uppercase" 
                             :class="(result.status && result.status.toLowerCase() === 'completed') ? 'bg-green-500' : 'bg-red-500'" 
                             x-text="result.status">
                        </div>
                    </template>
                </div>

                <h6 class="text-sm sm:text-base text-left mt-1 text-white line-clamp-2 overflow-hidden text-ellipsis lg:text-lg font-medium" :title="result.title" x-text="result.title">
                </h6>
            </a>
        </template>
    </div>
</div>

<?php include("footer.php"); ?>
</body>
</html>
<?php ob_end_flush(); ?>
