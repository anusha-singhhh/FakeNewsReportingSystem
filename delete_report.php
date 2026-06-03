<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('dashboard.php');
}

$report_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Check if user owns the report and it's pending
$sql = "SELECT evidence_path FROM reports WHERE id = ? AND user_id = ? AND status = 'pending'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Report not found or cannot be deleted.';
    redirect('dashboard.php');
}

$report = $result->fetch_assoc();

// Delete evidence file if exists
if ($report['evidence_path'] && file_exists(UPLOAD_PATH . $report['evidence_path'])) {
    unlink(UPLOAD_PATH . $report['evidence_path']);
}

// Delete report (comments and reactions will cascade)
$delete_sql = "DELETE FROM reports WHERE id = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $report_id);
$delete_stmt->execute();

$_SESSION['success'] = 'Report deleted successfully.';
redirect('dashboard.php');
?>