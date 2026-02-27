<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

class Auth {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function register($email, $password, $first_name, $last_name, $role, $profile_photo = null) {
        try {
            // Validate email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }
            
            // Check if email exists
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Validate password strength
            if (strlen($password) < 8) {
                return ['success' => false, 'message' => 'Password must be at least 8 characters'];
            }
            
            if (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                return ['success' => false, 'message' => 'Password must contain at least one uppercase letter and one number'];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Generate verification token
            $verification_token = bin2hex(random_bytes(32));
            
            // Handle profile photo upload
            $profile_photo_path = null;
            if($profile_photo && isset($profile_photo['error']) && $profile_photo['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $profile_photo['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if(in_array($ext, $allowed)) {
                    // Check file size (max 5MB)
                    if ($profile_photo['size'] > 5 * 1024 * 1024) {
                        return ['success' => false, 'message' => 'File size must be less than 5MB'];
                    }
                    
                    $new_filename = uniqid() . '.' . $ext;
                    $upload_dir = __DIR__ . '/../assets/uploads/profiles/';
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $upload_path = $upload_dir . $new_filename;
                    
                    if(move_uploaded_file($profile_photo['tmp_name'], $upload_path)) {
                        $profile_photo_path = 'assets/uploads/profiles/' . $new_filename;
                    }
                }
            }
            
            // Insert user
            $query = "INSERT INTO users (email, password, first_name, last_name, role, profile_photo, verification_token, email_verified) 
                      VALUES (:email, :password, :first_name, :last_name, :role, :profile_photo, :verification_token, :email_verified)";
            
            $email_verified = ($role === 'librarian') ? 1 : 0; // Auto-verify librarians
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':profile_photo', $profile_photo_path);
            $stmt->bindParam(':verification_token', $verification_token);
            $stmt->bindParam(':email_verified', $email_verified);
            
            if($stmt->execute()) {
                if ($email_verified == 0) {
                    // Send verification email for readers
                    $this->sendVerificationEmail($email, $verification_token);
                }
                return ['success' => true, 'message' => 'Registration successful. ' . ($email_verified ? 'You can now login.' : 'Please verify your email.')];
            }
            
            return ['success' => false, 'message' => 'Registration failed'];
            
        } catch(Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during registration'];
        }
    }
    
    public function login($email, $password) {
        try {
            // Validate input
            if (empty($email) || empty($password)) {
                return ['success' => false, 'message' => 'Email and password are required'];
            }
            
            // Get user from database
            $query = "SELECT * FROM users WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            error_log("Login attempt for email: " . $email);
            error_log("Rows found: " . $stmt->rowCount());
            
            if($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                error_log("User found: " . print_r($user, true));
                
                // Check if email is verified (except for librarians)
                if ($user['role'] !== 'librarian' && !$user['email_verified']) {
                    return ['success' => false, 'message' => 'Please verify your email before logging in'];
                }
                
                // Verify password
                if(password_verify($password, $user['password'])) {
                    error_log("Password verified successfully");
                    
                    // Check if password needs rehash
                    if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
                        $new_hash = password_hash($password, PASSWORD_BCRYPT);
                        $update = "UPDATE users SET password = :password WHERE id = :id";
                        $stmt = $this->conn->prepare($update);
                        $stmt->bindParam(':password', $new_hash);
                        $stmt->bindParam(':id', $user['id']);
                        $stmt->execute();
                    }
                    
                    // Update last login
                    $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
                    $stmt = $this->conn->prepare($update);
                    $stmt->bindParam(':id', $user['id']);
                    $stmt->execute();
                    
                    // Clear any existing session
                    $_SESSION = array();
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_first_name'] = $user['first_name'];
                    $_SESSION['user_last_name'] = $user['last_name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_photo'] = $user['profile_photo'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    error_log("Session data set: " . print_r($_SESSION, true));
                    
                    return [
                        'success' => true, 
                        'role' => $user['role'],
                        'message' => 'Login successful'
                    ];
                } else {
                    error_log("Password verification failed");
                }
            } else {
                error_log("No user found with email: " . $email);
            }
            
            // Use a generic message for security
            return ['success' => false, 'message' => 'Invalid email or password'];
            
        } catch(Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
    
    public function logout() {
        // Clear all session variables
        $_SESSION = array();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
        
        return true;
    }
    
    public function isLoggedIn() {
        $logged_in = isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
        error_log("isLoggedIn check: " . ($logged_in ? 'true' : 'false'));
        error_log("Session data: " . print_r($_SESSION, true));
        return $logged_in;
    }
    
    public function isLibrarian() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'librarian';
    }
    
    private function sendVerificationEmail($email, $token) {
        $subject = "Verify Your Email - Mewar International University Library";
        $verification_link = SITE_URL . "/verify.php?token=" . $token;
        
        $message = "
        <html>
        <head>
            <title>Email Verification</title>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #8B0000; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .button { display: inline-block; padding: 10px 20px; background: #8B0000; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Mewar International University Library</h2>
                </div>
                <div class='content'>
                    <h3>Welcome to the Library!</h3>
                    <p>Thank you for registering. Please click the button below to verify your email address:</p>
                    <p style='text-align: center;'>
                        <a href='" . $verification_link . "' class='button'>Verify Email</a>
                    </p>
                    <p>Or copy and paste this link: " . $verification_link . "</p>
                    <p>If you didn't create an account, please ignore this email.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>' . "\r\n";
        
        return mail($email, $subject, $message, $headers);
    }
    
    public function requireLogin() {
        if(!$this->isLoggedIn()) {
            error_log("Require login failed - redirecting to login.php");
            header("Location: login.php");
            exit();
        }
    }
    
    public function requireLibrarian() {
        $this->requireLogin();
        if(!$this->isLibrarian()) {
            header("Location: dashboard.php");
            exit();
        }
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'email' => $_SESSION['user_email'],
                'name' => $_SESSION['user_name'],
                'first_name' => $_SESSION['user_first_name'],
                'last_name' => $_SESSION['user_last_name'],
                'role' => $_SESSION['user_role'],
                'photo' => $_SESSION['user_photo'] ?? null
            ];
        }
        return null;
    }
}
?>