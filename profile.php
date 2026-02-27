<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLogin();

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                // Update basic info
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                
                if (empty($first_name) || empty($last_name)) {
                    $error = 'First name and last name are required';
                } else {
                    $query = "UPDATE users SET first_name = :first_name, last_name = :last_name WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':first_name', $first_name);
                    $stmt->bindParam(':last_name', $last_name);
                    $stmt->bindParam(':id', $user_id);
                    
                    if ($stmt->execute()) {
                        $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                        $_SESSION['user_first_name'] = $first_name;
                        $_SESSION['user_last_name'] = $last_name;
                        $success = 'Profile updated successfully';
                    } else {
                        $error = 'Failed to update profile';
                    }
                }
                break;
                
            case 'change_password':
                // Change password
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Verify current password
                $query = "SELECT password FROM users WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!password_verify($current_password, $user['password'])) {
                    $error = 'Current password is incorrect';
                } elseif (strlen($new_password) < 8) {
                    $error = 'New password must be at least 8 characters';
                } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
                    $error = 'Password must contain at least one uppercase letter and one number';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'New passwords do not match';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    $query = "UPDATE users SET password = :password WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':password', $hashed_password);
                    $stmt->bindParam(':id', $user_id);
                    
                    if ($stmt->execute()) {
                        $success = 'Password changed successfully';
                    } else {
                        $error = 'Failed to change password';
                    }
                }
                break;
                
            case 'update_photo':
                // Upload profile photo
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['profile_photo']['name'];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($ext, $allowed)) {
                        if ($_FILES['profile_photo']['size'] <= 5 * 1024 * 1024) { // 5MB max
                            
                            // Create upload directory if it doesn't exist
                            $upload_dir = __DIR__ . '/assets/uploads/profiles/';
                            if (!file_exists($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            
                            // Generate unique filename
                            $new_filename = uniqid() . '.' . $ext;
                            $upload_path = $upload_dir . $new_filename;
                            
                            // Delete old photo if exists
                            if (!empty($_SESSION['user_photo'])) {
                                $old_photo = __DIR__ . '/' . $_SESSION['user_photo'];
                                if (file_exists($old_photo)) {
                                    unlink($old_photo);
                                }
                            }
                            
                            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                                $photo_path = 'assets/uploads/profiles/' . $new_filename;
                                
                                $query = "UPDATE users SET profile_photo = :photo WHERE id = :id";
                                $stmt = $conn->prepare($query);
                                $stmt->bindParam(':photo', $photo_path);
                                $stmt->bindParam(':id', $user_id);
                                
                                if ($stmt->execute()) {
                                    $_SESSION['user_photo'] = $photo_path;
                                    $success = 'Profile photo updated successfully';
                                } else {
                                    $error = 'Failed to update profile photo in database';
                                }
                            } else {
                                $error = 'Failed to upload file';
                            }
                        } else {
                            $error = 'File size must be less than 5MB';
                        }
                    } else {
                        $error = 'Invalid file type. Allowed: jpg, jpeg, png, gif';
                    }
                } else {
                    $error = 'Please select a file to upload';
                }
                break;
                
            case 'remove_photo':
                // Remove profile photo
                if (!empty($_SESSION['user_photo'])) {
                    $old_photo = __DIR__ . '/' . $_SESSION['user_photo'];
                    if (file_exists($old_photo)) {
                        unlink($old_photo);
                    }
                    
                    $query = "UPDATE users SET profile_photo = NULL WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':id', $user_id);
                    
                    if ($stmt->execute()) {
                        $_SESSION['user_photo'] = null;
                        $success = 'Profile photo removed successfully';
                    } else {
                        $error = 'Failed to remove profile photo';
                    }
                }
                break;
        }
    }
}

// Get user details
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics
$stats = [];

// Books currently checked out
$query = "SELECT COUNT(*) as count FROM checkouts WHERE user_id = :id AND status = 'active'";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$stats['checked_out'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Books returned
$query = "SELECT COUNT(*) as count FROM checkouts WHERE user_id = :id AND status = 'returned'";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$stats['returned'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Overdue books
$query = "SELECT COUNT(*) as count FROM checkouts WHERE user_id = :id AND status = 'overdue'";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$stats['overdue'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total books ever borrowed
$query = "SELECT COUNT(*) as count FROM checkouts WHERE user_id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Member since
$member_since = date('F j, Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .profile-header {
            background: linear-gradient(135deg, #8B0000, #330000);
            color: white;
            padding: 3rem 2rem;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }
        
        .profile-avatar-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 4px solid white;
            margin: 0 auto 1rem;
            overflow: hidden;
            background: #f0f0f0;
        }
        
        .profile-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-name {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .profile-role {
            background: rgba(255,255,255,0.2);
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .profile-stats {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .profile-body {
            background: white;
            border-radius: 0 0 10px 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .profile-tabs {
            display: flex;
            border-bottom: 2px solid #eee;
            margin-bottom: 2rem;
        }
        
        .tab-btn {
            padding: 1rem 2rem;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: #666;
            position: relative;
        }
        
        .tab-btn.active {
            color: #8B0000;
            font-weight: bold;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: #8B0000;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .info-group {
            margin-bottom: 1.5rem;
        }
        
        .info-label {
            font-weight: bold;
            color: #666;
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
        }
        
        .info-value {
            font-size: 1.1rem;
            color: #333;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .photo-upload-area {
            text-align: center;
            padding: 2rem;
            border: 2px dashed #ddd;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            overflow: hidden;
        }
        
        .current-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .btn-remove {
            background: #dc3545;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 1rem;
        }
        
        .btn-remove:hover {
            background: #c82333;
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
        }
        
        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-title {
            font-weight: bold;
            margin-bottom: 0.2rem;
        }
        
        .activity-time {
            font-size: 0.85rem;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .profile-stats {
                flex-wrap: wrap;
                gap: 1rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-tabs {
                flex-wrap: wrap;
            }
            
            .tab-btn {
                flex: 1;
                padding: 0.75rem;
                text-align: center;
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profile.php" class="active">Profile</a></li>
                    <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'librarian'): ?>
                        <li><a href="book-management.php">Book Management</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <?php if(isset($_SESSION['user_photo']) && $_SESSION['user_photo']): ?>
                        <img src="<?php echo $_SESSION['user_photo']; ?>" alt="Profile" class="avatar">
                    <?php endif; ?>
                </div>
                <div class="hamburger">☰</div>
            </div>
        </nav>
    </header>

    <main>
        <div class="profile-container">
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="profile-header">
                <div class="profile-avatar-large">
                    <?php if($user['profile_photo']): ?>
                        <img src="<?php echo $user['profile_photo']; ?>" alt="<?php echo $user['first_name']; ?>">
                    <?php else: ?>
                        <img src="assets/images/default-avatar.png" alt="Default Avatar">
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                <div class="profile-role"><?php echo ucfirst($user['role']); ?></div>
                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['checked_out']; ?></div>
                        <div class="stat-label">Currently Reading</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Borrowed</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['returned']; ?></div>
                        <div class="stat-label">Returned</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $stats['overdue']; ?></div>
                        <div class="stat-label">Overdue</div>
                    </div>
                </div>
            </div>
            
            <div class="profile-body">
                <div class="profile-tabs">
                    <button class="tab-btn active" data-tab="info">Profile Information</button>
                    <button class="tab-btn" data-tab="photo">Profile Photo</button>
                    <button class="tab-btn" data-tab="password">Change Password</button>
                    <button class="tab-btn" data-tab="activity">Recent Activity</button>
                </div>
                
                <!-- Profile Information Tab -->
                <div class="tab-content active" id="info-tab">
                    <form action="profile.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="info-grid">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <small>Email cannot be changed</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="member_since">Member Since</label>
                                <input type="text" id="member_since" value="<?php echo $member_since; ?>" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_login">Last Login</label>
                                <input type="text" id="last_login" value="<?php echo $user['last_login'] ? date('F j, Y H:i', strtotime($user['last_login'])) : 'Never'; ?>" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label for="email_verified">Email Status</label>
                                <input type="text" id="email_verified" value="<?php echo $user['email_verified'] ? 'Verified' : 'Not Verified'; ?>" disabled>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary">Update Profile</button>
                    </form>
                </div>
                
                <!-- Profile Photo Tab -->
                <div class="tab-content" id="photo-tab">
                    <div class="photo-upload-area">
                        <div class="current-photo">
                            <?php if($user['profile_photo']): ?>
                                <img src="<?php echo $user['profile_photo']; ?>" alt="Current Photo">
                            <?php else: ?>
                                <img src="assets/images/default-avatar.png" alt="Default Avatar">
                            <?php endif; ?>
                        </div>
                        
                        <form action="profile.php" method="POST" enctype="multipart/form-data" style="display: inline;">
                            <input type="hidden" name="action" value="update_photo">
                            
                            <div class="form-group">
                                <input type="file" id="profile_photo" name="profile_photo" accept="image/*" required>
                            </div>
                            
                            <button type="submit" class="btn-primary">Upload New Photo</button>
                        </form>
                        
                        <?php if($user['profile_photo']): ?>
                            <form action="profile.php" method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="remove_photo">
                                <button type="submit" class="btn-remove" onclick="return confirm('Are you sure you want to remove your profile photo?')">Remove Photo</button>
                            </form>
                        <?php endif; ?>
                        
                        <p style="margin-top: 1rem; color: #666; font-size: 0.9rem;">
                            Allowed formats: JPG, JPEG, PNG, GIF. Max size: 5MB
                        </p>
                    </div>
                </div>
                
                <!-- Change Password Tab -->
                <div class="tab-content" id="password-tab">
                    <form action="profile.php" method="POST" onsubmit="return validatePassword()">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <small>Minimum 8 characters with at least one uppercase letter and one number</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div id="password-strength" class="password-strength"></div>
                        <div id="password-match" class="password-match"></div>
                        
                        <button type="submit" class="btn-primary">Change Password</button>
                    </form>
                </div>
                
                <!-- Recent Activity Tab -->
                <div class="tab-content" id="activity-tab">
                    <?php
                    // Get recent activity
                    $query = "SELECT c.*, b.title, b.cover_image 
                              FROM checkouts c 
                              JOIN books b ON c.book_id = b.id 
                              WHERE c.user_id = :user_id 
                              ORDER BY c.created_at DESC 
                              LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    
                    <?php if(empty($activities)): ?>
                        <p class="no-data">No activity yet. Start borrowing books!</p>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach($activities as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon">
                                        <?php if($activity['status'] == 'returned'): ?>
                                            ↩️
                                        <?php elseif($activity['status'] == 'overdue'): ?>
                                            ⚠️
                                        <?php else: ?>
                                            📖
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-details">
                                        <div class="activity-title">
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                            - 
                                            <?php 
                                            if($activity['status'] == 'returned') {
                                                echo 'Returned';
                                            } elseif($activity['status'] == 'overdue') {
                                                echo 'Overdue';
                                            } else {
                                                echo 'Checked Out';
                                            }
                                            ?>
                                        </div>
                                        <div class="activity-time">
                                            <?php 
                                            if($activity['status'] == 'returned') {
                                                echo 'Returned on: ' . date('M d, Y', strtotime($activity['returned_date']));
                                            } else {
                                                echo 'Checked out: ' . date('M d, Y', strtotime($activity['checkout_date']));
                                                if($activity['due_date']) {
                                                    echo ' | Due: ' . date('M d, Y', strtotime($activity['due_date']));
                                                }
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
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
    <script>
        // Tab switching
        document.addEventListener('DOMContentLoaded', function() {
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabId = this.dataset.tab;
                    
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    this.classList.add('active');
                    document.getElementById(tabId + '-tab').classList.add('active');
                });
            });
            
            // Password strength checker
            const newPassword = document.getElementById('new_password');
            if (newPassword) {
                newPassword.addEventListener('input', function() {
                    checkPasswordStrength(this.value);
                });
            }
            
            // Password match checker
            const confirmPassword = document.getElementById('confirm_password');
            if (confirmPassword && newPassword) {
                confirmPassword.addEventListener('input', function() {
                    checkPasswordMatch(newPassword.value, this.value);
                });
            }
        });
        
        function checkPasswordStrength(password) {
            const strengthIndicator = document.getElementById('password-strength');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            
            const strengths = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const colors = ['#e74c3c', '#e67e22', '#f1c40f', '#3498db', '#27ae60'];
            
            strengthIndicator.textContent = 'Strength: ' + strengths[strength] || 'Very Weak';
            strengthIndicator.style.color = colors[strength] || '#e74c3c';
        }
        
        function checkPasswordMatch(password, confirm) {
            const matchIndicator = document.getElementById('password-match');
            
            if (password === confirm) {
                matchIndicator.textContent = '✓ Passwords match';
                matchIndicator.style.color = '#27ae60';
                return true;
            } else {
                matchIndicator.textContent = '✗ Passwords do not match';
                matchIndicator.style.color = '#e74c3c';
                return false;
            }
        }
        
        function validatePassword() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                alert('Passwords do not match!');
                return false;
            }
            
            if (newPassword.length < 8) {
                alert('Password must be at least 8 characters long');
                return false;
            }
            
            return true;
        }
    </script>
</body>
</html>