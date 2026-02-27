<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'config/config.php';

$auth = new Auth();
$database = new Database();
$conn = $database->getConnection();

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$valid_token = false;
$user_id = null;

// Verify token
if (!empty($token)) {
    $query = "SELECT id, email, first_name FROM users 
              WHERE reset_token = :token 
              AND reset_token_expires > NOW() 
              AND reset_token IS NOT NULL";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_id = $user['id'];
        $valid_token = true;
    } else {
        $error = 'Invalid or expired reset token. Please request a new password reset.';
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate password
    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Hash new password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        // Update password and clear reset token
        $query = "UPDATE users SET password = :password, reset_token = NULL, reset_token_expires = NULL WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            // Send confirmation email
            sendPasswordChangedEmail($user['email'], $user['first_name']);
            $success = 'Your password has been successfully reset. You can now login with your new password.';
        } else {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}

function sendPasswordChangedEmail($email, $name) {
    $subject = "Password Changed Successfully - Mewar International University Library";
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Password Changed</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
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
            .content {
                padding: 30px;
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
                padding: 15px;
                border-radius: 5px;
                margin: 20px 0;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Mewar International University Library</h1>
            </div>
            <div class='content'>
                <h2>Hello " . htmlspecialchars($name) . ",</h2>
                <p>Your password has been successfully changed.</p>
                
                <div class='warning'>
                    <strong>⚠️ Security Notice:</strong> If you did not make this change, please contact the library immediately.
                </div>
                
                <p>You can now login with your new password:</p>
                <p><a href='" . SITE_URL . "/login.php' style='color: #8B0000;'>Click here to login</a></p>
                
                <p>For any assistance, please contact the library support.</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Mewar International University</p>
                <p>📞 +234 800 123 4567 | ✉️ library@mewarinternational.edu.ng</p>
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
        .reset-container {
            min-height: calc(100vh - 300px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        
        .reset-card {
            background: white;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
        }
        
        .reset-card h2 {
            color: #8B0000;
            margin-bottom: 0.5rem;
            font-size: 2rem;
            text-align: center;
        }
        
        .reset-card .subtitle {
            color: #666;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .key-icon {
            font-size: 4rem;
            text-align: center;
            margin-bottom: 1rem;
            color: #8B0000;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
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
            margin-top: 1rem;
        }
        
        .btn-reset:hover {
            background: #660000;
        }
        
        .btn-reset:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .password-requirements {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .password-requirements p {
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #495057;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 1.5rem;
            color: #6c757d;
        }
        
        .password-requirements li {
            margin-bottom: 0.25rem;
        }
        
        .password-requirements li.valid {
            color: #28a745;
        }
        
        .password-requirements li.invalid {
            color: #dc3545;
        }
        
        .strength-meter {
            margin-top: 0.5rem;
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .strength-meter-fill {
            height: 100%;
            width: 0;
            transition: width 0.3s, background 0.3s;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-to-login a {
            color: #8B0000;
            text-decoration: none;
        }
        
        .back-to-login a:hover {
            text-decoration: underline;
        }
        
        .invalid-token {
            text-align: center;
            padding: 2rem;
        }
        
        .invalid-token .error-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #dc3545;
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
        <div class="reset-container">
            <div class="reset-card">
                <?php if (!$valid_token && !$success): ?>
                    <div class="invalid-token">
                        <div class="error-icon">❌</div>
                        <h2>Invalid or Expired Link</h2>
                        <p class="subtitle"><?php echo htmlspecialchars($error ?: 'The password reset link is invalid or has expired.'); ?></p>
                        <div style="margin: 2rem 0;">
                            <a href="forgot-password.php" class="btn-reset" style="display: inline-block; width: auto; padding: 0.75rem 2rem; text-decoration: none;">Request New Link</a>
                        </div>
                        <div class="back-to-login">
                            <a href="login.php">← Back to Login</a>
                        </div>
                    </div>
                <?php elseif ($success): ?>
                    <div class="key-icon">✅</div>
                    <h2>Password Reset Successful!</h2>
                    <div class="alert alert-success" style="margin: 2rem 0;">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                    <div style="text-align: center;">
                        <a href="login.php" class="btn-reset" style="display: inline-block; width: auto; padding: 0.75rem 2rem; text-decoration: none;">Go to Login</a>
                    </div>
                <?php else: ?>
                    <div class="key-icon">🔑</div>
                    <h2>Create New Password</h2>
                    <p class="subtitle">Please enter your new password below.</p>
                    
                    <?php if($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form action="reset-password.php?token=<?php echo urlencode($token); ?>" method="POST" id="resetForm">
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <input type="password" id="password" name="password" required placeholder="Enter new password">
                            <div class="strength-meter">
                                <div class="strength-meter-fill" id="strengthFill"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password">
                        </div>
                        
                        <div class="password-requirements" id="requirements">
                            <p>Password Requirements:</p>
                            <ul>
                                <li id="req-length">At least 8 characters</li>
                                <li id="req-uppercase">At least one uppercase letter</li>
                                <li id="req-lowercase">At least one lowercase letter</li>
                                <li id="req-number">At least one number</li>
                                <li id="req-match">Passwords match</li>
                            </ul>
                        </div>
                        
                        <button type="submit" class="btn-reset" id="submitBtn">Reset Password</button>
                    </form>
                    
                    <div class="back-to-login">
                        <a href="login.php">← Back to Login</a>
                    </div>
                <?php endif; ?>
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
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirm = document.getElementById('confirm_password');
            
            if (password) {
                password.addEventListener('input', validatePassword);
            }
            
            if (confirm) {
                confirm.addEventListener('input', validatePassword);
            }
        });
        
        function validatePassword() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password')?.value || '';
            
            // Check requirements
            const reqLength = document.getElementById('req-length');
            const reqUppercase = document.getElementById('req-uppercase');
            const reqLowercase = document.getElementById('req-lowercase');
            const reqNumber = document.getElementById('req-number');
            const reqMatch = document.getElementById('req-match');
            
            // Length check
            if (password.length >= 8) {
                reqLength.classList.add('valid');
                reqLength.classList.remove('invalid');
            } else {
                reqLength.classList.add('invalid');
                reqLength.classList.remove('valid');
            }
            
            // Uppercase check
            if (/[A-Z]/.test(password)) {
                reqUppercase.classList.add('valid');
                reqUppercase.classList.remove('invalid');
            } else {
                reqUppercase.classList.add('invalid');
                reqUppercase.classList.remove('valid');
            }
            
            // Lowercase check
            if (/[a-z]/.test(password)) {
                reqLowercase.classList.add('valid');
                reqLowercase.classList.remove('invalid');
            } else {
                reqLowercase.classList.add('invalid');
                reqLowercase.classList.remove('valid');
            }
            
            // Number check
            if (/[0-9]/.test(password)) {
                reqNumber.classList.add('valid');
                reqNumber.classList.remove('invalid');
            } else {
                reqNumber.classList.add('invalid');
                reqNumber.classList.remove('valid');
            }
            
            // Match check
            if (password && confirm && password === confirm) {
                reqMatch.classList.add('valid');
                reqMatch.classList.remove('invalid');
            } else {
                reqMatch.classList.add('invalid');
                reqMatch.classList.remove('valid');
            }
            
            // Update strength meter
            updateStrengthMeter(password);
        }
        
        function updateStrengthMeter(password) {
            const strengthFill = document.getElementById('strengthFill');
            if (!strengthFill) return;
            
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            const percentage = (strength / 5) * 100;
            strengthFill.style.width = percentage + '%';
            
            if (strength < 2) {
                strengthFill.style.background = '#dc3545';
            } else if (strength < 4) {
                strengthFill.style.background = '#ffc107';
            } else {
                strengthFill.style.background = '#28a745';
            }
        }
    </script>
</body>
</html>