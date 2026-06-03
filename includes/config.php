<?php
// ===== SESSION CONFIGURATION (MUST BE SET BEFORE SESSION_START) =====
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');

// Now start the session
session_start();

// ===== DATABASE CONFIGURATION =====
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'truthcheck_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ===== SITE CONFIGURATION =====
define('SITE_NAME', 'Truth Check');
define('BASE_URL', 'http://localhost/truthcheck/');   // change in production
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/truthcheck/assets/uploads/');
define('UPLOAD_URL', BASE_URL . 'assets/uploads/');

// Create uploads directory if it doesn't exist
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}

// Email configuration
define('ADMIN_EMAIL', 'a0123nusha@gmail.com'); // your email

// ========== HELPER FUNCTIONS ==========

// CSRF token functions
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Safe HTML escaping (use this in all output instead of htmlspecialchars directly)
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// (Optional) Keep sanitize for backward compatibility, but prefer prepared statements
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Authentication helpers
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

// Email sending (placeholder – consider switching to PHPMailer later)
function sendEmail($to, $subject, $message) {
    $headers = "From: " . ADMIN_EMAIL . "\r\n";
    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    return mail($to, $subject, $message, $headers);
}

// Reaction helpers
function getReactionCounts($report_id) {
    global $conn;
    $sql = "SELECT 
                SUM(CASE WHEN reaction_type = 'like' THEN 1 ELSE 0 END) as likes,
                SUM(CASE WHEN reaction_type = 'dislike' THEN 1 ELSE 0 END) as dislikes
            FROM reactions WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function userReaction($report_id, $user_id) {
    global $conn;
    $sql = "SELECT reaction_type FROM reactions WHERE report_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $report_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['reaction_type'];
    }
    return null;
}

// Prevent browser caching for protected pages
function preventCache() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
}

// Get or create a generic "Deleted User" for reassigning reports/comments
function getDeletedUserId($conn) {
    // Try to find existing "deleted_user" account
    $sql = "SELECT id FROM users WHERE username = 'deleted_user' LIMIT 1";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['id'];
    }
    
    // Create a new generic user for deleted accounts
    $username = 'deleted_user';
    $email = 'deleted_user@example.com';
    $password = password_hash(uniqid(), PASSWORD_DEFAULT); // random, never used for login
    $role = 'user';
    
    // Ensure email is unique; if it already exists, append timestamp
    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $checkEmail->store_result();
    if ($checkEmail->num_rows > 0) {
        $email = 'deleted_user_' . time() . '@example.com';
    }
    $checkEmail->close();
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssss", $username, $email, $password, $role);
    if ($stmt->execute()) {
        return $conn->insert_id;
    } else {
        // If creation fails, throw exception
        throw new Exception("Failed to create generic deleted user account.");
    }
}
?>