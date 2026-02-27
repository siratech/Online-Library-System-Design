<?php
// Site configuration
define('SITE_NAME', 'Online Library');
define('SITE_URL', 'http://localhost/online-library');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Email configuration (using Gmail as example)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'noreply@library.com');
define('SMTP_FROM_NAME', 'Online Library');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1);
session_start();

// Timezone
date_default_timezone_set('UTC');
?>