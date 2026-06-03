<?php
/**
 * Helper functions for Truth Check
 */

// Prevent direct access
if (!defined('BASE_URL')) {
    define('BASE_URL', '/truthcheck/'); // adjust if needed
}

/**
 * Escape HTML output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize user input
 */
function sanitize($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Get user role from session
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? 'user';
}

/**
 * Get reaction counts for a report
 */
function getReactionCounts($report_id) {
    global $conn;
    $likes = 0;
    $dislikes = 0;

    $stmt = $conn->prepare("SELECT reaction_type, COUNT(*) as count FROM reactions WHERE report_id = ? GROUP BY reaction_type");
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        if ($row['reaction_type'] === 'like') {
            $likes = $row['count'];
        } elseif ($row['reaction_type'] === 'dislike') {
            $dislikes = $row['count'];
        }
    }
    return ['likes' => $likes, 'dislikes' => $dislikes];
}

/**
 * Get user's reaction for a report
 */
function userReaction($report_id, $user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT reaction_type FROM reactions WHERE report_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $report_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['reaction_type'];
    }
    return null;
}

/**
 * CSRF token functions
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Send email (stub – replace with actual mail function)
 */
function sendEmail($to, $subject, $message) {
    // Implement your mail sending logic here (e.g., PHPMailer)
    // For now, return true to simulate success
    return true;
}

/**
 * Prevent caching (for admin pages etc.)
 */
function preventCache() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: " . BASE_URL . ltrim($url, '/'));
    exit;
}

/**
 * Get or create a "Deleted User" account for reassigning reports/comments
 */
function getDeletedUserId($conn) {
    $sql = "SELECT id FROM users WHERE username = 'deleted_user'";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['id'];
    }
    // Create the deleted user
    $password = password_hash(uniqid(), PASSWORD_DEFAULT);
    $username = 'deleted_user';
    $email = 'deleted@example.com';
    $role = 'deleted';
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $password, $role);
    $stmt->execute();
    return $conn->insert_id;
}