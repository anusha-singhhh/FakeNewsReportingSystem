<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$page_title = 'Register';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token check
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($fullname) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($fullname) < 6) {
        $error = 'Full name must be at least 6 characters long';
    } elseif (!preg_match('/^[a-zA-Z ]+$/', $fullname)) {
        $error = 'Full name can only contain letters and spaces';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $error = 'Password must contain at least one letter, one number, and one special character';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $fullname, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("sss", $fullname, $email, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $success = 'Registration successful! You can now login.';
                
                $subject = "Welcome to " . SITE_NAME;
                $message = "<h2>Welcome to " . SITE_NAME . "!</h2>
                           <p>Dear $fullname,</p>
                           <p>Thank you for registering with us. You can now help fight misinformation by reporting suspicious news.</p>
                           <p>Best regards,<br>" . SITE_NAME . " Team</p>";
                sendEmail($email, $subject, $message);
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
    /* Register Page Styles - Matching Login Page */
    body {
        background: linear-gradient(135deg, #C9A227 0%, #FFE8B5 50%, #FFFFFF 100%) !important;
        background-attachment: fixed !important;
        min-height: 100vh;
    }
    
    .register-container {
        min-height: 85vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    
    .register-card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border-radius: 32px;
        padding: 50px 45px;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.5);
        transition: transform 0.3s ease;
        position: relative;
        z-index: 1;
    }
    
    .register-card:hover {
        transform: translateY(-5px);
    }
    
    .register-card h2 {
        color: #C9A227;
        text-align: center;
        margin-bottom: 12px;
        font-size: 2rem;
        font-weight: 700;
    }
    
    .register-card .subtitle {
        text-align: center;
        color: #666;
        margin-bottom: 35px;
        font-size: 0.95rem;
    }
    
    .form-group {
        margin-bottom: 22px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .form-group label i {
        margin-right: 6px;
        color: #C9A227;
    }
    
    .form-group input {
        width: 100%;
        padding: 14px 18px;
        background: #f8f9fa;
        border: 2px solid #e9ecef;
        border-radius: 16px;
        font-size: 1rem;
        color: #333;
        transition: all 0.3s;
        font-family: inherit;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #C9A227;
        background: white;
        box-shadow: 0 0 0 4px rgba(201, 162, 39, 0.1);
    }
    
    .form-group input::placeholder {
        color: #adb5bd;
        font-weight: 400;
    }
    
    .btn-register {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #C9A227 0%, #E6B422 100%);
        color: white;
        border: none;
        border-radius: 40px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 15px rgba(201, 162, 39, 0.3);
    }
    
    .btn-register:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(201, 162, 39, 0.4);
        background: linear-gradient(135deg, #E6B422 0%, #C9A227 100%);
    }
    
    .error-message {
        background: #fee2e2;
        color: #dc2626;
        padding: 12px 16px;
        border-radius: 16px;
        margin-bottom: 25px;
        text-align: center;
        border-left: 4px solid #dc2626;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        justify-content: center;
    }
    
    .success-message {
        background: #d1fae5;
        color: #065f46;
        padding: 12px 16px;
        border-radius: 16px;
        margin-bottom: 25px;
        text-align: center;
        border-left: 4px solid #10b981;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        justify-content: center;
    }
    
    .login-link {
        text-align: center;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
        color: #666;
        font-size: 0.9rem;
    }
    
    .login-link a {
        color: #C9A227;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .login-link a:hover {
        text-decoration: underline;
        color: #E6B422;
    }
    
    .success-link {
        display: inline-block;
        background: #C9A227;
        color: #0A192F;
        padding: 12px 30px;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
        margin-top: 15px;
    }
    
    .success-link:hover {
        background: #E6B422;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(201, 162, 39, 0.3);
    }
    
    /* Password strength indicator */
    .password-strength {
        margin-top: 8px;
        font-size: 0.75rem;
    }
    
    .strength-weak { color: #dc2626; }
    .strength-medium { color: #f59e0b; }
    .strength-strong { color: #10b981; }
    
    @media (max-width: 768px) {
        .register-card {
            padding: 35px 25px;
            margin: 0 15px;
        }
        .register-card h2 {
            font-size: 1.6rem;
        }
        .form-group input {
            padding: 12px 16px;
        }
    }
</style>

<?php
// Close the container that was opened in header.php
echo '</div></main>';
?>

<div class="register-container">
    <div class="register-card">
        <h2><i class="fas fa-user-plus"></i> Create Account</h2>
        <div class="subtitle">Join <?php echo SITE_NAME; ?> and fight misinformation</div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <div class="text-center">
                <a href="login.php" class="success-link">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" id="fullname" name="fullname" required 
                           value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>"
                           minlength="6" pattern="[a-zA-Z ]+" 
                           placeholder="Enter your full name"
                           title="Full name must be at least 6 characters and contain only letters and spaces">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address *</label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="Enter your email address">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password *</label>
                    <input type="password" id="password" name="password" required minlength="8"
                           pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" 
                           placeholder="Create a strong password"
                           title="Password must be at least 8 characters and include at least one letter, one number, and one special character">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           placeholder="Confirm your password">
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="fas fa-arrow-right"></i> Create Account
                </button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Password strength indicator
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (password.match(/[A-Za-z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^A-Za-z0-9]/)) strength++;
            
            let strengthText = '';
            let strengthClass = '';
            
            if (strength <= 2) {
                strengthText = 'Weak';
                strengthClass = 'strength-weak';
            } else if (strength === 3) {
                strengthText = 'Medium';
                strengthClass = 'strength-medium';
            } else {
                strengthText = 'Strong';
                strengthClass = 'strength-strong';
            }
            
            // Remove existing strength indicator
            const existingIndicator = document.querySelector('.password-strength');
            if (existingIndicator) existingIndicator.remove();
            
            // Add new strength indicator
            if (password.length > 0) {
                const indicator = document.createElement('div');
                indicator.className = `password-strength ${strengthClass}`;
                indicator.innerHTML = `Password strength: ${strengthText}`;
                passwordInput.parentNode.appendChild(indicator);
            }
        });
    }
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>