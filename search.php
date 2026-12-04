<?php
include("config.php");
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (isset($_GET['q'])) {
    $query = trim($_GET['q']);
    $search = '%' . strtolower($query) . '%';

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 50;
    $offset = ($page - 1) * $limit;

    $results = [];

    $sql = "
        SELECT 
            m.id, 
            m.slug,
            m.title, 
            m.cover_image, 
            m.status, 
            m.author, 
            m.rating, 
            m.category,
            (
                SELECT COUNT(*) 
                FROM chapters c 
                WHERE c.manga_id = m.id
            ) AS chapter_count
        FROM mangas m
        WHERE LOWER(m.title) LIKE ? 
           OR LOWER(m.author) LIKE ? 
           OR LOWER(m.category) LIKE ?
        ORDER BY m.title ASC
        LIMIT ? OFFSET ?
    ";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sssii", $search, $search, $search, $limit, $offset);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = [
                    "id" => $row['id'],
                    "slug" => $row['slug'],
                    "title" => $row['title'],
                    "cover_image" => $row['cover_image'] ?: 'placeholder.jpg',
                    "status" => $row['status'] ?: 'Unknown',
                    "author" => $row['author'] ?: 'Unknown',
                    "rating" => $row['rating'] ?: 'N/A',
                    "categories" => $row['category'] ?: '',
                    "chapter_count" => (int)$row['chapter_count'],
                    "type" => "manga"
                ];
            }
            echo json_encode($results);
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Query execution failed: " . $stmt->error]);
        }

        $stmt->close();
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Query preparation failed: " . $conn->error]);
    }
} else {
    echo json_encode([]);
}
?>