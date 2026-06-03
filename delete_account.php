<?php
require_once 'includes/config.php';
preventCache();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = 'Delete Account';
$error = '';
$success = '';

// Prevent admin from deleting own account via this page
if (isAdmin()) {
    $_SESSION['error'] = 'Admin accounts cannot be deleted via this page. Please contact the system administrator.';
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $password = $_POST['password'];
    $confirm = isset($_POST['confirm']) ? true : false;

    if (!$confirm) {
        $error = 'Please confirm that you want to delete your account.';
    } elseif (empty($password)) {
        $error = 'Please enter your password to confirm.';
    } else {
        // Verify password
        $user_id = $_SESSION['user_id'];
        $sql = "SELECT password FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            $error = 'Incorrect password.';
        } else {
            // Start transaction
            $conn->begin_transaction();
            try {
                // Get or create "Deleted User" ID (function now in config.php)
                $deleted_user_id = getDeletedUserId($conn);

                // 1. Reassign reports to deleted user
                $update_reports = $conn->prepare("UPDATE reports SET user_id = ? WHERE user_id = ?");
                $update_reports->bind_param("ii", $deleted_user_id, $user_id);
                $update_reports->execute();

                // 2. Reassign comments to deleted user
                $update_comments = $conn->prepare("UPDATE comments SET user_id = ? WHERE user_id = ?");
                $update_comments->bind_param("ii", $deleted_user_id, $user_id);
                $update_comments->execute();

                // 3. Delete user's reactions
                $delete_reactions = $conn->prepare("DELETE FROM reactions WHERE user_id = ?");
                $delete_reactions->bind_param("i", $user_id);
                $delete_reactions->execute();

                // 4. Delete the user account
                $delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
                $delete_user->bind_param("i", $user_id);
                $delete_user->execute();

                $conn->commit();

                // Logout and destroy session
                session_unset();
                session_destroy();

                // Start a new session to store success message
                session_start();
                $_SESSION['deleted'] = true;

                // Redirect to home page
                redirect('index.php');
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'An error occurred while deleting your account. Please try again later.';
                // Log error for debugging (optional)
                error_log("Account deletion error: " . $e->getMessage());
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
 
    .delete-container {
        max-width: 500px;
        margin: 50px auto;
        padding: 30px;
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        text-align: center;
    }
    .delete-container h1 {
        color: #dc2626;
        margin-bottom: 20px;
    }
    .warning {
        background: #fef2f2;
        border-left: 4px solid #dc2626;
        padding: 15px;
        margin-bottom: 25px;
        text-align: left;
        border-radius: 8px;
    }
    .warning p {
        margin: 0;
        color: #991b1b;
    }
    .form-group {
        margin-bottom: 20px;
        text-align: left;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #333;
    }
    .form-group input[type="password"] {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
    }
    .checkbox-group {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 20px 0;
        text-align: left;
    }
    .btn-delete {
        background: #dc2626;
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 40px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        width: 100%;
        font-size: 1rem;
    }
    .btn-delete:hover {
        background: #b91c1c;
        transform: translateY(-2px);
    }
    .btn-cancel {
        display: inline-block;
        margin-top: 15px;
        color: #6c757d;
        text-decoration: none;
    }
    .btn-cancel:hover {
        color: #dc2626;
    }
    .error {
        background: #fee2e2;
        color: #991b1b;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
</style>

<div class="delete-container">
    <h1><i class="fas fa-exclamation-triangle"></i> Delete Account</h1>
    <div class="warning">
        <p><strong>Warning:</strong> This action is permanent and cannot be undone.</p>
        <p>Your reports and comments will remain on the site but will be associated with a "Deleted User" account. All your reactions will be removed.</p>
    </div>

    <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-group">
            <label for="password">Enter your password to confirm:</label>
            <input type="password" name="password" id="password" required>
        </div>

        <div class="checkbox-group">
            <input type="checkbox" name="confirm" id="confirm" required>
            <label for="confirm">I understand that this action is permanent and I want to delete my account.</label>
        </div>

        <button type="submit" class="btn-delete">Permanently Delete My Account</button>
        <a href="dashboard.php" class="btn-cancel">Cancel & Keep My Account</a>
    </form>
</div>

<?php
include 'includes/footer.php';
?>