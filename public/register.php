<?php
/**
 * Registration Page
 * Handles new user registration
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '', 'email');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            try {
                $pdo = getDBConnection();
                
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $error = 'Username or email already exists.';
                } else {
                    // Create new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
                    $stmt->execute([$username, $email, $hashed_password]);
                    
                    $success = 'Registration successful! You can now login.';
                    header('Location: login.php?registered=1');
                    exit;
                }
            } catch (PDOException $e) {
                $error = 'Registration failed. Please try again.';
                error_log("Registration error: " . $e->getMessage());
            }
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h2>Register</h2>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo escape($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo escape($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="register.php" id="registerForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required 
                       value="<?php echo escape($_POST['username'] ?? ''); ?>">
                <span class="error-message" id="username-error"></span>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo escape($_POST['email'] ?? ''); ?>">
                <span class="error-message" id="email-error"></span>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
                <span class="error-message" id="password-error"></span>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <span class="error-message" id="confirm-password-error"></span>
            </div>
            
            <button type="submit" class="btn btn-primary">Register</button>
        </form>
        
        <p class="auth-link">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<script>
// Live form validation using Ajax
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registerForm');
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    // Check username availability
    usernameInput.addEventListener('blur', function() {
        const username = this.value.trim();
        if (username.length >= 3) {
            checkUsernameAvailability(username);
        }
    });
    
    // Check email availability
    emailInput.addEventListener('blur', function() {
        const email = this.value.trim();
        if (email.includes('@')) {
            checkEmailAvailability(email);
        }
    });
    
    // Password strength validation
    passwordInput.addEventListener('input', function() {
        validatePassword(this.value);
    });
    
    // Confirm password match
    confirmPasswordInput.addEventListener('input', function() {
        validatePasswordMatch();
    });
    
    function checkUsernameAvailability(username) {
        fetch('ajax_check_username.php?username=' + encodeURIComponent(username))
            .then(response => response.json())
            .then(data => {
                const errorEl = document.getElementById('username-error');
                if (data.exists) {
                    errorEl.textContent = 'Username already taken';
                    errorEl.style.display = 'block';
                } else {
                    errorEl.textContent = '';
                    errorEl.style.display = 'none';
                }
            });
    }
    
    function checkEmailAvailability(email) {
        fetch('ajax_check_email.php?email=' + encodeURIComponent(email))
            .then(response => response.json())
            .then(data => {
                const errorEl = document.getElementById('email-error');
                if (data.exists) {
                    errorEl.textContent = 'Email already registered';
                    errorEl.style.display = 'block';
                } else {
                    errorEl.textContent = '';
                    errorEl.style.display = 'none';
                }
            });
    }
    
    function validatePassword(password) {
        const errorEl = document.getElementById('password-error');
        if (password.length < 6) {
            errorEl.textContent = 'Password must be at least 6 characters';
            errorEl.style.display = 'block';
        } else {
            errorEl.textContent = '';
            errorEl.style.display = 'none';
        }
    }
    
    function validatePasswordMatch() {
        const errorEl = document.getElementById('confirm-password-error');
        if (passwordInput.value !== confirmPasswordInput.value) {
            errorEl.textContent = 'Passwords do not match';
            errorEl.style.display = 'block';
        } else {
            errorEl.textContent = '';
            errorEl.style.display = 'none';
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
