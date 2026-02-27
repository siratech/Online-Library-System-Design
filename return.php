<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['checkout_id'])) {
    header('Location: dashboard.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$checkout_id = $_POST['checkout_id'];
$user_id = $_SESSION['user_id'];

try {
    // Verify the checkout belongs to this user
    $query = "SELECT * FROM checkouts 
              WHERE id = :id AND user_id = :user_id AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $checkout_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $checkout = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$checkout) {
        $_SESSION['error'] = 'Invalid checkout record';
        header('Location: dashboard.php');
        exit;
    }
    
    // Begin transaction
    $conn->beginTransaction();
    
    // Update checkout record
    $query = "UPDATE checkouts 
              SET status = 'returned', returned_date = NOW() 
              WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $checkout_id);
    $stmt->execute();
    
    // Update book availability
    $query = "UPDATE books SET available_copies = available_copies + 1 
              WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $checkout['book_id']);
    $stmt->execute();
    
    $conn->commit();
    
    $_SESSION['success'] = 'Book returned successfully!';
    
} catch(Exception $e) {
    $conn->rollBack();
    error_log("Return error: " . $e->getMessage());
    $_SESSION['error'] = 'Return failed. Please try again.';
}

header('Location: dashboard.php');
exit;
?>