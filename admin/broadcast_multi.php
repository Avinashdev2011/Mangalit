<?php
require_once __DIR__ . '/../config.php';

// Check if requested via AJAX
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Database connection
if (!isset($conn) || $conn->connect_error) {
    $error = "Connection failed: " . ($conn->connect_error ?? 'No connection object');
    if ($is_ajax) { echo json_encode(['success' => false, 'error' => $error]); exit; }
    die($error);
}

// File to track the last notified manga ID
$lastNotifiedFile = __DIR__ . '/last_notified_multi.txt';
$lastId = file_exists($lastNotifiedFile) ? (int)file_get_contents($lastNotifiedFile) : 0;

// Fetch new mangas
$query = "
    SELECT id, title, description, cover_image, slug, author, category, created_at 
    FROM mangas 
    WHERE id > ?
    ORDER BY id ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $lastId);
$stmt->execute();
$result = $stmt->get_result();

$success_count = 0;
$platforms_sent = [];
$now_formatted = date('Y-m-d H:i:s');

while ($manga = $result->fetch_assoc()) {
    $manga_id = $manga['id'];
    $title = $manga['title'];
    $desc = substr(strip_tags($manga['description']), 0, 150) . '...';
    $cover = strpos($manga['cover_image'], 'http') === 0 ? $manga['cover_image'] : "https://mangalit.org/images/" . $manga['cover_image'];
    $share_url = "https://mangalit.org/share.php?slug=" . $manga['slug'];
    $post_date = date('M j, Y', strtotime($manga['created_at'] ?? 'now'));

    // 1. Discord Broadcast
    if (defined('DISCORD_WEBHOOK') && !empty(DISCORD_WEBHOOK)) {
        $payload = [
            'embeds' => [[
                'title' => "🆕 NEW MANGA: $title",
                'description' => $desc,
                'url' => $share_url,
                'color' => hexdec('3498DB'),
                'image' => ['url' => $cover],
                'fields' => [
                    ['name' => '📅 Post Date', 'value' => $post_date, 'inline' => true],
                    ['name' => '✍️ Author', 'value' => $manga['author'], 'inline' => true]
                ],
                'footer' => ['text' => 'Read now on Mangalit • ' . $now_formatted]
            ]]
        ];
        send_curl(DISCORD_WEBHOOK, json_encode($payload), ['Content-Type: application/json']);
        $platforms_sent['Discord'] = true;
    }

    // 2. Telegram Broadcast
    if (defined('TELEGRAM_BOT_TOKEN') && !empty(TELEGRAM_BOT_TOKEN) && !empty(TELEGRAM_CHAT_ID)) {
        $text = "📚 *NEW MANGA ADDED*\n\n";
        $text .= "*$title*\n";
        $text .= "_$desc_\n\n";
        $text .= "📅 *Post Date:* $post_date\n";
        $text .= "🔗 [Read Here]($share_url)";
        
        $tg_url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOKEN . "/sendPhoto";
        $tg_payload = [
            'chat_id' => TELEGRAM_CHAT_ID,
            'photo' => $cover,
            'caption' => $text,
            'parse_mode' => 'Markdown'
        ];
        send_curl($tg_url, $tg_payload);
        $platforms_sent['Telegram'] = true;
    }

    // Update last ID
    file_put_contents($lastNotifiedFile, $manga_id);
    $success_count++;
    
    // Safety delay
    usleep(500000);
}

if ($is_ajax) {
    echo json_encode([
        'success' => true, 
        'count' => $success_count, 
        'platforms' => array_keys($platforms_sent)
    ]);
    exit;
}

function send_curl($url, $data, $headers = []) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, (is_array($data) ? http_build_query($data) : $data));
    if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Broadcast Protocol Executed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#0a0a0a] text-white flex items-center justify-center min-h-screen font-sans">
    <div class="max-w-md w-full p-10 bg-zinc-900 border border-white/5 rounded-[3rem] text-center shadow-2xl">
        <div class="w-20 h-20 bg-green-500/20 rounded-3xl flex items-center justify-center mx-auto mb-8 border border-green-500/30">
            <i class="fas fa-satellite-dish text-green-500 text-3xl animate-pulse"></i>
        </div>
        <h1 class="text-2xl font-black uppercase tracking-tighter italic mb-4">Transmission Sequence Complete</h1>
        <p class="text-zinc-500 text-sm mb-8">Successfully broadcasted <span class="text-white font-bold"><?php echo $success_count; ?></span> update(s) across active nodes.</p>
        
        <div class="space-y-4 mb-10">
            <?php foreach($platforms_sent as $plat => $status): ?>
            <div class="flex items-center justify-between px-6 py-4 bg-white/[0.02] border border-white/5 rounded-2xl">
                <span class="text-[10px] font-black uppercase tracking-widest"><?php echo $plat; ?></span>
                <span class="text-[10px] font-bold text-green-500 uppercase">Synchronized</span>
            </div>
            <?php endforeach; ?>
            <?php if(empty($platforms_sent)): ?>
                <p class="text-[10px] text-red-500 font-bold uppercase">No nodes active. Check config.php</p>
            <?php endif; ?>
        </div>

        <button onclick="window.close()" class="w-full py-5 bg-white text-black font-black uppercase tracking-[0.4em] text-[10px] rounded-2xl hover:bg-zinc-200 transition-all shadow-xl">
            Close Terminal
        </button>
    </div>
</body>
</html>
