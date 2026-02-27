<?php
require_once 'includes/auth.php';
$auth = new Auth();
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $result = $auth->register(
        $_POST['email'],
        $_POST['password'],
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['role'],
        $_FILES['profile_photo'] ?? null
    );
    
    if($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Create Account</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form action="register.php" method="POST" enctype="multipart/form-data" id="registerForm">
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <div class="photo-upload">
                        <div class="photo-preview" id="photoPreview">
                            <img src="assets/images/default-avatar.png" alt="Profile Preview">
                        </div>
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
                        <label for="profile_photo" class="btn-secondary">Choose Photo</label>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="8">
                    <small>Minimum 8 characters with at least one number and one letter</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <label>Role *</label>
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="role" value="reader" checked> Reader
                        </label>
                        <label>
                            <input type="radio" name="role" value="librarian"> Librarian
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary btn-block">Register</button>
            </form>
            
            <p class="auth-link">Already have an account? <a href="login.php">Login</a></p>
        </div>
    </div>
    
    <script src="assets/js/validation.js"></script>
</body>
</html>