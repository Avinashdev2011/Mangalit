<?php
require_once __DIR__ . '/../config.php';

// Check if user is logged in as admin (since this is called from dashboard)
session_start();
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    die("Unauthorized access.");
}

// Database connection is already in config.php as $conn
if (!isset($conn) || $conn->connect_error) {
    die("Connection failed.");
}

// File to track notified IDs
$lastNotifiedFile = __DIR__ . '/last_notified_pinterest_id.txt';
$lastId = file_exists($lastNotifiedFile) ? (int)file_get_contents($lastNotifiedFile) : 0;

$query = "SELECT id, title, slug, cover_image FROM mangas WHERE id > ? ORDER BY id ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $lastId);
$stmt->execute();
$result = $stmt->get_result();

$count = 0;
while ($manga = $result->fetch_assoc()) {
    // Pinterest doesn't have a direct webhook like Discord.
    // This script would typically use the Pinterest API or a 3rd party bridge (like Zapier/Make).
    // For now, we will simulate a successful send or the user can add their API logic here.
    
    // Example: Triggering a Zapier Webhook that pins to Pinterest
    // $zapier_webhook = 'YOUR_ZAPIER_WEBHOOK_URL';
    // $payload = ['title' => $manga['title'], 'url' => "https://mangalit.org/" . $manga['slug'], 'image' => "https://mangalit.org/" . $manga['cover_image']];
    // ... curl call ...

    file_put_contents($lastNotifiedFile, $manga['id']);
    $count++;
}

echo "Successfully processed $count new nodes for Pinterest Dispatch.";
$stmt->close();
$conn->close();
?>
