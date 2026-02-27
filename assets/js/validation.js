// Password strength checker
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });
    }
    
    if (confirmInput && passwordInput) {
        confirmInput.addEventListener('input', function() {
            checkPasswordMatch(passwordInput.value, this.value);
        });
    }
    
    // Register form validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (!validateRegistration()) {
                e.preventDefault();
            }
        });
    }
});

function checkPasswordStrength(password) {
    const strengthIndicator = document.getElementById('password-strength');
    if (!strengthIndicator) {
        // Create strength indicator if it doesn't exist
        const passwordGroup = document.querySelector('#password').parentNode;
        const indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.className = 'password-strength';
        passwordGroup.appendChild(indicator);
    }
    
    const indicator = document.getElementById('password-strength');
    
    // Calculate strength
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    // Update indicator
    const strengths = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    const colors = ['#e74c3c', '#e67e22', '#f1c40f', '#3498db', '#27ae60'];
    
    indicator.textContent = 'Strength: ' + strengths[strength - 1] || 'Very Weak';
    indicator.style.color = colors[strength - 1] || '#e74c3c';
}

function checkPasswordMatch(password, confirm) {
    const matchIndicator = document.getElementById('password-match');
    if (!matchIndicator) {
        const confirmGroup = document.querySelector('#confirm_password').parentNode;
        const indicator = document.createElement('div');
        indicator.id = 'password-match';
        indicator.className = 'password-match';
        confirmGroup.appendChild(indicator);
    }
    
    const indicator = document.getElementById('password-match');
    
    if (password === confirm) {
        indicator.textContent = '✓ Passwords match';
        indicator.style.color = '#27ae60';
        return true;
    } else {
        indicator.textContent = '✗ Passwords do not match';
        indicator.style.color = '#e74c3c';
        return false;
    }
}

function validateRegistration() {
    let isValid = true;
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const firstName = document.getElementById('first_name');
    const lastName = document.getElementById('last_name');
    
    // Email validation
    if (email && !validateEmail(email.value)) {
        showError(email, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Password validation
    if (password && password.value.length < 8) {
        showError(password, 'Password must be at least 8 characters long');
        isValid = false;
    }
    
    // Password match
    if (password && confirm && password.value !== confirm.value) {
        showError(confirm, 'Passwords do not match');
        isValid = false;
    }
    
    // Name validation
    if (firstName && firstName.value.length < 2) {
        showError(firstName, 'First name must be at least 2 characters');
        isValid = false;
    }
    
    if (lastName && lastName.value.length < 2) {
        showError(lastName, 'Last name must be at least 2 characters');
        isValid = false;
    }
    
    return isValid;
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showError(input, message) {
    input.classList.add('error');
    
    let errorMsg = input.parentNode.querySelector('.error-message');
    if (!errorMsg) {
        errorMsg = document.createElement('span');
        errorMsg.className = 'error-message';
        input.parentNode.appendChild(errorMsg);
    }
    
    errorMsg.textContent = message;
}