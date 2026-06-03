<?php
require_once 'includes/config.php';
preventCache();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

$report_id = $_GET['id'];

// Get report details
$sql = "SELECT r.*, u.username, u.id as user_id 
        FROM reports r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('index.php');
}

$report = $result->fetch_assoc();
$page_title = $report['claim_title'];

// ===== ADD THIS: Handle admin status change for already verified reports =====
if (isAdmin() && isset($_GET['change_status']) && isset($_GET['new_status']) && isset($_GET['id'])) {
    $change_id = (int)$_GET['id'];
    $new_status = $_GET['new_status'];
    $allowed = ['verified_true', 'verified_false'];
    if (in_array($new_status, $allowed)) {
        $sql = "UPDATE reports SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $new_status, $_SESSION['user_id'], $change_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Report status changed to " . str_replace('_', ' ', $new_status);
        } else {
            $_SESSION['error'] = "Failed to change status.";
        }
    }
    // Redirect back to the same report page
    header("Location: view_report.php?id=" . $change_id);
    exit;
}
// ===== END OF ADDITION =====

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment']) && isLoggedIn()) {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    if ($report['status'] === 'pending') {
        $_SESSION['error'] = 'Comments are not allowed on pending reports.';
        redirect('view_report.php?id=' . $report_id);
    }
    
    $comment = sanitize($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    if (!empty($comment)) {
        $sql = "INSERT INTO comments (report_id, user_id, comment) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $report_id, $user_id, $comment);
        $stmt->execute();
        header("Location: view_report.php?id=" . $report_id);
        exit();
    }
}

// Handle reaction
if (isset($_GET['react']) && isset($_GET['type']) && isLoggedIn()) {
    if ($report['status'] === 'pending') {
        $_SESSION['error'] = 'Reactions are not allowed on pending reports.';
        redirect('view_report.php?id=' . $report_id);
    }
    
    $type = $_GET['type'];
    $user_id = $_SESSION['user_id'];
    
    if (in_array($type, ['like', 'dislike'])) {
        $check_sql = "SELECT reaction_type FROM reactions WHERE report_id = ? AND user_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $report_id, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $existing = $check_result->fetch_assoc();
            if ($existing['reaction_type'] === $type) {
                $delete_sql = "DELETE FROM reactions WHERE report_id = ? AND user_id = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("ii", $report_id, $user_id);
                $delete_stmt->execute();
            } else {
                $update_sql = "UPDATE reactions SET reaction_type = ? WHERE report_id = ? AND user_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("sii", $type, $report_id, $user_id);
                $update_stmt->execute();
            }
        } else {
            $insert_sql = "INSERT INTO reactions (report_id, user_id, reaction_type) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iis", $report_id, $user_id, $type);
            $insert_stmt->execute();
        }
        header("Location: view_report.php?id=" . $report_id);
        exit();
    }
}

// Get comments
$comments_sql = "SELECT c.*, u.username 
                 FROM comments c 
                 JOIN users u ON c.user_id = u.id 
                 WHERE c.report_id = ? 
                 ORDER BY c.created_at DESC";
$comments_stmt = $conn->prepare($comments_sql);
$comments_stmt->bind_param("i", $report_id);
$comments_stmt->execute();
$comments = $comments_stmt->get_result();

// Get reaction counts
$reactions = getReactionCounts($report_id);
$user_reaction = isLoggedIn() ? userReaction($report_id, $_SESSION['user_id']) : null;

include 'includes/header.php';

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
    
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
    
    main, .container {
        background: transparent !important;
        max-width: none !important;
        padding: 0 !important;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .animate-fade-up {
        animation: fadeInUp 0.6s ease forwards;
    }
    
    .hover-lift {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .hover-lift:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15);
    }
    
    .reaction-btn {
        transition: all 0.2s ease;
    }
    .reaction-btn:hover {
        transform: scale(1.05);
    }
    
    .status-badge {
        position: relative;
        overflow: hidden;
    }
    
    .status-badge::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        transition: left 0.5s ease;
    }
    
    .status-badge:hover::before {
        left: 100%;
    }
    
    /* Force comment text visibility */
    .comment-item .comment-author,
    .comment-item .font-semibold {
        color: #000000 !important;
        font-weight: 600 !important;
    }
    
    .comment-item .comment-date,
    .comment-item .text-xs {
        color: #666666 !important;
    }
    
    .comment-item .comment-text,
    .comment-item p:not(.text-xs) {
        color: #333333 !important;
    }
    
    .comment-item {
        background-color: #ffffff !important;
    }
    
    .comment-item * {
        color: inherit;
    }
    
    /* Fix hero section spacing */
    .relative.h-48 {
        height: auto !important;
        min-height: 100px !important;
        padding: 20px 0 !important;
        margin-top: 0 !important;
    }
    
    .mb-6 {
        margin-top: 0 !important;
    }
    
    /* Ensure no extra spacing at the very top */
    .report-container {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }
    
    /* Remove any top spacing from the main container */
    .max-w-5xl.mx-auto {
        margin-top: 0 !important;
        padding-top: 0 !important;
    }
    
    /* Comment textarea visibility fix */
    textarea {
        color: #333 !important;
        background: white !important;
    }
    
    textarea::placeholder {
        color: #aaa !important;
    }
    
    /* Login prompt visibility fix */
    .text-gray-700 {
        color: #374151 !important;
    }
    
    .text-gray-600 {
        color: #4b5563 !important;
    }
    
    .text-gray-500 {
        color: #6b7280 !important;
    }
    
    /* Make pending message visible */
    .bg-yellow-100 {
        background-color: #fef9c3 !important;
    }
    
    .text-yellow-800 {
        color: #854d0e !important;
    }
    
    .text-yellow-700 {
        color: #a16207 !important;
    }
    
    /* ===== DROPDOWN FIX – ensures "Mark as False" is fully visible ===== */
    .relative {
        position: relative;
        overflow: visible !important;
    }
    
    [id^="status-menu-"] {
        position: absolute;
        top: 100%;
        right: 0;
        margin-top: 8px;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 100;
        min-width: 140px;
        overflow: visible;
        white-space: nowrap;
    }
    
    @media (max-width: 768px) {
        [id^="status-menu-"] {
            right: auto;
            left: 0;
        }
    }
    .bg-white.rounded-2xl.shadow-xl {
    overflow: visible !important;
}
</style>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Back Navigation -->
    <div class="mb-6 animate-fade-up">
        <a href="index.php" class="inline-flex items-center text-gray-500 hover:text-yellow-600 transition group">
            <svg class="w-5 h-5 mr-2 transform group-hover:-translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to all reports
        </a>
    </div>

    <!-- Main Report Card -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden animate-fade-up" style="animation-delay: 0.1s">
        <!-- Hero Section with Status Banner -->
        <div class="relative bg-gradient-to-r from-yellow-400 via-yellow-500 to-orange-400" style="padding: 40px 0;">
            <div class="absolute inset-0 bg-black opacity-20"></div>
            <div class="relative z-10 px-6">
                <div class="flex flex-wrap items-center gap-3 mb-3">
                    <?php if ($report['status'] == 'verified_true'): ?>
                        <span class="status-badge inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-sm font-semibold bg-green-500 text-white shadow-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Verified True
                        </span>
                    <?php elseif ($report['status'] == 'verified_false'): ?>
                        <span class="status-badge inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-sm font-semibold bg-red-500 text-white shadow-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            Verified False
                        </span>
                    <?php else: ?>
                        <span class="status-badge inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-sm font-semibold bg-yellow-500 text-gray-900 shadow-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Pending Review
                        </span>
                    <?php endif; ?>
                    <span class="px-3 py-1.5 rounded-full text-sm font-medium bg-white/90 text-gray-700 shadow">
                        <?php echo $report['category']; ?>
                    </span>
                </div>
                <h1 class="text-3xl md:text-4xl font-bold text-white leading-tight">
                    <?php echo e($report['claim_title']); ?>
                </h1>
            </div>
        </div>

        <!-- Content Area -->
        <div class="p-6 md:p-8">
            <!-- Quick Stats Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8 pb-6 border-b border-gray-100">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-blue-50 mb-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500">Claimant</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo e($report['claimant']); ?></p>
                </div>
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-purple-50 mb-2">
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500">Source</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo e($report['platform_source']); ?></p>
                </div>
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-green-50 mb-2">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500">Reported</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo date('M d, Y', strtotime($report['created_at'])); ?></p>
                </div>
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-yellow-50 mb-2">
                        <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500">By</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo e($report['username']); ?></p>
                </div>
            </div>

            <!-- Description -->
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-3 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                    Description
                </h2>
                <div class="bg-gray-50 rounded-xl p-5">
                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(e($report['description'])); ?></p>
                </div>
            </div>

            <!-- Sources & Evidence -->
            <?php if ($report['source_url'] || $report['evidence_path']): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-3 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.102m1.102-1.102a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.102 1.102"></path>
                    </svg>
                    Sources & Evidence
                </h2>
                <div class="flex flex-wrap gap-3">
                    <?php if ($report['source_url']): ?>
                    <a href="<?php echo e($report['source_url']); ?>" target="_blank" class="inline-flex items-center px-4 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg transition group">
                        <svg class="w-4 h-4 mr-2 transform group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                        View Source URL
                    </a>
                    <?php endif; ?>
                    <?php if ($report['evidence_path']): ?>
                    <a href="<?php echo UPLOAD_URL . $report['evidence_path']; ?>" target="_blank" class="inline-flex items-center px-4 py-2 bg-green-50 hover:bg-green-100 text-green-700 rounded-lg transition group">
                        <svg class="w-4 h-4 mr-2 transform group-hover:scale-110 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        View Evidence
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Additional Info -->
            <?php if ($report['additional_info']): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-3 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Additional Information
                </h2>
                <div class="bg-gradient-to-r from-yellow-50 to-orange-50 rounded-xl p-5 border border-yellow-100">
                    <p class="text-gray-700 leading-relaxed"><?php echo nl2br(e($report['additional_info'])); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Reactions Section -->
            <?php if ($report['status'] !== 'pending'): ?>
            <div class="mb-8 p-6 bg-gray-50 rounded-xl">
                <div class="flex items-center justify-between flex-wrap gap-4">
                    <div class="flex items-center gap-6">
                        <?php if (isLoggedIn()): ?>
                        <a href="?id=<?php echo $report_id; ?>&react=1&type=like" 
                        class="reaction-btn inline-flex items-center gap-3 px-6 py-3 rounded-xl transition <?php echo $user_reaction === 'like' ? 'bg-green-500 text-white shadow-lg' : 'bg-white text-gray-700 hover:bg-green-50 hover:text-green-600'; ?> border border-gray-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"></path>
                            </svg>
                            <span class="font-bold text-lg"><?php echo $reactions['likes'] ?? 0; ?></span>
                        </a>
                        <a href="?id=<?php echo $report_id; ?>&react=1&type=dislike" 
                        class="reaction-btn inline-flex items-center gap-3 px-6 py-3 rounded-xl transition <?php echo $user_reaction === 'dislike' ? 'bg-red-500 text-white shadow-lg' : 'bg-white text-gray-700 hover:bg-red-50 hover:text-red-600'; ?> border border-gray-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14H5.236a2 2 0 01-1.789-2.894l3.5-7A2 2 0 018.736 3h4.018a2 2 0 01.485.06l3.76.94m-7 10v5a2 2 0 002 2h.096c.5 0 .905-.405.905-.904 0-.715.211-1.413.608-2.008L17 13V4m-7 10h2m5-10h2a2 2 0 012 2v6a2 2 0 01-2 2h-2.5"></path>
                            </svg>
                            <span class="font-bold text-lg"><?php echo $reactions['dislikes'] ?? 0; ?></span>
                        </a>
                        <?php else: ?>
                        <div class="text-gray-700">
                            <a href="login.php" class="text-yellow-600 hover:text-yellow-700 font-semibold">Login</a>
                            <span class="text-gray-700"> to react to this report</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="text-sm text-gray-500">
                        Help us verify this claim by sharing your thoughts below
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin/Edit Actions -->
            <?php if (isLoggedIn() && ($report['user_id'] == $_SESSION['user_id'] || isAdmin())): ?>
            <div class="mb-8 flex flex-wrap gap-3">
                <?php if ($report['user_id'] == $_SESSION['user_id'] && $report['status'] === 'pending'): ?>
                    <a href="edit_report.php?id=<?php echo $report_id; ?>" class="inline-flex items-center px-5 py-2.5 bg-blue-500 hover:bg-blue-600 text-white rounded-lg transition shadow-md">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Edit Report
                    </a>
                <?php endif; ?>
                <?php if (isAdmin() && $report['status'] === 'pending'): ?>
                    <a href="admin/verify_reports.php?id=<?php echo $report_id; ?>" class="inline-flex items-center px-5 py-2.5 bg-green-500 hover:bg-green-600 text-white rounded-lg transition shadow-md">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Verify Report
                    </a>
                <?php endif; ?>
                <?php if (isAdmin() && in_array($report['status'], ['verified_true', 'verified_false'])): ?>
                    <div class="relative inline-block">
                        <button onclick="toggleChangeStatusMenu(<?php echo $report_id; ?>)" class="inline-flex items-center px-5 py-2.5 bg-purple-500 hover:bg-purple-600 text-white rounded-lg transition shadow-md">
                            <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i> Change Status
                        </button>
                        <div id="status-menu-<?php echo $report_id; ?>" class="hidden absolute mt-2 w-36 bg-white rounded-lg shadow-lg z-10 border border-gray-200">
                            <a href="?id=<?php echo $report_id; ?>&change_status=1&new_status=verified_true" class="block px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700">Mark as True</a>
                            <a href="?id=<?php echo $report_id; ?>&change_status=1&new_status=verified_false" class="block px-4 py-2 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700">Mark as False</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="mt-8 bg-white rounded-2xl shadow-xl overflow-hidden animate-fade-up" style="animation-delay: 0.2s">
        <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
            <h2 class="text-2xl font-bold text-gray-900 flex items-center">
                <svg class="w-6 h-6 mr-2 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                </svg>
                Discussion
                <span class="ml-3 text-sm font-normal text-gray-500">(<?php echo $comments->num_rows; ?> comments)</span>
            </h2>
        </div>
        
        <!-- Comment Form -->
        <?php if ($report['status'] !== 'pending'): ?>
            <?php if (isLoggedIn()): ?>
            <div class="p-6 border-b border-gray-100 bg-gray-50">
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <textarea name="comment" rows="3" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 outline-none resize-none transition bg-white text-gray-900"
                            placeholder="Share your thoughts on this claim..."></textarea>
                    <button type="submit" class="inline-flex items-center px-6 py-2.5 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold rounded-lg transition shadow-md hover:shadow-lg">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                        Post Comment
                    </button>
                </form>
            </div>
            <?php else: ?>
            <div class="p-6 text-center border-b border-gray-100">
                <a href="login.php" class="text-yellow-600 hover:text-yellow-700 font-semibold">Login</a>
                <span class="text-gray-700"> to join the discussion</span>
            </div>
            <?php endif; ?>
        <?php else: ?>
        <div class="p-6 text-center bg-yellow-100 border-b border-yellow-200">
            <svg class="w-5 h-5 inline mr-2 text-yellow-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="text-yellow-800 font-medium">Comments are disabled while this report is pending review.</span>
        </div>
        <?php endif; ?>
        
        <!-- Comments List -->
        <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
            <?php if ($comments->num_rows > 0): ?>
                <?php while ($comment = $comments->fetch_assoc()): ?>
                <div class="comment-item p-6 hover:bg-yellow-50/30 transition-all duration-300">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 rounded-full bg-yellow-100 flex items-center justify-center">
                                <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-semibold text-gray-900"><?php echo e($comment['username']); ?></span>
                                <span class="text-xs text-gray-400"><?php echo date('M d, Y g:i A', strtotime($comment['created_at'])); ?></span>
                            </div>
                            <p class="text-gray-700 leading-relaxed"><?php echo nl2br(e($comment['comment'])); ?></p>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="p-12 text-center">
                    <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                    </svg>
                    <p class="text-gray-500 mb-2">No comments yet</p>
                    <p class="text-sm text-gray-400">Be the first to share your thoughts!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
<script>
function toggleChangeStatusMenu(id) {
    const menu = document.getElementById('status-menu-' + id);
    if (menu) {
        menu.classList.toggle('hidden');
    }
}
// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.relative')) {
        document.querySelectorAll('[id^="status-menu-"]').forEach(menu => {
            menu.classList.add('hidden');
        });
    }
});
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>