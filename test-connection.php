<?php
require_once 'config/database.php';
require_once 'config/config.php';

echo "<h2>Database Connection Test</h2>";

// Test database connection
$database = new Database();
$conn = $database->getConnection();

if($conn) {
    echo "<p style='color:green'>✓ Database connected successfully</p>";
    
    // Check if users table exists
    $query = "SHOW TABLES LIKE 'users'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        echo "<p style='color:green'>✓ Users table exists</p>";
        
        // Check for librarian user
        $query = "SELECT * FROM users WHERE email = 'librarian@library.com'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p style='color:green'>✓ Librarian user found</p>";
            echo "<p>User details:</p>";
            echo "<ul>";
            echo "<li>ID: " . $user['id'] . "</li>";
            echo "<li>Email: " . $user['email'] . "</li>";
            echo "<li>Name: " . $user['first_name'] . " " . $user['last_name'] . "</li>";
            echo "<li>Role: " . $user['role'] . "</li>";
            echo "<li>Email Verified: " . ($user['email_verified'] ? 'Yes' : 'No') . "</li>";
            echo "</ul>";
            
            // Test password
            $test_password = 'Librarian@123';
            if(password_verify($test_password, $user['password'])) {
                echo "<p style='color:green'>✓ Password hash is correct for 'Librarian@123'</p>";
            } else {
                echo "<p style='color:red'>✗ Password hash is incorrect</p>";
                echo "<p>Current hash: " . $user['password'] . "</p>";
                echo "<p>Expected hash for 'Librarian@123' would be: " . password_hash('Librarian@123', PASSWORD_DEFAULT) . "</p>";
            }
        } else {
            echo "<p style='color:red'>✗ Librarian user not found. Creating default librarian...</p>";
            
            // Create default librarian
            $password = password_hash('Librarian@123', PASSWORD_BCRYPT);
            $query = "INSERT INTO users (email, password, first_name, last_name, role, email_verified) 
                      VALUES ('librarian@library.com', :password, 'Admin', 'Librarian', 'librarian', 1)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':password', $password);
            
            if($stmt->execute()) {
                echo "<p style='color:green'>✓ Default librarian created successfully</p>";
                echo "<p>Email: librarian@library.com</p>";
                echo "<p>Password: Librarian@123</p>";
            } else {
                echo "<p style='color:red'>✗ Failed to create librarian</p>";
            }
        }
    } else {
        echo "<p style='color:red'>✗ Users table does not exist. Please run the database.sql file</p>";
    }
} else {
    echo "<p style='color:red'>✗ Database connection failed</p>";
}

echo "<h2>Session Test</h2>";
session_start();
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session save path: " . session_save_path() . "</p>";

if(is_writable(session_save_path())) {
    echo "<p style='color:green'>✓ Session directory is writable</p>";
} else {
    echo "<p style='color:red'>✗ Session directory is not writable</p>";
}

echo "<h2>PHP Configuration</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Session auto start: " . (ini_get('session.auto_start') ? 'On' : 'Off') . "</p>";
echo "<p>Session cookie secure: " . (ini_get('session.cookie_secure') ? 'On' : 'Off') . "</p>";
echo "<p>Session cookie httponly: " . (ini_get('session.cookie_httponly') ? 'On' : 'Off') . "</p>";
?>