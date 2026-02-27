<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$database = new Database();
$conn = $database->getConnection();

$search_results = [];
$search_performed = false;

if(isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = '%' . $_GET['search'] . '%';
    $search_by = $_GET['search_by'] ?? 'title';
    
    $query = "SELECT DISTINCT b.*, GROUP_CONCAT(DISTINCT a.name SEPARATOR ', ') as authors
              FROM books b
              LEFT JOIN book_authors ba ON b.id = ba.book_id
              LEFT JOIN authors a ON ba.author_id = a.id";
    
    switch($search_by) {
        case 'isbn':
            $query .= " WHERE b.isbn LIKE :search";
            break;
        case 'publisher':
            $query .= " WHERE b.publisher LIKE :search";
            break;
        case 'date':
            $query .= " WHERE DATE(b.date_added) = :search";
            break;
        default:
            $query .= " WHERE b.title LIKE :search OR MATCH(b.title, b.publisher) AGAINST(:search_fulltext IN NATURAL LANGUAGE MODE)";
    }
    
    $query .= " GROUP BY b.id";
    
    $stmt = $conn->prepare($query);
    
    if($search_by == 'date') {
        $stmt->bindParam(':search', $_GET['search']);
    } elseif($search_by == 'title') {
        $stmt->bindParam(':search', $search_term);
        $stmt->bindParam(':search_fulltext', $_GET['search']);
    } else {
        $stmt->bindParam(':search', $search_term);
    }
    
    $stmt->execute();
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $search_performed = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books - Online Library</title>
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
                <li><a href="search.php" class="active">Browse Books</a></li>
                <?php if($auth->isLoggedIn()): ?>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main class="search-page">
        <div class="container">
            <h1>Search Books</h1>
            
            <div class="search-container">
                <form action="search.php" method="GET" class="search-form">
                    <div class="search-box">
                        <input type="text" 
                               name="search" 
                               placeholder="Search for books..." 
                               value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                               required>
                        <button type="submit" class="btn-primary">Search</button>
                    </div>
                    
                    <div class="search-filters">
                        <label>
                            <input type="radio" name="search_by" value="title" 
                                   <?php echo (!isset($_GET['search_by']) || $_GET['search_by'] == 'title') ? 'checked' : ''; ?>>
                            Title
                        </label>
                        <label>
                            <input type="radio" name="search_by" value="isbn"
                                   <?php echo (isset($_GET['search_by']) && $_GET['search_by'] == 'isbn') ? 'checked' : ''; ?>>
                            ISBN
                        </label>
                        <label>
                            <input type="radio" name="search_by" value="publisher"
                                   <?php echo (isset($_GET['search_by']) && $_GET['search_by'] == 'publisher') ? 'checked' : ''; ?>>
                            Publisher
                        </label>
                        <label>
                            <input type="radio" name="search_by" value="date"
                                   <?php echo (isset($_GET['search_by']) && $_GET['search_by'] == 'date') ? 'checked' : ''; ?>>
                            Date Added
                        </label>
                    </div>
                </form>
            </div>
            
            <?php if($search_performed): ?>
                <div class="search-results">
                    <h2>Search Results (<?php echo count($search_results); ?> found)</h2>
                    
                    <?php if(empty($search_results)): ?>
                        <p class="no-results">No books found matching your search.</p>
                    <?php else: ?>
                        <div class="books-grid">
                            <?php foreach($search_results as $book): ?>
                                <div class="book-result-card">
                                    <div class="book-cover">
                                        <?php if($book['cover_image']): ?>
                                            <img src="<?php echo $book['cover_image']; ?>" alt="<?php echo $book['title']; ?>">
                                        <?php else: ?>
                                            <div class="no-cover">📖</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="book-details">
                                        <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                                        <p class="author">by <?php echo htmlspecialchars($book['authors']); ?></p>
                                        <p class="isbn">ISBN: <?php echo $book['isbn']; ?></p>
                                        <p class="publisher"><?php echo $book['publisher']; ?> • <?php echo date('Y', strtotime($book['published_date'])); ?></p>
                                        <div class="availability">
                                            <?php if($book['available_copies'] > 0): ?>
                                                <span class="badge available">Available (<?php echo $book['available_copies']; ?>)</span>
                                                <?php if($auth->isLoggedIn()): ?>
                                                    <form action="checkout.php" method="POST">
                                                        <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                        <button type="submit" class="btn-primary btn-small">Borrow</button>
                                                    </form>
                                                <?php else: ?>
                                                    <a href="login.php" class="btn-secondary btn-small">Login to Borrow</a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge unavailable">Unavailable</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="assets/js/search.js"></script>
</body>
</html>