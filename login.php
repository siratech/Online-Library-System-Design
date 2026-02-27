<?php
require_once 'includes/auth.php';
$auth = new Auth();

// If already logged in, redirect to appropriate page
if ($auth->isLoggedIn()) {
    if ($auth->isLibrarian()) {
        header("Location: book-management.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    error_log("Login POST request received for email: " . $email);
    
    $result = $auth->login($email, $password);
    
    error_log("Login result: " . print_r($result, true));
    
    if($result['success']) {
        error_log("Login successful, redirecting based on role: " . $result['role']);
        
        // Clear any output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        if($result['role'] == 'librarian') {
            header("Location: book-management.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        $error = $result['message'];
        error_log("Login failed: " . $error);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
        .debug-info {
            background: #f0f0f0;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="top-bar">
            <div class="container">
                <div class="university-info">
                    <span class="university-name">Mewar International University</span>
                    <span class="campus">Main Campus</span>
                </div>
                <div class="contact-info">
                    <span>📞 +234 800 123 4567</span>
                    <span>✉️ info@mewarinternational.edu.ng</span>
                </div>
            </div>
        </div>
        <nav class="navbar">
            <div class="container">
                <div class="logo">
                    <a href="index.php">
                        <img src="assets/images/miu-logo.png" alt="Mewar International University Logo" class="university-logo" onerror="this.style.display='none'">
                        <h1>📚 Online Library</h1>
                    </a>
                </div>
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="search.php">Browse Books</a></li>
                    <li><a href="login.php" class="active">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
                <div class="hamburger">☰</div>
            </div>
        </nav>
    </header>

    <main>
        <div class="auth-container">
            <div class="auth-card">
                <h2>Login to Library Portal</h2>
                
                <?php if($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form action="login.php" method="POST" id="loginForm">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required placeholder="Enter your email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                    </div>
                    
                    <button type="submit" class="btn-primary btn-block">Login</button>
                </form>
                
                <p class="auth-link">Don't have an account? <a href="register.php">Register</a></p>
                <p class="auth-link"><a href="forgot-password.php">Forgot Password?</a></p>
                
                <div class="demo-credentials">
                    <p><strong>Demo Access:</strong></p>
                    <p><strong>Librarian:</strong> librarian@library.com / Librarian@123</p>
                    <p><strong>Reader:</strong> (Register to create account)</p>
                </div>
                
                <!-- Debug info - remove in production -->
                <div class="debug-info">
                    <p><strong>Debug Info:</strong></p>
                    <p>Session Status: <?php echo session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive'; ?></p>
                    <p>Session ID: <?php echo session_id() ?: 'None'; ?></p>
                    <p>Current Time: <?php echo date('Y-m-d H:i:s'); ?></p>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <div class="container">
                <div class="footer-grid">
                    <div class="footer-section">
                        <h3>Mewar International University</h3>
                        <p>Excellence in Education, Innovation in Learning</p>
                        <address>
                            <p>📍 Main Campus, Abuja-Keffi Expressway</p>
                            <p>Abuja, Nigeria</p>
                            <p>📞 +234 800 123 4567</p>
                            <p>✉️ library@mewarinternational.edu.ng</p>
                        </address>
                    </div>
                    
                    <div class="footer-section">
                        <h4>Quick Links</h4>
                        <ul>
                            <li><a href="index.php">Home</a></li>
                            <li><a href="search.php">Browse Books</a></li>
                            <li><a href="about.php">About Us</a></li>
                            <li><a href="contact.php">Contact</a></li>
                            <li><a href="faq.php">FAQ</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-section">
                        <h4>Library Hours</h4>
                        <ul class="hours">
                            <li><span>Monday - Friday:</span> 8:00 AM - 10:00 PM</li>
                            <li><span>Saturday:</span> 9:00 AM - 6:00 PM</li>
                            <li><span>Sunday:</span> 12:00 PM - 8:00 PM</li>
                            <li><span>Holidays:</span> 10:00 AM - 4:00 PM</li>
                        </ul>
                    </div>
                    
                    <div class="footer-section">
                        <h4>Connect With Us</h4>
                        <div class="social-links">
                            <a href="#" aria-label="Facebook">📘</a>
                            <a href="#" aria-label="Twitter">🐦</a>
                            <a href="#" aria-label="Instagram">📷</a>
                            <a href="#" aria-label="LinkedIn">🔗</a>
                            <a href="#" aria-label="YouTube">▶️</a>
                        </div>
                        <div class="newsletter">
                            <p>Subscribe to our newsletter</p>
                            <form action="subscribe.php" method="POST" class="newsletter-form">
                                <input type="email" name="email" placeholder="Your email" required>
                                <button type="submit">Subscribe</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="container">
                <div class="footer-bottom-content">
                    <p>&copy; <?php echo date('Y'); ?> Mewar International University. All rights reserved.</p>
                    <p class="powered-by">
                        Powered by <strong>KeynoTech</strong> 
                        <span class="separator">|</span> 
                        <a href="https://www.keynotech.com" target="_blank" rel="noopener noreferrer">www.keynotech.com</a>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>