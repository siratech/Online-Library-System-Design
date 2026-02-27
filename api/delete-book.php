<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLibrarian()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$book_id = isset($input['id']) ? intval($input['id']) : 0;

if (!$book_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid book ID']);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Check if book is currently checked out
    $query = "SELECT COUNT(*) as count FROM checkouts 
              WHERE book_id = :book_id AND status IN ('active', 'overdue')";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':book_id', $book_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete book that is currently checked out']);
        exit;
    }
    
    // Get cover image path before deleting
    $query = "SELECT cover_image FROM books WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $book_id);
    $stmt->execute();
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete book relationships first
    $queries = [
        "DELETE FROM book_authors WHERE book_id = :book_id",
        "DELETE FROM book_genres WHERE book_id = :book_id",
        "DELETE FROM checkouts WHERE book_id = :book_id",
        "DELETE FROM books WHERE id = :book_id"
    ];
    
    foreach ($queries as $sql) {
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':book_id', $book_id);
        $stmt->execute();
    }
    
    // Delete cover image if exists
    if ($book && $book['cover_image']) {
        $image_path = __DIR__ . '/../' . $book['cover_image'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Book deleted successfully']);
    
} catch (Exception $e) {
    $conn->rollBack();
    error_log("Delete book error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error deleting book: ' . $e->getMessage()]);
}
?>