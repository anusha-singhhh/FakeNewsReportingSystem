<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$page_title = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token verification
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username/email and password';
    } else {
        $sql = "SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role'] = $row['role'];
                
                redirect('index.php');
            } else {
                $error = 'Invalid password';
            }
        } else {
            $error = 'User not found';
        }
    }
}

include 'includes/header.php';
?>

<style>
    /* Login Page Styles - Modern Gradient Design */
    body {
        background: linear-gradient(135deg, #C9A227 0%, #FFE8B5 50%, #FFFFFF 100%) !important;
        background-attachment: fixed !important;
        min-height: 100vh;
    }
    
    .login-container {
        min-height: 85vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    
    .login-card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border-radius: 32px;
        padding: 50px 45px;
        width: 100%;
        max-width: 440px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.5);
        transition: transform 0.3s ease;
    }
    
    .login-card:hover {
        transform: translateY(-5px);
    }
    
    .login-card h2 {
        color: #C9A227;
        text-align: center;
        margin-bottom: 12px;
        font-size: 2rem;
        font-weight: 700;
    }
    
    .login-card .subtitle {
        text-align: center;
        color: #666;
        margin-bottom: 35px;
        font-size: 0.95rem;
    }
    
    .form-group {
        margin-bottom: 25px;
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
    
    .btn-login {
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
    
    .btn-login:hover {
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
    
    .register-link {
        text-align: center;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
        color: #666;
        font-size: 0.9rem;
    }
    
    .register-link a {
        color: #C9A227;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .register-link a:hover {
        text-decoration: underline;
        color: #E6B422;
    }
    
    /* Decorative Elements */
    .login-card::before {
        content: '';
        position: absolute;
        top: -10px;
        left: -10px;
        right: -10px;
        bottom: -10px;
        background: linear-gradient(135deg, rgba(201,162,39,0.1), rgba(255,255,255,0));
        border-radius: 40px;
        z-index: -1;
        pointer-events: none;
    }
    
    .login-card {
        position: relative;
        z-index: 1;
    }
    
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
    }
    
    @media (max-width: 768px) {
        .login-card {
            padding: 35px 25px;
            margin: 0 15px;
        }
        .login-card h2 {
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

<div class="login-container">
    <div class="login-card">
        <h2><i class="fas fa-shield-alt"></i> Welcome Back</h2>
        <div class="subtitle">Login to your <?php echo SITE_NAME; ?> account</div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label><i class="fas fa-user"></i> Username or Email</label>
                <input type="text" name="username" required
                       value="<?php echo isset($_POST['username']) ? e($_POST['username']) : ''; ?>"
                       placeholder="Enter your username or email">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" required
                       placeholder="Enter your password">
            </div>
            
            <button type="submit" class="btn-login">
                <i class="fas fa-arrow-right"></i> Login
            </button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Create an account</a>
        </div>
    </div>
</div>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>