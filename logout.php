<?php
require_once 'includes/auth.php';

$auth = new Auth();

// Log the logout action
if (isset($_SESSION['user_name'])) {
    error_log("User logged out: " . $_SESSION['user_name'] . " (" . $_SESSION['user_email'] . ") at " . date('Y-m-d H:i:s'));
}

// Perform logout
$auth->logout();

// Redirect to home page with logout message
session_start();
$_SESSION['logout_message'] = 'You have been successfully logged out.';

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Redirect to home page
header("Location: index.php?logout=success");
exit();
?>