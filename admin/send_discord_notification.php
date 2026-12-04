<?php
require_once __DIR__ . '/../config.php';

// Database connection is already in config.php as $conn, but let's make sure it's valid
if (!isset($conn) || $conn->connect_error) {
    die("Connection failed: " . ($conn->connect_error ?? 'No connection object'));
}

// File to track the last notified manga ID
$lastNotifiedFile = __DIR__ . '/last_notified_id.txt';
$lastId = file_exists($lastNotifiedFile) ? (int)file_get_contents($lastNotifiedFile) : 0;

// Fetch new mangas added after the last notified one
$query = "
    SELECT m.id, m.title, m.description, m.cover_image, m.author, 
           m.category, m.release_date, m.status, m.slug,
           COUNT(c.id) AS chapter_count,
           GROUP_CONCAT(DISTINCT c.chapter_number ORDER BY c.upload_date DESC) AS latest_chapters
    FROM mangas m
    LEFT JOIN chapters c ON m.id = c.manga_id
    WHERE m.id > ?
    GROUP BY m.id
    ORDER BY m.id ASC
";

$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param('i', $lastId);
$stmt->execute();
$result = $stmt->get_result();

// Loop through each new manga and notify
while ($manga = $result->fetch_assoc()) {
    $title = $manga['title'] ?? 'Untitled';
    $description = $manga['description'] ?? 'Exciting new manga release!';
    $coverImage = $manga['cover_image'] ?? 'https://via.placeholder.com/150';
    $author = $manga['author'] ?? 'Unknown';
    $category = $manga['category'] ?? 'General';
    $releaseDate = $manga['release_date'] ?? null;
    $chapterCount = $manga['chapter_count'] ?? 0;

    $releaseFormatted = $releaseDate ? date('M j, Y', strtotime($releaseDate)) : 'Coming Soon';

    // Build payload for Discord webhook
    $payload = [
        'content' => "🎉 **NEWLY ADDED** 🎉",
        'embeds' => [[
            'title' => htmlspecialchars($title),
            'description' => substr(strip_tags($description), 0, 200) . '...',
            'url' => "https://mangalit.org/" . $manga['slug'],
            'color' => hexdec('E74C3C'),
            'thumbnail' => ['url' => $coverImage],
            'fields' => [
                [
                    'name' => '📚 Author',
                    'value' => htmlspecialchars($author),
                    'inline' => true
                ],
                [
                    'name' => '🗂️ Category',
                    'value' => htmlspecialchars($category),
                    'inline' => true
                ],
                [
                    'name' => '📅 Release Date',
                    'value' => $releaseFormatted,
                    'inline' => true
                ],
                [
                    'name' => '📖 Chapters',
                    'value' => $chapterCount . ' available',
                    'inline' => true
                ]
            ],
            'footer' => [
                'text' => 'Mangalit Library',
                'icon_url' => 'https://mangalit.org/logo.png'
            ]
        ]]
    ];

    // Send webhook to Discord
    $ch = curl_init(DISCORD_WEBHOOK);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        // Removed error_log for production
    } elseif ($httpCode !== 204) {
        // Removed error_log for production
    } else {
        // Save last notified ID on success
        file_put_contents($lastNotifiedFile, $manga['id']);
    }

    curl_close($ch);

    // Rate limiting delay (0.5 seconds)
    usleep(500000);
}

// Cleanup
$stmt->close();
$conn->close();
echo "Discord processing complete.";
?>
