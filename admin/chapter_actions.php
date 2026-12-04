<?php
ob_start();
session_start();
require_once '../config.php';

// Check if user is logged in as admin
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

if ($action === 'get_chapters') {
    $manga_id = $_GET['manga_id'] ?? 0;
    $stmt = $conn->prepare("SELECT id, chapter_number, chapter_name, upload_date FROM chapters WHERE manga_id = ? ORDER BY chapter_number DESC");
    $stmt->bind_param("i", $manga_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $chapters = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($chapters);
    exit;
}

if ($action === 'get_chapter_images') {
    $chapter_id = $_GET['chapter_id'] ?? 0;
    $stmt = $conn->prepare("SELECT id, image_url, page_number FROM chapter_images WHERE chapter_id = ? ORDER BY page_number ASC");
    $stmt->bind_param("i", $chapter_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $images = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($images);
    exit;
}

if ($action === 'delete_chapter') {
    $id = $_POST['id'] ?? 0;
    if ($id) {
        // Delete images from chapter_images first if needed
        $conn->query("DELETE FROM chapter_images WHERE chapter_id = $id");
        $stmt = $conn->prepare("DELETE FROM chapters WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
        $stmt->close();
    }
    exit;
}

if ($action === 'save_chapter') {
    $id = $_POST['id'] ?? 0;
    $manga_id = $_POST['manga_id'] ?? 0;
    $chapter_number = $_POST['chapter_number'] ?? '';
    $chapter_name = $_POST['chapter_name'] ?? '';
    $volume_id = $_POST['volume_id'] ?? null;

    if ($id) {
        $stmt = $conn->prepare("UPDATE chapters SET chapter_number = ?, chapter_name = ?, volume_id = ? WHERE id = ?");
        $stmt->bind_param("ssii", $chapter_number, $chapter_name, $volume_id, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO chapters (manga_id, chapter_number, chapter_name, volume_id, upload_date) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("issi", $manga_id, $chapter_number, $chapter_name, $volume_id);
    }

    if ($stmt->execute()) {
        $chapter_id = $id ? $id : $stmt->insert_id;
        
        // Handle image insertions exactly as ordered in the array
        if (isset($_POST['image_urls']) && is_array($_POST['image_urls'])) {
            // Drop existing images for a clean rebuild of the sequence order
            $del = $conn->prepare("DELETE FROM chapter_images WHERE chapter_id = ?");
            $del->bind_param("i", $chapter_id);
            $del->execute();
            $del->close();

            $insert_img = $conn->prepare("INSERT INTO chapter_images (chapter_id, image_url, page_number) VALUES (?, ?, ?)");
            $page_num = 1;
            foreach ($_POST['image_urls'] as $url) {
                $url = trim($url);
                if (!empty($url)) {
                    $insert_img->bind_param("isi", $chapter_id, $url, $page_num);
                    $insert_img->execute();
                    $page_num++;
                }
            }
            $insert_img->close();
        }
        header("Location: index.php?section=chapters&manga_id=$manga_id&success=1");
    } else {
        die("Error: " . $stmt->error);
    }
    $stmt->close();
    exit;
}
?>
