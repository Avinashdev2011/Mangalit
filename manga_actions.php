<?php
ob_start();
define('SECURE_ACCESS', true);
require_once 'session_config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    ob_end_flush();
    exit;
}

if (!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'error' => 'Missing action parameter']);
    ob_end_flush();
    exit;
}

require_once 'config.php';

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'];
$manga_id = isset($_POST['manga_id']) ? intval($_POST['manga_id']) : 0;

switch ($action) {
    case 'add_favourite':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('INSERT IGNORE INTO favourites (user_id, manga_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        
        $lib_stmt = $conn->prepare('INSERT IGNORE INTO library (user_id, manga_id) VALUES (?, ?)');
        $lib_stmt->bind_param('ii', $user_id, $manga_id);
        $lib_stmt->execute();
        $lib_stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Added to favourites']);
        break;

    case 'remove_favourite':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('DELETE FROM favourites WHERE user_id = ? AND manga_id = ?');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'message' => 'Removed from favourites']);
        break;

    case 'add_bookmark':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('INSERT IGNORE INTO bookmarks (user_id, manga_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        
        $lib_stmt = $conn->prepare('INSERT IGNORE INTO library (user_id, manga_id) VALUES (?, ?)');
        $lib_stmt->bind_param('ii', $user_id, $manga_id);
        $lib_stmt->execute();
        $lib_stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Bookmark added']);
        break;

    case 'remove_bookmark':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('DELETE FROM bookmarks WHERE user_id = ? AND manga_id = ?');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'message' => 'Bookmark removed']);
        break;

    case 'remove_from_library':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('DELETE FROM library WHERE user_id = ? AND manga_id = ?');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'message' => 'Removed from library']);
        break;

    case 'update_reading_status':
        $chapter_id = isset($_POST['chapter_id']) ? (int)$_POST['chapter_id'] : 0;
        if ($chapter_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Missing chapter_id']);
            break;
        }

        $stmt_fetch = $conn->prepare("SELECT manga_id, chapter_number FROM chapters WHERE id = ?");
        $stmt_fetch->bind_param("i", $chapter_id);
        $stmt_fetch->execute();
        $chapter_details = $stmt_fetch->get_result()->fetch_assoc();
        $stmt_fetch->close();

        if (!$chapter_details) {
            echo json_encode(['success' => false, 'error' => 'Chapter not found']);
            break;
        }

        $manga_id = (int)$chapter_details['manga_id'];
        $chapter_number = (float)$chapter_details['chapter_number'];

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO user_chapter_reading (user_id, manga_id, chapter_id, chapter_number, read_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE read_at = NOW()");
            $stmt->bind_param("iiid", $user_id, $manga_id, $chapter_id, $chapter_number);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE user_mangas SET has_reading_progress = TRUE WHERE user_id = ? AND manga_id = ?");
            $stmt->bind_param("ii", $user_id, $manga_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM chapters WHERE manga_id = ?) AS total_chapters, (SELECT COUNT(*) FROM user_chapter_reading WHERE user_id = ? AND manga_id = ?) AS chapters_read");
            $stmt->bind_param("iii", $manga_id, $user_id, $manga_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row['total_chapters'] > 0 && $row['chapters_read'] == $row['total_chapters']) {
                $stmt = $conn->prepare("UPDATE user_mangas SET status = 'completed' WHERE user_id = ? AND manga_id = ?");
                $stmt->bind_param("ii", $user_id, $manga_id);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare("UPDATE user_mangas SET status = 'ongoing' WHERE user_id = ? AND manga_id = ? AND status != 'completed'");
                $stmt->bind_param("ii", $user_id, $manga_id);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Reading status updated']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'remove_history':
        if ($manga_id <= 0) { echo json_encode(['success' => false, 'error' => 'Missing manga_id']); break; }
        $stmt = $conn->prepare('DELETE FROM user_history WHERE user_id = ? AND manga_id = ?');
        $stmt->bind_param('ii', $user_id, $manga_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'message' => 'History removed']);
        break;

    case 'get_chapters':
        if ($manga_id <= 0) { echo json_encode([]); break; }
        $s = isset($_POST['sort']) && in_array($_POST['sort'], ['chapter_number', 'title']) ? $_POST['sort'] : 'chapter_number';
        $o = isset($_POST['order']) && in_array(strtoupper($_POST['order']), ['ASC', 'DESC']) ? strtoupper($_POST['order']) : 'DESC';
        $q = "SELECT c.id AS chapter_id, c.*, (SELECT 1 FROM user_chapter_reading ucr WHERE ucr.user_id = ? AND ucr.chapter_id = c.id LIMIT 1) as is_read FROM chapters c WHERE c.manga_id = ? ORDER BY $s $o";
        $st = $conn->prepare($q);
        $st->bind_param("ii", $user_id, $manga_id);
        $st->execute();
        $res = $st->get_result();
        $chps = [];
        while ($row = $res->fetch_assoc()) $chps[] = $row;
        echo json_encode($chps);
        $st->close();
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
        break;
}

ob_end_flush();
?>
