<?php
require_once '../includes/config.php';
preventCache();

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Manage Comments';

// Handle comment actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $comment_id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'delete') {
        $delete_sql = "DELETE FROM comments WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $comment_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success'] = "Comment deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete comment.";
        }
        header("Location: manage_comments.php");
        exit();
    }
    
    if ($_GET['action'] === 'edit' && isset($_POST['comment'])) {
        $comment_text = sanitize($_POST['comment']);
        $update_sql = "UPDATE comments SET comment = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $comment_text, $comment_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success'] = "Comment updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update comment.";
        }
        header("Location: manage_comments.php");
        exit();
    }
}

// Get sort order from URL
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$order = ($sort == 'oldest') ? 'ASC' : 'DESC';

// Get all comments with report and user details
$sql = "SELECT c.*, u.username as commenter, r.claim_title as report_title, r.id as report_id,
        ru.username as reporter
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        JOIN reports r ON c.report_id = r.id 
        JOIN users ru ON r.user_id = ru.id
        ORDER BY c.created_at $order";
$comments = $conn->query($sql);

// Get statistics
$total_comments = $conn->query("SELECT COUNT(*) as count FROM comments")->fetch_assoc()['count'];
$today_comments = $conn->query("SELECT COUNT(*) as count FROM comments WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

include '../includes/header.php';

// Close container to allow full-width background
echo '</div></main>';
?>

<!-- Tailwind CSS & Lucide Icons -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>

<style>
    body {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
        background-image: none !important;
    }
    
    main, .container {
        background: transparent !important;
        max-width: none !important;
        padding: 0 !important;
        width: 100% !important;
    }
    
    .verify-container {
        max-width: 1400px !important;
        margin: 0 auto !important;
        padding: 20px 40px 40px !important;
        box-sizing: border-box;
        width: 100% !important;
    }
    
    /* Fade-up Animation */
    .fade-up {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.6s ease, transform 0.6s ease;
    }
    .fade-up.visible {
        opacity: 1;
        transform: translateY(0);
    }
    
    i[data-lucide] {
        display: inline-block;
        width: 1.25rem;
        height: 1.25rem;
        stroke-width: 1.5;
    }
    
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
        margin-bottom: 40px;
    }
    
    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 24px 28px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
    }
    
    .stat-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .stat-info h3 {
        font-size: 2rem;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 6px;
    }
    
    .stat-info p {
        font-size: 0.85rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0;
    }
    
    .stat-icon {
        width: 56px;
        height: 56px;
        background: #edd98f;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .stat-icon i {
        width: 28px;
        height: 28px;
        color: #C9A227;
        stroke-width: 1.5;
    }
    
    /* Messages */
    .success-message, .error-message {
        padding: 14px 20px;
        border-radius: 12px;
        margin-bottom: 28px;
        display: flex;
        align-items: center;
        gap: 10px;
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
    
    /* Table Container */
    .table-container {
        background: white;
        border-radius: 20px;
        border: 1px solid #e9ecef;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    
    .table-header {
        padding: 20px 24px;
        border-bottom: 1px solid #e9ecef;
        background: #fafbfc;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    
    .table-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .table-title i {
        color: #C9A227;
        width: 20px;
        height: 20px;
    }
    
    .table-title h2 {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1a1a1a;
        margin: 0;
    }
    
    .table-title span {
        background: #f1f3f4;
        color: #5f6368;
        padding: 2px 10px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    /* Sort Buttons */
    .sort-buttons {
        display: flex;
        gap: 10px;
    }
    
    .sort-btn {
        padding: 6px 16px;
        font-size: 0.8rem;
        font-weight: 500;
        border-radius: 30px;
        transition: all 0.2s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f3f4;
        color: #5f6368;
    }
    
    .sort-btn i {
        width: 14px;
        height: 14px;
    }
    
    .sort-btn:hover {
        background: #e8eaed;
    }
    
    .sort-btn.active {
        background: #C9A227;
        color: white;
    }
    
    /* Table Styles */
    .comments-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .comments-table th {
        text-align: left;
        padding: 16px 20px;
        background: #fafbfc;
        font-size: 0.75rem;
        font-weight: 600;
        color: #5f6368;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .comments-table td {
        padding: 20px 20px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: middle;
        line-height: 1.5;
    }
    
    .comments-table tr {
        transition: background-color 0.2s ease;
    }
    
    .comments-table tr:hover {
        background-color: #fef9e6;
    }
    
    /* Alternating row colors */
    .comments-table tr:nth-child(even) {
        background-color: #fefefe;
    }
    
    .comments-table tr:nth-child(odd) {
        background-color: #ffffff;
    }
    
    .comments-table tr:hover {
        background-color: #fef9e6 !important;
    }
    
    /* Comment Text */
    .comment-text {
        color: #374151;
        font-size: 0.875rem;
        line-height: 1.6;
    }
    
    /* Commenter Info */
    .commenter-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .commenter-avatar {
        width: 32px;
        height: 32px;
        background: #f1dc91;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .commenter-avatar i {
        width: 16px;
        height: 16px;
        color: #C9A227;
        stroke-width: 1.5;
    }
    
    .commenter-name {
        font-weight: 500;
        color: #1a1a1a;
        font-size: 0.875rem;
    }
    
    /* Report Link */
    .report-link {
        color: #C9A227;
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        transition: color 0.2s;
    }
    
    .report-link:hover {
        color: #B78C20;
        text-decoration: underline;
    }
    
    /* Reporter */
    .reporter-name {
        color: #6c757d;
        font-size: 0.875rem;
    }
    
    /* Date */
    .comment-date {
        color: #9ca3af;
        font-size: 0.8rem;
        white-space: nowrap;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 10px;
    }
    
    .btn-edit, .btn-delete {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
        border: none;
    }
    
    .btn-edit {
        background: #eef2ff;
        color: #4f46e5;
    }
    
    .btn-edit:hover {
        background: #e0e7ff;
        transform: translateY(-1px);
    }
    
    .btn-delete {
        background: #fef2f2;
        color: #ef4444;
    }
    
    .btn-delete:hover {
        background: #fee2e2;
        transform: translateY(-1px);
    }
    
    /* Modal - Fixed visibility */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 24px;
        padding: 32px;
        max-width: 550px;
        width: 90%;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    
    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
    }
    
    .modal-header h3 {
        font-size: 1.3rem;
        font-weight: 600;
        color: #1a1a1a;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    
    .modal-header i {
        color: #C9A227;
        width: 22px;
        height: 22px;
    }
    
    .close-modal {
        background: none;
        border: none;
        cursor: pointer;
        color: #9ca3af;
        transition: color 0.2s;
        padding: 4px;
    }
    
    .close-modal:hover {
        color: #374151;
    }
    
    .modal textarea {
        width: 100%;
        padding: 14px 16px;
        border: 1px solid #d1d5db;
        border-radius: 12px;
        font-size: 0.9rem;
        font-family: inherit;
        resize: vertical;
        transition: all 0.2s;
        background: white;
        color: #1a1a1a;
    }
    
    .modal textarea:focus {
        outline: none;
        border-color: #C9A227;
        box-shadow: 0 0 0 3px rgba(201, 162, 39, 0.1);
    }
    
    .modal textarea::placeholder {
        color: #9ca3af;
    }
    
    .modal-actions {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        margin-top: 24px;
    }
    
    .btn-cancel {
        padding: 8px 20px;
        background: #f1f3f4;
        border: none;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        color: #5f6368;
    }
    
    .btn-cancel:hover {
        background: #e8eaed;
    }
    
    .btn-save {
        padding: 8px 24px;
        background: #C9A227;
        border: none;
        border-radius: 30px;
        color: white;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .btn-save:hover {
        background: #B78C20;
        transform: translateY(-1px);
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }
    
    .empty-state i {
        width: 56px;
        height: 56px;
        color: #d1d5db;
        margin-bottom: 16px;
    }
    
    .empty-state p {
        color: #9ca3af;
        font-size: 0.9rem;
    }
    
    /* Force background to show */
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
    
    @media (max-width: 1024px) {
        .comments-table {
            display: block;
            overflow-x: auto;
        }
        .stats-grid {
            gap: 16px;
        }
        .stat-card {
            padding: 20px;
        }
        .stat-info h3 {
            font-size: 1.6rem;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .table-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .action-buttons {
            flex-direction: column;
        }
        .btn-edit, .btn-delete {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="verify-container">
    <!-- Header -->
    <div class="mb-8 fade-up">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 mb-1">Manage Comments</h1>
            </div>
            <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card fade-up">
            <div class="stat-content">
                <div class="stat-info">
                    <h3><?php echo $total_comments; ?></h3>
                    <p>Total Comments</p>
                </div>
                <div class="stat-icon">
                    <i data-lucide="message-circle"></i>
                </div>
            </div>
        </div>
        <div class="stat-card fade-up" style="transition-delay: 0.1s">
            <div class="stat-content">
                <div class="stat-info">
                    <h3><?php echo $today_comments; ?></h3>
                    <p>Today's Comments</p>
                </div>
                <div class="stat-icon">
                    <i data-lucide="calendar"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-message fade-up">
            <i data-lucide="check-circle"></i>
            <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="error-message fade-up">
            <i data-lucide="alert-circle"></i>
            <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Comments Table -->
    <div class="table-container fade-up" style="transition-delay: 0.2s">
        <div class="table-header">
            <div class="table-title">
                <i data-lucide="message-square"></i>
                <h2>All Comments</h2>
                <span><?php echo $total_comments; ?> total</span>
            </div>
            <div class="sort-buttons">
                <a href="?sort=newest" class="sort-btn <?php echo $sort == 'newest' ? 'active' : ''; ?>">
                    <i data-lucide="arrow-down"></i> Newest First
                </a>
                <a href="?sort=oldest" class="sort-btn <?php echo $sort == 'oldest' ? 'active' : ''; ?>">
                    <i data-lucide="arrow-up"></i> Oldest First
                </a>
            </div>
        </div>
        
        <?php if ($comments && $comments->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="comments-table">
                    <thead>
                        <tr>
                            <th>Comment</th>
                            <th>Commenter</th>
                            <th>Report</th>
                            <th>Reported By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($comment = $comments->fetch_assoc()): ?>
                            <tr>
                                <td class="comment-text">
                                    <?php echo e(substr($comment['comment'], 0, 100)) . (strlen($comment['comment']) > 100 ? '...' : ''); ?>
                                </td>
                                <td>
                                    <div class="commenter-info">
                                        <div class="commenter-avatar">
                                            <i data-lucide="user"></i>
                                        </div>
                                        <span class="commenter-name"><?php echo e($comment['commenter']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>view_report.php?id=<?php echo $comment['report_id']; ?>" target="_blank" class="report-link">
                                        <?php echo e(substr($comment['report_title'], 0, 40)) . (strlen($comment['report_title']) > 40 ? '...' : ''); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="reporter-name"><?php echo e($comment['reporter']); ?></span>
                                </td>
                                <td>
                                    <span class="comment-date"><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick="editComment(<?php echo $comment['id']; ?>, '<?php echo addslashes($comment['comment']); ?>')" 
                                                class="btn-edit">
                                            <i data-lucide="edit"></i> Edit
                                        </button>
                                        <a href="?action=delete&id=<?php echo $comment['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this comment?')"
                                           class="btn-delete">
                                            <i data-lucide="trash-2"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i data-lucide="message-square"></i>
                <p>No comments yet</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>
                <i data-lucide="edit"></i>
                Edit Comment
            </h3>
            <button onclick="closeModal()" class="close-modal">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="comment_id" id="edit_comment_id">
            <textarea name="comment" id="edit_comment_text" rows="5" placeholder="Enter comment text here..." required></textarea>
            <div class="modal-actions">
                <button type="button" onclick="closeModal()" class="btn-cancel">Cancel</button>
                <button type="submit" class="btn-save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
    
    function editComment(id, comment) {
        document.getElementById('edit_comment_id').value = id;
        document.getElementById('edit_comment_text').value = comment;
        document.getElementById('editModal').style.display = 'flex';
        const form = document.querySelector('#editModal form');
        form.action = '?action=edit&id=' + id;
    }
    
    function closeModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    
    const animateElements = document.querySelectorAll('.fade-up');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    animateElements.forEach(el => observer.observe(el));
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include '../includes/footer.php';
?>