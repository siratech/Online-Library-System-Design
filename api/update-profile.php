<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];

try {
    $updates = [];
    $params = [':id' => $user_id];
    
    // Update basic info
    if (!empty($_POST['first_name'])) {
        $updates[] = "first_name = :first_name";
        $params[':first_name'] = $_POST['first_name'];
    }
    
    if (!empty($_POST['last_name'])) {
        $updates[] = "last_name = :last_name";
        $params[':last_name'] = $_POST['last_name'];
    }
    
    // Handle profile photo upload
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_photo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = __DIR__ . '/../assets/uploads/profiles/' . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                $updates[] = "profile_photo = :profile_photo";
                $params[':profile_photo'] = 'assets/uploads/profiles/' . $new_filename;
            }
        }
    }
    
    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'No updates provided']);
        exit;
    }
    
    $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = :id";
    $stmt = $conn->prepare($query);
    
    if ($stmt->execute($params)) {
        // Update session data
        if (isset($params[':first_name'])) {
            $_SESSION['user_name'] = $params[':first_name'] . ' ' . $_SESSION['user_name_last'];
        }
        if (isset($params[':profile_photo'])) {
            $_SESSION['user_photo'] = $params[':profile_photo'];
        }
        
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed']);
    }
    
} catch(Exception $e) {
    error_log("Profile update error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>