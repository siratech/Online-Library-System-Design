<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get user's borrowed books
$query = "SELECT c.*, b.title, b.cover_image, b.isbn, 
          DATEDIFF(c.due_date, NOW()) as days_remaining
          FROM checkouts c 
          JOIN books b ON c.book_id = b.id 
          WHERE c.user_id = :user_id AND c.status IN ('active', 'overdue')
          ORDER BY c.due_date ASC";

$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$borrowed_books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get reading history
$query = "SELECT c.*, b.title, b.cover_image 
          FROM checkouts c 
          JOIN books b ON c.book_id = b.id 
          WHERE c.user_id = :user_id AND c.status = 'returned'
          ORDER BY c.returned_date DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Online Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="logo">
                <h1><a href="index.php">📚 Online Library</a></h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="search.php">Browse Books</a></li>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <?php if($_SESSION['user_photo']): ?>
                    <img src="<?php echo $_SESSION['user_photo']; ?>" alt="Profile" class="avatar">
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main class="dashboard">
        <div class="container">
            <h1>My Dashboard</h1>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($borrowed_books); ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $overdue = array_filter($borrowed_books, function($book) {
                            return $book['days_remaining'] < 0;
                        });
                        echo count($overdue);
                        ?>
                    </div>
                    <div class="stat-label">Overdue Books</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($history); ?></div>
                    <div class="stat-label">Books Read</div>
                </div>
            </div>
            
            <section class="current-books">
                <h2>Currently Borrowed Books</h2>
                
                <?php if(empty($borrowed_books)): ?>
                    <p class="no-data">You haven't borrowed any books yet. <a href="search.php">Browse books</a></p>
                <?php else: ?>
                    <div class="book-list">
                        <?php foreach($borrowed_books as $book): ?>
                            <div class="book-card <?php echo $book['days_remaining'] < 0 ? 'overdue' : ($book['days_remaining'] <= 2 ? 'due-soon' : ''); ?>">
                                <div class="book-cover">
                                    <?php if($book['cover_image']): ?>
                                        <img src="<?php echo $book['cover_image']; ?>" alt="<?php echo $book['title']; ?>">
                                    <?php else: ?>
                                        <div class="no-cover">📖</div>
                                    <?php endif; ?>
                                </div>
                                <div class="book-info">
                                    <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                                    <p class="isbn">ISBN: <?php echo $book['isbn']; ?></p>
                                    <div class="dates">
                                        <p><strong>Checked Out:</strong> <?php echo date('M d, Y', strtotime($book['checkout_date'])); ?></p>
                                        <p><strong>Due Date:</strong> <?php echo date('M d, Y', strtotime($book['due_date'])); ?></p>
                                        <p class="days-status">
                                            <?php if($book['days_remaining'] < 0): ?>
                                                <span class="badge overdue">⚠️ Overdue by <?php echo abs($book['days_remaining']); ?> days</span>
                                            <?php elseif($book['days_remaining'] == 0): ?>
                                                <span class="badge due-today">📅 Due today!</span>
                                            <?php elseif($book['days_remaining'] <= 2): ?>
                                                <span class="badge due-soon">⏰ Due in <?php echo $book['days_remaining']; ?> days</span>
                                            <?php else: ?>
                                                <span class="badge active">✅ <?php echo $book['days_remaining']; ?> days remaining</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <form action="return.php" method="POST" class="return-form">
                                        <input type="hidden" name="checkout_id" value="<?php echo $book['id']; ?>">
                                        <button type="submit" class="btn-secondary">Return Book</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            
            <section class="reading-history">
                <h2>Recent Reading History</h2>
                
                <?php if(empty($history)): ?>
                    <p class="no-data">No reading history yet.</p>
                <?php else: ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrowed Date</th>
                                <th>Returned Date</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($history as $record): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($record['title']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($record['checkout_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($record['returned_date'])); ?></td>
                                    <td>
                                        <?php 
                                        $days = (strtotime($record['returned_date']) - strtotime($record['checkout_date'])) / (60 * 60 * 24);
                                        echo round($days) . ' days';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <script src="assets/js/main.js"></script>
</body>
</html>