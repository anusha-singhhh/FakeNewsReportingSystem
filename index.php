<?php
require_once 'includes/config.php';

$page_title = 'Home';

// Pagination settings
$limit = 5;

$page_true = isset($_GET['page_true']) ? (int)$_GET['page_true'] : 1;
$page_false = isset($_GET['page_false']) ? (int)$_GET['page_false'] : 1;
$offset_true = ($page_true - 1) * $limit;
$offset_false = ($page_false - 1) * $limit;

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';

function getReportsByStatus($conn, $status, $search, $category, $limit, $offset) {
    $sql = "SELECT r.*, u.username, 
            (SELECT COUNT(*) FROM comments WHERE report_id = r.id) as comment_count
            FROM reports r 
            JOIN users u ON r.user_id = u.id 
            WHERE r.status = ?";
    $params = [$status];
    $types = "s";

    if (!empty($search)) {
        $search_term = "%$search%";
        $sql .= " AND (r.claim_title LIKE ? OR r.claimant LIKE ? OR r.description LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
    if (!empty($category)) {
        $sql .= " AND r.category = ?";
        $params[] = $category;
        $types .= "s";
    }
    $sql .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

function getTotalCount($conn, $status, $search, $category) {
    $sql = "SELECT COUNT(*) as total FROM reports WHERE status = ?";
    $params = [$status];
    $types = "s";

    if (!empty($search)) {
        $search_term = "%$search%";
        $sql .= " AND (claim_title LIKE ? OR claimant LIKE ? OR description LIKE ?)";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "sss";
    }
    if (!empty($category)) {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['total'];
}

$true_reports = getReportsByStatus($conn, 'verified_true', $search, $category, $limit, $offset_true);
$false_reports = getReportsByStatus($conn, 'verified_false', $search, $category, $limit, $offset_false);

$total_true = getTotalCount($conn, 'verified_true', $search, $category);
$total_false = getTotalCount($conn, 'verified_false', $search, $category);

$total_pages_true = ceil($total_true / $limit);
$total_pages_false = ceil($total_false / $limit);

include 'includes/header.php';

// Display account deletion message if present
if (isset($_SESSION['deleted'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        Your account has been successfully deleted. We're sorry to see you go. If you change your mind, you can register again.
    </div>
    <?php unset($_SESSION['deleted']); ?>
<?php endif;

echo '</div></main>';
?>

<!-- Tailwind CSS & Lucide Icons -->
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
<style>
body { 
    background: white !important;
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

/* Featured Section - How It Works + Search (KEEP THIS ONE) */
.featured-section {
    width: 100vw;
    position: relative;
    left: 50%;
    right: 50%;
    margin-left: -50vw;
    margin-right: -50vw;
    background-image: url('<?php echo BASE_URL; ?>assets/images/auth-bg.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    padding: 80px 0;
    margin-top: 0;
    margin-bottom: 0;
}

.featured-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(30,41,57,0.6), rgba(30,58,138,0.6));
    pointer-events: none;
}

.featured-section > .container {
    max-width: 1200px !important;
    margin: 0 auto !important;
    padding: 0 40px !important;
    position: relative;
    z-index: 2;
}

/* How It Works Section */
.how-it-works-wrapper {
    text-align: center;
}

.section-title {
    color: #C9A227;
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 50px;
    text-align: center;
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.steps-container {
    display: flex;
    justify-content: center;
    gap: 50px;
    flex-wrap: wrap;
    margin-bottom: 60px;
}

.step-box {
    flex: 1;
    min-width: 280px;
    max-width: 350px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 24px;
    padding: 40px 30px;
    text-align: center;
    transition: all 0.3s ease;
    margin: 0 5px;
}

.step-box:hover {
    transform: translateY(-8px);
    background: rgba(255,255,255,0.15);
    border-color: #C9A227;
}

.step-circle {
    width: 90px;
    height: 90px;
    background: #C9A227;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
}

.step-circle i {
    font-size: 2.8rem;
    color: #0A192F;
}

.step-box h3 {
    color: #C9A227;
    font-size: 1.6rem;
    font-weight: 600;
    margin-bottom: 15px;
}

.step-box p {
    color: #ffffff;
    font-size: 1rem;
    line-height: 1.6;
    opacity: 0.9;
}

/* Search Section */
.search-wrapper {
    max-width: 800px;
    margin: 0 auto;
}

.search-box {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 60px;
    padding: 15px 20px;
}

.search-fields {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
}

.search-fields input[type="text"] {
    flex: 2;
    min-width: 220px;
    padding: 14px 20px;
    border: none;
    border-radius: 40px;
    background: rgba(255,255,255,0.95);
    font-size: 1rem;
    color: #1e293b;
    outline: none;
}

.search-fields select {
    flex: 1;
    min-width: 140px;
    padding: 14px 20px;
    border: none;
    border-radius: 40px;
    background: rgba(255,255,255,0.95);
    font-size: 1rem;
    color: #1e293b;
    cursor: pointer;
    outline: none;
}

.search-btn {
    padding: 14px 30px;
    background: #C9A227;
    color: #0A192F;
    border: none;
    border-radius: 40px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    white-space: nowrap;
}

.search-btn:hover {
    background: #B78C20;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(201,162,39,0.3);
}

.clear-btn {
    padding: 14px 25px;
    background: rgba(255,255,255,0.2);
    color: white;
    text-decoration: none;
    border-radius: 40px;
    border: 1px solid rgba(255,255,255,0.3);
    transition: all 0.3s;
    white-space: nowrap;
    font-weight: 500;
}

.clear-btn:hover {
    background: rgba(255,255,255,0.3);
}

/* Responsive */
@media (min-width: 1200px) {
    .steps-container {
        gap: 70px;
    }
    .step-box {
        min-width: 300px;
        max-width: 380px;
    }
}

@media (min-width: 1600px) {
    .featured-section > .container {
        max-width: 1600px;
    }
    .steps-container {
        gap: 90px;
    }
    .step-box {
        min-width: 320px;
        max-width: 400px;
    }
}

@media (max-width: 992px) {
    .steps-container {
        gap: 30px;
    }
    .step-box {
        min-width: 260px;
    }
}

@media (max-width: 768px) {
    .featured-section {
        padding: 50px 0;
    }
    .section-title {
        font-size: 2rem;
        margin-bottom: 35px;
    }
    .steps-container {
        flex-direction: column;
        align-items: center;
        gap: 25px;
    }
    .step-box {
        max-width: 100%;
        width: 100%;
        margin: 0;
        padding: 30px 20px;
    }
    .step-circle {
        width: 70px;
        height: 70px;
    }
    .step-circle i {
        font-size: 2rem;
    }
    .step-box h3 {
        font-size: 1.4rem;
    }
    .search-fields {
        flex-direction: column;
    }
    .search-fields input,
    .search-fields select,
    .search-btn,
    .clear-btn {
        width: 100%;
        text-align: center;
    }
    .search-box {
        border-radius: 30px;
        padding: 20px;
    }
}
</style>
<!-- Hero Section -->
<section class="relative min-h-screen flex items-center justify-center overflow-hidden bg-gradient-to-br from-amber-50 via-white to-yellow-50 pt-20 md:pt-28 lg:pt-32 pb-8 md:pb-12 lg:pb-16">
    <div class="absolute inset-0 opacity-5" style="background-image: radial-gradient(circle at 20% 40%, rgba(0,0,0,0.05) 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="relative z-10 max-w-5xl mx-auto px-4 text-center">
        <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold text-gray-900 tracking-tight mb-8 fade-up">
            Welcome to <span class="text-yellow-600">Truth Check</span>
        </h1>
        <p class="text-xl md:text-2xl lg:text-3xl text-gray-600 max-w-3xl mx-auto font-medium leading-relaxed mb-6 fade-up" style="transition-delay:0.2s">
            Your trusted platform for reporting and verifying news in Nepal.
        </p>
        <p class="text-lg md:text-xl text-gray-500 max-w-2xl mx-auto mb-10 fade-up" style="transition-delay:0.3s">
            Help us fight misinformation together. Every report makes a difference.
        </p>
        <div class="mt-4 flex justify-center fade-up" style="transition-delay:0.4s">
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="inline-flex items-center px-8 py-4 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold text-lg rounded-full transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1">
                    Get Started <i data-lucide="arrow-right" class="ml-2 w-5 h-5"></i>
                </a>
            <?php else: ?>
                <a href="post_report.php" class="inline-flex items-center px-8 py-4 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-semibold text-lg rounded-full transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1">
                    Report Fake News <i data-lucide="flag" class="ml-2 w-5 h-5"></i>
                </a>
            <?php endif; ?>
        </div>
        <div class="mt-16 flex justify-center fade-up" style="transition-delay:0.8s">
            <div class="w-1 h-16 rounded-full bg-gradient-to-b from-yellow-500/50 to-transparent"></div>
        </div>
    </div>
</section>

<!-- How It Works + Search -->
<div class="featured-section">
    <div class="container">
        <div class="how-it-works-wrapper">
            <h2 class="section-title">How It Works</h2>
            <div class="steps-container">
                <div class="step-box">
                    <div class="step-circle">
                        <i class="fas fa-flag"></i>
                    </div>
                    <h3>Report</h3>
                    <p>Submit suspicious news with evidence.</p>
                </div>
                <div class="step-box">
                    <div class="step-circle">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <h3>Verify</h3>
                    <p>Our team reviews and verifies the claim.</p>
                </div>
                <div class="step-box">
                    <div class="step-circle">
                        <i class="fas fa-globe"></i>
                    </div>
                    <h3>Stay Informed</h3>
                    <p>See verified results and help stop misinformation.</p>
                </div>
            </div>
            
            <div class="search-wrapper">
                <form method="GET" action="" class="search-box">
                    <div class="search-fields">
                        <input type="text" name="search" placeholder="Search by title, claimant, or description..." value="<?php echo e($search); ?>">
                        <select name="category">
                            <option value="">All Categories</option>
                            <option value="Politics" <?php echo $category == 'Politics' ? 'selected' : ''; ?>>Politics</option>
                            <option value="Health" <?php echo $category == 'Health' ? 'selected' : ''; ?>>Health</option>
                            <option value="Science" <?php echo $category == 'Science' ? 'selected' : ''; ?>>Science</option>
                            <option value="Technology" <?php echo $category == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                            <option value="Social" <?php echo $category == 'Social' ? 'selected' : ''; ?>>Social</option>
                            <option value="Entertainment" <?php echo $category == 'Entertainment' ? 'selected' : ''; ?>>Entertainment</option>
                            <option value="Other" <?php echo $category == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <button type="submit" class="search-btn">Search</button>
                        <?php if (!empty($search) || !empty($category)): ?>
                            <a href="index.php" class="clear-btn">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Verified True Reports -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 inline-block bg-yellow-100 px-8 py-2 rounded-full fade-up">Verified True</h2>
        </div>
        <?php if ($true_reports && $true_reports->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php while ($report = $true_reports->fetch_assoc()): 
                    $reactions = getReactionCounts($report['id']);
                ?>
                    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                    <?php echo str_replace('_', ' ', $report['status']); ?>
                                </span>
                                <span class="text-sm text-gray-500"><?php echo $report['category']; ?></span>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">
                                <a href="view_report.php?id=<?php echo $report['id']; ?>" class="hover:text-yellow-600 transition-colors">
                                    <?php echo e($report['claim_title']); ?>
                                </a>
                            </h3>
                            <div class="space-y-2 text-sm text-gray-600 mb-4">
                                <p class="flex items-center"><i data-lucide="user" class="w-4 h-4 mr-2"></i> <?php echo e($report['claimant']); ?></p>
                                <p class="flex items-center"><i data-lucide="share-2" class="w-4 h-4 mr-2"></i> <?php echo e($report['platform_source']); ?></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500 mb-4">
                                <span class="flex items-center"><i data-lucide="user-circle" class="w-4 h-4 mr-1"></i> <?php echo e($report['username']); ?></span>
                                <span class="flex items-center"><i data-lucide="calendar" class="w-4 h-4 mr-1"></i> <?php echo date('M d, Y', strtotime($report['created_at'])); ?></span>
                                <span class="flex items-center"><i data-lucide="message-circle" class="w-4 h-4 mr-1"></i> <?php echo $report['comment_count']; ?></span>
                                <span class="flex items-center"><i data-lucide="thumbs-up" class="w-4 h-4 mr-1"></i> <?php echo $reactions['likes'] ?? 0; ?></span>
                                <span class="flex items-center"><i data-lucide="thumbs-down" class="w-4 h-4 mr-1"></i> <?php echo $reactions['dislikes'] ?? 0; ?></span>
                            </div>
                            <div class="mt-4">
                                <a href="view_report.php?id=<?php echo $report['id']; ?>" class="inline-flex items-center text-yellow-600 hover:text-yellow-700 font-medium">
                                    View Details <i data-lucide="arrow-right" class="ml-1 w-4 h-4"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total_pages_true > 1): ?>
                <div class="flex justify-center gap-2 mt-12">
                    <?php if ($page_true > 1): ?>
                        <a href="?page_true=<?php echo $page_true-1; ?>&page_false=<?php echo $page_false; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="px-4 py-2 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">&laquo; Prev</span>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages_true; $i++): ?>
                        <?php if ($i == $page_true): ?>
                            <span class="px-4 py-2 bg-yellow-500 text-gray-900 rounded-lg"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page_true=<?php echo $i; ?>&page_false=<?php echo $page_false; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page_true < $total_pages_true): ?>
                        <a href="?page_true=<?php echo $page_true+1; ?>&page_false=<?php echo $page_false; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">Next &raquo;</a>
                    <?php else: ?>
                        <span class="px-4 py-2 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-12 bg-white border border-gray-200 rounded-2xl">
                <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-3"></i>
                <p class="text-gray-500">No verified true reports found.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Verified False Reports -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 inline-block bg-yellow-100 px-8 py-2 rounded-full fade-up">Verified False</h2>
        </div>
        <?php if ($false_reports && $false_reports->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php while ($report = $false_reports->fetch_assoc()): 
                    $reactions = getReactionCounts($report['id']);
                ?>
                    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1 fade-up">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    <?php echo str_replace('_', ' ', $report['status']); ?>
                                </span>
                                <span class="text-sm text-gray-500"><?php echo $report['category']; ?></span>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">
                                <a href="view_report.php?id=<?php echo $report['id']; ?>" class="hover:text-yellow-600 transition-colors">
                                    <?php echo e($report['claim_title']); ?>
                                </a>
                            </h3>
                            <div class="space-y-2 text-sm text-gray-600 mb-4">
                                <p class="flex items-center"><i data-lucide="user" class="w-4 h-4 mr-2"></i> <?php echo e($report['claimant']); ?></p>
                                <p class="flex items-center"><i data-lucide="share-2" class="w-4 h-4 mr-2"></i> <?php echo e($report['platform_source']); ?></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500 mb-4">
                                <span class="flex items-center"><i data-lucide="user-circle" class="w-4 h-4 mr-1"></i> <?php echo e($report['username']); ?></span>
                                <span class="flex items-center"><i data-lucide="calendar" class="w-4 h-4 mr-1"></i> <?php echo date('M d, Y', strtotime($report['created_at'])); ?></span>
                                <span class="flex items-center"><i data-lucide="message-circle" class="w-4 h-4 mr-1"></i> <?php echo $report['comment_count']; ?></span>
                                <span class="flex items-center"><i data-lucide="thumbs-up" class="w-4 h-4 mr-1"></i> <?php echo $reactions['likes'] ?? 0; ?></span>
                                <span class="flex items-center"><i data-lucide="thumbs-down" class="w-4 h-4 mr-1"></i> <?php echo $reactions['dislikes'] ?? 0; ?></span>
                            </div>
                            <div class="mt-4">
                                <a href="view_report.php?id=<?php echo $report['id']; ?>" class="inline-flex items-center text-yellow-600 hover:text-yellow-700 font-medium">
                                    View Details <i data-lucide="arrow-right" class="ml-1 w-4 h-4"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total_pages_false > 1): ?>
                <div class="flex justify-center gap-2 mt-12">
                    <?php if ($page_false > 1): ?>
                        <a href="?page_true=<?php echo $page_true; ?>&page_false=<?php echo $page_false-1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="px-4 py-2 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">&laquo; Prev</span>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages_false; $i++): ?>
                        <?php if ($i == $page_false): ?>
                            <span class="px-4 py-2 bg-yellow-500 text-gray-900 rounded-lg"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page_true=<?php echo $page_true; ?>&page_false=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page_false < $total_pages_false): ?>
                        <a href="?page_true=<?php echo $page_true; ?>&page_false=<?php echo $page_false+1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition-colors">Next &raquo;</a>
                    <?php else: ?>
                        <span class="px-4 py-2 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-12 bg-white border border-gray-200 rounded-2xl">
                <i data-lucide="inbox" class="w-12 h-12 text-gray-400 mx-auto mb-3"></i>
                <p class="text-gray-500">No verified false reports found.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    lucide.createIcons();
    
    const animateElements = document.querySelectorAll('.fade-up, .step-card, .search-form');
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
echo '<main><div class="container">';
include 'includes/footer.php';
?>