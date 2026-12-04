<?php
ob_start();
session_start();
require_once '../config.php';

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
header('Content-Type: application/json');

if ($action === 'get_activity') {
    $id = intval($_GET['id'] ?? 0);
    $data = ['reading' => [], 'bookmarks' => []];
    
    $hist = $conn->query("SELECT r.*, m.title, c.chapter_number FROM reading_history r LEFT JOIN mangas m ON r.manga_id = m.id LEFT JOIN chapters c ON r.chapter_id = c.id WHERE r.user_id = $id ORDER BY r.last_read DESC LIMIT 10");
    while($row = $hist->fetch_assoc()) $data['reading'][] = $row;
    
    $bms = $conn->query("SELECT b.*, m.title FROM bookmarks b LEFT JOIN mangas m ON b.manga_id = m.id WHERE b.user_id = $id ORDER BY b.created_at DESC LIMIT 10");
    while($row = $bms->fetch_assoc()) $data['bookmarks'][] = $row;
    
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

if ($action === 'save_user') {
    $id = intval($_POST['id'] ?? 0);
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    
    if ($id && $username) {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $username, $email, $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
    }
    exit;
}

if ($action === 'delete_user') {
    $id = intval($_POST['id'] ?? 0);
    if ($id === intval($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Cannot delete yourself']);
        exit;
    }
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        $conn->query("DELETE FROM reading_history WHERE user_id = $id");
        $conn->query("DELETE FROM bookmarks WHERE user_id = $id");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}
?>
