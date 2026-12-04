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

if ($action === 'delete_manga') {
    $id = $_POST['id'] ?? 0;
    if ($id) {
        // Optional: Delete images from server
        $stmt = $conn->prepare("DELETE FROM mangas WHERE id = ?");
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

if ($action === 'delete_manga_data') {
    $id = $_POST['id'] ?? 0;
    if ($id) {
        // Delete chapter images first to avoid foreign key or orphan issues
        $conn->query("DELETE FROM chapter_images WHERE chapter_id IN (SELECT id FROM chapters WHERE manga_id = $id)");
        
        $stmt = $conn->prepare("DELETE FROM bookmarks WHERE manga_id = ?");
        $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM reading_history WHERE manga_id = ?");
        $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM chapters WHERE manga_id = ?");
        $stmt->bind_param("i", $id); $stmt->execute(); $stmt->close();
        
        echo json_encode(['success' => true]);
    }
    exit;
}

if ($action === 'save_manga') {
    $id = $_POST['id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $author = $_POST['author'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? 'ongoing';
    $rating = $_POST['rating'] ?? 0;
    $category = $_POST['category'] ?? ''; // Expecting comma separated or similar

    // Handle Image Uploads (Cover)
    $cover_image = !empty($_POST['cover_image_url']) ? $_POST['cover_image_url'] : ($_POST['existing_cover'] ?? '');
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === 0) {
        $upload_dir = '../images/';
        $ext = pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION);
        $new_name = uniqid('cover_') . '.' . $ext;
        if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_dir . $new_name)) {
            $cover_image = 'images/' . $new_name;
        }
    }

    // Handle Background Uploads
    $bg_image = !empty($_POST['bg_image_url']) ? $_POST['bg_image_url'] : ($_POST['existing_bg'] ?? '');
    if (isset($_FILES['background']) && $_FILES['background']['error'] === 0) {
        $upload_dir = '../images/';
        $ext = pathinfo($_FILES['background']['name'], PATHINFO_EXTENSION);
        $new_name = uniqid('bg_') . '.' . $ext;
        if (move_uploaded_file($_FILES['background']['tmp_name'], $upload_dir . $new_name)) {
            $bg_image = 'images/' . $new_name;
        }
    }

    if ($id) {
        // Update
        $stmt = $conn->prepare("UPDATE mangas SET title = ?, slug = ?, author = ?, description = ?, status = ?, rating = ?, category = ?, cover_image = ?, background_image = ? WHERE id = ?");
        $stmt->bind_param("sssssdsssi", $title, $slug, $author, $description, $status, $rating, $category, $cover_image, $bg_image, $id);
    } else {
        // Create
        $stmt = $conn->prepare("INSERT INTO mangas (title, slug, author, description, status, rating, category, cover_image, background_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssdsss", $title, $slug, $author, $description, $status, $rating, $category, $cover_image, $bg_image);
    }

    if ($stmt->execute()) {
        header("Location: index.php?section=manga&success=1");
    } else {
        die("Error: " . $stmt->error);
    }
    $stmt->close();
    exit;
}
?>
