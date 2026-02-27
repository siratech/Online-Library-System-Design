<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLibrarian();

$database = new Database();
$conn = $database->getConnection();

$success = '';
$error = '';
$book_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get book details
$query = "SELECT b.*, 
          GROUP_CONCAT(DISTINCT a.id) as author_ids,
          GROUP_CONCAT(DISTINCT g.id) as genre_ids
          FROM books b
          LEFT JOIN book_authors ba ON b.id = ba.book_id
          LEFT JOIN authors a ON ba.author_id = a.id
          LEFT JOIN book_genres bg ON b.id = bg.book_id
          LEFT JOIN genres g ON bg.genre_id = g.id
          WHERE b.id = :id
          GROUP BY b.id";

$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $book_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header('Location: book-management.php');
    exit;
}

$book = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all authors and genres for dropdowns
$authors = $conn->query("SELECT * FROM authors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$genres = $conn->query("SELECT * FROM genres ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get current author IDs
$current_authors = $book['author_ids'] ? explode(',', $book['author_ids']) : [];
$current_genres = $book['genre_ids'] ? explode(',', $book['genre_ids']) : [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required fields
    $isbn = trim($_POST['isbn'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $published_date = $_POST['published_date'] ?? '';
    $publisher = trim($_POST['publisher'] ?? '');
    $total_copies = intval($_POST['total_copies'] ?? 1);
    $selected_authors = $_POST['authors'] ?? [];
    $selected_genres = $_POST['genres'] ?? [];
    $remove_cover = isset($_POST['remove_cover']) ? true : false;
    
    if (empty($isbn) || empty($title) || empty($published_date) || empty($publisher)) {
        $error = 'Please fill in all required fields';
    } elseif (empty($selected_authors)) {
        $error = 'Please select at least one author';
    } elseif (empty($selected_genres)) {
        $error = 'Please select at least one genre';
    } else {
        $transactionStarted = false;
        
        try {
            // Start transaction only if we're going to make changes
            $conn->beginTransaction();
            $transactionStarted = true;
            
            // Handle cover image upload
            $cover_image = $book['cover_image']; // Keep existing by default
            
            // Remove cover if requested
            if ($remove_cover) {
                if ($book['cover_image'] && file_exists(__DIR__ . '/' . $book['cover_image'])) {
                    unlink(__DIR__ . '/' . $book['cover_image']);
                }
                $cover_image = null;
            }
            
            // Upload new cover if provided
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $filename = $_FILES['cover_image']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    if ($_FILES['cover_image']['size'] <= 5 * 1024 * 1024) {
                        
                        $upload_dir = __DIR__ . '/assets/uploads/books/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $new_filename = 'book_' . uniqid() . '.' . $ext;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path)) {
                            // Delete old cover image if exists and not already removed
                            if (!$remove_cover && $book['cover_image'] && file_exists(__DIR__ . '/' . $book['cover_image'])) {
                                unlink(__DIR__ . '/' . $book['cover_image']);
                            }
                            $cover_image = 'assets/uploads/books/' . $new_filename;
                        } else {
                            throw new Exception('Failed to upload cover image');
                        }
                    } else {
                        throw new Exception('Cover image size must be less than 5MB');
                    }
                } else {
                    throw new Exception('Invalid cover image format');
                }
            }
            
            // Update book
            $query = "UPDATE books SET 
                      isbn = :isbn,
                      title = :title,
                      revision_number = :revision_number,
                      published_date = :published_date,
                      publisher = :publisher,
                      cover_image = :cover_image,
                      description = :description,
                      page_count = :page_count,
                      language = :language,
                      total_copies = :total_copies,
                      available_copies = :available_copies
                      WHERE id = :id";
            
            // Calculate available copies adjustment
            $copies_difference = $total_copies - $book['total_copies'];
            $new_available = $book['available_copies'] + $copies_difference;
            
            // Ensure available copies doesn't go below 0
            if ($new_available < 0) {
                throw new Exception('Cannot reduce total copies below currently borrowed copies');
            }
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':isbn', $isbn);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':revision_number', $_POST['revision_number']);
            $stmt->bindParam(':published_date', $published_date);
            $stmt->bindParam(':publisher', $publisher);
            $stmt->bindParam(':cover_image', $cover_image);
            $stmt->bindParam(':description', $_POST['description']);
            $stmt->bindParam(':page_count', $_POST['page_count']);
            $stmt->bindParam(':language', $_POST['language']);
            $stmt->bindParam(':total_copies', $total_copies);
            $stmt->bindParam(':available_copies', $new_available);
            $stmt->bindParam(':id', $book_id);
            $stmt->execute();
            
            // Delete existing author relationships
            $query = "DELETE FROM book_authors WHERE book_id = :book_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':book_id', $book_id);
            $stmt->execute();
            
            // Insert new author relationships
            if (!empty($selected_authors)) {
                $query = "INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)";
                $stmt = $conn->prepare($query);
                foreach ($selected_authors as $author_id) {
                    // Skip temporary IDs (they should be handled differently)
                    if (strpos($author_id, 'temp_') === false && is_numeric($author_id)) {
                        $stmt->bindParam(':book_id', $book_id);
                        $stmt->bindParam(':author_id', $author_id);
                        $stmt->execute();
                    }
                }
            }
            
            // Delete existing genre relationships
            $query = "DELETE FROM book_genres WHERE book_id = :book_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':book_id', $book_id);
            $stmt->execute();
            
            // Insert new genre relationships
            if (!empty($selected_genres)) {
                $query = "INSERT INTO book_genres (book_id, genre_id) VALUES (:book_id, :genre_id)";
                $stmt = $conn->prepare($query);
                foreach ($selected_genres as $genre_id) {
                    // Skip temporary IDs
                    if (strpos($genre_id, 'temp_') === false && is_numeric($genre_id)) {
                        $stmt->bindParam(':book_id', $book_id);
                        $stmt->bindParam(':genre_id', $genre_id);
                        $stmt->execute();
                    }
                }
            }
            
            $conn->commit();
            $success = 'Book updated successfully!';
            
            // Refresh book data
            $stmt = $conn->prepare("SELECT b.*, 
                                   GROUP_CONCAT(DISTINCT a.id) as author_ids,
                                   GROUP_CONCAT(DISTINCT g.id) as genre_ids
                                   FROM books b
                                   LEFT JOIN book_authors ba ON b.id = ba.book_id
                                   LEFT JOIN authors a ON ba.author_id = a.id
                                   LEFT JOIN book_genres bg ON b.id = bg.book_id
                                   LEFT JOIN genres g ON bg.genre_id = g.id
                                   WHERE b.id = :id
                                   GROUP BY b.id");
            $stmt->bindParam(':id', $book_id);
            $stmt->execute();
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update current arrays
            $current_authors = $book['author_ids'] ? explode(',', $book['author_ids']) : [];
            $current_genres = $book['genre_ids'] ? explode(',', $book['genre_ids']) : [];
            
        } catch (Exception $e) {
            if ($transactionStarted) {
                $conn->rollBack();
            }
            $error = 'Error updating book: ' . $e->getMessage();
            error_log("Edit book error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
        /* Reuse styles from add-book.php */
        .add-book-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .page-header {
            background: linear-gradient(135deg, #8B0000, #330000);
            color: white;
            padding: 2rem;
            border-radius: 10px 10px 0 0;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            margin: 0;
            font-size: 2rem;
        }
        
        .page-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
        }
        
        .book-form {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }
        
        .form-section h3 {
            color: #8B0000;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .form-group label .required {
            color: #8B0000;
            margin-left: 0.2rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #8B0000;
            outline: none;
            box-shadow: 0 0 0 3px rgba(139,0,0,0.1);
        }
        
        .current-cover {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .current-cover img {
            width: 100px;
            height: 140px;
            object-fit: cover;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .cover-info {
            flex: 1;
        }
        
        .cover-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .cover-preview {
            max-width: 200px;
            margin: 1rem 0;
        }
        
        .cover-preview img {
            width: 100%;
            height: auto;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .cover-upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            background: #f9f9f9;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }
        
        .cover-upload-area:hover {
            border-color: #8B0000;
            background: #f5f5f5;
        }
        
        .selection-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.5rem;
        }
        
        .selection-item {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .selection-item:last-child {
            border-bottom: none;
        }
        
        .selection-item input[type="checkbox"] {
            width: auto;
            margin-right: 0.5rem;
        }
        
        .selection-item label {
            margin: 0;
            cursor: pointer;
            flex: 1;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        .btn-save {
            padding: 1rem 2rem;
            background: #8B0000;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-save:hover {
            background: #660000;
        }
        
        .btn-cancel {
            padding: 1rem 2rem;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .btn-cancel:hover {
            background: #545b62;
        }
        
        .btn-remove-image {
            padding: 0.5rem 1rem;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-remove-image:hover {
            background: #c82333;
        }
        
        .btn-remove-image:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info-text {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.3rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .current-cover {
                flex-direction: column;
                text-align: center;
            }
            
            .cover-actions {
                justify-content: center;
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
                    <li><a href="book-management.php" class="active">Book Management</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
                <div class="user-info">
                    <span>Welcome, <?php
                    echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <?php if(isset($_SESSION['user_photo']) && $_SESSION['user_photo']): ?>
                        <img src="<?php echo $_SESSION['user_photo']; ?>" alt="Profile" class="avatar">
                    <?php endif; ?>
                </div>
                <div class="hamburger">☰</div>
            </div>
        </nav>
    </header>

    <main>
        <div class="add-book-container">
            <div class="page-header">
                <h1>Edit Book</h1>
                <p>Update book information</p>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <div style="margin-top: 1rem;">
                        <a href="book-management.php" style="color: #155724; font-weight: bold;">Return to Book Management</a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if(!$success): ?>
            <form action="edit-book.php?id=<?php echo $book_id; ?>" method="POST" enctype="multipart/form-data" class="book-form" id="bookForm">
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3>Basic Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="isbn">ISBN <span class="required">*</span></label>
                            <input type="text" id="isbn" name="isbn" required placeholder="978-3-16-148410-0" value="<?php echo htmlspecialchars($book['isbn']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="title">Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" required placeholder="Book title" value="<?php echo htmlspecialchars($book['title']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="revision_number">Revision Number</label>
                            <input type="text" id="revision_number" name="revision_number" placeholder="2nd Edition, Revised" value="<?php echo htmlspecialchars($book['revision_number']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="published_date">Published Date <span class="required">*</span></label>
                            <input type="date" id="published_date" name="published_date" required value="<?php echo date('Y-m-d', strtotime($book['published_date'])); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="publisher">Publisher <span class="required">*</span></label>
                            <input type="text" id="publisher" name="publisher" required placeholder="Publisher name" value="<?php echo htmlspecialchars($book['publisher']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="language">Language</label>
                            <select id="language" name="language">
                                <option value="English" <?php echo $book['language'] == 'English' ? 'selected' : ''; ?>>English</option>
                                <option value="French" <?php echo $book['language'] == 'French' ? 'selected' : ''; ?>>French</option>
                                <option value="Spanish" <?php echo $book['language'] == 'Spanish' ? 'selected' : ''; ?>>Spanish</option>
                                <option value="German" <?php echo $book['language'] == 'German' ? 'selected' : ''; ?>>German</option>
                                <option value="Arabic" <?php echo $book['language'] == 'Arabic' ? 'selected' : ''; ?>>Arabic</option>
                                <option value="Other" <?php echo $book['language'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="page_count">Page Count</label>
                            <input type="number" id="page_count" name="page_count" min="1" placeholder="Number of pages" value="<?php echo htmlspecialchars($book['page_count']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="total_copies">Total Copies <span class="required">*</span></label>
                            <input type="number" id="total_copies" name="total_copies" min="<?php echo $book['total_copies'] - $book['available_copies']; ?>" value="<?php echo $book['total_copies']; ?>" required>
                            <div class="info-text">
                                Currently borrowed: <?php echo $book['total_copies'] - $book['available_copies']; ?> copies<br>
                                Available: <?php echo $book['available_copies']; ?> copies
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cover Image Section -->
                <div class="form-section">
                    <h3>Cover Image</h3>
                    
                    <?php if($book['cover_image']): ?>
                        <div class="current-cover" id="currentCoverContainer">
                            <img src="<?php echo $book['cover_image']; ?>" alt="Current cover">
                            <div class="cover-info">
                                <strong>Current Cover Image</strong>
                                <p class="info-text">Upload a new image to replace it, or click Remove to delete it.</p>
                                <div class="cover-actions">
                                    <button type="button" class="btn-remove-image" onclick="removeCoverImage()" id="removeCoverBtn">Remove Cover Image</button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="cover-upload-area" id="coverUploadArea">
                        <div class="upload-icon">📷</div>
                        <p>Upload new cover image (leave empty to keep current)</p>
                        <p><small>Supported formats: JPG, JPEG, PNG, GIF, WEBP (Max 5MB)</small></p>
                        <input type="file" id="cover_image" name="cover_image" accept="image/*" style="display: none;">
                        <button type="button" class="btn-primary" onclick="document.getElementById('cover_image').click()">Choose File</button>
                    </div>
                    
                    <div id="newCoverPreview" class="cover-preview" style="display: none;">
                        <h4>New Cover Preview:</h4>
                        <img src="" alt="New cover preview">
                        <button type="button" class="btn-remove-image" onclick="clearNewCover()" style="margin-top: 0.5rem;">Clear Selection</button>
                    </div>
                    
                    <!-- Hidden input for cover removal flag -->
                    <input type="hidden" name="remove_cover" id="removeCoverInput" value="0">
                </div>
                
                <!-- Authors Section -->
                <div class="form-section">
                    <h3>Authors <span class="required">*</span></h3>
                    
                    <div class="selection-list" id="authorsList">
                        <?php foreach($authors as $author): ?>
                        <div class="selection-item">
                            <input type="checkbox" name="authors[]" value="<?php echo $author['id']; ?>" 
                                   id="author_<?php echo $author['id']; ?>"
                                   <?php echo in_array($author['id'], $current_authors) ? 'checked' : ''; ?>>
                            <label for="author_<?php echo $author['id']; ?>"><?php echo htmlspecialchars($author['name']); ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="info-text" style="margin-top: 0.5rem;">
                        Select at least one author. To add new authors, use the Add Book page.
                    </div>
                </div>
                
                <!-- Genres Section -->
                <div class="form-section">
                    <h3>Genres <span class="required">*</span></h3>
                    
                    <div class="selection-list" id="genresList">
                        <?php foreach($genres as $genre): ?>
                        <div class="selection-item">
                            <input type="checkbox" name="genres[]" value="<?php echo $genre['id']; ?>" 
                                   id="genre_<?php echo $genre['id']; ?>"
                                   <?php echo in_array($genre['id'], $current_genres) ? 'checked' : ''; ?>>
                            <label for="genre_<?php echo $genre['id']; ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="info-text" style="margin-top: 0.5rem;">
                        Select at least one genre. To add new genres, use the Add Book page.
                    </div>
                </div>
                
                <!-- Description Section -->
                <div class="form-section">
                    <h3>Description</h3>
                    
                    <div class="form-group">
                        <label for="description">Book Description</label>
                        <textarea id="description" name="description" rows="6" placeholder="Enter book description, summary, or notes..."><?php echo htmlspecialchars($book['description']); ?></textarea>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="book-management.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save" id="submitBtn">Update Book</button>
                </div>
            </form>
            <?php endif; ?>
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

    <script>
        // Track if cover is being removed
        let coverRemoved = false;
        
        // Handle file selection
        document.getElementById('cover_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('newCoverPreview');
                    const img = preview.querySelector('img');
                    img.src = e.target.result;
                    preview.style.display = 'block';
                    
                    // If we had marked for removal, undo that
                    if (coverRemoved) {
                        coverRemoved = false;
                        document.getElementById('removeCoverInput').value = '0';
                        document.getElementById('removeCoverBtn').disabled = false;
                    }
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Remove cover image function
        function removeCoverImage() {
            if (confirm('Are you sure you want to remove the cover image?')) {
                coverRemoved = true;
                document.getElementById('removeCoverInput').value = '1';
                document.getElementById('currentCoverContainer').style.display = 'none';
                document.getElementById('removeCoverBtn').disabled = true;
                
                // Clear any selected file
                document.getElementById('cover_image').value = '';
                document.getElementById('newCoverPreview').style.display = 'none';
            }
        }
        
        // Clear new cover selection
        function clearNewCover() {
            document.getElementById('cover_image').value = '';
            document.getElementById('newCoverPreview').style.display = 'none';
        }
        
        // Form validation
        document.getElementById('bookForm').addEventListener('submit', function(e) {
            const authorsChecked = document.querySelectorAll('input[name="authors[]"]:checked').length > 0;
            const genresChecked = document.querySelectorAll('input[name="genres[]"]:checked').length > 0;
            
            if (!authorsChecked) {
                e.preventDefault();
                alert('Please select at least one author');
                return false;
            }
            
            if (!genresChecked) {
                e.preventDefault();
                alert('Please select at least one genre');
                return false;
            }
            
            // Validate total copies
            const totalCopies = document.getElementById('total_copies').value;
            const minCopies = document.getElementById('total_copies').min;
            
            if (totalCopies < minCopies) {
                e.preventDefault();
                alert('Total copies cannot be less than the number of currently borrowed copies (' + minCopies + ')');
                return false;
            }
            
            // Disable submit button to prevent double submission
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').textContent = 'Updating...';
            
            return true;
        });
    </script>
</body>
</html>