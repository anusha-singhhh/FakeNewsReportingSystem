<?php
require_once '../includes/config.php';
preventCache();

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Manage Reports';

// ===== GET FILTER PARAMETERS (moved before delete handling) =====
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// ===== PAGINATION SETTINGS =====
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ===== HANDLE DELETE REQUEST =====
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $report_id = $_GET['delete'];
    
    // Get evidence path to delete file
    $ev_sql = "SELECT evidence_path FROM reports WHERE id = ?";
    $ev_stmt = $conn->prepare($ev_sql);
    $ev_stmt->bind_param("i", $report_id);
    $ev_stmt->execute();
    $ev_result = $ev_stmt->get_result();
    if ($row = $ev_result->fetch_assoc()) {
        if ($row['evidence_path'] && file_exists(UPLOAD_PATH . $row['evidence_path'])) {
            unlink(UPLOAD_PATH . $row['evidence_path']);
        }
    }
    
    $delete_sql = "DELETE FROM reports WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $report_id);
    $delete_stmt->execute();
    
    $_SESSION['success'] = "Report deleted successfully.";
    
    // Build redirect URL with current filters
    $params = [];
    if (!empty($status_filter)) $params[] = "status=" . urlencode($status_filter);
    if (!empty($category_filter)) $params[] = "category=" . urlencode($category_filter);
    if (!empty($search)) $params[] = "search=" . urlencode($search);
    if ($page > 1) $params[] = "page=" . $page;
    $query = empty($params) ? '' : '?' . implode('&', $params);
    
    // Redirect back to the same page (relative path, stays in admin folder)
    header("Location: manage_reports.php" . $query);
    exit();
}

// ===== BUILD QUERY FOR COUNTING TOTAL RECORDS =====
$count_sql = "SELECT COUNT(*) as total FROM reports r JOIN users u ON r.user_id = u.id WHERE 1=1";
$count_params = [];
$count_types = "";

if (!empty($status_filter)) {
    $count_sql .= " AND r.status = ?";
    $count_params[] = $status_filter;
    $count_types .= "s";
}
if (!empty($category_filter)) {
    $count_sql .= " AND r.category = ?";
    $count_params[] = $category_filter;
    $count_types .= "s";
}
if (!empty($search)) {
    $count_sql .= " AND (r.claim_title LIKE ? OR r.claimant LIKE ? OR r.description LIKE ?)";
    $search_term = "%$search%";
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_types .= "sss";
}

$count_stmt = $conn->prepare($count_sql);
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// ===== BUILD QUERY FOR FETCHING REPORTS =====
$sql = "SELECT r.*, u.username FROM reports r JOIN users u ON r.user_id = u.id WHERE 1=1";
$params = [];
$types = "";

if (!empty($status_filter)) {
    $sql .= " AND r.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}
if (!empty($category_filter)) {
    $sql .= " AND r.category = ?";
    $params[] = $category_filter;
    $types .= "s";
}
if (!empty($search)) {
    $sql .= " AND (r.claim_title LIKE ? OR r.claimant LIKE ? OR r.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$sql .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reports = $stmt->get_result();

// ===== INCLUDE HEADER =====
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
    
    .filter-input:focus {
        box-shadow: 0 0 0 3px rgba(201, 162, 39, 0.1);
    }
    
    .report-row {
        transition: all 0.2s ease;
    }
    .report-row:hover {
        background-color: #fef9e6;
    }
    
    .action-btn {
        transition: all 0.2s ease;
    }
    .action-btn:hover {
        transform: translateY(-2px);
    }
    
    .pagination-btn {
        transition: all 0.2s ease;
    }
    .pagination-btn:hover:not(.active) {
        background-color: #fef9e6;
        border-color: #C9A227;
    }
    
    /* Status badge styles */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.3px;
    }
    .status-verified_true {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    .status-verified_false {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    .status-pending {
        background-color: #fef9c3;
        color: #854d0e;
        border: 1px solid #fde047;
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
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-2">Manage Reports</h1>
                
            </div>
            <div class="flex gap-3">
                <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4 fade-up">
            <div class="flex items-center">
                <i data-lucide="check-circle" class="w-5 h-5 text-green-600 mr-3"></i>
                <p class="text-green-700"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8 fade-up">
        <?php
        $total_all = $conn->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'];
        $total_pending = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='pending'")->fetch_assoc()['count'];
        $total_true = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='verified_true'")->fetch_assoc()['count'];
        $total_false = $conn->query("SELECT COUNT(*) as count FROM reports WHERE status='verified_false'")->fetch_assoc()['count'];
        ?>
        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Total Reports</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $total_all; ?></p>
                </div>
                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                    <i data-lucide="file-text" class="w-5 h-5 text-blue-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Pending</p>
                    <p class="text-2xl font-bold text-yellow-600"><?php echo $total_pending; ?></p>
                </div>
                <div class="w-10 h-10 rounded-full bg-yellow-100 flex items-center justify-center">
                    <i data-lucide="clock" class="w-5 h-5 text-yellow-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Verified True</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo $total_true; ?></p>
                </div>
                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Verified False</p>
                    <p class="text-2xl font-bold text-red-600"><?php echo $total_false; ?></p>
                </div>
                <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                    <i data-lucide="x-circle" class="w-5 h-5 text-red-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8 fade-up">
        <form method="GET" action="" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                    <div class="relative">
                        <i data-lucide="search" class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                        <input type="text" name="search" placeholder="Title, claimant, or description..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 outline-none bg-white">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 outline-none bg-white text-gray-900">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="verified_true" <?php echo $status_filter == 'verified_true' ? 'selected' : ''; ?>>Verified True</option>
                        <option value="verified_false" <?php echo $status_filter == 'verified_false' ? 'selected' : ''; ?>>Verified False</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 outline-none bg-white text-gray-900">
                        <option value="">All Categories</option>
                        <option value="Politics" <?php echo $category_filter == 'Politics' ? 'selected' : ''; ?>>Politics</option>
                        <option value="Health" <?php echo $category_filter == 'Health' ? 'selected' : ''; ?>>Health</option>
                        <option value="Science" <?php echo $category_filter == 'Science' ? 'selected' : ''; ?>>Science</option>
                        <option value="Technology" <?php echo $category_filter == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                        <option value="Social" <?php echo $category_filter == 'Social' ? 'selected' : ''; ?>>Social</option>
                        <option value="Entertainment" <?php echo $category_filter == 'Entertainment' ? 'selected' : ''; ?>>Entertainment</option>
                        <option value="Other" <?php echo $category_filter == 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-yellow-500 hover:bg-yellow-400 text-gray-900 font-medium rounded-lg transition">
                        <i data-lucide="filter" class="w-4 h-4 inline mr-2"></i> Apply
                    </button>
                    <a href="manage_reports.php" class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition text-center">
                        <i data-lucide="refresh-cw" class="w-4 h-4 inline mr-2"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Reports Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden fade-up">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Report Title</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Claimant</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reported By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php if ($reports && $reports->num_rows > 0): ?>
                        <?php $i = $offset + 1; ?>
                        <?php while ($report = $reports->fetch_assoc()): 
                            $status_display = '';
                            if ($report['status'] == 'verified_true') {
                                $status_display = 'Verified True';
                                $status_icon = 'check-circle';
                            } elseif ($report['status'] == 'verified_false') {
                                $status_display = 'Verified False';
                                $status_icon = 'x-circle';
                            } elseif ($report['status'] == 'pending') {
                                $status_display = 'Pending';
                                $status_icon = 'clock';
                            }
                        ?>
                            <tr class="report-row hover:bg-yellow-50/30 transition">
                                <td class="px-6 py-4 text-sm text-gray-500 font-medium"><?php echo $i++; ?></td>
                                <td class="px-6 py-4">
                                    <a href="../view_report.php?id=<?php echo $report['id']; ?>" target="_blank" class="text-gray-900 hover:text-yellow-600 font-medium">
                                        <?php 
                                        $title = trim($report['claim_title']);
                                        if (empty($title)) {
                                            $title = '(No title provided)';
                                        }
                                        echo htmlspecialchars(substr($title, 0, 55)) . (strlen($title) > 55 ? '...' : ''); 
                                        ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php 
                                    $claimant = trim($report['claimant']);
                                    if (empty($claimant)) {
                                        $claimant = '(Not specified)';
                                    }
                                    echo htmlspecialchars(substr($claimant, 0, 35)) . (strlen($claimant) > 35 ? '...' : '');
                                    ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">
                                        <?php echo $report['category']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <i data-lucide="<?php echo $status_icon; ?>" class="w-3 h-3"></i>
                                        <?php echo $status_display; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <div class="flex items-center">
                                        <i data-lucide="user" class="w-3 h-3 mr-1 text-gray-400"></i>
                                        <?php echo htmlspecialchars($report['username']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-2">
                                        <a href="../view_report.php?id=<?php echo $report['id']; ?>" target="_blank" 
                                           class="action-btn inline-flex items-center px-3 py-1.5 text-sm bg-gray-100 hover:bg-yellow-100 text-gray-700 hover:text-yellow-700 rounded-lg transition" title="View">
                                            <i data-lucide="eye" class="w-4 h-4 mr-1"></i> View
                                        </a>
                                        <?php if ($report['status'] == 'pending'): ?>
                                            <a href="../edit_report.php?id=<?php echo $report['id']; ?>" 
                                               class="action-btn inline-flex items-center px-3 py-1.5 text-sm bg-gray-100 hover:bg-blue-100 text-gray-700 hover:text-blue-700 rounded-lg transition" title="Edit">
                                                <i data-lucide="edit" class="w-4 h-4 mr-1"></i> Edit
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $report['id']; ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this report? This action cannot be undone.')" 
                                           class="action-btn inline-flex items-center px-3 py-1.5 text-sm bg-gray-100 hover:bg-red-100 text-gray-700 hover:text-red-700 rounded-lg transition" title="Delete">
                                            <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <i data-lucide="inbox" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                                <p class="text-gray-500">No reports found matching your criteria.</p>
                                <a href="manage_reports.php" class="inline-block mt-3 text-yellow-600 hover:text-yellow-700">Clear all filters</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="flex justify-center items-center gap-2 mt-8 flex-wrap">
            <?php if ($page > 1): ?>
                <a href="?page=1&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>" 
                   class="pagination-btn px-3 py-2 border border-gray-300 rounded-lg hover:bg-yellow-50 transition">
                    <i data-lucide="chevrons-left" class="w-4 h-4"></i>
                </a>
                <a href="?page=<?php echo $page-1; ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>" 
                   class="pagination-btn px-4 py-2 border border-gray-300 rounded-lg hover:bg-yellow-50 transition">
                    <i数据-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
                </a>
            <?php endif; ?>

            <div class="flex gap-1">
                <?php 
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                ?>
                <?php if ($start > 1): ?>
                    <span class="px-3 py-2 text-gray-500">...</span>
                <?php endif; ?>
                
                <?php for ($i = $start; $i <= $end; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="px-4 py-2 bg-yellow-500 text-gray-900 font-semibold rounded-lg"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>" 
                           class="pagination-btn px-4 py-2 border border-gray-300 rounded-lg hover:bg-yellow-50 transition">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($end < $total_pages): ?>
                    <span class="px-3 py-2 text-gray-500">...</span>
                <?php endif; ?>
            </div>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>" 
                   class="pagination-btn px-4 py-2 border border-gray-300 rounded-lg hover:bg-yellow-50 transition">
                    Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
                </a>
                <a href="?page=<?php echo $total_pages; ?>&status=<?php echo urlencode($status_filter); ?>&category=<?php echo urlencode($category_filter); ?>&search=<?php echo urlencode($search); ?>" 
                   class="pagination-btn px-3 py-2 border border-gray-300 rounded-lg hover:bg-yellow-50 transition">
                    <i data-lucide="chevrons-right" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Info Bar REMOVED -->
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