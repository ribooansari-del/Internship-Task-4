<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Redirect if not logged in or not editor/admin
require_editor();

// File upload function with validation
function uploadFile($file) {
    // Check if file was uploaded
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'File upload failed'];
    }
    
    $target_dir = "uploads/";
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Server-side validation
    $errors = [];
    
    // Check file size (max 5MB)
    if ($file["size"] > 5000000) {
        $errors[] = 'File size too large. Maximum size is 5MB';
    }
    
    // Allow certain file formats
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
    if (!in_array($file_extension, $allowed_types)) {
        $errors[] = 'Invalid file type. Allowed: JPG, PNG, GIF, PDF, DOC, DOCX, TXT';
    }
    
    // Check for malicious files
    $check = getimagesize($file["tmp_name"]);
    if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif']) && $check === false) {
        $errors[] = 'File is not a valid image';
    }
    
    // Check file name for security
    if (preg_match('/[^\w\.\-]/', $file["name"])) {
        $errors[] = 'Invalid file name';
    }
    
    if (!empty($errors)) {
        return ['error' => implode('. ', $errors)];
    }
    
    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return [
            'success' => true,
            'file_name' => $new_filename,
            'original_name' => sanitize($file["name"])
        ];
    }
    
    return ['error' => 'File upload failed'];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $title = sanitize(trim($_POST['title']));
        $content = sanitize(trim($_POST['content']));
        
        // Server-side validation
        $errors = [];
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($content)) {
            $errors[] = 'Content is required';
        }
        
        if (strlen($title) > 255) {
            $errors[] = 'Title cannot exceed 255 characters';
        }
        
        if (strlen($content) < 10) {
            $errors[] = 'Content must be at least 10 characters';
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // Handle file upload
            $file_name = null;
            $file_original_name = null;
            
            if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
                $upload_result = uploadFile($_FILES['file']);
                if (isset($upload_result['error'])) {
                    $error = $upload_result['error'];
                } else {
                    $file_name = $upload_result['file_name'];
                    $file_original_name = $upload_result['original_name'];
                }
            }
            
            // If no file upload error, insert post
            if (!$error) {
                // Insert post with prepared statement
                $stmt = $pdo->prepare("INSERT INTO posts (title, content, file_name, file_original_name) VALUES (?, ?, ?, ?)");
                
                if ($stmt->execute([$title, $content, $file_name, $file_original_name])) {
                    $success = 'Post created successfully!';
                    if ($file_name) {
                        $success .= ' File has been uploaded.';
                    }
                    // Clear form
                    $title = $content = '';
                } else {
                    $error = 'Failed to create post. Please try again.';
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .create-container {
            min-height: calc(100vh - 150px);
            padding: 20px 0;
        }
        .create-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .form-control, .form-select {
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.25);
        }
        .btn-create {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-create:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }
        .file-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        .file-upload-area:hover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.05);
        }
        .file-upload-area.dragover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.1);
        }
        .file-preview {
            display: none;
            margin-top: 15px;
            padding: 15px;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .file-icon-large {
            font-size: 3rem;
            color: #4f46e5;
        }
        .character-count {
            font-size: 0.875rem;
            color: #6c757d;
            text-align: right;
        }
        .role-info {
            font-size: 0.875rem;
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            margin-top: 10px;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-journal-text me-2"></i>Blog System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="create.php">
                            <i class="bi bi-plus-circle me-1"></i>Create Post
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            <span class="badge bg-success"><?php echo ucfirst($_SESSION['role']); ?></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">My Posts</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Create Post Form -->
    <div class="create-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card create-card border-0">
                        <div class="card-body p-5">
                            <!-- Header -->
                            <div class="text-center mb-4">
                                <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center mb-3" 
                                     style="width: 70px; height: 70px;">
                                    <i class="bi bi-pencil-square text-white" style="font-size: 2rem;"></i>
                                </div>
                                <h2 class="fw-bold text-primary">Create New Post</h2>
                                <p class="text-muted">Share your thoughts and ideas with the world</p>
                                
                                <!-- Role Info -->
                                <div class="role-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    You are creating this post as <strong><?php echo ucfirst($_SESSION['role']); ?></strong>
                                </div>
                            </div>

                            <!-- Error Message -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Success Message -->
                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    <div class="mt-2">
                                        <a href="dashboard.php" class="btn btn-sm btn-outline-success me-2">
                                            <i class="bi bi-eye me-1"></i>View All Posts
                                        </a>
                                        <a href="create.php" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-plus-circle me-1"></i>Create Another
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Create Post Form -->
                            <form method="POST" action="" enctype="multipart/form-data" id="createPostForm">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                
                                <div class="mb-4">
                                    <label for="title" class="form-label fw-semibold">
                                        <i class="bi bi-card-heading me-1"></i>Post Title *
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="title" 
                                           name="title" 
                                           value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" 
                                           placeholder="Enter post title" 
                                           required
                                           maxlength="255">
                                    <div class="character-count mt-1">
                                        <span id="titleCount">0</span>/255 characters
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="content" class="form-label fw-semibold">
                                        <i class="bi bi-text-paragraph me-1"></i>Content *
                                    </label>
                                    <textarea class="form-control" 
                                              id="content" 
                                              name="content" 
                                              rows="8" 
                                              placeholder="Write your post content here..." 
                                              required><?php echo isset($content) ? htmlspecialchars($content) : ''; ?></textarea>
                                    <div class="character-count mt-1">
                                        <span id="contentCount">0</span> characters (minimum 10)
                                    </div>
                                </div>
                                
                                <!-- File Upload -->
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="bi bi-paperclip me-1"></i>File Attachment (Optional)
                                    </label>
                                    
                                    <!-- File Upload Area -->
                                    <div class="file-upload-area" id="fileUploadArea">
                                        <input type="file" 
                                               id="file" 
                                               name="file" 
                                               class="d-none"
                                               accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.txt">
                                        <div class="file-icon-large mb-3">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                        </div>
                                        <h5 class="mb-2">Drag & drop files here</h5>
                                        <p class="text-muted mb-3">or click to browse</p>
                                        <div class="text-muted small">
                                            Supported: JPG, PNG, GIF, PDF, DOC, DOCX, TXT
                                        </div>
                                        <div class="text-muted small">
                                            Maximum file size: 5MB
                                        </div>
                                    </div>
                                    
                                    <!-- File Preview -->
                                    <div class="file-preview" id="filePreview">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <i class="bi bi-file-earmark-text" style="font-size: 2rem; color: #4f46e5;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold" id="fileName">No file selected</div>
                                                <div class="text-muted small" id="fileSize">-</div>
                                            </div>
                                            <div>
                                                <button type="button" class="btn btn-sm btn-outline-danger" id="removeFile">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="d-flex gap-3">
                                    <button type="submit" class="btn btn-create text-white flex-grow-1">
                                        <i class="bi bi-check-circle me-2"></i>Publish Post
                                    </button>
                                    <a href="dashboard.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle me-2"></i>Cancel
                                    </a>
                                </div>
                                
                                <!-- Quick Tips -->
                                <div class="mt-4 pt-3 border-top">
                                    <h6 class="fw-semibold mb-2">
                                        <i class="bi bi-lightbulb me-2 text-warning"></i>Tips for better posts:
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-1">
                                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                    <small>Use clear, descriptive titles</small>
                                                </li>
                                                <li class="mb-1">
                                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                    <small>Add relevant images/files</small>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-1">
                                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                    <small>Proofread before publishing</small>
                                                </li>
                                                <li class="mb-1">
                                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                    <small>Use paragraphs for readability</small>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Blog Management System</h5>
                    <p class="mb-0">Creating content made easy</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                    <span class="badge bg-success"><?php echo ucfirst($_SESSION['role']); ?></span></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Enhanced Form Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const titleInput = document.getElementById('title');
            const contentInput = document.getElementById('content');
            const titleCount = document.getElementById('titleCount');
            const contentCount = document.getElementById('contentCount');
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('file');
            const filePreview = document.getElementById('filePreview');
            const fileName = document.getElementById('fileName');
            const fileSize = document.getElementById('fileSize');
            const removeFileBtn = document.getElementById('removeFile');
            const form = document.getElementById('createPostForm');
            
            // Character counter for title
            titleInput.addEventListener('input', function() {
                titleCount.textContent = this.value.length;
                if (this.value.length > 240) {
                    titleCount.classList.add('text-danger');
                } else {
                    titleCount.classList.remove('text-danger');
                }
            });
            
            // Character counter for content
            contentInput.addEventListener('input', function() {
                contentCount.textContent = this.value.length;
                if (this.value.length < 10) {
                    contentCount.classList.add('text-danger');
                } else {
                    contentCount.classList.remove('text-danger');
                }
            });
            
            // Initialize counts
            titleCount.textContent = titleInput.value.length;
            contentCount.textContent = contentInput.value.length;
            
            // File upload drag & drop
            fileUploadArea.addEventListener('click', function() {
                fileInput.click();
            });
            
            fileInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    showFilePreview(this.files[0]);
                }
            });
            
            // Drag & drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                fileUploadArea.classList.add('dragover');
            }
            
            function unhighlight() {
                fileUploadArea.classList.remove('dragover');
            }
            
            fileUploadArea.addEventListener('drop', function(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files && files[0]) {
                    fileInput.files = files;
                    showFilePreview(files[0]);
                }
            });
            
            // Remove file
            removeFileBtn.addEventListener('click', function() {
                fileInput.value = '';
                filePreview.style.display = 'none';
                fileUploadArea.style.display = 'block';
            });
            
            function showFilePreview(file) {
                // Validate file size (5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                if (file.size > maxSize) {
                    alert('File size exceeds 5MB limit. Please choose a smaller file.');
                    fileInput.value = '';
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
                const fileExtension = file.name.split('.').pop().toLowerCase();
                if (!allowedTypes.includes(fileExtension)) {
                    alert('Invalid file type. Please select an image, PDF, or document file.');
                    fileInput.value = '';
                    return;
                }
                
                // Show preview
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
                filePreview.style.display = 'block';
                fileUploadArea.style.display = 'none';
            }
            
            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }
            
            // Form validation
            form.addEventListener('submit', function(e) {
                const title = titleInput.value.trim();
                const content = contentInput.value.trim();
                
                if (!title || !content) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    return;
                }
                
                if (title.length < 3) {
                    e.preventDefault();
                    alert('Title should be at least 3 characters long.');
                    titleInput.focus();
                    return;
                }
                
                if (content.length < 10) {
                    e.preventDefault();
                    alert('Content should be at least 10 characters long.');
                    contentInput.focus();
                    return;
                }
                
                // Validate file if selected
                if (fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const maxSize = 5 * 1024 * 1024;
                    const allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
                    const fileExtension = file.name.split('.').pop().toLowerCase();
                    
                    if (file.size > maxSize) {
                        e.preventDefault();
                        alert('File size exceeds 5MB limit.');
                        return;
                    }
                    
                    if (!allowedTypes.includes(fileExtension)) {
                        e.preventDefault();
                        alert('Invalid file type. Allowed types: JPG, PNG, GIF, PDF, DOC, DOCX, TXT');
                        return;
                    }
                }
            });
        });
    </script>
</body>
</html>