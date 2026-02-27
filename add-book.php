<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireLibrarian();

$database = new Database();
$conn = $database->getConnection();

$success = '';
$error = '';

// Get all authors and genres for dropdowns
$authors = $conn->query("SELECT * FROM authors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$genres = $conn->query("SELECT * FROM genres ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required fields
    $isbn = trim($_POST['isbn'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $published_date = $_POST['published_date'] ?? '';
    $publisher = trim($_POST['publisher'] ?? '');
    $total_copies = intval($_POST['total_copies'] ?? 1);
    $selected_authors = $_POST['authors'] ?? [];
    $selected_genres = $_POST['genres'] ?? [];
    
    if (empty($isbn) || empty($title) || empty($published_date) || empty($publisher)) {
        $error = 'Please fill in all required fields';
    } elseif (empty($selected_authors)) {
        $error = 'Please select at least one author';
    } elseif (empty($selected_genres)) {
        $error = 'Please select at least one genre';
    } else {
        try {
            $conn->beginTransaction();
            
            // Handle cover image upload
            $cover_image = null;
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $filename = $_FILES['cover_image']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    if ($_FILES['cover_image']['size'] <= 5 * 1024 * 1024) { // 5MB max
                        
                        $upload_dir = __DIR__ . '/assets/uploads/books/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $new_filename = 'book_' . uniqid() . '.' . $ext;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path)) {
                            $cover_image = 'assets/uploads/books/' . $new_filename;
                        } else {
                            throw new Exception('Failed to upload cover image');
                        }
                    } else {
                        throw new Exception('Cover image size must be less than 5MB');
                    }
                } else {
                    throw new Exception('Invalid cover image format. Allowed: jpg, jpeg, png, gif, webp');
                }
            }
            
            // Insert book
            $query = "INSERT INTO books (isbn, title, revision_number, published_date, publisher, 
                      cover_image, description, page_count, language, total_copies, available_copies, added_by) 
                      VALUES (:isbn, :title, :revision_number, :published_date, :publisher, 
                      :cover_image, :description, :page_count, :language, :total_copies, :total_copies, :added_by)";
            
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
            $stmt->bindParam(':added_by', $_SESSION['user_id']);
            $stmt->execute();
            
            $book_id = $conn->lastInsertId();
            
            // Insert authors
            $query = "INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)";
            $stmt = $conn->prepare($query);
            foreach ($selected_authors as $author_id) {
                $stmt->bindParam(':book_id', $book_id);
                $stmt->bindParam(':author_id', $author_id);
                $stmt->execute();
            }
            
            // Insert genres
            $query = "INSERT INTO book_genres (book_id, genre_id) VALUES (:book_id, :genre_id)";
            $stmt = $conn->prepare($query);
            foreach ($selected_genres as $genre_id) {
                $stmt->bindParam(':book_id', $book_id);
                $stmt->bindParam(':genre_id', $genre_id);
                $stmt->execute();
            }
            
            // Handle new author if provided
            if (!empty($_POST['new_author'])) {
                $new_author = trim($_POST['new_author']);
                $query = "INSERT INTO authors (name) VALUES (:name)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':name', $new_author);
                $stmt->execute();
                $author_id = $conn->lastInsertId();
                
                // Link new author to book
                $query = "INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':book_id', $book_id);
                $stmt->bindParam(':author_id', $author_id);
                $stmt->execute();
            }
            
            // Handle new genre if provided
            if (!empty($_POST['new_genre'])) {
                $new_genre = trim($_POST['new_genre']);
                $query = "INSERT INTO genres (name) VALUES (:name)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':name', $new_genre);
                $stmt->execute();
                $genre_id = $conn->lastInsertId();
                
                // Link new genre to book
                $query = "INSERT INTO book_genres (book_id, genre_id) VALUES (:book_id, :genre_id)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':book_id', $book_id);
                $stmt->bindParam(':genre_id', $genre_id);
                $stmt->execute();
            }
            
            $conn->commit();
            $success = 'Book added successfully!';
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'Error adding book: ' . $e->getMessage();
            error_log("Add book error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book - Mewar International University Library</title>
    <link rel="stylesheet" href="assets/css/style.css">
	    <link rel="stylesheet" href="assets/css/style2.css">

    <style>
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
        
        .form-group input.error,
        .form-group select.error {
            border-color: #dc3545;
        }
        
        .form-group small {
            display: block;
            margin-top: 0.3rem;
            color: #666;
            font-size: 0.85rem;
        }
        
        .cover-upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            background: #f9f9f9;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 1rem;
        }
        
        .cover-upload-area:hover {
            border-color: #8B0000;
            background: #f5f5f5;
        }
        
        .cover-upload-area.dragover {
            border-color: #8B0000;
            background: #f0f0f0;
        }
        
        .cover-preview {
            max-width: 200px;
            max-height: 280px;
            margin: 1rem auto;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .cover-preview img {
            width: 100%;
            height: auto;
            border-radius: 5px;
        }
        
        .upload-icon {
            font-size: 3rem;
            color: #8B0000;
            margin-bottom: 1rem;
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
        
        .add-new-item {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .add-new-item input {
            width: calc(100% - 100px);
            display: inline-block;
            margin-right: 0.5rem;
        }
        
        .btn-add-new {
            padding: 0.75rem 1rem;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-add-new:hover {
            background: #218838;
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
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn-save, .btn-cancel {
                width: 100%;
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
                    <li><a href="book-management.php" class="active">Book Management</a></li>
                    <li><a href="profile.php">Profile</a></li>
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
        <div class="add-book-container">
            <div class="page-header">
                <h1>Add New Book</h1>
                <p>Add a new book to the library collection</p>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form action="add-book.php" method="POST" enctype="multipart/form-data" class="book-form" id="bookForm">
                <!-- Basic Information Section -->
                <div class="form-section">
                    <h3>Basic Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="isbn">ISBN <span class="required">*</span></label>
                            <input type="text" id="isbn" name="isbn" required placeholder="978-3-16-148410-0" value="<?php echo isset($_POST['isbn']) ? htmlspecialchars($_POST['isbn']) : ''; ?>">
                            <small>International Standard Book Number</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="title">Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" required placeholder="Book title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="revision_number">Revision Number</label>
                            <input type="text" id="revision_number" name="revision_number" placeholder="2nd Edition, Revised" value="<?php echo isset($_POST['revision_number']) ? htmlspecialchars($_POST['revision_number']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="published_date">Published Date <span class="required">*</span></label>
                            <input type="date" id="published_date" name="published_date" required value="<?php echo isset($_POST['published_date']) ? htmlspecialchars($_POST['published_date']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="publisher">Publisher <span class="required">*</span></label>
                            <input type="text" id="publisher" name="publisher" required placeholder="Publisher name" value="<?php echo isset($_POST['publisher']) ? htmlspecialchars($_POST['publisher']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="language">Language</label>
                            <select id="language" name="language">
                                <option value="English" <?php echo (isset($_POST['language']) && $_POST['language'] == 'English') ? 'selected' : ''; ?>>English</option>
                                <option value="French" <?php echo (isset($_POST['language']) && $_POST['language'] == 'French') ? 'selected' : ''; ?>>French</option>
                                <option value="Spanish" <?php echo (isset($_POST['language']) && $_POST['language'] == 'Spanish') ? 'selected' : ''; ?>>Spanish</option>
                                <option value="German" <?php echo (isset($_POST['language']) && $_POST['language'] == 'German') ? 'selected' : ''; ?>>German</option>
                                <option value="Arabic" <?php echo (isset($_POST['language']) && $_POST['language'] == 'Arabic') ? 'selected' : ''; ?>>Arabic</option>
                                <option value="Other" <?php echo (isset($_POST['language']) && $_POST['language'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="page_count">Page Count</label>
                            <input type="number" id="page_count" name="page_count" min="1" placeholder="Number of pages" value="<?php echo isset($_POST['page_count']) ? htmlspecialchars($_POST['page_count']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="total_copies">Total Copies <span class="required">*</span></label>
                            <input type="number" id="total_copies" name="total_copies" min="1" value="<?php echo isset($_POST['total_copies']) ? htmlspecialchars($_POST['total_copies']) : '1'; ?>" required>
                        </div>
                    </div>
                </div>
                
                <!-- Cover Image Section -->
                <div class="form-section">
                    <h3>Cover Image</h3>
                    
                    <div class="cover-upload-area" id="coverUploadArea">
                        <div class="upload-icon">📷</div>
                        <p>Drag & drop cover image here or click to browse</p>
                        <p><small>Supported formats: JPG, JPEG, PNG, GIF, WEBP (Max 5MB)</small></p>
                        <input type="file" id="cover_image" name="cover_image" accept="image/*" style="display: none;">
                        <button type="button" class="btn-primary" onclick="document.getElementById('cover_image').click()">Choose File</button>
                    </div>
                    
                    <div id="coverPreview" class="cover-preview" style="display: none;">
                        <img src="" alt="Cover preview">
                    </div>
                </div>
                
                <!-- Authors Section -->
                <div class="form-section">
                    <h3>Authors <span class="required">*</span></h3>
                    
                    <div class="selection-list" id="authorsList">
                        <?php foreach($authors as $author): ?>
                        <div class="selection-item">
                            <input type="checkbox" name="authors[]" value="<?php echo $author['id']; ?>" id="author_<?php echo $author['id']; ?>">
                            <label for="author_<?php echo $author['id']; ?>"><?php echo htmlspecialchars($author['name']); ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="add-new-item">
                        <h4>Add New Author</h4>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" id="new_author" name="new_author" placeholder="Enter author name">
                            <button type="button" class="btn-add-new" onclick="addNewAuthor()">Add</button>
                        </div>
                    </div>
                </div>
                
                <!-- Genres Section -->
                <div class="form-section">
                    <h3>Genres <span class="required">*</span></h3>
                    
                    <div class="selection-list" id="genresList">
                        <?php foreach($genres as $genre): ?>
                        <div class="selection-item">
                            <input type="checkbox" name="genres[]" value="<?php echo $genre['id']; ?>" id="genre_<?php echo $genre['id']; ?>">
                            <label for="genre_<?php echo $genre['id']; ?>"><?php echo htmlspecialchars($genre['name']); ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="add-new-item">
                        <h4>Add New Genre</h4>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="text" id="new_genre" name="new_genre" placeholder="Enter genre name">
                            <button type="button" class="btn-add-new" onclick="addNewGenre()">Add</button>
                        </div>
                    </div>
                </div>
                
                <!-- Description Section -->
                <div class="form-section">
                    <h3>Description</h3>
                    
                    <div class="form-group">
                        <label for="description">Book Description</label>
                        <textarea id="description" name="description" rows="6" placeholder="Enter book description, summary, or notes..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="book-management.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save" id="submitBtn">Add Book</button>
                </div>
            </form>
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
        // Cover image upload preview
        document.getElementById('cover_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('coverPreview');
                    const img = preview.querySelector('img');
                    img.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Drag and drop functionality
        const dropArea = document.getElementById('coverUploadArea');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropArea.classList.add('dragover');
        }
        
        function unhighlight() {
            dropArea.classList.remove('dragover');
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            document.getElementById('cover_image').files = files;
            
            if (files.length > 0) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('coverPreview');
                    const img = preview.querySelector('img');
                    img.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(files[0]);
            }
        }
        
        // Add new author dynamically
        function addNewAuthor() {
            const input = document.getElementById('new_author');
            const name = input.value.trim();
            
            if (name) {
                // Create temporary ID
                const tempId = 'temp_' + Date.now();
                
                // Add to authors list
                const authorsList = document.getElementById('authorsList');
                const div = document.createElement('div');
                div.className = 'selection-item';
                div.innerHTML = `
                    <input type="checkbox" name="authors[]" value="${tempId}" id="${tempId}" checked disabled>
                    <label for="${tempId}">${name} (will be created)</label>
                `;
                authorsList.appendChild(div);
                
                // Clear input
                input.value = '';
            }
        }
        
        // Add new genre dynamically
        function addNewGenre() {
            const input = document.getElementById('new_genre');
            const name = input.value.trim();
            
            if (name) {
                // Create temporary ID
                const tempId = 'temp_' + Date.now();
                
                // Add to genres list
                const genresList = document.getElementById('genresList');
                const div = document.createElement('div');
                div.className = 'selection-item';
                div.innerHTML = `
                    <input type="checkbox" name="genres[]" value="${tempId}" id="${tempId}" checked disabled>
                    <label for="${tempId}">${name} (will be created)</label>
                `;
                genresList.appendChild(div);
                
                // Clear input
                input.value = '';
            }
        }
        
        // Form validation
        document.getElementById('bookForm').addEventListener('submit', function(e) {
            const authorsChecked = document.querySelectorAll('input[name="authors[]"]:checked').length > 0;
            const genresChecked = document.querySelectorAll('input[name="genres[]"]:checked').length > 0;
            
            if (!authorsChecked) {
                e.preventDefault();
                alert('Please select at least one author');
            } else if (!genresChecked) {
                e.preventDefault();
                alert('Please select at least one genre');
            }
        });
    </script>
</body>
</html>