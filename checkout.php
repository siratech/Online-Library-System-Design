<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['book_id'])) {
    header('Location: search.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$book_id = $_POST['book_id'];
$user_id = $_SESSION['user_id'];

try {
    // Check if book exists and is available
    $query = "SELECT * FROM books WHERE id = :id AND available_copies > 0 FOR UPDATE";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $book_id);
    $stmt->execute();
    
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$book) {
        $_SESSION['error'] = 'Book is not available for checkout';
        header('Location: search.php');
        exit;
    }
    
    // Check if user already has this book checked out
    $query = "SELECT id FROM checkouts 
              WHERE book_id = :book_id AND user_id = :user_id AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':book_id', $book_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = 'You already have this book checked out';
        header('Location: search.php');
        exit;
    }
    
    // Begin transaction
    $conn->beginTransaction();
    
    // Calculate due date (10 days from now)
    $due_date = date('Y-m-d H:i:s', strtotime('+10 days'));
    
    // Create checkout record
    $query = "INSERT INTO checkouts (book_id, user_id, due_date) 
              VALUES (:book_id, :user_id, :due_date)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':book_id', $book_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':due_date', $due_date);
    $stmt->execute();
    
    // Update book availability
    $query = "UPDATE books SET available_copies = available_copies - 1 
              WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $book_id);
    $stmt->execute();
    
    $conn->commit();
    
    $_SESSION['success'] = 'Book checked out successfully! Due date: ' . date('M d, Y', strtotime($due_date));
    
} catch(Exception $e) {
    $conn->rollBack();
    error_log("Checkout error: " . $e->getMessage());
    $_SESSION['error'] = 'Checkout failed. Please try again.';
}

header('Location: dashboard.php');
exit;
?>