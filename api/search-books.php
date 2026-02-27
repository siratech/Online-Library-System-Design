<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$conn = $database->getConnection();

$search = $_GET['q'] ?? '';
$search_by = $_GET['by'] ?? 'title';
$genre = $_GET['genre'] ?? '';

if (empty($search)) {
    echo json_encode([]);
    exit;
}

try {
    $query = "SELECT DISTINCT b.*, 
              GROUP_CONCAT(DISTINCT a.name SEPARATOR ', ') as authors
              FROM books b
              LEFT JOIN book_authors ba ON b.id = ba.book_id
              LEFT JOIN authors a ON ba.author_id = a.id";
    
    $params = [];
    
    // Add genre filter if specified
    if (!empty($genre)) {
        $query .= " JOIN book_genres bg ON b.id = bg.book_id";
        $query .= " WHERE bg.genre_id = :genre";
        $params[':genre'] = $genre;
    } else {
        $query .= " WHERE 1=1";
    }
    
    // Add search condition
    switch($search_by) {
        case 'isbn':
            $query .= " AND b.isbn LIKE :search";
            $params[':search'] = "%$search%";
            break;
        case 'publisher':
            $query .= " AND b.publisher LIKE :search";
            $params[':search'] = "%$search%";
            break;
        case 'date':
            $query .= " AND DATE(b.date_added) = :search";
            $params[':search'] = $search;
            break;
        default:
            $query .= " AND (b.title LIKE :search OR MATCH(b.title, b.publisher) AGAINST(:search_fulltext IN NATURAL LANGUAGE MODE))";
            $params[':search'] = "%$search%";
            $params[':search_fulltext'] = $search;
    }
    
    $query .= " GROUP BY b.id";
    
    $stmt = $conn->prepare($query);
    
    foreach($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($books);
    
} catch(Exception $e) {
    error_log("Search error: " . $e->getMessage());
    echo json_encode(['error' => 'Search failed']);
}
?>