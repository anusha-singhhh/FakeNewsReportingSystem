<?php
require_once '../includes/config.php';
preventCache();

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Admin Dashboard';

// Get counts for stats
$total_reports = $conn->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'];
$pending_reports = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='pending'")->fetch_assoc()['count'];
$verified_true = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='verified_true'")->fetch_assoc()['count'];
$verified_false = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='verified_false'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_comments = $conn->query("SELECT COUNT(*) as count FROM comments")->fetch_assoc()['count'];

// Additional stats for today – fixed to use CURDATE()
$reports_today = $conn->query("SELECT COUNT(*) as count FROM reports WHERE created_at >= CURDATE()")->fetch_assoc()['count'];
$users_today = $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at >= CURDATE()")->fetch_assoc()['count'];
$comments_today = $conn->query("SELECT COUNT(*) as count FROM comments WHERE created_at >= CURDATE()")->fetch_assoc()['count'];

// Get recent reports
$recent_sql = "SELECT r.id, r.claim_title, r.status, u.username, r.created_at 
               FROM reports r 
               JOIN users u ON r.user_id = u.id 
               ORDER BY r.created_at DESC 
               LIMIT 5";
$recent_reports = $conn->query($recent_sql);

// Get category counts
$category_sql = "SELECT category, COUNT(*) as count FROM reports GROUP BY category ORDER BY count DESC LIMIT 5";
$category_stats = $conn->query($category_sql);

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
    }
    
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
    
    /* Enhanced Card Styles - Making them stand out */
    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 20px 24px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.15);
        border-color: rgba(201, 162, 39, 0.3);
    }
    
    .action-card {
        background: white;
        border-radius: 20px;
        padding: 32px 24px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .action-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.15);
        border-color: #C9A227;
    }
    
    .activity-card {
        background: white;
        border-radius: 20px;
        padding: 20px 24px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }
    .activity-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -12px rgba(0, 0, 0, 0.12);
    }
    
    .recent-item {
        transition: all 0.2s ease;
    }
    .recent-item:hover {
        background-color: #fef9e6;
        transform: translateX(4px);
    }
    
    /* Section Cards */
    .section-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    
    /* Force background to show */
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
</style>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header Section -->
    <div class="mb-8 fade-up">
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-2">Admin Dashboard</h1>
    </div>

    <!-- Main Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
        <!-- Total Reports -->
        <div class="stat-card fade-up">
            <div class="flex items-center justify-between mb-3">
                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                    <i data-lucide="file-text" class="w-6 h-6 text-blue-600"></i>
                </div>
                <span class="text-2xl font-bold text-gray-900"><?php echo $total_reports; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium text-sm">Total Reports</h3>
        </div>

        <!-- Pending Reports -->
        <div class="stat-card fade-up" style="transition-delay:0.1s">
            <div class="flex items-center justify-between mb-3">
                <div class="w-12 h-12 rounded-full bg-yellow-100 flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <span class="text-2xl font-bold text-gray-900"><?php echo $pending_reports; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium text-sm">Pending Review</h3>
        </div>

        <!-- Verified True -->
        <div class="stat-card fade-up" style="transition-delay:0.2s">
            <div class="flex items-center justify-between mb-3">
                <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                </div>
                <span class="text-2xl font-bold text-gray-900"><?php echo $verified_true; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium text-sm">Verified True</h3>
        </div>

        <!-- Verified False -->
        <div class="stat-card fade-up" style="transition-delay:0.3s">
            <div class="flex items-center justify-between mb-3">
                <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                    <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
                </div>
                <span class="text-2xl font-bold text-gray-900"><?php echo $verified_false; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium text-sm">Verified False</h3>
        </div>

        <!-- Total Users -->
        <div class="stat-card fade-up" style="transition-delay:0.4s">
            <div class="flex items-center justify-between mb-3">
                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                    <i data-lucide="user" class="w-6 h-6 text-purple-600"></i>
                </div>
                <span class="text-2xl font-bold text-gray-900"><?php echo $total_users; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium text-sm">Total Users</h3>
        </div>
    </div>

    <!-- Today's Activity Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="activity-card fade-up">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-blue-100 flex items-center justify-center">
                    <i data-lucide="calendar" class="w-7 h-7 text-blue-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Reports Today</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $reports_today; ?></p>
                </div>
            </div>
        </div>
        <div class="activity-card fade-up" style="transition-delay:0.1s">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-green-100 flex items-center justify-center">
                    <i data-lucide="user-plus" class="w-7 h-7 text-green-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">New Users Today</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $users_today; ?></p>
                </div>
            </div>
        </div>
        <div class="activity-card fade-up" style="transition-delay:0.2s">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-yellow-100 flex items-center justify-center">
                    <i data-lucide="message-circle" class="w-7 h-7 text-yellow-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Comments Today</p>
                    <p class="text-3xl font-bold text-gray-900"><?php echo $comments_today; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <a href="verify_reports.php" class="action-card text-center hover:border-yellow-300 transition-all fade-up">
            <div class="w-16 h-16 rounded-full bg-yellow-100 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="clipboard-check" class="w-8 h-8 text-yellow-600"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Verify Pending Reports</h3>
        </a>
        <a href="manage_reports.php" class="action-card text-center hover:border-yellow-300 transition-all fade-up" style="transition-delay:0.1s">
            <div class="w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="settings" class="w-8 h-8 text-blue-600"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Manage All Reports</h3>
        </a>
        <a href="manage_comments.php" class="action-card text-center hover:border-yellow-300 transition-all fade-up" style="transition-delay:0.2s">
            <div class="w-16 h-16 rounded-full bg-purple-100 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="message-circle" class="w-8 h-8 text-purple-600"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Manage Comments</h3>
        </a>
    </div>

    <!-- Recent Reports & Categories -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Reports -->
        <?php if ($recent_reports && $recent_reports->num_rows > 0): ?>
        <div class="section-card fade-up">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center">
                    <i data-lucide="history" class="w-5 h-5 mr-2 text-yellow-600"></i>
                    Recent Reports
                </h2>
            </div>
            <div class="divide-y divide-gray-100">
                <?php while ($row = $recent_reports->fetch_assoc()): ?>
                <div class="recent-item px-6 py-4 hover:bg-yellow-50 transition">
                    <div class="flex items-center justify-between flex-wrap gap-3">
                        <div class="flex-1">
                            <a href="../view_report.php?id=<?php echo $row['id']; ?>" target="_blank" class="text-gray-900 hover:text-yellow-600 font-medium">
                                <?php echo htmlspecialchars(mb_substr($row['claim_title'], 0, 50)) . (mb_strlen($row['claim_title']) > 50 ? '...' : ''); ?>
                            </a>
                            <div class="flex items-center gap-4 mt-1 text-xs text-gray-500">
                                <span class="flex items-center"><i data-lucide="user" class="w-3 h-3 mr-1"></i> <?php echo htmlspecialchars($row['username']); ?></span>
                                <span class="flex items-center"><i data-lucide="calendar" class="w-3 h-3 mr-1"></i> <?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
                            </div>
                        </div>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            <?php echo $row['status'] == 'verified_true' ? 'bg-green-100 text-green-700' : 
                                    ($row['status'] == 'verified_false' ? 'bg-red-100 text-red-700' : 
                                    'bg-yellow-100 text-yellow-700'); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                        </span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Top Categories -->
        <?php if ($category_stats && $category_stats->num_rows > 0): ?>
        <div class="section-card fade-up" style="transition-delay:0.1s">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                <h2 class="text-lg font-bold text-gray-900 flex items-center">
                    <i data-lucide="pie-chart" class="w-5 h-5 mr-2 text-yellow-600"></i>
                    Top Categories
                </h2>
            </div>
            <div class="divide-y divide-gray-100">
                <?php while ($cat = $category_stats->fetch_assoc()): ?>
                <div class="px-6 py-4 flex items-center justify-between hover:bg-gray-50 transition">
                    <span class="text-gray-700 font-medium"><?php echo htmlspecialchars($cat['category']); ?></span>
                    <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs font-semibold"><?php echo $cat['count']; ?> reports</span>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Link to User Dashboard -->
    <div class="mt-8 text-center fade-up">
        <a href="../dashboard.php" class="inline-flex items-center px-6 py-3 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold rounded-full transition-all shadow-md hover:shadow-lg hover:-translate-y-1">
            <i data-lucide="arrow-left" class="w-5 h-5 mr-2"></i>
            Go to My User Dashboard
        </a>
    </div>
</div>

<script>
    lucide.createIcons();
    
    const animateElements = document.querySelectorAll('.fade-up');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    animateElements.forEach(el => observer.observe(el));
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include '../includes/footer.php';
?>