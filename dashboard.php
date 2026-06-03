<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = 'Dashboard';
$user_id = $_SESSION['user_id'];

// Get user's reports
$sql = "SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reports = $stmt->get_result();

// Calculate stats
$total_reports = $reports->num_rows;
$pending = 0;
$verified_true = 0;
$verified_false = 0;

$reports->data_seek(0);
while ($row = $reports->fetch_assoc()) {
    if ($row['status'] == 'pending') $pending++;
    elseif ($row['status'] == 'verified_true') $verified_true++;
    elseif ($row['status'] == 'verified_false') $verified_false++;
}
$reports->data_seek(0);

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
    
    /* Custom card hover effects */
    .stat-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.1);
    }
    
    .report-row {
        transition: all 0.2s ease;
    }
    .report-row:hover {
        background-color: #fef9e6;
        transform: translateX(4px);
    }
    
    .btn-action {
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: translateY(-2px);
    }
    
    /* Force background to show */
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
</style>

<!-- Dashboard Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Welcome Section -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-8 fade-up">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-2">
                    Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!
                </h1>
                <p class="text-gray-600 text-lg">Track your reports and help fight misinformation in Nepal.</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="post_report.php" class="inline-flex items-center px-6 py-3 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold rounded-full transition-all shadow-md hover:shadow-lg hover:-translate-y-1">
                    <i data-lucide="plus-circle" class="w-5 h-5 mr-2"></i>
                    Post New Report
                </a>
                <!-- Delete Account Button -->
                <a href="delete_account.php" onclick="return confirm('⚠️ WARNING: This will permanently delete your account and all your reports. This action cannot be undone. Are you absolutely sure?')" class="inline-flex items-center px-6 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-full transition-all shadow-md hover:shadow-lg hover:-translate-y-1">
                    <i data-lucide="trash-2" class="w-5 h-5 mr-2"></i>
                    Delete Account
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Grid (unchanged) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Reports -->
        <div class="stat-card bg-white rounded-xl p-6 border border-gray-100 shadow-sm fade-up">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center">
                    <i data-lucide="file-text" class="w-6 h-6 text-blue-600"></i>
                </div>
                <span class="text-3xl font-bold text-gray-900"><?php echo $total_reports; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium">Total Reports</h3>
        </div>

        <!-- Pending -->
        <div class="stat-card bg-white rounded-xl p-6 border border-gray-100 shadow-sm fade-up" style="transition-delay:0.1s">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-yellow-50 flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-yellow-600"></i>
                </div>
                <span class="text-3xl font-bold text-gray-900"><?php echo $pending; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium">Pending Review</h3>
        </div>

        <!-- Verified True -->
        <div class="stat-card bg-white rounded-xl p-6 border border-gray-100 shadow-sm fade-up" style="transition-delay:0.2s">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i>
                </div>
                <span class="text-3xl font-bold text-gray-900"><?php echo $verified_true; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium">Verified True</h3>
        </div>

        <!-- Verified False -->
        <div class="stat-card bg-white rounded-xl p-6 border border-gray-100 shadow-sm fade-up" style="transition-delay:0.3s">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-red-50 flex items-center justify-center">
                    <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
                </div>
                <span class="text-3xl font-bold text-gray-900"><?php echo $verified_false; ?></span>
            </div>
            <h3 class="text-gray-600 font-medium">Verified False</h3>
        </div>
    </div>

    <!-- Reports Section (unchanged) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-up">
        <div class="px-6 py-5 border-b border-gray-100">
            <h2 class="text-xl font-bold text-gray-900 flex items-center">
                <i data-lucide="list" class="w-5 h-5 mr-2 text-yellow-600"></i>
                Your Reports
            </h2>
        </div>

        <?php if ($reports && $reports->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Report Title</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php while ($report = $reports->fetch_assoc()): ?>
                            <tr class="report-row transition">
                                <td class="px-6 py-4">
                                    <a href="view_report.php?id=<?php echo $report['id']; ?>" class="text-gray-900 hover:text-yellow-600 font-medium">
                                        <?php echo htmlspecialchars(substr($report['claim_title'], 0, 50)) . (strlen($report['claim_title']) > 50 ? '...' : ''); ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">
                                        <?php echo $report['category']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php echo $report['status'] == 'verified_true' ? 'bg-green-100 text-green-700' : 
                                                ($report['status'] == 'verified_false' ? 'bg-red-100 text-red-700' : 
                                                'bg-yellow-100 text-yellow-700'); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-2">
                                        <a href="view_report.php?id=<?php echo $report['id']; ?>" class="btn-action inline-flex items-center px-3 py-1.5 text-sm bg-gray-50 hover:bg-yellow-50 text-gray-600 hover:text-yellow-600 rounded-lg transition" title="View">
                                            <i data-lucide="eye" class="w-4 h-4 mr-1"></i> View
                                        </a>
                                        <?php if ($report['status'] === 'pending'): ?>
                                            <a href="edit_report.php?id=<?php echo $report['id']; ?>" class="btn-action inline-flex items-center px-3 py-1.5 text-sm bg-gray-50 hover:bg-blue-50 text-gray-600 hover:text-blue-600 rounded-lg transition" title="Edit">
                                                <i data-lucide="edit" class="w-4 h-4 mr-1"></i> Edit
                                            </a>
                                            <a href="delete_report.php?id=<?php echo $report['id']; ?>" onclick="return confirm('Are you sure you want to delete this report?')" class="btn-action inline-flex items-center px-3 py-1.5 text-sm bg-gray-50 hover:bg-red-50 text-gray-600 hover:text-red-600 rounded-lg transition" title="Delete">
                                                <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="py-12 text-center">
                <i data-lucide="inbox" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No reports yet</h3>
                <p class="text-gray-500 mb-4">Start fighting misinformation by submitting your first report.</p>
                <a href="post_report.php" class="inline-flex items-center px-4 py-2 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-medium rounded-lg transition-colors">
                    <i data-lucide="plus-circle" class="w-4 h-4 mr-2"></i> Post Your First Report
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Tips Section (unchanged) -->
    <div class="mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-100 fade-up">
        <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
                <i data-lucide="lightbulb" class="w-8 h-8 text-yellow-600"></i>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900 mb-1">Pro Tip</h3>
                <p class="text-gray-600 text-sm">Add screenshots, links, and detailed descriptions when reporting suspicious news. The more evidence you provide, the faster our team can verify your report.</p>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
    
    // Fade-up animation observer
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
include 'includes/footer.php';
?>