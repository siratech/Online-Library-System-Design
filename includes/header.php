<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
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
                <li><a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>Home</a></li>
                <li><a href="search.php" <?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'class="active"' : ''; ?>>Browse Books</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>Dashboard</a></li>
                    <li><a href="profile.php" <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'class="active"' : ''; ?>>Profile</a></li>
                    <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'librarian'): ?>
                        <li><a href="book-management.php" <?php echo basename($_SERVER['PHP_SELF']) == 'book-management.php' ? 'class="active"' : ''; ?>>Book Management</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'class="active"' : ''; ?>>Login</a></li>
                    <li><a href="register.php" <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'class="active"' : ''; ?> class="btn-primary">Register</a></li>
                <?php endif; ?>
            </ul>
            <?php if(isset($_SESSION['user_name'])): ?>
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