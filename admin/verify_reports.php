<?php
require_once '../includes/config.php';
preventCache();

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Verify Reports';

// Handle verification action
if (isset($_GET['verify']) && isset($_GET['id']) && isset($_GET['status'])) {
    $report_id = (int)$_GET['id'];
    $status = $_GET['status'] === 'true' ? 'verified_true' : 'verified_false';
    $admin_id = $_SESSION['user_id'];
    
    $sql = "UPDATE reports SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $status, $admin_id, $report_id);
    
    if ($stmt->execute()) {
        $user_sql = "SELECT u.email, u.username, r.claim_title FROM reports r JOIN users u ON r.user_id = u.id WHERE r.id = ?";
        $user_stmt = $conn->prepare($user_sql);
        $user_stmt->bind_param("i", $report_id);
        $user_stmt->execute();
        $user = $user_stmt->get_result()->fetch_assoc();
        
        if ($user && !empty($user['email'])) {
            $subject = "Report Verified - " . SITE_NAME;
            $message = "<h2>Your Report Has Been Verified</h2>
                       <p>Dear " . e($user['username']) . ",</p>
                       <p>Your report '<strong>" . e($user['claim_title']) . "</strong>' has been verified as <strong>" . str_replace('_', ' ', $status) . "</strong>.</p>
                       <p>You can view the result here: <a href='" . BASE_URL . "view_report.php?id=$report_id'>View Report</a></p>
                       <p>Thank you for contributing to a safer digital space.</p>
                       <p>Best regards,<br>" . SITE_NAME . " Team</p>";
            
            $mailSent = sendEmail($user['email'], $subject, $message);
            
            if ($mailSent) {
                $_SESSION['success'] = "Report verified as " . str_replace('_', ' ', $status) . " and email sent to user.";
            } else {
                $_SESSION['success'] = "Report verified as " . str_replace('_', ' ', $status) . " but email could not be sent.";
            }
        } else {
            $_SESSION['success'] = "Report verified as " . str_replace('_', ' ', $status) . " but user email not found.";
        }
    } else {
        $_SESSION['error'] = "Failed to verify report.";
    }
    header("Location: verify_reports.php");
    exit();
}

// Get pending reports
$sql = "SELECT r.*, u.username FROM reports r JOIN users u ON r.user_id = u.id WHERE r.status = 'pending' ORDER BY r.created_at DESC";
$pending = $conn->query($sql);

include '../includes/header.php';
?>

<style>
    body {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
        background-image: none !important;
    }
    
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
    
    main, .container {
        background: transparent !important;
        max-width: none !important;
        padding: 0 !important;
        width: 100% !important;
    }
    
    .verify-container {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 20px 40px 40px !important;
        box-sizing: border-box;
    }
    
    .page-header {
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .page-header h1 {
        font-size: 2rem;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0;
        margin-top: 0;
    }
    
    .page-header p {
        color: #6c757d;
        margin: 0;
    }
    
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #f8f9fa;
        color: #495057;
        text-decoration: none;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 500;
        border: 1px solid #e9ecef;
        transition: all 0.2s;
    }
    
    .btn-back:hover {
        background: #e9ecef;
        transform: translateY(-1px);
    }
    
    .btn-back i {
        font-size: 0.9rem;
    }
    
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid #e9ecef;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .stat-info h3 {
        font-size: 1.8rem;
        font-weight: 700;
        color: #C9A227;
        margin-bottom: 5px;
    }
    
    .stat-info p {
        color: #6c757d;
        font-size: 0.85rem;
        margin: 0;
    }
    
    .stat-icon {
        width: 48px;
        height: 48px;
        background: #fef9e6;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-icon i {
        font-size: 1.5rem;
        color: #C9A227;
    }
    
    /* Messages */
    .success-message, .error-message {
        padding: 12px 16px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .success-message {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    
    .error-message {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    /* Reports Table */
    .reports-table-container {
        background: white;
        border-radius: 16px;
        border: 1px solid #e9ecef;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .table-header {
        padding: 15px 20px;
        border-bottom: 1px solid #e9ecef;
        background: #fafbfc;
    }
    
    .table-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: #1a1a1a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .badge-count {
        background: #C9A227;
        color: white;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
    }
    
    .reports-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .reports-table th {
        background: #f8f9fa;
        padding: 12px 16px;
        text-align: left;
        font-size: 0.8rem;
        font-weight: 600;
        color: #495057;
        border-bottom: 1px solid #e9ecef;
    }
    
    .reports-table td {
        padding: 16px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: top;
    }
    
    .reports-table tr:hover {
        background: #fef9e6;
    }
    
    .report-title-cell {
        min-width: 300px;
    }
    
    .report-title {
        font-weight: 600;
        color: #1a1a1a;
        text-decoration: none;
        display: block;
        margin-bottom: 8px;
        font-size: 0.9rem;
        line-height: 1.4;
    }
    
    .report-title:hover {
        color: #C9A227;
    }
    
    /* Source URL - Fixed visibility */
    .report-meta {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #f0f0f0;
    }
    
    .report-meta span {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f0f0f0;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.7rem;
        color: #333;
        word-break: break-all;
    }
    
    .report-meta i {
        color: #C9A227;
    }
    
    .claimant-cell {
        color: #4b5563;
        font-size: 0.9rem;
    }
    
    .claimant-cell i {
        color: #C9A227;
        margin-right: 6px;
    }
    
    .category-badge {
        background: #e9ecef;
        color: #495057;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        display: inline-block;
    }
    
    .reporter-info {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
    }
    
    .reporter-info i {
        color: #C9A227;
    }
    
    .date-info {
        font-size: 0.85rem;
        color: #6c757d;
        white-space: nowrap;
    }
    
    .date-info i {
        margin-right: 5px;
        color: #C9A227;
    }
    
    /* Action Buttons - In one line */
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: nowrap;
    }
    
    .btn-view, .btn-true, .btn-false {
        padding: 6px 12px;
        border-radius: 30px;
        text-decoration: none;
        font-size: 0.7rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
        cursor: pointer;
    }
    
    .btn-view {
        background: #f8f9fa;
        color: #495057;
        border: 1px solid #e9ecef;
    }
    
    .btn-view:hover {
        background: #e9ecef;
    }
    
    .btn-true {
        background: #10b981;
        color: white;
        border: none;
    }
    
    .btn-true:hover {
        background: #059669;
    }
    
    .btn-false {
        background: #ef4444;
        color: white;
        border: none;
    }
    
    .btn-false:hover {
        background: #dc2626;
    }
    
    .no-reports {
        text-align: center;
        padding: 60px;
        background: white;
        border-radius: 16px;
        border: 1px solid #e9ecef;
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .action-buttons {
            flex-wrap: wrap;
        }
        .btn-view, .btn-true, .btn-false {
            width: 100%;
            justify-content: center;
        }
        .reports-table {
            display: block;
            overflow-x: auto;
        }
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<?php
// Close the default container from header
echo '</div></main>';
?>

<div class="verify-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-clipboard-list"></i> Verify Reports</h1>
        </div>
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <?php
    $total_pending = $pending ? $pending->num_rows : 0;
    $total_reports = $conn->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'];
    $verified_today = $conn->query("SELECT COUNT(*) as count FROM reports WHERE DATE(verified_at) = CURDATE()")->fetch_assoc()['count'];
    ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3><?php echo $total_pending; ?></h3>
                <p>Pending Reports</p>
            </div>
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><?php echo $total_reports; ?></h3>
                <p>Total Reports</p>
            </div>
            <div class="stat-icon">
                <i class="fas fa-flag"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><?php echo $verified_today; ?></h3>
                <p>Verified Today</p>
            </div>
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($pending && $pending->num_rows > 0): ?>
        <div class="reports-table-container">
            <div class="table-header">
                <h3>
                    <i class="fas fa-hourglass-half"></i> Pending Verification
                    <span class="badge-count"><?php echo $total_pending; ?></span>
                </h3>
            </div>
            <table class="reports-table">
                <thead>
                    <tr>
                        <th>Report Title</th>
                        <th>Claimant</th>
                        <th>Category</th>
                        <th>Reported By</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($report = $pending->fetch_assoc()): ?>
                        <tr>
                            <td class="report-title-cell">
                                <a href="<?php echo BASE_URL; ?>view_report.php?id=<?php echo $report['id']; ?>" target="_blank" class="report-title">
                                    <?php echo e($report['claim_title']); ?>
                                </a>
                                <?php if ($report['source_url']): ?>
                                    <div class="report-meta">
                                        <span>
                                            <i class="fas fa-link"></i> 
                                            <?php echo e($report['source_url']); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($report['evidence_path']): ?>
                                    <div class="report-meta" style="margin-top: 5px;">
                                        <span>
                                            <i class="fas fa-image"></i> Evidence attached
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="claimant-cell">
                                <i class="fas fa-user"></i> <?php echo e($report['claimant']); ?>
                            </td>
                            <td>
                                <span class="category-badge"><?php echo $report['category']; ?></span>
                            </td>
                            <td>
                                <div class="reporter-info">
                                    <i class="fas fa-user-circle"></i>
                                    <?php echo e($report['username']); ?>
                                </div>
                            </td>
                            <td class="date-info">
                                <i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                            </td>
                            <td class="action-buttons">
                                <a href="<?php echo BASE_URL; ?>view_report.php?id=<?php echo $report['id']; ?>" target="_blank" class="btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="?verify=1&id=<?php echo $report['id']; ?>&status=true" class="btn-true" onclick="return confirm('Mark this report as TRUE?')">
                                    <i class="fas fa-check"></i> True
                                </a>
                                <a href="?verify=1&id=<?php echo $report['id']; ?>&status=false" class="btn-false" onclick="return confirm('Mark this report as FALSE?')">
                                    <i class="fas fa-times"></i> False
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="no-reports">
            <i class="fas fa-check-circle"></i>
            <h3>All Caught Up!</h3>
            <p>No pending reports to verify at the moment.</p>
        </div>
    <?php endif; ?>
</div>

<?php
echo '<main><div class="container">';
include '../includes/footer.php';
?>