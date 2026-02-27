// Mobile menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');
    
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
    }
    
    // Tab switching
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Remove active class from all buttons and contents
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to current button and content
            this.classList.add('active');
            document.getElementById(tabId + '-tab').classList.add('active');
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });
});

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
            
            // Create or show error message
            let errorMsg = input.parentNode.querySelector('.error-message');
            if (!errorMsg) {
                errorMsg = document.createElement('span');
                errorMsg.className = 'error-message';
                errorMsg.textContent = 'This field is required';
                input.parentNode.appendChild(errorMsg);
            }
        } else {
            input.classList.remove('error');
            const errorMsg = input.parentNode.querySelector('.error-message');
            if (errorMsg) {
                errorMsg.remove();
            }
        }
    });
    
    return isValid;
}

// Profile photo preview
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview').querySelector('img');
            preview.src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Book search with AJAX
let searchTimeout;
function searchBooks() {
    clearTimeout(searchTimeout);
    
    searchTimeout = setTimeout(() => {
        const searchInput = document.getElementById('bookSearch');
        const genreFilter = document.getElementById('genreFilter');
        
        if (searchInput && searchInput.value.length >= 2) {
            fetch(`api/search-books.php?q=${encodeURIComponent(searchInput.value)}&genre=${genreFilter ? genreFilter.value : ''}`)
                .then(response => response.json())
                .then(data => {
                    updateBooksTable(data);
                })
                .catch(error => console.error('Error:', error));
        }
    }, 300);
}

function updateBooksTable(books) {
    const tbody = document.querySelector('#booksTable tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    books.forEach(book => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                ${book.cover_image ? 
                    `<img src="${book.cover_image}" alt="Cover" class="table-cover">` : 
                    '<div class="no-cover-small">📖</div>'}
            </td>
            <td>${escapeHtml(book.title)}</td>
            <td>${escapeHtml(book.authors)}</td>
            <td>${book.isbn}</td>
            <td>${escapeHtml(book.publisher)}</td>
            <td>${book.total_copies}</td>
            <td>
                <span class="badge ${book.available_copies > 0 ? 'available' : 'unavailable'}">
                    ${book.available_copies}
                </span>
            </td>
            <td class="actions">
                <a href="edit-book.php?id=${book.id}" class="btn-small">Edit</a>
                <button onclick="deleteBook(${book.id})" class="btn-small btn-danger">Delete</button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
function deleteBook(id) {
    if (confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
        fetch('api/delete-book.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Book deleted successfully');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the book');
        });
    }
}