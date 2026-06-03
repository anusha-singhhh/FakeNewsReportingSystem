<?php
require_once '../includes/config.php';
preventCache();

if (!isAdmin()) {
    redirect('../login.php');
}

if (isset($_GET['id']) && is_numeric($_GET['id']) && isset($_GET['new_status'])) {
    $report_id = (int)$_GET['id'];
    $new_status = $_GET['new_status'];

    $allowed = ['verified_true', 'verified_false'];
    if (!in_array($new_status, $allowed)) {
        $_SESSION['error'] = 'Invalid status.';
        redirect('../view_report.php?id=' . $report_id);
    }

    $admin_id = $_SESSION['user_id'];
    $sql = "UPDATE reports SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $new_status, $admin_id, $report_id);
    if ($stmt->execute()) {
        // Optionally send email notification to user
        // Fetch user email
        $user_sql = "SELECT u.email, u.username, r.claim_title FROM reports r JOIN users u ON r.user_id = u.id WHERE r.id = ?";
        $user_stmt = $conn->prepare($user_sql);
        $user_stmt->bind_param("i", $report_id);
        $user_stmt->execute();
        $user = $user_stmt->get_result()->fetch_assoc();
        if ($user && !empty($user['email'])) {
            $subject = "Report Status Changed - " . SITE_NAME;
            $message = "<h2>Your Report Status Has Been Changed</h2>
                        <p>Dear " . e($user['username']) . ",</p>
                        <p>Your report '<strong>" . e($user['claim_title']) . "</strong>' has been updated to <strong>" . str_replace('_', ' ', $new_status) . "</strong>.</p>
                        <p>You can view the result here: <a href='" . BASE_URL . "view_report.php?id=$report_id'>View Report</a></p>
                        <p>Best regards,<br>" . SITE_NAME . " Team</p>";
            sendEmail($user['email'], $subject, $message);
        }
        $_SESSION['success'] = "Report status changed to " . str_replace('_', ' ', $new_status);
    } else {
        $_SESSION['error'] = "Failed to change status.";
    }
    redirect('../view_report.php?id=' . $report_id);
} else {
    redirect('../admin/dashboard.php');
}
?>