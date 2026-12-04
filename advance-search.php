<?php 
include("config.php"); 

$categories = [];
$result = $conn->query("SELECT DISTINCT LOWER(TRIM(category)) as cat FROM mangas WHERE category IS NOT NULL AND category != ''");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        foreach (explode(',', $row['cat']) as $cat) {
            $cat = strtolower(trim($cat));
            if ($cat && !in_array($cat, $categories)) {
                $categories[] = $cat;
            }
        }
    }
    $categories = array_unique($categories);
    sort($categories);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Advanced Manga Search | Mangalit</title>
    <link rel="icon" href="images/favicon.png" type="image/png" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
<style>
    /* Keep only non-genre related styles */
    select { 
        color-scheme: dark; 
        cursor: pointer; 
        background-color: #3f3f46 !important; 
        color: white !important; 
    }
    select:focus, select:hover {
        background-color: #3f3f46 !important; 
        outline: none;
    }
    select option {
        background-color: #3f3f46 !important;
        color: white !important;
    }
    #searchForm {
        width: 100%;
    }
    /* Hide number input spinners */
    input[type="number"]::-webkit-outer-spin-button,
    input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield; /* Firefox */
    }

    html, body { height: 100%; }
    body { min-height: 100vh; display: flex; flex-direction: column; }
    .container { flex: 1 0 auto; }
    footer { flex-shrink: 0; }

    #genreList::-webkit-scrollbar {
        width: 8px;
    }
    #genreList::-webkit-scrollbar-track {
        background: #3f3f46;
        border-radius: 8px;
    }
    #genreList::-webkit-scrollbar-thumb {
        background-color: #ef4444;
        border-radius: 8px;
    }

    .genre-selected {
        background-color: #ef4444;
        color: white !important;
        font-weight: bold;
    }

    .genre-option {
        cursor: pointer;
        user-select: none;
        padding: 0.3rem 0.75rem;
        border-radius: 9999px;
        transition: background-color 0.2s, color 0.2s;
        margin: 0.15rem;
        display: inline-block;
        font-size: 0.875rem;
        background-color: #44403c;
        border: 1px solid transparent;
        color: white;
    }

    .genre-option:hover {
        /* Hover effect removed */
    }

    .genre-option.genre-selected {
        background-color: #ef4444 !important;
        color: white !important;
        border-color: #ef4444 !important;
    }

    #genreList {
        margin-top: 0.75rem;
        max-height: 250px;
        overflow-y: auto;
        background-color: #27272a;
        border-radius: 0.5rem;
        padding: 0.5rem;
        border: 1px solid #4b5563;
        display: none;
    }

    /* --- RESPONSIVE AD STYLES --- */
    .ad-desktop { display: inline-block; }
    .ad-mobile { display: none; }
    .ad-container { width: 100%; overflow: hidden; margin: 30px auto; text-align: center; }

    /* Mobile Screen Logic (Screens smaller than 768px) */
    @media only screen and (max-width: 768px) {
        .ad-desktop { display: none; }
        .ad-mobile { display: inline-block; }
    }
</style>

</head>
<body class="bg-zinc-900 text-white">
<?php include("navbar.php"); ?>

<div class="w-full flex-grow mt-20 mb-8">
    <div class="px-4 sm:px-6 max-w-[1400px] mx-auto">
        <h1 class="text-3xl font-bold text-center my-12">Advanced Manga Search</h1>
        <!--ads-->
        <div id="advanceSearchTopAd" class="mb-8">
            <?php echo render_ad('Banner_728x90', 'Banner_320x50'); ?>
        </div>
        <!--ads-->
        <form id="searchForm" class="bg-zinc-800 p-6 rounded-lg shadow space-y-6 text-sm w-full relative">
        
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
    <input type="text" name="title" placeholder="Search by Title"
        class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500 text-sm md:col-span-4" />
    
    <select name="sort" 
        class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500">
        <option value="">Sort By</option>
        <option value="best_match">Best Match</option>
        <option value="created_at DESC">Latest Upload</option>
        <option value="created_at ASC">Oldest Upload</option>
        <option value="title ASC">Title Ascending</option>
        <option value="title DESC">Title Descending</option>
        <option value="rating DESC">Highest Rating</option>
        <option value="rating ASC">Lowest Rating</option>
        <option value="follows DESC">Most Follows</option>
        <option value="follows ASC">Fewest Follows</option>
        <option value="added DESC">Recently Added</option>
        <option value="added ASC">Oldest Added</option>
        <option value="release_year ASC">Year Ascending</option>
        <option value="release_year DESC">Year Descending</option>
    </select>
</div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <input type="number" name="release_year" placeholder="Publishing Year"
                class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500" />
            <select name="status"
                class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500">
                <option value="">Status</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="canceled">Canceled</option>
                <option value="hiatus">Hiatus</option>
            </select>
            <select name="rating"
                class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500">
                <option value="">Rating</option>
                <option value="safe">Safe</option>
                <option value="nsfw">NSFW</option>
            </select>
            <input type="text" name="author" placeholder="Author"
                class="py-2 px-3 bg-zinc-700 text-white rounded-md w-full focus:outline-none focus:ring-1 focus:ring-red-500 text-sm" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <button type="button" id="toggleGenresBtn"
                class="bg-zinc-700 hover:bg-red-700 text-white py-2 px-4 rounded-md w-full">
                Show Genres
            </button>
            <button type="reset" 
                class="bg-gray-600 hover:bg-gray-700 py-2 px-4 rounded-md text-white w-full">
                Reset
            </button>
            <button type="submit" 
                class="bg-red-600 hover:bg-red-700 py-2 px-4 rounded-md text-white w-full">
                Search
            </button>
        </div>

        <div id="genreList" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 mt-4">
            <?php foreach ($categories as $category): ?>
                <div class="genre-option" data-genre="<?= htmlspecialchars($category) ?>" tabindex="0">
                    <?= ucwords(htmlspecialchars($category)) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </form>
    </div>
<!--ads-->
    <?php echo render_ad('Banner_728x90', 'Banner_300x250'); ?>
    <div id="resultsContainer" class="mt-8"></div>
<!--ads-->
    
</div>

<?php include("footer.php"); ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("searchForm");
    const resultsContainer = document.getElementById("resultsContainer");
    const genreList = document.getElementById("genreList");
    const toggleGenresBtn = document.getElementById("toggleGenresBtn");

    let selectedGenres = new Set();

    function updateHiddenInputs() {
        form.querySelectorAll('input[name="category[]"]').forEach(input => input.remove());
        selectedGenres.forEach(genre => {
            const hiddenInput = document.createElement("input");
            hiddenInput.type = "hidden";
            hiddenInput.name = "category[]";
            hiddenInput.value = genre;
            form.appendChild(hiddenInput);
        });
    }

    genreList.querySelectorAll(".genre-option").forEach(option => {
        option.addEventListener("click", () => {
            const genre = option.dataset.genre;
            if (selectedGenres.has(genre)) {
                selectedGenres.delete(genre);
                option.classList.remove("genre-selected");
                option.style.color = option.style.borderColor;
            } else {
                selectedGenres.add(genre);
                option.classList.add("genre-selected");
                option.style.color = "white";
            }
            updateHiddenInputs();
        });
        option.addEventListener("keydown", (e) => {
            if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                option.click();
            }
        });
    });

    toggleGenresBtn.addEventListener("click", () => {
        const isShown = genreList.style.display === "block";
        genreList.style.display = isShown ? "none" : "block";
        toggleGenresBtn.textContent = isShown ? "Show Genres" : "Hide Genres";
    });

    form.addEventListener("reset", () => {
        setTimeout(() => {
            selectedGenres.clear();
            genreList.querySelectorAll(".genre-option").forEach(opt => {
                opt.classList.remove("genre-selected");
                opt.style.color = opt.style.borderColor;
            });
            updateHiddenInputs();
            fetchResults();
        }, 100);
    });

    function fetchResults(page = 1) {
        const formData = new FormData(form);
        formData.append("page", page);

        fetch("search-results.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(html => {
            resultsContainer.innerHTML = html;
            // Add event listeners to pagination links after content is loaded
            resultsContainer.querySelectorAll(".pagination-link").forEach(link => {
                link.addEventListener("click", function (e) {
                    e.preventDefault();
                    const page = this.dataset.page;
                    fetchResults(page);
                });
            });
        });
    }

    form.addEventListener("submit", (e) => {
        e.preventDefault();
        fetchResults();
    });

    fetchResults();
});
</script>
</body>
</html>