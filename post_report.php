<?php
require_once 'includes/config.php';
preventCache();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = 'Post Report';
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
    $user_id = $_SESSION['user_id'];
    
    if (empty($claim_title) || empty($claimant) || empty($platform_source) || empty($description) || empty($category)) {
        $error = 'Please fill in all required fields';
    } else {
        $evidence_path = '';
        if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($_FILES['evidence']['type'], $allowed_types)) {
                $error = 'Only JPG, PNG, and GIF images are allowed';
            } elseif ($_FILES['evidence']['size'] > $max_size) {
                $error = 'File size must be less than 5MB';
            } else {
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
            $sql = "INSERT INTO reports (user_id, claim_title, claimant, platform_source, description, category, source_url, evidence_path, additional_info) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issssssss", $user_id, $claim_title, $claimant, $platform_source, $description, $category, $source_url, $evidence_path, $additional_info);
            
            if ($stmt->execute()) {
                $report_id = $conn->insert_id;
                $success = 'Report submitted successfully! It is now pending review.';
                
                $user_email = $_SESSION['user_email'];
                $subject = "Report Submitted - " . SITE_NAME;
                $message = "<h2>Thank You for Your Report</h2>
                        <p>Dear " . $_SESSION['username'] . ",</p>
                        <p>Your report '<strong>$claim_title</strong>' has been submitted successfully and is now pending review by our team.</p>
                        <p>You will receive another email once the verification is complete.</p>
                        <p>Report ID: #$report_id</p>
                        <p>Best regards,<br>" . SITE_NAME . " Team</p>";
                sendEmail($user_email, $subject, $message);
                
                $admin_subject = "New Report Submitted - " . SITE_NAME;
                $admin_message = "<h2>New Report Submitted</h2>
                                <p>A new report has been submitted by " . $_SESSION['username'] . ".</p>
                                <p><strong>Claim Title:</strong> $claim_title</p>
                                <p><strong>Category:</strong> $category</p>
                                <p><a href='" . BASE_URL . "admin/verify_reports.php?id=$report_id'>Click here to review</a></p>";
                sendEmail(ADMIN_EMAIL, $admin_subject, $admin_message);
                
                $_POST = array();
            } else {
                $error = 'Failed to submit report. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
    /* Post Report Page Styles */
    body {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
        background-image: none !important;
    }
    
    html {
        background: linear-gradient(135deg, #fff5e6 0%, #ffffff 70%) !important;
        background-attachment: fixed !important;
    }
    
    .post-report-container {
        max-width: 900px;
        margin: 40px auto;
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

    /* Checkbox */
    .checkbox-group {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin: 25px 0;
        padding: 15px;
        background: #fafafa;
        border-radius: 12px;
    }

    .checkbox-group input[type="checkbox"] {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        accent-color: #C9A227;
        cursor: pointer;
    }

    .checkbox-group label {
        color: #555;
        font-size: 0.9rem;
        line-height: 1.5;
    }

    .checkbox-group a {
        color: #C9A227;
        text-decoration: none;
    }

    .checkbox-group a:hover {
        text-decoration: underline;
    }

    /* Submit button */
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

    /* File preview */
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

<div class="post-report-container">
    <div class="form-card">
        <h2><i class="fas fa-flag"></i> Report Suspicious News</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" id="reportForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <!-- Basic Information -->
            <div class="form-section">
                <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Claim Title <span class="required">*</span></label>
                        <input type="text" name="claim_title" required
                            value="<?php echo isset($_POST['claim_title']) ? e($_POST['claim_title']) : ''; ?>"
                            placeholder="e.g., COVID-19 vaccine causes infertility">
                    </div>
                    <div class="form-group">
                        <label>Category <span class="required">*</span></label>
                        <select name="category" required>
                            <option value="">Select a category</option>
                            <option value="Politics" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Politics') ? 'selected' : ''; ?>>Politics</option>
                            <option value="Health" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Health') ? 'selected' : ''; ?>>Health</option>
                            <option value="Science" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Science') ? 'selected' : ''; ?>>Science</option>
                            <option value="Technology" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                            <option value="Social" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Social') ? 'selected' : ''; ?>>Social</option>
                            <option value="Entertainment" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Entertainment') ? 'selected' : ''; ?>>Entertainment</option>
                            <option value="Other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Who Made This Claim? <span class="required">*</span></label>
                        <input type="text" name="claimant" required
                            value="<?php echo isset($_POST['claimant']) ? e($_POST['claimant']) : ''; ?>"
                            placeholder="Name of person or organization">
                    </div>
                    <div class="form-group">
                        <label>Platform/Source <span class="required">*</span></label>
                        <input type="text" name="platform_source" required
                            value="<?php echo isset($_POST['platform_source']) ? e($_POST['platform_source']) : ''; ?>"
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
                            placeholder="Provide detailed information about the claim..."><?php echo isset($_POST['description']) ? e($_POST['description']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label>Source URL</label>
                    <input type="url" name="source_url"
                        value="<?php echo isset($_POST['source_url']) ? e($_POST['source_url']) : ''; ?>"
                        placeholder="https://...">
                </div>

                <div class="form-group">
                    <label>Upload Evidence (Optional)</label>
                    <div id="dropArea" class="drop-area">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #C9A227;"></i>
                        <p style="margin: 10px 0 5px;">Drag & drop or click to browse</p>
                        <small>JPG, PNG, GIF up to 5MB</small>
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
                            placeholder="Any other relevant details..."><?php echo isset($_POST['additional_info']) ? e($_POST['additional_info']) : ''; ?></textarea>
                </div>
            </div>

            <!-- Agreement -->
            <div class="checkbox-group">
                <input type="checkbox" id="guidelines" name="guidelines" required>
                <label for="guidelines">I confirm that I have read and agree to the <a href="guidelines.php" target="_blank">Community Guidelines</a> <span class="required">*</span></label>
            </div>

            <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Submit Report</button>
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
include 'includes/footer.php';
?>