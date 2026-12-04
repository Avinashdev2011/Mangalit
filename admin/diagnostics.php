<?php
ob_start();
session_start();
require_once '../config.php';

// Check if user is logged in as admin
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

if ($action === 'scan_corrupted') {
    $corrupted = [];
    
    // Helper function to check if an image path/URL is broken
    function is_image_broken($path) {
        if (empty($path)) return true;
        
        // External URLs
        if (strpos($path, 'http') === 0 || strpos($path, '//') === 0) {
            $ch = curl_init($path);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            // If it's 404/500/failed, it's broken
            return ($code == 0 || $code >= 400);
        }
        
        // Local files
        $clean_path = ltrim($path, '/');
        if (file_exists('../' . $clean_path)) return false;
        if (strpos($clean_path, 'images/') !== 0 && file_exists('../images/' . $clean_path)) return false;
        
        return true;
    }
    
    // Check Manga Covers & Backgrounds
    $res = $conn->query("SELECT id, title, cover_image, background_image FROM mangas");
    while ($m = $res->fetch_assoc()) {
        if (!empty($m['cover_image']) && is_image_broken($m['cover_image'])) {
            $corrupted[] = ['type' => 'manga_cover', 'id' => $m['id'], 'title' => $m['title'], 'path' => $m['cover_image']];
        }
        if (!empty($m['background_image']) && is_image_broken($m['background_image'])) {
            $corrupted[] = ['type' => 'manga_bg', 'id' => $m['id'], 'title' => $m['title'], 'path' => $m['background_image']];
        }
    }

    // Check Chapter Images (Limit scan to avoid timeout?)
    // For now, let's scan all but maybe just the paths 
    $res = $conn->query("SELECT ci.id, ci.image_url, m.title, c.chapter_number 
                         FROM chapter_images ci 
                         JOIN chapters c ON ci.chapter_id = c.id 
                         JOIN mangas m ON c.manga_id = m.id 
                         LIMIT 400"); // Limit for safety over cURL
    while ($ci = $res->fetch_assoc()) {
        if (!empty($ci['image_url']) && is_image_broken($ci['image_url'])) {
            $corrupted[] = [
                'type' => 'chapter_page', 
                'id' => $ci['id'], 
                'title' => $ci['title'] . ' (Ch ' . $ci['chapter_number'] . ')', 
                'path' => $ci['image_url']
            ];
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $corrupted]);
    exit;
}

if ($action === 'promote_user') {
    $id = $_POST['id'] ?? 0;
    if ($id) {
        $stmt = $conn->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) echo json_encode(['success' => true]);
        else echo json_encode(['success' => false]);
    }
    exit;
}

if ($action === 'toggle_maintenance') {
    $m_file = '../maintenance.php';
    $m_file_off = '../maintenance_off.php';
    $active = false;
    
    if (file_exists($m_file)) {
        // Turn OFF
        rename($m_file, $m_file_off);
        $active = false;
    } else if (file_exists($m_file_off)) {
        // Turn ON
        rename($m_file_off, $m_file);
        $active = true;
    } else {
        // Just in case it got deleted
        file_put_contents($m_file, '<?php header("HTTP/1.1 503 Service Temporarily Unavailable"); ?>Site is under maintenance.');
        $active = true;
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'active' => $active]);
    exit;
}

if ($action === 'save_user') {
    $id = $_POST['id'] ?? 0;
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $is_admin = isset($_POST['is_admin']) ? (int)$_POST['is_admin'] : 0;
    
    if ($id && $username && $email) {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, is_admin = ? WHERE id = ?");
        $stmt->bind_param("ssii", $username, $email, $is_admin, $id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: index.php?section=users&success=1");
    exit;
}
?>
