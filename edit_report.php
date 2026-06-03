<?php
require_once 'includes/config.php';
preventCache();

if (!isLoggedIn()) {
    redirect('login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('dashboard.php');
}

$report_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get report details
$sql = "SELECT * FROM reports WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = 'Report not found.';
    redirect('dashboard.php');
}

$report = $result->fetch_assoc();

// Allow editing if: user is owner OR user is admin
if ($report['user_id'] != $user_id && !isAdmin()) {
    $_SESSION['error'] = 'You do not have permission to edit this report.';
    redirect('dashboard.php');
}

// Only allow editing if status is pending
if ($report['status'] !== 'pending') {
    $_SESSION['error'] = 'Cannot edit report once verification has started';
    redirect('view_report.php?id=' . $report_id);
}

$page_title = 'Edit Report';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }

    $claim_title = sanitize($_POST['claim_title']);
    $claimant = sanitize($_POST['claimant']);
    $platform_source = sanitize($_POST['platform_source']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $source_url = sanitize($_POST['source_url']);
    $additional_info = sanitize($_POST['additional_info']);
    
    if (empty($claim_title) || empty($claimant) || empty($platform_source) || empty($description) || empty($category)) {
        $error = 'Please fill in all required fields';
    } else {
        $evidence_path = $report['evidence_path'];
        if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($_FILES['evidence']['type'], $allowed_types)) {
                $error = 'Only JPG, PNG, and GIF images are allowed';
            } elseif ($_FILES['evidence']['size'] > $max_size) {
                $error = 'File size must be less than 5MB';
            } else {
                if ($evidence_path && file_exists(UPLOAD_PATH . $evidence_path)) {
                    unlink(UPLOAD_PATH . $evidence_path);
                }
                
                $extension = pathinfo($_FILES['evidence']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $extension;
                $upload_path = UPLOAD_PATH . $filename;
                
                if (move_uploaded_file($_FILES['evidence']['tmp_name'], $upload_path)) {
                    $evidence_path = $filename;
                } else {
                    $error = 'Failed to upload file';
                }
            }
        }
        
        if (empty($error)) {
            $sql = "UPDATE reports SET claim_title = ?, claimant = ?, platform_source = ?, description = ?, category = ?, source_url = ?, evidence_path = ?, additional_info = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssi", $claim_title, $claimant, $platform_source, $description, $category, $source_url, $evidence_path, $additional_info, $report_id);
            
            if ($stmt->execute()) {
                $success = 'Report updated successfully!';
                $report['claim_title'] = $claim_title;
                $report['claimant'] = $claimant;
                $report['platform_source'] = $platform_source;
                $report['description'] = $description;
                $report['category'] = $category;
                $report['source_url'] = $source_url;
                $report['evidence_path'] = $evidence_path;
                $report['additional_info'] = $additional_info;
            } else {
                $error = 'Failed to update report. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
    /* Edit Report Page Styles */
    body {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
        background-image: none !important;
    }
    
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
    
    .edit-report-container {
        max-width: 900px;
        margin: 20px auto 40px;
        padding: 0 20px;
    }

    .form-card {
        background: white;
        border-radius: 24px;
        padding: 40px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        border: 1px solid #eaeaea;
    }

    .form-card h2 {
        color: #C9A227;
        text-align: center;
        margin-bottom: 30px;
        font-weight: 600;
        font-size: 2rem;
    }

    .form-section {
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid #eaeaea;
    }

    .form-section:last-of-type {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .form-section h3 {
        color: #C9A227;
        font-size: 1.3rem;
        margin-bottom: 20px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-section h3 i {
        font-size: 1.2rem;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        .form-card {
            padding: 25px;
        }
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #333;
        font-size: 0.9rem;
    }

    .form-group label .required {
        color: #C9A227;
        margin-left: 3px;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px 16px;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 12px;
        font-size: 1rem;
        color: #333;
        transition: all 0.3s;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #C9A227;
        box-shadow: 0 0 0 3px rgba(201, 162, 39, 0.1);
    }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
        color: #aaa;
    }

    /* File upload */
    .drop-area {
        border: 2px dashed #ddd;
        border-radius: 12px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        background: #fafafa;
    }

    .drop-area:hover {
        border-color: #C9A227;
        background: #fef9e6;
    }

    .drop-area.drag-over {
        border-color: #C9A227;
        background: #fef9e6;
    }
    
    .current-evidence {
        margin-bottom: 15px;
        padding: 12px;
        background: #fef9e6;
        border-radius: 12px;
        border-left: 4px solid #C9A227;
    }
    
    .current-evidence strong {
        color: #C9A227;
        font-weight: 600;
    }
    
    .current-evidence a {
        color: #C9A227;
        text-decoration: none;
        font-weight: 500;
    }
    
    .current-evidence a:hover {
        text-decoration: underline;
    }

    .file-preview {
        margin-top: 15px;
        padding: 15px;
        background: #fafafa;
        border-radius: 12px;
        display: none;
    }

    .file-preview.show {
        display: block;
    }

    .file-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .file-info i {
        font-size: 2rem;
        color: #C9A227;
    }

    .file-details {
        flex: 1;
    }

    .file-name {
        font-weight: 500;
        color: #333;
        margin-bottom: 5px;
    }

    .file-size {
        font-size: 0.8rem;
        color: #666;
    }

    .remove-file {
        background: none;
        border: none;
        color: #999;
        cursor: pointer;
        font-size: 1.2rem;
        transition: color 0.3s;
    }

    .remove-file:hover {
        color: #ef4444;
    }

    .preview-image {
        max-width: 200px;
        margin-top: 15px;
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    /* Buttons */
    .btn-submit {
        width: 100%;
        padding: 16px;
        background: #C9A227;
        color: #0A192F;
        border: none;
        border-radius: 40px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 20px;
    }

    .btn-submit:hover {
        background: #B78C20;
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(201, 162, 39, 0.2);
    }
    
    .btn-cancel {
        display: inline-block;
        width: 100%;
        margin-top: 15px;
        padding: 12px;
        background: transparent;
        color: #666;
        border: 1px solid #ddd;
        border-radius: 40px;
        text-decoration: none;
        font-weight: 500;
        text-align: center;
        transition: all 0.3s;
    }
    
    .btn-cancel:hover {
        background: #f5f5f5;
        border-color: #C9A227;
        color: #C9A227;
    }

    /* Error & success messages */
    .error-message, .success-message {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 25px;
        font-weight: 500;
    }

    .error-message {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .success-message {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }
    
    /* Pro Tip Section */
    .pro-tip {
        background: linear-gradient(135deg, #fef9e6 0%, #fff8ed 100%);
        border-left: 4px solid #C9A227;
        border-radius: 12px;
        padding: 20px;
        margin-top: 30px;
        display: flex;
        gap: 15px;
        align-items: flex-start;
    }
    
    .pro-tip i {
        font-size: 1.8rem;
        color: #C9A227;
    }
    
    .pro-tip h4 {
        font-size: 1rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 5px;
    }
    
    .pro-tip p {
        font-size: 0.85rem;
        color: #666;
        line-height: 1.5;
    }
</style>

<?php
// Close container to allow full-width background
echo '</div></main>';
?>

<div class="edit-report-container">
    <div class="form-card">
        <h2><i class="fas fa-edit"></i> Edit Report</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" id="editForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <!-- Basic Information -->
            <div class="form-section">
                <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Claim Title <span class="required">*</span></label>
                        <input type="text" name="claim_title" required
                               value="<?php echo e($report['claim_title']); ?>"
                               placeholder="e.g., COVID-19 vaccine causes infertility">
                    </div>
                    <div class="form-group">
                        <label>Category <span class="required">*</span></label>
                        <select name="category" required>
                            <option value="">Select a category</option>
                            <option value="Politics" <?php echo $report['category'] == 'Politics' ? 'selected' : ''; ?>>Politics</option>
                            <option value="Health" <?php echo $report['category'] == 'Health' ? 'selected' : ''; ?>>Health</option>
                            <option value="Science" <?php echo $report['category'] == 'Science' ? 'selected' : ''; ?>>Science</option>
                            <option value="Technology" <?php echo $report['category'] == 'Technology' ? 'selected' : ''; ?>>Technology</option>
                            <option value="Social" <?php echo $report['category'] == 'Social' ? 'selected' : ''; ?>>Social</option>
                            <option value="Entertainment" <?php echo $report['category'] == 'Entertainment' ? 'selected' : ''; ?>>Entertainment</option>
                            <option value="Other" <?php echo $report['category'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Who Made This Claim? <span class="required">*</span></label>
                        <input type="text" name="claimant" required
                               value="<?php echo e($report['claimant']); ?>"
                               placeholder="Name of person or organization">
                    </div>
                    <div class="form-group">
                        <label>Platform/Source <span class="required">*</span></label>
                        <input type="text" name="platform_source" required
                               value="<?php echo e($report['platform_source']); ?>"
                               placeholder="Facebook, Twitter, News Site, etc.">
                    </div>
                </div>
            </div>

            <!-- Description & Evidence -->
            <div class="form-section">
                <h3><i class="fas fa-file-alt"></i> Description & Evidence</h3>
                <div class="form-group">
                    <label>Full Description <span class="required">*</span></label>
                    <textarea name="description" required rows="5" 
                              placeholder="Provide detailed information about the claim..."><?php echo e($report['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Source URL</label>
                    <input type="url" name="source_url"
                           value="<?php echo e($report['source_url']); ?>"
                           placeholder="https://...">
                </div>

                <div class="form-group">
                    <label>Upload Evidence (Optional)</label>
                    
                    <?php if ($report['evidence_path']): ?>
                        <div class="current-evidence">
                            <strong><i class="fas fa-image"></i> Current Evidence:</strong> 
                            <a href="<?php echo UPLOAD_URL . $report['evidence_path']; ?>" target="_blank">View Current Image</a>
                        </div>
                    <?php endif; ?>
                    
                    <div id="dropArea" class="drop-area">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #C9A227;"></i>
                        <p style="margin: 10px 0 5px;">Drag & drop or click to browse</p>
                        <small>JPG, PNG, GIF up to 5MB (Leave empty to keep current)</small>
                        <input type="file" id="fileInput" name="evidence" accept="image/*" style="display: none;">
                    </div>
                    <div id="filePreview" class="file-preview">
                        <div class="file-info">
                            <i class="fas fa-file-image"></i>
                            <div class="file-details">
                                <div id="fileName" class="file-name"></div>
                                <div id="fileSize" class="file-size"></div>
                            </div>
                            <button type="button" id="removeFile" class="remove-file"><i class="fas fa-times"></i></button>
                        </div>
                        <img id="imagePreview" class="preview-image" style="display: none;">
                    </div>
                </div>

                <div class="form-group">
                    <label>Additional Information (Optional)</label>
                    <textarea name="additional_info" rows="3" 
                              placeholder="Any other relevant details..."><?php echo e($report['additional_info']); ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Report</button>
            <a href="view_report.php?id=<?php echo $report_id; ?>" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
        </form>
        
        <!-- Pro Tip Section -->
        <div class="pro-tip">
            <i class="fas fa-lightbulb"></i>
            <div>
                <h4>Pro Tip</h4>
                <p>Add clear screenshots, links, and detailed descriptions when reporting suspicious news. The more evidence you provide, the faster our team can verify your report and help stop misinformation from spreading.</p>
            </div>
        </div>
    </div>
</div>

<script>
    // File upload handling
    const dropArea = document.getElementById('dropArea');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const imagePreview = document.getElementById('imagePreview');
    const removeFile = document.getElementById('removeFile');
    
    function handleFile(file) {
        fileName.textContent = file.name;
        fileSize.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        filePreview.classList.add('show');
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
            }
            reader.readAsDataURL(file);
        } else {
            imagePreview.style.display = 'none';
        }
    }
    
    function clearFile() {
        fileInput.value = '';
        filePreview.classList.remove('show');
        imagePreview.style.display = 'none';
    }
    
    fileInput.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            handleFile(e.target.files[0]);
        }
    });
    
    dropArea.addEventListener('click', () => {
        fileInput.click();
    });
    
    dropArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropArea.style.borderColor = '#C9A227';
        dropArea.style.background = '#fef9e6';
    });
    
    dropArea.addEventListener('dragleave', () => {
        dropArea.style.borderColor = '#ddd';
        dropArea.style.background = '#fafafa';
    });
    
    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        dropArea.style.borderColor = '#ddd';
        dropArea.style.background = '#fafafa';
        const files = e.dataTransfer.files;
        if (files.length) {
            fileInput.files = files;
            handleFile(files[0]);
        }
    });
    
    removeFile.addEventListener('click', clearFile);
</script>

<?php
// Reopen container for footer
echo '<main><div class="container">';
include 'includes/footer.php';
?>