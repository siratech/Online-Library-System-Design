<?php
require_once 'includes/auth.php';
$auth = new Auth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mewar International University - Online Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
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
                        <!-- Add your university logo image here -->
                        <img src="assets/images/miu-logo.png" alt="Mewar International University Logo" class="university-logo" onerror="this.style.display='none'">
                        <h1>📚 Online Library</h1>
                    </a>
                </div>
                <ul class="nav-links">
                    <li><a href="index.php" class="active">Home</a></li>
                    <li><a href="search.php">Browse Books</a></li>
                    <?php if($auth->isLoggedIn()): ?>
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <li><a href="profile.php">Profile</a></li>
                        <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'librarian'): ?>
                            <li><a href="book-management.php">Book Management</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php" class="btn-primary">Register</a></li>
                    <?php endif; ?>
                </ul>
                <?php if($auth->isLoggedIn()): ?>
                    <div class="user-info">
                        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                        <?php if(isset($_SESSION['user_photo']) && $_SESSION['user_photo']): ?>
                            <img src="<?php echo $_SESSION['user_photo']; ?>" alt="Profile" class="avatar">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="hamburger">☰</div>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-content">
                <h1>Mewar International University Library</h1>
                <p>Discover thousands of books, manage your reading list, and access academic resources</p>
                <?php if(!$auth->isLoggedIn()): ?>
                    <a href="register.php" class="btn-large">Get Started</a>
                <?php else: ?>
                    <a href="search.php" class="btn-large">Browse Books</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h2>Library Features</h2>
                <div class="feature-grid">
                    <div class="feature-card">
                        <div class="feature-icon">📖</div>
                        <h3>Extensive Collection</h3>
                        <p>Access thousands of academic and general reading books</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">🔍</div>
                        <h3>Smart Search</h3>
                        <p>Find books by title, ISBN, publisher, or author</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📅</div>
                        <h3>10-Day Borrowing</h3>
                        <p>Borrow books for 10 days with automatic reminders</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">👤</div>
                        <h3>Student Portal</h3>
                        <p>Manage your borrowed books and reading history</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="stats-section">
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number">10,000+</div>
                        <div class="stat-label">Books Available</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Academic Programs</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">5,000+</div>
                        <div class="stat-label">Active Readers</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">Online Access</div>
                    </div>
                </div>
            </div>
        </section>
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