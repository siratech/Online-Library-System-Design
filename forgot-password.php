<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'config/config.php';

$auth = new Auth();
$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Check if email exists
        $query = "SELECT id, first_name, last_name, email FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database
            $query = "UPDATE users SET reset_token = :token, reset_token_expires = :expires WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':token', $reset_token);
            $stmt->bindParam(':expires', $token_expires);
            $stmt->bindParam(':id', $user['id']);
            
            if ($stmt->execute()) {
                // Send reset email
                if (sendPasswordResetEmail($user['email'], $user['first_name'], $reset_token)) {
                    $success = 'Password reset instructions have been sent to your email address.';
                } else {
                    $error = 'Failed to send reset email. Please try again later.';
                }
            } else {
                $error = 'An error occurred. Please try again.';
            }
        } else {
            // Don't reveal that email doesn't exist for security
            $success = 'If your email is registered, you will receive password reset instructions.';
        }
    }
}

function sendPasswordResetEmail($email, $name, $token) {
    $subject = "Password Reset Request - Mewar International University Library";
    $reset_link = SITE_URL . "/reset-password.php?token=" . $token;
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Password Reset</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                margin: 0;
                padding: 0;
            }
            .container {
                max-width: 600px;
                margin: 20px auto;
                background: #fff;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #8B0000, #330000);
                color: white;
                padding: 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .content {
                padding: 30px;
            }
            .button {
                display: inline-block;
                padding: 12px 30px;
                background: #8B0000;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
                margin: 20px 0;
            }
            .button:hover {
                background: #660000;
            }
            .footer {
                background: #f5f5f5;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #666;
            }
            .warning {
                background: #fff3cd;
                border: 1px solid #ffeeba;
                color: #856404;
                padding: 10px;
                border-radius: 5px;
                margin: 20px 0;
                font-size: 14px;
            }
            .link {
                word-break: break-all;
                background: #f5f5f5;
                padding: 10px;
                border-radius: 5px;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Mewar International University Library</h1>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <h2>Hello " . htmlspecialchars($name) . ",</h2>
                <p>We received a request to reset your password for your library account. Click the button below to create a new password:</p>
                
                <div style='text-align: center;'>
                    <a href='" . $reset_link . "' class='button'>Reset Password</a>
                </div>
                
                <div class='warning'>
                    <strong>⚠️ Important:</strong> This link will expire in 1 hour. If you didn't request a password reset, please ignore this email or contact the library immediately.
                </div>
                
                <p>If the button doesn't work, copy and paste this link into your browser:</p>
                <div class='link'>" . $reset_link . "</div>
                
                <p>For security reasons, never share this link with anyone. Our staff will never ask for your password.</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Mewar International University. All rights reserved.</p>
                <p>Main Campus, Abuja-Keffi Expressway, Abuja, Nigeria</p>
                <p>📞 +234 800 123 4567 | ✉️ library@mewarinternational.edu.ng</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>' . "\r\n";
    $headers .= 'Reply-To: library@mewarinternational.edu.ng' . "\r\n";
    $headers .= 'X-Mailer: PHP/' . phpversion();
    
    return mail($email, $subject, $message, $headers);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
        .forgot-container {
            min-height: calc(100vh - 300px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        
        .forgot-card {
            background: white;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        
        .forgot-card h2 {
            color: #8B0000;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        .forgot-card .subtitle {
            color: #666;
            margin-bottom: 2rem;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .lock-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #8B0000;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            border-color: #8B0000;
            outline: none;
            box-shadow: 0 0 0 3px rgba(139,0,0,0.1);
        }
        
        .btn-reset {
            width: 100%;
            padding: 1rem;
            background: #8B0000;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
            margin-bottom: 1.5rem;
        }
        
        .btn-reset:hover {
            background: #660000;
        }
        
        .btn-reset:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .back-to-login {
            margin-top: 1.5rem;
        }
        
        .back-to-login a {
            color: #8B0000;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-to-login a:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b8daff;
            color: #004085;
            padding: 1rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            text-align: left;
            font-size: 0.9rem;
        }
        
        .info-box ul {
            margin: 0.5rem 0 0 1.5rem;
        }
        
        .info-box li {
            margin-bottom: 0.3rem;
        }
        
        @media (max-width: 768px) {
            .forgot-card {
                padding: 2rem;
            }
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
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
                <div class="hamburger">☰</div>
            </div>
        </nav>
    </header>

    <main>
        <div class="forgot-container">
            <div class="forgot-card">
                <div class="lock-icon">🔒</div>
                <h2>Forgot Password?</h2>
                <p class="subtitle">Enter your email address and we'll send you instructions to reset your password.</p>
                
                <?php if($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                        <div style="margin-top: 1rem;">
                            <a href="login.php" style="color: #155724; font-weight: bold;">Return to Login</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if(!$success): ?>
                    <form action="forgot-password.php" method="POST" id="forgotForm">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required placeholder="Enter your university email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <button type="submit" class="btn-reset" id="submitBtn">Send Reset Instructions</button>
                    </form>
                    
                    <div class="info-box">
                        <strong>📝 Note:</strong>
                        <ul>
                            <li>Check your spam/junk folder if you don't see the email</li>
                            <li>The reset link will expire in 1 hour</li>
                            <li>For security, we never reveal if an email is registered</li>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <div class="back-to-login">
                    <a href="login.php">← Back to Login</a>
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

    <script>
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
        });
    </script>
</body>
</html>