<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLibrarian();

$database = new Database();
$conn = $database->getConnection();

// Get all books with author information
$query = "SELECT b.*, GROUP_CONCAT(a.name SEPARATOR ', ') as authors
          FROM books b
          LEFT JOIN book_authors ba ON b.id = ba.book_id
          LEFT JOIN authors a ON ba.author_id = a.id
          GROUP BY b.id
          ORDER BY b.date_added DESC";

$stmt = $conn->prepare($query);
$stmt->execute();
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get checked out books
$query = "SELECT c.*, b.title, b.isbn, 
          u.first_name, u.last_name, u.email,
          DATEDIFF(c.due_date, NOW()) as days_remaining
          FROM checkouts c
          JOIN books b ON c.book_id = b.id
          JOIN users u ON c.user_id = u.id
          WHERE c.status IN ('active', 'overdue')
          ORDER BY c.due_date ASC";

$stmt = $conn->prepare($query);
$stmt->execute();
$checkouts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Management - Online Library</title>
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
                <li><a href="book-management.php" class="active">Book Management</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
            <div class="user-info">
                <span>Librarian: <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            </div>
        </nav>
    </header>

    <main class="librarian-dashboard">
        <div class="container">
            <div class="dashboard-header">
                <h1>Book Management</h1>
                <a href="add-book.php" class="btn-primary">+ Add New Book</a>
            </div>
            
            <div class="tab-container">
                <div class="tabs">
                    <button class="tab-btn active" data-tab="books">Books Collection</button>
                    <button class="tab-btn" data-tab="checkouts">Checked Out Books</button>
                </div>
                
                <div class="tab-content active" id="books-tab">
                    <div class="search-bar">
                        <input type="text" id="bookSearch" placeholder="Search books...">
                        <select id="genreFilter">
                            <option value="">All Genres</option>
                            <?php
                            $genres = $conn->query("SELECT * FROM genres ORDER BY name");
                            while($genre = $genres->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='{$genre['id']}'>{$genre['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <table class="data-table" id="booksTable">
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Title</th>
                                <th>Author(s)</th>
                                <th>ISBN</th>
                                <th>Publisher</th>
                                <th>Copies</th>
                                <th>Available</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($books as $book): ?>
                                <tr>
                                    <td>
                                        <?php if($book['cover_image']): ?>
                                            <img src="<?php echo $book['cover_image']; ?>" alt="Cover" class="table-cover">
                                        <?php else: ?>
                                            <div class="no-cover-small">📖</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['authors']); ?></td>
                                    <td><?php echo $book['isbn']; ?></td>
                                    <td><?php echo htmlspecialchars($book['publisher']); ?></td>
                                    <td><?php echo $book['total_copies']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $book['available_copies'] > 0 ? 'available' : 'unavailable'; ?>">
                                            <?php echo $book['available_copies']; ?>
                                        </span>
                                    </td>
<td class="actions">
    <a href="edit-book.php?id=<?php echo $book['id']; ?>" class="btn-small">Edit</a>
    <button onclick="deleteBook(<?php echo $book['id']; ?>)" class="btn-small btn-danger">Delete</button>
</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="tab-content" id="checkouts-tab">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Reader</th>
                                <th>Email</th>
                                <th>Checkout Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($checkouts as $checkout): ?>
                                <tr class="<?php echo $checkout['days_remaining'] < 0 ? 'overdue-row' : ''; ?>">
                                    <td><?php echo htmlspecialchars($checkout['title']); ?></td>
                                    <td><?php echo $checkout['first_name'] . ' ' . $checkout['last_name']; ?></td>
                                    <td><?php echo $checkout['email']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($checkout['checkout_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($checkout['due_date'])); ?></td>
                                    <td>
                                        <?php if($checkout['days_remaining'] < 0): ?>
                                            <span class="badge overdue">Overdue by <?php echo abs($checkout['days_remaining']); ?> days</span>
                                        <?php elseif($checkout['days_remaining'] <= 2): ?>
                                            <span class="badge due-soon">Due in <?php echo $checkout['days_remaining']; ?> days</span>
                                        <?php else: ?>
                                            <span class="badge active">On time</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick="sendReminder(<?php echo $checkout['id']; ?>)" class="btn-small">Send Reminder</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="assets/js/main.js"></script>
    <script>
    function deleteBook(id) {
        if(confirm('Are you sure you want to delete this book?')) {
            fetch('api/delete-book.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    location.reload();
                } else {
                    alert('Error deleting book');
                }
            });
        }
    }
    
    function sendReminder(checkoutId) {
        fetch('api/send-reminder.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({checkout_id: checkoutId})
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        });
    }
    </script>
</body>
</html>