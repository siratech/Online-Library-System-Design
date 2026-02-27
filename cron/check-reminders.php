<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/mailer.php';

$database = new Database();
$conn = $database->getConnection();

// Find books due in 2 days
$two_days_from_now = date('Y-m-d H:i:s', strtotime('+2 days'));

$query = "SELECT c.*, b.title, u.email, u.first_name, u.last_name
          FROM checkouts c
          JOIN books b ON c.book_id = b.id
          JOIN users u ON c.user_id = u.id
          WHERE DATE(c.due_date) = DATE(:due_date)
          AND c.status = 'active'
          AND c.reminder_sent = FALSE";

$stmt = $conn->prepare($query);
$stmt->bindParam(':due_date', $two_days_from_now);
$stmt->execute();

$due_soon = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($due_soon as $checkout) {
    // Send reminder email
    $subject = "Book Due Reminder - " . SITE_NAME;
    $message = "
    <html>
    <head>
        <title>Book Due Reminder</title>
    </head>
    <body>
        <h2>Hello {$checkout['first_name']}!</h2>
        <p>This is a reminder that your book <strong>'{$checkout['title']}'</strong> is due in 2 days.</p>
        <p><strong>Due Date:</strong> " . date('M d, Y', strtotime($checkout['due_date'])) . "</p>
        <p>Please return it on time to avoid late fees.</p>
        <p><a href='" . SITE_URL . "/dashboard.php'>View your dashboard</a></p>
    </body>
    </html>
    ";
    
    if (sendEmail($checkout['email'], $subject, $message)) {
        // Mark reminder as sent
        $update = "UPDATE checkouts SET reminder_sent = TRUE WHERE id = :id";
        $stmt = $conn->prepare($update);
        $stmt->bindParam(':id', $checkout['id']);
        $stmt->execute();
    }
}

// Find overdue books
$today = date('Y-m-d H:i:s');

$query = "SELECT c.*, b.title, u.email, u.first_name, u.last_name
          FROM checkouts c
          JOIN books b ON c.book_id = b.id
          JOIN users u ON c.user_id = u.id
          WHERE c.due_date < NOW()
          AND c.status = 'active'
          AND c.overdue_notified = FALSE";

$stmt = $conn->prepare($query);
$stmt->execute();

$overdue = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($overdue as $checkout) {
    // Notify reader
    $subject = "Book Overdue Notice - " . SITE_NAME;
    $message = "
    <html>
    <head>
        <title>Book Overdue Notice</title>
    </head>
    <body>
        <h2>Hello {$checkout['first_name']}!</h2>
        <p>Your book <strong>'{$checkout['title']}'</strong> is now overdue.</p>
        <p><strong>Due Date was:</strong> " . date('M d, Y', strtotime($checkout['due_date'])) . "</p>
        <p>Please return it as soon as possible.</p>
        <p><a href='" . SITE_URL . "/dashboard.php'>Return now</a></p>
    </body>
    </html>
    ";
    
    sendEmail($checkout['email'], $subject, $message);
    
    // Notify librarian
    $subject = "Overdue Book Alert - " . SITE_NAME;
    $message = "
    <html>
    <head>
        <title>Overdue Book Alert</title>
    </head>
    <body>
        <h2>Overdue Book Alert</h2>
        <p><strong>Book:</strong> {$checkout['title']}</p>
        <p><strong>Borrower:</strong> {$checkout['first_name']} {$checkout['last_name']}</p>
        <p><strong>Email:</strong> {$checkout['email']}</p>
        <p><strong>Due Date was:</strong> " . date('M d, Y', strtotime($checkout['due_date'])) . "</p>
        <p><strong>Days Overdue:</strong> " . floor((time() - strtotime($checkout['due_date'])) / (60 * 60 * 24)) . "</p>
        <p><a href='" . SITE_URL . "/book-management.php'>View in dashboard</a></p>
    </body>
    </html>
    ";
    
    sendEmail('librarian@library.com', $subject, $message);
    
    // Mark as notified
    $update = "UPDATE checkouts SET overdue_notified = TRUE, status = 'overdue' WHERE id = :id";
    $stmt = $conn->prepare($update);
    $stmt->bindParam(':id', $checkout['id']);
    $stmt->execute();
}

function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}
?>